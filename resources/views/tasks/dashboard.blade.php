@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Top Action & Header Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs">
        <div>
            <div class="flex items-center gap-2 text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">
                <span>Task Tracker & Projects</span>
                <span>&bull;</span>
                <span class="text-[#E4262A] font-extrabold">{{ strtoupper(auth()->user()->role) }} CONSOLE</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2.5">
                <x-icon name="kanban" class="w-6 h-6 text-[#E4262A]" />
                <span>Project Management Dashboard</span>
            </h1>
            <p class="text-xs text-slate-500 mt-1">
                Monitor team tasks, track project deadlines, identify blockers, and manage capacity efficiently.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('tasktracker.my-tasks') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold transition-all cursor-pointer">
                <x-icon name="layout-grid" class="w-4 h-4 text-slate-600" />
                <span>My Kanban Board</span>
            </a>

            @if(auth()->user()->isAdmin() || auth()->user()->isProjectLeader())
                <a href="{{ route('tasktracker.tasks.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-black text-white text-xs font-bold transition-all shadow-xs cursor-pointer">
                    <x-icon name="plus" class="w-4 h-4 text-white" />
                    <span>New Task</span>
                </a>
            @endif

            @if(auth()->user()->isAdmin())
                <a href="{{ route('tasktracker.projects.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#E4262A] hover:bg-[#c71d21] text-white text-xs font-bold transition-all shadow-md shadow-red-500/20 cursor-pointer">
                    <x-icon name="folder-plus" class="w-4 h-4 text-white" />
                    <span>New Project</span>
                </a>
            @endif
        </div>
    </div>

    <!-- 8 Summary Cards Grid -->
    <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- 1. Active Projects -->
        <a href="{{ auth()->user()->isAdmin() ? route('tasktracker.projects.index') : route('tasktracker.my-projects') }}" 
           class="group p-5 bg-white rounded-2xl border border-slate-200/80 hover:border-slate-300 shadow-xs hover:shadow-md transition-all">
            <div class="flex items-center justify-between mb-3">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 group-hover:text-slate-900 transition-colors">
                    {{ auth()->user()->isAdmin() ? 'Active Projects' : 'My Active Projects' }}
                </span>
                <div class="w-9 h-9 rounded-xl bg-purple-50 group-hover:bg-purple-100 text-purple-600 flex items-center justify-center transition-colors">
                    <x-icon name="folder-kanban" class="w-4 h-4" />
                </div>
            </div>
            <div class="flex items-baseline justify-between">
                <span class="text-2xl font-black text-slate-900 tracking-tight font-mono">{{ $metrics['active_projects'] }}</span>
                <span class="text-[11px] text-slate-400 font-medium">of {{ $metrics['total_projects'] }} total</span>
            </div>
            <p class="text-[11px] text-slate-400 mt-2 flex items-center gap-1 group-hover:text-[#E4262A] transition-colors">
                <span>View all projects</span>
                <x-icon name="arrow-right" class="w-3 h-3 group-hover:translate-x-0.5 transition-transform" />
            </p>
        </a>

        <!-- 2. Assigned Tasks -->
        <a href="{{ auth()->user()->isEmployee() && !auth()->user()->isAdmin() ? route('tasktracker.my-tasks') : route('tasktracker.tasks.index') }}" 
           class="group p-5 bg-white rounded-2xl border border-slate-200/80 hover:border-slate-300 shadow-xs hover:shadow-md transition-all">
            <div class="flex items-center justify-between mb-3">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 group-hover:text-slate-900 transition-colors">
                    {{ auth()->user()->isEmployee() && !auth()->user()->isAdmin() ? 'My Assigned Tasks' : 'Total Tasks' }}
                </span>
                <div class="w-9 h-9 rounded-xl bg-blue-50 group-hover:bg-blue-100 text-blue-600 flex items-center justify-center transition-colors">
                    <x-icon name="check-square" class="w-4 h-4" />
                </div>
            </div>
            <div class="flex items-baseline justify-between">
                <span class="text-2xl font-black text-slate-900 tracking-tight font-mono">{{ $metrics['total_tasks'] }}</span>
                <span class="text-[11px] text-blue-600 font-bold bg-blue-50 px-2 py-0.5 rounded-full">All Tracked</span>
            </div>
            <p class="text-[11px] text-slate-400 mt-2 flex items-center gap-1 group-hover:text-[#E4262A] transition-colors">
                <span>View task list</span>
                <x-icon name="arrow-right" class="w-3 h-3 group-hover:translate-x-0.5 transition-transform" />
            </p>
        </a>

        <!-- 3. Tasks In Progress -->
        <a href="{{ route('tasktracker.tasks.index', ['filter' => 'in_progress']) }}" 
           class="group p-5 bg-white rounded-2xl border border-slate-200/80 hover:border-slate-300 shadow-xs hover:shadow-md transition-all">
            <div class="flex items-center justify-between mb-3">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 group-hover:text-slate-900 transition-colors">In Progress</span>
                <div class="w-9 h-9 rounded-xl bg-indigo-50 group-hover:bg-indigo-100 text-indigo-600 flex items-center justify-center transition-colors">
                    <x-icon name="refresh-cw" class="w-4 h-4" />
                </div>
            </div>
            <div class="flex items-baseline justify-between">
                <span class="text-2xl font-black text-slate-900 tracking-tight font-mono">{{ $metrics['in_progress_tasks'] }}</span>
                <span class="text-[11px] text-indigo-600 font-bold bg-indigo-50 px-2 py-0.5 rounded-full">Active Work</span>
            </div>
            <p class="text-[11px] text-slate-400 mt-2 flex items-center gap-1 group-hover:text-[#E4262A] transition-colors">
                <span>Filter in progress</span>
                <x-icon name="arrow-right" class="w-3 h-3 group-hover:translate-x-0.5 transition-transform" />
            </p>
        </a>

        <!-- 4. Tasks Due Today -->
        <a href="{{ route('tasktracker.tasks.index', ['filter' => 'due_today']) }}" 
           class="group p-5 bg-white rounded-2xl border border-slate-200/80 hover:border-slate-300 shadow-xs hover:shadow-md transition-all">
            <div class="flex items-center justify-between mb-3">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 group-hover:text-slate-900 transition-colors">Due Today</span>
                <div class="w-9 h-9 rounded-xl bg-amber-50 group-hover:bg-amber-100 text-amber-600 flex items-center justify-center transition-colors">
                    <x-icon name="calendar" class="w-4 h-4" />
                </div>
            </div>
            <div class="flex items-baseline justify-between">
                <span class="text-2xl font-black text-slate-900 tracking-tight font-mono">{{ $metrics['due_today_tasks'] }}</span>
                <span class="text-[11px] {{ $metrics['due_today_tasks'] > 0 ? 'text-amber-700 bg-amber-50 font-bold' : 'text-slate-400' }} px-2 py-0.5 rounded-full">
                    {{ $metrics['due_today_tasks'] > 0 ? 'Action Needed' : 'None Due' }}
                </span>
            </div>
            <p class="text-[11px] text-slate-400 mt-2 flex items-center gap-1 group-hover:text-[#E4262A] transition-colors">
                <span>View today's tasks</span>
                <x-icon name="arrow-right" class="w-3 h-3 group-hover:translate-x-0.5 transition-transform" />
            </p>
        </a>

        <!-- 5. Overdue Tasks -->
        <a href="{{ route('tasktracker.tasks.index', ['filter' => 'overdue']) }}" 
           class="group p-5 bg-white rounded-2xl border {{ $metrics['overdue_tasks'] > 0 ? 'border-red-200 bg-red-50/20' : 'border-slate-200/80' }} hover:border-red-300 shadow-xs hover:shadow-md transition-all">
            <div class="flex items-center justify-between mb-3">
                <span class="text-[11px] font-extrabold uppercase tracking-wider {{ $metrics['overdue_tasks'] > 0 ? 'text-red-600' : 'text-slate-500' }}">Overdue Tasks</span>
                <div class="w-9 h-9 rounded-xl {{ $metrics['overdue_tasks'] > 0 ? 'bg-red-100 text-red-600' : 'bg-slate-100 text-slate-500' }} flex items-center justify-center transition-colors">
                    <x-icon name="alert-circle" class="w-4 h-4" />
                </div>
            </div>
            <div class="flex items-baseline justify-between">
                <span class="text-2xl font-black {{ $metrics['overdue_tasks'] > 0 ? 'text-red-600' : 'text-slate-900' }} tracking-tight font-mono">{{ $metrics['overdue_tasks'] }}</span>
                @if($metrics['overdue_tasks'] > 0)
                    <span class="text-[11px] text-red-700 bg-red-100 font-extrabold px-2 py-0.5 rounded-full animate-pulse">Critical</span>
                @else
                    <span class="text-[11px] text-emerald-700 bg-emerald-50 font-bold px-2 py-0.5 rounded-full">On Track</span>
                @endif
            </div>
            <p class="text-[11px] text-slate-400 mt-2 flex items-center gap-1 group-hover:text-[#E4262A] transition-colors">
                <span>Review overdue</span>
                <x-icon name="arrow-right" class="w-3 h-3 group-hover:translate-x-0.5 transition-transform" />
            </p>
        </a>

        <!-- 6. Completed Tasks -->
        <a href="{{ route('tasktracker.tasks.index', ['filter' => 'completed']) }}" 
           class="group p-5 bg-white rounded-2xl border border-slate-200/80 hover:border-slate-300 shadow-xs hover:shadow-md transition-all">
            <div class="flex items-center justify-between mb-3">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 group-hover:text-slate-900 transition-colors">Completed</span>
                <div class="w-9 h-9 rounded-xl bg-emerald-50 group-hover:bg-emerald-100 text-emerald-600 flex items-center justify-center transition-colors">
                    <x-icon name="check-circle" class="w-4 h-4" />
                </div>
            </div>
            <div class="flex items-baseline justify-between">
                <span class="text-2xl font-black text-slate-900 tracking-tight font-mono">{{ $metrics['completed_tasks'] }}</span>
                <span class="text-[11px] text-emerald-700 bg-emerald-50 font-bold px-2 py-0.5 rounded-full">Delivered</span>
            </div>
            <p class="text-[11px] text-slate-400 mt-2 flex items-center gap-1 group-hover:text-[#E4262A] transition-colors">
                <span>View completed</span>
                <x-icon name="arrow-right" class="w-3 h-3 group-hover:translate-x-0.5 transition-transform" />
            </p>
        </a>

        <!-- 7. Waiting for Review -->
        <a href="{{ route('tasktracker.tasks.index', ['filter' => 'in_review']) }}" 
           class="group p-5 bg-white rounded-2xl border border-slate-200/80 hover:border-slate-300 shadow-xs hover:shadow-md transition-all">
            <div class="flex items-center justify-between mb-3">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 group-hover:text-slate-900 transition-colors">Waiting for Review</span>
                <div class="w-9 h-9 rounded-xl bg-orange-50 group-hover:bg-orange-100 text-orange-600 flex items-center justify-center transition-colors">
                    <x-icon name="eye" class="w-4 h-4" />
                </div>
            </div>
            <div class="flex items-baseline justify-between">
                <span class="text-2xl font-black text-slate-900 tracking-tight font-mono">{{ $metrics['in_review_tasks'] }}</span>
                <span class="text-[11px] text-orange-700 bg-orange-50 font-bold px-2 py-0.5 rounded-full">QA / Approval</span>
            </div>
            <p class="text-[11px] text-slate-400 mt-2 flex items-center gap-1 group-hover:text-[#E4262A] transition-colors">
                <span>Check submissions</span>
                <x-icon name="arrow-right" class="w-3 h-3 group-hover:translate-x-0.5 transition-transform" />
            </p>
        </a>

        <!-- 8. Overall Completion Rate -->
        <div class="p-5 bg-gradient-to-br from-slate-900 to-slate-800 text-white rounded-2xl shadow-sm border border-slate-700 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-300">Completion Rate</span>
                <div class="w-9 h-9 rounded-xl bg-white/10 text-emerald-400 flex items-center justify-center">
                    <x-icon name="trending-up" class="w-4 h-4" />
                </div>
            </div>
            <div>
                <div class="flex items-baseline justify-between mb-2">
                    <span class="text-3xl font-black tracking-tight font-mono text-white">{{ $metrics['completion_rate'] }}%</span>
                    <span class="text-[11px] text-emerald-400 font-bold font-mono">{{ $metrics['completed_tasks'] }}/{{ $metrics['total_tasks'] }} tasks</span>
                </div>
                <div class="w-full bg-slate-700 h-2 rounded-full overflow-hidden">
                    <div class="bg-gradient-to-r from-emerald-500 to-teal-400 h-full rounded-full transition-all duration-500" style="width: {{ $metrics['completion_rate'] }}%"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Active Blockers Alert Banner (if any) -->
    @if($metrics['blocked_tasks'] > 0)
        <div class="bg-red-50 border border-red-200 rounded-2xl p-4 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 shadow-xs">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-red-100 text-red-600 flex items-center justify-center shrink-0">
                    <x-icon name="alert-triangle" class="w-5 h-5 animate-pulse" />
                </div>
                <div>
                    <h3 class="text-sm font-extrabold text-red-900">{{ $metrics['blocked_tasks'] }} Blocked {{ \Illuminate\Support\Str::plural('Task', $metrics['blocked_tasks']) }} Requiring Attention</h3>
                    <p class="text-xs text-red-700 mt-0.5">Team members reported blockers preventing progress. Review obstacles to resume execution.</p>
                </div>
            </div>
            <a href="{{ route('tasktracker.tasks.index', ['filter' => 'blocked']) }}" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-xs font-bold rounded-xl transition-all shadow-xs shrink-0 cursor-pointer">
                View Blocked Tasks
            </a>
        </div>
    @endif

    <!-- Two-Column Layout: Charts & Urgent Tasks -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left: Status & Priority Distribution (2 Cols) -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Project Progress Overview Card -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900 tracking-tight">Active Projects Health & Progress</h2>
                        <p class="text-xs text-slate-500">Weighted completion based on task effort & delivery milestones.</p>
                    </div>
                    <a href="{{ route('tasktracker.projects.index') }}" class="text-xs font-bold text-[#E4262A] hover:underline flex items-center gap-1">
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
                    <div class="space-y-4">
                        @foreach($recentProjects as $project)
                            <div class="p-4 rounded-xl border border-slate-100 hover:border-slate-200 bg-slate-50/50 hover:bg-slate-50 transition-all">
                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-2">
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-black font-mono bg-slate-200 text-slate-700">{{ $project->code }}</span>
                                        <a href="{{ route('tasktracker.projects.show', $project) }}" class="text-sm font-bold text-slate-900 hover:text-[#E4262A] transition-colors">
                                            {{ $project->name }}
                                        </a>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border {{ $project->status_badge_color }}">
                                            {{ ucfirst(str_replace('_', ' ', $project->status)) }}
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-3 text-xs text-slate-500">
                                        <span class="font-mono text-[11px]">Deadline: {{ $project->deadline ? $project->deadline->format('M d, Y') : 'None' }}</span>
                                        <span class="font-bold text-slate-900 font-mono">{{ $project->progress_percent }}%</span>
                                    </div>
                                </div>

                                <div class="w-full bg-slate-200 h-2 rounded-full overflow-hidden">
                                    <div class="bg-[#E4262A] h-full rounded-full transition-all duration-300" style="width: {{ $project->progress_percent }}%"></div>
                                </div>

                                <div class="mt-2.5 flex items-center justify-between text-[11px] text-slate-500">
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-slate-400">Leader:</span>
                                        <span class="font-semibold text-slate-700">{{ $project->leader?->full_name ?? 'Unassigned' }}</span>
                                    </div>
                                    <div class="flex items-center gap-3 font-mono">
                                        <span>{{ $project->tasks->count() }} tasks</span>
                                        <span>&bull;</span>
                                        <span>{{ $project->estimated_total_hours }} hrs estimated</span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Charts Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 mb-3 flex items-center gap-2">
                        <x-icon name="pie-chart" class="w-4 h-4 text-slate-600" />
                        <span>Tasks by Status</span>
                    </h3>
                    <div class="h-48 relative">
                        <canvas id="tasksStatusChart"></canvas>
                    </div>
                </div>

                <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 mb-3 flex items-center gap-2">
                        <x-icon name="bar-chart-3" class="w-4 h-4 text-slate-600" />
                        <span>Tasks by Priority</span>
                    </h3>
                    <div class="h-48 relative">
                        <canvas id="tasksPriorityChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Urgent & High-Priority Tasks (1 Col) -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900 tracking-tight">Urgent & Due Soon</h2>
                    <p class="text-xs text-slate-500">Top priorities requiring immediate focus.</p>
                </div>
                <x-icon name="flame" class="w-5 h-5 text-red-500" />
            </div>

            @if($urgentTasks->isEmpty())
                <div class="text-center py-12 text-slate-400 text-xs">
                    <x-icon name="check-check" class="w-8 h-8 mx-auto mb-2 text-emerald-500 opacity-60" />
                    <p>No urgent or near-due tasks right now!</p>
                </div>
            @else
                <div class="space-y-3">
                    @foreach($urgentTasks as $task)
                        <div class="p-3.5 rounded-xl border border-slate-200 hover:border-slate-300 bg-white hover:bg-slate-50/70 transition-all">
                            <div class="flex items-center justify-between gap-2 mb-1.5">
                                <span class="px-2 py-0.5 rounded text-[10px] font-black font-mono bg-slate-100 text-slate-700">
                                    {{ $task->task_code }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border {{ $task->priority_badge_color }}">
                                    {{ ucfirst($task->priority) }}
                                </span>
                            </div>

                            <a href="{{ route('tasktracker.tasks.show', $task) }}" class="text-xs font-bold text-slate-900 hover:text-[#E4262A] transition-colors line-clamp-2 block mb-2">
                                {{ $task->title }}
                            </a>

                            <div class="flex items-center justify-between text-[11px] text-slate-500 border-t border-slate-100 pt-2">
                                <span class="text-slate-600 truncate max-w-[120px]">{{ $task->project?->name ?? 'No Project' }}</span>
                                <span class="font-mono {{ $task->isOverdue() ? 'text-red-600 font-bold' : '' }}">
                                    {{ $task->due_date ? $task->due_date->format('M d') : 'No due date' }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>

                <a href="{{ route('tasktracker.tasks.index') }}" class="block text-center text-xs font-bold text-[#E4262A] hover:underline py-2">
                    View All Active Tasks &rarr;
                </a>
            @endif
        </div>
    </div>

    <!-- Recent Activity Timeline & Live Updates -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div>
                <h2 class="text-base font-extrabold text-slate-900 tracking-tight flex items-center gap-2">
                    <x-icon name="activity" class="w-5 h-5 text-[#E4262A]" />
                    <span>Recent Activity & Project Updates</span>
                </h2>
                <p class="text-xs text-slate-500">Live feed of task status transitions, assignments, blockers, and comments.</p>
            </div>
            <span class="text-xs font-mono text-slate-400 font-bold bg-slate-100 px-2.5 py-1 rounded-full">
                {{ $recentActivities->count() }} Latest Events
            </span>
        </div>

        @if($recentActivities->isEmpty())
            <div class="text-center py-10 text-slate-400 text-xs">
                <x-icon name="history" class="w-8 h-8 mx-auto mb-2 opacity-50" />
                <p>No recent activity recorded yet.</p>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach($recentActivities as $act)
                    <div class="p-4 rounded-xl border border-slate-100 bg-slate-50/60 hover:bg-slate-50 transition-all flex flex-col justify-between">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between text-[11px]">
                                <span class="font-bold text-slate-800 flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-[#E4262A]"></span>
                                    <span>{{ $act->user?->name ?? 'System' }}</span>
                                </span>
                                <span class="text-slate-400 font-mono text-[10px]">{{ $act->created_at->diffForHumans() }}</span>
                            </div>

                            <p class="text-xs font-medium text-slate-700 leading-snug">
                                {{ $act->description }}
                            </p>
                        </div>

                        @if($act->task)
                            <div class="mt-3 pt-2.5 border-t border-slate-200/70 flex items-center justify-between text-[11px]">
                                <a href="{{ route('tasktracker.tasks.show', $act->task) }}" class="font-mono font-bold text-slate-600 hover:text-[#E4262A] transition-colors truncate max-w-[140px]">
                                    [{{ $act->task->task_code }}] {{ $act->task->title }}
                                </a>
                                <span class="text-[10px] px-1.5 py-0.5 rounded font-mono font-bold bg-slate-200 text-slate-700 shrink-0">
                                    {{ $act->task->project?->code }}
                                </span>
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
                        legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } }
                    },
                    cutout: '70%'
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
                        y: { beginAtZero: true, ticks: { precision: 0, font: { size: 10 } } },
                        x: { ticks: { font: { size: 10 } } }
                    }
                }
            });
        }
    });
</script>
@endpush
@endsection
