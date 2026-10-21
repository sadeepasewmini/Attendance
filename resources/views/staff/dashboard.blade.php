<x-app-layout>
    <x-slot name="header">Staff Monitoring Dashboard</x-slot>

    <!-- STAFF MONITORING HERO BANNER (Inscript Red & White Theme - Slim Compact Banner) -->
    <div class="bg-gradient-to-r from-[#E4262A] via-[#C91F23] to-[#B91C1C] rounded-2xl p-5 sm:py-5 sm:px-8 text-white shadow-xl shadow-red-500/15 border border-red-400/30 relative overflow-hidden">
        <!-- Ambient decorative accents -->
        <div class="absolute -top-24 -right-24 w-96 h-96 bg-white/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-24 -left-24 w-80 h-80 bg-black/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-full h-full bg-[radial-gradient(#ffffff_1px,transparent_1px)] [background-size:16px_16px] opacity-10 pointer-events-none"></div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            
            <!-- Left Info & Branding -->
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-black tracking-wider uppercase bg-white/20 text-white border border-white/30 backdrop-blur-md shadow-xs">
                        <span class="w-2 h-2 rounded-full bg-white animate-ping"></span>
                        Staff Supervisory Console
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs text-white/90 bg-black/20 border border-white/15 backdrop-blur-md">
                        <x-icon name="calendar-range" class="w-3.5 h-3.5 text-white/90" />
                        <span>Shift Date: <strong class="text-white font-sans font-bold">{{ \Carbon\Carbon::now()->format('l, F d, Y') }}</strong></span>
                    </span>
                </div>

                <h2 class="text-xl sm:text-2xl font-black tracking-tight text-white flex flex-wrap items-center gap-2 font-display">
                    <span>Staff Supervisory Console</span>
                    <span class="text-white/80 font-normal">&bull; Live Monitoring Center</span>
                </h2>
                
                <p class="text-xs sm:text-sm text-white/90 max-w-2xl leading-relaxed font-normal">
                    Real-time workforce monitoring, dual-shift synchronization (Day 09:00–17:00 & Night 20:00–05:00), overtime ledger, and attendance governance.
                </p>
            </div>

            <!-- Right Digital Clock & Quick Shift Shortcuts -->
            <div class="flex flex-col sm:flex-row lg:flex-col items-start lg:items-end gap-2.5">
                
                <!-- Live Digital Clock Widget -->
                <div class="px-4 py-2 rounded-xl bg-white/15 backdrop-blur-xl border border-white/25 shadow-md flex items-center gap-3">
                    <div class="w-9 h-9 rounded-lg bg-white/20 text-white flex items-center justify-center border border-white/30 text-base shadow-inner">
                        <x-icon name="clock" class="w-5 h-5" />
                    </div>
                    <div>
                        <div id="liveClock" class="text-base sm:text-lg font-bold tracking-tight tabular-nums text-white drop-shadow-sm">
                            {{ \Carbon\Carbon::now()->format('h:i:s A') }}
                        </div>
                        <div class="text-[10px] uppercase font-semibold text-white/80 tracking-wider">
                            Sri Lanka Standard Time (UTC+5:30)
                        </div>
                    </div>
                </div>

                <!-- Shift Shortcut Buttons & Actions -->
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('staff.attendance.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-[#E4262A] text-xs font-black shadow-md shadow-black/10 transition-all duration-200 hover:scale-105 active:scale-95 border border-white/80 cursor-pointer">
                        <x-icon name="calendar-check" class="w-3.5 h-3.5 text-[#E4262A]" />
                        <span>All Attendance</span>
                    </a>
                    <a href="{{ route('staff.attendance.dayShift') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold border border-white/25 backdrop-blur-md transition-all duration-200 hover:scale-105">
                        <x-icon name="sun" class="w-3.5 h-3.5" />
                        <span>Day Shift</span>
                    </a>
                    <a href="{{ route('staff.attendance.nightShift') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold border border-white/25 backdrop-blur-md transition-all duration-200 hover:scale-105">
                        <x-icon name="moon" class="w-3.5 h-3.5" />
                        <span>Night Shift</span>
                    </a>
                    <a href="{{ route('staff.extra-work.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold border border-white/25 backdrop-blur-md transition-all duration-200 hover:scale-105">
                        <x-icon name="house" class="w-3.5 h-3.5 text-white" />
                        <span>Extra Work</span>
                    </a>
                    <a href="{{ route('staff.reports.monthly') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all duration-200 hover:border-white/40">
                        <x-icon name="clipboard-list" class="w-3.5 h-3.5 text-white" />
                        <span>Monthly Summary</span>
                    </a>
                </div>

            </div>

        </div>
    </div>

    <!-- PRIMARY 6-PILLAR KPI STATS (Matching Admin Style & Inscript Red Palette) -->
    <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
        
        <!-- CARD 1: Total Staff -->
        <div class="bg-white rounded-3xl p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-red-200 hover:-translate-y-0.5 transition-all duration-300 relative overflow-hidden group">
            <div class="absolute top-0 inset-x-0 h-1.5 bg-[#E4262A]"></div>
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Total Staff</span>
                <div class="w-10 h-10 rounded-2xl bg-red-50 border border-red-100 flex items-center justify-center text-[#E4262A] group-hover:scale-110 transition-transform">
                    <x-icon name="users" class="w-5 h-5" />
                </div>
            </div>
            <div class="mt-4">
                <div class="text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight tabular-nums">{{ $totalEmployees }}</div>
                <div class="mt-1 flex items-center justify-between text-[11px]">
                    <span class="text-slate-500">Headcount</span>
                    <span class="font-bold text-slate-700 bg-slate-100 px-2 py-0.5 rounded-full border border-slate-200">100% Active</span>
                </div>
            </div>
        </div>

        <!-- CARD 2: Present Today -->
        <div class="bg-white rounded-3xl p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-emerald-200 hover:-translate-y-0.5 transition-all duration-300 relative overflow-hidden group">
            <div class="absolute top-0 inset-x-0 h-1.5 bg-emerald-500"></div>
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-700">Present</span>
                <div class="w-10 h-10 rounded-2xl bg-emerald-50 border border-emerald-100 text-emerald-600 flex items-center justify-center group-hover:scale-110 transition-transform">
                    <x-icon name="calendar-check" class="w-5 h-5" />
                </div>
            </div>
            <div class="mt-4">
                <div class="text-3xl sm:text-4xl font-extrabold text-emerald-700 tracking-tight tabular-nums">{{ $presentCount }}</div>
                <div class="mt-1 flex items-center justify-between text-[11px]">
                    <span class="text-emerald-600 font-medium">On-Time</span>
                    <span class="font-bold text-emerald-800 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200">Verified</span>
                </div>
            </div>
        </div>

        <!-- CARD 3: Late Arrivals -->
        <div class="bg-white rounded-3xl p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-amber-200 hover:-translate-y-0.5 transition-all duration-300 relative overflow-hidden group">
            <div class="absolute top-0 inset-x-0 h-1.5 bg-amber-500"></div>
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-amber-700">Late</span>
                <div class="w-10 h-10 rounded-2xl bg-amber-50 border border-amber-200 text-amber-600 flex items-center justify-center group-hover:scale-110 transition-transform">
                    <x-icon name="clock-alert" class="w-5 h-5" />
                </div>
            </div>
            <div class="mt-4">
                <div class="text-3xl sm:text-4xl font-extrabold text-amber-700 tracking-tight tabular-nums">{{ $lateCount }}</div>
                <div class="mt-1 flex items-center justify-between text-[11px]">
                    <span class="text-amber-600 font-medium">Past Grace</span>
                    <span class="font-bold text-amber-800 bg-amber-50 px-2 py-0.5 rounded-full border border-amber-200">Late</span>
                </div>
            </div>
        </div>

        <!-- CARD 4: Absent Workers -->
        <div class="bg-white rounded-3xl p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-rose-200 hover:-translate-y-0.5 transition-all duration-300 relative overflow-hidden group">
            <div class="absolute top-0 inset-x-0 h-1.5 bg-[#E4262A]"></div>
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-rose-700">Absent</span>
                <div class="w-10 h-10 rounded-2xl bg-rose-50 border border-rose-200 text-rose-600 flex items-center justify-center group-hover:scale-110 transition-transform">
                    <x-icon name="calendar-x" class="w-5 h-5" />
                </div>
            </div>
            <div class="mt-4">
                <div class="text-3xl sm:text-4xl font-extrabold text-rose-700 tracking-tight tabular-nums">{{ $absentCount }}</div>
                <div class="mt-1 flex items-center justify-between text-[11px]">
                    <span class="text-rose-600 font-medium">Unexcused</span>
                    <span class="font-bold text-rose-800 bg-rose-50 px-2 py-0.5 rounded-full border border-rose-200">0.0 hrs</span>
                </div>
            </div>
        </div>

        <!-- CARD 5: Day Shift -->
        <div class="bg-white rounded-3xl p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-amber-200 hover:-translate-y-0.5 transition-all duration-300 relative overflow-hidden group">
            <div class="absolute top-0 inset-x-0 h-1.5 bg-amber-500"></div>
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-amber-700">Day Shift</span>
                <div class="w-10 h-10 rounded-2xl bg-amber-50 border border-amber-200 text-amber-600 flex items-center justify-center group-hover:scale-110 transition-transform">
                    <x-icon name="sun" class="w-5 h-5" />
                </div>
            </div>
            <div class="mt-4">
                <div class="text-3xl sm:text-4xl font-extrabold text-amber-800 tracking-tight tabular-nums">{{ $dayShiftCount }}</div>
                <div class="mt-1 flex items-center justify-between text-[11px]">
                    <span class="text-amber-600 font-medium">Scheduled</span>
                    <span class="font-bold text-amber-800 bg-amber-50 px-2 py-0.5 rounded-full border border-amber-200">09:00 - 17:00</span>
                </div>
            </div>
        </div>

        <!-- CARD 6: Night Shift -->
        <div class="bg-white rounded-3xl p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-indigo-200 hover:-translate-y-0.5 transition-all duration-300 relative overflow-hidden group">
            <div class="absolute top-0 inset-x-0 h-1.5 bg-indigo-500"></div>
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-indigo-700">Night Shift</span>
                <div class="w-10 h-10 rounded-2xl bg-indigo-50 border border-indigo-200 text-indigo-600 flex items-center justify-center group-hover:scale-110 transition-transform">
                    <x-icon name="moon" class="w-5 h-5" />
                </div>
            </div>
            <div class="mt-4">
                <div class="text-3xl sm:text-4xl font-extrabold text-indigo-800 tracking-tight tabular-nums">{{ $nightShiftCount }}</div>
                <div class="mt-1 flex items-center justify-between text-[11px]">
                    <span class="text-indigo-600 font-medium">Overnight</span>
                    <span class="font-bold text-indigo-800 bg-indigo-50 px-2 py-0.5 rounded-full border border-indigo-200">20:00 - 05:00</span>
                </div>
            </div>
        </div>

    </div>

    <!-- SECONDARY OPERATIONAL PULSE BENTO STRIP (Identical to Admin Style & Palette) -->
    <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-5 gap-4">
        
        <!-- Pulse 1: Currently Active -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/90 shadow-xs flex items-center gap-3.5 hover:border-slate-300 transition-colors">
            <div class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 relative border border-emerald-200">
                <x-icon name="activity" class="w-5 h-5" />
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 absolute top-1 right-1 animate-ping"></span>
            </div>
            <div class="min-w-0">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Currently Active</p>
                <p class="text-lg font-extrabold text-slate-900 tabular-nums mt-0.5">{{ $currentlyWorking }} <span class="text-xs font-semibold text-emerald-700">On Duty</span></p>
            </div>
        </div>

        <!-- Pulse 2: Punctuality Rate -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/90 shadow-xs flex items-center gap-3.5 hover:border-slate-300 transition-colors">
            <div class="w-11 h-11 rounded-2xl bg-red-50 text-[#E4262A] flex items-center justify-center shrink-0 border border-red-200">
                <x-icon name="chart-no-axes-combined" class="w-5 h-5" />
            </div>
            <div class="min-w-0">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Attendance Rate</p>
                <p class="text-lg font-extrabold text-slate-900 tabular-nums mt-0.5">{{ $attendancePercentage }}%</p>
            </div>
        </div>

        <!-- Pulse 3: Pending Leaves -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/90 shadow-xs flex items-center gap-3.5 hover:border-slate-300 transition-colors">
            <div class="w-11 h-11 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0 border border-amber-200">
                <x-icon name="calendar-days" class="w-5 h-5" />
            </div>
            <div class="min-w-0">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Pending Leaves</p>
                <p class="text-lg font-extrabold text-slate-900 tabular-nums mt-0.5">{{ $pendingLeaves }} <span class="text-xs font-semibold text-amber-700">Awaiting</span></p>
            </div>
        </div>

        <!-- Pulse 4: Overtime -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/90 shadow-xs flex items-center gap-3.5 hover:border-slate-300 transition-colors">
            <div class="w-11 h-11 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center shrink-0 border border-purple-200">
                <x-icon name="clock" class="w-5 h-5" />
            </div>
            <div class="min-w-0">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Today's Overtime</p>
                <p class="text-lg font-extrabold text-slate-900 tabular-nums mt-0.5">{{ $totalOvertimeHours }} <span class="text-xs font-semibold text-purple-700">Hours</span></p>
            </div>
        </div>

        <!-- Pulse 5: Active Shifts -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/90 shadow-xs flex items-center gap-3.5 hover:border-slate-300 transition-colors">
            <div class="w-11 h-11 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0 border border-indigo-200">
                <x-icon name="sun-moon" class="w-5 h-5" />
            </div>
            <div class="min-w-0">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Shift Sync</p>
                <p class="text-lg font-extrabold text-slate-900 tabular-nums mt-0.5">2 <span class="text-xs font-semibold text-indigo-700">Dual Shift</span></p>
            </div>
        </div>

    </div>

    <!-- STAFF SUPERVISORY MONTHLY WORK SUMMARY (Dynamic Month Selection - Defaults to October) -->
    <div class="bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-7 shadow-sm relative overflow-hidden group">
        <div class="absolute top-0 inset-x-0 h-1.5 bg-gradient-to-r from-[#E4262A] via-rose-500 to-amber-500"></div>
        
        <div class="flex flex-col lg:flex-row lg:items-center justify-between pb-5 border-b border-slate-100 gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-1.5">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-black uppercase tracking-wider bg-red-50 text-[#E4262A] border border-red-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#E4262A] animate-pulse"></span>
                        Staff Supervisory Monthly Summary
                    </span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                        <span>Active Month: <strong class="text-slate-900 font-sans">{{ $dashboardMonthlySummary['label'] }}</strong></span>
                    </span>
                    @if($dashboardMonthlySummary['month'] === \Carbon\Carbon::now()->format('Y-m'))
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200">
                            Current Month
                        </span>
                    @endif
                </div>

                <h3 class="text-xl font-black text-slate-900 tracking-tight font-display flex items-center gap-2">
                    <span>Workforce Monthly Summary &bull; {{ $dashboardMonthlySummary['label'] }}</span>
                </h3>
                <p class="text-xs text-slate-500 mt-0.5 max-w-2xl">
                    Aggregated days worked, scheduled office attendance, and separate remote & extra work records for {{ $dashboardMonthlySummary['label'] }} (Mon &ndash; Fri schedule).
                </p>
            </div>

            <!-- Month Switcher & Deep Links -->
            <div class="flex flex-wrap items-center gap-2.5">
                <!-- Stepper Form -->
                <form action="{{ route('staff.dashboard') }}" method="GET" class="inline-flex items-center bg-slate-50 p-1 rounded-2xl border border-slate-200 shadow-2xs">
                    <a href="{{ route('staff.dashboard', ['month' => $dashboardMonthlySummary['prev_month']]) }}" 
                       class="p-1.5 rounded-xl text-slate-500 hover:text-slate-900 hover:bg-white transition-colors" title="Previous Month">
                        <x-icon name="chevron-left" class="w-4 h-4" />
                    </a>

                    <div class="px-2">
                        <input type="month" name="month" value="{{ $dashboardMonthlySummary['month'] }}" onchange="this.form.submit()" 
                                class="bg-transparent text-xs font-bold text-slate-800 border-none focus:ring-0 cursor-pointer p-0 text-center">
                    </div>

                    <a href="{{ route('staff.dashboard', ['month' => $dashboardMonthlySummary['next_month']]) }}" 
                       class="p-1.5 rounded-xl text-slate-500 hover:text-slate-900 hover:bg-white transition-colors" title="Next Month">
                        <x-icon name="chevron-right" class="w-4 h-4" />
                    </a>
                </form>

                @if($dashboardMonthlySummary['month'] !== \Carbon\Carbon::now()->format('Y-m'))
                    <a href="{{ route('staff.dashboard') }}" class="px-3 py-2 rounded-xl text-xs font-bold text-[#E4262A] bg-red-50 hover:bg-red-100 border border-red-200 transition-colors">
                        Reset to This Month
                    </a>
                @endif

                <a href="{{ route('staff.reports.monthly', ['month' => $dashboardMonthlySummary['month']]) }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#E4262A] hover:bg-[#C91F23] text-white text-xs font-black shadow-sm shadow-red-500/20 transition-all hover:scale-105 active:scale-95">
                    <span>Full Monthly Report</span>
                    <span>&rarr;</span>
                </a>
            </div>
        </div>

        <!-- 4-Stat Core Monthly Pillars -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mt-5">
            <!-- Pillar 1: Days Worked -->
            <div class="p-4 sm:p-5 rounded-2xl bg-slate-50 border border-slate-200/80 hover:border-slate-300 transition-colors">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Days Worked</span>
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-white text-slate-600 border border-slate-200">
                        {{ $dashboardMonthlySummary['working_days'] }} Work Days
                    </span>
                </div>
                <div class="mt-3">
                    <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight tabular-nums">
                        {{ $dashboardMonthlySummary['days_worked'] }}
                        <span class="text-xs font-sans text-slate-500 font-semibold">shifts</span>
                    </div>
                    <div class="mt-2 flex items-center justify-between text-xs text-slate-500">
                        <span>Workforce Rate:</span>
                        <span class="font-bold tabular-nums text-slate-800">{{ $dashboardMonthlySummary['attendance_rate'] }}%</span>
                    </div>
                    <div class="w-full bg-slate-200 rounded-full h-1.5 mt-1.5 overflow-hidden">
                        <div class="bg-slate-800 h-1.5 rounded-full" style="width: {{ min(100, $dashboardMonthlySummary['attendance_rate']) }}%"></div>
                    </div>
                </div>
            </div>

            <!-- Pillar 2: Standard Office Hours -->
            <div class="p-4 sm:p-5 rounded-2xl bg-slate-50 border border-slate-200/80 hover:border-slate-300 transition-colors">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Office Hours</span>
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-white text-slate-600 border border-slate-200">
                        Biometric / Check-In
                    </span>
                </div>
                <div class="mt-3">
                    <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight tabular-nums">
                        {{ number_format($dashboardMonthlySummary['office_hours'], 1) }}<span class="text-xs font-sans text-slate-500 font-semibold">h</span>
                    </div>
                    <div class="mt-2 flex items-center justify-between text-xs text-slate-500">
                        <span>Shift Overtime:</span>
                        <span class="font-bold tabular-nums text-purple-700">+{{ number_format($dashboardMonthlySummary['overtime_hours'], 1) }}h</span>
                    </div>
                    <div class="w-full bg-slate-200 rounded-full h-1.5 mt-1.5 overflow-hidden">
                        @php
                            $officeRatio = $dashboardMonthlySummary['grand_total_hours'] > 0 
                                ? round(($dashboardMonthlySummary['office_hours'] / $dashboardMonthlySummary['grand_total_hours']) * 100, 1) 
                                : 100;
                        @endphp
                        <div class="bg-emerald-600 h-1.5 rounded-full" style="width: {{ min(100, $officeRatio) }}%"></div>
                    </div>
                </div>
            </div>

            <!-- Pillar 3: Remote & Extra Work (Isolated Ledger) -->
            <div class="p-4 sm:p-5 rounded-2xl bg-sky-50/60 border border-sky-100 hover:border-sky-200 transition-colors">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-sky-800">Remote &amp; Extra Work</span>
                    @if($dashboardMonthlySummary['pending_extra_count'] > 0)
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-black bg-amber-100 text-amber-800 border border-amber-200 animate-pulse">
                            {{ $dashboardMonthlySummary['pending_extra_count'] }} Pending
                        </span>
                    @else
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-white text-sky-700 border border-sky-200">
                            Approved Ledger
                        </span>
                    @endif
                </div>
                <div class="mt-3">
                    <div class="text-2xl sm:text-3xl font-extrabold text-sky-800 tracking-tight tabular-nums">
                        +{{ number_format($dashboardMonthlySummary['extra_hours'], 1) }}<span class="text-xs font-sans text-sky-600 font-semibold">h</span>
                    </div>
                    <div class="mt-2 flex items-center justify-between text-xs text-sky-700 tabular-nums">
                        <span>Remote: {{ number_format($dashboardMonthlySummary['remote_hours'], 1) }}h</span>
                        <span>Extra OT: {{ number_format($dashboardMonthlySummary['extra_ot_hours'], 1) }}h</span>
                    </div>
                    <div class="w-full bg-sky-200 rounded-full h-1.5 mt-1.5 overflow-hidden">
                        @php
                            $extraRatio = $dashboardMonthlySummary['grand_total_hours'] > 0 
                                ? round(($dashboardMonthlySummary['extra_hours'] / $dashboardMonthlySummary['grand_total_hours']) * 100, 1) 
                                : 0;
                        @endphp
                        <div class="bg-sky-600 h-1.5 rounded-full" style="width: {{ min(100, $extraRatio) }}%"></div>
                    </div>
                </div>
            </div>

            <!-- Pillar 4: Grand Total Productive Hours -->
            <div class="p-4 sm:p-5 rounded-2xl bg-red-50/50 border border-red-100 hover:border-red-200 transition-colors">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-rose-800">Grand Total Productive</span>
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-white text-[#E4262A] border border-red-200">
                        Combined Total
                    </span>
                </div>
                <div class="mt-3">
                    <div class="text-2xl sm:text-3xl font-extrabold text-[#E4262A] tracking-tight tabular-nums">
                        {{ number_format($dashboardMonthlySummary['grand_total_hours'], 1) }}<span class="text-xs font-sans text-rose-600 font-semibold">h</span>
                    </div>
                    <div class="mt-2 flex items-center justify-between text-xs text-slate-600">
                        <span>Punctuality:</span>
                        <span class="font-bold tabular-nums text-emerald-700">{{ $dashboardMonthlySummary['punctuality_rate'] }}% on-time</span>
                    </div>
                    <div class="w-full bg-red-200 rounded-full h-1.5 mt-1.5 overflow-hidden">
                        <div class="bg-[#E4262A] h-1.5 rounded-full" style="width: 100%"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Breakdown Footer Strip -->
        <div class="mt-4 pt-3.5 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3 text-xs text-slate-500">
            <div class="flex flex-wrap items-center gap-3">
                <span class="font-bold text-slate-700">Monthly Status:</span>
                <span class="inline-flex items-center gap-1 tabular-nums text-emerald-700 font-semibold">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    {{ $dashboardMonthlySummary['present_count'] }} Present
                </span>
                <span class="inline-flex items-center gap-1 tabular-nums text-amber-700 font-semibold">
                    <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                    {{ $dashboardMonthlySummary['late_count'] }} Late
                </span>
                <span class="inline-flex items-center gap-1 tabular-nums text-rose-700 font-semibold">
                    <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                    {{ $dashboardMonthlySummary['absent_count'] }} Absent
                </span>
                <span class="inline-flex items-center gap-1 tabular-nums text-sky-700 font-semibold">
                    <span class="w-2 h-2 rounded-full bg-sky-500"></span>
                    {{ $dashboardMonthlySummary['leave_count'] }} Approved Leave
                </span>
            </div>
            <div>
                <a href="{{ route('staff.reports.monthly', ['month' => $dashboardMonthlySummary['month']]) }}" class="text-[#E4262A] font-bold hover:underline inline-flex items-center gap-1">
                    <span>Inspect individual employee breakdown for {{ $dashboardMonthlySummary['label'] }}</span>
                    <span>&rarr;</span>
                </a>
            </div>
        </div>
    </div>

    <!-- STAFF ANALYTICS STUDIO: 2 VISUAL GAUGES -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        
        <!-- CHART 1: Today's Punctuality Breakdown -->
        <div class="bg-white p-6 sm:p-7 rounded-3xl border border-slate-200/90 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-base sm:text-lg font-black text-slate-900 font-display flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-[#E4262A]"></span>
                        <span>Attendance Punctuality Breakdown</span>
                        <span class="text-xs font-semibold text-slate-400">&bull; Live</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-1">Ratio of on-time, late arrivals, and absent staff members today</p>
                </div>
                <div class="flex items-center gap-1.5 text-xs font-bold text-[#E4262A] bg-red-50 px-3.5 py-1.5 rounded-full border border-red-100 shadow-2xs">
                    <span>{{ $presentCount + $lateCount }} / {{ $totalEmployees }} Active</span>
                </div>
            </div>
            <div class="h-60 flex items-center justify-center relative">
                <canvas id="staffStatusChart"></canvas>
            </div>
        </div>

        <!-- CHART 2: Shift Deployment Balance -->
        <div class="bg-white p-6 sm:p-7 rounded-3xl border border-slate-200/90 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-base sm:text-lg font-black text-slate-900 font-display flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                        <span>Shift Deployment Balance</span>
                        <span class="text-xs font-semibold text-slate-400">&bull; Distribution</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-1">Active workforce split across Day (09-17h) and Night (20-05h) rosters</p>
                </div>
                <div class="flex items-center gap-1.5 text-xs font-bold text-slate-700 bg-slate-100 px-3.5 py-1.5 rounded-full border border-slate-200 shadow-2xs">
                    <span>Dual Shift</span>
                </div>
            </div>
            <div class="h-60 flex items-center justify-center relative">
                <canvas id="staffShiftChart"></canvas>
            </div>
        </div>

    </div>

    <!-- FILTER BUTTONS (Period, Shift, Status) -->
    <div class="bg-white p-6 sm:p-7 rounded-3xl border border-slate-200/90 shadow-sm space-y-4">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h3 class="text-xs font-black uppercase tracking-wider text-slate-400 flex items-center gap-2">
                    <x-icon name="calendar-range" class="w-4 h-4 text-[#E4262A]" />
                    <span>Monitoring Filter Controls</span>
                </h3>
                <p class="text-base font-black text-slate-900 mt-0.5 font-display">Showing records for: <span class="text-[#E4262A] font-bold">{{ $periodLabel }}</span></p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('staff.attendance.dayShift') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-bold transition-all shadow-2xs">
                    <x-icon name="sun" class="w-3.5 h-3.5 text-amber-600" />
                    <span>Day Shift Only</span>
                </a>
                <a href="{{ route('staff.attendance.nightShift') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-800 border border-indigo-200 text-xs font-bold transition-all shadow-2xs">
                    <x-icon name="moon" class="w-3.5 h-3.5 text-indigo-600" />
                    <span>Night Shift Only</span>
                </a>
            </div>
        </div>

        <!-- Filter Pill Selectors -->
        <div class="flex flex-wrap items-center gap-2 pt-3 border-t border-slate-100">
            <!-- Period Filters -->
            <span class="text-[11px] font-black uppercase tracking-wider text-slate-400 mr-1">Period:</span>
            <a href="{{ route('staff.dashboard', array_merge(request()->query(), ['period' => 'today'])) }}" class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all {{ $period === 'today' ? 'bg-[#E4262A] text-white shadow-md shadow-[#E4262A]/20' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">Today</a>
            <a href="{{ route('staff.dashboard', array_merge(request()->query(), ['period' => 'yesterday'])) }}" class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all {{ $period === 'yesterday' ? 'bg-[#E4262A] text-white shadow-md shadow-[#E4262A]/20' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">Yesterday</a>
            <a href="{{ route('staff.dashboard', array_merge(request()->query(), ['period' => 'this_week'])) }}" class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all {{ $period === 'this_week' ? 'bg-[#E4262A] text-white shadow-md shadow-[#E4262A]/20' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">This Week</a>
            <a href="{{ route('staff.dashboard', array_merge(request()->query(), ['period' => 'this_month'])) }}" class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all {{ $period === 'this_month' ? 'bg-[#E4262A] text-white shadow-md shadow-[#E4262A]/20' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">This Month</a>

            <!-- Status Filters -->
            <span class="text-[11px] font-black uppercase tracking-wider text-slate-400 ml-4 mr-1">Status:</span>
            <a href="{{ route('staff.dashboard', array_merge(request()->except('status'))) }}" class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all {{ empty($statusFilter) ? 'bg-[#E4262A] text-white shadow-md shadow-[#E4262A]/20' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">All</a>
            <a href="{{ route('staff.dashboard', array_merge(request()->query(), ['status' => 'present'])) }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all {{ $statusFilter === 'present' ? 'bg-emerald-600 text-white shadow-md shadow-emerald-500/30' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                <x-icon name="calendar-check" class="w-3.5 h-3.5 {{ $statusFilter === 'present' ? 'text-white' : 'text-emerald-600' }}" />
                <span>Present</span>
            </a>
            <a href="{{ route('staff.dashboard', array_merge(request()->query(), ['status' => 'late'])) }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all {{ $statusFilter === 'late' ? 'bg-amber-600 text-white shadow-md shadow-amber-500/30' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                <x-icon name="clock-alert" class="w-3.5 h-3.5 {{ $statusFilter === 'late' ? 'text-white' : 'text-amber-600' }}" />
                <span>Late</span>
            </a>
            <a href="{{ route('staff.dashboard', array_merge(request()->query(), ['status' => 'absent'])) }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all {{ $statusFilter === 'absent' ? 'bg-rose-600 text-white shadow-md shadow-rose-500/30' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                <x-icon name="calendar-x" class="w-3.5 h-3.5 {{ $statusFilter === 'absent' ? 'text-white' : 'text-rose-600' }}" />
                <span>Absent</span>
            </a>
        </div>
    </div>

    <!-- LATE REASON REVIEWS & DETERMINATIONS SECTION -->
    <div x-data="{
        activeTab: 'all',
        reviewModalOpen: false,
        activeAtt: null,
        selectedStatus: '',
        reviewNotes: '',
        modalMode: 'review',
        openReviewModal(att, mode = 'review', presetStatus = null) {
            this.activeAtt = att;
            this.modalMode = mode;
            this.selectedStatus = presetStatus || att.late_review_status || 'pending_review';
            this.reviewNotes = att.late_review_notes || '';
            this.reviewModalOpen = true;
        }
    }" class="bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden mb-6">
        
        <!-- Header -->
        <div class="p-6 border-b border-slate-200 bg-gradient-to-r from-amber-50/70 via-white to-amber-50/40 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center border border-amber-200 shadow-2xs">
                    <x-icon name="clock-alert" class="w-5 h-5 text-amber-700" />
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h3 class="text-base font-black text-slate-900 tracking-tight font-display">Late Reason Reviews</h3>
                        @if(($pendingLateReviewsCount ?? 0) > 0)
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-black bg-amber-100 text-amber-800 border border-amber-300 animate-pulse">
                                {{ $pendingLateReviewsCount }} Pending Review
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-black bg-emerald-100 text-emerald-800 border border-emerald-300">
                                Up to Date
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Examine employee late arrival explanations, request follow-ups, and record official supervisor determinations.
                    </p>
                </div>
            </div>

            <!-- Tab Filter Buttons -->
            <div class="flex flex-wrap items-center gap-1.5 bg-slate-100 p-1 rounded-xl text-xs">
                <button type="button" @click="activeTab = 'all'" 
                        :class="activeTab === 'all' ? 'bg-white text-slate-900 shadow-2xs font-black' : 'text-slate-500 hover:text-slate-800 font-semibold'"
                        class="px-3 py-1.5 rounded-lg transition-all">
                    All ({{ $lateReasonReviews->count() }})
                </button>
                <button type="button" @click="activeTab = 'pending_review'" 
                        :class="activeTab === 'pending_review' ? 'bg-white text-amber-900 shadow-2xs font-black' : 'text-slate-500 hover:text-slate-800 font-semibold'"
                        class="px-3 py-1.5 rounded-lg transition-all">
                    Pending Review ({{ $lateReasonReviews->where('late_review_status', 'pending_review')->count() }})
                </button>
                <button type="button" @click="activeTab = 'reviewed'" 
                        :class="activeTab === 'reviewed' ? 'bg-white text-emerald-900 shadow-2xs font-black' : 'text-slate-500 hover:text-slate-800 font-semibold'"
                        class="px-3 py-1.5 rounded-lg transition-all">
                    Reviewed ({{ $lateReasonReviews->where('late_review_status', 'reviewed')->count() }})
                </button>
                <button type="button" @click="activeTab = 'follow_up_required'" 
                        :class="activeTab === 'follow_up_required' ? 'bg-white text-purple-900 shadow-2xs font-black' : 'text-slate-500 hover:text-slate-800 font-semibold'"
                        class="px-3 py-1.5 rounded-lg transition-all">
                    Follow-up ({{ $lateReasonReviews->where('late_review_status', 'follow_up_required')->count() }})
                </button>
            </div>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 font-bold uppercase text-[10px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3.5">Employee Name</th>
                        <th class="px-4 py-3.5">Attendance Date</th>
                        <th class="px-3.5 py-3.5 text-center">Arrival Time</th>
                        <th class="px-3.5 py-3.5 text-center">Late Duration</th>
                        <th class="px-4 py-3.5">Reason Category</th>
                        <th class="px-4 py-3.5">Additional Notes</th>
                        <th class="px-4 py-3.5">Submitted Date</th>
                        <th class="px-3.5 py-3.5 text-center">Review Status</th>
                        <th class="px-4 py-3.5">Reviewer &amp; Comments</th>
                        <th class="px-4 py-3.5 text-center">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($lateReasonReviews as $revAtt)
                        @php
                            $revBadge = $revAtt->late_review_badge;
                            $attJson = [
                                'id' => $revAtt->id,
                                'employee_id' => $revAtt->employee_id,
                                'employee_name' => $revAtt->employee?->full_name,
                                'employee_code' => $revAtt->employee?->employee_id,
                                'avatar_url' => $revAtt->employee?->avatar_url,
                                'job_position' => $revAtt->employee?->job_position,
                                'attendance_date' => $revAtt->attendance_date->format('d/m/Y (D)'),
                                'check_in' => $revAtt->formatted_check_in ?? '—',
                                'late_minutes' => (int) $revAtt->late_minutes,
                                'late_reason' => $revAtt->late_reason,
                                'late_reason_notes' => $revAtt->late_reason_notes,
                                'late_review_status' => $revAtt->late_review_status ?? 'pending_review',
                                'late_review_notes' => $revAtt->late_review_notes,
                                'reviewer_name' => $revAtt->lateReviewedByUser?->name,
                                'reviewed_at' => $revAtt->late_reviewed_at?->format('M d, Y h:i A'),
                                'recorded_by' => $revAtt->lateReasonRecordedByUser?->name,
                                'recorded_at' => $revAtt->late_reason_recorded_at?->format('M d, Y h:i A'),
                                'histories' => $revAtt->lateArrivalHistories->map(fn($h) => [
                                    'action' => $h->action_label,
                                    'changed_by' => $h->changedByUser?->name ?? 'System',
                                    'notes' => $h->notes,
                                    'time' => $h->created_at->format('M d, Y h:i A'),
                                ])->values()->toArray(),
                            ];
                        @endphp
                        <tr x-show="activeTab === 'all' || activeTab === '{{ $revAtt->late_review_status ?? 'pending_review' }}'" class="hover:bg-amber-50/20 transition-colors">
                            
                            <!-- 1. Employee Name -->
                            <td class="px-5 py-3.5 align-middle">
                                <div class="flex items-center gap-2.5">
                                    <img src="{{ $revAtt->employee?->avatar_url }}" class="w-8 h-8 rounded-xl object-cover ring-1 ring-slate-200">
                                    <div>
                                        <span class="font-bold text-slate-900 block text-xs">{{ $revAtt->employee?->full_name }}</span>
                                        <span class="text-[10px] text-slate-400 font-mono">{{ $revAtt->employee?->employee_id }} &bull; {{ $revAtt->employee?->job_position }}</span>
                                    </div>
                                </div>
                            </td>

                            <!-- 2. Attendance Date -->
                            <td class="px-4 py-3.5 font-mono font-bold text-slate-900 align-middle whitespace-nowrap">
                                {{ $revAtt->attendance_date->format('M d, Y') }}
                                <span class="block text-[10px] text-slate-400 font-normal">{{ $revAtt->attendance_date->format('l') }}</span>
                            </td>

                            <!-- 3. Arrival Time -->
                            <td class="px-3.5 py-3.5 text-center font-mono font-bold text-slate-800 align-middle whitespace-nowrap">
                                {{ $revAtt->formatted_check_in ?? '—' }}
                            </td>

                            <!-- 4. Late Duration -->
                            <td class="px-3.5 py-3.5 text-center align-middle whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-black bg-amber-100 text-amber-950 border border-amber-300">
                                    +{{ $revAtt->late_minutes }}m late
                                </span>
                            </td>

                            <!-- 5. Reason Category -->
                            <td class="px-4 py-3.5 align-middle whitespace-nowrap">
                                @if($revAtt->late_reason)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold bg-amber-50 text-amber-900 border border-amber-300">
                                        <span>⚠️</span>
                                        <span>{{ $revAtt->late_reason }}</span>
                                    </span>
                                @else
                                    <span class="text-slate-400 italic text-[11px]">Unspecified</span>
                                @endif
                            </td>

                            <!-- 6. Additional Notes -->
                            <td class="px-4 py-3.5 align-middle max-w-xs">
                                @if($revAtt->late_reason_notes)
                                    <span class="text-xs text-slate-700 italic block truncate" title="{{ $revAtt->late_reason_notes }}">
                                        "{{ Str::limit($revAtt->late_reason_notes, 35) }}"
                                    </span>
                                @else
                                    <span class="text-slate-300">&mdash;</span>
                                @endif
                            </td>

                            <!-- 7. Submitted Date -->
                            <td class="px-4 py-3.5 align-middle whitespace-nowrap text-[11px] text-slate-500">
                                @if($revAtt->late_reason_recorded_at)
                                    <span class="font-medium text-slate-700 block">{{ $revAtt->late_reason_recorded_at->format('M d, Y h:i A') }}</span>
                                    <span class="text-[10px] text-slate-400">By: {{ $revAtt->lateReasonRecordedByUser?->name ?? 'Employee' }}</span>
                                @else
                                    <span class="text-slate-300">&mdash;</span>
                                @endif
                            </td>

                            <!-- 8. Review Status -->
                            <td class="px-3.5 py-3.5 text-center align-middle whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-extrabold border {{ $revBadge['color'] }}">
                                    <span>{{ $revBadge['icon'] }}</span>
                                    <span>{{ $revBadge['label'] }}</span>
                                </span>
                            </td>

                            <!-- 9. Reviewer & Comments -->
                            <td class="px-4 py-3.5 align-middle max-w-xs text-xs">
                                @if($revAtt->late_reviewed_by)
                                    <span class="font-bold text-slate-800 block">{{ $revAtt->lateReviewedByUser?->name }}</span>
                                    @if($revAtt->late_review_notes)
                                        <span class="text-[11px] text-slate-500 italic block truncate" title="{{ $revAtt->late_review_notes }}">
                                            {{ Str::limit($revAtt->late_review_notes, 30) }}
                                        </span>
                                    @endif
                                @else
                                    <span class="text-slate-400 italic text-[11px]">Not reviewed yet</span>
                                @endif
                            </td>

                            <!-- 10. Actions -->
                            <td class="px-4 py-3.5 text-center align-middle whitespace-nowrap">
                                <div class="flex items-center justify-center gap-1.5">
                                    <button type="button"
                                            @click="openReviewModal({{ json_encode($attJson) }}, 'view')"
                                            class="px-2.5 py-1 rounded-lg text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-200 transition-colors cursor-pointer"
                                            title="View Details">
                                        👁️ View
                                    </button>
                                    <button type="button"
                                            @click="openReviewModal({{ json_encode($attJson) }}, 'review', 'reviewed')"
                                            class="px-2 py-1 rounded-lg text-xs font-bold text-emerald-800 bg-emerald-50 hover:bg-emerald-100 border border-emerald-300 transition-colors cursor-pointer"
                                            title="Mark as Reviewed">
                                        ✅ Mark
                                    </button>
                                    <button type="button"
                                            @click="openReviewModal({{ json_encode($attJson) }}, 'review', 'follow_up_required')"
                                            class="px-2 py-1 rounded-lg text-xs font-bold text-purple-800 bg-purple-50 hover:bg-purple-100 border border-purple-300 transition-colors cursor-pointer"
                                            title="Request Further Explanation">
                                        ❓ Follow-up
                                    </button>
                                </div>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-6 py-12 text-center text-slate-400 text-xs">
                                <div class="max-w-xs mx-auto space-y-2">
                                    <div class="w-10 h-10 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center mx-auto text-lg">
                                        ⏱️
                                    </div>
                                    <p class="font-bold text-slate-700">No late arrival submissions</p>
                                    <p class="text-slate-400 text-[11px]">No late records requiring review currently exist.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- REVIEW / DETAILS MODAL -->
        <div x-show="reviewModalOpen" 
             x-cloak 
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs"
             @keydown.escape.window="reviewModalOpen = false">
            
            <div class="bg-white w-full max-w-2xl rounded-3xl shadow-2xl border border-slate-200 overflow-hidden"
                 @click.outside="reviewModalOpen = false">
                
                <!-- Modal Header -->
                <div class="px-6 py-5 bg-gradient-to-r from-amber-50 via-white to-amber-50/50 border-b border-amber-200/80 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center text-lg font-black shadow-2xs border border-amber-200">
                            ⏱️
                        </div>
                        <div>
                            <h3 class="text-base font-black text-slate-900 tracking-tight" x-text="modalMode === 'view' ? 'Late Arrival Details & Audit' : 'Review Late Arrival Reason'"></h3>
                            <p class="text-xs text-slate-500">Official late arrival submission review ledger</p>
                        </div>
                    </div>
                    <button type="button" @click="reviewModalOpen = false" class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center transition-colors">
                        ✕
                    </button>
                </div>

                <!-- Modal Body -->
                <div class="p-6 max-h-[70vh] overflow-y-auto space-y-5">
                    
                    <!-- Context Grid -->
                    <template x-if="activeAtt">
                        <div class="space-y-4">
                            <div class="flex items-center gap-3 p-3.5 bg-slate-50 rounded-2xl border border-slate-200">
                                <img :src="activeAtt.avatar_url" class="w-10 h-10 rounded-xl object-cover ring-2 ring-slate-200">
                                <div class="min-w-0 flex-1">
                                    <h4 class="font-black text-sm text-slate-900" x-text="activeAtt.employee_name"></h4>
                                    <p class="text-xs text-slate-500" x-text="activeAtt.employee_code + ' &bull; ' + activeAtt.job_position"></p>
                                </div>
                                <div class="text-right font-mono">
                                    <span class="block text-xs font-black text-slate-800" x-text="activeAtt.attendance_date"></span>
                                    <span class="text-[11px] font-black text-amber-700" x-text="'+' + activeAtt.late_minutes + 'm late (' + activeAtt.check_in + ')'"></span>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-3 text-xs">
                                <div class="p-3 bg-amber-50/50 rounded-2xl border border-amber-200">
                                    <span class="block text-[10px] font-bold text-amber-800 uppercase tracking-wider mb-1">Reason Category</span>
                                    <span class="font-black text-slate-900" x-text="activeAtt.late_reason || 'Unspecified'"></span>
                                </div>
                                <div class="p-3 bg-slate-50 rounded-2xl border border-slate-200">
                                    <span class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Current Status</span>
                                    <span class="font-black capitalize text-slate-900" x-text="activeAtt.late_review_status ? activeAtt.late_review_status.replace('_', ' ') : 'Pending Review'"></span>
                                </div>
                            </div>

                            <template x-if="activeAtt.late_reason_notes">
                                <div class="p-3 bg-slate-50 rounded-2xl border border-slate-200 text-xs">
                                    <span class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Employee Explanation / Notes</span>
                                    <p class="text-slate-800 italic" x-text="activeAtt.late_reason_notes"></p>
                                </div>
                            </template>

                            <!-- Audit History Entries -->
                            <div class="space-y-2">
                                <span class="block text-xs font-black uppercase tracking-wider text-slate-700">Audit History Trail</span>
                                <div class="bg-slate-50 rounded-2xl border border-slate-200 p-3 max-h-36 overflow-y-auto space-y-2">
                                    <template x-if="activeAtt.histories && activeAtt.histories.length > 0">
                                        <div class="space-y-2">
                                            <template x-for="(h, idx) in activeAtt.histories" :key="idx">
                                                <div class="text-[11px] pb-1.5 border-b border-slate-200 last:border-0 last:pb-0">
                                                    <div class="flex items-center justify-between text-slate-700">
                                                        <span class="font-bold" x-text="h.action"></span>
                                                        <span class="text-[10px] text-slate-400 font-mono" x-text="h.time"></span>
                                                    </div>
                                                    <p class="text-slate-500 text-[10px] mt-0.5" x-text="'By: ' + h.changed_by + (h.notes ? ' &bull; ' + h.notes : '')"></p>
                                                </div>
                                            </template>
                                        </div>
                                    </template>
                                    <template x-if="!activeAtt.histories || activeAtt.histories.length === 0">
                                        <p class="text-[11px] text-slate-400 italic">No previous audit entries logged.</p>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </template>

                    <!-- Review Actions Form (Authorized Admin and Staff) -->
                    <template x-if="activeAtt">
                        <form :action="'{{ url('attendance') }}/' + activeAtt.id + '/review-late-reason'" method="POST" class="pt-3 border-t border-slate-200 space-y-4">
                            @csrf
                            
                            <div>
                                <label class="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1.5">
                                    Determination Action <span class="text-rose-500">*</span>
                                </label>
                                <div class="grid grid-cols-3 gap-2 text-xs">
                                    <label class="flex items-center gap-2 p-2.5 rounded-xl border cursor-pointer transition-all"
                                           :class="selectedStatus === 'reviewed' ? 'bg-emerald-50 border-emerald-500 text-emerald-900 font-bold' : 'bg-slate-50 border-slate-200 text-slate-700'">
                                        <input type="radio" name="late_review_status" value="reviewed" x-model="selectedStatus" class="sr-only">
                                        <span>✅ Mark Reviewed</span>
                                    </label>
                                    <label class="flex items-center gap-2 p-2.5 rounded-xl border cursor-pointer transition-all"
                                           :class="selectedStatus === 'follow_up_required' ? 'bg-purple-50 border-purple-500 text-purple-900 font-bold' : 'bg-slate-50 border-slate-200 text-slate-700'">
                                        <input type="radio" name="late_review_status" value="follow_up_required" x-model="selectedStatus" class="sr-only">
                                        <span>❓ Follow-up</span>
                                    </label>
                                    <label class="flex items-center gap-2 p-2.5 rounded-xl border cursor-pointer transition-all"
                                           :class="selectedStatus === 'pending_review' ? 'bg-amber-50 border-amber-500 text-amber-900 font-bold' : 'bg-slate-50 border-slate-200 text-slate-700'">
                                        <input type="radio" name="late_review_status" value="pending_review" x-model="selectedStatus" class="sr-only">
                                        <span>⏳ Pending</span>
                                    </label>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1.5">
                                    Review Comments / Instructions
                                    <span class="text-slate-400 font-normal lowercase">(required for follow-up)</span>
                                </label>
                                <textarea name="late_review_notes" 
                                          x-model="reviewNotes" 
                                          rows="3" 
                                          :required="selectedStatus === 'follow_up_required'"
                                          placeholder="Enter review determination notes, feedback, or follow-up instructions..."
                                          class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 transition-all"></textarea>
                            </div>

                            <div class="flex items-center justify-between pt-2">
                                <span class="text-[11px] text-slate-400 italic">
                                    Determination does not alter official attendance hours or excuse late status.
                                </span>
                                <div class="flex items-center gap-2">
                                    <button type="button" @click="reviewModalOpen = false" class="px-4 py-2 text-xs font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition-colors">
                                        Cancel
                                    </button>
                                    <button type="submit" class="px-4 py-2 text-xs font-black text-white bg-amber-600 hover:bg-amber-700 rounded-xl shadow-xs transition-colors flex items-center gap-1.5">
                                        <span>💾</span>
                                        <span>Save Determination</span>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </template>

                </div>

            </div>
        </div>

    </div>

    <!-- READ-ONLY ATTENDANCE TABLE -->
    <div class="bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden">
        <div class="p-6 sm:p-7 border-b border-slate-200 bg-gradient-to-r from-slate-50/90 via-white to-slate-50/90 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="text-lg sm:text-xl font-black text-slate-900 tracking-tight font-display flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#E4262A]"></span>
                    <span>Attendance Logs (Read-Only Supervision)</span>
                </h3>
                <p class="text-xs text-slate-500 mt-1">Real-time attendance timeline verified by staff observers</p>
            </div>
            <span class="text-xs font-semibold tabular-nums text-slate-700 bg-slate-100 px-3.5 py-1.5 rounded-full border border-slate-200 shadow-2xs">
                Total: {{ $filteredAttendance->total() }} records
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/90 text-slate-500 font-extrabold uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="px-6 py-4 text-left align-middle">Shift Date</th>
                        <th class="px-6 py-4 text-left align-middle">Employee</th>
                        <th class="px-6 py-4 text-left align-middle">Assigned Shift</th>
                        <th class="px-6 py-4 text-left align-middle">Check-In</th>
                        <th class="px-6 py-4 text-left align-middle">Check-Out</th>
                        <th class="px-6 py-4 text-center align-middle">Work Hours</th>
                        <th class="px-6 py-4 text-center align-middle">Status</th>
                        <th class="px-6 py-4 text-right align-middle">Inspection</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($filteredAttendance as $att)
                        @php $badge = $att->status_badge; @endphp
                        <tr class="hover:bg-slate-50/80 transition-colors group">
                            <td class="px-6 py-4 font-bold text-slate-900 align-middle tabular-nums">
                                <div>{{ $att->attendance_date->format('M d, Y') }}</div>
                                <span class="text-[10px] text-slate-400 font-sans font-semibold">{{ $att->attendance_date->format('l') }}</span>
                            </td>
                            <td class="px-6 py-4 align-middle">
                                @if($att->employee)
                                <div class="flex items-center gap-3">
                                    <img src="{{ $att->employee->avatar_url }}" alt="" class="w-9 h-9 rounded-xl object-cover ring-2 ring-slate-200 shadow-2xs">
                                    <div>
                                        <a href="{{ route('staff.employees.show', $att->employee) }}" class="font-black text-slate-900 hover:text-[#E4262A] block text-xs tracking-tight">
                                            {{ $att->employee->full_name }}
                                        </a>
                                        <div class="flex items-center gap-1.5 mt-0.5">
                                            <span class="text-[10px] text-slate-400 font-semibold tabular-nums">{{ $att->employee->employee_id }}</span>
                                            <span class="text-slate-300">&bull;</span>
                                            <span class="text-[10px] font-bold text-slate-700 bg-slate-100 px-1.5 py-0.5 rounded border border-slate-200">
                                                {{ $att->employee->job_position }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                @else
                                <span class="text-xs text-slate-400 italic">Unknown</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 align-middle">
                                <span class="font-extrabold text-slate-800 flex items-center gap-1.5">
                                    @if($att->shift->type === 'night')
                                        <x-icon name="moon" class="w-3.5 h-3.5 text-indigo-600" />
                                    @else
                                        <x-icon name="sun" class="w-3.5 h-3.5 text-amber-500" />
                                    @endif
                                    <span>{{ $att->shift->name }}</span>
                                </span>
                                <span class="block text-[10px] text-slate-400 tabular-nums mt-0.5">{{ $att->shift->formatted_start_time }} &rarr; {{ $att->shift->formatted_end_time }}</span>
                            </td>
                            <td class="px-6 py-4 align-middle tabular-nums">
                                @if($att->check_in)
                                    <div class="font-bold text-slate-800">{{ $att->formatted_check_in }}</div>
                                    @if($att->late_minutes > 0)
                                        <span class="text-[10px] text-amber-700 bg-amber-50 px-1.5 py-0.5 rounded font-bold border border-amber-200 block mt-0.5 w-fit">+{{ $att->late_minutes }}m late</span>
                                    @endif
                                @else
                                    <span class="text-slate-400 italic">No check-in</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 align-middle tabular-nums">
                                @if($att->check_out)
                                    <div class="font-bold text-slate-800">{{ $att->formatted_check_out }}</div>
                                @elseif($att->check_in)
                                    <span class="inline-flex items-center gap-1.5 text-emerald-700 font-bold text-[11px] bg-emerald-50 px-2.5 py-1 rounded-full border border-emerald-200 shadow-2xs">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                                        In progress
                                    </span>
                                @else
                                    <span class="text-slate-400 font-sans">&mdash;</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 font-bold text-slate-900 text-center align-middle tabular-nums">
                                <div>{{ $att->formatted_duration }}</div>
                                @if($att->overtime_hours > 0)
                                    <span class="text-[10px] font-bold text-purple-700 bg-purple-50 px-1.5 py-0.5 rounded border border-purple-200 block mt-0.5">+{{ $att->overtime_hours }}h OT</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center align-middle">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black border shadow-2xs {{ $badge['color'] }}">
                                    <x-icon name="{{ $badge['lucide_icon'] ?? 'calendar-check' }}" class="w-3.5 h-3.5" />
                                    <span>{{ $badge['label'] }}</span>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right align-middle">
                                <a href="{{ route('staff.attendance.show', $att) }}" class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 hover:text-slate-900 text-xs font-bold transition-all shadow-2xs hover:scale-105">
                                    <span>Inspect</span>
                                    <span>&rarr;</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-slate-400 text-xs">
                                <div class="max-w-xs mx-auto space-y-2">
                                    <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto text-xl">
                                        <x-icon name="clipboard-list" class="w-6 h-6 text-slate-400" />
                                    </div>
                                    <p class="font-bold text-slate-700">No attendance entries match your filters</p>
                                    <p class="text-slate-400 text-[11px]">Try switching the period or status filter to see other logs.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($filteredAttendance->hasPages())
            <div class="p-4 border-t border-slate-100 bg-slate-50/60">
                {{ $filteredAttendance->links() }}
            </div>
        @endif
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            
            // CHART 1: Staff Status Distribution (Doughnut)
            const staffStatusCtx = document.getElementById('staffStatusChart');
            if (staffStatusCtx) {
                new Chart(staffStatusCtx, {
                    type: 'doughnut',
                    data: {
                        labels: ['Present', 'Late', 'Absent'],
                        datasets: [{
                            data: [
                                {{ $presentCount }},
                                {{ $lateCount }},
                                {{ $absentCount }}
                            ],
                            backgroundColor: ['#10b981', '#f59e0b', '#f43f5e'],
                            borderWidth: 3,
                            borderColor: '#ffffff',
                            hoverOffset: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '72%',
                        plugins: {
                            legend: {
                                position: 'right',
                                labels: {
                                    boxWidth: 10,
                                    usePointStyle: true,
                                    font: { family: 'Inter', weight: '600', size: 11 }
                                }
                            },
                            tooltip: {
                                backgroundColor: '#0f172a',
                                cornerRadius: 12,
                                padding: 12
                            }
                        }
                    }
                });
            }

            // CHART 2: Staff Shift Deployment Balance (Bar)
            const staffShiftCtx = document.getElementById('staffShiftChart');
            if (staffShiftCtx) {
                new Chart(staffShiftCtx, {
                    type: 'bar',
                    data: {
                        labels: ['Day Shift (09:00 - 17:00)', 'Night Shift (20:00 - 05:00)'],
                        datasets: [{
                            label: 'Assigned Headcount',
                            data: [{{ $dayShiftCount }}, {{ $nightShiftCount }}],
                            backgroundColor: ['#f59e0b', '#6366f1'],
                            hoverBackgroundColor: ['#d97706', '#4f46e5'],
                            borderRadius: 12,
                            barPercentage: 0.55
                        }]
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
                                ticks: { precision: 0, font: { family: 'Inter', weight: '500' } },
                                grid: { color: 'rgba(226, 232, 240, 0.6)' }
                            },
                            x: {
                                ticks: { font: { family: 'Inter', weight: '600', size: 11 } },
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
