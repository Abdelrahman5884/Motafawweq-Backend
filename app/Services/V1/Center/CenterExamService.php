<?php

namespace App\Services\V1\Center;

use App\Enums\EnrollmentStatus;
use App\Enums\ExamQuestionType;
use App\Enums\ExamStatus;
use App\Enums\ExamSubmissionStatus;
use App\Enums\ParentNotificationType;
use App\Enums\StudentNotificationType;
use App\Models\Exam;
use App\Models\ExamSubmission;
use App\Models\GroupEnrollment;
use App\Models\StudentProfile;
use App\Models\StudentXpLedger;
use App\Models\StudyGroup;
use App\Models\User;
use App\Repositories\Contracts\ExamSubmissionRepositoryInterface;
use App\Services\BaseService;
use App\Services\V1\LeagueRulesService;
use App\Services\V1\Parent\ParentNotificationService;
use App\Services\V1\Student\StudentNotificationService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;

class CenterExamService extends BaseService
{
    public function __construct(
        protected CenterGroupService $groupService,
        protected ExamSubmissionRepositoryInterface $submissionRepository,
        protected LeagueRulesService $leagueRulesService
    ) {}

    /**
     * List all exams belonging strictly to this Educational Center with search, status, group, and teacher filters.
     *
     * @return array{exams: Collection, groups: array<int, array<string, mixed>>, teachers: array<int, array<string, mixed>>}
     */
    public function listExams(User $center, array $filters = []): array
    {
        $baseQuery = Exam::query()
            ->forCenter($center->id)
            ->with([
                'course',
                'questions',
                'studyGroup:id,uuid,name_ar,name_en,center_id,center_name,subject_ar,grade_ar',
                'teacher:id,name',
            ])
            ->withCount([
                'questions',
                'submissions as total_submissions_count' => fn ($q) => $q->whereIn('status', [
                    ExamSubmissionStatus::SUBMITTED->value,
                    ExamSubmissionStatus::GRADED->value,
                ]),
                'submissions as pending_grading_count' => fn ($q) => $q->where('status', ExamSubmissionStatus::SUBMITTED->value),
                'submissions as graded_submissions_count' => fn ($q) => $q->where('status', ExamSubmissionStatus::GRADED->value),
            ]);

        $search = trim((string) ($filters['search'] ?? $filters['q'] ?? ''));
        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('title_ar', 'like', "%{$search}%")
                    ->orWhere('title_en', 'like', "%{$search}%")
                    ->orWhere('course_title_ar', 'like', "%{$search}%")
                    ->orWhere('grade_ar', 'like', "%{$search}%")
                    ->orWhereHas('studyGroup', fn ($sg) => $sg->where('name_ar', 'like', "%{$search}%"))
                    ->orWhereHas('teacher', fn ($t) => $t->where('name', 'like', "%{$search}%"));
            });
        }

        $status = strtolower(trim((string) ($filters['status'] ?? '')));
        if ($status !== '' && $status !== 'all') {
            if ($status === 'pending_grading') {
                $baseQuery->whereHas('submissions', fn ($s) => $s->where('status', ExamSubmissionStatus::SUBMITTED->value));
            } else {
                $baseQuery->where('status', $status);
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

        $exams = $baseQuery->orderByDesc('created_at')->orderByDesc('id')->get();

        // Filter facets from all center exams (lightweight single query)
        $allCenterExams = Exam::query()
            ->forCenter($center->id)
            ->with(['studyGroup:id,uuid,name_ar', 'teacher:id,name'])
            ->get(['id', 'study_group_id', 'teacher_id']);

        $groups = $allCenterExams
            ->pluck('studyGroup')
            ->filter()
            ->unique('id')
            ->map(fn (StudyGroup $g) => ['id' => $g->uuid, 'nameAr' => $g->name_ar])
            ->values()
            ->all();

        $teachers = $allCenterExams
            ->pluck('teacher')
            ->filter()
            ->unique('id')
            ->map(fn (User $t) => ['id' => (int) $t->id, 'name' => $t->name])
            ->values()
            ->all();

        return [
            'exams' => $exams,
            'groups' => $groups,
            'teachers' => $teachers,
        ];
    }

    /**
     * Find an exam by UUID and strictly enforce center ownership.
     */
    public function findOwnedExam(User $center, string $uuid): Exam
    {
        /** @var Exam|null $exam */
        $exam = Exam::where('uuid', $uuid)
            ->with([
                'course',
                'questions',
                'studyGroup:id,uuid,name_ar,name_en,center_id,center_name,subject_ar,grade_ar',
                'teacher:id,name',
            ])
            ->withCount([
                'questions',
                'submissions as total_submissions_count' => fn ($q) => $q->whereIn('status', [
                    ExamSubmissionStatus::SUBMITTED->value,
                    ExamSubmissionStatus::GRADED->value,
                ]),
                'submissions as pending_grading_count' => fn ($q) => $q->where('status', ExamSubmissionStatus::SUBMITTED->value),
                'submissions as graded_submissions_count' => fn ($q) => $q->where('status', ExamSubmissionStatus::GRADED->value),
            ])
            ->first();

        if (! $exam) {
            throw (new ModelNotFoundException)->setModel(Exam::class, [$uuid]);
        }

        $exam->assertOwnedByCenter($center);

        return $exam;
    }

    /**
     * Toggle exam availability (active <-> closed) for this Center's exam.
     */
    public function toggleStatus(User $center, string $uuid): Exam
    {
        $exam = $this->findOwnedExam($center, $uuid);

        return $this->transaction(function () use ($exam) {
            $newStatus = $exam->status === ExamStatus::ACTIVE ? ExamStatus::CLOSED : ExamStatus::ACTIVE;
            $exam->update(['status' => $newStatus]);

            $this->logSecurityEvent('center.exam.status_toggled', [
                'exam_uuid' => $exam->uuid,
                'new_status' => $newStatus->value,
            ], 'info', $exam);

            return $this->reloadWithMetrics($exam);
        });
    }

    /**
     * Toggle whether exam results & model answers are visible to students.
     */
    public function toggleResults(User $center, string $uuid): Exam
    {
        $exam = $this->findOwnedExam($center, $uuid);

        $updated = $this->transaction(function () use ($exam) {
            $newShowResults = ! $exam->show_results;
            $exam->update(['show_results' => $newShowResults]);

            $this->logSecurityEvent('center.exam.results_toggled', [
                'exam_uuid' => $exam->uuid,
                'show_results' => $newShowResults,
            ], 'info', $exam);

            return $this->reloadWithMetrics($exam);
        });

        if ((bool) $updated->show_results) {
            $studentIds = ExamSubmission::query()
                ->where('exam_id', $updated->id)
                ->whereIn('status', [
                    ExamSubmissionStatus::SUBMITTED->value,
                    ExamSubmissionStatus::GRADED->value,
                ])
                ->pluck('student_id')
                ->all();

            if (! empty($studentIds)) {
                app(StudentNotificationService::class)->notifyMany($studentIds, StudentNotificationType::EXAM_RESULT_READY, [
                    'title_ar' => 'ظهرت نتائج الامتحان ونموذج الإجابة',
                    'title_en' => 'Exam Results & Model Answers Released',
                    'body_ar' => "أتاح {$center->name} نتائج ونموذج إجابة امتحان {$updated->title_ar}. يمكنك مراجعة درجتك الآن.",
                    'body_en' => "{$center->name} released results and model answers for \"{$updated->title_en}\".",
                    'action_url' => '/student/exam',
                    'actor_name' => $center->name,
                    'metadata' => ['examUuid' => $updated->uuid],
                    'dedupe_key' => "n9:exam-release:{$updated->id}",
                ]);
            }
        }

        return $updated;
    }

    /**
     * List all student submissions for a Center-owned exam.
     *
     * @return array{exam: Exam, submissions: Collection, pendingCount: int, gradedCount: int}
     */
    public function listSubmissions(User $center, string $examUuid, array $filters = []): array
    {
        $exam = $this->findOwnedExam($center, $examUuid);
        $submissions = $this->submissionRepository->getSubmissionsForExam($exam->id, $filters);

        return [
            'exam' => $exam,
            'submissions' => $submissions,
            'pendingCount' => (int) ($exam->getAttribute('pending_grading_count') ?? 0),
            'gradedCount' => (int) ($exam->getAttribute('graded_submissions_count') ?? 0),
        ];
    }

    /**
     * Get detailed answers for a specific submission belonging to a Center-owned exam.
     */
    public function getSubmission(User $center, string $examUuid, string $submissionUuid): ExamSubmission
    {
        $exam = $this->findOwnedExam($center, $examUuid);
        $submission = $this->submissionRepository->findByUuidForExam($submissionUuid, $exam->id);
        $submission->loadMissing('exam');

        if ($submission->relationLoaded('answers')) {
            $sorted = $submission->answers
                ->sortBy(fn ($ans) => (int) ($ans->question?->question_number ?? 9999))
                ->values();
            $submission->setRelation('answers', $sorted);
        }

        return $submission;
    }

    /**
     * Grade essay answers & approve final score for a submission belonging to a Center-owned exam.
     */
    public function gradeEssaySubmission(User $center, string $examUuid, string $submissionUuid, array $data): ExamSubmission
    {
        // Anti-IDOR verification BEFORE opening transaction
        $exam = $this->findOwnedExam($center, $examUuid);
        $submission = $this->submissionRepository->findByUuidForExam($submissionUuid, $exam->id);

        $graded = $this->transaction(function () use ($center, $exam, $submission, $data) {
            /** @var ExamSubmission $lockedSubmission */
            $lockedSubmission = ExamSubmission::where('id', $submission->id)
                ->with(['answers.question', 'student'])
                ->lockForUpdate()
                ->firstOrFail();

            $gradedAnswers = $data['answers'] ?? [];
            foreach ($gradedAnswers as $gradedItem) {
                $qUuid = (string) ($gradedItem['question_uuid'] ?? '');
                if ($qUuid === '') {
                    continue;
                }

                $answer = $lockedSubmission->answers->first(function ($ans) use ($qUuid) {
                    return $ans->question?->uuid === $qUuid
                        || $ans->uuid === $qUuid
                        || (string) $ans->exam_question_id === $qUuid;
                });

                if ($answer) {
                    $maxPoints = (float) ($answer->question?->points ?? 5);
                    $awarded = max(0.0, min($maxPoints, (float) ($gradedItem['points_awarded'] ?? 0)));

                    $updatePayload = [
                        'points_awarded' => $awarded,
                        'is_correct' => $awarded >= $maxPoints ? true : ($awarded > 0 ? null : false),
                    ];

                    if (array_key_exists('teacher_feedback', $gradedItem)) {
                        $cleanFeedback = trim(strip_tags((string) ($gradedItem['teacher_feedback'] ?? '')));
                        $updatePayload['teacher_feedback'] = $cleanFeedback !== '' ? $cleanFeedback : null;
                    }

                    $answer->update($updatePayload);
                }
            }

            if (array_key_exists('teacher_feedback', $data)) {
                $cleanGeneral = trim(strip_tags((string) ($data['teacher_feedback'] ?? '')));
                $lockedSubmission->teacher_feedback = $cleanGeneral !== '' ? $cleanGeneral : null;
            }

            $lockedSubmission->status = ExamSubmissionStatus::GRADED;
            $lockedSubmission->graded_by = $center->id;
            $lockedSubmission->graded_at = Carbon::now();
            $lockedSubmission->save();

            $lockedSubmission->recalculateScores();

            if ($lockedSubmission->is_passed) {
                StudentXpLedger::awardOnce(
                    (int) $lockedSubmission->student_id,
                    'exam_achievement',
                    (int) $lockedSubmission->id,
                    5,
                    "إنجاز اجتياز اختبار: {$exam->title_ar}"
                );
            }

            $lockedSubmission->load(['answers.question:id,type', 'student']);
            $correctEssayCount = $lockedSubmission->answers->filter(function ($ans) {
                $qType = $ans->question?->type instanceof ExamQuestionType
                    ? $ans->question->type->value
                    : strtolower((string) ($ans->question?->type ?? ''));

                return $qType === ExamQuestionType::ESSAY->value && $ans->is_correct === true;
            })->count();

            $newlyAwardedLeaguePts = 0;
            if ($correctEssayCount > 0) {
                $essayPts = $correctEssayCount * LeagueRulesService::XP_QUESTION_ESSAY;
                $essayEntry = StudentXpLedger::awardOnce(
                    (int) $lockedSubmission->student_id,
                    'exam_essay_graded',
                    (int) $lockedSubmission->id,
                    $essayPts,
                    "تصحيح أسئلة مقالية صحيحة في امتحان: {$exam->title_ar}"
                );
                if ($essayEntry && $essayEntry->wasRecentlyCreated) {
                    $newlyAwardedLeaguePts += (int) $essayEntry->points;
                }
            }

            if ($lockedSubmission->is_full_mark) {
                $bonusEntry = StudentXpLedger::awardOnce(
                    (int) $lockedSubmission->student_id,
                    'exam_full_mark_bonus',
                    (int) $lockedSubmission->id,
                    LeagueRulesService::XP_EXAM_FULL_MARK_BONUS,
                    "بونص الدرجة النهائية 100% في امتحان: {$exam->title_ar}"
                );
                if ($bonusEntry && $bonusEntry->wasRecentlyCreated) {
                    $newlyAwardedLeaguePts += (int) $bonusEntry->points;
                }
            }

            if ($newlyAwardedLeaguePts > 0 && $lockedSubmission->student) {
                $this->leagueRulesService->creditActiveLeagues(
                    $lockedSubmission->student,
                    $newlyAwardedLeaguePts,
                    $exam->teacher_id ? (int) $exam->teacher_id : null,
                    $exam->course_id ? (int) $exam->course_id : null
                );
            }

            $exam->recalculatePerformanceMetrics();

            $lockedSubmission->logSecurityEvent(
                'center.exam_submission_graded',
                [
                    'exam_uuid' => $exam->uuid,
                    'submission_uuid' => $lockedSubmission->uuid,
                    'score' => $lockedSubmission->score,
                    'percentage' => $lockedSubmission->percentage,
                    'is_passed' => $lockedSubmission->is_passed,
                ],
                'info',
                $lockedSubmission
            );

            $fresh = $lockedSubmission->fresh(['student', 'grader', 'answers.question', 'exam']);
            if ($fresh && $fresh->relationLoaded('answers')) {
                $fresh->setRelation(
                    'answers',
                    $fresh->answers->sortBy(fn ($ans) => (int) ($ans->question?->question_number ?? 9999))->values()
                );
            }

            return $fresh;
        });

        if ($graded && $graded->student_id) {
            $pct = round((float) $graded->percentage, 1);
            $scoreText = "{$graded->score}/{$graded->full_mark} ({$pct}%)";
            app(StudentNotificationService::class)->notify((int) $graded->student_id, StudentNotificationType::EXAM_RESULT_READY, [
                'title_ar' => 'تم تصحيح امتحانك وظهرت النتيجة',
                'title_en' => 'Your Exam Has Been Graded',
                'body_ar' => "تم اعتماد تصحيح امتحان «{$exam->title_ar}». درجتك النهائية: {$scoreText}.",
                'body_en' => "Your submission for \"{$exam->title_en}\" has been graded. Final score: {$scoreText}.",
                'action_url' => '/student/exam',
                'actor_name' => $center->name,
                'metadata' => [
                    'examUuid' => $exam->uuid,
                    'submissionUuid' => $graded->uuid,
                    'score' => $graded->score,
                    'percentage' => $pct,
                ],
                'dedupe_key' => "n9:sub:{$graded->id}:graded",
            ]);

            $childName = $graded->student?->name ?: 'الطالب';
            app(ParentNotificationService::class)->notifyParentsOfStudent((int) $graded->student_id, ParentNotificationType::CHILD_EXAM_RESULT, [
                'title_ar' => "ظهور نتيجة امتحان {$childName}: {$scoreText}",
                'title_en' => "{$childName}'s Graded Exam Result: {$scoreText}",
                'body_ar' => "تم اعتماد درجة امتحان «{$exam->title_ar}» للطالب «{$childName}»: {$scoreText}.",
                'body_en' => "\"{$exam->title_en}\" graded for {$childName} — Score: {$scoreText}.",
                'action_url' => '/parent/dashboard?tab=exams',
                'actor_name' => $center->name,
                'priority' => ! (bool) $graded->is_passed ? 'urgent' : 'normal',
                'metadata' => ['childName' => $childName, 'examUuid' => $exam->uuid, 'submissionUuid' => $graded->uuid, 'score' => $graded->score, 'percentage' => $pct],
                'dedupe_key' => "p4:exam:{$graded->id}:graded",
            ]);
        }

        return $graded;
    }

    /**
     * Build the Group Exam Results Registry for a specific Center-owned StudyGroup.
     * Returns all linked exams, KPI summary, ranked student results, and enrolled students who have not yet submitted.
     *
     * @return array<string, mixed>
     */
    public function getGroupExamResults(User $center, string $groupUuid, array $filters = []): array
    {
        $group = $this->groupService->findOwnedGroup($center, $groupUuid);

        $exams = Exam::query()
            ->forCenter($center->id)
            ->where('study_group_id', $group->id)
            ->with(['teacher:id,name'])
            ->withCount([
                'questions',
                'submissions as total_submissions_count' => fn ($q) => $q->whereIn('status', [
                    ExamSubmissionStatus::SUBMITTED->value,
                    ExamSubmissionStatus::GRADED->value,
                ]),
                'submissions as pending_grading_count' => fn ($q) => $q->where('status', ExamSubmissionStatus::SUBMITTED->value),
                'submissions as graded_submissions_count' => fn ($q) => $q->where('status', ExamSubmissionStatus::GRADED->value),
            ])
            ->orderByDesc('created_at')
            ->get();

        $enrollments = GroupEnrollment::query()
            ->where('study_group_id', $group->id)
            ->where('status', EnrollmentStatus::ENROLLED->value)
            ->with(['student:id,name,email,phone,avatar'])
            ->get();

        $enrolledStudentIds = $enrollments->pluck('student_id')->filter()->unique()->values()->all();
        $profilesByStudent = empty($enrolledStudentIds)
            ? collect()
            : StudentProfile::whereIn('student_id', $enrolledStudentIds)
                ->get(['student_id', 'student_code'])
                ->keyBy('student_id');

        $examIds = $exams->pluck('id')->all();
        $submissions = empty($examIds)
            ? collect()
            : ExamSubmission::query()
                ->whereIn('exam_id', $examIds)
                ->whereIn('status', [
                    ExamSubmissionStatus::SUBMITTED->value,
                    ExamSubmissionStatus::GRADED->value,
                ])
                ->with(['student:id,name,email,phone,avatar'])
                ->orderByDesc('percentage')
                ->orderByDesc('score')
                ->orderBy('submitted_at')
                ->get();

        // Also fetch student codes for any submitter who might have left the group later
        $extraStudentIds = $submissions->pluck('student_id')->diff($enrolledStudentIds)->filter()->unique()->values()->all();
        if (! empty($extraStudentIds)) {
            $extraProfiles = StudentProfile::whereIn('student_id', $extraStudentIds)
                ->get(['student_id', 'student_code'])
                ->keyBy('student_id');
            $profilesByStudent = $profilesByStudent->union($extraProfiles);
        }

        // Compute per-exam ranks cleanly (dense/competition rank by score descending)
        $ranksBySubmissionId = [];
        foreach ($submissions->groupBy('exam_id') as $examSubs) {
            $gradedSorted = $examSubs
                ->filter(fn (ExamSubmission $s) => $s->status === ExamSubmissionStatus::GRADED)
                ->sortByDesc(fn (ExamSubmission $s) => [(float) $s->score, (float) $s->percentage])
                ->values();

            $prevScore = null;
            $currentRank = 0;
            foreach ($gradedSorted as $idx => $sub) {
                if ($prevScore === null || (float) $sub->score < $prevScore) {
                    $currentRank = $idx + 1;
                    $prevScore = (float) $sub->score;
                }
                $ranksBySubmissionId[$sub->id] = $currentRank;
            }
        }

        $examsById = $exams->keyBy('id');
        $selectedExamUuid = trim((string) ($filters['exam_id'] ?? $filters['examId'] ?? ''));

        $formattedResults = $submissions->map(function (ExamSubmission $sub) use ($examsById, $profilesByStudent, $ranksBySubmissionId) {
            /** @var Exam|null $exam */
            $exam = $examsById->get($sub->exam_id);
            $statusVal = $sub->status instanceof ExamSubmissionStatus ? $sub->status->value : (string) $sub->status;
            $profile = $profilesByStudent->get($sub->student_id);

            return [
                'id' => $sub->uuid,
                'submissionId' => $sub->uuid,
                'examId' => $exam?->uuid,
                'examTitleAr' => $exam?->title_ar ?? '',
                'examPassScore' => (int) ($exam?->pass_score ?? 0),
                'studentId' => (int) $sub->student_id,
                'studentName' => $sub->student?->name ?? 'طالب',
                'studentCode' => $profile?->student_code ?? '',
                'studentPhone' => $sub->student?->phone ?? '',
                'studentAvatar' => $sub->student?->avatar,
                'status' => $statusVal,
                'score' => (float) $sub->score,
                'fullMark' => (int) ($sub->full_mark ?: ($exam?->full_mark ?? 0)),
                'percentage' => round((float) $sub->percentage, 1),
                'isPassed' => (bool) $sub->is_passed,
                'isFullMark' => (bool) $sub->is_full_mark,
                'rank' => $ranksBySubmissionId[$sub->id] ?? null,
                'submittedAt' => $sub->submitted_at?->toIso8601String(),
                'gradedAt' => $sub->graded_at?->toIso8601String(),
            ];
        })->values();

        // Optional filter by a single exam (also includes enrolled students who haven't submitted yet)
        if ($selectedExamUuid !== '' && $selectedExamUuid !== 'all') {
            $targetExam = $exams->firstWhere('uuid', $selectedExamUuid);
            if ($targetExam) {
                $formattedResults = $formattedResults->filter(fn (array $r) => $r['examId'] === $targetExam->uuid)->values();
                $submittedStudentIds = $formattedResults->pluck('studentId')->all();

                $notTakenRows = $enrollments
                    ->filter(fn (GroupEnrollment $enr) => $enr->student_id && ! in_array((int) $enr->student_id, $submittedStudentIds, true))
                    ->map(function (GroupEnrollment $enr) use ($targetExam, $profilesByStudent) {
                        $profile = $profilesByStudent->get($enr->student_id);

                        return [
                            'id' => "not-taken-{$targetExam->uuid}-{$enr->student_id}",
                            'submissionId' => null,
                            'examId' => $targetExam->uuid,
                            'examTitleAr' => $targetExam->title_ar,
                            'examPassScore' => (int) $targetExam->pass_score,
                            'studentId' => (int) $enr->student_id,
                            'studentName' => $enr->student?->name ?? 'طالب',
                            'studentCode' => $profile?->student_code ?? '',
                            'studentPhone' => $enr->student?->phone ?? '',
                            'studentAvatar' => $enr->student?->avatar,
                            'status' => 'not_taken',
                            'score' => null,
                            'fullMark' => (int) $targetExam->full_mark,
                            'percentage' => null,
                            'isPassed' => null,
                            'isFullMark' => false,
                            'rank' => null,
                            'submittedAt' => null,
                            'gradedAt' => null,
                        ];
                    })->values();

                $formattedResults = $formattedResults->concat($notTakenRows)->values();
            }
        }

        $gradedSubs = $submissions->filter(fn (ExamSubmission $s) => $s->status === ExamSubmissionStatus::GRADED);
        $pendingCount = $submissions->filter(fn (ExamSubmission $s) => $s->status === ExamSubmissionStatus::SUBMITTED)->count();
        $avgPct = $gradedSubs->isNotEmpty() ? round((float) $gradedSubs->avg('percentage'), 1) : 0.0;
        $passRate = $gradedSubs->isNotEmpty()
            ? round(($gradedSubs->filter(fn (ExamSubmission $s) => (bool) $s->is_passed)->count() / $gradedSubs->count()) * 100, 1)
            : 0.0;

        return [
            'group' => [
                'id' => $group->uuid,
                'nameAr' => $group->name_ar,
                'subjectAr' => $group->subject_ar,
                'teacherNameAr' => $group->centerTeacher?->name_ar ?: ($group->teacher_name_override ?: ''),
                'enrolledCount' => $enrollments->count(),
            ],
            'summary' => [
                'examsCount' => $exams->count(),
                'enrolledStudentsCount' => $enrollments->count(),
                'totalSubmissions' => $submissions->count(),
                'gradedCount' => $gradedSubs->count(),
                'pendingGradingCount' => $pendingCount,
                'averagePercentage' => $avgPct,
                'passRate' => $passRate,
            ],
            'exams' => $exams->map(fn (Exam $e) => [
                'id' => $e->uuid,
                'titleAr' => $e->title_ar,
                'titleEn' => $e->title_en ?? $e->title_ar,
                'status' => $e->status instanceof ExamStatus ? $e->status->value : (string) $e->status,
                'showResults' => (bool) $e->show_results,
                'teacherNameAr' => $e->teacher?->name ?? '',
                'durationMinutes' => (int) $e->duration_minutes,
                'fullMark' => (int) $e->full_mark,
                'passScore' => (int) $e->pass_score,
                'questionsCount' => (int) ($e->questions_count ?? 0),
                'submissionsCount' => (int) ($e->getAttribute('total_submissions_count') ?? $e->submissions_count),
                'gradedSubmissionsCount' => (int) ($e->getAttribute('graded_submissions_count') ?? $e->submissions_count),
                'pendingGradingCount' => (int) ($e->getAttribute('pending_grading_count') ?? 0),
                'avgScore' => (float) $e->avg_score,
                'passRate' => (float) $e->pass_rate,
                'dueDate' => $e->due_date?->toDateString(),
                'createdAt' => $e->created_at?->toIso8601String(),
            ])->values()->all(),
            'results' => $formattedResults->all(),
        ];
    }

    protected function reloadWithMetrics(Exam $exam): Exam
    {
        return $exam->fresh([
            'course',
            'questions',
            'studyGroup:id,uuid,name_ar,name_en,center_id,center_name,subject_ar,grade_ar',
            'teacher:id,name',
        ])->loadCount([
            'questions',
            'submissions as total_submissions_count' => fn ($q) => $q->whereIn('status', [
                ExamSubmissionStatus::SUBMITTED->value,
                ExamSubmissionStatus::GRADED->value,
            ]),
            'submissions as pending_grading_count' => fn ($q) => $q->where('status', ExamSubmissionStatus::SUBMITTED->value),
            'submissions as graded_submissions_count' => fn ($q) => $q->where('status', ExamSubmissionStatus::GRADED->value),
        ]);
    }
}
