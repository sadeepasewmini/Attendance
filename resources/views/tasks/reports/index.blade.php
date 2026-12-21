@extends('layouts.app')

@section('content')
<div class="space-y-4 sm:space-y-6 w-full max-w-full overflow-hidden min-w-0" x-data="{
    viewMode: 'table',
    init() {
        if (window.innerWidth < 768) {
            this.viewMode = 'cards';
        }
    }
}">
    <!-- Header & Export Action -->
    <x-page-banner
        title="Task & Project Analytics"
        subtitle="Evaluate delivery rates, deadline compliance, and resource distribution across projects."
        icon="chart-pie"
        badge="Task Tracker & Projects • REPORTING & ANALYTICS"
    >
        <x-slot:actions>
            <div class="flex flex-col xs:flex-row xs:flex-wrap items-stretch xs:items-center gap-2 w-full sm:w-auto">
                <a href="{{ route('tasktracker.reports.monthly-summary') }}" 
                   class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all duration-200 hover:border-white/40 cursor-pointer min-h-[42px] sm:min-h-0 text-center shrink-0">
                    <x-icon name="table-2" class="w-3.5 h-3.5 text-white shrink-0" />
                    <span class="whitespace-nowrap">Monthly Summary</span>
                </a>

                <button type="button" onclick="window.print()" 
                        class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white/20 hover:bg-white/30 text-white text-xs font-bold backdrop-blur-md border border-white/30 transition-all duration-200 hover:scale-105 cursor-pointer min-h-[42px] sm:min-h-0 text-center shrink-0">
                    <x-icon name="printer" class="w-3.5 h-3.5 text-white shrink-0" />
                    <span class="whitespace-nowrap">Print</span>
                </button>

                <a href="{{ route('tasktracker.reports.export', request()->all()) }}" 
                   class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white hover:bg-slate-50 text-[#E4262A] text-xs font-black shadow-md shadow-black/10 transition-all duration-200 hover:scale-105 active:scale-95 border border-white/80 shrink-0 cursor-pointer min-h-[42px] sm:min-h-0 text-center">
                    <x-icon name="download" class="w-3.5 h-3.5 text-[#E4262A] shrink-0" />
                    <span class="whitespace-nowrap">Export CSV Report</span>
                </a>
            </div>
        </x-slot:actions>
    </x-page-banner>

    <!-- 6 Summary Metrics Grid (Responsive Stacking & Padding) -->
    <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6 gap-2.5 sm:gap-3.5 lg:gap-3 xl:gap-4 w-full max-w-full">
        <!-- 1. Total Tasks -->
        <div class="p-3.5 sm:p-4 lg:p-3.5 xl:p-4 bg-white rounded-2xl border border-slate-200/90 shadow-2xs flex flex-col justify-between hover:shadow-md transition-all min-w-0">
            <div class="flex items-center justify-between text-slate-600 gap-1.5 min-w-0">
                <span class="text-[10px] sm:text-[11px] font-black uppercase tracking-tight sm:tracking-normal text-slate-800 whitespace-nowrap">Total Tasks</span>
                <span class="w-6 h-6 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center text-xs font-bold shrink-0">📋</span>
            </div>
            <div class="mt-2 min-w-0">
                <span class="text-xl sm:text-2xl font-black font-mono text-slate-900 block tabular-nums whitespace-nowrap">{{ $metrics['total_tasks'] }}</span>
                <span class="block text-[10px] sm:text-[11px] text-slate-500 font-semibold mt-0.5 truncate">Across filters</span>
            </div>
        </div>

        <!-- 2. Completed -->
        <div class="p-3.5 sm:p-4 lg:p-3.5 xl:p-4 bg-white rounded-2xl border border-emerald-200/90 shadow-2xs flex flex-col justify-between hover:shadow-md transition-all min-w-0">
            <div class="flex items-center justify-between text-emerald-600 gap-1.5 min-w-0">
                <span class="text-[10px] sm:text-[11px] font-black uppercase tracking-tight sm:tracking-normal text-emerald-800 whitespace-nowrap">Completed</span>
                <span class="w-6 h-6 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center text-xs font-bold shrink-0">✅</span>
            </div>
            <div class="mt-2 min-w-0">
                <span class="text-xl sm:text-2xl font-black font-mono text-emerald-700 block tabular-nums whitespace-nowrap">{{ $metrics['completed_tasks'] }}</span>
                <span class="block text-[10px] sm:text-[11px] text-emerald-600 font-semibold mt-0.5 truncate">Delivered</span>
            </div>
        </div>

        <!-- 3. In Progress -->
        <div class="p-3.5 sm:p-4 lg:p-3.5 xl:p-4 bg-white rounded-2xl border border-blue-200/90 shadow-2xs flex flex-col justify-between hover:shadow-md transition-all min-w-0">
            <div class="flex items-center justify-between text-blue-600 gap-1.5 min-w-0">
                <span class="text-[10px] sm:text-[11px] font-black uppercase tracking-tight sm:tracking-normal text-blue-800 whitespace-nowrap">In Progress</span>
                <span class="w-6 h-6 rounded-lg bg-blue-50 text-blue-700 flex items-center justify-center text-xs font-bold shrink-0">⚡</span>
            </div>
            <div class="mt-2 min-w-0">
                <span class="text-xl sm:text-2xl font-black font-mono text-blue-700 block tabular-nums whitespace-nowrap">{{ $metrics['in_progress_tasks'] }}</span>
                <span class="block text-[10px] sm:text-[11px] text-blue-600 font-semibold mt-0.5 truncate">Active now</span>
            </div>
        </div>

        <!-- 4. Overdue -->
        <div class="p-3.5 sm:p-4 lg:p-3.5 xl:p-4 bg-white rounded-2xl border border-red-200/90 shadow-2xs flex flex-col justify-between hover:shadow-md transition-all min-w-0">
            <div class="flex items-center justify-between text-red-600 gap-1.5 min-w-0">
                <span class="text-[10px] sm:text-[11px] font-black uppercase tracking-tight sm:tracking-normal text-red-800 whitespace-nowrap">Overdue</span>
                <span class="w-6 h-6 rounded-lg bg-red-50 text-red-700 flex items-center justify-center text-xs font-bold shrink-0">⚠️</span>
            </div>
            <div class="mt-2 min-w-0">
                <span class="text-xl sm:text-2xl font-black font-mono text-red-700 block tabular-nums whitespace-nowrap">{{ $metrics['overdue_tasks'] }}</span>
                <span class="block text-[10px] sm:text-[11px] text-red-600 font-semibold mt-0.5 truncate">Missed deadline</span>
            </div>
        </div>

        <!-- 5. Waiting Review -->
        <div class="p-3.5 sm:p-4 lg:p-3.5 xl:p-4 bg-white rounded-2xl border border-amber-200/90 shadow-2xs flex flex-col justify-between hover:shadow-md transition-all min-w-0">
            <div class="flex items-center justify-between text-amber-600 gap-1.5 min-w-0">
                <span class="text-[10px] sm:text-[11px] font-black uppercase tracking-tight sm:tracking-normal text-amber-800 whitespace-nowrap">In Review</span>
                <span class="w-6 h-6 rounded-lg bg-amber-50 text-amber-700 flex items-center justify-center text-xs font-bold shrink-0">⏳</span>
            </div>
            <div class="mt-2 min-w-0">
                <span class="text-xl sm:text-2xl font-black font-mono text-amber-700 block tabular-nums whitespace-nowrap">{{ $metrics['in_review_tasks'] }}</span>
                <span class="block text-[10px] sm:text-[11px] text-amber-600 font-semibold mt-0.5 truncate">Awaiting signoff</span>
            </div>
        </div>

        <!-- 6. Completion Rate -->
        <div class="col-span-2 sm:col-span-1 p-3.5 sm:p-4 lg:p-3.5 xl:p-4 bg-slate-900 text-white rounded-2xl shadow-2xs flex flex-col justify-between min-w-0">
            <div class="flex items-center justify-between text-slate-300 gap-1.5 min-w-0">
                <span class="text-[10px] sm:text-[11px] font-black uppercase tracking-tight sm:tracking-normal text-slate-300 whitespace-nowrap">Completion</span>
                <span class="w-6 h-6 rounded-lg bg-white/10 text-emerald-400 flex items-center justify-center text-xs font-bold shrink-0">🎯</span>
            </div>
            <div class="mt-2 min-w-0">
                <span class="text-xl sm:text-2xl font-black font-mono text-emerald-400 block tabular-nums whitespace-nowrap">{{ $metrics['completion_rate'] }}%</span>
                <span class="block text-[10px] sm:text-[11px] text-slate-400 font-semibold mt-0.5 truncate">Overall delivery</span>
            </div>
        </div>
    </div>

    <!-- Filters Bar (Responsive Grid) -->
    <div class="bg-white p-3.5 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-3">
        <form method="GET" action="{{ route('tasktracker.reports') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-2.5 sm:gap-3">
            <!-- Project -->
            <div class="min-w-0">
                <label class="block text-[10px] font-black uppercase tracking-wider text-slate-500 mb-1">Project</label>
                <select name="project_id" onchange="this.form.submit()" class="w-full px-3 py-2.5 sm:py-2 rounded-xl border border-slate-200 text-xs bg-white text-slate-700 outline-none focus:ring-2 focus:ring-[#E4262A] min-h-[42px] sm:min-h-0 truncate">
                    <option value="">All Projects</option>
                    @foreach($projects as $p)
                        <option value="{{ $p->id }}" {{ ($filters['project_id'] ?? '') == $p->id ? 'selected' : '' }}>
                            {{ $p->code }} - {{ $p->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Employee -->
            <div class="min-w-0">
                <label class="block text-[10px] font-black uppercase tracking-wider text-slate-500 mb-1">Employee</label>
                <select name="employee_id" onchange="this.form.submit()" class="w-full px-3 py-2.5 sm:py-2 rounded-xl border border-slate-200 text-xs bg-white text-slate-700 outline-none focus:ring-2 focus:ring-[#E4262A] min-h-[42px] sm:min-h-0 truncate">
                    <option value="">All Employees</option>
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}" {{ ($filters['employee_id'] ?? '') == $emp->id ? 'selected' : '' }}>
                            {{ $emp->full_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Status -->
            <div class="min-w-0">
                <label class="block text-[10px] font-black uppercase tracking-wider text-slate-500 mb-1">Status</label>
                <select name="status" onchange="this.form.submit()" class="w-full px-3 py-2.5 sm:py-2 rounded-xl border border-slate-200 text-xs bg-white text-slate-700 outline-none focus:ring-2 focus:ring-[#E4262A] min-h-[42px] sm:min-h-0">
                    <option value="">All Statuses</option>
                    <option value="to_do" {{ ($filters['status'] ?? '') === 'to_do' ? 'selected' : '' }}>To Do</option>
                    <option value="in_progress" {{ ($filters['status'] ?? '') === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                    <option value="blocked" {{ ($filters['status'] ?? '') === 'blocked' ? 'selected' : '' }}>Blocked</option>
                    <option value="in_review" {{ ($filters['status'] ?? '') === 'in_review' ? 'selected' : '' }}>In Review</option>
                    <option value="completed" {{ ($filters['status'] ?? '') === 'completed' ? 'selected' : '' }}>Completed</option>
                </select>
            </div>

            <!-- Priority -->
            <div class="min-w-0">
                <label class="block text-[10px] font-black uppercase tracking-wider text-slate-500 mb-1">Priority</label>
                <select name="priority" onchange="this.form.submit()" class="w-full px-3 py-2.5 sm:py-2 rounded-xl border border-slate-200 text-xs bg-white text-slate-700 outline-none focus:ring-2 focus:ring-[#E4262A] min-h-[42px] sm:min-h-0">
                    <option value="">All Priorities</option>
                    <option value="urgent" {{ ($filters['priority'] ?? '') === 'urgent' ? 'selected' : '' }}>Urgent</option>
                    <option value="high" {{ ($filters['priority'] ?? '') === 'high' ? 'selected' : '' }}>High</option>
                    <option value="medium" {{ ($filters['priority'] ?? '') === 'medium' ? 'selected' : '' }}>Medium</option>
                    <option value="low" {{ ($filters['priority'] ?? '') === 'low' ? 'selected' : '' }}>Low</option>
                </select>
            </div>

            <!-- Date From -->
            <div class="min-w-0">
                <label class="block text-[10px] font-black uppercase tracking-wider text-slate-500 mb-1">Due Date From</label>
                <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" onchange="this.form.submit()" 
                       class="w-full px-3 py-2.5 sm:py-2 rounded-xl border border-slate-200 text-xs font-mono outline-none focus:ring-2 focus:ring-[#E4262A] min-h-[42px] sm:min-h-0">
            </div>

            <!-- Date To & Reset -->
            <div class="min-w-0">
                <label class="block text-[10px] font-black uppercase tracking-wider text-slate-500 mb-1">Due Date To</label>
                <div class="flex items-center gap-1.5 min-w-0">
                    <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" onchange="this.form.submit()" 
                           class="flex-1 px-3 py-2.5 sm:py-2 rounded-xl border border-slate-200 text-xs font-mono outline-none focus:ring-2 focus:ring-[#E4262A] min-h-[42px] sm:min-h-0 min-w-0">
                    @if(request()->hasAny(['project_id', 'employee_id', 'status', 'priority', 'date_from', 'date_to']))
                        <a href="{{ route('tasktracker.reports') }}" 
                           class="p-2.5 sm:p-2 text-slate-400 hover:text-red-500 rounded-xl hover:bg-red-50 min-h-[42px] min-w-[42px] sm:min-h-0 sm:min-w-0 flex items-center justify-center transition-colors shrink-0" 
                           title="Reset Filters">
                            <x-icon name="x" class="w-4 h-4" />
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    <!-- Charts Row (Responsive Grid: Stacks on Mobile/Tablet) -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-3.5 sm:gap-5 w-full max-w-full">
        <!-- Status Doughnut Chart -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl sm:rounded-3xl border border-slate-200/80 shadow-xs space-y-3 w-full min-w-0 max-w-full overflow-hidden flex flex-col justify-between">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                <div class="flex items-center gap-2 min-w-0">
                    <x-icon name="pie-chart" class="w-4 h-4 text-[#E4262A] shrink-0" />
                    <h3 class="text-xs sm:text-sm font-extrabold text-slate-900 truncate">Task Status Breakdown</h3>
                </div>
                <span class="text-[10px] font-mono text-slate-400 font-bold shrink-0">{{ $metrics['total_tasks'] }} Tasks</span>
            </div>
            <div class="h-56 sm:h-64 relative w-full min-w-0 max-w-full overflow-hidden">
                <canvas id="reportStatusChart"></canvas>
            </div>
        </div>

        <!-- Priority Bar Chart -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl sm:rounded-3xl border border-slate-200/80 shadow-xs space-y-3 w-full min-w-0 max-w-full overflow-hidden flex flex-col justify-between">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                <div class="flex items-center gap-2 min-w-0">
                    <x-icon name="bar-chart-3" class="w-4 h-4 text-[#E4262A] shrink-0" />
                    <h3 class="text-xs sm:text-sm font-extrabold text-slate-900 truncate">Task Priority Breakdown</h3>
                </div>
                <span class="text-[10px] font-mono text-slate-400 font-bold shrink-0">By Urgency</span>
            </div>
            <div class="h-56 sm:h-64 relative w-full min-w-0 max-w-full overflow-hidden">
                <canvas id="reportPriorityChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Filtered Records Section Header + View Switcher -->
    <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col xs:flex-row xs:items-center justify-between gap-3">
        <div class="min-w-0">
            <h3 class="text-xs sm:text-sm font-black uppercase tracking-wider text-slate-800 truncate">Detailed Filtered Tasks</h3>
            <p class="text-[11px] text-slate-400 font-mono mt-0.5">Showing {{ $tasks->firstItem() ?? 0 }} - {{ $tasks->lastItem() ?? 0 }} of {{ $tasks->total() }} records</p>
        </div>

        <!-- View Toggle: Cards vs Table -->
        <div class="flex items-center gap-1 bg-slate-100 p-1 rounded-xl shrink-0 self-start xs:self-auto border border-slate-200/70">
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

    <!-- 1. VIEW MODE: RESPONSIVE CARDS GRID (Mobile-First) -->
    <div x-show="viewMode === 'cards'" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3.5 sm:gap-4 lg:gap-5 w-full max-w-full">
        @forelse($tasks as $t)
            <div class="bg-white rounded-2xl border {{ $t->isOverdue() ? 'border-red-300 ring-1 ring-red-200 bg-red-50/15' : 'border-slate-200/85' }} p-4 sm:p-5 shadow-xs hover:shadow-md transition-all flex flex-col justify-between group min-w-0">
                <div class="space-y-3 min-w-0">
                    <div class="flex flex-wrap items-center justify-between gap-1.5 min-w-0">
                        <div class="flex items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded text-[10px] font-black font-mono bg-slate-100 text-slate-700 shrink-0">
                                {{ $t->task_code }}
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold border {{ $t->priority_badge_color }} shrink-0">
                                {{ ucfirst($t->priority) }}
                            </span>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold border {{ $t->status_badge_color }} shrink-0">
                            {{ $t->status_label }}
                        </span>
                    </div>

                    <!-- Title -->
                    <a href="{{ route('tasktracker.tasks.show', $t) }}" 
                       class="text-sm sm:text-base font-black text-slate-900 group-hover:text-[#E4262A] transition-colors block leading-snug break-words">
                        {{ $t->title }}
                    </a>

                    <!-- Project -->
                    @if($t->project)
                        <div class="flex items-center gap-1.5 text-xs text-slate-500 font-medium truncate">
                            <x-icon name="folder" class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                            <span class="font-mono text-[10px] text-slate-400">[{{ $t->project->code }}]</span>
                            <span class="truncate font-semibold text-slate-600">{{ $t->project->name }}</span>
                        </div>
                    @endif

                    <!-- Assignee & Est. Hours -->
                    <div class="p-2.5 sm:p-3 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-between gap-2 text-xs">
                        <div class="flex items-center gap-2 min-w-0">
                            <div class="w-6 h-6 rounded-lg bg-slate-200 text-slate-700 text-xs font-bold flex items-center justify-center shrink-0">
                                {{ substr($t->assignee?->full_name ?? 'U', 0, 1) }}
                            </div>
                            <span class="font-medium text-slate-800 truncate">{{ $t->assignee?->full_name ?? 'Unassigned' }}</span>
                        </div>
                        <span class="font-mono font-bold text-slate-700 bg-white px-2 py-0.5 rounded border border-slate-200 text-[11px] shrink-0">
                            {{ $t->estimated_hours }}h est
                        </span>
                    </div>
                </div>

                <!-- Footer: Due Date & Action -->
                <div class="pt-3.5 mt-3.5 border-t border-slate-100 flex items-center justify-between text-xs">
                    <span class="font-mono text-[11px] flex items-center gap-1 {{ $t->isOverdue() ? 'text-red-600 font-bold' : 'text-slate-500' }}">
                        <x-icon name="clock" class="w-3.5 h-3.5 shrink-0" />
                        <span>{{ $t->due_date ? $t->due_date->format('M d, Y') : 'No target date' }}</span>
                    </span>

                    <a href="{{ route('tasktracker.tasks.show', $t) }}" 
                       class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-black text-white text-xs font-bold transition-colors min-h-[34px]">
                        <span>View</span>
                        <x-icon name="arrow-right" class="w-3.5 h-3.5 shrink-0" />
                    </a>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white p-8 sm:p-12 text-center rounded-2xl border border-slate-200 text-slate-400 text-xs">
                <x-icon name="search-x" class="w-10 h-10 mx-auto mb-2 text-slate-300" />
                <p class="font-bold text-slate-700 text-sm">No records match the selected filters.</p>
                <p class="mt-1">Try clearing or adjusting your date range and category filters above.</p>
            </div>
        @endforelse
    </div>

    <!-- 2. VIEW MODE: RESPONSIVE TABLE VIEW (Contained Horizontal Scroll with Swipe Hint) -->
    <div x-show="viewMode === 'table'" class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
        <!-- Mobile Swipe Hint -->
        <div class="sm:hidden px-4 py-2 bg-slate-50/90 border-b border-slate-100 flex items-center justify-between text-[11px] text-slate-400 font-medium">
            <span>&larr; Swipe report table horizontally &rarr;</span>
            <span class="font-mono text-[10px]">8 Columns</span>
        </div>

        <div class="overflow-x-auto overscroll-x-contain pb-2 scrollbar-thin">
            <table class="w-full text-left text-xs text-slate-700 min-w-[820px]">
                <thead class="bg-slate-50 border-b border-slate-200 text-[10px] uppercase font-extrabold tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3 whitespace-nowrap">Task ID</th>
                        <th class="px-4 py-3 min-w-[200px]">Title</th>
                        <th class="px-4 py-3 whitespace-nowrap">Project</th>
                        <th class="px-4 py-3 whitespace-nowrap">Assignee</th>
                        <th class="px-3 py-3 text-center whitespace-nowrap">Priority</th>
                        <th class="px-3 py-3 text-center whitespace-nowrap">Status</th>
                        <th class="px-3 py-3 text-center whitespace-nowrap">Estimated</th>
                        <th class="px-3 py-3 whitespace-nowrap">Due Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($tasks as $t)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-4 py-3.5 font-mono font-bold text-slate-900 whitespace-nowrap align-middle">
                                <a href="{{ route('tasktracker.tasks.show', $t) }}" class="hover:text-[#E4262A] transition-colors">
                                    {{ $t->task_code }}
                                </a>
                            </td>
                            <td class="px-4 py-3.5 font-semibold text-slate-900 align-middle max-w-xs">
                                <a href="{{ route('tasktracker.tasks.show', $t) }}" class="hover:text-[#E4262A] transition-colors block line-clamp-2">
                                    {{ $t->title }}
                                </a>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap text-slate-600 align-middle">
                                @if($t->project)
                                    <span class="font-mono text-[10px] text-slate-400">[{{ $t->project->code }}]</span>
                                    <span class="truncate max-w-[140px] inline-block align-middle font-medium">{{ $t->project->name }}</span>
                                @else
                                    <span class="text-slate-400 text-xs italic">N/A</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap align-middle">
                                <div class="flex items-center gap-1.5">
                                    <div class="w-5 h-5 rounded-full bg-slate-200 text-slate-700 text-[9px] font-bold flex items-center justify-center shrink-0">
                                        {{ substr($t->assignee?->full_name ?? 'U', 0, 1) }}
                                    </div>
                                    <span class="font-medium text-slate-800">{{ $t->assignee?->full_name ?? 'Unassigned' }}</span>
                                </div>
                            </td>
                            <td class="px-3 py-3.5 text-center whitespace-nowrap align-middle">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border {{ $t->priority_badge_color }}">
                                    {{ ucfirst($t->priority) }}
                                </span>
                            </td>
                            <td class="px-3 py-3.5 text-center whitespace-nowrap align-middle">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border {{ $t->status_badge_color }}">
                                    {{ $t->status_label }}
                                </span>
                            </td>
                            <td class="px-3 py-3.5 font-mono text-[11px] text-center font-bold text-slate-700 whitespace-nowrap align-middle">
                                {{ $t->estimated_hours }}h
                            </td>
                            <td class="px-3 py-3.5 font-mono text-[11px] whitespace-nowrap align-middle {{ $t->isOverdue() ? 'text-red-600 font-bold' : 'text-slate-600' }}">
                                {{ $t->due_date ? $t->due_date->format('Y-m-d') : 'None' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-8 text-slate-400 text-xs">
                                No records match the selected filters.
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
</div>

<!-- Chart.js Scripts -->
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof Chart === 'undefined') return;

        const statusData = @json($chartData['status']);
        const priorityData = @json($chartData['priority']);

        // 1. Status Doughnut Chart
        const statusCtx = document.getElementById('reportStatusChart')?.getContext('2d');
        if (statusCtx) {
            new Chart(statusCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Backlog', 'To Do', 'In Progress', 'Blocked', 'In Review', 'Completed'],
                    datasets: [{
                        data: [
                            statusData.backlog || 0,
                            statusData.to_do || 0,
                            statusData.in_progress || 0,
                            statusData.blocked || 0,
                            statusData.in_review || 0,
                            statusData.completed || 0
                        ],
                        backgroundColor: ['#94A3B8', '#6366F1', '#3B82F6', '#EF4444', '#F59E0B', '#10B981'],
                        borderWidth: 2,
                        borderColor: '#FFFFFF',
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { 
                        legend: { 
                            position: 'bottom', 
                            labels: { 
                                boxWidth: 8, 
                                boxHeight: 8,
                                padding: 8, 
                                font: { size: 10, weight: 'bold' } 
                            } 
                        } 
                    },
                    cutout: '68%'
                }
            });
        }

        // 2. Priority Bar Chart
        const priorityCtx = document.getElementById('reportPriorityChart')?.getContext('2d');
        if (priorityCtx) {
            new Chart(priorityCtx, {
                type: 'bar',
                data: {
                    labels: ['Low', 'Medium', 'High', 'Urgent'],
                    datasets: [{
                        label: 'Tasks',
                        data: [
                            priorityData.low || 0,
                            priorityData.medium || 0,
                            priorityData.high || 0,
                            priorityData.urgent || 0
                        ],
                        backgroundColor: ['#94A3B8', '#3B82F6', '#F59E0B', '#EF4444'],
                        borderRadius: 6,
                        barThickness: 20
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { 
                            beginAtZero: true, 
                            ticks: { precision: 0, font: { size: 10 } },
                            grid: { color: '#F1F5F9' }
                        },
                        x: { 
                            ticks: { font: { size: 10, weight: 'bold' } },
                            grid: { display: false }
                        }
                    }
                }
            });
        }
    });
</script>
@endsection
