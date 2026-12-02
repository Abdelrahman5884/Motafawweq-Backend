<?php

namespace App\Http\Requests\V1\Teacher;

use App\Enums\LessonMediaMode;
use App\Enums\LessonStatus;
use App\Http\Requests\BaseApiRequest;
use Illuminate\Validation\Rule;

class StoreTeacherLessonRequest extends BaseApiRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isTeacher();
    }

    protected function prepareForValidation(): void
    {
        $titleAr = $this->input('title_ar') ?? $this->input('titleAr') ?? $this->input('title');
        $courseId = $this->input('course_id')
            ?? $this->input('courseId')
            ?? $this->input('course_uuid')
            ?? $this->input('courseUuid');

        $merged = [];
        if ($titleAr !== null) {
            $merged['title_ar'] = trim(strip_tags((string) $titleAr));
        }
        if ($courseId !== null && trim((string) $courseId) !== '') {
            $merged['course_id'] = trim((string) $courseId);
        }

        if (! empty($merged)) {
            $this->merge($merged);
        }
    }

    public function rules(): array
    {
        return [
            'title_ar' => ['required', 'string', 'min:3', 'max:220'],
            'title' => ['nullable', 'string', 'max:220'],
            'titleAr' => ['nullable', 'string', 'max:220'],
            'titleEn' => ['nullable', 'string', 'max:220'],
            'title_en' => ['nullable', 'string', 'max:220'],
            'description' => ['nullable', 'string', 'max:4000'],
            'descriptionAr' => ['nullable', 'string', 'max:4000'],
            'description_ar' => ['nullable', 'string', 'max:4000'],
            'descriptionEn' => ['nullable', 'string', 'max:4000'],
            'description_en' => ['nullable', 'string', 'max:4000'],
            'courseId' => ['nullable', 'uuid'],
            'course_id' => ['required', 'uuid'],
            'courseUuid' => ['nullable', 'uuid'],
            'course_uuid' => ['nullable', 'uuid'],
            'subject' => ['nullable', 'string', 'max:120'],
            'subjectAr' => ['nullable', 'string', 'max:120'],
            'subject_ar' => ['nullable', 'string', 'max:120'],
            'grade' => ['nullable', 'string', 'max:100'],
            'gradeAr' => ['nullable', 'string', 'max:100'],
            'grade_ar' => ['nullable', 'string', 'max:100'],
            'classGroup' => ['nullable', 'string', 'max:100'],
            'targetGroup' => ['nullable', 'string', 'max:100'],
            'target_group_code' => ['nullable', 'string', 'max:100'],
            'mode' => ['nullable', 'string', Rule::in(LessonMediaMode::values())],
            'media_mode' => ['nullable', 'string', Rule::in(LessonMediaMode::values())],
            'embedUrl' => ['nullable', 'string', 'max:500'],
            'embed_url' => ['nullable', 'string', 'max:500'],
            'videoUrl' => ['nullable', 'string', 'max:500'],
            'durationSeconds' => ['nullable', 'integer', 'min:0', 'max:86400'],
            'duration_seconds' => ['nullable', 'integer', 'min:0', 'max:86400'],
            'durationLabel' => ['nullable', 'string', 'max:40'],
            'duration_label' => ['nullable', 'string', 'max:40'],
            'aiFeatures' => ['nullable', 'array'],
            'ai_features_requested' => ['nullable', 'array'],
            'status' => ['nullable', 'string', Rule::in(LessonStatus::values())],
        ];
    }

    public function messages(): array
    {
        return [
            'course_id.required' => 'يجب اختيار مقرر دراسي أولاً قبل إنشاء الحصة.',
            'course_id.uuid' => 'المقرر الدراسي المختار غير صالح.',
        ];
    }
}
