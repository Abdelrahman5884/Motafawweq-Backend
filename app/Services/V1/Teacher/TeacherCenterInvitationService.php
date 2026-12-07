<?php

namespace App\Services\V1\Teacher;

use App\Enums\CenterNotificationType;
use App\Enums\UserRole;
use App\Models\CenterConnectedUser;
use App\Models\CenterProfile;
use App\Models\CenterTeacher;
use App\Models\StudyGroup;
use App\Models\User;
use App\Services\BaseService;
use App\Services\V1\Center\CenterNotificationService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;

class TeacherCenterInvitationService extends BaseService
{
    /**
     * List incoming pending center invitations and active center affiliations for the authenticated teacher.
     *
     * @return array{invitations: array<int, array<string, mixed>>, activeCenters: array<int, array<string, mixed>>}
     */
    public function listForTeacher(User $teacher): array
    {
        $records = CenterTeacher::query()
            ->where('teacher_user_id', $teacher->id)
            ->whereIn('status', ['invited', 'active'])
            ->with([
                'branch:id,uuid,name_ar,name_en',
            ])
            ->orderByDesc('invite_sent_at')
            ->orderByDesc('created_at')
            ->get();

        $centerIds = $records->pluck('center_id')->unique()->values()->all();

        $centerUsers = User::whereIn('id', $centerIds)
            ->get(['id', 'name', 'email', 'phone', 'avatar'])
            ->keyBy('id');

        $centerProfiles = CenterProfile::whereIn('user_id', $centerIds)
            ->get(['user_id', 'name_ar', 'name_en', 'phone', 'address_ar', 'logo_url', 'is_verified_center'])
            ->keyBy('user_id');

        $invitations = [];
        $activeCenters = [];

        foreach ($records as $record) {
            $formatted = $this->formatInvitation(
                $record,
                $centerUsers->get($record->center_id),
                $centerProfiles->get($record->center_id)
            );

            if ($record->status === 'invited') {
                $invitations[] = $formatted;
            } else {
                $activeCenters[] = $formatted;
            }
        }

        return [
            'invitations' => $invitations,
            'activeCenters' => $activeCenters,
        ];
    }

    /**
     * Accept a pending center invitation as the invited platform teacher.
     *
     * @return array<string, mixed>
     */
    public function acceptInvitation(User $teacher, string $uuid): array
    {
        $record = $this->findOwnedInvitation($teacher, $uuid);

        if ($record->status === 'active') {
            return $this->loadAndFormat($record);
        }

        if ($record->status !== 'invited') {
            throw ValidationException::withMessages([
                'invitation' => ['لم تعد هذه الدعوة متاحة للقبول.'],
            ]);
        }

        $updated = $this->transaction(function () use ($teacher, $record) {
            $record->update([
                'status' => 'active',
                'activated_at' => now(),
            ]);

            CenterConnectedUser::updateOrCreate(
                [
                    'center_id' => $record->center_id,
                    'user_id' => $teacher->id,
                ],
                [
                    'branch_id' => $record->branch_id,
                    'connected_role' => UserRole::TEACHER->value,
                    'connected_by' => $record->center_id,
                    'connected_at' => now(),
                ]
            );

            // Sync any Center study groups already assigned to this CenterTeacher record
            StudyGroup::where('center_id', $record->center_id)
                ->where('center_teacher_id', $record->id)
                ->update(['teacher_id' => $teacher->id]);

            $this->logSecurityEvent('teacher.center_invitation.accepted', [
                'center_teacher_uuid' => $record->uuid,
                'center_id' => $record->center_id,
                'teacher_user_id' => $teacher->id,
            ], 'info', $record);

            return $record->fresh(['branch:id,uuid,name_ar,name_en']);
        });

        // C5: Notify educational center when invited platform teacher accepts the collaboration invite
        app(CenterNotificationService::class)->notify((int) $updated->center_id, CenterNotificationType::TEACHER_INVITATION_RESPONSE, [
            'title_ar' => 'قبول معلم لدعوة الانضمام للسنتر ✅',
            'title_en' => 'Teacher Accepted Center Invitation ✅',
            'body_ar' => "وافق أ/ {$teacher->name} على دعوة الانضمام وأصبح الآن معلماً نشطاً ومعتمداً في شبكة السنتر.",
            'body_en' => "{$teacher->name} accepted your invitation and is now an active teacher in your center.",
            'action_url' => '/center/operations',
            'actor_name' => $teacher->name,
            'priority' => 'urgent',
            'metadata' => ['centerTeacherUuid' => $updated->uuid, 'response' => 'accepted'],
            'dedupe_key' => "c5:tchr-acc:{$updated->id}",
        ]);

        return $this->loadAndFormat($updated);
    }

    /**
     * Decline a pending center invitation as the invited platform teacher.
     *
     * @return array<string, mixed>
     */
    public function declineInvitation(User $teacher, string $uuid): array
    {
        $record = $this->findOwnedInvitation($teacher, $uuid);

        if ($record->status === 'declined') {
            return $this->loadAndFormat($record);
        }

        if ($record->status !== 'invited') {
            throw ValidationException::withMessages([
                'invitation' => ['لا يمكن رفض دعوة غير معلقة.'],
            ]);
        }

        $updated = $this->transaction(function () use ($teacher, $record) {
            $record->update([
                'status' => 'declined',
                'activated_at' => null,
            ]);

            CenterConnectedUser::where('center_id', $record->center_id)
                ->where('user_id', $teacher->id)
                ->delete();

            $this->logSecurityEvent('teacher.center_invitation.declined', [
                'center_teacher_uuid' => $record->uuid,
                'center_id' => $record->center_id,
                'teacher_user_id' => $teacher->id,
            ], 'info', $record);

            return $record->fresh(['branch:id,uuid,name_ar,name_en']);
        });

        // C5: Notify educational center when invited platform teacher declines the invitation
        app(CenterNotificationService::class)->notify((int) $updated->center_id, CenterNotificationType::TEACHER_INVITATION_RESPONSE, [
            'title_ar' => 'اعتذار معلم عن دعوة الانضمام للسنتر',
            'title_en' => 'Teacher Declined Center Invitation',
            'body_ar' => "اعتذر أ/ {$teacher->name} عن دعوة الانضمام إلى هيئة التدريس بالسنتر. يمكنك إعادة التواصل لاحقاً.",
            'body_en' => "{$teacher->name} declined your invitation to join your center faculty.",
            'action_url' => '/center/operations',
            'actor_name' => $teacher->name,
            'priority' => 'urgent',
            'metadata' => ['centerTeacherUuid' => $updated->uuid, 'response' => 'declined'],
            'dedupe_key' => "c5:tchr-dec:{$updated->id}",
        ]);

        return $this->loadAndFormat($updated);
    }

    protected function findOwnedInvitation(User $teacher, string $uuid): CenterTeacher
    {
        /** @var CenterTeacher|null $record */
        $record = CenterTeacher::where('uuid', $uuid)
            ->where('teacher_user_id', $teacher->id)
            ->with(['branch:id,uuid,name_ar,name_en'])
            ->first();

        if (! $record) {
            throw (new ModelNotFoundException)->setModel(CenterTeacher::class, [$uuid]);
        }

        return $record;
    }

    /**
     * @return array<string, mixed>
     */
    protected function loadAndFormat(CenterTeacher $record): array
    {
        $centerUser = User::find($record->center_id, ['id', 'name', 'email', 'phone', 'avatar']);
        $centerProfile = CenterProfile::where('user_id', $record->center_id)
            ->first(['user_id', 'name_ar', 'name_en', 'phone', 'address_ar', 'logo_url', 'is_verified_center']);

        return $this->formatInvitation($record, $centerUser, $centerProfile);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatInvitation(CenterTeacher $record, ?User $centerUser, ?CenterProfile $profile): array
    {
        $centerNameAr = $profile?->name_ar ?: ($centerUser?->name ?: 'السنتر التعليمي');
        $centerNameEn = $profile?->name_en ?: $centerNameAr;
        $centerAvatar = $centerUser?->avatar ?: $profile?->logo_url;

        return [
            'id' => $record->uuid,
            'uuid' => $record->uuid,
            'centerId' => $record->center_id,
            'centerNameAr' => $centerNameAr,
            'centerNameEn' => $centerNameEn,
            'centerAvatar' => $centerAvatar,
            'centerPhone' => $profile?->phone ?: ($centerUser?->phone ?? ''),
            'centerAddress' => $profile?->address_ar ?? '',
            'isVerifiedCenter' => (bool) ($profile?->is_verified_center ?? false),
            'branchNameAr' => $record->branch?->name_ar ?? 'الفرع الرئيسي',
            'subjectAr' => $record->subject_ar,
            'settlementRate' => (float) $record->settlement_rate,
            'settlementPercent' => (int) round(((float) $record->settlement_rate) * 100),
            'status' => $record->status,
            'inviteSentAt' => ($record->invite_sent_at ?? $record->created_at)?->toIso8601String(),
            'activatedAt' => $record->activated_at?->toIso8601String(),
        ];
    }
}
