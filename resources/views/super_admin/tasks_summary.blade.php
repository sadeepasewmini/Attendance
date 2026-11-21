<x-app-layout>
    <x-slot name="header">Task Tracker Summary &bull; INSCRIPT</x-slot>

<div class="space-y-6 w-full max-w-full overflow-hidden min-w-0">

    <!-- 1. HEADER -->
    <div class="bg-white rounded-2xl border border-[#DDE4E9] p-5 sm:p-6 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1.5 flex-wrap">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-[#032E42] text-white">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                    <span>Project &amp; Task Oversight &bull; Read-Only</span>
                </span>
                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-slate-100 text-slate-700 border border-slate-200">
                    <x-icon name="check-square" class="w-3 h-3 text-slate-500" />
                    <span>Summary Mode</span>
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-black text-[#16232B] tracking-tight font-display">
                Task Tracker Summary
            </h1>
            <p class="text-xs text-[#4B5C66] mt-0.5">
                Executive task fulfillment rates, milestone completion metrics, and overdue item tracking.
            </p>
        </div>

        <!-- Filter Form -->
        <form method="GET" action="{{ route('super_admin.tasks.summary') }}" class="flex flex-wrap items-center gap-2.5 shrink-0">
            <select name="status" 
                    onchange="this.form.submit()" 
                    class="bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl px-3 py-2 text-xs font-bold text-[#16232B] focus:outline-hidden cursor-pointer">
                <option value="">All Statuses</option>
                <option value="todo" {{ request('status') === 'todo' ? 'selected' : '' }}>To Do</option>
                <option value="in_progress" {{ request('status') === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                <option value="review" {{ request('status') === 'review' ? 'selected' : '' }}>In Review</option>
                <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
            </select>

            <select name="priority" 
                    onchange="this.form.submit()" 
                    class="bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl px-3 py-2 text-xs font-bold text-[#16232B] focus:outline-hidden cursor-pointer">
                <option value="">All Priorities</option>
                <option value="urgent" {{ request('priority') === 'urgent' ? 'selected' : '' }}>Urgent</option>
                <option value="high" {{ request('priority') === 'high' ? 'selected' : '' }}>High</option>
                <option value="medium" {{ request('priority') === 'medium' ? 'selected' : '' }}>Medium</option>
                <option value="low" {{ request('priority') === 'low' ? 'selected' : '' }}>Low</option>
            </select>

            <div class="relative">
                <input type="text" 
                       name="search" 
                       value="{{ request('search') }}" 
                       placeholder="Search title, code..." 
                       class="bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl pl-8 pr-3 py-2 text-xs font-bold text-[#16232B] placeholder:text-[#4B5C66]/60 focus:bg-white focus:outline-hidden">
                <x-icon name="search" class="w-3.5 h-3.5 text-[#4B5C66] absolute left-2.5 top-1/2 -translate-y-1/2" />
            </div>

            @if(request()->hasAny(['status', 'priority', 'search']))
                <a href="{{ route('super_admin.tasks.summary') }}" 
                   class="px-2.5 py-2 rounded-xl text-xs font-bold text-[#C71D21] hover:bg-rose-50 border border-rose-200 transition-colors">
                    Reset
                </a>
            @endif
        </form>
    </div>

    <!-- 2. TASK KPIS -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5 sm:gap-4">
        
        <!-- Total Tasks -->
        <div class="bg-white rounded-2xl p-4 border border-[#DDE4E9] shadow-xs">
            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Total Tasks</span>
            <div class="text-2xl font-black text-[#16232B] mt-1">{{ $totalTasks }}</div>
            <div class="text-[10px] text-slate-400 mt-0.5">Logged across projects</div>
        </div>

        <!-- Active Tasks -->
        <div class="bg-white rounded-2xl p-4 border border-[#DDE4E9] shadow-xs">
            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Active Tasks</span>
            <div class="text-2xl font-black text-blue-600 mt-1">{{ $activeTasks }}</div>
            <div class="text-[10px] text-slate-400 mt-0.5">Currently open</div>
        </div>

        <!-- Completed Tasks -->
        <div class="bg-white rounded-2xl p-4 border border-[#DDE4E9] shadow-xs">
            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Completed Tasks</span>
            <div class="text-2xl font-black text-emerald-600 mt-1">{{ $completedTasks }}</div>
            <div class="text-[10px] text-emerald-600 font-bold mt-0.5">{{ $taskProgress }}% completion rate</div>
        </div>

        <!-- Pending Tasks -->
        <div class="bg-white rounded-2xl p-4 border border-[#DDE4E9] shadow-xs">
            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Pending / In Progress</span>
            <div class="text-2xl font-black text-amber-600 mt-1">{{ $pendingTasks }}</div>
            <div class="text-[10px] text-slate-400 mt-0.5">Work in pipeline</div>
        </div>

        <!-- Overdue Tasks -->
        <div class="bg-white rounded-2xl p-4 border border-[#DDE4E9] shadow-xs col-span-2 sm:col-span-1">
            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Overdue Tasks</span>
            <div class="text-2xl font-black text-[#C71D21] mt-1">{{ $overdueTasks }}</div>
            <div class="text-[10px] text-[#C71D21] font-bold mt-0.5">Past target deadline</div>
        </div>

    </div>

    <!-- 3. READ-ONLY TASK REGISTRY TABLE -->
    <div class="bg-white rounded-2xl border border-[#DDE4E9] shadow-xs overflow-hidden">
        
        <div class="px-5 py-3.5 bg-[#F4F6F8]/70 border-b border-[#DDE4E9] flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-[#032E42]"></span>
                <span class="text-xs font-bold text-[#16232B]">
                    Task Register &bull; {{ $tasks->total() }} Tasks Found
                </span>
            </div>
            <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider bg-slate-100 px-2 py-0.5 rounded">
                Summary View
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#F8FAFC] border-b border-[#DDE4E9] text-[10px] font-black uppercase text-[#4B5C66] tracking-wider">
                    <tr>
                        <th class="py-3 px-4">Task</th>
                        <th class="py-3 px-3">Project</th>
                        <th class="py-3 px-3">Assignee</th>
                        <th class="py-3 px-3 text-center">Priority</th>
                        <th class="py-3 px-3">Due Date</th>
                        <th class="py-3 px-4 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($tasks as $t)
                        @php
                            $isOverdue = $t->due_date && \Carbon\Carbon::parse($t->due_date)->isPast() && $t->status !== 'completed';
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3 px-4">
                                <div class="font-bold text-[#16232B]">{{ $t->title }}</div>
                                <div class="text-[10px] text-slate-400 font-mono">{{ $t->task_code ?? 'TASK-'.$t->id }}</div>
                            </td>
                            <td class="py-3 px-3 font-semibold text-slate-700">
                                {{ $t->project?->name ?? 'General' }}
                            </td>
                            <td class="py-3 px-3 font-medium text-[#16232B]">
                                {{ $t->assignee?->name ?? 'Unassigned' }}
                            </td>
                            <td class="py-3 px-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider {{ $t->priority === 'urgent' ? 'bg-rose-100 text-[#C71D21]' : ($t->priority === 'high' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600') }}">
                                    {{ ucfirst($t->priority ?? 'Normal') }}
                                </span>
                            </td>
                            <td class="py-3 px-3 font-mono text-[11px]">
                                @if($t->due_date)
                                    <span class="{{ $isOverdue ? 'text-[#C71D21] font-bold' : 'text-slate-600' }}">
                                        {{ \Carbon\Carbon::parse($t->due_date)->format('M d, Y') }}
                                        @if($isOverdue)
                                            <span class="block text-[9px] uppercase font-black">Overdue</span>
                                        @endif
                                    </span>
                                @else
                                    <span class="text-slate-400 italic">No deadline</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider {{ $t->status === 'completed' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($t->status === 'in_progress' ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-slate-100 text-slate-600 border border-slate-200') }}">
                                    {{ str_replace('_', ' ', ucfirst($t->status)) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-8 text-xs text-slate-400">
                                No task items matching the selected filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($tasks->hasPages())
            <div class="p-4 border-t border-[#DDE4E9]">
                {{ $tasks->links() }}
            </div>
        @endif

    </div>

</div>
</x-app-layout>
