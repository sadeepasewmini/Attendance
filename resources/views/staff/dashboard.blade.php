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
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs text-white/90 font-mono bg-black/20 border border-white/15 backdrop-blur-md">
                        <svg class="w-3.5 h-3.5 text-white/90" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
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
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <div>
                        <div id="liveClock" class="font-mono text-base sm:text-lg font-black tracking-widest text-white drop-shadow-sm">
                            {{ \Carbon\Carbon::now()->format('h:i:s A') }}
                        </div>
                        <div class="text-[10px] uppercase font-bold text-white/80 tracking-wider font-mono">
                            Sri Lanka Standard Time (UTC+5:30)
                        </div>
                    </div>
                </div>

                <!-- Shift Shortcut Buttons & Actions -->
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('staff.attendance.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-[#E4262A] text-xs font-black shadow-md shadow-black/10 transition-all duration-200 hover:scale-105 active:scale-95 border border-white/80 cursor-pointer">
                        <svg class="w-3.5 h-3.5 text-[#E4262A]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                        <span>All Attendance</span>
                    </a>
                    <a href="{{ route('staff.attendance.dayShift') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold border border-white/25 backdrop-blur-md transition-all duration-200 hover:scale-105">
                        <span class="text-sm">🌞</span>
                        <span>Day Shift</span>
                    </a>
                    <a href="{{ route('staff.attendance.nightShift') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold border border-white/25 backdrop-blur-md transition-all duration-200 hover:scale-105">
                        <span class="text-sm">🌙</span>
                        <span>Night Shift</span>
                    </a>
                    <a href="{{ route('staff.extra-work.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold border border-white/25 backdrop-blur-md transition-all duration-200 hover:scale-105">
                        <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        <span>Extra Work</span>
                    </a>
                    <a href="{{ route('staff.reports.monthly') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all duration-200 hover:border-white/40">
                        <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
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
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                </div>
            </div>
            <div class="mt-4">
                <div class="text-3xl sm:text-4xl font-black font-mono text-slate-900 tracking-tight">{{ $totalEmployees }}</div>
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
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <div class="mt-4">
                <div class="text-3xl sm:text-4xl font-black font-mono text-emerald-700 tracking-tight">{{ $presentCount }}</div>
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
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                </div>
            </div>
            <div class="mt-4">
                <div class="text-3xl sm:text-4xl font-black font-mono text-amber-700 tracking-tight">{{ $lateCount }}</div>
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
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <div class="mt-4">
                <div class="text-3xl sm:text-4xl font-black font-mono text-rose-700 tracking-tight">{{ $absentCount }}</div>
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
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                </div>
            </div>
            <div class="mt-4">
                <div class="text-3xl sm:text-4xl font-black font-mono text-amber-800 tracking-tight">{{ $dayShiftCount }}</div>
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
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                </div>
            </div>
            <div class="mt-4">
                <div class="text-3xl sm:text-4xl font-black font-mono text-indigo-800 tracking-tight">{{ $nightShiftCount }}</div>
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
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 absolute top-1 right-1 animate-ping"></span>
            </div>
            <div class="min-w-0">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Currently Active</p>
                <p class="text-lg font-black text-slate-900 font-mono mt-0.5">{{ $currentlyWorking }} <span class="text-xs font-bold text-emerald-700 font-sans">On Duty</span></p>
            </div>
        </div>

        <!-- Pulse 2: Punctuality Rate -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/90 shadow-xs flex items-center gap-3.5 hover:border-slate-300 transition-colors">
            <div class="w-11 h-11 rounded-2xl bg-red-50 text-[#E4262A] flex items-center justify-center shrink-0 border border-red-200">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div class="min-w-0">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Attendance Rate</p>
                <p class="text-lg font-black text-slate-900 font-mono mt-0.5">{{ $attendancePercentage }}%</p>
            </div>
        </div>

        <!-- Pulse 3: Pending Leaves -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/90 shadow-xs flex items-center gap-3.5 hover:border-slate-300 transition-colors">
            <div class="w-11 h-11 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0 border border-amber-200">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </div>
            <div class="min-w-0">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Pending Leaves</p>
                <p class="text-lg font-black text-slate-900 font-mono mt-0.5">{{ $pendingLeaves }} <span class="text-xs font-bold text-amber-700 font-sans">Awaiting</span></p>
            </div>
        </div>

        <!-- Pulse 4: Overtime -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/90 shadow-xs flex items-center gap-3.5 hover:border-slate-300 transition-colors">
            <div class="w-11 h-11 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center shrink-0 border border-purple-200">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div class="min-w-0">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Today's Overtime</p>
                <p class="text-lg font-black text-slate-900 font-mono mt-0.5">{{ $totalOvertimeHours }} <span class="text-xs font-bold text-purple-700 font-sans">Hours</span></p>
            </div>
        </div>

        <!-- Pulse 5: Active Shifts -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/90 shadow-xs flex items-center gap-3.5 hover:border-slate-300 transition-colors">
            <div class="w-11 h-11 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0 border border-indigo-200">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
            </div>
            <div class="min-w-0">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Shift Sync</p>
                <p class="text-lg font-black text-slate-900 font-mono mt-0.5">2 <span class="text-xs font-bold text-indigo-700 font-sans">Dual Shift</span></p>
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
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-mono font-bold bg-slate-100 text-slate-700 border border-slate-200">
                        <span>Active Month: <strong class="text-slate-900 font-sans">{{ $dashboardMonthlySummary['label'] }}</strong></span>
                    </span>
                    @if($dashboardMonthlySummary['month'] === \Carbon\Carbon::now()->format('Y-m'))
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200">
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
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                    </a>

                    <div class="px-2">
                        <input type="month" name="month" value="{{ $dashboardMonthlySummary['month'] }}" onchange="this.form.submit()" 
                               class="bg-transparent text-xs font-mono font-black text-slate-800 border-none focus:ring-0 cursor-pointer p-0 text-center">
                    </div>

                    <a href="{{ route('staff.dashboard', ['month' => $dashboardMonthlySummary['next_month']]) }}" 
                       class="p-1.5 rounded-xl text-slate-500 hover:text-slate-900 hover:bg-white transition-colors" title="Next Month">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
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
                    <div class="text-2xl sm:text-3xl font-black font-mono text-slate-900 tracking-tight">
                        {{ $dashboardMonthlySummary['days_worked'] }}
                        <span class="text-xs font-sans text-slate-500 font-semibold">shifts</span>
                    </div>
                    <div class="mt-2 flex items-center justify-between text-xs text-slate-500">
                        <span>Workforce Rate:</span>
                        <span class="font-bold font-mono text-slate-800">{{ $dashboardMonthlySummary['attendance_rate'] }}%</span>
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
                    <div class="text-2xl sm:text-3xl font-black font-mono text-slate-900 tracking-tight">
                        {{ number_format($dashboardMonthlySummary['office_hours'], 1) }}<span class="text-xs font-sans text-slate-500 font-semibold">h</span>
                    </div>
                    <div class="mt-2 flex items-center justify-between text-xs text-slate-500">
                        <span>Shift Overtime:</span>
                        <span class="font-bold font-mono text-purple-700">+{{ number_format($dashboardMonthlySummary['overtime_hours'], 1) }}h</span>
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
                    <div class="text-2xl sm:text-3xl font-black font-mono text-sky-800 tracking-tight">
                        +{{ number_format($dashboardMonthlySummary['extra_hours'], 1) }}<span class="text-xs font-sans text-sky-600 font-semibold">h</span>
                    </div>
                    <div class="mt-2 flex items-center justify-between text-xs text-sky-700">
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
                    <div class="text-2xl sm:text-3xl font-black font-mono text-[#E4262A] tracking-tight">
                        {{ number_format($dashboardMonthlySummary['grand_total_hours'], 1) }}<span class="text-xs font-sans text-rose-600 font-semibold">h</span>
                    </div>
                    <div class="mt-2 flex items-center justify-between text-xs text-slate-600">
                        <span>Punctuality:</span>
                        <span class="font-bold font-mono text-emerald-700">{{ $dashboardMonthlySummary['punctuality_rate'] }}% on-time</span>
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
                <span class="inline-flex items-center gap-1 font-mono text-emerald-700 font-bold">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    {{ $dashboardMonthlySummary['present_count'] }} Present
                </span>
                <span class="inline-flex items-center gap-1 font-mono text-amber-700 font-bold">
                    <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                    {{ $dashboardMonthlySummary['late_count'] }} Late
                </span>
                <span class="inline-flex items-center gap-1 font-mono text-rose-700 font-bold">
                    <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                    {{ $dashboardMonthlySummary['absent_count'] }} Absent
                </span>
                <span class="inline-flex items-center gap-1 font-mono text-sky-700 font-bold">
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
                    <svg class="w-4 h-4 text-[#E4262A]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                    <span>Monitoring Filter Controls</span>
                </h3>
                <p class="text-base font-black text-slate-900 mt-0.5 font-display">Showing records for: <span class="text-[#E4262A] font-mono">{{ $periodLabel }}</span></p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('staff.attendance.dayShift') }}" class="px-4 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-bold transition-all shadow-2xs">
                    🌞 Day Shift Only
                </a>
                <a href="{{ route('staff.attendance.nightShift') }}" class="px-4 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-800 border border-indigo-200 text-xs font-bold transition-all shadow-2xs">
                    🌙 Night Shift Only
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
            <a href="{{ route('staff.dashboard', array_merge(request()->query(), ['status' => 'present'])) }}" class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all {{ $statusFilter === 'present' ? 'bg-emerald-600 text-white shadow-md shadow-emerald-500/30' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">🟢 Present</a>
            <a href="{{ route('staff.dashboard', array_merge(request()->query(), ['status' => 'late'])) }}" class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all {{ $statusFilter === 'late' ? 'bg-amber-600 text-white shadow-md shadow-amber-500/30' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">🟠 Late</a>
            <a href="{{ route('staff.dashboard', array_merge(request()->query(), ['status' => 'absent'])) }}" class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all {{ $statusFilter === 'absent' ? 'bg-rose-600 text-white shadow-md shadow-rose-500/30' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">🔴 Absent</a>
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
            <span class="text-xs font-mono font-bold text-slate-700 bg-slate-100 px-3.5 py-1.5 rounded-full border border-slate-200 shadow-2xs">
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
                            <td class="px-6 py-4 font-mono font-black text-slate-900 align-middle">
                                <div>{{ $att->attendance_date->format('M d, Y') }}</div>
                                <span class="text-[10px] text-slate-400 font-sans font-semibold">{{ $att->attendance_date->format('l') }}</span>
                            </td>
                            <td class="px-6 py-4 align-middle">
                                <div class="flex items-center gap-3">
                                    <img src="{{ $att->employee->avatar_url }}" alt="" class="w-9 h-9 rounded-xl object-cover ring-2 ring-slate-200 shadow-2xs">
                                    <div>
                                        <a href="{{ route('staff.employees.show', $att->employee) }}" class="font-black text-slate-900 hover:text-[#E4262A] block text-xs tracking-tight">
                                            {{ $att->employee->full_name }}
                                        </a>
                                        <div class="flex items-center gap-1.5 mt-0.5">
                                            <span class="text-[10px] text-slate-400 font-mono font-bold">{{ $att->employee->employee_id }}</span>
                                            <span class="text-slate-300">&bull;</span>
                                            <span class="text-[10px] font-bold text-slate-700 bg-slate-100 px-1.5 py-0.5 rounded border border-slate-200">
                                                {{ $att->employee->job_position }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 align-middle">
                                <span class="font-extrabold text-slate-800 block">{{ $att->shift->type === 'night' ? '🌙' : '🌞' }} {{ $att->shift->name }}</span>
                                <span class="block text-[10px] text-slate-400 font-mono mt-0.5">{{ $att->shift->formatted_start_time }} &rarr; {{ $att->shift->formatted_end_time }}</span>
                            </td>
                            <td class="px-6 py-4 font-mono align-middle">
                                @if($att->check_in)
                                    <div class="font-black text-slate-800">{{ $att->formatted_check_in }}</div>
                                    @if($att->late_minutes > 0)
                                        <span class="text-[10px] text-amber-700 bg-amber-50 px-1.5 py-0.5 rounded font-black border border-amber-200 block mt-0.5 w-fit">+{{ $att->late_minutes }}m late</span>
                                    @endif
                                @else
                                    <span class="text-slate-400 italic">No check-in</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 font-mono align-middle">
                                @if($att->check_out)
                                    <div class="font-black text-slate-800">{{ $att->formatted_check_out }}</div>
                                @elseif($att->check_in)
                                    <span class="inline-flex items-center gap-1.5 text-emerald-700 font-bold text-[11px] bg-emerald-50 px-2.5 py-1 rounded-full border border-emerald-200 shadow-2xs">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                                        In progress
                                    </span>
                                @else
                                    <span class="text-slate-400 font-sans">&mdash;</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 font-mono font-black text-slate-900 text-center align-middle">
                                <div>{{ $att->formatted_duration }}</div>
                                @if($att->overtime_hours > 0)
                                    <span class="text-[10px] font-black text-purple-700 bg-purple-50 px-1.5 py-0.5 rounded border border-purple-200 block mt-0.5">+{{ $att->overtime_hours }}h OT</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center align-middle">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black border shadow-2xs {{ $badge['color'] }}">
                                    <span>{{ $badge['icon'] }}</span>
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
                                        📋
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
                                    font: { family: 'Plus Jakarta Sans', weight: '700', size: 11 }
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

        });
    </script>
    @endpush
</x-app-layout>
