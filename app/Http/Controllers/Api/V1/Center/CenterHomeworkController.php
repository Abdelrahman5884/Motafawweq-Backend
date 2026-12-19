<?php

namespace App\Http\Controllers\Api\V1\Center;

use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\V1\Center\GradeCenterHomeworkSubmissionRequest;
use App\Http\Resources\V1\Teacher\TeacherHomeworkResource;
use App\Http\Resources\V1\Teacher\TeacherHomeworkSubmissionResource;
use App\Models\HomeworkSubmission;
use App\Services\V1\Center\CenterHomeworkService;
use App\Services\V1\Storage\HomeworkAttachmentStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CenterHomeworkController extends BaseApiController
{
    public function __construct(
        protected CenterHomeworkService $homeworkService,
        protected HomeworkAttachmentStorage $attachmentStorage
    ) {}

    /**
     * GET /api/v1/center/homeworks
     */
    public function index(Request $request): JsonResponse
    {
        $result = $this->homeworkService->listHomeworks(
            $this->authenticatedUser(),
            $request->only(['search', 'q', 'status', 'group_id', 'study_group_id', 'teacher_id'])
        );

        return $this->successResponse(
            TeacherHomeworkResource::collection($result['homeworks']),
            __('messages.homeworks_fetched'),
            meta: [
                'total' => $result['homeworks']->count(),
                'groups' => $result['groups'],
                'teachers' => $result['teachers'],
                'assistants' => $result['assistants'],
            ]
        );
    }

    /**
     * GET /api/v1/center/homeworks/{uuid}
     */
    public function show(string $uuid): JsonResponse
    {
        $homework = $this->homeworkService->findOwnedHomework($this->authenticatedUser(), $uuid);

        return $this->successResponse(
            new TeacherHomeworkResource($homework),
            __('messages.homework_fetched')
        );
    }

    /**
     * GET /api/v1/center/homeworks/{uuid}/submissions
     */
    public function submissions(Request $request, string $uuid): JsonResponse
    {
        $result = $this->homeworkService->listSubmissions(
            $this->authenticatedUser(),
            $uuid,
            $request->only(['status', 'search', 'q'])
        );

        $hw = $result['homework'];

        return $this->successResponse(
            TeacherHomeworkSubmissionResource::collection($result['submissions']),
            __('messages.homework_submissions_fetched'),
            meta: [
                'total' => $result['submissions']->count(),
                'totalAssigned' => (int) $hw->total_assigned,
                'submittedCount' => (int) $hw->submitted_count,
                'gradedCount' => (int) $hw->graded_count,
                'pendingGrading' => (int) $hw->pending_grading,
                'avgGrade' => (float) $hw->avg_grade,
            ]
        );
    }

    /**
     * GET /api/v1/center/homeworks/{uuid}/submissions/{submissionUuid}
     */
    public function showSubmission(string $uuid, string $submissionUuid): JsonResponse
    {
        $submission = $this->homeworkService->getSubmission(
            $this->authenticatedUser(),
            $uuid,
            $submissionUuid
        );

        return $this->successResponse(
            new TeacherHomeworkSubmissionResource($submission),
            __('messages.homework_submission_fetched')
        );
    }

    /**
     * PATCH /api/v1/center/homeworks/{uuid}/submissions/{submissionUuid}/grade
     */
    public function gradeSubmission(GradeCenterHomeworkSubmissionRequest $request, string $uuid, string $submissionUuid): JsonResponse
    {
        $submission = $this->homeworkService->gradeSubmission(
            $this->authenticatedUser(),
            $uuid,
            $submissionUuid,
            $request->validated()
        );

        $hw = $submission->homework;

        return $this->successResponse(
            new TeacherHomeworkSubmissionResource($submission),
            __('messages.homework_submission_graded'),
            meta: $hw ? [
                'totalAssigned' => (int) $hw->total_assigned,
                'submittedCount' => (int) $hw->submitted_count,
                'gradedCount' => (int) $hw->graded_count,
                'pendingGrading' => (int) $hw->pending_grading,
                'avgGrade' => (float) $hw->avg_grade,
            ] : []
        );
    }

    /**
     * GET /api/v1/center/groups/{uuid}/homeworks
     */
    public function groupHomeworks(string $uuid): JsonResponse
    {
        $result = $this->homeworkService->listGroupHomeworks($this->authenticatedUser(), $uuid);

        return $this->successResponse(
            TeacherHomeworkResource::collection($result['homeworks']),
            __('messages.homeworks_fetched'),
            meta: [
                'total' => $result['homeworks']->count(),
                'groupId' => $result['group']->uuid,
                'groupNameAr' => $result['group']->name_ar,
            ]
        );
    }

    /**
     * GET /api/v1/center/homeworks/{uuid}/attachment
     */
    public function downloadAttachment(Request $request, string $uuid): Response
    {
        $homework = $this->homeworkService->findOwnedHomework($this->authenticatedUser(), $uuid);

        return $this->attachmentStorage->streamResponse(
            declaredDisk: $homework->attachment_disk,
            path: $homework->attachment_path,
            fallbackBase: 'homework-attachment',
            originalName: $homework->attachment_name,
            declaredMime: $homework->attachment_mime_type,
            forceDownload: $request->boolean('download')
        );
    }

    /**
     * GET /api/v1/center/homeworks/submissions/{submissionUuid}/attachment
     */
    public function downloadSubmissionAttachment(Request $request, string $submissionUuid): Response
    {
        $center = $this->authenticatedUser();

        /** @var HomeworkSubmission $submission */
        $submission = HomeworkSubmission::where('uuid', $submissionUuid)
            ->with('homework')
            ->firstOrFail();

        $submission->homework->assertOwnedByCenter($center);

        return $this->attachmentStorage->streamResponse(
            declaredDisk: $submission->attachment_disk,
            path: $submission->attachment_path,
            fallbackBase: 'student-solution',
            originalName: $submission->attachment_name,
            declaredMime: $submission->attachment_mime_type,
            forceDownload: $request->boolean('download')
        );
    }
}
