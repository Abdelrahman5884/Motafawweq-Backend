<?php

namespace App\Services\V1\Center;

use App\Enums\TeacherNotificationType;
use App\Enums\UserRole;
use App\Models\CenterBranch;
use App\Models\CenterConnectedUser;
use App\Models\CenterProfile;
use App\Models\CenterTeacher;
use App\Models\StudyGroup;
use App\Models\User;
use App\Services\BaseService;
use App\Services\V1\Teacher\TeacherNotificationService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;

class CenterTeacherService extends BaseService
{
    public function __construct(
        protected CenterBranchService $branchService
    ) {}

    /**
     * List all teachers affiliated with the center.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listTeachers(User $center, array $filters = []): array
    {
        $query = CenterTeacher::forCenter($center->id)
            ->with([
                'branch:id,uuid,name_ar,name_en',
                'teacherUser:id,name,email,phone,avatar',
            ])
            ->withCount(['studyGroups as enrolled_groups_count' => fn ($q) => $q->where('status', 'active')])
            ->orderByDesc('created_at');

        if (! empty($filters['branch_id']) && $filters['branch_id'] !== 'all') {
            if ($filters['branch_id'] === 'main') {
                $query->whereNull('branch_id');
            } else {
                $branch = $this->branchService->findOwnedBranch($center, (string) $filters['branch_id']);
                $query->where('branch_id', $branch->id);
            }
        }

        if (! empty($filters['status'])) {
            $query->where('status', trim((string) $filters['status']));
        }

        if (! empty($filters['search'])) {
            $q = trim((string) $filters['search']);
            $query->where(function ($sub) use ($q) {
                $sub->where('name_ar', 'like', "%{$q}%")
                    ->orWhere('name_en', 'like', "%{$q}%")
                    ->orWhere('subject_ar', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%");
            });
        }

        return $query->get()
            ->map(fn (CenterTeacher $t) => $this->formatTeacher($t))
            ->values()
            ->all();
    }

    /**
     * Find a center teacher by UUID and strictly enforce center ownership.
     */
    public function findOwnedTeacher(User $center, string $uuid): CenterTeacher
    {
        /** @var CenterTeacher|null $teacher */
        $teacher = CenterTeacher::where('uuid', $uuid)
            ->with(['branch', 'teacherUser:id,name,email,phone,avatar'])
            ->withCount(['studyGroups as enrolled_groups_count' => fn ($q) => $q->where('status', 'active')])
            ->first();

        if (! $teacher) {
            throw (new ModelNotFoundException)->setModel(CenterTeacher::class, [$uuid]);
        }

        $teacher->assertOwnedByCenter($center);

        return $teacher;
    }

    /**
     * Add & accredit a teacher for the center, auto-linking existing platform accounts when matched.
     *
     * @return array<string, mixed>
     */
    public function createTeacher(User $center, array $data): array
    {
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $phone = isset($data['phone']) ? trim(strip_tags((string) $data['phone'])) : null;

        // Prevent active duplicate email within the same center
        $duplicate = CenterTeacher::forCenter($center->id)
            ->whereRaw('LOWER(email) = ?', [$email])
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'email' => [__('messages.center.teacher_email_duplicate')],
            ]);
        }

        $branchId = $this->resolveOwnedBranchId($center, $data['branch_id'] ?? $data['branchId'] ?? null);
        $defaultRate = (float) (CenterProfile::where('user_id', $center->id)->value('default_teacher_settlement_rate') ?? 0.75);
        $settlementRate = isset($data['settlement_rate'])
            ? max(0.05, min(0.95, (float) $data['settlement_rate']))
            : $defaultRate;

        // Auto-link to existing platform Teacher User if email or phone matches
        $linkedUser = User::where('role', UserRole::TEACHER->value)
            ->where(function ($q) use ($email, $phone) {
                $q->whereRaw('LOWER(email) = ?', [$email]);
                if ($phone) {
                    $q->orWhere('phone', $phone);
                }
            })
            ->first();

        $tokenPair = CenterTeacher::generateActivationToken();

        $teacher = $this->transaction(function () use ($center, $branchId, $linkedUser, $email, $phone, $settlementRate, $tokenPair, $data) {
            $nameAr = trim(strip_tags((string) ($data['name_ar'] ?? $data['nameAr'] ?? '')));
            $nameEn = trim(strip_tags((string) ($data['name_en'] ?? $data['nameEn'] ?? $nameAr)));
            $subjectAr = trim(strip_tags((string) ($data['subject_ar'] ?? $data['subjectAr'] ?? 'مادة دراسية')));
            $subjectEn = trim(strip_tags((string) ($data['subject_en'] ?? $data['subjectEn'] ?? $subjectAr)));

            $isPlatformTeacher = $linkedUser !== null;

            /** @var CenterTeacher $created */
            $created = CenterTeacher::create([
                'center_id' => $center->id,
                'branch_id' => $branchId,
                'teacher_user_id' => $linkedUser?->id,
                'name_ar' => $nameAr,
                'name_en' => $nameEn,
                'subject_ar' => $subjectAr,
                'subject_en' => $subjectEn,
                'phone' => $phone,
                'email' => $email,
                'settlement_rate' => $settlementRate,
                // Platform teachers MUST explicitly approve the invitation from their own account
                'status' => $isPlatformTeacher ? 'invited' : 'active',
                'invite_token_hash' => $tokenPair['hash'],
                'invite_sent_at' => now(),
                'activated_at' => null,
            ]);

            if ($isPlatformTeacher) {
                CenterConnectedUser::firstOrCreate(
                    [
                        'center_id' => $center->id,
                        'user_id' => $linkedUser->id,
                    ],
                    [
                        'branch_id' => $branchId,
                        'connected_role' => UserRole::TEACHER->value,
                        'connected_by' => $center->id,
                        'connected_at' => now(),
                    ]
                );
            }

            $this->logSecurityEvent('center.teacher.created', [
                'center_teacher_uuid' => $created->uuid,
                'email' => $email,
                'linked_user_id' => $linkedUser?->id,
                'awaiting_teacher_approval' => $isPlatformTeacher,
            ], 'info', $created);

            return $created->load(['branch', 'teacherUser:id,name,email,phone,avatar']);
        });

        $formatted = $this->formatTeacher($teacher);
        $formatted['activationLink'] = $this->buildActivationUrl($tokenPair['plain']);

        // T12: Notify platform teacher when an educational center sends a collaboration invite
        if ($teacher->teacher_user_id) {
            $centerProfile = CenterProfile::where('user_id', $center->id)->first();
            $centerNameAr = $centerProfile?->name_ar ?: $center->name;
            $centerNameEn = $centerProfile?->name_en ?: $center->name;
            $ratePct = (int) round((float) $teacher->settlement_rate * 100);
            app(TeacherNotificationService::class)->notify((int) $teacher->teacher_user_id, TeacherNotificationType::CENTER_INVITATION_RECEIVED, [
                'title_ar' => 'دعوة انضمام جديدة من سنتر تعليمي',
                'title_en' => 'New Educational Center Invitation',
                'body_ar' => "دعاك سنتر «{$centerNameAr}» للانضمام والتدريس عبر مجموعاته (نسبة التسوية {$ratePct}%). يمكنك القبول أو الرفض من لوحتك.",
                'body_en' => "\"{$centerNameEn}\" invited you to teach on their center schedule ({$ratePct}% share). Review and respond now.",
                'action_url' => '/teacher/classes',
                'actor_name' => $centerNameAr,
                'priority' => 'urgent',
                'metadata' => ['centerTeacherUuid' => $teacher->uuid, 'centerId' => $center->id],
                'dedupe_key' => "t12:cinv:{$teacher->id}",
            ]);
        }

        return $formatted;
    }

    /**
     * Update an affiliated center teacher's profile, branch, settlement rate, or status.
     *
     * @return array<string, mixed>
     */
    public function updateTeacher(User $center, string $uuid, array $data): array
    {
        $teacher = $this->findOwnedTeacher($center, $uuid);

        $hasBranchInput = array_key_exists('branch_id', $data) || array_key_exists('branchId', $data);
        $branchId = $hasBranchInput
            ? $this->resolveOwnedBranchId($center, $data['branch_id'] ?? $data['branchId'])
            : null;

        if (isset($data['email'])) {
            $newEmail = strtolower(trim((string) $data['email']));
            if ($newEmail !== strtolower((string) $teacher->email)) {
                $exists = CenterTeacher::forCenter($center->id)
                    ->where('id', '!=', $teacher->id)
                    ->whereRaw('LOWER(email) = ?', [$newEmail])
                    ->exists();
                if ($exists) {
                    throw ValidationException::withMessages([
                        'email' => [__('messages.center.teacher_email_duplicate')],
                    ]);
                }
            }
        }

        $updated = $this->transaction(function () use ($teacher, $data, $hasBranchInput, $branchId) {
            $payload = [];

            if ($hasBranchInput) {
                $payload['branch_id'] = $branchId;
            }
            if (array_key_exists('name_ar', $data) || array_key_exists('nameAr', $data)) {
                $payload['name_ar'] = trim(strip_tags((string) ($data['name_ar'] ?? $data['nameAr'])));
            }
            if (array_key_exists('name_en', $data) || array_key_exists('nameEn', $data)) {
                $payload['name_en'] = trim(strip_tags((string) ($data['name_en'] ?? $data['nameEn'])));
            }
            if (array_key_exists('subject_ar', $data) || array_key_exists('subjectAr', $data)) {
                $payload['subject_ar'] = trim(strip_tags((string) ($data['subject_ar'] ?? $data['subjectAr'])));
            }
            if (array_key_exists('subject_en', $data) || array_key_exists('subjectEn', $data)) {
                $payload['subject_en'] = trim(strip_tags((string) ($data['subject_en'] ?? $data['subjectEn'])));
            }
            if (array_key_exists('phone', $data)) {
                $payload['phone'] = trim(strip_tags((string) $data['phone']));
            }
            if (array_key_exists('email', $data)) {
                $payload['email'] = strtolower(trim((string) $data['email']));
            }
            if (array_key_exists('settlement_rate', $data) || array_key_exists('settlementRate', $data)) {
                $payload['settlement_rate'] = max(0.05, min(0.95, (float) ($data['settlement_rate'] ?? $data['settlementRate'])));
            }
            if (array_key_exists('status', $data) && in_array($data['status'], ['active', 'invited', 'suspended'], true)) {
                $isUnapprovedPlatformTeacher = $teacher->teacher_user_id !== null
                    && ($teacher->activated_at === null || in_array($teacher->status, ['invited', 'declined'], true));

                if ($isUnapprovedPlatformTeacher && in_array($data['status'], ['active', 'suspended'], true)) {
                    throw ValidationException::withMessages([
                        'status' => ['لا يمكن تفعيل معلم مسجل بالمنصة قبل موافقته على الدعوة من حسابه.'],
                    ]);
                }

                $payload['status'] = $data['status'];
            }

            if (! empty($payload)) {
                $teacher->update($payload);
            }

            if (isset($payload['name_ar'])) {
                StudyGroup::where('center_id', $teacher->center_id)
                    ->where('center_teacher_id', $teacher->id)
                    ->update(['teacher_name_override' => $payload['name_ar']]);
            }

            $this->logSecurityEvent('center.teacher.updated', [
                'center_teacher_uuid' => $teacher->uuid,
                'changes' => array_keys($payload),
            ], 'info', $teacher);

            return $teacher->fresh(['branch', 'teacherUser:id,name,email,phone,avatar'])
                ?->loadCount(['studyGroups as enrolled_groups_count' => fn ($q) => $q->where('status', 'active')]) ?? $teacher;
        });

        return $this->formatTeacher($updated);
    }

    /**
     * Soft-delete a teacher affiliation from the center.
     */
    public function deleteTeacher(User $center, string $uuid): bool
    {
        $teacher = $this->findOwnedTeacher($center, $uuid);

        return $this->transaction(function () use ($teacher) {
            $tUuid = $teacher->uuid;
            $tName = $teacher->name_ar;
            $centerId = $teacher->center_id;
            $linkedUserId = $teacher->teacher_user_id;

            $teacher->delete();

            if ($linkedUserId) {
                CenterConnectedUser::where('center_id', $centerId)
                    ->where('user_id', $linkedUserId)
                    ->delete();
            }

            $this->logSecurityEvent('center.teacher.deleted', [
                'center_teacher_uuid' => $tUuid,
                'name_ar' => $tName,
            ], 'warning', $teacher);

            return true;
        });
    }

    /**
     * Rotate activation token and resend invitation link for an affiliated teacher.
     *
     * @return array<string, mixed>
     */
    public function resendInvite(User $center, string $uuid): array
    {
        $teacher = $this->findOwnedTeacher($center, $uuid);
        $tokenPair = CenterTeacher::generateActivationToken();

        $updates = [
            'invite_token_hash' => $tokenPair['hash'],
            'invite_sent_at' => now(),
        ];

        // If a platform teacher previously declined, re-inviting moves them back to pending approval
        if ($teacher->teacher_user_id !== null && $teacher->status === 'declined') {
            $updates['status'] = 'invited';

            CenterConnectedUser::firstOrCreate(
                [
                    'center_id' => $center->id,
                    'user_id' => $teacher->teacher_user_id,
                ],
                [
                    'branch_id' => $teacher->branch_id,
                    'connected_role' => UserRole::TEACHER->value,
                    'connected_by' => $center->id,
                    'connected_at' => now(),
                ]
            );
        }

        $teacher->update($updates);

        $activationLink = $this->buildActivationUrl($tokenPair['plain']);

        $this->logSecurityEvent('center.teacher.invite_resent', [
            'center_teacher_uuid' => $teacher->uuid,
            'email' => $teacher->email,
        ], 'info', $teacher);

        // T12: Notify platform teacher when a center resends an invitation
        if ($teacher->teacher_user_id) {
            $centerProfile = CenterProfile::where('user_id', $center->id)->first();
            $centerNameAr = $centerProfile?->name_ar ?: $center->name;
            $centerNameEn = $centerProfile?->name_en ?: $center->name;
            app(TeacherNotificationService::class)->notify((int) $teacher->teacher_user_id, TeacherNotificationType::CENTER_INVITATION_RECEIVED, [
                'title_ar' => 'تذكير بدعوة انضمام من سنتر تعليمي',
                'title_en' => 'Educational Center Invitation Resent',
                'body_ar' => "أعاد سنتر «{$centerNameAr}» إرسال دعوتك للانضمام إلى هيئة التدريس. راجع الدعوة للقبول أو الاعتذار.",
                'body_en' => "\"{$centerNameEn}\" resent your invitation to join their teaching roster.",
                'action_url' => '/teacher/classes',
                'actor_name' => $centerNameAr,
                'priority' => 'urgent',
                'metadata' => ['centerTeacherUuid' => $teacher->uuid, 'centerId' => $center->id, 'resent' => true],
            ]);
        }

        return [
            'teacherId' => $teacher->uuid,
            'email' => $teacher->email,
            'status' => $teacher->fresh()->status,
            'activationLink' => $activationLink,
            'inviteSentAt' => $teacher->invite_sent_at?->toIso8601String(),
        ];
    }

    /**
     * Format a CenterTeacher for API responses (never exposing invite_token_hash).
     *
     * @return array<string, mixed>
     */
    public function formatTeacher(CenterTeacher $teacher): array
    {
        $isPlatformLinked = $teacher->teacher_user_id !== null;
        $statusAr = match ($teacher->status) {
            'active' => $isPlatformLinked ? 'معتمد ونشط بالمنصة' : 'نشط بالسنتر',
            'invited' => $isPlatformLinked ? 'بانتظار موافقة المعلم' : 'بانتظار التفعيل',
            'declined' => 'رفض المعلم الدعوة',
            'suspended' => 'موقوف مؤقتاً',
            default => 'نشط',
        };

        $hidePendingContact = $isPlatformLinked && ($teacher->activated_at === null || $teacher->status !== 'active');
        $rawPhone = (string) ($teacher->phone ?? '');
        $safePhone = $hidePendingContact && $rawPhone !== ''
            ? (mb_strlen($rawPhone) > 6 ? mb_substr($rawPhone, 0, 3).'****'.mb_substr($rawPhone, -3) : '****')
            : $rawPhone;
        $safeEmail = $hidePendingContact ? '' : $teacher->email;

        return [
            'id' => $teacher->uuid,
            'uuid' => $teacher->uuid,
            'teacherUserId' => $teacher->teacher_user_id,
            'nameAr' => $teacher->name_ar,
            'nameEn' => $teacher->name_en ?: $teacher->name_ar,
            'subjectAr' => $teacher->subject_ar,
            'subjectEn' => $teacher->subject_en ?: $teacher->subject_ar,
            'phone' => $safePhone,
            'email' => $safeEmail,
            'branchId' => $teacher->branch?->uuid,
            'branchNameAr' => $teacher->branch?->name_ar ?? 'الفرع الرئيسي',
            'settlementRate' => (float) $teacher->settlement_rate,
            'status' => $teacher->status,
            'statusAr' => $statusAr,
            'awaitingTeacherApproval' => $isPlatformLinked && $teacher->status === 'invited',
            'inviteSent' => $teacher->invite_sent_at !== null,
            'inviteSentAt' => $teacher->invite_sent_at?->toIso8601String(),
            'isPlatformLinked' => $isPlatformLinked,
            'avatar' => $teacher->teacherUser?->avatar,
            'enrolledGroupsCount' => (int) ($teacher->enrolled_groups_count ?? 0),
            'createdAt' => $teacher->created_at?->toDateString(),
        ];
    }

    protected function buildActivationUrl(string $plainToken): string
    {
        $base = rtrim((string) config('app.frontend_url', config('app.url', 'https://motafawweq.edu.eg')), '/');

        return "{$base}/teacher/activate?token={$plainToken}";
    }

    protected function resolveOwnedBranchId(User $center, mixed $branchUuid): ?int
    {
        if (empty($branchUuid) || $branchUuid === 'all' || $branchUuid === 'main') {
            return CenterBranch::forCenter($center->id)->orderByDesc('is_main')->value('id');
        }

        /** @var CenterBranch|null $branch */
        $branch = CenterBranch::where('uuid', (string) $branchUuid)->first();
        if (! $branch) {
            throw ValidationException::withMessages([
                'branch_id' => [__('messages.center.branch_not_found')],
            ]);
        }

        $branch->assertOwnedByCenter($center);

        return $branch->id;
    }
}
