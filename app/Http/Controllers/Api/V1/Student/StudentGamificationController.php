<?php

namespace App\Http\Controllers\Api\V1\Student;

use App\Http\Controllers\Api\BaseApiController;
use App\Services\V1\Student\StudentGamificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentGamificationController extends BaseApiController
{
    public function __construct(
        protected StudentGamificationService $gamificationService
    ) {}

    public function workspace(Request $request): JsonResponse
    {
        $timezone = $request->query('timezone');
        $data = $this->gamificationService->getGamificationWorkspace(
            $this->authenticatedUser(),
            is_string($timezone) ? $timezone : null
        );

        return $this->successResponse($data);
    }

    public function summary(Request $request): JsonResponse
    {
        $timezone = $request->query('timezone');
        $summary = $this->gamificationService->getGamificationSummary(
            $this->authenticatedUser(),
            is_string($timezone) ? $timezone : null
        );

        return $this->successResponse($summary);
    }

    public function leagues(): JsonResponse
    {
        $leagues = $this->gamificationService->listLeagues($this->authenticatedUser());

        return $this->successResponse($leagues);
    }

    public function generalLeaderboard(): JsonResponse
    {
        $data = $this->gamificationService->getGeneralLeaderboard($this->authenticatedUser());

        return $this->successResponse($data);
    }

    public function leaderboard(string $uuid): JsonResponse
    {
        $data = $this->gamificationService->getLeagueLeaderboard($this->authenticatedUser(), $uuid);

        return $this->successResponse($data);
    }

    public function certificates(): JsonResponse
    {
        $certs = $this->gamificationService->listCertificates($this->authenticatedUser());

        return $this->successResponse($certs);
    }

    public function certificateEligibility(): JsonResponse
    {
        return $this->successResponse($this->gamificationService->getCertificateEligibility($this->authenticatedUser()));
    }

    public function certificatesWorkspace(): JsonResponse
    {
        return $this->successResponse($this->gamificationService->getCertificatesWorkspace($this->authenticatedUser()));
    }

    public function claimCourseCertificate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'track' => ['nullable', 'string', 'in:teacher,ministry,league'],
            'target_id' => ['nullable', 'string', 'max:64'],
            'course_id' => ['nullable', 'uuid'],
        ]);

        $track = (string) ($validated['track'] ?? 'teacher');
        $targetId = (string) ($validated['target_id'] ?? $validated['course_id'] ?? '');

        if ($targetId === '') {
            return $this->errorResponse('معرّف المقرر أو الاختبار أو الدوري مطلوب لإصدار الشهادة.', 422);
        }

        $cert = $this->gamificationService->claimCertificate(
            $this->authenticatedUser(),
            $track,
            $targetId
        );

        return $this->createdResponse($cert, 'تم إصدار وتوثيق الشهادة المعتمدة بنجاح.');
    }

    public function activityHeatmap(Request $request): JsonResponse
    {
        $timezone = $request->query('timezone');

        return $this->successResponse(
            $this->gamificationService->getActivityHeatmap(
                $this->authenticatedUser(),
                is_string($timezone) ? $timezone : null
            )
        );
    }

    public function weeklyChallenges(Request $request): JsonResponse
    {
        $timezone = $request->query('timezone');

        return $this->successResponse(
            $this->gamificationService->getWeeklyChallenges(
                $this->authenticatedUser(),
                is_string($timezone) ? $timezone : null
            )
        );
    }

    public function pastLeagues(): JsonResponse
    {
        return $this->successResponse($this->gamificationService->getPastLeagues($this->authenticatedUser()));
    }

    public function recordQuizCompletion(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'quiz_key' => ['required', 'string', 'max:120'],
            'title' => ['nullable', 'string', 'max:200'],
            'score_percent' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        $result = $this->gamificationService->recordQuizCompletion(
            $this->authenticatedUser(),
            (string) $validated['quiz_key'],
            (string) ($validated['title'] ?? ''),
            isset($validated['score_percent']) ? (int) $validated['score_percent'] : null
        );

        return $this->successResponse($result);
    }
}
