<?php

namespace App\Services\V1\AI;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class AiMicroserviceClient
{
    protected string $baseUrl;

    protected string $secret;

    protected int $connectTimeout;

    protected int $requestTimeout;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('ai.service_url', 'http://127.0.0.1:8001'), '/');
        $this->secret = (string) config('ai.internal_secret', '');
        $this->connectTimeout = max(2, (int) config('ai.connect_timeout', 5));
        $this->requestTimeout = max(15, (int) config('ai.request_timeout', 120));
    }

    protected function client(?int $timeout = null): PendingRequest
    {
        $req = Http::baseUrl($this->baseUrl)
            ->connectTimeout($this->connectTimeout)
            ->timeout($timeout ?? $this->requestTimeout)
            ->acceptJson();

        if ($this->secret !== '') {
            $req = $req->withHeaders([
                'X-AI-Internal-Secret' => $this->secret,
            ]);
        }

        return $req;
    }

    protected function isColdWakeResponse(Response $response): bool
    {
        $status = $response->status();
        if (in_array($status, [502, 503, 504], true)) {
            return true;
        }

        // Hosting wake-proxy can briefly return 401 {"detail":"bad agent token"} while waking a sleeping box
        if ($status === 401 && stripos((string) $response->body(), 'bad agent token') !== false) {
            return true;
        }

        return false;
    }

    /**
     * Execute an HTTP call to the AI microservice with bounded retries for cold-waking cloud instances.
     *
     * @param  callable(): Response  $requestFn
     */
    protected function sendWithWakeRetry(callable $requestFn, int $maxAttempts = 3): Response
    {
        $attempt = 0;
        $lastException = null;

        while ($attempt < $maxAttempts) {
            $attempt++;
            try {
                $response = $requestFn();
                if (! $this->isColdWakeResponse($response) || $attempt >= $maxAttempts) {
                    return $response;
                }

                Log::info('AI microservice waking from idle, retrying request', [
                    'attempt' => $attempt,
                    'status' => $response->status(),
                ]);
            } catch (ConnectionException $e) {
                $lastException = $e;
                if ($attempt >= $maxAttempts) {
                    throw $e;
                }

                Log::info('AI microservice connection retry during cold wake', [
                    'attempt' => $attempt,
                    'error' => $e->getMessage(),
                ]);
            }

            usleep(2_000_000);
        }

        if ($lastException !== null) {
            throw $lastException;
        }

        throw new RuntimeException(__('messages.ai.service_unavailable'));
    }

    /**
     * Check AI microservice availability and loaded STT/LLM model status.
     *
     * @return array<string, mixed>
     */
    public function health(): array
    {
        try {
            $response = $this->sendWithWakeRetry(fn () => $this->client(8)->get('/health'), 2);
            if ($response->successful()) {
                return (array) $response->json();
            }
        } catch (\Throwable $e) {
            Log::warning('AI service health check failed', ['error' => $e->getMessage()]);
        }

        return ['status' => 'unreachable'];
    }

    /**
     * Stream a local audio/video file to the AI microservice and enqueue an async STT job.
     *
     * @return array<string, mixed>
     */
    public function startFileTranscriptionJob(
        string $localFilePath,
        string $originalFilename,
        ?string $language = null,
        ?string $speaker = null,
        ?string $context = null
    ): array {
        if (! is_file($localFilePath) || ! is_readable($localFilePath)) {
            throw new RuntimeException(__('messages.ai.media_file_unreadable'));
        }

        $fields = [];
        if ($language !== null && $language !== '' && strtolower($language) !== 'auto') {
            $fields['language'] = strtolower(trim($language));
        }
        if ($speaker !== null && trim($speaker) !== '') {
            $fields['speaker'] = trim($speaker);
        }
        if ($context !== null && trim($context) !== '') {
            $fields['context'] = mb_substr(trim($context), 0, 400);
        }

        try {
            $response = $this->sendWithWakeRetry(function () use ($localFilePath, $originalFilename, $fields) {
                $stream = fopen($localFilePath, 'rb');
                if ($stream === false) {
                    throw new RuntimeException(__('messages.ai.media_file_unreadable'));
                }
                try {
                    return $this->client($this->requestTimeout)
                        ->attach('file', $stream, $originalFilename ?: basename($localFilePath))
                        ->post('/api/v1/stt/jobs', $fields);
                } finally {
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                }
            });

            if (! $response->successful()) {
                $detail = (string) ($response->json('detail') ?? $response->body());
                Log::error('AI STT file job creation failed', [
                    'status' => $response->status(),
                    'detail' => mb_substr($detail, 0, 400),
                ]);

                throw new RuntimeException($detail !== '' ? $detail : __('messages.ai.service_error'));
            }

            return (array) $response->json();
        } catch (ConnectionException $e) {
            Log::error('AI microservice unreachable during STT file submission', [
                'url' => $this->baseUrl,
                'error' => $e->getMessage(),
            ]);

            throw new RuntimeException(__('messages.ai.service_unavailable'), 0, $e);
        }
    }

    /**
     * Submit an HTTPS YouTube/Vimeo link to the AI microservice for async STT transcription.
     *
     * @return array<string, mixed>
     */
    public function startUrlTranscriptionJob(
        string $url,
        ?string $language = null,
        ?string $speaker = null,
        ?string $context = null
    ): array {
        try {
            $payload = [
                'url' => $url,
                'language' => ($language && strtolower($language) !== 'auto') ? strtolower(trim($language)) : null,
                'speaker' => ($speaker && trim($speaker) !== '') ? trim($speaker) : null,
                'context' => ($context && trim($context) !== '') ? mb_substr(trim($context), 0, 400) : null,
            ];

            $response = $this->sendWithWakeRetry(fn () => $this->client(30)->post('/api/v1/stt/jobs/from-url', $payload));

            if (! $response->successful()) {
                $detail = (string) ($response->json('detail') ?? $response->body());
                Log::error('AI STT URL job creation failed', [
                    'status' => $response->status(),
                    'detail' => mb_substr($detail, 0, 400),
                ]);

                throw new RuntimeException($detail !== '' ? $detail : __('messages.ai.service_error'));
            }

            return (array) $response->json();
        } catch (ConnectionException $e) {
            Log::error('AI microservice unreachable during STT URL submission', [
                'url' => $this->baseUrl,
                'error' => $e->getMessage(),
            ]);

            throw new RuntimeException(__('messages.ai.service_unavailable'), 0, $e);
        }
    }

    /**
     * Poll an existing remote STT job for live progress and completed transcript segments.
     *
     * @return array<string, mixed>
     */
    public function getTranscriptionJob(string $remoteJobId): array
    {
        try {
            $response = $this->sendWithWakeRetry(fn () => $this->client(15)->get("/api/v1/stt/jobs/{$remoteJobId}"), 2);

            if ($response->status() === 404) {
                return [
                    'job_id' => $remoteJobId,
                    'status' => 'failed',
                    'stage' => 'expired',
                    'progress' => 0,
                    'error' => __('messages.ai.job_expired'),
                ];
            }

            if (! $response->successful()) {
                throw new RuntimeException(__('messages.ai.service_error'));
            }

            return (array) $response->json();
        } catch (ConnectionException $e) {
            throw new RuntimeException(__('messages.ai.service_unavailable'), 0, $e);
        }
    }

    /**
     * Best-effort cleanup of completed STT job payload in AI microservice memory.
     */
    public function deleteTranscriptionJob(string $remoteJobId): void
    {
        try {
            $this->client(5)->delete("/api/v1/stt/jobs/{$remoteJobId}");
        } catch (\Throwable) {
            // Non-fatal cleanup
        }
    }

    /**
     * Enqueue an async LLM analysis job (chapters, NotebookLM concept_graph, quiz, summary).
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function startAnalysisJob(array $payload): array
    {
        try {
            $response = $this->sendWithWakeRetry(fn () => $this->client(30)->post('/api/v1/analysis/jobs', $payload));

            if (! $response->successful()) {
                $detail = (string) ($response->json('detail') ?? $response->body());
                Log::error('AI analysis job creation failed', [
                    'status' => $response->status(),
                    'detail' => mb_substr($detail, 0, 400),
                ]);

                throw new RuntimeException($detail !== '' ? $detail : __('messages.ai.analysis_error'));
            }

            return (array) $response->json();
        } catch (ConnectionException $e) {
            Log::error('AI microservice unreachable during analysis job submission', [
                'url' => $this->baseUrl,
                'error' => $e->getMessage(),
            ]);

            throw new RuntimeException(__('messages.ai.service_unavailable'), 0, $e);
        }
    }

    /**
     * Upload a PDF/TXT document to enqueue async AI analysis (segments + chapters + concept graph + quiz).
     *
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    public function startDocumentAnalysisJob(
        string $localFilePath,
        string $originalFilename,
        array $fields = []
    ): array {
        if (! is_file($localFilePath) || ! is_readable($localFilePath)) {
            throw new RuntimeException(__('messages.ai.media_file_unreadable'));
        }

        try {
            $response = $this->sendWithWakeRetry(function () use ($localFilePath, $originalFilename, $fields) {
                $stream = fopen($localFilePath, 'rb');
                if ($stream === false) {
                    throw new RuntimeException(__('messages.ai.media_file_unreadable'));
                }
                try {
                    return $this->client($this->requestTimeout)
                        ->attach('file', $stream, $originalFilename ?: basename($localFilePath))
                        ->post('/api/v1/analysis/jobs/from-document', $fields);
                } finally {
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                }
            });

            if (! $response->successful()) {
                $detail = (string) ($response->json('detail') ?? $response->body());
                Log::error('AI document analysis job creation failed', [
                    'status' => $response->status(),
                    'detail' => mb_substr($detail, 0, 400),
                ]);

                throw new RuntimeException($detail !== '' ? $detail : __('messages.ai.analysis_error'));
            }

            return (array) $response->json();
        } catch (ConnectionException $e) {
            Log::error('AI microservice unreachable during document analysis submission', [
                'url' => $this->baseUrl,
                'error' => $e->getMessage(),
            ]);

            throw new RuntimeException(__('messages.ai.service_unavailable'), 0, $e);
        }
    }

    /**
     * Extract text segments from an uploaded Image (Arabic/English OCR) or Document (PDF/DOCX/PPTX/TXT).
     *
     * @return array<string, mixed>
     */
    public function extractFileText(
        string $localFilePath,
        string $originalFilename,
        ?string $label = null
    ): array {
        if (! is_file($localFilePath) || ! is_readable($localFilePath)) {
            throw new RuntimeException(__('messages.ai.media_file_unreadable'));
        }

        $fields = [];
        if ($label !== null && trim($label) !== '') {
            $fields['label'] = mb_substr(trim($label), 0, 120);
        }

        try {
            $response = $this->sendWithWakeRetry(function () use ($localFilePath, $originalFilename, $fields) {
                $stream = fopen($localFilePath, 'rb');
                if ($stream === false) {
                    throw new RuntimeException(__('messages.ai.media_file_unreadable'));
                }
                try {
                    return $this->client(max(90, $this->requestTimeout))
                        ->attach('file', $stream, $originalFilename ?: basename($localFilePath))
                        ->post('/api/v1/analysis/extract-text', $fields);
                } finally {
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                }
            });

            if (! $response->successful()) {
                $detail = (string) ($response->json('detail') ?? $response->body());
                Log::warning('AI text/OCR extraction failed', [
                    'status' => $response->status(),
                    'detail' => mb_substr($detail, 0, 300),
                ]);

                throw new RuntimeException($detail !== '' ? $detail : __('messages.ai.analysis_error'));
            }

            return (array) $response->json();
        } catch (ConnectionException $e) {
            Log::error('AI microservice unreachable during text/OCR extraction', [
                'url' => $this->baseUrl,
                'error' => $e->getMessage(),
            ]);

            throw new RuntimeException(__('messages.ai.service_unavailable'), 0, $e);
        }
    }

    /**
     * Poll an existing remote LLM analysis job for live progress and structured outputs.
     *
     * @return array<string, mixed>
     */
    public function getAnalysisJob(string $remoteJobId): array
    {
        try {
            $response = $this->sendWithWakeRetry(fn () => $this->client(15)->get("/api/v1/analysis/jobs/{$remoteJobId}"), 2);

            if ($response->status() === 404) {
                return [
                    'job_id' => $remoteJobId,
                    'status' => 'failed',
                    'stage' => 'expired',
                    'progress' => 0,
                    'error' => __('messages.ai.analysis_job_expired'),
                ];
            }

            if (! $response->successful()) {
                throw new RuntimeException(__('messages.ai.analysis_error'));
            }

            return (array) $response->json();
        } catch (ConnectionException $e) {
            throw new RuntimeException(__('messages.ai.service_unavailable'), 0, $e);
        }
    }

    /**
     * Best-effort cleanup of completed analysis job payload in AI microservice memory.
     */
    public function deleteAnalysisJob(string $remoteJobId): void
    {
        try {
            $this->client(5)->delete("/api/v1/analysis/jobs/{$remoteJobId}");
        } catch (\Throwable) {
            // Non-fatal cleanup
        }
    }

    /**
     * Safely extract a readable string from an AI microservice error response (handles FastAPI array `detail`).
     */
    protected function extractErrorDetail(Response $response): string
    {
        $detail = $response->json('detail');
        if (is_string($detail)) {
            return trim($detail);
        }
        if (is_array($detail)) {
            $encoded = json_encode($detail, JSON_UNESCAPED_UNICODE);

            return is_string($encoded) ? $encoded : trim((string) $response->body());
        }

        return trim((string) $response->body());
    }

    /**
     * Plan a conversational voice-assistant turn (reply + structured tool calls + confirmation decision).
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function planAssistantTurn(array $payload): array
    {
        try {
            $response = $this->sendWithWakeRetry(
                fn () => $this->client(45)->post('/api/v1/assistant/plan', $payload),
                2
            );

            if (! $response->successful()) {
                $detail = $this->extractErrorDetail($response);
                Log::warning('AI assistant planning failed', [
                    'status' => $response->status(),
                    'detail' => mb_substr($detail, 0, 350),
                ]);

                throw new RuntimeException($detail !== '' ? $detail : __('messages.ai.service_error'));
            }

            return (array) $response->json();
        } catch (ConnectionException $e) {
            Log::warning('AI microservice unreachable during assistant planning', [
                'url' => $this->baseUrl,
                'error' => $e->getMessage(),
            ]);

            throw new RuntimeException(__('messages.ai.service_unavailable'), 0, $e);
        }
    }

    /**
     * Fast synchronous speech-to-text for a short voice assistant clip.
     *
     * @return array<string, mixed>
     */
    public function transcribeVoiceCommand(
        string $localFilePath,
        string $originalFilename,
        ?string $language = 'ar'
    ): array {
        if (! is_file($localFilePath) || ! is_readable($localFilePath)) {
            throw new RuntimeException(__('messages.ai.media_file_unreadable'));
        }

        $fields = [];
        if ($language !== null && trim($language) !== '') {
            $fields['language'] = strtolower(trim($language));
        }

        try {
            $response = $this->sendWithWakeRetry(function () use ($localFilePath, $originalFilename, $fields) {
                $stream = fopen($localFilePath, 'rb');
                if ($stream === false) {
                    throw new RuntimeException(__('messages.ai.media_file_unreadable'));
                }
                try {
                    return $this->client(40)
                        ->attach('file', $stream, $originalFilename ?: 'voice.webm')
                        ->post('/api/v1/assistant/transcribe', $fields);
                } finally {
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                }
            }, 2);

            if (! $response->successful()) {
                $detail = $this->extractErrorDetail($response);
                Log::warning('AI assistant voice transcription failed', [
                    'status' => $response->status(),
                    'detail' => mb_substr($detail, 0, 350),
                ]);

                throw new RuntimeException($detail !== '' ? $detail : __('messages.ai.service_error'));
            }

            return (array) $response->json();
        } catch (ConnectionException $e) {
            Log::warning('AI microservice unreachable during voice command transcription', [
                'url' => $this->baseUrl,
                'error' => $e->getMessage(),
            ]);

            throw new RuntimeException(__('messages.ai.service_unavailable'), 0, $e);
        }
    }

    /**
     * Synthesize natural Egyptian Arabic / English neural TTS audio (returns null on failure for graceful browser fallback).
     *
     * @return array{audio_base64: string, mime_type: string, voice: string}|null
     */
    public function synthesizeSpeech(
        string $text,
        string $language = 'ar',
        string $voiceGender = 'female',
        string $rate = '+4%'
    ): ?array {
        $clean = trim($text);
        if ($clean === '') {
            return null;
        }

        try {
            $response = $this->client(18)
                ->accept('audio/mpeg')
                ->post('/api/v1/assistant/speak', [
                    'text' => mb_substr($clean, 0, 1000),
                    'language' => $language === 'en' ? 'en' : 'ar',
                    'voice_gender' => $voiceGender === 'male' ? 'male' : 'female',
                    'rate' => $rate,
                ]);

            if (! $response->successful()) {
                return null;
            }

            $binary = $response->body();
            if ($binary === '') {
                return null;
            }

            return [
                'audio_base64' => base64_encode($binary),
                'mime_type' => 'audio/mpeg',
                'voice' => (string) ($response->header('X-Assistant-Voice') ?: 'ar-EG-SalmaNeural'),
            ];
        } catch (\Throwable $e) {
            Log::info('Neural TTS fallback to browser speechSynthesis', [
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Mint a single-use Gemini Live API ephemeral token via Motafawweq-ai (never exposes GEMINI_API_KEY).
     *
     * @return array<string, mixed>
     */
    public function createLiveSessionToken(): array
    {
        try {
            $response = $this->sendWithWakeRetry(
                fn () => $this->client(20)->post('/api/v1/assistant/live-token', []),
                2
            );

            if (! $response->successful()) {
                $detail = $this->extractErrorDetail($response);
                Log::warning('Gemini Live token request failed', [
                    'status' => $response->status(),
                    'detail' => mb_substr($detail, 0, 300),
                ]);

                throw new RuntimeException($detail !== '' ? $detail : __('messages.ai.service_error'));
            }

            return (array) $response->json();
        } catch (ConnectionException $e) {
            Log::warning('AI microservice unreachable during live token minting', [
                'url' => $this->baseUrl,
                'error' => $e->getMessage(),
            ]);

            throw new RuntimeException(__('messages.ai.service_unavailable'), 0, $e);
        }
    }
}
