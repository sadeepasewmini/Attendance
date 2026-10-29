<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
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

    public function view(User $user, Task $task): bool
    {
        if ($user->isStaff()) {
            return true;
        }

        if ($user->isEmployee() && $user->employee) {
            $employeeId = $user->employee->id;

            return $task->assigned_to === $employeeId ||
                ($task->project && (
                    $task->project->leader_id === $employeeId ||
                    $task->project->members()->where('employees.id', $employeeId)->exists()
                ));
        }

        return false;
    }

    public function create(User $user, ?Project $project = null): bool
    {
        if ($user->isEmployee() && $user->employee && $project) {
            return $project->leader_id === $user->employee->id;
        }

        return false;
    }

    public function update(User $user, Task $task): bool
    {
        if ($user->isEmployee() && $user->employee) {
            $employeeId = $user->employee->id;

            return $task->project ? $task->project->leader_id === $employeeId : false;
        }

        return false;
    }

    public function delete(User $user, Task $task): bool
    {
        if ($user->isEmployee() && $user->employee) {
            return $task->project ? $task->project->leader_id === $user->employee->id : false;
        }

        return false;
    }

    public function updateStatus(User $user, Task $task): bool
    {
        if ($user->isEmployee() && $user->employee) {
            $employeeId = $user->employee->id;

            return $task->assigned_to === $employeeId ||
                ($task->project ? $task->project->leader_id === $employeeId : false);
        }

        return false;
    }

    public function review(User $user, Task $task): bool
    {
        if ($user->isEmployee() && $user->employee) {
            return $task->project ? $task->project->leader_id === $user->employee->id : false;
        }

        return false;
    }

    public function comment(User $user, Task $task): bool
    {
        return $this->view($user, $task);
    }
}
