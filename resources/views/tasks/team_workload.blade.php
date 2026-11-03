@extends('layouts.app')

@section('content')
<div class="space-y-4 sm:space-y-6 w-full max-w-full overflow-hidden" x-data="{ expandedEmployeeId: null }">
    <!-- Header -->
    <x-page-banner
        title="Team Workload & Capacity"
        subtitle="Monitor team effort distribution, detect overloading, track blocked tasks, and balance allocations."
        icon="users"
        badge="Task Tracker & Projects • CAPACITY & WORKLOAD MANAGEMENT"
    >
        <x-slot:actions>
            <form method="GET" action="{{ route('tasktracker.workload') }}" class="flex items-center gap-2 w-full sm:w-auto min-w-0 max-w-full">
                <select name="project_id" onchange="this.form.submit()" class="w-full sm:w-auto max-w-full px-3 py-2 rounded-xl border border-white/30 text-xs bg-white/20 text-white font-semibold backdrop-blur-md focus:bg-white focus:text-slate-900 outline-none cursor-pointer truncate">
                    <option value="" class="text-slate-900">All Authorized Projects</option>
                    @foreach($projects as $p)
                        <option value="{{ $p->id }}" class="text-slate-900" {{ $selectedProjectId == $p->id ? 'selected' : '' }}>
                            {{ $p->code }} - {{ $p->name }}
                        </option>
                    @endforeach
                </select>
                @if($selectedProjectId)
                    <a href="{{ route('tasktracker.workload') }}" class="p-2 text-white/80 hover:text-white rounded-lg hover:bg-white/10 shrink-0" title="Clear Filter">
                        <x-icon name="x" class="w-4 h-4" />
                    </a>
                @endif
            </form>
        </x-slot:actions>
    </x-page-banner>

    <!-- Threshold Legend Banner -->
    <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-2.5 sm:gap-3 text-xs w-full max-w-full overflow-hidden">
        <div class="font-bold text-slate-700 flex items-center gap-2 shrink-0">
            <x-icon name="gauge" class="w-4 h-4 text-slate-400 shrink-0" />
            <span class="whitespace-nowrap">Capacity Threshold Standards:</span>
        </div>
        <div class="flex items-center gap-2 sm:gap-3 overflow-x-auto no-scrollbar max-w-full py-0.5 text-xs" style="scrollbar-width: none; -ms-overflow-style: none;">
            <span class="shrink-0 whitespace-nowrap inline-flex items-center gap-1.5 font-medium text-slate-700 bg-slate-50 px-2.5 py-1 rounded-lg border border-slate-100" style="white-space: nowrap !important;">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 shrink-0"></span>
                <span>Optimal (&le;&nbsp;25&nbsp;hrs&nbsp;/&nbsp;&le;&nbsp;5&nbsp;tasks)</span>
            </span>
            <span class="shrink-0 whitespace-nowrap inline-flex items-center gap-1.5 font-medium text-slate-700 bg-slate-50 px-2.5 py-1 rounded-lg border border-slate-100" style="white-space: nowrap !important;">
                <span class="w-2.5 h-2.5 rounded-full bg-amber-500 shrink-0"></span>
                <span>High (&gt;&nbsp;25&nbsp;hrs&nbsp;/&nbsp;&gt;&nbsp;5&nbsp;tasks)</span>
            </span>
            <span class="shrink-0 whitespace-nowrap inline-flex items-center gap-1.5 font-medium text-slate-700 bg-slate-50 px-2.5 py-1 rounded-lg border border-slate-100" style="white-space: nowrap !important;">
                <span class="w-2.5 h-2.5 rounded-full bg-red-500 shrink-0"></span>
                <span>Overloaded (&gt;&nbsp;40&nbsp;hrs&nbsp;/&nbsp;&gt;&nbsp;8&nbsp;tasks&nbsp;/&nbsp;multiple&nbsp;overdue)</span>
            </span>
        </div>
    </div>

    <!-- Team Workload Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5 sm:gap-5 w-full max-w-full">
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
            <div class="bg-white rounded-2xl border {{ $level === 'overloaded' ? 'border-red-200 ring-1 ring-red-100 bg-red-50/10' : 'border-slate-200/80' }} p-3.5 sm:p-5 shadow-xs hover:shadow-md transition-all flex flex-col justify-between w-full max-w-full overflow-hidden">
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
                            class="w-full py-1.5 rounded-lg text-xs font-bold text-slate-600 hover:text-[#E4262A] hover:bg-red-50/50 flex items-center justify-center gap-1 transition-colors cursor-pointer min-w-0">
                        <span class="truncate" x-text="expandedEmployeeId === {{ $emp->id }} ? 'Hide Tasks' : 'View Assigned Tasks ({{ $w['active_tasks_count'] }})'"></span>
                        <x-icon name="chevron-down" class="w-3.5 h-3.5 shrink-0 transition-transform" />
                    </button>

                    <!-- Expanded Task List Drawer -->
                    <div x-show="expandedEmployeeId === {{ $emp->id }}" x-cloak class="mt-3 pt-3 border-t border-slate-100 space-y-2 min-w-0">
                        @forelse($w['active_tasks'] as $at)
                            <div class="p-2 rounded-lg bg-slate-50 border border-slate-100 text-xs min-w-0">
                                <div class="flex items-center justify-between gap-1 mb-1">
                                    <span class="font-mono font-bold text-[10px] text-slate-700 truncate">[{{ $at->task_code }}]</span>
                                    <span class="text-[9px] font-extrabold px-1.5 py-0.2 rounded border shrink-0 {{ $at->priority_badge_color }}">{{ ucfirst($at->priority) }}</span>
                                </div>
                                <a href="{{ route('tasktracker.tasks.show', $at) }}" class="font-bold text-slate-900 hover:text-[#E4262A] line-clamp-1 block truncate">
                                    {{ $at->title }}
                                </a>
                                <div class="flex items-center justify-between text-[10px] text-slate-400 mt-1 font-mono">
                                    <span class="shrink-0">{{ $at->estimated_hours }}h est</span>
                                    <span class="truncate text-right {{ $at->isOverdue() ? 'text-red-600 font-bold' : '' }}">Due: {{ $at->due_date ? $at->due_date->format('M d') : 'None' }}</span>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400 text-center py-1">No active tasks assigned.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white p-12 text-center rounded-2xl border border-slate-200 text-slate-400 text-xs">
                <x-icon name="user-check" class="w-10 h-10 mx-auto mb-2 text-slate-300" />
                <p class="font-bold text-slate-700 text-sm">No employee workload records found.</p>
            </div>
        @endforelse
    </div>
</div>
@endsection
