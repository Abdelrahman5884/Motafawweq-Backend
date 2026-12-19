<?php

namespace App\Services\V1\Student;

use App\Enums\EnrollmentStatus;
use App\Enums\HomeworkSubmissionStatus;
use App\Enums\HomeworkType;
use App\Enums\TeacherNotificationType;
use App\Models\GroupEnrollment;
use App\Models\Homework;
use App\Models\HomeworkSubmission;
use App\Models\StudentXpLedger;
use App\Models\User;
use App\Services\BaseService;
use App\Services\V1\Storage\HomeworkAttachmentStorage;
use App\Services\V1\Teacher\TeacherNotificationService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StudentHomeworkService extends BaseService
{
    public function __construct(
        protected StudentAccessService $accessService,
        protected HomeworkAttachmentStorage $attachmentStorage
    ) {}

    /**
     * List all accessible homeworks for the authenticated student with complete assignment and submission details.
     */
    public function listHomeworks(User $student): array
    {
        $entitlements = $this->accessService->getEntitlements($student);

        if (empty($entitlements['teacher_ids']) && empty($entitlements['course_ids']) && empty($entitlements['group_ids'])) {
            return [];
        }

        $homeworks = Homework::query()
            ->where(function ($q) use ($entitlements) {
                if (! empty($entitlements['group_ids'])) {
                    $q->whereIn('study_group_id', $entitlements['group_ids']);
                }
                if (! empty($entitlements['teacher_ids']) || ! empty($entitlements['course_ids'])) {
                    $q->orWhere(function ($nonGroup) use ($entitlements) {
                        $nonGroup->whereNull('study_group_id')
                            ->where(function ($sub) use ($entitlements) {
                                if (! empty($entitlements['teacher_ids'])) {
                                    $sub->whereIn('teacher_id', $entitlements['teacher_ids']);
                                }
                                if (! empty($entitlements['course_ids'])) {
                                    $sub->orWhereIn('course_id', $entitlements['course_ids']);
                                }
                            });
                    });
                }
            })
            ->with(['teacher:id,name', 'studyGroup:id,uuid,name_ar,center_id,center_name'])
            ->latest()
            ->get();

        if ($homeworks->isEmpty()) {
            return [];
        }

        $submissionsByHw = HomeworkSubmission::query()
            ->where('student_id', $student->id)
            ->whereIn('homework_id', $homeworks->pluck('id'))
            ->get()
            ->keyBy('homework_id');

        $now = Carbon::now();
        $signedExpiry = $now->copy()->addHours(2);

        return $homeworks->map(function (Homework $hw) use ($submissionsByHw, $signedExpiry) {
            /** @var HomeworkSubmission|null $sub */
            $sub = $submissionsByHw->get($hw->id);
            $status = $sub?->status instanceof HomeworkSubmissionStatus
                ? $sub->status->value
                : ($sub?->status ?? 'not_submitted');

            $type = $hw->type instanceof HomeworkType
                ? $hw->type->value
                : (string) ($hw->type ?? ($hw->attachment_path ? 'file' : 'text'));

            $hwDisk = $hw->attachment_disk ?: 'local';
            $hasTeacherAttachment = ! empty($hw->attachment_path)
                && ($hwDisk !== 'local' || Storage::disk('local')->exists($hw->attachment_path));
            $attachmentUrl = null;
            $attachmentDownloadUrl = null;
            $attachmentSizeBytes = $hw->attachment_size_bytes ? (int) $hw->attachment_size_bytes : null;
            if ($hasTeacherAttachment) {
                if ($attachmentSizeBytes === null && $hwDisk === 'local') {
                    $attachmentSizeBytes = (int) Storage::disk('local')->size($hw->attachment_path);
                }
                $attachmentUrl = URL::temporarySignedRoute(
                    'api.v1.student.homeworks.attachment.stream',
                    $signedExpiry,
                    ['uuid' => $hw->uuid]
                );
                $attachmentDownloadUrl = URL::temporarySignedRoute(
                    'api.v1.student.homeworks.attachment.stream',
                    $signedExpiry,
                    ['uuid' => $hw->uuid, 'download' => 1]
                );
            }

            $subDisk = $sub?->attachment_disk ?: 'local';
            $hasSubmissionAttachment = ! empty($sub?->attachment_path)
                && ($subDisk !== 'local' || Storage::disk('local')->exists($sub->attachment_path));
            $submittedAttachmentUrl = null;
            $submittedAttachmentDownloadUrl = null;
            if ($hasSubmissionAttachment) {
                $submittedAttachmentUrl = URL::temporarySignedRoute(
                    'api.v1.student.homeworks.submission.attachment.stream',
                    $signedExpiry,
                    ['submissionUuid' => $sub->uuid]
                );
                $submittedAttachmentDownloadUrl = URL::temporarySignedRoute(
                    'api.v1.student.homeworks.submission.attachment.stream',
                    $signedExpiry,
                    ['submissionUuid' => $sub->uuid, 'download' => 1]
                );
            }

            $deadline = $this->resolveHomeworkDeadline($hw);
            $isOverdue = $deadline !== null
                && in_array($status, ['not_submitted', HomeworkSubmissionStatus::REJECTED->value], true)
                && $deadline->isPast();
            $isLateSubmission = $deadline !== null
                && $sub?->submitted_at !== null
                && $sub->submitted_at->greaterThan($deadline);

            $showFeedback = in_array($status, [
                HomeworkSubmissionStatus::GRADED->value,
                HomeworkSubmissionStatus::REJECTED->value,
            ], true);

            return [
                'id' => $hw->uuid,
                'uuid' => $hw->uuid,
                'titleAr' => $hw->title_ar,
                'courseTitleAr' => $hw->course_title_ar,
                'lessonTitleAr' => $hw->lesson_title_ar,
                'teacherName' => $hw->teacher?->name,
                'type' => $type,
                'fileType' => $hw->file_type,
                'textContent' => $hw->text_content,
                'attachmentName' => $hasTeacherAttachment ? $hw->attachment_name : null,
                'attachmentSizeBytes' => $attachmentSizeBytes,
                'attachmentUrl' => $attachmentUrl,
                'attachmentDownloadUrl' => $attachmentDownloadUrl,
                'maxGrade' => (int) $hw->max_grade,
                'dueDate' => $hw->due_date?->format('Y-m-d'),
                'dueTime' => $hw->due_time,
                'isOverdue' => $isOverdue,
                'isLateSubmission' => $isLateSubmission,
                'submissionStatus' => $status,
                'submissionId' => $sub?->uuid,
                'submissionType' => $sub?->submission_type,
                'solutionText' => $sub?->solution_text,
                'submittedAttachmentName' => $hasSubmissionAttachment ? $sub->attachment_name : null,
                'submittedAttachmentUrl' => $submittedAttachmentUrl,
                'submittedAttachmentDownloadUrl' => $submittedAttachmentDownloadUrl,
                'score' => $status === HomeworkSubmissionStatus::GRADED->value && $sub?->score !== null
                    ? (float) $sub->score
                    : null,
                'feedbackAr' => $showFeedback ? $sub?->feedback_ar : null,
                'submittedAt' => $sub?->submitted_at?->toIso8601String(),
                'gradedAt' => $sub?->graded_at?->toIso8601String(),
            ];
        })->values()->all();
    }

    /**
     * Retrieve an accessible homework by UUID and enforce student entitlement.
     */
    public function getAccessibleHomework(User $student, string $homeworkUuid): Homework
    {
        /** @var Homework|null $homework */
        $homework = Homework::where('uuid', $homeworkUuid)->first();
        if (! $homework) {
            throw (new ModelNotFoundException)->setModel(Homework::class, [$homeworkUuid]);
        }

        $this->accessService->assertCanAccessHomework($student, $homework);

        return $homework;
    }

    /**
     * Student submits or updates a homework solution (before it is graded).
     */
    public function submitHomework(User $student, string $homeworkUuid, array $data, ?UploadedFile $file = null): HomeworkSubmission
    {
        $homework = $this->getAccessibleHomework($student, $homeworkUuid);

        $solutionText = ! empty($data['solution_text']) ? trim(strip_tags((string) $data['solution_text'])) : null;
        $removeAttachment = ! empty($data['remove_attachment']);

        // Derive student's center/location strictly from their verified enrollment on the server
        $enrollmentQuery = GroupEnrollment::where('student_id', $student->id)
            ->where('status', EnrollmentStatus::ENROLLED)
            ->with('group');
        if ($homework->study_group_id !== null) {
            $enrollmentQuery->where('study_group_id', $homework->study_group_id);
        } else {
            $enrollmentQuery->whereHas('group', fn ($q) => $q->where('teacher_id', $homework->teacher_id));
        }
        $enrollment = $enrollmentQuery->first();

        $locationAr = $enrollment?->group?->center_name
            ?: ($enrollment?->group?->name_ar ?: 'أكاديمية المتفوق الإلكترونية (أونلاين)');
        $wasResubmission = false;

        $savedSubmission = $this->transaction(function () use ($student, $homework, $data, $file, $solutionText, $removeAttachment, $locationAr, &$wasResubmission) {
            /** @var HomeworkSubmission|null $existing */
            $existing = HomeworkSubmission::where('homework_id', $homework->id)
                ->where('student_id', $student->id)
                ->lockForUpdate()
                ->first();

            $wasResubmission = $existing !== null;

            if ($existing && $existing->status === HomeworkSubmissionStatus::GRADED) {
                throw ValidationException::withMessages([
                    'homework' => [__('messages.homework_already_graded')],
                ]);
            }

            $submissionUuid = $existing?->uuid ?: (string) Str::uuid();
            $oldDisk = $existing?->attachment_disk ?: 'local';
            $oldPath = $existing?->attachment_path;

            $attachmentName = $existing?->attachment_name;
            $attachmentPath = $existing?->attachment_path;
            $attachmentDisk = $oldDisk;
            $attachmentMime = $existing?->attachment_mime_type;
            $attachmentSize = $existing?->attachment_size_bytes;
            $hasExistingFile = ! empty($attachmentPath) && ! $removeAttachment;

            if (! $file && ! $hasExistingFile && empty($solutionText)) {
                throw ValidationException::withMessages([
                    'solution' => [__('messages.homework_solution_required')],
                ]);
            }

            if ($removeAttachment && ! $file) {
                if ($oldPath) {
                    $this->attachmentStorage->deleteFile($oldDisk, $oldPath);
                }
                $attachmentName = null;
                $attachmentPath = null;
                $attachmentDisk = 'local';
                $attachmentMime = null;
                $attachmentSize = null;
            }

            $submissionType = $attachmentPath
                ? ($existing?->submission_type ?: ($data['submission_type'] ?? 'pdf'))
                : ($data['submission_type'] ?? 'text');

            if ($file) {
                $uploaded = $this->attachmentStorage->storeFile(
                    user: $student,
                    file: $file,
                    subPath: "homeworks/{$homework->uuid}/submissions",
                    entityType: 'student_submission',
                    entityId: $submissionUuid,
                    auditEventOnBlock: 'student.homework.malicious_upload_blocked',
                    errorTranslationKey: 'messages.invalid_homework_file_mime'
                );

                if ($oldPath && $oldPath !== $uploaded['path']) {
                    $this->attachmentStorage->deleteFile($oldDisk, $oldPath);
                }

                $attachmentName = $uploaded['name'];
                $attachmentPath = $uploaded['path'];
                $attachmentDisk = $uploaded['disk'];
                $attachmentMime = $uploaded['mime_type'];
                $attachmentSize = $uploaded['size_bytes'];
                $submissionType = $uploaded['file_type'];
            }

            $attributes = [
                'location_ar' => $locationAr,
                'submission_type' => $submissionType,
                'attachment_name' => $attachmentName,
                'attachment_path' => $attachmentPath,
                'attachment_disk' => $attachmentDisk,
                'attachment_mime_type' => $attachmentMime,
                'attachment_size_bytes' => $attachmentSize,
                'solution_text' => $solutionText,
                'status' => HomeworkSubmissionStatus::PENDING,
                'max_score' => (int) $homework->max_grade,
                'submitted_at' => Carbon::now(),
            ];

            if ($existing && $existing->status === HomeworkSubmissionStatus::REJECTED) {
                $attributes['score'] = null;
                $attributes['feedback_ar'] = null;
                $attributes['graded_at'] = null;
                $attributes['graded_by'] = null;
            }

            if ($existing) {
                $existing->update($attributes);
                $submission = $existing->fresh(['homework', 'student']);
            } else {
                $submission = HomeworkSubmission::create(array_merge([
                    'uuid' => $submissionUuid,
                    'homework_id' => $homework->id,
                    'student_id' => $student->id,
                ], $attributes));
                $submission->load(['homework', 'student']);
            }

            $homework->recalculateMetrics();

            StudentXpLedger::awardOnce(
                $student->id,
                'homework_submitted',
                $submission->id,
                15,
                "تسليم واجب: {$homework->title_ar}"
            );

            $submission->logSecurityEvent(
                'student.homework.submitted',
                [
                    'homework_uuid' => $homework->uuid,
                    'submission_uuid' => $submission->uuid,
                    'submission_type' => $submissionType,
                    'attachment_disk' => $attachmentPath ? $attachmentDisk : null,
                ],
                'info',
                $submission
            );

            return $submission;
        });

        // T8: Notify teacher when student submits or resubmits a homework solution (flagging late submissions)
        if ($homework->teacher_id) {
            $deadline = $this->resolveHomeworkDeadline($homework);
            $submittedLate = $deadline !== null
                && $savedSubmission->submitted_at !== null
                && $savedSubmission->submitted_at->greaterThan($deadline);
            $lateSuffixAr = $submittedLate ? ' (تسليم متأخر بعد الموعد)' : '';
            $lateSuffixEn = $submittedLate ? ' (Submitted Late)' : '';

            $hwTitleAr = trim((string) ($homework->title_ar ?: 'واجب دراسي'));
            $hwTitleEn = trim((string) ($homework->title_en ?: $homework->title_ar ?: 'Homework'));

            app(TeacherNotificationService::class)->notify((int) $homework->teacher_id, TeacherNotificationType::HOMEWORK_SUBMITTED, [
                'title_ar' => ($wasResubmission ? 'إعادة تسليم واجب منزلي' : 'تسليم واجب منزلي جديد').$lateSuffixAr,
                'title_en' => ($wasResubmission ? 'Homework Resubmitted' : 'New Homework Submission').$lateSuffixEn,
                'body_ar' => $wasResubmission
                    ? "أعاد الطالب «{$student->name}» رفع حل واجب «{$hwTitleAr}»{$lateSuffixAr} للمراجعة والتصحيح."
                    : "سلّم الطالب «{$student->name}» حل واجب «{$hwTitleAr}»{$lateSuffixAr} وهو جاهز للتصحيح.",
                'body_en' => $wasResubmission
                    ? "{$student->name} resubmitted homework \"{$hwTitleEn}\"{$lateSuffixEn} for review."
                    : "{$student->name} submitted homework \"{$hwTitleEn}\"{$lateSuffixEn} for grading.",
                'action_url' => '/teacher/homework',
                'actor_name' => $student->name,
                'metadata' => [
                    'homeworkUuid' => $homework->uuid,
                    'submissionUuid' => $savedSubmission->uuid,
                    'resubmission' => $wasResubmission,
                    'isLateSubmission' => $submittedLate,
                ],
            ]);
        }

        return $savedSubmission;
    }

    protected function resolveHomeworkDeadline(Homework $hw): ?Carbon
    {
        if (! $hw->due_date) {
            return null;
        }

        $dueTime = preg_match('/^\d{2}:\d{2}/', (string) $hw->due_time)
            ? substr((string) $hw->due_time, 0, 5).':59'
            : '23:59:59';

        try {
            return Carbon::parse($hw->due_date->format('Y-m-d').' '.$dueTime);
        } catch (\Throwable) {
            return $hw->due_date->copy()->endOfDay();
        }
    }
}
