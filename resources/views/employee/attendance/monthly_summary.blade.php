<x-app-layout>
    <x-slot name="header">My Monthly Work Summary &bull; Personal Attendance & Hours</x-slot>

    @php
        $workingDaysCount = 0;
        $weekendDaysCount = 0;
        $cur = $parsedDate->copy()->startOfMonth();
        $end = $parsedDate->copy()->endOfMonth();
        $daysInMonth = $parsedDate->daysInMonth;
        
        while ($cur->lte($end)) {
            if ($cur->isWeekend()) {
                $weekendDaysCount++;
            } else {
                $workingDaysCount++;
            }
            $cur->addDay();
        }
        
        $expectedHours = $workingDaysCount * 8.0;
        $completionPct = $workingDaysCount > 0 ? round(($daysWorked / $workingDaysCount) * 100, 1) : 0;
        $hoursPct = $expectedHours > 0 ? round(($totalHoursWorked / $expectedHours) * 100, 1) : 0;
        $grandHoursPct = $expectedHours > 0 ? round(($grandTotalHours / $expectedHours) * 100, 1) : 0;
        $punctualityRate = $daysWorked > 0 ? round(($daysPresent / $daysWorked) * 100, 1) : 0;
        $avgDailyHours = $daysWorked > 0 ? round($totalHoursWorked / $daysWorked, 1) : 0;
        
        $prevMonth = $parsedDate->copy()->subMonth()->format('Y-m');
        $nextMonth = $parsedDate->copy()->addMonth()->format('Y-m');
        $isCurrentMonth = $month === \Carbon\Carbon::now()->format('Y-m');

        // Key attendance records by day of month (integer 1..31) for the Calendar Grid
        $attendancesByDay = $attendances->keyBy(function ($item) {
            return (int) $item->attendance_date->format('j');
        });

        // Day of week of the 1st of the month: 1 (Mon) .. 7 (Sun)
        $startDayOfWeek = (int) $parsedDate->copy()->startOfMonth()->dayOfWeekIso;
        $emptyLeadingSlots = $startDayOfWeek - 1; // 0 for Monday, up to 6 for Sunday
    @endphp

    <!-- PRINT-ONLY OFFICIAL TIME CARD HEADER (Hidden on screen, visible on print) -->
    <div class="print-only mb-6 p-6 border-b-2 border-slate-900 bg-white">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-4">
                <img src="{{ asset('images/inscript-logo.svg') }}" alt="Inscript Logo" class="h-10 w-auto">
                <div>
                    <h1 class="text-xl font-black text-slate-950 uppercase tracking-tight">INSCRIPT (PRIVATE) LIMITED</h1>
                    <p class="text-xs text-slate-600 font-semibold tracking-wide">Hudson Road, Waratanna, Halloluwa, Kandy &bull; +94 70 7000 101 &bull; inscript.lk</p>
                    <p class="text-[11px] text-slate-500 font-medium mt-0.5">Official Monthly Employee Attendance & Hours Statement</p>
                </div>
            </div>
            <div class="text-right">
                <span class="text-base font-black font-mono text-slate-900">{{ $parsedDate->format('F Y') }}</span>
                <span class="block text-[10px] text-slate-500 font-mono mt-0.5">Generated: {{ \Carbon\Carbon::now()->format('d/m/Y H:i') }}</span>
            </div>
        </div>

        <div class="grid grid-cols-6 gap-3 mt-6 pt-4 border-t border-slate-200 text-xs">
            <div>
                <span class="text-[10px] text-slate-500 uppercase font-bold block">Employee Name</span>
                <span class="font-black text-slate-900">{{ $employee->full_name }}</span>
            </div>
            <div>
                <span class="text-[10px] text-slate-500 uppercase font-bold block">Employee ID</span>
                <span class="font-black font-mono text-slate-900">{{ $employee->employee_id }}</span>
            </div>
            <div>
                <span class="text-[10px] text-slate-500 uppercase font-bold block">Position / Role</span>
                <span class="font-bold text-slate-800">{{ $employee->job_position }}</span>
            </div>
            <div>
                <span class="text-[10px] text-slate-500 uppercase font-bold block">Regular Office</span>
                <span class="font-bold font-mono text-slate-900">{{ number_format($regularOfficeHours, 1) }}h</span>
            </div>
            <div>
                <span class="text-[10px] text-slate-500 uppercase font-bold block">Overtime (OT)</span>
                <span class="font-bold font-mono text-purple-700">+{{ number_format($totalOvertime, 1) }}h</span>
            </div>
            <div>
                <span class="text-[10px] text-slate-500 uppercase font-bold block">Night Work</span>
                <span class="font-bold font-mono text-indigo-700">{{ $totalNightDays ?? 0 }} {{ ($totalNightDays ?? 0) == 1 ? 'Day' : 'Days' }}</span>
            </div>
            <div>
                <span class="text-[10px] text-slate-500 uppercase font-bold block">Remote Work</span>
                <span class="font-bold font-mono text-sky-700">+{{ number_format($approvedRemoteHours, 1) }}h</span>
            </div>
            <div>
                <span class="text-[10px] text-slate-500 uppercase font-bold block">Total Productive</span>
                <span class="font-black font-mono text-slate-950">{{ number_format($grandTotalHours, 1) }}h</span>
            </div>
        </div>
    </div>

    <!-- PERSONAL WORK SUMMARY HERO BANNER & MONTH STEPPER -->
    <div class="no-print bg-gradient-to-r from-[#E4262A] via-[#C91F23] to-[#B91C1C] rounded-3xl p-6 sm:p-8 text-white shadow-xl shadow-red-500/10 border border-red-400/30 relative overflow-hidden">
        <!-- Ambient decorative accents -->
        <div class="absolute -top-24 -right-24 w-96 h-96 bg-white/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-24 -left-24 w-80 h-80 bg-black/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-full h-full bg-[radial-gradient(#ffffff_1px,transparent_1px)] [background-size:16px_16px] opacity-10 pointer-events-none"></div>

        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
            
            <!-- Employee Profile & Greeting -->
            <div class="flex items-center gap-4 sm:gap-5">
                <div class="relative shrink-0">
                    <img src="{{ $employee->avatar_url }}" alt="{{ $employee->full_name }}" class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl object-cover ring-4 ring-white/40 shadow-xl">
                    <span class="w-4 h-4 rounded-full absolute -bottom-1 -right-1 bg-emerald-400 ring-4 ring-[#C91F23] shadow-sm animate-pulse"></span>
                </div>
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider bg-white/20 text-white border border-white/30 backdrop-blur-md">
                            <span class="w-2 h-2 rounded-full bg-white animate-pulse"></span>
                            Personal Work Summary
                        </span>
                        <span class="text-white/60">&bull;</span>
                        <span class="text-xs text-white/90 font-mono font-bold">{{ $employee->employee_id }}</span>
                    </div>
                    <h2 class="text-2xl sm:text-3xl font-black tracking-tight text-white font-display">
                        {{ $employee->full_name }}
                    </h2>
                    <p class="text-xs sm:text-sm text-white/90 font-sans">
                        {{ $employee->job_position }} &bull; Shift: <strong class="text-white">{{ $employee->shift ? $employee->shift->name : 'Standard' }}</strong>
                        @if($employee->shift)
                            <span class="font-mono text-white/80 ml-1">({{ $employee->shift->formatted_start_time }} &ndash; {{ $employee->shift->formatted_end_time }})</span>
                        @endif
                    </p>
                </div>
            </div>

            <!-- Right: Interactive Month Stepper & Print Action -->
            <div class="flex flex-col sm:flex-row md:flex-col items-start md:items-end gap-3">
                <div class="bg-white/15 backdrop-blur-xl p-2 rounded-2xl border border-white/25 shadow-lg flex items-center gap-2">
                    <a href="{{ route('employee.attendance.monthlySummary', ['month' => $prevMonth]) }}" 
                       class="p-2 rounded-xl text-white/80 hover:text-white hover:bg-white/15 transition-colors" title="Previous Month ({{ \Carbon\Carbon::parse($prevMonth.'-01')->format('M Y') }})">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    </a>

                    <form action="{{ route('employee.attendance.monthlySummary') }}" method="GET" class="flex items-center gap-2 px-2">
                        <input type="month" id="month" name="month" value="{{ $month }}" onchange="this.form.submit()" 
                               class="bg-transparent text-sm font-black text-white font-mono focus:outline-none cursor-pointer text-center">
                    </form>

                    <a href="{{ route('employee.attendance.monthlySummary', ['month' => $nextMonth]) }}" 
                       class="p-2 rounded-xl text-white/80 hover:text-white hover:bg-white/15 transition-colors" title="Next Month ({{ \Carbon\Carbon::parse($nextMonth.'-01')->format('M Y') }})">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </a>
                </div>

                <div class="flex items-center gap-2">
                    @if(!$isCurrentMonth)
                        <a href="{{ route('employee.attendance.monthlySummary', ['month' => \Carbon\Carbon::now()->format('Y-m')]) }}" 
                           class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-semibold backdrop-blur-md border border-white/25 transition-all">
                            <span>Current Month</span>
                        </a>
                    @endif

                    <button onclick="window.print()" type="button" 
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white hover:bg-slate-50 text-[#E4262A] text-xs font-black shadow-lg shadow-black/10 transition-all hover:scale-105 active:scale-95 border border-white/80 cursor-pointer">
                        <svg class="w-4 h-4 text-[#E4262A]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        <span>Print Statement</span>
                    </button>
                </div>
            </div>

        </div>
    </div>

    <!-- MONTHLY COMPLETION METERS (2 PROGRESS METERS) -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        
        <!-- Meter 1: Days Worked vs Month Workdays -->
        <div class="bg-white p-5 sm:p-6 rounded-3xl border border-slate-200/90 shadow-sm flex flex-col justify-between hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-xs font-black uppercase tracking-wider text-slate-400">Monthly Attendance Compliance</span>
                    <h3 class="text-lg sm:text-xl font-black text-slate-900 mt-1">
                        {{ $daysWorked }} / {{ $workingDaysCount }} Workdays Completed
                    </h3>
                </div>
                <span class="text-xl sm:text-2xl font-black font-mono text-emerald-700 bg-emerald-50 px-3.5 py-1 rounded-2xl border border-emerald-200">
                    {{ $completionPct }}%
                </span>
            </div>
            <div class="mt-5">
                <div class="w-full bg-slate-100 rounded-full h-3 overflow-hidden p-0.5">
                    <div class="bg-gradient-to-r from-emerald-500 via-teal-500 to-emerald-400 h-2 rounded-full transition-all duration-500" style="width: {{ min(100, $completionPct) }}%"></div>
                </div>
                <div class="flex items-center justify-between text-[11px] text-slate-500 mt-2 font-semibold">
                    <span>0 days completed</span>
                    <span>Standard Workdays: {{ $workingDaysCount }} Days ({{ $weekendDaysCount }} Weekend Days Off)</span>
                </div>
            </div>
        </div>

        <!-- Meter 2: Hours Logged vs Expected Hours (Combined Productive Hours) -->
        <div class="bg-white p-5 sm:p-6 rounded-3xl border border-slate-200/90 shadow-sm flex flex-col justify-between hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-xs font-black uppercase tracking-wider text-slate-400">Monthly Productive Hours Completion</span>
                    <h3 class="text-lg sm:text-xl font-black text-slate-900 mt-1">
                        {{ number_format($grandTotalHours, 1) }} / {{ number_format($expectedHours, 1) }} Total Hours
                    </h3>
                </div>
                <span class="text-xl sm:text-2xl font-black font-mono text-brand-700 bg-brand-50 px-3.5 py-1 rounded-2xl border border-brand-200">
                    {{ $grandHoursPct }}%
                </span>
            </div>
            <div class="mt-5">
                <div class="w-full bg-slate-100 rounded-full h-3 overflow-hidden p-0.5">
                    <div class="bg-gradient-to-r from-brand-600 via-indigo-500 to-sky-500 h-2 rounded-full transition-all duration-500" style="width: {{ min(100, $grandHoursPct) }}%"></div>
                </div>
                <div class="flex items-center justify-between text-[11px] text-slate-500 mt-2 font-semibold">
                    <span>Office: {{ number_format($totalHoursWorked, 1) }}h + Extra: {{ number_format($totalApprovedExtraHours, 1) }}h</span>
                    <span>Target: {{ number_format($expectedHours, 1) }} hrs (8.0 hrs/workday)</span>
                </div>
            </div>
        </div>

    </div>

    <!-- PERFORMANCE PULSE STRIP (5 METRICS) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3.5">
        
        <!-- Punctuality Index -->
        <div class="bg-white p-4 rounded-2xl border border-emerald-100 shadow-xs flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-base shrink-0">
                🎯
            </div>
            <div class="min-w-0">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 block truncate">Punctuality Score</span>
                <span class="text-lg font-black font-mono text-emerald-700">{{ $punctualityRate }}%</span>
                <span class="text-[10px] text-slate-500 block truncate">{{ $daysPresent }} on-time of {{ $daysWorked }} shifts</span>
            </div>
        </div>

        <!-- Regular Office Work -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center font-bold text-base shrink-0">
                🏢
            </div>
            <div class="min-w-0">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500 block truncate">Regular Office</span>
                <span class="text-lg font-black font-mono text-slate-900">{{ number_format($regularOfficeHours, 1) }} hrs</span>
                <span class="text-[10px] text-slate-400 block truncate">09:00 AM &ndash; 05:00 PM</span>
            </div>
        </div>

        <!-- Office Overtime (OT) -->
        <div class="bg-white p-4 rounded-2xl border border-purple-100 shadow-xs flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center font-bold text-base shrink-0">
                ⚡
            </div>
            <div class="min-w-0">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-purple-700 block truncate">Office Overtime (OT)</span>
                <span class="text-lg font-black font-mono text-purple-700">+{{ number_format($totalOvertime, 1) }} hrs</span>
                <span class="text-[10px] text-purple-600/80 block truncate">05:00 PM &ndash; 07:00 PM</span>
            </div>
        </div>

        <!-- Night Work (7PM+) -->
        <div class="bg-white p-4 rounded-2xl border border-indigo-100 shadow-xs flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold text-base shrink-0">
                🌙
            </div>
            <div class="min-w-0">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-indigo-700 block truncate">Night Work</span>
                <span class="text-lg font-black font-mono text-indigo-700">{{ $totalNightDays ?? 0 }} {{ ($totalNightDays ?? 0) == 1 ? 'Day' : 'Days' }}</span>
                <span class="text-[10px] text-indigo-600/80 block truncate">07:00 PM Onwards (Office)</span>
            </div>
        </div>

        <!-- Remote Work -->
        <div class="bg-white p-4 rounded-2xl border border-sky-100 shadow-xs flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center font-bold text-base shrink-0">
                🏠
            </div>
            <div class="min-w-0">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-sky-700 block truncate">Remote Work</span>
                <span class="text-lg font-black font-mono text-sky-700">+{{ number_format($approvedRemoteHours, 1) }} hrs</span>
                <span class="text-[10px] text-sky-600/80 block truncate">Remote / Home</span>
            </div>
        </div>

    </div>

    <!-- PERSONAL MONTHLY METRIC CARDS (8 SEPARATE WORK PILLARS) -->
    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-3 sm:gap-3.5">
        
        <!-- 1. DAYS WORKED -->
        <div class="bg-white p-4 sm:p-5 rounded-3xl border-2 border-emerald-300 shadow-sm flex flex-col justify-between hover:border-emerald-500 hover:shadow-md transition-all">
            <div class="flex items-center justify-between text-emerald-600">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-800">Worked Days</span>
                <span class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center text-sm font-bold">📅</span>
            </div>
            <div class="mt-3">
                <span class="text-2xl sm:text-3xl font-black font-mono text-emerald-700">{{ $daysWorked }}</span>
                <span class="block text-[10px] sm:text-[11px] text-emerald-600/90 font-bold mt-0.5">Shifts Done</span>
            </div>
        </div>

        <!-- 2. REGULAR OFFICE HOURS -->
        <div class="bg-white p-4 sm:p-5 rounded-3xl border-2 border-slate-300 shadow-sm flex flex-col justify-between hover:border-slate-500 hover:shadow-md transition-all">
            <div class="flex items-center justify-between text-slate-700">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-800">Regular Office</span>
                <span class="w-8 h-8 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center text-sm font-bold">🏢</span>
            </div>
            <div class="mt-3">
                <span class="text-2xl sm:text-3xl font-black font-mono text-slate-900">{{ number_format($regularOfficeHours, 1) }}h</span>
                <span class="block text-[10px] sm:text-[11px] text-slate-500 font-semibold mt-0.5">9AM &ndash; 5PM Office</span>
            </div>
        </div>

        <!-- 3. OVERTIME (OT) -->
        <div class="bg-white p-4 sm:p-5 rounded-3xl border-2 border-purple-300 shadow-sm flex flex-col justify-between hover:border-purple-500 hover:shadow-md transition-all">
            <div class="flex items-center justify-between text-purple-600">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-purple-800">Overtime (OT)</span>
                <span class="w-8 h-8 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-sm font-bold">⚡</span>
            </div>
            <div class="mt-3">
                <span class="text-2xl sm:text-3xl font-black font-mono text-purple-700">+{{ number_format($totalOvertime, 1) }}h</span>
                <span class="block text-[10px] sm:text-[11px] text-purple-600/80 font-semibold mt-0.5">5PM &ndash; 7PM Office</span>
            </div>
        </div>

        <!-- 4. NIGHT WORK -->
        <div class="bg-white p-4 sm:p-5 rounded-3xl border-2 border-indigo-300 shadow-sm flex flex-col justify-between hover:border-indigo-500 hover:shadow-md transition-all">
            <div class="flex items-center justify-between text-indigo-600">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-indigo-800">Night Work</span>
                <span class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-sm font-bold">🌙</span>
            </div>
            <div class="mt-3">
                <span class="text-2xl sm:text-3xl font-black font-mono text-indigo-700">{{ $totalNightDays ?? 0 }} <span class="text-xs font-bold text-indigo-500">{{ ($totalNightDays ?? 0) == 1 ? 'Day' : 'Days' }}</span></span>
                <span class="block text-[10px] sm:text-[11px] text-indigo-600/80 font-semibold mt-0.5">7PM+ Office Only</span>
            </div>
        </div>

        <!-- 5. REMOTE WORK -->
        <div class="bg-white p-4 sm:p-5 rounded-3xl border-2 border-sky-300 shadow-sm flex flex-col justify-between hover:border-sky-500 hover:shadow-md transition-all">
            <div class="flex items-center justify-between text-sky-600">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-sky-800">Remote Work</span>
                <span class="w-8 h-8 rounded-xl bg-sky-50 text-sky-700 flex items-center justify-center text-sm font-bold">🏠</span>
            </div>
            <div class="mt-3">
                <span class="text-2xl sm:text-3xl font-black font-mono text-sky-700">+{{ number_format($approvedRemoteHours, 1) }}h</span>
                <span class="block text-[10px] sm:text-[11px] text-sky-600/80 font-semibold mt-0.5">Home / Remote</span>
            </div>
        </div>

        <!-- 6. LATE DAYS -->
        <div class="bg-white p-4 sm:p-5 rounded-3xl border border-amber-200/90 shadow-sm flex flex-col justify-between hover:shadow-md transition-all">
            <div class="flex items-center justify-between text-amber-600">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-amber-800">Late Days</span>
                <span class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-xs font-bold">🟠</span>
            </div>
            <div class="mt-3">
                <span class="text-2xl sm:text-3xl font-black font-mono text-amber-700">{{ $daysLate }}</span>
                @if($totalLateMinutes > 0)
                    <span class="block text-[10px] text-amber-600 font-bold mt-0.5">+{{ $totalLateMinutes }}m late</span>
                @else
                    <span class="block text-[10px] text-slate-400 mt-0.5 font-semibold">0m late total</span>
                @endif
                @if($daysLate > 0)
                    <button @click="activeTab = 'table'; tableFilter = 'late'" type="button" class="mt-2 text-[10px] font-extrabold text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-200/90 px-2.5 py-1 rounded-xl transition-all flex items-center gap-1.5 w-fit">
                        <span>📋</span>
                        <span>View Late Logs</span>
                    </button>
                @endif
            </div>
        </div>

        <!-- 7. ABSENT & LEAVE -->
        <div class="bg-white p-4 sm:p-5 rounded-3xl border border-rose-200/90 shadow-sm flex flex-col justify-between hover:shadow-md transition-all">
            <div class="flex items-center justify-between text-rose-600">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-rose-800">Absent / Leave</span>
                <span class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center text-xs font-bold">🏖️</span>
            </div>
            <div class="mt-3">
                <span class="text-2xl sm:text-3xl font-black font-mono text-rose-700">{{ $daysAbsent }} <span class="text-xs font-bold text-slate-400">/</span> {{ $daysLeave }}</span>
                <span class="block text-[10px] text-slate-500 font-semibold mt-0.5">{{ $daysAbsent }} Absent &bull; {{ $daysLeave }} Leave</span>
            </div>
        </div>

        <!-- 8. COMBINED PRODUCTIVE HOURS -->
        <div class="bg-white p-4 sm:p-5 rounded-3xl border-2 border-brand-300 shadow-sm flex flex-col justify-between hover:border-brand-500 hover:shadow-md transition-all">
            <div class="flex items-center justify-between text-brand-600">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-brand-800">Total Hours</span>
                <span class="w-8 h-8 rounded-xl bg-brand-50 text-brand-700 flex items-center justify-center text-sm font-bold">⏱️</span>
            </div>
            <div class="mt-3">
                <span class="text-2xl sm:text-3xl font-black font-mono text-brand-700">{{ number_format($grandTotalHours, 1) }}h</span>
                <span class="block text-[10px] sm:text-[11px] text-brand-600/90 font-bold mt-0.5">All Categories</span>
            </div>
        </div>

    </div>

    <!-- INTERACTIVE VIEW CONTROLLER: CALENDAR HEATMAP vs DETAILED TABLE -->
    <div x-data="{ 
        activeTab: 'calendar', 
        tableFilter: 'all',
        lateModalOpen: false,
        selectedAttId: null,
        selectedDate: '',
        selectedCheckIn: '',
        selectedLateMinutes: 0,
        modalReason: '',
        modalNotes: '',
        modalReviewStatus: '',
        modalReviewNotes: '',
        openLateModal(id, date, checkIn, mins, reason = '', notes = '', reviewStatus = '', reviewNotes = '') {
            this.selectedAttId = id;
            this.selectedDate = date;
            this.selectedCheckIn = checkIn;
            this.selectedLateMinutes = mins;
            this.modalReason = reason || '';
            this.modalNotes = notes || '';
            this.modalReviewStatus = reviewStatus || 'pending_review';
            this.modalReviewNotes = reviewNotes || '';
            this.lateModalOpen = true;
        }
    }" class="space-y-4">
        
        <!-- Tab Navigation Bar -->
        <div class="no-print flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white p-3 rounded-2xl border border-slate-200/90 shadow-xs">
            <div class="flex items-center gap-1.5 bg-slate-100 p-1 rounded-xl">
                <button @click="activeTab = 'calendar'" 
                        :class="activeTab === 'calendar' ? 'bg-white text-slate-900 shadow-sm font-black' : 'text-slate-500 hover:text-slate-800 font-semibold'"
                        type="button" 
                        class="flex items-center gap-2 px-4 py-2 rounded-lg text-xs transition-all">
                    <span>📅</span>
                    <span>Monthly Calendar Grid</span>
                </button>
                <button @click="activeTab = 'table'" 
                        :class="activeTab === 'table' ? 'bg-white text-slate-900 shadow-sm font-black' : 'text-slate-500 hover:text-slate-800 font-semibold'"
                        type="button" 
                        class="flex items-center gap-2 px-4 py-2 rounded-lg text-xs transition-all">
                    <span>📋</span>
                    <span>Detailed Shift Ledger</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-slate-200 font-mono">{{ $attendances->count() }}</span>
                </button>
                <button @click="activeTab = 'extrawork'" 
                        :class="activeTab === 'extrawork' ? 'bg-white text-slate-900 shadow-sm font-black' : 'text-slate-500 hover:text-slate-800 font-semibold'"
                        type="button" 
                        class="flex items-center gap-2 px-4 py-2 rounded-lg text-xs transition-all">
                    <span>🏠</span>
                    <span>Remote &amp; Extra Work</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-sky-100 text-sky-800 font-mono font-bold">{{ $extraWorks->count() }}</span>
                </button>
            </div>

            <!-- View Helper / Legend -->
            <div class="flex flex-wrap items-center gap-2 text-[11px] text-slate-500 px-2">
                <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> On-Time</span>
                <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span> Late</span>
                <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-purple-500"></span> Half Day</span>
                <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-blue-500"></span> Leave</span>
                <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-sky-500"></span> Remote Work</span>
                <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-purple-600"></span> Extra OT</span>
            </div>
        </div>

        <!-- VIEW 1: MONTHLY CALENDAR GRID -->
        <div x-show="activeTab === 'calendar'" x-cloak class="bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden p-6">
            
            <div class="flex items-center justify-between mb-5">
                <div>
                    <h3 class="text-base font-black text-slate-900 tracking-tight font-display flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                        <span>Calendar Work Grid &bull; {{ $parsedDate->format('F Y') }}</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">Visual map of your daily attendance, recorded shifts, and logged working hours.</p>
                </div>
                <span class="text-xs font-mono font-bold text-slate-700 bg-slate-100 px-3 py-1.5 rounded-xl border border-slate-200">
                    {{ $daysInMonth }} Days Total
                </span>
            </div>

            <!-- 7-Column Day Header -->
            <div class="grid grid-cols-7 gap-2 mb-2 text-center text-xs font-black uppercase tracking-wider text-slate-400">
                <div class="py-2 bg-slate-50 rounded-xl">Mon</div>
                <div class="py-2 bg-slate-50 rounded-xl">Tue</div>
                <div class="py-2 bg-slate-50 rounded-xl">Wed</div>
                <div class="py-2 bg-slate-50 rounded-xl">Thu</div>
                <div class="py-2 bg-slate-50 rounded-xl">Fri</div>
                <div class="py-2 bg-slate-100 text-slate-500 rounded-xl">Sat</div>
                <div class="py-2 bg-slate-100 text-slate-500 rounded-xl">Sun</div>
            </div>

            <!-- 7-Column Calendar Grid Cells -->
            <div class="grid grid-cols-7 gap-2">
                
                <!-- Leading Empty Slots from previous month -->
                @for($i = 0; $i < $emptyLeadingSlots; $i++)
                    <div class="min-h-24 sm:min-h-28 rounded-2xl bg-slate-50/50 border border-dashed border-slate-200/70 p-2.5 opacity-40"></div>
                @endfor

                <!-- Month Day Cells (1 to $daysInMonth) -->
                @for($day = 1; $day <= $daysInMonth; $day++)
                    @php
                        $dayCarbon = \Carbon\Carbon::create($parsedDate->year, $parsedDate->month, $day);
                        $isWeekend = $dayCarbon->isWeekend();
                        $record = $attendancesByDay->get($day);
                        $dayExtraWorks = $extraWorksByDay->get($day, collect());
                        $dayApprovedExtraHours = (float) $dayExtraWorks->where('status', 'approved')->sum('duration_hours');
                        $hasExtra = $dayExtraWorks->isNotEmpty();
                    @endphp

                    <div class="min-h-24 sm:min-h-28 rounded-2xl p-2.5 flex flex-col justify-between transition-all duration-200 border relative group
                        {{ $record 
                            ? ($record->status === 'present' 
                                ? 'bg-emerald-50/40 border-emerald-200 hover:border-emerald-400 hover:shadow-md' 
                                : ($record->status === 'late' 
                                    ? 'bg-amber-50/40 border-amber-200 hover:border-amber-400 hover:shadow-md' 
                                    : ($record->status === 'half_day' 
                                        ? 'bg-purple-50/40 border-purple-200 hover:border-purple-400 hover:shadow-md' 
                                        : ($record->status === 'leave'
                                            ? 'bg-blue-50/40 border-blue-200 hover:border-blue-400'
                                            : 'bg-rose-50/40 border-rose-200 hover:border-rose-400'))))
                            : ($hasExtra
                                ? 'bg-sky-50/30 border-sky-300 hover:border-sky-400 hover:shadow-md'
                                : ($isWeekend 
                                    ? 'bg-slate-50 border-slate-200/80 text-slate-400' 
                                    : 'bg-white border-slate-200 hover:border-slate-300'))
                        }}">

                        <!-- Top row in day cell: Date Number & Badge -->
                        <div class="flex items-center justify-between">
                            <span class="font-mono text-xs sm:text-sm font-black {{ $record || $hasExtra ? 'text-slate-900' : ($isWeekend ? 'text-slate-400' : 'text-slate-600') }}">
                                {{ $day }}
                            </span>

                            @if($record)
                                @if($record->status === 'present')
                                    <span class="px-1.5 py-0.5 rounded-md text-[9px] font-black uppercase tracking-tight bg-emerald-100 text-emerald-900 border border-emerald-300/80">
                                        On-Time
                                    </span>
                                @elseif($record->status === 'late')
                                    <div class="flex flex-col items-end gap-0.5">
                                        <span class="px-1.5 py-0.5 rounded-md text-[9px] font-black uppercase tracking-tight bg-amber-100 text-amber-900 border border-amber-300/80">
                                            Late {{ $record->late_minutes > 0 ? '+'.$record->late_minutes.'m' : '' }}
                                        </span>
                                        @if($record->late_reason)
                                            <button type="button" 
                                                    @click="openLateModal({{ $record->id }}, '{{ $record->attendance_date->format('d/m/Y') }}', '{{ $record->formatted_check_in }}', {{ $record->late_minutes }}, '{{ addslashes($record->late_reason) }}', '{{ addslashes($record->late_reason_notes ?? '') }}', '{{ $record->late_review_status ?? 'pending_review' }}', '{{ addslashes($record->late_review_notes ?? '') }}')"
                                                    class="text-[8px] font-bold text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-200 px-1 py-0.2 rounded truncate max-w-[85px] text-right"
                                                    title="{{ $record->late_reason }}">
                                                📋 {{ Str::limit($record->late_reason, 10) }}
                                            </button>
                                        @else
                                            <button type="button" 
                                                    @click="openLateModal({{ $record->id }}, '{{ $record->attendance_date->format('d/m/Y') }}', '{{ $record->formatted_check_in }}', {{ $record->late_minutes }}, '', '', 'pending_review', '')"
                                                    class="text-[8px] font-bold text-amber-700 hover:text-amber-900 underline">
                                                + Reason
                                            </button>
                                        @endif
                                    </div>
                                @elseif($record->status === 'half_day')
                                    <span class="px-1.5 py-0.5 rounded-md text-[9px] font-black uppercase tracking-tight bg-purple-100 text-purple-900 border border-purple-300/80">
                                        Half Day
                                    </span>
                                @elseif($record->status === 'leave')
                                    <span class="px-1.5 py-0.5 rounded-md text-[9px] font-black uppercase tracking-tight bg-blue-100 text-blue-900 border border-blue-300/80">
                                        Leave
                                    </span>
                                @elseif($record->status === 'absent')
                                    <span class="px-1.5 py-0.5 rounded-md text-[9px] font-black uppercase tracking-tight bg-rose-100 text-rose-900 border border-rose-300/80">
                                        Absent
                                    </span>
                                @endif
                            @elseif($hasExtra)
                                <span class="px-1.5 py-0.5 rounded-md text-[9px] font-black uppercase tracking-tight bg-sky-100 text-sky-900 border border-sky-300">
                                    Extra Work
                                </span>
                            @elseif($isWeekend)
                                <span class="text-[9px] font-semibold text-slate-400">Off</span>
                            @endif
                        </div>

                        <!-- Center / Content in day cell -->
                        <div class="my-1 space-y-1">
                            @if($record)
                                <div class="text-[10px] font-mono leading-tight space-y-0.5">
                                    @if($record->check_in)
                                        <div class="text-slate-700 font-bold flex items-center gap-1">
                                            <span class="text-emerald-600 text-[8px]">IN</span>
                                            <span>{{ $record->formatted_check_in }}</span>
                                        </div>
                                    @endif
                                    @if($record->check_out)
                                        <div class="text-slate-700 font-bold flex items-center gap-1">
                                            <span class="text-rose-600 text-[8px]">OUT</span>
                                            <span>{{ $record->formatted_check_out }}</span>
                                        </div>
                                    @endif
                                </div>
                            @elseif(!$hasExtra)
                                @if($isWeekend)
                                    <span class="text-[10px] text-slate-400 italic block mt-1">Weekend</span>
                                @else
                                    <span class="text-[10px] text-slate-300 italic block mt-1">&mdash;</span>
                                @endif
                            @endif

                            <!-- Remote & Extra Work Pills for this day -->
                            @if($hasExtra)
                                <div class="flex flex-wrap gap-1">
                                    @foreach($dayExtraWorks as $ew)
                                        @php
                                            $typeIcon = match($ew->work_type) {
                                                'remote_work' => '🏠',
                                                'night_work' => '🌙',
                                                default => '⚡',
                                            };
                                            $typeBadgeClass = match($ew->work_type) {
                                                'remote_work' => 'bg-sky-100 text-sky-900 border-sky-300',
                                                'night_work' => 'bg-indigo-100 text-indigo-900 border-indigo-300',
                                                default => 'bg-purple-100 text-purple-900 border-purple-300',
                                            };
                                        @endphp
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[8.5px] font-black border leading-none
                                            {{ $ew->status === 'approved' 
                                                ? $typeBadgeClass 
                                                : ($ew->status === 'pending' ? 'bg-amber-100 text-amber-900 border-amber-300' : 'bg-rose-100 text-rose-800 border-rose-300') }}"
                                            title="{{ $ew->type_label }} ({{ $ew->formatted_start_time }} - {{ $ew->formatted_end_time }}): {{ ucfirst($ew->status) }}">
                                            <span>{{ $typeIcon }}</span>
                                            <span>{{ number_format($ew->duration_hours, 1) }}h</span>
                                            @if($ew->status === 'pending')
                                                <span class="text-[7px]">⏳</span>
                                            @endif
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <!-- Bottom row: Strict Non-Overlapping Work Classification -->
                        <div class="flex flex-wrap items-center justify-between gap-1 pt-1 border-t border-slate-200/50">
                            <div class="flex items-center gap-1">
                                @if($record && (float)$record->regular_hours > 0)
                                    <span class="text-[9.5px] font-mono font-black text-slate-800 bg-slate-100 px-1 py-0.5 rounded border border-slate-200" title="Regular Office Work (9:00 AM - 5:00 PM)">
                                        {{ number_format($record->regular_hours, 1) }}h
                                    </span>
                                @elseif($record && (float)$record->working_hours > 0)
                                    <span class="text-[9.5px] font-mono font-black text-slate-800 bg-slate-100 px-1 py-0.5 rounded border border-slate-200" title="Regular Office Work">
                                        {{ number_format($record->working_hours, 1) }}h
                                    </span>
                                @else
                                    <span class="text-[9px] text-slate-400 font-mono">0.0h</span>
                                @endif

                                @if($record && (float)$record->overtime_hours > 0)
                                    <span class="text-[8.5px] font-mono font-bold text-purple-700 bg-purple-50 px-1 py-0.5 rounded border border-purple-200" title="Office Overtime (5:00 PM - 7:00 PM)">
                                        +{{ number_format($record->overtime_hours, 1) }}h OT
                                    </span>
                                @endif

                                @if($record && ($record->night_days > 0))
                                    <span class="inline-flex items-center justify-center whitespace-nowrap text-[8.5px] font-mono font-bold text-indigo-700 bg-indigo-50 px-1 py-0.5 rounded border border-indigo-200" title="Night Work Day (Office Work after 7:00 PM)">
                                        🌙 1 Day
                                    </span>
                                @endif
                            </div>

                            @if($dayApprovedExtraHours > 0)
                                <span class="text-[8.5px] font-mono font-black text-sky-800 bg-sky-100 px-1 py-0.5 rounded border border-sky-300" title="Approved Remote/Extra Work">
                                    +{{ number_format($dayApprovedExtraHours, 1) }}h
                                </span>
                            @endif
                        </div>

                    </div>
                @endfor

            </div>

        </div>

        <!-- VIEW 2: DETAILED DAILY BREAKDOWN TABLE -->
        <div x-show="activeTab === 'table'" x-cloak class="bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden">
            
            <div class="p-6 border-b border-slate-200 bg-gradient-to-r from-slate-50/90 via-white to-slate-50/90 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h3 class="text-base font-black text-slate-900 tracking-tight font-display flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                        <span>Detailed Daily Logs for {{ $parsedDate->format('F Y') }}</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">Every recorded check-in, check-out, duration, and status for your profile this month.</p>
                </div>

                <!-- Client-Side Filter Pills -->
                <div class="flex flex-wrap items-center gap-1.5 bg-slate-100 p-1 rounded-xl text-xs">
                    <button @click="tableFilter = 'all'" 
                            :class="tableFilter === 'all' ? 'bg-white text-slate-900 shadow-2xs font-black' : 'text-slate-500 hover:text-slate-800 font-semibold'"
                            class="px-3 py-1.5 rounded-lg transition-all">
                        All Records ({{ $attendances->count() }})
                    </button>
                    <button @click="tableFilter = 'present'" 
                            :class="tableFilter === 'present' ? 'bg-white text-emerald-800 shadow-2xs font-black' : 'text-slate-500 hover:text-slate-800 font-semibold'"
                            class="px-3 py-1.5 rounded-lg transition-all">
                        On-Time ({{ $daysPresent }})
                    </button>
                    <button @click="tableFilter = 'late'" 
                            :class="tableFilter === 'late' ? 'bg-white text-amber-800 shadow-2xs font-black' : 'text-slate-500 hover:text-slate-800 font-semibold'"
                            class="px-3 py-1.5 rounded-lg transition-all">
                        Late ({{ $daysLate }})
                    </button>
                    @if($daysAbsent > 0)
                        <button @click="tableFilter = 'absent'" 
                                :class="tableFilter === 'absent' ? 'bg-white text-rose-800 shadow-2xs font-black' : 'text-slate-500 hover:text-slate-800 font-semibold'"
                                class="px-3 py-1.5 rounded-lg transition-all">
                            Absent ({{ $daysAbsent }})
                        </button>
                    @endif
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50/90 text-slate-500 font-extrabold uppercase tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-4 text-left align-middle">Date</th>
                            <th class="px-4 py-4 text-left align-middle">Day</th>
                            <th class="px-4 py-4 text-left align-middle">Shift</th>
                            <th class="px-3.5 py-4 text-left align-middle">Check-In</th>
                            <th class="px-3.5 py-4 text-left align-middle">Check-Out</th>
                            <th class="px-3.5 py-4 text-center align-middle bg-slate-100/70 border-x border-slate-200" title="9:00 AM - 5:00 PM Office Only">Regular Office</th>
                            <th class="px-3.5 py-4 text-center align-middle bg-purple-50/70 text-purple-950 border-r border-purple-100" title="5:00 PM - 7:00 PM Office Only">OT</th>
                            <th class="px-3.5 py-4 text-center align-middle bg-indigo-50/70 text-indigo-950 border-r border-indigo-100" title="Office Work after 7:00 PM (1 Day max per date)">Night (Days)</th>
                            <th class="px-3.5 py-4 text-center align-middle bg-sky-50/70 text-sky-950 border-r border-sky-100" title="Work from Home / Remote">Remote Work</th>
                            <th class="px-4 py-4 text-center align-middle">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($attendances as $att)
                            @php 
                                $badge = $att->status_badge; 
                                $statusSlug = $att->status;
                                $dayNum = (int) $att->attendance_date->format('j');
                                $dayExtra = $extraWorksByDay->get($dayNum, collect());
                                $dayRemote = (float) $dayExtra->where('status', 'approved')->where('work_type', 'remote_work')->sum('duration_hours');
                            @endphp
                            <tr x-show="tableFilter === 'all' || tableFilter === '{{ $statusSlug }}'" class="hover:bg-slate-50/80 transition-colors">
                                <td class="px-4 py-3.5 font-mono font-black text-slate-900 align-middle">
                                    {{ $att->attendance_date->format('d/m/Y') }}
                                </td>
                                <td class="px-4 py-3.5 font-bold text-slate-700 align-middle">
                                    {{ $att->attendance_date->format('D') }}
                                    @if($att->attendance_date->isWeekend())
                                        <span class="text-[9px] text-slate-400 font-normal block">Weekend</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 align-middle">
                                    <span class="font-extrabold text-slate-800">
                                        {{ $att->shift && $att->shift->type === 'night' ? '🌙' : '🌞' }} {{ $att->shift ? $att->shift->name : 'Standard' }}
                                    </span>
                                </td>
                                <td class="px-3.5 py-3.5 font-mono align-middle">
                                    @if($att->check_in)
                                        <span class="font-black text-slate-800">{{ $att->formatted_check_in }}</span>
                                        @if($att->late_minutes > 0)
                                            <span class="text-[10px] text-amber-700 bg-amber-50 px-1.5 py-0.5 rounded font-black border border-amber-200 block mt-0.5 w-fit">+{{ $att->late_minutes }}m late</span>
                                        @endif
                                    @else
                                        <span class="text-slate-400 italic">No check-in</span>
                                    @endif
                                </td>
                                <td class="px-3.5 py-3.5 font-mono align-middle">
                                    @if($att->check_out)
                                        <span class="font-black text-slate-800">{{ $att->formatted_check_out }}</span>
                                    @else
                                        @if($att->check_in)
                                            <span class="inline-flex items-center gap-1.5 text-emerald-700 font-bold text-[11px] bg-emerald-50 px-2.5 py-1 rounded-full border border-emerald-200 shadow-2xs">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                                                In progress
                                            </span>
                                        @else
                                            <span class="text-slate-400">&mdash;</span>
                                        @endif
                                    @endif
                                </td>
                                <!-- 1. Regular Office Work (9:00 AM - 5:00 PM) -->
                                <td class="px-3.5 py-3.5 font-mono font-black text-xs text-slate-900 text-center align-middle bg-slate-50/60 border-x border-slate-200">
                                    @if((float)$att->regular_hours > 0)
                                        <span class="text-slate-900 font-black">{{ number_format($att->regular_hours, 1) }}h</span>
                                    @elseif((float)$att->working_hours > 0)
                                        <span class="text-slate-900 font-black">{{ number_format($att->working_hours, 1) }}h</span>
                                    @elseif($att->check_in && !$att->check_out)
                                        <span class="text-emerald-600 font-bold text-xs">Active</span>
                                    @else
                                        <span class="text-slate-300 font-normal">0.0h</span>
                                    @endif
                                </td>
                                <!-- 2. Overtime (OT) (5:00 PM - 7:00 PM Office) -->
                                <td class="px-3.5 py-3.5 font-mono font-black text-xs text-purple-700 text-center align-middle bg-purple-50/30 border-r border-purple-100">
                                    @if((float)$att->overtime_hours > 0)
                                        <span class="px-1.5 py-0.5 rounded bg-purple-100 text-purple-900 border border-purple-200">+{{ number_format($att->overtime_hours, 1) }}h</span>
                                    @else
                                        <span class="text-slate-300 font-normal">&mdash;</span>
                                    @endif
                                </td>
                                <!-- 3. Night Work (7:00 PM Onwards Office) -->
                                <td class="px-3.5 py-3.5 font-mono font-black text-xs text-indigo-700 text-center align-middle bg-indigo-50/30 border-r border-indigo-100">
                                    @if($att->night_days > 0)
                                        <span class="inline-flex items-center justify-center whitespace-nowrap px-2.5 py-0.5 rounded-full bg-indigo-100 text-indigo-900 border border-indigo-200">🌙 1 Day</span>
                                    @else
                                        <span class="text-slate-300 font-normal">&mdash;</span>
                                    @endif
                                </td>
                                <!-- 4. Remote Work (Home / Remote) -->
                                <td class="px-3.5 py-3.5 font-mono font-black text-xs text-sky-700 text-center align-middle bg-sky-50/30 border-r border-sky-100">
                                    @if($dayRemote > 0)
                                        <span class="px-1.5 py-0.5 rounded bg-sky-100 text-sky-900 border border-sky-200">+{{ number_format($dayRemote, 1) }}h</span>
                                    @else
                                        <span class="text-slate-300 font-normal">&mdash;</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-center align-middle">
                                    <div class="flex flex-col items-center gap-1.5">
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black border shadow-2xs {{ $badge['color'] }}">
                                            <span>{{ $badge['icon'] }}</span>
                                            <span>{{ $badge['label'] }}</span>
                                        </span>
                                        @if($att->status === 'late' || (int)$att->late_minutes > 0 || $att->late_reason)
                                            <div class="mt-1 flex flex-col items-center gap-1">
                                                @if($att->late_reason)
                                                    <div class="flex flex-col items-center gap-0.5">
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-50 text-amber-900 border border-amber-200" title="{{ $att->late_reason_notes }}">
                                                            <span>⚠️</span>
                                                            <span>{{ $att->late_reason }}</span>
                                                        </span>
                                                        @php $revBadge = $att->late_review_badge; @endphp
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[9px] font-extrabold border {{ $revBadge['color'] }}">
                                                            <span>{{ $revBadge['icon'] }}</span>
                                                            <span>{{ $revBadge['label'] }}</span>
                                                        </span>
                                                    </div>
                                                    <button type="button"
                                                            @click="openLateModal({{ $att->id }}, '{{ $att->attendance_date->format('d/m/Y') }}', '{{ $att->formatted_check_in }}', {{ $att->late_minutes }}, '{{ addslashes($att->late_reason) }}', '{{ addslashes($att->late_reason_notes ?? '') }}', '{{ $att->late_review_status ?? 'pending_review' }}', '{{ addslashes($att->late_review_notes ?? '') }}')"
                                                            class="text-[10px] font-bold text-slate-600 hover:text-slate-900 underline">
                                                        View / Edit Reason
                                                    </button>
                                                @else
                                                    <button type="button"
                                                            @click="openLateModal({{ $att->id }}, '{{ $att->attendance_date->format('d/m/Y') }}', '{{ $att->formatted_check_in }}', {{ $att->late_minutes }}, '', '', 'pending_review', '')"
                                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-bold bg-amber-500 hover:bg-amber-600 text-white shadow-2xs transition-colors">
                                                        <span>✏️</span>
                                                        <span>Submit Reason</span>
                                                    </button>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-6 py-12 text-center text-slate-400 text-xs">
                                    <div class="max-w-xs mx-auto space-y-2">
                                        <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto text-xl">
                                            📅
                                        </div>
                                        <p class="font-bold text-slate-700">No attendance records found</p>
                                        <p class="text-slate-400 text-[11px]">No shift logs recorded for {{ $parsedDate->format('F Y') }}.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    
                    @if($attendances->count() > 0)
                        <tfoot class="bg-slate-100/90 font-black text-slate-900 border-t-2 border-slate-300">
                            <tr>
                                <td class="px-4 py-3.5" colspan="3">
                                    <span class="uppercase tracking-wider text-xs">Monthly Classification Totals:</span>
                                </td>
                                <td class="px-3.5 py-3.5 font-mono text-emerald-800" colspan="2">
                                    {{ $daysWorked }} Shifts Done
                                </td>
                                <td class="px-3.5 py-3.5 text-center font-mono text-slate-900 bg-slate-200/70 border-x border-slate-300">
                                    {{ number_format($regularOfficeHours, 1) }}h
                                </td>
                                <td class="px-3.5 py-3.5 text-center font-mono text-purple-800 bg-purple-100/60 border-r border-purple-200">
                                    +{{ number_format($totalOvertime, 1) }}h
                                </td>
                                <td class="px-3.5 py-3.5 text-center font-mono text-indigo-800 bg-indigo-100/60 border-r border-indigo-200">
                                    🌙 {{ $totalNightDays ?? 0 }} {{ ($totalNightDays ?? 0) == 1 ? 'Day' : 'Days' }}
                                </td>
                                <td class="px-3.5 py-3.5 text-center font-mono text-sky-800 bg-sky-100/60 border-r border-sky-200">
                                    +{{ number_format($approvedRemoteHours, 1) }}h
                                </td>
                                <td class="px-4 py-3.5 text-center font-mono text-brand-800 text-xs">
                                    Total: {{ number_format($grandTotalHours, 1) }}h
                                </td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>

        </div>

        <!-- VIEW 3: REMOTE & EXTRA WORK SESSIONS LEDGER -->
        <div x-show="activeTab === 'extrawork'" x-cloak class="bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden">
            
            <div class="p-6 border-b border-slate-200 bg-gradient-to-r from-sky-50/80 via-white to-sky-50/80 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h3 class="text-base font-black text-slate-900 tracking-tight font-display flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-sky-500"></span>
                        <span>Remote &amp; Extra Work Sessions for {{ $parsedDate->format('F Y') }}</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">Separate dual-ledger records for work performed remotely or beyond assigned office hours.</p>
                </div>

                <div class="flex items-center gap-2">
                    <span class="px-3 py-1.5 rounded-xl text-xs font-mono font-bold bg-sky-100 text-sky-900 border border-sky-200">
                        +{{ number_format($totalApprovedExtraHours, 1) }}h Approved
                    </span>
                    @if($pendingExtraCount > 0)
                        <span class="px-3 py-1.5 rounded-xl text-xs font-mono font-bold bg-amber-100 text-amber-900 border border-amber-300">
                            ⏳ {{ $pendingExtraCount }} Pending ({{ number_format($pendingExtraHours, 1) }}h)
                        </span>
                    @endif
                    <a href="{{ route('employee.extra-work.index') }}" class="px-3.5 py-1.5 rounded-xl text-xs font-black bg-[#E4262A] hover:bg-rose-700 text-white shadow-sm transition-all hover:scale-105 active:scale-95">
                        + Manage Requests
                    </a>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50/90 text-slate-500 font-extrabold uppercase tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-4 text-left align-middle">Date</th>
                            <th class="px-6 py-4 text-left align-middle">Work Type</th>
                            <th class="px-6 py-4 text-left align-middle">Time Window</th>
                            <th class="px-6 py-4 text-center align-middle bg-sky-50/60 text-sky-900 border-x border-sky-100">Duration</th>
                            <th class="px-6 py-4 text-left align-middle">Tasks / Notes</th>
                            <th class="px-6 py-4 text-center align-middle">Approval Status</th>
                            <th class="px-6 py-4 text-left align-middle">Supervisor Note</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($extraWorks as $ew)
                            @php
                                $statusBadge = match($ew->status) {
                                    'approved' => ['bg' => 'bg-emerald-50', 'text' => 'text-emerald-800', 'border' => 'border-emerald-300', 'label' => 'Approved', 'icon' => '✅'],
                                    'rejected' => ['bg' => 'bg-rose-50', 'text' => 'text-rose-800', 'border' => 'border-rose-300', 'label' => 'Rejected', 'icon' => '❌'],
                                    default => ['bg' => 'bg-amber-50', 'text' => 'text-amber-800', 'border' => 'border-amber-300', 'label' => 'Pending Review', 'icon' => '⏳'],
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="px-6 py-4 font-mono font-black text-slate-900 align-middle">
                                    {{ $ew->work_date->format('d/m/Y') }}
                                    <span class="block text-[10px] text-slate-400 font-normal font-sans">{{ $ew->work_date->format('l') }}</span>
                                </td>
                                <td class="px-6 py-4 align-middle">
                                    @if($ew->work_type === 'remote_work')
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-black bg-sky-100 text-sky-800 border border-sky-300">
                                            <span>🏠</span>
                                            <span>Remote Work</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-black bg-purple-100 text-purple-800 border border-purple-300">
                                            <span>⚡</span>
                                            <span>Extra Overtime</span>
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 font-mono font-bold text-slate-700 align-middle">
                                    {{ $ew->formatted_start_time }} &rarr; {{ $ew->formatted_end_time }}
                                </td>
                                <td class="px-6 py-4 text-center font-mono font-black text-sm text-sky-900 align-middle bg-sky-50/30 border-x border-sky-100">
                                    {{ number_format($ew->duration_hours, 1) }} hrs
                                </td>
                                <td class="px-6 py-4 align-middle max-w-xs text-slate-600">
                                    <p class="truncate" title="{{ $ew->notes }}">{{ $ew->notes ?? '&mdash;' }}</p>
                                </td>
                                <td class="px-6 py-4 text-center align-middle">
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black border shadow-2xs {{ $statusBadge['bg'] }} {{ $statusBadge['text'] }} {{ $statusBadge['border'] }}">
                                        <span>{{ $statusBadge['icon'] }}</span>
                                        <span>{{ $statusBadge['label'] }}</span>
                                    </span>
                                </td>
                                <td class="px-6 py-4 align-middle text-[11px] text-slate-500">
                                    {{ $ew->supervisor_notes ?? '&mdash;' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-slate-400 text-xs">
                                    <div class="max-w-xs mx-auto space-y-2">
                                        <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto text-xl">
                                            🏠
                                        </div>
                                        <p class="font-bold text-slate-700">No Remote or Extra Work sessions logged</p>
                                        <p class="text-slate-400 text-[11px]">When you work from home or perform extra overtime, your records will appear here.</p>
                                        <a href="{{ route('employee.extra-work.index') }}" class="inline-block mt-2 px-3 py-1.5 rounded-xl text-xs font-bold bg-sky-50 text-sky-800 hover:bg-sky-100 border border-sky-200 transition-colors">
                                            + Submit Request
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($extraWorks->count() > 0)
                        <tfoot class="bg-slate-100/80 font-black text-slate-900 border-t-2 border-slate-300">
                            <tr>
                                <td class="px-6 py-4" colspan="3">
                                    <span class="uppercase tracking-wider text-xs">Total Extra Work Duration:</span>
                                </td>
                                <td class="px-6 py-4 text-center font-mono text-sky-800 bg-sky-100/60">
                                    {{ number_format($extraWorks->sum('duration_hours'), 1) }} hrs
                                </td>
                                <td class="px-6 py-4" colspan="3">
                                    <span class="text-xs text-slate-500 font-normal">
                                        Approved: {{ number_format($totalApprovedExtraHours, 1) }} hrs &bull; Pending: {{ number_format($pendingExtraHours, 1) }} hrs
                                    </span>
                                </td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>

        </div>

        <!-- EMPLOYEE LATE ARRIVAL REASON SUBMISSION MODAL -->
        <div x-show="lateModalOpen" 
             x-cloak 
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs"
             @keydown.escape.window="lateModalOpen = false">
            
            <div class="bg-white w-full max-w-lg rounded-3xl shadow-2xl border border-slate-200 overflow-hidden"
                 @click.outside="lateModalOpen = false">
                
                <!-- Modal Header -->
                <div class="px-6 py-5 bg-gradient-to-r from-amber-50 via-white to-amber-50/50 border-b border-amber-200/80 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center text-lg font-black shadow-2xs border border-amber-200">
                            ⏱️
                        </div>
                        <div>
                            <h3 class="text-base font-black text-slate-900 tracking-tight">Late Arrival Reason</h3>
                            <p class="text-xs text-slate-500">Provide an official explanation for your late clock-in</p>
                        </div>
                    </div>
                    <button type="button" @click="lateModalOpen = false" class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center transition-colors">
                        ✕
                    </button>
                </div>

                <!-- Attendance Context Pill -->
                <div class="px-6 pt-5 pb-3">
                    <div class="grid grid-cols-3 gap-3 p-3.5 bg-slate-50 rounded-2xl border border-slate-200 text-center font-mono text-xs">
                        <div>
                            <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Date</span>
                            <span class="font-black text-slate-800" x-text="selectedDate"></span>
                        </div>
                        <div>
                            <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Arrival Time</span>
                            <span class="font-black text-slate-800" x-text="selectedCheckIn || '—'"></span>
                        </div>
                        <div>
                            <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Late By</span>
                            <span class="font-black text-amber-700" x-text="'+' + selectedLateMinutes + 'm'"></span>
                        </div>
                    </div>
                </div>

                <!-- Review Status Display (if already reviewed) -->
                <template x-if="modalReviewNotes || modalReviewStatus === 'reviewed' || modalReviewStatus === 'follow_up_required'">
                    <div class="px-6 py-2">
                        <div :class="modalReviewStatus === 'reviewed' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-purple-50 border-purple-200 text-purple-800'" class="p-3 rounded-2xl border text-xs">
                            <div class="flex items-center gap-1.5 font-bold">
                                <span x-text="modalReviewStatus === 'reviewed' ? '✅ Manager Review:' : '🔄 Manager Status:'"></span>
                                <span class="capitalize" x-text="modalReviewStatus.replace('_', ' ')"></span>
                            </div>
                            <template x-if="modalReviewNotes">
                                <p class="mt-1 text-[11px] italic" x-text="'Feedback: ' + modalReviewNotes"></p>
                            </template>
                        </div>
                    </div>
                </template>

                <!-- Form -->
                <form :action="'{{ url('employee/attendance') }}/' + selectedAttId + '/late-reason'" method="POST" class="p-6 pt-3 space-y-4">
                    @csrf

                    <!-- Predefined Late Reason -->
                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1.5">
                            Late Reason <span class="text-rose-500">*</span>
                        </label>
                        <select name="late_reason" x-model="modalReason" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:bg-white focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 transition-all">
                            <option value="">Select late arrival reason...</option>
                            @foreach(\App\Models\Attendance::PREDEFINED_LATE_REASONS as $reason)
                                <option value="{{ $reason }}">{{ $reason }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Explanation / Additional Notes -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-black uppercase tracking-wider text-slate-700">
                                Additional Notes / Explanation
                                <span x-show="modalReason === 'Other'" class="text-rose-500 font-bold">* (Required for 'Other')</span>
                                <span x-show="modalReason !== 'Other'" class="text-slate-400 font-normal lowercase">(optional)</span>
                            </label>
                        </div>
                        <textarea name="late_reason_notes" 
                                  x-model="modalNotes" 
                                  rows="3" 
                                  :required="modalReason === 'Other'"
                                  placeholder="Provide short context if necessary (e.g. major traffic congestion on Main Road)..."
                                  class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 transition-all"></textarea>
                    </div>

                    <!-- Privacy & Sensitivity Guidance Notice -->
                    <div class="flex items-start gap-2 p-3 bg-slate-50 rounded-2xl border border-slate-200/80 text-[11px] text-slate-500">
                        <span class="text-xs">🔒</span>
                        <p>
                            <strong>Privacy Notice:</strong> You are not required to disclose sensitive medical or confidential personal details. A general description is sufficient for internal attendance verification.
                        </p>
                    </div>

                    <!-- Modal Actions -->
                    <div class="pt-2 flex items-center justify-end gap-3">
                        <button type="button" @click="lateModalOpen = false" class="px-4 py-2.5 text-xs font-bold text-slate-600 hover:text-slate-800 bg-slate-100 hover:bg-slate-200 rounded-xl transition-colors">
                            Cancel
                        </button>
                        <button type="submit" class="px-5 py-2.5 text-xs font-black text-white bg-amber-600 hover:bg-amber-700 active:scale-95 rounded-xl shadow-md shadow-amber-600/20 transition-all flex items-center gap-1.5">
                            <span>💾</span>
                            <span>Submit Reason</span>
                        </button>
                    </div>
                </form>

            </div>
        </div>

    </div>

    <!-- PRINT-ONLY SIGNATURE SECTION (Official validation) -->
    <div class="print-only mt-12 pt-6 border-t-2 border-slate-300 text-xs">
        <div class="grid grid-cols-2 gap-12">
            <div>
                <p class="text-slate-500 font-bold">Employee Acknowledgment:</p>
                <p class="text-slate-800 text-[11px] mt-1 leading-relaxed">I verify that the above attendance days, in-office working hours, and approved remote/extra work sessions for the month of {{ $parsedDate->format('F Y') }} are accurate and complete.</p>
                <div class="mt-12 pt-2 border-t border-slate-400 flex items-center justify-between text-[11px]">
                    <span class="font-bold">{{ $employee->full_name }}</span>
                    <span class="text-slate-400">Date: ______________</span>
                </div>
            </div>
            <div>
                <p class="text-slate-500 font-bold">HR / Department Supervisor Approval:</p>
                <p class="text-slate-800 text-[11px] mt-1 leading-relaxed">Verified and approved for payroll processing and attendance compliance records (inclusive of approved remote and extra overtime hours).</p>
                <div class="mt-12 pt-2 border-t border-slate-400 flex items-center justify-between text-[11px]">
                    <span class="font-bold">Authorized Signature</span>
                    <span class="text-slate-400">Date: ______________</span>
                </div>
            </div>
        </div>
    </div>

</x-app-layout>
