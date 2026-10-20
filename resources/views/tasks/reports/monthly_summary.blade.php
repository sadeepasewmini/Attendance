@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header & Action Ribbon -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">
                <span>Task Tracker & Projects</span>
                <span>&bull;</span>
                <span class="text-[#E4262A] font-extrabold">EXECUTIVE LEDGER</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2.5">
                <x-icon name="table-2" class="w-6 h-6 text-[#E4262A]" />
                <span>Monthly Project Summary</span>
            </h1>
            <p class="text-xs text-slate-500 mt-1">
                Spreadsheet-style operational summary comparing active projects, deliverables, and completion rates across all employees in one view.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('tasktracker.reports') }}" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50 transition-colors flex items-center gap-1.5">
                <x-icon name="chart-pie" class="w-4 h-4 text-slate-500" />
                <span>Analytics Charts</span>
            </a>
            <button onclick="window.print()" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50 transition-colors flex items-center gap-1.5 cursor-pointer">
                <x-icon name="printer" class="w-4 h-4 text-slate-500" />
                <span>Print Ledger</span>
            </button>
            <a href="{{ route('tasktracker.reports.monthly-summary-export', request()->all()) }}" 
               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-slate-900 hover:bg-black text-white text-xs font-bold transition-all shadow-xs cursor-pointer">
                <x-icon name="download" class="w-4 h-4 text-white" />
                <span>Export CSV Report</span>
            </a>
        </div>
    </div>

    <!-- KPI Metric Summary Tiles -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5">
        <div class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-xs">
            <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider block">Total Employees</span>
            <span class="text-2xl font-black text-slate-900 font-mono mt-1 block">{{ count($summary['rows']) }}</span>
            <span class="text-[10px] text-slate-400 mt-0.5 block">Staff tracked in ledger</span>
        </div>

        <div class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-xs">
            <span class="text-[11px] font-bold text-purple-600 uppercase tracking-wider block">Active Projects</span>
            <span class="text-2xl font-black text-purple-900 font-mono mt-1 block">{{ $summary['totals']['active_projects'] }}</span>
            <span class="text-[10px] text-purple-600/70 mt-0.5 block">Engagements assigned</span>
        </div>

        <div class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-xs">
            <span class="text-[11px] font-bold text-blue-600 uppercase tracking-wider block">Total Period Tasks</span>
            <span class="text-2xl font-black text-blue-900 font-mono mt-1 block">{{ $summary['totals']['total_tasks'] }}</span>
            <span class="text-[10px] text-blue-600/70 mt-0.5 block">Delivered or active</span>
        </div>

        <div class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-xs">
            <span class="text-[11px] font-bold text-emerald-600 uppercase tracking-wider block">Completed Tasks</span>
            <span class="text-2xl font-black text-emerald-900 font-mono mt-1 block">{{ $summary['totals']['completed_tasks'] }}</span>
            <span class="text-[10px] text-emerald-600/70 mt-0.5 block">Finished during period</span>
        </div>

        <div class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-xs col-span-2 sm:col-span-1">
            <span class="text-[11px] font-bold text-red-600 uppercase tracking-wider block">Org Completion Rate</span>
            <span class="text-2xl font-black text-[#E4262A] font-mono mt-1 block">{{ $summary['totals']['completion_rate'] }}%</span>
            <div class="w-full bg-slate-100 h-1.5 rounded-full overflow-hidden mt-1.5">
                <div class="bg-[#E4262A] h-full rounded-full" style="width: {{ $summary['totals']['completion_rate'] }}%"></div>
            </div>
        </div>
    </div>

    <!-- Filter Toolbar -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
        <form method="GET" action="{{ route('tasktracker.reports.monthly-summary') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
            <div>
                <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">Reporting Month</label>
                <input type="month" name="month" value="{{ $summary['reporting_month'] }}" 
                       class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 font-semibold focus:bg-white focus:ring-2 focus:ring-[#E4262A] outline-none">
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">Project Filter</label>
                <select name="project_id" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 font-semibold focus:bg-white focus:ring-2 focus:ring-[#E4262A] outline-none">
                    <option value="">All Projects</option>
                    @foreach($projects as $p)
                        <option value="{{ $p->id }}" {{ ($filters['project_id'] ?? '') == $p->id ? 'selected' : '' }}>
                            {{ $p->code }} - {{ $p->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">Search Employee</label>
                <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Name or Employee ID..."
                       class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 font-medium focus:bg-white focus:ring-2 focus:ring-[#E4262A] outline-none">
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-[#E4262A] hover:bg-[#C91F23] text-white rounded-xl text-xs font-bold transition-all shadow-xs cursor-pointer text-center">
                    Filter Ledger
                </button>
                @if(!empty($filters['month']) || !empty($filters['project_id']) || !empty($filters['search']))
                    <a href="{{ route('tasktracker.reports.monthly-summary') }}" class="p-2 text-slate-400 hover:text-red-500 rounded-xl hover:bg-red-50 transition-colors" title="Reset Filters">
                        <x-icon name="x" class="w-4 h-4" />
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Spreadsheet-Style Main Ledger Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-gradient-to-r from-slate-50 via-white to-slate-50">
            <div>
                <h3 class="text-base font-black text-slate-900 tracking-tight flex items-center gap-2">
                    <span>Employee Project & Task Performance Matrix</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-slate-100 text-slate-700 border border-slate-200">
                        {{ \Carbon\Carbon::parse($summary['reporting_month'].'-01')->format('F Y') }}
                    </span>
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    Completed tasks reflect period milestones; active, pending, and overdue metrics reflect live operational status.
                </p>
            </div>
            <span class="text-xs text-slate-400 font-mono">{{ count($summary['rows']) }} employees displayed</span>
        </div>

        <div class="overflow-x-auto max-h-[700px]">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="sticky top-0 z-10 bg-slate-100 text-slate-600 font-black uppercase tracking-wider text-[11px] border-b border-slate-200 shadow-2xs">
                    <tr>
                        <th class="px-5 py-3.5 whitespace-nowrap bg-slate-100">Employee</th>
                        <th class="px-3 py-3.5 text-center whitespace-nowrap bg-slate-100">Active Projects</th>
                        <th class="px-3 py-3.5 text-center whitespace-nowrap bg-slate-100">Total Tasks</th>
                        <th class="px-3 py-3.5 text-center whitespace-nowrap bg-emerald-50 text-emerald-800 border-x border-emerald-100">Completed</th>
                        <th class="px-3 py-3.5 text-center whitespace-nowrap bg-slate-100">In Progress</th>
                        <th class="px-3 py-3.5 text-center whitespace-nowrap bg-slate-100">Pending</th>
                        <th class="px-3 py-3.5 text-center whitespace-nowrap bg-red-50 text-red-800 border-x border-red-100">Overdue</th>
                        <th class="px-3 py-3.5 text-center whitespace-nowrap bg-amber-50 text-amber-800 border-r border-amber-100">Blocked</th>
                        <th class="px-3 py-3.5 text-center whitespace-nowrap bg-purple-50 text-purple-800 border-r border-purple-100">Pending Review</th>
                        <th class="px-4 py-3.5 text-center whitespace-nowrap bg-slate-100">Completion Rate</th>
                        <th class="px-4 py-3.5 text-center whitespace-nowrap bg-slate-100">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($summary['rows'] as $row)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <!-- Employee Info -->
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl bg-slate-100 border border-slate-200 flex items-center justify-center font-bold text-slate-700 shrink-0 text-xs">
                                        {{ substr($row['employee']->full_name, 0, 2) }}
                                    </div>
                                    <div>
                                        <div class="font-bold text-slate-900">{{ $row['employee']->full_name }}</div>
                                        <div class="text-[10px] text-slate-400 font-mono">{{ $row['employee']->employee_id }}</div>
                                    </div>
                                </div>
                            </td>

                            <!-- Active Projects -->
                            <td class="px-3 py-3.5 text-center font-mono font-bold whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-lg bg-slate-100 text-slate-700 text-xs">
                                    {{ $row['active_projects'] }}
                                </span>
                            </td>

                            <!-- Total Tasks -->
                            <td class="px-3 py-3.5 text-center font-mono font-bold whitespace-nowrap text-slate-900">
                                {{ $row['total_tasks'] }}
                            </td>

                            <!-- Completed -->
                            <td class="px-3 py-3.5 text-center font-mono font-bold whitespace-nowrap bg-emerald-50/40 text-emerald-700 border-x border-emerald-100/60">
                                <span class="px-2.5 py-0.5 rounded-full text-xs bg-emerald-100 text-emerald-800 font-extrabold">
                                    {{ $row['completed_tasks'] }}
                                </span>
                            </td>

                            <!-- In Progress -->
                            <td class="px-3 py-3.5 text-center font-mono font-bold whitespace-nowrap text-blue-700">
                                {{ $row['in_progress'] }}
                            </td>

                            <!-- Pending -->
                            <td class="px-3 py-3.5 text-center font-mono whitespace-nowrap text-slate-600">
                                {{ $row['pending_tasks'] }}
                            </td>

                            <!-- Overdue -->
                            <td class="px-3 py-3.5 text-center font-mono font-bold whitespace-nowrap bg-red-50/40 border-x border-red-100/60">
                                @if($row['overdue_tasks'] > 0)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs bg-red-100 text-red-800 font-extrabold animate-pulse">
                                        <x-icon name="alert-circle" class="w-3 h-3 text-red-600" />
                                        {{ $row['overdue_tasks'] }}
                                    </span>
                                @else
                                    <span class="text-slate-300">0</span>
                                @endif
                            </td>

                            <!-- Blocked -->
                            <td class="px-3 py-3.5 text-center font-mono font-bold whitespace-nowrap bg-amber-50/40 border-r border-amber-100/60">
                                @if($row['blocked_tasks'] > 0)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs bg-amber-100 text-amber-800 font-extrabold">
                                        <x-icon name="alert-triangle" class="w-3 h-3 text-amber-600" />
                                        {{ $row['blocked_tasks'] }}
                                    </span>
                                @else
                                    <span class="text-slate-300">0</span>
                                @endif
                            </td>

                            <!-- Pending Reviews -->
                            <td class="px-3 py-3.5 text-center font-mono font-bold whitespace-nowrap bg-purple-50/40 border-r border-purple-100/60">
                                @if($row['pending_reviews'] > 0)
                                    <span class="px-2.5 py-0.5 rounded-full text-xs bg-purple-100 text-purple-800 font-extrabold">
                                        {{ $row['pending_reviews'] }}
                                    </span>
                                @else
                                    <span class="text-slate-300">0</span>
                                @endif
                            </td>

                            <!-- Completion Rate -->
                            <td class="px-4 py-3.5 whitespace-nowrap text-center">
                                <div class="inline-flex flex-col items-center gap-1 w-24">
                                    <span class="font-mono font-black text-xs text-slate-800">{{ $row['completion_rate'] }}%</span>
                                    <div class="w-full bg-slate-200 h-1.5 rounded-full overflow-hidden">
                                        <div class="bg-[#E4262A] h-full rounded-full" style="width: {{ $row['completion_rate'] }}%"></div>
                                    </div>
                                </div>
                            </td>

                            <!-- Actions -->
                            <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                <div class="flex items-center justify-center gap-1">
                                    <a href="{{ route('tasktracker.tasks.index', ['assigned_to' => $row['employee']->id]) }}" 
                                       class="p-1.5 rounded-lg text-slate-500 hover:text-[#E4262A] hover:bg-red-50 transition-colors"
                                       title="View Assigned Tasks">
                                        <x-icon name="check-square" class="w-4 h-4" />
                                    </a>
                                    <a href="{{ route('tasktracker.workload', ['employee_id' => $row['employee']->id]) }}" 
                                       class="p-1.5 rounded-lg text-slate-500 hover:text-blue-600 hover:bg-blue-50 transition-colors"
                                       title="View Workload Details">
                                        <x-icon name="user-check" class="w-4 h-4" />
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center py-10 text-slate-400 text-xs">
                                No employees found matching the search or project filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>

                <!-- Table Summary Footer (Organization Totals) -->
                <tfoot class="sticky bottom-0 z-10 bg-slate-200/90 text-slate-900 font-black border-t-2 border-slate-300 backdrop-blur-xs shadow-md">
                    <tr>
                        <td class="px-5 py-4 uppercase tracking-wider text-xs">
                            <span class="font-extrabold text-slate-800">ORGANIZATION TOTALS</span>
                        </td>
                        <td class="px-3 py-4 text-center font-mono text-xs">
                            {{ $summary['totals']['active_projects'] }}
                        </td>
                        <td class="px-3 py-4 text-center font-mono text-xs">
                            {{ $summary['totals']['total_tasks'] }}
                        </td>
                        <td class="px-3 py-4 text-center font-mono text-xs bg-emerald-100/60 text-emerald-900 border-x border-emerald-200">
                            {{ $summary['totals']['completed_tasks'] }}
                        </td>
                        <td class="px-3 py-4 text-center font-mono text-xs text-blue-900">
                            {{ $summary['totals']['in_progress'] }}
                        </td>
                        <td class="px-3 py-4 text-center font-mono text-xs">
                            {{ $summary['totals']['pending_tasks'] }}
                        </td>
                        <td class="px-3 py-4 text-center font-mono text-xs bg-red-100/60 text-red-900 border-x border-red-200">
                            {{ $summary['totals']['overdue_tasks'] }}
                        </td>
                        <td class="px-3 py-4 text-center font-mono text-xs bg-amber-100/60 text-amber-900 border-r border-amber-200">
                            {{ $summary['totals']['blocked_tasks'] }}
                        </td>
                        <td class="px-3 py-4 text-center font-mono text-xs bg-purple-100/60 text-purple-900 border-r border-purple-200">
                            {{ $summary['totals']['pending_reviews'] }}
                        </td>
                        <td class="px-4 py-4 text-center font-mono text-xs text-[#E4262A] font-black">
                            {{ $summary['totals']['completion_rate'] }}%
                        </td>
                        <td class="px-4 py-4 text-center text-[10px] text-slate-500 uppercase">
                            Summary
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
