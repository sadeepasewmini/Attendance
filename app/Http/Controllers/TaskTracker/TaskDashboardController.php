<?php

namespace App\Http\Controllers\TaskTracker;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskActivityLog;
use App\Services\TaskAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaskDashboardController extends Controller
{
    public function __construct(
        protected TaskAnalyticsService $analyticsService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $filters = $request->only(['project_id', 'status', 'priority', 'assigned_to', 'search', 'month']);
        $metrics = $this->analyticsService->getSummaryMetrics($user, $filters);
        $chartData = $this->analyticsService->getChartData($user, $filters);

        // Fetch recent / urgent tasks
        $taskQuery = Task::with(['project', 'assignee']);

        if ($user->isEmployee() && ! $user->isAdmin()) {
            $employeeId = $user->employee?->id;
            $ledProjectIds = $user->employee?->ledProjects()->pluck('id')->toArray() ?? [];
            $taskQuery->where(function ($q) use ($employeeId, $ledProjectIds) {
                $q->where('assigned_to', $employeeId);
                if (! empty($ledProjectIds)) {
                    $q->orWhereIn('project_id', $ledProjectIds);
                }
            });
        }

        $urgentTasks = (clone $taskQuery)
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->where(function ($q) {
                $q->where('priority', 'urgent')
                    ->orWhere('priority', 'high')
                    ->orWhere(function ($sq) {
                        $sq->whereNotNull('due_date')->where('due_date', '<=', now()->addDays(2));
                    });
            })
            ->orderByRaw("FIELD(priority, 'urgent', 'high', 'medium', 'low')")
            ->orderBy('due_date')
            ->limit(6)
            ->get();

        $activeProjects = Project::with(['leader', 'members'])
            ->active()
            ->whereNotIn('status', ['completed', 'cancelled']);

        if ($user->isEmployee() && ! $user->isAdmin()) {
            $employeeId = $user->employee?->id;
            $activeProjects->where(function ($q) use ($employeeId) {
                $q->where('leader_id', $employeeId)
                    ->orWhereHas('members', fn ($m) => $m->where('employees.id', $employeeId));
            });
        }

        $recentProjects = $activeProjects->latest()->limit(5)->get();

        $activityQuery = TaskActivityLog::with(['task.project', 'user'])->latest();
        if ($user->isEmployee() && ! $user->isAdmin()) {
            $employeeId = $user->employee?->id;
            $activityQuery->whereHas('task', function ($tq) use ($employeeId) {
                $tq->where('assigned_to', $employeeId)
                    ->orWhereHas('project', function ($pq) use ($employeeId) {
                        $pq->where('leader_id', $employeeId)
                            ->orWhereHas('members', fn ($m) => $m->where('employees.id', $employeeId));
                    });
            });
        }
        $recentActivities = $activityQuery->limit(8)->get();

        return view('tasks.dashboard', [
            'metrics' => $metrics,
            'chartData' => $chartData,
            'urgentTasks' => $urgentTasks,
            'recentProjects' => $recentProjects,
            'recentActivities' => $recentActivities,
        ]);
    }
}
