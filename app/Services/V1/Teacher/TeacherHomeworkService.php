<?php

namespace App\Services\V1\Teacher;

use App\Enums\CenterNotificationType;
use App\Enums\EnrollmentStatus;
use App\Enums\HomeworkSubmissionStatus;
use App\Enums\HomeworkType;
use App\Enums\ParentNotificationType;
use App\Enums\StudentNotificationType;
use App\Models\Course;
use App\Models\GroupEnrollment;
use App\Models\Homework;
use App\Models\HomeworkSubmission;
use App\Models\Lesson;
use App\Models\StudyGroup;
use App\Models\User;
use App\Repositories\Contracts\HomeworkRepositoryInterface;
use App\Repositories\Contracts\HomeworkSubmissionRepositoryInterface;
use App\Services\BaseService;
use App\Services\V1\Center\CenterNotificationService;
use App\Services\V1\Parent\ParentNotificationService;
use App\Services\V1\Storage\HomeworkAttachmentStorage;
use App\Services\V1\Student\StudentNotificationService;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TeacherHomeworkService extends BaseService
{
    public function __construct(
        protected HomeworkRepositoryInterface $homeworkRepository,
        protected HomeworkSubmissionRepositoryInterface $submissionRepository,
        protected HomeworkAttachmentStorage $attachmentStorage
    ) {}

    /**
     * List all homeworks created by the teacher with filters.
     */
    public function listHomeworks(User $teacher, array $filters = []): Collection
    {
        return $this->homeworkRepository->getForTeacher($teacher->id, $filters);
    }

    /**
     * Retrieve single homework details.
     */
    public function getHomework(User $teacher, string $uuid): Homework
    {
        return $this->homeworkRepository->findByUuidForTeacher($uuid, $teacher);
    }

    /**
     * Create a new homework with optional cloud-stored file attachment and/or text assignment.
     */
    public function createHomework(User $teacher, array $data, ?UploadedFile $file = null): Homework
    {
        // Resolve optional target StudyGroup (personal OR active center-assigned group for this teacher)
        $targetGroup = null;
        $rawGroupIdentifier = $data['study_group_id'] ?? $data['studyGroupId'] ?? null;
        if (! $rawGroupIdentifier && ! empty($data['target_location_id']) && Str::isUuid((string) $data['target_location_id'])) {
            $rawGroupIdentifier = (string) $data['target_location_id'];
        }
        if ($rawGroupIdentifier) {
            $targetGroup = $this->resolveAuthorizedStudyGroup($teacher, (string) $rawGroupIdentifier);
        }

        // Resolve Course if provided
        $courseId = null;
        $courseTitle = trim((string) ($data['course_title_ar'] ?? ''));
        if (! empty($data['course_id'])) {
            $course = Course::where('uuid', $data['course_id'])
                ->orWhere('id', is_numeric($data['course_id']) ? (int) $data['course_id'] : 0)
                ->first();
            if ($course) {
                $course->assertOwnedBy($teacher);
                $courseId = $course->id;
                $courseTitle = $courseTitle ?: $course->title_ar;
            }
        }
        if ($targetGroup && $courseTitle === '') {
            $courseTitle = $targetGroup->subject_ar ?: $targetGroup->name_ar;
        }

        // Resolve Lesson if provided
        $lessonId = null;
        $lessonTitle = trim((string) ($data['lesson_title_ar'] ?? ''));
        if (! empty($data['lesson_id'])) {
            $lesson = Lesson::where('uuid', $data['lesson_id'])
                ->orWhere('id', is_numeric($data['lesson_id']) ? (int) $data['lesson_id'] : 0)
                ->first();
            if ($lesson) {
                $lesson->assertOwnedBy($teacher);
                $lessonId = $lesson->id;
                $lessonTitle = $lessonTitle ?: $lesson->title_ar;
            }
        }

        $homeworkUuid = (string) Str::uuid();

        // Handle File Attachment via Supabase S3 (with automatic local fallback)
        $attachmentName = null;
        $attachmentPath = null;
        $attachmentDisk = 'local';
        $attachmentMime = null;
        $attachmentSize = null;
        $fileType = null;

        if ($file) {
            $stored = $this->attachmentStorage->storeFile(
                user: $teacher,
                file: $file,
                subPath: "homeworks/{$teacher->id}/teacher_attachments",
                entityType: 'homework_attachment',
                entityId: $homeworkUuid
            );
            $attachmentPath = $stored['path'];
            $attachmentDisk = $stored['disk'];
            $attachmentName = $stored['name'];
            $attachmentMime = $stored['mime_type'];
            $attachmentSize = $stored['size_bytes'];
            $fileType = $stored['file_type'];
        }

        $created = $this->transaction(function () use (
            $teacher, $homeworkUuid, $data, $courseId, $courseTitle, $lessonId, $lessonTitle, $targetGroup,
            $attachmentName, $attachmentPath, $attachmentDisk, $attachmentMime, $attachmentSize, $fileType
        ) {
            $typeStr = strtolower(trim((string) ($data['type'] ?? ($attachmentPath ? 'file' : 'text'))));
            $type = HomeworkType::tryFrom($typeStr) ?? ($attachmentPath ? HomeworkType::FILE : HomeworkType::TEXT);

            $maxGrade = max(1, (int) ($data['max_grade'] ?? 20));
            $dueDate = ! empty($data['due_date']) ? Carbon::parse($data['due_date'])->toDateString() : null;
            $dueTime = ! empty($data['due_time']) ? trim((string) $data['due_time']) : '23:59';
            $targetLocationId = $targetGroup
                ? $targetGroup->uuid
                : (! empty($data['target_location_id']) ? trim((string) $data['target_location_id']) : 'all');
            $defaultGroupLocationAr = $targetGroup
                ? trim(($targetGroup->center_name ? "{$targetGroup->center_name} — " : '').$targetGroup->name_ar)
                : 'جميع الأماكن (كل السناتر + الأونلاين)';
            $targetLocationAr = ! empty($data['target_location_ar'])
                ? trim((string) $data['target_location_ar'])
                : $defaultGroupLocationAr;

            // Auto-calculate total unique assigned students if not explicitly given
            $totalAssigned = isset($data['total_assigned']) ? (int) $data['total_assigned'] : 0;
            if ($totalAssigned === 0) {
                $enrollQuery = GroupEnrollment::query()->where('status', 'enrolled');
                if ($targetGroup) {
                    $enrollQuery->where('study_group_id', $targetGroup->id);
                } else {
                    $enrollQuery->whereHas('group', fn ($q) => $q->where('teacher_id', $teacher->id));
                }
                $totalAssigned = $enrollQuery->distinct('student_id')->count('student_id');
            }

            /** @var Homework $homework */
            $homework = Homework::create([
                'uuid' => $homeworkUuid,
                'teacher_id' => $teacher->id,
                'course_id' => $courseId,
                'course_title_ar' => $courseTitle ?: 'المقرر الدراسي',
                'lesson_id' => $lessonId,
                'lesson_title_ar' => $lessonTitle,
                'study_group_id' => $targetGroup?->id,
                // Always derived strictly on the server from the authorized StudyGroup (never from client input)
                'center_id' => $targetGroup?->center_id,
                'title_ar' => trim(strip_tags((string) ($data['title_ar'] ?? 'واجب جديد'))),
                'target_location_id' => $targetLocationId,
                'target_location_ar' => $targetLocationAr,
                'type' => $type,
                'file_type' => $fileType,
                'attachment_name' => $attachmentName,
                'attachment_path' => $attachmentPath,
                'attachment_disk' => $attachmentDisk,
                'attachment_mime_type' => $attachmentMime,
                'attachment_size_bytes' => $attachmentSize,
                'text_content' => ! empty($data['text_content']) ? trim((string) $data['text_content']) : null,
                'due_date' => $dueDate,
                'due_time' => $dueTime,
                'max_grade' => $maxGrade,
                'total_assigned' => $totalAssigned,
            ]);

            $this->logSecurityEvent(
                'homework_created',
                [
                    'teacher_id' => $teacher->id,
                    'homework_uuid' => $homework->uuid,
                    'title_ar' => $homework->title_ar,
                    'study_group_id' => $homework->study_group_id,
                    'center_id' => $homework->center_id,
                    'attachment_disk' => $attachmentPath ? $attachmentDisk : null,
                ],
                'info',
                $homework
            );

            return $homework->load([
                'course',
                'lesson',
                'studyGroup:id,uuid,name_ar,name_en,center_id,center_name,subject_ar,grade_ar',
                'teacher:id,name',
            ]);
        });

        $dueStr = $created->due_date ? $created->due_date->format('Y-m-d') : null;
        $dueAr = $dueStr ? " • آخر موعد للتسليم {$dueStr}" : '';
        $dueEn = $dueStr ? " • Due {$dueStr}" : '';

        if ($created->study_group_id !== null) {
            $groupNameAr = $created->studyGroup?->name_ar ?: 'مجموعتك الدراسية';
            $studentIds = GroupEnrollment::query()
                ->where('study_group_id', $created->study_group_id)
                ->where('status', EnrollmentStatus::ENROLLED->value)
                ->pluck('student_id')
                ->all();

            if (! empty($studentIds)) {
                app(StudentNotificationService::class)->notifyMany($studentIds, StudentNotificationType::HOMEWORK_ASSIGNED, [
                    'title_ar' => 'تم إضافة واجب منزلي جديد لمجموعتك',
                    'title_en' => 'New Group Homework Assigned',
                    'body_ar' => "أضاف أ/ {$teacher->name} واجب «{$created->title_ar}» لمجموعة «{$groupNameAr}»{$dueAr}.",
                    'body_en' => "{$teacher->name} assigned \"{$created->title_ar}\" for group \"{$groupNameAr}\"{$dueEn}.",
                    'action_url' => '/student/homework',
                    'actor_name' => $teacher->name,
                    'metadata' => [
                        'homeworkUuid' => $created->uuid,
                        'studyGroupUuid' => $created->studyGroup?->uuid,
                        'dueDate' => $dueStr,
                    ],
                    'dedupe_key' => "n11:hw:{$created->id}",
                ]);
            }

            if ($created->center_id !== null) {
                app(CenterNotificationService::class)->notify((int) $created->center_id, CenterNotificationType::TEACHER_INVITATION_RESPONSE, [
                    'title_ar' => "واجب منزلي جديد لمجموعة «{$groupNameAr}»",
                    'title_en' => "New Homework Assigned for \"{$groupNameAr}\"",
                    'body_ar' => "أضاف أ/ {$teacher->name} واجب «{$created->title_ar}» لمجموعة «{$groupNameAr}»{$dueAr} — يمكن للأسيستنت وإدارة السنتر متابعته وتصحيحه.",
                    'body_en' => "{$teacher->name} assigned homework \"{$created->title_ar}\" for cohort \"{$groupNameAr}\".",
                    'action_url' => '/center/homework',
                    'actor_name' => $teacher->name,
                    'priority' => 'normal',
                    'metadata' => [
                        'homeworkUuid' => $created->uuid,
                        'studyGroupUuid' => $created->studyGroup?->uuid,
                    ],
                    'dedupe_key' => "c:hw-pub:{$created->id}",
                ]);
            }
        } else {
            app(StudentNotificationService::class)->notifyTeacherAudience(
                $teacher->id,
                $created->course_id,
                StudentNotificationType::HOMEWORK_ASSIGNED,
                [
                    'title_ar' => 'تم إضافة واجب منزلي جديد',
                    'title_en' => 'New Homework Assigned',
                    'body_ar' => "أضاف أ/ {$teacher->name} واجب «{$created->title_ar}»{$dueAr}.",
                    'body_en' => "{$teacher->name} assigned new homework: \"{$created->title_ar}\"{$dueEn}.",
                    'action_url' => '/student/homework',
                    'actor_name' => $teacher->name,
                    'metadata' => ['homeworkUuid' => $created->uuid, 'dueDate' => $dueStr],
                    'dedupe_key' => "n11:hw:{$created->id}",
                ]
            );
        }

        return $created;
    }

    /**
     * Update an existing homework (metadata and/or cloud-stored attachment).
     */
    public function updateHomework(User $teacher, string $uuid, array $data, ?UploadedFile $file = null): Homework
    {
        $homework = $this->homeworkRepository->findByUuidForTeacher($uuid, $teacher);

        // Resolve Course if provided
        $courseId = $homework->course_id;
        $courseTitle = $homework->course_title_ar;
        if (array_key_exists('course_id', $data)) {
            if (! empty($data['course_id'])) {
                $course = Course::where('uuid', $data['course_id'])
                    ->orWhere('id', is_numeric($data['course_id']) ? (int) $data['course_id'] : 0)
                    ->first();
                if ($course) {
                    $course->assertOwnedBy($teacher);
                    $courseId = $course->id;
                    $courseTitle = $course->title_ar;
                }
            } else {
                $courseId = null;
                $courseTitle = ! empty($data['course_title_ar']) ? trim((string) $data['course_title_ar']) : null;
            }
        } elseif (! empty($data['course_title_ar'])) {
            $courseTitle = trim((string) $data['course_title_ar']);
        }

        // Resolve Lesson if provided
        $lessonId = $homework->lesson_id;
        $lessonTitle = $homework->lesson_title_ar;
        if (array_key_exists('lesson_id', $data)) {
            if (! empty($data['lesson_id'])) {
                $lesson = Lesson::where('uuid', $data['lesson_id'])
                    ->orWhere('id', is_numeric($data['lesson_id']) ? (int) $data['lesson_id'] : 0)
                    ->first();
                if ($lesson) {
                    $lesson->assertOwnedBy($teacher);
                    $lessonId = $lesson->id;
                    $lessonTitle = $lesson->title_ar;
                }
            } else {
                $lessonId = null;
                $lessonTitle = array_key_exists('lesson_title_ar', $data) ? trim((string) $data['lesson_title_ar']) : null;
            }
        } elseif (array_key_exists('lesson_title_ar', $data)) {
            $lessonTitle = trim((string) $data['lesson_title_ar']);
        }

        // Resolve study_group_id / target_location_id group assignment on update
        $groupAssignmentChanged = false;
        $resolvedStudyGroupId = $homework->study_group_id;
        $resolvedCenterId = $homework->center_id;
        if (array_key_exists('study_group_id', $data) || array_key_exists('studyGroupId', $data)) {
            $groupAssignmentChanged = true;
            $rawGid = $data['study_group_id'] ?? $data['studyGroupId'];
            if ($rawGid) {
                $resolvedGroup = $this->resolveAuthorizedStudyGroup($teacher, (string) $rawGid);
                $resolvedStudyGroupId = $resolvedGroup->id;
                $resolvedCenterId = $resolvedGroup->center_id;
            } else {
                $resolvedStudyGroupId = null;
                $resolvedCenterId = null;
            }
        } elseif (array_key_exists('target_location_id', $data)) {
            $groupAssignmentChanged = true;
            $locId = trim((string) ($data['target_location_id'] ?? ''));
            if ($locId !== '' && Str::isUuid($locId)) {
                $resolvedGroup = $this->resolveAuthorizedStudyGroup($teacher, $locId);
                $resolvedStudyGroupId = $resolvedGroup->id;
                $resolvedCenterId = $resolvedGroup->center_id;
            } else {
                $resolvedStudyGroupId = null;
                $resolvedCenterId = null;
            }
        }

        // Validate and upload replacement file BEFORE opening DB transaction
        $newStoredFile = null;
        if ($file) {
            $newStoredFile = $this->attachmentStorage->storeFile(
                user: $teacher,
                file: $file,
                subPath: "homeworks/{$teacher->id}/teacher_attachments",
                entityType: 'homework_attachment',
                entityId: $homework->uuid
            );
        }

        return $this->transaction(function () use (
            $teacher, $homework, $data, $courseId, $courseTitle, $lessonId, $lessonTitle, $newStoredFile,
            $groupAssignmentChanged, $resolvedStudyGroupId, $resolvedCenterId
        ) {
            $oldDisk = $homework->attachment_disk ?: 'local';
            $oldPath = $homework->attachment_path;

            $attachmentName = $homework->attachment_name;
            $attachmentPath = $homework->attachment_path;
            $attachmentDisk = $homework->attachment_disk ?: 'local';
            $attachmentMime = $homework->attachment_mime_type;
            $attachmentSize = $homework->attachment_size_bytes;
            $fileType = $homework->file_type;

            $removeAttachment = ! empty($data['remove_attachment']);

            if ($newStoredFile) {
                if ($oldPath && $oldPath !== $newStoredFile['path']) {
                    $this->attachmentStorage->deleteFile($oldDisk, $oldPath);
                }
                $attachmentPath = $newStoredFile['path'];
                $attachmentDisk = $newStoredFile['disk'];
                $attachmentName = $newStoredFile['name'];
                $attachmentMime = $newStoredFile['mime_type'];
                $attachmentSize = $newStoredFile['size_bytes'];
                $fileType = $newStoredFile['file_type'];
            } elseif ($removeAttachment) {
                if ($oldPath) {
                    $this->attachmentStorage->deleteFile($oldDisk, $oldPath);
                }
                $attachmentPath = null;
                $attachmentDisk = 'local';
                $attachmentName = null;
                $attachmentMime = null;
                $attachmentSize = null;
                $fileType = null;
            }

            $updatePayload = [
                'course_id' => $courseId,
                'course_title_ar' => $courseTitle ?: 'المقرر الدراسي',
                'lesson_id' => $lessonId,
                'lesson_title_ar' => $lessonTitle,
                'attachment_name' => $attachmentName,
                'attachment_path' => $attachmentPath,
                'attachment_disk' => $attachmentDisk,
                'attachment_mime_type' => $attachmentMime,
                'attachment_size_bytes' => $attachmentSize,
                'file_type' => $fileType,
            ];

            if ($groupAssignmentChanged) {
                $updatePayload['study_group_id'] = $resolvedStudyGroupId;
                $updatePayload['center_id'] = $resolvedCenterId;
            }

            if (isset($data['title_ar'])) {
                $updatePayload['title_ar'] = trim(strip_tags((string) $data['title_ar']));
            }
            if (isset($data['target_location_id'])) {
                $updatePayload['target_location_id'] = trim((string) $data['target_location_id']);
            }
            if (isset($data['target_location_ar'])) {
                $updatePayload['target_location_ar'] = trim(strip_tags((string) $data['target_location_ar']));
            }
            if (isset($data['type'])) {
                $updatePayload['type'] = HomeworkType::tryFrom($data['type']) ?? $homework->type;
            } elseif ($newStoredFile) {
                $updatePayload['type'] = HomeworkType::FILE;
            } elseif ($removeAttachment) {
                $updatePayload['type'] = HomeworkType::TEXT;
            }
            if (array_key_exists('text_content', $data)) {
                $trimmedText = trim((string) $data['text_content']);
                $updatePayload['text_content'] = $trimmedText !== '' ? $trimmedText : null;
            }
            if (array_key_exists('due_date', $data)) {
                $updatePayload['due_date'] = ! empty($data['due_date'])
                    ? Carbon::parse($data['due_date'])->toDateString()
                    : null;
            }
            if (isset($data['due_time'])) {
                $updatePayload['due_time'] = trim((string) $data['due_time']);
            }
            if (isset($data['max_grade'])) {
                $updatePayload['max_grade'] = max(1, (int) $data['max_grade']);
            }
            if (isset($data['total_assigned'])) {
                $updatePayload['total_assigned'] = max(0, (int) $data['total_assigned']);
            }

            $homework->update($updatePayload);

            $this->logSecurityEvent(
                'homework_updated',
                [
                    'teacher_id' => $teacher->id,
                    'homework_uuid' => $homework->uuid,
                ],
                'info',
                $homework
            );

            return $homework->fresh([
                'course',
                'lesson',
                'studyGroup:id,uuid,name_ar,name_en,center_id,center_name,subject_ar,grade_ar',
                'teacher:id,name',
            ]);
        });
    }

    /**
     * Soft-delete a homework.
     */
    public function deleteHomework(User $teacher, string $uuid): bool
    {
        $homework = $this->homeworkRepository->findByUuidForTeacher($uuid, $teacher);

        return $this->transaction(function () use ($teacher, $homework) {
            $this->logSecurityEvent(
                'homework_deleted',
                [
                    'teacher_id' => $teacher->id,
                    'homework_uuid' => $homework->uuid,
                    'title_ar' => $homework->title_ar,
                ],
                'warning',
                $homework
            );

            return (bool) $homework->delete();
        });
    }

    /**
     * List all student submissions for a specific homework with filters and counters.
     *
     * @return array{homework: Homework, submissions: Collection}
     */
    public function listSubmissions(User $teacher, string $homeworkUuid, array $filters = []): array
    {
        $homework = $this->homeworkRepository->findByUuidForTeacher($homeworkUuid, $teacher);
        $submissions = $this->submissionRepository->getSubmissionsForHomework($homework->id, $filters);

        return [
            'homework' => $homework,
            'submissions' => $submissions,
        ];
    }

    /**
     * Get single submission details under this homework.
     */
    public function getSubmission(User $teacher, string $homeworkUuid, string $submissionUuid): HomeworkSubmission
    {
        $homework = $this->homeworkRepository->findByUuidForTeacher($homeworkUuid, $teacher);

        return $this->submissionRepository->findByUuidForHomework($submissionUuid, $homework->id);
    }

    /**
     * Grade or reject a student submission, award score, record teacher feedback and recalculate homework counters.
     */
    public function gradeSubmission(User $teacher, string $homeworkUuid, string $submissionUuid, array $data): HomeworkSubmission
    {
        $homework = $this->homeworkRepository->findByUuidForTeacher($homeworkUuid, $teacher);
        $submission = $this->submissionRepository->findByUuidForHomework($submissionUuid, $homework->id);

        $graded = $this->transaction(function () use ($teacher, $homework, $submission, $data) {
            $statusStr = strtolower(trim((string) ($data['status'] ?? 'graded')));
            $status = HomeworkSubmissionStatus::tryFrom($statusStr) ?? HomeworkSubmissionStatus::GRADED;

            $maxGrade = (int) $homework->max_grade;
            $score = null;
            if ($status === HomeworkSubmissionStatus::GRADED) {
                $rawScore = array_key_exists('score', $data) && $data['score'] !== null
                    ? (float) $data['score']
                    : (float) $maxGrade;
                $score = max(0.0, min((float) $maxGrade, $rawScore));
            } elseif ($status === HomeworkSubmissionStatus::REJECTED) {
                $score = 0.00;
            }

            $feedback = array_key_exists('feedback_ar', $data)
                ? trim(strip_tags((string) ($data['feedback_ar'] ?? '')))
                : $submission->feedback_ar;

            $submission->update([
                'status' => $status,
                'score' => $score,
                'max_score' => $maxGrade,
                'feedback_ar' => $feedback,
                'graded_at' => Carbon::now(),
                'graded_by' => $teacher->id,
            ]);

            // Recalculate parent homework submission metrics
            $homework->recalculateMetrics();

            $submission->logSecurityEvent(
                'homework_submission_graded',
                [
                    'teacher_id' => $teacher->id,
                    'homework_uuid' => $homework->uuid,
                    'submission_uuid' => $submission->uuid,
                    'status' => $status->value,
                    'score' => $score,
                ],
                'info',
                $submission
            );

            return $submission->fresh(['student', 'grader', 'homework']);
        });

        if ($graded && $graded->student_id) {
            $isRejected = $graded->status === HomeworkSubmissionStatus::REJECTED;
            $scoreStr = $graded->score !== null ? "{$graded->score}/{$graded->max_score}" : '';
            $feedbackPart = $graded->feedback_ar ? " — ملاحظة المعلم: {$graded->feedback_ar}" : '';

            app(StudentNotificationService::class)->notify((int) $graded->student_id, StudentNotificationType::HOMEWORK_GRADED, [
                'title_ar' => $isRejected ? 'تمت مراجعة واجبك (يحتاج إعادة تسليم)' : 'تم تصحيح واجبك المنزلي',
                'title_en' => $isRejected ? 'Homework Needs Resubmission' : 'Your Homework Has Been Graded',
                'body_ar' => $isRejected
                    ? "راجع أ/ {$teacher->name} تسليمك لواجب «{$homework->title_ar}» وطلب مراجعته{$feedbackPart}."
                    : "قيّم أ/ {$teacher->name} واجب «{$homework->title_ar}» بدرجة {$scoreStr}{$feedbackPart}.",
                'body_en' => $isRejected
                    ? "{$teacher->name} reviewed \"{$homework->title_ar}\" and requested revisions."
                    : "{$teacher->name} graded \"{$homework->title_ar}\" — Score: {$scoreStr}.",
                'action_url' => '/student/homework',
                'actor_name' => $teacher->name,
                'metadata' => [
                    'homeworkUuid' => $homework->uuid,
                    'submissionUuid' => $graded->uuid,
                    'status' => $graded->status instanceof HomeworkSubmissionStatus ? $graded->status->value : (string) $graded->status,
                    'score' => $graded->score,
                    'maxScore' => $graded->max_score,
                ],
            ]);

            // P5: Notify linked parents when child's homework is graded or rejected
            $childName = $graded->student?->name ?: 'الطالب';
            app(ParentNotificationService::class)->notifyParentsOfStudent((int) $graded->student_id, ParentNotificationType::CHILD_HOMEWORK_GRADED, [
                'title_ar' => $isRejected
                    ? "ملاحظة واجب لـ {$childName} (يحتاج إعادة تسليم)"
                    : "تقييم واجب {$childName}: {$scoreStr}",
                'title_en' => $isRejected
                    ? "{$childName}'s Homework Needs Revision"
                    : "{$childName}'s Homework Graded: {$scoreStr}",
                'body_ar' => $isRejected
                    ? "راجع أ/ {$teacher->name} واجب «{$homework->title_ar}» للطالب «{$childName}» وطلب إعادة التسليم{$feedbackPart}."
                    : "قيّم أ/ {$teacher->name} واجب «{$homework->title_ar}» للطالب «{$childName}» بدرجة {$scoreStr}{$feedbackPart}.",
                'body_en' => $isRejected
                    ? "{$teacher->name} requested revision on {$childName}'s \"{$homework->title_ar}\"."
                    : "{$teacher->name} graded {$childName}'s \"{$homework->title_ar}\" — Score: {$scoreStr}.",
                'action_url' => '/parent/dashboard?tab=homework',
                'actor_name' => $teacher->name,
                'priority' => $isRejected ? 'urgent' : 'normal',
                'metadata' => ['childName' => $childName, 'homeworkUuid' => $homework->uuid, 'submissionUuid' => $graded->uuid, 'score' => $graded->score],
                'dedupe_key' => "p5:hw:{$graded->id}:".($isRejected ? 'rej' : 'ok'),
            ]);
        }

        return $graded;
    }

    /**
     * Resolve and strictly verify that the teacher is authorized to assign a homework
     * to the requested StudyGroup (either their own personal group OR an active Center group assigned to them).
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    protected function resolveAuthorizedStudyGroup(User $teacher, string $identifier): StudyGroup
    {
        $query = StudyGroup::with(['centerTeacher:id,teacher_user_id,status']);
        if (Str::isUuid($identifier)) {
            $group = $query->where('uuid', $identifier)->first();
        } elseif (is_numeric($identifier)) {
            $group = $query->where('id', (int) $identifier)->first();
        } else {
            $group = null;
        }

        if (! $group) {
            throw ValidationException::withMessages([
                'study_group_id' => ['المجموعة الدراسية المحددة غير موجودة.'],
            ]);
        }

        $isAssignedTeacher = (int) $group->teacher_id === (int) $teacher->id;
        $isActiveGroup = $group->status === 'active';
        $isCenterTeacherAuthorized = true;

        if ($group->center_id !== null && $group->center_teacher_id !== null) {
            $ct = $group->centerTeacher;
            $isCenterTeacherAuthorized = $ct !== null
                && (int) $ct->teacher_user_id === (int) $teacher->id
                && $ct->status === 'active';
        }

        if (! $isAssignedTeacher || ! $isActiveGroup || ! $isCenterTeacherAuthorized) {
            $this->logSecurityEvent('teacher.homework.unauthorized_group_target', [
                'teacher_id' => $teacher->id,
                'study_group_uuid' => $group->uuid,
                'study_group_teacher_id' => $group->teacher_id,
                'study_group_center_id' => $group->center_id,
                'study_group_status' => $group->status,
            ], 'warning', $group);

            throw new AuthorizationException(__('messages.forbidden_resource_owner'));
        }

        return $group;
    }
}
