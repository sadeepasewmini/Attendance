<?php

namespace App\Services;

use App\Models\Task;
use App\Models\TaskActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TaskWorkflowService
{
    public function __construct(
        protected ProjectProgressService $progressService,
        protected TaskNotificationService $notificationService
    ) {}

    /**
     * Transition task status and update progress.
     *
     * @param  array{
     *     status?: string,
     *     progress_percent?: int,
     *     explanation?: string,
     *     blocker_reason?: string,
     *     review_notes?: string,
     *     actual_hours?: float
     * }  $payload
     */
    public function transition(Task $task, array $payload, User $actor): Task
    {
        return DB::transaction(function () use ($task, $payload, $actor) {
            $oldStatus = $task->status;
            $newStatus = $payload['status'] ?? $oldStatus;
            $oldProgress = $task->progress_percent;
            $newProgress = isset($payload['progress_percent']) ? (int) $payload['progress_percent'] : $oldProgress;

            // 1. Dependency Check: Can't complete if unmet dependencies exist
            if ($newStatus === 'completed' && ! $task->areDependenciesMet()) {
                throw ValidationException::withMessages([
                    'status' => 'Cannot mark task as completed because one or more prerequisite tasks are not completed.',
                ]);
            }

            // 2. Permission / Role Workflow Restrictions
            // Employees submitting work move to 'in_review' rather than directly completing,
            // unless actor is Admin or the Project Leader of this project.
            $isLeaderOrAdmin = $actor->isAdmin() ||
                ($actor->employee && $task->project->leader_id === $actor->employee->id);

            if ($newStatus === 'completed' && ! $isLeaderOrAdmin && $actor->isEmployee()) {
                // Route to in_review instead of direct complete
                $newStatus = 'in_review';
            }

            $updates = [];
            if ($newStatus !== $oldStatus) {
                $updates['status'] = $newStatus;
            }

            // Update progress
            if ($newStatus === 'completed') {
                $updates['progress_percent'] = 100;
                $updates['completed_at'] = now();
            } else {
                if ($oldStatus === 'completed') {
                    $updates['completed_at'] = null;
                }
                if (isset($payload['progress_percent'])) {
                    $updates['progress_percent'] = min(100, max(0, $newProgress));
                }
            }

            // Blocker reason handling
            if ($newStatus === 'blocked') {
                $blockerReason = $payload['blocker_reason'] ?? $payload['explanation'] ?? 'Blocker reported by assignee.';
                $updates['blocker_reason'] = $blockerReason;
            } elseif ($oldStatus === 'blocked' && $newStatus !== 'blocked') {
                // Cleared blocker
                $updates['blocker_reason'] = null;
            }

            // Review notes handling
            if (isset($payload['review_notes'])) {
                $updates['review_notes'] = $payload['review_notes'];
            }

            // Actual hours tracking if provided
            if (isset($payload['actual_hours'])) {
                $updates['actual_hours'] = (float) $payload['actual_hours'];
            }

            $task->update($updates);
            $task->refresh();

            // 3. Activity Logging
            $action = 'status_changed';
            $description = "Status updated from '{$oldStatus}' to '{$newStatus}' by {$actor->name}.";

            if ($newStatus === 'blocked') {
                $action = 'blocker_reported';
                $description = 'Blocker reported: '.($updates['blocker_reason'] ?? '');
            } elseif ($newStatus === 'in_review') {
                $action = 'review_requested';
                $description = 'Task submitted for review.';
            } elseif ($oldStatus === 'in_review' && $newStatus === 'completed') {
                $action = 'reviewed';
                $description = 'Task approved and marked as completed.';
            } elseif ($oldStatus === 'in_review' && $newStatus === 'revision_required') {
                $action = 'reviewed';
                $description = 'Task returned for revision. Notes: '.($payload['review_notes'] ?? '');
            } elseif ($oldProgress !== $task->progress_percent && $oldStatus === $newStatus) {
                $action = 'progress_updated';
                $description = "Progress updated from {$oldProgress}% to {$task->progress_percent}%.";
            }

            if (! empty($payload['explanation'])) {
                $description .= ' Notes: '.$payload['explanation'];
            }

            TaskActivityLog::create([
                'task_id' => $task->id,
                'user_id' => $actor->id,
                'action' => $action,
                'description' => $description,
                'changes' => [
                    'old_status' => $oldStatus,
                    'new_status' => $newStatus,
                    'old_progress' => $oldProgress,
                    'new_progress' => $task->progress_percent,
                    'explanation' => $payload['explanation'] ?? null,
                ],
            ]);

            // 4. Notifications
            if ($newStatus === 'blocked' && ! empty($updates['blocker_reason'])) {
                $this->notificationService->notifyBlocker($task, $updates['blocker_reason'], $actor);
            } elseif ($newStatus === 'in_review') {
                $this->notificationService->notifyReviewRequested($task, $actor);
            } elseif ($oldStatus === 'in_review' && in_array($newStatus, ['completed', 'revision_required'], true)) {
                $this->notificationService->notifyReviewResult(
                    $task,
                    $newStatus,
                    $payload['review_notes'] ?? null,
                    $actor
                );
            }

            // 5. Recalculate Project Progress
            if ($task->project) {
                $this->progressService->recalculate($task->project);
            }

            return $task;
        });
    }
}
