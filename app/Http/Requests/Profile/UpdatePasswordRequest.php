<?php

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class UpdatePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    protected function prepareForValidation(): void
    {
        // Support both 'new_password' and 'password' field names
        $password = $this->input('new_password') ?? $this->input('password');
        $confirmation = $this->input('new_password_confirmation') ?? $this->input('password_confirmation');

        if ($password !== null) {
            $this->merge([
                'password' => $password,
                'password_confirmation' => $confirmation,
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string'],
            'password' => [
                'required',
                'string',
                Password::min(12)->letters()->numbers(),
                'confirmed',
            ],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $user = $this->user();

            if ($this->filled('current_password') && ! Hash::check($this->input('current_password'), $user->password)) {
                $validator->errors()->add('current_password', 'The current password provided is incorrect.');
            }

            if ($this->filled('password') && Hash::check($this->input('password'), $user->password)) {
                $validator->errors()->add('password', 'The new password must be different from your current password.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'current_password.required' => 'Your current password is required.',
            'password.required' => 'The new password field is required.',
            'password.min' => 'The new password must be at least 12 characters.',
            'password.letters' => 'The new password must contain at least one letter.',
            'password.numbers' => 'The new password must contain at least one number.',
            'password.confirmed' => 'The new password confirmation does not match.',
        ];
    }
}
