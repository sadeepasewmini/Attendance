<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreInvitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', 'in:super_admin,admin,staff,employee'],
            'employee_id' => ['nullable', 'exists:employees,id'],
            'expires_in_days' => ['nullable', 'integer', 'min:1', 'max:30'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'A user account with this email address already exists in the system.',
            'role.in' => 'Please select a valid role (Super Admin, Admin, Staff, or Employee).',
            'expires_in_days.min' => 'Invitation validity must be at least 1 day.',
            'expires_in_days.max' => 'Invitation validity cannot exceed 30 days.',
        ];
    }
}
