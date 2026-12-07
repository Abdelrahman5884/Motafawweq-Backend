<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Enums\UserRole;
use App\Http\Controllers\Api\BaseApiController;
use App\Models\Course;
use App\Models\Exam;
use App\Models\Lesson;
use App\Models\StudyGroup;
use App\Models\User;
use App\Services\V1\Admin\AdminAnnouncementService;
use App\Services\V1\Admin\AdminChampionService;
use App\Services\V1\Admin\AdminFinancialService;
use App\Services\V1\Admin\PlatformSettingsService;
use App\Services\V1\Public\PublicMarketplaceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class PlatformPublicController extends BaseApiController
{
    public function __construct(
        protected AdminChampionService $championService,
        protected AdminAnnouncementService $announcementService,
        protected AdminFinancialService $financialService,
        protected PlatformSettingsService $settingsService,
        protected PublicMarketplaceService $marketplaceService
    ) {}

    /**
     * GET /api/v1/public/stats
     * Live, privacy-safe platform counts & featured teachers for the Landing Page.
     */
    public function stats(): JsonResponse
    {
        $build = function (): array {
            $studentsCount = User::query()->where('role', UserRole::STUDENT)->count();
            $teachersCount = User::query()->where('role', UserRole::TEACHER)->count();
            $centersCount = User::query()->where('role', UserRole::CENTER)->count();
            $coursesCount = Course::query()->count();
            $lessonsCount = Lesson::query()->count();
            $examsCount = Exam::query()->count();
            $studyGroupsCount = StudyGroup::query()->count();

            $marketplace = $this->marketplaceService->listTeachers(['page' => 1, 'per_page' => 3]);
            $featuredTeachers = array_values(array_slice($marketplace['items'] ?? [], 0, 3));

            return [
                'studentsCount' => $studentsCount,
                'teachersCount' => $teachersCount,
                'centersCount' => $centersCount,
                'teachersAndCentersCount' => $teachersCount + $centersCount,
                'coursesCount' => $coursesCount,
                'lessonsCount' => $lessonsCount,
                'examsCount' => $examsCount,
                'studyGroupsCount' => $studyGroupsCount,
                'featuredTeachers' => $featuredTeachers,
            ];
        };

        $cacheKey = app(\App\Services\V1\Admin\PlatformSettingsService::class)->cacheKey('public:landing:stats:v1');
        $data = app()->runningUnitTests()
            ? $build()
            : Cache::remember($cacheKey, now()->addSeconds(60), $build);

        return $this->successResponse($data, __('messages.data_retrieved'));
    }

    /**
     * GET /api/v1/public/champions
     */
    public function champions(): JsonResponse
    {
        return $this->successResponse(
            $this->championService->listPublicPinned(),
            __('messages.data_retrieved')
        );
    }

    /**
     * GET /api/v1/public/announcements
     */
    public function announcements(Request $request): JsonResponse
    {
        $audience = $request->query('audience') ? strtolower(trim((string) $request->query('audience'))) : null;

        return $this->successResponse(
            $this->announcementService->listPublicActive($audience),
            __('messages.data_retrieved')
        );
    }

    /**
     * GET /api/v1/public/pricing-plans
     */
    public function pricingPlans(Request $request): JsonResponse
    {
        $role = $request->query('role') ? strtolower(trim((string) $request->query('role'))) : null;

        return $this->successResponse(
            $this->financialService->listPublicPlans($role),
            __('messages.data_retrieved')
        );
    }

    /**
     * GET /api/v1/public/status
     */
    public function status(): JsonResponse
    {
        return $this->successResponse([
            'maintenanceMode' => $this->settingsService->isMaintenanceMode(),
            'allowTeacherRegistration' => $this->settingsService->allowTeacherRegistration(),
            'autoCertificates' => (bool) $this->settingsService->get('auto_certificates', true),
        ], __('messages.data_retrieved'));
    }

    /**
     * GET /api/v1/public/marketplace
     */
    public function marketplace(Request $request): JsonResponse
    {
        $payload = $this->marketplaceService->listTeachers([
            'search' => $request->query('search') ?? $request->query('q'),
            'subject' => $request->query('subject'),
            'grade' => $request->query('grade'),
            'page' => (int) $request->query('page', 1),
            'per_page' => (int) $request->query('per_page', 12),
        ]);

        return $this->successResponse(
            $payload,
            __('messages.data_retrieved'),
            meta: $payload['meta']
        );
    }
}
