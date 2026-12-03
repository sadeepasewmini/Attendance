@extends('layouts.app')

@section('content')
<div class="space-y-4 sm:space-y-6 w-full max-w-full overflow-hidden min-w-0" x-data="{ expandedEmployeeId: null, viewMode: 'cards' }">
    <!-- Top Standardized Page Banner -->
    <x-page-banner
        title="Team Workload & Capacity"
        subtitle="Monitor team effort distribution, detect overloading, track blocked tasks, and balance allocations."
        icon="users"
        badge="Task Tracker & Projects • CAPACITY & WORKLOAD MANAGEMENT"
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
                       class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white/20 hover:bg-white/30 text-white text-xs font-bold backdrop-blur-md border border-white/30 transition-all duration-200 hover:scale-105 cursor-pointer min-h-[42px] sm:min-h-0 text-center shrink-0">
                        <x-icon name="plus" class="w-3.5 h-3.5 text-white shrink-0" />
                        <span class="whitespace-nowrap">New Task</span>
                    </a>
                @endif
            </div>
        </x-slot:actions>
    </x-page-banner>

    <!-- 5 KPI Workload Summary Cards (Responsive Grid) -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5 sm:gap-3.5 lg:gap-3 xl:gap-4 w-full max-w-full">
        <!-- 1. Total Team Members -->
        <div class="bg-white p-3.5 sm:p-4 lg:p-3.5 xl:p-4 rounded-2xl sm:rounded-3xl border border-slate-200/90 shadow-2xs flex flex-col justify-between hover:shadow-md transition-all min-w-0">
            <div class="flex items-center justify-between text-slate-600 gap-1.5 min-w-0">
                <span class="text-[10px] sm:text-[11px] font-black uppercase tracking-tight sm:tracking-normal text-slate-800 whitespace-nowrap">Team Size</span>
                <span class="w-7 h-7 rounded-lg sm:rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center text-xs sm:text-sm font-bold shrink-0">👥</span>
            </div>
            <div class="mt-2.5 sm:mt-3 min-w-0">
                <p class="text-xl sm:text-2xl lg:text-3xl font-black font-mono text-slate-900 tabular-nums whitespace-nowrap">
                    {{ $totalMembers }} <span class="text-xs sm:text-sm font-bold text-slate-500">Members</span>
                </p>
                <span class="block text-[10px] sm:text-[11px] text-slate-500 font-semibold mt-0.5 truncate" title="Assigned contributors">In scope</span>
            </div>
        </div>

        <!-- 2. Optimal Capacity -->
        <div class="bg-white p-3.5 sm:p-4 lg:p-3.5 xl:p-4 rounded-2xl sm:rounded-3xl border border-emerald-200/90 shadow-2xs flex flex-col justify-between hover:shadow-md transition-all min-w-0">
            <div class="flex items-center justify-between text-emerald-600 gap-1.5 min-w-0">
                <span class="text-[10px] sm:text-[11px] font-black uppercase tracking-tight sm:tracking-normal text-emerald-800 whitespace-nowrap">Optimal Load</span>
                <span class="w-7 h-7 rounded-lg sm:rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center text-xs sm:text-sm font-bold shrink-0">🟢</span>
            </div>
            <div class="mt-2.5 sm:mt-3 min-w-0">
                <p class="text-xl sm:text-2xl lg:text-3xl font-black font-mono text-emerald-700 tabular-nums whitespace-nowrap">
                    {{ $optimalCount }} <span class="text-xs sm:text-sm font-bold text-emerald-600">Healthy</span>
                </p>
                <span class="block text-[10px] sm:text-[11px] text-emerald-600/90 font-bold mt-0.5 truncate" title="&le; 25 hrs / &le; 5 tasks">&le; 25h &bull; &le; 5 tasks</span>
            </div>
        </div>

        <!-- 3. High Capacity -->
        <div class="bg-white p-3.5 sm:p-4 lg:p-3.5 xl:p-4 rounded-2xl sm:rounded-3xl border border-amber-200/90 shadow-2xs flex flex-col justify-between hover:shadow-md transition-all min-w-0">
            <div class="flex items-center justify-between text-amber-600 gap-1.5 min-w-0">
                <span class="text-[10px] sm:text-[11px] font-black uppercase tracking-tight sm:tracking-normal text-amber-800 whitespace-nowrap">High Load</span>
                <span class="w-7 h-7 rounded-lg sm:rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center text-xs sm:text-sm font-bold shrink-0">🟡</span>
            </div>
            <div class="mt-2.5 sm:mt-3 min-w-0">
                <p class="text-xl sm:text-2xl lg:text-3xl font-black font-mono text-amber-700 tabular-nums whitespace-nowrap">
                    {{ $highCount }} <span class="text-xs sm:text-sm font-bold text-amber-600">Elevated</span>
                </p>
                <span class="block text-[10px] sm:text-[11px] text-amber-600/90 font-bold mt-0.5 truncate" title="&gt; 25 hrs / &gt; 5 tasks">&gt; 25h &bull; &gt; 5 tasks</span>
            </div>
        </div>

        <!-- 4. Overloaded Members -->
        <div class="bg-white p-3.5 sm:p-4 lg:p-3.5 xl:p-4 rounded-2xl sm:rounded-3xl border border-red-200/90 shadow-2xs flex flex-col justify-between hover:shadow-md transition-all min-w-0">
            <div class="flex items-center justify-between text-red-600 gap-1.5 min-w-0">
                <span class="text-[10px] sm:text-[11px] font-black uppercase tracking-tight sm:tracking-normal text-red-800 whitespace-nowrap">Overloaded</span>
                <span class="w-7 h-7 rounded-lg sm:rounded-xl bg-red-50 text-red-700 flex items-center justify-center text-xs sm:text-sm font-bold shrink-0">🔴</span>
            </div>
            <div class="mt-2.5 sm:mt-3 min-w-0">
                <p class="text-xl sm:text-2xl lg:text-3xl font-black font-mono text-red-700 tabular-nums whitespace-nowrap">
                    {{ $overloadedCount }} <span class="text-xs sm:text-sm font-bold text-red-600">At Risk</span>
                </p>
                <span class="block text-[10px] sm:text-[11px] text-red-600/90 font-bold mt-0.5 truncate" title="&gt; 40 hrs or &gt; 8 tasks or multiple overdue">&gt; 40h &bull; Overdue</span>
            </div>
        </div>

        <!-- 5. Active Tasks & Effort -->
        <div class="col-span-2 sm:col-span-1 bg-white p-3.5 sm:p-4 lg:p-3.5 xl:p-4 rounded-2xl sm:rounded-3xl border border-slate-200/90 shadow-2xs flex flex-col justify-between hover:shadow-md transition-all min-w-0">
            <div class="flex items-center justify-between text-slate-600 gap-1.5 min-w-0">
                <span class="text-[10px] sm:text-[11px] font-black uppercase tracking-tight sm:tracking-normal text-slate-800 whitespace-nowrap">Active Effort</span>
                <span class="w-7 h-7 rounded-lg sm:rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center text-xs sm:text-sm font-bold shrink-0">⚡</span>
            </div>
            <div class="mt-2.5 sm:mt-3 min-w-0">
                <p class="text-xl sm:text-2xl lg:text-3xl font-black font-mono text-slate-900 tabular-nums whitespace-nowrap">
                    {{ $totalActiveTasks }} <span class="text-xs sm:text-sm font-bold text-slate-500">Tasks</span>
                </p>
                <span class="block text-[10px] sm:text-[11px] text-slate-500 font-semibold mt-0.5 truncate" title="{{ round($totalEstimatedHours, 1) }} estimated hours total">{{ round($totalEstimatedHours, 1) }}h estimated</span>
            </div>
        </div>
    </div>

    <!-- Threshold Legend Banner (Responsive Flex Wrap) -->
    <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-2.5 sm:gap-3 text-xs w-full max-w-full overflow-hidden">
        <div class="font-bold text-slate-700 flex items-center gap-2 shrink-0">
            <x-icon name="gauge" class="w-4 h-4 text-slate-400 shrink-0" />
            <span class="whitespace-nowrap font-black">Capacity Threshold Standards:</span>
        </div>
        <div class="flex flex-wrap items-center gap-2 sm:gap-2.5 max-w-full text-xs">
            <span class="inline-flex items-center gap-1.5 font-medium text-slate-700 bg-emerald-50/70 px-2.5 py-1 rounded-lg border border-emerald-200/80">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 shrink-0"></span>
                <span><strong>Optimal:</strong> &le; 25 hrs / &le; 5 tasks</span>
            </span>
            <span class="inline-flex items-center gap-1.5 font-medium text-slate-700 bg-amber-50/70 px-2.5 py-1 rounded-lg border border-amber-200/80">
                <span class="w-2.5 h-2.5 rounded-full bg-amber-500 shrink-0"></span>
                <span><strong>High:</strong> &gt; 25 hrs / &gt; 5 tasks</span>
            </span>
            <span class="inline-flex items-center gap-1.5 font-medium text-slate-700 bg-red-50/70 px-2.5 py-1 rounded-lg border border-red-200/80">
                <span class="w-2.5 h-2.5 rounded-full bg-red-500 shrink-0"></span>
                <span><strong>Overloaded:</strong> &gt; 40 hrs / &gt; 8 tasks / multiple overdue</span>
            </span>
        </div>
    </div>

    <!-- Interactive Workload Visual Charts (Responsive Grid: Stacks vertically on Mobile/Tablet) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-3.5 sm:gap-5 w-full max-w-full">
        <!-- Chart 1: Capacity Levels Doughnut -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl sm:rounded-3xl border border-slate-200/80 shadow-xs space-y-3 w-full min-w-0 max-w-full overflow-hidden flex flex-col justify-between">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                <div class="flex items-center gap-2 min-w-0">
                    <x-icon name="pie-chart" class="w-4 h-4 text-[#E4262A] shrink-0" />
                    <h3 class="text-xs sm:text-sm font-extrabold text-slate-900 truncate">Capacity Distribution</h3>
                </div>
                <span class="text-[10px] font-mono text-slate-400 font-bold shrink-0">{{ $totalMembers }} Team</span>
            </div>
            <div class="h-52 sm:h-56 relative w-full min-w-0 max-w-full overflow-hidden">
                <canvas id="workloadCapacityChart"></canvas>
            </div>
        </div>

        <!-- Chart 2: Top Allocated Members Effort (Hours & Active Tasks) -->
        <div class="lg:col-span-2 bg-white p-4 sm:p-5 rounded-2xl sm:rounded-3xl border border-slate-200/80 shadow-xs space-y-3 w-full min-w-0 max-w-full overflow-hidden flex flex-col justify-between">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                <div class="flex items-center gap-2 min-w-0">
                    <x-icon name="bar-chart-3" class="w-4 h-4 text-[#E4262A] shrink-0" />
                    <h3 class="text-xs sm:text-sm font-extrabold text-slate-900 truncate">Top Effort Allocations (Hours vs Tasks)</h3>
                </div>
                <div class="flex items-center gap-2 text-[10px] font-mono shrink-0">
                    <span class="inline-flex items-center gap-1 text-slate-600"><span class="w-2 h-2 rounded-full bg-[#E4262A]"></span> Est. Hours</span>
                    <span class="inline-flex items-center gap-1 text-slate-600"><span class="w-2 h-2 rounded-full bg-slate-800"></span> Active Tasks</span>
                </div>
            </div>
            <div class="h-52 sm:h-56 relative w-full min-w-0 max-w-full overflow-hidden">
                <canvas id="workloadEffortChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Filter & Search Toolbar (Responsive Grid + View Switcher) -->
    <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-slate-200/80 shadow-xs space-y-3">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <!-- Filter Form -->
            <form method="GET" action="{{ route('tasktracker.workload') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3 flex-1 min-w-0">
                <!-- Search input -->
                <div class="relative min-w-0">
                    <x-icon name="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 shrink-0" />
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name, ID, position..." 
                           class="w-full pl-9 pr-3 py-2.5 sm:py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#E4262A] focus:border-transparent outline-none min-h-[42px] sm:min-h-0">
                </div>

                <!-- Project Filter Select -->
                <div class="min-w-0">
                    <select name="project_id" onchange="this.form.submit()" class="w-full px-3 py-2.5 sm:py-2 rounded-xl border border-slate-200 text-xs bg-white text-slate-700 focus:ring-2 focus:ring-[#E4262A] outline-none min-h-[42px] sm:min-h-0 truncate">
                        <option value="">All Authorized Projects</option>
                        @foreach($projects as $p)
                            <option value="{{ $p->id }}" {{ request('project_id') == $p->id ? 'selected' : '' }}>
                                {{ $p->code }} - {{ $p->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Workload Level Filter -->
                <div class="min-w-0">
                    <select name="level" onchange="this.form.submit()" class="w-full px-3 py-2.5 sm:py-2 rounded-xl border border-slate-200 text-xs bg-white text-slate-700 focus:ring-2 focus:ring-[#E4262A] outline-none min-h-[42px] sm:min-h-0">
                        <option value="">All Capacity Levels</option>
                        <option value="optimal" {{ request('level') === 'optimal' ? 'selected' : '' }}>🟢 Optimal Capacity</option>
                        <option value="high" {{ request('level') === 'high' ? 'selected' : '' }}>🟡 High Load</option>
                        <option value="overloaded" {{ request('level') === 'overloaded' ? 'selected' : '' }}>🔴 Overloaded</option>
                    </select>
                </div>

                <!-- Sort & Reset -->
                <div class="flex items-center gap-2 min-w-0">
                    <select name="sort" onchange="this.form.submit()" class="flex-1 px-3 py-2.5 sm:py-2 rounded-xl border border-slate-200 text-xs bg-white text-slate-700 focus:ring-2 focus:ring-[#E4262A] outline-none min-h-[42px] sm:min-h-0 truncate">
                        <option value="workload" {{ request('sort', 'workload') === 'workload' ? 'selected' : '' }}>Sort: Workload Risk</option>
                        <option value="hours" {{ request('sort') === 'hours' ? 'selected' : '' }}>Sort: Most Est. Hours</option>
                        <option value="tasks" {{ request('sort') === 'tasks' ? 'selected' : '' }}>Sort: Most Active Tasks</option>
                        <option value="overdue" {{ request('sort') === 'overdue' ? 'selected' : '' }}>Sort: Most Overdue</option>
                        <option value="name" {{ request('sort') === 'name' ? 'selected' : '' }}>Sort: Alphabetical</option>
                    </select>

                    @if(request()->hasAny(['search', 'project_id', 'level', 'sort']))
                        <a href="{{ route('tasktracker.workload') }}" 
                           class="p-2.5 sm:p-2 text-slate-400 hover:text-red-500 rounded-xl hover:bg-red-50 min-h-[42px] min-w-[42px] sm:min-h-0 sm:min-w-0 flex items-center justify-center transition-colors shrink-0" 
                           title="Reset Filters">
                            <x-icon name="x" class="w-4 h-4" />
                        </a>
                    @endif
                </div>
            </form>

            <!-- View Switcher Toggle: Cards vs Table -->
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
    </div>

    <!-- VIEW 1: RESPONSIVE CARDS GRID -->
    <div x-show="viewMode === 'cards'" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5 sm:gap-5 w-full max-w-full">
        @forelse($workloads as $w)
            @php
                $emp = $w['employee'];
                $level = $w['workload_level'];
                $badgeClass = match($level) {
                    'overloaded' => 'bg-red-100 text-red-700 border-red-200',
                    'high' => 'bg-amber-100 text-amber-700 border-amber-200',
                    default => 'bg-emerald-100 text-emerald-700 border-emerald-200'
                };
            @endphp
            <div class="bg-white rounded-2xl sm:rounded-3xl border {{ $level === 'overloaded' ? 'border-red-200 ring-1 ring-red-100 bg-red-50/10' : 'border-slate-200/80' }} p-3.5 sm:p-5 shadow-xs hover:shadow-md transition-all flex flex-col justify-between w-full max-w-full overflow-hidden min-w-0">
                <div class="min-w-0">
                    <!-- Employee Profile Header -->
                    <div class="flex items-start justify-between gap-2 sm:gap-3 mb-3 sm:mb-4 min-w-0">
                        <div class="flex items-center gap-2.5 sm:gap-3 min-w-0 flex-1">
                            <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-2xl bg-slate-100 border border-slate-200 flex items-center justify-center font-bold text-slate-800 text-sm shrink-0">
                                {{ substr($emp->full_name, 0, 1) }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <h3 class="text-xs sm:text-sm font-extrabold text-slate-900 truncate" title="{{ $emp->full_name }}">{{ $emp->full_name }}</h3>
                                <p class="text-[10.5px] sm:text-[11px] text-slate-500 truncate" title="{{ $emp->job_position }}">{{ $emp->job_position }}</p>
                                <span class="text-[10px] font-mono text-slate-400 font-bold block truncate">{{ $emp->employee_id }}</span>
                            </div>
                        </div>

                        <!-- Capacity Status Badge -->
                        <span class="px-2 sm:px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider border shrink-0 {{ $badgeClass }}">
                            {{ $level }}
                        </span>
                    </div>

                    <!-- Workload Metrics Grid -->
                    <div class="grid grid-cols-3 gap-1.5 sm:gap-2 p-2.5 sm:p-3 rounded-xl bg-slate-50 border border-slate-100 text-center mb-3 sm:mb-4 w-full max-w-full">
                        <div class="min-w-0">
                            <span class="text-[8.5px] sm:text-[9px] uppercase font-extrabold tracking-wide sm:tracking-wider text-slate-400 block truncate" title="Active Tasks">Active Tasks</span>
                            <span class="font-mono font-black text-xs sm:text-sm text-slate-900 block truncate">{{ $w['active_tasks_count'] }}</span>
                        </div>
                        <div class="min-w-0">
                            <span class="text-[8.5px] sm:text-[9px] uppercase font-extrabold tracking-wide sm:tracking-wider text-slate-400 block truncate" title="Est. Hours">Est. Hours</span>
                            <span class="font-mono font-black text-xs sm:text-sm text-slate-900 block truncate">{{ $w['estimated_hours'] }}h</span>
                        </div>
                        <div class="min-w-0">
                            <span class="text-[8.5px] sm:text-[9px] uppercase font-extrabold tracking-wide sm:tracking-wider text-slate-400 block truncate" title="Projects">Projects</span>
                            <span class="font-mono font-black text-xs sm:text-sm text-slate-900 block truncate">{{ $w['assigned_projects_count'] }}</span>
                        </div>
                    </div>

                    <!-- Warning Flags (Overdue & Blocked) -->
                    <div class="space-y-1.5 mb-3.5 sm:mb-4 text-xs font-mono">
                        <div class="flex items-center justify-between text-slate-600">
                            <span>In Progress:</span>
                            <span class="font-bold text-blue-600">{{ $w['in_progress_count'] }}</span>
                        </div>
                        <div class="flex items-center justify-between text-slate-600">
                            <span>Blocked:</span>
                            <span class="font-bold {{ $w['blocked_count'] > 0 ? 'text-red-600' : 'text-slate-400' }}">{{ $w['blocked_count'] }}</span>
                        </div>
                        <div class="flex items-center justify-between text-slate-600">
                            <span>Overdue:</span>
                            <span class="font-bold {{ $w['overdue_count'] > 0 ? 'text-red-600 animate-pulse' : 'text-slate-400' }}">{{ $w['overdue_count'] }}</span>
                        </div>
                        <div class="flex items-center justify-between text-slate-600">
                            <span>Completed:</span>
                            <span class="font-bold text-emerald-600">{{ $w['completed_count'] }}</span>
                        </div>
                    </div>
                </div>

                <!-- Footer: Expand Active Tasks Toggle -->
                <div class="pt-3 border-t border-slate-100 min-w-0">
                    <button type="button" @click="expandedEmployeeId = (expandedEmployeeId === {{ $emp->id }} ? null : {{ $emp->id }})" 
                            class="w-full py-2 rounded-xl text-xs font-bold text-slate-600 hover:text-[#E4262A] hover:bg-red-50/50 flex items-center justify-center gap-1.5 transition-colors cursor-pointer min-h-[38px] bg-slate-50/80 border border-slate-100">
                        <span class="truncate" x-text="expandedEmployeeId === {{ $emp->id }} ? 'Hide Tasks' : 'View Assigned Tasks ({{ $w['active_tasks_count'] }})'"></span>
                        <x-icon name="chevron-down" class="w-3.5 h-3.5 shrink-0 transition-transform duration-200" ::class="{ '-rotate-180': expandedEmployeeId === {{ $emp->id }} }" />
                    </button>

                    <!-- Expanded Task List Drawer -->
                    <div x-show="expandedEmployeeId === {{ $emp->id }}" x-cloak class="mt-3 pt-3 border-t border-slate-100 space-y-2 min-w-0">
                        @forelse($w['active_tasks'] as $at)
                            <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100 text-xs min-w-0 space-y-1">
                                <div class="flex items-center justify-between gap-1">
                                    <span class="font-mono font-bold text-[10px] text-slate-700 truncate">[{{ $at->task_code }}]</span>
                                    <span class="text-[9px] font-extrabold px-1.5 py-0.2 rounded border shrink-0 {{ $at->priority_badge_color }}">{{ ucfirst($at->priority) }}</span>
                                </div>
                                <a href="{{ route('tasktracker.tasks.show', $at) }}" class="font-bold text-slate-900 hover:text-[#E4262A] line-clamp-1 block truncate">
                                    {{ $at->title }}
                                </a>
                                <div class="flex items-center justify-between text-[10px] text-slate-400 font-mono pt-0.5">
                                    <span class="shrink-0">{{ $at->estimated_hours }}h est</span>
                                    <span class="truncate text-right {{ $at->isOverdue() ? 'text-red-600 font-bold' : '' }}">Due: {{ $at->due_date ? $at->due_date->format('M d') : 'None' }}</span>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400 text-center py-2">No active tasks assigned.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white p-8 sm:p-12 text-center rounded-2xl sm:rounded-3xl border border-slate-200 text-slate-400 text-xs">
                <x-icon name="user-check" class="w-10 h-10 mx-auto mb-2 text-slate-300" />
                <p class="font-bold text-slate-700 text-sm">No employee workload records found.</p>
                <p class="mt-1">Try clearing your search or filter options above.</p>
            </div>
        @endforelse
    </div>

    <!-- VIEW 2: RESPONSIVE WORKLOAD TABLE VIEW (Contained Horizontal Scroll with Swipe Hint) -->
    <div x-show="viewMode === 'table'" class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
        <!-- Mobile Swipe Hint -->
        <div class="sm:hidden px-4 py-2 bg-slate-50/90 border-b border-slate-100 flex items-center justify-between text-[11px] text-slate-400 font-medium">
            <span>&larr; Swipe table horizontally &rarr;</span>
            <span class="font-mono text-[10px]">8 Columns</span>
        </div>

        <div class="overflow-x-auto overscroll-x-contain pb-2 scrollbar-thin">
            <table class="w-full text-left text-xs text-slate-700 min-w-[780px]">
                <thead class="bg-slate-50 border-b border-slate-200 text-[10px] uppercase font-extrabold tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3 whitespace-nowrap">Employee</th>
                        <th class="px-4 py-3 whitespace-nowrap">Position</th>
                        <th class="px-3 py-3 text-center whitespace-nowrap">Active Tasks</th>
                        <th class="px-3 py-3 text-center whitespace-nowrap">Est. Hours</th>
                        <th class="px-3 py-3 text-center whitespace-nowrap">In Progress</th>
                        <th class="px-3 py-3 text-center whitespace-nowrap">Blocked</th>
                        <th class="px-3 py-3 text-center whitespace-nowrap">Overdue</th>
                        <th class="px-4 py-3 text-center whitespace-nowrap">Capacity Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($workloads as $w)
                        @php
                            $emp = $w['employee'];
                            $level = $w['workload_level'];
                            $badgeClass = match($level) {
                                'overloaded' => 'bg-red-100 text-red-700 border-red-200',
                                'high' => 'bg-amber-100 text-amber-700 border-amber-200',
                                default => 'bg-emerald-100 text-emerald-700 border-emerald-200'
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors {{ $level === 'overloaded' ? 'bg-red-50/20' : '' }}">
                            <td class="px-4 py-3.5 font-bold text-slate-900 whitespace-nowrap align-middle">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-xl bg-slate-100 border border-slate-200 flex items-center justify-center font-bold text-slate-800 text-xs shrink-0">
                                        {{ substr($emp->full_name, 0, 1) }}
                                    </div>
                                    <div class="min-w-0">
                                        <span class="block truncate font-extrabold">{{ $emp->full_name }}</span>
                                        <span class="block text-[10px] font-mono text-slate-400 font-semibold">{{ $emp->employee_id }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-slate-600 whitespace-nowrap align-middle">
                                {{ $emp->job_position ?? '-' }}
                            </td>
                            <td class="px-3 py-3.5 text-center font-mono font-black text-slate-900 whitespace-nowrap align-middle">
                                {{ $w['active_tasks_count'] }}
                            </td>
                            <td class="px-3 py-3.5 text-center font-mono font-black text-slate-900 whitespace-nowrap align-middle">
                                {{ $w['estimated_hours'] }}h
                            </td>
                            <td class="px-3 py-3.5 text-center font-mono font-bold text-blue-600 whitespace-nowrap align-middle">
                                {{ $w['in_progress_count'] }}
                            </td>
                            <td class="px-3 py-3.5 text-center font-mono font-bold {{ $w['blocked_count'] > 0 ? 'text-red-600 font-black' : 'text-slate-400' }} whitespace-nowrap align-middle">
                                {{ $w['blocked_count'] }}
                            </td>
                            <td class="px-3 py-3.5 text-center font-mono font-bold {{ $w['overdue_count'] > 0 ? 'text-red-600 font-black animate-pulse' : 'text-slate-400' }} whitespace-nowrap align-middle">
                                {{ $w['overdue_count'] }}
                            </td>
                            <td class="px-4 py-3.5 text-center whitespace-nowrap align-middle">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider border {{ $badgeClass }}">
                                    {{ $level }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-8 text-slate-400 text-xs">
                                No workload data available matching the selected criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Chart.js Initialization Script -->
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof Chart === 'undefined') return;

        const chartData = @json($chartData);

        // 1. Capacity Distribution Doughnut Chart
        const capCtx = document.getElementById('workloadCapacityChart')?.getContext('2d');
        if (capCtx && chartData.capacity) {
            new Chart(capCtx, {
                type: 'doughnut',
                data: {
                    labels: chartData.capacity.labels,
                    datasets: [{
                        data: chartData.capacity.data,
                        backgroundColor: chartData.capacity.colors,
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

        // 2. Effort & Hours by Team Member Bar Chart
        const effCtx = document.getElementById('workloadEffortChart')?.getContext('2d');
        if (effCtx && chartData.effort) {
            new Chart(effCtx, {
                type: 'bar',
                data: {
                    labels: chartData.effort.labels,
                    datasets: [
                        {
                            label: 'Est. Hours',
                            data: chartData.effort.hours,
                            backgroundColor: '#E4262A',
                            borderRadius: 6,
                            barThickness: 12
                        },
                        {
                            label: 'Active Tasks',
                            data: chartData.effort.tasks,
                            backgroundColor: '#1E293B',
                            borderRadius: 6,
                            barThickness: 12
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { precision: 0, font: { size: 10 } },
                            grid: { color: '#F1F5F9' }
                        },
                        x: {
                            ticks: { 
                                font: { size: 9, weight: 'bold' },
                                maxRotation: 45,
                                minRotation: 0
                            },
                            grid: { display: false }
                        }
                    }
                }
            });
        }
    });
</script>
@endsection
