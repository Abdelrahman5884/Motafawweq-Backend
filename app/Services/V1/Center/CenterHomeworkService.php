<?php

namespace App\Services\V1\Center;

use App\Enums\CenterStaffRole;
use App\Enums\HomeworkSubmissionStatus;
use App\Enums\ParentNotificationType;
use App\Enums\StudentNotificationType;
use App\Models\CenterStaff;
use App\Models\Homework;
use App\Models\HomeworkSubmission;
use App\Models\StudyGroup;
use App\Models\User;
use App\Repositories\Contracts\HomeworkSubmissionRepositoryInterface;
use App\Services\BaseService;
use App\Services\V1\Parent\ParentNotificationService;
use App\Services\V1\Student\StudentNotificationService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;

class CenterHomeworkService extends BaseService
{
    public function __construct(
        protected CenterGroupService $groupService,
        protected HomeworkSubmissionRepositoryInterface $submissionRepository
    ) {}

    /**
     * List all homeworks strictly owned by this Educational Center (synced automatically from assigned Teachers' group homeworks).
     *
     * @return array{homeworks: Collection, groups: array<int, array<string, mixed>>, teachers: array<int, array<string, mixed>>, assistants: array<int, array<string, mixed>>}
     */
    public function listHomeworks(User $center, array $filters = []): array
    {
        $baseQuery = Homework::query()
            ->forCenter($center->id)
            ->with([
                'course',
                'lesson',
                'studyGroup:id,uuid,name_ar,name_en,center_id,center_name,subject_ar,grade_ar',
                'teacher:id,name',
            ]);

        $search = trim((string) ($filters['search'] ?? $filters['q'] ?? ''));
        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('title_ar', 'like', "%{$search}%")
                    ->orWhere('course_title_ar', 'like', "%{$search}%")
                    ->orWhere('lesson_title_ar', 'like', "%{$search}%")
                    ->orWhere('target_location_ar', 'like', "%{$search}%")
                    ->orWhereHas('studyGroup', fn ($sg) => $sg->where('name_ar', 'like', "%{$search}%"))
                    ->orWhereHas('teacher', fn ($t) => $t->where('name', 'like', "%{$search}%"));
            });
        }

        $status = strtolower(trim((string) ($filters['status'] ?? '')));
        if ($status !== '' && $status !== 'all') {
            if ($status === 'pending_grading') {
                $baseQuery->where('pending_grading', '>', 0);
            } elseif ($status === 'graded') {
                $baseQuery->where('pending_grading', '=', 0)->where('submitted_count', '>', 0);
            }
        }

        $groupFilter = trim((string) ($filters['group_id'] ?? $filters['study_group_id'] ?? ''));
        if ($groupFilter !== '' && $groupFilter !== 'all') {
            if (Str::isUuid($groupFilter)) {
                $ownedGroup = $this->groupService->findOwnedGroup($center, $groupFilter);
                $baseQuery->where('study_group_id', $ownedGroup->id);
            } elseif (is_numeric($groupFilter)) {
                $baseQuery->where('study_group_id', (int) $groupFilter);
            }
        }

        $teacherFilter = trim((string) ($filters['teacher_id'] ?? ''));
        if ($teacherFilter !== '' && $teacherFilter !== 'all' && is_numeric($teacherFilter)) {
            $baseQuery->where('teacher_id', (int) $teacherFilter);
        }

        $homeworks = $baseQuery->orderByDesc('created_at')->orderByDesc('id')->get();

        // Filter facets from all center homeworks
        $allCenterHomeworks = Homework::query()
            ->forCenter($center->id)
            ->with(['studyGroup:id,uuid,name_ar', 'teacher:id,name'])
            ->get(['id', 'study_group_id', 'teacher_id']);

        $groups = $allCenterHomeworks
            ->pluck('studyGroup')
            ->filter()
            ->unique('id')
            ->map(fn (StudyGroup $g) => ['id' => $g->uuid, 'nameAr' => $g->name_ar])
            ->values()
            ->all();

        $teachers = $allCenterHomeworks
            ->pluck('teacher')
            ->filter()
            ->unique('id')
            ->map(fn (User $t) => ['id' => (int) $t->id, 'name' => $t->name])
            ->values()
            ->all();

        // Active Assistants / Graders registered at this Center (optional attribution on grading desk)
        $assistants = CenterStaff::query()
            ->forCenter($center->id)
            ->where('status', 'active')
            ->where('role', CenterStaffRole::ASSISTANT->value)
            ->orderBy('name_ar')
            ->get(['uuid', 'name_ar', 'role_ar'])
            ->map(fn (CenterStaff $staff) => [
                'id' => $staff->uuid,
                'nameAr' => $staff->name_ar,
                'roleAr' => $staff->role_ar ?: CenterStaffRole::ASSISTANT->labelAr(),
            ])
            ->values()
            ->all();

        return [
            'homeworks' => $homeworks,
            'groups' => $groups,
            'teachers' => $teachers,
            'assistants' => $assistants,
        ];
    }

    /**
     * Find a homework by UUID and strictly enforce center ownership.
     */
    public function findOwnedHomework(User $center, string $uuid): Homework
    {
        /** @var Homework|null $homework */
        $homework = Homework::where('uuid', $uuid)
            ->with([
                'course',
                'lesson',
                'studyGroup:id,uuid,name_ar,name_en,center_id,center_name,subject_ar,grade_ar',
                'teacher:id,name',
            ])
            ->first();

        if (! $homework) {
            throw (new ModelNotFoundException)->setModel(Homework::class, [$uuid]);
        }

        $homework->assertOwnedByCenter($center);

        return $homework;
    }

    /**
     * List all student submissions for a Center-owned homework.
     *
     * @return array{homework: Homework, submissions: Collection}
     */
    public function listSubmissions(User $center, string $homeworkUuid, array $filters = []): array
    {
        $homework = $this->findOwnedHomework($center, $homeworkUuid);
        $submissions = $this->submissionRepository->getSubmissionsForHomework($homework->id, $filters);

        return [
            'homework' => $homework,
            'submissions' => $submissions,
        ];
    }

    /**
     * Get single submission details for a Center-owned homework.
     */
    public function getSubmission(User $center, string $homeworkUuid, string $submissionUuid): HomeworkSubmission
    {
        $homework = $this->findOwnedHomework($center, $homeworkUuid);

        return $this->submissionRepository->findByUuidForHomework($submissionUuid, $homework->id);
    }

    /**
     * Grade or reject a student submission from the Center / Assistant grading desk.
     * Enforces strict Center ownership, updates metrics atomically, and notifies Student & Parents.
     */
    public function gradeSubmission(User $center, string $homeworkUuid, string $submissionUuid, array $data): HomeworkSubmission
    {
        // Anti-IDOR verification BEFORE opening transaction
        $homework = $this->findOwnedHomework($center, $homeworkUuid);
        $submission = $this->submissionRepository->findByUuidForHomework($submissionUuid, $homework->id);

        $assistantName = trim(strip_tags((string) ($data['assistant_name'] ?? '')));

        $graded = $this->transaction(function () use ($center, $homework, $submission, $data, $assistantName) {
            /** @var HomeworkSubmission $lockedSubmission */
            $lockedSubmission = HomeworkSubmission::where('id', $submission->id)
                ->lockForUpdate()
                ->firstOrFail();

            $statusStr = strtolower(trim((string) ($data['status'] ?? 'graded')));
            $status = HomeworkSubmissionStatus::tryFrom($statusStr) ?? HomeworkSubmissionStatus::GRADED;

            $maxGrade = (int) $homework->max_grade;
            $score = null;
            if ($status === HomeworkSubmissionStatus::GRADED) {
                $rawScore = array_key_exists('score', $data) && $data['score'] !== null
                    ? (float) $data['score']
                    : (float) $maxGrade;
                $score = max(0.0, min((float) $maxGrade, $rawScore));
            } elseif ($status === HomeworkSubmissionStatus::REJECTED) {
                $score = 0.00;
            }

            $feedback = array_key_exists('feedback_ar', $data)
                ? trim(strip_tags((string) ($data['feedback_ar'] ?? '')))
                : $lockedSubmission->feedback_ar;

            $lockedSubmission->update([
                'status' => $status,
                'score' => $score,
                'max_score' => $maxGrade,
                'feedback_ar' => $feedback,
                'graded_at' => Carbon::now(),
                'graded_by' => $center->id,
            ]);

            $homework->recalculateMetrics();

            $this->logSecurityEvent(
                'center.homework_submission_graded',
                [
                    'center_id' => $center->id,
                    'assistant_name' => $assistantName !== '' ? $assistantName : null,
                    'homework_uuid' => $homework->uuid,
                    'submission_uuid' => $lockedSubmission->uuid,
                    'status' => $status->value,
                    'score' => $score,
                ],
                'info',
                $lockedSubmission
            );

            return $lockedSubmission->fresh(['student', 'grader', 'homework']);
        });

        if ($graded && $graded->student_id) {
            $isRejected = $graded->status === HomeworkSubmissionStatus::REJECTED;
            $scoreStr = $graded->score !== null ? "{$graded->score}/{$graded->max_score}" : '';
            $graderLabelAr = $assistantName !== '' ? "الأسيستنت {$assistantName} ({$center->name})" : $center->name;
            $graderLabelEn = $assistantName !== '' ? "Assistant {$assistantName} ({$center->name})" : $center->name;
            $feedbackPart = $graded->feedback_ar ? " — ملاحظة: {$graded->feedback_ar}" : '';

            app(StudentNotificationService::class)->notify((int) $graded->student_id, StudentNotificationType::HOMEWORK_GRADED, [
                'title_ar' => $isRejected ? 'تمت مراجعة واجبك (يحتاج إعادة تسليم)' : 'تم تصحيح واجبك المنزلي',
                'title_en' => $isRejected ? 'Homework Needs Resubmission' : 'Your Homework Has Been Graded',
                'body_ar' => $isRejected
                    ? "راجع {$graderLabelAr} تسليمك لواجب «{$homework->title_ar}» وطلب إعادة التسليم{$feedbackPart}."
                    : "قيّم {$graderLabelAr} واجب «{$homework->title_ar}» بدرجة {$scoreStr}{$feedbackPart}.",
                'body_en' => $isRejected
                    ? "{$graderLabelEn} reviewed \"{$homework->title_ar}\" and requested revisions."
                    : "{$graderLabelEn} graded \"{$homework->title_ar}\" — Score: {$scoreStr}.",
                'action_url' => '/student/homework',
                'actor_name' => $graderLabelAr,
                'metadata' => [
                    'homeworkUuid' => $homework->uuid,
                    'submissionUuid' => $graded->uuid,
                    'status' => $graded->status instanceof HomeworkSubmissionStatus ? $graded->status->value : (string) $graded->status,
                    'score' => $graded->score,
                    'maxScore' => $graded->max_score,
                    'assistantName' => $assistantName !== '' ? $assistantName : null,
                ],
            ]);

            $childName = $graded->student?->name ?: 'الطالب';
            app(ParentNotificationService::class)->notifyParentsOfStudent((int) $graded->student_id, ParentNotificationType::CHILD_HOMEWORK_GRADED, [
                'title_ar' => $isRejected
                    ? "ملاحظة واجب لـ {$childName} (يحتاج إعادة تسليم)"
                    : "تقييم واجب {$childName}: {$scoreStr}",
                'title_en' => $isRejected
                    ? "{$childName}'s Homework Needs Revision"
                    : "{$childName}'s Homework Graded: {$scoreStr}",
                'body_ar' => $isRejected
                    ? "راجع {$graderLabelAr} واجب «{$homework->title_ar}» للطالب «{$childName}» وطلب إعادة التسليم{$feedbackPart}."
                    : "قيّم {$graderLabelAr} واجب «{$homework->title_ar}» للطالب «{$childName}» بدرجة {$scoreStr}{$feedbackPart}.",
                'body_en' => $isRejected
                    ? "{$graderLabelEn} requested revision on {$childName}'s \"{$homework->title_ar}\"."
                    : "{$graderLabelEn} graded {$childName}'s \"{$homework->title_ar}\" — Score: {$scoreStr}.",
                'action_url' => '/parent/dashboard?tab=homework',
                'actor_name' => $graderLabelAr,
                'priority' => $isRejected ? 'urgent' : 'normal',
                'metadata' => [
                    'childName' => $childName,
                    'homeworkUuid' => $homework->uuid,
                    'submissionUuid' => $graded->uuid,
                    'score' => $graded->score,
                    'assistantName' => $assistantName !== '' ? $assistantName : null,
                ],
                'dedupe_key' => "p5:hw:{$graded->id}:".($isRejected ? 'rej' : 'ok'),
            ]);
        }

        return $graded;
    }

    /**
     * List all homeworks belonging to a specific Center-owned StudyGroup.
     *
     * @return array{group: StudyGroup, homeworks: Collection}
     */
    public function listGroupHomeworks(User $center, string $groupUuid): array
    {
        $group = $this->groupService->findOwnedGroup($center, $groupUuid);

        $homeworks = Homework::query()
            ->forCenter($center->id)
            ->where('study_group_id', $group->id)
            ->with([
                'course',
                'lesson',
                'studyGroup:id,uuid,name_ar,name_en,center_id,center_name,subject_ar,grade_ar',
                'teacher:id,name',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return [
            'group' => $group,
            'homeworks' => $homeworks,
        ];
    }
}
