<?php

namespace App\Http\Controllers\Api\V1\Assistant;

use App\Http\Controllers\Api\BaseApiController;
use App\Services\V1\AI\VoiceAssistantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VoiceAssistantController extends BaseApiController
{
    public function __construct(
        protected VoiceAssistantService $assistantService
    ) {}

    /**
     * GET /api/v1/assistant/capabilities
     */
    public function capabilities(Request $request): JsonResponse
    {
        $lang = $request->query('lang', app()->getLocale()) === 'en' ? 'en' : 'ar';

        return $this->successResponse(
            $this->assistantService->capabilities($this->authenticatedUser(), $lang)
        );
    }

    /**
     * POST /api/v1/assistant/message
     */
    public function message(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'min:1', 'max:2000'],
            'language' => ['nullable', 'in:ar,en'],
            'current_route' => ['nullable', 'string', 'max:255'],
            'speak' => ['nullable', 'boolean'],
            'voice_gender' => ['nullable', 'in:female,male'],
            'pending_token' => ['nullable', 'string', 'max:100'],
            'history' => ['nullable', 'array', 'max:16'],
            'history.*.role' => ['required_with:history', 'in:user,assistant'],
            'history.*.content' => ['required_with:history', 'string', 'max:1500'],
        ]);

        $data = $this->assistantService->handleMessage($this->authenticatedUser(), $validated);

        return $this->successResponse($data);
    }

    /**
     * POST /api/v1/assistant/voice
     */
    public function voice(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'audio' => ['required', 'file', 'max:15360'], // up to 15 MB
            'language' => ['nullable', 'in:ar,en'],
            'current_route' => ['nullable', 'string', 'max:255'],
            'speak' => ['nullable'],
            'voice_gender' => ['nullable', 'in:female,male'],
            'pending_token' => ['nullable', 'string', 'max:100'],
            'history' => ['nullable'],
        ]);

        $speakRaw = $request->input('speak', '1');
        $validated['speak'] = filter_var($speakRaw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? true;

        $data = $this->assistantService->handleVoice(
            $this->authenticatedUser(),
            $request->file('audio'),
            $validated
        );

        return $this->successResponse($data);
    }

    /**
     * POST /api/v1/assistant/confirm
     */
    public function confirm(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'min:8', 'max:100'],
            'decision' => ['required', 'in:confirm,cancel'],
            'language' => ['nullable', 'in:ar,en'],
            'speak' => ['nullable', 'boolean'],
            'voice_gender' => ['nullable', 'in:female,male'],
        ]);

        $data = $this->assistantService->resolveConfirmation(
            $this->authenticatedUser(),
            $validated['token'],
            $validated['decision'],
            $validated
        );

        return $this->successResponse($data);
    }

    /**
     * POST /api/v1/assistant/speak
     */
    public function speak(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'text' => ['required', 'string', 'min:1', 'max:1000'],
            'language' => ['nullable', 'in:ar,en'],
            'voice_gender' => ['nullable', 'in:female,male'],
        ]);

        $audio = $this->assistantService->speak(
            $validated['text'],
            $validated['language'] ?? 'ar',
            $validated['voice_gender'] ?? 'female'
        );

        return $this->successResponse([
            'audio' => $audio,
        ]);
    }

    /**
     * POST /api/v1/public/assistant/live-session
     * Mint a single-use ephemeral token for public guests & registration assistance (client-side safe tools only).
     */
    public function publicLiveSession(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'language' => ['nullable', 'in:ar,en'],
            'current_route' => ['nullable', 'string', 'max:255'],
            'register_context' => ['nullable', 'array'],
            'register_context.step' => ['nullable', 'integer', 'min:1', 'max:3'],
            'register_context.role' => ['nullable', 'in:student,teacher,parent,center'],
            'register_context.contact_mode' => ['nullable', 'in:phone,email'],
            'register_context.has_name' => ['nullable', 'boolean'],
            'register_context.has_contact' => ['nullable', 'boolean'],
            'register_context.grade' => ['nullable', 'string', 'max:80'],
            'register_context.track' => ['nullable', 'string', 'max:80'],
        ]);

        $data = $this->assistantService->createGuestLiveSession($validated);

        return $this->successResponse($data);
    }

    /**
     * POST /api/v1/assistant/live-session
     * Mint a single-use Gemini Live API ephemeral token + role-authorized tool declarations.
     */
    public function liveSession(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'language' => ['nullable', 'in:ar,en'],
            'current_route' => ['nullable', 'string', 'max:255'],
        ]);

        $data = $this->assistantService->createLiveSession($this->authenticatedUser(), $validated);

        return $this->successResponse($data);
    }

    /**
     * POST /api/v1/assistant/execute-tool
     * Execute a single authorized tool call emitted directly by Gemini Live over WebSocket.
     */
    public function executeTool(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tool' => ['required', 'string', 'min:1', 'max:80'],
            'arguments' => ['nullable', 'array'],
        ]);

        $data = $this->assistantService->executeDirectTool($this->authenticatedUser(), $validated);

        return $this->successResponse($data);
    }
}
