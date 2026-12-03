<?php

namespace App\Http\Controllers\TaskTracker;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MyTasksController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $employee = $user->employee;
        $viewMode = $request->input('view', 'kanban'); // kanban, list, calendar, table

        $taskQuery = Task::with(['project', 'assignee', 'comments', 'attachments']);

        if ($user->isAdmin()) {
            if ($request->filled('employee_id')) {
                $taskQuery->where('assigned_to', $request->input('employee_id'));
            }
        } else {
            $employeeId = $employee?->id ?? 0;
            $taskQuery->where(function ($q) use ($employeeId) {
                $q->where('assigned_to', $employeeId)
                    ->orWhereHas('project', fn ($pq) => $pq->where('leader_id', $employeeId));
            });
        }

        // Filters
        if ($request->filled('project_id')) {
            $taskQuery->where('project_id', $request->input('project_id'));
        }

        if ($request->filled('priority')) {
            $taskQuery->where('priority', $request->input('priority'));
        }

        if ($request->filled('status')) {
            $status = $request->input('status');
            if ($status === 'overdue') {
                $taskQuery->overdue();
            } elseif ($status === 'due_today') {
                $taskQuery->dueToday();
            } else {
                $taskQuery->where('status', $status);
            }
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $taskQuery->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('task_code', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Sorting
        $sort = $request->input('sort', 'priority');
        if ($sort === 'due_date') {
            $taskQuery->orderByRaw('due_date IS NULL, due_date ASC');
        } elseif ($sort === 'recent') {
            $taskQuery->latest('updated_at');
        } elseif ($sort === 'project') {
            $taskQuery->join('projects', 'tasks.project_id', '=', 'projects.id')
                ->orderBy('projects.name')
                ->select('tasks.*');
        } else {
            $taskQuery->orderByRaw("FIELD(priority, 'urgent', 'high', 'medium', 'low')")->orderBy('due_date');
        }

        $allTasks = $taskQuery->get();

        // Group into Kanban columns
        $kanbanColumns = [
            'backlog' => [
                'title' => 'Backlog',
                'color' => 'slate',
                'tasks' => $allTasks->where('status', 'backlog'),
            ],
            'to_do' => [
                'title' => 'To Do',
                'color' => 'indigo',
                'tasks' => $allTasks->where('status', 'to_do'),
            ],
            'in_progress' => [
                'title' => 'In Progress',
                'color' => 'blue',
                'tasks' => $allTasks->where('status', 'in_progress'),
            ],
            'blocked' => [
                'title' => 'Blocked',
                'color' => 'red',
                'tasks' => $allTasks->where('status', 'blocked'),
            ],
            'in_review' => [
                'title' => 'In Review',
                'color' => 'amber',
                'tasks' => $allTasks->where('status', 'in_review'),
            ],
            'revision_required' => [
                'title' => 'Revision Required',
                'color' => 'orange',
                'tasks' => $allTasks->where('status', 'revision_required'),
            ],
            'completed' => [
                'title' => 'Completed',
                'color' => 'emerald',
                'tasks' => $allTasks->where('status', 'completed'),
            ],
        ];

        // Calendar data (Month grid)
        $month = $request->input('month', now()->format('Y-m'));
        $calendarStart = Carbon::parse($month)->startOfMonth()->startOfWeek(Carbon::MONDAY);
        $calendarEnd = Carbon::parse($month)->endOfMonth()->endOfWeek(Carbon::SUNDAY);
        $calendarDays = [];

        $currentDay = $calendarStart->copy();
        while ($currentDay->lte($calendarEnd)) {
            $dateStr = $currentDay->toDateString();
            $tasksOnDate = $allTasks->filter(function ($t) use ($dateStr) {
                return ($t->due_date && $t->due_date->toDateString() === $dateStr) ||
                    ($t->start_date && $t->start_date->toDateString() === $dateStr);
            });

            $calendarDays[] = [
                'date' => $currentDay->copy(),
                'isCurrentMonth' => $currentDay->format('Y-m') === $month,
                'isToday' => $currentDay->isToday(),
                'tasks' => $tasksOnDate,
            ];
            $currentDay->addDay();
        }

        // Projects for filter dropdown
        $myProjects = $employee
            ? Project::active()
                ->where(function ($q) use ($employee) {
                    $q->where('leader_id', $employee->id)
                        ->orWhereHas('members', fn ($m) => $m->where('employees.id', $employee->id));
                })
                ->orderBy('name')
                ->get()
            : Project::active()->orderBy('name')->get();

        $tasksByProject = $allTasks->groupBy('project_id');

        return view('tasks.my_tasks', [
            'viewMode' => $viewMode,
            'allTasks' => $allTasks,
            'kanbanColumns' => $kanbanColumns,
            'calendarDays' => $calendarDays,
            'currentMonth' => $month,
            'myProjects' => $myProjects,
            'tasksByProject' => $tasksByProject,
        ]);
    }

    public function myProjects(Request $request): View
    {
        $user = $request->user();
        $employee = $user->employee;

        if ($user->isAdmin()) {
            $query = Project::with(['leader', 'members', 'tasks'])
                ->active();
        } else {
            $employeeId = $employee?->id ?? 0;
            $query = Project::with(['leader', 'members', 'tasks'])
                ->where(function ($q) use ($employeeId) {
                    $q->where('leader_id', $employeeId)
                        ->orWhereHas('members', fn ($m) => $m->where('employees.id', $employeeId));
                })
                ->active();
        }

        // Search Filter
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Status Filter
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        // Role Filter (Leader vs Member)
        if ($request->filled('role') && $employee) {
            $roleFilter = $request->input('role');
            if ($roleFilter === 'leader') {
                $query->where('leader_id', $employee->id);
            } elseif ($roleFilter === 'member') {
                $query->where('leader_id', '!=', $employee->id)
                    ->whereHas('members', fn ($m) => $m->where('employees.id', $employee->id));
            }
        }

        // Sorting
        $sort = $request->input('sort', 'recent');
        if ($sort === 'progress') {
            $query->orderByDesc('progress_percent');
        } elseif ($sort === 'deadline') {
            $query->orderByRaw('deadline IS NULL, deadline ASC');
        } elseif ($sort === 'name') {
            $query->orderBy('name');
        } else {
            $query->latest();
        }

        // Summary KPI statistics (before pagination)
        $baseProjectQuery = $user->isAdmin()
            ? Project::active()
            : Project::active()->where(function ($q) use ($employee) {
                $empId = $employee?->id ?? 0;
                $q->where('leader_id', $empId)
                    ->orWhereHas('members', fn ($m) => $m->where('employees.id', $empId));
            });

        $totalProjectsCount = (clone $baseProjectQuery)->count();
        $ledProjectsCount = $employee ? (clone $baseProjectQuery)->where('leader_id', $employee->id)->count() : 0;
        $memberProjectsCount = $employee ? (clone $baseProjectQuery)->where('leader_id', '!=', $employee->id)->count() : 0;

        $myAssignedTasksCount = $employee
            ? Task::where('assigned_to', $employee->id)
                ->whereHas('project', fn ($p) => $p->active())
                ->count()
            : 0;

        $projects = $query->paginate(12)->withQueryString();

        return view('tasks.my_projects', [
            'projects' => $projects,
            'totalProjectsCount' => $totalProjectsCount,
            'ledProjectsCount' => $ledProjectsCount,
            'memberProjectsCount' => $memberProjectsCount,
            'myAssignedTasksCount' => $myAssignedTasksCount,
        ]);
    }
}
