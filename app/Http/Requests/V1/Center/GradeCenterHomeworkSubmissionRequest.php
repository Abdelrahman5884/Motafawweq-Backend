<?php

namespace App\Http\Requests\V1\Center;

use App\Http\Requests\BaseApiRequest;
use Illuminate\Validation\Rule;

class GradeCenterHomeworkSubmissionRequest extends BaseApiRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isCenter();
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $status = $this->input('status') ?? 'graded';
        $score = $this->input('score') ?? $this->input('grade_score') ?? $this->input('gradeScore');
        $feedbackAr = $this->input('feedback_ar')
            ?? $this->input('feedbackAr')
            ?? $this->input('teacher_feedback_ar')
            ?? $this->input('feedback');
        $assistantName = $this->input('assistant_name') ?? $this->input('assistantName');

        $merged = [
            'status' => strtolower(trim((string) $status)),
        ];

        if ($score !== null) {
            $merged['score'] = (float) $score;
        }

        if ($feedbackAr !== null) {
            $merged['feedback_ar'] = trim(strip_tags((string) $feedbackAr));
        }

        if ($assistantName !== null) {
            $cleanedAssistant = trim(strip_tags((string) $assistantName));
            $merged['assistant_name'] = $cleanedAssistant !== '' ? $cleanedAssistant : null;
        }

        $this->merge($merged);
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(['graded', 'rejected'])],
            'score' => ['nullable', 'numeric', 'min:0'],
            'feedback_ar' => ['nullable', 'string', 'max:2000'],
            'assistant_name' => ['nullable', 'string', 'max:120'],
        ];
    }
}
