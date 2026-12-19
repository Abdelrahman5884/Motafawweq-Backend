<?php

namespace App\Http\Requests\V1\Teacher;

use App\Enums\HomeworkType;
use App\Http\Requests\BaseApiRequest;
use Illuminate\Validation\Rule;

class UpdateHomeworkRequest extends BaseApiRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isTeacher();
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $titleAr = $this->input('title_ar') ?? $this->input('titleAr');
        $courseId = $this->input('course_id') ?? $this->input('courseId');
        $courseTitleAr = $this->input('course_title_ar') ?? $this->input('courseTitleAr');
        $lessonId = $this->input('lesson_id') ?? $this->input('lessonId');
        $lessonTitleAr = $this->input('lesson_title_ar') ?? $this->input('lessonTitleAr');
        $studyGroupId = $this->input('study_group_id') ?? $this->input('studyGroupId');
        $targetLocationId = $this->input('target_location_id') ?? $this->input('targetLocationId');
        $targetLocationAr = $this->input('target_location_ar') ?? $this->input('targetLocationAr');
        $type = $this->input('type');
        $textContent = $this->input('text_content') ?? $this->input('textContent');
        $dueDate = $this->input('due_date') ?? $this->input('dueDate');
        $dueTime = $this->input('due_time') ?? $this->input('dueTime');
        $maxGrade = $this->input('max_grade') ?? $this->input('maxGrade');
        $totalAssigned = $this->input('total_assigned') ?? $this->input('totalAssigned');
        $removeAttachment = $this->input('remove_attachment') ?? $this->input('removeAttachment');

        $merged = [];
        if ($titleAr !== null) {
            $merged['title_ar'] = trim(strip_tags((string) $titleAr));
        }
        if ($this->has('course_id') || $this->has('courseId')) {
            $merged['course_id'] = $courseId ?: null;
        }
        if ($courseTitleAr !== null) {
            $merged['course_title_ar'] = trim(strip_tags((string) $courseTitleAr));
        }
        if ($this->has('lesson_id') || $this->has('lessonId')) {
            $merged['lesson_id'] = $lessonId ?: null;
        }
        if ($lessonTitleAr !== null) {
            $merged['lesson_title_ar'] = trim(strip_tags((string) $lessonTitleAr));
        }
        if ($this->has('study_group_id') || $this->has('studyGroupId')) {
            $merged['study_group_id'] = $studyGroupId ? trim((string) $studyGroupId) : null;
        }
        if ($targetLocationId !== null) {
            $merged['target_location_id'] = trim((string) $targetLocationId);
        }
        if ($targetLocationAr !== null) {
            $merged['target_location_ar'] = trim(strip_tags((string) $targetLocationAr));
        }
        if ($type !== null) {
            $merged['type'] = strtolower(trim((string) $type));
        }
        if ($textContent !== null) {
            $merged['text_content'] = trim((string) $textContent);
        }
        if ($this->has('due_date') || $this->has('dueDate')) {
            $merged['due_date'] = $dueDate !== '' ? $dueDate : null;
        }
        if ($dueTime !== null) {
            $merged['due_time'] = trim((string) $dueTime);
        }
        if ($maxGrade !== null) {
            $merged['max_grade'] = (int) $maxGrade;
        }
        if ($totalAssigned !== null) {
            $merged['total_assigned'] = (int) $totalAssigned;
        }
        if ($removeAttachment !== null) {
            $merged['remove_attachment'] = filter_var($removeAttachment, FILTER_VALIDATE_BOOLEAN);
        }

        if (! empty($merged)) {
            $this->merge($merged);
        }
    }

    public function rules(): array
    {
        return [
            'title_ar' => ['sometimes', 'required', 'string', 'min:3', 'max:250'],
            'course_id' => ['nullable'],
            'course_title_ar' => ['nullable', 'string', 'max:200'],
            'lesson_id' => ['nullable'],
            'lesson_title_ar' => ['nullable', 'string', 'max:200'],
            'study_group_id' => ['nullable', 'string', 'max:64'],
            'target_location_id' => ['nullable', 'string', 'max:64'],
            'target_location_ar' => ['nullable', 'string', 'max:150'],
            'type' => ['nullable', 'string', Rule::in(HomeworkType::values())],
            'text_content' => ['nullable', 'string'],
            'due_date' => ['nullable', 'date'],
            'due_time' => ['nullable', 'string', 'max:10'],
            'max_grade' => ['nullable', 'numeric', 'min:1', 'max:500'],
            'total_assigned' => ['nullable', 'integer', 'min:0'],
            'remove_attachment' => ['nullable', 'boolean'],
            'file' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg,webp', 'max:25600'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg,webp', 'max:25600'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title_ar.required' => __('messages.validation_friendly.homework_title_required'),
            'title_ar.min' => __('messages.validation_friendly.homework_title_min'),
            'title_ar.max' => __('messages.validation_friendly.homework_title_max'),
            'max_grade.min' => __('messages.validation_friendly.homework_max_grade_range'),
            'max_grade.max' => __('messages.validation_friendly.homework_max_grade_range'),
        ];
    }
}
