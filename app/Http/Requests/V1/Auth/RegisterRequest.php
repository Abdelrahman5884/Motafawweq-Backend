<?php

namespace App\Http\Requests\V1\Auth;

use App\Http\Requests\BaseApiRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends BaseApiRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:100', 'regex:/^[\p{Arabic}\p{L}\s\'.-]+$/u'],
            'email' => ['required_without:phone', 'nullable', 'string', 'email:rfc,filter', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', 'max:128', Password::defaults()],
            // SECURITY: admin can never be self-assigned
            'role' => ['nullable', 'string', Rule::in(config('auth_security.self_registration_roles'))],
            'phone' => ['required_without:email', 'nullable', 'string', 'regex:/^\+?[0-9]{8,15}$/', 'unique:users,phone'],
            'student_code' => ['required_if:role,parent', 'nullable', 'string', 'max:20'],
            'center_name' => ['nullable', 'string', 'min:2', 'max:180'],
            'governorate' => ['nullable', 'string', 'max:120'],
            'grade' => ['nullable', 'string', 'max:120'],
            'track' => ['nullable', 'string', 'max:120'],
            'parent_phone' => ['nullable', 'string', 'regex:/^\+?[0-9]{8,15}$/'],
            'subject' => ['nullable', 'string', 'max:120'],
        ];
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $normalizePhone = static function ($value): ?string {
            $raw = trim((string) $value);
            if ($raw === '') {
                return null;
            }
            $arabicDigits = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
            $asciiDigits = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
            $converted = str_replace($arabicDigits, $asciiDigits, $raw);
            $cleaned = preg_replace('/[\s\-().]+/', '', $converted) ?? '';

            return $cleaned !== '' ? $cleaned : null;
        };

        if ($this->has('email')) {
            $cleanEmail = strtolower(trim((string) $this->input('email')));
            $this->merge(['email' => $cleanEmail !== '' ? $cleanEmail : null]);
        }

        if ($this->has('phone')) {
            $this->merge(['phone' => $normalizePhone($this->input('phone'))]);
        }

        if ($this->has('parent_phone')) {
            $this->merge(['parent_phone' => $normalizePhone($this->input('parent_phone'))]);
        }

        if ($this->filled('student_code')) {
            $this->merge(['student_code' => strtoupper(trim((string) $this->input('student_code')))]);
        }

        if ($this->filled('center_name')) {
            $this->merge(['center_name' => trim((string) $this->input('center_name'))]);
        }

        if ($this->filled('governorate')) {
            $this->merge(['governorate' => trim((string) $this->input('governorate'))]);
        }

        if ($this->filled('grade')) {
            $this->merge(['grade' => trim((string) $this->input('grade'))]);
        }

        if ($this->filled('track')) {
            $this->merge(['track' => trim((string) $this->input('track'))]);
        }

        if ($this->filled('subject')) {
            $this->merge(['subject' => trim((string) $this->input('subject'))]);
        }
    }
}
