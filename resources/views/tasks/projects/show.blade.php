@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{
    statusModalOpen: false,
    selectedTask: null,
    targetStatus: '',
    progressPercent: 0,
    explanation: '',
    blockerReason: '',
    openStatusModal(task) {
        this.selectedTask = task;
        this.targetStatus = task.status;
        this.progressPercent = task.progress_percent || 0;
        this.explanation = '';
        this.blockerReason = task.blocker_reason || '';
        this.statusModalOpen = true;
    }
}">

    <!-- Top Action & Navigation Header -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">
                <a href="{{ route('tasktracker.projects.index') }}" class="hover:underline">Projects</a>
                <span>&bull;</span>
                <span class="font-mono text-slate-700">{{ $project->code }}</span>
                @if($project->is_archived)
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-slate-200 text-slate-600">ARCHIVED</span>
                @endif
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2.5">
                <span>{{ $project->name }}</span>
            </h1>
            <div class="flex flex-wrap items-center gap-2 mt-2">
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold border {{ $project->status_badge_color }}">
                    {{ ucfirst(str_replace('_', ' ', $project->status)) }}
                </span>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold border {{ $project->priority_badge_color }}">
                    {{ ucfirst($project->priority) }} Priority
                </span>
                <span class="text-xs text-slate-400 font-mono">&bull;</span>
                <span class="text-xs text-slate-500 font-mono">
                    {{ $project->deadline ? 'Deadline: ' . $project->deadline->format('M d, Y') : 'No deadline' }}
                </span>
                @if($project->isOverdue())
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-red-100 text-red-700 border border-red-200">
                        OVERDUE
                    </span>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @can('create', [\App\Models\Task::class, $project])
                <a href="{{ route('tasktracker.tasks.create', ['project_id' => $project->id]) }}" 
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#E4262A] hover:bg-[#c71d21] text-white text-xs font-bold transition-all shadow-md shadow-red-500/20 cursor-pointer">
                    <x-icon name="plus" class="w-4 h-4 text-white" />
                    <span>Add Task</span>
                </a>
            @endcan

            @can('update', $project)
                <a href="{{ route('tasktracker.projects.edit', $project) }}" 
                   class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all cursor-pointer">
                    <x-icon name="edit" class="w-4 h-4 text-slate-600" />
                    <span>Edit</span>
                </a>

                <form action="{{ route('tasktracker.projects.toggleArchive', $project) }}" method="POST">
                    @csrf
                    <button type="submit" class="px-3.5 py-2.5 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-600 text-xs font-bold transition-all cursor-pointer">
                        {{ $project->is_archived ? 'Restore' : 'Archive' }}
                    </button>
                </form>
            @endcan

            @can('delete', $project)
                <form action="{{ route('tasktracker.projects.destroy', $project) }}" method="POST" onsubmit="return confirm('Permanently delete project and all its tasks?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="p-2.5 rounded-xl border border-red-200 hover:bg-red-50 text-red-600 text-xs font-bold transition-all cursor-pointer" title="Delete Project">
                        <x-icon name="trash-2" class="w-4 h-4" />
                    </button>
                </form>
            @endcan
        </div>
    </div>

    <!-- Description & Progress Overview -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left: Project Scope & Specs -->
        <div class="lg:col-span-2 bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
            <div>
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-400 mb-1">Project Scope & Description</h3>
                <p class="text-xs text-slate-700 leading-relaxed whitespace-pre-line">
                    {{ $project->description ?: 'No detailed scope provided for this project.' }}
                </p>
            </div>

            <!-- Weighted Progress Meter -->
            <div class="pt-4 border-t border-slate-100 space-y-2">
                <div class="flex items-center justify-between text-xs">
                    <span class="font-extrabold text-slate-700 uppercase tracking-wider">Weighted Delivery Progress</span>
                    <span class="font-mono font-black text-slate-900 text-sm">{{ $project->progress_percent }}%</span>
                </div>
                <div class="w-full bg-slate-100 h-2.5 rounded-full overflow-hidden">
                    <div class="bg-[#E4262A] h-full rounded-full transition-all duration-500" style="width: {{ $project->progress_percent }}%"></div>
                </div>
                <p class="text-[11px] text-slate-400">
                    Calculated automatically from task effort estimates and completion status.
                </p>
            </div>

            <!-- Key Metric Counters -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2">
                <div class="p-3 bg-slate-50 rounded-xl border border-slate-100">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 block">Total Tasks</span>
                    <span class="text-lg font-black font-mono text-slate-900">{{ $project->tasks->count() }}</span>
                </div>
                <div class="p-3 bg-emerald-50/50 rounded-xl border border-emerald-100">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-600 block">Completed</span>
                    <span class="text-lg font-black font-mono text-emerald-700">{{ $project->tasks->where('status', 'completed')->count() }}</span>
                </div>
                <div class="p-3 bg-blue-50/50 rounded-xl border border-blue-100">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-blue-600 block">In Progress</span>
                    <span class="text-lg font-black font-mono text-blue-700">{{ $project->tasks->where('status', 'in_progress')->count() }}</span>
                </div>
                <div class="p-3 bg-slate-50 rounded-xl border border-slate-100">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 block">Est. Effort</span>
                    <span class="text-lg font-black font-mono text-slate-900">{{ $project->estimated_total_hours }}h</span>
                </div>
            </div>
        </div>

        <!-- Right: Team Roster -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-700">Project Team Roster</h3>
                <span class="text-[11px] font-mono text-slate-400">{{ $project->members->count() }} Members</span>
            </div>

            <!-- Leader Highlight -->
            <div class="p-3 rounded-xl bg-purple-50/50 border border-purple-100 flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-purple-100 text-purple-700 flex items-center justify-center font-bold text-xs shrink-0">
                    ★
                </div>
                <div class="min-w-0">
                    <span class="text-[10px] uppercase font-black text-purple-600 tracking-wider block">Project Leader</span>
                    <p class="text-xs font-bold text-slate-900 truncate">{{ $project->leader?->full_name ?? 'Not Assigned' }}</p>
                    <p class="text-[11px] text-slate-500 truncate">{{ $project->leader?->job_position ?? '' }}</p>
                </div>
            </div>

            <!-- Members List -->
            <div class="space-y-2 max-h-56 overflow-y-auto pr-1">
                @forelse($project->members as $member)
                    <div class="flex items-center justify-between p-2 rounded-lg hover:bg-slate-50 transition-colors">
                        <div class="flex items-center gap-2.5 truncate">
                            <div class="w-7 h-7 rounded-lg bg-slate-200 text-slate-700 flex items-center justify-center text-xs font-bold shrink-0">
                                {{ substr($member->full_name, 0, 1) }}
                            </div>
                            <div class="truncate">
                                <p class="text-xs font-bold text-slate-800 truncate">{{ $member->full_name }}</p>
                                <p class="text-[10px] text-slate-400 truncate">{{ $member->job_position }}</p>
                            </div>
                        </div>
                        <span class="text-[10px] font-bold font-mono text-slate-500 bg-slate-100 px-2 py-0.5 rounded">
                            {{ $project->tasks->where('assigned_to', $member->id)->count() }} tasks
                        </span>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 text-center py-4">No team members assigned.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Project Tasks Section -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100 pb-4">
            <div>
                <h2 class="text-base font-extrabold text-slate-900 tracking-tight">Project Tasks & Deliverables</h2>
                <p class="text-xs text-slate-500">All work items created under {{ $project->code }}.</p>
            </div>

            <!-- Task Filters in Project Details -->
            <form method="GET" action="{{ route('tasktracker.projects.show', $project) }}" class="flex flex-wrap items-center gap-2">
                <select name="status" onchange="this.form.submit()" class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs bg-white text-slate-700 outline-none">
                    <option value="">All Statuses</option>
                    <option value="to_do" {{ request('status') === 'to_do' ? 'selected' : '' }}>To Do</option>
                    <option value="in_progress" {{ request('status') === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                    <option value="blocked" {{ request('status') === 'blocked' ? 'selected' : '' }}>Blocked</option>
                    <option value="in_review" {{ request('status') === 'in_review' ? 'selected' : '' }}>In Review</option>
                    <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                </select>

                <select name="priority" onchange="this.form.submit()" class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs bg-white text-slate-700 outline-none">
                    <option value="">All Priorities</option>
                    <option value="urgent" {{ request('priority') === 'urgent' ? 'selected' : '' }}>Urgent</option>
                    <option value="high" {{ request('priority') === 'high' ? 'selected' : '' }}>High</option>
                    <option value="medium" {{ request('priority') === 'medium' ? 'selected' : '' }}>Medium</option>
                    <option value="low" {{ request('priority') === 'low' ? 'selected' : '' }}>Low</option>
                </select>

                @if(request()->hasAny(['status', 'priority', 'assignee_id']))
                    <a href="{{ route('tasktracker.projects.show', $project) }}" class="p-1.5 text-slate-400 hover:text-red-500 rounded" title="Clear Filters">
                        <x-icon name="x" class="w-4 h-4" />
                    </a>
                @endif
            </form>
        </div>

        <!-- Tasks Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700">
                <thead class="bg-slate-50 border-b border-slate-200 text-[10px] uppercase font-extrabold tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Task ID</th>
                        <th class="px-4 py-3">Title</th>
                        <th class="px-4 py-3">Assignee</th>
                        <th class="px-4 py-3">Priority</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Progress</th>
                        <th class="px-4 py-3">Due Date</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($tasks as $task)
                        <tr class="hover:bg-slate-50/70 transition-colors {{ $task->isOverdue() ? 'bg-red-50/15' : '' }}">
                            <td class="px-4 py-3 font-mono font-bold text-slate-900 whitespace-nowrap">
                                {{ $task->task_code }}
                            </td>
                            <td class="px-4 py-3 font-semibold text-slate-900 max-w-xs truncate">
                                <a href="{{ route('tasktracker.tasks.show', $task) }}" class="hover:text-[#E4262A] transition-colors">
                                    {{ $task->title }}
                                </a>
                                @if($task->status === 'blocked')
                                    <span class="text-[10px] text-red-600 block font-medium truncate">Blocker: {{ $task->blocker_reason }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-600 whitespace-nowrap">
                                {{ $task->assignee?->full_name ?? 'Unassigned' }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border {{ $task->priority_badge_color }}">
                                    {{ ucfirst($task->priority) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border {{ $task->status_badge_color }}">
                                    {{ $task->status_label }}
                                </span>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <div class="w-16 bg-slate-100 h-1.5 rounded-full overflow-hidden">
                                        <div class="bg-[#E4262A] h-full rounded-full" style="width: {{ $task->progress_percent }}%"></div>
                                    </div>
                                    <span class="font-mono text-[11px] font-bold">{{ $task->progress_percent }}%</span>
                                </div>
                            </td>
                            <td class="px-4 py-3 font-mono text-[11px] whitespace-nowrap {{ $task->isOverdue() ? 'text-red-600 font-bold' : 'text-slate-600' }}">
                                {{ $task->due_date ? $task->due_date->format('Y-m-d') : 'None' }}
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                <button type="button" @click="openStatusModal(@js($task))" 
                                        class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
                                    Update
                                </button>
                                <a href="{{ route('tasktracker.tasks.show', $task) }}" 
                                   class="px-2.5 py-1 rounded-lg bg-slate-900 hover:bg-black text-white text-xs font-bold cursor-pointer">
                                    View
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-8 text-slate-400 text-xs">
                                No tasks found in this project.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Quick Status Update Modal -->
    <div x-show="statusModalOpen" 
         x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
        
        <div @click.away="statusModalOpen = false" class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl border border-slate-200 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <span class="text-[10px] font-mono font-black uppercase text-slate-400" x-text="selectedTask ? selectedTask.task_code : ''"></span>
                    <h3 class="text-base font-extrabold text-slate-900 truncate max-w-sm" x-text="selectedTask ? selectedTask.title : 'Update Task'"></h3>
                </div>
                <button @click="statusModalOpen = false" class="text-slate-400 hover:text-slate-700 p-1 rounded-lg">
                    <x-icon name="x" class="w-5 h-5" />
                </button>
            </div>

            <form :action="selectedTask ? '/tasks/items/' + selectedTask.id + '/status' : '#'" method="POST" class="space-y-4">
                @csrf
                @method('PATCH')

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Status</label>
                    <select name="status" x-model="targetStatus" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white text-slate-800 font-semibold focus:ring-2 focus:ring-[#E4262A] outline-none">
                        <option value="backlog">Backlog</option>
                        <option value="to_do">To Do</option>
                        <option value="in_progress">In Progress</option>
                        <option value="blocked">Blocked</option>
                        <option value="in_review">In Review</option>
                        @if(auth()->user()->isAdmin() || auth()->user()->isProjectLeader())
                            <option value="revision_required">Revision Required</option>
                            <option value="completed">Completed</option>
                        @endif
                    </select>
                </div>

                <div x-show="targetStatus === 'blocked'" class="space-y-1 bg-red-50 p-3 rounded-xl border border-red-200">
                    <label class="block text-xs font-bold text-red-900 flex items-center gap-1">
                        <x-icon name="alert-triangle" class="w-3.5 h-3.5 text-red-600" />
                        <span>Describe the Blocker / Obstacle *</span>
                    </label>
                    <textarea name="blocker_reason" x-model="blockerReason" rows="2" class="w-full px-3 py-2 rounded-lg border border-red-200 text-xs bg-white focus:ring-2 focus:ring-red-500 outline-none"></textarea>
                </div>

                <div>
                    <div class="flex items-center justify-between text-xs font-bold text-slate-700 mb-1">
                        <span>Progress Percentage</span>
                        <span class="font-mono text-[#E4262A]" x-text="progressPercent + '%'"></span>
                    </div>
                    <input type="range" name="progress_percent" min="0" max="100" step="5" x-model="progressPercent" class="w-full accent-[#E4262A] cursor-pointer">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Note / Explanation (Optional)</label>
                    <input type="text" name="explanation" x-model="explanation" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#E4262A] outline-none">
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                    <button type="button" @click="statusModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#E4262A] hover:bg-[#c71d21] text-white text-xs font-bold shadow-md shadow-red-500/20">
                        Update Task
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
