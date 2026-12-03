@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <x-page-banner
        title="Projects Management"
        subtitle="Track organizational initiatives, assign project leaders, review weighted progress, and monitor delivery timelines."
        icon="folder-kanban"
        badge="Task Tracker & Projects • PROJECT REPOSITORY"
    >
        @if(auth()->user()->isAdmin())
            <x-slot:actions>
                <a href="{{ route('tasktracker.projects.create') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-[#E4262A] text-xs font-black shadow-md shadow-black/10 transition-all duration-200 hover:scale-105 active:scale-95 border border-white/80 shrink-0 cursor-pointer">
                    <x-icon name="plus" class="w-3.5 h-3.5 text-[#E4262A]" stroke-width="2.5" />
                    <span>Create New Project</span>
                </a>
            </x-slot:actions>
        @endif
    </x-page-banner>

    <!-- Filter & Search Toolbar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
        <form method="GET" action="{{ route('tasktracker.projects.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <!-- Search -->
            <div class="relative">
                <x-icon name="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search project name, code..." 
                       class="w-full pl-9 pr-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#E4262A] outline-none">
            </div>

            <!-- Status Filter -->
            <div>
                <select name="status" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white text-slate-700 focus:ring-2 focus:ring-[#E4262A] outline-none">
                    <option value="">All Statuses</option>
                    <option value="planning" {{ request('status') === 'planning' ? 'selected' : '' }}>Planning</option>
                    <option value="not_started" {{ request('status') === 'not_started' ? 'selected' : '' }}>Not Started</option>
                    <option value="in_progress" {{ request('status') === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                    <option value="on_hold" {{ request('status') === 'on_hold' ? 'selected' : '' }}>On Hold</option>
                    <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                    <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>

            <!-- Priority Filter -->
            <div>
                <select name="priority" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white text-slate-700 focus:ring-2 focus:ring-[#E4262A] outline-none">
                    <option value="">All Priorities</option>
                    <option value="urgent" {{ request('priority') === 'urgent' ? 'selected' : '' }}>Urgent</option>
                    <option value="high" {{ request('priority') === 'high' ? 'selected' : '' }}>High</option>
                    <option value="medium" {{ request('priority') === 'medium' ? 'selected' : '' }}>Medium</option>
                    <option value="low" {{ request('priority') === 'low' ? 'selected' : '' }}>Low</option>
                </select>
            </div>

            <!-- Active / Archived Toggle -->
            <div class="flex items-center gap-2">
                <select name="archived" onchange="this.form.submit()" class="flex-1 px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white text-slate-700 focus:ring-2 focus:ring-[#E4262A] outline-none">
                    <option value="0" {{ !request('archived') ? 'selected' : '' }}>Active Projects</option>
                    <option value="1" {{ request('archived') == '1' ? 'selected' : '' }}>Archived Projects</option>
                </select>

                @if(request()->hasAny(['search', 'status', 'priority', 'archived']))
                    <a href="{{ route('tasktracker.projects.index') }}" class="p-2 text-slate-400 hover:text-red-500 rounded-lg hover:bg-red-50" title="Reset Filters">
                        <x-icon name="x" class="w-4 h-4" />
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Projects Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($projects as $project)
            <div class="bg-white rounded-2xl border {{ $project->isOverdue() ? 'border-red-200 ring-1 ring-red-100' : 'border-slate-200/80' }} hover:border-slate-300 shadow-xs hover:shadow-md transition-all p-5 flex flex-col justify-between group">
                <div>
                    <!-- Top Info: Code, Priority, Status -->
                    <div class="flex items-start justify-between gap-2 mb-3">
                        <div class="flex items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded text-[10px] font-black font-mono bg-slate-100 text-slate-700">
                                {{ $project->code }}
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border {{ $project->priority_badge_color }}">
                                {{ ucfirst($project->priority) }}
                            </span>
                        </div>

                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border {{ $project->status_badge_color }}">
                            {{ ucfirst(str_replace('_', ' ', $project->status)) }}
                        </span>
                    </div>

                    <!-- Title -->
                    <a href="{{ route('tasktracker.projects.show', $project) }}" class="text-base font-extrabold text-slate-900 group-hover:text-[#E4262A] transition-colors block mb-2">
                        {{ $project->name }}
                    </a>

                    @if($project->description)
                        <p class="text-xs text-slate-500 line-clamp-2 mb-4 leading-relaxed">{{ $project->description }}</p>
                    @endif

                    <!-- Stats Row -->
                    <div class="grid grid-cols-2 gap-2 mb-4 p-2.5 rounded-xl bg-slate-50 border border-slate-100 text-xs">
                        <div>
                            <span class="text-slate-400 text-[10px] uppercase font-bold block">Tasks</span>
                            <span class="font-mono font-bold text-slate-800">
                                {{ $project->tasks->where('status', 'completed')->count() }}/{{ $project->tasks->count() }} completed
                            </span>
                        </div>
                        <div>
                            <span class="text-slate-400 text-[10px] uppercase font-bold block">Estimated</span>
                            <span class="font-mono font-bold text-slate-800">
                                {{ $project->estimated_total_hours }} hrs
                            </span>
                        </div>
                    </div>

                    <!-- Weighted Progress Bar -->
                    <div class="space-y-1.5 mb-4">
                        <div class="flex items-center justify-between text-xs font-mono">
                            <span class="text-slate-400 text-[11px] uppercase font-bold">Weighted Delivery</span>
                            <span class="font-bold text-slate-800">{{ $project->progress_percent }}%</span>
                        </div>
                        <div class="w-full bg-slate-100 h-2 rounded-full overflow-hidden">
                            <div class="bg-[#E4262A] h-full rounded-full transition-all duration-300" style="width: {{ $project->progress_percent }}%"></div>
                        </div>
                    </div>
                    <!-- Assigned Members -->
                    <div class="mb-3 flex flex-wrap items-center gap-1.5 text-[11px]" title="{{ $project->members->pluck('full_name')->implode(', ') ?: 'No assigned members' }}">
                        <span class="text-slate-400 text-[10px] uppercase font-bold shrink-0">Members ({{ $project->members->count() }}):</span>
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

                <!-- Footer: Leader & Deadline -->
                <div class="pt-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                    <div class="flex items-center gap-1.5 truncate max-w-[150px]">
                        <span class="text-slate-400 text-[10px] uppercase font-bold">Leader:</span>
                        <span class="font-bold text-slate-700 truncate">{{ $project->leader?->full_name ?? 'None' }}</span>
                    </div>

                    <div class="text-right font-mono text-[11px] {{ $project->isOverdue() ? 'text-red-600 font-bold' : '' }}">
                        {{ $project->deadline ? $project->deadline->format('M d, Y') : 'No deadline' }}
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white p-12 text-center rounded-2xl border border-slate-200 text-slate-400 text-xs">
                <x-icon name="folder-kanban" class="w-10 h-10 mx-auto mb-2 text-slate-300" />
                <p class="font-bold text-slate-700 text-sm">No projects found</p>
                <p class="mt-1">Try modifying search criteria or create a new project.</p>
            </div>
        @endforelse
    </div>

    <div class="mt-4">
        {{ $projects->links() }}
    </div>
</div>
@endsection
