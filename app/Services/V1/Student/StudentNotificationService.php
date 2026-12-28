<?php

namespace App\Services\V1\Student;

use App\Enums\DirectPaymentStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\ExamStatus;
use App\Enums\StudentNotificationType;
use App\Enums\StudentPlanTier;
use App\Http\Resources\V1\Student\StudentNotificationResource;
use App\Jobs\FanOutNotificationCacheJob;
use App\Models\Exam;
use App\Models\ExamSubmission;
use App\Models\GroupEnrollment;
use App\Models\Homework;
use App\Models\HomeworkSubmission;
use App\Models\StudentDirectPayment;
use App\Models\StudentNotification;
use App\Models\StudentProfile;
use App\Models\StudentSubscription;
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
 * Centralized, fail-safe, high-throughput Student Notification Engine.
 *
 * Design guarantees:
 * - Zero N+1 bulk dispatch via chunked `insertOrIgnore` (500 rows per query).
 * - Deduplication via unique `dedupe_key` (safe against retries & concurrent events).
 * - Fail-safe isolation: notification dispatch errors are logged and NEVER break business transactions.
 * - Cached unread badge counter (`Cache::remember`) invalidated instantaneously on every mutation.
 * - Strict multi-tenant isolation enforced via `BelongsToStudent::forStudent()`.
 */
class StudentNotificationService extends BaseService
{
    public const DEFAULT_PREFERENCES = [
        'groups' => true,
        'lessons' => true,
        'exams' => true,
        'homeworks' => true,
        'schedule' => true,
        'gamification' => true,
        'billing' => true,
        'system' => true, // Security alerts are always enforced on delivery
    ];

    public function __construct(
        protected StudentAccessService $accessService,
        protected NotificationRealtimeBroker $realtimeBroker,
    ) {}

    /**
     * Dispatch a single notification to one student (fail-safe + preference-aware + deduped).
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
    public function notify(int $studentId, StudentNotificationType $type, array $payload): bool
    {
        if ($studentId <= 0) {
            return false;
        }

        return $this->notifyMany([$studentId], $type, $payload) > 0;
    }

    /**
     * Bulk-dispatch one notification to many students in a single chunked SQL query (Zero N+1).
     *
     * @param  array<int, int|string>  $studentIds
     * @param  array<string, mixed>  $payload
     */
    public function notifyMany(array $studentIds, StudentNotificationType $type, array $payload): int
    {
        try {
            $cleanIds = array_values(array_unique(array_filter(
                array_map('intval', $studentIds),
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

            // Verify target IDs are active student accounts and respect per-category mute preferences
            $eligibleIds = User::query()
                ->whereIn('id', $cleanIds)
                ->where('role', 'student')
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if (empty($eligibleIds)) {
                return 0;
            }

            // Security/system alerts cannot be muted by preferences
            if ($category !== 'system') {
                $mutedMap = $this->getMutedStudentIds($eligibleIds, $category);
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
            $titleAr = mb_substr(self::sanitizeCopy((string) ($payload['title_ar'] ?? '')), 0, 220);
            $titleEn = mb_substr(self::sanitizeCopy((string) ($payload['title_en'] ?? $titleAr)), 0, 220);
            $bodyAr = self::sanitizeCopy((string) ($payload['body_ar'] ?? ''));
            $bodyEn = self::sanitizeCopy((string) ($payload['body_en'] ?? $bodyAr));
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
                foreach ($chunk as $sid) {
                    $rows[] = [
                        'uuid' => (string) Str::uuid(),
                        'student_id' => $sid,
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
                        'dedupe_key' => $baseDedupe !== null ? "{$baseDedupe}:s{$sid}" : null,
                        'read_at' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                $chunkInserted = (int) DB::table('student_notifications')->insertOrIgnore($rows);
                $inserted += $chunkInserted;

                if ($chunkInserted > 0) {
                    if (count($chunk) > 25) {
                        FanOutNotificationCacheJob::dispatch('student', array_values(array_map('intval', $chunk)))
                            ->afterCommit();
                    } else {
                        foreach ($chunk as $sid) {
                            $this->forgetUnreadCache($sid);
                            $this->realtimeBroker->publish('student', $sid);
                        }
                    }
                }
            }

            return $inserted;
        } catch (Throwable $e) {
            Log::warning('Student notification dispatch skipped cleanly due to error.', [
                'type' => $type->value,
                'error' => $e->getMessage(),
            ]);

            return 0;
        }
    }

    /**
     * Notify every actively enrolled student in a specific StudyGroup.
     *
     * @param  array<string, mixed>  $payload
     */
    public function notifyGroupStudents(int $studyGroupId, StudentNotificationType $type, array $payload): int
    {
        if ($studyGroupId <= 0) {
            return 0;
        }

        try {
            $studentIds = GroupEnrollment::query()
                ->where('study_group_id', $studyGroupId)
                ->where('status', EnrollmentStatus::ENROLLED->value)
                ->pluck('student_id')
                ->all();

            return $this->notifyMany($studentIds, $type, $payload);
        } catch (Throwable $e) {
            Log::warning('notifyGroupStudents failed cleanly.', [
                'study_group_id' => $studyGroupId,
                'type' => $type->value,
                'error' => $e->getMessage(),
            ]);

            return 0;
        }
    }

    /**
     * Notify all students entitled to a teacher's course or cohort content (mirrors StudentAccessService).
     *
     * @param  array<string, mixed>  $payload
     */
    public function notifyTeacherAudience(
        int $teacherId,
        ?int $courseId,
        StudentNotificationType $type,
        array $payload,
        ?int $studyGroupId = null,
    ): int {
        if ($teacherId <= 0) {
            return 0;
        }

        if ($studyGroupId !== null && $studyGroupId > 0) {
            return $this->notifyGroupStudents($studyGroupId, $type, $payload);
        }

        try {
            $groupQuery = StudyGroup::query()
                ->where('teacher_id', $teacherId)
                ->where('status', 'active');

            if ($courseId !== null && $courseId > 0) {
                $groupQuery->where(function ($q) use ($courseId) {
                    $q->where('course_id', $courseId)->orWhereNull('course_id');
                });
            }

            $groupIds = $groupQuery->pluck('id')->all();

            $enrolledIds = ! empty($groupIds)
                ? GroupEnrollment::query()
                    ->whereIn('study_group_id', $groupIds)
                    ->where('status', EnrollmentStatus::ENROLLED->value)
                    ->pluck('student_id')
                    ->all()
                : [];

            $paidQuery = StudentDirectPayment::query()
                ->where('teacher_id', $teacherId)
                ->where('status', DirectPaymentStatus::CONFIRMED->value);

            if ($courseId !== null && $courseId > 0) {
                $paidQuery->where(function ($q) use ($courseId) {
                    $q->where('course_id', $courseId)->orWhereNull('course_id');
                });
            }

            $paidIds = $paidQuery->pluck('student_id')->all();

            return $this->notifyMany(array_merge($enrolledIds, $paidIds), $type, $payload);
        } catch (Throwable $e) {
            Log::warning('notifyTeacherAudience failed cleanly.', [
                'teacher_id' => $teacherId,
                'course_id' => $courseId,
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
    public function liveDelta(User $student, int $afterId = 0, int $clientRev = 0): array
    {
        $this->syncDynamicReminders($student);

        $state = $this->realtimeBroker->readState('student', $student->id);
        if ($state === null || $state['unreadCount'] === null || $state['hasUrgentUnread'] === null) {
            $latestId = (int) (StudentNotification::query()->forStudent($student)->max('id') ?? 0);
            $unreadCount = (int) StudentNotification::query()->forStudent($student)->unread()->count();
            $hasUrgent = $unreadCount > 0 && StudentNotification::query()
                ->forStudent($student)
                ->unread()
                ->where('priority', 'urgent')
                ->exists();

            $state = $this->realtimeBroker->primeState('student', $student->id, $latestId, $unreadCount, $hasUrgent);
            Cache::put($this->unreadCacheKey($student->id), $unreadCount, now()->addSeconds(60));
            Cache::put($this->urgentCacheKey($student->id), $hasUrgent, now()->addSeconds(60));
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
            $newRows = StudentNotification::query()
                ->forStudent($student)
                ->where('id', '>', $afterId)
                ->orderBy('id')
                ->limit(10)
                ->get();

            if ($newRows->isNotEmpty()) {
                $resolvedLatestId = max($resolvedLatestId, (int) $newRows->last()->id);
                $items = StudentNotificationResource::collection($newRows)->resolve();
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
     * Paginated student inbox with unread counts, category counts, and preference metadata.
     *
     * @param  array{category?: ?string, unread_only?: bool, per_page?: int, page?: int}  $filters
     * @return array<string, mixed>
     */
    public function list(User $student, array $filters = []): array
    {
        $this->syncDynamicReminders($student);

        $perPage = max(5, min(50, (int) ($filters['per_page'] ?? 20)));
        $category = isset($filters['category']) ? trim((string) $filters['category']) : '';
        $unreadOnly = (bool) ($filters['unread_only'] ?? false);

        $query = StudentNotification::query()
            ->forStudent($student)
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($category !== '' && $category !== 'all' && in_array($category, StudentNotificationType::categories(), true)) {
            $query->inCategory($category);
        }

        if ($unreadOnly) {
            $query->unread();
        }

        $paginator = $query->paginate($perPage);

        $categoryUnread = StudentNotification::query()
            ->forStudent($student)
            ->unread()
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category')
            ->map(fn ($v) => (int) $v)
            ->all();

        $totalUnread = array_sum($categoryUnread);
        Cache::put($this->unreadCacheKey($student->id), $totalUnread, now()->addSeconds(60));

        return [
            'items' => StudentNotificationResource::collection($paginator->items())->resolve(),
            'unreadCount' => $totalUnread,
            'unreadByCategory' => $categoryUnread,
            'preferences' => $this->getPreferences($student),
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
     * Ultra-light cached unread counter for Navbar badge polling.
     */
    public function unreadCount(User $student): int
    {
        $this->syncDynamicReminders($student);

        return (int) Cache::remember(
            $this->unreadCacheKey($student->id),
            now()->addSeconds(60),
            fn () => StudentNotification::query()->forStudent($student)->unread()->count()
        );
    }

    /**
     * Cached indicator of whether the student currently has an unread urgent notification.
     */
    public function hasUrgentUnread(User $student): bool
    {
        return (bool) Cache::remember(
            $this->urgentCacheKey($student->id),
            now()->addSeconds(60),
            fn () => StudentNotification::query()
                ->forStudent($student)
                ->unread()
                ->where('priority', 'urgent')
                ->exists()
        );
    }

    /**
     * Mark a single notification as read (enforces strict student ownership).
     *
     * @return array<string, mixed>
     */
    public function markRead(User $student, string $uuid): array
    {
        $notification = StudentNotification::query()
            ->forStudent($student)
            ->where('uuid', $uuid)
            ->firstOrFail();

        if ($notification->read_at === null) {
            $notification->forceFill(['read_at' => now()])->save();
            $this->forgetUnreadCache($student->id);
            $this->realtimeBroker->publish('student', $student->id);
        }

        return [
            'notification' => (new StudentNotificationResource($notification))->resolve(),
            'unreadCount' => $this->unreadCount($student),
        ];
    }

    /**
     * Mark all unread notifications (or a specific category) as read in one UPDATE query.
     *
     * @return array{markedCount: int, unreadCount: int}
     */
    public function markAllRead(User $student, ?string $category = null): array
    {
        $query = StudentNotification::query()->forStudent($student)->unread();

        if ($category !== null && $category !== '' && $category !== 'all' && in_array($category, StudentNotificationType::categories(), true)) {
            $query->inCategory($category);
        }

        $marked = $query->update([
            'read_at' => now(),
            'updated_at' => now(),
        ]);

        $this->forgetUnreadCache($student->id);
        $this->realtimeBroker->publish('student', $student->id);

        return [
            'markedCount' => (int) $marked,
            'unreadCount' => $this->unreadCount($student),
        ];
    }

    /**
     * Permanently delete a single student notification (enforces strict student ownership).
     *
     * @return array{deleted: bool, unreadCount: int}
     */
    public function delete(User $student, string $uuid): array
    {
        $notification = StudentNotification::query()
            ->forStudent($student)
            ->where('uuid', $uuid)
            ->firstOrFail();

        $notification->delete();
        $this->forgetUnreadCache($student->id);
        $this->realtimeBroker->publish('student', $student->id);

        return [
            'deleted' => true,
            'unreadCount' => $this->unreadCount($student),
        ];
    }

    /**
     * Delete all already-read notifications for a student in a single SQL statement.
     *
     * @return array{deletedCount: int, unreadCount: int}
     */
    public function clearRead(User $student): array
    {
        $deleted = StudentNotification::query()
            ->forStudent($student)
            ->whereNotNull('read_at')
            ->delete();

        $this->forgetUnreadCache($student->id);
        $this->realtimeBroker->publish('student', $student->id);

        return [
            'deletedCount' => (int) $deleted,
            'unreadCount' => $this->unreadCount($student),
        ];
    }

    /**
     * Retrieve normalized notification category preferences from StudentProfile.
     *
     * @return array<string, bool>
     */
    public function getPreferences(User $student): array
    {
        $raw = StudentProfile::query()
            ->where('student_id', $student->id)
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
     * Persist updated student notification category preferences.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, bool>
     */
    public function updatePreferences(User $student, array $input): array
    {
        $current = $this->getPreferences($student);

        foreach (self::DEFAULT_PREFERENCES as $key => $default) {
            if ($key === 'system') {
                $current['system'] = true;

                continue;
            }
            if (array_key_exists($key, $input)) {
                $current[$key] = filter_var($input[$key], FILTER_VALIDATE_BOOLEAN);
            }
        }

        StudentProfile::query()->updateOrCreate(
            ['student_id' => $student->id],
            ['notifications' => $current]
        );

        return $current;
    }

    /**
     * Lazily generate deduplicated time-based smart reminders (N10, N13, N19, N24).
     * Rate-limited via cache lock to run at most once every 10 minutes per student.
     */
    public function syncDynamicReminders(User $student, bool $force = false): void
    {
        $syncKey = "student_notifications:sync:{$student->id}";
        if (! $force && ! Cache::add($syncKey, 1, now()->addMinutes(10))) {
            return;
        }

        try {
            $today = now()->toDateString();
            $tomorrow = now()->addDay()->toDateString();
            $entitlements = $this->accessService->getEntitlements($student);
            $teacherIds = $entitlements['teacher_ids'];
            $courseIds = $entitlements['course_ids'];
            $groupIds = $entitlements['group_ids'];

            // N10: Exams closing today/tomorrow that student has NOT submitted yet
            if (! empty($teacherIds) || ! empty($courseIds) || ! empty($groupIds)) {
                $submittedExamIds = ExamSubmission::query()
                    ->where('student_id', $student->id)
                    ->whereNotNull('submitted_at')
                    ->pluck('exam_id')
                    ->all();

                $closingExams = Exam::query()
                    ->where('status', ExamStatus::ACTIVE->value)
                    ->whereNotNull('due_date')
                    ->whereDate('due_date', '>=', $today)
                    ->whereDate('due_date', '<=', $tomorrow)
                    ->when(! empty($submittedExamIds), fn ($q) => $q->whereNotIn('id', $submittedExamIds))
                    ->where(function ($q) use ($teacherIds, $courseIds, $groupIds) {
                        if (! empty($groupIds)) {
                            $q->whereIn('study_group_id', $groupIds);
                        }
                        if (! empty($courseIds)) {
                            $q->orWhere(function ($sub) use ($courseIds) {
                                $sub->whereNull('study_group_id')->whereIn('course_id', $courseIds);
                            });
                        }
                        if (! empty($teacherIds)) {
                            $q->orWhere(function ($sub) use ($teacherIds) {
                                $sub->whereNull('study_group_id')->whereIn('teacher_id', $teacherIds);
                            });
                        }
                    })
                    ->limit(5)
                    ->get(['id', 'uuid', 'title_ar', 'title_en', 'due_date']);

                foreach ($closingExams as $exam) {
                    $dueStr = $exam->due_date?->format('Y-m-d') ?? $tomorrow;
                    $isToday = $dueStr === $today;
                    $this->notify($student->id, StudentNotificationType::EXAM_DEADLINE_REMINDER, [
                        'title_ar' => $isToday ? 'آخر موعد للامتحان اليوم' : 'موعد تسليم الامتحان غداً',
                        'title_en' => $isToday ? 'Exam Closes Today' : 'Exam Closes Tomorrow',
                        'body_ar' => "امتحان {$exam->title_ar} ما زال مفتوحاً للتسليم حتى {$dueStr}.",
                        'body_en' => "Your exam \"{$exam->title_en}\" remains open until {$dueStr}.",
                        'action_url' => '/student/exam',
                        'metadata' => ['examUuid' => $exam->uuid, 'dueDate' => $dueStr],
                        'dedupe_key' => "n10:exam:{$exam->id}:{$dueStr}",
                    ]);
                }

                // N13: Homeworks due today/tomorrow that student has NOT submitted yet
                $submittedHwIds = HomeworkSubmission::query()
                    ->where('student_id', $student->id)
                    ->pluck('homework_id')
                    ->all();

                $dueHomeworks = Homework::query()
                    ->whereNotNull('due_date')
                    ->whereDate('due_date', '>=', $today)
                    ->whereDate('due_date', '<=', $tomorrow)
                    ->when(! empty($submittedHwIds), fn ($q) => $q->whereNotIn('id', $submittedHwIds))
                    ->where(function ($q) use ($teacherIds, $courseIds, $groupIds) {
                        if (! empty($groupIds)) {
                            $q->whereIn('study_group_id', $groupIds);
                        }
                        if (! empty($courseIds)) {
                            $q->orWhere(function ($sub) use ($courseIds) {
                                $sub->whereNull('study_group_id')->whereIn('course_id', $courseIds);
                            });
                        }
                        if (! empty($teacherIds)) {
                            $q->orWhere(function ($sub) use ($teacherIds) {
                                $sub->whereNull('study_group_id')->whereIn('teacher_id', $teacherIds);
                            });
                        }
                    })
                    ->limit(5)
                    ->get(['id', 'uuid', 'title_ar', 'due_date', 'due_time']);

                foreach ($dueHomeworks as $hw) {
                    $dueStr = $hw->due_date?->format('Y-m-d') ?? $tomorrow;
                    $isToday = $dueStr === $today;
                    $timePart = $hw->due_time ? " ({$hw->due_time})" : '';
                    $this->notify($student->id, StudentNotificationType::HOMEWORK_DEADLINE_REMINDER, [
                        'title_ar' => $isToday ? 'موعد تسليم الواجب اليوم' : 'موعد تسليم الواجب غداً',
                        'title_en' => $isToday ? 'Homework Due Today' : 'Homework Due Tomorrow',
                        'body_ar' => "تذكير بتسليم واجب {$hw->title_ar} قبل {$dueStr}{$timePart}.",
                        'body_en' => "Reminder to submit \"{$hw->title_ar}\" before {$dueStr}{$timePart}.",
                        'action_url' => '/student/homework',
                        'metadata' => ['homeworkUuid' => $hw->uuid, 'dueDate' => $dueStr],
                        'dedupe_key' => "n13:hw:{$hw->id}:{$dueStr}",
                    ]);
                }
            }

            // N19: Streak at risk reminder (student has streak >= 2, last active yesterday, and it's >= 16:00)
            $profile = StudentProfile::query()->where('student_id', $student->id)->first(['current_streak_days', 'last_active_date']);
            if ($profile && (int) $profile->current_streak_days >= 2 && $profile->last_active_date !== null) {
                $lastDate = Carbon::parse($profile->last_active_date)->toDateString();
                $yesterday = now()->subDay()->toDateString();
                if ($lastDate === $yesterday && (now()->hour >= 16 || $force)) {
                    $days = (int) $profile->current_streak_days;
                    $this->notify($student->id, StudentNotificationType::STREAK_AT_RISK, [
                        'title_ar' => "حافظ على استمرارية مذاكرتك ({$days} أيام)",
                        'title_en' => "Keep Your {$days}-Day Study Streak Going",
                        'body_ar' => 'لم تسجل نشاط مذاكرة اليوم بعد. أكمل درساً أو تدريباً سريعاً لاستمرار سلسلتك.',
                        'body_en' => 'No study activity logged today yet. Finish a quick lesson or practice set to keep your streak.',
                        'action_url' => '/student/gamification',
                        'metadata' => ['streakDays' => $days],
                        'dedupe_key' => "n19:streak:{$today}",
                    ]);
                }
            }

            // N24: Active paid subscription expiring within 3 days
            $expiringSub = StudentSubscription::query()
                ->where('student_id', $student->id)
                ->where('status', 'active')
                ->whereIn('plan_tier', [StudentPlanTier::PLUS->value, StudentPlanTier::PRO->value])
                ->whereNotNull('renews_at')
                ->where('renews_at', '>=', now())
                ->where('renews_at', '<=', now()->addDays(3))
                ->latest('id')
                ->first(['id', 'uuid', 'plan_name_ar', 'plan_name_en', 'renews_at']);

            if ($expiringSub && $expiringSub->renews_at !== null) {
                $daysLeft = max(1, (int) ceil(now()->floatDiffInDays($expiringSub->renews_at, false)));
                $endDate = $expiringSub->renews_at->format('Y-m-d');
                $planAr = $expiringSub->plan_name_ar ?: 'باقتك الحالية';
                $planEn = $expiringSub->plan_name_en ?: 'your current plan';
                $daysLabelAr = match ($daysLeft) {
                    1 => 'يوم واحد',
                    2 => 'يومين',
                    default => "{$daysLeft} أيام",
                };

                $this->notify($student->id, StudentNotificationType::SUBSCRIPTION_EXPIRING, [
                    'title_ar' => 'اشتراك باقتك يقترب من الانتهاء',
                    'title_en' => 'Subscription Expiring Soon',
                    'body_ar' => "ينتهي اشتراكك في {$planAr} خلال {$daysLabelAr} بتاريخ {$endDate}. يمكنك التجديد في أي وقت.",
                    'body_en' => "Your {$planEn} expires in {$daysLeft} day(s) on {$endDate}. Renew anytime to keep access.",
                    'action_url' => '/student/billing',
                    'metadata' => ['subscriptionUuid' => $expiringSub->uuid, 'renewsAt' => $endDate],
                    'dedupe_key' => "n24:sub:{$expiringSub->id}:{$endDate}",
                ]);
            }
        } catch (Throwable $e) {
            Log::warning('Student dynamic reminders sync skipped cleanly.', [
                'student_id' => $student->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function forgetUnreadCache(int $studentId): void
    {
        Cache::forget($this->unreadCacheKey($studentId));
        Cache::forget($this->urgentCacheKey($studentId));
    }

    protected function unreadCacheKey(int $studentId): string
    {
        return "student_notifications:unread:{$studentId}";
    }

    protected function urgentCacheKey(int $studentId): string
    {
        return "student_notifications:urgent:{$studentId}";
    }

    /**
     * @param  array<int, int>  $studentIds
     * @return array<int, true>
     */
    protected function getMutedStudentIds(array $studentIds, string $category): array
    {
        $profiles = StudentProfile::query()
            ->whereIn('student_id', $studentIds)
            ->whereNotNull('notifications')
            ->get(['student_id', 'notifications']);

        $muted = [];
        foreach ($profiles as $profile) {
            $prefs = $profile->notifications;
            if (is_array($prefs) && array_key_exists($category, $prefs) && $prefs[$category] === false) {
                $muted[(int) $profile->student_id] = true;
            }
        }

        return $muted;
    }

    /**
     * Strip emojis, pictographs, and variation selectors so student notifications remain clean and refined.
     */
    public static function sanitizeCopy(string $text): string
    {
        $clean = preg_replace('/[\p{Extended_Pictographic}\x{FE0E}\x{FE0F}\x{200D}\x{20E3}]/u', '', $text);
        $clean = preg_replace('/\s{2,}/u', ' ', (string) ($clean ?? $text));

        return trim((string) ($clean ?? $text));
    }

    protected function sanitizePriority(?string $priority, string $fallback): string
    {
        $clean = strtolower(trim((string) $priority));

        return in_array($clean, ['low', 'normal', 'high', 'urgent'], true) ? $clean : $fallback;
    }
}
