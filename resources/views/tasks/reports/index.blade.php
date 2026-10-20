@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header & Export Action -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">
                <span>Task Tracker & Projects</span>
                <span>&bull;</span>
                <span class="text-[#E4262A] font-extrabold">REPORTING & ANALYTICS</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2.5">
                <x-icon name="chart-pie" class="w-6 h-6 text-[#E4262A]" />
                <span>Task & Project Analytics</span>
            </h1>
            <p class="text-xs text-slate-500 mt-1">
                Evaluate delivery rates, deadline compliance, and resource distribution.
            </p>
        </div>

        <a href="{{ route('tasktracker.reports.export', request()->all()) }}" 
           class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-black text-white text-xs font-bold transition-all shadow-xs shrink-0 cursor-pointer">
            <x-icon name="download" class="w-4 h-4 text-white" />
            <span>Export CSV Report</span>
        </a>
    </div>

    <!-- Filters Bar -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
        <form method="GET" action="{{ route('tasktracker.reports') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <!-- Project -->
            <div>
                <label class="block text-[10px] font-extrabold uppercase text-slate-400 mb-1">Project</label>
                <select name="project_id" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white text-slate-700 outline-none">
                    <option value="">All Projects</option>
                    @foreach($projects as $p)
                        <option value="{{ $p->id }}" {{ ($filters['project_id'] ?? '') == $p->id ? 'selected' : '' }}>
                            {{ $p->code }} - {{ $p->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Employee -->
            <div>
                <label class="block text-[10px] font-extrabold uppercase text-slate-400 mb-1">Employee</label>
                <select name="employee_id" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white text-slate-700 outline-none">
                    <option value="">All Employees</option>
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}" {{ ($filters['employee_id'] ?? '') == $emp->id ? 'selected' : '' }}>
                            {{ $emp->full_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Status -->
            <div>
                <label class="block text-[10px] font-extrabold uppercase text-slate-400 mb-1">Status</label>
                <select name="status" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white text-slate-700 outline-none">
                    <option value="">All Statuses</option>
                    <option value="to_do" {{ ($filters['status'] ?? '') === 'to_do' ? 'selected' : '' }}>To Do</option>
                    <option value="in_progress" {{ ($filters['status'] ?? '') === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                    <option value="blocked" {{ ($filters['status'] ?? '') === 'blocked' ? 'selected' : '' }}>Blocked</option>
                    <option value="in_review" {{ ($filters['status'] ?? '') === 'in_review' ? 'selected' : '' }}>In Review</option>
                    <option value="completed" {{ ($filters['status'] ?? '') === 'completed' ? 'selected' : '' }}>Completed</option>
                </select>
            </div>

            <!-- Priority -->
            <div>
                <label class="block text-[10px] font-extrabold uppercase text-slate-400 mb-1">Priority</label>
                <select name="priority" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white text-slate-700 outline-none">
                    <option value="">All Priorities</option>
                    <option value="urgent" {{ ($filters['priority'] ?? '') === 'urgent' ? 'selected' : '' }}>Urgent</option>
                    <option value="high" {{ ($filters['priority'] ?? '') === 'high' ? 'selected' : '' }}>High</option>
                    <option value="medium" {{ ($filters['priority'] ?? '') === 'medium' ? 'selected' : '' }}>Medium</option>
                    <option value="low" {{ ($filters['priority'] ?? '') === 'low' ? 'selected' : '' }}>Low</option>
                </select>
            </div>

            <!-- Date From -->
            <div>
                <label class="block text-[10px] font-extrabold uppercase text-slate-400 mb-1">Due Date From</label>
                <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" onchange="this.form.submit()" 
                       class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-mono outline-none">
            </div>

            <!-- Date To -->
            <div>
                <label class="block text-[10px] font-extrabold uppercase text-slate-400 mb-1">Due Date To</label>
                <div class="flex items-center gap-1.5">
                    <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" onchange="this.form.submit()" 
                           class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-mono outline-none">
                    @if(request()->hasAny(['project_id', 'employee_id', 'status', 'priority', 'date_from', 'date_to']))
                        <a href="{{ route('tasktracker.reports') }}" class="p-2 text-slate-400 hover:text-red-500 rounded-lg hover:bg-red-50" title="Reset Filters">
                            <x-icon name="x" class="w-4 h-4" />
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    <!-- Summary Metrics Grid -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        <div class="p-4 bg-white rounded-xl border border-slate-200/80 shadow-xs">
            <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 block mb-1">Total Tasks</span>
            <span class="text-xl font-black font-mono text-slate-900">{{ $metrics['total_tasks'] }}</span>
        </div>
        <div class="p-4 bg-white rounded-xl border border-slate-200/80 shadow-xs">
            <span class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-600 block mb-1">Completed</span>
            <span class="text-xl font-black font-mono text-emerald-700">{{ $metrics['completed_tasks'] }}</span>
        </div>
        <div class="p-4 bg-white rounded-xl border border-slate-200/80 shadow-xs">
            <span class="text-[10px] font-extrabold uppercase tracking-wider text-blue-600 block mb-1">In Progress</span>
            <span class="text-xl font-black font-mono text-blue-700">{{ $metrics['in_progress_tasks'] }}</span>
        </div>
        <div class="p-4 bg-white rounded-xl border border-slate-200/80 shadow-xs">
            <span class="text-[10px] font-extrabold uppercase tracking-wider text-red-600 block mb-1">Overdue</span>
            <span class="text-xl font-black font-mono text-red-700">{{ $metrics['overdue_tasks'] }}</span>
        </div>
        <div class="p-4 bg-white rounded-xl border border-slate-200/80 shadow-xs">
            <span class="text-[10px] font-extrabold uppercase tracking-wider text-orange-600 block mb-1">Waiting Review</span>
            <span class="text-xl font-black font-mono text-orange-700">{{ $metrics['in_review_tasks'] }}</span>
        </div>
        <div class="p-4 bg-slate-900 text-white rounded-xl shadow-xs">
            <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-300 block mb-1">Completion Rate</span>
            <span class="text-xl font-black font-mono text-emerald-400">{{ $metrics['completion_rate'] }}%</span>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 mb-3">Task Status Breakdown</h3>
            <div class="h-52 relative">
                <canvas id="reportStatusChart"></canvas>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 mb-3">Task Priority Breakdown</h3>
            <div class="h-52 relative">
                <canvas id="reportPriorityChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Filtered Records Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-4 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-700">Detailed Filtered Tasks</h3>
            <span class="text-xs font-mono text-slate-400">{{ $tasks->total() }} Records</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700">
                <thead class="bg-slate-50 border-b border-slate-200 text-[10px] uppercase font-extrabold tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Task ID</th>
                        <th class="px-4 py-3">Title</th>
                        <th class="px-4 py-3">Project</th>
                        <th class="px-4 py-3">Assignee</th>
                        <th class="px-4 py-3">Priority</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Estimated</th>
                        <th class="px-4 py-3">Due Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($tasks as $t)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-4 py-3 font-mono font-bold text-slate-900 whitespace-nowrap">
                                <a href="{{ route('tasktracker.tasks.show', $t) }}" class="hover:text-[#E4262A]">
                                    {{ $t->task_code }}
                                </a>
                            </td>
                            <td class="px-4 py-3 font-semibold text-slate-900 max-w-xs truncate">
                                {{ $t->title }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-600">
                                {{ $t->project?->code ?? 'N/A' }} - {{ $t->project?->name ?? 'Project' }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                {{ $t->assignee?->full_name ?? 'Unassigned' }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border {{ $t->priority_badge_color }}">
                                    {{ ucfirst($t->priority) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border {{ $t->status_badge_color }}">
                                    {{ $t->status_label }}
                                </span>
                            </td>
                            <td class="px-4 py-3 font-mono text-[11px] whitespace-nowrap">
                                {{ $t->estimated_hours }}h
                            </td>
                            <td class="px-4 py-3 font-mono text-[11px] whitespace-nowrap {{ $t->isOverdue() ? 'text-red-600 font-bold' : '' }}">
                                {{ $t->due_date ? $t->due_date->format('Y-m-d') : 'None' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-8 text-slate-400 text-xs">
                                No records match the selected filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($tasks->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $tasks->links() }}
            </div>
        @endif
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const statusData = @json($chartData['status']);
        const priorityData = @json($chartData['priority']);

        const statusCtx = document.getElementById('reportStatusChart')?.getContext('2d');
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
                        backgroundColor: ['#94A3B8', '#6366F1', '#3B82F6', '#EF4444', '#F59E0B', '#10B981'],
                        borderWidth: 2,
                        borderColor: '#FFFFFF'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } } },
                    cutout: '65%'
                }
            });
        }

        const priorityCtx = document.getElementById('reportPriorityChart')?.getContext('2d');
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
                    plugins: { legend: { display: false } },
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
