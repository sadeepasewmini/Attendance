@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <x-page-banner
        title="My Active Projects"
        subtitle="Projects you are actively contributing to as a Project Leader or Team Member."
        icon="folder-kanban"
        badge="Personal Workspace • MULTI-PROJECT PARTICIPATION"
    >
        <x-slot:actions>
            <a href="{{ route('tasktracker.my-tasks') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-[#E4262A] text-xs font-black shadow-md shadow-black/10 transition-all duration-200 hover:scale-105 active:scale-95 border border-white/80 shrink-0 cursor-pointer">
                <x-icon name="check-square" class="w-3.5 h-3.5 text-[#E4262A]" />
                <span>Go to My Tasks Board</span>
            </a>
        </x-slot:actions>
    </x-page-banner>

    <!-- Projects Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($projects as $project)
            @php
                $isLeader = auth()->user()->employee && $project->leader_id === auth()->user()->employee->id;
                $myTasksInProject = auth()->user()->employee 
                    ? $project->tasks->where('assigned_to', auth()->user()->employee->id)
                    : collect();
            @endphp
            <div class="bg-white rounded-2xl border border-slate-200/80 hover:border-slate-300 shadow-xs hover:shadow-md transition-all p-5 flex flex-col justify-between group">
                <div>
                    <!-- Header: Code, Badges, Role -->
                    <div class="flex items-start justify-between gap-2 mb-3">
                        <div class="flex items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded text-[10px] font-black font-mono bg-slate-100 text-slate-700">
                                {{ $project->code }}
                            </span>
                            @if($isLeader)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-purple-50 text-purple-700 border border-purple-200">
                                    ★ Project Leader
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">
                                    Member
                                </span>
                            @endif
                        </div>

                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border {{ $project->status_badge_color }}">
                            {{ ucfirst(str_replace('_', ' ', $project->status)) }}
                        </span>
                    </div>

                    <!-- Project Title -->
                    <a href="{{ route('tasktracker.projects.show', $project) }}" class="text-base font-extrabold text-slate-900 group-hover:text-[#E4262A] transition-colors block mb-2">
                        {{ $project->name }}
                    </a>

                    @if($project->description)
                        <p class="text-xs text-slate-500 line-clamp-2 mb-4 leading-relaxed">{{ $project->description }}</p>
                    @endif

                    <!-- My Assigned Tasks in this project pill -->
                    <div class="mb-4 p-2.5 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-between text-xs">
                        <span class="text-slate-600 font-medium">My Assigned Tasks:</span>
                        <span class="font-mono font-bold text-slate-900 bg-white px-2 py-0.5 rounded-md border border-slate-200">
                            {{ $myTasksInProject->count() }} {{ \Illuminate\Support\Str::plural('task', $myTasksInProject->count()) }}
                        </span>
                    </div>

                    <!-- Progress Bar -->
                    <div class="space-y-1.5 mb-4">
                        <div class="flex items-center justify-between text-xs font-mono">
                            <span class="text-slate-400 text-[11px] uppercase font-bold">Overall Delivery</span>
                            <span class="font-bold text-slate-800">{{ $project->progress_percent }}%</span>
                        </div>
                        <div class="w-full bg-slate-100 h-2 rounded-full overflow-hidden">
                            <div class="bg-[#E4262A] h-full rounded-full transition-all duration-300" style="width: {{ $project->progress_percent }}%"></div>
                        </div>
                    </div>
                </div>

                <!-- Footer: Leader & Team Avatars -->
                <div class="pt-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                    <div class="flex items-center gap-1.5 truncate max-w-[150px]">
                        <span class="text-slate-400 text-[10px] uppercase font-bold">Leader:</span>
                        <span class="font-bold text-slate-700 truncate">{{ $project->leader?->full_name ?? 'None' }}</span>
                    </div>

                    <a href="{{ route('tasktracker.projects.show', $project) }}" class="text-xs font-bold text-[#E4262A] hover:underline flex items-center gap-1 shrink-0">
                        <span>Details</span>
                        <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                    </a>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white p-12 text-center rounded-2xl border border-slate-200 text-slate-400 text-xs">
                <x-icon name="folder-kanban" class="w-10 h-10 mx-auto mb-2 text-slate-300" />
                <p class="font-bold text-slate-700 text-sm">You are not assigned to any projects yet.</p>
                <p class="mt-1">When an administrator or project leader adds you, your projects will appear here.</p>
            </div>
        @endforelse
    </div>

    <div class="mt-4">
        {{ $projects->links() }}
    </div>
</div>
@endsection
