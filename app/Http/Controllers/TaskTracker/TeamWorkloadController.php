<?php

namespace App\Http\Controllers\TaskTracker;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Services\TaskAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TeamWorkloadController extends Controller
{
    public function __construct(
        protected TaskAnalyticsService $analyticsService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $projectId = $request->input('project_id');
        $search = $request->input('search');
        $level = $request->input('level');
        $sort = $request->input('sort', 'workload');

        $workloads = $this->analyticsService->getTeamWorkload($user, $projectId ? (int) $projectId : null);

        // Projects for filter
        $projectsQuery = Project::active();
        if ($user->isEmployee() && ! $user->isAdmin()) {
            $employeeId = $user->employee?->id ?? 0;
            $projectsQuery->where('leader_id', $employeeId);
        }
        $projects = $projectsQuery->orderBy('name')->get();

        // Calculate KPI summary stats from all workloads before filtering
        $totalMembers = $workloads->count();
        $optimalCount = $workloads->where('workload_level', 'normal')->count();
        $highCount = $workloads->where('workload_level', 'high')->count();
        $overloadedCount = $workloads->where('workload_level', 'overloaded')->count();
        $totalActiveTasks = (int) $workloads->sum('active_tasks_count');
        $totalEstimatedHours = (float) $workloads->sum('estimated_hours');

        // Chart Data
        $chartData = [
            'capacity' => [
                'labels' => ['Optimal', 'High', 'Overloaded'],
                'data' => [$optimalCount, $highCount, $overloadedCount],
                'colors' => ['#10B981', '#F59E0B', '#EF4444'],
            ],
            'effort' => [
                'labels' => $workloads->sortByDesc('estimated_hours')->take(8)->map(fn ($w) => Str::limit($w['employee']->full_name, 12))->values()->toArray(),
                'hours' => $workloads->sortByDesc('estimated_hours')->take(8)->map(fn ($w) => $w['estimated_hours'])->values()->toArray(),
                'tasks' => $workloads->sortByDesc('estimated_hours')->take(8)->map(fn ($w) => $w['active_tasks_count'])->values()->toArray(),
            ],
        ];

        // Apply filters on the collection
        $filteredWorkloads = $workloads;
        if ($search) {
            $filteredWorkloads = $filteredWorkloads->filter(function ($w) use ($search) {
                return str_contains(strtolower($w['employee']->full_name), strtolower($search)) ||
                    str_contains(strtolower($w['employee']->employee_id), strtolower($search)) ||
                    str_contains(strtolower($w['employee']->job_position ?? ''), strtolower($search));
            });
        }

        if ($level) {
            $levelMap = ['optimal' => 'normal', 'high' => 'high', 'overloaded' => 'overloaded'];
            $targetLevel = $levelMap[$level] ?? $level;
            $filteredWorkloads = $filteredWorkloads->where('workload_level', $targetLevel);
        }

        // Apply sorting
        if ($sort === 'tasks') {
            $filteredWorkloads = $filteredWorkloads->sortByDesc('active_tasks_count');
        } elseif ($sort === 'hours') {
            $filteredWorkloads = $filteredWorkloads->sortByDesc('estimated_hours');
        } elseif ($sort === 'overdue') {
            $filteredWorkloads = $filteredWorkloads->sortByDesc('overdue_count');
        } elseif ($sort === 'name') {
            $filteredWorkloads = $filteredWorkloads->sortBy(fn ($w) => $w['employee']->full_name);
        } else {
            // Default sort: overloaded first, then high, then normal, by estimated_hours desc
            $filteredWorkloads = $filteredWorkloads->sortByDesc(function ($w) {
                $priority = match ($w['workload_level']) {
                    'overloaded' => 3000,
                    'high' => 2000,
                    default => 1000,
                };

                return $priority + $w['estimated_hours'];
            });
        }

        return view('tasks.team_workload', [
            'workloads' => $filteredWorkloads,
            'allWorkloads' => $workloads,
            'projects' => $projects,
            'selectedProjectId' => $projectId,
            'totalMembers' => $totalMembers,
            'optimalCount' => $optimalCount,
            'highCount' => $highCount,
            'overloadedCount' => $overloadedCount,
            'totalActiveTasks' => $totalActiveTasks,
            'totalEstimatedHours' => $totalEstimatedHours,
            'chartData' => $chartData,
        ]);
    }
}
