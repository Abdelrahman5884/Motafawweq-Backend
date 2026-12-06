<?php

namespace App\Http\Resources\V1\Teacher;

use App\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

class StudentSearchResultResource extends BaseJsonResource
{
    /**
     * Transform a searchable student User into the payload for InviteStudentModal.jsx.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $parent = $this->relationLoaded('parents') ? $this->parents->first() : null;
        $profile = $this->relationLoaded('studentProfile') ? $this->studentProfile : null;

        $isOwnStudent = (bool) ($this->getAttribute('is_enrolled_with_teacher') ?? true);

        return [
            'id' => $this->id,
            'studentCode' => $isOwnStudent ? $this->student_code : null,
            'name' => $this->name,
            'nameAr' => $this->name,
            'nameEn' => $this->name,
            'phone' => $isOwnStudent ? $this->phone : null,
            'email' => $isOwnStudent ? $this->email : null,
            'parentNameAr' => $isOwnStudent ? ($parent?->name ?? '') : '',
            'parentPhone' => $isOwnStudent ? ($parent?->phone ?? '') : '',
            'gradeAr' => $profile?->grade_ar ?? '',
            'avatar' => $this->avatar ?: null,
        ];
    }
}
