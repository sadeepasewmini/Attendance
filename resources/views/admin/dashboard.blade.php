<x-app-layout>
    <x-slot name="header">Executive Attendance & Live Operations Center</x-slot>

    <!-- EXECUTIVE COMMAND HERO BANNER (Inscript Red & White Theme - Slim Compact Banner) -->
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
                        Live Operations Command
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs text-white/90 bg-black/20 border border-white/15 backdrop-blur-md">
                        <x-icon name="calendar-range" class="w-3.5 h-3.5 text-white/90" />
                        <span>Shift Date: <strong class="text-white font-sans font-bold">{{ \Carbon\Carbon::parse($todayDateStr)->format('l, F d, Y') }}</strong></span>
                    </span>
                </div>

                <h2 class="text-xl sm:text-2xl font-black tracking-tight text-white flex flex-wrap items-center gap-2 font-display">
                    <span>Admin Analytics</span>
                    <span class="text-white/80 font-normal">&bull; Live Command Matrix</span>
                </h2>
                
                <p class="text-xs sm:text-sm text-white/90 max-w-2xl leading-relaxed font-normal">
                    Real-time workforce monitoring, dual-shift synchronization (Day 09:00–17:00 & Night 20:00–05:00), overtime ledger, and attendance governance.
                </p>
            </div>

            <!-- Right Digital Clock & Quick Actions -->
            <div class="flex flex-col sm:flex-row lg:flex-col items-start lg:items-end gap-2.5">
                
                <!-- Live Digital Clock Widget -->
                <div class="px-4 py-2 rounded-xl bg-white/15 backdrop-blur-xl border border-white/25 shadow-md flex items-center gap-3">
                    <div class="w-9 h-9 rounded-lg bg-white/20 text-white flex items-center justify-center border border-white/30 text-base shadow-inner">
                        <x-icon name="clock" class="w-5 h-5 text-white" />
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

                <!-- Action Button Group -->
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('admin.attendance.create') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-[#E4262A] text-xs font-black shadow-md shadow-black/10 transition-all duration-200 hover:scale-105 active:scale-95 border border-white/80 cursor-pointer">
                        <x-icon name="plus" class="w-3.5 h-3.5 text-[#E4262A]" stroke-width="2.5" />
                        <span>Add Attendance</span>
                    </a>
                    <a href="{{ route('admin.extra-work.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all duration-200 hover:border-white/40">
                        <x-icon name="house" class="w-3.5 h-3.5 text-white" />
                        <span>Extra Work @if($pendingExtraWorksCount > 0)<span class="px-1.5 py-0.5 bg-white text-[#E4262A] rounded-full text-[10px] font-black">{{ $pendingExtraWorksCount }}</span>@endif</span>
                    </a>
                    <a href="{{ route('admin.reports.monthly') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all duration-200 hover:border-white/40">
                        <x-icon name="clipboard-list" class="w-3.5 h-3.5 text-white" />
                        <span>Monthly Summary</span>
                    </a>
                    <a href="{{ route('admin.reports.export', ['type' => 'attendance']) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all duration-200 hover:border-white/40" title="Export Current Attendance CSV">
                        <x-icon name="download" class="w-3.5 h-3.5 text-white" />
                        <span>Export CSV</span>
                    </a>
                </div>

            </div>

        </div>
    </div>

    <!-- PRIMARY 6-PILLAR KPI STATS (White Cards with Refined Brand Accents) -->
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
                <div class="text-3xl font-extrabold text-slate-900 tracking-tight tabular-nums">{{ $totalEmployees }}</div>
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
                <div class="w-10 h-10 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-600 flex items-center justify-center group-hover:scale-110 transition-transform">
                    <x-icon name="calendar-check" class="w-5 h-5" />
                </div>
            </div>
            <div class="mt-4">
                <div class="text-3xl font-extrabold text-emerald-700 tracking-tight tabular-nums">{{ $presentToday }}</div>
                <div class="mt-1 flex items-center justify-between text-[11px]">
                    <span class="text-emerald-600 font-medium">On-Time</span>
                    <span class="font-bold text-emerald-800 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200">Within grace</span>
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
                <div class="text-3xl font-extrabold text-amber-700 tracking-tight tabular-nums">{{ $lateToday }}</div>
                <div class="mt-1 flex items-center justify-between text-[11px]">
                    <span class="text-amber-600 font-medium">Past Grace</span>
                    <span class="font-bold text-amber-800 bg-amber-50 px-2 py-0.5 rounded-full border border-amber-200">Flagged</span>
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
                <div class="text-3xl font-extrabold text-rose-700 tracking-tight tabular-nums">{{ $absentToday }}</div>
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
                <div class="text-3xl font-extrabold text-amber-800 tracking-tight tabular-nums">{{ $dayShiftEmployees }}</div>
                <div class="mt-1 flex items-center justify-between text-[11px]">
                    <span class="text-amber-600 font-medium">Active Roster</span>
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
                <div class="text-3xl font-extrabold text-indigo-800 tracking-tight tabular-nums">{{ $nightShiftEmployees }}</div>
                <div class="mt-1 flex items-center justify-between text-[11px]">
                    <span class="text-indigo-600 font-medium">Overnight</span>
                    <span class="font-bold text-indigo-800 bg-indigo-50 px-2 py-0.5 rounded-full border border-indigo-200">20:00 - 05:00</span>
                </div>
            </div>
        </div>

    </div>

    <!-- SECONDARY OPERATIONAL PULSE BENTO STRIP -->
    <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-5 gap-4">
        
        <!-- Pulse 1: Currently Active -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/90 shadow-xs flex items-center gap-3.5 hover:border-slate-300 transition-colors">
            <div class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 relative border border-emerald-200">
                <x-icon name="activity" class="w-5 h-5 text-emerald-600" />
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 absolute top-1 right-1 animate-ping"></span>
            </div>
            <div class="min-w-0">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Currently Active</p>
                <p class="text-lg font-extrabold text-slate-900 tabular-nums mt-0.5">{{ $currentlyWorking }} <span class="text-xs font-semibold text-emerald-700">On Duty</span></p>
            </div>
        </div>

        <!-- Pulse 2: Work Hours Logged -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/90 shadow-xs flex items-center gap-3.5 hover:border-slate-300 transition-colors">
            <div class="w-11 h-11 rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center shrink-0 border border-sky-200">
                <x-icon name="clock" class="w-5 h-5 text-sky-600" />
            </div>
            <div class="min-w-0">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Total Hours Today</p>
                <p class="text-lg font-extrabold text-slate-900 tabular-nums mt-0.5">{{ number_format($totalWorkingHours, 1) }} <span class="text-xs font-medium text-slate-500">Hours</span></p>
            </div>
        </div>

        <!-- Pulse 3: Overtime Volume -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/90 shadow-xs flex items-center gap-3.5 hover:border-slate-300 transition-colors">
            <div class="w-11 h-11 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center shrink-0 border border-purple-200">
                <x-icon name="clock" class="w-5 h-5 text-purple-600" />
            </div>
            <div class="min-w-0">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Overtime Volume</p>
                <p class="text-lg font-extrabold text-purple-700 tabular-nums mt-0.5">{{ number_format($totalOvertimeHours, 1) }} <span class="text-xs font-medium text-purple-600">hrs OT</span></p>
            </div>
        </div>

        <!-- Pulse 4: Pending Leaves -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/90 shadow-xs flex items-center gap-3.5 hover:border-slate-300 transition-colors">
            <div class="w-11 h-11 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0 border border-amber-200">
                <x-icon name="calendar-days" class="w-5 h-5 text-amber-600" />
            </div>
            <div class="min-w-0">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Pending Leaves</p>
                <a href="{{ route('admin.leave.index') }}" class="text-lg font-extrabold text-slate-900 tabular-nums mt-0.5 hover:text-[#E4262A] block transition-colors">
                    {{ $pendingLeaves }} <span class="text-xs font-semibold text-amber-700">Pending &rarr;</span>
                </a>
            </div>
        </div>

        <!-- Pulse 5: Attendance Rate -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/90 shadow-xs flex items-center gap-3.5 hover:border-slate-300 transition-colors">
            <div class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 border border-emerald-200">
                <x-icon name="chart-no-axes-combined" class="w-5 h-5 text-emerald-600" />
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Attendance Rate</p>
                <div class="flex items-center justify-between mt-0.5">
                    <span class="text-lg font-extrabold text-emerald-700 tabular-nums">{{ $attendancePercentage }}%</span>
                    <span class="text-[10px] text-slate-500 font-bold">Today</span>
                </div>
                <div class="w-full bg-slate-100 rounded-full h-1.5 mt-1 overflow-hidden">
                    <div class="bg-gradient-to-r from-emerald-500 to-teal-500 h-1.5 rounded-full" style="width: {{ min(100, $attendancePercentage) }}%"></div>
                </div>
            </div>
        </div>

    </div>

    <!-- ANALYTICS STUDIO: 4 INTERACTIVE CHARTS (Crisp White Canvas Cards) -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        
        <!-- CHART 1: Attendance Trajectory (7 Days) -->
        <div class="bg-white p-6 rounded-3xl border border-slate-200/90 shadow-sm hover:border-slate-300 transition-all">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider flex items-center gap-2">
                        <span>Attendance Trajectory</span>
                        <span class="text-xs font-normal text-slate-500">&bull; Last 7 Days</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">Daily trend breakdown across Present, Late, and Absent workforce</p>
                </div>
                <div class="flex items-center gap-1.5 text-[11px] font-bold text-slate-700 bg-slate-100 px-3 py-1 rounded-full border border-slate-200">
                    <span>Daily Volume</span>
                </div>
            </div>
            <div class="h-64 relative">
                <canvas id="attendanceTrendChart"></canvas>
            </div>
        </div>

        <!-- CHART 2: Day vs Night Shift Distribution -->
        <div class="bg-white p-6 rounded-3xl border border-slate-200/90 shadow-sm hover:border-slate-300 transition-all">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider flex items-center gap-2">
                        <span>Day vs Night Shift Volume</span>
                        <span class="text-xs font-normal text-slate-500">&bull; Rotations</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">Completed attendance records across Daytime and Overnight shifts</p>
                </div>
                <div class="flex items-center gap-1.5 text-[11px] font-bold text-indigo-700 bg-indigo-50 px-3 py-1 rounded-full border border-indigo-200">
                    <span>7-Day Total</span>
                </div>
            </div>
            <div class="h-64 flex items-center justify-center relative">
                <canvas id="dayNightChart"></canvas>
            </div>
        </div>

        <!-- CHART 3: Today's Status Ratio (Doughnut) -->
        <div class="bg-white p-6 rounded-3xl border border-slate-200/90 shadow-sm hover:border-slate-300 transition-all">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider flex items-center gap-2">
                        <span>Today's Status Ratio</span>
                        <span class="text-xs font-normal text-slate-500">&bull; Live</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">Proportional breakdown of present, late, absent, and on-leave</p>
                </div>
                <div class="flex items-center gap-1.5 text-[11px] font-bold text-emerald-700 bg-emerald-50 px-3 py-1 rounded-full border border-emerald-200">
                    <span>Live Today</span>
                </div>
            </div>
            <div class="h-64 flex items-center justify-center relative">
                <canvas id="statusPieChart"></canvas>
            </div>
        </div>

        <!-- CHART 4: Overtime Accrual Trajectory -->
        <div class="bg-white p-6 rounded-3xl border border-slate-200/90 shadow-sm hover:border-slate-300 transition-all">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider flex items-center gap-2">
                        <span>Overtime Accrual</span>
                        <span class="text-xs font-normal text-slate-500">&bull; Hours</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">Approved overtime hours logged past scheduled shift end</p>
                </div>
                <div class="flex items-center gap-1.5 text-[11px] font-bold text-purple-700 bg-purple-50 px-3 py-1 rounded-full border border-purple-200">
                    <span>Approved OT</span>
                </div>
            </div>
            <div class="h-64 relative">
                <canvas id="overtimeChart"></canvas>
            </div>
        </div>

    </div>

    <!-- REMOTE & EXTRA WORK SECTION (DUAL LEDGER) -->
    <div class="bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-7 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-slate-100 mb-5 gap-3">
            <div>
                <div class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#E4262A]"></span>
                    <h3 class="text-base font-black text-slate-900 tracking-tight font-display">Remote & Extra Work Ledger &bull; Dual Work Tracking</h3>
                    @if($pendingExtraWorksCount > 0)
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-black bg-amber-100 text-amber-800 border border-amber-200 animate-pulse">
                            {{ $pendingExtraWorksCount }} Pending Approval
                        </span>
                    @endif
                </div>
                <p class="text-xs text-slate-500 mt-1 max-w-2xl">
                    Tracks work performed outside standard scheduled office presence (e.g. employee works at office 8am–5pm and from home 8pm–10pm). Extra hours remain strictly isolated from normal office attendance until approved.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.extra-work.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#E4262A] hover:bg-[#C91F23] text-white text-xs font-bold shadow-sm shadow-red-500/20 transition-all cursor-pointer">
                    <x-icon name="house" class="w-3.5 h-3.5" />
                    <span>Manage Extra Work ({{ $pendingExtraWorksCount }})</span>
                </a>
            </div>
        </div>

        @if($todayExtraWorks->isNotEmpty())
            <!-- Employee Work Breakdown Cards -->
            <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
                @foreach($todayExtraWorks->groupBy('employee_id') as $empId => $works)
                    @php
                        $emp = $works->first()->employee;
                        $officeAtt = \App\Models\Attendance::where('employee_id', $empId)
                            ->whereDate('attendance_date', $todayDateStr)
                            ->first();
                        $officeHours = (float) ($officeAtt?->working_hours ?? 0);
                        $totalExtraHours = (float) $works->sum('duration_hours');
                        $approvedExtraHours = (float) $works->where('status', 'approved')->sum('duration_hours');
                        $hasPending = $works->contains('status', 'pending');
                    @endphp
                    <div class="bg-slate-50/70 rounded-2xl border border-slate-200 p-5 flex flex-col justify-between">
                        <!-- Employee Header -->
                        <div class="flex items-center justify-between pb-3 border-b border-slate-200">
                            <div class="flex items-center gap-3">
                                <img src="{{ $emp->avatar_url }}" alt="{{ $emp->full_name }}" class="w-10 h-10 rounded-xl object-cover ring-1 ring-slate-200">
                                <div>
                                    <h4 class="font-bold text-slate-900 text-sm">{{ $emp->full_name }}</h4>
                                    <p class="text-[11px] text-slate-500 tabular-nums font-medium">{{ $emp->employee_id }} &bull; {{ $emp->job_position }}</p>
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $hasPending ? 'bg-amber-100 text-amber-800 border border-amber-200' : 'bg-emerald-100 text-emerald-800' }}">
                                {{ $hasPending ? 'Action Required' : 'Reviewed' }}
                            </span>
                        </div>

                        <!-- Side by Side Breakdown Table -->
                        <div class="mt-3 overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="text-slate-400 font-bold uppercase text-[10px] border-b border-slate-200">
                                    <tr>
                                        <th class="py-2">Work Type</th>
                                        <th class="py-2">Time</th>
                                        <th class="py-2 text-right">Hours</th>
                                        <th class="py-2 text-center">Status</th>
                                        <th class="py-2 text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <!-- Office Row -->
                                    <tr class="text-slate-700">
                                        <td class="py-2.5 font-sans font-bold flex items-center gap-1.5">
                                            <x-icon name="briefcase-business" class="w-4 h-4 text-slate-500" /> Office
                                        </td>
                                        <td class="py-2.5 tabular-nums">
                                            {{ $officeAtt && $officeAtt->check_in ? \Carbon\Carbon::parse($officeAtt->check_in)->format('g:i A') : '8:00 AM' }} &ndash; {{ $officeAtt && $officeAtt->check_out ? \Carbon\Carbon::parse($officeAtt->check_out)->format('g:i A') : ($officeAtt && $officeAtt->check_in ? 'In Progress' : '5:00 PM') }}
                                        </td>
                                        <td class="py-2.5 text-right font-bold text-slate-900 tabular-nums">
                                            {{ number_format($officeHours, 1) }}h
                                        </td>
                                        <td class="py-2.5 text-center font-sans">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                                {{ $officeAtt ? ucfirst($officeAtt->status) : 'Present' }}
                                            </span>
                                        </td>
                                        <td class="py-2.5 text-right font-sans text-slate-400 text-[11px]">
                                            Office Log
                                        </td>
                                    </tr>

                                    <!-- Extra Work Rows -->
                                    @foreach($works as $ew)
                                        @php
                                            $tb = $ew->type_badge;
                                            $sb = $ew->status_badge;
                                        @endphp
                                        <tr class="text-slate-700 bg-white/70">
                                            <td class="py-2.5 font-sans font-bold flex items-center gap-1.5">
                                                <x-icon :name="$ew->work_type === 'remote_work' ? 'house' : ($ew->work_type === 'night_work' ? 'moon' : 'clock')" class="w-4 h-4 {{ $tb['text'] }}" /> {{ $tb['label'] }}
                                            </td>
                                            <td class="py-2.5 tabular-nums">
                                                {{ \Carbon\Carbon::parse($ew->start_time)->format('g:i A') }} &ndash; {{ \Carbon\Carbon::parse($ew->end_time)->format('g:i A') }}
                                            </td>
                                            <td class="py-2.5 text-right font-bold tabular-nums {{ $ew->status === 'approved' ? 'text-emerald-700' : 'text-amber-700' }}">
                                                {{ number_format($ew->duration_hours, 1) }}h
                                            </td>
                                            <td class="py-2.5 text-center font-sans">
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $sb['bg'] }} {{ $sb['text'] }} border {{ $sb['border'] }}">
                                                    {{ $sb['label'] }}
                                                </span>
                                            </td>
                                            <td class="py-2.5 text-right font-sans">
                                                @if($ew->status === 'pending')
                                                    <div class="flex items-center justify-end gap-1">
                                                        <form action="{{ route('admin.extra-work.updateStatus', $ew) }}" method="POST">
                                                             @csrf
                                                            @method('PATCH')
                                                            <input type="hidden" name="status" value="approved">
                                                            <button type="submit" class="px-2 py-0.5 rounded bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-bold cursor-pointer">
                                                                Approve
                                                            </button>
                                                        </form>
                                                        <form action="{{ route('admin.extra-work.updateStatus', $ew) }}" method="POST">
                                                            @csrf
                                                            @method('PATCH')
                                                            <input type="hidden" name="status" value="rejected">
                                                            <button type="submit" class="px-2 py-0.5 rounded bg-rose-100 hover:bg-rose-200 text-rose-800 text-[10px] font-bold cursor-pointer">
                                                                Reject
                                                            </button>
                                                        </form>
                                                    </div>
                                                @else
                                                    <span class="text-[11px] text-slate-400 font-sans italic">Actioned</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach

                                    <!-- Total Row -->
                                    <tr class="border-t-2 border-slate-300 font-bold bg-slate-100/80">
                                        <td class="py-2.5 font-sans font-black text-slate-900 uppercase text-[11px]">
                                            Total
                                        </td>
                                        <td class="py-2.5 font-sans text-[11px] text-slate-500">
                                            Combined Workforce
                                        </td>
                                        <td class="py-2.5 text-right font-bold text-slate-900 text-sm tabular-nums">
                                            {{ number_format($officeHours + $totalExtraHours, 1) }}h
                                        </td>
                                        <td colspan="2" class="py-2.5 text-right font-sans text-[10px] text-slate-500">
                                            <span>{{ number_format($officeHours, 1) }}h Office + {{ number_format($totalExtraHours, 1) }}h Extra</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Rule Notice -->
                        <div class="mt-3 pt-2 border-t border-slate-200/80 flex items-center justify-between text-[10px] text-slate-400">
                            <span class="flex items-center gap-1.5"><x-icon name="shield-check" class="w-3.5 h-3.5 text-slate-400" /> Extra hours are isolated from normal office attendance</span>
                            <span class="font-bold text-slate-600">{{ $approvedExtraHours > 0 ? number_format($approvedExtraHours, 1) . 'h Approved' : 'Awaiting Approval' }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <!-- Explanatory Empty State with Sample Rule Matrix -->
            <div class="p-6 rounded-2xl bg-slate-50 border border-slate-200 text-center">
                <div class="max-w-md mx-auto space-y-2">
                    <div class="w-10 h-10 rounded-xl bg-red-50 text-[#E4262A] flex items-center justify-center mx-auto text-lg">
                        <x-icon name="house" class="w-5 h-5 text-[#E4262A]" />
                    </div>
                    <h4 class="text-sm font-bold text-slate-800">No Extra Work Logged For This Date</h4>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        When employees work after office hours from home (e.g. 8:00 PM &ndash; 10:00 PM), their records appear here separated from physical office attendance until approved.
                    </p>
                    <div class="pt-2">
                        <a href="{{ route('admin.extra-work.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#E4262A] hover:underline">
                            <span>Open Remote & Extra Work Management</span>
                            <span>&rarr;</span>
                        </a>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- INTEGRATED TASK TRACKER & PROJECT OPERATIONS OVERVIEW -->
    <div class="bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-7 shadow-sm relative overflow-hidden group">
        <div class="absolute top-0 inset-x-0 h-1.5 bg-gradient-to-r from-blue-600 via-purple-600 to-[#E4262A]"></div>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-slate-100 mb-5 gap-3">
            <div>
                <div class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span>
                    <h3 class="text-base font-black text-slate-900 tracking-tight font-display">Task Tracker & Project Operations</h3>
                    @if(($taskMetrics['overdue_tasks'] ?? 0) > 0)
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-black bg-red-100 text-red-800 border border-red-200 animate-pulse">
                            {{ $taskMetrics['overdue_tasks'] }} Overdue Tasks
                        </span>
                    @endif
                    @if(($taskMetrics['in_review_tasks'] ?? 0) > 0)
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-black bg-amber-100 text-amber-800 border border-amber-200">
                            {{ $taskMetrics['in_review_tasks'] }} Awaiting Review
                        </span>
                    @endif
                </div>
                <p class="text-xs text-slate-500 mt-1 max-w-2xl">
                    High-level project execution metrics, task delivery health, and cross-project team capacity.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('tasktracker.dashboard') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#E4262A] hover:bg-[#c71d21] text-white text-xs font-bold shadow-xs transition-all cursor-pointer">
                    <x-icon name="kanban" class="w-3.5 h-3.5 text-white" />
                    <span>Task Dashboard</span>
                </a>
                <a href="{{ route('tasktracker.projects.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all cursor-pointer">
                    <x-icon name="folder-kanban" class="w-3.5 h-3.5 text-slate-600" />
                    <span>Projects</span>
                </a>
                <a href="{{ route('tasktracker.workload') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all cursor-pointer">
                    <x-icon name="user-check" class="w-3.5 h-3.5 text-slate-600" />
                    <span>Workload</span>
                </a>
            </div>
        </div>

        <!-- 6 Metrics Grid -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            <a href="{{ route('tasktracker.projects.index') }}" class="p-3.5 bg-slate-50 hover:bg-slate-100/80 rounded-2xl border border-slate-100 transition-colors block">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 block mb-1">Active Projects</span>
                <span class="text-xl font-black font-mono text-slate-900">{{ $taskMetrics['active_projects'] ?? 0 }}</span>
                <span class="text-[10px] text-slate-400 block mt-0.5 font-mono">of {{ $taskMetrics['total_projects'] ?? 0 }} total</span>
            </a>

            <a href="{{ route('tasktracker.tasks.index') }}" class="p-3.5 bg-slate-50 hover:bg-slate-100/80 rounded-2xl border border-slate-100 transition-colors block">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 block mb-1">Total Tasks</span>
                <span class="text-xl font-black font-mono text-slate-900">{{ $taskMetrics['total_tasks'] ?? 0 }}</span>
                <span class="text-[10px] text-slate-400 block mt-0.5 font-mono">organization-wide</span>
            </a>

            <a href="{{ route('tasktracker.tasks.index', ['filter' => 'in_progress']) }}" class="p-3.5 bg-blue-50/50 hover:bg-blue-50 rounded-2xl border border-blue-100 transition-colors block">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-blue-600 block mb-1">In Progress</span>
                <span class="text-xl font-black font-mono text-blue-700">{{ $taskMetrics['in_progress_tasks'] ?? 0 }}</span>
                <span class="text-[10px] text-blue-500 block mt-0.5 font-mono">active execution</span>
            </a>

            <a href="{{ route('tasktracker.tasks.index', ['filter' => 'overdue']) }}" class="p-3.5 {{ ($taskMetrics['overdue_tasks'] ?? 0) > 0 ? 'bg-red-50 hover:bg-red-100/80 border-red-200' : 'bg-slate-50 hover:bg-slate-100/80 border-slate-100' }} rounded-2xl border transition-colors block">
                <span class="text-[10px] font-extrabold uppercase tracking-wider {{ ($taskMetrics['overdue_tasks'] ?? 0) > 0 ? 'text-red-600' : 'text-slate-400' }} block mb-1">Overdue</span>
                <span class="text-xl font-black font-mono {{ ($taskMetrics['overdue_tasks'] ?? 0) > 0 ? 'text-red-700 animate-pulse' : 'text-slate-900' }}">{{ $taskMetrics['overdue_tasks'] ?? 0 }}</span>
                <span class="text-[10px] text-red-500 block mt-0.5 font-mono">past deadline</span>
            </a>

            <a href="{{ route('tasktracker.tasks.index', ['filter' => 'in_review']) }}" class="p-3.5 bg-amber-50/50 hover:bg-amber-50 rounded-2xl border border-amber-100 transition-colors block">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-amber-700 block mb-1">Waiting Review</span>
                <span class="text-xl font-black font-mono text-amber-700">{{ $taskMetrics['in_review_tasks'] ?? 0 }}</span>
                <span class="text-[10px] text-amber-600 block mt-0.5 font-mono">requires decision</span>
            </a>

            <div class="p-3.5 bg-slate-900 text-white rounded-2xl shadow-xs flex flex-col justify-between">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-300 block mb-1">Completion Rate</span>
                <div class="flex items-baseline justify-between">
                    <span class="text-2xl font-black font-mono text-emerald-400">{{ $taskMetrics['completion_rate'] ?? 0 }}%</span>
                    <span class="text-[10px] text-emerald-400 font-mono font-bold">{{ $taskMetrics['completed_tasks'] ?? 0 }} done</span>
                </div>
            </div>
        </div>

        <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-400">
            <span class="flex items-center gap-1.5">
                <x-icon name="shield-check" class="w-3.5 h-3.5 text-slate-400" />
                <span>Task effort estimates and time logs are kept strictly separated from attendance & payroll hours.</span>
            </span>
            <a href="{{ route('tasktracker.reports') }}" class="text-[#E4262A] font-bold hover:underline">
                View Task Reports &rarr;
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
                        Examine employee late arrival explanations, request follow-ups, and record official manager determinations.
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

    <!-- LIVE ATTENDANCE MONITOR TABLE (Pure White Paper Container with Red Accents) -->
    <div class="bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden">
        
        <!-- Table Header & Interactive Control Toolbar -->
        <div class="p-6 border-b border-slate-200 bg-white flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse shadow-sm shadow-emerald-500/50"></span>
                    <h3 class="text-base font-black text-slate-900 tracking-tight font-display">Today's Live Attendance Records</h3>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">
                    Real-time check-in, check-out, duration, and shift execution for <span class="font-bold text-slate-800">{{ \Carbon\Carbon::parse($todayDateStr)->format('F d, Y') }} ({{ \Carbon\Carbon::parse($todayDateStr)->format('l') }})</span>
                    @if($isWeekend ?? \Carbon\Carbon::parse($todayDateStr)->isWeekend())
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black bg-slate-100 text-slate-700 border border-slate-200 ml-1.5 shadow-2xs">
                            <x-icon name="calendar" class="w-3 h-3 text-slate-500" /> Non-Working Weekend
                        </span>
                    @endif
                </p>
            </div>

            <!-- Filters & Actions Toolbar -->
            <div class="flex flex-wrap items-center gap-2">
                <form action="{{ route('admin.dashboard') }}" method="GET" class="flex flex-wrap items-center gap-2">
                    
                    <!-- Date Picker -->
                    <div class="relative">
                        <input type="date" name="date" value="{{ $todayDateStr }}" onchange="this.form.submit()" title="Filter by date" class="px-3.5 py-2 bg-slate-50 hover:bg-white border border-slate-200 rounded-xl text-xs font-bold text-slate-700 shadow-2xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                    </div>

                    <!-- Status Dropdown -->
                    <select name="status" onchange="this.form.submit()" class="px-3.5 py-2 bg-slate-50 hover:bg-white border border-slate-200 rounded-xl text-xs font-bold text-slate-700 shadow-2xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                        <option value="">All Statuses</option>
                        <option value="present" {{ request('status') === 'present' ? 'selected' : '' }}>Present</option>
                        <option value="late" {{ request('status') === 'late' ? 'selected' : '' }}>Late</option>
                        <option value="absent" {{ request('status') === 'absent' ? 'selected' : '' }}>Absent</option>
                        <option value="half_day" {{ request('status') === 'half_day' ? 'selected' : '' }}>Half Day</option>
                        <option value="leave" {{ request('status') === 'leave' ? 'selected' : '' }}>Leave</option>
                        <option value="off_day" {{ request('status') === 'off_day' ? 'selected' : '' }}>Weekend Off</option>
                    </select>

                    <!-- Shift Dropdown -->
                    <select name="shift_id" onchange="this.form.submit()" class="px-3.5 py-2 bg-slate-50 hover:bg-white border border-slate-200 rounded-xl text-xs font-bold text-slate-700 shadow-2xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                        <option value="">All Shifts</option>
                        @foreach($shifts as $s)
                            <option value="{{ $s->id }}" {{ request('shift_id') == $s->id ? 'selected' : '' }}>
                                {{ $s->name }} ({{ ucfirst($s->type) }})
                            </option>
                        @endforeach
                    </select>

                    @if(request('status') || request('shift_id') || (request('date') && request('date') !== \Carbon\Carbon::today()->toDateString()))
                        <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-1.5 px-3 py-2 text-slate-600 hover:text-slate-900 text-xs font-bold bg-slate-100 hover:bg-slate-200 rounded-xl border border-slate-200 transition-colors shadow-2xs">
                            <x-icon name="rotate-ccw" class="w-3.5 h-3.5 text-slate-500" />
                            <span>Reset</span>
                        </a>
                    @endif
                </form>

                <!-- Quick Clock & Add Attendance Buttons -->
                <button type="button" onclick="document.getElementById('quickClockModal').classList.remove('hidden')" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 hover:text-slate-900 rounded-xl text-xs font-bold border border-slate-200 shadow-2xs transition-all cursor-pointer" title="Admin Quick Clock">
                    <x-icon name="clock" class="w-3.5 h-3.5 text-slate-600" />
                    <span>Quick Clock</span>
                </button>
                <a href="{{ route('admin.attendance.create') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-[#E4262A] hover:bg-[#C91F23] text-white rounded-xl text-xs font-bold shadow-md shadow-red-500/20 transition-all cursor-pointer" title="Manual Attendance Entry">
                    <x-icon name="plus" class="w-3.5 h-3.5 text-white" stroke-width="2.5" />
                    <span>Add Attendance</span>
                </a>
            </div>
        </div>

        <!-- Table View -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 font-extrabold uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="px-6 py-4 text-left align-middle">Employee & Role</th>
                        <th class="px-6 py-4 text-left align-middle">In Time</th>
                        <th class="px-6 py-4 text-left align-middle">Out Time</th>
                        <th class="px-4 py-4 text-center align-middle">Day</th>
                        <th class="px-4 py-4 text-center align-middle">Night</th>
                        <th class="px-6 py-4 text-center align-middle">Duration</th>
                        <th class="px-6 py-4 text-center align-middle">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentAttendance as $att)
                        @php $badge = $att->status_badge; @endphp
                        <tr class="hover:bg-red-50/20 transition-colors group">
                            
                            <!-- Employee Column -->
                            <td class="px-6 py-4 align-middle">
                                @if($att->employee)
                                <div class="flex items-center gap-3">
                                    <div class="relative shrink-0">
                                        <img src="{{ $att->employee->avatar_url }}" alt="{{ $att->employee->full_name }}" class="w-10 h-10 rounded-2xl object-cover ring-2 ring-slate-100 shadow-2xs group-hover:ring-red-200 transition-all">
                                        <span class="w-2.5 h-2.5 rounded-full absolute -bottom-0.5 -right-0.5 {{ $att->check_in && !$att->check_out ? 'bg-emerald-500 ring-2 ring-white animate-pulse' : ($att->check_out ? 'bg-indigo-500 ring-2 ring-white' : 'bg-slate-400 ring-2 ring-white') }}"></span>
                                    </div>
                                    <div>
                                        <a href="{{ route('admin.employees.show', $att->employee) }}" class="font-black text-slate-900 hover:text-[#E4262A] block text-xs tracking-tight transition-colors">
                                            {{ $att->employee->full_name }}
                                        </a>
                                        <div class="flex items-center gap-1.5 mt-0.5">
                                            <span class="text-[10px] text-slate-500 font-semibold tabular-nums">{{ $att->employee->employee_id }}</span>
                                            <span class="text-slate-300">&bull;</span>
                                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 border border-slate-200">
                                                {{ $att->employee->job_position }}
                                            </span>
                                        </div>

                                        @if($att->extraWorks->isNotEmpty())
                                            <div class="mt-1 flex items-center gap-1.5 flex-wrap">
                                                @foreach($att->extraWorks as $ew)
                                                    @php $ewBadge = $ew->type_badge; @endphp
                                                    <a href="{{ route('admin.extra-work.index', ['employee_id' => $att->employee_id]) }}" class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold {{ $ew->status === 'approved' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : ($ew->status === 'rejected' ? 'bg-rose-50 text-rose-800 border border-rose-200' : 'bg-amber-50 text-amber-800 border border-amber-200') }}" title="{{ $ewBadge['label'] }}: {{ \Carbon\Carbon::parse($ew->start_time)->format('h:i A') }} - {{ \Carbon\Carbon::parse($ew->end_time)->format('h:i A') }} ({{ $ew->formatted_duration }})">
                                                        <x-icon :name="$ew->work_type === 'remote_work' ? 'house' : ($ew->work_type === 'night_work' ? 'moon' : 'clock')" class="w-3 h-3" />
                                                        <span>{{ $ewBadge['label'] }} +{{ $ew->formatted_duration }}</span>
                                                        <span class="text-[9px] uppercase font-semibold">({{ $ew->status }})</span>
                                                    </a>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </div>
                                @else
                                <span class="text-xs text-slate-400 italic">Unknown Employee</span>
                                @endif
                            </td>

                            <!-- In Time -->
                            <td class="px-6 py-4 align-middle tabular-nums">
                                @if($att->check_in)
                                    <div class="font-bold text-slate-900 text-xs">{{ $att->formatted_check_in }}</div>
                                    @if($att->late_minutes > 0)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200 mt-0.5">
                                            <x-icon name="clock-alert" class="w-3 h-3 text-amber-600" />
                                            <span>+{{ $att->late_minutes }}m late</span>
                                        </span>
                                    @else
                                        <span class="text-[10px] text-emerald-600 font-semibold block mt-0.5">On time</span>
                                    @endif
                                @else
                                    <span class="text-slate-400 italic text-xs">No check-in</span>
                                @endif
                            </td>

                            <!-- Out Time -->
                            <td class="px-6 py-4 align-middle tabular-nums">
                                @if($att->check_out)
                                    <div class="font-bold text-slate-900 text-xs">{{ $att->formatted_check_out }}</div>
                                    @if($att->early_departure_minutes > 0)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200 mt-0.5">
                                            <x-icon name="clock-alert" class="w-3 h-3 text-rose-600" />
                                            <span>-{{ $att->early_departure_minutes }}m early</span>
                                        </span>
                                    @endif
                                @else
                                    @if($att->check_in)
                                        <span class="inline-flex items-center gap-1.5 text-emerald-700 font-bold text-[11px] bg-emerald-50 px-2.5 py-1 rounded-full border border-emerald-200 shadow-2xs">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                                            In progress
                                        </span>
                                    @else
                                        <span class="text-slate-400 font-sans">&mdash;</span>
                                    @endif
                                @endif
                            </td>

                            <!-- Day Checkbox Column -->
                            <td class="px-4 py-4 text-center align-middle">
                                <form action="{{ route('admin.attendance.toggleDayShift', $att) }}" method="POST" class="inline" onsubmit="return confirm('{{ $att->is_day_shift ? 'Remove Day Shift for ' . addslashes($att->employee?->full_name ?? 'this employee') . '?' : 'Assign Day Shift to ' . addslashes($att->employee?->full_name ?? 'this employee') . '?' }}');">
                                    @csrf
                                    @if($att->is_day_shift && $att->check_out)
                                        <button type="submit" 
                                                class="group relative inline-flex items-center justify-center w-7 h-7 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-black text-xs shadow-sm transition-all duration-200 hover:scale-110 cursor-pointer" 
                                                title="Day Shift (Completed) - Click to toggle">
                                            <x-icon name="check" class="w-3.5 h-3.5 text-white" stroke-width="2.5" />
                                        </button>
                                    @elseif($att->is_day_shift && $att->check_in)
                                        <button type="submit" 
                                                class="group relative inline-flex items-center justify-center w-7 h-7 rounded-xl border-2 border-amber-500 bg-amber-50 hover:bg-amber-100 text-amber-700 font-black text-[11px] shadow-2xs hover:shadow-xs transition-all duration-200 hover:scale-110 cursor-pointer" 
                                                title="Day Shift (In Progress) - Click to toggle">
                                            <span class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse"></span>
                                        </button>
                                    @elseif($att->is_day_shift)
                                        <button type="submit" 
                                                class="group relative inline-flex items-center justify-center w-7 h-7 rounded-xl bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-700 font-black text-xs shadow-2xs hover:shadow-xs transition-all duration-200 hover:scale-110 cursor-pointer" 
                                                title="Day Shift (Assigned) - Click to toggle">
                                            <x-icon name="sun" class="w-3.5 h-3.5 text-amber-600" />
                                        </button>
                                    @else
                                        <button type="submit" 
                                                class="group relative inline-flex items-center justify-center w-7 h-7 rounded-xl border border-slate-200 bg-slate-50 hover:bg-amber-50 hover:border-amber-300 text-slate-400 hover:text-amber-600 transition-all duration-200 shadow-2xs hover:shadow-2xs hover:scale-110 cursor-pointer" 
                                                title="Click to assign {{ $att->employee?->full_name ?? 'Employee' }} to Day Shift">
                                            <span class="group-hover:hidden text-xs text-slate-400">☐</span>
                                            <span class="hidden group-hover:inline-flex items-center justify-center text-xs transition-transform duration-200">
                                                <x-icon name="sun" class="w-3.5 h-3.5 text-amber-600" />
                                            </span>
                                        </button>
                                    @endif
                                </form>
                            </td>

                            <!-- Night Checkbox Column -->
                            <td class="px-4 py-4 text-center align-middle">
                                <form action="{{ route('admin.attendance.toggleNightShift', $att) }}" method="POST" class="inline" onsubmit="return confirm('{{ $att->is_night_shift ? 'Remove Night Shift for ' . addslashes($att->employee?->full_name ?? 'this employee') . '?' : 'Assign Night Shift to ' . addslashes($att->employee?->full_name ?? 'this employee') . '?' }}');">
                                    @csrf
                                    @if($att->is_night_shift && $att->check_out)
                                        <button type="submit" 
                                                class="group relative inline-flex items-center justify-center w-7 h-7 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-black text-xs shadow-sm transition-all duration-200 hover:scale-110 cursor-pointer" 
                                                title="Night Shift (Completed) - Click to toggle">
                                            <x-icon name="check" class="w-3.5 h-3.5 text-white" stroke-width="2.5" />
                                        </button>
                                    @elseif($att->is_night_shift && $att->check_in)
                                        <button type="submit" 
                                                class="group relative inline-flex items-center justify-center w-7 h-7 rounded-xl border-2 border-indigo-500 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-black text-[11px] shadow-2xs hover:shadow-xs transition-all duration-200 hover:scale-110 cursor-pointer" 
                                                title="Night Shift (In Progress) - Click to toggle">
                                            <span class="w-2.5 h-2.5 rounded-full bg-indigo-600 animate-pulse"></span>
                                        </button>
                                    @elseif($att->is_night_shift)
                                        <button type="submit" 
                                                class="group relative inline-flex items-center justify-center w-7 h-7 rounded-xl bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 text-indigo-700 font-black text-xs shadow-2xs hover:shadow-xs transition-all duration-200 hover:scale-110 cursor-pointer" 
                                                title="Night Shift (Assigned) - Click to toggle">
                                            <x-icon name="moon" class="w-3.5 h-3.5 text-indigo-600" />
                                        </button>
                                    @else
                                        <button type="submit" 
                                                class="group relative inline-flex items-center justify-center w-7 h-7 rounded-xl border border-slate-200 bg-slate-50 hover:bg-indigo-50 hover:border-indigo-300 text-slate-400 hover:text-indigo-600 transition-all duration-200 shadow-2xs hover:shadow-2xs hover:scale-110 cursor-pointer" 
                                                title="Click to assign {{ $att->employee?->full_name ?? 'Employee' }} to Night Shift">
                                            <span class="group-hover:hidden text-xs text-slate-400">☐</span>
                                            <span class="hidden group-hover:inline-flex items-center justify-center text-xs transition-transform duration-200">
                                                <x-icon name="moon" class="w-3.5 h-3.5 text-indigo-600" />
                                            </span>
                                        </button>
                                    @endif
                                </form>
                            </td>

                            <!-- Duration & Overtime -->
                            <td class="px-6 py-4 text-center align-middle tabular-nums">
                                <div class="font-bold text-slate-900 text-xs">{{ $att->check_in ? $att->formatted_duration : '—' }}</div>
                                @if($att->overtime_hours > 0)
                                     <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold text-purple-700 bg-purple-50 border border-purple-200 mt-0.5">
                                         +{{ $att->overtime_hours }}h OT
                                     </span>
                                @endif
                                @if($att->extraWorks->isNotEmpty())
                                    @php
                                        $approvedExtra = $att->extraWorks->where('status', 'approved')->sum('duration_hours');
                                        $pendingExtra = $att->extraWorks->where('status', 'pending')->sum('duration_hours');
                                    @endphp
                                    <div class="mt-1 pt-1 border-t border-slate-100 text-[10px] tabular-nums">
                                        @if($approvedExtra > 0)
                                            <span class="block text-emerald-700 font-semibold">+{{ number_format($approvedExtra, 1) }}h Appr Extra</span>
                                        @endif
                                        @if($pendingExtra > 0)
                                            <span class="block text-amber-700 font-semibold">+{{ number_format($pendingExtra, 1) }}h Pending Extra</span>
                                        @endif
                                    </div>
                                @endif
                            </td>

                            <!-- Status Badge -->
                            <td class="px-6 py-4 text-center align-middle">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black border shadow-2xs {{ $badge['color'] }}">
                                    <x-icon :name="$badge['lucide_icon'] ?? 'calendar'" class="w-3.5 h-3.5" />
                                    <span>{{ $badge['label'] }}</span>
                                </span>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-slate-500 text-xs">
                                <div class="max-w-xs mx-auto space-y-2">
                                    <div class="w-12 h-12 rounded-2xl bg-slate-50 border border-slate-200 text-slate-400 flex items-center justify-center mx-auto">
                                        <x-icon name="clipboard-list" class="w-6 h-6 text-slate-400" />
                                    </div>
                                    <p class="font-bold text-slate-700">No attendance entries found</p>
                                    <p class="text-slate-400 text-[11px]">No attendance records match the selected date or filter criteria.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($recentAttendance->hasPages())
            <div class="p-4 border-t border-slate-200 bg-slate-50">
                {{ $recentAttendance->links() }}
            </div>
        @endif
    </div>

    <!-- TASK TRACKER & PROJECT OPERATIONS OVERVIEW WIDGET -->
    <div class="mt-8 bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="p-6 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-gradient-to-r from-slate-50 via-white to-slate-50">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-red-50 text-[#E4262A] flex items-center justify-center border border-red-100 shadow-xs">
                    <x-icon name="check-square" class="w-5 h-5 text-[#E4262A]" />
                </div>
                <div>
                    <h3 class="text-base font-black text-slate-800 tracking-tight flex items-center gap-2">
                        <span>Task Tracker Overview</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-emerald-50 text-emerald-700 border border-emerald-200">Integrated</span>
                    </h3>
                    <p class="text-xs text-slate-500">Live operational progress, workload tracking, and delivery metrics across projects.</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('tasktracker.workload') }}" class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold border border-slate-200 transition-colors">
                    Team Workload
                </a>
                <a href="{{ route('tasktracker.dashboard') }}" class="inline-flex items-center gap-1.5 px-4 py-2 bg-[#E4262A] hover:bg-[#C91F23] text-white rounded-xl text-xs font-bold shadow-md shadow-red-500/15 transition-all">
                    <span>Task Hub</span>
                    <x-icon name="arrow-right" class="w-3.5 h-3.5 text-white" />
                </a>
            </div>
        </div>

        <div class="p-6">
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5">
                <a href="{{ route('tasktracker.projects.index') }}" class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 hover:border-slate-300 hover:bg-slate-100/60 transition-all group">
                    <div class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Active Projects</div>
                    <div class="text-xl font-black text-slate-900 mt-1">{{ $taskMetrics['active_projects'] ?? 0 }}</div>
                    <div class="text-[10px] text-slate-400 mt-1 flex items-center gap-1">
                        <span>View all</span>
                        <x-icon name="chevron-right" class="w-3 h-3 text-slate-400 group-hover:translate-x-0.5 transition-transform" />
                    </div>
                </a>

                <a href="{{ route('tasktracker.tasks.index', ['status' => 'in_progress']) }}" class="p-3.5 rounded-xl bg-blue-50/60 border border-blue-200/80 hover:bg-blue-100/50 transition-all group">
                    <div class="text-[11px] font-bold text-blue-700 uppercase tracking-wider">In Progress</div>
                    <div class="text-xl font-black text-blue-900 mt-1">{{ $taskMetrics['in_progress_tasks'] ?? 0 }}</div>
                    <div class="text-[10px] text-blue-500 mt-1">Tasks executing</div>
                </a>

                <a href="{{ route('tasktracker.tasks.index', ['due' => 'today']) }}" class="p-3.5 rounded-xl bg-amber-50/60 border border-amber-200/80 hover:bg-amber-100/50 transition-all group">
                    <div class="text-[11px] font-bold text-amber-700 uppercase tracking-wider">Due Today</div>
                    <div class="text-xl font-black text-amber-900 mt-1">{{ $taskMetrics['due_today_tasks'] ?? 0 }}</div>
                    <div class="text-[10px] text-amber-600 mt-1">Immediate deadlines</div>
                </a>

                <a href="{{ route('tasktracker.tasks.index', ['due' => 'overdue']) }}" class="p-3.5 rounded-xl bg-red-50/70 border border-red-200/80 hover:bg-red-100/50 transition-all group">
                    <div class="text-[11px] font-bold text-red-700 uppercase tracking-wider">Overdue</div>
                    <div class="text-xl font-black text-red-900 mt-1">{{ $taskMetrics['overdue_tasks'] ?? 0 }}</div>
                    <div class="text-[10px] text-red-600 mt-1">Requires intervention</div>
                </a>

                <a href="{{ route('tasktracker.tasks.index', ['status' => 'in_review']) }}" class="p-3.5 rounded-xl bg-purple-50/60 border border-purple-200/80 hover:bg-purple-100/50 transition-all group">
                    <div class="text-[11px] font-bold text-purple-700 uppercase tracking-wider">In Review</div>
                    <div class="text-xl font-black text-purple-900 mt-1">{{ $taskMetrics['in_review_tasks'] ?? 0 }}</div>
                    <div class="text-[10px] text-purple-600 mt-1">Pending approval</div>
                </a>

                <div class="p-3.5 rounded-xl bg-emerald-50/60 border border-emerald-200/80">
                    <div class="text-[11px] font-bold text-emerald-700 uppercase tracking-wider">Completion</div>
                    <div class="text-xl font-black text-emerald-900 mt-1">{{ $taskMetrics['completion_rate'] ?? 0 }}%</div>
                    <div class="w-full bg-emerald-200/60 h-1.5 rounded-full overflow-hidden mt-1.5">
                        <div class="bg-emerald-600 h-full rounded-full" style="width: {{ $taskMetrics['completion_rate'] ?? 0 }}%"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            
            // Real-time Digital Clock in Banner
            function updateClock() {
                const now = new Date();
                let hours = now.getHours();
                const minutes = String(now.getMinutes()).padStart(2, '0');
                const seconds = String(now.getSeconds()).padStart(2, '0');
                const ampm = hours >= 12 ? 'PM' : 'AM';
                hours = hours % 12;
                hours = hours ? String(hours).padStart(2, '0') : '12';
                const el = document.getElementById('liveClock');
                if (el) {
                    el.textContent = `${hours}:${minutes}:${seconds} ${ampm}`;
                }
            }
            setInterval(updateClock, 1000);
            updateClock();

            // CHART 1: Attendance Trajectory (Gradient Line Spline)
            const trendCtx = document.getElementById('attendanceTrendChart');
            if (trendCtx) {
                const ctx = trendCtx.getContext('2d');
                
                const gradPresent = ctx.createLinearGradient(0, 0, 0, 260);
                gradPresent.addColorStop(0, 'rgba(16, 185, 129, 0.25)');
                gradPresent.addColorStop(1, 'rgba(16, 185, 129, 0.00)');

                const gradLate = ctx.createLinearGradient(0, 0, 0, 260);
                gradLate.addColorStop(0, 'rgba(245, 158, 11, 0.25)');
                gradLate.addColorStop(1, 'rgba(245, 158, 11, 0.00)');

                const gradAbsent = ctx.createLinearGradient(0, 0, 0, 260);
                gradAbsent.addColorStop(0, 'rgba(228, 38, 42, 0.25)');
                gradAbsent.addColorStop(1, 'rgba(228, 38, 42, 0.00)');

                new Chart(trendCtx, {
                    type: 'line',
                    data: {
                        labels: {!! json_encode($trendLabels) !!},
                        datasets: [
                            {
                                label: 'Present',
                                data: {!! json_encode($trendPresent) !!},
                                borderColor: '#10b981',
                                backgroundColor: gradPresent,
                                borderWidth: 3,
                                pointBackgroundColor: '#10b981',
                                pointBorderColor: '#ffffff',
                                pointBorderWidth: 2,
                                pointRadius: 4,
                                pointHoverRadius: 6,
                                tension: 0.4,
                                fill: true
                            },
                            {
                                label: 'Late',
                                data: {!! json_encode($trendLate) !!},
                                borderColor: '#f59e0b',
                                backgroundColor: gradLate,
                                borderWidth: 3,
                                pointBackgroundColor: '#f59e0b',
                                pointBorderColor: '#ffffff',
                                pointBorderWidth: 2,
                                pointRadius: 4,
                                pointHoverRadius: 6,
                                tension: 0.4,
                                fill: true
                            },
                            {
                                label: 'Absent',
                                data: {!! json_encode($trendAbsent) !!},
                                borderColor: '#e4262a',
                                backgroundColor: gradAbsent,
                                borderWidth: 3,
                                pointBackgroundColor: '#e4262a',
                                pointBorderColor: '#ffffff',
                                pointBorderWidth: 2,
                                pointRadius: 4,
                                pointHoverRadius: 6,
                                tension: 0.4,
                                fill: true
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { intersect: false, mode: 'index' },
                        plugins: {
                            legend: {
                                position: 'top',
                                labels: {
                                    boxWidth: 10,
                                    usePointStyle: true,
                                    color: '#475569',
                                    font: { family: 'Inter', weight: '600', size: 11 }
                                }
                            },
                            tooltip: {
                                backgroundColor: '#FFFFFF',
                                borderColor: '#E2E8F0',
                                borderWidth: 1,
                                titleColor: '#0F172A',
                                bodyColor: '#475569',
                                titleFont: { family: 'Inter', weight: '600' },
                                bodyFont: { family: 'Inter', weight: '400' },
                                padding: 12,
                                cornerRadius: 12
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: { precision: 0, color: '#64748B', font: { family: 'Inter', weight: '500' } },
                                grid: { color: 'rgba(0, 0, 0, 0.05)' }
                            },
                            x: {
                                ticks: { color: '#64748B', font: { family: 'Inter', size: 10, weight: '500' } },
                                grid: { display: false }
                            }
                        }
                    }
                });
            }

            // CHART 2: Day vs Night Shift Comparison
            const dayNightCtx = document.getElementById('dayNightChart');
            if (dayNightCtx) {
                new Chart(dayNightCtx, {
                    type: 'bar',
                    data: {
                        labels: ['Day Shift (09:00 - 17:00)', 'Night Shift (20:00 - 05:00)'],
                        datasets: [{
                            label: 'Completed Shifts',
                            data: [{{ $dayAttendanceCount }}, {{ $nightAttendanceCount }}],
                            backgroundColor: ['#f59e0b', '#6366f1'],
                            hoverBackgroundColor: ['#d97706', '#4f46e5'],
                            borderRadius: 14,
                            barPercentage: 0.55
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: '#FFFFFF',
                                borderColor: '#E2E8F0',
                                borderWidth: 1,
                                titleColor: '#0F172A',
                                bodyColor: '#475569',
                                cornerRadius: 12,
                                padding: 12
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: { precision: 0, color: '#64748B', font: { family: 'Inter', weight: '500' } },
                                grid: { color: 'rgba(0, 0, 0, 0.05)' }
                            },
                            x: {
                                ticks: { color: '#64748B', font: { family: 'Inter', weight: '600', size: 11 } },
                                grid: { display: false }
                            }
                        }
                    }
                });
            }

            // CHART 3: Today's Status Distribution (Doughnut)
            const pieCtx = document.getElementById('statusPieChart');
            if (pieCtx) {
                new Chart(pieCtx, {
                    type: 'doughnut',
                    data: {
                        labels: ['Present', 'Late', 'Absent', 'On Leave', 'Half Day'],
                        datasets: [{
                            data: [
                                {{ $statusDistribution['present'] }},
                                {{ $statusDistribution['late'] }},
                                {{ $statusDistribution['absent'] }},
                                {{ $statusDistribution['leave'] }},
                                {{ $statusDistribution['half_day'] }}
                            ],
                            backgroundColor: ['#10b981', '#f59e0b', '#e4262a', '#3b82f6', '#eab308'],
                            borderWidth: 3,
                            borderColor: '#FFFFFF',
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
                                    color: '#475569',
                                    font: { family: 'Inter', weight: '600', size: 11 }
                                }
                            },
                            tooltip: {
                                backgroundColor: '#FFFFFF',
                                borderColor: '#E2E8F0',
                                borderWidth: 1,
                                titleColor: '#0F172A',
                                bodyColor: '#475569',
                                cornerRadius: 12,
                                padding: 12
                            }
                        }
                    }
                });
            }

            // CHART 4: Overtime Accrual Trend
            const otCtx = document.getElementById('overtimeChart');
            if (otCtx) {
                new Chart(otCtx, {
                    type: 'bar',
                    data: {
                        labels: {!! json_encode($otTrendLabels) !!},
                        datasets: [{
                            label: 'Overtime Hours Logged',
                            data: {!! json_encode($otTrendHours) !!},
                            backgroundColor: '#a855f7',
                            hoverBackgroundColor: '#9333ea',
                            borderRadius: 12,
                            barPercentage: 0.5
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: '#FFFFFF',
                                borderColor: '#E2E8F0',
                                borderWidth: 1,
                                titleColor: '#0F172A',
                                bodyColor: '#475569',
                                cornerRadius: 12,
                                padding: 12
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: { color: '#64748B', font: { family: 'Inter', weight: '500' } },
                                grid: { color: 'rgba(0, 0, 0, 0.05)' }
                            },
                            x: {
                                ticks: { color: '#64748B', font: { family: 'Inter', size: 10, weight: '500' } },
                                grid: { display: false }
                            }
                        }
                    }
                });
            }

        });
    </script>
    @endpush

    <!-- QUICK CLOCK MODAL (Admin action on behalf of employee) -->
    <div id="quickClockModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl p-6 sm:p-8 max-w-md w-full shadow-2xl border border-slate-200 text-slate-800">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-black text-slate-900 font-display">Admin Live Clock In/Out</h3>
                <button type="button" onclick="document.getElementById('quickClockModal').classList.add('hidden')" class="p-1 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 cursor-pointer transition-colors" title="Close">
                    <x-icon name="x" class="w-5 h-5" />
                </button>
            </div>
            <p class="text-xs text-slate-500 mb-6">Instantly record check-in or check-out for an employee. Automatically factors day/night shift rules.</p>

            <form action="{{ route('admin.attendance.quickClock') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Select Employee *</label>
                    <select name="employee_id" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#E4262A] focus:bg-white">
                        @foreach($employees as $e)
                            <option value="{{ $e->id }}">
                                {{ $e->full_name }} ({{ $e->employee_id }} - {{ $e->shift->name ?? 'No Shift' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Action *</label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="flex items-center gap-2 p-3 border border-slate-200 rounded-xl cursor-pointer bg-slate-50 hover:bg-slate-100 transition-colors">
                            <input type="radio" name="action" value="clock_in" checked class="text-[#E4262A] focus:ring-[#E4262A]">
                            <span class="text-xs font-bold text-emerald-700 flex items-center gap-1.5">
                                <x-icon name="log-in" class="w-4 h-4 text-emerald-600" />
                                Clock In
                            </span>
                        </label>
                        <label class="flex items-center gap-2 p-3 border border-slate-200 rounded-xl cursor-pointer bg-slate-50 hover:bg-slate-100 transition-colors">
                            <input type="radio" name="action" value="clock_out" class="text-[#E4262A] focus:ring-[#E4262A]">
                            <span class="text-xs font-bold text-rose-700 flex items-center gap-1.5">
                                <x-icon name="log-out" class="w-4 h-4 text-rose-600" />
                                Clock Out
                            </span>
                        </label>
                    </div>
                </div>

                <div class="pt-4 flex items-center justify-end gap-3 border-t border-slate-100">
                    <button type="button" onclick="document.getElementById('quickClockModal').classList.add('hidden')" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold border border-slate-200 cursor-pointer transition-colors">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-[#E4262A] hover:bg-[#C91F23] text-white rounded-xl text-xs font-bold shadow-md shadow-red-500/20 cursor-pointer transition-all">Submit Timestamp</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
