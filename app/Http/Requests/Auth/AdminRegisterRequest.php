<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class AdminRegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'phone' => ['nullable', 'string', 'max:20'],
            'warehouse' => ['nullable', 'string', 'max:255'],
            'admin_secret' => [
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $expectedSecret = (string) config('auth.admin_registration_secret');
                    if (empty($expectedSecret) || ! hash_equals($expectedSecret, (string) $value)) {
                        $fail('The administrator setup secret is invalid or expired.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'admin_secret.required' => 'The administrator registration secret key is required.',
        ];
    }
}
