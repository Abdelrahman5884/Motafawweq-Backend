<?php

namespace App\Services\V1\AI;

use App\Models\User;
use App\Services\BaseService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Orchestrates conversational voice/text turns, server-side confirmation tokens,
 * authorized action execution, security auditing, and Neural Egyptian TTS replies.
 */
class VoiceAssistantService extends BaseService
{
    private const CONFIRMATION_TTL_SECONDS = 300; // 5 minutes

    public function __construct(
        protected AiMicroserviceClient $aiClient,
        protected AssistantToolCatalog $catalog,
        protected AssistantToolExecutor $executor,
        protected LocalFastCommandParser $fastParser
    ) {}

    /**
     * Return role-specific welcome copy, starter voice commands, and voice presets.
     *
     * @return array<string, mixed>
     */
    public function capabilities(User $user, string $lang = 'ar'): array
    {
        return $this->catalog->capabilitiesForUser($user, $lang);
    }

    /**
     * Handle a text (or transcribed voice) turn through the AI agent and tool executor.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function handleMessage(User $user, array $input): array
    {
        $message = trim((string) ($input['message'] ?? ''));
        $language = ($input['language'] ?? 'ar') === 'en' ? 'en' : 'ar';
        $isEn = $language === 'en';
        $speak = (bool) ($input['speak'] ?? true);
        $voiceGender = ($input['voice_gender'] ?? 'female') === 'male' ? 'male' : 'female';
        $currentRoute = trim((string) ($input['current_route'] ?? ''));
        $pendingToken = trim((string) ($input['pending_token'] ?? ''));
        $history = $this->sanitizeHistory($input['history'] ?? []);

        $pendingRecord = $pendingToken !== '' ? $this->getPendingConfirmation($user, $pendingToken) : null;
        $role = $this->catalog->resolveRole($user);

        // ZERO-TOKEN FAST PATH (< 2ms): Skip loading live_snapshot from DB unless needed for fuzzy delete/update or LLM!
        $needsSnapshotBeforeParse = preg_match('/(امسح|احذف|حذف|عدل|حدث|غير اسم|حصة|حصه|درس|محاضرة|محاضره|delete|remove|update|edit|تقرير|report)/iu', $message) === 1;
        $snapshot = $needsSnapshotBeforeParse ? $this->catalog->buildLiveSnapshot($user) : [];

        $plan = $this->fastParser->parse($user, $message, $language, $snapshot, $pendingRecord !== null);

        if ($plan === null) {
            if (! $needsSnapshotBeforeParse) {
                $snapshot = $this->catalog->buildLiveSnapshot($user);
            }
            $tools = $this->catalog->toolsForUser($user);
            $planPayload = [
                'message' => mb_substr($message, 0, 2000),
                'language' => $language,
                'history' => $history,
                'user_context' => [
                    'name' => $user->name,
                    'role' => $role,
                    'current_route' => $currentRoute,
                    'today_date' => now()->toDateString(),
                    'today_day' => strtolower(now()->format('l')),
                    'live_snapshot' => empty($snapshot) ? (object) [] : $snapshot,
                ],
                'tools' => $tools,
                'pending_confirmation' => $pendingRecord ? [
                    'token' => $pendingToken,
                    'tool' => $pendingRecord['tool'],
                    'summary_ar' => $pendingRecord['summary_ar'],
                    'summary_en' => $pendingRecord['summary_en'],
                ] : null,
            ];

            $plan = $this->aiClient->planAssistantTurn($planPayload);
        }

        // 1. Handle voice/text confirmation or cancellation of a pending sensitive action
        $decision = (string) ($plan['confirmation_decision'] ?? 'none');
        if ($pendingRecord !== null && in_array($decision, ['confirm', 'cancel'], true)) {
            return $this->resolveConfirmation($user, $pendingToken, $decision, [
                'language' => $language,
                'speak' => $speak,
                'voice_gender' => $voiceGender,
            ]);
        }

        // 2. Process planned tool calls (execute safe tools immediately, gate destructive/financial tools)
        $plannedActions = is_array($plan['actions'] ?? null) ? $plan['actions'] : [];
        $executed = [];
        $uiEffects = [];
        $newPending = null;

        foreach (array_slice($plannedActions, 0, 3) as $action) {
            if (! is_array($action)) {
                continue;
            }
            $toolName = trim((string) ($action['tool'] ?? ''));
            $toolArgs = is_array($action['arguments'] ?? null) ? $action['arguments'] : [];
            $toolDef = $this->catalog->findToolDefinition($user, $toolName);
            if ($toolDef === null) {
                continue;
            }

            if (! empty($toolDef['requires_confirmation'])) {
                $newPending = $this->storePendingConfirmation($user, $toolName, $toolArgs);
                break;
            }

            $result = $this->executor->execute($user, $toolName, $toolArgs);
            $executed[] = $result;
            foreach ($result['ui_effects'] ?? [] as $eff) {
                $uiEffects[] = $eff;
            }

            $this->logSecurityEvent('assistant.action.executed', [
                'tool' => $toolName,
                'ok' => (bool) ($result['ok'] ?? false),
                'role' => $role,
            ], 'info', $user);
        }

        // 3. Compose accurate final reply grounded in real execution results
        $reply = trim((string) ($plan['reply'] ?? ''));
        $spokenReply = trim((string) ($plan['spoken_reply'] ?? $reply));

        if ($newPending !== null) {
            $reply = $isEn ? $newPending['detail_en'] : $newPending['detail_ar'];
            $spokenReply = $reply;
        } elseif (! empty($executed)) {
            $resultLines = [];
            foreach ($executed as $res) {
                $line = $isEn ? ($res['summary_en'] ?? '') : ($res['summary_ar'] ?? '');
                if ($line !== '') {
                    $resultLines[] = $line;
                }
            }
            if (! empty($resultLines)) {
                $joined = implode(' ', $resultLines);
                $reply = $joined;
                $spokenReply = $joined;
            }
        }

        if ($reply === '') {
            $reply = $isEn ? 'How can I help you next?' : 'تحت أمرك! تحب أعملك إيه تاني؟';
            $spokenReply = $reply;
        }

        $audio = $speak
            ? $this->aiClient->synthesizeSpeech($spokenReply, $language, $voiceGender)
            : null;

        // Only rebuild live_snapshot after actual DB mutations (never slow down read-only queries!)
        $hadMutation = false;
        foreach ($executed as $res) {
            $t = (string) ($res['tool'] ?? '');
            if (! empty($res['ok']) && preg_match('/_(create|update|delete|approve|reject|join|leave)_/', $t) === 1) {
                $hadMutation = true;
                break;
            }
        }
        $refreshedSnapshot = $hadMutation ? $this->catalog->buildLiveSnapshot($user) : null;

        return [
            'reply' => $reply,
            'spoken_reply' => $spokenReply,
            'actions' => $executed,
            'ui_effects' => $uiEffects,
            'pending_confirmation' => $newPending,
            'suggestions' => is_array($plan['suggestions'] ?? null) ? array_values($plan['suggestions']) : [],
            'audio' => $audio,
            'snapshot' => $refreshedSnapshot,
            'model' => (string) ($plan['model'] ?? 'unknown'),
            'provider' => (string) ($plan['provider'] ?? 'unknown'),
        ];
    }

    /**
     * Transcribe a microphone audio clip and immediately execute the assistant turn in one round-trip.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function handleVoice(User $user, UploadedFile $audio, array $input): array
    {
        $language = ($input['language'] ?? 'ar') === 'en' ? 'en' : 'ar';
        $realPath = $audio->getRealPath();
        if (! is_string($realPath) || $realPath === '') {
            throw new \RuntimeException('تعذر قراءة الملف الصوتي.');
        }

        try {
            $stt = $this->aiClient->transcribeVoiceCommand(
                $realPath,
                $audio->getClientOriginalName() ?: 'voice.webm',
                $language
            );
        } catch (\Throwable $e) {
            $msg = strtolower($e->getMessage());
            if (str_contains($msg, 'no clear speech') || str_contains($msg, 'no speech') || str_contains($msg, 'empty')) {
                $stt = ['text' => '', 'model' => 'no-speech'];
            } else {
                throw $e;
            }
        }

        $transcript = trim((string) ($stt['text'] ?? ''));
        if ($transcript === '') {
            $emptyMsg = $language === 'en'
                ? "I didn't catch clear speech — try speaking a bit closer to the mic."
                : 'مسمعتش كلام واضح — اتكلم تاني قريب من المايك.';

            return [
                'transcript' => '',
                'no_speech' => true,
                'stt_model' => (string) ($stt['model'] ?? 'unknown'),
                'reply' => $emptyMsg,
                'spoken_reply' => $emptyMsg,
                'actions' => [],
                'ui_effects' => [],
                'pending_confirmation' => null,
                'suggestions' => [],
                'audio' => null,
            ];
        }

        $result = $this->handleMessage($user, array_merge($input, [
            'message' => $transcript,
        ]));

        return array_merge([
            'transcript' => $transcript,
            'stt_model' => (string) ($stt['model'] ?? 'unknown'),
        ], $result);
    }

    /**
     * Confirm or cancel a server-cached sensitive action token.
     *
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function resolveConfirmation(User $user, string $token, string $decision, array $options = []): array
    {
        $language = ($options['language'] ?? 'ar') === 'en' ? 'en' : 'ar';
        $isEn = $language === 'en';
        $speak = (bool) ($options['speak'] ?? true);
        $voiceGender = ($options['voice_gender'] ?? 'female') === 'male' ? 'male' : 'female';

        $record = $this->pullPendingConfirmation($user, $token);
        if ($record === null) {
            $expired = $isEn
                ? 'This confirmation request has expired. Please ask again if you still want to do it.'
                : 'انتهت صلاحية طلب التأكيد ده. لو لسه عايز تنفذه، اطلبه تاني.';

            return [
                'reply' => $expired,
                'spoken_reply' => $expired,
                'actions' => [],
                'ui_effects' => [],
                'pending_confirmation' => null,
                'suggestions' => [],
                'audio' => $speak ? $this->aiClient->synthesizeSpeech($expired, $language, $voiceGender) : null,
            ];
        }

        if ($decision !== 'confirm') {
            $cancelled = $isEn
                ? 'Cancelled. No changes were made.'
                : 'تمام، تم إلغاء العملية ومفيش أي حاجة اتغيرت.';

            return [
                'reply' => $cancelled,
                'spoken_reply' => $cancelled,
                'actions' => [],
                'ui_effects' => [],
                'pending_confirmation' => null,
                'suggestions' => [],
                'audio' => $speak ? $this->aiClient->synthesizeSpeech($cancelled, $language, $voiceGender) : null,
            ];
        }

        $result = $this->executor->execute($user, (string) $record['tool'], (array) ($record['arguments'] ?? []));
        $this->logSecurityEvent('assistant.confirmed_action.executed', [
            'tool' => $record['tool'],
            'ok' => (bool) ($result['ok'] ?? false),
            'role' => $this->catalog->resolveRole($user),
        ], 'info', $user);

        $reply = $isEn ? ($result['summary_en'] ?? 'Done.') : ($result['summary_ar'] ?? 'تم التنفيذ بنجاح.');

        return [
            'reply' => $reply,
            'spoken_reply' => $reply,
            'actions' => [$result],
            'ui_effects' => $result['ui_effects'] ?? [],
            'pending_confirmation' => null,
            'suggestions' => [],
            'audio' => $speak ? $this->aiClient->synthesizeSpeech($reply, $language, $voiceGender) : null,
        ];
    }

    /**
     * Synthesize neural TTS speech on demand (e.g. replay button in chat).
     *
     * @return array{audio_base64: string, mime_type: string, voice: string}|null
     */
    public function speak(string $text, string $language = 'ar', string $voiceGender = 'female'): ?array
    {
        return $this->aiClient->synthesizeSpeech($text, $language, $voiceGender);
    }

    /**
     * Bootstrap a guest/public direct voice session (for platform guide & registration form filling).
     * Exposes ONLY safe client-side tools (no DB writes, no private user data).
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function createGuestLiveSession(array $input = []): array
    {
        $language = ($input['language'] ?? 'ar') === 'en' ? 'en' : 'ar';
        $currentRoute = trim((string) ($input['current_route'] ?? '/'));
        $registerContext = is_array($input['register_context'] ?? null) ? $input['register_context'] : null;

        $tokenData = $this->aiClient->createLiveSessionToken();
        $systemInstruction = $this->catalog->buildGuestLiveSystemInstruction($language, $currentRoute, $registerContext);
        $functionDeclarations = $this->catalog->guestGeminiFunctionDeclarations();

        return [
            'token' => $tokenData['token'],
            'ws_url' => $tokenData['ws_url'],
            'model' => $tokenData['model'],
            'fallback_model' => $tokenData['fallback_model'] ?? 'models/gemini-2.5-flash-native-audio-latest',
            'expires_in_seconds' => (int) ($tokenData['expires_in_seconds'] ?? 1800),
            'system_instruction' => $systemInstruction,
            'function_declarations' => $functionDeclarations,
            'role' => 'guest',
            'routes' => $this->catalog->publicRoutes(),
        ];
    }

    /**
     * Bootstrap a direct Browser <-> Google Gemini Live API WebSocket session using a single-use ephemeral token.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function createLiveSession(User $user, array $input = []): array
    {
        $language = ($input['language'] ?? 'ar') === 'en' ? 'en' : 'ar';
        $currentRoute = trim((string) ($input['current_route'] ?? ''));
        $role = $this->catalog->resolveRole($user);
        // 15s short-lived snapshot cache avoids re-running 10 SQL queries on rapid voice reconnects!
        $snapshot = Cache::remember(
            "assistant:snapshot:{$user->id}:{$role}",
            now()->addSeconds(15),
            fn () => $this->catalog->buildLiveSnapshot($user)
        );

        $tokenData = $this->aiClient->createLiveSessionToken();
        $systemInstruction = $this->catalog->buildLiveSystemInstruction($user, $language, $currentRoute, $snapshot);
        $functionDeclarations = $this->catalog->geminiFunctionDeclarations($user);

        $this->logSecurityEvent('assistant.live_session.started', [
            'role' => $role,
            'model' => $tokenData['model'] ?? 'unknown',
        ], 'info', $user);

        return [
            'token' => $tokenData['token'],
            'ws_url' => $tokenData['ws_url'],
            'model' => $tokenData['model'],
            'fallback_model' => $tokenData['fallback_model'] ?? 'models/gemini-2.5-flash-native-audio-latest',
            'expires_in_seconds' => (int) ($tokenData['expires_in_seconds'] ?? 1800),
            'system_instruction' => $systemInstruction,
            'function_declarations' => $functionDeclarations,
            'role' => $role,
            'user_name' => $user->name,
            'routes' => $this->catalog->routesForRole($role),
            'snapshot' => $snapshot,
            'starters' => $this->catalog->capabilitiesForUser($user, $language)['starters'] ?? [],
        ];
    }

    /**
     * Execute a single authorized tool call emitted directly by Gemini Live over WebSocket.
     * Strictly enforces RBAC, plan quotas, and server-side confirmation tokens for destructive/financial actions.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function executeDirectTool(User $user, array $input): array
    {
        $toolName = trim((string) ($input['tool'] ?? ''));
        $toolArgs = is_array($input['arguments'] ?? null) ? $input['arguments'] : [];
        $toolDef = $this->catalog->findToolDefinition($user, $toolName);
        $role = $this->catalog->resolveRole($user);

        if ($toolDef === null) {
            return [
                'ok' => false,
                'tool' => $toolName,
                'title_ar' => 'إجراء غير مصرح',
                'title_en' => 'Unauthorized Action',
                'summary_ar' => 'هذه الأداة غير متاحة لصلاحيات حسابك.',
                'summary_en' => 'This tool is not permitted for your account role.',
                'ui_effects' => [],
                'pending_confirmation' => null,
            ];
        }

        if (! empty($toolDef['requires_confirmation'])) {
            $pending = $this->storePendingConfirmation($user, $toolName, $toolArgs);

            return [
                'ok' => true,
                'requires_confirmation' => true,
                'tool' => $toolName,
                'title_ar' => 'بانتظار تأكيد المستخدم',
                'title_en' => 'Awaiting User Confirmation',
                'summary_ar' => $pending['detail_ar'],
                'summary_en' => $pending['detail_en'],
                'ui_effects' => [],
                'pending_confirmation' => $pending,
            ];
        }

        $result = $this->executor->execute($user, $toolName, $toolArgs);
        $this->logSecurityEvent('assistant.live_tool.executed', [
            'tool' => $toolName,
            'ok' => (bool) ($result['ok'] ?? false),
            'role' => $role,
        ], 'info', $user);

        return array_merge($result, [
            'requires_confirmation' => false,
            'pending_confirmation' => null,
        ]);
    }

    /* ----------------------------------------------------------------- */
    /* Pending Confirmation Server Cache (Strictly Scoped to User ID) */
    /* ----------------------------------------------------------------- */

    protected function cacheKey(User $user, string $token): string
    {
        return "assistant:pending:{$user->id}:{$token}";
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    protected function storePendingConfirmation(User $user, string $tool, array $arguments): array
    {
        $token = Str::random(32);
        $desc = $this->executor->describeConfirmation($user, $tool, $arguments);
        $payload = [
            'token' => $token,
            'tool' => $tool,
            'arguments' => $arguments,
            'summary_ar' => $desc['summary_ar'],
            'summary_en' => $desc['summary_en'],
            'detail_ar' => $desc['detail_ar'],
            'detail_en' => $desc['detail_en'],
            'expires_in' => self::CONFIRMATION_TTL_SECONDS,
        ];

        Cache::put($this->cacheKey($user, $token), $payload, now()->addSeconds(self::CONFIRMATION_TTL_SECONDS));

        // Do not expose raw arguments back to client unnecessarily; token holds canonical payload server-side
        return [
            'token' => $token,
            'tool' => $tool,
            'summary_ar' => $desc['summary_ar'],
            'summary_en' => $desc['summary_en'],
            'detail_ar' => $desc['detail_ar'],
            'detail_en' => $desc['detail_en'],
            'expires_in' => self::CONFIRMATION_TTL_SECONDS,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function getPendingConfirmation(User $user, string $token): ?array
    {
        $val = Cache::get($this->cacheKey($user, $token));

        return is_array($val) ? $val : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function pullPendingConfirmation(User $user, string $token): ?array
    {
        $val = Cache::pull($this->cacheKey($user, $token));

        return is_array($val) ? $val : null;
    }

    /**
     * @return list<array{role: string, content: string}>
     */
    protected function sanitizeHistory(mixed $raw): array
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }
        if (! is_array($raw)) {
            return [];
        }

        $clean = [];
        foreach (array_slice($raw, -10) as $item) {
            if (! is_array($item)) {
                continue;
            }
            $role = ($item['role'] ?? '') === 'assistant' ? 'assistant' : 'user';
            $content = trim((string) ($item['content'] ?? ''));
            if ($content !== '') {
                $clean[] = [
                    'role' => $role,
                    'content' => mb_substr($content, 0, 1200),
                ];
            }
        }

        return $clean;
    }
}
