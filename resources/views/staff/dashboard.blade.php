<x-app-layout>
    <x-slot name="header">Staff Monitoring Dashboard</x-slot>

    <div class="space-y-4 sm:space-y-6 w-full max-w-full overflow-hidden min-w-0" x-data="{
        viewMode: 'cards',
        init() {
            if (window.innerWidth >= 1024) {
                this.viewMode = 'table';
            }
        }
    }">
        <!-- STAFF MONITORING HERO BANNER -->
        <x-page-banner
            title="Staff Supervisory Console • Live Monitoring Center"
            subtitle="Real-time workforce monitoring, dual-shift synchronization (Day 09:00–17:00 & Night 20:00–05:00), overtime ledger, and attendance governance."
        >
            <x-slot:badgeSlot>
                <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-black tracking-wider uppercase bg-white/20 text-white border border-white/30 backdrop-blur-md shadow-xs">
                        <span class="w-2 h-2 rounded-full bg-white animate-ping"></span>
                        <span>Staff Supervisory Console</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs text-white/90 bg-black/20 border border-white/15 backdrop-blur-md">
                        <x-icon name="calendar-range" class="w-3.5 h-3.5 text-white/90 shrink-0" />
                        <span>Shift Date: <strong class="text-white font-sans font-bold">{{ \Carbon\Carbon::now()->format('l, F d, Y') }}</strong></span>
                    </span>
                </div>
            </x-slot:badgeSlot>

            <x-slot:actions>
                <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                    <a href="{{ route('staff.attendance.index') }}" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white hover:bg-slate-50 text-[#E4262A] text-xs font-black shadow-md shadow-black/10 transition-all duration-200 hover:scale-105 active:scale-95 border border-white/80 cursor-pointer min-h-[42px] sm:min-h-0 flex-1 sm:flex-initial text-center shrink-0">
                        <x-icon name="calendar-check" class="w-3.5 h-3.5 text-[#E4262A] shrink-0" />
                        <span>All Attendance</span>
                    </a>
                    <a href="{{ route('staff.attendance.dayShift') }}" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold border border-white/25 backdrop-blur-md transition-all duration-200 hover:scale-105 min-h-[42px] sm:min-h-0 flex-1 sm:flex-initial text-center shrink-0">
                        <x-icon name="sun" class="w-3.5 h-3.5 shrink-0" />
                        <span>Day Shift</span>
                    </a>
                    <a href="{{ route('staff.attendance.nightShift') }}" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold border border-white/25 backdrop-blur-md transition-all duration-200 hover:scale-105 min-h-[42px] sm:min-h-0 flex-1 sm:flex-initial text-center shrink-0">
                        <x-icon name="moon" class="w-3.5 h-3.5 shrink-0" />
                        <span>Night Shift</span>
                    </a>
                    <a href="{{ route('staff.extra-work.index') }}" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold border border-white/25 backdrop-blur-md transition-all duration-200 hover:scale-105 min-h-[42px] sm:min-h-0 flex-1 sm:flex-initial text-center shrink-0">
                        <x-icon name="house" class="w-3.5 h-3.5 text-white shrink-0" />
                        <span>Extra Work</span>
                    </a>
                    <a href="{{ route('staff.reports.monthly') }}" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all duration-200 hover:border-white/40 min-h-[42px] sm:min-h-0 flex-1 sm:flex-initial text-center shrink-0">
                        <x-icon name="clipboard-list" class="w-3.5 h-3.5 text-white shrink-0" />
                        <span>Monthly Summary</span>
                    </a>
                </div>
            </x-slot:actions>
        </x-page-banner>

        <!-- PRIMARY 6-PILLAR KPI STATS -->
        <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-2.5 sm:gap-3.5 lg:gap-3 xl:gap-4 w-full max-w-full">
            
            <!-- CARD 1: Total Staff -->
            <div class="bg-white rounded-2xl sm:rounded-3xl p-3 sm:p-4.5 2xl:p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-red-200 hover:-translate-y-0.5 transition-all duration-300 relative overflow-hidden group min-w-0">
                <div class="absolute top-0 inset-x-0 h-1.5 bg-[#E4262A]"></div>
                <div class="flex items-center justify-between gap-1.5">
                    <span class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-slate-500 whitespace-nowrap shrink-0">Total Staff</span>
                    <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-xl sm:rounded-2xl bg-red-50 border border-red-100 flex items-center justify-center text-[#E4262A] group-hover:scale-110 transition-transform shrink-0">
                        <x-icon name="users" class="w-4 h-4 sm:w-5 sm:h-5" />
                    </div>
                </div>
                <div class="mt-2.5 sm:mt-4 min-w-0">
                    <div class="text-xl sm:text-2xl lg:text-3xl font-extrabold text-slate-900 tracking-tight tabular-nums whitespace-nowrap">{{ $totalEmployees }}</div>
                    <div class="mt-1 flex items-center justify-between gap-1 text-[10px] sm:text-[11px] leading-tight">
                        <span class="text-slate-500 whitespace-nowrap font-medium shrink-0">Headcount</span>
                        <span class="font-bold text-slate-700 bg-slate-100 px-1.5 sm:px-2 py-0.5 rounded-full border border-slate-200 text-[9px] sm:text-[10px] whitespace-nowrap shrink-0">Active</span>
                    </div>
                </div>
            </div>

            <!-- CARD 2: Present Today -->
            <div class="bg-white rounded-2xl sm:rounded-3xl p-3 sm:p-4.5 2xl:p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-emerald-200 hover:-translate-y-0.5 transition-all duration-300 relative overflow-hidden group min-w-0">
                <div class="absolute top-0 inset-x-0 h-1.5 bg-emerald-500"></div>
                <div class="flex items-center justify-between gap-1.5">
                    <span class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-emerald-700 whitespace-nowrap shrink-0">Present</span>
                    <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-xl sm:rounded-2xl bg-emerald-50 border border-emerald-100 text-emerald-600 flex items-center justify-center group-hover:scale-110 transition-transform shrink-0">
                        <x-icon name="calendar-check" class="w-4 h-4 sm:w-5 sm:h-5" />
                    </div>
                </div>
                <div class="mt-2.5 sm:mt-4 min-w-0">
                    <div class="text-xl sm:text-2xl lg:text-3xl font-extrabold text-emerald-700 tracking-tight tabular-nums whitespace-nowrap">{{ $presentCount }}</div>
                    <div class="mt-1 flex items-center justify-between gap-1 text-[10px] sm:text-[11px] leading-tight">
                        <span class="text-emerald-600 font-medium whitespace-nowrap shrink-0">On-Time</span>
                        <span class="font-bold text-emerald-800 bg-emerald-50 px-1.5 sm:px-2 py-0.5 rounded-full border border-emerald-200 text-[9px] sm:text-[10px] whitespace-nowrap shrink-0">Verified</span>
                    </div>
                </div>
            </div>

            <!-- CARD 3: Late Arrivals -->
            <div class="bg-white rounded-2xl sm:rounded-3xl p-3 sm:p-4.5 2xl:p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-amber-200 hover:-translate-y-0.5 transition-all duration-300 relative overflow-hidden group min-w-0">
                <div class="absolute top-0 inset-x-0 h-1.5 bg-amber-500"></div>
                <div class="flex items-center justify-between gap-1.5">
                    <span class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-amber-700 whitespace-nowrap shrink-0">Late</span>
                    <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-xl sm:rounded-2xl bg-amber-50 border border-amber-200 text-amber-600 flex items-center justify-center group-hover:scale-110 transition-transform shrink-0">
                        <x-icon name="clock-alert" class="w-4 h-4 sm:w-5 sm:h-5" />
                    </div>
                </div>
                <div class="mt-2.5 sm:mt-4 min-w-0">
                    <div class="text-xl sm:text-2xl lg:text-3xl font-extrabold text-amber-700 tracking-tight tabular-nums whitespace-nowrap">{{ $lateCount }}</div>
                    <div class="mt-1 flex items-center justify-between gap-1 text-[10px] sm:text-[11px] leading-tight">
                        <span class="text-amber-600 font-medium whitespace-nowrap shrink-0">Past Grace</span>
                        <span class="font-bold text-amber-800 bg-amber-50 px-1.5 sm:px-2 py-0.5 rounded-full border border-amber-200 text-[9px] sm:text-[10px] whitespace-nowrap shrink-0">Late</span>
                    </div>
                </div>
            </div>

            <!-- CARD 4: Absent Workers -->
            <div class="bg-white rounded-2xl sm:rounded-3xl p-3 sm:p-4.5 2xl:p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-rose-200 hover:-translate-y-0.5 transition-all duration-300 relative overflow-hidden group min-w-0">
                <div class="absolute top-0 inset-x-0 h-1.5 bg-[#E4262A]"></div>
                <div class="flex items-center justify-between gap-1.5">
                    <span class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-rose-700 whitespace-nowrap shrink-0">Absent</span>
                    <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-xl sm:rounded-2xl bg-rose-50 border border-rose-200 text-rose-600 flex items-center justify-center group-hover:scale-110 transition-transform shrink-0">
                        <x-icon name="calendar-x" class="w-4 h-4 sm:w-5 sm:h-5" />
                    </div>
                </div>
                <div class="mt-2.5 sm:mt-4 min-w-0">
                    <div class="text-xl sm:text-2xl lg:text-3xl font-extrabold text-rose-700 tracking-tight tabular-nums whitespace-nowrap">{{ $absentCount }}</div>
                    <div class="mt-1 flex items-center justify-between gap-1 text-[10px] sm:text-[11px] leading-tight">
                        <span class="text-rose-600 font-medium whitespace-nowrap shrink-0">Unexcused</span>
                        <span class="font-bold text-rose-800 bg-rose-50 px-1.5 sm:px-2 py-0.5 rounded-full border border-rose-200 text-[9px] sm:text-[10px] whitespace-nowrap shrink-0">0 hrs</span>
                    </div>
                </div>
            </div>

            <!-- CARD 5: Day Shift -->
            <div class="bg-white rounded-2xl sm:rounded-3xl p-3 sm:p-4.5 2xl:p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-amber-200 hover:-translate-y-0.5 transition-all duration-300 relative overflow-hidden group min-w-0">
                <div class="absolute top-0 inset-x-0 h-1.5 bg-amber-500"></div>
                <div class="flex items-center justify-between gap-1.5">
                    <span class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-amber-700 whitespace-nowrap shrink-0">Day Shift</span>
                    <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-xl sm:rounded-2xl bg-amber-50 border border-amber-200 text-amber-600 flex items-center justify-center group-hover:scale-110 transition-transform shrink-0">
                        <x-icon name="sun" class="w-4 h-4 sm:w-5 sm:h-5" />
                    </div>
                </div>
                <div class="mt-2.5 sm:mt-4 min-w-0">
                    <div class="text-xl sm:text-2xl lg:text-3xl font-extrabold text-amber-800 tracking-tight tabular-nums whitespace-nowrap">{{ $dayShiftCount }}</div>
                    <div class="mt-1 flex items-center justify-between gap-1 text-[10px] sm:text-[11px] leading-tight">
                        <span class="text-amber-600 font-medium whitespace-nowrap shrink-0">Scheduled</span>
                        <span class="font-bold text-amber-800 bg-amber-50 px-1.5 sm:px-2 py-0.5 rounded-full border border-amber-200 text-[9px] sm:text-[10px] whitespace-nowrap shrink-0 font-mono">09–17h</span>
                    </div>
                </div>
            </div>

            <!-- CARD 6: Night Shift -->
            <div class="bg-white rounded-2xl sm:rounded-3xl p-3 sm:p-4.5 2xl:p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-indigo-200 hover:-translate-y-0.5 transition-all duration-300 relative overflow-hidden group min-w-0">
                <div class="absolute top-0 inset-x-0 h-1.5 bg-indigo-500"></div>
                <div class="flex items-center justify-between gap-1.5">
                    <span class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-indigo-700 whitespace-nowrap shrink-0">Night Shift</span>
                    <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-xl sm:rounded-2xl bg-indigo-50 border border-indigo-200 text-indigo-600 flex items-center justify-center group-hover:scale-110 transition-transform shrink-0">
                        <x-icon name="moon" class="w-4 h-4 sm:w-5 sm:h-5" />
                    </div>
                </div>
                <div class="mt-2.5 sm:mt-4 min-w-0">
                    <div class="text-xl sm:text-2xl lg:text-3xl font-extrabold text-indigo-800 tracking-tight tabular-nums whitespace-nowrap">{{ $nightShiftCount }}</div>
                    <div class="mt-1 flex items-center justify-between gap-1 text-[10px] sm:text-[11px] leading-tight">
                        <span class="text-indigo-600 font-medium whitespace-nowrap shrink-0">Overnight</span>
                        <span class="font-bold text-indigo-800 bg-indigo-50 px-1.5 sm:px-2 py-0.5 rounded-full border border-indigo-200 text-[9px] sm:text-[10px] whitespace-nowrap shrink-0 font-mono">20–05h</span>
                    </div>
                </div>
            </div>

        </div>

        <!-- SECONDARY OPERATIONAL PULSE BENTO STRIP -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5 sm:gap-3.5 lg:gap-4 w-full max-w-full">
            
            <!-- Pulse 1: Currently Active -->
            <div class="bg-white p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200/90 shadow-xs flex items-center gap-2.5 sm:gap-3.5 hover:border-slate-300 transition-colors min-w-0">
                <div class="w-9 h-9 sm:w-11 sm:h-11 rounded-xl sm:rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 relative border border-emerald-200">
                    <x-icon name="activity" class="w-4 h-4 sm:w-5 sm:h-5" />
                    <span class="w-2 h-2 sm:w-2.5 sm:h-2.5 rounded-full bg-emerald-500 absolute top-1 right-1 animate-ping"></span>
                </div>
                <div class="min-w-0">
                    <p class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-slate-500 truncate">Active Now</p>
                    <p class="text-base sm:text-lg font-extrabold text-slate-900 tabular-nums mt-0.5 truncate">{{ $currentlyWorking }} <span class="text-xs font-semibold text-emerald-700">On Duty</span></p>
                </div>
            </div>

            <!-- Pulse 2: Attendance Rate -->
            <div class="bg-white p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200/90 shadow-xs flex items-center gap-2.5 sm:gap-3.5 hover:border-slate-300 transition-colors min-w-0">
                <div class="w-9 h-9 sm:w-11 sm:h-11 rounded-xl sm:rounded-2xl bg-red-50 text-[#E4262A] flex items-center justify-center shrink-0 border border-red-200">
                    <x-icon name="chart-no-axes-combined" class="w-4 h-4 sm:w-5 sm:h-5" />
                </div>
                <div class="min-w-0">
                    <p class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-slate-500 truncate">Attendance Rate</p>
                    <p class="text-base sm:text-lg font-extrabold text-slate-900 tabular-nums mt-0.5 truncate">{{ $attendancePercentage }}%</p>
                </div>
            </div>

            <!-- Pulse 3: Pending Leaves -->
            <div class="bg-white p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200/90 shadow-xs flex items-center gap-2.5 sm:gap-3.5 hover:border-slate-300 transition-colors min-w-0">
                <div class="w-9 h-9 sm:w-11 sm:h-11 rounded-xl sm:rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0 border border-amber-200">
                    <x-icon name="calendar-days" class="w-4 h-4 sm:w-5 sm:h-5" />
                </div>
                <div class="min-w-0">
                    <p class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-slate-500 truncate">Pending Leaves</p>
                    <p class="text-base sm:text-lg font-extrabold text-slate-900 tabular-nums mt-0.5 truncate">{{ $pendingLeaves }} <span class="text-xs font-semibold text-amber-700">Awaiting</span></p>
                </div>
            </div>

            <!-- Pulse 4: Overtime -->
            <div class="bg-white p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200/90 shadow-xs flex items-center gap-2.5 sm:gap-3.5 hover:border-slate-300 transition-colors min-w-0">
                <div class="w-9 h-9 sm:w-11 sm:h-11 rounded-xl sm:rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center shrink-0 border border-purple-200">
                    <x-icon name="clock" class="w-4 h-4 sm:w-5 sm:h-5" />
                </div>
                <div class="min-w-0">
                    <p class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-slate-500 truncate">Today's OT</p>
                    <p class="text-base sm:text-lg font-extrabold text-slate-900 tabular-nums mt-0.5 truncate">{{ $totalOvertimeHours }} <span class="text-xs font-semibold text-purple-700">Hours</span></p>
                </div>
            </div>

            <!-- Pulse 5: Active Shifts (Col-span 2 on 2-col grids) -->
            <div class="col-span-2 sm:col-span-1 bg-white p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200/90 shadow-xs flex items-center gap-2.5 sm:gap-3.5 hover:border-slate-300 transition-colors min-w-0">
                <div class="w-9 h-9 sm:w-11 sm:h-11 rounded-xl sm:rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0 border border-indigo-200">
                    <x-icon name="sun-moon" class="w-4 h-4 sm:w-5 sm:h-5" />
                </div>
                <div class="min-w-0">
                    <p class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-slate-500 truncate">Shift Sync</p>
                    <p class="text-base sm:text-lg font-extrabold text-slate-900 tabular-nums mt-0.5 truncate">2 <span class="text-xs font-semibold text-indigo-700">Dual Shift</span></p>
                </div>
            </div>

        </div>

        <!-- STAFF SUPERVISORY MONTHLY WORK SUMMARY -->
        <div class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200/90 p-4 sm:p-6 lg:p-7 shadow-sm relative overflow-hidden group min-w-0">
            <div class="absolute top-0 inset-x-0 h-1.5 bg-gradient-to-r from-[#E4262A] via-rose-500 to-amber-500"></div>
            
            <div class="flex flex-col lg:flex-row lg:items-center justify-between pb-4 sm:pb-5 border-b border-slate-100 gap-3.5 sm:gap-4 min-w-0">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-1.5 sm:gap-2 mb-1.5">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] sm:text-[11px] font-black uppercase tracking-wider bg-red-50 text-[#E4262A] border border-red-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#E4262A] animate-pulse"></span>
                            <span>Monthly Summary</span>
                        </span>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                            <span>Month: <strong class="text-slate-900 font-sans">{{ $dashboardMonthlySummary['label'] }}</strong></span>
                        </span>
                        @if($dashboardMonthlySummary['month'] === \Carbon\Carbon::now()->format('Y-m'))
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200">
                                Current
                            </span>
                        @endif
                    </div>

                    <h3 class="text-lg sm:text-xl font-black text-slate-900 tracking-tight font-display truncate">
                        Workforce Monthly Summary &bull; {{ $dashboardMonthlySummary['label'] }}
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5 max-w-2xl">
                        Aggregated days worked, scheduled office attendance, and separate remote & extra work records.
                    </p>
                </div>

                <!-- Month Switcher & Deep Links -->
                <div class="flex flex-wrap items-center gap-2 sm:gap-2.5">
                    <!-- Stepper Form -->
                    <form action="{{ route('staff.dashboard') }}" method="GET" class="inline-flex items-center bg-slate-50 p-1 rounded-xl sm:rounded-2xl border border-slate-200 shadow-2xs">
                        <a href="{{ route('staff.dashboard', ['month' => $dashboardMonthlySummary['prev_month']]) }}" 
                           class="p-2 sm:p-1.5 rounded-lg sm:rounded-xl text-slate-500 hover:text-slate-900 hover:bg-white transition-colors min-h-[38px] sm:min-h-0 flex items-center justify-center" title="Previous Month">
                            <x-icon name="chevron-left" class="w-4 h-4" />
                        </a>

                        <div class="px-2">
                            <input type="month" name="month" value="{{ $dashboardMonthlySummary['month'] }}" onchange="this.form.submit()" 
                                    class="bg-transparent text-xs font-bold text-slate-800 border-none focus:ring-0 cursor-pointer p-0 text-center min-h-[38px] sm:min-h-0">
                        </div>

                        <a href="{{ route('staff.dashboard', ['month' => $dashboardMonthlySummary['next_month']]) }}" 
                           class="p-2 sm:p-1.5 rounded-lg sm:rounded-xl text-slate-500 hover:text-slate-900 hover:bg-white transition-colors min-h-[38px] sm:min-h-0 flex items-center justify-center" title="Next Month">
                            <x-icon name="chevron-right" class="w-4 h-4" />
                        </a>
                    </form>

                    @if($dashboardMonthlySummary['month'] !== \Carbon\Carbon::now()->format('Y-m'))
                        <a href="{{ route('staff.dashboard') }}" class="px-3 py-2 rounded-xl text-xs font-bold text-[#E4262A] bg-red-50 hover:bg-red-100 border border-red-200 transition-colors min-h-[38px] flex items-center justify-center">
                            Reset
                        </a>
                    @endif

                    <a href="{{ route('staff.reports.monthly', ['month' => $dashboardMonthlySummary['month']]) }}" class="inline-flex items-center justify-center gap-1.5 px-3.5 sm:px-4 py-2 rounded-xl bg-[#E4262A] hover:bg-[#C91F23] text-white text-xs font-black shadow-sm shadow-red-500/20 transition-all hover:scale-105 active:scale-95 min-h-[38px]">
                        <span>Full Monthly Report</span>
                        <span>&rarr;</span>
                    </a>
                </div>
            </div>

            <!-- 4-Stat Core Monthly Pillars -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mt-4 sm:mt-5">
                <!-- Pillar 1: Days Worked -->
                <div class="p-3.5 sm:p-4 lg:p-5 rounded-xl sm:rounded-2xl bg-slate-50 border border-slate-200/80 hover:border-slate-300 transition-colors min-w-0">
                    <div class="flex items-center justify-between gap-1.5">
                        <span class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-slate-500 truncate">Days Worked</span>
                        <span class="px-2 py-0.5 rounded-md text-[9px] sm:text-[10px] font-bold bg-white text-slate-600 border border-slate-200 shrink-0">
                            {{ $dashboardMonthlySummary['working_days'] }} Work Days
                        </span>
                    </div>
                    <div class="mt-2.5 sm:mt-3 min-w-0">
                        <div class="text-xl sm:text-2xl lg:text-3xl font-extrabold text-slate-900 tracking-tight tabular-nums whitespace-nowrap">
                            {{ $dashboardMonthlySummary['days_worked'] }}
                            <span class="text-xs font-sans text-slate-500 font-semibold">shifts</span>
                        </div>
                        <div class="mt-1.5 sm:mt-2 flex items-center justify-between text-xs text-slate-500">
                            <span>Workforce Rate:</span>
                            <span class="font-bold tabular-nums text-slate-800">{{ $dashboardMonthlySummary['attendance_rate'] }}%</span>
                        </div>
                        <div class="w-full bg-slate-200 rounded-full h-1.5 mt-1.5 overflow-hidden">
                            <div class="bg-slate-800 h-1.5 rounded-full" style="width: {{ min(100, $dashboardMonthlySummary['attendance_rate']) }}%"></div>
                        </div>
                    </div>
                </div>

                <!-- Pillar 2: Standard Office Hours -->
                <div class="p-3.5 sm:p-4 lg:p-5 rounded-xl sm:rounded-2xl bg-slate-50 border border-slate-200/80 hover:border-slate-300 transition-colors min-w-0">
                    <div class="flex items-center justify-between gap-1.5">
                        <span class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-slate-500 truncate">Office Hours</span>
                        <span class="px-2 py-0.5 rounded-md text-[9px] sm:text-[10px] font-bold bg-white text-slate-600 border border-slate-200 shrink-0">
                            Biometric Check-In
                        </span>
                    </div>
                    <div class="mt-2.5 sm:mt-3 min-w-0">
                        <div class="text-xl sm:text-2xl lg:text-3xl font-extrabold text-slate-900 tracking-tight tabular-nums whitespace-nowrap">
                            {{ number_format($dashboardMonthlySummary['office_hours'], 1) }}<span class="text-xs font-sans text-slate-500 font-semibold">h</span>
                        </div>
                        <div class="mt-1.5 sm:mt-2 flex items-center justify-between text-xs text-slate-500">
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

                <!-- Pillar 3: Remote & Extra Work -->
                <div class="p-3.5 sm:p-4 lg:p-5 rounded-xl sm:rounded-2xl bg-sky-50/60 border border-sky-100 hover:border-sky-200 transition-colors min-w-0">
                    <div class="flex items-center justify-between gap-1.5">
                        <span class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-sky-800 truncate">Remote & Extra</span>
                        @if($dashboardMonthlySummary['pending_extra_count'] > 0)
                            <span class="px-2 py-0.5 rounded-md text-[9px] sm:text-[10px] font-black bg-amber-100 text-amber-800 border border-amber-200 animate-pulse shrink-0">
                                {{ $dashboardMonthlySummary['pending_extra_count'] }} Pending
                            </span>
                        @else
                            <span class="px-2 py-0.5 rounded-md text-[9px] sm:text-[10px] font-bold bg-white text-sky-700 border border-sky-200 shrink-0">
                                Approved
                            </span>
                        @endif
                    </div>
                    <div class="mt-2.5 sm:mt-3 min-w-0">
                        <div class="text-xl sm:text-2xl lg:text-3xl font-extrabold text-sky-800 tracking-tight tabular-nums whitespace-nowrap">
                            +{{ number_format($dashboardMonthlySummary['extra_hours'], 1) }}<span class="text-xs font-sans text-sky-600 font-semibold">h</span>
                        </div>
                        <div class="mt-1.5 sm:mt-2 flex items-center justify-between text-xs text-sky-700 tabular-nums">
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
                <div class="p-3.5 sm:p-4 lg:p-5 rounded-xl sm:rounded-2xl bg-red-50/50 border border-red-100 hover:border-red-200 transition-colors min-w-0">
                    <div class="flex items-center justify-between gap-1.5">
                        <span class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-rose-800 truncate">Total Productive</span>
                        <span class="px-2 py-0.5 rounded-md text-[9px] sm:text-[10px] font-bold bg-white text-[#E4262A] border border-red-200 shrink-0">
                            Combined
                        </span>
                    </div>
                    <div class="mt-2.5 sm:mt-3 min-w-0">
                        <div class="text-xl sm:text-2xl lg:text-3xl font-extrabold text-[#E4262A] tracking-tight tabular-nums whitespace-nowrap">
                            {{ number_format($dashboardMonthlySummary['grand_total_hours'], 1) }}<span class="text-xs font-sans text-rose-600 font-semibold">h</span>
                        </div>
                        <div class="mt-1.5 sm:mt-2 flex items-center justify-between text-xs text-slate-600">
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
            <div class="mt-4 pt-3.5 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-3 text-xs text-slate-500">
                <div class="flex flex-wrap items-center gap-2 sm:gap-3">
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
                        <span>Inspect employee breakdown</span>
                        <span>&rarr;</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- STAFF ANALYTICS STUDIO: 2 VISUAL GAUGES -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6 w-full max-w-full">
            
            <!-- CHART 1: Today's Punctuality Breakdown -->
            <div class="bg-white p-4 sm:p-6 lg:p-7 rounded-2xl sm:rounded-3xl border border-slate-200/90 shadow-sm hover:shadow-md transition-shadow min-w-0 flex flex-col justify-between">
                <div class="flex flex-col xs:flex-row xs:items-center justify-between gap-2 mb-4">
                    <div class="min-w-0">
                        <h3 class="text-sm sm:text-base font-black text-slate-900 font-display flex items-center gap-2 truncate">
                            <span class="w-2 h-2 rounded-full bg-[#E4262A] shrink-0"></span>
                            <span>Attendance Punctuality</span>
                            <span class="text-xs font-semibold text-slate-400">&bull; Live</span>
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5 truncate">Ratio of on-time, late arrivals, and absent staff today</p>
                    </div>
                    <div class="inline-flex items-center gap-1.5 text-xs font-bold text-[#E4262A] bg-red-50 px-3 py-1 rounded-full border border-red-100 shadow-2xs self-start xs:self-auto shrink-0">
                        <span>{{ $presentCount + $lateCount }} / {{ $totalEmployees }} Active</span>
                    </div>
                </div>
                <div class="h-56 sm:h-60 relative w-full min-w-0 max-w-full overflow-hidden flex items-center justify-center">
                    <canvas id="staffStatusChart"></canvas>
                </div>
            </div>

            <!-- CHART 2: Shift Deployment Balance -->
            <div class="bg-white p-4 sm:p-6 lg:p-7 rounded-2xl sm:rounded-3xl border border-slate-200/90 shadow-sm hover:shadow-md transition-shadow min-w-0 flex flex-col justify-between">
                <div class="flex flex-col xs:flex-row xs:items-center justify-between gap-2 mb-4">
                    <div class="min-w-0">
                        <h3 class="text-sm sm:text-base font-black text-slate-900 font-display flex items-center gap-2 truncate">
                            <span class="w-2 h-2 rounded-full bg-indigo-500 shrink-0"></span>
                            <span>Shift Deployment</span>
                            <span class="text-xs font-semibold text-slate-400">&bull; Distribution</span>
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5 truncate">Active workforce split across Day (09–17h) and Night (20–05h)</p>
                    </div>
                    <div class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-700 bg-slate-100 px-3 py-1 rounded-full border border-slate-200 shadow-2xs self-start xs:self-auto shrink-0">
                        <span>Dual Shift</span>
                    </div>
                </div>
                <div class="h-56 sm:h-60 relative w-full min-w-0 max-w-full overflow-hidden flex items-center justify-center">
                    <canvas id="staffShiftChart"></canvas>
                </div>
            </div>

        </div>

        <!-- FILTER BUTTONS (Period, Shift, Status) -->
        <div class="bg-white p-4 sm:p-6 rounded-2xl sm:rounded-3xl border border-slate-200/90 shadow-sm space-y-3.5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="min-w-0">
                    <h3 class="text-xs font-black uppercase tracking-wider text-slate-400 flex items-center gap-2">
                        <x-icon name="calendar-range" class="w-4 h-4 text-[#E4262A] shrink-0" />
                        <span>Monitoring Filter Controls</span>
                    </h3>
                    <p class="text-sm sm:text-base font-black text-slate-900 mt-0.5 font-display truncate">Showing records for: <span class="text-[#E4262A] font-bold">{{ $periodLabel }}</span></p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('staff.attendance.dayShift') }}" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-bold transition-all shadow-2xs min-h-[38px] sm:min-h-0 flex-1 sm:flex-initial text-center">
                        <x-icon name="sun" class="w-3.5 h-3.5 text-amber-600 shrink-0" />
                        <span>Day Shift</span>
                    </a>
                    <a href="{{ route('staff.attendance.nightShift') }}" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-800 border border-indigo-200 text-xs font-bold transition-all shadow-2xs min-h-[38px] sm:min-h-0 flex-1 sm:flex-initial text-center">
                        <x-icon name="moon" class="w-3.5 h-3.5 text-indigo-600 shrink-0" />
                        <span>Night Shift</span>
                    </a>
                </div>
            </div>

            <!-- Filter Pill Selectors (Touch-Friendly, Clean Wrapping) -->
            <div class="pt-3 border-t border-slate-100 space-y-2.5">
                <!-- Period Filters -->
                <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                    <span class="text-[11px] font-black uppercase tracking-wider text-slate-400 mr-1 w-full sm:w-auto">Period:</span>
                    <a href="{{ route('staff.dashboard', array_merge(request()->query(), ['period' => 'today'])) }}" class="px-3 sm:px-3.5 py-2 sm:py-1.5 rounded-xl text-xs font-bold transition-all min-h-[38px] sm:min-h-0 flex items-center justify-center {{ $period === 'today' ? 'bg-[#E4262A] text-white shadow-md shadow-[#E4262A]/20' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">Today</a>
                    <a href="{{ route('staff.dashboard', array_merge(request()->query(), ['period' => 'yesterday'])) }}" class="px-3 sm:px-3.5 py-2 sm:py-1.5 rounded-xl text-xs font-bold transition-all min-h-[38px] sm:min-h-0 flex items-center justify-center {{ $period === 'yesterday' ? 'bg-[#E4262A] text-white shadow-md shadow-[#E4262A]/20' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">Yesterday</a>
                    <a href="{{ route('staff.dashboard', array_merge(request()->query(), ['period' => 'this_week'])) }}" class="px-3 sm:px-3.5 py-2 sm:py-1.5 rounded-xl text-xs font-bold transition-all min-h-[38px] sm:min-h-0 flex items-center justify-center {{ $period === 'this_week' ? 'bg-[#E4262A] text-white shadow-md shadow-[#E4262A]/20' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">This Week</a>
                    <a href="{{ route('staff.dashboard', array_merge(request()->query(), ['period' => 'this_month'])) }}" class="px-3 sm:px-3.5 py-2 sm:py-1.5 rounded-xl text-xs font-bold transition-all min-h-[38px] sm:min-h-0 flex items-center justify-center {{ $period === 'this_month' ? 'bg-[#E4262A] text-white shadow-md shadow-[#E4262A]/20' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">This Month</a>
                </div>

                <!-- Status Filters -->
                <div class="flex flex-wrap items-center gap-1.5 sm:gap-2 pt-2 border-t border-slate-100/70">
                    <span class="text-[11px] font-black uppercase tracking-wider text-slate-400 mr-1 w-full sm:w-auto">Status:</span>
                    <a href="{{ route('staff.dashboard', array_merge(request()->except('status'))) }}" class="px-3 sm:px-3.5 py-2 sm:py-1.5 rounded-xl text-xs font-bold transition-all min-h-[38px] sm:min-h-0 flex items-center justify-center {{ empty($statusFilter) ? 'bg-[#E4262A] text-white shadow-md shadow-[#E4262A]/20' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">All</a>
                    <a href="{{ route('staff.dashboard', array_merge(request()->query(), ['status' => 'present'])) }}" class="inline-flex items-center gap-1.5 px-3 sm:px-3.5 py-2 sm:py-1.5 rounded-xl text-xs font-bold transition-all min-h-[38px] sm:min-h-0 {{ $statusFilter === 'present' ? 'bg-emerald-600 text-white shadow-md shadow-emerald-500/30' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        <x-icon name="calendar-check" class="w-3.5 h-3.5 {{ $statusFilter === 'present' ? 'text-white' : 'text-emerald-600' }}" />
                        <span>Present</span>
                    </a>
                    <a href="{{ route('staff.dashboard', array_merge(request()->query(), ['status' => 'late'])) }}" class="inline-flex items-center gap-1.5 px-3 sm:px-3.5 py-2 sm:py-1.5 rounded-xl text-xs font-bold transition-all min-h-[38px] sm:min-h-0 {{ $statusFilter === 'late' ? 'bg-amber-600 text-white shadow-md shadow-amber-500/30' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        <x-icon name="clock-alert" class="w-3.5 h-3.5 {{ $statusFilter === 'late' ? 'text-white' : 'text-amber-600' }}" />
                        <span>Late</span>
                    </a>
                    <a href="{{ route('staff.dashboard', array_merge(request()->query(), ['status' => 'absent'])) }}" class="inline-flex items-center gap-1.5 px-3 sm:px-3.5 py-2 sm:py-1.5 rounded-xl text-xs font-bold transition-all min-h-[38px] sm:min-h-0 {{ $statusFilter === 'absent' ? 'bg-rose-600 text-white shadow-md shadow-rose-500/30' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        <x-icon name="calendar-x" class="w-3.5 h-3.5 {{ $statusFilter === 'absent' ? 'text-white' : 'text-rose-600' }}" />
                        <span>Absent</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- ATTENDANCE MONITORING PANEL (With Alpine.js Mobile Cards vs Detailed Table Toggle) -->
        <div class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden w-full max-w-full">
            <div class="p-4 sm:p-6 border-b border-slate-200 bg-gradient-to-r from-slate-50/90 via-white to-slate-50/90 flex flex-col sm:flex-row sm:items-center justify-between gap-3 min-w-0">
                <div class="min-w-0">
                    <h3 class="text-base sm:text-xl font-black text-slate-900 tracking-tight font-display flex items-center gap-2.5 truncate">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#E4262A] shrink-0"></span>
                        <span>Attendance Logs (Read-Only Supervision)</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5 truncate">Real-time attendance timeline verified by staff observers &bull; {{ $filteredAttendance->total() }} records</p>
                </div>

                <!-- View Switcher -->
                <div class="flex items-center gap-1 bg-slate-100 p-1 rounded-xl shrink-0 self-start sm:self-auto border border-slate-200/70">
                    <button type="button" 
                            @click="viewMode = 'cards'"
                            :class="viewMode === 'cards' ? 'bg-white text-slate-900 shadow-2xs font-extrabold' : 'text-slate-500 hover:text-slate-800 font-semibold'"
                            class="px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5 min-h-[32px] cursor-pointer">
                        <x-icon name="layout-grid" class="w-3.5 h-3.5 shrink-0" />
                        <span>Cards</span>
                    </button>
                    <button type="button" 
                            @click="viewMode = 'table'"
                            :class="viewMode === 'table' ? 'bg-white text-slate-900 shadow-2xs font-extrabold' : 'text-slate-500 hover:text-slate-800 font-semibold'"
                            class="px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5 min-h-[32px] cursor-pointer">
                        <x-icon name="table" class="w-3.5 h-3.5 shrink-0" />
                        <span>Table</span>
                    </button>
                </div>
            </div>

            <!-- 1. MOBILE RESPONSIVE CARDS VIEW -->
            <div x-show="viewMode === 'cards'" class="p-3.5 sm:p-5">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 sm:gap-4">
                    @forelse($filteredAttendance as $att)
                        @php $badge = $att->status_badge; @endphp
                        <div class="bg-white p-4 sm:p-5 rounded-xl sm:rounded-2xl border border-slate-200/90 shadow-2xs hover:shadow-md transition-all flex flex-col justify-between gap-3 min-w-0">
                            <!-- Top Row: Employee & Status Badge -->
                            <div class="flex items-start justify-between gap-2 min-w-0">
                                @if($att->employee)
                                    <div class="flex items-center gap-3 min-w-0">
                                        <img src="{{ $att->employee->avatar_url }}" alt="" class="w-10 h-10 rounded-xl object-cover ring-2 ring-slate-200 shadow-2xs shrink-0">
                                        <div class="min-w-0">
                                            <a href="{{ route('staff.employees.show', $att->employee) }}" class="font-black text-slate-900 hover:text-[#E4262A] block text-sm tracking-tight truncate">
                                                {{ $att->employee->full_name }}
                                            </a>
                                            <div class="flex items-center gap-1.5 text-[11px] text-slate-500 mt-0.5 font-mono truncate">
                                                <span>{{ $att->employee->employee_id }}</span>
                                                <span>&bull;</span>
                                                <span class="text-slate-600 font-medium font-sans truncate">{{ $att->employee->job_position }}</span>
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <span class="text-xs text-slate-400 italic">Unknown Employee</span>
                                @endif

                                <!-- Status Badge -->
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-black border shadow-2xs whitespace-nowrap shrink-0 {{ $badge['color'] }}">
                                    <x-icon name="{{ $badge['lucide_icon'] ?? 'calendar-check' }}" class="w-3.5 h-3.5 shrink-0" />
                                    <span>{{ $badge['label'] }}</span>
                                </span>
                            </div>

                            <!-- Middle Details: Shift, Check-In, Check-Out, Duration -->
                            <div class="grid grid-cols-2 gap-2 p-3 bg-slate-50 rounded-xl border border-slate-100 text-xs">
                                <div>
                                    <span class="text-[10px] uppercase font-bold text-slate-400 block mb-0.5">Assigned Shift</span>
                                    <span class="font-extrabold text-slate-800 flex items-center gap-1 truncate">
                                        @if($att->shift->type === 'night')
                                            <x-icon name="moon" class="w-3 h-3 text-indigo-600 shrink-0" />
                                        @else
                                            <x-icon name="sun" class="w-3 h-3 text-amber-500 shrink-0" />
                                        @endif
                                        <span class="truncate">{{ $att->shift->name }}</span>
                                    </span>
                                    <span class="text-[10px] font-mono text-slate-400 block mt-0.5">{{ $att->shift->formatted_start_time }} &rarr; {{ $att->shift->formatted_end_time }}</span>
                                </div>

                                <div>
                                    <span class="text-[10px] uppercase font-bold text-slate-400 block mb-0.5">Shift Date</span>
                                    <span class="font-bold text-slate-900 block font-mono">{{ $att->attendance_date->format('M d, Y') }}</span>
                                    <span class="text-[10px] text-slate-400 block">{{ $att->attendance_date->format('l') }}</span>
                                </div>

                                <div class="pt-2 border-t border-slate-200/60">
                                    <span class="text-[10px] uppercase font-bold text-slate-400 block mb-0.5">Check-In</span>
                                    @if($att->check_in)
                                        <span class="font-bold text-slate-800 font-mono">{{ $att->formatted_check_in }}</span>
                                        @if($att->late_minutes > 0)
                                            <span class="text-[10px] text-amber-700 font-bold block">+{{ $att->late_minutes }}m late</span>
                                        @endif
                                    @else
                                        <span class="text-slate-400 italic">No check-in</span>
                                    @endif
                                </div>

                                <div class="pt-2 border-t border-slate-200/60">
                                    <span class="text-[10px] uppercase font-bold text-slate-400 block mb-0.5">Check-Out & Hours</span>
                                    @if($att->check_out)
                                        <span class="font-bold text-slate-800 font-mono">{{ $att->formatted_check_out }}</span>
                                        <span class="text-[10px] text-slate-500 block font-bold">{{ $att->formatted_duration }}</span>
                                    @elseif($att->check_in)
                                        <span class="inline-flex items-center gap-1 text-emerald-700 font-bold text-[10px] bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                                            <span>In Progress</span>
                                        </span>
                                    @else
                                        <span class="text-slate-400">&mdash;</span>
                                    @endif
                                </div>
                            </div>

                            <!-- Footer Row: OT & Inspection Action -->
                            <div class="flex items-center justify-between pt-2 border-t border-slate-100 text-xs">
                                <div>
                                    @if($att->overtime_hours > 0)
                                        <span class="text-[11px] font-bold text-purple-700 bg-purple-50 px-2 py-0.5 rounded border border-purple-200">
                                            +{{ $att->overtime_hours }}h Overtime
                                        </span>
                                    @endif
                                </div>
                                <a href="{{ route('staff.attendance.show', $att) }}" class="inline-flex items-center gap-1 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold transition-all min-h-[36px]">
                                    <span>Inspect Details</span>
                                    <x-icon name="arrow-right" class="w-3.5 h-3.5 text-slate-500 shrink-0" />
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full py-12 text-center text-slate-400 text-xs">
                            <x-icon name="clipboard-list" class="w-10 h-10 mx-auto text-slate-300 mb-2" />
                            <p class="font-bold text-slate-700 text-sm">No attendance entries match your filters</p>
                            <p class="mt-1">Try switching the period or status filter to view other logs.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- 2. CONTAINED HORIZONTAL TABLE VIEW -->
            <div x-show="viewMode === 'table'" class="w-full">
                <!-- Mobile Swipe Hint -->
                <div class="sm:hidden px-4 py-2 bg-slate-50/90 border-b border-slate-100 flex items-center justify-between text-[11px] text-slate-400 font-medium">
                    <span>&larr; Swipe table horizontally &rarr;</span>
                    <span class="font-mono text-[10px]">8 Columns</span>
                </div>

                <div class="overflow-x-auto overscroll-x-contain pb-2 scrollbar-thin">
                    <table class="w-full min-w-[850px] text-left text-xs whitespace-nowrap">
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
                                            <img src="{{ $att->employee->avatar_url }}" alt="" class="w-9 h-9 rounded-xl object-cover ring-2 ring-slate-200 shadow-2xs shrink-0">
                                            <div>
                                                <a href="{{ route('staff.employees.show', $att->employee) }}" class="font-black text-slate-900 hover:text-[#E4262A] block text-xs tracking-tight">
                                                    {{ $att->employee->full_name }}
                                                </a>
                                                <div class="flex items-center gap-1.5 mt-0.5 overflow-hidden">
                                                    <span class="text-[10px] text-slate-400 font-semibold tabular-nums whitespace-nowrap shrink-0 max-w-[120px] truncate" title="{{ $att->employee->employee_id }}">{{ $att->employee->employee_id }}</span>
                                                    <span class="text-slate-300 shrink-0">&bull;</span>
                                                    <span class="text-[10px] font-bold text-slate-700 bg-slate-100 px-1.5 py-0.5 rounded border border-slate-200 whitespace-nowrap shrink-0 max-w-[110px] truncate" title="{{ $att->employee->job_position }}">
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
                                            <span class="inline-flex items-center gap-1.5 text-emerald-700 font-bold text-[11px] bg-emerald-50 px-2.5 py-1 rounded-full border border-emerald-200 shadow-2xs whitespace-nowrap shrink-0">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping shrink-0"></span>
                                                <span class="whitespace-nowrap">In&nbsp;progress</span>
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
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black border shadow-2xs whitespace-nowrap shrink-0 {{ $badge['color'] }}">
                                            <x-icon name="{{ $badge['lucide_icon'] ?? 'calendar-check' }}" class="w-3.5 h-3.5 shrink-0" />
                                            <span class="whitespace-nowrap">{!! str_replace(' ', '&nbsp;', $badge['label']) !!}</span>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-right align-middle">
                                        <a href="{{ route('staff.attendance.show', $att) }}" class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 hover:text-slate-900 text-xs font-bold transition-all shadow-2xs hover:scale-105 min-h-[32px]">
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
            </div>

            @if($filteredAttendance->hasPages())
                <div class="p-4 border-t border-slate-100 bg-slate-50/60">
                    {{ $filteredAttendance->links() }}
                </div>
            @endif
        </div>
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
                                position: window.innerWidth < 640 ? 'bottom' : 'right',
                                labels: {
                                    boxWidth: 8,
                                    padding: 8,
                                    usePointStyle: true,
                                    font: { family: 'Inter', weight: '600', size: 10 }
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
                                ticks: { precision: 0, font: { family: 'Inter', weight: '500', size: 10 } },
                                grid: { color: 'rgba(226, 232, 240, 0.6)' }
                            },
                            x: {
                                ticks: { font: { family: 'Inter', weight: '600', size: 10 } },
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
