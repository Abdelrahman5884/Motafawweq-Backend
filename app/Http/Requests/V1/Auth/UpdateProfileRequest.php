<?php

namespace App\Http\Requests\V1\Auth;

use App\Http\Requests\BaseApiRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends BaseApiRequest
{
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
        if (! empty($merged)) {
            $this->merge($merged);
        }
    }

    public function rules(): array
    {
        $userId = $this->user()?->id;

        return [
            'name' => ['sometimes', 'required', 'string', 'min:3', 'max:100'],
            'email' => [
                'sometimes',
                'nullable',
                'string',
                'email:rfc,filter',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'phone' => ['nullable', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($userId)],
            'avatar' => [
                'nullable',
                'string',
                'max:2048',
                'regex:/^(https?:\/\/[^\s"\'<>]+|\/storage\/[a-zA-Z0-9_\/.\-]+)$/',
            ],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            if (! $this->has('email') && ! $this->has('phone')) {
                return;
            }

            $user = $this->user();
            $resultingEmail = $this->has('email') ? $this->input('email') : $user?->email;
            $resultingPhone = $this->has('phone') ? $this->input('phone') : $user?->phone;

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
        ];
    }
}
