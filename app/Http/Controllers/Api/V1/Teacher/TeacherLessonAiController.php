<?php

namespace App\Http\Controllers\Api\V1\Teacher;

use App\Http\Controllers\Api\BaseApiController;
use App\Services\V1\AI\LessonAiPipelineService;
use App\Services\V1\AI\LessonSpeechToTextService;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class TeacherLessonAiController extends BaseApiController
{
    public function __construct(
        protected LessonSpeechToTextService $sttService,
        protected LessonAiPipelineService $pipelineService
    ) {}

    /**
     * GET /api/v1/teacher/workspace/lessons/{uuid}/ai/status
     * Fetch live unified AI pipeline status (STT + Chapter Indexing + NotebookLM Concept Graph).
     */
    public function status(string $uuid): JsonResponse
    {
        $payload = $this->pipelineService->getStatusForLesson(
            $this->authenticatedUser(),
            $uuid
        );

        return $this->successResponse($payload, __('messages.ai.status_fetched'));
    }

    /**
     * POST /api/v1/teacher/workspace/lessons/{uuid}/ai/transcribe
     * Trigger (or re-run) AI Speech-to-Text transcription on a teacher's lesson media.
     */
    public function transcribe(Request $request, string $uuid): JsonResponse
    {
        $validated = $request->validate([
            'language' => ['nullable', 'string', 'max:16', 'regex:/^(auto|mix|mixed|bilingual|[a-zA-Z]{2,3})$/'],
            'explanation_language' => ['nullable', 'string', 'in:ar,mix,en,auto'],
            'language_mode' => ['nullable', 'string', 'in:ar,mix,en'],
            'force' => ['nullable', 'boolean'],
            'with_explanation' => ['nullable', 'boolean'],
        ]);

        $explanationLang = $validated['language_mode'] ?? $validated['explanation_language'] ?? $validated['language'] ?? null;

        try {
            if ((bool) ($validated['with_explanation'] ?? false)) {
                $payload = $this->pipelineService->startPipeline(
                    $this->authenticatedUser(),
                    $uuid,
                    [
                        'speechToText' => true,
                        'chapterIndexing' => false,
                        'conceptGraph' => false,
                    ],
                    $validated['language'] ?? null,
                    (bool) ($validated['force'] ?? false),
                    $explanationLang
                );

                return $this->successResponse(
                    $payload,
                    __('messages.ai.transcription_started'),
                    ($payload['overallStatus'] ?? '') === 'completed' ? Response::HTTP_OK : Response::HTTP_ACCEPTED
                );
            }

            $job = $this->sttService->startForLesson(
                $this->authenticatedUser(),
                $uuid,
                $validated['language'] ?? null,
                (bool) ($validated['force'] ?? false)
            );
        } catch (HttpResponseException $e) {
            throw $e;
        } catch (RuntimeException $e) {
            return $this->errorResponse(
                $e->getMessage() ?: __('messages.ai.service_unavailable'),
                Response::HTTP_SERVICE_UNAVAILABLE
            );
        }

        $statusCode = $job->status === 'completed'
            ? Response::HTTP_OK
            : Response::HTTP_ACCEPTED;

        return $this->successResponse(
            [
                'job' => LessonSpeechToTextService::formatJob($job),
            ],
            $job->status === 'completed'
                ? __('messages.ai.transcription_completed')
                : __('messages.ai.transcription_started'),
            $statusCode
        );
    }

    /**
     * POST /api/v1/teacher/workspace/lessons/{uuid}/ai/process
     * Launch the unified multi-stage AI pipeline (Speech-to-Text -> Chapters -> NotebookLM Concept Graph).
     */
    public function process(Request $request, string $uuid): JsonResponse
    {
        $validated = $request->validate([
            'features' => ['nullable', 'array'],
            'features.speechToText' => ['nullable', 'boolean'],
            'features.chapterIndexing' => ['nullable', 'boolean'],
            'features.conceptGraph' => ['nullable', 'boolean'],
            'language' => ['nullable', 'string', 'max:16', 'regex:/^(auto|mix|mixed|bilingual|[a-zA-Z]{2,3})$/'],
            'explanation_language' => ['nullable', 'string', 'in:ar,mix,en,auto'],
            'language_mode' => ['nullable', 'string', 'in:ar,mix,en'],
            'force' => ['nullable', 'boolean'],
        ]);

        $explanationLang = $validated['language_mode'] ?? $validated['explanation_language'] ?? $validated['language'] ?? null;

        try {
            $payload = $this->pipelineService->startPipeline(
                $this->authenticatedUser(),
                $uuid,
                $validated['features'] ?? null,
                $validated['language'] ?? null,
                (bool) ($validated['force'] ?? false),
                $explanationLang
            );
        } catch (HttpResponseException $e) {
            throw $e;
        } catch (RuntimeException $e) {
            return $this->errorResponse(
                $e->getMessage() ?: __('messages.ai.service_unavailable'),
                Response::HTTP_SERVICE_UNAVAILABLE
            );
        }

        $statusCode = ($payload['overallStatus'] ?? '') === 'completed'
            ? Response::HTTP_OK
            : Response::HTTP_ACCEPTED;

        return $this->successResponse(
            $payload,
            __('messages.ai.pipeline_started'),
            $statusCode
        );
    }

    /**
     * POST /api/v1/teacher/workspace/lessons/{uuid}/ai/chapters
     * Generate timestamped study chapters using AI (auto-transcribes first if needed).
     */
    public function generateChapters(Request $request, string $uuid): JsonResponse
    {
        $validated = $request->validate([
            'force' => ['nullable', 'boolean'],
        ]);

        try {
            $payload = $this->pipelineService->startAnalysisTasks(
                $this->authenticatedUser(),
                $uuid,
                ['chapters'],
                (bool) ($validated['force'] ?? true)
            );
        } catch (HttpResponseException $e) {
            throw $e;
        } catch (RuntimeException $e) {
            return $this->errorResponse(
                $e->getMessage() ?: __('messages.ai.service_unavailable'),
                Response::HTTP_SERVICE_UNAVAILABLE
            );
        }

        return $this->successResponse(
            $payload,
            __('messages.ai.chapters_generation_started'),
            Response::HTTP_ACCEPTED
        );
    }

    /**
     * POST /api/v1/teacher/workspace/lessons/{uuid}/ai/concept-graph
     * Generate an interactive NotebookLM Concept Graph using AI (auto-transcribes first if needed).
     */
    public function generateConceptGraph(Request $request, string $uuid): JsonResponse
    {
        $validated = $request->validate([
            'force' => ['nullable', 'boolean'],
        ]);

        try {
            $payload = $this->pipelineService->startAnalysisTasks(
                $this->authenticatedUser(),
                $uuid,
                ['concept_graph'],
                (bool) ($validated['force'] ?? true)
            );
        } catch (HttpResponseException $e) {
            throw $e;
        } catch (RuntimeException $e) {
            return $this->errorResponse(
                $e->getMessage() ?: __('messages.ai.service_unavailable'),
                Response::HTTP_SERVICE_UNAVAILABLE
            );
        }

        return $this->successResponse(
            $payload,
            __('messages.ai.concept_graph_generation_started'),
            Response::HTTP_ACCEPTED
        );
    }

    /**
     * POST /api/v1/teacher/workspace/lessons/{uuid}/ai/explain
     * Proofread the lesson transcript for higher Arabic accuracy AND generate a full AI Tutor Explanation.
     */
    public function generateExplanation(Request $request, string $uuid): JsonResponse
    {
        $validated = $request->validate([
            'force' => ['nullable', 'boolean'],
            'polish_transcript' => ['nullable', 'boolean'],
            'language_mode' => ['nullable', 'string', 'in:ar,mix,en'],
            'explanation_language' => ['nullable', 'string', 'in:ar,mix,en,auto'],
        ]);

        $tasks = ((bool) ($validated['polish_transcript'] ?? true))
            ? ['polish_transcript', 'explanation']
            : ['explanation'];

        $languageMode = $validated['language_mode'] ?? $validated['explanation_language'] ?? null;

        try {
            $payload = $this->pipelineService->startAnalysisTasks(
                $this->authenticatedUser(),
                $uuid,
                $tasks,
                (bool) ($validated['force'] ?? true),
                $languageMode
            );
        } catch (HttpResponseException $e) {
            throw $e;
        } catch (RuntimeException $e) {
            return $this->errorResponse(
                $e->getMessage() ?: __('messages.ai.service_unavailable'),
                Response::HTTP_SERVICE_UNAVAILABLE
            );
        }

        return $this->successResponse(
            $payload,
            __('messages.ai.pipeline_started'),
            Response::HTTP_ACCEPTED
        );
    }
}
