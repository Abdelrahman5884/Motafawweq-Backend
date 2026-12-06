<?php

namespace App\Services\V1\Teacher;

use App\Enums\DirectPaymentStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\StudentNotificationType;
use App\Enums\TeacherPlanTier;
use App\Models\Course;
use App\Models\GroupEnrollment;
use App\Models\StudentDirectPayment;
use App\Models\StudyGroup;
use App\Models\User;
use App\Repositories\Contracts\StudentDirectPaymentRepositoryInterface;
use App\Services\V1\Student\StudentAccessService;
use App\Services\V1\Student\StudentNotificationService;
use App\Traits\HasSecurityAudit;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TeacherFinancialService
{
    use HasSecurityAudit;

    public function __construct(
        protected StudentDirectPaymentRepositoryInterface $paymentRepository
    ) {}

    public function getFinancialOverview(User $teacher, array $filters = [], int $perPage = 25): array
    {
        $kpis = $this->paymentRepository->getTeacherFinancialKPIs($teacher->id);
        $paginator = $this->paymentRepository->getForTeacher($teacher->id, $filters, $perPage);

        return [
            'earnings' => [
                'totalRevenueEgp' => $kpis['totalRevenueEgp'],
                'confirmedStudentsCount' => $kpis['confirmedStudentsCount'],
                'activeCoursesCount' => $kpis['activeCoursesCount'],
            ],
            'transactions' => $paginator,
        ];
    }

    /**
     * List student course enrollment requests for a teacher (available on ALL teacher plans).
     *
     * @return array<string, mixed>
     */
    public function listCourseEnrollmentRequests(User $teacher, array $filters = []): array
    {
        $hasFinancials = app(TeacherBillingService::class)
            ->resolveActivePlanTier($teacher)
            ->meets(TeacherPlanTier::requiredTierForFeature('financials'));

        $baseQuery = StudentDirectPayment::query()
            ->where('teacher_id', $teacher->id)
            ->whereNotNull('course_id')
            ->when(! $hasFinancials, fn ($q) => $q->where('amount_egp', '<=', 0));

        $counts = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as cnt')
            ->groupBy('status')
            ->pluck('cnt', 'status');

        $pendingCount = (int) ($counts[DirectPaymentStatus::PENDING->value] ?? 0);
        $confirmedCount = (int) ($counts[DirectPaymentStatus::CONFIRMED->value] ?? 0);
        $rejectedCount = (int) ($counts[DirectPaymentStatus::REJECTED->value] ?? 0);

        $query = (clone $baseQuery)
            ->with(['student:id,name,email,phone,student_code', 'course:id,uuid,title_ar,title_en,subject_ar,grade_ar', 'studyGroup:id,uuid,name_ar,name_en'])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('paid_at')
            ->orderByDesc('id');

        if (! empty($filters['course_uuid'])) {
            $course = Course::where('uuid', (string) $filters['course_uuid'])
                ->where('teacher_id', $teacher->id)
                ->first();
            if ($course) {
                $query->where('course_id', $course->id);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if (! empty($filters['status']) && $filters['status'] !== 'all') {
            $query->where('status', (string) $filters['status']);
        }

        $search = trim((string) ($filters['search'] ?? $filters['q'] ?? ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('student_name_ar', 'like', "%{$search}%")
                    ->orWhere('student_name_en', 'like', "%{$search}%")
                    ->orWhere('student_phone', 'like', "%{$search}%")
                    ->orWhere('course_name_ar', 'like', "%{$search}%")
                    ->orWhere('reference_num', 'like', "%{$search}%")
                    ->orWhereHas('student', function ($sq) use ($search) {
                        $sq->where('student_code', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%");
                    });
            });
        }

        $items = $query->limit(250)->get();

        return [
            'requests' => $items,
            'meta' => [
                'total' => $pendingCount + $confirmedCount + $rejectedCount,
                'filteredTotal' => $items->count(),
                'pendingCount' => $pendingCount,
                'confirmedCount' => $confirmedCount,
                'rejectedCount' => $rejectedCount,
            ],
        ];
    }

    public function confirmDirectPayment(User $teacher, string $uuid, ?string $studyGroupUuid = null): StudentDirectPayment
    {
        /** @var StudentDirectPayment|null $payment */
        $payment = $this->paymentRepository->findByUuidForTeacher($uuid, $teacher->id);

        if (! $payment) {
            $this->logSecurityEvent(
                'teacher.idor_attempt_blocked',
                [
                    'target_type' => 'StudentDirectPayment',
                    'target_uuid' => $uuid,
                    'actor_id' => $teacher->id,
                    'action' => 'confirm',
                ],
                'warning'
            );

            throw (new ModelNotFoundException)->setModel(StudentDirectPayment::class, [$uuid]);
        }

        // SECURITY: Paid direct payments require the teacher.plan:financials entitlement
        if ((float) $payment->amount_egp > 0) {
            $hasFinancials = app(TeacherBillingService::class)
                ->resolveActivePlanTier($teacher)
                ->meets(TeacherPlanTier::requiredTierForFeature('financials'));
            if (! $hasFinancials) {
                throw new AuthorizationException(__('messages.forbidden'));
            }
        }

        $enrolledGroup = null;

        DB::transaction(function () use ($payment, $teacher, $studyGroupUuid, &$enrolledGroup) {
            /** @var StudentDirectPayment $lockedPayment */
            $lockedPayment = StudentDirectPayment::where('id', $payment->id)->lockForUpdate()->firstOrFail();

            if ($lockedPayment->status !== DirectPaymentStatus::PENDING) {
                throw ValidationException::withMessages([
                    'status' => ['لا يمكن تأكيد هذه الدفعة لأنها لم تعد في حالة قيد المراجعة.'],
                ]);
            }

            // Resolve target study group: explicit teacher override -> payment's linked group -> course's linked active group
            // SECURITY: Restrict to personal teacher-owned groups (whereNull('center_id')).
            $targetGroup = null;
            if (! empty($studyGroupUuid)) {
                $targetGroup = StudyGroup::where('uuid', $studyGroupUuid)
                    ->where('teacher_id', $teacher->id)
                    ->whereNull('center_id')
                    ->where('status', 'active')
                    ->when($lockedPayment->course_id, fn ($q) => $q->where(function ($sub) use ($lockedPayment) {
                        $sub->where('course_id', $lockedPayment->course_id)->orWhereNull('course_id');
                    }))
                    ->first();
            }

            if (! $targetGroup && $lockedPayment->study_group_id) {
                $targetGroup = StudyGroup::where('id', $lockedPayment->study_group_id)
                    ->where('teacher_id', $teacher->id)
                    ->whereNull('center_id')
                    ->first();
            }

            if (! $targetGroup && $lockedPayment->course_id) {
                $targetGroup = StudyGroup::where('course_id', $lockedPayment->course_id)
                    ->where('teacher_id', $teacher->id)
                    ->whereNull('center_id')
                    ->where('status', 'active')
                    ->orderBy('id')
                    ->first();
            }

            $updates = [
                'status' => DirectPaymentStatus::CONFIRMED,
                'confirmed_at' => now(),
                'rejection_reason' => null,
            ];
            if ($targetGroup && (int) $lockedPayment->study_group_id !== (int) $targetGroup->id) {
                $updates['study_group_id'] = $targetGroup->id;
            }
            $lockedPayment->update($updates);

            // Auto-enroll or activate student in linked study group
            if ($targetGroup && $lockedPayment->student_id) {
                GroupEnrollment::updateOrCreate(
                    [
                        'study_group_id' => $targetGroup->id,
                        'student_id' => $lockedPayment->student_id,
                    ],
                    [
                        'teacher_id' => $teacher->id,
                        'status' => EnrollmentStatus::ENROLLED,
                        'enrolled_at' => now(),
                    ]
                );
                $enrolledGroup = $targetGroup;
            }
        });

        $freshPayment = $payment->fresh(['student', 'course', 'studyGroup']);

        if ($freshPayment->student) {
            app(StudentAccessService::class)->clearCache($freshPayment->student);

            $courseTitle = $freshPayment->course?->title_ar ?: ($freshPayment->course_name_ar ?: 'المقرر الدراسي');
            $groupSuffixAr = $enrolledGroup ? " وتمت إضافتك تلقائياً لمجموعة «{$enrolledGroup->name_ar}»." : '.';
            $groupSuffixEn = $enrolledGroup ? " and added you to cohort \"{$enrolledGroup->name_en}\"." : '.';

            app(StudentNotificationService::class)->notify((int) $freshPayment->student_id, StudentNotificationType::GROUP_ENROLLMENT_STATUS, [
                'title_ar' => 'تم قبول تسجيلك في المقرر 🎉',
                'title_en' => 'Course Enrollment Approved 🎉',
                'body_ar' => "وافق المعلم أ/ {$teacher->name} على طلب تسجيلك في مقرر «{$courseTitle}»{$groupSuffixAr} يمكنك الآن بدء مشاهدة الحصص.",
                'body_en' => "Teacher {$teacher->name} approved your enrollment in \"{$courseTitle}\"{$groupSuffixEn}",
                'action_url' => '/student/courses',
                'actor_name' => $teacher->name,
                'priority' => 'high',
                'metadata' => [
                    'paymentUuid' => $freshPayment->uuid,
                    'courseUuid' => $freshPayment->course?->uuid,
                    'groupUuid' => $enrolledGroup?->uuid,
                ],
                'dedupe_key' => "s:course-approved:{$freshPayment->id}",
            ]);
        }

        $this->logSecurityEvent(
            'teacher.direct_payment_confirmed',
            [
                'teacher_id' => $teacher->id,
                'payment_uuid' => $freshPayment->uuid,
                'reference_num' => $freshPayment->reference_num,
                'amount_egp' => $freshPayment->amount_egp,
                'student_id' => $freshPayment->student_id,
                'study_group_id' => $freshPayment->study_group_id,
            ],
            'info',
            $freshPayment
        );

        return $freshPayment;
    }

    public function rejectDirectPayment(User $teacher, string $uuid, ?string $reason = null): StudentDirectPayment
    {
        /** @var StudentDirectPayment|null $payment */
        $payment = $this->paymentRepository->findByUuidForTeacher($uuid, $teacher->id);

        if (! $payment) {
            $this->logSecurityEvent(
                'teacher.idor_attempt_blocked',
                [
                    'target_type' => 'StudentDirectPayment',
                    'target_uuid' => $uuid,
                    'actor_id' => $teacher->id,
                    'action' => 'reject',
                ],
                'warning'
            );

            throw (new ModelNotFoundException)->setModel(StudentDirectPayment::class, [$uuid]);
        }

        // SECURITY: Paid direct payments require the teacher.plan:financials entitlement
        if ((float) $payment->amount_egp > 0) {
            $hasFinancials = app(TeacherBillingService::class)
                ->resolveActivePlanTier($teacher)
                ->meets(TeacherPlanTier::requiredTierForFeature('financials'));
            if (! $hasFinancials) {
                throw new AuthorizationException(__('messages.forbidden'));
            }
        }

        $isFree = (float) $payment->amount_egp <= 0;
        $cleanReason = trim(strip_tags((string) ($reason ?? '')));
        $finalReason = $cleanReason !== ''
            ? $cleanReason
            : ($isFree
                ? 'لم يتم قبول طلب التسجيل في المقرر من قبل المعلم.'
                : 'تم رفض التحويل لعدم مطابقة بيانات الإيصال أو نقص المبلغ');

        DB::transaction(function () use ($payment, $finalReason): void {
            /** @var StudentDirectPayment $lockedPayment */
            $lockedPayment = StudentDirectPayment::where('id', $payment->id)->lockForUpdate()->firstOrFail();

            if ($lockedPayment->status !== DirectPaymentStatus::PENDING) {
                throw ValidationException::withMessages([
                    'status' => ['لا يمكن رفض هذه الدفعة لأنها لم تعد في حالة قيد المراجعة.'],
                ]);
            }

            $lockedPayment->update([
                'status' => DirectPaymentStatus::REJECTED,
                'rejection_reason' => $finalReason,
            ]);
        });

        $freshPayment = $payment->fresh(['student', 'course', 'studyGroup']);

        if ($freshPayment->student) {
            $courseTitle = $freshPayment->course?->title_ar ?: ($freshPayment->course_name_ar ?: 'المقرر الدراسي');

            app(StudentNotificationService::class)->notify((int) $freshPayment->student_id, StudentNotificationType::GROUP_ENROLLMENT_STATUS, [
                'title_ar' => 'تحديث بخصوص طلب التسجيل في المقرر',
                'title_en' => 'Course Enrollment Request Update',
                'body_ar' => "تم رفض طلب تسجيلك في مقرر «{$courseTitle}» من قبل أ/ {$teacher->name}. السبب: {$finalReason}",
                'body_en' => "Your enrollment request for \"{$courseTitle}\" was declined by {$teacher->name}. Reason: {$finalReason}",
                'action_url' => '/student/courses',
                'actor_name' => $teacher->name,
                'priority' => 'normal',
                'metadata' => [
                    'paymentUuid' => $freshPayment->uuid,
                    'courseUuid' => $freshPayment->course?->uuid,
                    'reason' => $finalReason,
                ],
                'dedupe_key' => "s:course-rejected:{$freshPayment->id}",
            ]);
        }

        $this->logSecurityEvent(
            'teacher.direct_payment_rejected',
            [
                'teacher_id' => $teacher->id,
                'payment_uuid' => $freshPayment->uuid,
                'reference_num' => $freshPayment->reference_num,
                'reason' => $finalReason,
            ],
            'warning',
            $freshPayment
        );

        return $freshPayment;
    }
}
