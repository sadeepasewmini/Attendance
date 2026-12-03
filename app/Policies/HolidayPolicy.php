<?php

namespace App\Policies;

use App\Models\Holiday;
use App\Models\User;

class HolidayPolicy
{
    /**
     * Determine whether the user can view any holidays.
     */
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['admin', 'super_admin', 'staff', 'employee'], true);
    }

    /**
     * Determine whether the user can view the holiday.
     */
    public function view(User $user, Holiday $holiday): bool
    {
        return in_array($user->role, ['admin', 'super_admin', 'staff', 'employee'], true);
    }

    /**
     * Determine whether the user can create holidays.
     * Only System Admin (role === 'admin') is permitted.
     */
    public function create(User $user): bool
    {
        return $user->role === 'admin';
    }

    /**
     * Determine whether the user can update the holiday.
     * Only System Admin (role === 'admin') is permitted.
     */
    public function update(User $user, Holiday $holiday): bool
    {
        return $user->role === 'admin';
    }

    /**
     * Determine whether the user can delete the holiday.
     * Only System Admin (role === 'admin') is permitted.
     */
    public function delete(User $user, Holiday $holiday): bool
    {
        return $user->role === 'admin';
    }
}
