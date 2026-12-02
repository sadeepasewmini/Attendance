@extends('layouts.app')

@section('content')
<div class="space-y-4 sm:space-y-6 w-full max-w-full overflow-hidden min-w-0">
    <!-- Top Standardized Page Banner -->
    <x-page-banner
        title="Project Management Dashboard"
        subtitle="Monitor team tasks, track project deadlines, identify blockers, and manage capacity efficiently."
        icon="kanban"
        badge="Task Tracker & Projects • {{ strtoupper(auth()->user()->role) }} CONSOLE"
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

                @if(auth()->user()->isAdmin())
                    <a href="{{ route('tasktracker.projects.create') }}" 
                       class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white hover:bg-slate-50 text-[#E4262A] text-xs font-black shadow-md shadow-black/10 transition-all duration-200 hover:scale-105 active:scale-95 border border-white/80 cursor-pointer min-h-[42px] sm:min-h-0 text-center shrink-0">
                        <x-icon name="folder-plus" class="w-3.5 h-3.5 text-[#E4262A] shrink-0" />
                        <span class="whitespace-nowrap">New Project</span>
                    </a>
                @endif
            </div>
        </x-slot:actions>
    </x-page-banner>

    <!-- 8 Summary Cards Grid (2 cols mobile, 4 tablet/laptop, 8 ultra-wide) -->
    <div class="grid grid-cols-2 md:grid-cols-4 2xl:grid-cols-8 gap-2.5 sm:gap-3.5 lg:gap-3 xl:gap-4 w-full max-w-full">
        <!-- 1. Active Projects -->
        <a href="{{ auth()->user()->isAdmin() ? route('tasktracker.projects.index') : route('tasktracker.my-projects') }}" 
           class="group p-3 sm:p-4 lg:p-3.5 xl:p-4 bg-white rounded-2xl border border-slate-200/80 hover:border-slate-300 shadow-2xs hover:shadow-md transition-all min-w-0 w-full max-w-full overflow-hidden flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-1 mb-2 sm:mb-2.5 min-w-0">
                    <span class="text-[10px] sm:text-[11px] font-black uppercase tracking-tight sm:tracking-normal text-slate-500 group-hover:text-slate-900 transition-colors truncate">
                        {{ auth()->user()->isAdmin() ? 'Active Projects' : 'My Active Projects' }}
                    </span>
                    <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg sm:rounded-xl bg-purple-50 group-hover:bg-purple-100 text-purple-600 flex items-center justify-center transition-colors shrink-0">
                        <x-icon name="folder-kanban" class="w-3.5 h-3.5 sm:w-4 sm:h-4" />
                    </div>
                </div>
                <div class="flex flex-wrap items-baseline justify-between gap-1">
                    <span class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight font-mono tabular-nums whitespace-nowrap">{{ $metrics['active_projects'] }}</span>
                    <span class="text-[10px] sm:text-[11px] text-slate-400 font-medium truncate">of {{ $metrics['total_projects'] }}</span>
                </div>
            </div>
            <p class="text-[10px] sm:text-[11px] text-slate-400 mt-2 flex items-center gap-1 group-hover:text-[#E4262A] transition-colors truncate">
                <span>View all projects</span>
                <x-icon name="arrow-right" class="w-3 h-3 group-hover:translate-x-0.5 transition-transform shrink-0" />
            </p>
        </a>

        <!-- 2. Assigned Tasks -->
        <a href="{{ auth()->user()->isEmployee() && !auth()->user()->isAdmin() ? route('tasktracker.my-tasks') : route('tasktracker.tasks.index') }}" 
           class="group p-3 sm:p-4 lg:p-3.5 xl:p-4 bg-white rounded-2xl border border-slate-200/80 hover:border-slate-300 shadow-2xs hover:shadow-md transition-all min-w-0 w-full max-w-full overflow-hidden flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-1 mb-2 sm:mb-2.5 min-w-0">
                    <span class="text-[10px] sm:text-[11px] font-black uppercase tracking-tight sm:tracking-normal text-slate-500 group-hover:text-slate-900 transition-colors truncate">
                        {{ auth()->user()->isEmployee() && !auth()->user()->isAdmin() ? 'My Assigned Tasks' : 'Total Tasks' }}
                    </span>
                    <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg sm:rounded-xl bg-blue-50 group-hover:bg-blue-100 text-blue-600 flex items-center justify-center transition-colors shrink-0">
                        <x-icon name="check-square" class="w-3.5 h-3.5 sm:w-4 sm:h-4" />
                    </div>
                </div>
                <div class="flex flex-wrap items-baseline justify-between gap-1">
                    <span class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight font-mono tabular-nums whitespace-nowrap">{{ $metrics['total_tasks'] }}</span>
                    <span class="text-[10px] sm:text-[11px] text-blue-600 font-bold bg-blue-50 px-2 py-0.5 rounded-full shrink-0 whitespace-nowrap">All Tracked</span>
                </div>
            </div>
            <p class="text-[10px] sm:text-[11px] text-slate-400 mt-2 flex items-center gap-1 group-hover:text-[#E4262A] transition-colors truncate">
                <span>View task list</span>
                <x-icon name="arrow-right" class="w-3 h-3 group-hover:translate-x-0.5 transition-transform shrink-0" />
            </p>
        </a>

        <!-- 3. Tasks In Progress -->
        <a href="{{ route('tasktracker.tasks.index', ['filter' => 'in_progress']) }}" 
           class="group p-3 sm:p-4 lg:p-3.5 xl:p-4 bg-white rounded-2xl border border-slate-200/80 hover:border-slate-300 shadow-2xs hover:shadow-md transition-all min-w-0 w-full max-w-full overflow-hidden flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-1 mb-2 sm:mb-2.5 min-w-0">
                    <span class="text-[10px] sm:text-[11px] font-black uppercase tracking-tight sm:tracking-normal text-slate-500 group-hover:text-slate-900 transition-colors truncate">In Progress</span>
                    <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg sm:rounded-xl bg-indigo-50 group-hover:bg-indigo-100 text-indigo-600 flex items-center justify-center transition-colors shrink-0">
                        <x-icon name="refresh-cw" class="w-3.5 h-3.5 sm:w-4 sm:h-4" />
                    </div>
                </div>
                <div class="flex flex-wrap items-baseline justify-between gap-1">
                    <span class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight font-mono tabular-nums whitespace-nowrap">{{ $metrics['in_progress_tasks'] }}</span>
                    <span class="text-[10px] sm:text-[11px] text-indigo-600 font-bold bg-indigo-50 px-2 py-0.5 rounded-full shrink-0 whitespace-nowrap">Active</span>
                </div>
            </div>
            <p class="text-[10px] sm:text-[11px] text-slate-400 mt-2 flex items-center gap-1 group-hover:text-[#E4262A] transition-colors truncate">
                <span>Filter active</span>
                <x-icon name="arrow-right" class="w-3 h-3 group-hover:translate-x-0.5 transition-transform shrink-0" />
            </p>
        </a>

        <!-- 4. Tasks Due Today -->
        <a href="{{ route('tasktracker.tasks.index', ['filter' => 'due_today']) }}" 
           class="group p-3 sm:p-4 lg:p-3.5 xl:p-4 bg-white rounded-2xl border border-slate-200/80 hover:border-slate-300 shadow-2xs hover:shadow-md transition-all min-w-0 w-full max-w-full overflow-hidden flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-1 mb-2 sm:mb-2.5 min-w-0">
                    <span class="text-[10px] sm:text-[11px] font-black uppercase tracking-tight sm:tracking-normal text-slate-500 group-hover:text-slate-900 transition-colors truncate">Due Today</span>
                    <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg sm:rounded-xl bg-amber-50 group-hover:bg-amber-100 text-amber-600 flex items-center justify-center transition-colors shrink-0">
                        <x-icon name="calendar" class="w-3.5 h-3.5 sm:w-4 sm:h-4" />
                    </div>
                </div>
                <div class="flex flex-wrap items-baseline justify-between gap-1">
                    <span class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight font-mono tabular-nums whitespace-nowrap">{{ $metrics['due_today_tasks'] }}</span>
                    <span class="text-[10px] sm:text-[11px] {{ $metrics['due_today_tasks'] > 0 ? 'text-amber-700 bg-amber-50 font-bold' : 'text-slate-400' }} px-2 py-0.5 rounded-full shrink-0 whitespace-nowrap">
                        {{ $metrics['due_today_tasks'] > 0 ? 'Action' : 'None' }}
                    </span>
                </div>
            </div>
            <p class="text-[10px] sm:text-[11px] text-slate-400 mt-2 flex items-center gap-1 group-hover:text-[#E4262A] transition-colors truncate">
                <span>View today's</span>
                <x-icon name="arrow-right" class="w-3 h-3 group-hover:translate-x-0.5 transition-transform shrink-0" />
            </p>
        </a>

        <!-- 5. Overdue Tasks -->
        <a href="{{ route('tasktracker.tasks.index', ['filter' => 'overdue']) }}" 
           class="group p-3 sm:p-4 lg:p-3.5 xl:p-4 bg-white rounded-2xl border {{ $metrics['overdue_tasks'] > 0 ? 'border-red-200 bg-red-50/20' : 'border-slate-200/80' }} hover:border-red-300 shadow-2xs hover:shadow-md transition-all min-w-0 w-full max-w-full overflow-hidden flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-1 mb-2 sm:mb-2.5 min-w-0">
                    <span class="text-[10px] sm:text-[11px] font-black uppercase tracking-tight sm:tracking-normal {{ $metrics['overdue_tasks'] > 0 ? 'text-red-600' : 'text-slate-500' }} truncate">Overdue</span>
                    <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg sm:rounded-xl {{ $metrics['overdue_tasks'] > 0 ? 'bg-red-100 text-red-600' : 'bg-slate-100 text-slate-500' }} flex items-center justify-center transition-colors shrink-0">
                        <x-icon name="alert-circle" class="w-3.5 h-3.5 sm:w-4 sm:h-4" />
                    </div>
                </div>
                <div class="flex flex-wrap items-baseline justify-between gap-1">
                    <span class="text-xl sm:text-2xl font-black {{ $metrics['overdue_tasks'] > 0 ? 'text-red-600' : 'text-slate-900' }} tracking-tight font-mono tabular-nums whitespace-nowrap">{{ $metrics['overdue_tasks'] }}</span>
                    @if($metrics['overdue_tasks'] > 0)
                        <span class="text-[10px] sm:text-[11px] text-red-700 bg-red-100 font-extrabold px-2 py-0.5 rounded-full animate-pulse shrink-0 whitespace-nowrap">Critical</span>
                    @else
                        <span class="text-[10px] sm:text-[11px] text-emerald-700 bg-emerald-50 font-bold px-2 py-0.5 rounded-full shrink-0 whitespace-nowrap">On Track</span>
                    @endif
                </div>
            </div>
            <p class="text-[10px] sm:text-[11px] text-slate-400 mt-2 flex items-center gap-1 group-hover:text-[#E4262A] transition-colors truncate">
                <span>Review overdue</span>
                <x-icon name="arrow-right" class="w-3 h-3 group-hover:translate-x-0.5 transition-transform shrink-0" />
            </p>
        </a>

        <!-- 6. Completed Tasks -->
        <a href="{{ route('tasktracker.tasks.index', ['filter' => 'completed']) }}" 
           class="group p-3 sm:p-4 lg:p-3.5 xl:p-4 bg-white rounded-2xl border border-slate-200/80 hover:border-slate-300 shadow-2xs hover:shadow-md transition-all min-w-0 w-full max-w-full overflow-hidden flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-1 mb-2 sm:mb-2.5 min-w-0">
                    <span class="text-[10px] sm:text-[11px] font-black uppercase tracking-tight sm:tracking-normal text-slate-500 group-hover:text-slate-900 transition-colors truncate">Completed</span>
                    <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg sm:rounded-xl bg-emerald-50 group-hover:bg-emerald-100 text-emerald-600 flex items-center justify-center transition-colors shrink-0">
                        <x-icon name="check-circle" class="w-3.5 h-3.5 sm:w-4 sm:h-4" />
                    </div>
                </div>
                <div class="flex flex-wrap items-baseline justify-between gap-1">
                    <span class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight font-mono tabular-nums whitespace-nowrap">{{ $metrics['completed_tasks'] }}</span>
                    <span class="text-[10px] sm:text-[11px] text-emerald-700 bg-emerald-50 font-bold px-2 py-0.5 rounded-full shrink-0 whitespace-nowrap">Done</span>
                </div>
            </div>
            <p class="text-[10px] sm:text-[11px] text-slate-400 mt-2 flex items-center gap-1 group-hover:text-[#E4262A] transition-colors truncate">
                <span>View completed</span>
                <x-icon name="arrow-right" class="w-3 h-3 group-hover:translate-x-0.5 transition-transform shrink-0" />
            </p>
        </a>

        <!-- 7. Waiting for Review -->
        <a href="{{ route('tasktracker.tasks.index', ['filter' => 'in_review']) }}" 
           class="group p-3 sm:p-4 lg:p-3.5 xl:p-4 bg-white rounded-2xl border border-slate-200/80 hover:border-slate-300 shadow-2xs hover:shadow-md transition-all min-w-0 w-full max-w-full overflow-hidden flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-1 mb-2 sm:mb-2.5 min-w-0">
                    <span class="text-[10px] sm:text-[11px] font-black uppercase tracking-tight sm:tracking-normal text-slate-500 group-hover:text-slate-900 transition-colors truncate">In Review</span>
                    <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg sm:rounded-xl bg-orange-50 group-hover:bg-orange-100 text-orange-600 flex items-center justify-center transition-colors shrink-0">
                        <x-icon name="eye" class="w-3.5 h-3.5 sm:w-4 sm:h-4" />
                    </div>
                </div>
                <div class="flex flex-wrap items-baseline justify-between gap-1">
                    <span class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight font-mono tabular-nums whitespace-nowrap">{{ $metrics['in_review_tasks'] }}</span>
                    <span class="text-[10px] sm:text-[11px] text-orange-700 bg-orange-50 font-bold px-2 py-0.5 rounded-full shrink-0 whitespace-nowrap">QA Review</span>
                </div>
            </div>
            <p class="text-[10px] sm:text-[11px] text-slate-400 mt-2 flex items-center gap-1 group-hover:text-[#E4262A] transition-colors truncate">
                <span>Check review</span>
                <x-icon name="arrow-right" class="w-3 h-3 group-hover:translate-x-0.5 transition-transform shrink-0" />
            </p>
        </a>

        <!-- 8. Overall Completion Rate -->
        <div class="p-3 sm:p-4 lg:p-3.5 xl:p-4 bg-gradient-to-br from-slate-900 to-slate-800 text-white rounded-2xl shadow-sm border border-slate-700 flex flex-col justify-between min-w-0 w-full max-w-full overflow-hidden">
            <div class="flex items-center justify-between gap-1 mb-2 min-w-0">
                <span class="text-[10px] sm:text-[11px] font-black uppercase tracking-tight sm:tracking-normal text-slate-300 truncate">Completion Rate</span>
                <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg sm:rounded-xl bg-white/10 text-emerald-400 flex items-center justify-center shrink-0">
                    <x-icon name="trending-up" class="w-3.5 h-3.5 sm:w-4 sm:h-4" />
                </div>
            </div>
            <div>
                <div class="flex flex-wrap items-baseline justify-between gap-1 mb-2">
                    <span class="text-xl sm:text-2xl font-black tracking-tight font-mono text-white tabular-nums">{{ $metrics['completion_rate'] }}%</span>
                    <span class="text-[10px] sm:text-[11px] text-emerald-400 font-bold font-mono truncate">{{ $metrics['completed_tasks'] }}/{{ $metrics['total_tasks'] }}</span>
                </div>
                <div class="w-full bg-slate-700 h-2 rounded-full overflow-hidden">
                    <div class="bg-gradient-to-r from-emerald-500 to-teal-400 h-full rounded-full transition-all duration-500" style="width: {{ $metrics['completion_rate'] }}%"></div>
                </div>
            </div>
            <p class="text-[10px] sm:text-[11px] text-slate-400 mt-2 flex items-center gap-1 truncate">
                <span class="text-emerald-400 font-semibold">{{ $metrics['completed_tasks'] }}</span>
                <span>delivered</span>
            </p>
        </div>
    </div>

    <!-- Active Blockers Alert Banner (if any) -->
    @if($metrics['blocked_tasks'] > 0)
        <div class="bg-red-50 border border-red-200 rounded-2xl p-3.5 sm:p-4 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 shadow-xs w-full max-w-full overflow-hidden">
            <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-red-100 text-red-600 flex items-center justify-center shrink-0">
                    <x-icon name="alert-triangle" class="w-4 h-4 sm:w-5 sm:h-5 animate-pulse" />
                </div>
                <div class="min-w-0">
                    <h3 class="text-xs sm:text-sm font-extrabold text-red-900 truncate">{{ $metrics['blocked_tasks'] }} Blocked {{ \Illuminate\Support\Str::plural('Task', $metrics['blocked_tasks']) }} Requiring Attention</h3>
                    <p class="text-[11px] sm:text-xs text-red-700 mt-0.5">Team members reported blockers preventing progress.</p>
                </div>
            </div>
            <a href="{{ route('tasktracker.tasks.index', ['filter' => 'blocked']) }}" 
               class="w-full sm:w-auto px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-xs font-bold rounded-xl transition-all shadow-xs shrink-0 cursor-pointer text-center min-h-[38px] flex items-center justify-center">
                View Blocked Tasks
            </a>
        </div>
    @endif

    <!-- Two-Column Layout: Charts & Urgent Tasks (Stacks vertically on Mobile/Tablet) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6 w-full max-w-full min-w-0">
        <!-- Left: Status & Priority Distribution (2 Cols on Desktop, Full Width on Mobile/Tablet) -->
        <div class="lg:col-span-2 space-y-4 sm:space-y-6 w-full max-w-full min-w-0">
            <!-- Project Progress Overview Card -->
            <div class="bg-white p-4 sm:p-6 rounded-2xl border border-slate-200/80 shadow-xs w-full max-w-full overflow-hidden">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4 min-w-0">
                    <div class="min-w-0">
                        <h2 class="text-sm sm:text-base font-extrabold text-slate-900 tracking-tight truncate">Active Projects Health &amp; Progress</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Weighted completion based on task effort &amp; delivery milestones.</p>
                    </div>
                    <a href="{{ auth()->user()->isAdmin() ? route('tasktracker.projects.index') : route('tasktracker.my-projects') }}" 
                       class="self-start sm:self-center text-xs font-bold text-[#E4262A] hover:underline flex items-center gap-1 shrink-0 min-h-[36px] sm:min-h-0">
                        <span>All Projects</span>
                        <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                    </a>
                </div>

                @if($recentProjects->isEmpty())
                    <div class="text-center py-8 text-slate-400 text-xs">
                        <x-icon name="folder-kanban" class="w-8 h-8 mx-auto mb-2 opacity-50" />
                        <p>No active projects at this moment.</p>
                    </div>
                @else
                    <div class="space-y-3 sm:space-y-4 w-full max-w-full">
                        @foreach($recentProjects as $project)
                            <div class="p-3.5 sm:p-4 rounded-xl border border-slate-100 hover:border-slate-200 bg-slate-50/50 hover:bg-slate-50 transition-all min-w-0 w-full max-w-full overflow-hidden">
                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-2 min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5 sm:gap-2 min-w-0">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-black font-mono bg-slate-200 text-slate-700 shrink-0">{{ $project->code }}</span>
                                        <a href="{{ route('tasktracker.projects.show', $project) }}" class="text-xs sm:text-sm font-bold text-slate-900 hover:text-[#E4262A] transition-colors truncate max-w-[200px] sm:max-w-xs" title="{{ $project->name }}">
                                            {{ $project->name }}
                                        </a>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border shrink-0 {{ $project->status_badge_color }}">
                                            {{ ucfirst(str_replace('_', ' ', $project->status)) }}
                                        </span>
                                    </div>
                                    <div class="flex items-center justify-between sm:justify-end gap-2.5 sm:gap-3 text-xs text-slate-500 shrink-0">
                                        <span class="font-mono text-[11px] whitespace-nowrap">Deadline: {{ $project->deadline ? $project->deadline->format('M d, Y') : 'None' }}</span>
                                        <span class="font-bold text-slate-900 font-mono whitespace-nowrap">{{ $project->progress_percent }}%</span>
                                    </div>
                                </div>

                                <div class="w-full bg-slate-200 h-2 rounded-full overflow-hidden">
                                    <div class="bg-[#E4262A] h-full rounded-full transition-all duration-300" style="width: {{ $project->progress_percent }}%"></div>
                                </div>

                                <div class="mt-2.5 flex flex-col xs:flex-row xs:items-center justify-between gap-2 text-[11px] text-slate-500 min-w-0">
                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 min-w-0">
                                        <div class="flex items-center gap-1.5 min-w-0">
                                            <span class="text-slate-400 shrink-0">Leader:</span>
                                            <span class="font-semibold text-slate-700 truncate" title="{{ $project->leader?->full_name ?? 'Unassigned' }}">{{ $project->leader?->full_name ?? 'Unassigned' }}</span>
                                        </div>
                                        <div class="flex items-center gap-1.5 min-w-0" title="{{ $project->members->pluck('full_name')->implode(', ') ?: 'No assigned members' }}">
                                            <span class="text-slate-400 shrink-0">Members ({{ $project->members->count() }}):</span>
                                            @if($project->members->isEmpty())
                                                <span class="text-slate-400 italic">None</span>
                                            @else
                                                <div class="flex items-center gap-1 flex-wrap min-w-0">
                                                    @foreach($project->members as $member)
                                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-semibold bg-slate-200/70 text-slate-700 truncate max-w-[110px]">
                                                            {{ $member->full_name }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2 sm:gap-3 font-mono shrink-0 text-[10px] sm:text-[11px]">
                                        <span>{{ $project->tasks->count() }} tasks</span>
                                        <span>&bull;</span>
                                        <span>{{ $project->estimated_total_hours }} hrs est</span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Charts Grid (Responsive Height & Contained Canvas) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4 w-full max-w-full">
                <!-- Status Doughnut Chart -->
                <div class="bg-white p-3.5 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs min-w-0 w-full max-w-full overflow-hidden">
                    <div class="flex items-center justify-between gap-2 mb-3 min-w-0">
                        <h3 class="text-xs font-black uppercase tracking-tight sm:tracking-normal text-slate-700 flex items-center gap-2 truncate">
                            <x-icon name="pie-chart" class="w-4 h-4 text-[#E4262A] shrink-0" />
                            <span>Tasks by Status</span>
                        </h3>
                        <span class="text-[10px] font-mono font-bold text-slate-400 bg-slate-100 px-2 py-0.5 rounded-full shrink-0">
                            {{ $metrics['total_tasks'] }} Total
                        </span>
                    </div>
                    <div class="h-52 sm:h-56 relative w-full min-w-0 max-w-full">
                        <canvas id="tasksStatusChart"></canvas>
                    </div>
                </div>

                <!-- Priority Bar Chart -->
                <div class="bg-white p-3.5 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs min-w-0 w-full max-w-full overflow-hidden">
                    <div class="flex items-center justify-between gap-2 mb-3 min-w-0">
                        <h3 class="text-xs font-black uppercase tracking-tight sm:tracking-normal text-slate-700 flex items-center gap-2 truncate">
                            <x-icon name="bar-chart-3" class="w-4 h-4 text-[#E4262A] shrink-0" />
                            <span>Tasks by Priority</span>
                        </h3>
                        <span class="text-[10px] font-mono font-bold text-slate-400 bg-slate-100 px-2 py-0.5 rounded-full shrink-0">
                            4 Tiers
                        </span>
                    </div>
                    <div class="h-52 sm:h-56 relative w-full min-w-0 max-w-full">
                        <canvas id="tasksPriorityChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Urgent & High-Priority Tasks (1 Col on Desktop, Full Width on Mobile/Tablet) -->
        <div class="bg-white p-4 sm:p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-3.5 sm:space-y-4 w-full max-w-full overflow-hidden flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100 mb-3 min-w-0">
                    <div class="min-w-0">
                        <h2 class="text-sm sm:text-base font-extrabold text-slate-900 tracking-tight truncate flex items-center gap-1.5">
                            <span>Urgent &amp; Due Soon</span>
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5 truncate">Top priorities requiring immediate focus.</p>
                    </div>
                    <div class="w-8 h-8 rounded-xl bg-red-50 text-red-500 flex items-center justify-center shrink-0">
                        <x-icon name="flame" class="w-4 h-4 text-red-500 animate-pulse" />
                    </div>
                </div>

                @if($urgentTasks->isEmpty())
                    <div class="text-center py-12 text-slate-400 text-xs">
                        <x-icon name="check-check" class="w-8 h-8 mx-auto mb-2 text-emerald-500 opacity-60" />
                        <p>No urgent or near-due tasks right now!</p>
                    </div>
                @else
                    <div class="space-y-2.5 sm:space-y-3 w-full max-w-full">
                        @foreach($urgentTasks as $task)
                            <div class="p-3 sm:p-3.5 rounded-xl border {{ $task->isOverdue() ? 'border-red-200 bg-red-50/20' : 'border-slate-200 bg-white hover:bg-slate-50/70' }} hover:border-slate-300 transition-all min-w-0 w-full max-w-full overflow-hidden">
                                <!-- Top Row: Code + Priority + Status Pill -->
                                <div class="flex items-center justify-between gap-1.5 mb-1.5 min-w-0">
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-black font-mono bg-slate-100 text-slate-700 shrink-0">
                                        {{ $task->task_code }}
                                    </span>
                                    <div class="flex items-center gap-1 shrink-0">
                                        <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold border shrink-0 {{ $task->priority_badge_color }}">
                                            {{ ucfirst($task->priority) }}
                                        </span>
                                        <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold bg-slate-100 text-slate-700 border border-slate-200 shrink-0">
                                            {{ ucfirst(str_replace('_', ' ', $task->status)) }}
                                        </span>
                                    </div>
                                </div>

                                <!-- Title -->
                                <a href="{{ route('tasktracker.tasks.show', $task) }}" class="text-xs font-bold text-slate-900 hover:text-[#E4262A] transition-colors line-clamp-2 block mb-2 leading-snug" title="{{ $task->title }}">
                                    {{ $task->title }}
                                </a>

                                <!-- Bottom Info: Project + Due Date -->
                                <div class="flex items-center justify-between gap-1.5 text-[11px] text-slate-500 border-t border-slate-100 pt-2 min-w-0">
                                    <span class="text-slate-600 truncate flex-1 min-w-0 flex items-center gap-1" title="{{ $task->project?->name ?? 'No Project' }}">
                                        <x-icon name="folder" class="w-3 h-3 text-slate-400 shrink-0" />
                                        <span class="truncate">{{ $task->project?->name ?? 'No Project' }}</span>
                                    </span>
                                    <span class="font-mono text-[10px] sm:text-[11px] shrink-0 font-bold {{ $task->isOverdue() ? 'text-red-600' : 'text-slate-500' }}">
                                        @if($task->isOverdue())
                                            ⚠️ Due {{ $task->due_date ? $task->due_date->format('M d') : 'Overdue' }}
                                        @else
                                            Due {{ $task->due_date ? $task->due_date->format('M d') : 'None' }}
                                        @endif
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="pt-2 border-t border-slate-100">
                <a href="{{ auth()->user()->isEmployee() && !auth()->user()->isAdmin() ? route('tasktracker.my-tasks') : route('tasktracker.tasks.index') }}" 
                   class="inline-flex items-center justify-center gap-1.5 w-full py-2.5 rounded-xl bg-slate-50 hover:bg-slate-100 text-xs font-bold text-[#E4262A] transition-colors min-h-[40px] text-center">
                    <span>View All Tasks</span>
                    <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                </a>
            </div>
        </div>
    </div>

    <!-- Recent Activity Timeline & Live Updates (Responsive Grid) -->
    <div class="bg-white p-4 sm:p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-3.5 sm:space-y-4 w-full max-w-full overflow-hidden">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-4 border-b border-slate-100 pb-3 min-w-0">
            <div class="min-w-0">
                <h2 class="text-sm sm:text-base font-extrabold text-slate-900 tracking-tight flex items-center gap-2">
                    <x-icon name="activity" class="w-4 h-4 sm:w-5 sm:h-5 text-[#E4262A] shrink-0" />
                    <span class="truncate">Recent Activity &amp; Project Updates</span>
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">Live feed of task status transitions, assignments, blockers, and comments.</p>
            </div>
            <span class="self-start sm:self-center text-xs font-mono text-slate-500 font-bold bg-slate-100 px-2.5 py-1 rounded-full shrink-0 whitespace-nowrap">
                {{ $recentActivities->count() }} Latest Events
            </span>
        </div>

        @if($recentActivities->isEmpty())
            <div class="text-center py-10 text-slate-400 text-xs">
                <x-icon name="history" class="w-8 h-8 mx-auto mb-2 opacity-50" />
                <p>No recent activity recorded yet.</p>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 w-full max-w-full">
                @foreach($recentActivities as $act)
                    <div class="p-3.5 sm:p-4 rounded-xl border border-slate-100 bg-slate-50/60 hover:bg-slate-50 transition-all flex flex-col justify-between min-w-0 w-full max-w-full overflow-hidden">
                        <div class="space-y-2 min-w-0">
                            <div class="flex items-center justify-between gap-2 text-[11px] min-w-0">
                                <span class="font-bold text-slate-800 flex items-center gap-1.5 truncate">
                                    <span class="w-2 h-2 rounded-full bg-[#E4262A] shrink-0"></span>
                                    <span class="truncate">{{ $act->user?->name ?? 'System' }}</span>
                                </span>
                                <span class="text-slate-400 font-mono text-[10px] shrink-0 whitespace-nowrap">{{ $act->created_at->diffForHumans() }}</span>
                            </div>

                            <p class="text-xs font-medium text-slate-700 leading-snug break-words">
                                {{ $act->description }}
                            </p>
                        </div>

                        @if($act->task)
                            <div class="mt-3 pt-2.5 border-t border-slate-200/70 flex items-center justify-between gap-2 text-[11px] min-w-0">
                                <a href="{{ route('tasktracker.tasks.show', $act->task) }}" class="font-mono font-bold text-slate-600 hover:text-[#E4262A] transition-colors truncate flex-1 min-w-0" title="[{{ $act->task->task_code }}] {{ $act->task->title }}">
                                    [{{ $act->task->task_code }}] {{ $act->task->title }}
                                </a>
                                @if($act->task->project)
                                    <span class="text-[10px] px-1.5 py-0.5 rounded font-mono font-bold bg-slate-200 text-slate-700 shrink-0 truncate max-w-[80px]">
                                        {{ $act->task->project->code }}
                                    </span>
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const statusData = @json($chartData['status']);
        const priorityData = @json($chartData['priority']);

        // Status Doughnut Chart
        const statusCtx = document.getElementById('tasksStatusChart')?.getContext('2d');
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
                        backgroundColor: [
                            '#94A3B8',
                            '#6366F1',
                            '#3B82F6',
                            '#EF4444',
                            '#F59E0B',
                            '#10B981'
                        ],
                        borderWidth: 2,
                        borderColor: '#FFFFFF'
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
                                padding: 6,
                                font: { size: 10, weight: 'bold' } 
                            } 
                        }
                    },
                    cutout: '68%'
                }
            });
        }

        // Priority Bar Chart
        const priorityCtx = document.getElementById('tasksPriorityChart')?.getContext('2d');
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
                        borderRadius: 6
                    }]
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
                            ticks: { font: { size: 10, weight: 'bold' } },
                            grid: { display: false }
                        }
                    }
                }
            });
        }
    });
</script>
@endpush
@endsection
