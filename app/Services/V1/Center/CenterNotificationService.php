<?php

namespace App\Services\V1\Center;

use App\Enums\AttendanceStatus;
use App\Enums\CenterNotificationType;
use App\Enums\CenterPlanTier;
use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Resources\V1\Center\CenterNotificationResource;
use App\Models\CenterNotification;
use App\Models\CenterProfile;
use App\Models\CenterSubscription;
use App\Models\CenterTask;
use App\Models\CenterTeacher;
use App\Models\GroupAttendanceRecord;
use App\Models\GroupEnrollment;
use App\Models\StudyGroup;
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
 * Centralized, fail-safe, realtime Educational Center Notification Engine.
 *
 * Design guarantees:
 * - Zero N+1 bulk dispatch via chunked `insertOrIgnore` (500 rows per query).
 * - Deduplication via unique `dedupe_key` (safe against retries & concurrent events).
 * - Fail-safe isolation: notification dispatch errors are logged and NEVER break business transactions.
 * - Realtime revision broker (`NotificationRealtimeBroker`) enabling 0-SQL `/live` fast-path delta sync.
 * - Strict multi-tenant isolation enforced via `BelongsToCenter::forCenter()`.
 */
class CenterNotificationService extends BaseService
{
    public const DEFAULT_PREFERENCES = [
        'students' => true,
        'teachers' => true,
        'attendance' => true,
        'parents' => true,
        'financials' => true,
        'billing' => true,
        'system' => true, // Verification & security alerts are always enforced on delivery
    ];

    public function __construct(
        protected CenterBillingService $billingService,
        protected NotificationRealtimeBroker $realtimeBroker,
    ) {}

    /**
     * Dispatch a single notification to one educational center (fail-safe + preference-aware + deduped).
     *
     * @param  array{
     *   title_ar: string,
     *   title_en: string,
     *   body_ar: string,
     *   body_en: string,
     *   action_url?: ?string,
     *   actor_name?: ?string,
     *   priority?: ?string,
     *   metadata?: array<string, mixed>,
     *   dedupe_key?: ?string
     * }  $payload
     */
    public function notify(int $centerId, CenterNotificationType $type, array $payload): bool
    {
        if ($centerId <= 0) {
            return false;
        }

        return $this->notifyMany([$centerId], $type, $payload) > 0;
    }

    /**
     * Bulk-dispatch one notification to many educational centers in a single chunked SQL query (Zero N+1).
     *
     * @param  array<int, int|string>  $centerIds
     * @param  array<string, mixed>  $payload
     */
    public function notifyMany(array $centerIds, CenterNotificationType $type, array $payload): int
    {
        try {
            $cleanIds = array_values(array_unique(array_filter(
                array_map('intval', $centerIds),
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

            // Verify target IDs are educational center accounts
            $eligibleIds = User::query()
                ->whereIn('id', $cleanIds)
                ->where('role', UserRole::CENTER->value)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if (empty($eligibleIds)) {
                return 0;
            }

            // System/security/verification alerts cannot be muted by preferences
            if ($category !== 'system') {
                $mutedMap = $this->getMutedCenterIds($eligibleIds, $category);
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
                foreach ($chunk as $cid) {
                    $rows[] = [
                        'uuid' => (string) Str::uuid(),
                        'center_id' => $cid,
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
                        'dedupe_key' => $baseDedupe !== null ? "{$baseDedupe}:c{$cid}" : null,
                        'read_at' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                $chunkInserted = (int) DB::table('center_notifications')->insertOrIgnore($rows);
                $inserted += $chunkInserted;

                if ($chunkInserted > 0) {
                    foreach ($chunk as $cid) {
                        $this->forgetUnreadCache($cid);
                        $this->realtimeBroker->publish('center', $cid);
                    }
                }
            }

            return $inserted;
        } catch (Throwable $e) {
            Log::warning('Center notification dispatch skipped cleanly due to error.', [
                'type' => $type->value,
                'error' => $e->getMessage(),
            ]);

            return 0;
        }
    }

    /**
     * Broadcast a platform announcement to every active educational center in chunked batches.
     *
     * @param  array<string, mixed>  $payload
     */
    public function notifyAllActiveCenters(CenterNotificationType $type, array $payload): int
    {
        try {
            $totalInserted = 0;

            User::query()
                ->where('role', UserRole::CENTER->value)
                ->where('status', UserStatus::ACTIVE->value)
                ->select('id')
                ->chunkById(500, function ($centers) use ($type, $payload, &$totalInserted): void {
                    $ids = $centers->pluck('id')->all();
                    $totalInserted += $this->notifyMany($ids, $type, $payload);
                });

            return $totalInserted;
        } catch (Throwable $e) {
            Log::warning('notifyAllActiveCenters failed cleanly.', [
                'type' => $type->value,
                'error' => $e->getMessage(),
            ]);

            return 0;
        }
    }

    /**
     * Ultra-fast realtime delta sync (0-SQL fast-path when unchanged).
     *
     * @return array<string, mixed>
     */
    public function liveDelta(User $center, int $afterId = 0, int $clientRev = 0): array
    {
        $this->syncDynamicReminders($center);

        $state = $this->realtimeBroker->readState('center', $center->id);
        if ($state === null || $state['unreadCount'] === null || $state['hasUrgentUnread'] === null) {
            $latestId = (int) (CenterNotification::query()->forCenter($center)->max('id') ?? 0);
            $unreadCount = (int) CenterNotification::query()->forCenter($center)->unread()->count();
            $hasUrgent = $unreadCount > 0 && CenterNotification::query()
                ->forCenter($center)
                ->unread()
                ->where('priority', 'urgent')
                ->exists();

            $state = $this->realtimeBroker->primeState('center', $center->id, $latestId, $unreadCount, $hasUrgent);
            Cache::put($this->unreadCacheKey($center->id), $unreadCount, now()->addSeconds(60));
            Cache::put($this->urgentCacheKey($center->id), $hasUrgent, now()->addSeconds(60));
        }

        // Fast-path: client is already synced with the latest revision & ID
        if ($clientRev > 0 && $state['rev'] === $clientRev && ($afterId <= 0 || $state['latestId'] <= $afterId)) {
            return [
                'changed' => false,
                'rev' => $state['rev'],
                'latestId' => $state['latestId'],
                'unreadCount' => $state['unreadCount'],
                'hasUrgentUnread' => $state['hasUrgentUnread'],
                'items' => [],
            ];
        }

        // Initial handshake establishes cursor cleanly without re-toasting historical rows
        if ($afterId <= 0 && $clientRev <= 0) {
            return [
                'changed' => false,
                'rev' => $state['rev'],
                'latestId' => $state['latestId'],
                'unreadCount' => $state['unreadCount'],
                'hasUrgentUnread' => $state['hasUrgentUnread'],
                'items' => [],
            ];
        }

        $items = [];
        $resolvedLatestId = $state['latestId'];

        if (($afterId > 0 || $clientRev > 0) && $state['latestId'] > $afterId) {
            $newRows = CenterNotification::query()
                ->forCenter($center)
                ->where('id', '>', $afterId)
                ->orderBy('id')
                ->limit(10)
                ->get();

            if ($newRows->isNotEmpty()) {
                $resolvedLatestId = max($resolvedLatestId, (int) $newRows->last()->id);
                $items = CenterNotificationResource::collection($newRows)->resolve();
            }
        }

        return [
            'changed' => true,
            'rev' => $state['rev'],
            'latestId' => $resolvedLatestId,
            'unreadCount' => $state['unreadCount'],
            'hasUrgentUnread' => $state['hasUrgentUnread'],
            'items' => $items,
        ];
    }

    /**
     * Paginated center inbox with unread counts, category breakdown, and preferences.
     *
     * @param  array{category?: ?string, unread_only?: bool, per_page?: int, page?: int}  $filters
     * @return array<string, mixed>
     */
    public function list(User $center, array $filters = []): array
    {
        $this->syncDynamicReminders($center);

        $perPage = max(5, min(50, (int) ($filters['per_page'] ?? 20)));
        $category = isset($filters['category']) ? trim((string) $filters['category']) : '';
        $unreadOnly = (bool) ($filters['unread_only'] ?? false);

        $query = CenterNotification::query()
            ->forCenter($center)
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($category !== '' && $category !== 'all' && in_array($category, CenterNotificationType::categories(), true)) {
            $query->inCategory($category);
        }

        if ($unreadOnly) {
            $query->unread();
        }

        $paginator = $query->paginate($perPage);

        $categoryUnread = CenterNotification::query()
            ->forCenter($center)
            ->unread()
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category')
            ->map(fn ($v) => (int) $v)
            ->all();

        $totalUnread = array_sum($categoryUnread);
        Cache::put($this->unreadCacheKey($center->id), $totalUnread, now()->addSeconds(60));

        return [
            'items' => CenterNotificationResource::collection($paginator->items())->resolve(),
            'unreadCount' => $totalUnread,
            'unreadByCategory' => $categoryUnread,
            'preferences' => $this->getPreferences($center),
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
     * Cached unread counter for Navbar & Sidebar badges.
     */
    public function unreadCount(User $center): int
    {
        $this->syncDynamicReminders($center);

        return (int) Cache::remember(
            $this->unreadCacheKey($center->id),
            now()->addSeconds(60),
            fn () => CenterNotification::query()->forCenter($center)->unread()->count()
        );
    }

    /**
     * Cached indicator of whether the center currently has an unread urgent notification.
     */
    public function hasUrgentUnread(User $center): bool
    {
        return (bool) Cache::remember(
            $this->urgentCacheKey($center->id),
            now()->addSeconds(60),
            fn () => CenterNotification::query()
                ->forCenter($center)
                ->unread()
                ->where('priority', 'urgent')
                ->exists()
        );
    }

    /**
     * Mark a single notification as read (enforces strict center ownership).
     *
     * @return array<string, mixed>
     */
    public function markRead(User $center, string $uuid): array
    {
        $notification = CenterNotification::query()
            ->forCenter($center)
            ->where('uuid', $uuid)
            ->firstOrFail();

        if ($notification->read_at === null) {
            $notification->forceFill(['read_at' => now()])->save();
            $this->forgetUnreadCache($center->id);
            $this->realtimeBroker->publish('center', $center->id);
        }

        return [
            'notification' => (new CenterNotificationResource($notification))->resolve(),
            'unreadCount' => $this->unreadCount($center),
        ];
    }

    /**
     * Mark all unread notifications (or a specific category) as read in one UPDATE query.
     *
     * @return array{markedCount: int, unreadCount: int}
     */
    public function markAllRead(User $center, ?string $category = null): array
    {
        $query = CenterNotification::query()->forCenter($center)->unread();

        if ($category !== null && $category !== '' && $category !== 'all' && in_array($category, CenterNotificationType::categories(), true)) {
            $query->inCategory($category);
        }

        $marked = $query->update([
            'read_at' => now(),
            'updated_at' => now(),
        ]);

        $this->forgetUnreadCache($center->id);
        $this->realtimeBroker->publish('center', $center->id);

        return [
            'markedCount' => (int) $marked,
            'unreadCount' => $this->unreadCount($center),
        ];
    }

    /**
     * Permanently delete a single center notification (enforces strict center ownership).
     *
     * @return array{deleted: bool, unreadCount: int}
     */
    public function delete(User $center, string $uuid): array
    {
        $notification = CenterNotification::query()
            ->forCenter($center)
            ->where('uuid', $uuid)
            ->firstOrFail();

        $notification->delete();
        $this->forgetUnreadCache($center->id);
        $this->realtimeBroker->publish('center', $center->id);

        return [
            'deleted' => true,
            'unreadCount' => $this->unreadCount($center),
        ];
    }

    /**
     * Delete all already-read notifications for a center in a single SQL statement.
     *
     * @return array{deletedCount: int, unreadCount: int}
     */
    public function clearRead(User $center): array
    {
        $deleted = CenterNotification::query()
            ->forCenter($center)
            ->whereNotNull('read_at')
            ->delete();

        $this->forgetUnreadCache($center->id);
        $this->realtimeBroker->publish('center', $center->id);

        return [
            'deletedCount' => (int) $deleted,
            'unreadCount' => $this->unreadCount($center),
        ];
    }

    /**
     * Retrieve normalized notification category preferences from CenterProfile.
     *
     * @return array<string, bool>
     */
    public function getPreferences(User $center): array
    {
        $raw = CenterProfile::query()
            ->where('user_id', $center->id)
            ->value('notifications');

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
        $merged['system'] = true;

        return $merged;
    }

    /**
     * Persist updated center notification category preferences safely.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, bool>
     */
    public function updatePreferences(User $center, array $input): array
    {
        $current = $this->getPreferences($center);

        foreach (self::DEFAULT_PREFERENCES as $key => $default) {
            if ($key === 'system') {
                $current['system'] = true;

                continue;
            }
            if (array_key_exists($key, $input)) {
                $current[$key] = filter_var($input[$key], FILTER_VALIDATE_BOOLEAN);
            }
        }

        $profile = CenterProfile::query()->firstOrCreate(
            ['user_id' => $center->id],
            [
                'name_ar' => $center->name ?: 'السنتر التعليمي',
                'name_en' => $center->name ?: 'Educational Center',
            ]
        );
        $profile->forceFill(['notifications' => $current])->save();

        return $current;
    }

    /**
     * Generate time-sensitive & threshold smart reminders (rate-limited to once every 10 min per center).
     * Covers: C4 (Group Capacity), C6 (Stale Teacher Invitations), C7 (Daily Absence Spike),
     * C8 (Overdue Tasks), C11 (Outstanding Tuition Dues), C14 (Expiring Subscription), C15 (Plan Quotas).
     */
    public function syncDynamicReminders(User $center, bool $force = false): void
    {
        $lockKey = "center_notif_sync_v1:{$center->id}";
        if (! $force && ! Cache::add($lockKey, 1, now()->addMinutes(10))) {
            return;
        }

        try {
            $now = Carbon::now();
            $today = $now->toDateString();

            $this->syncGroupCapacityAlerts($center, $today);
            $this->syncStaleTeacherInvites($center, $now, $today);
            $this->syncDailyAbsenceSpikeAlerts($center, $today);
            $this->syncOverdueTasksReminder($center, $now, $today);
            $this->syncOutstandingDuesReminder($center, $today);
            $this->syncExpiringSubscriptionReminder($center, $now);
            $this->syncPlanQuotaNearLimitAlerts($center, $today);
        } catch (Throwable $e) {
            Log::warning('Center dynamic notification sync skipped cleanly.', [
                'center_id' => $center->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * C4: Center study group reaching >= 90% or 100% student capacity.
     */
    protected function syncGroupCapacityAlerts(User $center, string $today): void
    {
        $groups = StudyGroup::query()
            ->where('center_id', $center->id)
            ->where('status', 'active')
            ->where('max_students', '>', 0)
            ->withCount('enrolledEnrollments as enrolled_count')
            ->get(['id', 'uuid', 'name_ar', 'name_en', 'max_students']);

        foreach ($groups as $group) {
            $max = (int) $group->max_students;
            $enrolled = (int) $group->enrolled_count;
            if ($max <= 0 || $enrolled <= 0) {
                continue;
            }

            $pct = (int) round(($enrolled / $max) * 100);
            if ($pct < 90) {
                continue;
            }

            $isFull = $enrolled >= $max;
            $bucket = $isFull ? 'full' : 'near';

            $this->notify($center->id, CenterNotificationType::GROUP_CAPACITY_ALERT, [
                'title_ar' => $isFull ? 'اكتملت سعة مجموعة بالسنتر' : 'مجموعة تقترب من اكتمال السعة',
                'title_en' => $isFull ? 'Center Cohort Reached Full Capacity' : 'Center Cohort Near Capacity',
                'body_ar' => $isFull
                    ? "اكتملت سعة مجموعة «{$group->name_ar}» ({$enrolled}/{$max} طالب). يمكنك فتح مجموعة إضافية أو زيادة السعة."
                    : "وصلت مجموعة «{$group->name_ar}» إلى {$pct}% من سعتها ({$enrolled}/{$max} طالب).",
                'body_en' => $isFull
                    ? "Cohort \"{$group->name_en}\" is full ({$enrolled}/{$max} students). Consider opening an extra cohort."
                    : "Cohort \"{$group->name_en}\" reached {$pct}% capacity ({$enrolled}/{$max} students).",
                'action_url' => '/center/groups',
                'priority' => $isFull ? 'urgent' : 'normal',
                'metadata' => ['groupUuid' => $group->uuid, 'enrolledCount' => $enrolled, 'maxStudents' => $max],
                'dedupe_key' => "c4:cap:{$group->id}:{$bucket}:{$today}",
            ]);
        }
    }

    /**
     * C6: Invited teachers who haven't accepted after 3+ days.
     */
    protected function syncStaleTeacherInvites(User $center, Carbon $now, string $today): void
    {
        $staleCount = CenterTeacher::query()
            ->where('center_id', $center->id)
            ->where('status', 'invited')
            ->whereNotNull('invite_sent_at')
            ->where('invite_sent_at', '<=', $now->copy()->subDays(3))
            ->count();

        if ($staleCount <= 0) {
            return;
        }

        $this->notify($center->id, CenterNotificationType::TEACHER_INVITE_STALE, [
            'title_ar' => 'دعوات معلمين معلّقة دون رد',
            'title_en' => 'Pending Teacher Invitations Awaiting Reply',
            'body_ar' => "يوجد {$staleCount} معلم لم يرد على دعوة الانضمام منذ أكثر من 3 أيام — يمكنك إعادة إرسال الدعوة من إدارة المعلمين.",
            'body_en' => "{$staleCount} teacher invitation(s) have been pending for over 3 days. You can resend invites from Faculty.",
            'action_url' => '/center/operations',
            'metadata' => ['staleInvitesCount' => $staleCount],
            'dedupe_key' => "c6:stale-inv:{$today}",
        ]);
    }

    /**
     * C7: Daily absence spike across center sessions (>= 3 students absent today).
     */
    protected function syncDailyAbsenceSpikeAlerts(User $center, string $today): void
    {
        $absentToday = GroupAttendanceRecord::query()
            ->where('status', AttendanceStatus::ABSENT->value)
            ->whereHas('group', fn ($g) => $g->where('center_id', $center->id))
            ->whereHas('session', fn ($s) => $s->whereDate('session_date', $today))
            ->count();

        if ($absentToday < 3) {
            return;
        }

        $this->notify($center->id, CenterNotificationType::ABSENCE_SPIKE_ALERT, [
            'title_ar' => 'تنبيه غياب مرتفع اليوم بالسنتر',
            'title_en' => 'High Daily Student Absence Alert',
            'body_ar' => "تم تسجيل {$absentToday} حالة غياب اليوم عبر مجموعات السنتر. راجع سجل الحضور وأرسل تنبيهات لأولياء الأمور.",
            'body_en' => "{$absentToday} absences were recorded today across center cohorts. Review attendance and alert parents.",
            'action_url' => '/center/groups',
            'priority' => 'urgent',
            'metadata' => ['absentCount' => $absentToday, 'date' => $today],
            'dedupe_key' => "c7:abs-spike:{$today}",
        ]);
    }

    /**
     * C8: Incomplete center operational tasks past their due_at deadline.
     */
    protected function syncOverdueTasksReminder(User $center, Carbon $now, string $today): void
    {
        $overdueCount = CenterTask::query()
            ->forCenter($center)
            ->where('is_completed', false)
            ->whereNotNull('due_at')
            ->where('due_at', '<', $now)
            ->count();

        if ($overdueCount <= 0) {
            return;
        }

        $this->notify($center->id, CenterNotificationType::TASK_OVERDUE_ALERT, [
            'title_ar' => 'مهام تشغيلية متأخرة عن موعدها',
            'title_en' => 'Overdue Center Operational Tasks',
            'body_ar' => "يوجد {$overdueCount} مهمة تشغيلية بالسنتر تجاوزت موعدها ولم تُنجز بعد. راجع قائمة المهام اليومية.",
            'body_en' => "You have {$overdueCount} overdue incomplete task(s). Check your daily operations checklist.",
            'action_url' => '/center/dashboard',
            'metadata' => ['overdueTasksCount' => $overdueCount],
            'dedupe_key' => "c8:tasks:{$today}",
        ]);
    }

    /**
     * C11: Daily summary reminder for outstanding student tuition dues across the center.
     */
    protected function syncOutstandingDuesReminder(User $center, string $today): void
    {
        $duesStats = GroupEnrollment::query()
            ->where('status', EnrollmentStatus::ENROLLED->value)
            ->where('due_amount_egp', '>', 0)
            ->whereHas('group', fn ($q) => $q->where('center_id', $center->id))
            ->selectRaw('COUNT(*) as students_count, COALESCE(SUM(due_amount_egp), 0) as total_due')
            ->first();

        $studentsCount = (int) ($duesStats?->students_count ?? 0);
        $totalDue = (float) ($duesStats?->total_due ?? 0);

        if ($studentsCount <= 0 || $totalDue <= 0) {
            return;
        }

        $amountFmt = number_format($totalDue, 0);
        $this->notify($center->id, CenterNotificationType::OUTSTANDING_DUES_REMINDER, [
            'title_ar' => 'متأخرات مصروفات طلابية بانتظار التحصيل',
            'title_en' => 'Outstanding Student Tuition Dues',
            'body_ar' => "يوجد {$studentsCount} طالب عليهم مستحقات بإجمالي {$amountFmt} ج.م. راجع قسم الماليات لمتابعة التحصيل.",
            'body_en' => "{$studentsCount} student(s) have unpaid tuition totaling {$amountFmt} EGP. Review dues in Operations.",
            'action_url' => '/center/operations',
            'metadata' => ['studentsCount' => $studentsCount, 'totalDueEgp' => $totalDue],
            'dedupe_key' => "c11:dues:{$today}",
        ]);
    }

    /**
     * C14: Active Plus/Pro center subscription expiring within 3 days.
     */
    protected function syncExpiringSubscriptionReminder(User $center, Carbon $now): void
    {
        $sub = CenterSubscription::query()
            ->forCenter($center)
            ->where('status', 'active')
            ->where('plan_tier', '!=', CenterPlanTier::FREE->value)
            ->whereNotNull('renews_at')
            ->whereBetween('renews_at', [$now, $now->copy()->addDays(3)])
            ->orderBy('renews_at')
            ->first();

        if (! $sub || ! $sub->renews_at) {
            return;
        }

        $daysLeft = max(1, (int) ceil($now->diffInHours($sub->renews_at, false) / 24));
        $endDate = $sub->renews_at->toDateString();
        $planAr = $sub->plan_name_ar ?: ($sub->plan_tier instanceof CenterPlanTier ? $sub->plan_tier->labelAr() : 'الباقة المدفوعة');
        $planEn = $sub->plan_name_en ?: ($sub->plan_tier instanceof CenterPlanTier ? $sub->plan_tier->labelEn() : 'Paid Plan');

        $this->notify($center->id, CenterNotificationType::SUBSCRIPTION_EXPIRING, [
            'title_ar' => 'اشتراك السنتر يقترب من الانتهاء',
            'title_en' => 'Center Subscription Expiring Soon',
            'body_ar' => "متبقي {$daysLeft} يوم على انتهاء «{$planAr}» بتاريخ {$endDate}. جدّد الاشتراك للحفاظ على الفروع والقاعات والماسح.",
            'body_en' => "{$daysLeft} day(s) left on \"{$planEn}\" (ends {$endDate}). Renew soon to keep all center features active.",
            'action_url' => '/center/billing',
            'priority' => 'urgent',
            'metadata' => ['subscriptionId' => $sub->id, 'renewsAt' => $sub->renews_at->toIso8601String()],
            'dedupe_key' => "c14:sub:{$sub->id}:{$endDate}",
        ]);
    }

    /**
     * C15: Center approaching or hitting >= 85% of active plan tier limits.
     */
    protected function syncPlanQuotaNearLimitAlerts(User $center, string $today): void
    {
        $tier = $this->billingService->resolveActivePlanTier($center);
        if ($tier === CenterPlanTier::PRO) {
            return; // Pro tier has unlimited quotas across all resources
        }

        $usage = $this->billingService->getUsageStats($center);

        $checks = [
            ['key' => 'users', 'used' => $usage['activeUsersCount'], 'max' => $tier->maxUsers(), 'labelAr' => 'المستخدمين النشطين', 'labelEn' => 'active users'],
            ['key' => 'groups', 'used' => $usage['groupsCount'], 'max' => $tier->maxGroups(), 'labelAr' => 'المجموعات الدراسية', 'labelEn' => 'cohorts'],
            ['key' => 'teachers', 'used' => $usage['teachersCount'], 'max' => $tier->maxTeachers(), 'labelAr' => 'المعلمين', 'labelEn' => 'teachers'],
            ['key' => 'rooms', 'used' => $usage['roomsCount'], 'max' => $tier->maxRooms(), 'labelAr' => 'القاعات الدراسية', 'labelEn' => 'classrooms'],
            ['key' => 'branches', 'used' => $usage['branchesCount'], 'max' => $tier->maxBranches(), 'labelAr' => 'الفروع', 'labelEn' => 'branches'],
            ['key' => 'staff', 'used' => $usage['staffCount'], 'max' => $tier->maxStaff(), 'labelAr' => 'الموظفين الإداريين', 'labelEn' => 'staff accounts'],
        ];

        foreach ($checks as $item) {
            $max = $item['max'];
            $used = (int) $item['used'];
            if ($max === null || $max <= 0 || $used <= 0) {
                continue;
            }

            $ratio = $used / $max;
            if ($ratio < 0.85) {
                continue;
            }

            $reached = $used >= $max;
            $pct = min(100, (int) round($ratio * 100));

            $this->notify($center->id, CenterNotificationType::PLAN_QUOTA_NEAR_LIMIT, [
                'title_ar' => $reached
                    ? "وصل السنتر للحد الأقصى من {$item['labelAr']}"
                    : "اقترب السنتر من الحد الأقصى لـ {$item['labelAr']}",
                'title_en' => $reached
                    ? "Plan Limit Reached for {$item['labelEn']}"
                    : "Approaching Plan Limit for {$item['labelEn']}",
                'body_ar' => "استهلك السنتر {$used} من أصل {$max} ({$pct}%) ضمن «{$tier->labelAr()}». يمكنك الترقية لتوسيع السعة.",
                'body_en' => "Your center used {$used} of {$max} {$item['labelEn']} ({$pct}%) on {$tier->labelEn()}. Upgrade for more capacity.",
                'action_url' => '/center/billing',
                'metadata' => ['tier' => $tier->value, 'resource' => $item['key'], 'used' => $used, 'max' => $max],
                'dedupe_key' => "c15:quota:{$tier->value}:{$item['key']}:{$today}",
            ]);
        }
    }

    /**
     * Batch-lookup centers that explicitly muted a specific notification category.
     *
     * @param  list<int>  $centerIds
     * @return array<int, true>
     */
    protected function getMutedCenterIds(array $centerIds, string $category): array
    {
        $profiles = CenterProfile::query()
            ->whereIn('user_id', $centerIds)
            ->whereNotNull('notifications')
            ->get(['user_id', 'notifications']);

        $muted = [];
        foreach ($profiles as $profile) {
            $prefs = $profile->notifications;
            if (is_array($prefs) && array_key_exists($category, $prefs) && $prefs[$category] === false) {
                $muted[(int) $profile->user_id] = true;
            }
        }

        return $muted;
    }

    protected function sanitizePriority(?string $priority, string $fallback): string
    {
        $value = strtolower(trim((string) $priority));

        return in_array($value, ['normal', 'urgent'], true) ? $value : $fallback;
    }

    protected function unreadCacheKey(int $centerId): string
    {
        return "center_notif_unread_v1:{$centerId}";
    }

    protected function urgentCacheKey(int $centerId): string
    {
        return "center_notif_urgent_v1:{$centerId}";
    }

    protected function forgetUnreadCache(int $centerId): void
    {
        Cache::forget($this->unreadCacheKey($centerId));
        Cache::forget($this->urgentCacheKey($centerId));
    }
}
