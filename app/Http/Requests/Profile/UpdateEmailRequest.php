<?php

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;

class UpdateEmailRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->role === 'admin';
    }

    protected function prepareForValidation(): void
    {
        // Support both 'new_email' and 'email' field names
        $email = $this->input('new_email') ?? $this->input('email');
        $confirmation = $this->input('new_email_confirmation') ?? $this->input('email_confirmation');

        if ($email !== null) {
            $this->merge([
                'email' => trim($email),
                'email_confirmation' => $confirmation ? trim($confirmation) : null,
            ]);
        }
    }

    public function rules(): array
    {
        $user = $this->user();

        return [
            'current_password' => ['required', 'string'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                'confirmed',
                'unique:users,email,'.$user->id,
                function ($attribute, $value, $fail) use ($user) {
                    if (strtolower((string) $value) === strtolower((string) $user->email)) {
                        $fail('The new email address must be different from your current email address.');
                    }
                },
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
        });
    }

    public function messages(): array
    {
        return [
            'current_password.required' => 'Your current password is required to confirm this change.',
            'email.required' => 'The new email address is required.',
            'email.email' => 'Please provide a valid email address.',
            'email.unique' => 'This email address is already in use by another account.',
            'email.confirmed' => 'The new email address confirmation does not match.',
        ];
    }
}
