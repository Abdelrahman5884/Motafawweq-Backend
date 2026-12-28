<?php

namespace App\Http\Requests\V1\Auth;

use App\Http\Requests\BaseApiRequest;

class LoginRequest extends BaseApiRequest
{
    public function rules(): array
    {
        return [
            'email' => [
                'required',
                'string',
                'max:255',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $raw = trim((string) $value);
                    $isEmail = filter_var($raw, FILTER_VALIDATE_EMAIL) !== false;
                    $isPhone = preg_match('/^\+?[0-9]{8,15}$/', $raw) === 1;

                    if (! $isEmail && ! $isPhone) {
                        $fail(__('validation.custom.email.email_or_phone'));
                    }
                },
            ],
            'password' => ['required', 'string', 'max:128'],
        ];
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $identifier = $this->input('email');
        if (($identifier === null || trim((string) $identifier) === '') && $this->filled('phone')) {
            $identifier = $this->input('phone');
        }

        if ($identifier !== null) {
            $raw = trim((string) $identifier);
            if (! str_contains($raw, '@')) {
                $arabicDigits = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
                $asciiDigits = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
                $converted = str_replace($arabicDigits, $asciiDigits, $raw);
                $cleanedPhone = preg_replace('/[\s\-().]+/', '', $converted) ?? '';
                if (preg_match('/^\+?[0-9]{8,15}$/', $cleanedPhone)) {
                    $raw = $cleanedPhone;
                }
            } else {
                $raw = strtolower($raw);
            }

            $this->merge(['email' => $raw]);
        }
    }
}
