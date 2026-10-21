<?php

namespace App\Policies;

use App\Models\Attendance;
use App\Models\User;

class AttendancePolicy
{
    /**
     * Determine whether the user can view any attendance records.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isStaff() || $user->isEmployee();
    }

    /**
     * Determine whether the user can view the specific attendance record.
     */
    public function view(User $user, Attendance $attendance): bool
    {
        if ($user->isAdmin() || $user->isStaff()) {
            return true;
        }

        if ($user->isEmployee() && $user->employee) {
            return (int) $attendance->employee_id === (int) $user->employee->id;
        }

        return false;
    }

    /**
     * Determine whether the user can enter or edit the late reason for this attendance record.
     * Only the employee who owns the attendance record can enter or edit their late reason.
     * Admin and Staff cannot enter or edit employee late reasons (no review or approval process).
     */
    public function manageLateReason(User $user, Attendance $attendance): bool
    {
        if ($user->isEmployee() && $user->employee) {
            return (int) $attendance->employee_id === (int) $user->employee->id;
        }

        return false;
    }

    /**
     * Determine whether the user can update the attendance model.
     */
    public function update(User $user, Attendance $attendance): bool
    {
        if ($user->isAdmin() || $user->isStaff()) {
            return true;
        }

        if ($user->isEmployee() && $user->employee) {
            return (int) $attendance->employee_id === (int) $user->employee->id;
        }

        return false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Attendance $attendance): bool
    {
        return $user->isAdmin();
    }
}
