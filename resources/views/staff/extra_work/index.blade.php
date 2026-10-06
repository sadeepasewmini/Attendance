<x-app-layout>
    <x-slot name="header">Staff &bull; Remote & Extra Work</x-slot>

    <!-- PRINT-ONLY AUDIT HEADER -->
    <div class="print-only mb-6 p-6 border-b-2 border-slate-900 bg-white">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-4">
                <img src="{{ asset('images/inscript-logo.svg') }}" alt="Inscript Logo" class="h-10 w-auto">
                <div>
                    <h1 class="text-xl font-black text-slate-950 uppercase tracking-tight">INSCRIPT (PRIVATE) LIMITED</h1>
                    <p class="text-xs text-slate-600 font-semibold tracking-wide">Hudson Road, Waratanna, Halloluwa, Kandy &bull; +94 70 7000 101 &bull; inscript.lk</p>
                    <p class="text-[11px] text-slate-500 font-medium mt-0.5">Staff Supervisory &bull; Remote & Extra Work Monthly Summary</p>
                </div>
            </div>
            <div class="text-right">
                <span class="text-base font-black font-mono text-slate-900">{{ $monthlyStats['month_label'] }}</span>
                <span class="block text-[10px] text-slate-500 font-mono mt-0.5">Generated: {{ \Carbon\Carbon::now()->format('d/m/Y H:i') }}</span>
            </div>
        </div>
        <div class="grid grid-cols-4 gap-4 mt-6 pt-4 border-t border-slate-200 text-xs">
            <div>
                <span class="text-[10px] text-slate-500 uppercase font-bold block">Active Workforce</span>
                <span class="font-black text-slate-900">{{ $monthlyStats['active_employees_count'] }} Employees</span>
            </div>
            <div>
                <span class="text-[10px] text-slate-500 uppercase font-bold block">Office Attendance</span>
                <span class="font-black font-mono text-slate-900">{{ number_format($monthlyStats['total_office_hours'], 1) }} hrs</span>
            </div>
            <div>
                <span class="text-[10px] text-slate-500 uppercase font-bold block">Approved Extra Work</span>
                <span class="font-black font-mono text-emerald-700">+{{ number_format($monthlyStats['total_extra_hours'], 1) }} hrs (Remote & OT)</span>
            </div>
            <div>
                <span class="text-[10px] text-slate-500 uppercase font-bold block">Grand Total Hours</span>
                <span class="font-black font-mono text-slate-900">{{ number_format($monthlyStats['grand_total_hours'], 1) }} hrs</span>
            </div>
        </div>
    </div>

    <!-- Header Section -->
    <div class="no-print mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2.5">
                <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">Remote & Extra Work Logs</h2>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-slate-100 text-slate-700 border border-slate-200">
                    Read-Only Monitoring
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-1">
                Supervisory overview of work performed outside standard office hours (Remote Work / Overtime). Records require Administrator authorization.
            </p>
        </div>
        <div class="flex items-center gap-3">
            <button onclick="window.print()" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold shadow-xs transition-all cursor-pointer">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                Print Summary
            </button>
            <span class="px-3 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-bold">
                Total Verified: {{ number_format($stats['total_approved_hours'], 1) }} hrs
            </span>
        </div>
    </div>

    <!-- TABS NAVIGATION -->
    <div class="no-print mb-6 border-b border-slate-200">
        <nav class="flex space-x-3 sm:space-x-6" aria-label="Tabs">
            <a href="{{ route('staff.extra-work.index', ['tab' => 'summary', 'month' => $selectedMonth]) }}"
               class="pb-3 px-1 border-b-2 font-bold text-xs sm:text-sm transition-colors flex items-center gap-2 {{ $activeTab === 'summary' ? 'border-slate-900 text-slate-900' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                <span>Monthly Work Summary</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold {{ $activeTab === 'summary' ? 'bg-slate-200 text-slate-900' : 'bg-slate-100 text-slate-600' }}">
                    {{ $monthlyStats['month_label'] }}
                </span>
            </a>

            <a href="{{ route('staff.extra-work.index', ['tab' => 'registry', 'month' => $selectedMonth]) }}"
               class="pb-3 px-1 border-b-2 font-bold text-xs sm:text-sm transition-colors flex items-center gap-2 {{ $activeTab === 'registry' ? 'border-slate-900 text-slate-900' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                <span>Work Records Registry</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold bg-slate-100 text-slate-600">
                    {{ $extraWorks->total() }}
                </span>
            </a>
        </nav>
    </div>

    @if($activeTab === 'summary')
        <!-- ========================================== -->
        <!-- TAB 1: MONTHLY WORK SUMMARY VIEW (STAFF)   -->
        <!-- ========================================== -->

        <!-- MONTH STEPPER & SELECTOR COMMAND BAR -->
        <div class="no-print bg-white rounded-3xl p-4 sm:p-5 border border-slate-200 shadow-sm mb-6 flex flex-col md:flex-row items-center justify-between gap-4">
            <div class="flex items-center gap-2 w-full md:w-auto justify-between md:justify-start">
                <a href="{{ route('staff.extra-work.index', ['tab' => 'summary', 'month' => $monthlyStats['prev_month'], 'employee_id' => request('employee_id')]) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 text-xs font-bold text-slate-700 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    <span>Previous</span>
                </a>

                <div class="flex items-center gap-2 px-3 py-1.5 rounded-2xl bg-slate-100 border border-slate-200">
                    <span class="w-2 h-2 rounded-full bg-slate-900"></span>
                    <span class="text-sm font-black text-slate-900 font-mono tracking-tight">{{ $monthlyStats['month_label'] }}</span>
                    @if($monthlyStats['is_current_month'])
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-900 text-white uppercase tracking-wider">Current</span>
                    @endif
                </div>

                <a href="{{ route('staff.extra-work.index', ['tab' => 'summary', 'month' => $monthlyStats['next_month'], 'employee_id' => request('employee_id')]) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 text-xs font-bold text-slate-700 transition-colors">
                    <span>Next</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            <form action="{{ route('staff.extra-work.index') }}" method="GET" class="flex flex-wrap items-center gap-3 w-full md:w-auto justify-end">
                <input type="hidden" name="tab" value="summary">

                <div class="flex items-center gap-2">
                    <label class="text-[11px] font-bold uppercase text-slate-400">Month:</label>
                    <input type="month" name="month" value="{{ $selectedMonth }}" onchange="this.form.submit()"
                           class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono font-bold text-slate-700 focus:bg-white focus:ring-2 focus:ring-slate-500/20">
                </div>

                <div class="flex items-center gap-2">
                    <select name="employee_id" onchange="this.form.submit()" class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:bg-white focus:ring-2 focus:ring-slate-500/20 max-w-[180px]">
                        <option value="">All Employees</option>
                        @foreach($employees as $e)
                            <option value="{{ $e->id }}" {{ request('employee_id') == $e->id ? 'selected' : '' }}>{{ $e->full_name }}</option>
                        @endforeach
                    </select>
                </div>

                @if(!$monthlyStats['is_current_month'] || request('employee_id'))
                    <a href="{{ route('staff.extra-work.index', ['tab' => 'summary']) }}" class="px-2.5 py-1.5 text-xs text-slate-500 hover:text-slate-800 font-semibold underline">Reset</a>
                @endif
            </form>
        </div>

        <!-- MONTHLY KPI CARDS -->
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">🏢 Office Attendance</span>
                    <p class="text-2xl font-black text-slate-900 mt-2 font-mono">{{ number_format($monthlyStats['total_office_hours'], 1) }} <span class="text-xs font-sans font-bold text-slate-400">hrs</span></p>
                </div>
                <p class="text-[11px] text-slate-400 mt-2 font-medium">Standard scheduled hours</p>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-sky-200/80 bg-sky-50/20 shadow-sm flex flex-col justify-between">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-sky-700">🏠 Approved Remote</span>
                    <p class="text-2xl font-black text-sky-700 mt-2 font-mono">{{ number_format($monthlyStats['total_remote_hours'], 1) }} <span class="text-xs font-sans font-bold text-sky-500">hrs</span></p>
                </div>
                <p class="text-[11px] text-slate-400 mt-2 font-medium">{{ $monthlyStats['remote_participants_count'] }} staff members</p>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-purple-200/80 bg-purple-50/20 shadow-sm flex flex-col justify-between">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-purple-700">⚡ Approved Overtime</span>
                    <p class="text-2xl font-black text-purple-700 mt-2 font-mono">{{ number_format($monthlyStats['total_overtime_hours'], 1) }} <span class="text-xs font-sans font-bold text-purple-500">hrs</span></p>
                </div>
                <p class="text-[11px] text-slate-400 mt-2 font-medium">{{ $monthlyStats['overtime_participants_count'] }} staff members</p>
            </div>

            <div class="bg-white p-5 rounded-2xl border-2 border-emerald-300 bg-emerald-50/20 shadow-sm flex flex-col justify-between">
                <div>
                    <span class="text-[11px] font-black uppercase tracking-wider text-emerald-800">⭐ Grand Total Work</span>
                    <p class="text-2xl font-black text-emerald-800 mt-2 font-mono">{{ number_format($monthlyStats['grand_total_hours'], 1) }} <span class="text-xs font-sans font-bold text-emerald-600">hrs</span></p>
                </div>
                <p class="text-[11px] text-emerald-700 mt-2 font-medium">+{{ number_format($monthlyStats['total_extra_hours'], 1) }}h extra verified</p>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-amber-200 shadow-sm flex flex-col justify-between col-span-2 lg:col-span-1">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-amber-700">⏳ Pending Approvals</span>
                    <p class="text-2xl font-black text-amber-700 mt-2 font-mono">{{ $monthlyStats['total_pending_count'] }} <span class="text-xs font-sans font-bold text-amber-500">requests</span></p>
                </div>
                <p class="text-[11px] text-slate-400 mt-2 font-medium">{{ number_format($monthlyStats['total_pending_hours'], 1) }} hrs awaiting review</p>
            </div>
        </div>

        <!-- WORKFORCE DISTRIBUTION BAR -->
        @php
            $grand = max(0.1, $monthlyStats['grand_total_hours']);
            $pctOffice = round(($monthlyStats['total_office_hours'] / $grand) * 100, 1);
            $pctRemote = round(($monthlyStats['total_remote_hours'] / $grand) * 100, 1);
            $pctOt = round(($monthlyStats['total_overtime_hours'] / $grand) * 100, 1);
        @endphp
        <div class="bg-white p-5 rounded-3xl border border-slate-200 shadow-sm mb-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3">
                <span class="text-xs font-black uppercase tracking-wider text-slate-800">
                    {{ $monthlyStats['month_label'] }} Workforce Work Distribution
                </span>
                <span class="text-xs font-mono font-bold text-slate-500">
                    {{ number_format($monthlyStats['grand_total_hours'], 1) }} Total Hours
                </span>
            </div>

            <div class="w-full h-3 rounded-full bg-slate-100 overflow-hidden flex shadow-inner">
                <div style="width: {{ $pctOffice }}%" class="bg-slate-700 transition-all duration-500" title="Office: {{ $pctOffice }}%"></div>
                <div style="width: {{ $pctRemote }}%" class="bg-sky-500 transition-all duration-500" title="Remote: {{ $pctRemote }}%"></div>
                <div style="width: {{ $pctOt }}%" class="bg-purple-500 transition-all duration-500" title="Overtime: {{ $pctOt }}%"></div>
            </div>

            <div class="flex flex-wrap items-center gap-4 sm:gap-6 mt-3 text-xs">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-slate-700"></span>
                    <span class="text-slate-600 font-medium">Office: <strong class="text-slate-900 font-mono">{{ $pctOffice }}%</strong> ({{ number_format($monthlyStats['total_office_hours'], 1) }}h)</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-sky-500"></span>
                    <span class="text-slate-600 font-medium">Remote: <strong class="text-sky-700 font-mono">{{ $pctRemote }}%</strong> ({{ number_format($monthlyStats['total_remote_hours'], 1) }}h)</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-purple-500"></span>
                    <span class="text-slate-600 font-medium">Overtime: <strong class="text-purple-700 font-mono">{{ $pctOt }}%</strong> ({{ number_format($monthlyStats['total_overtime_hours'], 1) }}h)</span>
                </div>
            </div>
        </div>

        <!-- EMPLOYEE BREAKDOWN TABLE -->
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden mb-8">
            <div class="p-6 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-black uppercase tracking-wider text-slate-900">
                        Employee Monthly Work Breakdown &bull; {{ $monthlyStats['month_label'] }}
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">Supervisory comparison of regular office hours and extra work.</p>
                </div>
                <span class="text-xs font-mono font-bold text-slate-400 bg-slate-50 px-3 py-1.5 rounded-xl border border-slate-100">
                    {{ $filteredSummary->count() }} Employees
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50/80 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-4 text-left align-middle">Employee</th>
                            <th class="px-5 py-4 text-center align-middle">Office Attendance</th>
                            <th class="px-5 py-4 text-center align-middle">Remote Work (WFH)</th>
                            <th class="px-5 py-4 text-center align-middle">Overtime (OT)</th>
                            <th class="px-5 py-4 text-center align-middle">Total Extra Work</th>
                            <th class="px-6 py-4 text-center align-middle">Grand Total Hours</th>
                            <th class="px-5 py-4 text-center align-middle">Pending Review</th>
                            <th class="px-6 py-4 text-right align-middle">Details</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($filteredSummary as $row)
                            @php
                                $emp = $row['employee'];
                                $empCombined = max(0.1, $row['combined_hours']);
                                $empOfficePct = round(($row['office_hours'] / $empCombined) * 100);
                                $empExtraPct = round(($row['total_extra_hours'] / $empCombined) * 100);
                            @endphp
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <td class="px-6 py-4 align-middle whitespace-nowrap">
                                    <div class="flex items-center gap-3">
                                        <img src="{{ $emp->avatar_url }}" alt="" class="w-9 h-9 rounded-full object-cover ring-1 ring-slate-200 shrink-0">
                                        <div>
                                            <p class="font-bold text-slate-900">{{ $emp->full_name }}</p>
                                            <span class="text-[10px] text-slate-400 font-mono font-semibold">{{ $emp->employee_id }}</span>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-5 py-4 text-center align-middle whitespace-nowrap">
                                    <p class="font-mono font-bold text-slate-900 text-sm">
                                        {{ number_format($row['office_hours'], 1) }}h
                                    </p>
                                    <span class="text-[10px] text-slate-400 font-sans font-semibold">
                                        {{ $row['office_days'] }} days present
                                    </span>
                                </td>

                                <td class="px-5 py-4 text-center align-middle whitespace-nowrap">
                                    @if($row['remote_hours'] > 0)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl bg-sky-50 text-sky-700 border border-sky-200 font-mono font-bold text-xs">
                                            <span>🏠</span>
                                            <span>{{ number_format($row['remote_hours'], 1) }}h</span>
                                        </span>
                                    @else
                                        <span class="text-slate-300 font-mono text-xs">--</span>
                                    @endif
                                </td>

                                <td class="px-5 py-4 text-center align-middle whitespace-nowrap">
                                    @if($row['overtime_hours'] > 0)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl bg-purple-50 text-purple-700 border border-purple-200 font-mono font-bold text-xs">
                                            <span>⚡</span>
                                            <span>{{ number_format($row['overtime_hours'], 1) }}h</span>
                                        </span>
                                    @else
                                        <span class="text-slate-300 font-mono text-xs">--</span>
                                    @endif
                                </td>

                                <td class="px-5 py-4 text-center align-middle whitespace-nowrap">
                                    @if($row['total_extra_hours'] > 0)
                                        <span class="inline-block px-2.5 py-1 rounded-xl bg-emerald-50 text-emerald-800 border border-emerald-200 font-mono font-black text-xs">
                                            +{{ number_format($row['total_extra_hours'], 1) }}h
                                        </span>
                                    @else
                                        <span class="text-slate-300 font-mono text-xs">0.0h</span>
                                    @endif
                                </td>

                                <td class="px-6 py-4 text-center align-middle whitespace-nowrap">
                                    <p class="font-mono font-black text-slate-900 text-sm">
                                        {{ number_format($row['combined_hours'], 1) }}h
                                    </p>
                                    <div class="w-24 h-1.5 rounded-full bg-slate-100 overflow-hidden flex mt-1 mx-auto">
                                        <div style="width: {{ $empOfficePct }}%" class="bg-slate-700"></div>
                                        <div style="width: {{ $empExtraPct }}%" class="bg-emerald-500"></div>
                                    </div>
                                </td>

                                <td class="px-5 py-4 text-center align-middle whitespace-nowrap">
                                    @if($row['pending_count'] > 0)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                            <span>⏳</span>
                                            <span>{{ $row['pending_count'] }} ({{ number_format($row['pending_hours'], 1) }}h)</span>
                                        </span>
                                    @else
                                        <span class="text-slate-300 text-xs">--</span>
                                    @endif
                                </td>

                                <td class="px-6 py-4 text-right align-middle whitespace-nowrap">
                                    <a href="{{ route('staff.extra-work.index', ['tab' => 'registry', 'employee_id' => $emp->id]) }}"
                                       class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition-all">
                                        <span>View Entries</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-slate-400">
                                    No records found for this month.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-slate-50/90 font-bold text-slate-900 border-t-2 border-slate-200">
                        <tr>
                            <td class="px-6 py-4 uppercase tracking-wider text-[11px] text-slate-600">Workforce Totals</td>
                            <td class="px-5 py-4 text-center font-mono font-black text-sm">{{ number_format($monthlyStats['total_office_hours'], 1) }}h</td>
                            <td class="px-5 py-4 text-center font-mono font-black text-sm text-sky-700">{{ number_format($monthlyStats['total_remote_hours'], 1) }}h</td>
                            <td class="px-5 py-4 text-center font-mono font-black text-sm text-purple-700">{{ number_format($monthlyStats['total_overtime_hours'], 1) }}h</td>
                            <td class="px-5 py-4 text-center font-mono font-black text-sm text-emerald-700">+{{ number_format($monthlyStats['total_extra_hours'], 1) }}h</td>
                            <td class="px-6 py-4 text-center font-mono font-black text-base text-slate-950">{{ number_format($monthlyStats['grand_total_hours'], 1) }}h</td>
                            <td class="px-5 py-4 text-center font-mono font-black text-xs text-amber-700">{{ $monthlyStats['total_pending_count'] }}</td>
                            <td class="px-6 py-4 text-right text-slate-400 text-[11px]">{{ $filteredSummary->count() }} Employees</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

    @else
        <!-- ========================================== -->
        <!-- TAB 2: DETAILED REGISTRY (STAFF READ-ONLY) -->
        <!-- ========================================== -->

        <!-- SUMMARY STATS -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
            <div class="bg-white p-5 rounded-2xl border border-amber-200 shadow-sm">
                <span class="text-[11px] font-bold uppercase tracking-wider text-amber-700">Pending Approvals</span>
                <p class="text-2xl font-black text-amber-700 mt-1">{{ $stats['pending_count'] }}</p>
                <span class="text-[11px] text-slate-400">Awaiting management action</span>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                <span class="text-[11px] font-bold uppercase tracking-wider text-sky-700">Remote Work Hours</span>
                <p class="text-2xl font-black text-sky-700 mt-1">{{ number_format($stats['approved_remote_hours'], 1) }} hrs</p>
                <span class="text-[11px] text-slate-400">Approved work from home</span>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                <span class="text-[11px] font-bold uppercase tracking-wider text-purple-700">Overtime Hours</span>
                <p class="text-2xl font-black text-purple-700 mt-1">{{ number_format($stats['approved_overtime_hours'], 1) }} hrs</p>
                <span class="text-[11px] text-slate-400">Approved shift extensions</span>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Approved Total</span>
                <p class="text-2xl font-black text-emerald-700 mt-1">{{ number_format($stats['total_approved_hours'], 1) }} hrs</p>
                <span class="text-[11px] text-slate-400">Cumulative verified hours</span>
            </div>
        </div>

        <!-- FILTER BAR -->
        <div class="bg-white p-5 rounded-3xl border border-slate-200 mb-6 shadow-sm">
            <form action="{{ route('staff.extra-work.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-5 gap-4">
                <input type="hidden" name="tab" value="registry">

                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1.5">Employee</label>
                    <select name="employee_id" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700">
                        <option value="">All Employees</option>
                        @foreach($employees as $e)
                            <option value="{{ $e->id }}" {{ request('employee_id') == $e->id ? 'selected' : '' }}>{{ $e->full_name }} ({{ $e->employee_id }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1.5">Work Type</label>
                    <select name="work_type" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700">
                        <option value="">All Types</option>
                        <option value="remote_work" {{ request('work_type') === 'remote_work' ? 'selected' : '' }}>🏠 Remote Work</option>
                        <option value="overtime" {{ request('work_type') === 'overtime' ? 'selected' : '' }}>⚡ Overtime</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1.5">Status</label>
                    <select name="status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700">
                        <option value="">All Statuses</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                        <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1.5">Date</label>
                    <input type="date" name="date" value="{{ request('date') }}" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700">
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 py-2 px-4 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-bold cursor-pointer transition-all">Filter</button>
                    @if(request()->hasAny(['employee_id', 'work_type', 'status', 'date']))
                        <a href="{{ route('staff.extra-work.index', ['tab' => 'registry']) }}" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-semibold">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        <!-- TABLE -->
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden mb-8">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50/80 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-4 text-left align-middle">Date</th>
                            <th class="px-6 py-4 text-left align-middle">Employee</th>
                            <th class="px-6 py-4 text-left align-middle">Work Type</th>
                            <th class="px-6 py-4 text-left align-middle">Time Window</th>
                            <th class="px-6 py-4 text-center align-middle">Duration</th>
                            <th class="px-6 py-4 text-left align-middle">Office Attendance Link</th>
                            <th class="px-6 py-4 text-left align-middle">Reason</th>
                            <th class="px-6 py-4 text-center align-middle">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($extraWorks as $work)
                            @php
                                $typeBadge = $work->type_badge;
                                $statusBadge = $work->status_badge;
                            @endphp
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <td class="px-6 py-4 font-mono font-bold text-slate-900 align-middle whitespace-nowrap">
                                    {{ $work->work_date->format('M d, Y') }}
                                </td>
                                <td class="px-6 py-4 align-middle whitespace-nowrap">
                                    <div class="flex items-center gap-3">
                                        <img src="{{ $work->employee->avatar_url }}" alt="" class="w-8 h-8 rounded-full object-cover ring-1 ring-slate-200 shrink-0">
                                        <div>
                                            <p class="font-bold text-slate-900">{{ $work->employee->full_name }}</p>
                                            <p class="text-[11px] text-slate-400 font-mono">{{ $work->employee->employee_id }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 align-middle whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold {{ $typeBadge['bg'] }} {{ $typeBadge['text'] }} border {{ $typeBadge['border'] }}">
                                        <span>{{ $typeBadge['icon'] }}</span>
                                        <span>{{ $typeBadge['label'] }}</span>
                                    </span>
                                </td>
                                <td class="px-6 py-4 align-middle whitespace-nowrap font-mono text-slate-700">
                                    {{ \Carbon\Carbon::parse($work->start_time)->format('h:i A') }} &rarr; {{ \Carbon\Carbon::parse($work->end_time)->format('h:i A') }}
                                </td>
                                <td class="px-6 py-4 text-center align-middle whitespace-nowrap font-mono font-bold text-slate-900">
                                    {{ $work->formatted_duration }}
                                </td>
                                <td class="px-6 py-4 align-middle">
                                    @if($work->attendance)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-slate-100 font-mono text-[11px] text-slate-700">
                                            🏢 {{ $work->attendance->check_in ? \Carbon\Carbon::parse($work->attendance->check_in)->format('h:i A') : '--' }} - {{ $work->attendance->check_out ? \Carbon\Carbon::parse($work->attendance->check_out)->format('h:i A') : '--' }} ({{ number_format($work->attendance->working_hours, 1) }}h)
                                        </span>
                                    @else
                                        <span class="text-slate-400 text-[11px] italic">No office log</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 align-middle max-w-xs truncate text-slate-600" title="{{ $work->reason }}">
                                    {{ $work->reason }}
                                </td>
                                <td class="px-6 py-4 text-center align-middle whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold {{ $statusBadge['bg'] }} {{ $statusBadge['text'] }} border {{ $statusBadge['border'] }}">
                                        <span>{{ $statusBadge['icon'] }}</span>
                                        <span>{{ $statusBadge['label'] }}</span>
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-slate-400">
                                    No remote or extra work records found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($extraWorks->hasPages())
                <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                    {{ $extraWorks->links() }}
                </div>
            @endif
        </div>
    @endif
</x-app-layout>
