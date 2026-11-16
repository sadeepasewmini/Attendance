<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->isAdmin();
    }

    public function rules(): array
    {
        $allowedRoles = $this->user()?->isSuperAdmin()
            ? 'super_admin,admin,staff,employee'
            : 'admin,staff,employee';

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', "in:{$allowedRoles}"],
            'password' => ['required', 'string', Password::min(12)->letters()->numbers(), 'confirmed'],
            'phone' => ['nullable', 'string', 'max:50'],
            'status' => ['required', 'in:active,inactive,suspended'],
            'employee_id' => ['nullable', 'exists:employees,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'A user account with this email address already exists.',
            'password.min' => 'User password must be at least 12 characters.',
            'password.letters' => 'User password must include at least one letter.',
            'password.numbers' => 'User password must include at least one number.',
            'password.confirmed' => 'The password confirmation does not match.',
            'role.in' => $this->user()?->isSuperAdmin()
                ? 'Please select a valid role (Super Admin, Admin, Staff, or Employee).'
                : 'Unauthorized role selection: Only Super Admins can create Super Admin accounts.',
        ];
    }
}
