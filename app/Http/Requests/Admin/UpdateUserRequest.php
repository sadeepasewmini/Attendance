<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        if (! $this->user() || ! $this->user()->isAdmin()) {
            return false;
        }

        $targetUser = $this->route('user') instanceof User
            ? $this->route('user')
            : User::find($this->route('user'));

        if ($targetUser && $targetUser->isSuperAdmin() && ! $this->user()->isSuperAdmin()) {
            return false;
        }

        return true;
    }

    public function rules(): array
    {
        $userId = $this->route('user') instanceof User
            ? $this->route('user')->id
            : $this->route('user');

        $allowedRoles = $this->user()?->isSuperAdmin()
            ? 'super_admin,admin,staff,employee'
            : 'admin,staff,employee';

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($userId)],
            'role' => ['required', "in:{$allowedRoles}"],
            'password' => ['nullable', 'string', Password::min(12)->letters()->numbers(), 'confirmed'],
            'phone' => ['nullable', 'string', 'max:50'],
            'status' => ['required', 'in:active,inactive,suspended'],
            'employee_id' => ['nullable', 'exists:employees,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'Another user account is already using this email address.',
            'password.min' => 'User password must be at least 12 characters.',
            'password.letters' => 'User password must include at least one letter.',
            'password.numbers' => 'User password must include at least one number.',
            'password.confirmed' => 'The password confirmation does not match.',
            'role.in' => $this->user()?->isSuperAdmin()
                ? 'Please select a valid role (Super Admin, Admin, Staff, or Employee).'
                : 'Unauthorized role selection: Only Super Admins can manage Super Admin roles.',
        ];
    }
}
