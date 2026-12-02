@extends('layouts.app')

@section('content')
<div class="space-y-4 sm:space-y-6 w-full max-w-full min-w-0" x-data="{
    statusModalOpen: false,
    selectedTask: null,
    targetStatus: '',
    progressPercent: 0,
    explanation: '',
    blockerReason: '',
    reviewNotes: '',
    activeCol: 'all',
    draggedTaskId: null,
    tasksData: @js($allTasks->map(fn($t) => [
        'id' => $t->id,
        'title' => $t->title,
        'task_code' => $t->task_code,
        'status' => $t->status,
        'progress_percent' => $t->progress_percent ?? 0,
        'blocker_reason' => $t->blocker_reason ?? '',
        'review_notes' => $t->review_notes ?? '',
    ])),
    openStatusModal(task, newStatus = '') {
        this.selectedTask = task;
        this.targetStatus = newStatus || task.status;
        this.progressPercent = task.progress_percent || 0;
        this.explanation = '';
        this.blockerReason = task.blocker_reason || '';
        this.reviewNotes = task.review_notes || '';
        this.statusModalOpen = true;
    },
    scrollKanbanTo(colKey) {
        if (colKey === 'all') {
            const container = document.getElementById('kanbanScrollContainer');
            if (container) {
                container.scrollTo({ left: 0, behavior: 'smooth' });
            }
            return;
        }
        const colEl = document.getElementById('col-' + colKey);
        if (colEl) {
            colEl.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
        }
    },
    handleDragStart(event, taskId) {
        this.draggedTaskId = taskId;
        if (event.dataTransfer) {
            event.dataTransfer.setData('text/plain', taskId.toString());
            event.dataTransfer.effectAllowed = 'move';
        }
    },
    handleDragEnd(event) {
        this.draggedTaskId = null;
    },
    handleDrop(event, newStatus) {
        const taskId = this.draggedTaskId || (event.dataTransfer ? event.dataTransfer.getData('text/plain') : null);
        if (!taskId) return;
        
        const task = this.tasksData.find(t => t.id == taskId);
        if (task) {
            if (task.status === newStatus) return;
            if (newStatus === 'blocked') {
                this.openStatusModal(task, 'blocked');
            } else {
                this.submitQuickStatus(taskId, newStatus);
            }
        }
    },
    submitQuickStatus(taskId, status) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '/tasks/items/' + taskId + '/status';
        
        const csrf = document.createElement('input');
        csrf.type = 'hidden';
        csrf.name = '_token';
        csrf.value = '{{ csrf_token() }}';
        form.appendChild(csrf);
        
        const method = document.createElement('input');
        method.type = 'hidden';
        method.name = '_method';
        method.value = 'PATCH';
        form.appendChild(method);
        
        const statusInput = document.createElement('input');
        statusInput.type = 'hidden';
        statusInput.name = 'status';
        statusInput.value = status;
        form.appendChild(statusInput);
        
        document.body.appendChild(form);
        form.submit();
    }
}">

    <!-- Top Action & View Switcher Bar -->
    <x-page-banner
        title="My Tasks & Execution Board"
        subtitle="Manage your assignments, move tasks across workflows, report obstacles, and track milestones."
        icon="check-square"
        badge="Personal Workspace • MY TASKS ACROSS PROJECTS"
    >
        <x-slot:actions>
            <div class="flex items-center gap-1 bg-white/15 backdrop-blur-md p-1 rounded-xl border border-white/25 overflow-x-auto scrollbar-none max-w-full">
                <a href="{{ request()->fullUrlWithQuery(['view' => 'kanban']) }}" 
                   class="px-2.5 sm:px-3 py-1.5 sm:py-1 rounded-lg text-xs font-bold flex items-center gap-1.5 transition-all whitespace-nowrap min-h-[36px] sm:min-h-0 {{ $viewMode === 'kanban' ? 'bg-white text-[#E4262A] shadow-xs font-black' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="kanban" class="w-3.5 h-3.5 shrink-0" />
                    <span>Kanban</span>
                </a>
                <a href="{{ request()->fullUrlWithQuery(['view' => 'list']) }}" 
                   class="px-2.5 sm:px-3 py-1.5 sm:py-1 rounded-lg text-xs font-bold flex items-center gap-1.5 transition-all whitespace-nowrap min-h-[36px] sm:min-h-0 {{ $viewMode === 'list' ? 'bg-white text-[#E4262A] shadow-xs font-black' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="list" class="w-3.5 h-3.5 shrink-0" />
                    <span>List</span>
                </a>
                <a href="{{ request()->fullUrlWithQuery(['view' => 'calendar']) }}" 
                   class="px-2.5 sm:px-3 py-1.5 sm:py-1 rounded-lg text-xs font-bold flex items-center gap-1.5 transition-all whitespace-nowrap min-h-[36px] sm:min-h-0 {{ $viewMode === 'calendar' ? 'bg-white text-[#E4262A] shadow-xs font-black' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="calendar" class="w-3.5 h-3.5 shrink-0" />
                    <span>Calendar</span>
                </a>
                <a href="{{ request()->fullUrlWithQuery(['view' => 'table']) }}" 
                   class="px-2.5 sm:px-3 py-1.5 sm:py-1 rounded-lg text-xs font-bold flex items-center gap-1.5 transition-all whitespace-nowrap min-h-[36px] sm:min-h-0 {{ $viewMode === 'table' ? 'bg-white text-[#E4262A] shadow-xs font-black' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="table" class="w-3.5 h-3.5 shrink-0" />
                    <span>Table</span>
                </a>
                <a href="{{ request()->fullUrlWithQuery(['view' => 'project']) }}" 
                   class="px-2.5 sm:px-3 py-1.5 sm:py-1 rounded-lg text-xs font-bold flex items-center gap-1.5 transition-all whitespace-nowrap min-h-[36px] sm:min-h-0 {{ $viewMode === 'project' ? 'bg-white text-[#E4262A] shadow-xs font-black' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="folder-kanban" class="w-3.5 h-3.5 shrink-0" />
                    <span>Project</span>
                </a>
            </div>
        </x-slot:actions>
    </x-page-banner>

    <!-- Filter & Search Toolbar (Responsive Grid) -->
    <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-slate-200/80 shadow-xs">
        <form method="GET" action="{{ route('tasktracker.my-tasks') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5 sm:gap-3">
            <input type="hidden" name="view" value="{{ $viewMode }}">

            <!-- Search input -->
            <div class="relative min-w-0">
                <x-icon name="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 shrink-0" />
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search title or ID..." 
                       class="w-full pl-9 pr-3 py-2.5 sm:py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#E4262A] focus:border-transparent outline-none min-h-[42px] sm:min-h-0">
            </div>

            <!-- Project Filter -->
            <div class="min-w-0">
                <select name="project_id" onchange="this.form.submit()" class="w-full px-3 py-2.5 sm:py-2 rounded-xl border border-slate-200 text-xs bg-white text-slate-700 focus:ring-2 focus:ring-[#E4262A] outline-none min-h-[42px] sm:min-h-0 truncate">
                    <option value="">All Assigned Projects</option>
                    @foreach($myProjects as $proj)
                        <option value="{{ $proj->id }}" {{ request('project_id') == $proj->id ? 'selected' : '' }}>
                            {{ $proj->code }} - {{ $proj->name }}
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
                    <option value="overdue" {{ request('status') === 'overdue' ? 'selected' : '' }}>⚠️ Overdue Only</option>
                    <option value="due_today" {{ request('status') === 'due_today' ? 'selected' : '' }}>📅 Due Today</option>
                    <option value="in_progress" {{ request('status') === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                    <option value="blocked" {{ request('status') === 'blocked' ? 'selected' : '' }}>Blocked</option>
                    <option value="in_review" {{ request('status') === 'in_review' ? 'selected' : '' }}>In Review</option>
                    <option value="revision_required" {{ request('status') === 'revision_required' ? 'selected' : '' }}>Revision Required</option>
                    <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                </select>
            </div>

            <!-- Sort By & Reset -->
            <div class="flex items-center gap-2 min-w-0">
                <select name="sort" onchange="this.form.submit()" class="flex-1 px-3 py-2.5 sm:py-2 rounded-xl border border-slate-200 text-xs bg-white text-slate-700 focus:ring-2 focus:ring-[#E4262A] outline-none min-h-[42px] sm:min-h-0 truncate">
                    <option value="priority" {{ request('sort', 'priority') === 'priority' ? 'selected' : '' }}>Sort: Priority First</option>
                    <option value="due_date" {{ request('sort') === 'due_date' ? 'selected' : '' }}>Sort: Nearest Deadline</option>
                    <option value="recent" {{ request('sort') === 'recent' ? 'selected' : '' }}>Sort: Recently Updated</option>
                    <option value="project" {{ request('sort') === 'project' ? 'selected' : '' }}>Sort: By Project</option>
                </select>

                @if(request()->hasAny(['search', 'project_id', 'priority', 'status', 'sort']))
                    <a href="{{ route('tasktracker.my-tasks', ['view' => $viewMode]) }}" 
                       class="p-2 sm:p-2 text-slate-400 hover:text-red-500 rounded-xl hover:bg-red-50 min-h-[42px] min-w-[42px] sm:min-h-0 sm:min-w-0 flex items-center justify-center transition-colors shrink-0" 
                       title="Reset Filters">
                        <x-icon name="x" class="w-4 h-4" />
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- VIEW 1: KANBAN BOARD VIEW -->
    @if($viewMode === 'kanban')
        <div class="space-y-3">
            <!-- Mobile Column Quick-Jump Navigator (visible on small/medium screens) -->
            <div class="lg:hidden flex items-center gap-1.5 overflow-x-auto scrollbar-none pb-1 -mx-1 px-1">
                <button type="button" 
                        @click="activeCol = 'all'; scrollKanbanTo('all')"
                        :class="activeCol === 'all' ? 'bg-slate-900 text-white font-black shadow-xs' : 'bg-white text-slate-600 border border-slate-200 font-bold'"
                        class="px-3 py-1.5 rounded-xl text-xs whitespace-nowrap shrink-0 transition-all min-h-[36px] flex items-center gap-1.5 cursor-pointer">
                    <span>All Stages</span>
                    <span :class="activeCol === 'all' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500'"
                          class="px-1.5 py-0.5 rounded-full text-[10px] font-mono">
                        {{ $allTasks->count() }}
                    </span>
                </button>
                @foreach($kanbanColumns as $statusKey => $column)
                    <button type="button" 
                            @click="activeCol = '{{ $statusKey }}'; scrollKanbanTo('{{ $statusKey }}')"
                            :class="activeCol === '{{ $statusKey }}' ? 'bg-[#E4262A] text-white font-black shadow-xs' : 'bg-white text-slate-600 border border-slate-200 font-bold'"
                            class="px-3 py-1.5 rounded-xl text-xs whitespace-nowrap shrink-0 transition-all min-h-[36px] flex items-center gap-1.5 cursor-pointer">
                        <span class="w-2 h-2 rounded-full {{ $statusKey === 'completed' ? 'bg-emerald-400' : ($statusKey === 'blocked' ? 'bg-red-400' : ($statusKey === 'in_progress' ? 'bg-blue-400' : ($statusKey === 'in_review' ? 'bg-amber-400' : ($statusKey === 'revision_required' ? 'bg-orange-400' : ($statusKey === 'to_do' ? 'bg-indigo-400' : 'bg-slate-400'))))) }}"></span>
                        <span>{{ $column['title'] }}</span>
                        <span :class="activeCol === '{{ $statusKey }}' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500'"
                              class="px-1.5 py-0.5 rounded-full text-[10px] font-mono">
                            {{ $column['tasks']->count() }}
                        </span>
                    </button>
                @endforeach
            </div>

            <!-- Mobile Swipe Hint Bar -->
            <div class="lg:hidden flex items-center justify-between text-[11px] text-slate-400 font-medium px-1">
                <span class="flex items-center gap-1">
                    <x-icon name="move-horizontal" class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                    <span>Swipe stages horizontally &bull; Drag or tap Update to move</span>
                </span>
                <span class="font-mono text-[10px]">6 Columns</span>
            </div>

            <!-- Kanban Columns Container (Smooth Snap on Mobile, Free Scroll on Desktop) -->
            <div id="kanbanScrollContainer" class="w-full overflow-x-auto pb-6 pt-1 -mx-2 px-2 snap-x snap-mandatory sm:snap-none overscroll-x-contain scrollbar-thin">
                <div class="flex items-stretch gap-3.5 sm:gap-4 min-w-full sm:min-w-[1720px] pb-2">
                    @foreach($kanbanColumns as $statusKey => $column)
                        <div id="col-{{ $statusKey }}"
                             x-data="{ isDragOver: false }"
                             @dragover.prevent="isDragOver = true"
                             @dragleave="isDragOver = false"
                             @drop.prevent="isDragOver = false; handleDrop($event, '{{ $statusKey }}')"
                             :class="{ 'ring-2 ring-[#E4262A] bg-red-50/40 border-[#E4262A]': isDragOver }"
                             class="w-[85vw] xs:w-[80vw] sm:w-[276px] shrink-0 snap-center sm:snap-align-none bg-slate-100/85 rounded-2xl p-3 sm:p-3.5 border border-slate-200/90 flex flex-col shadow-2xs min-h-[500px] sm:min-h-[580px] max-h-[calc(100vh-220px)] sm:max-h-[calc(100vh-250px)] transition-all">
                            
                            <!-- Column Header -->
                            <div class="flex items-center justify-between px-2.5 py-1.5 mb-3 bg-white/90 rounded-xl border border-slate-200/70 shadow-2xs shrink-0">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="w-2.5 h-2.5 rounded-full shrink-0 {{ $statusKey === 'completed' ? 'bg-emerald-500' : ($statusKey === 'blocked' ? 'bg-red-500' : ($statusKey === 'in_progress' ? 'bg-blue-500 animate-pulse' : ($statusKey === 'in_review' ? 'bg-amber-500' : ($statusKey === 'revision_required' ? 'bg-orange-500' : ($statusKey === 'to_do' ? 'bg-indigo-500' : 'bg-slate-400'))))) }}"></span>
                                    <h3 class="text-xs font-black uppercase tracking-wider text-slate-800 truncate">{{ $column['title'] }}</h3>
                                </div>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black font-mono shrink-0 {{ $column['tasks']->count() > 0 ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $column['tasks']->count() }}
                                </span>
                            </div>

                            <!-- Task Cards Container (Scrollable) -->
                            <div class="space-y-3 overflow-y-auto flex-1 pr-1 pb-1 flex flex-col">
                                @forelse($column['tasks'] as $task)
                                    <div draggable="true"
                                         @dragstart="if ($event.target.closest('a, button, input, select, textarea')) { $event.preventDefault(); return; } handleDragStart($event, {{ $task->id }})"
                                         @dragend="handleDragEnd($event)"
                                         class="bg-white p-3.5 rounded-xl border {{ $task->isOverdue() ? 'border-red-300 ring-1 ring-red-200 bg-red-50/20' : 'border-slate-200/90' }} shadow-2xs hover:shadow-md transition-all group shrink-0 cursor-grab active:cursor-grabbing">
                                        
                                        <!-- Card Header: Code & Priority -->
                                        <div class="flex items-center justify-between gap-1.5 mb-2">
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-black font-mono bg-slate-100 text-slate-700 shrink-0">
                                                {{ $task->task_code }}
                                            </span>
                                            <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold border {{ $task->priority_badge_color }} shrink-0">
                                                {{ ucfirst($task->priority) }}
                                            </span>
                                        </div>

                                        <!-- Card Title -->
                                        <a href="{{ route('tasktracker.tasks.show', $task) }}" class="text-xs sm:text-[13px] font-bold text-slate-900 group-hover:text-[#E4262A] transition-colors block mb-1.5 line-clamp-2 leading-snug break-words">
                                            {{ $task->title }}
                                        </a>

                                        <!-- Project Name -->
                                        @if($task->project)
                                            <div class="text-[10px] sm:text-[11px] text-slate-500 font-medium truncate mb-2.5 flex items-center gap-1">
                                                <x-icon name="folder" class="w-3 h-3 text-slate-400 shrink-0" />
                                                <span class="truncate">{{ $task->project->name }}</span>
                                            </div>
                                        @endif

                                        <!-- Blocker Alert Banner on Card (if blocked) -->
                                        @if($task->status === 'blocked' && $task->blocker_reason)
                                            <div class="mb-2.5 p-2 bg-red-50 border border-red-200 rounded-lg text-[10px] text-red-700 leading-tight">
                                                <strong class="font-bold flex items-center gap-1">
                                                    <x-icon name="alert-triangle" class="w-3 h-3 text-red-600 shrink-0" />
                                                    <span>Blocker:</span>
                                                </strong>
                                                <p class="mt-0.5 line-clamp-2 break-words">{{ $task->blocker_reason }}</p>
                                            </div>
                                        @endif

                                        <!-- Progress Bar -->
                                        <div class="space-y-1 mb-2.5">
                                            <div class="flex items-center justify-between text-[10px] font-mono text-slate-500">
                                                <span>Progress</span>
                                                <span class="font-bold {{ $task->progress_percent == 100 ? 'text-emerald-600' : 'text-slate-700' }}">{{ $task->progress_percent }}%</span>
                                            </div>
                                            <div class="w-full bg-slate-100 h-1.5 rounded-full overflow-hidden">
                                                <div class="h-full rounded-full {{ $task->progress_percent == 100 ? 'bg-emerald-500' : 'bg-[#E4262A]' }}" style="width: {{ $task->progress_percent }}%"></div>
                                            </div>
                                        </div>

                                        <!-- Card Footer: Due Date & Action -->
                                        <div class="flex items-center justify-between text-[11px] pt-2 border-t border-slate-100 text-slate-500">
                                            <span class="font-mono text-[10px] flex items-center gap-1 {{ $task->isOverdue() ? 'text-red-600 font-bold' : '' }} shrink-0">
                                                <x-icon name="clock" class="w-3 h-3 shrink-0" />
                                                <span>{{ $task->due_date ? $task->due_date->format('M d') : 'No date' }}</span>
                                            </span>

                                            <!-- Touch-friendly Quick Status Update Button -->
                                            <button type="button" @click="openStatusModal(@js($task))" 
                                                    class="text-[10px] sm:text-[11px] font-bold text-slate-700 hover:text-[#E4262A] px-2.5 py-1.5 rounded-lg hover:bg-red-50 bg-slate-50 border border-slate-200/80 transition-colors flex items-center gap-1 cursor-pointer min-h-[34px] sm:min-h-[28px] shrink-0">
                                                <span>Update</span>
                                                <x-icon name="chevron-down" class="w-3 h-3 shrink-0" />
                                            </button>
                                        </div>
                                    </div>
                                @empty
                                    <div class="flex-1 flex flex-col items-center justify-center py-12 px-3 text-slate-400 text-xs border-2 border-dashed border-slate-200/80 rounded-xl bg-white/40 my-auto">
                                        <x-icon name="inbox" class="w-6 h-6 text-slate-300 mb-1.5" />
                                        <p class="text-[11px] font-bold text-slate-500">No {{ strtolower($column['title']) }} tasks</p>
                                        <p class="text-[10px] text-slate-400 mt-0.5 text-center">Assignments in this stage will appear here</p>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

    <!-- VIEW 2: LIST VIEW -->
    @elseif($viewMode === 'list')
        <div class="space-y-3">
            @forelse($allTasks as $task)
                <div class="bg-white p-3.5 sm:p-5 rounded-2xl border {{ $task->isOverdue() ? 'border-red-200 bg-red-50/10' : 'border-slate-200/80' }} shadow-xs hover:border-slate-300 transition-all flex flex-col md:flex-row md:items-center justify-between gap-3.5 sm:gap-4 min-w-0">
                    <div class="space-y-1.5 flex-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                            <span class="px-2 py-0.5 rounded text-[10px] font-black font-mono bg-slate-100 text-slate-700 shrink-0">
                                {{ $task->task_code }}
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border {{ $task->status_badge_color }} shrink-0">
                                {{ $task->status_label }}
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border {{ $task->priority_badge_color }} shrink-0">
                                {{ ucfirst($task->priority) }}
                            </span>
                            @if($task->project)
                                <span class="text-xs text-slate-400 font-mono hidden xs:inline">&bull;</span>
                                <span class="text-xs font-semibold text-slate-600 truncate max-w-[200px] sm:max-w-xs">{{ $task->project->name }}</span>
                            @endif
                        </div>

                        <a href="{{ route('tasktracker.tasks.show', $task) }}" class="text-sm sm:text-base font-bold text-slate-900 hover:text-[#E4262A] transition-colors block leading-snug break-words">
                            {{ $task->title }}
                        </a>

                        @if($task->description)
                            <p class="text-xs text-slate-500 line-clamp-2 sm:line-clamp-1 break-words">{{ $task->description }}</p>
                        @endif

                        @if($task->status === 'blocked' && $task->blocker_reason)
                            <p class="text-xs text-red-600 font-medium flex items-center gap-1.5 bg-red-50 p-2 sm:p-2.5 rounded-lg border border-red-200 break-words">
                                <x-icon name="alert-triangle" class="w-3.5 h-3.5 text-red-600 shrink-0" />
                                <span><strong>Blocker:</strong> {{ $task->blocker_reason }}</span>
                            </p>
                        @endif
                    </div>

                    <!-- Stats & Controls -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between md:justify-end gap-3 sm:gap-6 shrink-0 pt-3 md:pt-0 border-t md:border-t-0 border-slate-100 min-w-0">
                        <!-- Progress -->
                        <div class="w-full sm:w-32 space-y-1">
                            <div class="flex items-center justify-between text-[11px] font-mono text-slate-500">
                                <span>Done</span>
                                <span class="font-bold text-slate-800">{{ $task->progress_percent }}%</span>
                            </div>
                            <div class="w-full bg-slate-100 h-2 rounded-full overflow-hidden">
                                <div class="h-full rounded-full bg-[#E4262A]" style="width: {{ $task->progress_percent }}%"></div>
                            </div>
                        </div>

                        <!-- Due Date & Action Buttons -->
                        <div class="flex items-center justify-between sm:justify-end gap-4">
                            <div class="text-left sm:text-right font-mono text-xs">
                                <span class="text-[10px] uppercase font-bold text-slate-400 block">Due Date</span>
                                <span class="{{ $task->isOverdue() ? 'text-red-600 font-extrabold' : 'text-slate-700' }} whitespace-nowrap">
                                    {{ $task->due_date ? $task->due_date->format('M d, Y') : 'None' }}
                                </span>
                            </div>

                            <div class="flex items-center gap-2">
                                <button type="button" @click="openStatusModal(@js($task))" 
                                        class="px-3.5 py-2 sm:py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all cursor-pointer min-h-[38px] sm:min-h-0 text-center">
                                    Update
                                </button>
                                <a href="{{ route('tasktracker.tasks.show', $task) }}" 
                                   class="px-3.5 py-2 sm:py-1.5 rounded-xl bg-slate-900 hover:bg-black text-white text-xs font-bold transition-all cursor-pointer min-h-[38px] sm:min-h-0 text-center">
                                    View
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="bg-white p-12 text-center rounded-2xl border border-slate-200 text-slate-400 text-xs">
                    <x-icon name="check-circle-2" class="w-10 h-10 mx-auto mb-2 text-emerald-500 opacity-60" />
                    <p class="font-bold text-slate-700 text-sm">No tasks found matching your criteria</p>
                    <p class="mt-1">Try clearing filters or check back later.</p>
                </div>
            @endforelse
        </div>

    <!-- VIEW 3: CALENDAR VIEW -->
    @elseif($viewMode === 'calendar')
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <!-- Calendar Navigation Header -->
            <div class="p-3.5 sm:p-4 border-b border-slate-200 flex flex-col xs:flex-row xs:items-center justify-between gap-3">
                <div class="flex items-center gap-2 min-w-0">
                    <x-icon name="calendar" class="w-5 h-5 text-[#E4262A] shrink-0" />
                    <h2 class="text-sm sm:text-base font-extrabold text-slate-900 truncate">
                        {{ \Carbon\Carbon::parse($currentMonth)->format('F Y') }}
                    </h2>
                </div>
                <div class="flex items-center gap-1.5 self-start xs:self-auto shrink-0">
                    <a href="{{ request()->fullUrlWithQuery(['month' => \Carbon\Carbon::parse($currentMonth)->subMonth()->format('Y-m')]) }}" 
                       class="p-2 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-600 transition-colors min-h-[38px] min-w-[38px] flex items-center justify-center cursor-pointer" title="Previous Month">
                        <x-icon name="chevron-left" class="w-4 h-4" />
                    </a>
                    <a href="{{ request()->fullUrlWithQuery(['month' => now()->format('Y-m')]) }}" 
                       class="px-3.5 py-2 sm:py-1.5 rounded-xl border border-slate-200 hover:bg-slate-50 text-xs font-bold text-slate-700 transition-colors min-h-[38px] flex items-center cursor-pointer">
                        Today
                    </a>
                    <a href="{{ request()->fullUrlWithQuery(['month' => \Carbon\Carbon::parse($currentMonth)->addMonth()->format('Y-m')]) }}" 
                       class="p-2 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-600 transition-colors min-h-[38px] min-w-[38px] flex items-center justify-center cursor-pointer" title="Next Month">
                        <x-icon name="chevron-right" class="w-4 h-4" />
                    </a>
                </div>
            </div>

            <!-- Calendar Scroll Container for Mobile -->
            <div class="overflow-x-auto">
                <div class="min-w-[620px] md:min-w-0">
                    <!-- Calendar Days Header -->
                    <div class="grid grid-cols-7 border-b border-slate-200 bg-slate-50 text-center text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-slate-500 py-2 sm:py-2.5">
                        <div>Mon</div>
                        <div>Tue</div>
                        <div>Wed</div>
                        <div>Thu</div>
                        <div>Fri</div>
                        <div class="text-red-500">Sat</div>
                        <div class="text-red-500">Sun</div>
                    </div>

                    <!-- Calendar Days Grid -->
                    <div class="grid grid-cols-7 auto-rows-fr divide-x divide-y divide-slate-100">
                        @foreach($calendarDays as $day)
                            <div class="min-h-[75px] sm:min-h-[110px] p-1 sm:p-2 {{ $day['isCurrentMonth'] ? 'bg-white' : 'bg-slate-50/50 text-slate-400' }} {{ $day['isToday'] ? 'ring-2 ring-inset ring-[#E4262A]/40' : '' }} flex flex-col justify-between min-w-0">
                                <div class="flex items-center justify-between mb-1">
                                    <span class="text-[11px] sm:text-xs font-mono font-bold {{ $day['isToday'] ? 'w-5 h-5 sm:w-6 sm:h-6 rounded-full bg-[#E4262A] text-white flex items-center justify-center font-bold text-[10px] sm:text-xs' : '' }}">
                                        {{ $day['date']->format('j') }}
                                    </span>
                                    @if($day['tasks']->isNotEmpty())
                                        <span class="text-[9px] sm:text-[10px] font-mono font-bold text-slate-400">{{ $day['tasks']->count() }}</span>
                                    @endif
                                </div>

                                <!-- Tasks Badges on this day -->
                                <div class="space-y-1 overflow-y-auto max-h-14 sm:max-h-20">
                                    @foreach($day['tasks'] as $task)
                                        <a href="{{ route('tasktracker.tasks.show', $task) }}" 
                                           title="{{ $task->title }} ({{ $task->task_code }})"
                                           class="block px-1 sm:px-1.5 py-0.5 rounded text-[9px] sm:text-[10px] font-medium truncate {{ $task->status === 'completed' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($task->isOverdue() ? 'bg-red-50 text-red-700 border border-red-200' : 'bg-slate-100 text-slate-800 border border-slate-200') }} hover:opacity-80 transition-opacity">
                                            <span class="font-mono font-bold">{{ $task->task_code }}</span><span class="hidden sm:inline">: {{ $task->title }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

    <!-- VIEW 4: TABLE VIEW -->
    @elseif($viewMode === 'table')
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <!-- Mobile Swipe Hint -->
            <div class="sm:hidden px-4 py-2 bg-slate-50/90 border-b border-slate-100 flex items-center justify-between text-[11px] text-slate-400 font-medium">
                <span>&larr; Swipe table horizontally &rarr;</span>
                <span class="font-mono text-[10px]">8 Columns</span>
            </div>

            <div class="overflow-x-auto overscroll-x-contain pb-2 scrollbar-thin">
                <table class="w-full text-left text-xs text-slate-700 min-w-[760px]">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[10px] uppercase font-extrabold tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3 whitespace-nowrap">Task ID</th>
                            <th class="px-4 py-3 min-w-[180px]">Title</th>
                            <th class="px-4 py-3 whitespace-nowrap">Project</th>
                            <th class="px-4 py-3 text-center whitespace-nowrap">Priority</th>
                            <th class="px-4 py-3 text-center whitespace-nowrap">Status</th>
                            <th class="px-4 py-3 whitespace-nowrap">Progress</th>
                            <th class="px-4 py-3 whitespace-nowrap">Due Date</th>
                            <th class="px-4 py-3 text-right whitespace-nowrap">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($allTasks as $task)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-4 py-3.5 font-mono font-bold text-slate-900 whitespace-nowrap align-middle">
                                    {{ $task->task_code }}
                                </td>
                                <td class="px-4 py-3.5 font-semibold text-slate-900 align-middle">
                                    <a href="{{ route('tasktracker.tasks.show', $task) }}" class="hover:text-[#E4262A] transition-colors block line-clamp-2">
                                        {{ $task->title }}
                                    </a>
                                </td>
                                <td class="px-4 py-3.5 text-slate-600 whitespace-nowrap align-middle">
                                    @if($task->project)
                                        <span class="font-mono text-[11px] text-slate-400">[{{ $task->project->code }}]</span>
                                        <span>{{ $task->project->name }}</span>
                                    @else
                                        <span class="text-slate-400 text-xs italic">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-center whitespace-nowrap align-middle">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border {{ $task->priority_badge_color }}">
                                        {{ ucfirst($task->priority) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-center whitespace-nowrap align-middle">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border {{ $task->status_badge_color }}">
                                        {{ $task->status_label }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap align-middle">
                                    <div class="flex items-center gap-2">
                                        <div class="w-16 bg-slate-100 h-1.5 rounded-full overflow-hidden">
                                            <div class="bg-[#E4262A] h-full rounded-full" style="width: {{ $task->progress_percent }}%"></div>
                                        </div>
                                        <span class="font-mono text-[11px] font-bold">{{ $task->progress_percent }}%</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 font-mono text-[11px] whitespace-nowrap align-middle {{ $task->isOverdue() ? 'text-red-600 font-bold' : 'text-slate-600' }}">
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
                                <td colspan="8" class="text-center py-8 text-slate-400 text-xs">
                                    No tasks found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    <!-- VIEW 5: PROJECT GROUPED VIEW -->
    @elseif($viewMode === 'project')
        <div class="space-y-4 sm:space-y-6">
            @forelse($tasksByProject as $projectId => $projectTasks)
                @php
                    $proj = $projectTasks->first()->project;
                    $projCompleted = $projectTasks->where('status', 'completed')->count();
                    $projTotal = $projectTasks->count();
                    $projRate = $projTotal > 0 ? (int) round(($projCompleted / $projTotal) * 100) : 0;
                @endphp
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden" x-data="{ open: true }">
                    <!-- Project Group Header -->
                    <div class="p-4 sm:p-5 bg-gradient-to-r from-slate-50 via-white to-slate-50 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3.5 sm:gap-4">
                        <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                            <button type="button" @click="open = !open" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors shrink-0" aria-label="Toggle project tasks">
                                <x-icon name="chevron-down" class="w-4 h-4 transition-transform duration-200" ::class="{ '-rotate-90': !open }" />
                            </button>
                            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-red-50 text-[#E4262A] flex items-center justify-center font-bold font-mono text-xs border border-red-100 shadow-xs shrink-0">
                                {{ $proj ? $proj->code : 'GEN' }}
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-sm sm:text-base font-black text-slate-900 tracking-tight flex items-center gap-2 truncate">
                                    @if($proj)
                                        <a href="{{ route('tasktracker.projects.show', $proj) }}" class="hover:text-[#E4262A] transition-colors truncate">
                                            {{ $proj->name }}
                                        </a>
                                    @else
                                        <span>General Tasks</span>
                                    @endif
                                </h3>
                                <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-slate-500 mt-0.5">
                                    <span>Leader: <strong class="text-slate-700">{{ $proj?->leader?->full_name ?? 'N/A' }}</strong></span>
                                    <span class="hidden xs:inline">&bull;</span>
                                    <span class="font-mono">{{ $projCompleted }}/{{ $projTotal }} Done</span>
                                </div>
                            </div>
                        </div>

                        <!-- Progress Bar & Actions -->
                        <div class="flex flex-col xs:flex-row items-stretch xs:items-center gap-3 sm:gap-4 pt-2 sm:pt-0 border-t sm:border-t-0 border-slate-100">
                            <div class="w-full xs:w-36 text-right">
                                <div class="flex items-center justify-between text-xs font-mono mb-1">
                                    <span class="text-[10px] text-slate-400 font-bold uppercase">Progress</span>
                                    <span class="font-black text-slate-800">{{ $projRate }}%</span>
                                </div>
                                <div class="w-full bg-slate-100 h-2 rounded-full overflow-hidden">
                                    <div class="bg-[#E4262A] h-full rounded-full transition-all" style="width: {{ $projRate }}%"></div>
                                </div>
                            </div>
                            @if($proj)
                                <a href="{{ route('tasktracker.projects.show', $proj) }}" 
                                   class="px-3.5 py-2 sm:py-1.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50 transition-colors text-center min-h-[38px] sm:min-h-0 flex items-center justify-center">
                                    View Project
                                </a>
                            @endif
                        </div>
                    </div>

                    <!-- Tasks Table in Project Group -->
                    <div x-show="open" x-collapse>
                        <!-- Mobile Swipe Hint -->
                        <div class="sm:hidden px-4 py-2 bg-slate-50/90 border-b border-slate-100 flex items-center justify-between text-[11px] text-slate-400 font-medium">
                            <span>&larr; Swipe tasks table horizontally &rarr;</span>
                            <span class="font-mono text-[10px]">7 Columns</span>
                        </div>

                        <div class="overflow-x-auto overscroll-x-contain pb-2 scrollbar-thin">
                            <table class="w-full text-left text-xs min-w-[700px]">
                                <thead class="bg-slate-50/70 text-slate-500 font-extrabold uppercase tracking-wider text-[10px] border-b border-slate-200">
                                    <tr>
                                        <th class="px-4 sm:px-5 py-3 whitespace-nowrap">Task ID</th>
                                        <th class="px-4 sm:px-5 py-3 min-w-[180px]">Title</th>
                                        <th class="px-3 sm:px-4 py-3 text-center whitespace-nowrap">Priority</th>
                                        <th class="px-3 sm:px-4 py-3 text-center whitespace-nowrap">Status</th>
                                        <th class="px-3 sm:px-4 py-3 whitespace-nowrap">Progress</th>
                                        <th class="px-3 sm:px-4 py-3 whitespace-nowrap">Due Date</th>
                                        <th class="px-4 py-3 text-right whitespace-nowrap">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 text-slate-700">
                                    @foreach($projectTasks as $task)
                                        <tr class="hover:bg-slate-50/70 transition-colors">
                                            <td class="px-4 sm:px-5 py-3.5 font-mono font-bold text-slate-900 whitespace-nowrap align-middle">
                                                {{ $task->task_code }}
                                            </td>
                                            <td class="px-4 sm:px-5 py-3.5 font-semibold text-slate-900 align-middle">
                                                <a href="{{ route('tasktracker.tasks.show', $task) }}" class="hover:text-[#E4262A] transition-colors block line-clamp-2">
                                                    {{ $task->title }}
                                                </a>
                                            </td>
                                            <td class="px-3 sm:px-4 py-3.5 text-center whitespace-nowrap align-middle">
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border {{ $task->priority_badge_color }}">
                                                    {{ ucfirst($task->priority) }}
                                                </span>
                                            </td>
                                            <td class="px-3 sm:px-4 py-3.5 text-center whitespace-nowrap align-middle">
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border {{ $task->status_badge_color }}">
                                                    {{ $task->status_label }}
                                                </span>
                                            </td>
                                            <td class="px-3 sm:px-4 py-3.5 whitespace-nowrap align-middle">
                                                <div class="flex items-center gap-2">
                                                    <div class="w-16 bg-slate-100 h-1.5 rounded-full overflow-hidden">
                                                        <div class="bg-[#E4262A] h-full rounded-full" style="width: {{ $task->progress_percent }}%"></div>
                                                    </div>
                                                    <span class="font-mono text-[11px] font-bold">{{ $task->progress_percent }}%</span>
                                                </div>
                                            </td>
                                            <td class="px-3 sm:px-4 py-3.5 font-mono text-[11px] whitespace-nowrap align-middle {{ $task->isOverdue() ? 'text-red-600 font-bold' : 'text-slate-600' }}">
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
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @empty
                <div class="bg-white p-12 rounded-2xl border border-slate-200/80 text-center text-slate-400 text-xs">
                    <p class="font-bold text-slate-700 text-sm">No tasks assigned across projects.</p>
                </div>
            @endforelse
        </div>
    @endif

    <!-- QUICK STATUS & PROGRESS MODAL -->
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

            <!-- Form to Submit Status Update -->
            <form :action="selectedTask ? '/tasks/items/' + selectedTask.id + '/status' : '#'" method="POST" class="space-y-4">
                @csrf
                @method('PATCH')

                <!-- Status Selector -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Workflow Status</label>
                    <select name="status" x-model="targetStatus" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm bg-white text-slate-800 focus:ring-2 focus:ring-[#E4262A] outline-none font-semibold min-h-[42px]">
                        <option value="backlog">Backlog</option>
                        <option value="to_do">To Do</option>
                        <option value="in_progress">In Progress</option>
                        <option value="blocked">Blocked (Requires Help)</option>
                        <option value="in_review">In Review (Submit for Approval)</option>
                        @if(auth()->user()->isAdmin() || auth()->user()->isProjectLeader())
                            <option value="revision_required">Revision Required</option>
                            <option value="completed">Completed (Approved)</option>
                        @endif
                    </select>
                </div>

                <!-- Blocker Reason Input (shows if Blocked selected) -->
                <div x-show="targetStatus === 'blocked'" class="space-y-1.5 bg-red-50 p-3 sm:p-3.5 rounded-xl border border-red-200">
                    <label class="block text-xs font-bold text-red-900 flex items-center gap-1">
                        <x-icon name="alert-triangle" class="w-3.5 h-3.5 text-red-600 shrink-0" />
                        <span>Describe the Blocker / Obstacle *</span>
                    </label>
                    <textarea name="blocker_reason" x-model="blockerReason" rows="3" placeholder="What is blocking you? What assistance do you need from the Project Leader?" 
                              class="w-full px-3 py-2 rounded-lg border border-red-200 text-xs sm:text-sm bg-white focus:ring-2 focus:ring-red-500 outline-none"></textarea>
                </div>

                <!-- Progress Slider -->
                <div class="space-y-1">
                    <div class="flex items-center justify-between text-xs font-bold text-slate-700">
                        <span>Progress Percentage</span>
                        <span class="font-mono text-sm text-[#E4262A] font-black" x-text="progressPercent + '%'"></span>
                    </div>
                    <input type="range" name="progress_percent" min="0" max="100" step="5" x-model="progressPercent" 
                           class="w-full accent-[#E4262A] cursor-pointer h-2 py-2">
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
                        Save Status & Progress
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
