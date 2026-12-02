<?php

namespace App\Services\V1\Parent;

use App\Enums\EnrollmentStatus;
use App\Enums\ParentNotificationType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Resources\V1\Parent\ParentNotificationResource;
use App\Models\GroupEnrollment;
use App\Models\Homework;
use App\Models\HomeworkSubmission;
use App\Models\ParentNotification;
use App\Models\ParentProfile;
use App\Models\StudentSubscription;
use App\Models\User;
use App\Services\BaseService;
use App\Services\V1\NotificationRealtimeBroker;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Centralized, fail-safe, realtime Parent Notification Engine.
 *
 * Design guarantees:
 * - Zero N+1 dispatch to all linked parents of any student via `notifyParentsOfStudent`.
 * - Respects per-parent category preferences & legacy `parent_profiles` toggles (system/security never muted).
 * - Deduplicates via unique `dedupe_key` (`insertOrIgnore`) so retried actions never double-notify.
 * - Publishes realtime revisions via `NotificationRealtimeBroker` for 0-SQL `/live` delta checks.
 */
class ParentNotificationService extends BaseService
{
    public const DEFAULT_PREFERENCES = [
        'attendance' => true,
        'academics' => true,
        'achievements' => true,
        'financials' => true,
        'system' => true, // Security & critical system alerts are always enforced
    ];

    public function __construct(
        protected NotificationRealtimeBroker $realtimeBroker,
    ) {}

    /**
     * Dispatch a single notification to one specific parent account.
     *
     * @param  array<string, mixed>  $payload
     */
    public function notify(int $parentId, ParentNotificationType $type, array $payload): bool
    {
        if ($parentId <= 0) {
            return false;
        }

        return $this->notifyMany([$parentId], $type, $payload) > 0;
    }

    /**
     * Dispatch a child-scoped notification to ALL active parents linked to `$studentId` in one query.
     *
     * @param  array<string, mixed>  $payload
     */
    public function notifyParentsOfStudent(int $studentId, ParentNotificationType $type, array $payload): int
    {
        if ($studentId <= 0) {
            return 0;
        }

        try {
            $parentIds = DB::table('parent_student')
                ->where('student_id', $studentId)
                ->pluck('parent_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if (empty($parentIds)) {
                return 0;
            }

            $meta = isset($payload['metadata']) && is_array($payload['metadata']) ? $payload['metadata'] : [];
            if (empty($meta['childName'])) {
                $childName = User::query()->where('id', $studentId)->value('name');
                if ($childName) {
                    $meta['childName'] = (string) $childName;
                }
            }

            $payload['student_id'] = $studentId;
            $payload['metadata'] = $meta;

            return $this->notifyMany($parentIds, $type, $payload);
        } catch (Throwable $e) {
            Log::warning('Parent child-linked notification skipped cleanly.', [
                'student_id' => $studentId,
                'type' => $type->value,
                'error' => $e->getMessage(),
            ]);

            return 0;
        }
    }

    /**
     * Broadcast a platform announcement to every active Parent account in chunked bulk inserts.
     *
     * @param  array<string, mixed>  $payload
     */
    public function notifyAllActiveParents(ParentNotificationType $type, array $payload): int
    {
        try {
            $parentIds = User::query()
                ->where('role', UserRole::PARENT->value)
                ->where('status', UserStatus::ACTIVE->value)
                ->pluck('id')
                ->all();

            return $this->notifyMany($parentIds, $type, $payload);
        } catch (Throwable $e) {
            Log::warning('Parent broadcast notification skipped cleanly.', [
                'type' => $type->value,
                'error' => $e->getMessage(),
            ]);

            return 0;
        }
    }

    /**
     * Bulk-dispatch one notification to specific parent IDs (Zero N+1, preference-aware, deduped).
     *
     * @param  array<int, int|string>  $parentIds
     * @param  array<string, mixed>  $payload
     */
    public function notifyMany(array $parentIds, ParentNotificationType $type, array $payload): int
    {
        try {
            $cleanIds = array_values(array_unique(array_filter(
                array_map('intval', $parentIds),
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
                ->where('role', UserRole::PARENT->value)
                ->where('status', UserStatus::ACTIVE->value)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if (empty($eligibleIds)) {
                return 0;
            }

            // System & security alerts can NEVER be muted
            if ($category !== 'system') {
                $mutedMap = $this->getMutedParentIds($eligibleIds, $category);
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

            $studentId = isset($payload['student_id']) && (int) $payload['student_id'] > 0
                ? (int) $payload['student_id']
                : null;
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
                foreach ($chunk as $pid) {
                    $rows[] = [
                        'uuid' => (string) Str::uuid(),
                        'parent_id' => $pid,
                        'student_id' => $studentId,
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
                        'dedupe_key' => $baseDedupe !== null ? "{$baseDedupe}:p{$pid}" : null,
                        'read_at' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                $chunkInserted = (int) DB::table('parent_notifications')->insertOrIgnore($rows);
                $inserted += $chunkInserted;

                if ($chunkInserted > 0) {
                    foreach ($chunk as $pid) {
                        $this->forgetCaches($pid);
                        $this->realtimeBroker->publish('parent', $pid);
                    }
                }
            }

            return $inserted;
        } catch (Throwable $e) {
            Log::warning('Parent notification dispatch skipped cleanly due to error.', [
                'type' => $type->value,
                'error' => $e->getMessage(),
            ]);

            return 0;
        }
    }

    /**
     * Ultra-fast realtime delta sync (0-SQL cache fast-path when unchanged).
     *
     * @return array<string, mixed>
     */
    public function liveDelta(User $parent, int $afterId = 0, int $clientRev = 0): array
    {
        $this->syncDynamicReminders($parent);

        $state = $this->realtimeBroker->readState('parent', $parent->id);
        if ($state === null || $state['unreadCount'] === null || $state['hasUrgentUnread'] === null) {
            $latestId = (int) (ParentNotification::query()->forParent($parent)->max('id') ?? 0);
            $unreadCount = (int) ParentNotification::query()->forParent($parent)->unread()->count();
            $hasUrgent = $unreadCount > 0 && ParentNotification::query()
                ->forParent($parent)
                ->unread()
                ->where('priority', 'urgent')
                ->exists();

            $state = $this->realtimeBroker->primeState('parent', $parent->id, $latestId, $unreadCount, $hasUrgent);
            Cache::put($this->unreadCacheKey($parent->id), $unreadCount, now()->addSeconds(60));
            Cache::put($this->urgentCacheKey($parent->id), $hasUrgent, now()->addSeconds(60));
        }

        // Fast-path: nothing changed since client's last cursor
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

        // Initial handshake establishes cursor cleanly without re-toasting historical alerts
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
            $newRows = ParentNotification::query()
                ->forParent($parent)
                ->with('student:id,name')
                ->where('id', '>', $afterId)
                ->orderBy('id')
                ->limit(10)
                ->get();

            if ($newRows->isNotEmpty()) {
                $resolvedLatestId = max($resolvedLatestId, (int) $newRows->last()->id);
                $items = ParentNotificationResource::collection($newRows)->resolve();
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
     * Paginated parent inbox with category breakdown, linked children list, and preferences.
     *
     * @param  array{category?: ?string, student_id?: ?int, unread_only?: bool, per_page?: int, page?: int}  $filters
     * @return array<string, mixed>
     */
    public function list(User $parent, array $filters = []): array
    {
        $this->syncDynamicReminders($parent);

        $perPage = max(5, min(50, (int) ($filters['per_page'] ?? 20)));
        $category = isset($filters['category']) ? trim((string) $filters['category']) : '';
        $studentId = isset($filters['student_id']) && (int) $filters['student_id'] > 0
            ? (int) $filters['student_id']
            : null;
        $unreadOnly = (bool) ($filters['unread_only'] ?? false);

        $query = ParentNotification::query()
            ->forParent($parent)
            ->with('student:id,name')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($category !== '' && $category !== 'all' && in_array($category, ParentNotificationType::categories(), true)) {
            $query->inCategory($category);
        }

        if ($studentId !== null) {
            $query->forStudent($studentId);
        }

        if ($unreadOnly) {
            $query->unread();
        }

        $paginator = $query->paginate($perPage);

        $unreadByCategory = ParentNotification::query()
            ->forParent($parent)
            ->unread()
            ->selectRaw('category, COUNT(*) as cnt')
            ->groupBy('category')
            ->pluck('cnt', 'category')
            ->map(fn ($v) => (int) $v)
            ->all();

        $totalUnread = array_sum($unreadByCategory);
        Cache::put($this->unreadCacheKey($parent->id), $totalUnread, now()->addSeconds(60));

        $categoryUnread = [];
        foreach (ParentNotificationType::categories() as $cat) {
            $categoryUnread[$cat] = $unreadByCategory[$cat] ?? 0;
        }

        $linkedChildren = $parent->children()
            ->where('users.role', UserRole::STUDENT->value)
            ->orderBy('parent_student.created_at')
            ->get(['users.id', 'users.name'])
            ->map(fn (User $c) => [
                'id' => (int) $c->id,
                'name' => (string) $c->name,
            ])
            ->values()
            ->all();

        return [
            'items' => ParentNotificationResource::collection($paginator->items())->resolve(),
            'unreadCount' => $totalUnread,
            'unreadByCategory' => $categoryUnread,
            'linkedChildren' => $linkedChildren,
            'preferences' => $this->getPreferences($parent),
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
     * Cached unread & urgent summary.
     *
     * @return array{unreadCount: int, hasUrgentUnread: bool}
     */
    public function unreadSummary(User $parent): array
    {
        $this->syncDynamicReminders($parent);

        $count = (int) Cache::remember(
            $this->unreadCacheKey($parent->id),
            now()->addSeconds(60),
            fn () => ParentNotification::query()->forParent($parent)->unread()->count()
        );

        $hasUrgent = $count > 0 && (bool) Cache::remember(
            $this->urgentCacheKey($parent->id),
            now()->addSeconds(60),
            fn () => ParentNotification::query()
                ->forParent($parent)
                ->unread()
                ->where('priority', 'urgent')
                ->exists()
        );

        return [
            'unreadCount' => $count,
            'hasUrgentUnread' => $hasUrgent,
        ];
    }

    /**
     * Mark a single parent notification as read (enforces strict parent ownership).
     *
     * @return array<string, mixed>
     */
    public function markRead(User $parent, string $uuid): array
    {
        $notification = ParentNotification::query()
            ->forParent($parent)
            ->where('uuid', $uuid)
            ->firstOrFail();

        if ($notification->read_at === null) {
            $notification->forceFill(['read_at' => now()])->save();
            $this->forgetCaches($parent->id);
            $this->realtimeBroker->publish('parent', $parent->id);
        }

        return [
            'notification' => (new ParentNotificationResource($notification->loadMissing('student:id,name')))->resolve(),
            'unreadCount' => $this->unreadSummary($parent)['unreadCount'],
        ];
    }

    /**
     * Mark all unread notifications (optionally filtered by category or child) as read in one SQL query.
     *
     * @return array<string, mixed>
     */
    public function markAllRead(User $parent, ?string $category = null, ?int $studentId = null): array
    {
        $query = ParentNotification::query()->forParent($parent)->unread();

        if ($category !== null && $category !== '' && $category !== 'all' && in_array($category, ParentNotificationType::categories(), true)) {
            $query->inCategory($category);
        }

        if ($studentId !== null && $studentId > 0) {
            $query->forStudent($studentId);
        }

        $marked = $query->update([
            'read_at' => now(),
            'updated_at' => now(),
        ]);

        $this->forgetCaches($parent->id);
        $this->realtimeBroker->publish('parent', $parent->id);

        return [
            'markedCount' => (int) $marked,
            'unreadCount' => $this->unreadSummary($parent)['unreadCount'],
        ];
    }

    /**
     * Permanently delete a single parent notification (strict ownership isolation).
     *
     * @return array<string, mixed>
     */
    public function delete(User $parent, string $uuid): array
    {
        $notification = ParentNotification::query()
            ->forParent($parent)
            ->where('uuid', $uuid)
            ->firstOrFail();

        $notification->delete();
        $this->forgetCaches($parent->id);
        $this->realtimeBroker->publish('parent', $parent->id);

        return [
            'deleted' => true,
            'unreadCount' => $this->unreadSummary($parent)['unreadCount'],
        ];
    }

    /**
     * Delete all already-read notifications for this parent.
     *
     * @return array<string, mixed>
     */
    public function clearRead(User $parent): array
    {
        $deleted = ParentNotification::query()
            ->forParent($parent)
            ->whereNotNull('read_at')
            ->delete();

        $this->forgetCaches($parent->id);
        $this->realtimeBroker->publish('parent', $parent->id);

        return [
            'deletedCount' => (int) $deleted,
            'unreadCount' => $this->unreadSummary($parent)['unreadCount'],
        ];
    }

    /**
     * Retrieve normalized category preferences (hydrating defaults from ParentProfile toggles).
     *
     * @return array<string, bool>
     */
    public function getPreferences(User $parent): array
    {
        $row = DB::table('parent_notification_preferences')
            ->where('parent_id', $parent->id)
            ->first(['preferences']);

        $raw = $row?->preferences;
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }

        $merged = self::DEFAULT_PREFERENCES;

        // Fall back to existing ParentProfile legacy toggles when category preference row is absent
        if ($row === null) {
            $profile = ParentProfile::query()->where('user_id', $parent->id)->first();
            if ($profile) {
                $merged['financials'] = (bool) $profile->notify_tuition_renewal;
                $merged['achievements'] = (bool) $profile->notify_achievements_certificates;
            }
        } elseif (is_array($raw)) {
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
     * Persist updated parent notification category preferences and keep ParentProfile toggles in sync.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, bool>
     */
    public function updatePreferences(User $parent, array $input): array
    {
        $current = $this->getPreferences($parent);

        foreach (self::DEFAULT_PREFERENCES as $key => $default) {
            if ($key === 'system') {
                $current['system'] = true;

                continue;
            }
            if (array_key_exists($key, $input)) {
                $current[$key] = filter_var($input[$key], FILTER_VALIDATE_BOOLEAN);
            }
        }

        DB::table('parent_notification_preferences')->updateOrInsert(
            ['parent_id' => $parent->id],
            [
                'preferences' => json_encode($current, JSON_UNESCAPED_UNICODE),
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        // Mirror financials & achievements into ParentProfile if profile exists
        ParentProfile::query()
            ->where('user_id', $parent->id)
            ->update([
                'notify_tuition_renewal' => $current['financials'],
                'notify_achievements_certificates' => $current['achievements'],
            ]);

        return $current;
    }

    /**
     * Generate time-sensitive reminders for all children linked to this parent (rate-limited every 10 min).
     * Covers: P6 (Overdue Homework), P9 (Outstanding Center Tuition Dues), P11 (Child Subscription Renewing Soon).
     */
    public function syncDynamicReminders(User $parent, bool $force = false): void
    {
        $lockKey = "parent_notif_sync_v1:{$parent->id}";
        if (! $force && ! Cache::add($lockKey, 1, now()->addMinutes(10))) {
            return;
        }

        try {
            $children = $parent->children()
                ->where('users.role', UserRole::STUDENT->value)
                ->get(['users.id', 'users.name']);

            if ($children->isEmpty()) {
                return;
            }

            $now = Carbon::now();
            $today = $now->toDateString();

            $this->syncOverdueHomeworkReminders($parent, $children, $today);
            $this->syncTuitionDuesReminders($parent, $children, $today);
            $this->syncSubscriptionRenewalReminders($parent, $children, $now, $today);
        } catch (Throwable $e) {
            Log::warning('Parent dynamic notification sync skipped cleanly.', [
                'parent_id' => $parent->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * P6: Overdue unsubmitted homework for linked children.
     *
     * @param  Collection<int, User>  $children
     */
    protected function syncOverdueHomeworkReminders(User $parent, $children, string $today): void
    {
        $childIds = $children->pluck('id')->map(fn ($id) => (int) $id)->all();
        $childMap = $children->keyBy('id');

        $enrollments = GroupEnrollment::query()
            ->whereIn('student_id', $childIds)
            ->where('status', EnrollmentStatus::ENROLLED->value)
            ->with('group:id,teacher_id,course_id')
            ->get(['id', 'student_id', 'study_group_id']);

        if ($enrollments->isEmpty()) {
            return;
        }

        $teacherIds = $enrollments->pluck('group.teacher_id')->filter()->unique()->values()->all();
        if (empty($teacherIds)) {
            return;
        }

        $overdueHomeworks = Homework::query()
            ->whereIn('teacher_id', $teacherIds)
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', $today)
            ->whereDate('due_date', '>=', Carbon::parse($today)->subDays(14)->toDateString())
            ->get(['id', 'uuid', 'teacher_id', 'course_id', 'title_ar', 'due_date']);

        if ($overdueHomeworks->isEmpty()) {
            return;
        }

        $submittedPairs = HomeworkSubmission::query()
            ->whereIn('student_id', $childIds)
            ->whereIn('homework_id', $overdueHomeworks->pluck('id'))
            ->get(['student_id', 'homework_id'])
            ->map(fn ($s) => "{$s->student_id}:{$s->homework_id}")
            ->flip()
            ->all();

        $teachersByStudent = [];
        foreach ($enrollments as $enr) {
            $tid = (int) ($enr->group?->teacher_id ?? 0);
            if ($tid > 0) {
                $teachersByStudent[(int) $enr->student_id][$tid] = true;
            }
        }

        foreach ($childIds as $cid) {
            $studentTeachers = $teachersByStudent[$cid] ?? [];
            if (empty($studentTeachers)) {
                continue;
            }

            $missingCount = 0;
            $firstTitle = '';
            foreach ($overdueHomeworks as $hw) {
                if (! isset($studentTeachers[(int) $hw->teacher_id])) {
                    continue;
                }
                if (isset($submittedPairs["{$cid}:{$hw->id}"])) {
                    continue;
                }
                $missingCount++;
                if ($firstTitle === '') {
                    $firstTitle = (string) $hw->title_ar;
                }
            }

            if ($missingCount > 0) {
                $childName = (string) ($childMap->get($cid)?->name ?: 'الطالب');
                $this->notify($parent->id, ParentNotificationType::CHILD_HOMEWORK_OVERDUE_REMINDER, [
                    'student_id' => $cid,
                    'title_ar' => "واجبات متأخرة على {$childName} ({$missingCount})",
                    'title_en' => "Overdue Homework for {$childName} ({$missingCount})",
                    'body_ar' => $missingCount === 1
                        ? "لم يتم تسليم واجب «{$firstTitle}» الخاص بـ «{$childName}» رغم انتهاء موعد التسليم."
                        : "يوجد {$missingCount} واجبات متأخرة على «{$childName}» (منها: {$firstTitle}) بانتظار التسليم.",
                    'body_en' => "{$childName} has {$missingCount} overdue homework assignment(s) pending submission.",
                    'action_url' => '/parent/dashboard?tab=homework',
                    'priority' => 'urgent',
                    'metadata' => ['childName' => $childName, 'overdueCount' => $missingCount],
                    'dedupe_key' => "p6:hw-overdue:{$cid}:{$today}",
                ]);
            }
        }
    }

    /**
     * P9: Outstanding tuition dues on linked children's center enrollments.
     *
     * @param  Collection<int, User>  $children
     */
    protected function syncTuitionDuesReminders(User $parent, $children, string $today): void
    {
        $childIds = $children->pluck('id')->map(fn ($id) => (int) $id)->all();
        $childMap = $children->keyBy('id');

        $dueRows = GroupEnrollment::query()
            ->whereIn('student_id', $childIds)
            ->where('status', EnrollmentStatus::ENROLLED->value)
            ->where('due_amount_egp', '>', 0)
            ->selectRaw('student_id, SUM(due_amount_egp) as total_due, COUNT(*) as due_groups')
            ->groupBy('student_id')
            ->get();

        foreach ($dueRows as $row) {
            $cid = (int) $row->student_id;
            $totalDue = round((float) $row->total_due, 0);
            if ($totalDue <= 0) {
                continue;
            }
            $childName = (string) ($childMap->get($cid)?->name ?: 'الطالب');
            $dueFmt = number_format($totalDue, 0);

            $this->notify($parent->id, ParentNotificationType::TUITION_DUE_REMINDER, [
                'student_id' => $cid,
                'title_ar' => "مستحقات مصروفات غير مسددة لـ {$childName} ({$dueFmt} ج.م)",
                'title_en' => "Outstanding Tuition Balance for {$childName} ({$dueFmt} EGP)",
                'body_ar' => "توجد مصروفات مستحقة بقيمة {$dueFmt} ج.م على مجموعات «{$childName}» — يرجى مراجعة تبويب المصروفات والاشتراكات.",
                'body_en' => "There is an outstanding balance of {$dueFmt} EGP for {$childName}'s cohorts.",
                'action_url' => '/parent/dashboard?tab=financials',
                'priority' => 'urgent',
                'metadata' => ['childName' => $childName, 'totalDueEgp' => $totalDue],
                'dedupe_key' => "p9:due-sum:{$cid}:{$today}",
            ]);
        }
    }

    /**
     * P11: Active paid child subscription renewing/expiring within 3 days.
     *
     * @param  Collection<int, User>  $children
     */
    protected function syncSubscriptionRenewalReminders(User $parent, $children, Carbon $now, string $today): void
    {
        $childIds = $children->pluck('id')->map(fn ($id) => (int) $id)->all();
        $childMap = $children->keyBy('id');

        $expiringSubs = StudentSubscription::query()
            ->whereIn('student_id', $childIds)
            ->where('status', 'active')
            ->where('amount_egp', '>', 0)
            ->whereNotNull('renews_at')
            ->whereBetween('renews_at', [$now, $now->copy()->addDays(3)])
            ->get(['id', 'uuid', 'student_id', 'plan_name_ar', 'renews_at']);

        foreach ($expiringSubs as $sub) {
            $cid = (int) $sub->student_id;
            $childName = (string) ($childMap->get($cid)?->name ?: 'الطالب');
            $daysLeft = max(1, (int) ceil($now->diffInHours($sub->renews_at) / 24));
            $planName = (string) ($sub->plan_name_ar ?: 'باقة الطالب');

            $this->notify($parent->id, ParentNotificationType::CHILD_SUBSCRIPTION_UPDATED, [
                'student_id' => $cid,
                'title_ar' => "قرب انتهاء اشتراك {$childName} (خلال {$daysLeft} أيام)",
                'title_en' => "{$childName}'s Subscription Renews in {$daysLeft} Day(s)",
                'body_ar' => "ينتهي اشتراك «{$planName}» للطالب «{$childName}» خلال {$daysLeft} أيام — راجع المصروفات لتجنب توقف المزايا.",
                'body_en' => "{$childName}'s \"{$planName}\" subscription expires in {$daysLeft} day(s).",
                'action_url' => '/parent/dashboard?tab=financials',
                'priority' => 'urgent',
                'metadata' => ['childName' => $childName, 'subscriptionUuid' => $sub->uuid, 'daysLeft' => $daysLeft],
                'dedupe_key' => "p11:sub-exp:{$sub->id}:{$today}",
            ]);
        }
    }

    /**
     * Batch-lookup parents who muted a specific category (respecting both new preferences table & legacy ParentProfile toggles).
     *
     * @param  list<int>  $parentIds
     * @return array<int, true>
     */
    protected function getMutedParentIds(array $parentIds, string $category): array
    {
        $rows = DB::table('parent_notification_preferences')
            ->whereIn('parent_id', $parentIds)
            ->whereNotNull('preferences')
            ->get(['parent_id', 'preferences']);

        $muted = [];
        $explicitParentIds = [];
        foreach ($rows as $row) {
            $pid = (int) $row->parent_id;
            $explicitParentIds[$pid] = true;
            $prefs = is_string($row->preferences) ? json_decode($row->preferences, true) : $row->preferences;
            if (is_array($prefs) && array_key_exists($category, $prefs) && $prefs[$category] === false) {
                $muted[$pid] = true;
            }
        }

        // For parents without an explicit preferences JSON row yet, honor legacy ParentProfile columns
        if (in_array($category, ['financials', 'achievements'], true)) {
            $remainingIds = array_values(array_filter($parentIds, fn (int $id) => ! isset($explicitParentIds[$id])));
            if (! empty($remainingIds)) {
                $col = $category === 'financials' ? 'notify_tuition_renewal' : 'notify_achievements_certificates';
                $legacyMuted = DB::table('parent_profiles')
                    ->whereIn('user_id', $remainingIds)
                    ->where($col, false)
                    ->pluck('user_id')
                    ->all();

                foreach ($legacyMuted as $pid) {
                    $muted[(int) $pid] = true;
                }
            }
        }

        return $muted;
    }

    protected function sanitizePriority(?string $priority, string $fallback): string
    {
        $value = strtolower(trim((string) $priority));

        return in_array($value, ['normal', 'urgent'], true) ? $value : $fallback;
    }

    protected function unreadCacheKey(int $parentId): string
    {
        return "parent_notif_unread_v1:{$parentId}";
    }

    protected function urgentCacheKey(int $parentId): string
    {
        return "parent_notif_urgent_v1:{$parentId}";
    }

    protected function forgetCaches(int $parentId): void
    {
        Cache::forget($this->unreadCacheKey($parentId));
        Cache::forget($this->urgentCacheKey($parentId));
    }
}
