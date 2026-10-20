<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\TaskActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TaskAssignmentService
{
    public function __construct(
        protected TaskNotificationService $notificationService
    ) {}

    public function assign(Task $task, ?int $employeeId, User $actor): Task
    {
        return DB::transaction(function () use ($task, $employeeId, $actor) {
            $previousEmployeeId = $task->assigned_to;
            $previousEmployee = $task->assignee;

            if ($previousEmployeeId === $employeeId) {
                return $task;
            }

            $newAssignee = $employeeId ? Employee::find($employeeId) : null;

            // Ensure new assignee is a member of the project
            if ($newAssignee) {
                ProjectMember::firstOrCreate(
                    [
                        'project_id' => $task->project_id,
                        'employee_id' => $newAssignee->id,
                    ],
                    [
                        'role' => 'member',
                        'joined_at' => now(),
                    ]
                );
            }

            $task->update([
                'assigned_to' => $employeeId,
            ]);

            $task->refresh();

            // Log activity
            $description = $newAssignee
                ? ($previousEmployee
                    ? "Reassigned task from {$previousEmployee->full_name} to {$newAssignee->full_name}."
                    : "Assigned task to {$newAssignee->full_name}.")
                : 'Unassigned task.';

            TaskActivityLog::create([
                'task_id' => $task->id,
                'user_id' => $actor->id,
                'action' => 'reassigned',
                'description' => $description,
                'changes' => [
                    'previous_assignee_id' => $previousEmployeeId,
                    'new_assignee_id' => $employeeId,
                ],
            ]);

            if ($newAssignee) {
                $this->notificationService->notifyAssignment($task, $actor);
            }

            return $task;
        });
    }
}
