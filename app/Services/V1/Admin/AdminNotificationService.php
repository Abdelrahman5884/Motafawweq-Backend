<?php

namespace App\Services\V1\Admin;

use App\Enums\AdminNotificationType;
use App\Enums\PayoutRequestStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Http\Resources\V1\Admin\AdminNotificationResource;
use App\Models\AdminNotification;
use App\Models\CenterSubscription;
use App\Models\PlatformPayoutRequest;
use App\Models\RepublicLeague;
use App\Models\StudentSubscription;
use App\Models\TeacherSubscription;
use App\Models\User;
use App\Services\BaseService;
use App\Services\V1\NotificationRealtimeBroker;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Centralized, fail-safe, realtime Super Admin Notification & Subscription Alarm Engine.
 *
 * Design guarantees:
 * - Zero N+1 bulk dispatch to all active platform admins via `insertOrIgnore`.
 * - Subscription requests fire with `priority = 'alarm'` to drive continuous alarm ringing on Admin dashboards.
 * - Approving/rejecting a subscription automatically resolves its alarm across all open Admin sessions.
 * - Realtime revision broker (`NotificationRealtimeBroker`) powers 0-SQL `/live` delta checks.
 */
class AdminNotificationService extends BaseService
{
    public const DEFAULT_PREFERENCES = [
        'subscriptions' => true,
        'financials' => true,
        'users' => true,
        'content' => true,
        'security' => true, // Security & critical system alerts are always enforced
    ];

    public function __construct(
        protected NotificationRealtimeBroker $realtimeBroker,
    ) {}

    /**
     * Dispatch a single notification to one specific admin.
     *
     * @param  array<string, mixed>  $payload
     */
    public function notify(int $adminId, AdminNotificationType $type, array $payload): bool
    {
        if ($adminId <= 0) {
            return false;
        }

        return $this->notifyMany([$adminId], $type, $payload) > 0;
    }

    /**
     * Broadcast an alert to every active Super Admin account in one bulk SQL statement.
     *
     * @param  array<string, mixed>  $payload
     */
    public function notifyAllAdmins(AdminNotificationType $type, array $payload): int
    {
        try {
            $adminIds = User::query()
                ->where('role', UserRole::ADMIN->value)
                ->where('status', UserStatus::ACTIVE->value)
                ->pluck('id')
                ->all();

            return $this->notifyMany($adminIds, $type, $payload);
        } catch (Throwable $e) {
            Log::warning('Admin broadcast notification skipped cleanly.', [
                'type' => $type->value,
                'error' => $e->getMessage(),
            ]);

            return 0;
        }
    }

    /**
     * Dedicated high-priority ALARM dispatcher whenever a Student, Teacher, or Center submits
     * a paid subscription upgrade request awaiting manual Super Admin approval.
     */
    public function notifySubscriptionRequest(
        string $role,
        User $applicant,
        string $subscriptionUuid,
        string $planNameAr,
        string $planNameEn,
        float $amountEgp,
        string $paymentMethod = '',
    ): int {
        $roleLabelAr = match ($role) {
            'student' => 'طالب',
            'teacher' => 'معلم',
            'center' => 'سنتر تعليمي',
            default => 'مستخدم',
        };
        $roleLabelEn = match ($role) {
            'student' => 'Student',
            'teacher' => 'Teacher',
            'center' => 'Center',
            default => 'User',
        };

        $amountFmt = number_format($amountEgp, 0);

        return $this->notifyAllAdmins(AdminNotificationType::SUBSCRIPTION_REQUEST_RECEIVED, [
            'title_ar' => "🚨 طلب اشتراك جديد ({$roleLabelAr}) — {$amountFmt} ج.م",
            'title_en' => "🚨 New Subscription Request ({$roleLabelEn}) — {$amountFmt} EGP",
            'body_ar' => "أرسل {$roleLabelAr} «{$applicant->name}» طلب ترقية إلى «{$planNameAr}» بقيمة {$amountFmt} ج.م وإيصال الدفع بانتظار المراجعة والتفعيل الفوري.",
            'body_en' => "{$roleLabelEn} \"{$applicant->name}\" submitted a {$planNameEn} upgrade request ({$amountFmt} EGP) awaiting verification.",
            'action_url' => '/admin/dashboard?tab=financials&sub=approvals',
            'actor_name' => $applicant->name,
            'priority' => 'alarm',
            'metadata' => [
                'role' => $role,
                'applicantId' => $applicant->id,
                'applicantName' => $applicant->name,
                'subscriptionUuid' => $subscriptionUuid,
                'planNameAr' => $planNameAr,
                'planNameEn' => $planNameEn,
                'amountEgp' => $amountEgp,
                'paymentMethod' => $paymentMethod,
            ],
            'dedupe_key' => "a1:sub:{$role}:{$subscriptionUuid}",
        ]);
    }

    /**
     * Automatically silence & mark read any active alarm notifications tied to a subscription UUID
     * the instant an admin approves, rejects, or the user cancels that pending request.
     */
    public function resolveSubscriptionAlarm(string $subscriptionUuid): void
    {
        if (trim($subscriptionUuid) === '') {
            return;
        }

        try {
            $matching = AdminNotification::query()
                ->unread()
                ->where('type', AdminNotificationType::SUBSCRIPTION_REQUEST_RECEIVED->value)
                ->where('dedupe_key', 'like', "%:{$subscriptionUuid}:%")
                ->get(['id', 'admin_id']);

            if ($matching->isEmpty()) {
                return;
            }

            $ids = $matching->pluck('id')->all();
            $adminIds = $matching->pluck('admin_id')->unique()->all();

            AdminNotification::query()
                ->whereIn('id', $ids)
                ->update([
                    'read_at' => now(),
                    'updated_at' => now(),
                ]);

            foreach ($adminIds as $aid) {
                $this->forgetCaches((int) $aid);
                $this->realtimeBroker->publish('admin', (int) $aid);
            }
        } catch (Throwable $e) {
            Log::warning('resolveSubscriptionAlarm skipped cleanly.', [
                'subscription_uuid' => $subscriptionUuid,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Bulk-dispatch one notification to specific admin IDs (Zero N+1, preference-aware, deduped).
     *
     * @param  array<int, int|string>  $adminIds
     * @param  array<string, mixed>  $payload
     */
    public function notifyMany(array $adminIds, AdminNotificationType $type, array $payload): int
    {
        try {
            $cleanIds = array_values(array_unique(array_filter(
                array_map('intval', $adminIds),
                fn (int $id) => $id > 0
            )));

            if (empty($cleanIds)) {
                return 0;
            }

            if (count($cleanIds) > 500) {
                $totalSent = 0;
                foreach (array_chunk($cleanIds, 500) as $chunk) {
                    $totalSent += $this->notifyMany($chunk, $type, $payload);
                }

                return $totalSent;
            }

            $category = $type->category();

            $eligibleIds = User::query()
                ->whereIn('id', $cleanIds)
                ->where('role', UserRole::ADMIN->value)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if (empty($eligibleIds)) {
                return 0;
            }

            // Security alerts can NEVER be muted
            if ($category !== 'security') {
                $mutedMap = $this->getMutedAdminIds($eligibleIds, $category);
                if (! empty($mutedMap)) {
                    $eligibleIds = array_values(array_filter(
                        $eligibleIds,
                        fn (int $id) => ! isset($mutedMap[$id])
                    ));
                }
            }

            if (empty($eligibleIds)) {
                return 0;
            }

            $priority = $this->sanitizePriority($payload['priority'] ?? null, $type->defaultPriority());
            $titleAr = mb_substr(trim((string) ($payload['title_ar'] ?? '')), 0, 220);
            $titleEn = mb_substr(trim((string) ($payload['title_en'] ?? $titleAr)), 0, 220);
            $bodyAr = trim((string) ($payload['body_ar'] ?? ''));
            $bodyEn = trim((string) ($payload['body_en'] ?? $bodyAr));
            $actionUrl = isset($payload['action_url']) && trim((string) $payload['action_url']) !== ''
                ? mb_substr(trim((string) $payload['action_url']), 0, 320)
                : null;
            $actorName = isset($payload['actor_name']) && trim((string) $payload['actor_name']) !== ''
                ? mb_substr(trim((string) $payload['actor_name']), 0, 120)
                : null;
            $metadataJson = isset($payload['metadata']) && is_array($payload['metadata'])
                ? json_encode($payload['metadata'], JSON_UNESCAPED_UNICODE)
                : null;
            $baseDedupe = isset($payload['dedupe_key']) && trim((string) $payload['dedupe_key']) !== ''
                ? mb_substr(trim((string) $payload['dedupe_key']), 0, 145)
                : null;

            if ($titleAr === '' || $bodyAr === '') {
                return 0;
            }

            $now = now();
            $inserted = 0;

            foreach (array_chunk($eligibleIds, 500) as $chunk) {
                $rows = [];
                foreach ($chunk as $aid) {
                    $rows[] = [
                        'uuid' => (string) Str::uuid(),
                        'admin_id' => $aid,
                        'type' => $type->value,
                        'category' => $category,
                        'priority' => $priority,
                        'title_ar' => $titleAr,
                        'title_en' => $titleEn,
                        'body_ar' => $bodyAr,
                        'body_en' => $bodyEn,
                        'action_url' => $actionUrl,
                        'actor_name' => $actorName,
                        'metadata' => $metadataJson,
                        'dedupe_key' => $baseDedupe !== null ? "{$baseDedupe}:a{$aid}" : null,
                        'read_at' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                $chunkInserted = (int) DB::table('admin_notifications')->insertOrIgnore($rows);
                $inserted += $chunkInserted;

                if ($chunkInserted > 0) {
                    foreach ($chunk as $aid) {
                        $this->forgetCaches($aid);
                        $this->realtimeBroker->publish('admin', $aid);
                    }
                }
            }

            return $inserted;
        } catch (Throwable $e) {
            Log::warning('Admin notification dispatch skipped cleanly due to error.', [
                'type' => $type->value,
                'error' => $e->getMessage(),
            ]);

            return 0;
        }
    }

    /**
     * Ultra-fast realtime delta sync (0-SQL cache fast-path when unchanged) including active alarm metadata.
     *
     * @return array<string, mixed>
     */
    public function liveDelta(User $admin, int $afterId = 0, int $clientRev = 0): array
    {
        $this->syncDynamicReminders($admin);

        $state = $this->realtimeBroker->readState('admin', $admin->id);
        if ($state === null || $state['unreadCount'] === null || $state['hasUrgentUnread'] === null) {
            $latestId = (int) (AdminNotification::query()->forAdmin($admin)->max('id') ?? 0);
            $unreadCount = (int) AdminNotification::query()->forAdmin($admin)->unread()->count();
            $hasUrgent = $unreadCount > 0 && AdminNotification::query()
                ->forAdmin($admin)
                ->unread()
                ->whereIn('priority', ['urgent', 'alarm'])
                ->exists();

            $state = $this->realtimeBroker->primeState('admin', $admin->id, $latestId, $unreadCount, $hasUrgent);
            Cache::put($this->unreadCacheKey($admin->id), $unreadCount, now()->addSeconds(60));
            Cache::put($this->urgentCacheKey($admin->id), $hasUrgent, now()->addSeconds(60));
        }

        $alarmSnapshot = $this->getCachedActiveAlarmSnapshot($admin);

        // Fast-path: nothing changed since client's last cursor
        if ($clientRev > 0 && $state['rev'] === $clientRev && ($afterId <= 0 || $state['latestId'] <= $afterId)) {
            return [
                'changed' => false,
                'rev' => $state['rev'],
                'latestId' => $state['latestId'],
                'unreadCount' => $state['unreadCount'],
                'hasUrgentUnread' => $state['hasUrgentUnread'],
                'hasActiveAlarm' => $alarmSnapshot['hasActiveAlarm'],
                'activeAlarmCount' => $alarmSnapshot['activeAlarmCount'],
                'activeAlarmItem' => $alarmSnapshot['activeAlarmItem'],
                'items' => [],
            ];
        }

        // Initial handshake establishes cursor cleanly without re-toasting old normal alerts
        if ($afterId <= 0 && $clientRev <= 0) {
            return [
                'changed' => false,
                'rev' => $state['rev'],
                'latestId' => $state['latestId'],
                'unreadCount' => $state['unreadCount'],
                'hasUrgentUnread' => $state['hasUrgentUnread'],
                'hasActiveAlarm' => $alarmSnapshot['hasActiveAlarm'],
                'activeAlarmCount' => $alarmSnapshot['activeAlarmCount'],
                'activeAlarmItem' => $alarmSnapshot['activeAlarmItem'],
                'items' => [],
            ];
        }

        $items = [];
        $resolvedLatestId = $state['latestId'];

        if (($afterId > 0 || $clientRev > 0) && $state['latestId'] > $afterId) {
            $newRows = AdminNotification::query()
                ->forAdmin($admin)
                ->where('id', '>', $afterId)
                ->orderBy('id')
                ->limit(10)
                ->get();

            if ($newRows->isNotEmpty()) {
                $resolvedLatestId = max($resolvedLatestId, (int) $newRows->last()->id);
                $items = AdminNotificationResource::collection($newRows)->resolve();
            }
        }

        return [
            'changed' => true,
            'rev' => $state['rev'],
            'latestId' => $resolvedLatestId,
            'unreadCount' => $state['unreadCount'],
            'hasUrgentUnread' => $state['hasUrgentUnread'],
            'hasActiveAlarm' => $alarmSnapshot['hasActiveAlarm'],
            'activeAlarmCount' => $alarmSnapshot['activeAlarmCount'],
            'activeAlarmItem' => $alarmSnapshot['activeAlarmItem'],
            'items' => $items,
        ];
    }

    /**
     * Paginated admin inbox with unread breakdown, active alarm snapshot, and preferences.
     *
     * @param  array{category?: ?string, unread_only?: bool, per_page?: int, page?: int}  $filters
     * @return array<string, mixed>
     */
    public function list(User $admin, array $filters = []): array
    {
        $this->syncDynamicReminders($admin);

        $perPage = max(5, min(50, (int) ($filters['per_page'] ?? 20)));
        $category = isset($filters['category']) ? trim((string) $filters['category']) : '';
        $unreadOnly = (bool) ($filters['unread_only'] ?? false);

        $query = AdminNotification::query()
            ->forAdmin($admin)
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($category !== '' && $category !== 'all' && in_array($category, AdminNotificationType::categories(), true)) {
            $query->inCategory($category);
        }

        if ($unreadOnly) {
            $query->unread();
        }

        $paginator = $query->paginate($perPage);

        $categoryUnread = AdminNotification::query()
            ->forAdmin($admin)
            ->unread()
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category')
            ->map(fn ($v) => (int) $v)
            ->all();

        $totalUnread = array_sum($categoryUnread);
        Cache::put($this->unreadCacheKey($admin->id), $totalUnread, now()->addSeconds(60));

        $prefsPayload = $this->getPreferencesPayload($admin);
        $alarmSnapshot = $this->getCachedActiveAlarmSnapshot($admin);

        return [
            'items' => AdminNotificationResource::collection($paginator->items())->resolve(),
            'unreadCount' => $totalUnread,
            'unreadByCategory' => $categoryUnread,
            'hasActiveAlarm' => $alarmSnapshot['hasActiveAlarm'],
            'activeAlarmCount' => $alarmSnapshot['activeAlarmCount'],
            'activeAlarmItem' => $alarmSnapshot['activeAlarmItem'],
            'preferences' => $prefsPayload['preferences'],
            'subscriptionAlarmEnabled' => $prefsPayload['subscriptionAlarmEnabled'],
            'pagination' => [
                'currentPage' => $paginator->currentPage(),
                'lastPage' => $paginator->lastPage(),
                'perPage' => $paginator->perPage(),
                'total' => $paginator->total(),
                'hasMore' => $paginator->hasMorePages(),
            ],
        ];
    }

    /**
     * Cached unread & active alarm summary.
     *
     * @return array<string, mixed>
     */
    public function unreadSummary(User $admin): array
    {
        $this->syncDynamicReminders($admin);

        $count = (int) Cache::remember(
            $this->unreadCacheKey($admin->id),
            now()->addSeconds(60),
            fn () => AdminNotification::query()->forAdmin($admin)->unread()->count()
        );

        $hasUrgent = $count > 0 && (bool) Cache::remember(
            $this->urgentCacheKey($admin->id),
            now()->addSeconds(60),
            fn () => AdminNotification::query()
                ->forAdmin($admin)
                ->unread()
                ->whereIn('priority', ['urgent', 'alarm'])
                ->exists()
        );

        $alarmSnapshot = $this->getCachedActiveAlarmSnapshot($admin);
        $prefsPayload = $this->getPreferencesPayload($admin);

        return [
            'unreadCount' => $count,
            'hasUrgentUnread' => $hasUrgent,
            'hasActiveAlarm' => $alarmSnapshot['hasActiveAlarm'],
            'activeAlarmCount' => $alarmSnapshot['activeAlarmCount'],
            'activeAlarmItem' => $alarmSnapshot['activeAlarmItem'],
            'subscriptionAlarmEnabled' => $prefsPayload['subscriptionAlarmEnabled'],
        ];
    }

    /**
     * Acknowledge & silence all currently unread alarm-priority notifications for this admin.
     *
     * @return array<string, mixed>
     */
    public function acknowledgeAlarms(User $admin): array
    {
        $acknowledged = AdminNotification::query()
            ->forAdmin($admin)
            ->unread()
            ->where('priority', 'alarm')
            ->update([
                'read_at' => now(),
                'updated_at' => now(),
            ]);

        $this->forgetCaches($admin->id);
        $this->realtimeBroker->publish('admin', $admin->id);

        return [
            'acknowledgedCount' => (int) $acknowledged,
            'unreadCount' => $this->unreadSummary($admin)['unreadCount'],
            'hasActiveAlarm' => false,
            'activeAlarmCount' => 0,
            'activeAlarmItem' => null,
        ];
    }

    /**
     * Mark a single admin notification as read (enforces strict admin ownership).
     *
     * @return array<string, mixed>
     */
    public function markRead(User $admin, string $uuid): array
    {
        $notification = AdminNotification::query()
            ->forAdmin($admin)
            ->where('uuid', $uuid)
            ->firstOrFail();

        if ($notification->read_at === null) {
            $notification->forceFill(['read_at' => now()])->save();
            $this->forgetCaches($admin->id);
            $this->realtimeBroker->publish('admin', $admin->id);
        }

        $summary = $this->unreadSummary($admin);

        return [
            'notification' => (new AdminNotificationResource($notification))->resolve(),
            'unreadCount' => $summary['unreadCount'],
            'hasActiveAlarm' => $summary['hasActiveAlarm'],
            'activeAlarmCount' => $summary['activeAlarmCount'],
            'activeAlarmItem' => $summary['activeAlarmItem'],
        ];
    }

    /**
     * Mark all unread notifications (or a specific category) as read in one SQL query.
     *
     * @return array<string, mixed>
     */
    public function markAllRead(User $admin, ?string $category = null): array
    {
        $query = AdminNotification::query()->forAdmin($admin)->unread();

        if ($category !== null && $category !== '' && $category !== 'all' && in_array($category, AdminNotificationType::categories(), true)) {
            $query->inCategory($category);
        }

        $marked = $query->update([
            'read_at' => now(),
            'updated_at' => now(),
        ]);

        $this->forgetCaches($admin->id);
        $this->realtimeBroker->publish('admin', $admin->id);

        $summary = $this->unreadSummary($admin);

        return [
            'markedCount' => (int) $marked,
            'unreadCount' => $summary['unreadCount'],
            'hasActiveAlarm' => $summary['hasActiveAlarm'],
            'activeAlarmCount' => $summary['activeAlarmCount'],
            'activeAlarmItem' => $summary['activeAlarmItem'],
        ];
    }

    /**
     * Permanently delete a single admin notification.
     *
     * @return array<string, mixed>
     */
    public function delete(User $admin, string $uuid): array
    {
        $notification = AdminNotification::query()
            ->forAdmin($admin)
            ->where('uuid', $uuid)
            ->firstOrFail();

        $notification->delete();
        $this->forgetCaches($admin->id);
        $this->realtimeBroker->publish('admin', $admin->id);

        $summary = $this->unreadSummary($admin);

        return [
            'deleted' => true,
            'unreadCount' => $summary['unreadCount'],
            'hasActiveAlarm' => $summary['hasActiveAlarm'],
            'activeAlarmCount' => $summary['activeAlarmCount'],
            'activeAlarmItem' => $summary['activeAlarmItem'],
        ];
    }

    /**
     * Delete all already-read notifications for this admin.
     *
     * @return array<string, mixed>
     */
    public function clearRead(User $admin): array
    {
        $deleted = AdminNotification::query()
            ->forAdmin($admin)
            ->whereNotNull('read_at')
            ->delete();

        $this->forgetCaches($admin->id);
        $this->realtimeBroker->publish('admin', $admin->id);

        return [
            'deletedCount' => (int) $deleted,
            'unreadCount' => $this->unreadSummary($admin)['unreadCount'],
        ];
    }

    /**
     * Retrieve normalized notification category preferences & alarm setting for an admin.
     *
     * @return array{preferences: array<string, bool>, subscriptionAlarmEnabled: bool}
     */
    public function getPreferencesPayload(User $admin): array
    {
        $row = DB::table('admin_notification_preferences')
            ->where('admin_id', $admin->id)
            ->first(['preferences', 'subscription_alarm_enabled']);

        $raw = $row?->preferences;
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }

        $merged = self::DEFAULT_PREFERENCES;
        if (is_array($raw)) {
            foreach (self::DEFAULT_PREFERENCES as $key => $default) {
                if (array_key_exists($key, $raw)) {
                    $merged[$key] = (bool) $raw[$key];
                }
            }
        }
        $merged['security'] = true;

        return [
            'preferences' => $merged,
            'subscriptionAlarmEnabled' => $row !== null ? (bool) $row->subscription_alarm_enabled : true,
        ];
    }

    /**
     * Persist updated admin notification preferences and subscription alarm toggle.
     *
     * @param  array<string, mixed>  $input
     * @return array{preferences: array<string, bool>, subscriptionAlarmEnabled: bool}
     */
    public function updatePreferences(User $admin, array $input): array
    {
        $currentPayload = $this->getPreferencesPayload($admin);
        $current = $currentPayload['preferences'];
        $alarmEnabled = $currentPayload['subscriptionAlarmEnabled'];

        foreach (self::DEFAULT_PREFERENCES as $key => $default) {
            if ($key === 'security') {
                $current['security'] = true;

                continue;
            }
            if (array_key_exists($key, $input)) {
                $current[$key] = filter_var($input[$key], FILTER_VALIDATE_BOOLEAN);
            }
        }

        if (array_key_exists('subscriptionAlarmEnabled', $input)) {
            $alarmEnabled = filter_var($input['subscriptionAlarmEnabled'], FILTER_VALIDATE_BOOLEAN);
        } elseif (array_key_exists('subscription_alarm_enabled', $input)) {
            $alarmEnabled = filter_var($input['subscription_alarm_enabled'], FILTER_VALIDATE_BOOLEAN);
        }

        DB::table('admin_notification_preferences')->updateOrInsert(
            ['admin_id' => $admin->id],
            [
                'preferences' => json_encode($current, JSON_UNESCAPED_UNICODE),
                'subscription_alarm_enabled' => $alarmEnabled,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        return [
            'preferences' => $current,
            'subscriptionAlarmEnabled' => $alarmEnabled,
        ];
    }

    /**
     * Generate time-sensitive operational reminders (rate-limited to once every 10 min per admin).
     * Covers: A3 (Pending Subscriptions), A5 (Pending Payouts), A7 (Pending KYC Queue), A9 (Republic League Closing).
     */
    public function syncDynamicReminders(User $admin, bool $force = false): void
    {
        $lockKey = "admin_notif_sync_v1:{$admin->id}";
        if (! $force && ! Cache::add($lockKey, 1, now()->addMinutes(10))) {
            return;
        }

        try {
            $now = Carbon::now();
            $today = $now->toDateString();

            $this->syncPendingSubscriptionsReminder($admin, $today);
            $this->syncPendingPayoutsReminder($admin, $today);
            $this->syncPendingKycReminder($admin, $today);
            $this->syncRepublicLeagueReminder($admin, $now, $today);
        } catch (Throwable $e) {
            Log::warning('Admin dynamic notification sync skipped cleanly.', [
                'admin_id' => $admin->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * A3: Pending subscription upgrade requests waiting across Student / Teacher / Center tables.
     */
    protected function syncPendingSubscriptionsReminder(User $admin, string $today): void
    {
        $studentPending = StudentSubscription::query()->where('status', 'pending_review')->count();
        $teacherPending = TeacherSubscription::query()->where('status', 'pending_review')->count();
        $centerPending = CenterSubscription::query()->where('status', 'pending_review')->count();
        $total = $studentPending + $teacherPending + $centerPending;

        if ($total <= 0) {
            return;
        }

        // Skip daily summary if admin already has an unread real-time SUBSCRIPTION_REQUEST_RECEIVED alarm
        $hasUnreadRealtimeAlarm = AdminNotification::query()
            ->forAdmin($admin)
            ->unread()
            ->where('type', AdminNotificationType::SUBSCRIPTION_REQUEST_RECEIVED->value)
            ->exists();

        if ($hasUnreadRealtimeAlarm) {
            return;
        }

        $this->notify($admin->id, AdminNotificationType::PENDING_SUBSCRIPTIONS_REMINDER, [
            'title_ar' => "🚨 لديك {$total} طلب اشتراك بانتظار الاعتماد",
            'title_en' => "🚨 {$total} Subscription Request(s) Awaiting Approval",
            'body_ar' => "توجد طلبات اشتراك معلّقة تحتاج للمراجعة والتفعيل ({$studentPending} طالب، {$teacherPending} معلم، {$centerPending} سنتر).",
            'body_en' => "Pending subscription upgrades awaiting review ({$studentPending} student, {$teacherPending} teacher, {$centerPending} center).",
            'action_url' => '/admin/dashboard?tab=financials&sub=approvals',
            'priority' => 'alarm',
            'metadata' => [
                'totalPending' => $total,
                'studentPending' => $studentPending,
                'teacherPending' => $teacherPending,
                'centerPending' => $centerPending,
            ],
            'dedupe_key' => "a3:pend-sub:{$total}:{$today}",
        ]);
    }

    /**
     * A5: Pending teacher/center payout requests waiting for execution.
     */
    protected function syncPendingPayoutsReminder(User $admin, string $today): void
    {
        $pendingPayouts = PlatformPayoutRequest::query()
            ->where('status', PayoutRequestStatus::PENDING->value)
            ->count();

        if ($pendingPayouts <= 0) {
            return;
        }

        $this->notify($admin->id, AdminNotificationType::PENDING_PAYOUTS_REMINDER, [
            'title_ar' => "طلبات سحب مستحقات بانتظار الصرف ({$pendingPayouts})",
            'title_en' => "Pending Payout Requests ({$pendingPayouts})",
            'body_ar' => "يوجد {$pendingPayouts} طلب سحب أرباح من المعلمين/السناتر بانتظار المراجعة والتحويل المالي.",
            'body_en' => "There are {$pendingPayouts} pending payout request(s) awaiting financial processing.",
            'action_url' => '/admin/dashboard?tab=financials&sub=payouts',
            'priority' => 'urgent',
            'metadata' => ['pendingPayoutsCount' => $pendingPayouts],
            'dedupe_key' => "a5:payouts:{$today}",
        ]);
    }

    /**
     * A7: Teachers & centers waiting in the KYC verification queue.
     */
    protected function syncPendingKycReminder(User $admin, string $today): void
    {
        $pendingKyc = User::query()
            ->whereIn('role', [UserRole::TEACHER->value, UserRole::CENTER->value])
            ->where(function ($q) {
                $q->where('status', UserStatus::PENDING->value)
                    ->orWhereHas('teacherProfile', fn ($tp) => $tp->where('verification_status', VerificationStatus::PENDING->value))
                    ->orWhereHas('centerProfile', fn ($cp) => $cp->where('is_verified_center', false));
            })
            ->count();

        if ($pendingKyc <= 0) {
            return;
        }

        $this->notify($admin->id, AdminNotificationType::KYC_QUEUE_PENDING, [
            'title_ar' => "حسابات بانتظار التوثيق والاعتماد ({$pendingKyc})",
            'title_en' => "Accounts Pending KYC Verification ({$pendingKyc})",
            'body_ar' => "يوجد {$pendingKyc} معلم/سنتر في قائمة انتظار التوثيق والمراجعة الإدارية.",
            'body_en' => "There are {$pendingKyc} teacher/center account(s) waiting in the KYC verification queue.",
            'action_url' => '/admin/dashboard?tab=users',
            'metadata' => ['pendingKycCount' => $pendingKyc],
            'dedupe_key' => "a7:kyc:{$today}",
        ]);
    }

    /**
     * A9: Active Republic League ending within 24 hours or ended and awaiting closure.
     */
    protected function syncRepublicLeagueReminder(User $admin, Carbon $now, string $today): void
    {
        $league = RepublicLeague::query()
            ->where('is_active', true)
            ->whereNotNull('ends_at')
            ->where('ends_at', '<=', $now->copy()->addDay())
            ->latest('id')
            ->first();

        if (! $league) {
            return;
        }

        $ended = $league->ends_at->isPast();
        $state = $ended ? 'ended' : 'soon';

        $this->notify($admin->id, AdminNotificationType::REPUBLIC_LEAGUE_CLOSING, [
            'title_ar' => $ended ? 'انتهى موسم دوري الجمهورية وبانتظار إعلان الأوائل 🏆' : 'دوري الجمهورية ينتهي خلال 24 ساعة 🏆',
            'title_en' => $ended ? 'Republic League Season Ended — Ready to Announce 🏆' : 'Republic League Ending Within 24h 🏆',
            'body_ar' => $ended
                ? "انتهى موسم «{$league->title_ar}» وجاهز لاعتماد الأوائل وإعلان النتائج الرسمية."
                : "يتبقى أقل من 24 ساعة على نهاية موسم «{$league->title_ar}» — تابع لوحة المتصدرين.",
            'body_en' => $ended
                ? "Season \"{$league->title_ar}\" has concluded and is ready for winners announcement."
                : "Less than 24 hours left in \"{$league->title_ar}\" — check the live leaderboard.",
            'action_url' => '/admin/dashboard?tab=champions',
            'priority' => 'urgent',
            'metadata' => ['leagueUuid' => $league->uuid, 'ended' => $ended],
            'dedupe_key' => "a9:rep-league:{$league->id}:{$state}:{$today}",
        ]);
    }

    /**
     * Cached snapshot of active unread alarm notifications for this admin.
     *
     * @return array{hasActiveAlarm: bool, activeAlarmCount: int, activeAlarmItem: ?array<string, mixed>}
     */
    protected function getCachedActiveAlarmSnapshot(User $admin): array
    {
        return Cache::remember(
            $this->alarmCacheKey($admin->id),
            now()->addSeconds(60),
            function () use ($admin): array {
                $alarmQuery = AdminNotification::query()
                    ->forAdmin($admin)
                    ->unread()
                    ->where('priority', 'alarm');

                $alarmCount = (int) (clone $alarmQuery)->count();
                if ($alarmCount <= 0) {
                    return [
                        'hasActiveAlarm' => false,
                        'activeAlarmCount' => 0,
                        'activeAlarmItem' => null,
                    ];
                }

                $latestAlarm = $alarmQuery->latest('id')->first();

                return [
                    'hasActiveAlarm' => true,
                    'activeAlarmCount' => $alarmCount,
                    'activeAlarmItem' => $latestAlarm ? (new AdminNotificationResource($latestAlarm))->resolve() : null,
                ];
            }
        );
    }

    /**
     * Batch-lookup admins who muted a specific category.
     *
     * @param  list<int>  $adminIds
     * @return array<int, true>
     */
    protected function getMutedAdminIds(array $adminIds, string $category): array
    {
        $rows = DB::table('admin_notification_preferences')
            ->whereIn('admin_id', $adminIds)
            ->whereNotNull('preferences')
            ->get(['admin_id', 'preferences']);

        $muted = [];
        foreach ($rows as $row) {
            $prefs = is_string($row->preferences) ? json_decode($row->preferences, true) : $row->preferences;
            if (is_array($prefs) && array_key_exists($category, $prefs) && $prefs[$category] === false) {
                $muted[(int) $row->admin_id] = true;
            }
        }

        return $muted;
    }

    protected function sanitizePriority(?string $priority, string $fallback): string
    {
        $value = strtolower(trim((string) $priority));

        return in_array($value, ['normal', 'urgent', 'alarm'], true) ? $value : $fallback;
    }

    protected function unreadCacheKey(int $adminId): string
    {
        return "admin_notif_unread_v1:{$adminId}";
    }

    protected function urgentCacheKey(int $adminId): string
    {
        return "admin_notif_urgent_v1:{$adminId}";
    }

    protected function alarmCacheKey(int $adminId): string
    {
        return "admin_notif_alarm_v1:{$adminId}";
    }

    protected function forgetCaches(int $adminId): void
    {
        Cache::forget($this->unreadCacheKey($adminId));
        Cache::forget($this->urgentCacheKey($adminId));
        Cache::forget($this->alarmCacheKey($adminId));
    }
}
