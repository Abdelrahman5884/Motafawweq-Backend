<?php

namespace App\Models;

use App\Enums\TokenType;
use Laravel\Sanctum\PersonalAccessToken as SanctumPersonalAccessToken;

/**
 * Extended Sanctum token: carries token type (access/refresh),
 * a session id pairing both tokens of one device, and device metadata.
 */
class PersonalAccessToken extends SanctumPersonalAccessToken
{
    protected $fillable = [
        'name',
        'token',
        'abilities',
        'expires_at',
        'type',
        'session_id',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'type' => TokenType::class,
        ]);
    }

    /**
     * Minimum seconds between persisted `last_used_at` heartbeats per token.
     * Avoids turning every authenticated GET/polling request into an UPDATE lock on `personal_access_tokens`.
     */
    public const LAST_USED_TOUCH_INTERVAL_SECONDS = 300;

    public function isRefresh(): bool
    {
        return $this->type === TokenType::REFRESH;
    }

    /**
     * Throttle Sanctum's per-request `last_used_at` updates to reduce write amplification
     * and row-lock contention under high concurrent traffic.
     *
     * @param  array<string, mixed>  $options
     */
    public function save(array $options = []): bool
    {
        if ($this->exists && ! empty($this->getDirty())) {
            $dirtyKeys = array_keys($this->getDirty());
            $nonTouchKeys = array_diff($dirtyKeys, ['last_used_at', 'updated_at']);

            if ($nonTouchKeys === [] && in_array('last_used_at', $dirtyKeys, true)) {
                $originalLastUsed = $this->getRawOriginal('last_used_at');
                if ($originalLastUsed !== null) {
                    $previousTimestamp = is_numeric($originalLastUsed)
                        ? (int) $originalLastUsed
                        : strtotime((string) $originalLastUsed);

                    if ($previousTimestamp !== false && (time() - $previousTimestamp) < self::LAST_USED_TOUCH_INTERVAL_SECONDS) {
                        return true;
                    }
                }
            }
        }

        return parent::save($options);
    }
}
