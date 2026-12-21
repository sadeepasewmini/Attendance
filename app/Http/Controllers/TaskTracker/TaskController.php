<?php

namespace App\Http\Controllers\TaskTracker;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Requests\UpdateTaskStatusRequest;
use App\Models\Employee;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskActivityLog;
use App\Models\TaskAttachment;
use App\Models\TaskComment;
use App\Services\ProjectProgressService;
use App\Services\TaskAssignmentService;
use App\Services\TaskNotificationService;
use App\Services\TaskWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TaskController extends Controller
{
    public function __construct(
        protected TaskWorkflowService $workflowService,
        protected TaskAssignmentService $assignmentService,
        protected ProjectProgressService $progressService,
        protected TaskNotificationService $notificationService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $query = Task::with(['project', 'assignee', 'comments', 'attachments']);

        // Authorization scope for employee
        if ($user->isEmployee() && ! $user->isAdmin()) {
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

        // Filters
        if ($request->filled('project_id')) {
            $query->where('project_id', $request->input('project_id'));
        }

        if ($request->filled('assignee_id')) {
            $query->where('assigned_to', $request->input('assignee_id'));
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->input('priority'));
        }

        if ($request->filled('status')) {
            $status = $request->input('status');
            if ($status === 'overdue') {
                $query->overdue();
            } elseif ($status === 'due_today') {
                $query->dueToday();
            } else {
                $query->where('status', $status);
            }
        }

        if ($request->filled('filter')) {
            $filter = $request->input('filter');
            if ($filter === 'overdue') {
                $query->overdue();
            } elseif ($filter === 'due_today') {
                $query->dueToday();
            } elseif ($filter === 'in_progress') {
                $query->inProgress();
            } elseif ($filter === 'in_review') {
                $query->inReview();
            } elseif ($filter === 'completed') {
                $query->completed();
            } elseif ($filter === 'blocked') {
                $query->blocked();
            }
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('task_code', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Sorting
        $sort = $request->input('sort', 'priority');
        if ($sort === 'due_date') {
            $query->orderByRaw('due_date IS NULL, due_date ASC');
        } elseif ($sort === 'recent') {
            $query->latest('updated_at');
        } elseif ($sort === 'project') {
            $query->join('projects', 'tasks.project_id', '=', 'projects.id')
                ->orderBy('projects.name')
                ->select('tasks.*');
        } else {
            $query->orderByRaw("FIELD(priority, 'urgent', 'high', 'medium', 'low')")->orderBy('due_date');
        }

        $tasks = $query->paginate(15)->withQueryString();

        $projects = Project::active()->orderBy('name')->get();
        $employees = Employee::orderBy('full_name')->get();

        return view('tasks.index', [
            'tasks' => $tasks,
            'projects' => $projects,
            'employees' => $employees,
            'currentFilter' => $request->input('filter') ?? $request->input('status'),
        ]);
    }

    public function create(Request $request): View
    {
        $selectedProjectId = $request->input('project_id');
        $selectedProject = $selectedProjectId ? Project::find($selectedProjectId) : null;

        Gate::authorize('create', [Task::class, $selectedProject]);

        $user = $request->user();
        $projectsQuery = Project::active();
        if ($user->isEmployee() && ! $user->isAdmin()) {
            $projectsQuery->where('leader_id', $user->employee?->id);
        }
        $projects = $projectsQuery->orderBy('name')->get();

        $employees = Employee::orderBy('full_name')->get();
        $otherTasks = Task::whereNotIn('status', ['completed', 'cancelled'])
            ->when($selectedProjectId, fn ($q) => $q->where('project_id', $selectedProjectId))
            ->get();

        return view('tasks.create', [
            'projects' => $projects,
            'employees' => $employees,
            'selectedProject' => $selectedProject,
            'otherTasks' => $otherTasks,
        ]);
    }

    public function store(StoreTaskRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $project = Project::findOrFail($validated['project_id']);

        Gate::authorize('create', [Task::class, $project]);

        $task = DB::transaction(function () use ($validated, $project, $request) {
            // Generate unique sequential Task Code e.g. PRJ-001-T01 or TSK-1001
            $nextSeq = Task::where('project_id', $project->id)->count() + 1;
            $taskCode = sprintf('%s-T%02d', $project->code, $nextSeq);
            // Ensure uniqueness
            while (Task::where('task_code', $taskCode)->exists()) {
                $nextSeq++;
                $taskCode = sprintf('%s-T%02d', $project->code, $nextSeq);
            }

            $task = Task::create([
                'task_code' => $taskCode,
                'project_id' => $project->id,
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'assigned_to' => $validated['assigned_to'] ?? null,
                'created_by' => $request->user()->id,
                'priority' => $validated['priority'],
                'status' => $validated['status'],
                'start_date' => $validated['start_date'] ?? null,
                'due_date' => $validated['due_date'] ?? null,
                'estimated_hours' => $validated['estimated_hours'] ?? 0.00,
                'progress_percent' => $validated['progress_percent'] ?? 0,
            ]);

            // Dependencies
            if (! empty($validated['dependencies'])) {
                $task->dependencies()->sync($validated['dependencies']);
            }

            // Sync assignee into project_members
            if ($task->assigned_to) {
                $this->assignmentService->assign($task, $task->assigned_to, $request->user());
            }

            // Activity Log
            TaskActivityLog::create([
                'task_id' => $task->id,
                'user_id' => $request->user()->id,
                'action' => 'created',
                'description' => "Task '{$task->title}' ({$task->task_code}) created by {$request->user()->name}.",
            ]);

            $this->progressService->recalculate($project);

            return $task;
        });

        return redirect()->route('tasktracker.tasks.show', $task)
            ->with('success', "Task '{$task->title}' ({$task->task_code}) created successfully.");
    }

    public function show(Task $task): View
    {
        Gate::authorize('view', $task);

        $task->load([
            'project.leader.user',
            'project.members',
            'assignee.user',
            'creator',
            'dependencies',
            'dependentOnMe',
            'comments.user',
            'attachments.user',
            'activityLogs.user',
        ]);

        $projectMembers = $task->project?->members ?? collect();
        $allTasksInProject = $task->project ? $task->project->tasks()->where('id', '!=', $task->id)->get() : collect();

        return view('tasks.show', [
            'task' => $task,
            'projectMembers' => $projectMembers,
            'allTasksInProject' => $allTasksInProject,
        ]);
    }

    public function edit(Task $task): View
    {
        Gate::authorize('update', $task);

        $task->load(['project', 'assignee', 'dependencies']);
        $project = $task->project;
        $employees = Employee::orderBy('full_name')->get();
        $otherTasks = $project
            ? Task::where('project_id', $project->id)->where('id', '!=', $task->id)->get()
            : collect();

        return view('tasks.edit', [
            'task' => $task,
            'project' => $project,
            'employees' => $employees,
            'otherTasks' => $otherTasks,
            'selectedDependencies' => $task->dependencies()->pluck('tasks.id')->toArray(),
        ]);
    }

    public function update(UpdateTaskRequest $request, Task $task): RedirectResponse
    {
        Gate::authorize('update', $task);

        $validated = $request->validated();

        DB::transaction(function () use ($task, $validated, $request) {
            $oldAssignee = $task->assigned_to;
            $newAssignee = $validated['assigned_to'] ?? null;

            $task->update([
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'priority' => $validated['priority'],
                'status' => $validated['status'],
                'start_date' => $validated['start_date'] ?? null,
                'due_date' => $validated['due_date'] ?? null,
                'estimated_hours' => $validated['estimated_hours'] ?? $task->estimated_hours,
                'actual_hours' => $validated['actual_hours'] ?? $task->actual_hours,
                'progress_percent' => $validated['progress_percent'] ?? $task->progress_percent,
                'blocker_reason' => $validated['blocker_reason'] ?? $task->blocker_reason,
                'review_notes' => $validated['review_notes'] ?? $task->review_notes,
            ]);

            // Dependencies
            if (isset($validated['dependencies'])) {
                $task->dependencies()->sync($validated['dependencies']);
            }

            // Assignee change
            if ($oldAssignee != $newAssignee) {
                $this->assignmentService->assign($task, $newAssignee, $request->user());
            }

            TaskActivityLog::create([
                'task_id' => $task->id,
                'user_id' => $request->user()->id,
                'action' => 'updated',
                'description' => "Task details updated by {$request->user()->name}.",
            ]);

            if ($task->project) {
                $this->progressService->recalculate($task->project);
            }
        });

        return redirect()->route('tasktracker.tasks.show', $task)
            ->with('success', "Task '{$task->task_code}' updated successfully.");
    }

    public function destroy(Task $task): RedirectResponse
    {
        Gate::authorize('delete', $task);

        $project = $task->project;
        $title = $task->title;
        $task->delete();

        if ($project) {
            $this->progressService->recalculate($project);
        }

        return redirect()->route('tasktracker.tasks.index')
            ->with('success', "Task '{$title}' was deleted.");
    }

    public function updateStatus(UpdateTaskStatusRequest $request, Task $task): RedirectResponse
    {
        Gate::authorize('updateStatus', $task);

        $validated = $request->validated();
        $this->workflowService->transition($task, $validated, $request->user());

        return back()->with('success', "Task '{$task->task_code}' status updated to '{$task->status_label}'.");
    }

    public function addComment(Request $request, Task $task): RedirectResponse
    {
        Gate::authorize('comment', $task);

        $request->validate([
            'comment' => ['required', 'string', 'max:2000'],
        ]);

        $comment = TaskComment::create([
            'task_id' => $task->id,
            'user_id' => $request->user()->id,
            'comment' => $request->input('comment'),
        ]);

        TaskActivityLog::create([
            'task_id' => $task->id,
            'user_id' => $request->user()->id,
            'action' => 'commented',
            'description' => "{$request->user()->name} added a comment.",
        ]);

        $this->notificationService->notifyComment($task, $comment->comment, $request->user());

        return back()->with('success', 'Comment added.');
    }

    public function uploadAttachment(Request $request, Task $task): RedirectResponse
    {
        Gate::authorize('view', $task);

        $request->validate([
            'file' => ['required', 'file', 'max:10240', 'mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx,zip,txt'],
        ]);

        $file = $request->file('file');
        $fileName = basename((string) $file->getClientOriginalName());
        $ext = strtolower((string) $file->getClientOriginalExtension());
        $randomName = Str::random(40).($ext !== '' ? '.'.$ext : '');
        $filePath = $file->storeAs('task_attachments', $randomName, 'local');

        TaskAttachment::create([
            'task_id' => $task->id,
            'user_id' => $request->user()->id,
            'file_name' => $fileName,
            'file_path' => $filePath,
            'file_size' => $file->getSize(),
            'mime_type' => $file->getMimeType() ?: $file->getClientMimeType(),
        ]);

        TaskActivityLog::create([
            'task_id' => $task->id,
            'user_id' => $request->user()->id,
            'action' => 'file_uploaded',
            'description' => "Uploaded file '{$fileName}'.",
        ]);

        return back()->with('success', "File '{$fileName}' uploaded successfully.");
    }

    public function downloadAttachment(TaskAttachment $attachment): StreamedResponse
    {
        Gate::authorize('view', $attachment->task);

        $disk = Storage::disk('local')->exists($attachment->file_path)
            ? 'local'
            : (Storage::disk('public')->exists($attachment->file_path) ? 'public' : null);

        if (! $disk) {
            abort(404, 'File not found on server.');
        }

        return Storage::disk($disk)->download($attachment->file_path, basename($attachment->file_name), [
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
