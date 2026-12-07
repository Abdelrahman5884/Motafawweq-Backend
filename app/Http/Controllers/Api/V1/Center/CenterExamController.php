<?php

namespace App\Http\Controllers\Api\V1\Center;

use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\V1\Center\CenterGradeEssayRequest;
use App\Http\Resources\V1\Teacher\TeacherExamResource;
use App\Http\Resources\V1\Teacher\TeacherExamSubmissionDetailResource;
use App\Http\Resources\V1\Teacher\TeacherExamSubmissionResource;
use App\Services\V1\Center\CenterExamService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CenterExamController extends BaseApiController
{
    public function __construct(
        protected CenterExamService $examService
    ) {}

    /**
     * GET /api/v1/center/exams
     */
    public function index(Request $request): JsonResponse
    {
        $result = $this->examService->listExams(
            $this->authenticatedUser(),
            $request->only(['search', 'q', 'status', 'group_id', 'study_group_id', 'teacher_id'])
        );

        return $this->successResponse(
            TeacherExamResource::collection($result['exams']),
            __('messages.exams_fetched'),
            meta: [
                'total' => $result['exams']->count(),
                'groups' => $result['groups'],
                'teachers' => $result['teachers'],
            ]
        );
    }

    /**
     * GET /api/v1/center/exams/{uuid}
     */
    public function show(string $uuid): JsonResponse
    {
        $exam = $this->examService->findOwnedExam($this->authenticatedUser(), $uuid);

        return $this->successResponse(
            new TeacherExamResource($exam),
            __('messages.exam_fetched')
        );
    }

    /**
     * PATCH /api/v1/center/exams/{uuid}/toggle-status
     */
    public function toggleStatus(string $uuid): JsonResponse
    {
        $exam = $this->examService->toggleStatus($this->authenticatedUser(), $uuid);

        return $this->successResponse(
            new TeacherExamResource($exam),
            __('messages.exam_status_toggled')
        );
    }

    /**
     * PATCH /api/v1/center/exams/{uuid}/toggle-results
     */
    public function toggleResults(string $uuid): JsonResponse
    {
        $exam = $this->examService->toggleResults($this->authenticatedUser(), $uuid);

        return $this->successResponse(
            new TeacherExamResource($exam),
            __('messages.exam_results_toggled')
        );
    }

    /**
     * GET /api/v1/center/exams/{uuid}/submissions
     */
    public function submissions(Request $request, string $uuid): JsonResponse
    {
        $result = $this->examService->listSubmissions(
            $this->authenticatedUser(),
            $uuid,
            $request->only(['search', 'q', 'status', 'is_passed'])
        );

        return $this->successResponse(
            TeacherExamSubmissionResource::collection($result['submissions']),
            __('messages.exam_submissions_fetched'),
            meta: [
                'total' => $result['submissions']->count(),
                'avgScore' => (float) $result['exam']->avg_score,
                'passRate' => (float) $result['exam']->pass_rate,
                'topScoreCount' => (int) $result['exam']->top_score_count,
                'submissionsCount' => (int) $result['exam']->submissions_count,
                'pendingCount' => (int) ($result['pendingCount'] ?? 0),
                'gradedCount' => (int) ($result['gradedCount'] ?? 0),
            ]
        );
    }

    /**
     * GET /api/v1/center/exams/{uuid}/submissions/{submissionUuid}
     */
    public function showSubmission(string $uuid, string $submissionUuid): JsonResponse
    {
        $submission = $this->examService->getSubmission(
            $this->authenticatedUser(),
            $uuid,
            $submissionUuid
        );

        return $this->successResponse(
            new TeacherExamSubmissionDetailResource($submission),
            __('messages.exam_submission_fetched')
        );
    }

    /**
     * PATCH /api/v1/center/exams/{uuid}/submissions/{submissionUuid}/grade-essay
     */
    public function gradeEssay(CenterGradeEssayRequest $request, string $uuid, string $submissionUuid): JsonResponse
    {
        $submission = $this->examService->gradeEssaySubmission(
            $this->authenticatedUser(),
            $uuid,
            $submissionUuid,
            $request->validated()
        );

        return $this->successResponse(
            new TeacherExamSubmissionDetailResource($submission),
            __('messages.exam_submission_graded')
        );
    }

    /**
     * GET /api/v1/center/groups/{uuid}/exam-results
     */
    public function groupExamResults(Request $request, string $uuid): JsonResponse
    {
        $data = $this->examService->getGroupExamResults(
            $this->authenticatedUser(),
            $uuid,
            $request->only(['exam_id', 'examId'])
        );

        return $this->successResponse(
            $data,
            __('messages.exam_submissions_fetched')
        );
    }
}
