<?php

namespace App\Services\V1\Teacher;

use App\Enums\CenterNotificationType;
use App\Enums\EnrollmentStatus;
use App\Enums\ExamQuestionType;
use App\Enums\ExamStatus;
use App\Enums\ExamSubmissionStatus;
use App\Enums\StudentNotificationType;
use App\Models\Course;
use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Models\ExamSubmission;
use App\Models\ExamSubmissionAnswer;
use App\Models\GroupEnrollment;
use App\Models\StudyGroup;
use App\Models\User;
use App\Repositories\Contracts\ExamRepositoryInterface;
use App\Services\BaseService;
use App\Services\V1\Center\CenterNotificationService;
use App\Services\V1\Student\StudentNotificationService;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TeacherExamService extends BaseService
{
    public function __construct(
        protected ExamRepositoryInterface $examRepository,
        protected TeacherBillingService $billingService
    ) {}

    /**
     * List all exams owned by the teacher with search & status filters.
     */
    public function listExams(User $teacher, array $filters = []): Collection
    {
        return $this->examRepository->getForTeacher($teacher->id, $filters);
    }

    /**
     * Retrieve single exam details with all questions and course mapping.
     */
    public function getExam(User $teacher, string $uuid): Exam
    {
        return $this->examRepository->findByUuidForTeacher($uuid, $teacher);
    }

    /**
     * Create a new exam with its questions matrix inside a single atomic transaction.
     */
    public function createExam(User $teacher, array $data): Exam
    {
        $rawQuestions = $data['questions'] ?? [];
        if (! is_array($rawQuestions) || count($rawQuestions) === 0) {
            throw ValidationException::withMessages([
                'questions' => [__('messages.exam_questions_required')],
            ]);
        }

        // Check Free Tier Question Bank Quota if applicable
        $this->assertQuestionBankQuota($teacher, count($rawQuestions));

        // Resolve optional target StudyGroup (personal OR active center-assigned group for this teacher)
        $targetGroup = null;
        $groupIdentifier = $data['study_group_id'] ?? $data['studyGroupId'] ?? null;
        if ($groupIdentifier) {
            $targetGroup = $this->resolveAuthorizedStudyGroup($teacher, (string) $groupIdentifier);
        }

        // Resolve Course if provided
        $courseId = null;
        $courseTitle = trim((string) ($data['course_title_ar'] ?? $data['courseTitleAr'] ?? ''));
        $courseIdentifier = $data['course_id'] ?? $data['courseId'] ?? null;
        if ($courseIdentifier) {
            $course = Course::where('uuid', $courseIdentifier)
                ->orWhere('id', is_numeric($courseIdentifier) ? (int) $courseIdentifier : 0)
                ->first();

            if ($course) {
                $course->assertOwnedBy($teacher);
                $courseId = $course->id;
                $courseTitle = $courseTitle ?: $course->title_ar;
            }
        }

        if ($targetGroup && $courseTitle === '') {
            $courseTitle = $targetGroup->subject_ar ?: $targetGroup->name_ar;
        }

        $created = $this->transaction(function () use ($teacher, $data, $rawQuestions, $courseId, $courseTitle, $targetGroup) {
            $titleAr = trim(strip_tags((string) ($data['title_ar'] ?? $data['titleAr'] ?? 'امتحان جديد')));
            $titleEn = trim(strip_tags((string) ($data['title_en'] ?? $data['titleEn'] ?? $titleAr)));
            $durationMinutes = max(5, (int) ($data['duration_minutes'] ?? $data['durationMinutes'] ?? 60));
            $passScore = max(0, (int) ($data['pass_score'] ?? $data['passScore'] ?? 25));
            $dueDate = ! empty($data['due_date']) || ! empty($data['dueDate'])
                ? Carbon::parse($data['due_date'] ?? $data['dueDate'])->toDateString()
                : null;

            $isBubbleSheet = (bool) ($data['is_bubble_sheet'] ?? $data['isBubbleSheet'] ?? false);
            $showResults = isset($data['show_results']) || isset($data['showResults'])
                ? (bool) ($data['show_results'] ?? $data['showResults'])
                : true;

            $status = strtolower(trim((string) ($data['status'] ?? 'active')));
            $statusEnum = ExamStatus::tryFrom($status) ?? ExamStatus::ACTIVE;

            /** @var Exam $exam */
            $exam = Exam::create([
                'teacher_id' => $teacher->id,
                'course_id' => $courseId,
                'study_group_id' => $targetGroup?->id,
                // Always derived strictly on the server from the authorized StudyGroup (never from client input)
                'center_id' => $targetGroup?->center_id,
                'course_title_ar' => $courseTitle ?: 'المقرر الدراسي',
                'title_ar' => $titleAr,
                'title_en' => $titleEn,
                'stage' => trim((string) ($data['stage'] ?? 'sec')),
                'grade_ar' => trim((string) ($data['grade_ar'] ?? $data['gradeAr'] ?? ($targetGroup?->grade_ar ?: 'الصف الثالث الثانوي'))),
                'duration_minutes' => $durationMinutes,
                'pass_score' => $passScore,
                'status' => $statusEnum,
                'show_results' => $showResults,
                'is_bubble_sheet' => $isBubbleSheet,
                'due_date' => $dueDate,
            ]);

            $this->syncExamQuestions($exam, $rawQuestions);
            $exam->recalculateMetrics();

            $this->logSecurityEvent('teacher.exam.created', [
                'exam_uuid' => $exam->uuid,
                'questions_count' => $exam->questions_count,
                'full_mark' => $exam->full_mark,
                'study_group_id' => $exam->study_group_id,
                'center_id' => $exam->center_id,
            ], 'info', $exam);

            return $exam->load([
                'questions',
                'course',
                'studyGroup:id,uuid,name_ar,name_en,center_id,center_name,subject_ar,grade_ar',
                'teacher:id,name',
            ]);
        });

        if ($created->status === ExamStatus::ACTIVE) {
            $this->notifyExamPublished($teacher, $created);
        }

        return $created;
    }

    /**
     * Update exam settings and optionally synchronize questions.
     */
    public function updateExam(User $teacher, string $uuid, array $data): Exam
    {
        // Enforce ownership BEFORE opening transaction
        $exam = $this->examRepository->findByUuidForTeacher($uuid, $teacher);
        $wasActive = $exam->status === ExamStatus::ACTIVE;
        $wasShowingResults = (bool) $exam->show_results;

        $updated = $this->transaction(function () use ($teacher, $exam, $data) {
            $fillable = [];

            if (isset($data['title_ar']) || isset($data['titleAr'])) {
                $fillable['title_ar'] = trim(strip_tags((string) ($data['title_ar'] ?? $data['titleAr'])));
            }
            if (isset($data['title_en']) || isset($data['titleEn'])) {
                $fillable['title_en'] = trim(strip_tags((string) ($data['title_en'] ?? $data['titleEn'])));
            }
            if (isset($data['course_title_ar']) || isset($data['courseTitleAr'])) {
                $fillable['course_title_ar'] = trim(strip_tags((string) ($data['course_title_ar'] ?? $data['courseTitleAr'])));
            }
            if (array_key_exists('course_id', $data) || array_key_exists('courseId', $data)) {
                $courseIdentifier = $data['course_id'] ?? $data['courseId'];
                if ($courseIdentifier) {
                    $course = Course::where('uuid', $courseIdentifier)
                        ->orWhere('id', is_numeric($courseIdentifier) ? (int) $courseIdentifier : 0)
                        ->first();
                    if ($course) {
                        $course->assertOwnedBy($teacher);
                        $fillable['course_id'] = $course->id;
                        if (! isset($fillable['course_title_ar'])) {
                            $fillable['course_title_ar'] = $course->title_ar;
                        }
                    }
                }
            }
            if (array_key_exists('study_group_id', $data) || array_key_exists('studyGroupId', $data)) {
                $groupIdentifier = $data['study_group_id'] ?? $data['studyGroupId'];
                if ($groupIdentifier) {
                    $resolvedGroup = $this->resolveAuthorizedStudyGroup($teacher, (string) $groupIdentifier);
                    $fillable['study_group_id'] = $resolvedGroup->id;
                    $fillable['center_id'] = $resolvedGroup->center_id;
                } else {
                    $fillable['study_group_id'] = null;
                    $fillable['center_id'] = null;
                }
            }
            if (isset($data['duration_minutes']) || isset($data['durationMinutes'])) {
                $fillable['duration_minutes'] = max(5, (int) ($data['duration_minutes'] ?? $data['durationMinutes']));
            }
            if (isset($data['pass_score']) || isset($data['passScore'])) {
                $fillable['pass_score'] = max(0, (int) ($data['pass_score'] ?? $data['passScore']));
            }
            if (isset($data['full_mark']) || isset($data['fullMark'])) {
                $fillable['full_mark'] = max(1, (int) ($data['full_mark'] ?? $data['fullMark']));
            }
            if (array_key_exists('due_date', $data) || array_key_exists('dueDate', $data)) {
                $rawDue = $data['due_date'] ?? $data['dueDate'];
                $fillable['due_date'] = $rawDue ? Carbon::parse($rawDue)->toDateString() : null;
            }
            if (isset($data['is_bubble_sheet']) || isset($data['isBubbleSheet'])) {
                $fillable['is_bubble_sheet'] = (bool) ($data['is_bubble_sheet'] ?? $data['isBubbleSheet']);
            }
            if (isset($data['show_results']) || isset($data['showResults'])) {
                $fillable['show_results'] = (bool) ($data['show_results'] ?? $data['showResults']);
            }
            if (isset($data['status'])) {
                $st = strtolower(trim((string) $data['status']));
                $fillable['status'] = ExamStatus::tryFrom($st)?->value ?? 'active';
            }

            if (! empty($fillable)) {
                $exam->update($fillable);
            }

            // If questions array is passed, re-sync questions safely in-place (preserving student answers)
            if (isset($data['questions']) && is_array($data['questions']) && count($data['questions']) > 0) {
                $this->assertQuestionBankQuota($teacher, count($data['questions']));
                $this->syncExamQuestions($exam, $data['questions']);
                $exam->recalculateMetrics();
            }

            $this->logSecurityEvent('teacher.exam.updated', [
                'exam_uuid' => $exam->uuid,
                'changes' => array_keys($fillable),
            ], 'info', $exam);

            return $this->loadExamWithMetrics($exam);
        });

        if (! $wasActive && $updated->status === ExamStatus::ACTIVE) {
            $this->notifyExamPublished($teacher, $updated);
        }
        if (! $wasShowingResults && (bool) $updated->show_results) {
            $this->notifyExamResultsReleased($teacher, $updated);
        }

        return $updated;
    }

    /**
     * Toggle exam availability status (active <-> closed).
     */
    public function toggleStatus(User $teacher, string $uuid): Exam
    {
        $exam = $this->examRepository->findByUuidForTeacher($uuid, $teacher);

        $updated = $this->transaction(function () use ($exam) {
            $newStatus = $exam->status === ExamStatus::ACTIVE ? ExamStatus::CLOSED : ExamStatus::ACTIVE;
            $exam->update(['status' => $newStatus]);

            $this->logSecurityEvent('teacher.exam.status_toggled', [
                'exam_uuid' => $exam->uuid,
                'new_status' => $newStatus->value,
            ], 'info', $exam);

            return $this->loadExamWithMetrics($exam);
        });

        if ($updated->status === ExamStatus::ACTIVE) {
            $this->notifyExamPublished($teacher, $updated);
        }

        return $updated;
    }

    /**
     * Toggle whether exam results and model answers are visible to students.
     */
    public function toggleResults(User $teacher, string $uuid): Exam
    {
        $exam = $this->examRepository->findByUuidForTeacher($uuid, $teacher);

        $updated = $this->transaction(function () use ($exam) {
            $newShowResults = ! $exam->show_results;
            $exam->update(['show_results' => $newShowResults]);

            $this->logSecurityEvent('teacher.exam.results_toggled', [
                'exam_uuid' => $exam->uuid,
                'show_results' => $newShowResults,
            ], 'info', $exam);

            return $this->loadExamWithMetrics($exam);
        });

        if ((bool) $updated->show_results) {
            $this->notifyExamResultsReleased($teacher, $updated);
        }

        return $updated;
    }

    /**
     * Duplicate an existing exam with all its questions.
     */
    public function duplicateExam(User $teacher, string $uuid): Exam
    {
        $sourceExam = $this->examRepository->findByUuidForTeacher($uuid, $teacher);

        return $this->transaction(function () use ($teacher, $sourceExam) {
            $duplicateGroupId = null;
            $duplicateCenterId = null;
            if ($sourceExam->study_group_id) {
                try {
                    $verifiedGroup = $this->resolveAuthorizedStudyGroup($teacher, (string) $sourceExam->study_group_id);
                    $duplicateGroupId = $verifiedGroup->id;
                    $duplicateCenterId = $verifiedGroup->center_id;
                } catch (\Throwable) {
                    // If teacher is no longer assigned to the group, keep duplicated exam standalone
                    $duplicateGroupId = null;
                    $duplicateCenterId = null;
                }
            }

            /** @var Exam $newExam */
            $newExam = Exam::create([
                'teacher_id' => $teacher->id,
                'course_id' => $sourceExam->course_id,
                'study_group_id' => $duplicateGroupId,
                'center_id' => $duplicateCenterId,
                'course_title_ar' => $sourceExam->course_title_ar,
                'title_ar' => $sourceExam->title_ar.' (نسخة مكررة)',
                'title_en' => ($sourceExam->title_en ?: $sourceExam->title_ar).' (Copy)',
                'stage' => $sourceExam->stage,
                'grade_ar' => $sourceExam->grade_ar,
                'duration_minutes' => $sourceExam->duration_minutes,
                'full_mark' => $sourceExam->full_mark,
                'pass_score' => $sourceExam->pass_score,
                'questions_count' => $sourceExam->questions_count,
                'status' => ExamStatus::CLOSED, // new copies start closed for review
                'show_results' => $sourceExam->show_results,
                'is_bubble_sheet' => $sourceExam->is_bubble_sheet,
                'due_date' => $sourceExam->due_date,
            ]);

            foreach ($sourceExam->questions as $q) {
                ExamQuestion::create([
                    'exam_id' => $newExam->id,
                    'question_number' => $q->question_number,
                    'type' => $q->type,
                    'points' => $q->points,
                    'difficulty' => $q->difficulty,
                    'question_ar' => $q->question_ar,
                    'question_en' => $q->question_en,
                    'options_ar' => $q->options_ar,
                    'correct_index' => $q->correct_index,
                    'correct_bool' => $q->correct_bool,
                    'model_answer_ar' => $q->model_answer_ar,
                    'rubric_points_ar' => $q->rubric_points_ar,
                    'explanation_ar' => $q->explanation_ar,
                ]);
            }

            $newExam->recalculateMetrics();

            $this->logSecurityEvent('teacher.exam.duplicated', [
                'source_exam_uuid' => $sourceExam->uuid,
                'new_exam_uuid' => $newExam->uuid,
            ], 'info', $newExam);

            return $newExam->load([
                'questions',
                'course',
                'studyGroup:id,uuid,name_ar,name_en,center_id,center_name,subject_ar,grade_ar',
                'teacher:id,name',
            ]);
        });
    }

    /**
     * Soft delete an exam.
     */
    public function deleteExam(User $teacher, string $uuid): bool
    {
        $exam = $this->examRepository->findByUuidForTeacher($uuid, $teacher);

        return $this->transaction(function () use ($exam) {
            $examUuid = $exam->uuid;
            $exam->delete();

            $this->logSecurityEvent('teacher.exam.deleted', [
                'exam_uuid' => $examUuid,
            ], 'warning', $exam);

            return true;
        });
    }

    /**
     * Safely synchronize child questions in-place (preserving UUIDs and linked student answers).
     * Blocks deleting any question that already has student submission answers.
     */
    protected function syncExamQuestions(Exam $exam, array $questions): void
    {
        $existingByUuid = ExamQuestion::where('exam_id', $exam->id)
            ->get()
            ->keyBy('uuid');

        $keptIds = [];

        foreach ($questions as $idx => $item) {
            if (! is_array($item)) {
                continue;
            }

            $typeStr = strtolower(trim((string) ($item['type'] ?? 'mcq')));
            $typeEnum = ExamQuestionType::tryFrom($typeStr) ?? ExamQuestionType::MCQ;
            $points = max(1, (int) ($item['points'] ?? 5));
            $difficulty = trim(strip_tags((string) ($item['difficulty'] ?? 'متوسط')));
            $questionAr = trim(strip_tags((string) ($item['question_ar'] ?? $item['questionAr'] ?? '')));
            $questionEn = isset($item['question_en']) || isset($item['questionEn'])
                ? trim(strip_tags((string) ($item['question_en'] ?? $item['questionEn'])))
                : null;

            $options = null;
            if ($typeEnum === ExamQuestionType::MCQ) {
                $rawOptions = $item['options_ar'] ?? $item['optionsAr'] ?? [];
                if (is_array($rawOptions)) {
                    $options = array_values(array_map(fn ($o) => trim(strip_tags((string) $o)), $rawOptions));
                }
            }

            $correctIndex = null;
            if ($typeEnum === ExamQuestionType::MCQ && (isset($item['correct_index']) || isset($item['correctIndex']))) {
                $correctIndex = (int) ($item['correct_index'] ?? $item['correctIndex']);
            }

            $correctBool = null;
            if ($typeEnum === ExamQuestionType::TRUE_FALSE && (isset($item['correct_bool']) || isset($item['correctBool']))) {
                $correctBool = (bool) ($item['correct_bool'] ?? $item['correctBool']);
            }

            $modelAnswer = null;
            $rubricPoints = null;
            if ($typeEnum === ExamQuestionType::ESSAY) {
                if (isset($item['model_answer_ar']) || isset($item['modelAnswerAr'])) {
                    $modelAnswer = trim(strip_tags((string) ($item['model_answer_ar'] ?? $item['modelAnswerAr'])));
                }
                $rawRubric = $item['rubric_points_ar'] ?? $item['rubricPointsAr'] ?? null;
                if (is_array($rawRubric)) {
                    $rubricPoints = array_values(array_map(fn ($r) => trim(strip_tags((string) $r)), $rawRubric));
                }
            }

            $explanation = isset($item['explanation_ar']) || isset($item['explanationAr'])
                ? trim(strip_tags((string) ($item['explanation_ar'] ?? $item['explanationAr'])))
                : null;

            $attributes = [
                'question_number' => $idx + 1,
                'type' => $typeEnum,
                'points' => $points,
                'difficulty' => $difficulty ?: 'متوسط',
                'question_ar' => $questionAr ?: 'سؤال رقم '.($idx + 1),
                'question_en' => $questionEn,
                'options_ar' => $options,
                'correct_index' => $correctIndex,
                'correct_bool' => $correctBool,
                'model_answer_ar' => $modelAnswer,
                'rubric_points_ar' => $rubricPoints,
                'explanation_ar' => $explanation,
            ];

            $incomingUuid = trim((string) ($item['uuid'] ?? $item['id'] ?? ''));
            /** @var ExamQuestion|null $existing */
            $existing = ($incomingUuid !== '' && Str::isUuid($incomingUuid))
                ? $existingByUuid->get($incomingUuid)
                : null;

            if ($existing) {
                $existing->update($attributes);
                $keptIds[] = $existing->id;
            } else {
                $created = ExamQuestion::create(array_merge(['exam_id' => $exam->id], $attributes));
                $keptIds[] = $created->id;
            }
        }

        // Handle removed questions safely without cascading loss of student answers
        $removedIds = $existingByUuid
            ->pluck('id')
            ->diff($keptIds)
            ->values()
            ->all();

        if (! empty($removedIds)) {
            $hasLinkedAnswers = ExamSubmissionAnswer::whereIn('exam_question_id', $removedIds)->exists();
            if ($hasLinkedAnswers) {
                throw ValidationException::withMessages([
                    'questions' => ['لا يمكن حذف سؤال توجد عليه إجابات مسجلة من الطلاب. يمكنك تعديل نصه أو درجته فقط.'],
                ]);
            }

            ExamQuestion::whereIn('id', $removedIds)->delete();
        }
    }

    /**
     * Reload exam relations & submission counts consistently for TeacherExamResource.
     */
    protected function loadExamWithMetrics(Exam $exam): Exam
    {
        return $exam->fresh([
            'questions',
            'course',
            'studyGroup:id,uuid,name_ar,name_en,center_id,center_name,subject_ar,grade_ar',
            'teacher:id,name',
        ])
            ->loadCount([
                'questions',
                'submissions as total_submissions_count' => fn ($q) => $q->whereIn('status', [
                    ExamSubmissionStatus::SUBMITTED->value,
                    ExamSubmissionStatus::GRADED->value,
                ]),
                'submissions as pending_grading_count' => fn ($q) => $q->where('status', ExamSubmissionStatus::SUBMITTED->value),
                'submissions as graded_submissions_count' => fn ($q) => $q->where('status', ExamSubmissionStatus::GRADED->value),
            ]);
    }

    /**
     * Enforce free plan question bank limits.
     */
    protected function assertQuestionBankQuota(User $teacher, int $questionsCount): void
    {
        $tier = $this->billingService->resolveActivePlanTier($teacher);

        $max = $tier->maxQuestionsBank();
        if ($max !== null && $questionsCount > $max) {
            throw ValidationException::withMessages([
                'questions' => [__('messages.quota_question_bank_exceeded', ['max' => $max])],
            ]);
        }
    }

    /**
     * Resolve and strictly verify that the teacher is authorized to create/assign an exam
     * for the requested StudyGroup (either their own personal group OR an active Center group assigned to them).
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    protected function resolveAuthorizedStudyGroup(User $teacher, string $identifier): StudyGroup
    {
        $query = StudyGroup::with(['centerTeacher:id,teacher_user_id,status']);
        if (Str::isUuid($identifier)) {
            $group = $query->where('uuid', $identifier)->first();
        } elseif (is_numeric($identifier)) {
            $group = $query->where('id', (int) $identifier)->first();
        } else {
            $group = null;
        }

        if (! $group) {
            throw ValidationException::withMessages([
                'study_group_id' => ['المجموعة الدراسية المحددة غير موجودة.'],
            ]);
        }

        $isAssignedTeacher = (int) $group->teacher_id === (int) $teacher->id;
        $isActiveGroup = $group->status === 'active';
        $isCenterTeacherAuthorized = true;

        if ($group->center_id !== null && $group->center_teacher_id !== null) {
            $ct = $group->centerTeacher;
            $isCenterTeacherAuthorized = $ct !== null
                && (int) $ct->teacher_user_id === (int) $teacher->id
                && $ct->status === 'active';
        }

        if (! $isAssignedTeacher || ! $isActiveGroup || ! $isCenterTeacherAuthorized) {
            $this->logSecurityEvent('teacher.exam.unauthorized_group_target', [
                'teacher_id' => $teacher->id,
                'study_group_uuid' => $group->uuid,
                'study_group_teacher_id' => $group->teacher_id,
                'study_group_center_id' => $group->center_id,
                'study_group_status' => $group->status,
            ], 'warning', $group);

            throw new AuthorizationException(__('messages.forbidden_resource_owner'));
        }

        return $group;
    }

    protected function notifyExamPublished(User $teacher, Exam $exam): void
    {
        $duePartAr = $exam->due_date ? ' • آخر موعد '.$exam->due_date->format('Y-m-d') : '';
        $duePartEn = $exam->due_date ? ' • Due '.$exam->due_date->format('Y-m-d') : '';

        if ($exam->study_group_id !== null) {
            $groupNameAr = $exam->studyGroup?->name_ar ?: 'مجموعتك الدراسية';
            $studentIds = GroupEnrollment::query()
                ->where('study_group_id', $exam->study_group_id)
                ->where('status', EnrollmentStatus::ENROLLED->value)
                ->pluck('student_id')
                ->all();

            if (! empty($studentIds)) {
                app(StudentNotificationService::class)->notifyMany($studentIds, StudentNotificationType::EXAM_PUBLISHED, [
                    'title_ar' => 'امتحان جديد لمجموعتك متاح الآن',
                    'title_en' => 'New Group Exam Published',
                    'body_ar' => "نشر أ/ {$teacher->name} امتحان «{$exam->title_ar}» لمجموعة «{$groupNameAr}» (المدة {$exam->duration_minutes} دقيقة{$duePartAr}).",
                    'body_en' => "{$teacher->name} published \"{$exam->title_en}\" for group \"{$groupNameAr}\" ({$exam->duration_minutes} min{$duePartEn}).",
                    'action_url' => '/student/exam',
                    'actor_name' => $teacher->name,
                    'metadata' => [
                        'examUuid' => $exam->uuid,
                        'studyGroupUuid' => $exam->studyGroup?->uuid,
                    ],
                    'dedupe_key' => "n8:exam:{$exam->id}",
                ]);
            }

            if ($exam->center_id !== null) {
                app(CenterNotificationService::class)->notify((int) $exam->center_id, CenterNotificationType::TEACHER_INVITATION_RESPONSE, [
                    'title_ar' => "امتحان جديد لمجموعة «{$groupNameAr}»",
                    'title_en' => "New Exam Published for \"{$groupNameAr}\"",
                    'body_ar' => "أنشأ أ/ {$teacher->name} امتحان «{$exam->title_ar}» لمجموعة «{$groupNameAr}» وأصبح متاحاً الآن للطلاب والسنتر لمتابعة النتائج.",
                    'body_en' => "{$teacher->name} published \"{$exam->title_en}\" for cohort \"{$groupNameAr}\".",
                    'action_url' => '/center/exams',
                    'actor_name' => $teacher->name,
                    'priority' => 'normal',
                    'metadata' => [
                        'examUuid' => $exam->uuid,
                        'studyGroupUuid' => $exam->studyGroup?->uuid,
                    ],
                    'dedupe_key' => "c:exam-pub:{$exam->id}",
                ]);
            }

            return;
        }

        app(StudentNotificationService::class)->notifyTeacherAudience(
            $teacher->id,
            $exam->course_id,
            StudentNotificationType::EXAM_PUBLISHED,
            [
                'title_ar' => 'امتحان جديد متاح الآن',
                'title_en' => 'New Exam Published',
                'body_ar' => "نشر أ/ {$teacher->name} امتحان «{$exam->title_ar}» (المدة {$exam->duration_minutes} دقيقة{$duePartAr}).",
                'body_en' => "{$teacher->name} published \"{$exam->title_en}\" ({$exam->duration_minutes} min{$duePartEn}).",
                'action_url' => '/student/exam',
                'actor_name' => $teacher->name,
                'metadata' => ['examUuid' => $exam->uuid, 'courseId' => $exam->course_id],
                'dedupe_key' => "n8:exam:{$exam->id}",
            ]
        );
    }

    protected function notifyExamResultsReleased(User $teacher, Exam $exam): void
    {
        $studentIds = ExamSubmission::query()
            ->where('exam_id', $exam->id)
            ->whereIn('status', [
                ExamSubmissionStatus::SUBMITTED->value,
                ExamSubmissionStatus::GRADED->value,
            ])
            ->pluck('student_id')
            ->all();

        if (empty($studentIds)) {
            return;
        }

        app(StudentNotificationService::class)->notifyMany($studentIds, StudentNotificationType::EXAM_RESULT_READY, [
            'title_ar' => 'ظهرت نتائج الامتحان ونموذج الإجابة',
            'title_en' => 'Exam Results & Model Answers Released',
            'body_ar' => "أتاح أ/ {$teacher->name} نتائج ونموذج إجابة امتحان {$exam->title_ar}. يمكنك مراجعة درجتك الآن.",
            'body_en' => "{$teacher->name} released results and model answers for \"{$exam->title_en}\".",
            'action_url' => '/student/exam',
            'actor_name' => $teacher->name,
            'metadata' => ['examUuid' => $exam->uuid],
            'dedupe_key' => "n9:exam-release:{$exam->id}",
        ]);
    }
}
