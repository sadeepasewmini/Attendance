<?php

namespace App\Http\Controllers\TaskTracker;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Services\TaskAnalyticsService;
use Illuminate\Http\Request;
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

        $workloads = $this->analyticsService->getTeamWorkload($user, $projectId ? (int) $projectId : null);

        // Projects for filter
        $projectsQuery = Project::active();
        if ($user->isEmployee() && ! $user->isAdmin()) {
            $employeeId = $user->employee?->id ?? 0;
            $projectsQuery->where('leader_id', $employeeId);
        }
        $projects = $projectsQuery->orderBy('name')->get();

        return view('tasks.team_workload', [
            'workloads' => $workloads,
            'projects' => $projects,
            'selectedProjectId' => $projectId,
        ]);
    }
}
