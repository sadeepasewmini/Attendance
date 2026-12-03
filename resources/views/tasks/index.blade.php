@extends('layouts.app')

@section('content')
<div class="space-y-4 sm:space-y-6 w-full max-w-full overflow-hidden min-w-0" x-data="{
    statusModalOpen: false,
    selectedTask: null,
    targetStatus: '',
    progressPercent: 0,
    explanation: '',
    blockerReason: '',
    viewMode: 'table',
    init() {
        if (window.innerWidth < 768) {
            this.viewMode = 'cards';
        }
    },
    openStatusModal(task) {
        this.selectedTask = task;
        this.targetStatus = task.status;
        this.progressPercent = task.progress_percent || 0;
        this.explanation = '';
        this.blockerReason = task.blocker_reason || '';
        this.statusModalOpen = true;
    }
}">

    <!-- Top Standardized Page Banner -->
    <x-page-banner
        title="Project Tasks Management"
        subtitle="View, filter, reassign, and track execution across all team projects."
        icon="check-square"
        badge="Task Tracker & Projects • ALL TRACKED TASKS"
    >
        <x-slot:actions>
            <div class="flex flex-col xs:flex-row items-stretch xs:items-center gap-2 w-full sm:w-auto">
                <a href="{{ route('tasktracker.my-tasks') }}" 
                   class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all duration-200 hover:border-white/40 cursor-pointer min-h-[42px] sm:min-h-0 text-center shrink-0">
                    <x-icon name="layout-grid" class="w-3.5 h-3.5 text-white shrink-0" />
                    <span class="whitespace-nowrap">My Kanban Board</span>
                </a>

                @if(auth()->user()->isAdmin() || auth()->user()->isProjectLeader())
                    <a href="{{ route('tasktracker.tasks.create') }}" 
                       class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white hover:bg-slate-50 text-[#E4262A] text-xs font-black shadow-md shadow-black/10 transition-all duration-200 hover:scale-105 active:scale-95 border border-white/80 cursor-pointer min-h-[42px] sm:min-h-0 text-center shrink-0">
                        <x-icon name="plus" class="w-3.5 h-3.5 text-[#E4262A] shrink-0" stroke-width="2.5" />
                        <span class="whitespace-nowrap">Create Task</span>
                    </a>
                @endif
            </div>
        </x-slot:actions>
    </x-page-banner>

    <!-- Filter & Search Toolbar (Responsive Stackable Grid + View Mode Toggle) -->
    <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-slate-200/80 shadow-xs space-y-3">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <!-- Filter Form -->
            <form method="GET" action="{{ route('tasktracker.tasks.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-2.5 sm:gap-3 flex-1 min-w-0">
                <!-- Search -->
                <div class="relative min-w-0">
                    <x-icon name="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 shrink-0" />
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search title, ID, note..." 
                           class="w-full pl-9 pr-3 py-2.5 sm:py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#E4262A] outline-none min-h-[42px] sm:min-h-0">
                </div>

                <!-- Project Filter -->
                <div class="min-w-0">
                    <select name="project_id" onchange="this.form.submit()" class="w-full px-3 py-2.5 sm:py-2 rounded-xl border border-slate-200 text-xs bg-white text-slate-700 focus:ring-2 focus:ring-[#E4262A] outline-none min-h-[42px] sm:min-h-0 truncate">
                        <option value="">All Projects</option>
                        @foreach($projects as $p)
                            <option value="{{ $p->id }}" {{ request('project_id') == $p->id ? 'selected' : '' }}>
                                {{ $p->code }} - {{ $p->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Assignee Filter -->
                <div class="min-w-0">
                    <select name="assignee_id" onchange="this.form.submit()" class="w-full px-3 py-2.5 sm:py-2 rounded-xl border border-slate-200 text-xs bg-white text-slate-700 focus:ring-2 focus:ring-[#E4262A] outline-none min-h-[42px] sm:min-h-0 truncate">
                        <option value="">All Assignees</option>
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}" {{ request('assignee_id') == $emp->id ? 'selected' : '' }}>
                                {{ $emp->full_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Priority Filter -->
                <div class="min-w-0">
                    <select name="priority" onchange="this.form.submit()" class="w-full px-3 py-2.5 sm:py-2 rounded-xl border border-slate-200 text-xs bg-white text-slate-700 focus:ring-2 focus:ring-[#E4262A] outline-none min-h-[42px] sm:min-h-0">
                        <option value="">All Priorities</option>
                        <option value="urgent" {{ request('priority') === 'urgent' ? 'selected' : '' }}>Urgent</option>
                        <option value="high" {{ request('priority') === 'high' ? 'selected' : '' }}>High</option>
                        <option value="medium" {{ request('priority') === 'medium' ? 'selected' : '' }}>Medium</option>
                        <option value="low" {{ request('priority') === 'low' ? 'selected' : '' }}>Low</option>
                    </select>
                </div>

                <!-- Status Filter -->
                <div class="min-w-0">
                    <select name="status" onchange="this.form.submit()" class="w-full px-3 py-2.5 sm:py-2 rounded-xl border border-slate-200 text-xs bg-white text-slate-700 focus:ring-2 focus:ring-[#E4262A] outline-none min-h-[42px] sm:min-h-0">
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
                <div class="flex items-center gap-2 min-w-0">
                    <select name="sort" onchange="this.form.submit()" class="flex-1 px-3 py-2.5 sm:py-2 rounded-xl border border-slate-200 text-xs bg-white text-slate-700 focus:ring-2 focus:ring-[#E4262A] outline-none min-h-[42px] sm:min-h-0 truncate">
                        <option value="priority" {{ request('sort', 'priority') === 'priority' ? 'selected' : '' }}>Priority First</option>
                        <option value="due_date" {{ request('sort') === 'due_date' ? 'selected' : '' }}>Nearest Deadline</option>
                        <option value="recent" {{ request('sort') === 'recent' ? 'selected' : '' }}>Recently Updated</option>
                        <option value="project" {{ request('sort') === 'project' ? 'selected' : '' }}>By Project</option>
                    </select>

                    @if(request()->hasAny(['search', 'project_id', 'assignee_id', 'priority', 'status', 'filter', 'sort']))
                        <a href="{{ route('tasktracker.tasks.index') }}" 
                           class="p-2.5 sm:p-2 text-slate-400 hover:text-red-500 rounded-xl hover:bg-red-50 min-h-[42px] min-w-[42px] sm:min-h-0 sm:min-w-0 flex items-center justify-center transition-colors shrink-0" 
                           title="Reset Filters">
                            <x-icon name="x" class="w-4 h-4" />
                        </a>
                    @endif
                </div>
            </form>

            <!-- View Toggle: Cards vs Table -->
            <div class="flex items-center gap-1 bg-slate-100 p-1 rounded-xl shrink-0 self-start sm:self-auto border border-slate-200/70">
                <button type="button" 
                        @click="viewMode = 'cards'"
                        :class="viewMode === 'cards' ? 'bg-white text-slate-900 shadow-2xs font-extrabold' : 'text-slate-500 hover:text-slate-800 font-semibold'"
                        class="px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5 min-h-[32px] cursor-pointer">
                    <x-icon name="layout-grid" class="w-3.5 h-3.5 shrink-0" />
                    <span>Cards</span>
                </button>
                <button type="button" 
                        @click="viewMode = 'table'"
                        :class="viewMode === 'table' ? 'bg-white text-slate-900 shadow-2xs font-extrabold' : 'text-slate-500 hover:text-slate-800 font-semibold'"
                        class="px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5 min-h-[32px] cursor-pointer">
                    <x-icon name="table" class="w-3.5 h-3.5 shrink-0" />
                    <span>Table</span>
                </button>
            </div>
        </div>

        <!-- Result Count Indicator -->
        <div class="flex items-center justify-between text-[11px] text-slate-500 font-mono border-t border-slate-100 pt-2 px-0.5">
            <span>Showing {{ $tasks->firstItem() ?? 0 }} - {{ $tasks->lastItem() ?? 0 }} of {{ $tasks->total() }} tasks</span>
            @if(request()->hasAny(['search', 'project_id', 'assignee_id', 'priority', 'status', 'filter']))
                <span class="text-amber-600 font-bold">Filtered dataset active</span>
            @endif
        </div>
    </div>

    <!-- VIEW 1: RESPONSIVE CARDS VIEW (Optimized for Mobile/Tablet) -->
    <div x-show="viewMode === 'cards'" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3.5 sm:gap-4 lg:gap-5 w-full max-w-full">
        @forelse($tasks as $task)
            <div class="bg-white rounded-2xl sm:rounded-3xl border {{ $task->isOverdue() ? 'border-red-300 ring-1 ring-red-200 bg-red-50/15' : 'border-slate-200/85' }} p-4 sm:p-5 shadow-xs hover:shadow-md transition-all flex flex-col justify-between group min-w-0">
                <div class="space-y-3 min-w-0">
                    <!-- Top Row: Code, Priority, Status, Project Badges -->
                    <div class="flex flex-wrap items-center justify-between gap-1.5 min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                            <span class="px-2 py-0.5 rounded text-[10px] font-black font-mono bg-slate-100 text-slate-700 shrink-0">
                                {{ $task->task_code }}
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-[9px] sm:text-[10px] font-extrabold border {{ $task->priority_badge_color }} shrink-0">
                                {{ ucfirst($task->priority) }}
                            </span>
                        </div>

                        <span class="px-2 py-0.5 rounded-full text-[9px] sm:text-[10px] font-extrabold border {{ $task->status_badge_color }} shrink-0">
                            {{ $task->status_label }}
                        </span>
                    </div>

                    <!-- Task Title -->
                    <a href="{{ route('tasktracker.tasks.show', $task) }}" 
                       class="text-sm sm:text-base font-black text-slate-900 group-hover:text-[#E4262A] transition-colors block leading-snug break-words">
                        {{ $task->title }}
                    </a>

                    <!-- Project Identifier -->
                    @if($task->project)
                        <div class="flex items-center gap-1.5 text-xs text-slate-500 font-medium truncate">
                            <x-icon name="folder" class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                            <span class="font-mono text-[10px] text-slate-400">[{{ $task->project->code }}]</span>
                            <span class="truncate font-semibold text-slate-600">{{ $task->project->name }}</span>
                        </div>
                    @endif

                    <!-- Task Description -->
                    @if($task->description)
                        <p class="text-xs text-slate-500 line-clamp-2 leading-relaxed break-words">{{ $task->description }}</p>
                    @endif

                    <!-- Blocker Alert Banner -->
                    @if($task->status === 'blocked' && $task->blocker_reason)
                        <div class="p-2.5 rounded-xl bg-red-50 border border-red-200 text-xs text-red-700 leading-snug break-words">
                            <div class="flex items-center gap-1 font-bold mb-0.5">
                                <x-icon name="alert-triangle" class="w-3.5 h-3.5 text-red-600 shrink-0" />
                                <span>Blocker Identified:</span>
                            </div>
                            <p class="line-clamp-2 pl-4 text-[11px]">{{ $task->blocker_reason }}</p>
                        </div>
                    @endif

                    <!-- Assignee Profile Pill & Progress -->
                    <div class="p-2.5 sm:p-3 rounded-xl sm:rounded-2xl bg-slate-50 border border-slate-100 flex flex-col xs:flex-row xs:items-center justify-between gap-2.5 text-xs">
                        <div class="flex items-center gap-2 min-w-0">
                            @if($task->assignee)
                                <div class="w-7 h-7 rounded-xl bg-slate-200 text-slate-800 text-xs font-bold flex items-center justify-center shrink-0">
                                    {{ substr($task->assignee->full_name, 0, 1) }}
                                </div>
                                <div class="min-w-0">
                                    <span class="text-[9px] uppercase font-bold text-slate-400 block leading-none">Assignee</span>
                                    <span class="font-bold text-slate-800 truncate block text-xs mt-0.5">{{ $task->assignee->full_name }}</span>
                                </div>
                            @else
                                <div class="w-7 h-7 rounded-xl bg-slate-100 text-slate-400 flex items-center justify-center shrink-0">
                                    <x-icon name="user" class="w-4 h-4" />
                                </div>
                                <div>
                                    <span class="text-[9px] uppercase font-bold text-slate-400 block leading-none">Assignee</span>
                                    <span class="font-medium text-slate-400 italic block text-xs mt-0.5">Unassigned</span>
                                </div>
                            @endif
                        </div>

                        <!-- Progress indicator -->
                        <div class="w-full xs:w-28 space-y-1">
                            <div class="flex items-center justify-between text-[10px] font-mono">
                                <span class="text-slate-400 uppercase font-bold">Progress</span>
                                <span class="font-bold {{ $task->progress_percent == 100 ? 'text-emerald-600' : 'text-slate-800' }}">{{ $task->progress_percent }}%</span>
                            </div>
                            <div class="w-full bg-slate-200/80 h-1.5 rounded-full overflow-hidden">
                                <div class="h-full rounded-full {{ $task->progress_percent == 100 ? 'bg-emerald-500' : 'bg-[#E4262A]' }}" style="width: {{ $task->progress_percent }}%"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer: Due Date & Action Buttons -->
                <div class="pt-3.5 sm:pt-4 mt-3.5 sm:mt-4 border-t border-slate-100 flex flex-col xs:flex-row xs:items-center justify-between gap-3 text-xs">
                    <div class="flex items-center gap-1.5 font-mono text-[11px] {{ $task->isOverdue() ? 'text-red-600 font-bold' : 'text-slate-500' }}">
                        <x-icon name="clock" class="w-3.5 h-3.5 shrink-0" />
                        <span>{{ $task->due_date ? $task->due_date->format('M d, Y') : 'No target date' }}</span>
                        @if($task->isOverdue())
                            <span class="px-1.5 py-0.2 rounded text-[9px] font-black uppercase bg-red-100 text-red-700 ml-1">Overdue</span>
                        @endif
                    </div>

                    <div class="flex items-center gap-2 w-full xs:w-auto">
                        <button type="button" @click="openStatusModal(@js($task))" 
                                class="flex-1 xs:flex-none inline-flex items-center justify-center gap-1 px-3 py-2 sm:py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-colors min-h-[38px] sm:min-h-0 text-center cursor-pointer">
                            <span>Update</span>
                        </button>

                        <a href="{{ route('tasktracker.tasks.show', $task) }}" 
                           class="flex-1 xs:flex-none inline-flex items-center justify-center gap-1 px-3.5 py-2 sm:py-1.5 rounded-xl bg-slate-900 hover:bg-black text-white text-xs font-bold transition-colors min-h-[38px] sm:min-h-0 text-center">
                            <span>View</span>
                            <x-icon name="arrow-right" class="w-3.5 h-3.5 shrink-0" />
                        </a>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white p-8 sm:p-12 text-center rounded-2xl sm:rounded-3xl border border-slate-200 text-slate-400 text-xs">
                <x-icon name="check-square" class="w-10 h-10 mx-auto mb-2 text-slate-300" />
                <h4 class="text-sm font-bold text-slate-800">No tasks found</h4>
                <p class="text-xs text-slate-400 mt-1 max-w-sm mx-auto">
                    No tasks match your selected filters. Try clearing your search parameters above or create a new task.
                </p>
                @if(request()->hasAny(['search', 'project_id', 'assignee_id', 'priority', 'status', 'filter', 'sort']))
                    <a href="{{ route('tasktracker.tasks.index') }}" class="mt-4 inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all cursor-pointer">
                        <x-icon name="rotate-ccw" class="w-3.5 h-3.5" />
                        <span>Clear All Filters</span>
                    </a>
                @endif
            </div>
        @endforelse
    </div>

    <!-- VIEW 2: RESPONSIVE TABLE VIEW (Contained Horizontal Scroll with Swipe Hint) -->
    <div x-show="viewMode === 'table'" class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
        <!-- Mobile Swipe Hint -->
        <div class="sm:hidden px-4 py-2 bg-slate-50/90 border-b border-slate-100 flex items-center justify-between text-[11px] text-slate-400 font-medium">
            <span>&larr; Swipe table horizontally &rarr;</span>
            <span class="font-mono text-[10px]">9 Columns</span>
        </div>

        <div class="overflow-x-auto overscroll-x-contain pb-2 scrollbar-thin">
            <table class="w-full text-left text-xs text-slate-700 min-w-[850px]">
                <thead class="bg-slate-50 border-b border-slate-200 text-[10px] uppercase font-extrabold tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3 whitespace-nowrap">Task ID</th>
                        <th class="px-4 py-3 min-w-[200px]">Title</th>
                        <th class="px-4 py-3 whitespace-nowrap">Project</th>
                        <th class="px-4 py-3 whitespace-nowrap">Assignee</th>
                        <th class="px-3 py-3 text-center whitespace-nowrap">Priority</th>
                        <th class="px-3 py-3 text-center whitespace-nowrap">Status</th>
                        <th class="px-3 py-3 whitespace-nowrap">Progress</th>
                        <th class="px-3 py-3 whitespace-nowrap">Due Date</th>
                        <th class="px-4 py-3 text-right whitespace-nowrap">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($tasks as $task)
                        <tr class="hover:bg-slate-50/70 transition-colors {{ $task->isOverdue() ? 'bg-red-50/15' : '' }}">
                            <td class="px-4 py-3.5 font-mono font-bold text-slate-900 whitespace-nowrap align-middle">
                                {{ $task->task_code }}
                            </td>
                            <td class="px-4 py-3.5 font-semibold text-slate-900 align-middle">
                                <a href="{{ route('tasktracker.tasks.show', $task) }}" class="hover:text-[#E4262A] transition-colors block line-clamp-2">
                                    {{ $task->title }}
                                </a>
                                @if($task->status === 'blocked' && $task->blocker_reason)
                                    <span class="text-[10px] text-red-600 block font-medium truncate mt-0.5">⚠️ Blocker: {{ $task->blocker_reason }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap text-slate-600 align-middle">
                                @if($task->project)
                                    <span class="font-mono text-[10px] text-slate-400">[{{ $task->project->code }}]</span>
                                    <span class="truncate max-w-[140px] inline-block align-middle font-medium">{{ $task->project->name }}</span>
                                @else
                                    <span class="text-slate-400 text-xs italic">No Project</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap align-middle">
                                @if($task->assignee)
                                    <div class="flex items-center gap-1.5">
                                        <div class="w-5 h-5 rounded-full bg-slate-200 text-slate-700 text-[9px] font-bold flex items-center justify-center shrink-0">
                                            {{ substr($task->assignee->full_name, 0, 1) }}
                                        </div>
                                        <span class="font-medium text-slate-800">{{ $task->assignee->full_name }}</span>
                                    </div>
                                @else
                                    <span class="text-slate-400 italic">Unassigned</span>
                                @endif
                            </td>
                            <td class="px-3 py-3.5 text-center whitespace-nowrap align-middle">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border {{ $task->priority_badge_color }}">
                                    {{ ucfirst($task->priority) }}
                                </span>
                            </td>
                            <td class="px-3 py-3.5 text-center whitespace-nowrap align-middle">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border {{ $task->status_badge_color }}">
                                    {{ $task->status_label }}
                                </span>
                            </td>
                            <td class="px-3 py-3.5 whitespace-nowrap align-middle">
                                <div class="flex items-center gap-2">
                                    <div class="w-16 bg-slate-100 h-1.5 rounded-full overflow-hidden">
                                        <div class="bg-[#E4262A] h-full rounded-full" style="width: {{ $task->progress_percent }}%"></div>
                                    </div>
                                    <span class="font-mono text-[11px] font-bold">{{ $task->progress_percent }}%</span>
                                </div>
                            </td>
                            <td class="px-3 py-3.5 font-mono text-[11px] whitespace-nowrap align-middle {{ $task->isOverdue() ? 'text-red-600 font-bold' : 'text-slate-600' }}">
                                {{ $task->due_date ? $task->due_date->format('Y-m-d') : 'None' }}
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap space-x-1 align-middle">
                                <button type="button" @click="openStatusModal(@js($task))" 
                                        class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer min-h-[34px]">
                                    Update
                                </button>
                                <a href="{{ route('tasktracker.tasks.show', $task) }}" 
                                   class="px-2.5 py-1.5 rounded-lg bg-slate-900 hover:bg-black text-white text-xs font-bold cursor-pointer min-h-[34px] inline-flex items-center">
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
    </div>

    <!-- Responsive Pagination -->
    @if($tasks->hasPages())
        <div class="mt-4 pt-2">
            {{ $tasks->links() }}
        </div>
    @endif

    <!-- Quick Status Update Modal (Touch-friendly & Responsive) -->
    <div x-show="statusModalOpen" 
         x-cloak 
         @keydown.escape.window="statusModalOpen = false"
         @pointerdown="if ($event.target === $el) $el.dataset.bd = '1'; else delete $el.dataset.bd;"
         @click.self="if ($el.dataset.bd === '1') { delete $el.dataset.bd; statusModalOpen = false; }"
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-3.5 sm:p-4">
        
        <div 
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             class="bg-white rounded-2xl max-w-lg w-full p-4 sm:p-6 shadow-xl border border-slate-200 space-y-4 max-h-[90vh] overflow-y-auto">
            
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div class="min-w-0 pr-2">
                    <span class="text-[10px] font-mono font-black uppercase text-slate-400 block" x-text="selectedTask ? selectedTask.task_code : ''"></span>
                    <h3 class="text-sm sm:text-base font-extrabold text-slate-900 truncate max-w-xs sm:max-w-sm" x-text="selectedTask ? selectedTask.title : 'Update Task'"></h3>
                </div>
                <button type="button" @click="statusModalOpen = false" class="text-slate-400 hover:text-slate-700 p-1.5 rounded-lg shrink-0 min-h-[38px] min-w-[38px] flex items-center justify-center cursor-pointer" aria-label="Close modal">
                    <x-icon name="x" class="w-5 h-5" />
                </button>
            </div>

            <form :action="selectedTask ? '/tasks/items/' + selectedTask.id + '/status' : '#'" method="POST" class="space-y-4">
                @csrf
                @method('PATCH')

                <!-- Workflow Status Selector -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Status</label>
                    <select name="status" x-model="targetStatus" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm bg-white text-slate-800 font-semibold focus:ring-2 focus:ring-[#E4262A] outline-none min-h-[42px]">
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

                <!-- Blocker Reason Input (shows if Blocked selected) -->
                <div x-show="targetStatus === 'blocked'" class="space-y-1.5 bg-red-50 p-3 sm:p-3.5 rounded-xl border border-red-200">
                    <label class="block text-xs font-bold text-red-900 flex items-center gap-1">
                        <x-icon name="alert-triangle" class="w-3.5 h-3.5 text-red-600 shrink-0" />
                        <span>Describe the Blocker / Obstacle *</span>
                    </label>
                    <textarea name="blocker_reason" x-model="blockerReason" rows="3" class="w-full px-3 py-2 rounded-lg border border-red-200 text-xs sm:text-sm bg-white focus:ring-2 focus:ring-red-500 outline-none"></textarea>
                </div>

                <!-- Progress Slider -->
                <div class="space-y-1">
                    <div class="flex items-center justify-between text-xs font-bold text-slate-700">
                        <span>Progress Percentage</span>
                        <span class="font-mono text-sm text-[#E4262A] font-black" x-text="progressPercent + '%'"></span>
                    </div>
                    <input type="range" name="progress_percent" min="0" max="100" step="5" x-model="progressPercent" class="w-full accent-[#E4262A] cursor-pointer h-2 py-2">
                    <div class="flex justify-between text-[10px] font-mono text-slate-400">
                        <span>0%</span>
                        <span>25%</span>
                        <span>50%</span>
                        <span>75%</span>
                        <span>100%</span>
                    </div>
                </div>

                <!-- Update Note / Explanation -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Note / Explanation (Optional)</label>
                    <input type="text" name="explanation" x-model="explanation" placeholder="Brief note on what was completed..." 
                           class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm focus:ring-2 focus:ring-[#E4262A] outline-none min-h-[42px]">
                </div>

                <!-- Modal Actions -->
                <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 pt-3 border-t border-slate-100">
                    <button type="button" @click="statusModalOpen = false" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all cursor-pointer min-h-[42px] sm:min-h-0 text-center">
                        Cancel
                    </button>
                    <button type="submit" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-[#E4262A] hover:bg-[#c71d21] text-white text-xs font-bold transition-all shadow-md shadow-red-500/20 cursor-pointer min-h-[42px] sm:min-h-0 text-center">
                        Save Status
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
