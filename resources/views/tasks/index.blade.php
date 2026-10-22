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

    <!-- Header -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">
                <span>Task Tracker & Projects</span>
                <span>&bull;</span>
                <span class="text-[#E4262A] font-extrabold">ALL TRACKED TASKS</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2.5">
                <x-icon name="check-square" class="w-6 h-6 text-[#E4262A]" />
                <span>Task Management</span>
            </h1>
            <p class="text-xs text-slate-500 mt-1">
                View, filter, reassign, and track execution across all team projects.
            </p>
        </div>

        <div class="flex items-center gap-2.5">
            <a href="{{ route('tasktracker.my-tasks') }}" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer">
                <x-icon name="layout-grid" class="w-4 h-4 text-slate-600" />
                <span>My Kanban Board</span>
            </a>

            @if(auth()->user()->isAdmin() || auth()->user()->isProjectLeader())
                <a href="{{ route('tasktracker.tasks.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#E4262A] hover:bg-[#c71d21] text-white text-xs font-bold transition-all shadow-md shadow-red-500/20 cursor-pointer">
                    <x-icon name="plus" class="w-4 h-4 text-white" />
                    <span>Create Task</span>
                </a>
            @endif
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
        <form method="GET" action="{{ route('tasktracker.tasks.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <!-- Search -->
            <div class="relative">
                <x-icon name="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search title, ID..." 
                       class="w-full pl-9 pr-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#E4262A] outline-none">
            </div>

            <!-- Project Filter -->
            <div>
                <select name="project_id" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white text-slate-700 focus:ring-2 focus:ring-[#E4262A] outline-none">
                    <option value="">All Projects</option>
                    @foreach($projects as $p)
                        <option value="{{ $p->id }}" {{ request('project_id') == $p->id ? 'selected' : '' }}>
                            {{ $p->code }} - {{ $p->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Assignee Filter -->
            <div>
                <select name="assignee_id" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white text-slate-700 focus:ring-2 focus:ring-[#E4262A] outline-none">
                    <option value="">All Assignees</option>
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}" {{ request('assignee_id') == $emp->id ? 'selected' : '' }}>
                            {{ $emp->full_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Status Filter -->
            <div>
                <select name="status" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white text-slate-700 focus:ring-2 focus:ring-[#E4262A] outline-none">
                    <option value="">All Statuses</option>
                    <option value="overdue" {{ request('status') === 'overdue' || request('filter') === 'overdue' ? 'selected' : '' }}>⚠️ Overdue Only</option>
                    <option value="due_today" {{ request('status') === 'due_today' || request('filter') === 'due_today' ? 'selected' : '' }}>📅 Due Today</option>
                    <option value="in_progress" {{ request('status') === 'in_progress' || request('filter') === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                    <option value="blocked" {{ request('status') === 'blocked' || request('filter') === 'blocked' ? 'selected' : '' }}>Blocked</option>
                    <option value="in_review" {{ request('status') === 'in_review' || request('filter') === 'in_review' ? 'selected' : '' }}>In Review</option>
                    <option value="completed" {{ request('status') === 'completed' || request('filter') === 'completed' ? 'selected' : '' }}>Completed</option>
                </select>
            </div>

            <!-- Sorting & Reset -->
            <div class="flex items-center gap-2">
                <select name="sort" onchange="this.form.submit()" class="flex-1 px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white text-slate-700 focus:ring-2 focus:ring-[#E4262A] outline-none">
                    <option value="priority" {{ request('sort', 'priority') === 'priority' ? 'selected' : '' }}>Priority First</option>
                    <option value="due_date" {{ request('sort') === 'due_date' ? 'selected' : '' }}>Nearest Deadline</option>
                    <option value="recent" {{ request('sort') === 'recent' ? 'selected' : '' }}>Recently Updated</option>
                    <option value="project" {{ request('sort') === 'project' ? 'selected' : '' }}>By Project</option>
                </select>

                @if(request()->hasAny(['search', 'project_id', 'assignee_id', 'status', 'filter', 'sort']))
                    <a href="{{ route('tasktracker.tasks.index') }}" class="p-2 text-slate-400 hover:text-red-500 rounded-lg hover:bg-red-50" title="Reset Filters">
                        <x-icon name="x" class="w-4 h-4" />
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Tasks Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700">
                <thead class="bg-slate-50 border-b border-slate-200 text-[10px] uppercase font-extrabold tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Task ID</th>
                        <th class="px-4 py-3">Title</th>
                        <th class="px-4 py-3">Project</th>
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
                            <td class="px-4 py-3 whitespace-nowrap text-slate-600">
                                @if($task->project)
                                    <span class="font-mono text-[10px] text-slate-400">[{{ $task->project->code }}]</span>
                                    <span class="truncate max-w-[140px] inline-block align-middle">{{ $task->project->name }}</span>
                                @else
                                    <span class="text-slate-400 text-xs italic">No Project</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if($task->assignee)
                                    <div class="flex items-center gap-1.5">
                                        <div class="w-5 h-5 rounded-full bg-slate-200 text-slate-700 text-[9px] font-bold flex items-center justify-center">
                                            {{ substr($task->assignee->full_name, 0, 1) }}
                                        </div>
                                        <span class="font-medium text-slate-800">{{ $task->assignee->full_name }}</span>
                                    </div>
                                @else
                                    <span class="text-slate-400 italic">Unassigned</span>
                                @endif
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
                            <td colspan="9" class="text-center py-12 text-slate-400 text-xs">
                                <x-icon name="check-square" class="w-8 h-8 mx-auto mb-2 opacity-50" />
                                <p class="font-bold text-slate-700">No tasks found</p>
                                <p class="mt-1">Try resetting filters or create a new task.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($tasks->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $tasks->links() }}
            </div>
        @endif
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
                        Save Status
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
