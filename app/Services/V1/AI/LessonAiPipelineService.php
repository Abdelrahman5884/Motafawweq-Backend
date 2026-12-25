<?php

namespace App\Services\V1\AI;

use App\Enums\TeacherNotificationType;
use App\Http\Resources\V1\Teacher\LessonChapterResource;
use App\Http\Resources\V1\Teacher\LessonTranscriptResource;
use App\Models\AiProcessingJob;
use App\Models\Lesson;
use App\Models\LessonChapter;
use App\Models\LessonConceptGraph;
use App\Models\LessonTranscript;
use App\Models\User;
use App\Repositories\Contracts\LessonRepositoryInterface;
use App\Services\BaseService;
use App\Services\V1\Teacher\TeacherNotificationService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class LessonAiPipelineService extends BaseService
{
    private const ALLOWED_ANALYSIS_TASKS = ['polish_transcript', 'explanation', 'chapters', 'concept_graph', 'summary'];

    private const MAX_GRAPH_DEPTH = 6;

    private const MAX_GRAPH_NODES = 150;

    public function __construct(
        protected LessonRepositoryInterface $lessonRepository,
        protected AiMicroserviceClient $aiClient,
        protected LessonSpeechToTextService $sttService
    ) {}

    public static function normalizeExplanationLanguage(?string $raw): string
    {
        $val = strtolower(trim((string) ($raw ?? '')));

        return match ($val) {
            'ar', 'arabic', 'ar_only', 'pure_ar' => 'ar',
            'en', 'english', 'en_only', 'pure_en' => 'en',
            default => 'mix',
        };
    }

    /**
     * Launch the full requested AI pipeline for a lesson (STT -> Chapter Indexing -> NotebookLM Concept Graph).
     * Automatically chains LLM analysis immediately once STT finishes without requiring a queue worker.
     *
     * @param  array<string, mixed>|null  $requestedFeatures
     * @return array<string, mixed>
     */
    public function startPipeline(
        User $teacher,
        string $lessonUuid,
        ?array $requestedFeatures = null,
        ?string $language = null,
        bool $force = false,
        ?string $explanationLanguage = null
    ): array {
        $lesson = $this->lessonRepository->findByUuidForTeacher($lessonUuid, $teacher);
        $resolvedMode = self::normalizeExplanationLanguage($explanationLanguage ?? $language);

        // Keep STT on auto-detect for ar/en/mix/auto so bilingual speech is transcribed faithfully before LLM explanation
        $sttLang = null;
        $rawLang = strtolower(trim((string) ($language ?? '')));
        if ($rawLang !== '' && ! in_array($rawLang, ['auto', 'mix', 'mixed', 'bilingual', 'ar', 'en'], true)) {
            $sttLang = $rawLang;
        }

        $storedFeatures = is_array($lesson->ai_features_requested) ? $lesson->ai_features_requested : [];
        $features = [
            'speechToText' => (bool) ($requestedFeatures['speechToText'] ?? $storedFeatures['speechToText'] ?? false),
            'chapterIndexing' => (bool) ($requestedFeatures['chapterIndexing'] ?? $storedFeatures['chapterIndexing'] ?? false),
            'conceptGraph' => (bool) ($requestedFeatures['conceptGraph'] ?? $storedFeatures['conceptGraph'] ?? false),
        ];

        if ($requestedFeatures !== null) {
            $lesson->update(['ai_features_requested' => $features]);
        }

        $analysisTasks = [];
        if ($features['speechToText']) {
            $analysisTasks[] = 'polish_transcript';
            $analysisTasks[] = 'explanation';
        }
        if ($features['chapterIndexing']) {
            $analysisTasks[] = 'chapters';
        }
        if ($features['conceptGraph']) {
            $analysisTasks[] = 'concept_graph';
        }

        $lesson->loadMissing(['transcriptSegments', 'attachments']);
        $hasTranscript = $lesson->transcriptSegments->isNotEmpty();
        $hasMedia = ! empty($lesson->media_path) || ! empty($lesson->embed_url);
        $readableAttachments = $this->getReadableAttachments($lesson);
        $hasAttachments = $readableAttachments->isNotEmpty();

        $needsStt = ($features['speechToText'] && (! $hasTranscript || $force))
            || (! empty($analysisTasks) && ! $hasTranscript);

        if ($needsStt) {
            if ($hasMedia) {
                $sttJob = $this->sttService->startForLesson($teacher, $lessonUuid, $sttLang, $force);

                if (! empty($analysisTasks)) {
                    if ($sttJob->isActive()) {
                        $this->attachPendingAnalysisTasks($sttJob, $analysisTasks, $resolvedMode);
                    } elseif ($sttJob->status === AiProcessingJob::STATUS_COMPLETED) {
                        $lesson->load('transcriptSegments');
                        if ($lesson->transcriptSegments->isNotEmpty()) {
                            $this->dispatchAnalysisJob($teacher, $lesson, $analysisTasks, $force, $resolvedMode);
                        }
                    }
                }
            } elseif ($hasAttachments) {
                app(AiCreditService::class)->assertCanStartAi($teacher, AiCreditService::MIN_AI_ACTION_CREDITS, 'teacher_attachment_ai');
                $extractedCount = $this->extractTranscriptFromAttachments($lesson, $teacher, $readableAttachments, true);
                if ($extractedCount < 1) {
                    throw new RuntimeException(__('messages.ai.analysis_error'));
                }
                $lesson->load('transcriptSegments');
                $tasksToRun = ! empty($analysisTasks) ? $analysisTasks : ['polish_transcript', 'explanation'];
                $this->dispatchAnalysisJob($teacher, $lesson, $tasksToRun, true, $resolvedMode);
            } else {
                throw ValidationException::withMessages([
                    'media' => [__('messages.ai.lesson_media_required')],
                ]);
            }
        } elseif (! empty($analysisTasks)) {
            $this->dispatchAnalysisJob($teacher, $lesson, $analysisTasks, $force, $resolvedMode);
        }

        return $this->getStatusForLesson($teacher, $lessonUuid);
    }

    /**
     * Trigger standalone AI generation for specific outputs (e.g. only `chapters` or only `concept_graph`).
     * If no transcript exists yet and media is attached, automatically runs STT first and chains analysis.
     *
     * @param  list<string>  $tasks
     * @return array<string, mixed>
     */
    public function startAnalysisTasks(
        User $teacher,
        string $lessonUuid,
        array $tasks,
        bool $force = true,
        ?string $explanationLanguage = null
    ): array {
        $lesson = $this->lessonRepository->findByUuidForTeacher($lessonUuid, $teacher);
        $cleanTasks = $this->normalizeTasks($tasks);
        $resolvedMode = $explanationLanguage !== null ? self::normalizeExplanationLanguage($explanationLanguage) : null;

        if (empty($cleanTasks)) {
            throw ValidationException::withMessages([
                'tasks' => [__('messages.ai.invalid_analysis_tasks')],
            ]);
        }

        // If no transcript exists yet, seamlessly transcribe audio/video OR OCR/extract lesson attachments first
        $lesson->loadMissing(['transcriptSegments', 'attachments']);
        if ($lesson->transcriptSegments->isEmpty()) {
            $hasMedia = ! empty($lesson->media_path) || ! empty($lesson->embed_url);
            $readableAttachments = $this->getReadableAttachments($lesson);
            $hasAttachments = $readableAttachments->isNotEmpty();

            if ($hasMedia) {
                $sttJob = $this->sttService->startForLesson($teacher, $lessonUuid, null, false);
                if ($sttJob->isActive()) {
                    $this->attachPendingAnalysisTasks($sttJob, $cleanTasks, $resolvedMode);
                } elseif ($sttJob->status === AiProcessingJob::STATUS_COMPLETED) {
                    $lesson->load('transcriptSegments');
                    if ($lesson->transcriptSegments->isNotEmpty()) {
                        $this->dispatchAnalysisJob($teacher, $lesson, $cleanTasks, $force, $resolvedMode);
                    }
                }

                return $this->getStatusForLesson($teacher, $lessonUuid);
            }

            if ($hasAttachments) {
                app(AiCreditService::class)->assertCanStartAi($teacher, AiCreditService::MIN_AI_ACTION_CREDITS, 'teacher_attachment_ai');
                $extractedCount = $this->extractTranscriptFromAttachments($lesson, $teacher, $readableAttachments, true);
                if ($extractedCount < 1) {
                    throw new RuntimeException(__('messages.ai.analysis_error'));
                }
                $lesson->load('transcriptSegments');
            } else {
                throw ValidationException::withMessages([
                    'transcript' => [__('messages.ai.transcript_or_media_required')],
                ]);
            }
        }

        $this->dispatchAnalysisJob($teacher, $lesson, $cleanTasks, $force, $resolvedMode);

        return $this->getStatusForLesson($teacher, $lessonUuid);
    }

    /**
     * Poll unified AI pipeline status for a teacher's lesson (STT + Chapters + NotebookLM Concept Graph).
     * Automatically chains pending analysis when STT completes and persists structured outputs atomically.
     *
     * @return array<string, mixed>
     */
    public function getStatusForLesson(User $teacher, string $lessonUuid): array
    {
        $lesson = $this->lessonRepository->findByUuidForTeacher($lessonUuid, $teacher);

        $sttJob = AiProcessingJob::where('lesson_id', $lesson->id)
            ->where('task_type', AiProcessingJob::TASK_SPEECH_TO_TEXT)
            ->latest('id')
            ->first();

        if ($sttJob && $sttJob->isActive()) {
            $sttJob = $this->sttService->syncActiveJob($sttJob, $lesson, $teacher);
            if ($sttJob->status === AiProcessingJob::STATUS_COMPLETED) {
                $lesson->load('transcriptSegments');
            }
        }

        // Seamless STT -> LLM Analysis auto-chaining (atomic guard against duplicate dispatch on concurrent polls)
        if ($sttJob && $sttJob->status === AiProcessingJob::STATUS_COMPLETED) {
            $this->maybeChainPendingAnalysis($sttJob, $lesson, $teacher);
            $sttJob = $sttJob->fresh();
        }

        $analysisJob = AiProcessingJob::where('lesson_id', $lesson->id)
            ->whereIn('task_type', AiProcessingJob::ANALYSIS_TASK_TYPES)
            ->latest('id')
            ->first();

        if ($analysisJob && $analysisJob->isActive()) {
            $analysisJob = $this->syncAnalysisJobState($analysisJob, $lesson, $teacher);
            if ($analysisJob->status === AiProcessingJob::STATUS_COMPLETED) {
                $lesson->refresh();
                $lesson->load(['transcriptSegments', 'chapters', 'conceptGraph']);
            }
        }

        $lesson->loadMissing(['transcriptSegments', 'chapters', 'conceptGraph', 'attachments']);

        $formattedStt = LessonSpeechToTextService::formatJob($sttJob);
        $formattedAnalysis = LessonSpeechToTextService::formatJob($analysisJob);
        $summary = $this->computeUnifiedSummary($sttJob, $analysisJob);

        // Keep `job` key backwards-compatible while also exposing separate `sttJob` & `analysisJob`
        $primaryJob = $summary['activePhase'] === 'analysis' && $formattedAnalysis
            ? $formattedAnalysis
            : ($formattedStt ?? $formattedAnalysis);

        $conceptsCount = $this->countConceptNodes($lesson->conceptGraph?->tree_data);
        $hasMedia = ! empty($lesson->media_path) || ! empty($lesson->embed_url);
        $hasAttachments = $this->getReadableAttachments($lesson)->isNotEmpty();

        return [
            'lessonId' => $lesson->uuid,
            'hasMedia' => $hasMedia,
            'hasAttachments' => $hasAttachments,
            'hasAiSource' => $hasMedia || $hasAttachments,
            'mediaMode' => $lesson->media_mode?->value ?? (string) $lesson->media_mode,
            'aiFeatures' => $lesson->ai_features_requested ?? [
                'speechToText' => true,
                'conceptGraph' => false,
                'chapterIndexing' => false,
            ],
            'job' => $primaryJob,
            'sttJob' => $formattedStt,
            'analysisJob' => $formattedAnalysis,
            'overallStatus' => $summary['status'],
            'overallProgress' => $summary['progress'],
            'activePhase' => $summary['activePhase'],
            'activeStage' => $summary['stage'],
            'error' => $summary['error'],
            'transcript' => LessonTranscriptResource::collection($lesson->transcriptSegments)->resolve(),
            'transcriptCount' => $lesson->transcriptSegments->count(),
            'aiExplanation' => $lesson->ai_explanation,
            'chapters' => LessonChapterResource::collection($lesson->chapters)->resolve(),
            'chaptersCount' => $lesson->chapters->count(),
            'notebookMindMap' => $lesson->conceptGraph?->tree_data,
            'conceptsCount' => $conceptsCount,
            'durationSeconds' => (int) ($lesson->duration_seconds ?? 0),
            'durationFormatted' => $this->formatSecondsLabel((int) ($lesson->duration_seconds ?? 0)),
            'aiCredits' => app(AiCreditService::class)->getCompactWalletForUser($teacher),
        ];
    }

    /**
     * Dispatch an LLM analysis job against the AI microservice for a lesson's existing transcript.
     *
     * @param  list<string>  $tasks
     */
    protected function dispatchAnalysisJob(
        User $teacher,
        Lesson $lesson,
        array $tasks,
        bool $force = false,
        ?string $explanationLanguage = null,
        ?int $bundledSttJobId = null
    ): AiProcessingJob {
        $cleanTasks = $this->normalizeTasks($tasks);
        if (empty($cleanTasks)) {
            throw ValidationException::withMessages([
                'tasks' => [__('messages.ai.invalid_analysis_tasks')],
            ]);
        }

        if (! $force) {
            $existingActive = AiProcessingJob::where('lesson_id', $lesson->id)
                ->whereIn('task_type', AiProcessingJob::ANALYSIS_TASK_TYPES)
                ->whereIn('status', [AiProcessingJob::STATUS_QUEUED, AiProcessingJob::STATUS_PROCESSING])
                ->latest('id')
                ->first();

            if ($existingActive) {
                return $this->syncAnalysisJobState($existingActive, $lesson, $teacher);
            }
        }

        $lesson->loadMissing('transcriptSegments');
        if ($lesson->transcriptSegments->isEmpty()) {
            throw ValidationException::withMessages([
                'transcript' => [__('messages.ai.transcript_required_for_analysis')],
            ]);
        }

        $segmentsPayload = $lesson->transcriptSegments->map(fn ($seg) => [
            'start_seconds' => max(0, (int) $seg->start_seconds),
            'end_seconds' => max(0, (int) $seg->start_seconds + 20),
            'timestamp' => (string) ($seg->timestamp_label ?: $this->formatSecondsLabel((int) $seg->start_seconds)),
            'speaker' => (string) ($seg->speaker ?: ($teacher->name ?: 'المعلم')),
            'text' => trim((string) ($seg->text_ar ?: $seg->text_en ?: '')),
        ])->filter(fn (array $s) => $s['text'] !== '')->values()->all();

        if (empty($segmentsPayload)) {
            throw ValidationException::withMessages([
                'transcript' => [__('messages.ai.transcript_required_for_analysis')],
            ]);
        }

        $wordCount = AiCreditService::countWordsInSegments($segmentsPayload);
        if ($bundledSttJobId === null) {
            $estimatedCredits = AiCreditService::calculateTextCredits($wordCount);
            app(AiCreditService::class)->assertCanStartAi($teacher, $estimatedCredits, 'teacher_lesson_analysis');
        }

        $latestStt = AiProcessingJob::where('lesson_id', $lesson->id)
            ->where('task_type', AiProcessingJob::TASK_SPEECH_TO_TEXT)
            ->latest('id')
            ->first();

        $existingExplanationMode = is_array($lesson->ai_explanation)
            ? ($lesson->ai_explanation['languageMode'] ?? null)
            : null;
        $resolvedMode = self::normalizeExplanationLanguage(
            $explanationLanguage
            ?? ($latestStt?->meta['explanationLanguage'] ?? null)
            ?? $existingExplanationMode
            ?? 'mix'
        );

        $remoteResponse = $this->aiClient->startAnalysisJob([
            'title' => (string) ($lesson->title_ar ?: $lesson->title_en ?: ''),
            'subject' => (string) ($lesson->subject_ar ?: ''),
            'grade' => (string) ($lesson->grade_ar ?: ''),
            'language' => $resolvedMode,
            'explanation_language' => $resolvedMode,
            'duration_seconds' => (int) ($lesson->duration_seconds ?? 0),
            'tasks' => $cleanTasks,
            'segments' => $segmentsPayload,
        ]);

        $taskType = count($cleanTasks) === 1
            ? match ($cleanTasks[0]) {
                'chapters' => AiProcessingJob::TASK_CHAPTERS,
                'concept_graph' => AiProcessingJob::TASK_CONCEPT_GRAPH,
                'explanation' => AiProcessingJob::TASK_EXPLANATION,
                default => AiProcessingJob::TASK_LESSON_ANALYSIS,
            }
        : AiProcessingJob::TASK_LESSON_ANALYSIS;

        $job = AiProcessingJob::create([
            'user_id' => $teacher->id,
            'lesson_id' => $lesson->id,
            'task_type' => $taskType,
            'status' => (string) ($remoteResponse['status'] ?? AiProcessingJob::STATUS_QUEUED),
            'progress' => max(4, min(95, (int) ($remoteResponse['progress'] ?? 6))),
            'stage' => (string) ($remoteResponse['stage'] ?? 'queued'),
            'remote_job_id' => $remoteResponse['job_id'] ?? null,
            'model_name' => (string) ($remoteResponse['model'] ?? config('ai.llm.default_model', 'Qwen/Qwen2.5-3B-Instruct')),
            'detected_language' => $latestStt?->detected_language,
            'word_count' => $wordCount,
            'meta' => [
                'tasks' => $cleanTasks,
                'explanationLanguage' => $resolvedMode,
                'bundledWithSttJobId' => $bundledSttJobId,
            ],
            'started_at' => now(),
        ]);

        $this->logSecurityEvent(
            'teacher.ai.analysis_started',
            [
                'lesson_uuid' => $lesson->uuid,
                'ai_job_uuid' => $job->uuid,
                'tasks' => $cleanTasks,
                'explanation_language' => $resolvedMode,
                'model' => $job->model_name,
            ],
            'info',
            $lesson
        );

        return $job;
    }

    /**
     * Collect lesson attachments (PDFs, DOCX/PPTX/TXT, or Whiteboard Images) that the AI engine can read/OCR.
     *
     * @return \Illuminate\Support\Collection<int, \App\Models\LessonAttachment>
     */
    protected function getReadableAttachments(Lesson $lesson): \Illuminate\Support\Collection
    {
        $allowedExt = ['pdf', 'txt', 'md', 'docx', 'pptx', 'png', 'jpg', 'jpeg', 'webp', 'bmp'];

        return $lesson->attachments
            ->filter(function ($att) use ($allowedExt): bool {
                if (empty($att->storage_path)) {
                    return false;
                }
                $ext = strtolower(pathinfo((string) ($att->original_file_name ?: $att->storage_path), PATHINFO_EXTENSION));

                return in_array($ext, $allowedExt, true);
            })
            ->sortBy('display_order')
            ->take(10)
            ->values();
    }

    /**
     * Run Vision OCR / Document text extraction on a lesson's attachments and persist extracted segments as LessonTranscript.
     *
     * @param  \Illuminate\Support\Collection<int, \App\Models\LessonAttachment>  $attachments
     */
    protected function extractTranscriptFromAttachments(
        Lesson $lesson,
        User $teacher,
        \Illuminate\Support\Collection $attachments,
        bool $replaceExisting = true
    ): int {
        $defaultSpeaker = trim((string) ($teacher->name ?: 'المعلم'));
        $collected = [];
        $pseudoSeconds = 0;

        foreach ($attachments as $att) {
            $diskName = (string) ($att->storage_disk ?: 'local');
            $storagePath = (string) $att->storage_path;
            $originalName = (string) ($att->original_file_name ?: basename($storagePath));
            $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION)) ?: 'bin';

            $tempFile = null;
            try {
                $disk = Storage::disk($diskName);
                if (! $disk->exists($storagePath)) {
                    continue;
                }

                $localPath = null;
                if ($diskName === 'local' || $diskName === 'public') {
                    $candidate = $disk->path($storagePath);
                    if (is_file($candidate) && is_readable($candidate)) {
                        $localPath = $candidate;
                    }
                }

                if ($localPath === null) {
                    $tempFile = sys_get_temp_dir().DIRECTORY_SEPARATOR.'lesson_att_'.Str::uuid().'.'.$ext;
                    $readStream = $disk->readStream($storagePath);
                    if ($readStream === false) {
                        continue;
                    }
                    $writeStream = fopen($tempFile, 'wb');
                    if ($writeStream === false) {
                        if (is_resource($readStream)) {
                            fclose($readStream);
                        }

                        continue;
                    }
                    stream_copy_to_stream($readStream, $writeStream);
                    fclose($writeStream);
                    if (is_resource($readStream)) {
                        fclose($readStream);
                    }
                    $localPath = $tempFile;
                }

                $extracted = $this->aiClient->extractFileText(
                    $localPath,
                    $originalName,
                    (string) ($att->title ?: $originalName)
                );

                $segments = is_array($extracted['segments'] ?? null) ? $extracted['segments'] : [];
                foreach ($segments as $seg) {
                    if (! is_array($seg)) {
                        continue;
                    }
                    $text = trim(strip_tags((string) ($seg['text'] ?? '')));
                    if ($text === '') {
                        continue;
                    }
                    $collected[] = [
                        'speaker' => mb_substr(trim(strip_tags((string) ($seg['speaker'] ?? $att->title ?? $defaultSpeaker))) ?: $defaultSpeaker, 0, 120),
                        'start_seconds' => $pseudoSeconds,
                        'timestamp_label' => $this->formatSecondsLabel($pseudoSeconds),
                        'text_ar' => $text,
                        'text_en' => $text,
                    ];
                    $pseudoSeconds += 60;
                }
            } catch (\Throwable $e) {
                Log::warning('Failed to extract text/OCR from lesson attachment', [
                    'lesson_uuid' => $lesson->uuid,
                    'attachment_id' => $att->id,
                    'error' => $e->getMessage(),
                ]);
                if ($attachments->count() === 1) {
                    throw new RuntimeException($e->getMessage() ?: __('messages.ai.analysis_error'), 0, $e);
                }
            } finally {
                if ($tempFile !== null && is_file($tempFile)) {
                    @unlink($tempFile);
                }
            }
        }

        if (empty($collected)) {
            return 0;
        }

        $this->transaction(function () use ($lesson, $teacher, $collected, $replaceExisting): void {
            if ($replaceExisting) {
                LessonTranscript::where('lesson_id', $lesson->id)->delete();
            }
            foreach ($collected as $idx => $row) {
                LessonTranscript::create([
                    'lesson_id' => $lesson->id,
                    'teacher_id' => $teacher->id,
                    'speaker' => $row['speaker'],
                    'start_seconds' => $row['start_seconds'],
                    'timestamp_label' => $row['timestamp_label'],
                    'text_ar' => $row['text_ar'],
                    'text_en' => $row['text_en'],
                    'display_order' => $idx + 1,
                ]);
            }
        });

        return count($collected);
    }

    protected function attachPendingAnalysisTasks(
        AiProcessingJob $sttJob,
        array $tasks,
        ?string $explanationLanguage = null
    ): void {
        $cleanTasks = $this->normalizeTasks($tasks);
        if (empty($cleanTasks)) {
            return;
        }

        $meta = is_array($sttJob->meta) ? $sttJob->meta : [];
        $existing = is_array($meta['pendingAnalysisTasks'] ?? null) ? $meta['pendingAnalysisTasks'] : [];
        $merged = array_values(array_unique(array_merge($existing, $cleanTasks)));
        $meta['pendingAnalysisTasks'] = $merged;
        if ($explanationLanguage !== null) {
            $meta['explanationLanguage'] = self::normalizeExplanationLanguage($explanationLanguage);
        }
        unset($meta['chainedAnalysisJobUuid']);
        $sttJob->update(['meta' => $meta]);
    }

    protected function maybeChainPendingAnalysis(AiProcessingJob $sttJob, Lesson $lesson, User $teacher): void
    {
        $meta = is_array($sttJob->meta) ? $sttJob->meta : [];
        $pending = is_array($meta['pendingAnalysisTasks'] ?? null) ? $this->normalizeTasks($meta['pendingAnalysisTasks']) : [];

        if (empty($pending) || ! empty($meta['chainedAnalysisJobUuid'])) {
            return;
        }

        $tasksToDispatch = $this->transaction(function () use ($sttJob): array {
            /** @var AiProcessingJob $locked */
            $locked = AiProcessingJob::where('id', $sttJob->id)->lockForUpdate()->firstOrFail();
            $lockedMeta = is_array($locked->meta) ? $locked->meta : [];
            $lockedPending = is_array($lockedMeta['pendingAnalysisTasks'] ?? null)
                ? $this->normalizeTasks($lockedMeta['pendingAnalysisTasks'])
                : [];

            if (empty($lockedPending) || ! empty($lockedMeta['chainedAnalysisJobUuid'])) {
                return [];
            }

            // Mark claimed before making outbound HTTP call so concurrent polls cannot double-dispatch
            $lockedMeta['chainedAnalysisJobUuid'] = 'dispatching';
            $locked->update(['meta' => $lockedMeta]);

            return $lockedPending;
        });

        if (empty($tasksToDispatch)) {
            return;
        }

        try {
            $lesson->load('transcriptSegments');
            if ($lesson->transcriptSegments->isEmpty()) {
                $updatedMeta = is_array($sttJob->fresh()->meta) ? $sttJob->fresh()->meta : [];
                $updatedMeta['pendingAnalysisTasks'] = [];
                $updatedMeta['chainedAnalysisJobUuid'] = 'skipped_empty_transcript';
                $sttJob->update(['meta' => $updatedMeta]);

                return;
            }

            $chainedMode = is_string($meta['explanationLanguage'] ?? null)
                ? $meta['explanationLanguage']
                : null;
            $analysisJob = $this->dispatchAnalysisJob($teacher, $lesson, $tasksToDispatch, true, $chainedMode, (int) $sttJob->id);

            $updatedMeta = is_array($sttJob->fresh()->meta) ? $sttJob->fresh()->meta : [];
            $updatedMeta['pendingAnalysisTasks'] = [];
            $updatedMeta['chainedAnalysisJobUuid'] = $analysisJob->uuid;
            $sttJob->update(['meta' => $updatedMeta]);
        } catch (\Throwable $e) {
            Log::warning('Failed to chain AI analysis after STT completion', [
                'lesson_uuid' => $lesson->uuid,
                'error' => $e->getMessage(),
            ]);

            AiProcessingJob::create([
                'user_id' => $teacher->id,
                'lesson_id' => $lesson->id,
                'task_type' => AiProcessingJob::TASK_LESSON_ANALYSIS,
                'status' => AiProcessingJob::STATUS_FAILED,
                'progress' => 0,
                'stage' => 'failed',
                'model_name' => (string) config('ai.llm.default_model', 'Qwen/Qwen2.5-3B-Instruct'),
                'error_message' => mb_substr($e->getMessage(), 0, 500),
                'meta' => ['tasks' => $tasksToDispatch],
                'started_at' => now(),
                'completed_at' => now(),
            ]);

            $updatedMeta = is_array($sttJob->fresh()->meta) ? $sttJob->fresh()->meta : [];
            $updatedMeta['pendingAnalysisTasks'] = [];
            $updatedMeta['chainedAnalysisJobUuid'] = 'failed';
            $sttJob->update(['meta' => $updatedMeta]);
        }
    }

    protected function syncAnalysisJobState(AiProcessingJob $job, Lesson $lesson, User $teacher): AiProcessingJob
    {
        if (! $job->remote_job_id || $job->isTerminal()) {
            return $job;
        }

        try {
            $remote = $this->aiClient->getAnalysisJob($job->remote_job_id);
        } catch (RuntimeException $e) {
            Log::warning('Transient AI analysis polling failure', [
                'job_uuid' => $job->uuid,
                'error' => $e->getMessage(),
            ]);

            return $job;
        }

        $remoteStatus = (string) ($remote['status'] ?? $job->status);
        $remoteStage = (string) ($remote['stage'] ?? $job->stage);
        $remoteProgress = (int) ($remote['progress'] ?? $job->progress);

        if ($remoteStatus === 'completed' && is_array($remote['result'] ?? null)) {
            $result = $remote['result'];

            $persisted = $this->transaction(function () use ($job, $lesson, $teacher, $result) {
                /** @var AiProcessingJob $locked */
                $locked = AiProcessingJob::where('id', $job->id)->lockForUpdate()->firstOrFail();
                if ($locked->status === AiProcessingJob::STATUS_COMPLETED) {
                    return $locked;
                }

                $meta = is_array($locked->meta) ? $locked->meta : [];
                $requestedTasks = is_array($meta['tasks'] ?? null) ? $meta['tasks'] : ['chapters', 'concept_graph'];

                // Persist LLM-proofread high-accuracy Arabic transcript segments when returned
                if (
                    in_array('polish_transcript', $requestedTasks, true)
                    && is_array($result['polished_segments'] ?? null)
                    && count($result['polished_segments']) > 0
                ) {
                    $defaultSpeaker = trim((string) ($teacher->name ?: 'المعلم'));
                    $cleanedPolished = [];
                    foreach ($result['polished_segments'] as $seg) {
                        if (! is_array($seg)) {
                            continue;
                        }
                        $text = trim(strip_tags((string) ($seg['text'] ?? '')));
                        if ($text === '') {
                            continue;
                        }
                        $startSecs = max(0, (int) ($seg['start_seconds'] ?? 0));
                        $cleanedPolished[] = [
                            'speaker' => mb_substr(trim(strip_tags((string) ($seg['speaker'] ?? $defaultSpeaker))) ?: $defaultSpeaker, 0, 120),
                            'start_seconds' => $startSecs,
                            'timestamp_label' => mb_substr(trim((string) ($seg['timestamp'] ?? $this->formatSecondsLabel($startSecs))), 0, 20),
                            'text_ar' => $text,
                            'text_en' => $text,
                        ];
                    }
                    if (! empty($cleanedPolished)) {
                        LessonTranscript::where('lesson_id', $lesson->id)->delete();
                        foreach ($cleanedPolished as $idx => $row) {
                            LessonTranscript::create([
                                'lesson_id' => $lesson->id,
                                'teacher_id' => $teacher->id,
                                'speaker' => $row['speaker'],
                                'start_seconds' => $row['start_seconds'],
                                'timestamp_label' => $row['timestamp_label'],
                                'text_ar' => $row['text_ar'],
                                'text_en' => $row['text_en'],
                                'display_order' => $idx + 1,
                            ]);
                        }
                    }
                }

                // Persist structured AI Tutor Lecture Explanation
                $hasSavedExplanation = false;
                if (in_array('explanation', $requestedTasks, true) && is_array($result['explanation'] ?? null)) {
                    $sanitizedExplanation = self::sanitizeExplanationPayload($result['explanation']);
                    if ($sanitizedExplanation !== null) {
                        $lesson->update(['ai_explanation' => $sanitizedExplanation]);
                        $hasSavedExplanation = true;
                    }
                }

                $savedChaptersCount = null;
                if (in_array('chapters', $requestedTasks, true) && is_array($result['chapters'] ?? null) && count($result['chapters']) > 0) {
                    LessonChapter::where('lesson_id', $lesson->id)->delete();
                    $saved = 0;
                    foreach ($result['chapters'] as $ch) {
                        if (! is_array($ch)) {
                            continue;
                        }
                        $titleAr = trim(strip_tags((string) ($ch['title_ar'] ?? $ch['titleAr'] ?? '')));
                        $titleEn = trim(strip_tags((string) ($ch['title_en'] ?? $ch['titleEn'] ?? $titleAr)));
                        if ($titleAr === '') {
                            continue;
                        }
                        $startSecs = max(0, (int) ($ch['start_seconds'] ?? $ch['startSeconds'] ?? 0));
                        $ts = trim((string) ($ch['timestamp'] ?? $this->formatSecondsLabel($startSecs)));

                        LessonChapter::create([
                            'lesson_id' => $lesson->id,
                            'teacher_id' => $teacher->id,
                            'title_ar' => mb_substr($titleAr, 0, 200),
                            'title_en' => mb_substr($titleEn ?: $titleAr, 0, 200),
                            'start_seconds' => $startSecs,
                            'timestamp_label' => mb_substr($ts, 0, 20),
                            'display_order' => $saved + 1,
                        ]);
                        $saved++;
                    }
                    $savedChaptersCount = $saved;
                }

                $savedConceptsCount = null;
                if (in_array('concept_graph', $requestedTasks, true) && is_array($result['concept_graph'] ?? null)) {
                    $nodeCounter = 0;
                    $sanitizedTree = $this->sanitizeGraphNode($result['concept_graph'], 1, $nodeCounter);
                    if ($sanitizedTree !== null) {
                        LessonConceptGraph::updateOrCreate(
                            ['lesson_id' => $lesson->id],
                            [
                                'teacher_id' => $teacher->id,
                                'tree_data' => $sanitizedTree,
                                'source' => 'ai',
                            ]
                        );
                        $savedConceptsCount = $nodeCounter;
                    }
                }

                $locked->update([
                    'status' => AiProcessingJob::STATUS_COMPLETED,
                    'progress' => 100,
                    'stage' => 'completed',
                    'model_name' => (string) ($result['model'] ?? $locked->model_name),
                    'detected_language' => isset($result['language'])
                        ? mb_substr((string) $result['language'], 0, 16)
                        : $locked->detected_language,
                    'error_message' => null,
                    'meta' => array_merge($meta, [
                        'device' => $result['device'] ?? null,
                        'quantization' => $result['quantization'] ?? null,
                        'processingSeconds' => $result['processing_seconds'] ?? null,
                        'chaptersCount' => $savedChaptersCount,
                        'conceptsCount' => $savedConceptsCount,
                        'hasExplanation' => $hasSavedExplanation,
                    ]),
                    'completed_at' => now(),
                ]);

                $this->logSecurityEvent(
                    'teacher.ai.analysis_completed',
                    [
                        'lesson_uuid' => $lesson->uuid,
                        'ai_job_uuid' => $locked->uuid,
                        'tasks' => $requestedTasks,
                        'chapters_count' => $savedChaptersCount,
                        'concepts_count' => $savedConceptsCount,
                        'processing_seconds' => $result['processing_seconds'] ?? null,
                    ],
                    'info',
                    $lesson
                );

                return $locked->fresh();
            });

            $this->aiClient->deleteAnalysisJob($job->remote_job_id);

            // Deduct text-based AI credits (0.13 credit per 100 words, min 0.13) unless bundled with STT audio job
            $persistedMeta = is_array($persisted->meta) ? $persisted->meta : [];
            if (empty($persistedMeta['bundledWithSttJobId'])) {
                $words = max(1, (int) ($persisted->word_count ?: AiCreditService::countWordsInSegments(
                    $lesson->transcriptSegments()->get(['text_ar', 'text_en'])->toArray()
                )));
                $creditsToCharge = AiCreditService::calculateTextCredits($words);
                $deduction = app(AiCreditService::class)->deductCredits(
                    $teacher,
                    $creditsToCharge,
                    'text_words',
                    (float) $words,
                    "تحليل نصي للحصة بالـ AI ({$words} كلمة): {$lesson->title_ar}",
                    "Lesson AI text analysis ({$words} words): {$lesson->title_en}",
                    'ai_processing_job',
                    (string) $persisted->uuid,
                    ['lessonUuid' => $lesson->uuid, 'wordCount' => $words]
                );
                $persisted->update(['credits_charged' => $deduction['charged'], 'word_count' => $words]);
            }

            // T10: Notify teacher that AI lesson analysis (chapters/mind map/explanation) completed
            app(TeacherNotificationService::class)->notify((int) $teacher->id, TeacherNotificationType::LESSON_AI_PROCESSED, [
                'title_ar' => 'اكتملت المعالجة الذكية للحصة ✨',
                'title_en' => 'Lesson AI Processing Completed ✨',
                'body_ar' => "أصبح الشرح الذكي والفصول وخريطة المفاهيم لحصة «{$lesson->title_ar}» جاهزة الآن في مساحة العمل.",
                'body_en' => "Smart explanation, chapters, and concept map for \"{$lesson->title_en}\" are ready in your workspace.",
                'action_url' => '/teacher/workspace',
                'metadata' => ['lessonUuid' => $lesson->uuid, 'aiJobUuid' => $persisted->uuid, 'status' => 'completed'],
                'dedupe_key' => "t10:ai-ok:{$persisted->id}",
            ]);

            return $persisted;
        }

        if ($remoteStatus === 'failed') {
            $errText = mb_substr(
                trim(strip_tags((string) ($remote['error'] ?? __('messages.ai.analysis_error')))),
                0,
                500
            );
            $job->update([
                'status' => AiProcessingJob::STATUS_FAILED,
                'stage' => 'failed',
                'error_message' => $errText,
                'completed_at' => now(),
            ]);

            $this->aiClient->deleteAnalysisJob($job->remote_job_id);

            // T10: Notify teacher if AI lesson analysis failed
            app(TeacherNotificationService::class)->notify((int) $teacher->id, TeacherNotificationType::LESSON_AI_PROCESSED, [
                'title_ar' => 'تعذّر إكمال المعالجة الذكية للحصة',
                'title_en' => 'Lesson AI Processing Failed',
                'body_ar' => "لم تكتمل المعالجة الذكية لحصة «{$lesson->title_ar}». يمكنك إعادة المحاولة من مساحة العمل.",
                'body_en' => "AI processing for \"{$lesson->title_en}\" could not be completed. You can retry from your workspace.",
                'action_url' => '/teacher/workspace',
                'metadata' => ['lessonUuid' => $lesson->uuid, 'aiJobUuid' => $job->uuid, 'status' => 'failed'],
                'dedupe_key' => "t10:ai-fail:{$job->id}",
            ]);

            return $job->fresh();
        }

        $job->update([
            'status' => in_array($remoteStatus, [AiProcessingJob::STATUS_QUEUED, AiProcessingJob::STATUS_PROCESSING], true)
                ? $remoteStatus
                : AiProcessingJob::STATUS_PROCESSING,
            'progress' => max($job->progress, min(98, $remoteProgress)),
            'stage' => mb_substr($remoteStage, 0, 50),
        ]);

        return $job->fresh();
    }

    /**
     * Compute clean unified progress & status across chained STT + Analysis jobs.
     *
     * @return array{status: string, progress: int, activePhase: string, stage: string, error: ?string}
     */
    protected function computeUnifiedSummary(?AiProcessingJob $sttJob, ?AiProcessingJob $analysisJob): array
    {
        $sttMeta = is_array($sttJob?->meta) ? $sttJob->meta : [];
        $hasPendingChain = ! empty($sttMeta['pendingAnalysisTasks']) && empty($sttMeta['chainedAnalysisJobUuid']);
        $isChainedPipeline = $hasPendingChain
            || ($sttJob && $analysisJob && $analysisJob->created_at?->gte($sttJob->created_at));

        if ($sttJob && $sttJob->isActive()) {
            $pct = $hasPendingChain
                ? max(5, min(58, (int) round($sttJob->progress * 0.58)))
                : max(5, min(99, (int) $sttJob->progress));

            return [
                'status' => $sttJob->status,
                'progress' => $pct,
                'activePhase' => 'stt',
                'stage' => (string) ($sttJob->stage ?: 'transcribing'),
                'error' => null,
            ];
        }

        if ($analysisJob && $analysisJob->isActive()) {
            $pct = $isChainedPipeline
                ? max(60, min(99, 58 + (int) round($analysisJob->progress * 0.41)))
                : max(5, min(99, (int) $analysisJob->progress));

            return [
                'status' => $analysisJob->status,
                'progress' => $pct,
                'activePhase' => 'analysis',
                'stage' => (string) ($analysisJob->stage ?: 'generating_concept_graph'),
                'error' => null,
            ];
        }

        // Check failures (prefer whichever ran most recently)
        $latestJob = null;
        if ($sttJob && $analysisJob) {
            $latestJob = $analysisJob->id >= $sttJob->id ? $analysisJob : $sttJob;
        } else {
            $latestJob = $analysisJob ?? $sttJob;
        }

        if ($latestJob && $latestJob->status === AiProcessingJob::STATUS_FAILED) {
            return [
                'status' => AiProcessingJob::STATUS_FAILED,
                'progress' => (int) $latestJob->progress,
                'activePhase' => 'failed',
                'stage' => 'failed',
                'error' => $latestJob->error_message,
            ];
        }

        if ($latestJob && $latestJob->status === AiProcessingJob::STATUS_COMPLETED) {
            return [
                'status' => AiProcessingJob::STATUS_COMPLETED,
                'progress' => 100,
                'activePhase' => 'completed',
                'stage' => 'completed',
                'error' => null,
            ];
        }

        return [
            'status' => 'idle',
            'progress' => 0,
            'activePhase' => 'idle',
            'stage' => 'idle',
            'error' => null,
        ];
    }

    /**
     * @param  list<string>  $tasks
     * @return list<string>
     */
    protected function normalizeTasks(array $tasks): array
    {
        $mapped = [];
        foreach ($tasks as $t) {
            $val = strtolower(trim((string) $t));
            if ($val === 'chapterindexing' || $val === 'topics') {
                $val = 'chapters';
            } elseif ($val === 'conceptgraph' || $val === 'mindmap' || $val === 'graph') {
                $val = 'concept_graph';
            } elseif ($val === 'explain' || $val === 'tutor') {
                $val = 'explanation';
            } elseif ($val === 'polish' || $val === 'proofread') {
                $val = 'polish_transcript';
            }
            if (in_array($val, self::ALLOWED_ANALYSIS_TASKS, true)) {
                $mapped[] = $val;
            }
        }

        return array_values(array_unique($mapped));
    }

    /**
     * Sanitize structured AI Tutor Lecture Explanation before database persistence (XSS-safe).
     *
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>|null
     */
    public static function sanitizeExplanationPayload(array $raw): ?array
    {
        $languageMode = self::normalizeExplanationLanguage(
            (string) ($raw['languageMode'] ?? $raw['language_mode'] ?? 'mix')
        );

        $rawOverviewAr = mb_substr(trim(strip_tags((string) ($raw['overviewAr'] ?? $raw['overview_ar'] ?? ''))), 0, 1000);
        $rawOverviewEn = mb_substr(trim(strip_tags((string) ($raw['overviewEn'] ?? $raw['overview_en'] ?? ''))), 0, 1000);
        $overviewAr = $languageMode === 'en'
            ? ($rawOverviewEn ?: $rawOverviewAr)
            : ($rawOverviewAr ?: $rawOverviewEn);
        $overviewEn = $languageMode === 'ar'
            ? $overviewAr
            : ($rawOverviewEn ?: $overviewAr);

        $sections = [];
        foreach ((array) ($raw['sections'] ?? []) as $idx => $sec) {
            if (! is_array($sec)) {
                continue;
            }
            $rawTitleAr = mb_substr(trim(strip_tags((string) ($sec['titleAr'] ?? $sec['title_ar'] ?? ''))), 0, 180);
            $rawTitleEn = mb_substr(trim(strip_tags((string) ($sec['titleEn'] ?? $sec['title_en'] ?? ''))), 0, 180);
            $rawExpAr = mb_substr(trim(strip_tags((string) ($sec['explanationAr'] ?? $sec['explanation_ar'] ?? ''))), 0, 1800);
            $rawExpEn = mb_substr(trim(strip_tags((string) ($sec['explanationEn'] ?? $sec['explanation_en'] ?? ''))), 0, 1800);

            $titleAr = $languageMode === 'en' ? ($rawTitleEn ?: $rawTitleAr) : ($rawTitleAr ?: $rawTitleEn);
            $expAr = $languageMode === 'en' ? ($rawExpEn ?: $rawExpAr) : ($rawExpAr ?: $rawExpEn);
            if ($titleAr === '' && $expAr === '') {
                continue;
            }
            $titleEn = $languageMode === 'ar' ? $titleAr : ($rawTitleEn ?: $titleAr);
            $expEn = $languageMode === 'ar' ? $expAr : ($rawExpEn ?: $expAr);
            $startSecs = max(0, (int) ($sec['startSeconds'] ?? $sec['start_seconds'] ?? 0));
            $ts = mb_substr(trim(strip_tags((string) ($sec['timestamp'] ?? sprintf('%02d:%02d', intdiv($startSecs, 60), $startSecs % 60)))), 0, 20);

            $rawKpAr = array_values(array_filter(array_map(
                fn ($p) => mb_substr(trim(strip_tags((string) $p)), 0, 260),
                array_slice((array) ($sec['keyPointsAr'] ?? $sec['key_points_ar'] ?? []), 0, 6)
            )));
            $rawKpEn = array_values(array_filter(array_map(
                fn ($p) => mb_substr(trim(strip_tags((string) $p)), 0, 260),
                array_slice((array) ($sec['keyPointsEn'] ?? $sec['key_points_en'] ?? []), 0, 6)
            )));
            $kpAr = $languageMode === 'en' ? ($rawKpEn ?: $rawKpAr) : ($rawKpAr ?: $rawKpEn);
            $kpEn = $languageMode === 'ar' ? $kpAr : ($rawKpEn ?: $kpAr);

            $rawExAr = mb_substr(trim(strip_tags((string) ($sec['exampleOrAnalogyAr'] ?? ''))), 0, 650);
            $rawExEn = mb_substr(trim(strip_tags((string) ($sec['exampleOrAnalogyEn'] ?? ''))), 0, 650);
            $exAr = $languageMode === 'en' ? ($rawExEn ?: $rawExAr) : ($rawExAr ?: $rawExEn);
            $exEn = $languageMode === 'ar' ? $exAr : ($rawExEn ?: $exAr);

            $sections[] = [
                'id' => mb_substr(trim(strip_tags((string) ($sec['id'] ?? 'exp-sec-'.($idx + 1)))), 0, 40),
                'titleAr' => $titleAr ?: ($languageMode === 'en' ? 'Section '.($idx + 1) : 'محور الشرح '.($idx + 1)),
                'titleEn' => $titleEn ?: ($titleAr ?: 'Section '.($idx + 1)),
                'startSeconds' => $startSecs,
                'timestamp' => $ts,
                'explanationAr' => $expAr ?: $titleAr,
                'explanationEn' => $expEn ?: ($expAr ?: $titleAr),
                'keyPointsAr' => $kpAr,
                'keyPointsEn' => $kpEn,
                'exampleOrAnalogyAr' => $exAr !== '' ? $exAr : null,
                'exampleOrAnalogyEn' => $exEn !== '' ? $exEn : null,
            ];
            if (count($sections) >= 10) {
                break;
            }
        }

        $keyTerms = [];
        foreach (array_slice((array) ($raw['keyTerms'] ?? $raw['key_terms'] ?? []), 0, 12) as $t) {
            if (! is_array($t)) {
                continue;
            }
            $rawTermAr = mb_substr(trim(strip_tags((string) ($t['termAr'] ?? $t['term_ar'] ?? ''))), 0, 140);
            $rawTermEn = mb_substr(trim(strip_tags((string) ($t['termEn'] ?? $t['term_en'] ?? ''))), 0, 140);
            $rawMeaningAr = mb_substr(trim(strip_tags((string) ($t['meaningAr'] ?? $t['meaning_ar'] ?? ''))), 0, 450);
            $rawMeaningEn = mb_substr(trim(strip_tags((string) ($t['meaningEn'] ?? $t['meaning_en'] ?? ''))), 0, 450);

            $termAr = $languageMode === 'en' ? ($rawTermEn ?: $rawTermAr) : ($rawTermAr ?: $rawTermEn);
            $meaningAr = $languageMode === 'en' ? ($rawMeaningEn ?: $rawMeaningAr) : ($rawMeaningAr ?: $rawMeaningEn);
            if ($termAr === '' || $meaningAr === '') {
                continue;
            }
            $termEn = $languageMode === 'ar'
                ? null
                : ($rawTermEn !== '' ? $rawTermEn : ($languageMode === 'en' ? $termAr : null));
            $meaningEn = $languageMode === 'ar' ? $meaningAr : ($rawMeaningEn ?: $meaningAr);
            $keyTerms[] = [
                'termAr' => $termAr,
                'termEn' => $termEn,
                'meaningAr' => $meaningAr,
                'meaningEn' => $meaningEn !== '' ? $meaningEn : null,
            ];
        }

        $rawTipsAr = array_values(array_filter(array_map(
            fn ($p) => mb_substr(trim(strip_tags((string) $p)), 0, 300),
            array_slice((array) ($raw['examTipsAr'] ?? $raw['exam_tips_ar'] ?? []), 0, 6)
        )));
        $rawTipsEn = array_values(array_filter(array_map(
            fn ($p) => mb_substr(trim(strip_tags((string) $p)), 0, 300),
            array_slice((array) ($raw['examTipsEn'] ?? $raw['exam_tips_en'] ?? []), 0, 6)
        )));
        $tipsAr = $languageMode === 'en' ? ($rawTipsEn ?: $rawTipsAr) : ($rawTipsAr ?: $rawTipsEn);
        $tipsEn = $languageMode === 'ar' ? $tipsAr : ($rawTipsEn ?: $tipsAr);

        $rawTakeawayAr = mb_substr(trim(strip_tags((string) ($raw['takeawaySummaryAr'] ?? $raw['takeaway_summary_ar'] ?? ''))), 0, 700);
        $rawTakeawayEn = mb_substr(trim(strip_tags((string) ($raw['takeawaySummaryEn'] ?? $raw['takeaway_summary_en'] ?? ''))), 0, 700);
        $takeawayAr = $languageMode === 'en'
            ? ($rawTakeawayEn ?: $rawTakeawayAr ?: $overviewEn)
            : ($rawTakeawayAr ?: $rawTakeawayEn ?: $overviewAr);
        $takeawayEn = $languageMode === 'ar'
            ? $takeawayAr
            : ($rawTakeawayEn ?: $takeawayAr);

        if ($overviewAr === '' && empty($sections)) {
            return null;
        }

        return [
            'languageMode' => $languageMode,
            'overviewAr' => $overviewAr,
            'overviewEn' => $overviewEn ?: $overviewAr,
            'sections' => $sections,
            'keyTerms' => $keyTerms,
            'examTipsAr' => $tipsAr,
            'examTipsEn' => $tipsEn,
            'takeawaySummaryAr' => $takeawayAr,
            'takeawaySummaryEn' => $takeawayEn,
        ];
    }

    protected function sanitizeGraphNode(array $node, int $depth, int &$nodeCounter): ?array
    {
        if ($depth > self::MAX_GRAPH_DEPTH || $nodeCounter >= self::MAX_GRAPH_NODES) {
            return null;
        }

        $nodeCounter++;
        $labelAr = trim(strip_tags((string) ($node['labelAr'] ?? $node['label_ar'] ?? $node['label'] ?? 'مفهوم علمي')));
        $labelEn = trim(strip_tags((string) ($node['labelEn'] ?? $node['label_en'] ?? $node['label'] ?? $labelAr)));
        $summaryAr = isset($node['summaryAr']) || isset($node['summary_ar'])
            ? trim(strip_tags((string) ($node['summaryAr'] ?? $node['summary_ar'])))
            : null;
        $startSecs = max(0, (int) ($node['startSeconds'] ?? $node['start_seconds'] ?? 0));
        $timestamp = trim(strip_tags((string) ($node['timestamp'] ?? $this->formatSecondsLabel($startSecs))));

        $children = [];
        if (! empty($node['children']) && is_array($node['children'])) {
            foreach ($node['children'] as $child) {
                if (is_array($child)) {
                    $built = $this->sanitizeGraphNode($child, $depth + 1, $nodeCounter);
                    if ($built !== null) {
                        $children[] = $built;
                    }
                }
            }
        }

        return array_filter([
            'id' => isset($node['id']) ? trim(strip_tags((string) $node['id'])) : ($depth === 1 ? 'root-1' : 'node-'.$nodeCounter),
            'label' => $labelAr,
            'labelAr' => $labelAr,
            'labelEn' => $labelEn ?: $labelAr,
            'summaryAr' => $summaryAr !== '' ? $summaryAr : null,
            'startSeconds' => $startSecs,
            'timestamp' => $timestamp,
            'children' => $children,
        ], fn ($v) => $v !== null);
    }

    protected function countConceptNodes(?array $tree): int
    {
        if (! is_array($tree)) {
            return 0;
        }
        $count = 1;
        if (! empty($tree['children']) && is_array($tree['children'])) {
            foreach ($tree['children'] as $child) {
                if (is_array($child)) {
                    $count += $this->countConceptNodes($child);
                }
            }
        }

        return $count;
    }

    protected function formatSecondsLabel(int $seconds): string
    {
        $safe = max(0, $seconds);
        $h = intdiv($safe, 3600);
        $m = intdiv($safe % 3600, 60);
        $s = $safe % 60;

        return $h > 0
            ? sprintf('%02d:%02d:%02d', $h, $m, $s)
            : sprintf('%02d:%02d', $m, $s);
    }
}
