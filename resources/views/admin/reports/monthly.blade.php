<x-app-layout>
    <x-slot name="header">Monthly Work Summary &bull; Complete Organization Sheet</x-slot>

    @php
        $prevMonth = $parsedDate->copy()->subMonth()->format('Y-m');
        $nextMonth = $parsedDate->copy()->addMonth()->format('Y-m');
        $isCurrentMonth = $month === \Carbon\Carbon::now()->format('Y-m');
        $targetWorkingDays = max(1, (int)($totalWorkingDaysInMonth ?? 22));
        
        // Workforce compliance rates
        $workforceCapacityDays = max(1, $totalWorkforce * $targetWorkingDays);
        $workforceAttendanceRate = round(($totalDaysWorkedAll / $workforceCapacityDays) * 100, 1);
        $totalOnTimeAll = $summary->sum('days_present');
        $punctualityRateAll = $totalDaysWorkedAll > 0 ? round(($totalOnTimeAll / $totalDaysWorkedAll) * 100, 1) : 0;

        // Chart.js data arrays
        $chartEmployeeNames = $summary->pluck('employee.full_name')->toArray();
        $chartDaysWorked = $summary->pluck('days_worked')->toArray();
        $chartHoursWorked = $summary->pluck('total_hours')->map(fn($h) => round((float)$h, 1))->toArray();
        $chartExtraWorkHours = $summary->pluck('total_approved_extra_hours')->map(fn($h) => round((float)$h, 1))->toArray();
        $chartOvertimeHours = $summary->pluck('total_overtime')->map(fn($ot) => round((float)$ot, 1))->toArray();
    @endphp

    <!-- PRINT-ONLY EXECUTIVE AUDIT HEADER (Visible only on print / PDF save) -->
    <div class="print-only mb-6 p-6 border-b-2 border-slate-900 bg-white">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-4">
                <img src="{{ asset('images/inscript-logo.svg') }}" alt="Inscript Logo" class="h-10 w-auto">
                <div>
                    <h1 class="text-xl font-black text-slate-950 uppercase tracking-tight">INSCRIPT (PRIVATE) LIMITED</h1>
                    <p class="text-xs text-slate-600 font-semibold tracking-wide">Hudson Road, Waratanna, Halloluwa, Kandy &bull; +94 70 7000 101 &bull; inscript.lk</p>
                    <p class="text-[11px] text-slate-500 font-medium mt-0.5">End of Month Workforce Attendance, Shift & Remote Work Audit Report</p>
                </div>
            </div>
            <div class="text-right">
                <span class="text-base font-black font-mono text-slate-900">{{ $parsedDate->format('F Y') }}</span>
                <span class="block text-[10px] text-slate-500 font-mono mt-0.5">Generated: {{ \Carbon\Carbon::now()->format('d/m/Y H:i') }}</span>
            </div>
        </div>

        <div class="grid grid-cols-6 gap-3 mt-6 pt-4 border-t border-slate-200 text-xs">
            <div>
                <span class="text-[10px] text-slate-500 uppercase font-bold block">Active Workforce</span>
                <span class="font-black text-slate-900">{{ $totalWorkforce }} Employees</span>
            </div>
            <div>
                <span class="text-[10px] text-slate-500 uppercase font-bold block">Working Days</span>
                <span class="font-black text-slate-900">{{ $totalWorkingDaysInMonth ?? 22 }} Days ({{ $totalWeekendDaysInMonth ?? 8 }} Off)</span>
            </div>
            <div>
                <span class="text-[10px] text-slate-500 uppercase font-bold block">Expected Hours</span>
                <span class="font-black font-mono text-slate-900">{{ number_format($totalWorkforceExpectedHours, 1) }} hrs</span>
            </div>
            <div>
                <span class="text-[10px] text-slate-500 uppercase font-bold block">Total Hours Worked</span>
                <span class="font-black font-mono text-slate-900">{{ number_format($totalCumulativeHours, 1) }} hrs</span>
            </div>
            <div>
                <span class="text-[10px] text-slate-500 uppercase font-bold block">Remote Work</span>
                <span class="font-black font-mono text-sky-800">{{ number_format($totalApprovedRemoteHoursAll, 1) }} hrs</span>
            </div>
            <div>
                <span class="text-[10px] text-slate-500 uppercase font-bold block">Overtime Hours</span>
                <span class="font-black font-mono text-purple-800">{{ number_format($totalOvertimeAll, 1) }} hrs</span>
            </div>
        </div>
    </div>

    <!-- 1. MONTHLY SELECTION & TOP COMMAND HERO -->
    <div class="no-print bg-gradient-to-r from-[#E4262A] via-[#C91F23] to-[#B91C1C] rounded-3xl p-6 sm:p-8 text-white shadow-xl shadow-red-500/10 border border-red-400/30 relative overflow-hidden">
        <!-- Ambient decorative accents -->
        <div class="absolute -top-24 -right-24 w-96 h-96 bg-white/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-24 -left-24 w-80 h-80 bg-black/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-full h-full bg-[radial-gradient(#ffffff_1px,transparent_1px)] [background-size:16px_16px] opacity-10 pointer-events-none"></div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            
            <!-- Left Info -->
            <div class="space-y-3">
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-[11px] font-black tracking-wider uppercase bg-white/20 text-white border border-white/30 backdrop-blur-md shadow-xs">
                        <span class="w-2 h-2 rounded-full bg-white animate-pulse"></span>
                        End of Month Work Summary
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs text-white/90 font-mono bg-black/15 border border-white/15 backdrop-blur-md">
                        <svg class="w-3.5 h-3.5 text-white/80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span>{{ $totalWorkingDaysInMonth ?? 22 }} Working Days (Mon&ndash;Fri) &bull; {{ $totalWeekendDaysInMonth ?? 8 }} Weekend Off</span>
                    </span>
                </div>

                <h1 class="text-2xl sm:text-3xl lg:text-4xl font-black tracking-tight text-white font-display">
                    Monthly Work Summary
                </h1>
                
                <p class="text-xs sm:text-sm text-white/90 max-w-2xl leading-relaxed">
                    Complete monthly work and attendance summary of <strong>ALL employees in one single sheet/table</strong> for <strong class="text-white font-mono underline decoration-white/40 decoration-2 underline-offset-4">{{ $parsedDate->format('F Y') }}</strong>. Mon&ndash;Fri working schedule, Saturdays &amp; Sundays off.
                </p>
            </div>

            <!-- Right: Interactive Month Stepper & Action Controls -->
            <div class="flex flex-col sm:flex-row lg:flex-col items-start lg:items-end gap-3.5">
                
                <!-- Month Stepper Bar -->
                <div class="bg-white/15 backdrop-blur-xl p-2 rounded-2xl border border-white/25 shadow-lg flex items-center gap-2">
                    <a href="{{ route('admin.reports.monthly', array_merge(request()->query(), ['month' => $prevMonth])) }}" 
                       class="p-2 rounded-xl text-white/90 hover:text-white hover:bg-white/20 transition-all flex items-center gap-1 text-xs font-bold" 
                       title="Previous Month ({{ \Carbon\Carbon::parse($prevMonth.'-01')->format('M Y') }})">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                        <span class="hidden sm:inline">{{ \Carbon\Carbon::parse($prevMonth.'-01')->format('M Y') }}</span>
                    </a>

                    <form action="{{ route('admin.reports.monthly') }}" method="GET" class="flex items-center gap-2 px-2 border-x border-white/20">
                        <input type="month" id="month" name="month" value="{{ $month }}" onchange="this.form.submit()" 
                               class="bg-transparent text-sm font-black text-white font-mono focus:outline-none cursor-pointer text-center">
                        @if(request('search'))
                            <input type="hidden" name="search" value="{{ request('search') }}">
                        @endif
                        @if(request('shift_id'))
                            <input type="hidden" name="shift_id" value="{{ request('shift_id') }}">
                        @endif
                    </form>

                    <a href="{{ route('admin.reports.monthly', array_merge(request()->query(), ['month' => $nextMonth])) }}" 
                       class="p-2 rounded-xl text-white/90 hover:text-white hover:bg-white/20 transition-all flex items-center gap-1 text-xs font-bold" 
                       title="Next Month ({{ \Carbon\Carbon::parse($nextMonth.'-01')->format('M Y') }})">
                        <span class="hidden sm:inline">{{ \Carbon\Carbon::parse($nextMonth.'-01')->format('M Y') }}</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </a>
                </div>

                <!-- Action Button Group -->
                <div class="flex flex-wrap items-center gap-2">
                    @if(!$isCurrentMonth)
                        <a href="{{ route('admin.reports.monthly', ['month' => \Carbon\Carbon::now()->format('Y-m')]) }}" 
                           class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-semibold backdrop-blur-md border border-white/25 transition-all">
                            <span>Today's Month</span>
                        </a>
                    @endif

                    <button onclick="window.print()" type="button" 
                            class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all cursor-pointer">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        <span>Print Sheet</span>
                    </button>

                    <a href="{{ route('admin.reports.monthly.export', ['month' => $month]) }}" 
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white hover:bg-slate-50 text-[#E4262A] text-xs font-black shadow-lg shadow-black/10 transition-all duration-200 hover:scale-105 active:scale-95 border border-white/80 cursor-pointer">
                        <svg class="w-4 h-4 text-[#E4262A]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span>Export CSV Report</span>
                    </a>
                </div>

            </div>

        </div>
    </div>

    <!-- 6. TOP SUMMARY CARDS (8 ORGANIZATION-LEVEL TOTAL METRICS AS REQUESTED) -->
    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-3 sm:gap-3.5">
        
        <!-- Card 1: Total Employees -->
        <div class="bg-white px-3.5 py-3 pt-4 sm:px-4 sm:py-3.5 sm:pt-5 rounded-2xl border border-slate-200/90 shadow-2xs hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300 relative overflow-hidden group flex flex-col justify-between min-h-[105px]">
            <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-slate-700 to-slate-900"></div>
            <div class="flex items-center justify-between gap-1 mb-1">
                <span class="text-[10px] font-black uppercase tracking-wider text-slate-500 truncate" title="Total Employees">Total Employees</span>
                <span class="text-xs sm:text-sm shrink-0">👥</span>
            </div>
            <div class="mt-auto">
                <span class="text-2xl sm:text-3xl font-black font-mono text-slate-900 tracking-tight block truncate">{{ $totalWorkforce }}</span>
                <span class="block text-[10px] sm:text-[11px] text-slate-400 font-semibold mt-0.5 truncate" title="Active Staff">Active Staff</span>
            </div>
        </div>

        <!-- Card 2: Working Days -->
        <div class="bg-white px-3.5 py-3 pt-4 sm:px-4 sm:py-3.5 sm:pt-5 rounded-2xl border border-sky-200/90 shadow-2xs hover:shadow-lg hover:shadow-sky-500/10 hover:-translate-y-0.5 transition-all duration-300 relative overflow-hidden group flex flex-col justify-between min-h-[105px]">
            <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-sky-500 to-cyan-400"></div>
            <div class="flex items-center justify-between gap-1 mb-1">
                <span class="text-[10px] font-black uppercase tracking-wider text-sky-800 truncate" title="Working Days">Working Days</span>
                <span class="text-xs sm:text-sm shrink-0">📅</span>
            </div>
            <div class="mt-auto">
                <span class="text-2xl sm:text-3xl font-black font-mono text-sky-700 tracking-tight block truncate">{{ $totalWorkingDaysInMonth ?? 22 }}</span>
                <span class="block text-[10px] sm:text-[11px] text-sky-600/90 font-bold mt-0.5 truncate" title="{{ $totalWeekendDaysInMonth ?? 8 }} Weekend Off">{{ $totalWeekendDaysInMonth ?? 8 }} Weekend Off</span>
            </div>
        </div>

        <!-- Card 3: Expected Hours -->
        <div class="bg-white px-3.5 py-3 pt-4 sm:px-4 sm:py-3.5 sm:pt-5 rounded-2xl border border-indigo-200/90 shadow-2xs hover:shadow-lg hover:shadow-indigo-500/10 hover:-translate-y-0.5 transition-all duration-300 relative overflow-hidden group flex flex-col justify-between min-h-[105px]">
            <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-indigo-500 to-blue-600"></div>
            <div class="flex items-center justify-between gap-1 mb-1">
                <span class="text-[10px] font-black uppercase tracking-wider text-indigo-800 truncate" title="Expected Hours">Expected Hours</span>
                <span class="text-xs sm:text-sm shrink-0">⏱️</span>
            </div>
            <div class="mt-auto">
                <span class="text-2xl sm:text-3xl font-black font-mono text-indigo-700 tracking-tight block truncate">{{ number_format($totalWorkforceExpectedHours, 0) }}h</span>
                <span class="block text-[10px] sm:text-[11px] text-indigo-600/90 font-bold mt-0.5 truncate" title="Org Work Target">Org Work Target</span>
            </div>
        </div>

        <!-- Card 4: Worked Days -->
        <div class="bg-white px-3.5 py-3 pt-4 sm:px-4 sm:py-3.5 sm:pt-5 rounded-2xl border border-emerald-200/90 shadow-2xs hover:shadow-lg hover:shadow-emerald-500/10 hover:-translate-y-0.5 transition-all duration-300 relative overflow-hidden group flex flex-col justify-between min-h-[105px]">
            <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-emerald-500 to-teal-400"></div>
            <div class="flex items-center justify-between gap-1 mb-1">
                <span class="text-[10px] font-black uppercase tracking-wider text-emerald-800 truncate" title="Worked Days">Worked Days</span>
                <span class="text-xs sm:text-sm shrink-0">✅</span>
            </div>
            <div class="mt-auto">
                <span class="text-2xl sm:text-3xl font-black font-mono text-emerald-700 tracking-tight block truncate">{{ $totalDaysWorkedAll }}</span>
                <span class="block text-[10px] sm:text-[11px] text-emerald-600/90 font-bold mt-0.5 truncate" title="Cumulative Shifts">Cumulative Shifts</span>
            </div>
        </div>

        <!-- Card 5: Worked Hours (Total Hours Worked) -->
        <div class="bg-white px-3.5 py-3 pt-4 sm:px-4 sm:py-3.5 sm:pt-5 rounded-2xl border border-red-200/90 shadow-2xs hover:shadow-lg hover:shadow-red-500/10 hover:-translate-y-0.5 transition-all duration-300 relative overflow-hidden group flex flex-col justify-between min-h-[105px]">
            <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-[#E4262A] to-rose-600"></div>
            <div class="flex items-center justify-between gap-1 mb-1">
                <span class="text-[10px] font-black uppercase tracking-wider text-rose-800 truncate" title="Worked Hours">Worked Hours</span>
                <span class="text-xs sm:text-sm shrink-0">🏢</span>
            </div>
            <div class="mt-auto">
                <span class="text-2xl sm:text-3xl font-black font-mono text-[#E4262A] tracking-tight block truncate">{{ number_format($totalCumulativeHours, 0) }}h</span>
                <span class="block text-[10px] sm:text-[11px] text-slate-500 font-bold mt-0.5 truncate" title="Total Hours Worked">Total Hours Worked</span>
            </div>
        </div>

        <!-- Card 6: Late Days -->
        <div class="bg-white px-3.5 py-3 pt-4 sm:px-4 sm:py-3.5 sm:pt-5 rounded-2xl border border-amber-200/90 shadow-2xs hover:shadow-lg hover:shadow-amber-500/10 hover:-translate-y-0.5 transition-all duration-300 relative overflow-hidden group flex flex-col justify-between min-h-[105px]">
            <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-amber-500 to-yellow-400"></div>
            <div class="flex items-center justify-between gap-1 mb-1">
                <span class="text-[10px] font-black uppercase tracking-wider text-amber-800 truncate" title="Late Days">Late Days</span>
                <span class="text-xs sm:text-sm shrink-0">⚠️</span>
            </div>
            <div class="mt-auto">
                <span class="text-2xl sm:text-3xl font-black font-mono text-amber-700 tracking-tight block truncate">{{ $totalLateDaysAll }}</span>
                <span class="block text-[10px] sm:text-[11px] text-amber-600/90 font-bold mt-0.5 truncate" title="Late Clock-Ins">Late Clock-Ins</span>
            </div>
        </div>

        <!-- Card 7: Absent Days -->
        <div class="bg-white px-3.5 py-3 pt-4 sm:px-4 sm:py-3.5 sm:pt-5 rounded-2xl border border-rose-200/90 shadow-2xs hover:shadow-lg hover:shadow-rose-500/10 hover:-translate-y-0.5 transition-all duration-300 relative overflow-hidden group flex flex-col justify-between min-h-[105px]">
            <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-rose-500 to-red-600"></div>
            <div class="flex items-center justify-between gap-1 mb-1">
                <span class="text-[10px] font-black uppercase tracking-wider text-rose-800 truncate" title="Absent Days">Absent Days</span>
                <span class="text-xs sm:text-sm shrink-0">🔴</span>
            </div>
            <div class="mt-auto">
                <span class="text-2xl sm:text-3xl font-black font-mono text-rose-700 tracking-tight block truncate">{{ $totalAbsentDaysAll }}</span>
                <span class="block text-[10px] sm:text-[11px] text-rose-600/90 font-bold mt-0.5 truncate" title="Unexcused Misses">Unexcused Misses</span>
            </div>
        </div>

        <!-- Card 8: Leave Days -->
        <div class="bg-white px-3.5 py-3 pt-4 sm:px-4 sm:py-3.5 sm:pt-5 rounded-2xl border border-blue-200/90 shadow-2xs hover:shadow-lg hover:shadow-blue-500/10 hover:-translate-y-0.5 transition-all duration-300 relative overflow-hidden group flex flex-col justify-between min-h-[105px]">
            <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-blue-500 to-indigo-500"></div>
            <div class="flex items-center justify-between gap-1 mb-1">
                <span class="text-[10px] font-black uppercase tracking-wider text-blue-800 truncate" title="Leave Days">Leave Days</span>
                <span class="text-xs sm:text-sm shrink-0">🌴</span>
            </div>
            <div class="mt-auto">
                <span class="text-2xl sm:text-3xl font-black font-mono text-blue-700 tracking-tight block truncate">{{ $totalLeaveDaysAll }}</span>
                <span class="block text-[10px] sm:text-[11px] text-blue-600/90 font-bold mt-0.5 truncate" title="Approved Leaves">Approved Leaves</span>
            </div>
        </div>

    </div>

    <!-- PRODUCTIVE WORK SUMMARY BANNER (STRICT WORK CLASSIFICATION PILLARS) -->
    <div class="no-print p-4 sm:p-5 rounded-3xl bg-white border border-slate-200/90 shadow-2xs flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-3">
            <span class="px-3 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-black tracking-wide flex items-center gap-1.5">
                <span>⚡</span>
                <span>Workforce Classification Pillars</span>
            </span>
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="px-3 py-1 rounded-xl bg-slate-100 text-slate-800 font-bold border border-slate-200" title="9:00 AM - 5:00 PM Office Only">
                    🏢 Regular Office: <strong class="font-mono text-slate-900">{{ number_format($totalCumulativeHours, 1) }}h</strong>
                </span>
                <span class="px-3 py-1 rounded-xl bg-purple-50 text-purple-900 font-bold border border-purple-200" title="5:00 PM - 7:00 PM Office Only">
                    ⚡ Overtime (OT): <strong class="font-mono text-purple-700">+{{ number_format($totalOvertimeAll, 1) }}h</strong>
                </span>
                <span class="px-3 py-1 rounded-xl bg-indigo-50 text-indigo-900 font-bold border border-indigo-200" title="Office Work After 7:00 PM">
                    🌙 Night Work: <strong class="font-mono text-indigo-700">{{ $totalNightDaysAll ?? 0 }} {{ ($totalNightDaysAll ?? 0) == 1 ? 'Day' : 'Days' }}</strong>
                </span>
                <span class="px-3 py-1 rounded-xl bg-sky-50 text-sky-900 font-bold border border-sky-200" title="Remote / Home">
                    🏠 Remote Work: <strong class="font-mono text-sky-700">+{{ number_format($totalApprovedRemoteHoursAll, 1) }}h</strong>
                </span>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <span class="text-xs font-extrabold text-slate-400 uppercase tracking-wider">Combined Productive:</span>
            <span class="text-xl font-black font-mono text-indigo-700 bg-indigo-50 px-3.5 py-1 rounded-xl border border-indigo-200">
                {{ number_format($grandTotalHoursAll, 1) }} hrs
            </span>
            @if($totalPendingExtraCountAll > 0)
                <a href="{{ route('admin.extra-work.index') }}" class="px-3 py-1.5 rounded-xl bg-amber-100 text-amber-900 text-xs font-black border border-amber-300 hover:bg-amber-200 transition-colors shadow-2xs" title="Review pending remote/extra work">
                    ⏳ {{ $totalPendingExtraCountAll }} Pending Approval
                </a>
            @endif
        </div>
    </div>

    <!-- 2. ONE MAIN SUMMARY SHEET CONTAINER WITH CLIENT CONTROLS, SORTING, FILTERING & MODAL -->
    <div x-data="{
        viewMode: 'table',
        searchQuery: '{{ addslashes(request('search', '')) }}',
        shiftFilter: '{{ request('shift_id', 'all') }}',
        statusFilter: 'all',
        selectedEmployee: null,

        openDetails(data) {
            this.selectedEmployee = data;
        },

        closeDetails() {
            this.selectedEmployee = null;
        }
    }" class="space-y-4">

        <!-- 7. SEARCH & FILTERS TOOLBAR -->
        <div class="no-print p-4 sm:p-5 rounded-3xl bg-white border border-slate-200/90 shadow-2xs flex flex-col xl:flex-row xl:items-center justify-between gap-4">
            
            <!-- Left: View Mode Toggle & Status Filters -->
            <div class="flex flex-wrap items-center gap-3">
                
                <!-- View Mode Toggle -->
                <div class="flex items-center bg-slate-100 p-1 rounded-xl">
                    <button @click="viewMode = 'table'" 
                            :class="viewMode === 'table' ? 'bg-white text-slate-900 shadow-2xs font-black' : 'text-slate-500 hover:text-slate-800 font-semibold'"
                            type="button" 
                            class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs transition-all">
                        <span>📋</span>
                        <span>Roster Table</span>
                    </button>
                    <button @click="viewMode = 'grid'" 
                            :class="viewMode === 'grid' ? 'bg-white text-slate-900 shadow-2xs font-black' : 'text-slate-500 hover:text-slate-800 font-semibold'"
                            type="button" 
                            class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs transition-all">
                        <span>🗂️</span>
                        <span>Card Grid</span>
                    </button>
                </div>

                <div class="h-6 w-px bg-slate-200 hidden sm:block"></div>

                <!-- Status Filter Tabs: [ All ] [ Present ] [ Late ] [ Absent ] [ Leave ] -->
                <div class="flex flex-wrap items-center gap-1.5 text-xs">
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mr-1">Status:</span>
                    
                    <button @click="statusFilter = 'all'" 
                            :class="statusFilter === 'all' ? 'bg-[#E4262A] text-white shadow-md shadow-[#E4262A]/20 font-black' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 font-semibold'"
                            type="button"
                            class="px-3 py-1.5 rounded-xl transition-all">
                        All ({{ $summary->count() }})
                    </button>

                    <button @click="statusFilter = 'present'" 
                            :class="statusFilter === 'present' ? 'bg-emerald-600 text-white shadow-2xs font-black' : 'bg-emerald-50 text-emerald-800 hover:bg-emerald-100 font-semibold'"
                            type="button"
                            class="px-3 py-1.5 rounded-xl transition-all">
                        🟢 Present
                    </button>

                    <button @click="statusFilter = 'late'" 
                            :class="statusFilter === 'late' ? 'bg-amber-600 text-white shadow-2xs font-black' : 'bg-amber-50 text-amber-800 hover:bg-amber-100 font-semibold'"
                            type="button"
                            class="px-3 py-1.5 rounded-xl transition-all">
                        🟠 Late
                    </button>

                    <button @click="statusFilter = 'absent'" 
                            :class="statusFilter === 'absent' ? 'bg-rose-600 text-white shadow-2xs font-black' : 'bg-rose-50 text-rose-800 hover:bg-rose-100 font-semibold'"
                            type="button"
                            class="px-3 py-1.5 rounded-xl transition-all">
                        🔴 Absent
                    </button>

                    <button @click="statusFilter = 'leave'" 
                            :class="statusFilter === 'leave' ? 'bg-blue-600 text-white shadow-2xs font-black' : 'bg-blue-50 text-blue-800 hover:bg-blue-100 font-semibold'"
                            type="button"
                            class="px-3 py-1.5 rounded-xl transition-all">
                        🔵 Leave
                    </button>
                </div>

            </div>

            <!-- Right: Search Employee & Shift Filter -->
            <div class="flex flex-wrap items-center gap-2.5">
                
                <!-- Live Search Box -->
                <div class="relative">
                    <input type="text" 
                           x-model="searchQuery"
                           placeholder="Search Employee (Name, ID)..." 
                           class="w-56 sm:w-64 px-3.5 py-2 pl-9 bg-slate-50 hover:bg-white focus:bg-white border border-slate-300 rounded-xl text-xs font-bold focus:ring-2 focus:ring-[#E4262A] shadow-2xs transition-all">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <button x-show="searchQuery" @click="searchQuery = ''" type="button" class="absolute right-2.5 top-2.5 text-slate-400 hover:text-slate-600 text-xs">✕</button>
                </div>

                <!-- Shift Filter -->
                <select x-model="shiftFilter" class="px-3 py-2 bg-slate-50 hover:bg-white border border-slate-300 rounded-xl text-xs font-bold text-slate-700 shadow-2xs focus:ring-2 focus:ring-[#E4262A]">
                    <option value="all">All Shifts</option>
                    <option value="day">🌞 Day Shift</option>
                    <option value="night">🌙 Night Shift</option>
                    <option value="custom">⚙️ Custom Shift</option>
                    @foreach($shifts as $s)
                        <option value="{{ $s->id }}">{{ $s->type === 'night' ? '🌙' : '🌞' }} {{ $s->name }}</option>
                    @endforeach
                </select>

                <!-- Clear / Reset Filter Button -->
                <button x-show="searchQuery || shiftFilter !== 'all' || statusFilter !== 'all'" 
                        @click="searchQuery = ''; shiftFilter = 'all'; statusFilter = 'all'" 
                        type="button"
                        class="px-3 py-2 text-xs font-bold text-slate-600 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 rounded-xl shadow-2xs transition-colors">
                    ✕ Reset
                </button>
            </div>

        </div>

        <!-- 2. ONE MAIN SUMMARY SHEET: TABLE VIEW (MAIN FOCUS OF PAGE) -->
        <div x-show="viewMode === 'table'" class="bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden">
            
            <!-- Table Usability Notification & Freeze Panes Bar -->
            <div class="px-6 py-3.5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between text-xs text-slate-500 font-semibold gap-2">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span>All Employees displayed together in <strong>One Single Sheet</strong> ({{ $summary->count() }} active staff)</span>
                </div>
                <div class="flex items-center gap-3 text-[11px] text-slate-400 font-medium">
                    <span>💡 Sticky Header &amp; Employee column enabled &bull; Horizontal scroll on desktop</span>
                </div>
            </div>

            <!-- Spreadsheet Scroll Container with Sticky Header & First Column -->
            <div class="overflow-x-auto max-h-[750px] relative">
                <table class="w-full text-left text-xs border-collapse">
                    
                    <!-- STICKY TABLE HEADER (SECTION 4 & SECTION 8) -->
                    <thead class="sticky top-0 z-20 bg-slate-100 text-slate-700 font-black uppercase tracking-wider border-b-2 border-slate-300 shadow-xs">
                        <tr>
                            <!-- 1. Employee (Sticky Left Column) -->
                            <th class="sticky left-0 z-30 bg-slate-100 px-5 py-4 text-left align-middle shadow-[2px_0_5px_-2px_rgba(0,0,0,0.08)] min-w-[220px]">
                                <span>Employee</span>
                            </th>

                            <!-- 2. Shift -->
                            <!-- 2. Shift -->
                            <th class="px-4 py-4 text-left align-middle min-w-[150px]">
                                <span>Shift</span>
                            </th>

                            <!-- 3. Regular Office Work (9:00 AM - 5:00 PM) -->
                            <th class="px-3.5 py-4 text-center align-middle min-w-[130px] bg-slate-100/90 text-slate-900 border-x border-slate-200" title="9:00 AM - 5:00 PM Office Only">
                                <span>Regular Office</span>
                            </th>

                            <!-- 4. Worked Days -->
                            <th class="px-3.5 py-4 text-center align-middle min-w-[110px] bg-emerald-50/70 text-emerald-950 border-r border-emerald-100">
                                <span>Worked Days</span>
                            </th>

                            <!-- 5. Late Days -->
                            <th class="px-3 py-4 text-center align-middle min-w-[80px]">
                                <span>Late Days</span>
                            </th>

                            <!-- 6. Absent Days -->
                            <th class="px-3 py-4 text-center align-middle min-w-[80px]">
                                <span>Absent</span>
                            </th>

                            <!-- 7. Leave Days -->
                            <th class="px-3 py-4 text-center align-middle min-w-[80px]">
                                <span>Leave</span>
                            </th>

                            <!-- 8. Overtime (OT) (5:00 PM - 7:00 PM Office) -->
                            <th class="px-3.5 py-4 text-center align-middle min-w-[100px] bg-purple-50/70 text-purple-900 border-x border-purple-100" title="5:00 PM - 7:00 PM Office Only">
                                <span>OT</span>
                            </th>

                            <!-- 9. Night Work (7:00 PM Onwards Office) -->
                            <th class="px-3.5 py-4 text-center align-middle min-w-[110px] bg-indigo-50/70 text-indigo-900 border-r border-indigo-100" title="Office Work After 7:00 PM (Days)">
                                <span>Night (Days)</span>
                            </th>

                            <!-- 10. Remote Work (Home / Remote) -->
                            <th class="px-3.5 py-4 text-center align-middle min-w-[110px] bg-sky-50/70 text-sky-900 border-r border-sky-100" title="Home / Remote Work">
                                <span>Remote Work</span>
                            </th>

                            <!-- 11. Total Productive Hours -->
                            <th class="px-3.5 py-4 text-center align-middle min-w-[110px] bg-brand-50/60 text-brand-900 border-r border-brand-100" title="Combined Productive Hours">
                                <span>Total Hours</span>
                            </th>

                            <!-- 12. Actions -->
                            <th class="no-print px-4 py-4 text-center align-middle min-w-[110px]">
                                <span>Action</span>
                            </th>
                        </tr>
                    </thead>

                    <!-- TABLE BODY (ALL EMPLOYEES DISPLAYED TOGETHER IN ONE MAIN SHEET) -->
                    <tbody class="divide-y divide-slate-100">
                        @forelse($summary as $row)
                            @php
                                $emp = $row['employee'];
                                $attendancePct = $row['working_days'] > 0 ? round(($row['days_worked'] / $row['working_days']) * 100, 1) : 0;
                                $rowJson = [
                                    'id' => $emp->id,
                                    'name' => $emp->full_name,
                                    'emp_id' => $emp->employee_id,
                                    'avatar' => $emp->avatar_url,
                                    'position' => $emp->job_position,
                                    'shift_name' => $row['shift_name'],
                                    'shift_type' => $row['shift_type'],
                                    'shift_time' => $row['shift_time'],
                                    'working_days' => $row['working_days'],
                                    'expected_hours' => $row['expected_hours'],
                                    'days_worked' => $row['days_worked'],
                                    'regular_office_hours' => $row['regular_office_hours'] ?? $row['total_hours'],
                                    'total_hours' => $row['regular_office_hours'] ?? $row['total_hours'],
                                    'days_late' => $row['days_late'],
                                    'total_late_minutes' => $row['total_late_minutes'],
                                    'days_absent' => $row['days_absent'],
                                    'days_leave' => $row['days_leave'],
                                    'remote_work_hours' => $row['remote_work_hours'],
                                    'remote_work_days' => $row['remote_work_days'],
                                    'overtime_hours' => $row['total_overtime'],
                                    'night_hours' => 0,
                                    'night_days' => $row['night_days'] ?? 0,
                                    'combined_total_hours' => $row['combined_total_hours'],
                                    'daily_records' => $row['daily_records'],
                                ];
                            @endphp
                            <tr x-show="(statusFilter === 'all' 
                                        || (statusFilter === 'present' && {{ $row['days_worked'] > 0 ? 'true' : 'false' }})
                                        || (statusFilter === 'late' && {{ $row['days_late'] > 0 ? 'true' : 'false' }})
                                        || (statusFilter === 'absent' && {{ $row['days_absent'] > 0 ? 'true' : 'false' }})
                                        || (statusFilter === 'leave' && {{ $row['days_leave'] > 0 ? 'true' : 'false' }}))
                                        && (shiftFilter === 'all' || shiftFilter === '{{ $row['shift_type'] }}' || shiftFilter === '{{ $emp->assigned_shift_id }}')
                                        && (searchQuery === '' || {{ json_encode(strtolower($emp->full_name . ' ' . $emp->employee_id)) }}.includes(searchQuery.toLowerCase()))"
                                class="hover:bg-red-50/30 transition-colors group">
                                
                                <!-- Column 1: Employee (Sticky Left Column) -->
                                <td class="sticky left-0 z-10 bg-white group-hover:bg-[#fff7f7] px-5 py-3.5 align-middle shadow-[2px_0_5px_-2px_rgba(0,0,0,0.06)]">
                                    <div class="flex items-center gap-3">
                                        <img src="{{ $emp->avatar_url }}" alt="{{ $emp->full_name }}" class="w-9 h-9 rounded-2xl object-cover ring-2 ring-slate-100 group-hover:ring-[#E4262A]/40 transition-all shadow-2xs shrink-0">
                                        <div class="min-w-0">
                                            <a href="{{ route('admin.employees.show', $emp) }}" class="font-black text-slate-900 hover:text-[#E4262A] block text-xs tracking-tight truncate">
                                                {{ $emp->full_name }}
                                            </a>
                                            <div class="flex items-center gap-1.5 mt-0.5">
                                                <span class="text-[10px] text-slate-400 font-mono font-bold">{{ $emp->employee_id }}</span>
                                                <span class="text-slate-300">&bull;</span>
                                                <span class="text-[10px] text-slate-500 font-medium truncate">{{ $emp->job_position }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Column 2: Shift -->
                                <td class="px-4 py-3.5 align-middle">
                                    <div class="space-y-0.5">
                                        <span class="inline-flex items-center gap-1.5 font-bold text-slate-800 text-xs">
                                            <span>{{ $row['shift_type'] === 'night' ? '🌙' : '🌞' }}</span>
                                            <span>{{ $row['shift_name'] }}</span>
                                        </span>
                                        <span class="text-[10px] text-slate-400 block font-mono">{{ $row['shift_time'] }}</span>
                                    </div>
                                </td>

                                <!-- Column 3: Regular Office Work (9:00 AM - 5:00 PM) -->
                                <td class="px-3.5 py-3.5 text-center font-mono align-middle bg-slate-50/80 border-x border-slate-200">
                                    <span class="text-xs font-black text-slate-900 block">{{ number_format($row['regular_office_hours'] ?? $row['total_hours'], 1) }}h</span>
                                    <span class="text-[9px] text-slate-400 block font-normal">9AM - 5PM</span>
                                </td>

                                <!-- Column 4: Worked Days -->
                                <td class="px-3.5 py-3.5 text-center align-middle bg-emerald-50/20 border-r border-emerald-100">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-emerald-100 text-emerald-950 font-black font-mono text-xs border border-emerald-300/70">
                                        {{ $row['days_worked'] }} Days
                                    </span>
                                    <div class="w-16 mx-auto bg-slate-200/80 rounded-full h-1 mt-1.5 overflow-hidden">
                                        <div class="bg-emerald-500 h-1 rounded-full" style="width: {{ min(100, $attendancePct) }}%"></div>
                                    </div>
                                </td>

                                <!-- Column 5: Late Days -->
                                <td class="px-3 py-3.5 text-center font-mono align-middle">
                                    @if($row['days_late'] > 0)
                                        <span class="px-2 py-0.5 rounded-lg bg-amber-50 text-amber-900 font-black border border-amber-200 text-xs">
                                            {{ $row['days_late'] }}
                                        </span>
                                        @if($row['total_late_minutes'] > 0)
                                            <span class="block text-[9px] text-amber-600 font-bold mt-0.5">+{{ $row['total_late_minutes'] }}m</span>
                                        @endif
                                    @else
                                        <span class="text-slate-300">0</span>
                                    @endif
                                </td>

                                <!-- Column 6: Absent Days -->
                                <td class="px-3 py-3.5 text-center font-mono align-middle">
                                    @if($row['days_absent'] > 0)
                                        <span class="px-2 py-0.5 rounded-lg bg-rose-50 text-rose-900 font-black border border-rose-200 text-xs">
                                            {{ $row['days_absent'] }}
                                        </span>
                                    @else
                                        <span class="text-slate-300">0</span>
                                    @endif
                                </td>

                                <!-- Column 7: Leave Days -->
                                <td class="px-3 py-3.5 text-center font-mono align-middle">
                                    @if($row['days_leave'] > 0)
                                        <span class="px-2 py-0.5 rounded-lg bg-blue-50 text-blue-900 font-black border border-blue-200 text-xs">
                                            {{ $row['days_leave'] }}
                                        </span>
                                    @else
                                        <span class="text-slate-300">0</span>
                                    @endif
                                </td>

                                <!-- Column 8: Overtime (OT) (5:00 PM - 7:00 PM Office) -->
                                <td class="px-3.5 py-3.5 text-center font-mono align-middle bg-purple-50/20 border-x border-purple-100">
                                    @if($row['total_overtime'] > 0)
                                        <span class="px-2 py-0.5 rounded-md text-[11px] font-black bg-purple-100 text-purple-900 border border-purple-200 inline-block">
                                            +{{ number_format($row['total_overtime'], 1) }}h
                                        </span>
                                    @else
                                        <span class="text-slate-300">&mdash;</span>
                                    @endif
                                </td>

                                <!-- Column 9: Night Work (7:00 PM Onwards Office) -->
                                <td class="px-3.5 py-3.5 text-center font-mono align-middle bg-indigo-50/20 border-r border-indigo-100">
                                    @if(($row['night_days'] ?? 0) > 0)
                                        <span class="px-2 py-0.5 rounded-md text-[11px] font-black bg-indigo-100 text-indigo-900 border border-indigo-200 inline-block">
                                            🌙 {{ $row['night_days'] }} {{ $row['night_days'] == 1 ? 'Day' : 'Days' }}
                                        </span>
                                    @else
                                        <span class="text-slate-300">&mdash;</span>
                                    @endif
                                </td>

                                <!-- Column 10: Remote Work (Home / Remote) -->
                                <td class="px-3.5 py-3.5 text-center font-mono align-middle bg-sky-50/20 border-r border-sky-100">
                                    @if($row['remote_work_hours'] > 0)
                                        <span class="px-2 py-0.5 rounded-md text-[11px] font-black bg-sky-100 text-sky-900 border border-sky-200 inline-block">
                                            +{{ number_format($row['remote_work_hours'], 1) }}h
                                        </span>
                                    @else
                                        <span class="text-slate-300">&mdash;</span>
                                    @endif
                                </td>

                                <!-- Column 11: Total Productive Hours -->
                                <td class="px-3.5 py-3.5 text-center font-mono align-middle bg-brand-50/30 border-r border-brand-100 font-black text-brand-900">
                                    <span class="text-xs">{{ number_format($row['combined_total_hours'], 1) }}h</span>
                                </td>

                                <!-- Column 12: Actions (Section 9 View Details Modal & Analytics) -->
                                <td class="no-print px-4 py-3.5 text-center align-middle">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <a href="{{ route('admin.reports.analytics', ['employee_id' => $emp->id, 'month' => request('month', now()->format('Y-m'))]) }}" 
                                           class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-red-50 hover:bg-[#E4262A] text-[#E4262A] hover:text-white font-bold text-xs border border-red-100 transition-all shadow-2xs"
                                           title="View Monthly Attendance Analytics & Pie Chart">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"/></svg>
                                            <span>Analytics</span>
                                        </a>
                                        <button @click="openDetails({{ Js::from($rowJson) }})" 
                                                type="button" 
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-800 text-slate-700 hover:text-white font-bold text-xs shadow-2xs hover:shadow-md transition-all cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            <span>Details</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" class="px-6 py-12 text-center text-slate-400 text-xs">
                                    <div class="max-w-xs mx-auto space-y-2">
                                        <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto text-xl">
                                            📋
                                        </div>
                                        <p class="font-bold text-slate-700">No active employees found</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                    <!-- 5. SUMMARY ROW / TOTAL ROW (SECTION 5) -->
                    <tfoot class="bg-slate-900 text-white font-black text-xs border-t-2 border-slate-950 sticky bottom-0 z-20">
                        <tr>
                            <!-- Total Label (Sticky Left) -->
                            <td class="sticky left-0 z-30 bg-slate-900 text-white px-5 py-4 align-middle shadow-[2px_0_5px_-2px_rgba(0,0,0,0.3)]">
                                <div class="flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#E4262A]"></span>
                                    <span class="font-black tracking-wider uppercase text-sm">TOTAL</span>
                                    <span class="text-[11px] font-mono text-slate-400 font-normal">({{ $summary->count() }} Employees)</span>
                                </div>
                            </td>

                            <!-- Shift column in total -->
                            <td class="px-4 py-4 text-slate-400 font-normal align-middle">
                                <span>&mdash;</span>
                            </td>

                            <!-- Regular Office Work in total -->
                            <td class="px-3.5 py-4 text-center font-mono align-middle text-slate-200">
                                <span class="text-sm font-black">{{ number_format($totalCumulativeHours, 1) }}h</span>
                                <span class="block text-[9px] text-slate-400 font-sans">9AM - 5PM</span>
                            </td>

                            <!-- Worked Days total -->
                            <td class="px-3.5 py-4 text-center font-mono align-middle text-emerald-300">
                                <span class="text-sm font-black">{{ $totalDaysWorkedAll }} Days</span>
                            </td>

                            <!-- Late Days total -->
                            <td class="px-3 py-4 text-center font-mono align-middle text-amber-300">
                                <span class="text-sm font-black">{{ $totalLateDaysAll }}</span>
                            </td>

                            <!-- Absent Days total -->
                            <td class="px-3 py-4 text-center font-mono align-middle text-rose-300">
                                <span class="text-sm font-black">{{ $totalAbsentDaysAll }}</span>
                            </td>

                            <!-- Leave Days total -->
                            <td class="px-3 py-4 text-center font-mono align-middle text-blue-300">
                                <span class="text-sm font-black">{{ $totalLeaveDaysAll }}</span>
                            </td>

                            <!-- Overtime (OT) Hours total -->
                            <td class="px-3.5 py-4 text-center font-mono align-middle text-purple-300">
                                <span class="text-sm font-black">+{{ number_format($totalOvertimeAll, 1) }}h</span>
                            </td>

                            <!-- Night Work Days total -->
                            <td class="px-3.5 py-4 text-center font-mono align-middle text-indigo-300">
                                <span class="text-sm font-black">{{ $totalNightDaysAll ?? 0 }}d</span>
                            </td>

                            <!-- Remote Hours total -->
                            <td class="px-3.5 py-4 text-center font-mono align-middle text-sky-300">
                                <span class="text-sm font-black">+{{ number_format($totalApprovedRemoteHoursAll, 1) }}h</span>
                            </td>

                            <!-- Combined Total Hours total -->
                            <td class="px-3.5 py-4 text-center font-mono align-middle text-brand-300">
                                <span class="text-sm font-black">{{ number_format($grandTotalHoursAll, 1) }}h</span>
                            </td>

                            <!-- Action column in total -->
                            <td class="no-print px-4 py-4 text-center text-slate-500 align-middle">
                                <span>&mdash;</span>
                            </td>
                        </tr>
                    </tfoot>

                </table>
            </div>
        </div>

        <!-- VIEW 2: EMPLOYEE CARDS BENTO GRID (PRESERVED FOR DUAL-VIEW) -->
        <div x-show="viewMode === 'grid'" x-cloak class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($summary as $row)
                @php
                    $emp = $row['employee'];
                    $attendancePct = $row['working_days'] > 0 ? round(($row['days_worked'] / $row['working_days']) * 100, 1) : 0;
                    $rowJson = [
                        'id' => $emp->id,
                        'name' => $emp->full_name,
                        'emp_id' => $emp->employee_id,
                        'avatar' => $emp->avatar_url,
                        'position' => $emp->job_position,
                        'shift_name' => $row['shift_name'],
                        'shift_type' => $row['shift_type'],
                        'shift_time' => $row['shift_time'],
                        'working_days' => $row['working_days'],
                        'expected_hours' => $row['expected_hours'],
                        'days_worked' => $row['days_worked'],
                        'regular_office_hours' => $row['regular_office_hours'] ?? $row['total_hours'],
                        'total_hours' => $row['regular_office_hours'] ?? $row['total_hours'],
                        'days_late' => $row['days_late'],
                        'total_late_minutes' => $row['total_late_minutes'],
                        'days_absent' => $row['days_absent'],
                        'days_leave' => $row['days_leave'],
                        'remote_work_hours' => $row['remote_work_hours'],
                        'remote_work_days' => $row['remote_work_days'],
                        'overtime_hours' => $row['total_overtime'],
                        'night_hours' => $row['total_night_hours'] ?? 0,
                        'combined_total_hours' => $row['combined_total_hours'],
                        'daily_records' => $row['daily_records'],
                    ];
                @endphp
                <div x-show="(statusFilter === 'all' 
                            || (statusFilter === 'present' && {{ $row['days_worked'] > 0 ? 'true' : 'false' }})
                            || (statusFilter === 'late' && {{ $row['days_late'] > 0 ? 'true' : 'false' }})
                            || (statusFilter === 'absent' && {{ $row['days_absent'] > 0 ? 'true' : 'false' }})
                            || (statusFilter === 'leave' && {{ $row['days_leave'] > 0 ? 'true' : 'false' }}))
                            && (shiftFilter === 'all' || shiftFilter === '{{ $row['shift_type'] }}' || shiftFilter === '{{ $emp->assigned_shift_id }}')
                            && (searchQuery === '' || {{ json_encode(strtolower($emp->full_name . ' ' . $emp->employee_id)) }}.includes(searchQuery.toLowerCase()))"
                     class="bg-white rounded-3xl p-6 border border-slate-200/90 shadow-2xs hover:shadow-xl hover:-translate-y-1 transition-all duration-300 flex flex-col justify-between group">
                    <div>
                        <!-- Employee Header -->
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <img src="{{ $emp->avatar_url }}" alt="{{ $emp->full_name }}" class="w-12 h-12 rounded-2xl object-cover ring-2 ring-slate-100 group-hover:ring-[#E4262A] transition-all shadow-2xs">
                                <div>
                                    <h4 class="font-black text-slate-900 text-sm tracking-tight group-hover:text-[#E4262A] transition-colors">{{ $emp->full_name }}</h4>
                                    <p class="text-[11px] text-slate-500 font-semibold">{{ $emp->job_position }}</p>
                                    <span class="text-[10px] text-slate-400 font-mono">{{ $emp->employee_id }}</span>
                                </div>
                            </div>
                            
                            <span class="px-2.5 py-1 rounded-xl text-[10px] font-black uppercase tracking-wider {{ $row['shift_type'] === 'night' ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                {{ $row['shift_type'] === 'night' ? '🌙 Night' : '🌞 Day' }}
                            </span>
                        </div>

                        <!-- Progress Bar & Days Worked -->
                        <div class="mt-5 p-4 rounded-2xl bg-slate-50 border border-slate-100">
                            <div class="flex items-center justify-between text-xs mb-2">
                                <span class="font-extrabold text-slate-700">Days Worked:</span>
                                <span class="font-mono font-black text-emerald-700">{{ $row['days_worked'] }} / {{ $row['working_days'] }} days ({{ $attendancePct }}%)</span>
                            </div>
                            <div class="w-full bg-slate-200/80 rounded-full h-2 overflow-hidden">
                                <div class="bg-gradient-to-r from-emerald-500 to-teal-400 h-2 rounded-full" style="width: {{ min(100, $attendancePct) }}%"></div>
                            </div>
                        </div>

                        <!-- 4 Distinct Classification Metric Pills -->
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 mt-4 text-center text-xs">
                            <div class="p-2 rounded-xl bg-slate-100/80 border border-slate-200" title="9:00 AM - 5:00 PM Office">
                                <span class="text-[9px] font-extrabold uppercase text-slate-600 block">Regular</span>
                                <span class="font-mono font-black text-slate-900 text-xs">{{ number_format($row['regular_office_hours'] ?? $row['total_hours'], 1) }}h</span>
                            </div>
                            <div class="p-2 rounded-xl bg-purple-50/70 border border-purple-100" title="5:00 PM - 7:00 PM Office">
                                <span class="text-[9px] font-extrabold uppercase text-purple-800 block">OT</span>
                                <span class="font-mono font-black text-purple-700 text-xs">+{{ number_format($row['total_overtime'], 1) }}h</span>
                            </div>
                            <div class="p-2 rounded-xl bg-indigo-50/70 border border-indigo-100" title="Office Work After 7:00 PM">
                                <span class="text-[9px] font-extrabold uppercase text-indigo-800 block">Night</span>
                                <span class="font-mono font-black text-indigo-700 text-xs">🌙 {{ $row['night_days'] ?? 0 }} {{ ($row['night_days'] ?? 0) == 1 ? 'Day' : 'Days' }}</span>
                            </div>
                            <div class="p-2 rounded-xl bg-sky-50/70 border border-sky-100" title="Home / Remote">
                                <span class="text-[9px] font-extrabold uppercase text-sky-800 block">Remote</span>
                                <span class="font-mono font-black text-sky-700 text-xs">+{{ number_format($row['remote_work_hours'], 1) }}h</span>
                            </div>
                        </div>

                        <!-- Combined Productive strip -->
                        <div class="mt-3 p-2 rounded-xl bg-brand-50/50 border border-brand-100 text-xs flex items-center justify-between text-brand-900">
                            <span class="font-bold text-[11px]">Combined Total:</span>
                            <span class="font-mono font-black text-xs">{{ number_format($row['combined_total_hours'], 1) }} hrs</span>
                        </div>

                        <!-- Late & Absent Alerts -->
                        <div class="flex flex-wrap items-center gap-2 mt-3 text-[11px] font-semibold">
                            @if($row['days_late'] > 0)
                                <span class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-800 border border-amber-200 font-bold">⚠️ {{ $row['days_late'] }} Late</span>
                            @endif
                            @if($row['days_absent'] > 0)
                                <span class="px-2 py-0.5 rounded-md bg-rose-50 text-rose-800 border border-rose-200 font-bold">🔴 {{ $row['days_absent'] }} Absent</span>
                            @endif
                            @if($row['days_leave'] > 0)
                                <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-800 border border-blue-200 font-bold">🔵 {{ $row['days_leave'] }} Leave</span>
                            @endif
                        </div>
                    </div>

                    <!-- Footer Action -->
                    <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between">
                        <span class="text-[11px] text-slate-400 font-mono">{{ $row['days_off'] ?? 0 }} Weekend Off</span>
                        <button @click="openDetails({{ Js::from($rowJson) }})" 
                                type="button" 
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-red-50 hover:bg-[#E4262A] text-[#E4262A] hover:text-white font-black text-xs transition-all shadow-2xs">
                            <span>View Details</span>
                            <span>&rarr;</span>
                        </button>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- 9. OPTIONAL EMPLOYEE DETAILS MODAL (SECTION 9: WITHOUT LEAVING THE PAGE) -->
        <div x-show="selectedEmployee !== null" 
             x-cloak 
             @keydown.escape.window="closeDetails()"
             class="fixed inset-0 z-50 overflow-y-auto" 
             style="display: none;">
            
            <!-- Backdrop -->
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" @click="closeDetails()"></div>

            <!-- Modal Dialog Window -->
            <div class="relative min-h-screen flex items-center justify-center p-4 sm:p-6">
                <div class="relative bg-white w-full max-w-4xl rounded-3xl shadow-2xl border border-slate-200 overflow-hidden text-left" 
                     @click.stop>
                    
                    <template x-if="selectedEmployee !== null">
                        <div>
                            <!-- Modal Header Banner -->
                            <div class="bg-gradient-to-r from-slate-900 via-slate-800 to-slate-900 text-white p-6 relative">
                                <button @click="closeDetails()" 
                                        type="button" 
                                        class="absolute top-5 right-5 p-2 rounded-2xl bg-white/10 hover:bg-white/20 text-white transition-colors cursor-pointer">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>

                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                    <div class="flex items-center gap-4">
                                        <img :src="selectedEmployee.avatar" :alt="selectedEmployee.name" class="w-14 h-14 rounded-2xl object-cover ring-2 ring-white/30 shadow-md">
                                        <div>
                                            <div class="flex items-center gap-2">
                                                <h3 class="text-xl font-black text-white" x-text="selectedEmployee.name"></h3>
                                                <span class="px-2 py-0.5 rounded-lg text-[10px] font-black uppercase tracking-wider bg-white/15 text-white border border-white/20" x-text="selectedEmployee.shift_type === 'night' ? '🌙 Night' : '🌞 Day'"></span>
                                            </div>
                                            <p class="text-xs text-slate-300 font-semibold" x-text="selectedEmployee.position + ' • ' + selectedEmployee.emp_id"></p>
                                            <span class="text-[11px] text-slate-400 font-mono mt-0.5 block" x-text="'Assigned Shift: ' + selectedEmployee.shift_name + ' (' + selectedEmployee.shift_time + ')'"></span>
                                        </div>
                                    </div>

                                    <div class="text-right sm:pr-8">
                                        <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block">Month Overview</span>
                                        <span class="text-base font-black font-mono text-white">{{ $parsedDate->format('F Y') }}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Modal Content Body -->
                            <div class="p-6 space-y-6 max-h-[70vh] overflow-y-auto">
                                
                                <!-- Month Performance Snapshot Metrics Cards -->
                                <!-- Month Performance Snapshot Metrics Cards (Strict Work Classification) -->
                                <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-2.5">
                                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200/80">
                                        <span class="text-[9px] font-extrabold uppercase text-slate-400 block">Working Target</span>
                                        <span class="text-sm font-black font-mono text-slate-800" x-text="selectedEmployee.working_days + ' Days'"></span>
                                        <span class="text-[9px] text-slate-400 font-mono block" x-text="selectedEmployee.expected_hours + 'h target'"></span>
                                    </div>

                                    <div class="p-3 rounded-2xl bg-slate-100 border border-slate-300">
                                        <span class="text-[9px] font-extrabold uppercase text-slate-700 block">Regular Office</span>
                                        <span class="text-sm font-black font-mono text-slate-900" x-text="(selectedEmployee.regular_office_hours || selectedEmployee.total_hours).toFixed(1) + 'h'"></span>
                                        <span class="text-[9px] text-slate-500 font-mono block">9AM - 5PM</span>
                                    </div>

                                    <div class="p-3 rounded-2xl bg-purple-50 border border-purple-200/80">
                                        <span class="text-[9px] font-extrabold uppercase text-purple-700 block">Overtime (OT)</span>
                                        <span class="text-sm font-black font-mono text-purple-800" x-text="'+' + selectedEmployee.overtime_hours.toFixed(1) + 'h'"></span>
                                        <span class="text-[9px] text-purple-600 font-semibold block">5PM - 7PM</span>
                                    </div>

                                    <div class="p-3 rounded-2xl bg-indigo-50 border border-indigo-200/80">
                                        <span class="text-[9px] font-extrabold uppercase text-indigo-700 block">Night Work</span>
                                        <span class="text-sm font-black font-mono text-indigo-800" x-text="(selectedEmployee.night_days || 0) + ' ' + ((selectedEmployee.night_days || 0) === 1 ? 'Day' : 'Days')"></span>
                                        <span class="text-[9px] text-indigo-600 font-semibold block">7PM+ Office</span>
                                    </div>

                                    <div class="p-3 rounded-2xl bg-sky-50 border border-sky-200/80">
                                        <span class="text-[9px] font-extrabold uppercase text-sky-700 block">Remote Work</span>
                                        <span class="text-sm font-black font-mono text-sky-800" x-text="'+' + selectedEmployee.remote_work_hours.toFixed(1) + 'h'"></span>
                                        <span class="text-[9px] text-sky-600 font-mono block" x-text="selectedEmployee.remote_work_days + ' days'"></span>
                                    </div>

                                    <div class="p-3 rounded-2xl bg-amber-50 border border-amber-200/80">
                                        <span class="text-[9px] font-extrabold uppercase text-amber-700 block">Late Days</span>
                                        <span class="text-sm font-black font-mono text-amber-800" x-text="selectedEmployee.days_late"></span>
                                        <span class="text-[9px] text-amber-600 font-mono block" x-text="'+' + selectedEmployee.total_late_minutes + ' min'"></span>
                                    </div>

                                    <div class="p-3 rounded-2xl bg-brand-50 border border-brand-200/80">
                                        <span class="text-[9px] font-extrabold uppercase text-brand-800 block">Combined Total</span>
                                        <span class="text-sm font-black font-mono text-brand-900" x-text="selectedEmployee.combined_total_hours.toFixed(1) + 'h'"></span>
                                        <span class="text-[9px] text-brand-600 font-semibold block">Productive</span>
                                    </div>
                                </div>

                                <!-- Detailed Daily Calendar Breakdown Table -->
                                <div class="border border-slate-200 rounded-2xl overflow-hidden">
                                    <div class="bg-slate-50 px-4 py-3 border-b border-slate-200 flex items-center justify-between">
                                        <h4 class="font-extrabold text-slate-800 text-xs uppercase tracking-wider flex items-center gap-2">
                                            <span>📅</span>
                                            <span>Day-By-Day Monthly Attendance Log &bull; {{ $parsedDate->format('F Y') }}</span>
                                        </h4>
                                        <span class="text-[11px] text-slate-400 font-semibold">Saturdays &amp; Sundays are Off Days</span>
                                    </div>

                                    <div class="overflow-x-auto max-h-80">
                                        <table class="w-full text-left text-xs border-collapse">
                                            <thead class="bg-slate-100 text-slate-600 font-extrabold uppercase tracking-wider sticky top-0 z-10 border-b border-slate-200">
                                                <tr>
                                                    <th class="px-3 py-2.5">Date</th>
                                                    <th class="px-3 py-2.5 text-center">Status</th>
                                                    <th class="px-3 py-2.5 text-center">Check-In</th>
                                                    <th class="px-3 py-2.5 text-center">Check-Out</th>
                                                    <th class="px-3 py-2.5 text-center bg-slate-200/60" title="9:00 AM - 5:00 PM">Regular</th>
                                                    <th class="px-3 py-2.5 text-center bg-purple-50 text-purple-900" title="5:00 PM - 7:00 PM">OT</th>
                                                    <th class="px-3 py-2.5 text-center bg-indigo-50 text-indigo-900" title="7:00 PM Onwards">Night</th>
                                                    <th class="px-3 py-2.5 text-center bg-sky-50 text-sky-900" title="Home/Remote">Remote</th>
                                                    <th class="px-3 py-2.5 text-center bg-brand-50 text-brand-900" title="Combined Total">Total</th>
                                                    <th class="px-4 py-2.5">Notes</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-100 font-mono">
                                                <template x-for="day in selectedEmployee.daily_records" :key="day.date">
                                                    <tr :class="day.is_weekend ? 'bg-slate-50/60 text-slate-400' : 'hover:bg-slate-50/80 text-slate-800'">
                                                        <!-- Date -->
                                                        <td class="px-3 py-2 font-sans font-bold whitespace-nowrap">
                                                            <span x-text="day.day + ' ' + day.day_name"></span>
                                                            <template x-if="day.is_weekend">
                                                                <span class="text-[10px] text-slate-400 font-normal ml-1">(Weekend)</span>
                                                            </template>
                                                        </td>

                                                        <!-- Status Badge -->
                                                        <td class="px-3 py-2 text-center font-sans">
                                                            <template x-if="day.status === 'present'">
                                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800 border border-emerald-200">🟢 Present</span>
                                                            </template>
                                                            <template x-if="day.status === 'late'">
                                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-800 border border-amber-200" x-text="'🟠 Late (' + day.late_minutes + 'm)'"></span>
                                                            </template>
                                                            <template x-if="day.status === 'half_day'">
                                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-yellow-100 text-yellow-800 border border-yellow-200">🟡 Half Day</span>
                                                            </template>
                                                            <template x-if="day.status === 'absent'">
                                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-100 text-rose-800 border border-rose-200">🔴 Absent</span>
                                                            </template>
                                                            <template x-if="day.status === 'leave'">
                                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-blue-100 text-blue-800 border border-blue-200">🔵 Leave</span>
                                                            </template>
                                                            <template x-if="day.status === 'off_day'">
                                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500 border border-slate-200">⚪ Off Day</span>
                                                            </template>
                                                            <template x-if="day.status === 'scheduled'">
                                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-medium bg-slate-100 text-slate-400">Scheduled</span>
                                                            </template>
                                                        </td>

                                                        <!-- Check-in -->
                                                        <td class="px-3 py-2 text-center" x-text="day.check_in || '&mdash;'"></td>

                                                        <!-- Check-out -->
                                                        <td class="px-3 py-2 text-center" x-text="day.check_out || '&mdash;'"></td>

                                                        <!-- Regular Office Hours -->
                                                        <td class="px-3 py-2 text-center font-bold text-slate-900 bg-slate-100/50" x-text="day.regular_hours > 0 ? (day.regular_hours + 'h') : (day.working_hours > 0 ? day.working_hours + 'h' : '&mdash;')"></td>

                                                        <!-- Overtime -->
                                                        <td class="px-3 py-2 text-center text-purple-700 font-bold bg-purple-50/30" x-text="day.overtime_hours > 0 ? ('+' + day.overtime_hours + 'h') : '&mdash;'"></td>

                                                        <!-- Night Work -->
                                                        <td class="px-3 py-2 text-center text-indigo-700 font-bold bg-indigo-50/30">
                                                            <span x-show="day.night_days > 0" class="px-1.5 py-0.5 rounded text-[10px] font-black bg-indigo-100 text-indigo-900 border border-indigo-200">🌙 1 Day</span>
                                                            <span x-show="!day.night_days || day.night_days == 0" class="text-slate-300">&mdash;</span>
                                                        </td>

                                                        <!-- Remote Hours -->
                                                        <td class="px-3 py-2 text-center text-sky-700 font-bold bg-sky-50/30" x-text="day.remote_hours > 0 ? ('+' + day.remote_hours + 'h') : '&mdash;'"></td>

                                                        <!-- Total Productive -->
                                                        <td class="px-3 py-2 text-center text-brand-900 font-black bg-brand-50/40" x-text="day.total_hours > 0 ? (day.total_hours + 'h') : '&mdash;'"></td>

                                                        <!-- Notes -->
                                                        <td class="px-4 py-2 font-sans text-slate-500 text-[11px]" x-text="day.notes || '&mdash;'"></td>
                                                    </tr>
                                                </template>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                            </div>

                            <!-- Modal Footer -->
                            <div class="p-4 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
                                <div class="flex items-center gap-4">
                                    <a :href="'/admin/reports/analytics?employee_id=' + selectedEmployee.id + '&month={{ $month }}'" 
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#E4262A] text-white hover:bg-[#c71d21] font-bold text-xs transition-colors shadow-2xs">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"/></svg>
                                        <span>Open Analytics &amp; Pie Chart</span>
                                    </a>
                                    <a :href="'/admin/attendance?search=' + encodeURIComponent(selectedEmployee.name) + '&month={{ $month }}'" 
                                       class="text-xs font-bold text-slate-600 hover:text-[#E4262A] hover:underline flex items-center gap-1">
                                        <span>Ledger</span>
                                        <span>&rarr;</span>
                                    </a>
                                </div>

                                <button @click="closeDetails()" 
                                        type="button" 
                                        class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs transition-colors cursor-pointer">
                                    Close Details
                                </button>
                            </div>
                        </div>
                    </template>

                </div>
            </div>
        </div>

    </div>

    <!-- MONTHLY ANALYTICS STUDIO CHARTS (ACCORDION / TOGGLEABLE) -->
    <div class="no-print mt-6 grid grid-cols-1 lg:grid-cols-2 gap-6">
        
        <!-- CHART 1: Days Worked per Employee vs Target -->
        <div class="bg-white p-6 rounded-3xl border border-slate-200/90 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider flex items-center gap-2">
                        <span>Workforce Attendance Volume</span>
                        <span class="text-xs font-normal text-slate-400">&bull; {{ $parsedDate->format('M Y') }}</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">Total days worked across active employees in the monthly cycle</p>
                </div>
                <div class="flex items-center gap-1.5 text-[11px] font-bold text-emerald-700 bg-emerald-50 px-3 py-1 rounded-full border border-emerald-100">
                    <span>Target: {{ $totalWorkingDaysInMonth ?? 22 }} Days</span>
                </div>
            </div>
            <div class="h-64 relative">
                <canvas id="monthlyDaysWorkedChart"></canvas>
            </div>
        </div>

        <!-- CHART 2: Hours Worked & Overtime Comparison -->
        <div class="bg-white p-6 rounded-3xl border border-slate-200/90 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider flex items-center gap-2">
                        <span>Logged Hours & Overtime</span>
                        <span class="text-xs font-normal text-slate-400">&bull; Hours</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">Regular shift hours vs approved remote work and overtime</p>
                </div>
                <div class="flex items-center gap-1.5 text-[11px] font-bold text-brand-700 bg-brand-50 px-3 py-1 rounded-full border border-brand-100">
                    <span>Regular &amp; OT</span>
                </div>
            </div>
            <div class="h-64 relative">
                <canvas id="monthlyHoursChart"></canvas>
            </div>
        </div>

    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            
            // Chart 1: Days Worked per Employee
            const daysCtx = document.getElementById('monthlyDaysWorkedChart');
            if (daysCtx) {
                new Chart(daysCtx, {
                    type: 'bar',
                    data: {
                        labels: {!! json_encode($chartEmployeeNames) !!},
                        datasets: [
                            {
                                label: 'Days Worked',
                                data: {!! json_encode($chartDaysWorked) !!},
                                backgroundColor: '#10b981',
                                hoverBackgroundColor: '#059669',
                                borderRadius: 10,
                                barPercentage: 0.6
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: '#0f172a',
                                cornerRadius: 12,
                                padding: 12
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                max: {{ max(25, (int)($totalWorkingDaysInMonth ?? 22) + 2) }},
                                ticks: { precision: 0, font: { family: 'Plus Jakarta Sans', weight: '600' } },
                                grid: { color: 'rgba(226, 232, 240, 0.6)' }
                            },
                            x: {
                                ticks: { font: { family: 'Plus Jakarta Sans', weight: '700', size: 11 } },
                                grid: { display: false }
                            }
                        }
                    }
                });
            }

            // Chart 2: Hours Worked, Extra Work & Overtime Comparison
            const hoursCtx = document.getElementById('monthlyHoursChart');
            if (hoursCtx) {
                new Chart(hoursCtx, {
                    type: 'bar',
                    data: {
                        labels: {!! json_encode($chartEmployeeNames) !!},
                        datasets: [
                            {
                                label: 'Office Hours Worked',
                                data: {!! json_encode($chartHoursWorked) !!},
                                backgroundColor: '#E4262A',
                                hoverBackgroundColor: '#b91c1c',
                                borderRadius: 10,
                                barPercentage: 0.6
                            },
                            {
                                label: 'Remote & Extra Work',
                                data: {!! json_encode($chartExtraWorkHours) !!},
                                backgroundColor: '#0284c7',
                                hoverBackgroundColor: '#0369a1',
                                borderRadius: 10,
                                barPercentage: 0.6
                            },
                            {
                                label: 'Shift Overtime',
                                data: {!! json_encode($chartOvertimeHours) !!},
                                backgroundColor: '#a855f7',
                                hoverBackgroundColor: '#7e22ce',
                                borderRadius: 10,
                                barPercentage: 0.6
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'top',
                                labels: {
                                    boxWidth: 10,
                                    usePointStyle: true,
                                    font: { family: 'Plus Jakarta Sans', weight: '700', size: 11 }
                                }
                            },
                            tooltip: {
                                backgroundColor: '#0f172a',
                                cornerRadius: 12,
                                padding: 12
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: { font: { family: 'Plus Jakarta Sans', weight: '600' } },
                                grid: { color: 'rgba(226, 232, 240, 0.6)' }
                            },
                            x: {
                                ticks: { font: { family: 'Plus Jakarta Sans', weight: '700', size: 11 } },
                                grid: { display: false }
                            }
                        }
                    }
                });
            }

        });
    </script>
    @endpush

</x-app-layout>
