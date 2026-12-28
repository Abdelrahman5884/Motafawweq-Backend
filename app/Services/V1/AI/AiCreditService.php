<?php

namespace App\Services\V1\AI;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\StudentNotificationType;
use App\Enums\TeacherNotificationType;
use App\Enums\UserRole;
use App\Models\AiCreditPurchase;
use App\Models\AiCreditTransaction;
use App\Models\AiProcessingJob;
use App\Models\DiscountCoupon;
use App\Models\PlatformSubscriptionPlan;
use App\Models\StudentInvoice;
use App\Models\TeacherInvoice;
use App\Models\User;
use App\Models\UserAiCreditWallet;
use App\Services\BaseService;
use App\Services\V1\Admin\AdminNotificationService;
use App\Services\V1\Admin\PlatformSettingsService;
use App\Services\V1\Student\StudentBillingService;
use App\Services\V1\Student\StudentNotificationService;
use App\Services\V1\SubscriptionReceiptService;
use App\Services\V1\Teacher\TeacherBillingService;
use App\Services\V1\Teacher\TeacherNotificationService;
use Carbon\Carbon;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authoritative AI Credits Metering, 80% Warning, Hard-Stop, and Manual Top-Up Engine.
 *
 * Economics (Pricing Plans — Dec 2026):
 * - 1 credit = 1 audio minute = 0.31 EGP (covers transcription, summary/explanation & quiz).
 * - 100-word text page = 0.13 credit = 0.04 EGP (nothing AI is free; minimum 0.13 credit).
 * - Student plans: Free = 0 cr, Plus (75 EGP) = 150 cr/mo, Pro (149 EGP) = 300 cr/mo.
 * - Teacher plans: Free = 0 cr, Plus (199 EGP) = 150 cr/mo, Pro (299 EGP) = 300 cr/mo.
 * - Center plans: No AI (0 cr).
 * - Extra credit packs: 150 credits for 69 EGP, 600 credits for 249 EGP (manual receipt review).
 */
class AiCreditService extends BaseService
{
    public const COST_PER_CREDIT_EGP = 0.31;

    public const CREDITS_PER_AUDIO_MINUTE = 1.00;

    public const CREDITS_PER_100_WORDS = 0.13;

    public const MIN_AI_ACTION_CREDITS = 0.13;

    public const WARNING_THRESHOLD_PERCENT = 80.0;

    public const MAX_CONCURRENT_AI_JOBS = 5;

    public const PLAN_MONTHLY_CREDITS = [
        'student' => [
            'free' => 0,
            'plus' => 150,
            'pro' => 300,
        ],
        'teacher' => [
            'free' => 0,
            'plus' => 150,
            'pro' => 300,
        ],
        'center' => [
            'free' => 0,
            'plus' => 0,
            'pro' => 0,
        ],
    ];

    public const EXTRA_CREDIT_PACKS = [
        'pack_150' => [
            'key' => 'pack_150',
            'credits' => 150,
            'priceEgp' => 69.0,
            'costEgp' => 47.0,
            'nameAr' => 'باقة 150 كريدت إضافي',
            'nameEn' => '150 Extra AI Credits',
            'taglineAr' => 'تكفي حوالي 150 دقيقة صوت أو ~1,150 صفحة نصية',
            'taglineEn' => 'Covers ~150 audio minutes or ~1,150 text pages',
            'badgeAr' => 'الأسرع للشحن',
            'badgeEn' => 'Quick Top-Up',
            'popular' => false,
        ],
        'pack_600' => [
            'key' => 'pack_600',
            'credits' => 600,
            'priceEgp' => 249.0,
            'costEgp' => 188.0,
            'nameAr' => 'باقة 600 كريدت إضافي',
            'nameEn' => '600 Extra AI Credits',
            'taglineAr' => 'تكفي 10 ساعات صوت كاملة • توفير 10% على الكريدت',
            'taglineEn' => 'Covers 10 full audio hours • Save 10% per credit',
            'badgeAr' => 'الأكثر توفيراً',
            'badgeEn' => 'Best Value',
            'popular' => true,
        ],
    ];

    public function __construct(
        protected SubscriptionReceiptService $receiptService
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    /** @var array<string, bool> */
    private static array $schemaMemo = [];

    private static function hasTableCached(string $table): bool
    {
        $key = DB::getDefaultConnection().':table:'.$table;
        if (! array_key_exists($key, self::$schemaMemo)) {
            self::$schemaMemo[$key] = Schema::hasTable($table);
        }

        return self::$schemaMemo[$key];
    }

    private static function hasColumnCached(string $table, string $column): bool
    {
        $key = DB::getDefaultConnection().':col:'.$table.':'.$column;
        if (! array_key_exists($key, self::$schemaMemo)) {
            self::$schemaMemo[$key] = Schema::hasColumn($table, $column);
        }

        return self::$schemaMemo[$key];
    }

    public static function extraCreditPacksCatalog(): array
    {
        return array_values(self::EXTRA_CREDIT_PACKS);
    }

    /**
     * Resolve authoritative monthly AI credits for a role + tier (prefers DB `platform_subscription_plans.monthly_ai_credits`).
     */
    public function resolvePlanMonthlyCredits(string $role, string $tier): int
    {
        $role = strtolower(trim($role));
        $tier = strtolower(trim($tier));

        if ($role === 'center') {
            return 0;
        }

        $fallback = (int) (self::PLAN_MONTHLY_CREDITS[$role][$tier] ?? 0);

        if (self::hasTableCached('platform_subscription_plans') && self::hasColumnCached('platform_subscription_plans', 'monthly_ai_credits')) {
            $dbCredits = PlatformSubscriptionPlan::query()
                ->where('target_role', $role)
                ->where('tier_key', $tier)
                ->where('is_active', true)
                ->value('monthly_ai_credits');

            if ($dbCredits !== null) {
                return max(0, (int) $dbCredits);
            }
        }

        return $fallback;
    }

    /**
     * Calculate exact AI credits for an audio/video duration in seconds (1 credit = 1 minute).
     */
    public static function calculateAudioCredits(int $durationSeconds): float
    {
        if ($durationSeconds <= 0) {
            return self::CREDITS_PER_AUDIO_MINUTE;
        }

        $minutes = $durationSeconds / 60.0;

        return max(self::MIN_AI_ACTION_CREDITS, round($minutes * self::CREDITS_PER_AUDIO_MINUTE, 2));
    }

    /**
     * Calculate exact AI credits for a text word count (100 words = 0.13 credit, minimum 0.13).
     */
    public static function calculateTextCredits(int $wordCount): float
    {
        $safeWords = max(1, $wordCount);

        return max(self::MIN_AI_ACTION_CREDITS, round(($safeWords / 100.0) * self::CREDITS_PER_100_WORDS, 2));
    }

    /**
     * Unicode-safe word counter supporting Arabic and English text.
     */
    public static function countWords(string $text): int
    {
        $clean = trim(strip_tags($text));
        if ($clean === '') {
            return 0;
        }

        $count = preg_match_all('/[\p{L}\p{N}]+/u', $clean);

        return is_int($count) ? $count : 0;
    }

    /**
     * Count total words across an array of transcript segments or text items.
     *
     * @param  array<int, mixed>  $segments
     */
    public static function countWordsInSegments(array $segments): int
    {
        $total = 0;
        foreach ($segments as $seg) {
            if (is_string($seg)) {
                $total += self::countWords($seg);
            } elseif (is_array($seg)) {
                $text = (string) ($seg['text'] ?? $seg['text_ar'] ?? $seg['text_en'] ?? $seg['question'] ?? '');
                $total += self::countWords($text);
                if (! empty($seg['explanation'])) {
                    $total += self::countWords((string) $seg['explanation']);
                }
            }
        }

        return $total;
    }

    /**
     * Resolve a user's active plan tier for credit syncing.
     */
    protected function resolveUserPlanInfo(User $user): array
    {
        $role = $user->role instanceof UserRole ? $user->role->value : strtolower((string) $user->role);

        if ($role === 'student') {
            $tier = app(StudentBillingService::class)->resolveActivePlanTier($user)->value;

            return ['role' => 'student', 'tier' => $tier, 'monthlyCredits' => $this->resolvePlanMonthlyCredits('student', $tier)];
        }

        if ($role === 'teacher') {
            $tier = app(TeacherBillingService::class)->resolveActivePlanTier($user)->value;

            return ['role' => 'teacher', 'tier' => $tier, 'monthlyCredits' => $this->resolvePlanMonthlyCredits('teacher', $tier)];
        }

        return ['role' => $role, 'tier' => 'free', 'monthlyCredits' => 0];
    }

    /**
     * Ensure the user has an up-to-date AI credit wallet (handles first creation, plan sync, and 30-day cycle resets).
     */
    public function getOrSyncWallet(User $user): UserAiCreditWallet
    {
        $planInfo = $this->resolveUserPlanInfo($user);
        $tier = $planInfo['tier'];
        $monthlyCredits = (float) $planInfo['monthlyCredits'];
        $now = Carbon::now();

        /** @var UserAiCreditWallet|null $wallet */
        $wallet = UserAiCreditWallet::where('user_id', $user->id)->first();

        if (! $wallet) {
            $wallet = UserAiCreditWallet::create([
                'user_id' => $user->id,
                'plan_tier' => $tier,
                'plan_credits_total' => $monthlyCredits,
                'plan_credits_used' => 0.0,
                'extra_credits_balance' => 0.0,
                'extra_credits_used_cycle' => 0.0,
                'lifetime_credits_used' => 0.0,
                'cycle_starts_at' => $now,
                'cycle_resets_at' => $now->copy()->addDays(30),
            ]);

            if ($monthlyCredits > 0) {
                $this->recordTransaction($wallet, [
                    'type' => AiCreditTransaction::TYPE_PLAN_GRANT,
                    'amount' => $monthlyCredits,
                    'plan_credits_delta' => $monthlyCredits,
                    'unit_type' => 'plan',
                    'unit_value' => $monthlyCredits,
                    'description_ar' => "رصيد كريدت الباقة الشهري ({$tier})",
                    'description_en' => "Monthly plan credit allowance ({$tier})",
                ]);
            }

            return $wallet;
        }

        // Check if 30-day credit cycle expired (e.g. for Term/Annual subscriptions or renewed monthly plans)
        if ($wallet->cycle_resets_at && $wallet->cycle_resets_at->isPast()) {
            $wallet->update([
                'plan_tier' => $tier,
                'plan_credits_total' => $monthlyCredits,
                'plan_credits_used' => 0.0,
                'extra_credits_used_cycle' => 0.0,
                'cycle_starts_at' => $now,
                'cycle_resets_at' => $now->copy()->addDays(30),
                'warning_80_sent_cycle' => null,
                'exhausted_sent_cycle' => null,
            ]);

            if ($monthlyCredits > 0) {
                $this->recordTransaction($wallet->fresh(), [
                    'type' => AiCreditTransaction::TYPE_CYCLE_RESET,
                    'amount' => $monthlyCredits,
                    'plan_credits_delta' => $monthlyCredits,
                    'unit_type' => 'plan',
                    'unit_value' => $monthlyCredits,
                    'description_ar' => 'تجديد رصيد الكريدت الشهري للباقة',
                    'description_en' => 'Monthly plan AI credits renewed',
                ]);
            }

            return $wallet->fresh();
        }

        // Sync if plan tier changed (e.g., upgraded from Free -> Plus/Pro or expired -> Free)
        if ($wallet->plan_tier !== $tier) {
            if ($monthlyCredits > (float) $wallet->plan_credits_total) {
                // Upgrade: grant new tier allowance & start fresh 30-day cycle while keeping extra credits
                $wallet->update([
                    'plan_tier' => $tier,
                    'plan_credits_total' => $monthlyCredits,
                    'plan_credits_used' => 0.0,
                    'extra_credits_used_cycle' => 0.0,
                    'cycle_starts_at' => $now,
                    'cycle_resets_at' => $now->copy()->addDays(30),
                    'warning_80_sent_cycle' => null,
                    'exhausted_sent_cycle' => null,
                ]);

                $this->recordTransaction($wallet->fresh(), [
                    'type' => AiCreditTransaction::TYPE_PLAN_GRANT,
                    'amount' => $monthlyCredits,
                    'plan_credits_delta' => $monthlyCredits,
                    'unit_type' => 'plan',
                    'unit_value' => $monthlyCredits,
                    'description_ar' => "تفعيل رصيد كريدت باقة {$tier} ({$monthlyCredits} كريدت)",
                    'description_en' => "Activated {$tier} plan AI credits ({$monthlyCredits} credits)",
                ]);
            } else {
                // Downgrade / expiry to Free: zero plan allowance, preserve purchased extra_credits_balance
                $wallet->update([
                    'plan_tier' => $tier,
                    'plan_credits_total' => $monthlyCredits,
                    'plan_credits_used' => min((float) $wallet->plan_credits_used, $monthlyCredits),
                ]);
            }

            return $wallet->fresh();
        }

        // Live sync if Super Admin changed monthly_ai_credits on the user's current plan tier
        if (abs((float) $wallet->plan_credits_total - $monthlyCredits) > 0.001) {
            $oldTotal = (float) $wallet->plan_credits_total;
            $updates = [
                'plan_credits_total' => $monthlyCredits,
                'plan_credits_used' => min((float) $wallet->plan_credits_used, $monthlyCredits),
            ];
            if ($monthlyCredits > $oldTotal) {
                $updates['warning_80_sent_cycle'] = null;
                $updates['exhausted_sent_cycle'] = null;
            }
            $wallet->update($updates);

            return $wallet->fresh();
        }

        return $wallet;
    }

    /**
     * Propagate a Super Admin change to `monthly_ai_credits` immediately to all existing wallets on that role + tier.
     */
    public function syncWalletsForPlan(string $role, string $tier, int $newMonthlyCredits): int
    {
        $role = strtolower(trim($role));
        $tier = strtolower(trim($tier));
        if (! in_array($role, ['student', 'teacher'], true) || ! self::hasTableCached('user_ai_credit_wallets')) {
            return 0;
        }

        $safeCredits = max(0, $newMonthlyCredits);
        $userIds = User::query()
            ->where('role', $role)
            ->pluck('id');

        if ($userIds->isEmpty()) {
            return 0;
        }

        $wallets = UserAiCreditWallet::query()
            ->whereIn('user_id', $userIds)
            ->where('plan_tier', $tier)
            ->get();

        $updatedCount = 0;
        foreach ($wallets as $wallet) {
            $oldTotal = (float) $wallet->plan_credits_total;
            if (abs($oldTotal - (float) $safeCredits) <= 0.001) {
                continue;
            }
            $updates = [
                'plan_credits_total' => (float) $safeCredits,
                'plan_credits_used' => min((float) $wallet->plan_credits_used, (float) $safeCredits),
            ];
            if ($safeCredits > $oldTotal) {
                $updates['warning_80_sent_cycle'] = null;
                $updates['exhausted_sent_cycle'] = null;
            }
            $wallet->update($updates);
            $updatedCount++;
        }

        return $updatedCount;
    }

    /**
     * Explicitly reset/grant monthly credits when a subscription is activated, approved, or cancelled.
     */
    public function syncPlanCreditsOnSubscriptionChange(User $user, string $role, string $newTier, ?Carbon $startsAt = null): UserAiCreditWallet
    {
        $monthlyCredits = (float) $this->resolvePlanMonthlyCredits($role, $newTier);
        $now = $startsAt ? $startsAt->copy() : Carbon::now();

        return $this->transaction(function () use ($user, $newTier, $monthlyCredits, $now): UserAiCreditWallet {
            /** @var UserAiCreditWallet $wallet */
            $wallet = UserAiCreditWallet::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'plan_tier' => $newTier,
                    'plan_credits_total' => 0.0,
                    'plan_credits_used' => 0.0,
                    'extra_credits_balance' => 0.0,
                    'extra_credits_used_cycle' => 0.0,
                    'lifetime_credits_used' => 0.0,
                    'cycle_starts_at' => $now,
                    'cycle_resets_at' => $now->copy()->addDays(30),
                ]
            );

            $wallet = UserAiCreditWallet::where('id', $wallet->id)->lockForUpdate()->firstOrFail();

            $wallet->update([
                'plan_tier' => $newTier,
                'plan_credits_total' => $monthlyCredits,
                'plan_credits_used' => 0.0,
                'extra_credits_used_cycle' => 0.0,
                'cycle_starts_at' => $now,
                'cycle_resets_at' => $now->copy()->addDays(30),
                'warning_80_sent_cycle' => null,
                'exhausted_sent_cycle' => null,
            ]);

            if ($monthlyCredits > 0) {
                $this->recordTransaction($wallet->fresh(), [
                    'type' => AiCreditTransaction::TYPE_PLAN_GRANT,
                    'amount' => $monthlyCredits,
                    'plan_credits_delta' => $monthlyCredits,
                    'unit_type' => 'plan',
                    'unit_value' => $monthlyCredits,
                    'description_ar' => "رصيد اشتراك باقة {$newTier} الشهري ({$monthlyCredits} كريدت)",
                    'description_en' => "Monthly AI credits granted for {$newTier} plan ({$monthlyCredits} credits)",
                ]);
            }

            return $wallet->fresh();
        });
    }

    /**
     * Quick check whether a user currently has an active paid plan AND available AI credits.
     * SECURITY: Fails closed if schema is missing, user is Center, or user is on Free tier.
     */
    public function hasAvailableCredits(User $user): bool
    {
        if (! $user->isStudent() && ! $user->isTeacher()) {
            return false;
        }

        if (! self::hasTableCached('user_ai_credit_wallets')) {
            return false;
        }

        $planInfo = $this->resolveUserPlanInfo($user);
        if (! in_array($planInfo['tier'], ['plus', 'pro'], true)) {
            return false;
        }

        $wallet = $this->getOrSyncWallet($user);

        return $wallet->totalRemainingCredits() >= self::MIN_AI_ACTION_CREDITS;
    }

    /**
     * Enforce fail-closed hard stop at plan & credit limits BEFORE launching any AI processing job.
     * Also guards against concurrent multi-tab credit-drain race conditions.
     *
     * @throws HttpResponseException
     */
    public function assertCanStartAi(User $user, float $estimatedCredits = self::MIN_AI_ACTION_CREDITS, string $actionAr = ''): UserAiCreditWallet
    {
        if ($user->isCenter()) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => 'أدوات الذكاء الاصطناعي غير متاحة لحسابات السناتر التعليمية (باقات السنتر إدارية بدون AI).',
                'error_code' => 'AI_NOT_AVAILABLE_FOR_CENTERS',
            ], Response::HTTP_FORBIDDEN));
        }

        if (! $user->isStudent() && ! $user->isTeacher()) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => __('messages.forbidden'),
                'error_code' => 'FORBIDDEN',
            ], Response::HTTP_FORBIDDEN));
        }

        // Fail closed if credits migration hasn't been applied
        if (! self::hasTableCached('user_ai_credit_wallets')) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => 'نظام كريدت الذكاء الاصطناعي غير مهيأ على الخادم حالياً.',
                'error_code' => 'AI_CREDITS_UNAVAILABLE',
            ], Response::HTTP_SERVICE_UNAVAILABLE));
        }

        // Defense-in-depth: AI features strictly require an active paid Plus or Pro subscription
        $planInfo = $this->resolveUserPlanInfo($user);
        if (! in_array($planInfo['tier'], ['plus', 'pro'], true)) {
            $rolePath = $user->isTeacher() ? '/teacher/billing?plan=plus' : '/student/billing?plan=plus';
            $isEn = app()->getLocale() === 'en';

            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => $isEn
                    ? 'AI tools require an active Plus or Pro subscription with AI credits.'
                    : 'أدوات الذكاء الاصطناعي تتطلب اشتراكاً نشطاً في باقة بلس (Plus) أو برو (Pro) مع رصيد كريدت.',
                'error_code' => 'SUBSCRIPTION_REQUIRED',
                'current_plan' => $planInfo['tier'],
                'required_plan' => 'plus',
                'billing_url' => $rolePath,
            ], Response::HTTP_FORBIDDEN));
        }

        $wallet = $this->getOrSyncWallet($user);
        $required = max(self::MIN_AI_ACTION_CREDITS, round($estimatedCredits, 2));

        // Account for in-flight AI jobs to close concurrent multi-tab credit-drain attacks
        $activeJobsCount = 0;
        $reservedCredits = 0.0;
        if (self::hasTableCached('ai_processing_jobs')) {
            $inFlightJobs = AiProcessingJob::query()
                ->where('user_id', $user->id)
                ->whereIn('status', [AiProcessingJob::STATUS_QUEUED, AiProcessingJob::STATUS_PROCESSING])
                ->where('created_at', '>=', now()->subMinutes(20))
                ->get(['id', 'lesson_id', 'converted_lecture_id', 'duration_seconds', 'word_count', 'meta']);

            $activeJobsCount = $inFlightJobs->count();
            foreach ($inFlightJobs as $inFlight) {
                $metaEst = is_array($inFlight->meta)
                    ? ($inFlight->meta['estimatedCredits'] ?? $inFlight->meta['estimated_credits'] ?? null)
                    : null;
                $est = $metaEst !== null
                    ? (float) $metaEst
                    : ((int) ($inFlight->duration_seconds ?? 0) > 0
                        ? self::calculateAudioCredits((int) $inFlight->duration_seconds)
                        : self::MIN_AI_ACTION_CREDITS);
                $reservedCredits += max(self::MIN_AI_ACTION_CREDITS, $est);
            }
        }

        // Prevent concurrent GPU/credit DoS (max 5 active AI jobs per user at once)
        if ($activeJobsCount >= self::MAX_CONCURRENT_AI_JOBS) {
            $isEn = app()->getLocale() === 'en';
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => $isEn
                    ? 'You already have active AI jobs processing. Please wait for them to finish before starting another.'
                    : 'لديك عمليات ذكاء اصطناعي قيد المعالجة حالياً. يرجى انتظار اكتمالها قبل بدء عملية جديدة.',
                'error_code' => 'TOO_MANY_CONCURRENT_AI_JOBS',
                'ai_credits' => $this->formatCompactWallet($wallet),
            ], Response::HTTP_TOO_MANY_REQUESTS));
        }

        $remaining = $wallet->totalRemainingCredits();
        $effectiveAvailable = max(0.0, round($remaining - $reservedCredits, 2));

        if ($remaining <= 0.0 || $effectiveAvailable + 0.001 < $required) {
            $rolePath = $user->isTeacher() ? '/teacher/billing?topup=1' : '/student/billing?topup=1';
            $isEn = app()->getLocale() === 'en';
            $message = $remaining <= 0.0
                ? ($isEn
                    ? 'You have 0 AI credits remaining. Purchase an extra credit pack or upgrade your plan to continue.'
                    : 'رصيدك من كريدت الذكاء الاصطناعي انتهى (0 كريدت متبقٍ). اشحن كريدت إضافي لباقتك أو رقّ باقتك للمتابعة.')
                : ($isEn
                    ? "Insufficient AI credits ({$effectiveAvailable} available, {$required} required). Add extra credits or upgrade your plan."
                    : "رصيد الكريدت غير كافٍ لهذه العملية (المتاح {$effectiveAvailable} كريدت والمطلوب {$required} كريدت). اشحن كريدت إضافي أو رقّ باقتك.");

            $this->logSecurityEvent('ai.credits.hard_stop', [
                'user_id' => $user->id,
                'remaining_credits' => $remaining,
                'reserved_credits' => $reservedCredits,
                'required_credits' => $required,
                'plan_tier' => $wallet->plan_tier,
                'action' => $actionAr,
            ], 'info');

            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => $message,
                'error_code' => 'INSUFFICIENT_AI_CREDITS',
                'remaining_credits' => $remaining,
                'available_credits' => $effectiveAvailable,
                'required_credits' => $required,
                'usage_percent' => $wallet->usagePercent(),
                'billing_url' => $rolePath,
                'ai_credits' => $this->formatCompactWallet($wallet),
            ], Response::HTTP_PAYMENT_REQUIRED));
        }

        return $wallet;
    }

    /**
     * Atomically deduct consumed AI credits (plan credits first, then extra credits),
     * record an immutable ledger entry, and trigger 80% / 100% notifications when thresholds are crossed.
     *
     * Idempotent by (referenceType, referenceId) so duplicate poll completions never double-charge.
     *
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    public function deductCredits(
        User $user,
        float $credits,
        string $unitType,
        float $unitValue,
        string $descriptionAr,
        string $descriptionEn,
        ?string $referenceType = null,
        ?string $referenceId = null,
        array $meta = []
    ): array {
        $toCharge = max(self::MIN_AI_ACTION_CREDITS, round($credits, 2));

        // Idempotency check to ensure polling never charges twice for the same AI job
        if ($referenceType && $referenceId) {
            $alreadyCharged = AiCreditTransaction::query()
                ->where('user_id', $user->id)
                ->where('type', AiCreditTransaction::TYPE_AI_DEDUCTION)
                ->where('reference_type', $referenceType)
                ->where('reference_id', $referenceId)
                ->first();

            if ($alreadyCharged) {
                $wallet = $this->getOrSyncWallet($user);

                return [
                    'charged' => round(abs((float) $alreadyCharged->amount), 2),
                    'alreadyCharged' => true,
                    'wallet' => $this->formatCompactWallet($wallet),
                ];
            }
        }

        // Ensure wallet exists & is synced to current cycle before locking
        $walletRecord = $this->getOrSyncWallet($user);

        $triggerWarning80 = false;
        $triggerExhausted = false;
        $actualCharged = 0.0;

        /** @var UserAiCreditWallet $updatedWallet */
        $updatedWallet = $this->transaction(function () use (
            $walletRecord,
            $toCharge,
            $unitType,
            $unitValue,
            $descriptionAr,
            $descriptionEn,
            $referenceType,
            $referenceId,
            $meta,
            &$triggerWarning80,
            &$triggerExhausted,
            &$actualCharged
        ): UserAiCreditWallet {
            /** @var UserAiCreditWallet $locked */
            $locked = UserAiCreditWallet::where('id', $walletRecord->id)->lockForUpdate()->firstOrFail();

            $planRem = $locked->planCreditsRemaining();
            $extraRem = max(0.0, (float) $locked->extra_credits_balance);

            $fromPlan = min($planRem, $toCharge);
            $leftover = max(0.0, round($toCharge - $fromPlan, 2));
            $fromExtra = min($extraRem, $leftover);

            // Actual deducted from available balances (clamped at 0; never negative)
            $actualCharged = round($fromPlan + $fromExtra, 2);

            $locked->plan_credits_used = round((float) $locked->plan_credits_used + $fromPlan, 2);
            $locked->extra_credits_balance = max(0.0, round((float) $locked->extra_credits_balance - $fromExtra, 2));
            $locked->extra_credits_used_cycle = round((float) $locked->extra_credits_used_cycle + $fromExtra, 2);
            $locked->lifetime_credits_used = round((float) $locked->lifetime_credits_used + $toCharge, 2);

            $cycleKey = $locked->cycleKey();
            $usagePct = $locked->usagePercent();
            $remainingAfter = $locked->totalRemainingCredits();

            if ($remainingAfter <= 0.0 && $locked->exhausted_sent_cycle !== $cycleKey) {
                $locked->exhausted_sent_cycle = $cycleKey;
                $triggerExhausted = true;
            } elseif ($usagePct >= self::WARNING_THRESHOLD_PERCENT && $remainingAfter > 0.0 && $locked->warning_80_sent_cycle !== $cycleKey) {
                $locked->warning_80_sent_cycle = $cycleKey;
                $triggerWarning80 = true;
            }

            $locked->save();

            $this->recordTransaction($locked, [
                'type' => AiCreditTransaction::TYPE_AI_DEDUCTION,
                'amount' => -$toCharge,
                'plan_credits_delta' => -$fromPlan,
                'extra_credits_delta' => -$fromExtra,
                'cost_egp' => round($toCharge * self::COST_PER_CREDIT_EGP, 2),
                'unit_type' => $unitType,
                'unit_value' => round($unitValue, 2),
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'description_ar' => $descriptionAr,
                'description_en' => $descriptionEn,
                'meta' => array_merge($meta, [
                    'requestedCredits' => $toCharge,
                    'deductedFromPlan' => $fromPlan,
                    'deductedFromExtra' => $fromExtra,
                ]),
            ]);

            return $locked->fresh();
        });

        if ($triggerExhausted) {
            $this->sendThresholdNotification($user, $updatedWallet, true);
        } elseif ($triggerWarning80) {
            $this->sendThresholdNotification($user, $updatedWallet, false);
        }

        return [
            'charged' => $toCharge,
            'actualDeducted' => $actualCharged,
            'alreadyCharged' => false,
            'wallet' => $this->formatCompactWallet($updatedWallet),
        ];
    }

    /**
     * Convenience helper returning the synced compact wallet payload for any student/teacher user.
     *
     * @return array<string, mixed>|null
     */
    public function getCompactWalletForUser(User $user): ?array
    {
        if (! $user->isStudent() && ! $user->isTeacher()) {
            return null;
        }

        if (! self::hasTableCached('user_ai_credit_wallets')) {
            return null;
        }

        return $this->formatCompactWallet($this->getOrSyncWallet($user));
    }

    /**
     * Compact wallet payload embedded in UserResource (/auth/me) and AI job responses.
     *
     * @return array<string, mixed>
     */
    public function formatCompactWallet(UserAiCreditWallet $wallet): array
    {
        $planTotal = round((float) $wallet->plan_credits_total, 2);
        $planUsed = round((float) $wallet->plan_credits_used, 2);
        $planRemaining = $wallet->planCreditsRemaining();
        $extraBalance = round((float) $wallet->extra_credits_balance, 2);
        $usedThisCycle = $wallet->usedThisCycle();
        $remaining = $wallet->totalRemainingCredits();
        $totalBudget = $wallet->totalCycleBudget();
        $usagePct = $wallet->usagePercent();

        return [
            'planTier' => $wallet->plan_tier,
            'planCreditsTotal' => $planTotal,
            'planCreditsUsed' => $planUsed,
            'planCreditsRemaining' => $planRemaining,
            'extraCreditsBalance' => $extraBalance,
            'extraCreditsUsedCycle' => round((float) $wallet->extra_credits_used_cycle, 2),
            'usedThisCycle' => $usedThisCycle,
            'totalBudget' => $totalBudget,
            'remainingCredits' => $remaining,
            'usagePercent' => $usagePct,
            'canPurchaseExtra' => in_array($wallet->plan_tier, ['plus', 'pro'], true),
            'warningThresholdPercent' => self::WARNING_THRESHOLD_PERCENT,
            'isWarning80' => $usagePct >= self::WARNING_THRESHOLD_PERCENT && $remaining > 0.0,
            'isExhausted' => $remaining <= 0.0,
            'lifetimeCreditsUsed' => round((float) $wallet->lifetime_credits_used, 2),
            'cycleStartsAt' => $wallet->cycle_starts_at?->toIso8601String(),
            'cycleResetsAt' => $wallet->cycle_resets_at?->toIso8601String(),
            'costPerCreditEgp' => self::COST_PER_CREDIT_EGP,
            'creditsPer100Words' => self::CREDITS_PER_100_WORDS,
        ];
    }

    /**
     * Compact wallet summary for a user (safe fallback if migrations haven't run).
     *
     * @return array<string, mixed>|null
     */
    public function getCompactSummaryForUser(User $user): ?array
    {
        if (! $user->isStudent() && ! $user->isTeacher()) {
            return null;
        }

        if (! self::hasTableCached('user_ai_credit_wallets')) {
            return null;
        }

        return $this->formatCompactWallet($this->getOrSyncWallet($user));
    }

    /**
     * Full credit wallet summary for Billing views (includes packs, pending/rejected purchase, and recent ledger).
     *
     * @return array<string, mixed>
     */
    public function getFullWalletOverview(User $user): array
    {
        $wallet = $this->getOrSyncWallet($user);
        $compact = $this->formatCompactWallet($wallet);

        $pending = AiCreditPurchase::where('user_id', $user->id)
            ->where('status', AiCreditPurchase::STATUS_PENDING_REVIEW)
            ->latest('id')
            ->first();

        $latestActiveOrPendingId = AiCreditPurchase::where('user_id', $user->id)
            ->whereIn('status', [AiCreditPurchase::STATUS_APPROVED, AiCreditPurchase::STATUS_PENDING_REVIEW])
            ->max('id') ?? 0;

        $rejected = AiCreditPurchase::where('user_id', $user->id)
            ->where('status', AiCreditPurchase::STATUS_REJECTED)
            ->where('id', '>', (int) $latestActiveOrPendingId)
            ->latest('id')
            ->first();

        $recentTransactions = AiCreditTransaction::where('user_id', $user->id)
            ->latest('id')
            ->limit(25)
            ->get()
            ->map(fn (AiCreditTransaction $tx) => $tx->toFrontendArray())
            ->values()
            ->all();

        return array_merge($compact, [
            'packs' => self::extraCreditPacksCatalog(),
            'pendingPurchase' => $this->formatCreditPurchase($pending),
            'latestRejectedPurchase' => $this->formatCreditPurchase($rejected),
            'recentTransactions' => $recentTransactions,
        ]);
    }

    /* =========================================================================
       MANUAL EXTRA CREDIT PACK PURCHASES (INSTAPAY / VODAFONE CASH + RECEIPT)
       ========================================================================= */

    /**
     * Submit an extra AI credit pack purchase request (150 cr / 69 EGP or 600 cr / 249 EGP).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function submitCreditPurchase(User $user, array $data): array
    {
        if (! $user->isStudent() && ! $user->isTeacher()) {
            throw ValidationException::withMessages([
                'pack_key' => ['شراء الكريدت الإضافي متاح لحسابات الطلاب والمعلمين فقط.'],
            ]);
        }

        $planInfo = $this->resolveUserPlanInfo($user);
        if (! in_array($planInfo['tier'], ['plus', 'pro'], true)) {
            throw ValidationException::withMessages([
                'plan_tier' => ['شحن الكريدت الإضافي متاح كإضافة ضمن باقات بلس (Plus) أو برو (Pro) فقط. يرجى الاشتراك في إحدى الباقات المدفوعة أولاً.'],
            ]);
        }

        $role = $user->isTeacher() ? 'teacher' : 'student';
        $packKey = strtolower(trim((string) ($data['pack_key'] ?? $data['packKey'] ?? '')));
        $pack = self::EXTRA_CREDIT_PACKS[$packKey] ?? null;

        if (! $pack) {
            throw ValidationException::withMessages([
                'pack_key' => ['باقة الكريدت المختارة غير صالحة. الباقات المتاحة: 150 كريدت (69 ج.م) أو 600 كريدت (249 ج.م).'],
            ]);
        }

        $existingPending = AiCreditPurchase::where('user_id', $user->id)
            ->where('status', AiCreditPurchase::STATUS_PENDING_REVIEW)
            ->latest('id')
            ->first();

        if ($existingPending) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => 'لديك طلب شراء كريدت إضافي قيد المراجعة حالياً. يرجى انتظار اعتماد الإدارة أو إلغاء الطلب المعلّق أولاً.',
                'error_code' => 'PENDING_CREDIT_PURCHASE_EXISTS',
                'pending_purchase' => $this->formatCreditPurchase($existingPending),
            ], Response::HTTP_CONFLICT));
        }

        $basePrice = (float) $pack['priceEgp'];
        $paymentMethodRaw = strtolower(trim((string) ($data['payment_method'] ?? PaymentMethod::VODAFONE->value)));
        $paymentMethod = PaymentMethod::tryFrom($paymentMethodRaw) ?? PaymentMethod::VODAFONE;

        $transactionRef = trim(strip_tags((string) ($data['transaction_ref'] ?? $data['transaction_reference'] ?? '')));
        $senderRefParts = array_filter([
            ! empty($data['sender_phone']) ? trim(strip_tags((string) $data['sender_phone'])) : null,
            ! empty($data['sender_ipa']) ? trim(strip_tags((string) $data['sender_ipa'])) : null,
            $transactionRef !== '' ? $transactionRef : null,
        ]);
        $senderReference = ! empty($senderRefParts) ? implode(' | ', $senderRefParts) : null;

        /** @var UploadedFile|null $receiptFile */
        $receiptFile = ($data['receipt_file'] ?? null) instanceof UploadedFile ? $data['receipt_file'] : null;

        $result = $this->transaction(function () use (
            $user,
            $role,
            $pack,
            $basePrice,
            $paymentMethod,
            $transactionRef,
            $senderReference,
            $receiptFile,
            $data
        ): array {
            $discountAmount = 0.0;
            $appliedCoupon = null;

            if (! empty($data['coupon_code'])) {
                $code = strtoupper(trim(strip_tags((string) $data['coupon_code'])));
                /** @var DiscountCoupon|null $coupon */
                $coupon = DiscountCoupon::where('code', $code)->lockForUpdate()->first();
                if (! $coupon || ! $coupon->isValid($basePrice)) {
                    throw ValidationException::withMessages([
                        'coupon_code' => ['كود الخصم غير صالح أو منتهي الصلاحية.'],
                    ]);
                }
                $discountAmount = $coupon->calculateDiscount($basePrice);
                $appliedCoupon = $coupon->code;
                $coupon->increment('used_count');
            }

            $finalAmount = max(0.0, round($basePrice - $discountAmount, 2));
            $requiresApproval = $finalAmount > 0.0;

            if ($requiresApproval) {
                if (mb_strlen($transactionRef) < 3) {
                    throw ValidationException::withMessages([
                        'transaction_ref' => ['يرجى إدخال كود العملية / الرقم المرجعي للتحويل (3 أحرف على الأقل).'],
                    ]);
                }
                if (! $receiptFile) {
                    throw ValidationException::withMessages([
                        'receipt' => ['يرجى إرفاق صورة أو ملف إيصال التحويل ليتم مراجعته واعتماده من الإدارة.'],
                    ]);
                }
            }

            $receiptMeta = $receiptFile
                ? $this->receiptService->storeReceipt($receiptFile, $role, (int) $user->id)
                : null;

            $invoiceNumber = $role === 'teacher'
                ? TeacherInvoice::generateUniqueInvoiceNumber()
                : StudentInvoice::generateUniqueInvoiceNumber();

            /** @var AiCreditPurchase $purchase */
            $purchase = AiCreditPurchase::create([
                'user_id' => $user->id,
                'role' => $role,
                'pack_key' => $pack['key'],
                'credits_amount' => (int) $pack['credits'],
                'base_amount_egp' => $basePrice,
                'discount_amount_egp' => $discountAmount,
                'amount_egp' => $finalAmount,
                'coupon_code' => $appliedCoupon,
                'payment_method' => $requiresApproval ? $paymentMethod->value : 'free_promo',
                'transaction_reference' => $transactionRef !== '' ? $transactionRef : null,
                'sender_reference' => $senderReference,
                'receipt_path' => $receiptMeta['path'] ?? null,
                'receipt_disk' => $receiptMeta['disk'] ?? 'local',
                'receipt_original_name' => $receiptMeta['original_name'] ?? null,
                'receipt_mime_type' => $receiptMeta['mime_type'] ?? null,
                'invoice_number' => $invoiceNumber,
                'status' => $requiresApproval ? AiCreditPurchase::STATUS_PENDING_REVIEW : AiCreditPurchase::STATUS_APPROVED,
                'reviewed_at' => $requiresApproval ? null : now(),
            ]);

            $descAr = "شراء {$pack['nameAr']} ({$pack['credits']} كريدت AI)";
            $descEn = "Purchase {$pack['nameEn']} ({$pack['credits']} AI Credits)";

            if ($role === 'teacher') {
                TeacherInvoice::create([
                    'invoice_number' => $invoiceNumber,
                    'teacher_id' => $user->id,
                    'subscription_id' => null,
                    'description_ar' => $descAr,
                    'description_en' => $descEn,
                    'base_amount_egp' => $basePrice,
                    'discount_amount_egp' => $discountAmount,
                    'final_amount_egp' => $finalAmount,
                    'coupon_code' => $appliedCoupon,
                    'payment_method' => $paymentMethod,
                    'sender_reference' => $senderReference,
                    'transaction_reference' => $transactionRef !== '' ? $transactionRef : null,
                    'receipt_path' => $receiptMeta['path'] ?? null,
                    'status' => $requiresApproval ? InvoiceStatus::PENDING : InvoiceStatus::PAID,
                    'paid_at' => $requiresApproval ? null : now(),
                ]);
            } else {
                StudentInvoice::create([
                    'invoice_number' => $invoiceNumber,
                    'student_id' => $user->id,
                    'subscription_id' => null,
                    'description_ar' => $descAr,
                    'description_en' => $descEn,
                    'base_amount_egp' => $basePrice,
                    'discount_amount_egp' => $discountAmount,
                    'final_amount_egp' => $finalAmount,
                    'coupon_code' => $appliedCoupon,
                    'payment_method' => $paymentMethod,
                    'sender_reference' => $senderReference,
                    'transaction_reference' => $transactionRef !== '' ? $transactionRef : null,
                    'receipt_path' => $receiptMeta['path'] ?? null,
                    'status' => $requiresApproval ? InvoiceStatus::PENDING : InvoiceStatus::PAID,
                    'paid_at' => $requiresApproval ? null : now(),
                ]);
            }

            if (! $requiresApproval) {
                $this->applyApprovedTopupToWallet($user, $purchase);
            }

            $this->logSecurityEvent(
                $requiresApproval ? 'ai.credits.purchase_submitted' : 'ai.credits.purchase_activated',
                [
                    'user_id' => $user->id,
                    'role' => $role,
                    'pack_key' => $pack['key'],
                    'credits' => $pack['credits'],
                    'amount_egp' => $finalAmount,
                    'purchase_uuid' => $purchase->uuid,
                ],
                'info',
                $purchase
            );

            return [
                'purchase' => $this->formatCreditPurchase($purchase),
                'requiresApproval' => $requiresApproval,
                'status' => $purchase->status,
                'aiCredits' => $this->getFullWalletOverview($user),
                'messageAr' => $requiresApproval
                    ? "تم إرسال طلب شراء {$pack['nameAr']} وإيصال الدفع للمراجعة — سيتم إضافة {$pack['credits']} كريدت فور اعتماد الإدارة."
                    : "تم إضافة {$pack['credits']} كريدت إضافي إلى رصيدك فوراً!",
            ];
        });

        if (! empty($result['requiresApproval']) && ! empty($result['purchase']['id'])) {
            app(AdminNotificationService::class)->notifySubscriptionRequest(
                $role,
                $user,
                (string) $result['purchase']['id'],
                $pack['nameAr'],
                $pack['nameEn'],
                (float) ($result['purchase']['amountEgp'] ?? $basePrice),
                $paymentMethod->value,
            );
        }

        return $result;
    }

    /**
     * Cancel user's own pending credit purchase request.
     *
     * @return array<string, mixed>
     */
    public function cancelPendingCreditPurchase(User $user): array
    {
        $cancelledUuid = null;

        $result = $this->transaction(function () use ($user, &$cancelledUuid): array {
            /** @var AiCreditPurchase|null $pending */
            $pending = AiCreditPurchase::where('user_id', $user->id)
                ->where('status', AiCreditPurchase::STATUS_PENDING_REVIEW)
                ->latest('id')
                ->first();

            if (! $pending) {
                throw ValidationException::withMessages([
                    'purchase' => ['لا يوجد طلب شراء كريدت معلّق لإلغائه.'],
                ]);
            }

            $cancelledUuid = $pending->uuid;
            $pending->update(['status' => AiCreditPurchase::STATUS_CANCELLED]);

            if ($pending->invoice_number) {
                if ($pending->role === 'teacher') {
                    TeacherInvoice::where('invoice_number', $pending->invoice_number)
                        ->where('status', InvoiceStatus::PENDING->value)
                        ->update(['status' => InvoiceStatus::FAILED->value]);
                } else {
                    StudentInvoice::where('invoice_number', $pending->invoice_number)
                        ->where('status', InvoiceStatus::PENDING->value)
                        ->update(['status' => InvoiceStatus::FAILED->value]);
                }
            }

            if (! empty($pending->coupon_code)) {
                DiscountCoupon::where('code', $pending->coupon_code)
                    ->where('used_count', '>', 0)
                    ->decrement('used_count');
            }

            return [
                'aiCredits' => $this->getFullWalletOverview($user),
                'messageAr' => 'تم إلغاء طلب شراء الكريدت الإضافي المعلّق بنجاح.',
            ];
        });

        if ($cancelledUuid) {
            app(AdminNotificationService::class)->resolveSubscriptionAlarm($cancelledUuid);
        }

        return $result;
    }

    /* =========================================================================
       SUPER ADMIN CREDIT PURCHASE APPROVAL QUEUE
       ========================================================================= */

    /**
     * List extra AI credit top-up requests for Super Admin review.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function listAdminCreditPurchases(array $filters = []): array
    {
        $perPage = min(max((int) ($filters['per_page'] ?? 20), 1), 100);
        $status = isset($filters['status']) ? strtolower(trim((string) $filters['status'])) : 'pending_review';
        $role = isset($filters['role']) ? strtolower(trim((string) $filters['role'])) : null;
        $search = isset($filters['search']) ? trim((string) $filters['search']) : null;

        $query = AiCreditPurchase::query()
            ->with(['user:id,name,email,phone', 'reviewer:id,name'])
            ->orderByRaw("CASE WHEN status = 'pending_review' THEN 0 ELSE 1 END")
            ->latest('id');

        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        if ($role && in_array($role, ['student', 'teacher'], true)) {
            $query->where('role', $role);
        }

        if ($search !== null && $search !== '') {
            $safe = addcslashes($search, '%_\\');
            $query->where(function ($q) use ($safe): void {
                $q->where('transaction_reference', 'like', "%{$safe}%")
                    ->orWhere('sender_reference', 'like', "%{$safe}%")
                    ->orWhere('invoice_number', 'like', "%{$safe}%")
                    ->orWhereHas('user', function ($uq) use ($safe): void {
                        $uq->where('name', 'like', "%{$safe}%")
                            ->orWhere('email', 'like', "%{$safe}%")
                            ->orWhere('phone', 'like', "%{$safe}%");
                    });
            });
        }

        /** @var LengthAwarePaginator $paginator */
        $paginator = $query->paginate($perPage);

        $items = collect($paginator->items())->map(function (AiCreditPurchase $p): array {
            $pack = self::EXTRA_CREDIT_PACKS[$p->pack_key] ?? null;
            $pmEnum = PaymentMethod::tryFrom((string) $p->payment_method);

            return [
                'id' => $p->uuid,
                'role' => $p->role,
                'userId' => (int) $p->user_id,
                'userName' => (string) ($p->user?->name ?? ''),
                'userEmail' => (string) ($p->user?->email ?? ''),
                'userPhone' => (string) ($p->user?->phone ?? ''),
                'packKey' => $p->pack_key,
                'packNameAr' => $pack['nameAr'] ?? "{$p->credits_amount} كريدت إضافي",
                'packNameEn' => $pack['nameEn'] ?? "{$p->credits_amount} Extra Credits",
                'creditsAmount' => (int) $p->credits_amount,
                'baseAmountEgp' => round((float) $p->base_amount_egp, 2),
                'discountAmountEgp' => round((float) $p->discount_amount_egp, 2),
                'amountEgp' => round((float) $p->amount_egp, 2),
                'couponCode' => $p->coupon_code,
                'invoiceNumber' => $p->invoice_number,
                'paymentMethod' => (string) $p->payment_method,
                'paymentMethodLabelAr' => $pmEnum?->label() ?? (string) $p->payment_method,
                'transactionReference' => $p->transaction_reference,
                'senderReference' => $p->sender_reference,
                'hasReceipt' => ! empty($p->receipt_path),
                'receiptUrl' => $this->receiptService->signedUrl('credit', (string) $p->uuid, $p->receipt_path),
                'receiptOriginalName' => $p->receipt_original_name,
                'receiptMimeType' => $p->receipt_mime_type,
                'status' => $p->status,
                'rejectionReason' => $p->rejection_reason,
                'submittedAt' => $p->created_at?->toIso8601String(),
                'submittedDate' => $p->created_at?->format('Y-m-d H:i'),
                'reviewedAt' => $p->reviewed_at?->toIso8601String(),
                'reviewerName' => $p->reviewer?->name,
            ];
        })->values()->all();

        return [
            'summary' => [
                'pendingCount' => (int) AiCreditPurchase::where('status', AiCreditPurchase::STATUS_PENDING_REVIEW)->count(),
                'pendingAmountEgp' => round((float) AiCreditPurchase::where('status', AiCreditPurchase::STATUS_PENDING_REVIEW)->sum('amount_egp'), 2),
                'approvedCount' => (int) AiCreditPurchase::where('status', AiCreditPurchase::STATUS_APPROVED)->count(),
                'approvedCreditsTotal' => (int) AiCreditPurchase::where('status', AiCreditPurchase::STATUS_APPROVED)->sum('credits_amount'),
                'rejectedCount' => (int) AiCreditPurchase::where('status', AiCreditPurchase::STATUS_REJECTED)->count(),
            ],
            'items' => $items,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
                'has_more' => $paginator->hasMorePages(),
            ],
        ];
    }

    /**
     * Atomically approve a pending extra credit top-up request and credit the user's wallet.
     *
     * @return array<string, mixed>
     */
    public function approveCreditPurchase(User $admin, string $uuid): array
    {
        $targetUser = null;
        $creditsAdded = 0;

        $result = $this->transaction(function () use ($admin, $uuid, &$targetUser, &$creditsAdded): array {
            /** @var AiCreditPurchase $purchase */
            $purchase = AiCreditPurchase::where('uuid', $uuid)->lockForUpdate()->firstOrFail();

            if ($purchase->status !== AiCreditPurchase::STATUS_PENDING_REVIEW) {
                throw new HttpResponseException(response()->json([
                    'success' => false,
                    'message' => 'تمت معالجة طلب شحن الكريدت هذا مسبقاً.',
                    'error_code' => 'CREDIT_PURCHASE_ALREADY_PROCESSED',
                ], Response::HTTP_CONFLICT));
            }

            $now = Carbon::now();
            $purchase->update([
                'status' => AiCreditPurchase::STATUS_APPROVED,
                'reviewed_by' => $admin->id,
                'reviewed_at' => $now,
                'rejection_reason' => null,
            ]);

            if ($purchase->invoice_number) {
                if ($purchase->role === 'teacher') {
                    TeacherInvoice::where('invoice_number', $purchase->invoice_number)->update([
                        'status' => InvoiceStatus::PAID->value,
                        'paid_at' => $now,
                        'rejection_reason' => null,
                    ]);
                } else {
                    StudentInvoice::where('invoice_number', $purchase->invoice_number)->update([
                        'status' => InvoiceStatus::PAID->value,
                        'paid_at' => $now,
                        'rejection_reason' => null,
                    ]);
                }
            }

            /** @var User $owner */
            $owner = User::findOrFail($purchase->user_id);
            $targetUser = $owner;
            $creditsAdded = (int) $purchase->credits_amount;

            $wallet = $this->applyApprovedTopupToWallet($owner, $purchase);

            $this->logSecurityEvent('admin.credit_purchase.approved', [
                'admin_id' => $admin->id,
                'purchase_uuid' => $purchase->uuid,
                'user_id' => $owner->id,
                'credits_added' => $creditsAdded,
                'amount_egp' => (float) $purchase->amount_egp,
            ], 'info', $purchase);

            return [
                'id' => $purchase->uuid,
                'status' => $purchase->status,
                'creditsAdded' => $creditsAdded,
                'amountEgp' => (float) $purchase->amount_egp,
                'newRemainingCredits' => $wallet->totalRemainingCredits(),
            ];
        });

        app(PlatformSettingsService::class)->bumpCacheEpoch();
        app(AdminNotificationService::class)->resolveSubscriptionAlarm((string) $result['id']);

        if ($targetUser instanceof User) {
            if ($targetUser->isTeacher()) {
                app(TeacherNotificationService::class)->notify($targetUser->id, TeacherNotificationType::SUBSCRIPTION_STATUS_UPDATED, [
                    'title_ar' => "تم شحن {$creditsAdded} كريدت ذكاء اصطناعي بنجاح",
                    'title_en' => "{$creditsAdded} Extra AI Credits Added",
                    'body_ar' => "تمت الموافقة على طلب شحن الكريدت وإضافة {$creditsAdded} كريدت إضافي إلى رصيدك الآن.",
                    'body_en' => "Your extra credits purchase was approved and {$creditsAdded} credits are now in your balance.",
                    'action_url' => '/teacher/billing',
                    'actor_name' => 'إدارة منصة متفوّق',
                    'priority' => 'urgent',
                    'dedupe_key' => "t-cr-ok:{$result['id']}",
                ]);
            } elseif ($targetUser->isStudent()) {
                app(StudentNotificationService::class)->notify($targetUser->id, StudentNotificationType::SUBSCRIPTION_STATUS, [
                    'title_ar' => "تم شحن {$creditsAdded} كريدت ذكاء اصطناعي بنجاح",
                    'title_en' => "{$creditsAdded} Extra AI Credits Added",
                    'body_ar' => "تمت الموافقة على طلب شحن الكريدت وإضافة {$creditsAdded} كريدت إضافي إلى رصيدك الآن.",
                    'body_en' => "Your extra credits purchase was approved and {$creditsAdded} credits are now in your balance.",
                    'action_url' => '/student/billing',
                    'actor_name' => 'إدارة منصة متفوّق',
                    'dedupe_key' => "s-cr-ok:{$result['id']}",
                ]);
            }
        }

        return $result;
    }

    /**
     * Atomically reject a pending extra credit top-up request with reason.
     *
     * @return array<string, mixed>
     */
    public function rejectCreditPurchase(User $admin, string $uuid, string $reason): array
    {
        $cleanReason = mb_substr(trim(strip_tags($reason)), 0, 500);
        if (mb_strlen($cleanReason) < 3) {
            throw ValidationException::withMessages([
                'reason' => ['يرجى توضيح سبب رفض طلب شحن الكريدت (3 أحرف على الأقل).'],
            ]);
        }

        $targetUser = null;

        $result = $this->transaction(function () use ($admin, $uuid, $cleanReason, &$targetUser): array {
            /** @var AiCreditPurchase $purchase */
            $purchase = AiCreditPurchase::where('uuid', $uuid)->lockForUpdate()->firstOrFail();

            if ($purchase->status !== AiCreditPurchase::STATUS_PENDING_REVIEW) {
                throw new HttpResponseException(response()->json([
                    'success' => false,
                    'message' => 'تمت معالجة طلب شحن الكريدت هذا مسبقاً.',
                    'error_code' => 'CREDIT_PURCHASE_ALREADY_PROCESSED',
                ], Response::HTTP_CONFLICT));
            }

            $purchase->update([
                'status' => AiCreditPurchase::STATUS_REJECTED,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'rejection_reason' => $cleanReason,
            ]);

            if ($purchase->invoice_number) {
                if ($purchase->role === 'teacher') {
                    TeacherInvoice::where('invoice_number', $purchase->invoice_number)->update([
                        'status' => InvoiceStatus::FAILED->value,
                        'rejection_reason' => $cleanReason,
                    ]);
                } else {
                    StudentInvoice::where('invoice_number', $purchase->invoice_number)->update([
                        'status' => InvoiceStatus::FAILED->value,
                        'rejection_reason' => $cleanReason,
                    ]);
                }
            }

            if (! empty($purchase->coupon_code)) {
                DiscountCoupon::where('code', $purchase->coupon_code)
                    ->where('used_count', '>', 0)
                    ->decrement('used_count');
            }

            $targetUser = User::find($purchase->user_id);

            $this->logSecurityEvent('admin.credit_purchase.rejected', [
                'admin_id' => $admin->id,
                'purchase_uuid' => $purchase->uuid,
                'reason' => $cleanReason,
            ], 'warning', $purchase);

            return [
                'id' => $purchase->uuid,
                'status' => $purchase->status,
                'rejectionReason' => $cleanReason,
            ];
        });

        app(PlatformSettingsService::class)->bumpCacheEpoch();
        app(AdminNotificationService::class)->resolveSubscriptionAlarm((string) $result['id']);

        if ($targetUser instanceof User) {
            if ($targetUser->isTeacher()) {
                app(TeacherNotificationService::class)->notify($targetUser->id, TeacherNotificationType::SUBSCRIPTION_STATUS_UPDATED, [
                    'title_ar' => 'لم تتم الموافقة على طلب شحن الكريدت',
                    'title_en' => 'AI Credits Purchase Rejected',
                    'body_ar' => "تم رفض طلب شحن الكريدت الإضافي. السبب: {$cleanReason}.",
                    'body_en' => "Your AI credits purchase was rejected. Reason: {$cleanReason}.",
                    'action_url' => '/teacher/billing',
                    'actor_name' => 'إدارة منصة متفوّق',
                    'priority' => 'urgent',
                    'dedupe_key' => "t-cr-rej:{$result['id']}",
                ]);
            } elseif ($targetUser->isStudent()) {
                app(StudentNotificationService::class)->notify($targetUser->id, StudentNotificationType::SUBSCRIPTION_STATUS, [
                    'title_ar' => 'لم تتم الموافقة على طلب شحن الكريدت',
                    'title_en' => 'AI Credits Purchase Rejected',
                    'body_ar' => "تم رفض طلب شحن الكريدت الإضافي. السبب: {$cleanReason}.",
                    'body_en' => "Your AI credits purchase was rejected. Reason: {$cleanReason}.",
                    'action_url' => '/student/billing',
                    'actor_name' => 'إدارة منصة متفوّق',
                    'dedupe_key' => "s-cr-rej:{$result['id']}",
                ]);
            }
        }

        return $result;
    }

    /**
     * Credit an approved top-up pack directly into the user's extra_credits_balance inside an open transaction.
     */
    protected function applyApprovedTopupToWallet(User $user, AiCreditPurchase $purchase): UserAiCreditWallet
    {
        $baseWallet = $this->getOrSyncWallet($user);
        /** @var UserAiCreditWallet $locked */
        $locked = UserAiCreditWallet::where('id', $baseWallet->id)->lockForUpdate()->firstOrFail();

        $credits = (float) $purchase->credits_amount;
        $locked->extra_credits_balance = round((float) $locked->extra_credits_balance + $credits, 2);
        // Reset warning flags since the user just added fresh budget
        if ($locked->usagePercent() < self::WARNING_THRESHOLD_PERCENT) {
            $locked->warning_80_sent_cycle = null;
            $locked->exhausted_sent_cycle = null;
        }
        $locked->save();

        $this->recordTransaction($locked, [
            'type' => AiCreditTransaction::TYPE_TOPUP_APPROVED,
            'amount' => $credits,
            'extra_credits_delta' => $credits,
            'cost_egp' => round((float) $purchase->amount_egp, 2),
            'unit_type' => 'pack',
            'unit_value' => $credits,
            'reference_type' => 'ai_credit_purchase',
            'reference_id' => $purchase->uuid,
            'description_ar' => "شحن {$purchase->credits_amount} كريدت ذكاء اصطناعي إضافي",
            'description_en' => "Top-up {$purchase->credits_amount} extra AI credits",
        ]);

        return $locked->fresh();
    }

    /**
     * @param  array<string, mixed>  $attrs
     */
    protected function recordTransaction(UserAiCreditWallet $wallet, array $attrs): AiCreditTransaction
    {
        return AiCreditTransaction::create([
            'user_id' => $wallet->user_id,
            'wallet_id' => $wallet->id,
            'type' => (string) $attrs['type'],
            'amount' => round((float) ($attrs['amount'] ?? 0), 2),
            'balance_after' => $wallet->totalRemainingCredits(),
            'plan_credits_delta' => round((float) ($attrs['plan_credits_delta'] ?? 0), 2),
            'extra_credits_delta' => round((float) ($attrs['extra_credits_delta'] ?? 0), 2),
            'cost_egp' => round((float) ($attrs['cost_egp'] ?? 0), 2),
            'unit_type' => $attrs['unit_type'] ?? null,
            'unit_value' => isset($attrs['unit_value']) ? round((float) $attrs['unit_value'], 2) : null,
            'reference_type' => $attrs['reference_type'] ?? null,
            'reference_id' => $attrs['reference_id'] ?? null,
            'description_ar' => (string) ($attrs['description_ar'] ?? ''),
            'description_en' => $attrs['description_en'] ?? null,
            'meta' => $attrs['meta'] ?? null,
        ]);
    }

    protected function sendThresholdNotification(User $user, UserAiCreditWallet $wallet, bool $isExhausted): void
    {
        $remaining = $wallet->totalRemainingCredits();
        $usagePct = $wallet->usagePercent();
        $cycleKey = $wallet->cycleKey();

        $titleAr = $isExhausted
            ? 'نفد رصيد كريدت الذكاء الاصطناعي (100%)'
            : "تنبيه: استهلكت {$usagePct}% من رصيد كريدت الذكاء الاصطناعي";
        $titleEn = $isExhausted
            ? 'AI Credit Limit Reached (100%)'
            : "Warning: {$usagePct}% of Your AI Credits Used";

        $bodyAr = $isExhausted
            ? 'تم إيقاف أدوات الذكاء الاصطناعي مؤقتاً لوصولك للحد الأقصى. اشحن باقة كريدت إضافية (150 كريدت بـ 69 ج.م أو 600 كريدت بـ 249 ج.م) أو رقّ باقتك للمتابعة.'
            : "المتبقي في رصيدك {$remaining} كريدت فقط. يمكنك شحن كريدت إضافي في أي وقت لتفادي توقف أدوات الذكاء الاصطناعي.";
        $bodyEn = $isExhausted
            ? 'AI tools are paused because your credit balance reached 0. Buy an extra credit pack (150 for 69 EGP or 600 for 249 EGP) or upgrade to continue.'
            : "You only have {$remaining} AI credits left. Top up extra credits anytime to avoid interruption.";

        if ($user->isTeacher()) {
            app(TeacherNotificationService::class)->notify($user->id, TeacherNotificationType::PLAN_QUOTA_NEAR_LIMIT, [
                'title_ar' => $titleAr,
                'title_en' => $titleEn,
                'body_ar' => $bodyAr,
                'body_en' => $bodyEn,
                'action_url' => '/teacher/billing',
                'priority' => $isExhausted ? 'urgent' : 'high',
                'dedupe_key' => ($isExhausted ? 't-cr-100:' : 't-cr-80:')."{$user->id}:{$cycleKey}",
            ]);
        } elseif ($user->isStudent()) {
            app(StudentNotificationService::class)->notify($user->id, StudentNotificationType::SUBSCRIPTION_EXPIRING, [
                'title_ar' => $titleAr,
                'title_en' => $titleEn,
                'body_ar' => $bodyAr,
                'body_en' => $bodyEn,
                'action_url' => '/student/billing',
                'priority' => $isExhausted ? 'urgent' : 'high',
                'dedupe_key' => ($isExhausted ? 's-cr-100:' : 's-cr-80:')."{$user->id}:{$cycleKey}",
            ]);
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function formatCreditPurchase(?AiCreditPurchase $purchase): ?array
    {
        if (! $purchase) {
            return null;
        }

        $pack = self::EXTRA_CREDIT_PACKS[$purchase->pack_key] ?? null;
        $pmEnum = PaymentMethod::tryFrom((string) $purchase->payment_method);

        return [
            'id' => $purchase->uuid,
            'packKey' => $purchase->pack_key,
            'packNameAr' => $pack['nameAr'] ?? "{$purchase->credits_amount} كريدت إضافي",
            'packNameEn' => $pack['nameEn'] ?? "{$purchase->credits_amount} Extra Credits",
            'creditsAmount' => (int) $purchase->credits_amount,
            'amountEgp' => round((float) $purchase->amount_egp, 2),
            'baseAmountEgp' => round((float) $purchase->base_amount_egp, 2),
            'discountAmountEgp' => round((float) $purchase->discount_amount_egp, 2),
            'couponCode' => $purchase->coupon_code,
            'invoiceNumber' => $purchase->invoice_number,
            'paymentMethod' => (string) $purchase->payment_method,
            'paymentMethodLabelAr' => $pmEnum?->label() ?? (string) $purchase->payment_method,
            'transactionReference' => $purchase->transaction_reference,
            'senderReference' => $purchase->sender_reference,
            'hasReceipt' => ! empty($purchase->receipt_path),
            'status' => $purchase->status,
            'rejectionReason' => $purchase->rejection_reason,
            'submittedAt' => $purchase->created_at?->toIso8601String(),
            'submittedDate' => $purchase->created_at?->format('Y-m-d H:i'),
            'reviewedAt' => $purchase->reviewed_at?->toIso8601String(),
        ];
    }
}
