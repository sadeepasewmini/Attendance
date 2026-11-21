<x-app-layout>
    <x-slot name="header">Project Progress Summary &bull; INSCRIPT</x-slot>

<div class="space-y-6 w-full max-w-full overflow-hidden min-w-0">

    <!-- 1. HEADER -->
    <div class="bg-white rounded-2xl border border-[#DDE4E9] p-5 sm:p-6 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1.5 flex-wrap">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-[#032E42] text-white">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                    <span>Project Governance &bull; Read-Only</span>
                </span>
                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-slate-100 text-slate-700 border border-slate-200">
                    <x-icon name="folder-kanban" class="w-3 h-3 text-slate-500" />
                    <span>Progress Summary</span>
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-black text-[#16232B] tracking-tight font-display">
                Project Progress Summary
            </h1>
            <p class="text-xs text-[#4B5C66] mt-0.5">
                Executive portfolio progress, team leadership allocations, and task milestone execution rates.
            </p>
        </div>

        <!-- Filter Form -->
        <form method="GET" action="{{ route('super_admin.projects.summary') }}" class="flex flex-wrap items-center gap-2.5 shrink-0">
            <select name="status" 
                    onchange="this.form.submit()" 
                    class="bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl px-3 py-2 text-xs font-bold text-[#16232B] focus:outline-hidden cursor-pointer">
                <option value="">All Statuses</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="in_progress" {{ request('status') === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                <option value="on_hold" {{ request('status') === 'on_hold' ? 'selected' : '' }}>On Hold</option>
            </select>

            <div class="relative">
                <input type="text" 
                       name="search" 
                       value="{{ request('search') }}" 
                       placeholder="Search project..." 
                       class="bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl pl-8 pr-3 py-2 text-xs font-bold text-[#16232B] placeholder:text-[#4B5C66]/60 focus:bg-white focus:outline-hidden">
                <x-icon name="search" class="w-3.5 h-3.5 text-[#4B5C66] absolute left-2.5 top-1/2 -translate-y-1/2" />
            </div>

            @if(request()->hasAny(['status', 'search']))
                <a href="{{ route('super_admin.projects.summary') }}" 
                   class="px-2.5 py-2 rounded-xl text-xs font-bold text-[#C71D21] hover:bg-rose-50 border border-rose-200 transition-colors">
                    Reset
                </a>
            @endif
        </form>
    </div>

    <!-- 2. PROJECT KPIS -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5 sm:gap-4">
        
        <!-- Total Projects -->
        <div class="bg-white rounded-2xl p-4 border border-[#DDE4E9] shadow-xs">
            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Total Projects</span>
            <div class="text-2xl font-black text-[#16232B] mt-1">{{ $totalProjects }}</div>
            <div class="text-[10px] text-slate-400 mt-0.5">Corporate portfolio</div>
        </div>

        <!-- Active Projects -->
        <div class="bg-white rounded-2xl p-4 border border-[#DDE4E9] shadow-xs">
            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Active Projects</span>
            <div class="text-2xl font-black text-emerald-600 mt-1">{{ $activeProjects }}</div>
            <div class="text-[10px] text-slate-400 mt-0.5">Currently being executed</div>
        </div>

        <!-- Completed Projects -->
        <div class="bg-white rounded-2xl p-4 border border-[#DDE4E9] shadow-xs">
            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Completed Projects</span>
            <div class="text-2xl font-black text-blue-600 mt-1">{{ $completedProjects }}</div>
            <div class="text-[10px] text-slate-400 mt-0.5">Delivered milestones</div>
        </div>

        <!-- On Hold Projects -->
        <div class="bg-white rounded-2xl p-4 border border-[#DDE4E9] shadow-xs">
            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">On Hold / Paused</span>
            <div class="text-2xl font-black text-amber-600 mt-1">{{ $onHoldProjects }}</div>
            <div class="text-[10px] text-slate-400 mt-0.5">Pending resumption</div>
        </div>

    </div>

    <!-- 3. READ-ONLY PROJECTS GRID -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-6">
        @forelse($projects as $p)
            @php
                $tTotal = $p->tasks_count ?? 0;
                $tDone = $p->completed_tasks_count ?? 0;
                $progressPct = $tTotal > 0 ? round(($tDone / $tTotal) * 100, 1) : 0;
            @endphp
            <div class="bg-white rounded-2xl border border-[#DDE4E9] p-5 shadow-xs hover:border-[#032E42]/50 transition-all flex flex-col justify-between">
                <div>
                    <!-- Top Row: Code & Status -->
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <span class="text-[10px] font-mono font-bold text-[#032E42] bg-[#032E42]/10 px-2 py-0.5 rounded">
                            {{ $p->project_code ?? 'PRJ-'.$p->id }}
                        </span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider {{ $p->status === 'completed' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($p->status === 'active' || $p->status === 'in_progress' ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-slate-100 text-slate-600 border border-slate-200') }}">
                            {{ str_replace('_', ' ', ucfirst($p->status)) }}
                        </span>
                    </div>

                    <!-- Title & Description -->
                    <h3 class="text-sm font-bold text-[#16232B] line-clamp-1 mb-1">{{ $p->name }}</h3>
                    <p class="text-xs text-slate-500 line-clamp-2 mb-4">{{ $p->description ?: 'No project description provided.' }}</p>

                    <!-- Leadership & Team -->
                    <div class="text-xs space-y-1 mb-4">
                        <div class="flex items-center justify-between text-slate-600">
                            <span class="text-[11px] text-slate-400">Project Lead:</span>
                            <span class="font-bold text-[#16232B]">{{ $p->leader?->name ?? 'Unassigned' }}</span>
                        </div>
                        <div class="flex items-center justify-between text-slate-600">
                            <span class="text-[11px] text-slate-400">Team Size:</span>
                            <span class="font-bold text-[#16232B]">{{ $p->members->count() }} members</span>
                        </div>
                    </div>
                </div>

                <!-- Progress & Task Completion -->
                <div class="pt-3 border-t border-slate-100">
                    <div class="flex items-center justify-between text-xs mb-1.5">
                        <span class="text-[11px] font-bold text-slate-500">Tasks Complete:</span>
                        <span class="font-black text-[#16232B]">{{ $tDone }} / {{ $tTotal }} ({{ $progressPct }}%)</span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
                        <div class="h-full rounded-full {{ $progressPct >= 100 ? 'bg-emerald-500' : 'bg-[#032E42]' }}" style="width: {{ $progressPct }}%;"></div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white rounded-2xl border border-[#DDE4E9] p-12 text-center text-xs text-slate-400">
                No project records matching the filter criteria.
            </div>
        @endforelse
    </div>

    @if($projects->hasPages())
        <div class="bg-white rounded-2xl border border-[#DDE4E9] p-4 shadow-xs">
            {{ $projects->links() }}
        </div>
    @endif

</div>
</x-app-layout>
