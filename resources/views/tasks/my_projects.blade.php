@extends('layouts.app')

@section('content')
<div class="space-y-4 sm:space-y-6 w-full max-w-full min-w-0" x-data="{ viewMode: 'grid' }">
    <!-- Top Standardized Page Banner -->
    <x-page-banner
        title="My Active Projects"
        subtitle="Projects you are actively contributing to as a Project Leader or Team Member."
        icon="folder-kanban"
        badge="Personal Workspace • MULTI-PROJECT PARTICIPATION"
    >
        <x-slot:actions>
            <div class="flex flex-col xs:flex-row items-stretch xs:items-center gap-2 w-full sm:w-auto">
                <a href="{{ route('tasktracker.my-tasks') }}" 
                   class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white hover:bg-slate-50 text-[#E4262A] text-xs font-black shadow-md shadow-black/10 transition-all duration-200 hover:scale-105 active:scale-95 border border-white/80 shrink-0 cursor-pointer min-h-[42px] sm:min-h-0 text-center">
                    <x-icon name="check-square" class="w-3.5 h-3.5 text-[#E4262A] shrink-0" />
                    <span class="whitespace-nowrap">Go to My Tasks Board</span>
                </a>

                @if(auth()->user()->isAdmin() || auth()->user()->isProjectLeader())
                    <a href="{{ route('tasktracker.tasks.create') }}" 
                       class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white/20 hover:bg-white/30 text-white text-xs font-bold backdrop-blur-md border border-white/30 transition-all duration-200 hover:scale-105 shrink-0 cursor-pointer min-h-[42px] sm:min-h-0 text-center">
                        <x-icon name="plus" class="w-3.5 h-3.5 text-white shrink-0" />
                        <span class="whitespace-nowrap">New Task</span>
                    </a>
                @endif
            </div>
        </x-slot:actions>
    </x-page-banner>

    <!-- 4 KPI Metric Summary Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3.5 lg:gap-3 xl:gap-4 w-full max-w-full">
        <!-- 1. Active Projects -->
        <div class="bg-white p-3.5 sm:p-4 lg:p-3.5 xl:p-4 rounded-2xl sm:rounded-3xl border border-slate-200/90 shadow-2xs flex flex-col justify-between hover:shadow-md transition-all min-w-0">
            <div class="flex items-center justify-between text-slate-600 gap-1.5 min-w-0">
                <span class="text-[10px] sm:text-[11px] font-black uppercase tracking-tight sm:tracking-normal text-slate-800 whitespace-nowrap">Active Projects</span>
                <span class="w-7 h-7 rounded-lg sm:rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center text-xs sm:text-sm font-bold shrink-0">📁</span>
            </div>
            <div class="mt-2.5 sm:mt-3 min-w-0">
                <p class="text-xl sm:text-2xl lg:text-3xl font-black font-mono text-slate-900 tabular-nums whitespace-nowrap">
                    {{ $totalProjectsCount }} <span class="text-xs sm:text-sm font-bold text-slate-500">Active</span>
                </p>
                <span class="block text-[10px] sm:text-[11px] text-slate-500 font-semibold mt-0.5 truncate" title="Projects in your portfolio">In your portfolio</span>
            </div>
        </div>

        <!-- 2. Projects Led -->
        <div class="bg-white p-3.5 sm:p-4 lg:p-3.5 xl:p-4 rounded-2xl sm:rounded-3xl border border-purple-200/90 shadow-2xs flex flex-col justify-between hover:shadow-md transition-all min-w-0">
            <div class="flex items-center justify-between text-purple-600 gap-1.5 min-w-0">
                <span class="text-[10px] sm:text-[11px] font-black uppercase tracking-tight sm:tracking-normal text-purple-800 whitespace-nowrap">Projects Led</span>
                <span class="w-7 h-7 rounded-lg sm:rounded-xl bg-purple-50 text-purple-700 flex items-center justify-center text-xs sm:text-sm font-bold shrink-0">★</span>
            </div>
            <div class="mt-2.5 sm:mt-3 min-w-0">
                <p class="text-xl sm:text-2xl lg:text-3xl font-black font-mono text-purple-700 tabular-nums whitespace-nowrap">
                    {{ $ledProjectsCount }} <span class="text-xs sm:text-sm font-bold text-purple-600">Leading</span>
                </p>
                <span class="block text-[10px] sm:text-[11px] text-purple-600/90 font-bold mt-0.5 truncate" title="Projects you direct as Lead">Directed by you</span>
            </div>
        </div>

        <!-- 3. Member Projects -->
        <div class="bg-white p-3.5 sm:p-4 lg:p-3.5 xl:p-4 rounded-2xl sm:rounded-3xl border border-emerald-200/90 shadow-2xs flex flex-col justify-between hover:shadow-md transition-all min-w-0">
            <div class="flex items-center justify-between text-emerald-600 gap-1.5 min-w-0">
                <span class="text-[10px] sm:text-[11px] font-black uppercase tracking-tight sm:tracking-normal text-emerald-800 whitespace-nowrap">Team Member</span>
                <span class="w-7 h-7 rounded-lg sm:rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center text-xs sm:text-sm font-bold shrink-0">👥</span>
            </div>
            <div class="mt-2.5 sm:mt-3 min-w-0">
                <p class="text-xl sm:text-2xl lg:text-3xl font-black font-mono text-emerald-700 tabular-nums whitespace-nowrap">
                    {{ $memberProjectsCount }} <span class="text-xs sm:text-sm font-bold text-emerald-600">Joined</span>
                </p>
                <span class="block text-[10px] sm:text-[11px] text-emerald-600/90 font-bold mt-0.5 truncate" title="Contributing as team member">Team contributor</span>
            </div>
        </div>

        <!-- 4. Total Assigned Tasks -->
        <div class="bg-white p-3.5 sm:p-4 lg:p-3.5 xl:p-4 rounded-2xl sm:rounded-3xl border border-red-200/90 shadow-2xs flex flex-col justify-between hover:shadow-md transition-all min-w-0">
            <div class="flex items-center justify-between text-[#E4262A] gap-1.5 min-w-0">
                <span class="text-[10px] sm:text-[11px] font-black uppercase tracking-tight sm:tracking-normal text-red-800 whitespace-nowrap">Assigned Tasks</span>
                <span class="w-7 h-7 rounded-lg sm:rounded-xl bg-red-50 text-[#E4262A] flex items-center justify-center text-xs sm:text-sm font-bold shrink-0">📋</span>
            </div>
            <div class="mt-2.5 sm:mt-3 min-w-0">
                <p class="text-xl sm:text-2xl lg:text-3xl font-black font-mono text-[#E4262A] tabular-nums whitespace-nowrap">
                    {{ $myAssignedTasksCount }} <span class="text-xs sm:text-sm font-bold text-red-600">Tasks</span>
                </p>
                <span class="block text-[10px] sm:text-[11px] text-red-600/90 font-bold mt-0.5 truncate" title="Tasks currently assigned to you">Across all projects</span>
            </div>
        </div>
    </div>

    <!-- Filter & Search Toolbar (Responsive Grid + View Toggle) -->
    <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-slate-200/80 shadow-xs space-y-3">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <!-- Search & Filters Form -->
            <form method="GET" action="{{ route('tasktracker.my-projects') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3 flex-1 min-w-0">
                <!-- Search input -->
                <div class="relative min-w-0">
                    <x-icon name="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 shrink-0" />
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search project name or code..." 
                           class="w-full pl-9 pr-3 py-2.5 sm:py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#E4262A] focus:border-transparent outline-none min-h-[42px] sm:min-h-0">
                </div>

                <!-- Status Filter -->
                <div class="min-w-0">
                    <select name="status" onchange="this.form.submit()" class="w-full px-3 py-2.5 sm:py-2 rounded-xl border border-slate-200 text-xs bg-white text-slate-700 focus:ring-2 focus:ring-[#E4262A] outline-none min-h-[42px] sm:min-h-0">
                        <option value="">All Statuses</option>
                        <option value="in_progress" {{ request('status') === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                        <option value="planning" {{ request('status') === 'planning' ? 'selected' : '' }}>Planning</option>
                        <option value="on_hold" {{ request('status') === 'on_hold' ? 'selected' : '' }}>On Hold</option>
                        <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                        <option value="not_started" {{ request('status') === 'not_started' ? 'selected' : '' }}>Not Started</option>
                    </select>
                </div>

                <!-- Role Filter (Leader vs Member) -->
                <div class="min-w-0">
                    <select name="role" onchange="this.form.submit()" class="w-full px-3 py-2.5 sm:py-2 rounded-xl border border-slate-200 text-xs bg-white text-slate-700 focus:ring-2 focus:ring-[#E4262A] outline-none min-h-[42px] sm:min-h-0">
                        <option value="">All My Roles</option>
                        <option value="leader" {{ request('role') === 'leader' ? 'selected' : '' }}>★ Projects I Lead</option>
                        <option value="member" {{ request('role') === 'member' ? 'selected' : '' }}>👥 Projects I Joined</option>
                    </select>
                </div>

                <!-- Sort & Reset -->
                <div class="flex items-center gap-2 min-w-0">
                    <select name="sort" onchange="this.form.submit()" class="flex-1 px-3 py-2.5 sm:py-2 rounded-xl border border-slate-200 text-xs bg-white text-slate-700 focus:ring-2 focus:ring-[#E4262A] outline-none min-h-[42px] sm:min-h-0 truncate">
                        <option value="recent" {{ request('sort', 'recent') === 'recent' ? 'selected' : '' }}>Sort: Recently Added</option>
                        <option value="progress" {{ request('sort') === 'progress' ? 'selected' : '' }}>Sort: Highest Progress</option>
                        <option value="deadline" {{ request('sort') === 'deadline' ? 'selected' : '' }}>Sort: Nearest Deadline</option>
                        <option value="name" {{ request('sort') === 'name' ? 'selected' : '' }}>Sort: Alphabetical (A-Z)</option>
                    </select>

                    @if(request()->hasAny(['search', 'status', 'role', 'sort']))
                        <a href="{{ route('tasktracker.my-projects') }}" 
                           class="p-2.5 sm:p-2 text-slate-400 hover:text-red-500 rounded-xl hover:bg-red-50 min-h-[42px] min-w-[42px] sm:min-h-0 sm:min-w-0 flex items-center justify-center transition-colors shrink-0" 
                           title="Reset Filters">
                            <x-icon name="x" class="w-4 h-4" />
                        </a>
                    @endif
                </div>
            </form>

            <!-- View Toggle: Cards Grid vs Compact List -->
            <div class="flex items-center gap-1 bg-slate-100 p-1 rounded-xl shrink-0 self-start sm:self-auto border border-slate-200/70">
                <button type="button" 
                        @click="viewMode = 'grid'"
                        :class="viewMode === 'grid' ? 'bg-white text-slate-900 shadow-2xs font-extrabold' : 'text-slate-500 hover:text-slate-800 font-semibold'"
                        class="px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5 min-h-[32px] cursor-pointer">
                    <x-icon name="layout-grid" class="w-3.5 h-3.5 shrink-0" />
                    <span>Cards</span>
                </button>
                <button type="button" 
                        @click="viewMode = 'list'"
                        :class="viewMode === 'list' ? 'bg-white text-slate-900 shadow-2xs font-extrabold' : 'text-slate-500 hover:text-slate-800 font-semibold'"
                        class="px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5 min-h-[32px] cursor-pointer">
                    <x-icon name="list" class="w-3.5 h-3.5 shrink-0" />
                    <span>List</span>
                </button>
            </div>
        </div>
    </div>

    <!-- 1. VIEW MODE: RESPONSIVE CARDS GRID -->
    <div x-show="viewMode === 'grid'" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3.5 sm:gap-4 lg:gap-5">
        @forelse($projects as $project)
            @php
                $isLeader = auth()->user()->employee && $project->leader_id === auth()->user()->employee->id;
                $myTasksInProject = auth()->user()->employee 
                    ? $project->tasks->where('assigned_to', auth()->user()->employee->id)
                    : collect();
                $totalTasksInProject = $project->tasks->count();
                $completedTasksCount = $project->tasks->where('status', 'completed')->count();
            @endphp
            <div class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200/85 hover:border-slate-300 shadow-xs hover:shadow-md transition-all p-4 sm:p-5 flex flex-col justify-between group min-w-0">
                <div class="space-y-3 min-w-0">
                    <!-- Top Row: Code, Role & Status Badges -->
                    <div class="flex flex-wrap items-center justify-between gap-1.5 min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                            <span class="px-2 py-0.5 rounded text-[10px] font-black font-mono bg-slate-100 text-slate-700 shrink-0">
                                {{ $project->code }}
                            </span>

                            @if($isLeader)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-purple-50 text-purple-700 border border-purple-200 shrink-0 flex items-center gap-1">
                                    <span>★</span>
                                    <span>Project Leader</span>
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 shrink-0">
                                    Team Member
                                </span>
                            @endif
                        </div>

                        <div class="flex items-center gap-1 shrink-0">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border {{ $project->status_badge_color }}">
                                {{ ucfirst(str_replace('_', ' ', $project->status)) }}
                            </span>
                        </div>
                    </div>

                    <!-- Project Title -->
                    <a href="{{ route('tasktracker.projects.show', $project) }}" 
                       class="text-base sm:text-lg font-black text-slate-900 group-hover:text-[#E4262A] transition-colors block leading-snug break-words">
                        {{ $project->name }}
                    </a>

                    <!-- Project Description -->
                    @if($project->description)
                        <p class="text-xs text-slate-500 line-clamp-2 leading-relaxed break-words">{{ $project->description }}</p>
                    @endif

                    <!-- Task Allocation Pill -->
                    <div class="p-2.5 sm:p-3 rounded-xl sm:rounded-2xl bg-slate-50 border border-slate-100 flex flex-col xs:flex-row xs:items-center justify-between gap-2 text-xs">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <x-icon name="check-circle-2" class="w-4 h-4 text-slate-400 shrink-0" />
                            <span class="text-slate-600 font-semibold truncate">My Assigned Tasks:</span>
                        </div>
                        <div class="flex items-center gap-2 self-start xs:self-auto shrink-0">
                            <span class="font-mono font-black text-slate-900 bg-white px-2 py-0.5 rounded-md border border-slate-200 text-xs">
                                {{ $myTasksInProject->count() }} {{ \Illuminate\Support\Str::plural('task', $myTasksInProject->count()) }}
                            </span>
                            <span class="text-[11px] font-mono text-slate-400">/ {{ $totalTasksInProject }} total</span>
                        </div>
                    </div>

                    <!-- Progress Bar & Delivery Metric -->
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between text-xs font-mono">
                            <span class="text-slate-400 text-[10px] sm:text-[11px] uppercase font-bold">Overall Delivery</span>
                            <span class="font-black text-slate-800">{{ $project->progress_percent }}%</span>
                        </div>
                        <div class="w-full bg-slate-100 h-2 sm:h-2.5 rounded-full overflow-hidden">
                            <div class="bg-[#E4262A] h-full rounded-full transition-all duration-300" style="width: {{ $project->progress_percent }}%"></div>
                        </div>
                    </div>

                    <!-- Meta: Deadline & Team Members -->
                    <div class="space-y-2 pt-1 text-[11px] text-slate-500">
                        <div class="flex items-center justify-between gap-2 font-mono">
                            <div class="flex items-center gap-1.5 {{ $project->isOverdue() ? 'text-red-600 font-bold' : '' }}">
                                <x-icon name="calendar" class="w-3.5 h-3.5 shrink-0" />
                                <span>Deadline: {{ $project->deadline ? $project->deadline->format('M d, Y') : 'No target date' }}</span>
                                @if($project->isOverdue())
                                    <span class="px-1.5 py-0.2 rounded text-[9px] font-black uppercase bg-red-100 text-red-700">Overdue</span>
                                @endif
                            </div>

                            <div class="flex items-center gap-1 text-slate-600 font-sans font-medium shrink-0">
                                <x-icon name="users" class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                                <span>{{ $project->members->count() }} {{ \Illuminate\Support\Str::plural('member', $project->members->count()) }}</span>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5" title="{{ $project->members->pluck('full_name')->implode(', ') ?: 'No assigned members' }}">
                            <span class="text-slate-400 text-[10px] uppercase font-bold shrink-0">Members:</span>
                            @if($project->members->isEmpty())
                                <span class="text-slate-400 italic">None</span>
                            @else
                                @foreach($project->members as $member)
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 text-slate-700 border border-slate-200/80 truncate max-w-[115px]">
                                        {{ $member->full_name }}
                                    </span>
                                @endforeach
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Footer: Leader & Action Buttons -->
                <div class="pt-3.5 sm:pt-4 mt-3.5 sm:mt-4 border-t border-slate-100 flex flex-col xs:flex-row xs:items-center justify-between gap-3 text-xs">
                    <div class="flex items-center gap-1.5 truncate max-w-full xs:max-w-[180px] min-w-0">
                        <span class="text-slate-400 text-[10px] uppercase font-bold shrink-0">Leader:</span>
                        <span class="font-bold text-slate-700 truncate">{{ $project->leader?->full_name ?? 'None' }}</span>
                    </div>

                    <div class="flex items-center gap-2 w-full xs:w-auto">
                        <a href="{{ route('tasktracker.my-tasks', ['project_id' => $project->id]) }}" 
                           class="flex-1 xs:flex-none inline-flex items-center justify-center gap-1 px-3 py-2 sm:py-1.5 rounded-xl bg-slate-50 hover:bg-slate-100 text-slate-700 text-xs font-bold transition-colors min-h-[38px] sm:min-h-0 border border-slate-200/80 text-center">
                            <x-icon name="kanban" class="w-3.5 h-3.5 text-slate-500 shrink-0" />
                            <span>My Tasks</span>
                        </a>

                        <a href="{{ route('tasktracker.projects.show', $project) }}" 
                           class="flex-1 xs:flex-none inline-flex items-center justify-center gap-1 px-3.5 py-2 sm:py-1.5 rounded-xl bg-[#E4262A] hover:bg-[#c71d21] text-white text-xs font-bold transition-colors min-h-[38px] sm:min-h-0 shadow-sm shadow-red-500/20 text-center">
                            <span>Details</span>
                            <x-icon name="arrow-right" class="w-3.5 h-3.5 shrink-0" />
                        </a>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white p-8 sm:p-12 text-center rounded-2xl sm:rounded-3xl border border-slate-200 text-slate-400 text-xs">
                <div class="w-14 h-14 rounded-2xl bg-slate-100 text-slate-400 mx-auto flex items-center justify-center text-2xl mb-3 shadow-inner">
                    📁
                </div>
                <h4 class="text-sm font-bold text-slate-800">No Projects Found</h4>
                <p class="text-xs text-slate-400 mt-1 max-w-sm mx-auto">
                    @if(request()->hasAny(['search', 'status', 'role', 'sort']))
                        No projects match your active search or filters. Try clearing your filters above.
                    @else
                        You are not assigned to any projects yet. When an administrator or project leader adds you, your projects will appear here.
                    @endif
                </p>
                @if(request()->hasAny(['search', 'status', 'role', 'sort']))
                    <a href="{{ route('tasktracker.my-projects') }}" class="mt-4 inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all cursor-pointer">
                        <x-icon name="rotate-ccw" class="w-3.5 h-3.5" />
                        <span>Clear All Filters</span>
                    </a>
                @endif
            </div>
        @endforelse
    </div>

    <!-- 2. VIEW MODE: DETAILED RESPONSIVE LIST -->
    <div x-show="viewMode === 'list'" class="space-y-3">
        @forelse($projects as $project)
            @php
                $isLeader = auth()->user()->employee && $project->leader_id === auth()->user()->employee->id;
                $myTasksInProject = auth()->user()->employee 
                    ? $project->tasks->where('assigned_to', auth()->user()->employee->id)
                    : collect();
                $totalTasksInProject = $project->tasks->count();
            @endphp
            <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/85 hover:border-slate-300 shadow-xs hover:shadow-md transition-all flex flex-col md:flex-row md:items-center justify-between gap-4 min-w-0">
                <div class="space-y-2 flex-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                        <span class="px-2 py-0.5 rounded text-[10px] font-black font-mono bg-slate-100 text-slate-700 shrink-0">
                            {{ $project->code }}
                        </span>
                        @if($isLeader)
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-purple-50 text-purple-700 border border-purple-200 shrink-0">
                                ★ Project Leader
                            </span>
                        @else
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 shrink-0">
                                Team Member
                            </span>
                        @endif
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border {{ $project->status_badge_color }} shrink-0">
                            {{ ucfirst(str_replace('_', ' ', $project->status)) }}
                        </span>
                    </div>

                    <a href="{{ route('tasktracker.projects.show', $project) }}" 
                       class="text-base sm:text-lg font-black text-slate-900 hover:text-[#E4262A] transition-colors block leading-snug break-words">
                        {{ $project->name }}
                    </a>

                    @if($project->description)
                        <p class="text-xs text-slate-500 line-clamp-2 break-words leading-relaxed">{{ $project->description }}</p>
                    @endif

                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500 pt-1">
                        <span>Leader: <strong class="text-slate-700">{{ $project->leader?->full_name ?? 'None' }}</strong></span>
                        <span>&bull;</span>
                        <span>{{ $project->members->count() }} Members</span>
                        <span>&bull;</span>
                        <span class="font-mono font-bold text-slate-800">{{ $myTasksInProject->count() }} My Tasks</span>
                    </div>
                </div>

                <!-- Stats & Actions in List -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between md:justify-end gap-3 sm:gap-6 shrink-0 pt-3 md:pt-0 border-t md:border-t-0 border-slate-100 min-w-0">
                    <!-- Progress Bar -->
                    <div class="w-full sm:w-36 space-y-1">
                        <div class="flex items-center justify-between text-xs font-mono">
                            <span class="text-[10px] text-slate-400 font-bold uppercase">Progress</span>
                            <span class="font-bold text-slate-800">{{ $project->progress_percent }}%</span>
                        </div>
                        <div class="w-full bg-slate-100 h-2 rounded-full overflow-hidden">
                            <div class="h-full rounded-full bg-[#E4262A]" style="width: {{ $project->progress_percent }}%"></div>
                        </div>
                    </div>

                    <!-- Deadline & Actions -->
                    <div class="flex items-center justify-between sm:justify-end gap-3">
                        <div class="text-left sm:text-right font-mono text-xs">
                            <span class="text-[10px] uppercase font-bold text-slate-400 block">Deadline</span>
                            <span class="{{ $project->isOverdue() ? 'text-red-600 font-extrabold' : 'text-slate-700' }} whitespace-nowrap">
                                {{ $project->deadline ? $project->deadline->format('M d, Y') : 'No target' }}
                            </span>
                        </div>

                        <div class="flex items-center gap-2">
                            <a href="{{ route('tasktracker.my-tasks', ['project_id' => $project->id]) }}" 
                               class="px-3 py-2 sm:py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all min-h-[38px] sm:min-h-0 flex items-center justify-center">
                                Tasks
                            </a>
                            <a href="{{ route('tasktracker.projects.show', $project) }}" 
                               class="px-3.5 py-2 sm:py-1.5 rounded-xl bg-slate-900 hover:bg-black text-white text-xs font-bold transition-all min-h-[38px] sm:min-h-0 flex items-center justify-center">
                                View
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="bg-white p-12 text-center rounded-2xl border border-slate-200 text-slate-400 text-xs">
                <x-icon name="folder-kanban" class="w-10 h-10 mx-auto mb-2 text-slate-300" />
                <p class="font-bold text-slate-700 text-sm">No projects found</p>
                <p class="mt-1">Try clearing filters or check back later.</p>
            </div>
        @endforelse
    </div>

    <!-- Responsive Pagination -->
    <div class="mt-4 pt-2">
        {{ $projects->links() }}
    </div>
</div>
@endsection
