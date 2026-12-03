<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class TaskAnalyticsService
{
    /**
     * Get summary cards metrics based on user context and filters.
     *
     * @param  array{
     *     project_id?: int|string,
     *     employee_id?: int|string,
     *     date_from?: string,
     *     date_to?: string
     * }  $filters
     * @return array<string, mixed>
     */
    public function getSummaryMetrics(?User $user = null, array $filters = []): array
    {
        $todayStr = Carbon::today()->toDateString();

        $taskAgg = $this->buildTaskQuery($user, $filters)
            ->setEagerLoads([])
            ->toBase()
            ->selectRaw(
                "COUNT(*) as total_tasks,
                COALESCE(SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END), 0) as completed_tasks,
                COALESCE(SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END), 0) as in_progress_tasks,
                COALESCE(SUM(CASE WHEN status NOT IN ('completed', 'cancelled') AND DATE(due_date) = ? THEN 1 ELSE 0 END), 0) as due_today_tasks,
                COALESCE(SUM(CASE WHEN status NOT IN ('completed', 'cancelled') AND due_date IS NOT NULL AND due_date < ? THEN 1 ELSE 0 END), 0) as overdue_tasks,
                COALESCE(SUM(CASE WHEN status = 'in_review' THEN 1 ELSE 0 END), 0) as in_review_tasks,
                COALESCE(SUM(CASE WHEN status = 'blocked' THEN 1 ELSE 0 END), 0) as blocked_tasks",
                [$todayStr, $todayStr]
            )
            ->first();

        $projectAgg = $this->buildProjectQuery($user, $filters)
            ->setEagerLoads([])
            ->toBase()
            ->selectRaw(
                "COUNT(*) as total_projects,
                COALESCE(SUM(CASE WHEN is_archived = 0 AND status NOT IN ('completed', 'cancelled') THEN 1 ELSE 0 END), 0) as active_projects"
            )
            ->first();

        $totalTasks = (int) ($taskAgg->total_tasks ?? 0);
        $completedTasks = (int) ($taskAgg->completed_tasks ?? 0);
        $completionRate = $totalTasks > 0 ? (int) round(($completedTasks / $totalTasks) * 100) : 0;

        return [
            'total_projects' => (int) ($projectAgg->total_projects ?? 0),
            'active_projects' => (int) ($projectAgg->active_projects ?? 0),
            'total_tasks' => $totalTasks,
            'completed_tasks' => $completedTasks,
            'in_progress_tasks' => (int) ($taskAgg->in_progress_tasks ?? 0),
            'due_today_tasks' => (int) ($taskAgg->due_today_tasks ?? 0),
            'overdue_tasks' => (int) ($taskAgg->overdue_tasks ?? 0),
            'in_review_tasks' => (int) ($taskAgg->in_review_tasks ?? 0),
            'blocked_tasks' => (int) ($taskAgg->blocked_tasks ?? 0),
            'completion_rate' => $completionRate,
        ];
    }

    /**
     * Get employee team workload breakdown with capacity indicators.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getTeamWorkload(?User $viewer = null, ?int $projectId = null): Collection
    {
        $employeeQuery = Employee::with(['user', 'projects', 'tasks.project']);

        // If viewer is an employee and project leader, restrict to employees in their led projects
        if ($viewer && $viewer->isEmployee() && ! $viewer->isAdmin()) {
            $viewerEmployee = $viewer->employee;
            if ($viewerEmployee) {
                $ledProjectIds = $viewerEmployee->ledProjects()->pluck('id');
                if ($projectId && in_array($projectId, $ledProjectIds->toArray())) {
                    $targetProjectIds = [$projectId];
                } else {
                    $targetProjectIds = $ledProjectIds->toArray();
                }

                $employeeQuery->whereHas('projects', function ($q) use ($targetProjectIds) {
                    $q->whereIn('projects.id', $targetProjectIds);
                });
            }
        } elseif ($projectId) {
            $employeeQuery->whereHas('projects', function ($q) use ($projectId) {
                $q->where('projects.id', $projectId);
            });
        }

        $employees = $employeeQuery->orderBy('full_name')->get();

        return $employees->map(function (Employee $employee) use ($projectId) {
            $tasks = $employee->tasks;
            if ($projectId) {
                $tasks = $tasks->where('project_id', $projectId);
            }

            $activeTasks = $tasks->whereNotIn('status', ['completed', 'cancelled']);
            $inProgress = $tasks->where('status', 'in_progress')->count();
            $completed = $tasks->where('status', 'completed')->count();
            $blocked = $tasks->where('status', 'blocked')->count();
            $overdue = $activeTasks->filter(fn ($t) => $t->isOverdue())->count();
            $totalEstimatedHours = (float) $activeTasks->sum('estimated_hours');

            // Workload threshold:
            // High: > 25 hrs or > 5 active tasks
            // Overloaded: > 40 hrs or > 8 active tasks or > 2 overdue tasks
            $workloadLevel = 'normal';
            if ($totalEstimatedHours > 40 || $activeTasks->count() >= 8 || $overdue >= 3) {
                $workloadLevel = 'overloaded';
            } elseif ($totalEstimatedHours > 25 || $activeTasks->count() >= 5) {
                $workloadLevel = 'high';
            }

            return [
                'employee' => $employee,
                'assigned_projects_count' => $employee->projects->count(),
                'active_tasks_count' => $activeTasks->count(),
                'in_progress_count' => $inProgress,
                'completed_count' => $completed,
                'blocked_count' => $blocked,
                'overdue_count' => $overdue,
                'estimated_hours' => round($totalEstimatedHours, 1),
                'workload_level' => $workloadLevel,
                'active_tasks' => $activeTasks->values(),
            ];
        });
    }

    /**
     * Get spreadsheet-style Monthly Project Summary for all employees.
     *
     * @param  array{
     *     month?: string,
     *     project_id?: int|string,
     *     search?: string
     * }  $filters
     * @return array{
     *     rows: Collection<int, array<string, mixed>>,
     *     totals: array<string, int|float>,
     *     reporting_month: string,
     *     start_date: Carbon,
     *     end_date: Carbon
     * }
     */
    public function getMonthlyProjectSummary(?User $user = null, array $filters = []): array
    {
        $selectedMonth = $filters['month'] ?? Carbon::now()->format('Y-m');
        $startDate = Carbon::parse($selectedMonth.'-01')->startOfMonth();
        $endDate = $startDate->copy()->endOfMonth();

        $employeeQuery = Employee::with(['user', 'projects' => function ($q) {
            $q->where('is_archived', false);
        }, 'tasks' => function ($q) use ($filters) {
            if (! empty($filters['project_id'])) {
                $q->where('project_id', $filters['project_id']);
            }
        }]);

        if (! empty($filters['search'])) {
            $term = '%'.$filters['search'].'%';
            $employeeQuery->where(function ($q) use ($term) {
                $q->where('full_name', 'like', $term)
                    ->orWhere('employee_id', 'like', $term);
            });
        }

        // Project leader scoping if employee
        if ($user && $user->isEmployee() && ! $user->isAdmin()) {
            $emp = $user->employee;
            if ($emp) {
                $ledProjectIds = $emp->ledProjects()->pluck('id')->toArray();
                $employeeQuery->whereHas('projects', function ($q) use ($ledProjectIds) {
                    $q->whereIn('projects.id', $ledProjectIds);
                });
            }
        }

        $employees = $employeeQuery->orderBy('full_name')->get();

        $rows = $employees->map(function (Employee $employee) use ($startDate, $endDate) {
            $tasks = $employee->tasks;

            // Total tasks active or assigned up to end of period
            $periodTasks = $tasks->filter(fn ($t) => $t->created_at <= $endDate);

            // Completed during period
            $completedTasks = $periodTasks->filter(function ($t) use ($startDate, $endDate) {
                if ($t->status !== 'completed') {
                    return false;
                }
                if ($t->completed_at) {
                    return $t->completed_at >= $startDate && $t->completed_at <= $endDate;
                }

                return $t->updated_at >= $startDate && $t->updated_at <= $endDate;
            })->count();

            $inProgress = $tasks->where('status', 'in_progress')->count();
            $pending = $tasks->whereIn('status', ['backlog', 'to_do', 'in_progress', 'blocked', 'in_review', 'revision_required'])->count();
            $overdue = $tasks->whereNotIn('status', ['completed', 'cancelled'])->filter(fn ($t) => $t->isOverdue())->count();
            $blocked = $tasks->where('status', 'blocked')->count();
            $pendingReview = $tasks->where('status', 'in_review')->count();

            $eligibleTasks = $periodTasks->where('status', '!=', 'cancelled')->count();
            $completionRate = $eligibleTasks > 0 ? (int) round(($completedTasks / $eligibleTasks) * 100) : 0;

            return [
                'employee' => $employee,
                'active_projects' => $employee->projects->whereNotIn('status', ['completed', 'cancelled'])->count(),
                'total_tasks' => $periodTasks->count(),
                'completed_tasks' => $completedTasks,
                'in_progress' => $inProgress,
                'pending_tasks' => $pending,
                'overdue_tasks' => $overdue,
                'blocked_tasks' => $blocked,
                'pending_reviews' => $pendingReview,
                'completion_rate' => $completionRate,
            ];
        });

        $totalEligible = $rows->sum('total_tasks');
        $totalCompleted = $rows->sum('completed_tasks');
        $orgCompletionRate = $totalEligible > 0 ? (int) round(($totalCompleted / $totalEligible) * 100) : 0;

        $totals = [
            'active_projects' => $rows->sum('active_projects'),
            'total_tasks' => $totalEligible,
            'completed_tasks' => $totalCompleted,
            'in_progress' => $rows->sum('in_progress'),
            'pending_tasks' => $rows->sum('pending_tasks'),
            'overdue_tasks' => $rows->sum('overdue_tasks'),
            'blocked_tasks' => $rows->sum('blocked_tasks'),
            'pending_reviews' => $rows->sum('pending_reviews'),
            'completion_rate' => $orgCompletionRate,
        ];

        return [
            'rows' => $rows,
            'totals' => $totals,
            'reporting_month' => $selectedMonth,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ];
    }

    /**
     * Get tasks grouped by status and priority for charts.
     */
    public function getChartData(?User $user = null, array $filters = []): array
    {
        $taskQuery = $this->buildTaskQuery($user, $filters);
        $tasks = $taskQuery->get();

        $statuses = ['backlog', 'to_do', 'in_progress', 'blocked', 'in_review', 'revision_required', 'completed', 'cancelled'];
        $statusCounts = [];
        foreach ($statuses as $status) {
            $statusCounts[$status] = $tasks->where('status', $status)->count();
        }

        $priorities = ['low', 'medium', 'high', 'urgent'];
        $priorityCounts = [];
        foreach ($priorities as $priority) {
            $priorityCounts[$priority] = $tasks->where('priority', $priority)->count();
        }

        return [
            'status' => $statusCounts,
            'priority' => $priorityCounts,
        ];
    }

    protected function buildTaskQuery(?User $user, array $filters): Builder
    {
        $query = Task::query()->with(['project', 'assignee']);

        // Scope to user role if employee
        if ($user && $user->isEmployee() && ! $user->isAdmin()) {
            $emp = $user->employee;
            if ($emp) {
                $ledProjectIds = $emp->ledProjects()->pluck('id')->toArray();
                $query->where(function ($q) use ($emp, $ledProjectIds) {
                    $q->where('assigned_to', $emp->id);
                    if (! empty($ledProjectIds)) {
                        $q->orWhereIn('project_id', $ledProjectIds);
                    }
                });
            }
        }

        if (! empty($filters['project_id'])) {
            $query->where('project_id', $filters['project_id']);
        }

        if (! empty($filters['employee_id'])) {
            $query->where('assigned_to', $filters['employee_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['priority'])) {
            $query->where('priority', $filters['priority']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('due_date', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('due_date', '<=', $filters['date_to']);
        }

        return $query;
    }

    protected function buildProjectQuery(?User $user, array $filters): Builder
    {
        $query = Project::query()->with(['leader', 'members']);

        if ($user && $user->isEmployee() && ! $user->isAdmin()) {
            $emp = $user->employee;
            if ($emp) {
                $query->where(function ($q) use ($emp) {
                    $q->where('leader_id', $emp->id)
                        ->orWhereHas('members', fn ($m) => $m->where('employees.id', $emp->id));
                });
            }
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query;
    }
}
