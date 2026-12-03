<?php

namespace App\Services;

use App\Models\Project;

class ProjectProgressService
{
    /**
     * Recalculates and persists project progress and total estimated hours.
     * Uses weighted calculation based on estimated hours when available.
     */
    public function recalculate(?Project $project): ?Project
    {
        if (! $project) {
            return null;
        }

        $tasks = $project->tasks()->get();

        if ($tasks->isEmpty()) {
            $project->update([
                'progress_percent' => 0,
                'estimated_total_hours' => 0.00,
            ]);

            return $project;
        }

        $totalEstimatedHours = (float) $tasks->sum('estimated_hours');
        $tasksWithEstimates = $tasks->filter(fn ($t) => (float) $t->estimated_hours > 0);

        if ($tasksWithEstimates->isNotEmpty() && $totalEstimatedHours > 0) {
            // Weighted calculation
            $weightedProgress = 0.0;
            foreach ($tasks as $task) {
                $hours = (float) $task->estimated_hours;
                $percent = (int) $task->progress_percent;
                // If a task is marked completed, treat as 100%
                if ($task->status === 'completed') {
                    $percent = 100;
                }
                $weightedProgress += ($percent * $hours);
            }
            $calculatedProgress = (int) round($weightedProgress / $totalEstimatedHours);
        } else {
            // Standard average of task progress percentages
            $sumPercent = 0;
            foreach ($tasks as $task) {
                $percent = $task->status === 'completed' ? 100 : (int) $task->progress_percent;
                $sumPercent += $percent;
            }
            $calculatedProgress = (int) round($sumPercent / $tasks->count());
        }

        $calculatedProgress = min(100, max(0, $calculatedProgress));

        $dataToUpdate = [
            'progress_percent' => $calculatedProgress,
            'estimated_total_hours' => $totalEstimatedHours,
        ];

        // If all tasks are completed and there's at least one task, set completion date and status if not completed
        $allCompleted = $tasks->every(fn ($t) => $t->status === 'completed');
        if ($allCompleted && $project->status !== 'completed' && $project->status !== 'cancelled') {
            $dataToUpdate['status'] = 'completed';
            $dataToUpdate['actual_completion_date'] = now()->toDateString();
        } elseif (! $allCompleted && $project->status === 'completed') {
            $dataToUpdate['status'] = 'in_progress';
            $dataToUpdate['actual_completion_date'] = null;
        } elseif ($calculatedProgress > 0 && $project->status === 'planning') {
            $dataToUpdate['status'] = 'in_progress';
        }

        $project->update($dataToUpdate);

        return $project;
    }
}
