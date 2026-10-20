@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{ expandedEmployeeId: null }">
    <!-- Header -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">
                <span>Task Tracker & Projects</span>
                <span>&bull;</span>
                <span class="text-[#E4262A] font-extrabold">CAPACITY & WORKLOAD MANAGEMENT</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2.5">
                <x-icon name="user-check" class="w-6 h-6 text-[#E4262A]" />
                <span>Team Workload & Capacity</span>
            </h1>
            <p class="text-xs text-slate-500 mt-1">
                Monitor team effort distribution, detect overloading, track blocked tasks, and balance allocations.
            </p>
        </div>

        <!-- Filter by Project -->
        <form method="GET" action="{{ route('tasktracker.workload') }}" class="flex items-center gap-2">
            <select name="project_id" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white text-slate-800 font-semibold focus:ring-2 focus:ring-[#E4262A] outline-none">
                <option value="">All Authorized Projects</option>
                @foreach($projects as $p)
                    <option value="{{ $p->id }}" {{ $selectedProjectId == $p->id ? 'selected' : '' }}>
                        {{ $p->code }} - {{ $p->name }}
                    </option>
                @endforeach
            </select>
            @if($selectedProjectId)
                <a href="{{ route('tasktracker.workload') }}" class="p-2 text-slate-400 hover:text-red-500 rounded-lg hover:bg-red-50" title="Clear Filter">
                    <x-icon name="x" class="w-4 h-4" />
                </a>
            @endif
        </form>
    </div>

    <!-- Threshold Legend Banner -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs flex flex-wrap items-center justify-between gap-3 text-xs">
        <span class="font-bold text-slate-700 flex items-center gap-2">
            <x-icon name="gauge" class="w-4 h-4 text-slate-400" />
            <span>Capacity Threshold Standards:</span>
        </span>
        <div class="flex items-center gap-4">
            <span class="flex items-center gap-1.5 font-medium">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                <span>Optimal (&le; 25 hrs / &le; 5 tasks)</span>
            </span>
            <span class="flex items-center gap-1.5 font-medium">
                <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                <span>High (&gt; 25 hrs / &gt; 5 tasks)</span>
            </span>
            <span class="flex items-center gap-1.5 font-medium">
                <span class="w-2.5 h-2.5 rounded-full bg-red-500"></span>
                <span>Overloaded (&gt; 40 hrs / &gt; 8 tasks / multiple overdue)</span>
            </span>
        </div>
    </div>

    <!-- Team Workload Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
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
            <div class="bg-white rounded-2xl border {{ $level === 'overloaded' ? 'border-red-200 ring-1 ring-red-100 bg-red-50/10' : 'border-slate-200/80' }} p-5 shadow-xs hover:shadow-md transition-all flex flex-col justify-between">
                <div>
                    <!-- Employee Profile Header -->
                    <div class="flex items-start justify-between gap-3 mb-4">
                        <div class="flex items-center gap-3">
                            <div class="w-11 h-11 rounded-2xl bg-slate-100 border border-slate-200 flex items-center justify-center font-bold text-slate-800 text-sm shrink-0">
                                {{ substr($emp->full_name, 0, 1) }}
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-sm font-extrabold text-slate-900 truncate">{{ $emp->full_name }}</h3>
                                <p class="text-[11px] text-slate-500 truncate">{{ $emp->job_position }}</p>
                                <span class="text-[10px] font-mono text-slate-400 font-bold">{{ $emp->employee_id }}</span>
                            </div>
                        </div>

                        <!-- Capacity Status Badge -->
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider border {{ $badgeClass }}">
                            {{ $level }}
                        </span>
                    </div>

                    <!-- Workload Metrics Grid -->
                    <div class="grid grid-cols-3 gap-2 p-3 rounded-xl bg-slate-50 border border-slate-100 text-center mb-4">
                        <div>
                            <span class="text-[9px] uppercase font-extrabold tracking-wider text-slate-400 block">Active Tasks</span>
                            <span class="font-mono font-black text-sm text-slate-900">{{ $w['active_tasks_count'] }}</span>
                        </div>
                        <div>
                            <span class="text-[9px] uppercase font-extrabold tracking-wider text-slate-400 block">Est. Hours</span>
                            <span class="font-mono font-black text-sm text-slate-900">{{ $w['estimated_hours'] }}h</span>
                        </div>
                        <div>
                            <span class="text-[9px] uppercase font-extrabold tracking-wider text-slate-400 block">Projects</span>
                            <span class="font-mono font-black text-sm text-slate-900">{{ $w['assigned_projects_count'] }}</span>
                        </div>
                    </div>

                    <!-- Warning Flags (Overdue & Blocked) -->
                    <div class="space-y-1.5 mb-4 text-xs font-mono">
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
                <div class="pt-3 border-t border-slate-100">
                    <button type="button" @click="expandedEmployeeId = (expandedEmployeeId === {{ $emp->id }} ? null : {{ $emp->id }})" 
                            class="w-full py-1.5 rounded-lg text-xs font-bold text-slate-600 hover:text-[#E4262A] hover:bg-red-50/50 flex items-center justify-center gap-1 transition-colors cursor-pointer">
                        <span x-text="expandedEmployeeId === {{ $emp->id }} ? 'Hide Tasks' : 'View Assigned Tasks ({{ $w['active_tasks_count'] }})'"></span>
                        <x-icon name="chevron-down" class="w-3.5 h-3.5 transition-transform" />
                    </button>

                    <!-- Expanded Task List Drawer -->
                    <div x-show="expandedEmployeeId === {{ $emp->id }}" x-cloak class="mt-3 pt-3 border-t border-slate-100 space-y-2">
                        @forelse($w['active_tasks'] as $at)
                            <div class="p-2 rounded-lg bg-slate-50 border border-slate-100 text-xs">
                                <div class="flex items-center justify-between gap-1 mb-1">
                                    <span class="font-mono font-bold text-[10px] text-slate-700">[{{ $at->task_code }}]</span>
                                    <span class="text-[9px] font-extrabold px-1.5 py-0.2 rounded border {{ $at->priority_badge_color }}">{{ ucfirst($at->priority) }}</span>
                                </div>
                                <a href="{{ route('tasktracker.tasks.show', $at) }}" class="font-bold text-slate-900 hover:text-[#E4262A] line-clamp-1 block">
                                    {{ $at->title }}
                                </a>
                                <div class="flex items-center justify-between text-[10px] text-slate-400 mt-1 font-mono">
                                    <span>{{ $at->estimated_hours }}h est</span>
                                    <span class="{{ $at->isOverdue() ? 'text-red-600 font-bold' : '' }}">Due: {{ $at->due_date ? $at->due_date->format('M d') : 'None' }}</span>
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
