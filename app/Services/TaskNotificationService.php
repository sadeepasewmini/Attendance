<?php

namespace App\Services;

use App\Models\SystemNotification;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Str;

class TaskNotificationService
{
    public function notifyAssignment(Task $task, User $actor): void
    {
        $assigneeUser = $task->assignee?->user;
        if (! $assigneeUser || $assigneeUser->id === $actor->id) {
            return;
        }

        SystemNotification::create([
            'user_id' => $assigneeUser->id,
            'type' => 'task_assigned',
            'title' => "New Task Assigned: {$task->task_code}",
            'message' => "You have been assigned to '{$task->title}' in {$task->project->name}.",
            'icon' => 'check-square',
            'data' => [
                'task_id' => $task->id,
                'task_code' => $task->task_code,
                'project_id' => $task->project_id,
            ],
        ]);
    }

    public function notifyBlocker(Task $task, string $reason, User $actor): void
    {
        $project = $task->project;
        $leaderUser = $project->leader?->user;

        $targetUsers = collect();
        if ($leaderUser && $leaderUser->id !== $actor->id) {
            $targetUsers->push($leaderUser);
        }

        // Also notify project creator / admin if different
        if ($project->creator && $project->creator->id !== $actor->id && (! $leaderUser || $project->creator->id !== $leaderUser->id)) {
            $targetUsers->push($project->creator);
        }

        foreach ($targetUsers as $user) {
            SystemNotification::create([
                'user_id' => $user->id,
                'type' => 'task_blocked',
                'title' => "Task Blocked: {$task->task_code}",
                'message' => "{$actor->name} reported a blocker on '{$task->title}': {$reason}",
                'icon' => 'alert-triangle',
                'data' => [
                    'task_id' => $task->id,
                    'task_code' => $task->task_code,
                    'blocker_reason' => $reason,
                ],
            ]);
        }
    }

    public function notifyReviewRequested(Task $task, User $actor): void
    {
        $leaderUser = $task->project->leader?->user;
        if ($leaderUser && $leaderUser->id !== $actor->id) {
            SystemNotification::create([
                'user_id' => $leaderUser->id,
                'type' => 'task_review_requested',
                'title' => "Review Requested: {$task->task_code}",
                'message' => "{$actor->name} submitted '{$task->title}' for review.",
                'icon' => 'eye',
                'data' => [
                    'task_id' => $task->id,
                    'task_code' => $task->task_code,
                ],
            ]);
        }
    }

    public function notifyReviewResult(Task $task, string $decision, ?string $notes, User $actor): void
    {
        $assigneeUser = $task->assignee?->user;
        if (! $assigneeUser || $assigneeUser->id === $actor->id) {
            return;
        }

        $isApproved = $decision === 'completed';
        $title = $isApproved ? "Task Approved: {$task->task_code}" : "Revision Requested: {$task->task_code}";
        $message = $isApproved
            ? "Your task '{$task->title}' was approved by {$actor->name}."
            : "{$actor->name} requested revisions on '{$task->title}'. Notes: {$notes}";

        SystemNotification::create([
            'user_id' => $assigneeUser->id,
            'type' => $isApproved ? 'task_approved' : 'task_revision_required',
            'title' => $title,
            'message' => $message,
            'icon' => $isApproved ? 'check-circle' : 'rotate-ccw',
            'data' => [
                'task_id' => $task->id,
                'task_code' => $task->task_code,
                'decision' => $decision,
                'notes' => $notes,
            ],
        ]);
    }

    public function notifyComment(Task $task, string $comment, User $actor): void
    {
        $recipients = collect();

        // Assignee
        if ($task->assignee?->user && $task->assignee->user->id !== $actor->id) {
            $recipients->push($task->assignee->user);
        }

        // Leader
        if ($task->project->leader?->user && $task->project->leader->user->id !== $actor->id) {
            $recipients->push($task->project->leader->user);
        }

        foreach ($recipients->unique('id') as $user) {
            SystemNotification::create([
                'user_id' => $user->id,
                'type' => 'task_comment',
                'title' => "New Comment on {$task->task_code}",
                'message' => "{$actor->name}: ".Str::limit($comment, 80),
                'icon' => 'message-square',
                'data' => [
                    'task_id' => $task->id,
                    'task_code' => $task->task_code,
                ],
            ]);
        }
    }
}
