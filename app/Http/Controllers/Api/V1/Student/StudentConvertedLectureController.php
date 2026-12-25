<?php

namespace App\Http\Controllers\Api\V1\Student;

use App\Http\Controllers\Api\BaseApiController;
use App\Models\StudentConvertedLecture;
use App\Services\V1\Student\StudentConvertedLectureService;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class StudentConvertedLectureController extends BaseApiController
{
    public function __construct(
        protected StudentConvertedLectureService $service
    ) {}

    /** GET /api/v1/student/ai-courses */
    public function listCourses(): JsonResponse
    {
        return $this->successResponse($this->service->listCourses($this->authenticatedUser()));
    }

    /** POST /api/v1/student/ai-courses */
    public function storeCourse(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title_ar' => ['required', 'string', 'max:160'],
            'subject_ar' => ['nullable', 'string', 'max:120'],
            'description_ar' => ['nullable', 'string', 'max:500'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);

        return $this->createdResponse(
            $this->service->createCourse($this->authenticatedUser(), $validated),
            'تم إنشاء المقرر بنجاح.'
        );
    }

    /** PUT /api/v1/student/ai-courses/{uuid} */
    public function updateCourse(Request $request, string $uuid): JsonResponse
    {
        $validated = $request->validate([
            'title_ar' => ['sometimes', 'required', 'string', 'max:160'],
            'subject_ar' => ['nullable', 'string', 'max:120'],
            'description_ar' => ['nullable', 'string', 'max:500'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);

        return $this->successResponse(
            $this->service->updateCourse($this->authenticatedUser(), $uuid, $validated),
            'تم تحديث بيانات المقرر بنجاح.'
        );
    }

    /** DELETE /api/v1/student/ai-courses/{uuid} */
    public function destroyCourse(string $uuid): JsonResponse
    {
        $this->service->deleteCourse($this->authenticatedUser(), $uuid);

        return $this->successResponse(null, 'تم حذف المقرر بنجاح مع الإبقاء على محاضراتك.');
    }

    /** PATCH /api/v1/student/converted-lectures/{uuid}/course */
    public function assignCourse(Request $request, string $uuid): JsonResponse
    {
        $validated = $request->validate([
            'ai_course_uuid' => ['nullable', 'uuid'],
        ]);

        return $this->successResponse(
            $this->service->assignCourse(
                $this->authenticatedUser(),
                $uuid,
                $validated['ai_course_uuid'] ?? null
            ),
            'تم نقل المحاضرة إلى المقرر بنجاح.'
        );
    }

    /** GET /api/v1/student/converted-lectures */
    public function index(Request $request): JsonResponse
    {
        $courseUuid = $request->query('ai_course_uuid');

        return $this->successResponse(
            $this->service->list(
                $this->authenticatedUser(),
                is_string($courseUuid) ? $courseUuid : null
            )
        );
    }

    /** GET /api/v1/student/converted-lectures/{uuid} */
    public function show(string $uuid): JsonResponse
    {
        return $this->successResponse($this->service->show($this->authenticatedUser(), $uuid));
    }

    /** GET /api/v1/student/converted-lectures/{uuid}/status */
    public function status(string $uuid): JsonResponse
    {
        return $this->successResponse($this->service->getStatus($this->authenticatedUser(), $uuid));
    }

    /** POST /api/v1/student/converted-lectures */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title_ar' => ['nullable', 'string', 'max:255'],
            'subject_ar' => ['nullable', 'string', 'max:120'],
            'grade_ar' => ['nullable', 'string', 'max:120'],
            'lesson_uuid' => ['nullable', 'uuid'],
            'ai_course_uuid' => ['required', 'uuid'],
            'embed_url' => ['nullable', 'url:https', 'max:500'],
            'language' => ['nullable', 'string', 'max:16', 'regex:/^(auto|mix|mixed|bilingual|[a-zA-Z]{2,3})$/'],
            'explanation_language' => ['nullable', 'string', 'in:ar,mix,en,auto'],
            'language_mode' => ['nullable', 'string', 'in:ar,mix,en'],
            'outputs' => ['nullable', 'array', 'max:4'],
            'outputs.*' => ['string', 'in:graph,transcript,topics,quiz'],
            'file_name' => ['nullable', 'string', 'max:255'],
            'file_size' => ['nullable', 'string', 'max:60'],
            'file' => ['nullable', 'file', 'max:204800'],
            'files' => ['nullable', 'array', 'max:10'],
            'files.*' => ['file', 'max:204800'],
        ], [
            'ai_course_uuid.required' => 'يرجى اختيار مقرر أو إنشاء مقرر جديد أولاً قبل تحويل المحاضرة.',
            'ai_course_uuid.uuid' => 'المقرر المختار غير صالح.',
        ]);

        $extraFiles = $request->file('files', []);
        if (! is_array($extraFiles)) {
            $extraFiles = $extraFiles ? [$extraFiles] : [];
        }

        $lecture = $this->service->create(
            $this->authenticatedUser(),
            $validated,
            $request->file('file'),
            $extraFiles
        );

        return $this->createdResponse($lecture, 'تم حفظ المحاضرة في أرشيفك بنجاح.');
    }

    /** POST /api/v1/student/converted-lectures/{uuid}/attachments */
    public function addAttachments(Request $request, string $uuid): JsonResponse
    {
        $validated = $request->validate([
            'files' => ['required', 'array', 'min:1', 'max:10'],
            'files.*' => ['file', 'max:204800'],
            'reanalyze' => ['nullable', 'boolean'],
        ]);

        $files = $request->file('files', []);
        if (! is_array($files)) {
            $files = $files ? [$files] : [];
        }

        try {
            $lecture = $this->service->addAttachments(
                $this->authenticatedUser(),
                $uuid,
                $files,
                (bool) ($validated['reanalyze'] ?? false)
            );
        } catch (HttpResponseException $e) {
            throw $e;
        } catch (RuntimeException $e) {
            return $this->errorResponse(
                $e->getMessage() ?: __('messages.ai.service_unavailable'),
                Response::HTTP_SERVICE_UNAVAILABLE
            );
        }

        return $this->successResponse($lecture, 'تمت إضافة المرفقات والصور للمحاضرة بنجاح.');
    }

    /** DELETE /api/v1/student/converted-lectures/{uuid}/attachments/{attachmentId} */
    public function destroyAttachment(string $uuid, string $attachmentId): JsonResponse
    {
        $lecture = $this->service->deleteAttachment($this->authenticatedUser(), $uuid, $attachmentId);

        return $this->successResponse($lecture, 'تم حذف المرفق من المحاضرة.');
    }

    /** POST /api/v1/student/converted-lectures/{uuid}/retry */
    public function retry(string $uuid): JsonResponse
    {
        try {
            $lecture = $this->service->retry($this->authenticatedUser(), $uuid);
        } catch (HttpResponseException $e) {
            throw $e;
        } catch (RuntimeException $e) {
            return $this->errorResponse(
                $e->getMessage() ?: __('messages.ai.service_unavailable'),
                Response::HTTP_SERVICE_UNAVAILABLE
            );
        }

        return $this->successResponse(
            $lecture,
            __('messages.ai.converted_lecture_retry_started'),
            Response::HTTP_ACCEPTED
        );
    }

    /** POST /api/v1/student/converted-lectures/{uuid}/quiz */
    public function generateQuiz(Request $request, string $uuid): JsonResponse
    {
        $validated = $request->validate([
            'quiz_count' => ['nullable', 'integer', 'min:2', 'max:10'],
            'language_mode' => ['nullable', 'string', 'in:ar,mix,en'],
            'explanation_language' => ['nullable', 'string', 'in:ar,mix,en,auto'],
        ]);

        $languageMode = $validated['language_mode'] ?? $validated['explanation_language'] ?? null;

        try {
            $lecture = $this->service->generateQuiz(
                $this->authenticatedUser(),
                $uuid,
                (int) ($validated['quiz_count'] ?? 5),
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
            $lecture,
            __('messages.ai.quiz_generation_started'),
            Response::HTTP_ACCEPTED
        );
    }

    /** POST /api/v1/student/converted-lectures/{uuid}/explain */
    public function generateExplanation(Request $request, string $uuid): JsonResponse
    {
        $validated = $request->validate([
            'polish_transcript' => ['nullable', 'boolean'],
            'language_mode' => ['nullable', 'string', 'in:ar,mix,en'],
            'explanation_language' => ['nullable', 'string', 'in:ar,mix,en,auto'],
        ]);

        $languageMode = $validated['language_mode'] ?? $validated['explanation_language'] ?? null;

        try {
            $lecture = $this->service->generateExplanation(
                $this->authenticatedUser(),
                $uuid,
                (bool) ($validated['polish_transcript'] ?? true),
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
            $lecture,
            __('messages.ai.pipeline_started'),
            Response::HTTP_ACCEPTED
        );
    }

    /** DELETE /api/v1/student/converted-lectures/{uuid} */
    public function destroy(string $uuid): JsonResponse
    {
        $this->service->delete($this->authenticatedUser(), $uuid);

        return $this->successResponse(null, 'تم حذف المحاضرة من أرشيفك.');
    }

    /**
     * GET /api/v1/media/student-converted-lectures/{uuid}/media/stream (signed URL)
     */
    public function streamMedia(Request $request, string $uuid): Response
    {
        if (! $request->hasValidSignature()) {
            return $this->forbiddenResponse(__('messages.invalid_signed_url'));
        }

        $lecture = StudentConvertedLecture::where('uuid', $uuid)->firstOrFail();
        $disk = $lecture->media_disk ?: 'local';

        if (! $lecture->media_path || ! Storage::disk($disk)->exists($lecture->media_path)) {
            return $this->notFoundResponse(__('messages.not_found'));
        }

        return $this->streamStoredFile(
            $disk,
            $lecture->media_path,
            $lecture->media_mime_type ?: 'audio/webm',
            $lecture->file_name ?: 'lecture-media',
            $request->boolean('download') ? 'attachment' : 'inline'
        );
    }

    /**
     * GET /api/v1/media/student-converted-lectures/{uuid}/attachments/{attachmentId}/stream (signed URL)
     */
    public function streamAttachment(Request $request, string $uuid, string $attachmentId): Response
    {
        if (! $request->hasValidSignature()) {
            return $this->forbiddenResponse(__('messages.invalid_signed_url'));
        }

        $lecture = StudentConvertedLecture::where('uuid', $uuid)->firstOrFail();
        $attachments = is_array($lecture->attachments) ? $lecture->attachments : [];
        $target = null;

        foreach ($attachments as $att) {
            if (is_array($att) && ($att['id'] ?? null) === $attachmentId) {
                $target = $att;
                break;
            }
        }

        if (! $target || empty($target['path'])) {
            return $this->notFoundResponse(__('messages.not_found'));
        }

        $disk = (string) ($target['disk'] ?? 'local');
        $path = (string) $target['path'];

        if (! Storage::disk($disk)->exists($path)) {
            return $this->notFoundResponse(__('messages.not_found'));
        }

        $rawMime = strtolower(trim((string) ($target['mimeType'] ?? 'application/octet-stream')));
        $safeInlineMimes = [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'image/webp',
            'image/gif',
            'image/bmp',
        ];
        $isSafeInline = in_array($rawMime, $safeInlineMimes, true)
            || str_starts_with($rawMime, 'audio/')
            || str_starts_with($rawMime, 'video/');

        // Never serve HTML/SVG/active text inline
        $effectiveMime = str_starts_with($rawMime, 'text/')
            ? 'text/plain; charset=UTF-8'
            : (in_array($rawMime, ['image/svg+xml', 'application/xhtml+xml'], true) ? 'application/octet-stream' : $rawMime);

        $dispositionType = ($request->boolean('download') || ! $isSafeInline) ? 'attachment' : 'inline';

        return $this->streamStoredFile(
            $disk,
            $path,
            $effectiveMime,
            (string) ($target['name'] ?? 'attachment'),
            $dispositionType
        );
    }

    private function streamStoredFile(
        string $disk,
        string $path,
        string $mimeType,
        string $fileName,
        string $dispositionType
    ): Response {
        $cleanName = str_replace(["\r", "\n", '"', '\\'], '', trim($fileName)) ?: 'file';
        $asciiFallback = preg_replace('/[^\x20-\x7E]/', '_', $cleanName) ?: 'file';
        $disposition = sprintf('%s; filename="%s"; filename*=UTF-8\'\'%s', $dispositionType, $asciiFallback, rawurlencode($cleanName));

        $headers = [
            'Content-Type' => $mimeType,
            'Content-Disposition' => $disposition,
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Content-Security-Policy' => "sandbox; default-src 'none';",
            'Cache-Control' => 'private, max-age=3600',
        ];

        if ($disk === 'local' || $disk === 'public') {
            return response()->file(Storage::disk($disk)->path($path), $headers);
        }

        if (method_exists(Storage::disk($disk), 'temporaryUrl')) {
            return redirect()->away(Storage::disk($disk)->temporaryUrl($path, now()->addMinutes(60)));
        }

        $stream = Storage::disk($disk)->readStream($path);
        if (is_resource($stream)) {
            return response()->stream(function () use ($stream) {
                try {
                    fpassthru($stream);
                } finally {
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                }
            }, 200, array_merge($headers, ['Accept-Ranges' => 'bytes']));
        }

        return response(
            Storage::disk($disk)->get($path),
            200,
            array_merge($headers, ['Accept-Ranges' => 'bytes'])
        );
    }
}
