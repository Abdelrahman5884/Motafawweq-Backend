<?php

namespace App\Http\Resources\V1\Teacher;

use App\Enums\JoinMethod;
use App\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

class PendingStudentResource extends BaseJsonResource
{
    /**
     * Transform the pending student request into the structure used by PendingStudentsTable.jsx.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $student = $this->student;
        $nameAr = $this->student_name_override ?: ($student?->name ?? 'طالب متفوق');
        $nameEn = $student?->name ?: $nameAr;
        $phone = $this->student_phone_override ?: ($student?->phone ?? '');
        $parentName = $this->parent_name_ar ?: '';
        $parentPhone = $this->parent_phone ?: '';

        $methodEnum = $this->join_method instanceof JoinMethod
            ? $this->join_method
            : JoinMethod::tryFrom((string) $this->join_method);

        // SECURITY (C-2): Mask unconsented student PII & secret student_code on unilateral teacher invitations
        $isUnconsentedInvite = $methodEnum === JoinMethod::TEACHER_INVITE;
        $safePhone = $isUnconsentedInvite && $phone !== ''
            ? (mb_strlen($phone) > 5 ? mb_substr($phone, 0, 3).'****'.mb_substr($phone, -2) : '****')
            : $phone;

        return [
            'id' => $this->uuid,
            'studentId' => $student?->id,
            'studentCode' => $isUnconsentedInvite ? null : $student?->student_code,
            'name' => $nameEn,
            'nameAr' => $nameAr,
            'email' => $isUnconsentedInvite ? '' : $student?->email,
            'phone' => $safePhone,
            'parentNameAr' => $parentName,
            'parentPhone' => $parentPhone,
            'method' => $methodEnum ? $methodEnum->labelAr() : 'كود الانضمام',
            'joinMethod' => $methodEnum ? $methodEnum->value : (string) $this->join_method,
            'requestedAt' => $this->formatDate($this->requested_at ?? $this->created_at),
            'avatar' => $student?->avatar ?: null,
        ];
    }
}
