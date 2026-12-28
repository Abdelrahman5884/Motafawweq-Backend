<?php

namespace App\Services\V1\Student;

use App\Enums\ExamQuestionType;
use App\Enums\ExamStatus;
use App\Enums\ExamSubmissionStatus;
use App\Enums\ParentNotificationType;
use App\Enums\RiskLevel;
use App\Enums\RiskSignalStatus;
use App\Enums\TeacherNotificationType;
use App\Jobs\RecalculateExamPerformanceJob;
use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Models\ExamSubmission;
use App\Models\ExamSubmissionAnswer;
use App\Models\StudentProfile;
use App\Models\StudentRiskSignal;
use App\Models\StudentXpLedger;
use App\Models\User;
use App\Services\BaseService;
use App\Services\V1\LeagueRulesService;
use App\Services\V1\Parent\ParentNotificationService;
use App\Services\V1\Teacher\TeacherNotificationService;
use App\Support\MinistryCurriculumCatalog;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StudentExamTakingService extends BaseService
{
    public function __construct(
        protected StudentAccessService $accessService,
        protected LeagueRulesService $leagueRulesService
    ) {}

    /**
     * List accessible exams for the authenticated student with accurate submission & schedule state.
     * By default (empty search), strictly scoped to the student's current grade (plus unscoped or
     * already-attempted exams). When `$search` is provided, searches across all accessible grades.
     */
    public function listExams(User $student, ?string $search = null): array
    {
        $entitlements = $this->accessService->getEntitlements($student);

        if (empty($entitlements['teacher_ids']) && empty($entitlements['course_ids']) && empty($entitlements['group_ids'])) {
            return [];
        }

        $cleanSearch = mb_substr(trim((string) $search), 0, 120);
        $isSearching = $cleanSearch !== '';

        $rawStudentGrade = StudentProfile::where('student_id', $student->id)->value('grade_ar');
        $studentGrade = MinistryCurriculumCatalog::normalizeGrade($rawStudentGrade);

        $exams = Exam::query()
            ->whereIn('status', [ExamStatus::ACTIVE, ExamStatus::CLOSED])
            ->where(function ($q) use ($entitlements) {
                if (! empty($entitlements['group_ids'])) {
                    $q->whereIn('study_group_id', $entitlements['group_ids']);
                }
                if (! empty($entitlements['teacher_ids']) || ! empty($entitlements['course_ids'])) {
                    $q->orWhere(function ($nonGroup) use ($entitlements) {
                        $nonGroup->whereNull('study_group_id')
                            ->where(function ($sub) use ($entitlements) {
                                if (! empty($entitlements['teacher_ids'])) {
                                    $sub->whereIn('teacher_id', $entitlements['teacher_ids']);
                                }
                                if (! empty($entitlements['course_ids'])) {
                                    $sub->orWhereIn('course_id', $entitlements['course_ids']);
                                }
                            });
                    });
                }
            })
            ->with(['teacher:id,name', 'course:id,grade_ar', 'studyGroup:id,uuid,name_ar,center_id,center_name'])
            ->withCount('questions')
            ->latest()
            ->get();

        if ($exams->isEmpty()) {
            return [];
        }

        $submissionsByExam = ExamSubmission::query()
            ->where('student_id', $student->id)
            ->whereIn('exam_id', $exams->pluck('id'))
            ->get()
            ->keyBy('exam_id');

        $filteredExams = $exams->filter(function (Exam $exam) use ($studentGrade, $isSearching, $cleanSearch, $submissionsByExam) {
            $rawGrade = trim((string) ($exam->grade_ar ?: ($exam->course?->grade_ar ?? '')));
            $normalizedGrade = MinistryCurriculumCatalog::tryNormalizeGrade($rawGrade);

            if ($isSearching) {
                return MinistryCurriculumCatalog::matchesSearchQuery($cleanSearch, [
                    $exam->title_ar,
                    $exam->title_en,
                    $exam->course_title_ar,
                    $exam->teacher?->name,
                    $exam->studyGroup?->name_ar,
                    $exam->studyGroup?->center_name,
                    $rawGrade,
                    $normalizedGrade,
                    MinistryCurriculumCatalog::gradeSearchAliases($normalizedGrade),
                ]);
            }

            // Group-targeted exams ALWAYS appear for explicitly enrolled group members
            if ($exam->study_group_id !== null) {
                return true;
            }

            // Default browse: keep student's current grade, unscoped exams, or already attempted exams
            return $normalizedGrade === null
                || $normalizedGrade === $studentGrade
                || $submissionsByExam->has($exam->id);
        })->values();

        if ($filteredExams->isEmpty()) {
            return [];
        }

        $now = Carbon::now();

        $mapped = $filteredExams->map(function (Exam $exam, int $idx) use ($submissionsByExam, $now, $studentGrade) {
            /** @var ExamSubmission|null $sub */
            $sub = $submissionsByExam->get($exam->id);
            $subStatus = $sub?->status instanceof ExamSubmissionStatus
                ? $sub->status->value
                : ($sub?->status ?? 'not_started');

            $rawGrade = trim((string) ($exam->grade_ar ?: ($exam->course?->grade_ar ?? '')));
            $normalizedGrade = MinistryCurriculumCatalog::tryNormalizeGrade($rawGrade);
            $isSameGrade = $normalizedGrade === null || $normalizedGrade === $studentGrade;

            $showResults = (bool) $exam->show_results;
            $canRevealScore = $showResults && $subStatus === ExamSubmissionStatus::GRADED->value;
            $isUpcoming = $exam->starts_at && $exam->starts_at->greaterThan($now);
            $remainingSeconds = null;
            if ($sub && $subStatus === ExamSubmissionStatus::IN_PROGRESS->value && $sub->expires_at) {
                $remainingSeconds = max(0, (int) $now->diffInSeconds($sub->expires_at, false));
            }

            return [
                '_sortKey' => [$isSameGrade ? 0 : 1, $idx],
                'payload' => [
                    'id' => $exam->uuid,
                    'uuid' => $exam->uuid,
                    'titleAr' => $exam->title_ar,
                    'titleEn' => $exam->title_en ?? $exam->title_ar,
                    'courseTitleAr' => $exam->course_title_ar,
                    'studyGroupId' => $exam->studyGroup?->uuid,
                    'studyGroupNameAr' => $exam->studyGroup?->name_ar,
                    'centerNameAr' => $exam->center_id ? ($exam->studyGroup?->center_name ?: null) : null,
                    'gradeAr' => $normalizedGrade ?? $rawGrade,
                    'isSameGrade' => $isSameGrade,
                    'teacherName' => $exam->teacher?->name ?? '',
                    'durationMinutes' => (int) $exam->duration_minutes,
                    'fullMark' => (int) $exam->full_mark,
                    'passScore' => (int) $exam->pass_score,
                    'questionsCount' => max((int) ($exam->questions_count ?? 0), (int) $exam->questions_count),
                    'status' => $exam->status instanceof ExamStatus ? $exam->status->value : (string) $exam->status,
                    'isUpcoming' => (bool) $isUpcoming,
                    'isBubbleSheet' => (bool) $exam->is_bubble_sheet,
                    'showResults' => $showResults,
                    'startsAt' => $exam->starts_at?->toIso8601String(),
                    'dueDate' => $exam->due_date?->format('Y-m-d'),
                    'submissionStatus' => $subStatus,
                    'remainingSeconds' => $remainingSeconds,
                    'submittedAt' => $sub?->submitted_at?->toIso8601String(),
                    'score' => $canRevealScore ? (float) $sub->score : null,
                    'percentage' => $canRevealScore ? (float) $sub->percentage : null,
                    'isPassed' => $canRevealScore ? (bool) $sub->is_passed : null,
                    'isFullMark' => $canRevealScore ? (bool) $sub->is_full_mark : null,
                ],
            ];
        })->all();

        if ($isSearching) {
            usort($mapped, fn (array $a, array $b) => $a['_sortKey'] <=> $b['_sortKey']);
        }

        return array_map(fn (array $row) => $row['payload'], $mapped);
    }

    /**
     * Retrieve the authenticated student's completed/submitted result for an exam.
     */
    public function getExamResult(User $student, string $examUuid): ExamSubmission
    {
        /** @var Exam|null $exam */
        $exam = Exam::where('uuid', $examUuid)->first();
        if (! $exam) {
            throw (new ModelNotFoundException)->setModel(Exam::class, [$examUuid]);
        }

        $this->accessService->assertCanAccessExam($student, $exam);

        /** @var ExamSubmission|null $submission */
        $submission = ExamSubmission::where('exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->whereIn('status', [ExamSubmissionStatus::SUBMITTED, ExamSubmissionStatus::GRADED])
            ->with(['exam', 'answers.question'])
            ->first();

        if (! $submission) {
            throw (new ModelNotFoundException)->setModel(ExamSubmission::class, [$examUuid]);
        }

        return $submission;
    }

    /**
     * Start or resume a server-timed exam session and return questions without correct answers.
     */
    public function startExam(User $student, string $examUuid): array
    {
        /** @var Exam|null $exam */
        $exam = Exam::where('uuid', $examUuid)->with('questions')->first();
        if (! $exam) {
            throw (new ModelNotFoundException)->setModel(Exam::class, [$examUuid]);
        }

        $this->accessService->assertCanAccessExam($student, $exam);

        if ($exam->status !== ExamStatus::ACTIVE) {
            throw ValidationException::withMessages([
                'exam' => [__('messages.exam_closed_for_submission')],
            ]);
        }

        if ($exam->starts_at && $exam->starts_at->isFuture()) {
            throw ValidationException::withMessages([
                'exam' => [__('messages.exam_not_started_yet')],
            ]);
        }

        if ($exam->questions->isEmpty()) {
            throw ValidationException::withMessages([
                'exam' => [__('messages.exam_has_no_questions')],
            ]);
        }

        if ($exam->starts_at && $exam->starts_at->isFuture()) {
            throw ValidationException::withMessages([
                'exam' => ['لم يحن موعد بدء هذا الامتحان بعد.'],
            ]);
        }

        if ($exam->questions->isEmpty()) {
            throw ValidationException::withMessages([
                'exam' => ['لا توجد أسئلة مضافة لهذا الامتحان بعد. يرجى التواصل مع المعلم.'],
            ]);
        }

        $expiredFinalized = false;
        $attempt = $this->transaction(function () use ($student, $exam, &$expiredFinalized) {
            /** @var ExamSubmission|null $existing */
            $existing = ExamSubmission::where('exam_id', $exam->id)
                ->where('student_id', $student->id)
                ->lockForUpdate()
                ->first();

            if ($existing && in_array($existing->status, [ExamSubmissionStatus::SUBMITTED, ExamSubmissionStatus::GRADED], true)) {
                throw ValidationException::withMessages([
                    'exam' => [__('messages.exam_already_submitted')],
                ]);
            }

            if ($existing) {
                $now = Carbon::now();
                // If an earlier attempt already expired beyond the grace window, commit auto-finalization cleanly
                if ($existing->expires_at && $now->greaterThan($existing->expires_at->copy()->addSeconds(60))) {
                    $existing->update([
                        'submitted_at' => $existing->expires_at,
                        'score' => 0,
                        'percentage' => 0,
                        'is_passed' => false,
                        'is_full_mark' => false,
                        'status' => ExamSubmissionStatus::GRADED,
                        'graded_at' => $now,
                    ]);
                    $exam->recalculatePerformanceMetrics();
                    $expiredFinalized = true;

                    return $existing;
                }

                return $existing;
            }

            $now = Carbon::now();
            $duration = max(5, (int) ($exam->duration_minutes ?: 30));

            return ExamSubmission::create([
                'exam_id' => $exam->id,
                'student_id' => $student->id,
                'started_at' => $now,
                'expires_at' => $now->copy()->addMinutes($duration),
                'full_mark' => (int) $exam->full_mark,
                'status' => ExamSubmissionStatus::IN_PROGRESS,
                'ip_address' => request()?->ip(),
            ]);
        });

        if ($expiredFinalized) {
            throw ValidationException::withMessages([
                'exam' => ['انتهى الوقت المحدد لمحاولتك السابقة في هذا الامتحان وتم إغلاقها.'],
            ]);
        }

        // Strip correct answers and explanations from questions returned during active exam
        $sanitizedQuestions = $exam->questions->map(fn (ExamQuestion $q) => [
            'id' => $q->uuid,
            'uuid' => $q->uuid,
            'questionNumber' => (int) $q->question_number,
            'type' => $q->type instanceof ExamQuestionType ? $q->type->value : (string) $q->type,
            'points' => (int) $q->points,
            'difficulty' => $q->difficulty ?: 'medium',
            'questionAr' => $q->question_ar,
            'questionEn' => $q->question_en ?: $q->question_ar,
            'optionsAr' => is_array($q->options_ar) ? array_values($q->options_ar) : [],
        ])->values()->all();

        $remainingSeconds = $attempt->expires_at
            ? max(0, (int) Carbon::now()->diffInSeconds($attempt->expires_at, false))
            : ((int) $exam->duration_minutes * 60);

        return [
            'attemptId' => $attempt->uuid,
            'examId' => $exam->uuid,
            'titleAr' => $exam->title_ar,
            'courseTitleAr' => $exam->course_title_ar,
            'durationMinutes' => (int) $exam->duration_minutes,
            'fullMark' => (int) $exam->full_mark,
            'passScore' => (int) $exam->pass_score,
            'showResults' => (bool) $exam->show_results,
            'startedAt' => $attempt->started_at?->toIso8601String(),
            'expiresAt' => $attempt->expires_at?->toIso8601String(),
            'remainingSeconds' => $remainingSeconds,
            'questions' => $sanitizedQuestions,
        ];
    }

    /**
     * Process student exam submission, enforce server-side timing & locks, auto-grade objective questions, and award XP.
     */
    public function submitExam(User $student, string $examUuid, array $data): ExamSubmission
    {
        /** @var Exam|null $exam */
        $exam = Exam::where('uuid', $examUuid)
            ->with('questions')
            ->first();

        if (! $exam) {
            throw (new ModelNotFoundException)->setModel(Exam::class, [$examUuid]);
        }

        $this->accessService->assertCanAccessExam($student, $exam);

        if ($exam->status !== ExamStatus::ACTIVE) {
            throw ValidationException::withMessages([
                'exam' => [__('messages.exam_closed_for_submission')],
            ]);
        }

        if ($exam->starts_at && $exam->starts_at->isFuture()) {
            throw ValidationException::withMessages([
                'exam' => [__('messages.exam_not_started_yet')],
            ]);
        }

        if ($exam->questions->isEmpty()) {
            throw ValidationException::withMessages([
                'exam' => [__('messages.exam_has_no_questions')],
            ]);
        }

        $submitted = $this->transaction(function () use ($student, $exam, $data) {
            /** @var ExamSubmission|null $existing */
            $existing = ExamSubmission::where('exam_id', $exam->id)
                ->where('student_id', $student->id)
                ->lockForUpdate()
                ->first();

            if ($existing && in_array($existing->status, [ExamSubmissionStatus::SUBMITTED, ExamSubmissionStatus::GRADED], true)) {
                throw ValidationException::withMessages([
                    'exam' => [__('messages.exam_already_submitted')],
                ]);
            }

            $now = Carbon::now();
            $durationMinutes = max(5, (int) ($exam->duration_minutes ?: 30));

            if ($existing) {
                $startedAt = $existing->started_at ?? $now;
                if ($existing->expires_at && $now->greaterThan($existing->expires_at->copy()->addSeconds(60))) {
                    throw ValidationException::withMessages([
                        'exam' => ['انتهى الوقت المحدد للامتحان ولا يمكن قبول التسليم المتأخر.'],
                    ]);
                }
            } else {
                // Clamp client-provided started_at to a valid server-bounded window
                $earliestAllowed = $now->copy()->subMinutes($durationMinutes + 1);
                $clientStarted = ! empty($data['started_at']) ? Carbon::parse($data['started_at']) : $now;
                if ($clientStarted->greaterThan($now)) {
                    $startedAt = $now;
                } elseif ($clientStarted->lessThan($earliestAllowed)) {
                    throw ValidationException::withMessages([
                        'exam' => ['انتهى الوقت المحدد للامتحان ولا يمكن قبول التسليم المتأخر.'],
                    ]);
                } else {
                    $startedAt = $clientStarted;
                }
            }

            $tabSwitches = max(0, (int) ($data['tab_switches_count'] ?? 0));

            if ($existing) {
                $submission = $existing;
                $submission->update([
                    'submitted_at' => $now,
                    'full_mark' => (int) $exam->full_mark,
                    // SECURITY (M-4): Never allow client-supplied count to erase server-recorded tab switches
                    'tab_switches_count' => max((int) $submission->tab_switches_count, $tabSwitches),
                    'ip_address' => request()?->ip() ?? $submission->ip_address,
                    'status' => ExamSubmissionStatus::SUBMITTED,
                ]);
                $submission->answers()->delete();
            } else {
                $submission = ExamSubmission::create([
                    'exam_id' => $exam->id,
                    'student_id' => $student->id,
                    'started_at' => $startedAt,
                    'expires_at' => $startedAt->copy()->addMinutes($durationMinutes),
                    'submitted_at' => $now,
                    'full_mark' => (int) $exam->full_mark,
                    'tab_switches_count' => $tabSwitches,
                    'ip_address' => request()?->ip(),
                    'status' => ExamSubmissionStatus::SUBMITTED,
                ]);
            }

            $submittedAnswers = collect($data['answers'] ?? []);
            $hasEssayQuestions = false;
            $totalScore = 0.0;
            $answerRows = [];
            $answerTimestamp = Carbon::now();

            /** @var ExamQuestion $question */
            foreach ($exam->questions as $question) {
                $qUuid = $question->uuid;

                $studentAnswer = $submittedAnswers->first(function ($item) use ($qUuid, $question) {
                    $itemUuid = $item['question_uuid'] ?? $item['questionUuid'] ?? $item['exam_question_uuid'] ?? null;

                    return $itemUuid === $qUuid || (isset($item['question_id']) && (int) $item['question_id'] === $question->id);
                });

                $selectedIndex = isset($studentAnswer['selected_index']) ? (int) $studentAnswer['selected_index'] : null;
                $selectedBool = array_key_exists('selected_bool', (array) $studentAnswer) && $studentAnswer['selected_bool'] !== null
                    ? (bool) $studentAnswer['selected_bool']
                    : null;
                $essayText = isset($studentAnswer['essay_answer_text']) ? trim((string) $studentAnswer['essay_answer_text']) : null;

                $isCorrect = null;
                $pointsAwarded = 0.0;

                if ($question->type === ExamQuestionType::MCQ) {
                    $isCorrect = $selectedIndex !== null && $selectedIndex === (int) $question->correct_index;
                    $pointsAwarded = $isCorrect ? (float) $question->points : 0.0;
                } elseif ($question->type === ExamQuestionType::TRUE_FALSE) {
                    $isCorrect = $selectedBool !== null && $selectedBool === (bool) $question->correct_bool;
                    $pointsAwarded = $isCorrect ? (float) $question->points : 0.0;
                } elseif ($question->type === ExamQuestionType::ESSAY) {
                    $hasEssayQuestions = true;
                    $isCorrect = null;
                    $pointsAwarded = 0.0;
                }

                $totalScore += $pointsAwarded;

                $answerRows[] = [
                    'uuid' => (string) Str::uuid(),
                    'exam_submission_id' => $submission->id,
                    'exam_question_id' => $question->id,
                    'selected_index' => $selectedIndex,
                    'selected_bool' => $selectedBool,
                    'essay_answer_text' => $essayText,
                    'is_correct' => $isCorrect,
                    'points_awarded' => $pointsAwarded,
                    'created_at' => $answerTimestamp,
                    'updated_at' => $answerTimestamp,
                ];
            }

            if (! empty($answerRows)) {
                ExamSubmissionAnswer::insert($answerRows);
            }

            $finalStatus = $hasEssayQuestions
                ? ExamSubmissionStatus::SUBMITTED
                : ExamSubmissionStatus::GRADED;

            $fullMark = $exam->full_mark > 0 ? (int) $exam->full_mark : 50;
            $percentage = $fullMark > 0 ? round(($totalScore / $fullMark) * 100, 2) : 0.00;
            $passScore = (int) ($exam->pass_score ?? 25);

            $submission->update([
                'score' => $totalScore,
                'percentage' => $percentage,
                'is_passed' => $totalScore >= $passScore,
                'is_full_mark' => $totalScore >= $fullMark && $fullMark > 0,
                'status' => $finalStatus,
                'graded_at' => $hasEssayQuestions ? null : Carbon::now(),
            ]);

            // Offload shared `exams` row performance aggregation to a unique queued job
            // after commit so concurrent exam submissions never contend on the same `exams` lock.
            RecalculateExamPerformanceJob::dispatch((int) $exam->id)->afterCommit();

            // 1. Achievement points: Awarded (+5 pts) only when the student passes the exam (never on 0% / failed score)
            $isPassedNow = ! $hasEssayQuestions && $totalScore >= $passScore;
            $achievementEntry = null;
            if ($isPassedNow) {
                $achievementEntry = StudentXpLedger::awardOnce(
                    $student->id,
                    'exam_achievement',
                    $submission->id,
                    5,
                    "إنجاز اجتياز اختبار: {$exam->title_ar}"
                );
            }

            // 2. League points: Strictly by official rules & EXCLUSIVELY to active course leagues
            // that actually match this exam's course + teacher + student's group!
            // If no matching league is credited, league points = 0.
            $submission->load('answers.question:id,type');
            $pointsBreakdown = $this->leagueRulesService->calculateExamSubmissionPoints($submission, includeEssay: false);
            $rawCalculatedPoints = (int) $pointsBreakdown['totalPoints'];
            $xpPoints = 0;
            $xpEntry = null;
            $creditedLeagueTitles = [];

            $alreadyCredited = StudentXpLedger::where('student_id', $student->id)
                ->where('source_type', 'exam_submitted')
                ->where('source_id', $submission->id)
                ->first();

            if ($alreadyCredited) {
                $xpEntry = $alreadyCredited;
            } elseif ($exam->course_id && $rawCalculatedPoints > 0) {
                $creditedLeagueTitles = $this->leagueRulesService->creditActiveLeagues(
                    $student,
                    $rawCalculatedPoints,
                    $exam->teacher_id ? (int) $exam->teacher_id : null,
                    (int) $exam->course_id
                );

                if (! empty($creditedLeagueTitles)) {
                    $xpPoints = $rawCalculatedPoints;
                    $leagueLabel = $creditedLeagueTitles[0];
                    $xpEntry = StudentXpLedger::awardOnce(
                        $student->id,
                        'exam_submitted',
                        $submission->id,
                        $xpPoints,
                        "نقاط دوري ({$leagueLabel}): {$exam->title_ar}"
                    );
                }
            }

            // Log anti-cheat risk signal if abnormal tab switching occurred (upsert to avoid unique constraint crash)
            if ($tabSwitches >= 5 && $exam->teacher_id) {
                StudentRiskSignal::updateOrCreate(
                    [
                        'teacher_id' => $exam->teacher_id,
                        'student_id' => $student->id,
                    ],
                    [
                        'risk_level' => RiskLevel::HIGH,
                        'risk_reasons_ar' => "تبديل نافذة الامتحان ({$tabSwitches} مرات) أثناء أداء «{$exam->title_ar}»",
                        'status' => RiskSignalStatus::DETECTED,
                    ]
                );
            }

            $fresh = $submission->fresh(['exam', 'answers.question']);
            $fresh->xp_awarded_runtime = $xpEntry ? (int) $xpEntry->points : 0;
            $fresh->league_xp_runtime = $xpEntry ? (int) $xpEntry->points : 0;
            $fresh->achievement_xp_runtime = $achievementEntry ? (int) $achievementEntry->points : 0;
            $fresh->credited_league_title_runtime = $creditedLeagueTitles[0] ?? null;

            return $fresh;
        });

        // T5 / T6: Notify teacher of student exam submission (essay awaiting grading vs auto-graded)
        if ($exam->teacher_id) {
            $teacherNotifier = app(TeacherNotificationService::class);
            $needsManualGrading = $submitted->status === ExamSubmissionStatus::SUBMITTED;

            if ($needsManualGrading) {
                $teacherNotifier->notify((int) $exam->teacher_id, TeacherNotificationType::EXAM_ESSAY_SUBMITTED, [
                    'title_ar' => 'تسليم امتحان يحتاج تصحيحاً مقالياً',
                    'title_en' => 'Exam Submission Awaiting Essay Grading',
                    'body_ar' => "سلّم الطالب «{$student->name}» إجابات امتحان «{$exam->title_ar}» وبها أسئلة مقالية بانتظار التصحيح.",
                    'body_en' => "{$student->name} submitted \"{$exam->title_en}\" with essay answers pending manual grading.",
                    'action_url' => '/teacher/exams',
                    'actor_name' => $student->name,
                    'priority' => 'urgent',
                    'metadata' => ['examUuid' => $exam->uuid, 'submissionUuid' => $submitted->uuid],
                    'dedupe_key' => "t5:exam-sub:{$submitted->id}",
                ]);
            } else {
                $scoreLabel = "{$submitted->score}/{$submitted->full_mark}";
                $teacherNotifier->notify((int) $exam->teacher_id, TeacherNotificationType::EXAM_SUBMITTED_AUTO, [
                    'title_ar' => 'إتمام طالب لامتحان إلكتروني',
                    'title_en' => 'Student Completed Auto-Graded Exam',
                    'body_ar' => "أنهى الطالب «{$student->name}» امتحان «{$exam->title_ar}» وحصل على {$scoreLabel} ({$submitted->percentage}%).",
                    'body_en' => "{$student->name} finished \"{$exam->title_en}\" and scored {$scoreLabel} ({$submitted->percentage}%).",
                    'action_url' => '/teacher/exams',
                    'actor_name' => $student->name,
                    'metadata' => ['examUuid' => $exam->uuid, 'submissionUuid' => $submitted->uuid, 'percentage' => $submitted->percentage],
                    'dedupe_key' => "t6:exam-sub:{$submitted->id}",
                ]);
            }

            // T21: Immediate anti-cheat risk alert when abnormal tab-switching occurred
            if ((int) $submitted->tab_switches_count >= 5) {
                $teacherNotifier->notify((int) $exam->teacher_id, TeacherNotificationType::AT_RISK_STUDENT_ALERT, [
                    'title_ar' => 'تنبيه مراقبة: تبديل نوافذ متكرر أثناء الامتحان',
                    'title_en' => 'Proctoring Alert: Repeated Tab Switching',
                    'body_ar' => "رصد النظام تبديل نافذة الامتحان {$submitted->tab_switches_count} مرات من الطالب «{$student->name}» أثناء أداء «{$exam->title_ar}».",
                    'body_en' => "{$student->name} switched tabs {$submitted->tab_switches_count} times during \"{$exam->title_en}\".",
                    'action_url' => '/teacher/exams',
                    'actor_name' => $student->name,
                    'priority' => 'urgent',
                    'metadata' => ['examUuid' => $exam->uuid, 'submissionUuid' => $submitted->uuid, 'tabSwitches' => $submitted->tab_switches_count],
                    'dedupe_key' => "t21:cheat:{$submitted->id}",
                ]);
            }
        }

        // P4 & P7: Notify linked parents on auto-graded exam score & proctoring alerts
        $parentNotifier = app(ParentNotificationService::class);
        if ($submitted->status === ExamSubmissionStatus::GRADED) {
            $pct = round((float) $submitted->percentage, 1);
            $scoreText = "{$submitted->score}/{$submitted->full_mark} ({$pct}%)";
            $isUrgent = ! (bool) $submitted->is_passed || (bool) $submitted->is_full_mark;
            $parentNotifier->notifyParentsOfStudent((int) $student->id, ParentNotificationType::CHILD_EXAM_RESULT, [
                'title_ar' => $submitted->is_full_mark
                    ? "🎉 درجة نهائية لـ {$student->name} في «{$exam->title_ar}»!"
                    : "نتيجة امتحان {$student->name}: {$scoreText}",
                'title_en' => $submitted->is_full_mark
                    ? "🎉 Full Mark for {$student->name} in \"{$exam->title_en}\"!"
                    : "{$student->name}'s Exam Result: {$scoreText}",
                'body_ar' => "أنهى «{$student->name}» امتحان «{$exam->title_ar}» وحصل على {$scoreText}.",
                'body_en' => "{$student->name} completed \"{$exam->title_en}\" and scored {$scoreText}.",
                'action_url' => '/parent/dashboard?tab=exams',
                'actor_name' => $exam->teacher?->name,
                'priority' => $isUrgent ? 'urgent' : 'normal',
                'metadata' => ['childName' => $student->name, 'examUuid' => $exam->uuid, 'submissionUuid' => $submitted->uuid, 'score' => $submitted->score, 'percentage' => $pct],
                'dedupe_key' => "p4:exam:{$submitted->id}:auto",
            ]);
        }

        if ((int) $submitted->tab_switches_count >= 5) {
            $parentNotifier->notifyParentsOfStudent((int) $student->id, ParentNotificationType::CHILD_RISK_ALERT, [
                'title_ar' => "تنبيه مراقبة امتحان: {$student->name}",
                'title_en' => "Exam Proctoring Alert: {$student->name}",
                'body_ar' => "رصد النظام تبديل نافذة الامتحان {$submitted->tab_switches_count} مرات أثناء أداء «{$student->name}» لامتحان «{$exam->title_ar}».",
                'body_en' => "System detected {$submitted->tab_switches_count} tab switches by {$student->name} during \"{$exam->title_en}\".",
                'action_url' => '/parent/dashboard?tab=exams',
                'priority' => 'urgent',
                'metadata' => ['childName' => $student->name, 'examUuid' => $exam->uuid, 'submissionUuid' => $submitted->uuid, 'tabSwitches' => $submitted->tab_switches_count],
                'dedupe_key' => "p7:cheat:{$submitted->id}",
            ]);
        }

        return $submitted;
    }

    /**
     * Record anti-cheat tab-switching / window blur telemetry in real time
     * and immediately dispatch a proctoring alert to the teacher of the exam.
     */
    public function recordTabSwitch(User $student, string $examUuid, int $switchCount = 1): array
    {
        /** @var Exam|null $exam */
        $exam = Exam::with(['course:id,title_ar,subject_ar'])->where('uuid', $examUuid)->first();
        if (! $exam) {
            throw (new ModelNotFoundException)->setModel(Exam::class, [$examUuid]);
        }

        $this->accessService->assertCanAccessExam($student, $exam);

        $submission = ExamSubmission::where('exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->where('status', ExamSubmissionStatus::IN_PROGRESS)
            ->first();

        $count = max(1, $switchCount);
        if ($submission) {
            $submission->increment('tab_switches_count');
            $count = (int) $submission->tab_switches_count;
        }

        if ($exam->teacher_id) {
            $riskLevel = $count >= 3 ? RiskLevel::HIGH : RiskLevel::MEDIUM;
            StudentRiskSignal::updateOrCreate(
                [
                    'teacher_id' => $exam->teacher_id,
                    'student_id' => $student->id,
                ],
                [
                    'risk_level' => $riskLevel,
                    'risk_reasons_ar' => "خروج من شاشة الامتحان ({$count} مرات) أثناء أداء «{$exam->title_ar}»",
                    'status' => RiskSignalStatus::DETECTED,
                ]
            );

            app(TeacherNotificationService::class)->notify((int) $exam->teacher_id, TeacherNotificationType::AT_RISK_STUDENT_ALERT, [
                'title_ar' => 'تنبيه مراقبة: خروج الطالب من نافذة الامتحان',
                'title_en' => 'Proctoring Alert: Student Left Exam Window',
                'body_ar' => "رصد النظام خروج الطالب «{$student->name}» من نافذة امتحان «{$exam->title_ar}» وفتح نافذة أخرى (التبديل رقم {$count}).",
                'body_en' => "Student {$student->name} navigated away from \"{$exam->title_en}\" (tab switch #{$count}).",
                'action_url' => '/teacher/exams',
                'actor_name' => $student->name,
                'priority' => 'urgent',
                'metadata' => [
                    'examUuid' => $exam->uuid,
                    'examTitle' => $exam->title_ar,
                    'studentId' => $student->id,
                    'studentName' => $student->name,
                    'tabSwitches' => $count,
                ],
                'dedupe_key' => "t-proctor:{$exam->id}:{$student->id}:{$count}",
            ]);
        }

        return [
            'examUuid' => $exam->uuid,
            'tabSwitchesCount' => $count,
            'alertSentToTeacher' => (bool) $exam->teacher_id,
        ];
    }

    /**
     * Retrieve the student's mistake bank across graded exams where show_results is enabled.
     */
    public function getMistakeBank(User $student): array
    {
        $answers = ExamSubmissionAnswer::query()
            ->where('is_correct', false)
            ->whereHas('submission', function ($q) use ($student) {
                $q->where('student_id', $student->id)
                    ->where('status', ExamSubmissionStatus::GRADED)
                    ->whereHas('exam', fn ($eq) => $eq->where('show_results', true));
            })
            ->with(['question', 'submission.exam.course:id,uuid,title_ar,subject_ar'])
            ->latest()
            ->limit(100)
            ->get();

        return $answers->map(function (ExamSubmissionAnswer $ans) {
            $q = $ans->question;
            $exam = $ans->submission?->exam;
            $type = $q?->type instanceof ExamQuestionType ? $q->type->value : (string) $q?->type;
            $options = is_array($q?->options_ar) ? $q->options_ar : [];

            $wrongAnswerText = null;
            $correctAnswerText = null;
            if ($type === ExamQuestionType::TRUE_FALSE->value) {
                $wrongAnswerText = $ans->selected_bool === null ? null : ($ans->selected_bool ? 'صح' : 'خطأ');
                $correctAnswerText = $q?->correct_bool === null ? null : ($q->correct_bool ? 'صح' : 'خطأ');
                if (empty($options)) {
                    $options = ['صح', 'خطأ'];
                }
            } else {
                if ($ans->selected_index !== null && array_key_exists((int) $ans->selected_index, $options)) {
                    $wrongAnswerText = (string) $options[(int) $ans->selected_index];
                }
                if ($q?->correct_index !== null && array_key_exists((int) $q->correct_index, $options)) {
                    $correctAnswerText = (string) $options[(int) $q->correct_index];
                }
            }

            $subjectAr = $exam?->course?->subject_ar ?: ($exam?->course?->title_ar ?: ($exam?->course_title_ar ?: 'مراجعة عامة'));

            return [
                'id' => $ans->uuid,
                'examId' => $exam?->uuid,
                'courseId' => $exam?->course?->uuid,
                'subjectAr' => $subjectAr,
                'examTitleAr' => $exam?->title_ar,
                'questionId' => $q?->uuid,
                'questionAr' => $q?->question_ar,
                'type' => $type,
                'optionsAr' => $options,
                'selectedIndex' => $type === ExamQuestionType::TRUE_FALSE->value
                    ? ($ans->selected_bool === null ? null : ($ans->selected_bool ? 0 : 1))
                    : $ans->selected_index,
                'selectedBool' => $ans->selected_bool,
                'correctIndex' => $type === ExamQuestionType::TRUE_FALSE->value
                    ? ($q?->correct_bool === null ? null : ($q->correct_bool ? 0 : 1))
                    : $q?->correct_index,
                'correctBool' => $q?->correct_bool,
                'wrongAnswerGivenAr' => $wrongAnswerText ?: 'لم يتم اختيار إجابة',
                'correctAnswerAr' => $correctAnswerText ?: '',
                'explanationAr' => $q?->explanation_ar,
            ];
        })->values()->all();
    }
}
