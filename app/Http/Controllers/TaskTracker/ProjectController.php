<?php

namespace App\Http\Controllers\TaskTracker;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Models\Employee;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Services\ProjectProgressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function __construct(
        protected ProjectProgressService $progressService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $query = Project::with(['leader', 'members', 'tasks']);

        // Scope projects for non-admin
        if ($user->isEmployee() && ! $user->isAdmin()) {
            $employeeId = $user->employee?->id;
            $query->where(function ($q) use ($employeeId) {
                $q->where('leader_id', $employeeId)
                    ->orWhereHas('members', fn ($m) => $m->where('employees.id', $employeeId));
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->input('priority'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->boolean('archived')) {
            $query->archived();
        } else {
            $query->active();
        }

        $projects = $query->latest()->paginate(12)->withQueryString();
        $allEmployees = Employee::orderBy('full_name')->get();

        return view('tasks.projects.index', [
            'projects' => $projects,
            'allEmployees' => $allEmployees,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Project::class);

        $employees = Employee::orderBy('full_name')->get();

        return view('tasks.projects.create', [
            'employees' => $employees,
            'suggestedCode' => Project::generateNextCode(),
        ]);
    }

    public function store(StoreProjectRequest $request): RedirectResponse
    {
        Gate::authorize('create', Project::class);

        $validated = $request->validated();

        $project = DB::transaction(function () use ($validated, $request) {
            $projectCode = ! empty($validated['code'])
                ? strtoupper(trim($validated['code']))
                : Project::generateNextCode();

            $project = Project::create([
                'name' => $validated['name'],
                'code' => $projectCode,
                'description' => $validated['description'] ?? null,
                'leader_id' => $validated['leader_id'] ?? null,
                'created_by' => $request->user()->id,
                'priority' => $validated['priority'],
                'status' => $validated['status'],
                'start_date' => $validated['start_date'] ?? null,
                'deadline' => $validated['deadline'] ?? null,
            ]);

            // Sync members
            $memberIds = collect($validated['members'] ?? []);
            if ($project->leader_id && ! $memberIds->contains($project->leader_id)) {
                $memberIds->push($project->leader_id);
            }

            foreach ($memberIds as $empId) {
                ProjectMember::create([
                    'project_id' => $project->id,
                    'employee_id' => $empId,
                    'role' => ($empId == $project->leader_id) ? 'leader' : 'member',
                    'joined_at' => now(),
                ]);
            }

            return $project;
        });

        return redirect()->route('tasktracker.projects.show', $project)
            ->with('success', "Project '{$project->name}' created successfully.");
    }

    public function show(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        $project->load([
            'leader.user',
            'creator',
            'members.user',
            'tasks.assignee.user',
            'tasks.comments.user',
            'tasks.attachments',
            'tasks.activityLogs.user',
        ]);

        $tasksQuery = $project->tasks()->with(['assignee', 'comments', 'attachments']);

        if ($request->filled('status')) {
            $tasksQuery->where('status', $request->input('status'));
        }

        if ($request->filled('priority')) {
            $tasksQuery->where('priority', $request->input('priority'));
        }

        if ($request->filled('assignee_id')) {
            $tasksQuery->where('assigned_to', $request->input('assignee_id'));
        }

        $tasks = $tasksQuery->orderByRaw("FIELD(priority, 'urgent', 'high', 'medium', 'low')")->get();
        $allEmployees = Employee::orderBy('full_name')->get();

        return view('tasks.projects.show', [
            'project' => $project,
            'tasks' => $tasks,
            'allEmployees' => $allEmployees,
        ]);
    }

    public function edit(Project $project): View
    {
        Gate::authorize('update', $project);

        $employees = Employee::orderBy('full_name')->get();
        $selectedMemberIds = $project->members()->pluck('employees.id')->toArray();

        return view('tasks.projects.edit', [
            'project' => $project,
            'employees' => $employees,
            'selectedMemberIds' => $selectedMemberIds,
        ]);
    }

    public function update(UpdateProjectRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        $validated = $request->validated();

        DB::transaction(function () use ($project, $validated) {
            $project->update([
                'name' => $validated['name'],
                'code' => strtoupper($validated['code']),
                'description' => $validated['description'] ?? null,
                'leader_id' => $validated['leader_id'] ?? null,
                'priority' => $validated['priority'],
                'status' => $validated['status'],
                'start_date' => $validated['start_date'] ?? null,
                'deadline' => $validated['deadline'] ?? null,
                'is_archived' => $validated['is_archived'] ?? $project->is_archived,
            ]);

            // Sync members if provided
            if (isset($validated['members'])) {
                $memberIds = collect($validated['members']);
                if ($project->leader_id && ! $memberIds->contains($project->leader_id)) {
                    $memberIds->push($project->leader_id);
                }

                $project->members()->sync(
                    $memberIds->mapWithKeys(function ($empId) use ($project) {
                        return [$empId => [
                            'role' => ($empId == $project->leader_id) ? 'leader' : 'member',
                            'joined_at' => now(),
                        ]];
                    })
                );
            }

            $this->progressService->recalculate($project);
        });

        return redirect()->route('tasktracker.projects.show', $project)
            ->with('success', "Project '{$project->name}' updated successfully.");
    }

    public function destroy(Project $project): RedirectResponse
    {
        Gate::authorize('delete', $project);

        $name = $project->name;
        $project->delete();

        return redirect()->route('tasktracker.projects.index')
            ->with('success', "Project '{$name}' was permanently deleted.");
    }

    public function toggleArchive(Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        $project->update([
            'is_archived' => ! $project->is_archived,
        ]);

        $status = $project->is_archived ? 'archived' : 'restored to active';

        return back()->with('success', "Project '{$project->name}' was {$status}.");
    }
}
