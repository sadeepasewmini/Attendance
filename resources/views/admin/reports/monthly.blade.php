<x-app-layout>
    <x-slot name="header">Monthly Workforce Work Summary &bull; End of Month Report</x-slot>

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
        $chartDaysLate = $summary->pluck('days_late')->toArray();
        $chartDaysAbsent = $summary->pluck('days_absent')->toArray();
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

        <div class="grid grid-cols-5 gap-4 mt-6 pt-4 border-t border-slate-200 text-xs">
            <div>
                <span class="text-[10px] text-slate-500 uppercase font-bold block">Active Workforce</span>
                <span class="font-black text-slate-900">{{ $totalWorkforce }} Employees</span>
            </div>
            <div>
                <span class="text-[10px] text-slate-500 uppercase font-bold block">Monthly Schedule</span>
                <span class="font-black text-slate-900">{{ $totalWorkingDaysInMonth ?? 22 }} Working Days ({{ $totalWeekendDaysInMonth ?? 8 }} Off)</span>
            </div>
            <div>
                <span class="text-[10px] text-slate-500 uppercase font-bold block">Office Hours</span>
                <span class="font-black font-mono text-slate-900">{{ number_format($totalCumulativeHours, 1) }} hrs</span>
            </div>
            <div>
                <span class="text-[10px] text-slate-500 uppercase font-bold block">Remote & Extra Work</span>
                <span class="font-black font-mono text-sky-800">+{{ number_format($totalApprovedExtraHoursAll, 1) }} hrs</span>
            </div>
            <div>
                <span class="text-[10px] text-slate-500 uppercase font-bold block">Total Productive Hours</span>
                <span class="font-black font-mono text-slate-900">{{ number_format($grandTotalHoursAll, 1) }} hrs</span>
            </div>
        </div>
    </div>

    <!-- EXECUTIVE MONTHLY COMMAND HEADER & MONTH STEPPER -->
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
                        Monthly Performance Summary
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs text-white/90 font-mono bg-black/15 border border-white/15 backdrop-blur-md">
                        <svg class="w-3.5 h-3.5 text-white/80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span>{{ $totalWorkingDaysInMonth ?? 22 }} Working Days &bull; {{ $totalWeekendDaysInMonth ?? 8 }} Weekend Off</span>
                    </span>
                </div>

                <h2 class="text-2xl sm:text-3xl lg:text-4xl font-black tracking-tight text-white font-display">
                    End of Month Work Summary
                </h2>
                
                <p class="text-xs sm:text-sm text-white/90 max-w-2xl leading-relaxed">
                    Aggregated days worked and total hours logged for each employee across the entire month of <strong class="text-white">{{ $parsedDate->format('F Y') }}</strong> (Mon &ndash; Fri schedule, Saturdays &amp; Sundays off).
                </p>
            </div>

            <!-- Right: Interactive Month Stepper & Quick Action Buttons -->
            <div class="flex flex-col sm:flex-row lg:flex-col items-start lg:items-end gap-3.5">
                
                <!-- Month Stepper Card -->
                <div class="bg-white/15 backdrop-blur-xl p-2 rounded-2xl border border-white/25 shadow-lg flex items-center gap-2">
                    <a href="{{ route('admin.reports.monthly', array_merge(request()->query(), ['month' => $prevMonth])) }}" 
                       class="p-2 rounded-xl text-white/80 hover:text-white hover:bg-white/15 transition-colors" title="Previous Month ({{ \Carbon\Carbon::parse($prevMonth.'-01')->format('M Y') }})">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    </a>

                    <form action="{{ route('admin.reports.monthly') }}" method="GET" class="flex items-center gap-2 px-2">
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
                       class="p-2 rounded-xl text-white/80 hover:text-white hover:bg-white/15 transition-colors" title="Next Month ({{ \Carbon\Carbon::parse($nextMonth.'-01')->format('M Y') }})">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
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

    <!-- SUMMARY METRICS CARDS (7 PILLARS WITH REMOTE & EXTRA WORK) -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-7 gap-3.5">
        
        <!-- Total Workforce -->
        <div class="bg-white p-5 rounded-3xl border border-slate-200/90 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 relative overflow-hidden group">
            <div class="absolute top-0 inset-x-0 h-1.5 bg-gradient-to-r from-slate-700 to-slate-900"></div>
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Active Staff</span>
                <div class="w-10 h-10 rounded-2xl bg-slate-100 flex items-center justify-center text-slate-700 group-hover:scale-110 transition-transform">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                </div>
            </div>
            <div class="mt-4">
                <span class="text-3xl font-black font-mono text-slate-900 tracking-tight">{{ $totalWorkforce }}</span>
                <span class="block text-[11px] text-slate-400 mt-1">Total Headcount</span>
            </div>
        </div>

        <!-- Month Working Days -->
        <div class="bg-white p-5 rounded-3xl border border-sky-200/90 shadow-sm hover:shadow-xl hover:shadow-sky-500/10 hover:-translate-y-1 transition-all duration-300 relative overflow-hidden group">
            <div class="absolute top-0 inset-x-0 h-1.5 bg-gradient-to-r from-sky-500 to-cyan-400"></div>
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-sky-800">Workdays</span>
                <div class="w-10 h-10 rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center group-hover:scale-110 transition-transform">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </div>
            </div>
            <div class="mt-4">
                <span class="text-3xl font-black font-mono text-sky-700 tracking-tight">{{ $totalWorkingDaysInMonth ?? 22 }}</span>
                <span class="block text-[11px] text-sky-600/80 mt-1 font-semibold">{{ $totalWeekendDaysInMonth ?? 8 }} Weekend Off</span>
            </div>
        </div>

        <!-- Cumulative Office Hours -->
        <div class="bg-white p-5 rounded-3xl border border-brand-200/90 shadow-sm hover:shadow-xl hover:shadow-brand-500/10 hover:-translate-y-1 transition-all duration-300 relative overflow-hidden group">
            <div class="absolute top-0 inset-x-0 h-1.5 bg-gradient-to-r from-brand-500 to-indigo-600"></div>
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-brand-800">Office Hours</span>
                <div class="w-10 h-10 rounded-2xl bg-brand-50 text-brand-600 flex items-center justify-center group-hover:scale-110 transition-transform">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <div class="mt-4">
                <span class="text-3xl font-black font-mono text-brand-700 tracking-tight">{{ number_format($totalCumulativeHours, 1) }}</span>
                <span class="block text-[11px] text-brand-600/80 mt-1 font-semibold">Logged In-Office</span>
            </div>
        </div>

        <!-- Remote & Extra Work (Dedicated Ledger Pillar) -->
        <div class="bg-white p-5 rounded-3xl border border-sky-200/90 shadow-sm hover:shadow-xl hover:shadow-sky-500/10 hover:-translate-y-1 transition-all duration-300 relative overflow-hidden group">
            <div class="absolute top-0 inset-x-0 h-1.5 bg-gradient-to-r from-sky-500 to-indigo-500"></div>
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-sky-800">Remote & Extra</span>
                <div class="w-10 h-10 rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center group-hover:scale-110 transition-transform text-lg">
                    🏠
                </div>
            </div>
            <div class="mt-4">
                <span class="text-3xl font-black font-mono text-sky-700 tracking-tight">+{{ number_format($totalApprovedExtraHoursAll, 1) }}h</span>
                <div class="flex flex-wrap items-center gap-1.5 mt-1 text-[11px]">
                    <span class="text-sky-700 font-semibold">{{ number_format($totalApprovedRemoteHoursAll, 1) }}h Remote</span>
                    @if($totalPendingExtraCountAll > 0)
                        <a href="{{ route('admin.extra-work.index') }}" class="px-1.5 py-0.5 rounded-full bg-amber-100 text-amber-900 font-bold border border-amber-300 text-[10px] hover:bg-amber-200" title="Review pending extra work">
                            ⏳ {{ $totalPendingExtraCountAll }} Pending
                        </a>
                    @endif
                </div>
            </div>
        </div>

        <!-- Total Days Worked -->
        <div class="bg-white p-5 rounded-3xl border border-emerald-200/90 shadow-sm hover:shadow-xl hover:shadow-emerald-500/10 hover:-translate-y-1 transition-all duration-300 relative overflow-hidden group">
            <div class="absolute top-0 inset-x-0 h-1.5 bg-gradient-to-r from-emerald-500 to-teal-400"></div>
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-800">Days Worked</span>
                <div class="w-10 h-10 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center group-hover:scale-110 transition-transform">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <div class="mt-4">
                <span class="text-3xl font-black font-mono text-emerald-700 tracking-tight">{{ $totalDaysWorkedAll }}</span>
                <span class="block text-[11px] text-emerald-600/80 mt-1 font-semibold">Total Shifts Worked</span>
            </div>
        </div>

        <!-- Average Days Worked -->
        <div class="bg-white p-5 rounded-3xl border border-indigo-200/90 shadow-sm hover:shadow-xl hover:shadow-indigo-500/10 hover:-translate-y-1 transition-all duration-300 relative overflow-hidden group">
            <div class="absolute top-0 inset-x-0 h-1.5 bg-gradient-to-r from-indigo-500 to-purple-600"></div>
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-indigo-800">Avg Days / Staff</span>
                <div class="w-10 h-10 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center group-hover:scale-110 transition-transform">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                </div>
            </div>
            <div class="mt-4">
                <span class="text-3xl font-black font-mono text-indigo-700 tracking-tight">{{ $avgDaysWorked }}</span>
                <span class="block text-[11px] text-indigo-600/80 mt-1 font-semibold">Avg Shifts / Staff</span>
            </div>
        </div>

        <!-- Overtime Hours -->
        <div class="bg-white p-5 rounded-3xl border border-purple-200/90 shadow-sm hover:shadow-xl hover:shadow-purple-500/10 hover:-translate-y-1 transition-all duration-300 relative overflow-hidden group">
            <div class="absolute top-0 inset-x-0 h-1.5 bg-gradient-to-r from-purple-500 to-pink-500"></div>
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-purple-800">Overtime</span>
                <div class="w-10 h-10 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center group-hover:scale-110 transition-transform">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                </div>
            </div>
            <div class="mt-4">
                <span class="text-3xl font-black font-mono text-purple-700 tracking-tight">{{ number_format($totalOvertimeAll, 1) }}h</span>
                <span class="block text-[11px] text-purple-600/80 mt-1 font-semibold">Total Shift Overtime</span>
            </div>
        </div>

    </div>

    <!-- WORKFORCE HEALTH PULSE STRIP -->
    <div class="no-print grid grid-cols-1 sm:grid-cols-3 gap-4">
        
        <!-- Attendance Completion Rate -->
        <div class="bg-white p-4.5 rounded-2xl border border-emerald-100 shadow-xs flex items-center justify-between">
            <div class="flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-lg">
                    📊
                </div>
                <div>
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400 block">Workforce Attendance Rate</span>
                    <span class="text-xl font-black font-mono text-emerald-700">{{ $workforceAttendanceRate }}%</span>
                </div>
            </div>
            <span class="text-xs font-mono font-bold text-slate-500 bg-slate-50 px-2.5 py-1 rounded-lg border border-slate-200/80">
                {{ $totalDaysWorkedAll }} / {{ $workforceCapacityDays }} target days
            </span>
        </div>

        <!-- Punctuality Index -->
        <div class="bg-white p-4.5 rounded-2xl border border-brand-100 shadow-xs flex items-center justify-between">
            <div class="flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center font-bold text-lg">
                    🎯
                </div>
                <div>
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400 block">Workforce Punctuality Index</span>
                    <span class="text-xl font-black font-mono text-brand-700">{{ $punctualityRateAll }}%</span>
                </div>
            </div>
            <span class="text-xs font-mono font-bold text-slate-500 bg-slate-50 px-2.5 py-1 rounded-lg border border-slate-200/80">
                {{ $totalOnTimeAll }} on-time shifts
            </span>
        </div>

        <!-- Total Productive Hours (Office + Remote/Extra) -->
        <div class="bg-white p-4.5 rounded-2xl border border-indigo-100 shadow-xs flex items-center justify-between">
            <div class="flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold text-lg">
                    ⚡
                </div>
                <div>
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400 block">Total Productive Hours</span>
                    <span class="text-xl font-black font-mono text-indigo-700">{{ number_format($grandTotalHoursAll, 1) }} hrs</span>
                </div>
            </div>
            <span class="text-xs font-mono font-bold text-slate-500 bg-slate-50 px-2.5 py-1 rounded-lg border border-slate-200/80" title="Office + Approved Remote/Extra">
                {{ number_format($totalCumulativeHours, 1) }}h office + {{ number_format($totalApprovedExtraHoursAll, 1) }}h extra
            </span>
        </div>

    </div>

    <!-- MONTHLY ANALYTICS STUDIO CHARTS -->
    <div class="no-print grid grid-cols-1 lg:grid-cols-2 gap-6">
        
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
                    <p class="text-xs text-slate-500 mt-0.5">Regular shift hours vs approved overtime accrual</p>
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

    <!-- MAIN MONTHLY SUMMARY ROSTER (WITH DUAL VIEW: TABLE & CARD GRID + CLIENT FILTER TABS) -->
    <div x-data="{ viewMode: 'table', activeFilter: 'all', quickSearch: '' }" class="space-y-4">
        
        <!-- Controls & Filter Toolbar -->
        <div class="no-print p-4 sm:p-5 rounded-3xl bg-white border border-slate-200/90 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            
            <!-- Left: View Mode Toggle & Status Filter Tabs -->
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

                <!-- Instant Filter Pills -->
                <div class="flex flex-wrap items-center gap-1.5 text-xs">
                    <button @click="activeFilter = 'all'" 
                            :class="activeFilter === 'all' ? 'bg-[#E4262A] text-white shadow-md shadow-[#E4262A]/20 font-black' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 font-semibold'"
                            class="px-3 py-1.5 rounded-xl transition-all">
                        All Staff ({{ $summary->count() }})
                    </button>
                    <button @click="activeFilter = 'perfect'" 
                            :class="activeFilter === 'perfect' ? 'bg-emerald-600 text-white shadow-2xs font-black' : 'bg-emerald-50 text-emerald-800 hover:bg-emerald-100 font-semibold'"
                            class="px-3 py-1.5 rounded-xl transition-all">
                        ⭐ Target Achieved
                    </button>
                    <button @click="activeFilter = 'attention'" 
                            :class="activeFilter === 'attention' ? 'bg-amber-600 text-white shadow-2xs font-black' : 'bg-amber-50 text-amber-800 hover:bg-amber-100 font-semibold'"
                            class="px-3 py-1.5 rounded-xl transition-all">
                        ⚠️ Late / Absent
                    </button>
                    <button @click="activeFilter = 'overtime'" 
                            :class="activeFilter === 'overtime' ? 'bg-purple-600 text-white shadow-2xs font-black' : 'bg-purple-50 text-purple-800 hover:bg-purple-100 font-semibold'"
                            class="px-3 py-1.5 rounded-xl transition-all">
                        ⚡ Overtime
                    </button>
                    <button @click="activeFilter = 'extrawork'" 
                            :class="activeFilter === 'extrawork' ? 'bg-sky-600 text-white shadow-2xs font-black' : 'bg-sky-50 text-sky-800 hover:bg-sky-100 font-semibold'"
                            class="px-3 py-1.5 rounded-xl transition-all">
                        🏠 Remote & Extra Work ({{ $employeesWithExtraWork }})
                    </button>
                </div>

            </div>

            <!-- Right: Server Search & Shift Filter Form -->
            <form action="{{ route('admin.reports.monthly') }}" method="GET" class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="month" value="{{ $month }}">

                <div class="relative">
                    <input type="text" name="search" value="{{ request('search') }}" 
                           x-model="quickSearch"
                           placeholder="Filter name or ID..." 
                           class="w-48 sm:w-56 px-3.5 py-2 pl-9 bg-slate-50 hover:bg-white focus:bg-white border border-slate-300 rounded-xl text-xs font-bold focus:ring-2 focus:ring-brand-500 shadow-2xs transition-all">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>

                <select name="shift_id" onchange="this.form.submit()" class="px-3 py-2 bg-slate-50 hover:bg-white border border-slate-300 rounded-xl text-xs font-bold text-slate-700 shadow-2xs focus:ring-2 focus:ring-brand-500">
                    <option value="">All Shifts</option>
                    @foreach($shifts as $s)
                        <option value="{{ $s->id }}" {{ request('shift_id') == $s->id ? 'selected' : '' }}>
                            {{ $s->type === 'night' ? '🌙' : '🌞' }} {{ $s->name }}
                        </option>
                    @endforeach
                </select>

                @if(request('search') || request('shift_id'))
                    <a href="{{ route('admin.reports.monthly', ['month' => $month]) }}" class="px-3 py-2 text-xs font-bold text-slate-600 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 rounded-xl shadow-2xs transition-colors">
                        ✕ Reset
                    </a>
                @endif
            </form>

        </div>

        <!-- VIEW 1: MASTER ROSTER TABLE -->
        <div x-show="viewMode === 'table'" class="bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50/90 text-slate-500 font-extrabold uppercase tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-4 text-left align-middle">Employee</th>
                            <th class="px-5 py-4 text-left align-middle">Shift</th>
                            <th class="px-4 py-4 text-center align-middle bg-emerald-50/60 text-emerald-900 border-x border-emerald-100">
                                Days Worked
                            </th>
                            <th class="px-4 py-4 text-center align-middle bg-slate-100/70 text-slate-900 border-r border-slate-200">
                                Office Hours
                            </th>
                            <th class="px-4 py-4 text-center align-middle bg-sky-50/70 text-sky-950 border-r border-sky-200">
                                Remote & Extra Work
                            </th>
                            <th class="px-4 py-4 text-center align-middle bg-brand-50/60 text-brand-900 border-r border-brand-100">
                                Total Hours
                            </th>
                            <th class="px-3 py-4 text-center align-middle">On-Time</th>
                            <th class="px-3 py-4 text-center align-middle">Late</th>
                            <th class="px-3 py-4 text-center align-middle">Absent</th>
                            <th class="px-3 py-4 text-center align-middle">Weekend</th>
                            <th class="px-3 py-4 text-center align-middle">Leave</th>
                            <th class="px-3 py-4 text-center align-middle">Shift OT</th>
                            <th class="no-print px-6 py-4 text-right align-middle">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($summary as $row)
                            @php 
                                $emp = $row['employee']; 
                                $attendancePct = round(($row['days_worked'] / $targetWorkingDays) * 100, 1);
                                $isPerfect = $row['days_worked'] >= $targetWorkingDays;
                                $hasAttention = $row['days_late'] > 0 || $row['days_absent'] > 0;
                                $hasOT = $row['total_overtime'] > 0;
                                $hasExtraWork = $row['extra_works']->isNotEmpty();
                            @endphp
                            <tr x-show="(activeFilter === 'all' 
                                        || (activeFilter === 'perfect' && {{ $isPerfect ? 'true' : 'false' }})
                                        || (activeFilter === 'attention' && {{ $hasAttention ? 'true' : 'false' }})
                                        || (activeFilter === 'overtime' && {{ $hasOT ? 'true' : 'false' }})
                                        || (activeFilter === 'extrawork' && {{ $hasExtraWork ? 'true' : 'false' }}))
                                        && (quickSearch === '' || {{ json_encode(strtolower($emp->full_name . ' ' . $emp->employee_id)) }}.includes(quickSearch.toLowerCase()))" 
                                class="hover:bg-slate-50/80 transition-colors group">
                                
                                <!-- Employee Column -->
                                <td class="px-6 py-4 align-middle">
                                    <div class="flex items-center gap-3">
                                        <div class="relative shrink-0">
                                            <img src="{{ $emp->avatar_url }}" alt="{{ $emp->full_name }}" class="w-10 h-10 rounded-2xl object-cover ring-2 ring-slate-200 shadow-2xs group-hover:ring-brand-400 transition-all">
                                        </div>
                                        <div>
                                            <a href="{{ route('admin.employees.show', $emp) }}" class="font-black text-slate-900 hover:text-brand-600 block text-xs tracking-tight">
                                                {{ $emp->full_name }}
                                            </a>
                                            <div class="flex items-center gap-1.5 mt-0.5">
                                                <span class="text-[10px] text-slate-400 font-mono font-bold">{{ $emp->employee_id }}</span>
                                                <span class="text-slate-300">&bull;</span>
                                                <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-md {{ $emp->job_position === 'Fullstack Dev' ? 'bg-indigo-50 text-indigo-700 border border-indigo-200/60' : 'bg-sky-50 text-sky-700 border border-sky-200/60' }}">
                                                    {{ $emp->job_position }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Shift Column -->
                                <td class="px-5 py-4 align-middle">
                                    <span class="inline-flex items-center gap-1.5 font-bold text-slate-800">
                                        <span>{{ $emp->shift && $emp->shift->type === 'night' ? '🌙' : '🌞' }}</span>
                                        <span>{{ $emp->shift ? $emp->shift->name : 'Unassigned' }}</span>
                                    </span>
                                    @if($emp->shift)
                                        <span class="text-[10px] text-slate-400 block font-mono mt-0.5">{{ $emp->shift->formatted_start_time }} &rarr; {{ $emp->shift->formatted_end_time }}</span>
                                    @endif
                                </td>
                                
                                <!-- DAYS WORKED -->
                                <td class="px-4 py-4 text-center align-middle bg-emerald-50/30 border-x border-emerald-100">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-emerald-100 text-emerald-950 font-black text-xs border border-emerald-300/80 shadow-2xs">
                                        <span>📅</span>
                                        <span>{{ $row['days_worked'] }} Days</span>
                                    </span>
                                    <div class="w-20 mx-auto bg-slate-200/80 rounded-full h-1.5 mt-1.5 overflow-hidden">
                                        <div class="bg-gradient-to-r from-emerald-500 to-teal-400 h-1.5 rounded-full" style="width: {{ min(100, $attendancePct) }}%"></div>
                                    </div>
                                    <span class="text-[10px] text-emerald-700 font-bold block mt-0.5">{{ $attendancePct }}%</span>
                                </td>

                                <!-- OFFICE HOURS WORKED -->
                                <td class="px-4 py-4 text-center align-middle bg-slate-50/40 border-r border-slate-200">
                                    <span class="font-mono text-xs font-black text-slate-800 block">
                                        {{ number_format($row['total_hours'], 1) }}h
                                    </span>
                                    <span class="text-[10px] text-slate-400 font-mono block mt-0.5">
                                        ({{ sprintf('%dh %02dm', floor($row['total_hours']), round(($row['total_hours'] - floor($row['total_hours'])) * 60)) }})
                                    </span>
                                </td>

                                <!-- REMOTE & EXTRA WORK (DUAL LEDGER) -->
                                <td class="px-4 py-4 text-center align-middle bg-sky-50/30 border-r border-sky-100">
                                    @if($row['total_approved_extra_hours'] > 0 || $row['pending_extra_count'] > 0)
                                        <div class="inline-flex flex-col items-center gap-1">
                                            @if($row['remote_work_hours'] > 0)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-black bg-sky-100 text-sky-800 border border-sky-200 shadow-2xs whitespace-nowrap">
                                                    <span>🏠</span>
                                                    <span>{{ number_format($row['remote_work_hours'], 1) }}h Remote</span>
                                                </span>
                                            @endif
                                            @if($row['extra_ot_hours'] > 0)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-black bg-purple-100 text-purple-800 border border-purple-200 shadow-2xs whitespace-nowrap">
                                                    <span>⚡</span>
                                                    <span>{{ number_format($row['extra_ot_hours'], 1) }}h Extra OT</span>
                                                </span>
                                            @endif
                                            @if($row['pending_extra_count'] > 0)
                                                <a href="{{ route('admin.extra-work.index', ['employee_id' => $emp->id]) }}" 
                                                   class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[9px] font-black bg-amber-100 text-amber-900 border border-amber-300 hover:bg-amber-200 transition-colors whitespace-nowrap"
                                                   title="Pending Admin Approval">
                                                    <span>⏳</span>
                                                    <span>{{ $row['pending_extra_count'] }} Pending ({{ number_format($row['pending_extra_hours'], 1) }}h)</span>
                                                </a>
                                            @endif
                                            @if($row['total_approved_extra_hours'] > 0)
                                                <span class="text-[10px] font-mono font-black text-sky-900 block mt-0.5">
                                                    +{{ number_format($row['total_approved_extra_hours'], 1) }}h approved
                                                </span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-slate-300 font-mono text-center block">&mdash;</span>
                                    @endif
                                </td>

                                <!-- COMBINED TOTAL HOURS -->
                                <td class="px-4 py-4 text-center align-middle bg-brand-50/30 border-r border-brand-100">
                                    <span class="font-mono text-sm font-black text-brand-700 block">
                                        {{ number_format($row['combined_total_hours'], 1) }}h
                                    </span>
                                    <span class="text-[9px] text-slate-400 font-mono block mt-0.5">
                                        @if($row['total_approved_extra_hours'] > 0)
                                            <span class="text-emerald-700 font-bold">Office: {{ number_format($row['total_hours'], 1) }}h + Extra: {{ number_format($row['total_approved_extra_hours'], 1) }}h</span>
                                        @else
                                            <span>Office only</span>
                                        @endif
                                    </span>
                                </td>

                                <!-- ON TIME -->
                                <td class="px-3 py-4 text-center font-mono align-middle">
                                    <span class="px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-800 font-bold border border-emerald-200/70">
                                        {{ $row['days_present'] }}
                                    </span>
                                </td>

                                <!-- LATE -->
                                <td class="px-3 py-4 text-center font-mono align-middle">
                                    @if($row['days_late'] > 0)
                                        <span class="px-2 py-0.5 rounded-lg bg-amber-50 text-amber-800 font-bold border border-amber-200/80">
                                            {{ $row['days_late'] }}
                                        </span>
                                        @if($row['total_late_minutes'] > 0)
                                            <span class="block text-[9px] text-amber-600 font-bold mt-0.5">+{{ $row['total_late_minutes'] }}m</span>
                                        @endif
                                    @else
                                        <span class="text-slate-400">0</span>
                                    @endif
                                </td>

                                <!-- ABSENT -->
                                <td class="px-3 py-4 text-center font-mono align-middle">
                                    @if($row['days_absent'] > 0)
                                        <span class="px-2 py-0.5 rounded-lg bg-rose-50 text-rose-800 font-bold border border-rose-200/80">
                                            {{ $row['days_absent'] }}
                                        </span>
                                    @else
                                        <span class="text-slate-400">0</span>
                                    @endif
                                </td>

                                <!-- WEEKEND OFF -->
                                <td class="px-3 py-4 text-center font-mono align-middle">
                                    <span class="px-2 py-0.5 rounded-lg bg-slate-100 text-slate-700 font-bold border border-slate-200">
                                        {{ $row['days_off'] ?? 0 }}
                                    </span>
                                </td>

                                <!-- LEAVE -->
                                <td class="px-3 py-4 text-center font-mono align-middle">
                                    @if($row['days_leave'] > 0)
                                        <span class="px-2 py-0.5 rounded-lg bg-blue-50 text-blue-800 font-bold border border-blue-200/80">
                                            {{ $row['days_leave'] }}
                                        </span>
                                    @else
                                        <span class="text-slate-400">0</span>
                                    @endif
                                </td>

                                <!-- OVERTIME -->
                                <td class="px-3 py-4 text-center font-mono align-middle">
                                    @if($row['total_overtime'] > 0)
                                        <span class="px-2 py-0.5 rounded-lg bg-purple-50 text-purple-800 font-bold border border-purple-200/80">
                                            +{{ number_format($row['total_overtime'], 1) }}h
                                        </span>
                                    @else
                                        <span class="text-slate-400">&mdash;</span>
                                    @endif
                                </td>

                                <!-- ACTION -->
                                <td class="no-print px-6 py-4 text-right align-middle">
                                    <div class="flex flex-col items-end gap-1">
                                        <a href="{{ route('admin.attendance.index', ['search' => $emp->full_name, 'month' => $month]) }}" 
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 hover:text-slate-900 font-black text-xs transition-all shadow-2xs hover:scale-105">
                                            <span>Shift Logs</span>
                                            <span>&rarr;</span>
                                        </a>
                                        @if($hasExtraWork)
                                            <a href="{{ route('admin.extra-work.index', ['employee_id' => $emp->id]) }}" 
                                                class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-800 font-bold text-[10px] border border-sky-200 transition-colors" title="Manage Remote & Extra Work">
                                                <span>🏠 Extra Logs</span>
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="13" class="px-6 py-12 text-center text-slate-400 text-xs">
                                    <div class="max-w-xs mx-auto space-y-2">
                                        <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto text-xl">
                                            📋
                                        </div>
                                        <p class="font-bold text-slate-700">No active employees found matching the filter</p>
                                        <p class="text-slate-400 text-[11px]">Try adjusting your search criteria or shift filter.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                    @if($summary->count() > 0)
                        <!-- Summary Totals Footer Row -->
                        <tfoot class="bg-slate-100/80 font-black text-slate-900 border-t-2 border-slate-300">
                            <tr>
                                <td class="px-6 py-4" colspan="2">
                                    <span class="uppercase tracking-wider text-xs">Workforce Total Summary:</span>
                                </td>
                                <td class="px-4 py-4 text-center font-mono text-emerald-800 bg-emerald-100/50">
                                    {{ $totalDaysWorkedAll }} Days
                                </td>
                                <td class="px-4 py-4 text-center font-mono text-slate-800 bg-slate-200/50">
                                    {{ number_format($totalCumulativeHours, 1) }}h
                                </td>
                                <td class="px-4 py-4 text-center font-mono text-sky-900 bg-sky-100/60">
                                    +{{ number_format($totalApprovedExtraHoursAll, 1) }}h
                                    @if($totalPendingExtraCountAll > 0)
                                        <span class="block text-[9px] text-amber-700 font-sans font-bold">({{ $totalPendingExtraCountAll }} pending)</span>
                                    @endif
                                </td>
                                <td class="px-4 py-4 text-center font-mono text-brand-800 bg-brand-100/50">
                                    {{ number_format($grandTotalHoursAll, 1) }}h
                                </td>
                                <td class="px-3 py-4 text-center font-mono text-emerald-700">
                                    {{ $summary->sum('days_present') }}
                                </td>
                                <td class="px-3 py-4 text-center font-mono text-amber-700">
                                    {{ $summary->sum('days_late') }}
                                </td>
                                <td class="px-3 py-4 text-center font-mono text-rose-700">
                                    {{ $summary->sum('days_absent') }}
                                </td>
                                <td class="px-3 py-4 text-center font-mono text-slate-700">
                                    {{ $summary->sum('days_off') }}
                                </td>
                                <td class="px-3 py-4 text-center font-mono text-blue-700">
                                    {{ $summary->sum('days_leave') }}
                                </td>
                                <td class="px-3 py-4 text-center font-mono text-purple-700">
                                    +{{ number_format($totalOvertimeAll, 1) }}h
                                </td>
                                <td class="no-print px-6 py-4 text-right">
                                    <span class="text-xs text-slate-500 font-normal">{{ $totalWorkforce }} Employees</span>
                                </td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>

        <!-- VIEW 2: EMPLOYEE CARDS BENTO GRID -->
        <div x-show="viewMode === 'grid'" x-cloak class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($summary as $row)
                @php 
                    $emp = $row['employee']; 
                    $attendancePct = round(($row['days_worked'] / $targetWorkingDays) * 100, 1);
                    $isPerfect = $row['days_worked'] >= $targetWorkingDays;
                    $hasAttention = $row['days_late'] > 0 || $row['days_absent'] > 0;
                    $hasOT = $row['total_overtime'] > 0;
                    $hasExtraWork = $row['extra_works']->isNotEmpty();
                @endphp
                <div x-show="(activeFilter === 'all' 
                            || (activeFilter === 'perfect' && {{ $isPerfect ? 'true' : 'false' }})
                            || (activeFilter === 'attention' && {{ $hasAttention ? 'true' : 'false' }})
                            || (activeFilter === 'overtime' && {{ $hasOT ? 'true' : 'false' }})
                            || (activeFilter === 'extrawork' && {{ $hasExtraWork ? 'true' : 'false' }}))
                            && (quickSearch === '' || {{ json_encode(strtolower($emp->full_name . ' ' . $emp->employee_id)) }}.includes(quickSearch.toLowerCase()))"
                     class="bg-white rounded-3xl p-6 border border-slate-200/90 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 flex flex-col justify-between group">
                    
                    <div>
                        <!-- Employee Header -->
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <img src="{{ $emp->avatar_url }}" alt="{{ $emp->full_name }}" class="w-12 h-12 rounded-2xl object-cover ring-2 ring-slate-100 group-hover:ring-brand-400 transition-all shadow-2xs">
                                <div>
                                    <h4 class="font-black text-slate-900 text-sm tracking-tight group-hover:text-brand-600 transition-colors">
                                        {{ $emp->full_name }}
                                    </h4>
                                    <p class="text-[11px] text-slate-500 font-semibold">{{ $emp->job_position }}</p>
                                    <span class="text-[10px] text-slate-400 font-mono">{{ $emp->employee_id }}</span>
                                </div>
                            </div>
                            
                            <span class="px-2.5 py-1 rounded-xl text-[10px] font-black uppercase tracking-wider {{ $emp->shift && $emp->shift->type === 'night' ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                {{ $emp->shift && $emp->shift->type === 'night' ? '🌙 Night' : '🌞 Day' }}
                            </span>
                        </div>

                        <!-- Progress Bar & Days Worked -->
                        <div class="mt-5 p-4 rounded-2xl bg-slate-50 border border-slate-100">
                            <div class="flex items-center justify-between text-xs mb-2">
                                <span class="font-extrabold text-slate-700">Days Worked:</span>
                                <span class="font-mono font-black text-emerald-700">{{ $row['days_worked'] }} / {{ $targetWorkingDays }} days ({{ $attendancePct }}%)</span>
                            </div>
                            <div class="w-full bg-slate-200/80 rounded-full h-2 overflow-hidden">
                                <div class="bg-gradient-to-r from-emerald-500 to-teal-400 h-2 rounded-full" style="width: {{ min(100, $attendancePct) }}%"></div>
                            </div>
                        </div>

                        <!-- Metric Pills Grid -->
                        <div class="grid grid-cols-3 gap-2 mt-4 text-center text-xs">
                            <div class="p-2.5 rounded-xl bg-slate-100/70 border border-slate-200">
                                <span class="text-[10px] font-extrabold uppercase text-slate-600 block">Office</span>
                                <span class="font-mono font-black text-slate-800 text-sm">{{ number_format($row['total_hours'], 1) }}h</span>
                            </div>
                            <div class="p-2.5 rounded-xl bg-brand-50/60 border border-brand-100">
                                <span class="text-[10px] font-extrabold uppercase text-brand-800 block">Total</span>
                                <span class="font-mono font-black text-brand-700 text-sm">{{ number_format($row['combined_total_hours'], 1) }}h</span>
                            </div>
                            <div class="p-2.5 rounded-xl bg-purple-50/60 border border-purple-100">
                                <span class="text-[10px] font-extrabold uppercase text-purple-800 block">Shift OT</span>
                                <span class="font-mono font-black text-purple-700 text-sm">{{ number_format($row['total_overtime'], 1) }}h</span>
                            </div>
                        </div>

                        <!-- Remote & Extra Work Cardlet in Grid -->
                        @if($row['total_approved_extra_hours'] > 0 || $row['pending_extra_count'] > 0)
                            <div class="mt-3.5 p-3 rounded-2xl bg-sky-50/70 border border-sky-100 text-xs">
                                <div class="flex items-center justify-between font-black text-sky-950 mb-1.5">
                                    <span class="flex items-center gap-1.5">
                                        <span>🏠</span>
                                        <span>Remote & Extra Work</span>
                                    </span>
                                    <span class="font-mono text-sky-700 font-black">+{{ number_format($row['total_approved_extra_hours'], 1) }} hrs</span>
                                </div>
                                <div class="flex flex-wrap items-center gap-1 text-[10px]">
                                    @if($row['remote_work_hours'] > 0)
                                        <span class="px-2 py-0.5 rounded bg-white text-sky-800 font-bold border border-sky-200 shadow-2xs">
                                            🏠 {{ number_format($row['remote_work_hours'], 1) }}h Remote
                                        </span>
                                    @endif
                                    @if($row['extra_ot_hours'] > 0)
                                        <span class="px-2 py-0.5 rounded bg-white text-purple-800 font-bold border border-purple-200 shadow-2xs">
                                            ⚡ {{ number_format($row['extra_ot_hours'], 1) }}h Extra OT
                                        </span>
                                    @endif
                                    @if($row['pending_extra_count'] > 0)
                                        <a href="{{ route('admin.extra-work.index', ['employee_id' => $emp->id]) }}" 
                                           class="px-2 py-0.5 rounded bg-amber-100 text-amber-900 font-black border border-amber-300 hover:bg-amber-200">
                                            ⏳ {{ $row['pending_extra_count'] }} Pending
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endif

                        <!-- Late & Absent Alerts if present -->
                        @if($row['days_late'] > 0 || $row['days_absent'] > 0)
                            <div class="flex items-center gap-2 mt-3 text-[11px] font-semibold">
                                @if($row['days_late'] > 0)
                                    <span class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-800 border border-amber-200">
                                        ⚠️ {{ $row['days_late'] }} Late ({{ $row['total_late_minutes'] }}m)
                                    </span>
                                @endif
                                @if($row['days_absent'] > 0)
                                    <span class="px-2 py-0.5 rounded-md bg-rose-50 text-rose-800 border border-rose-200">
                                        🔴 {{ $row['days_absent'] }} Absent
                                    </span>
                                @endif
                            </div>
                        @endif
                    </div>

                    <!-- Footer Action -->
                    <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between">
                        <span class="text-[11px] text-slate-400 font-mono">{{ $row['days_off'] ?? 0 }} Weekend Off</span>
                        <div class="flex items-center gap-1.5">
                            @if($hasExtraWork)
                                <a href="{{ route('admin.extra-work.index', ['employee_id' => $emp->id]) }}" 
                                   class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-800 font-bold text-xs transition-all shadow-2xs" title="Manage Remote & Extra Work">
                                    <span>🏠 Extra</span>
                                </a>
                            @endif
                            <a href="{{ route('admin.attendance.index', ['search' => $emp->full_name, 'month' => $month]) }}" 
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-red-50 hover:bg-[#E4262A] text-[#E4262A] hover:text-white font-black text-xs transition-all shadow-2xs">
                                <span>Inspect</span>
                                <span>&rarr;</span>
                            </a>
                        </div>
                    </div>

                </div>
            @endforeach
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
                                backgroundColor: '#6366f1',
                                hoverBackgroundColor: '#4f46e5',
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
                                backgroundColor: '#c084fc',
                                hoverBackgroundColor: '#a855f7',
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
