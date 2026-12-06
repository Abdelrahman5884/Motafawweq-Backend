<?php

namespace App\Services\V1\Auth;

use App\Enums\VerificationCodeType;
use App\Models\User;
use App\Models\VerificationCode;
use App\Repositories\Contracts\VerificationCodeRepositoryInterface;
use App\Services\BaseService;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Validation\ValidationException;

/**
 * One-time-password engine.
 *
 * - Cryptographically secure codes (random_int)
 * - Only an HMAC-SHA256 (keyed with APP_KEY and bound to user+purpose) is stored
 * - Constant-time comparison, attempt limit, expiry, single use, resend cooldown
 */
class OtpService extends BaseService
{
    public function __construct(
        protected VerificationCodeRepositoryInterface $codes
    ) {}

    /**
     * Generate a fresh code (invalidating previous ones) and return the plain value.
     *
     * @throws ThrottleRequestsException when called again inside the cooldown window
     */
    public function generate(User $user, VerificationCodeType $type, ?string $ip = null): string
    {
        $cooldown = (int) config('auth_security.otp.resend_cooldown_seconds');

        return $this->transaction(function () use ($user, $type, $ip, $cooldown): string {
            // SECURITY: Lock the user's latest OTP row inside the transaction to prevent concurrent cooldown bypasses.
            $latest = VerificationCode::query()
                ->where('user_id', $user->id)
                ->where('type', $type->value)
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($latest && $latest->created_at->diffInSeconds(now()) < $cooldown) {
                $wait = $cooldown - (int) $latest->created_at->diffInSeconds(now());
                throw new ThrottleRequestsException(__('messages.otp_cooldown', ['seconds' => $wait]), null, ['Retry-After' => $wait]);
            }

            $this->codes->invalidateAll($user, $type);

            $length = (int) config('auth_security.otp.length');
            $code = str_pad((string) random_int(0, (10 ** $length) - 1), $length, '0', STR_PAD_LEFT);

            $this->codes->create([
                'user_id' => $user->id,
                'type' => $type->value,
                'code_hash' => $this->hash($user, $type, $code),
                'expires_at' => now()->addMinutes((int) config('auth_security.otp.ttl_minutes')),
                'ip_address' => $ip,
            ]);

            return $code;
        });
    }

    /**
     * Validate a code (checking expiry & attempts) without consuming it yet.
     *
     * @throws ValidationException
     */
    public function check(User $user, VerificationCodeType $type, string $code, bool $consume = false): VerificationCode
    {
        // SECURITY (L-3): Lock the active OTP row inside a transaction to prevent concurrent brute-force & replay races.
        // Return any error message from the transaction so attempt increments and lockouts ALWAYS commit!
        $outcome = $this->transaction(function () use ($user, $type, $code, $consume): array {
            $record = VerificationCode::query()
                ->where('user_id', $user->id)
                ->where('type', $type->value)
                ->whereNull('used_at')
                ->where('expires_at', '>', now())
                ->latest('id')
                ->lockForUpdate()
                ->first();

            $maxAttempts = (int) config('auth_security.otp.max_attempts');

            if (! $record) {
                return ['ok' => false, 'error' => __('messages.otp_invalid')];
            }

            if ($record->attempts >= $maxAttempts) {
                $record->forceFill(['used_at' => now()])->save();

                return ['ok' => false, 'error' => __('messages.otp_max_attempts')];
            }

            if (! hash_equals($record->code_hash, $this->hash($user, $type, $code))) {
                $record->increment('attempts');
                $record->refresh();
                $remaining = max(0, $maxAttempts - $record->attempts);

                $this->logSecurityEvent('OTP_VERIFICATION_FAILED', [
                    'user_id' => $user->id,
                    'type' => $type->value,
                    'remaining' => $remaining,
                ], 'warning');

                if ($remaining === 0) {
                    $record->forceFill(['used_at' => now()])->save();

                    return ['ok' => false, 'error' => __('messages.otp_max_attempts')];
                }

                return ['ok' => false, 'error' => __('messages.otp_wrong', ['remaining' => $remaining])];
            }

            if ($consume) {
                $record->forceFill(['used_at' => now()])->save();
            }

            return ['ok' => true, 'record' => $record];
        });

        if (! $outcome['ok']) {
            $this->fail($outcome['error']);
        }

        return $outcome['record'];
    }

    /**
     * Verify and consume a code atomically inside a single locked transaction.
     *
     * @throws ValidationException
     */
    public function verify(User $user, VerificationCodeType $type, string $code): void
    {
        $this->check($user, $type, $code, true);
    }

    protected function hash(User $user, VerificationCodeType $type, string $code): string
    {
        return hash_hmac('sha256', "{$user->id}|{$type->value}|{$code}", (string) config('app.key'));
    }

    /**
     * @return never
     */
    protected function fail(string $message): void
    {
        throw ValidationException::withMessages(['code' => [$message]]);
    }
}
