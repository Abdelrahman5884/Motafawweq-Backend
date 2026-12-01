<?php

namespace App\Http\Controllers\Api\V1\Teacher;

use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\V1\Teacher\StoreTeacherCourseRequest;
use App\Http\Requests\V1\Teacher\UpdateTeacherCourseRequest;
use App\Http\Resources\V1\Teacher\StudentDirectPaymentResource;
use App\Http\Resources\V1\Teacher\TeacherCourseResource;
use App\Services\V1\Teacher\TeacherCourseService;
use App\Services\V1\Teacher\TeacherFinancialService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TeacherCourseController extends BaseApiController
{
    public function __construct(
        protected TeacherCourseService $courseService,
        protected TeacherFinancialService $financialService
    ) {}

    /**
     * GET /api/v1/teacher/courses
     * List all courses owned by the authenticated teacher with optional search & filtering.
     */
    public function index(Request $request): JsonResponse
    {
        $teacher = $this->authenticatedUser();
        $courses = $this->courseService->listCourses(
            $teacher,
            $request->only(['search', 'q', 'stage', 'stage_id', 'status'])
        );

        return $this->successResponse(
            TeacherCourseResource::collection($courses),
            __('messages.courses_fetched'),
            meta: $this->courseService->getCoursesMeta($teacher, $courses->count())
        );
    }

    /**
     * GET /api/v1/teacher/courses/{uuid}
     * Fetch a single course owned by the authenticated teacher.
     */
    public function show(string $uuid): JsonResponse
    {
        $course = $this->courseService->getCourse(
            $this->authenticatedUser(),
            $uuid
        );

        return $this->successResponse(
            new TeacherCourseResource($course),
            __('messages.course_fetched')
        );
    }

    /**
     * POST /api/v1/teacher/courses
     * Create a new course (protected by teacher.quota:courses middleware).
     */
    public function store(StoreTeacherCourseRequest $request): JsonResponse
    {
        $course = $this->courseService->createCourse(
            $this->authenticatedUser(),
            $request->validated()
        );

        return $this->createdResponse(
            new TeacherCourseResource($course),
            __('messages.course_created')
        );
    }

    /**
     * PUT /api/v1/teacher/courses/{uuid}
     * Update an existing course owned by the authenticated teacher.
     */
    public function update(UpdateTeacherCourseRequest $request, string $uuid): JsonResponse
    {
        $course = $this->courseService->updateCourse(
            $this->authenticatedUser(),
            $uuid,
            $request->validated()
        );

        return $this->successResponse(
            new TeacherCourseResource($course),
            __('messages.course_updated')
        );
    }

    /**
     * DELETE /api/v1/teacher/courses/{uuid}
     * Soft-delete a course owned by the authenticated teacher.
     */
    public function destroy(string $uuid): JsonResponse
    {
        $this->courseService->deleteCourse(
            $this->authenticatedUser(),
            $uuid
        );

        return $this->successResponse(
            null,
            __('messages.course_deleted')
        );
    }

    /**
     * GET /api/v1/teacher/courses/enrollment-requests
     * List student course enrollment requests awaiting or processed by the teacher (all plans).
     */
    public function enrollmentRequests(Request $request): JsonResponse
    {
        $result = $this->financialService->listCourseEnrollmentRequests(
            $this->authenticatedUser(),
            $request->only(['status', 'course_uuid', 'search', 'q'])
        );

        return $this->successResponse(
            StudentDirectPaymentResource::collection($result['requests']),
            'تم جلب طلبات التسجيل في المقررات بنجاح.',
            meta: $result['meta']
        );
    }

    /**
     * POST /api/v1/teacher/courses/enrollment-requests/{uuid}/approve
     * Approve a student course enrollment request (and auto-enroll in linked study group).
     */
    public function approveEnrollmentRequest(Request $request, string $uuid): JsonResponse
    {
        $validated = $request->validate([
            'study_group_uuid' => ['nullable', 'string', 'uuid'],
        ]);

        $payment = $this->financialService->confirmDirectPayment(
            $this->authenticatedUser(),
            $uuid,
            $validated['study_group_uuid'] ?? null
        );

        return $this->successResponse(
            new StudentDirectPaymentResource($payment),
            'تم قبول طلب تسجيل الطالب في المقرر بنجاح.'
        );
    }

    /**
     * POST /api/v1/teacher/courses/enrollment-requests/{uuid}/reject
     * Reject a student course enrollment request with an optional reason.
     */
    public function rejectEnrollmentRequest(Request $request, string $uuid): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $payment = $this->financialService->rejectDirectPayment(
            $this->authenticatedUser(),
            $uuid,
            $validated['reason'] ?? null
        );

        return $this->successResponse(
            new StudentDirectPaymentResource($payment),
            'تم رفض طلب تسجيل الطالب.'
        );
    }
}
