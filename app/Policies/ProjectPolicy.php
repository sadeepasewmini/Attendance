<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    /**
     * Perform pre-authorization checks (Admin can do everything).
     */
    public function before(User $user, string $ability): ?bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Project $project): bool
    {
        if ($user->isStaff()) {
            return true;
        }

        if ($user->isEmployee() && $user->employee) {
            $employeeId = $user->employee->id;

            return $project->leader_id === $employeeId ||
                $project->members()->where('employees.id', $employeeId)->exists();
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Project $project): bool
    {
        if ($user->isEmployee() && $user->employee) {
            return $project->leader_id === $user->employee->id;
        }

        return false;
    }

    public function delete(User $user, Project $project): bool
    {
        return false; // Only Admin (handled in before())
    }

    public function manageMembers(User $user, Project $project): bool
    {
        if ($user->isEmployee() && $user->employee) {
            return $project->leader_id === $user->employee->id;
        }

        return false;
    }
}
