<?php

namespace App\Services\V1\Teacher;

use App\Enums\EnrollmentStatus;
use App\Enums\ExamSubmissionStatus;
use App\Enums\HomeworkSubmissionStatus;
use App\Enums\RiskSignalStatus;
use App\Enums\TeacherNotificationType;
use App\Enums\TeacherPlanTier;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Resources\V1\Teacher\TeacherNotificationResource;
use App\Models\Course;
use App\Models\CourseLeague;
use App\Models\ExamSubmission;
use App\Models\GroupEnrollment;
use App\Models\HomeworkSubmission;
use App\Models\Lesson;
use App\Models\StudentRiskSignal;
use App\Models\StudyGroup;
use App\Models\TeacherNotification;
use App\Models\TeacherProfile;
use App\Models\TeacherSubscription;
use App\Models\User;
use App\Repositories\Contracts\TeacherProfileRepositoryInterface;
use App\Services\BaseService;
use App\Services\V1\NotificationRealtimeBroker;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Centralized, fail-safe, high-throughput Teacher Notification Engine.
 *
 * Design guarantees:
 * - Zero N+1 bulk dispatch via chunked `insertOrIgnore` (500 rows per query).
 * - Deduplication via unique `dedupe_key` (safe against retries & concurrent events).
 * - Fail-safe isolation: notification dispatch errors are logged and NEVER break business transactions.
 * - Cached unread badge & urgent-flag counters (`Cache::remember`) invalidated instantaneously on every mutation.
 * - Strict multi-tenant isolation enforced via `BelongsToTeacher::forTeacher()`.
 */
class TeacherNotificationService extends BaseService
{
    public const DEFAULT_PREFERENCES = [
        'students' => true,
        'exams' => true,
        'homeworks' => true,
        'studio' => true,
        'centers' => true,
        'financials' => true,
        'alerts' => true,
        'leagues' => true,
        'system' => true, // Security & platform alerts are always enforced on delivery
    ];

    public function __construct(
        protected TeacherProfileRepositoryInterface $profileRepository,
        protected TeacherBillingService $billingService,
        protected NotificationRealtimeBroker $realtimeBroker,
    ) {}

    /**
     * Dispatch a single notification to one teacher (fail-safe + preference-aware + deduped).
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
    public function notify(int $teacherId, TeacherNotificationType $type, array $payload): bool
    {
        if ($teacherId <= 0) {
            return false;
        }

        return $this->notifyMany([$teacherId], $type, $payload) > 0;
    }

    /**
     * Bulk-dispatch one notification to many teachers in a single chunked SQL query (Zero N+1).
     *
     * @param  array<int, int|string>  $teacherIds
     * @param  array<string, mixed>  $payload
     */
    public function notifyMany(array $teacherIds, TeacherNotificationType $type, array $payload): int
    {
        try {
            $cleanIds = array_values(array_unique(array_filter(
                array_map('intval', $teacherIds),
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

            // Verify target IDs are teacher accounts (prevents center/student IDs leaking in)
            $eligibleIds = User::query()
                ->whereIn('id', $cleanIds)
                ->where('role', UserRole::TEACHER->value)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if (empty($eligibleIds)) {
                return 0;
            }

            // System/security alerts cannot be muted by category preferences
            if ($category !== 'system') {
                $mutedMap = $this->getMutedTeacherIds($eligibleIds, $category);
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
                foreach ($chunk as $tid) {
                    $rows[] = [
                        'uuid' => (string) Str::uuid(),
                        'teacher_id' => $tid,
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
                        'dedupe_key' => $baseDedupe !== null ? "{$baseDedupe}:t{$tid}" : null,
                        'read_at' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                $chunkInserted = (int) DB::table('teacher_notifications')->insertOrIgnore($rows);
                $inserted += $chunkInserted;

                if ($chunkInserted > 0) {
                    foreach ($chunk as $tid) {
                        $this->forgetUnreadCache($tid);
                        $this->realtimeBroker->publish('teacher', $tid);
                    }
                }
            }

            return $inserted;
        } catch (Throwable $e) {
            Log::warning('Teacher notification dispatch skipped cleanly due to error.', [
                'type' => $type->value,
                'error' => $e->getMessage(),
            ]);

            return 0;
        }
    }

    /**
     * Broadcast a platform notification to every active teacher in chunked batches (Zero N+1).
     *
     * @param  array<string, mixed>  $payload
     */
    public function notifyAllActiveTeachers(TeacherNotificationType $type, array $payload): int
    {
        try {
            $totalInserted = 0;

            User::query()
                ->where('role', UserRole::TEACHER->value)
                ->where('status', UserStatus::ACTIVE->value)
                ->select('id')
                ->chunkById(500, function ($teachers) use ($type, $payload, &$totalInserted): void {
                    $ids = $teachers->pluck('id')->all();
                    $totalInserted += $this->notifyMany($ids, $type, $payload);
                });

            return $totalInserted;
        } catch (Throwable $e) {
            Log::warning('notifyAllActiveTeachers failed cleanly.', [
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
    public function liveDelta(User $teacher, int $afterId = 0, int $clientRev = 0): array
    {
        $this->syncDynamicReminders($teacher);

        $state = $this->realtimeBroker->readState('teacher', $teacher->id);
        if ($state === null || $state['unreadCount'] === null || $state['hasUrgentUnread'] === null) {
            $latestId = (int) (TeacherNotification::query()->forTeacher($teacher)->max('id') ?? 0);
            $unreadCount = (int) TeacherNotification::query()->forTeacher($teacher)->unread()->count();
            $hasUrgent = $unreadCount > 0 && TeacherNotification::query()
                ->forTeacher($teacher)
                ->unread()
                ->where('priority', 'urgent')
                ->exists();

            $state = $this->realtimeBroker->primeState('teacher', $teacher->id, $latestId, $unreadCount, $hasUrgent);
            Cache::put($this->unreadCacheKey($teacher->id), $unreadCount, now()->addSeconds(60));
            Cache::put($this->urgentCacheKey($teacher->id), $hasUrgent, now()->addSeconds(60));
        }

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
            $newRows = TeacherNotification::query()
                ->forTeacher($teacher)
                ->where('id', '>', $afterId)
                ->orderBy('id')
                ->limit(10)
                ->get();

            if ($newRows->isNotEmpty()) {
                $resolvedLatestId = max($resolvedLatestId, (int) $newRows->last()->id);
                $items = TeacherNotificationResource::collection($newRows)->resolve();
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
     * Paginated teacher inbox with unread counts, category breakdown, and preferences.
     *
     * @param  array{category?: ?string, unread_only?: bool, per_page?: int, page?: int}  $filters
     * @return array<string, mixed>
     */
    public function list(User $teacher, array $filters = []): array
    {
        $this->syncDynamicReminders($teacher);

        $perPage = max(5, min(50, (int) ($filters['per_page'] ?? 20)));
        $category = isset($filters['category']) ? trim((string) $filters['category']) : '';
        $unreadOnly = (bool) ($filters['unread_only'] ?? false);

        $query = TeacherNotification::query()
            ->forTeacher($teacher)
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($category !== '' && $category !== 'all' && in_array($category, TeacherNotificationType::categories(), true)) {
            $query->inCategory($category);
        }

        if ($unreadOnly) {
            $query->unread();
        }

        $paginator = $query->paginate($perPage);

        $categoryUnread = TeacherNotification::query()
            ->forTeacher($teacher)
            ->unread()
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category')
            ->map(fn ($v) => (int) $v)
            ->all();

        $totalUnread = array_sum($categoryUnread);
        Cache::put($this->unreadCacheKey($teacher->id), $totalUnread, now()->addSeconds(60));

        return [
            'items' => TeacherNotificationResource::collection($paginator->items())->resolve(),
            'unreadCount' => $totalUnread,
            'unreadByCategory' => $categoryUnread,
            'preferences' => $this->getPreferences($teacher),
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
     * Ultra-light cached unread counter for Navbar & Sidebar badge polling.
     */
    public function unreadCount(User $teacher): int
    {
        $this->syncDynamicReminders($teacher);

        return (int) Cache::remember(
            $this->unreadCacheKey($teacher->id),
            now()->addSeconds(60),
            fn () => TeacherNotification::query()->forTeacher($teacher)->unread()->count()
        );
    }

    /**
     * Cached indicator of whether the teacher currently has an unread urgent notification.
     */
    public function hasUrgentUnread(User $teacher): bool
    {
        return (bool) Cache::remember(
            $this->urgentCacheKey($teacher->id),
            now()->addSeconds(60),
            fn () => TeacherNotification::query()
                ->forTeacher($teacher)
                ->unread()
                ->where('priority', 'urgent')
                ->exists()
        );
    }

    /**
     * Mark a single notification as read (enforces strict teacher ownership).
     *
     * @return array<string, mixed>
     */
    public function markRead(User $teacher, string $uuid): array
    {
        $notification = TeacherNotification::query()
            ->forTeacher($teacher)
            ->where('uuid', $uuid)
            ->firstOrFail();

        if ($notification->read_at === null) {
            $notification->forceFill(['read_at' => now()])->save();
            $this->forgetUnreadCache($teacher->id);
            $this->realtimeBroker->publish('teacher', $teacher->id);
        }

        return [
            'notification' => (new TeacherNotificationResource($notification))->resolve(),
            'unreadCount' => $this->unreadCount($teacher),
        ];
    }

    /**
     * Mark all unread notifications (or a specific category) as read in one UPDATE query.
     *
     * @return array{markedCount: int, unreadCount: int}
     */
    public function markAllRead(User $teacher, ?string $category = null): array
    {
        $query = TeacherNotification::query()->forTeacher($teacher)->unread();

        if ($category !== null && $category !== '' && $category !== 'all' && in_array($category, TeacherNotificationType::categories(), true)) {
            $query->inCategory($category);
        }

        $marked = $query->update([
            'read_at' => now(),
            'updated_at' => now(),
        ]);

        $this->forgetUnreadCache($teacher->id);
        $this->realtimeBroker->publish('teacher', $teacher->id);

        return [
            'markedCount' => (int) $marked,
            'unreadCount' => $this->unreadCount($teacher),
        ];
    }

    /**
     * Permanently delete a single teacher notification (enforces strict teacher ownership).
     *
     * @return array{deleted: bool, unreadCount: int}
     */
    public function delete(User $teacher, string $uuid): array
    {
        $notification = TeacherNotification::query()
            ->forTeacher($teacher)
            ->where('uuid', $uuid)
            ->firstOrFail();

        $notification->delete();
        $this->forgetUnreadCache($teacher->id);
        $this->realtimeBroker->publish('teacher', $teacher->id);

        return [
            'deleted' => true,
            'unreadCount' => $this->unreadCount($teacher),
        ];
    }

    /**
     * Delete all already-read notifications for a teacher in a single SQL statement.
     *
     * @return array{deletedCount: int, unreadCount: int}
     */
    public function clearRead(User $teacher): array
    {
        $deleted = TeacherNotification::query()
            ->forTeacher($teacher)
            ->whereNotNull('read_at')
            ->delete();

        $this->forgetUnreadCache($teacher->id);
        $this->realtimeBroker->publish('teacher', $teacher->id);

        return [
            'deletedCount' => (int) $deleted,
            'unreadCount' => $this->unreadCount($teacher),
        ];
    }

    /**
     * Retrieve normalized notification category preferences from TeacherProfile.
     *
     * @return array<string, bool>
     */
    public function getPreferences(User $teacher): array
    {
        $raw = TeacherProfile::query()
            ->where('user_id', $teacher->id)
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
     * Persist updated teacher notification category preferences safely.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, bool>
     */
    public function updatePreferences(User $teacher, array $input): array
    {
        $current = $this->getPreferences($teacher);

        foreach (self::DEFAULT_PREFERENCES as $key => $default) {
            if ($key === 'system') {
                $current['system'] = true;

                continue;
            }
            if (array_key_exists($key, $input)) {
                $current[$key] = filter_var($input[$key], FILTER_VALIDATE_BOOLEAN);
            }
        }

        $profile = $this->profileRepository->firstOrCreateForTeacher($teacher);
        $profile->forceFill(['notifications' => $current])->save();

        return $current;
    }

    /**
     * Generate time-sensitive & threshold smart reminders (rate-limited to once every 10 min per teacher).
     * Covers: T4 (Group Capacity), T7 (Pending Exam Grading), T9 (Pending Homework Grading),
     * T18 (Subscription Expiring), T19 (Plan Quota Near Limit), T21 (Unresolved Risk Signals),
     * and T22 (League Ending Soon / Ready to Crown).
     */
    public function syncDynamicReminders(User $teacher, bool $force = false): void
    {
        $lockKey = "teacher_notif_sync_v1:{$teacher->id}";
        if (! $force && ! Cache::add($lockKey, 1, now()->addMinutes(10))) {
            return;
        }

        try {
            $now = Carbon::now();
            $today = $now->toDateString();

            $this->syncGroupCapacityAlerts($teacher, $today);
            $this->syncPendingExamGradingReminder($teacher, $today);
            $this->syncPendingHomeworkGradingReminder($teacher, $today);
            $this->syncExpiringSubscriptionReminder($teacher, $now);
            $this->syncPlanQuotaNearLimitAlerts($teacher, $today);
            $this->syncUnresolvedRiskSignalsReminder($teacher, $today);
            $this->syncLeagueClosingReminders($teacher, $now, $today);
        } catch (Throwable $e) {
            Log::warning('Teacher dynamic notification sync skipped cleanly.', [
                'teacher_id' => $teacher->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * T4: Active teacher study group reaching >= 90% or 100% student capacity.
     */
    protected function syncGroupCapacityAlerts(User $teacher, string $today): void
    {
        $groups = StudyGroup::query()
            ->where('teacher_id', $teacher->id)
            ->whereNull('center_id')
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

            $this->notify($teacher->id, TeacherNotificationType::GROUP_CAPACITY_ALERT, [
                'title_ar' => $isFull ? 'اكتمل عدد مجموعة دراسية' : 'مجموعة تقترب من اكتمال السعة',
                'title_en' => $isFull ? 'Study Group Reached Full Capacity' : 'Study Group Near Capacity',
                'body_ar' => $isFull
                    ? "اكتملت سعة مجموعة «{$group->name_ar}» ({$enrolled}/{$max} طالب). يمكنك رفع السعة أو فتح مجموعة جديدة."
                    : "وصلت مجموعة «{$group->name_ar}» إلى {$pct}% من سعتها ({$enrolled}/{$max} طالب).",
                'body_en' => $isFull
                    ? "Group \"{$group->name_en}\" is now full ({$enrolled}/{$max} students). Consider increasing capacity."
                    : "Group \"{$group->name_en}\" has reached {$pct}% capacity ({$enrolled}/{$max} students).",
                'action_url' => '/teacher/classes',
                'priority' => $isFull ? 'urgent' : 'normal',
                'metadata' => [
                    'groupUuid' => $group->uuid,
                    'enrolledCount' => $enrolled,
                    'maxStudents' => $max,
                    'percent' => $pct,
                ],
                'dedupe_key' => "t4:cap:{$group->id}:{$bucket}:{$today}",
            ]);
        }
    }

    /**
     * T7: Daily summary reminder for essay exam submissions awaiting manual grading.
     */
    protected function syncPendingExamGradingReminder(User $teacher, string $today): void
    {
        $pendingCount = ExamSubmission::query()
            ->where('status', ExamSubmissionStatus::SUBMITTED->value)
            ->whereHas('exam', fn ($q) => $q->where('teacher_id', $teacher->id))
            ->count();

        if ($pendingCount <= 0) {
            return;
        }

        $this->notify($teacher->id, TeacherNotificationType::PENDING_EXAM_GRADING_REMINDER, [
            'title_ar' => 'إجابات امتحانات بانتظار التصحيح',
            'title_en' => 'Exam Submissions Awaiting Grading',
            'body_ar' => "لديك {$pendingCount} تسليم امتحان يحتوي على أسئلة مقالية بانتظار المراجعة ورصد الدرجات.",
            'body_en' => "You have {$pendingCount} exam submission(s) with essay questions waiting for manual grading.",
            'action_url' => '/teacher/exams',
            'metadata' => ['pendingCount' => $pendingCount],
            'dedupe_key' => "t7:exam-grade:{$today}",
        ]);
    }

    /**
     * T9: Daily summary reminder for homework submissions awaiting teacher review.
     */
    protected function syncPendingHomeworkGradingReminder(User $teacher, string $today): void
    {
        $pendingCount = HomeworkSubmission::query()
            ->where('status', HomeworkSubmissionStatus::PENDING->value)
            ->whereHas('homework', fn ($q) => $q->where('teacher_id', $teacher->id))
            ->count();

        if ($pendingCount <= 0) {
            return;
        }

        $this->notify($teacher->id, TeacherNotificationType::PENDING_HOMEWORK_GRADING_REMINDER, [
            'title_ar' => 'واجبات طلابية بانتظار التصحيح',
            'title_en' => 'Homework Submissions Pending Review',
            'body_ar' => "لديك {$pendingCount} تسليم واجب منزلي بانتظار التصحيح وتقييم الطلاب.",
            'body_en' => "You have {$pendingCount} homework submission(s) waiting for your review and grade.",
            'action_url' => '/teacher/homework',
            'metadata' => ['pendingCount' => $pendingCount],
            'dedupe_key' => "t9:hw-grade:{$today}",
        ]);
    }

    /**
     * T18: Teacher Plus/Pro subscription expiring within 3 days.
     */
    protected function syncExpiringSubscriptionReminder(User $teacher, Carbon $now): void
    {
        $sub = TeacherSubscription::query()
            ->where('teacher_id', $teacher->id)
            ->where('status', 'active')
            ->where('plan_tier', '!=', TeacherPlanTier::FREE->value)
            ->whereNotNull('renews_at')
            ->whereBetween('renews_at', [$now, $now->copy()->addDays(3)])
            ->orderBy('renews_at')
            ->first();

        if (! $sub || ! $sub->renews_at) {
            return;
        }

        $daysLeft = max(1, (int) ceil($now->diffInHours($sub->renews_at, false) / 24));
        $endDate = $sub->renews_at->toDateString();
        $planAr = $sub->plan_name_ar ?: ($sub->plan_tier instanceof TeacherPlanTier ? $sub->plan_tier->labelAr() : 'الباقة المدفوعة');
        $planEn = $sub->plan_name_en ?: ($sub->plan_tier instanceof TeacherPlanTier ? $sub->plan_tier->labelEn() : 'Paid Plan');

        $this->notify($teacher->id, TeacherNotificationType::SUBSCRIPTION_EXPIRING, [
            'title_ar' => 'اشتراكك يقترب من الانتهاء',
            'title_en' => 'Your Subscription Is Expiring Soon',
            'body_ar' => "متبقي {$daysLeft} يوم على انتهاء «{$planAr}» بتاريخ {$endDate}. جدّد اشتراكك للحفاظ على جميع الصلاحيات دون انقطاع.",
            'body_en' => "{$daysLeft} day(s) remaining on \"{$planEn}\" (ends {$endDate}). Renew soon to keep all features active.",
            'action_url' => '/teacher/billing',
            'priority' => 'urgent',
            'metadata' => ['subscriptionId' => $sub->id, 'renewsAt' => $sub->renews_at->toIso8601String()],
            'dedupe_key' => "t18:sub:{$sub->id}:{$endDate}",
        ]);
    }

    /**
     * T19: Teacher approaching or hitting >= 85% of active plan tier limits.
     */
    protected function syncPlanQuotaNearLimitAlerts(User $teacher, string $today): void
    {
        $tier = $this->billingService->resolveActivePlanTier($teacher);

        $checks = [];
        if ($tier->maxCourses() !== null) {
            $checks[] = [
                'key' => 'courses',
                'used' => Course::query()->where('teacher_id', $teacher->id)->count(),
                'max' => $tier->maxCourses(),
                'labelAr' => 'الكورسات',
                'labelEn' => 'courses',
            ];
        }
        if ($tier->maxLessons() !== null) {
            $checks[] = [
                'key' => 'lessons',
                'used' => Lesson::query()->where('teacher_id', $teacher->id)->count(),
                'max' => $tier->maxLessons(),
                'labelAr' => 'الحصص المسجلة',
                'labelEn' => 'lessons',
            ];
        }
        if ($tier->maxGroups() !== null) {
            $checks[] = [
                'key' => 'groups',
                'used' => StudyGroup::query()
                    ->where('teacher_id', $teacher->id)
                    ->whereNull('center_id')
                    ->where('status', 'active')
                    ->count(),
                'max' => $tier->maxGroups(),
                'labelAr' => 'المجموعات الدراسية',
                'labelEn' => 'study groups',
            ];
        }
        if ($tier->maxStudents() !== null) {
            $teacherGroupIds = StudyGroup::query()
                ->where('teacher_id', $teacher->id)
                ->whereNull('center_id')
                ->where('status', 'active')
                ->pluck('id')
                ->all();

            $usedStudents = ! empty($teacherGroupIds)
                ? (int) GroupEnrollment::query()
                    ->whereIn('study_group_id', $teacherGroupIds)
                    ->where('status', EnrollmentStatus::ENROLLED->value)
                    ->distinct('student_id')
                    ->count('student_id')
                : 0;

            $checks[] = [
                'key' => 'students',
                'used' => $usedStudents,
                'max' => $tier->maxStudents(),
                'labelAr' => 'الطلاب المسجلين',
                'labelEn' => 'enrolled students',
            ];
        }

        foreach ($checks as $item) {
            $max = (int) $item['max'];
            $used = (int) $item['used'];
            if ($max <= 0 || $used <= 0) {
                continue;
            }

            $ratio = $used / $max;
            if ($ratio < 0.85) {
                continue;
            }

            $reached = $used >= $max;
            $pct = min(100, (int) round($ratio * 100));

            $this->notify($teacher->id, TeacherNotificationType::PLAN_QUOTA_NEAR_LIMIT, [
                'title_ar' => $reached
                    ? "وصلت للحد الأقصى من {$item['labelAr']}"
                    : "اقتربت من الحد الأقصى لـ {$item['labelAr']}",
                'title_en' => $reached
                    ? "Plan Limit Reached for {$item['labelEn']}"
                    : "Approaching Plan Limit for {$item['labelEn']}",
                'body_ar' => "استهلكت {$used} من أصل {$max} ({$pct}%) ضمن «{$tier->labelAr()}». يمكنك الترقية لباقة أعلى للتوسع بحرية.",
                'body_en' => "You have used {$used} of {$max} {$item['labelEn']} ({$pct}%) on {$tier->labelEn()}. Upgrade for higher limits.",
                'action_url' => '/teacher/billing',
                'metadata' => [
                    'tier' => $tier->value,
                    'resource' => $item['key'],
                    'used' => $used,
                    'max' => $max,
                ],
                'dedupe_key' => "t19:quota:{$tier->value}:{$item['key']}:{$today}",
            ]);
        }
    }

    /**
     * T21: Daily reminder when unresolved at-risk student signals are waiting in radar.
     */
    protected function syncUnresolvedRiskSignalsReminder(User $teacher, string $today): void
    {
        $detectedCount = StudentRiskSignal::query()
            ->where('teacher_id', $teacher->id)
            ->where('status', RiskSignalStatus::DETECTED->value)
            ->count();

        if ($detectedCount <= 0) {
            return;
        }

        $this->notify($teacher->id, TeacherNotificationType::AT_RISK_STUDENT_ALERT, [
            'title_ar' => 'رادار الطلاب: حالات تحتاج تدخلك',
            'title_en' => 'Student Risk Radar: Attention Required',
            'body_ar' => "رصد النظام {$detectedCount} طالب يعانون من تراجع في الأداء أو الحضور ويحتاجون لمتابعة مبكرة.",
            'body_en' => "The early-warning radar flagged {$detectedCount} student(s) needing timely academic intervention.",
            'action_url' => '/teacher/dashboard',
            'priority' => 'urgent',
            'metadata' => ['detectedCount' => $detectedCount],
            'dedupe_key' => "t21:risk-summary:{$today}",
        ]);
    }

    /**
     * T22: Active teacher CourseLeague ending within 24h OR ended and awaiting crowning.
     */
    protected function syncLeagueClosingReminders(User $teacher, Carbon $now, string $today): void
    {
        $leagues = CourseLeague::query()
            ->where('teacher_id', $teacher->id)
            ->whereNull('crowned_at')
            ->whereNotNull('ends_at')
            ->where('ends_at', '<=', $now->copy()->addDay())
            ->limit(10)
            ->get(['id', 'uuid', 'title_ar', 'course_name_ar', 'is_active', 'ends_at']);

        foreach ($leagues as $league) {
            $isReadyToCrown = $league->ends_at->isPast() || ! $league->is_active;
            $state = $isReadyToCrown ? 'crown' : 'soon';
            $leagueTitle = $league->title_ar ?: ($league->course_name_ar ?: 'دوري الكورس');

            $this->notify($teacher->id, TeacherNotificationType::LEAGUE_ENDING_OR_READY_TO_CROWN, [
                'title_ar' => $isReadyToCrown ? 'الدوري جاهز لتتويج الأوائل 🏆' : 'الدوري ينتهي خلال 24 ساعة',
                'title_en' => $isReadyToCrown ? 'League Ready to Crown Winners 🏆' : 'Course League Ending Within 24h',
                'body_ar' => $isReadyToCrown
                    ? "انتهت جولة «{$leagueTitle}» وبانتظار اعتمادك لتتويج الأوائل وإصدار شهاداتهم."
                    : "تنتهي جولة «{$leagueTitle}» خلال أقل من 24 ساعة — تابع الترتيب النهائي قبل التتويج.",
                'body_en' => $isReadyToCrown
                    ? "Round \"{$leagueTitle}\" has ended and is ready for you to crown the winners."
                    : "Round \"{$leagueTitle}\" ends in less than 24 hours — review the standings before crowning.",
                'action_url' => '/teacher/league',
                'priority' => $isReadyToCrown ? 'urgent' : 'normal',
                'metadata' => [
                    'leagueUuid' => $league->uuid,
                    'readyToCrown' => $isReadyToCrown,
                    'endsAt' => $league->ends_at->toIso8601String(),
                ],
                'dedupe_key' => "t22:league:{$league->id}:{$state}:{$today}",
            ]);
        }
    }

    /**
     * Batch-lookup teachers who explicitly muted a specific notification category.
     *
     * @param  list<int>  $teacherIds
     * @return array<int, true>
     */
    protected function getMutedTeacherIds(array $teacherIds, string $category): array
    {
        $profiles = TeacherProfile::query()
            ->whereIn('user_id', $teacherIds)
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

    protected function unreadCacheKey(int $teacherId): string
    {
        return "teacher_notif_unread_v1:{$teacherId}";
    }

    protected function urgentCacheKey(int $teacherId): string
    {
        return "teacher_notif_urgent_v1:{$teacherId}";
    }

    protected function forgetUnreadCache(int $teacherId): void
    {
        Cache::forget($this->unreadCacheKey($teacherId));
        Cache::forget($this->urgentCacheKey($teacherId));
    }
}
