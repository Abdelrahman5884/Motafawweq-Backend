<?php

namespace App\Http\Requests\V1\Teacher;

use App\Enums\StageType;
use App\Http\Requests\BaseApiRequest;
use Illuminate\Validation\Rule;

class UpdateTeacherSettingsRequest extends BaseApiRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isTeacher();
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $merged = [];
        if ($this->has('email')) {
            $rawEmail = strtolower(trim((string) ($this->input('email') ?? '')));
            $merged['email'] = $rawEmail !== '' ? $rawEmail : null;
        }
        if ($this->has('phone')) {
            $rawPhone = trim((string) ($this->input('phone') ?? ''));
            $merged['phone'] = $rawPhone !== '' ? $rawPhone : null;
        }
        if ($this->has('whatsapp_phone')) {
            $rawWhatsapp = trim((string) ($this->input('whatsapp_phone') ?? ''));
            $merged['whatsapp_phone'] = $rawWhatsapp !== '' ? $rawWhatsapp : null;
        }
        if (! empty($merged)) {
            $this->merge($merged);
        }
    }

    public function rules(): array
    {
        $userId = $this->user()?->id;
        $allowedGrades = StageType::allowedGradesAr();

        return [
            // Profile & Academic Identity (camelCase & snake_case supported)
            'nameAr' => ['sometimes', 'required', 'string', 'min:3', 'max:150'],
            'name_ar' => ['sometimes', 'required', 'string', 'min:3', 'max:150'],
            'nameEn' => ['sometimes', 'nullable', 'string', 'max:150'],
            'name_en' => ['sometimes', 'nullable', 'string', 'max:150'],
            'titleAr' => ['sometimes', 'nullable', 'string', 'max:200'],
            'title_ar' => ['sometimes', 'nullable', 'string', 'max:200'],
            'titleEn' => ['sometimes', 'nullable', 'string', 'max:200'],
            'title_en' => ['sometimes', 'nullable', 'string', 'max:200'],
            'subjectAr' => ['sometimes', 'nullable', 'string', 'max:120'],
            'subject_ar' => ['sometimes', 'nullable', 'string', 'max:120'],
            'subjectEn' => ['sometimes', 'nullable', 'string', 'max:120'],
            'subject_en' => ['sometimes', 'nullable', 'string', 'max:120'],
            'bioAr' => ['sometimes', 'nullable', 'string', 'max:3000'],
            'bio_ar' => ['sometimes', 'nullable', 'string', 'max:3000'],
            'bioEn' => ['sometimes', 'nullable', 'string', 'max:3000'],
            'bio_en' => ['sometimes', 'nullable', 'string', 'max:3000'],
            'email' => [
                'sometimes',
                'nullable',
                'string',
                'email:rfc,filter',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{7,30}$/', Rule::unique('users', 'phone')->ignore($userId)],
            'whatsapp_phone' => ['sometimes', 'nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{7,30}$/'],
            'avatar' => ['sometimes', 'nullable', 'string', 'max:3000000'], // URL or base64 data URI up to ~2MB

            // Stages Taught
            'stagesTaught' => ['sometimes', 'array', 'max:9'],
            'stagesTaught.*' => ['string', Rule::in($allowedGrades)],
            'stages_taught' => ['sometimes', 'array', 'max:9'],
            'stages_taught.*' => ['string', Rule::in($allowedGrades)],

            // Preferences & Security Toggles
            'twoFactorEnabled' => ['sometimes', 'boolean'],
            'two_factor_enabled' => ['sometimes', 'boolean'],
            'notifyWhatsappIntervention' => ['sometimes', 'boolean'],
            'notify_whatsapp_intervention' => ['sometimes', 'boolean'],
            'notifyNewEnrollment' => ['sometimes', 'boolean'],
            'notify_new_enrollment' => ['sometimes', 'boolean'],
            'notifyExamSubmission' => ['sometimes', 'boolean'],
            'notify_exam_submission' => ['sometimes', 'boolean'],
            'autoWatermarkEnabled' => ['sometimes', 'boolean'],
            'auto_watermark_enabled' => ['sometimes', 'boolean'],
            'preferredTheme' => ['sometimes', 'string', Rule::in(['light', 'dark'])],
            'preferred_theme' => ['sometimes', 'string', Rule::in(['light', 'dark'])],
            'preferredLang' => ['sometimes', 'string', Rule::in(['ar', 'en'])],
            'preferred_lang' => ['sometimes', 'string', Rule::in(['ar', 'en'])],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            if (! $this->has('email') && ! $this->has('phone') && ! $this->has('whatsapp_phone')) {
                return;
            }

            $user = $this->user();
            $resultingEmail = $this->has('email') ? $this->input('email') : $user?->email;
            $resultingPhone = ($this->has('phone') || $this->has('whatsapp_phone'))
                ? ($this->input('phone') ?? $this->input('whatsapp_phone'))
                : $user?->phone;

            if (blank($resultingEmail) && blank($resultingPhone)) {
                $message = __('messages.validation_friendly.contact_method_required');
                $validator->errors()->add('email', $message);
                $validator->errors()->add('phone', $message);
            }
        });
    }

    public function messages(): array
    {
        return [
            'email.unique' => __('messages.validation_friendly.email_cannot_be_used'),
            'email.email' => __('messages.validation_friendly.email_invalid_format'),
            'phone.unique' => __('messages.validation_friendly.phone_cannot_be_used'),
            'phone.regex' => __('messages.validation_friendly.phone_invalid_format'),
        ];
    }
}
