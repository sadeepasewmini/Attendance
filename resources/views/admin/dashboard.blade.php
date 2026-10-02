<x-app-layout>
    <x-slot name="header">Executive Attendance & Live Operations Center</x-slot>

    <!-- EXECUTIVE COMMAND HERO BANNER -->
    <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 rounded-3xl p-6 sm:p-8 text-white shadow-2xl border border-slate-800/80 relative overflow-hidden">
        <!-- Ambient decorative glow -->
        <div class="absolute -top-24 -right-24 w-96 h-96 bg-brand-500/20 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-24 -left-24 w-80 h-80 bg-emerald-500/15 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-full h-full bg-[radial-gradient(#334155_1px,transparent_1px)] [background-size:16px_16px] opacity-15 pointer-events-none"></div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            
            <!-- Left Info & Branding -->
            <div class="space-y-3">
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-[11px] font-black tracking-wider uppercase bg-emerald-500/15 text-emerald-300 border border-emerald-500/30 shadow-xs">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                        Live Operations Command
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs text-slate-300 font-mono bg-white/5 border border-white/10">
                        <svg class="w-3.5 h-3.5 text-brand-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span>Shift Date: <strong class="text-white font-sans">{{ \Carbon\Carbon::parse($todayDateStr)->format('l, F d, Y') }}</strong></span>
                    </span>
                </div>

                <h2 class="text-2xl sm:text-3xl lg:text-4xl font-black tracking-tight text-white flex flex-wrap items-center gap-2 font-display">
                    <span>Admin Analytics</span>
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-brand-400 via-indigo-300 to-sky-400">&bull; Live Command Matrix</span>
                </h2>
                
                <p class="text-xs sm:text-sm text-slate-300/90 max-w-2xl leading-relaxed">
                    Real-time workforce monitoring, dual-shift synchronization (Day 09:00–17:00 & Night 20:00–05:00), overtime ledger, and attendance governance.
                </p>
            </div>

            <!-- Right Digital Clock & Quick Actions -->
            <div class="flex flex-col sm:flex-row lg:flex-col items-start lg:items-end gap-3.5">
                
                <!-- Live Digital Clock Widget -->
                <div class="px-5 py-3 rounded-2xl bg-white/10 backdrop-blur-xl border border-white/15 shadow-xl flex items-center gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center border border-emerald-500/30 text-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <div>
                        <div id="liveClock" class="font-mono text-lg font-black tracking-widest text-emerald-300 drop-shadow-sm">
                            {{ \Carbon\Carbon::now()->format('h:i:s A') }}
                        </div>
                        <div class="text-[10px] uppercase font-bold text-slate-300 tracking-wider">
                            Sri Lanka Standard Time (UTC+5:30)
                        </div>
                    </div>
                </div>

                <!-- Action Button Group -->
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('admin.attendance.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-brand-600 via-indigo-600 to-brand-700 hover:from-brand-500 hover:to-indigo-500 text-white text-xs font-bold shadow-lg shadow-brand-600/30 transition-all duration-200 hover:scale-105 active:scale-95 border border-white/10">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>Add Attendance</span>
                    </a>
                    <a href="{{ route('admin.reports.monthly') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-semibold backdrop-blur-md border border-white/15 transition-all duration-200 hover:border-white/30">
                        <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                        <span>Monthly Summary</span>
                    </a>
                    <a href="{{ route('admin.reports.export', ['type' => 'attendance']) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-semibold backdrop-blur-md border border-white/15 transition-all duration-200 hover:border-white/30" title="Export Current Attendance CSV">
                        <svg class="w-4 h-4 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        <span>Export CSV</span>
                    </a>
                </div>

            </div>

        </div>
    </div>

    <!-- PRIMARY 6-PILLAR KPI STATS -->
    <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
        
        <!-- CARD 1: Total Staff -->
        <div class="bg-white rounded-3xl p-5 border border-slate-200/90 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 relative overflow-hidden group">
            <div class="absolute top-0 inset-x-0 h-1.5 bg-gradient-to-r from-slate-700 to-slate-900"></div>
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Total Staff</span>
                <div class="w-10 h-10 rounded-2xl bg-slate-100 flex items-center justify-center text-slate-700 group-hover:scale-110 transition-transform">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                </div>
            </div>
            <div class="mt-4">
                <div class="text-3xl font-black font-mono text-slate-900 tracking-tight">{{ $totalEmployees }}</div>
                <div class="mt-1 flex items-center justify-between text-[11px]">
                    <span class="text-slate-400">Headcount</span>
                    <span class="font-bold text-slate-600 bg-slate-100 px-2 py-0.5 rounded-full">100% Active</span>
                </div>
            </div>
        </div>

        <!-- CARD 2: Present Today -->
        <div class="bg-white rounded-3xl p-5 border border-emerald-200/90 shadow-sm hover:shadow-xl hover:shadow-emerald-500/10 hover:-translate-y-1 transition-all duration-300 relative overflow-hidden group">
            <div class="absolute top-0 inset-x-0 h-1.5 bg-gradient-to-r from-emerald-500 to-teal-400"></div>
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-700">Present</span>
                <div class="w-10 h-10 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center group-hover:scale-110 transition-transform">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <div class="mt-4">
                <div class="text-3xl font-black font-mono text-emerald-700 tracking-tight">{{ $presentToday }}</div>
                <div class="mt-1 flex items-center justify-between text-[11px]">
                    <span class="text-emerald-600/80">On-Time</span>
                    <span class="font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-100">Within grace</span>
                </div>
            </div>
        </div>

        <!-- CARD 3: Late Arrivals -->
        <div class="bg-white rounded-3xl p-5 border border-amber-200/90 shadow-sm hover:shadow-xl hover:shadow-amber-500/10 hover:-translate-y-1 transition-all duration-300 relative overflow-hidden group">
            <div class="absolute top-0 inset-x-0 h-1.5 bg-gradient-to-r from-amber-500 to-orange-400"></div>
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-amber-700">Late</span>
                <div class="w-10 h-10 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center group-hover:scale-110 transition-transform">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                </div>
            </div>
            <div class="mt-4">
                <div class="text-3xl font-black font-mono text-amber-700 tracking-tight">{{ $lateToday }}</div>
                <div class="mt-1 flex items-center justify-between text-[11px]">
                    <span class="text-amber-600/80">Past Grace</span>
                    <span class="font-bold text-amber-800 bg-amber-50 px-2 py-0.5 rounded-full border border-amber-200">Flagged</span>
                </div>
            </div>
        </div>

        <!-- CARD 4: Absent Workers -->
        <div class="bg-white rounded-3xl p-5 border border-rose-200/90 shadow-sm hover:shadow-xl hover:shadow-rose-500/10 hover:-translate-y-1 transition-all duration-300 relative overflow-hidden group">
            <div class="absolute top-0 inset-x-0 h-1.5 bg-gradient-to-r from-rose-500 to-red-600"></div>
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-rose-700">Absent</span>
                <div class="w-10 h-10 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center group-hover:scale-110 transition-transform">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <div class="mt-4">
                <div class="text-3xl font-black font-mono text-rose-700 tracking-tight">{{ $absentToday }}</div>
                <div class="mt-1 flex items-center justify-between text-[11px]">
                    <span class="text-rose-600/80">Unexcused</span>
                    <span class="font-bold text-rose-700 bg-rose-50 px-2 py-0.5 rounded-full border border-rose-100">0.0 hrs</span>
                </div>
            </div>
        </div>

        <!-- CARD 5: Day Shift -->
        <div class="bg-white rounded-3xl p-5 border border-amber-200/90 shadow-sm hover:shadow-xl hover:shadow-amber-500/10 hover:-translate-y-1 transition-all duration-300 relative overflow-hidden group">
            <div class="absolute top-0 inset-x-0 h-1.5 bg-gradient-to-r from-yellow-400 to-amber-500"></div>
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-yellow-800">Day Shift</span>
                <div class="w-10 h-10 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center group-hover:scale-110 transition-transform">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                </div>
            </div>
            <div class="mt-4">
                <div class="text-3xl font-black font-mono text-yellow-700 tracking-tight">{{ $dayShiftEmployees }}</div>
                <div class="mt-1 flex items-center justify-between text-[11px]">
                    <span class="text-yellow-700/80">Active Roster</span>
                    <span class="font-bold text-yellow-800 bg-yellow-50 px-2 py-0.5 rounded-full border border-yellow-200">09:00 - 17:00</span>
                </div>
            </div>
        </div>

        <!-- CARD 6: Night Shift -->
        <div class="bg-white rounded-3xl p-5 border border-indigo-200/90 shadow-sm hover:shadow-xl hover:shadow-indigo-500/10 hover:-translate-y-1 transition-all duration-300 relative overflow-hidden group">
            <div class="absolute top-0 inset-x-0 h-1.5 bg-gradient-to-r from-indigo-500 to-violet-600"></div>
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-indigo-800">Night Shift</span>
                <div class="w-10 h-10 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center group-hover:scale-110 transition-transform">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                </div>
            </div>
            <div class="mt-4">
                <div class="text-3xl font-black font-mono text-indigo-700 tracking-tight">{{ $nightShiftEmployees }}</div>
                <div class="mt-1 flex items-center justify-between text-[11px]">
                    <span class="text-indigo-700/80">Overnight</span>
                    <span class="font-bold text-indigo-800 bg-indigo-50 px-2 py-0.5 rounded-full border border-indigo-200">20:00 - 05:00</span>
                </div>
            </div>
        </div>

    </div>

    <!-- SECONDARY OPERATIONAL PULSE BENTO STRIP -->
    <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-5 gap-4">
        
        <!-- Pulse 1: Currently Active -->
        <div class="bg-white p-4.5 rounded-3xl border border-slate-200/90 shadow-sm flex items-center gap-3.5 hover:border-emerald-300 transition-colors">
            <div class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 relative border border-emerald-100">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 absolute top-1 right-1 animate-ping"></span>
            </div>
            <div class="min-w-0">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Currently Active</p>
                <p class="text-lg font-black text-slate-900 font-mono mt-0.5">{{ $currentlyWorking }} <span class="text-xs font-bold text-emerald-600 font-sans">On Duty</span></p>
            </div>
        </div>

        <!-- Pulse 2: Work Hours Logged -->
        <div class="bg-white p-4.5 rounded-3xl border border-slate-200/90 shadow-sm flex items-center gap-3.5 hover:border-blue-300 transition-colors">
            <div class="w-11 h-11 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0 border border-blue-100">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div class="min-w-0">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Total Hours Today</p>
                <p class="text-lg font-black text-slate-900 font-mono mt-0.5">{{ number_format($totalWorkingHours, 1) }} <span class="text-xs font-semibold text-slate-500 font-sans">Hours</span></p>
            </div>
        </div>

        <!-- Pulse 3: Overtime Volume -->
        <div class="bg-white p-4.5 rounded-3xl border border-slate-200/90 shadow-sm flex items-center gap-3.5 hover:border-purple-300 transition-colors">
            <div class="w-11 h-11 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center shrink-0 border border-purple-100">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div class="min-w-0">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Overtime Volume</p>
                <p class="text-lg font-black text-purple-700 font-mono mt-0.5">{{ number_format($totalOvertimeHours, 1) }} <span class="text-xs font-semibold text-purple-500 font-sans">hrs OT</span></p>
            </div>
        </div>

        <!-- Pulse 4: Pending Leaves -->
        <div class="bg-white p-4.5 rounded-3xl border border-slate-200/90 shadow-sm flex items-center gap-3.5 hover:border-amber-300 transition-colors">
            <div class="w-11 h-11 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0 border border-amber-100">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </div>
            <div class="min-w-0">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Pending Leaves</p>
                <a href="{{ route('admin.leave.index') }}" class="text-lg font-black text-slate-900 font-mono mt-0.5 hover:text-amber-600 block">
                    {{ $pendingLeaves }} <span class="text-xs font-bold text-amber-600 font-sans">Pending &rarr;</span>
                </a>
            </div>
        </div>

        <!-- Pulse 5: Attendance Rate -->
        <div class="bg-white p-4.5 rounded-3xl border border-slate-200/90 shadow-sm flex items-center gap-3.5 hover:border-emerald-300 transition-colors">
            <div class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 border border-emerald-100">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Attendance Rate</p>
                <div class="flex items-center justify-between mt-0.5">
                    <span class="text-lg font-black text-emerald-600 font-mono">{{ $attendancePercentage }}%</span>
                    <span class="text-[10px] text-slate-400 font-bold">Today</span>
                </div>
                <div class="w-full bg-slate-100 rounded-full h-1.5 mt-1 overflow-hidden">
                    <div class="bg-gradient-to-r from-emerald-500 to-teal-400 h-1.5 rounded-full" style="width: {{ min(100, $attendancePercentage) }}%"></div>
                </div>
            </div>
        </div>

    </div>

    <!-- ANALYTICS STUDIO: 4 INTERACTIVE CHARTS -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        
        <!-- CHART 1: Attendance Trajectory (7 Days) -->
        <div class="bg-white p-6 rounded-3xl border border-slate-200/90 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider flex items-center gap-2">
                        <span>Attendance Trajectory</span>
                        <span class="text-xs font-normal text-slate-400">&bull; Last 7 Days</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">Daily trend breakdown across Present, Late, and Absent workforce</p>
                </div>
                <div class="flex items-center gap-1.5 text-[11px] font-bold text-slate-600 bg-slate-100 px-3 py-1 rounded-full border border-slate-200">
                    <span>Daily Volume</span>
                </div>
            </div>
            <div class="h-64 relative">
                <canvas id="attendanceTrendChart"></canvas>
            </div>
        </div>

        <!-- CHART 2: Day vs Night Shift Distribution -->
        <div class="bg-white p-6 rounded-3xl border border-slate-200/90 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider flex items-center gap-2">
                        <span>Day vs Night Shift Volume</span>
                        <span class="text-xs font-normal text-slate-400">&bull; Rotations</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">Completed attendance records across Daytime and Overnight shifts</p>
                </div>
                <div class="flex items-center gap-1.5 text-[11px] font-bold text-indigo-700 bg-indigo-50 px-3 py-1 rounded-full border border-indigo-100">
                    <span>7-Day Total</span>
                </div>
            </div>
            <div class="h-64 flex items-center justify-center relative">
                <canvas id="dayNightChart"></canvas>
            </div>
        </div>

        <!-- CHART 3: Today's Status Ratio (Doughnut) -->
        <div class="bg-white p-6 rounded-3xl border border-slate-200/90 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider flex items-center gap-2">
                        <span>Today's Status Ratio</span>
                        <span class="text-xs font-normal text-slate-400">&bull; Live</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">Proportional breakdown of present, late, absent, and on-leave</p>
                </div>
                <div class="flex items-center gap-1.5 text-[11px] font-bold text-emerald-700 bg-emerald-50 px-3 py-1 rounded-full border border-emerald-100">
                    <span>Live Today</span>
                </div>
            </div>
            <div class="h-64 flex items-center justify-center relative">
                <canvas id="statusPieChart"></canvas>
            </div>
        </div>

        <!-- CHART 4: Overtime Accrual Trajectory -->
        <div class="bg-white p-6 rounded-3xl border border-slate-200/90 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider flex items-center gap-2">
                        <span>Overtime Accrual</span>
                        <span class="text-xs font-normal text-slate-400">&bull; Hours</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">Approved overtime hours logged past scheduled shift end</p>
                </div>
                <div class="flex items-center gap-1.5 text-[11px] font-bold text-purple-700 bg-purple-50 px-3 py-1 rounded-full border border-purple-100">
                    <span>Approved OT</span>
                </div>
            </div>
            <div class="h-64 relative">
                <canvas id="overtimeChart"></canvas>
            </div>
        </div>

    </div>

    <!-- LIVE ATTENDANCE MONITOR TABLE -->
    <div class="bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden">
        
        <!-- Table Header & Interactive Control Toolbar -->
        <div class="p-6 border-b border-slate-200 bg-gradient-to-r from-slate-50/90 via-white to-slate-50/90 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    <h3 class="text-base font-black text-slate-900 tracking-tight font-display">Today's Live Attendance Records</h3>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">
                    Real-time check-in, check-out, duration, and shift execution for <span class="font-bold text-slate-800">{{ \Carbon\Carbon::parse($todayDateStr)->format('F d, Y') }} ({{ \Carbon\Carbon::parse($todayDateStr)->format('l') }})</span>
                    @if($isWeekend ?? \Carbon\Carbon::parse($todayDateStr)->isWeekend())
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-black bg-slate-100 text-slate-700 border border-slate-300 ml-1.5 shadow-2xs">
                            ⚪ Non-Working Weekend
                        </span>
                    @endif
                </p>
            </div>

            <!-- Filters Toolbar -->
            <form action="{{ route('admin.dashboard') }}" method="GET" class="flex flex-wrap items-center gap-2">
                
                <!-- Date Picker -->
                <div class="relative">
                    <input type="date" name="date" value="{{ $todayDateStr }}" onchange="this.form.submit()" title="Filter by date" class="px-3.5 py-2 bg-white border border-slate-300 rounded-xl text-xs font-bold text-slate-700 shadow-xs focus:outline-none focus:ring-2 focus:ring-brand-500">
                </div>

                <!-- Status Dropdown -->
                <select name="status" onchange="this.form.submit()" class="px-3.5 py-2 bg-white border border-slate-300 rounded-xl text-xs font-bold text-slate-700 shadow-xs focus:outline-none focus:ring-2 focus:ring-brand-500">
                    <option value="">All Statuses</option>
                    <option value="present" {{ request('status') === 'present' ? 'selected' : '' }}>🟢 Present</option>
                    <option value="late" {{ request('status') === 'late' ? 'selected' : '' }}>🟠 Late</option>
                    <option value="absent" {{ request('status') === 'absent' ? 'selected' : '' }}>🔴 Absent</option>
                    <option value="half_day" {{ request('status') === 'half_day' ? 'selected' : '' }}>🟡 Half Day</option>
                    <option value="leave" {{ request('status') === 'leave' ? 'selected' : '' }}>🔵 Leave</option>
                    <option value="off_day" {{ request('status') === 'off_day' ? 'selected' : '' }}>⚪ Weekend Off</option>
                </select>

                <!-- Shift Dropdown -->
                <select name="shift_id" onchange="this.form.submit()" class="px-3.5 py-2 bg-white border border-slate-300 rounded-xl text-xs font-bold text-slate-700 shadow-xs focus:outline-none focus:ring-2 focus:ring-brand-500">
                    <option value="">All Shifts</option>
                    @foreach($shifts as $s)
                        <option value="{{ $s->id }}" {{ request('shift_id') == $s->id ? 'selected' : '' }}>
                            {{ $s->type === 'night' ? '🌙' : '🌞' }} {{ $s->name }}
                        </option>
                    @endforeach
                </select>

                @if(request('status') || request('shift_id') || (request('date') && request('date') !== \Carbon\Carbon::today()->toDateString()))
                    <a href="{{ route('admin.dashboard') }}" class="px-3 py-2 text-slate-600 hover:text-slate-900 text-xs font-bold bg-slate-100 hover:bg-slate-200 rounded-xl transition-colors shadow-2xs">
                        ✕ Reset
                    </a>
                @endif
            </form>
        </div>

        <!-- Table View -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/90 text-slate-500 font-extrabold uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="px-6 py-4 text-left align-middle">Employee & Role</th>
                        <th class="px-6 py-4 text-left align-middle">In Time</th>
                        <th class="px-6 py-4 text-left align-middle">Out Time</th>
                        <th class="px-4 py-4 text-center align-middle">Day</th>
                        <th class="px-4 py-4 text-center align-middle">Night</th>
                        <th class="px-6 py-4 text-center align-middle">Duration</th>
                        <th class="px-6 py-4 text-center align-middle">Status</th>
                        <th class="px-6 py-4 text-right align-middle">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentAttendance as $att)
                        @php $badge = $att->status_badge; @endphp
                        <tr class="hover:bg-slate-50/80 transition-colors group">
                            
                            <!-- Employee Column -->
                            <td class="px-6 py-4 align-middle">
                                <div class="flex items-center gap-3">
                                    <div class="relative shrink-0">
                                        <img src="{{ $att->employee->avatar_url }}" alt="{{ $att->employee->full_name }}" class="w-10 h-10 rounded-2xl object-cover ring-2 ring-slate-200 shadow-xs group-hover:ring-brand-400 transition-all">
                                        <span class="w-2.5 h-2.5 rounded-full absolute -bottom-0.5 -right-0.5 {{ $att->check_in && !$att->check_out ? 'bg-emerald-500 ring-2 ring-white animate-pulse' : ($att->check_out ? 'bg-indigo-400 ring-2 ring-white' : 'bg-slate-300 ring-2 ring-white') }}"></span>
                                    </div>
                                    <div>
                                        <a href="{{ route('admin.employees.show', $att->employee) }}" class="font-black text-slate-900 hover:text-brand-600 block text-xs tracking-tight">
                                            {{ $att->employee->full_name }}
                                        </a>
                                        <div class="flex items-center gap-1.5 mt-0.5">
                                            <span class="text-[10px] text-slate-400 font-mono font-bold">{{ $att->employee->employee_id }}</span>
                                            <span class="text-slate-300">&bull;</span>
                                            <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-md {{ $att->employee->job_position === 'Fullstack Dev' ? 'bg-indigo-50 text-indigo-700 border border-indigo-200/60' : 'bg-sky-50 text-sky-700 border border-sky-200/60' }}">
                                                {{ $att->employee->job_position }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <!-- In Time -->
                            <td class="px-6 py-4 font-mono align-middle">
                                @if($att->check_in)
                                    <div class="font-black text-slate-800 text-xs">{{ $att->formatted_check_in }}</div>
                                    @if($att->late_minutes > 0)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-amber-50 text-amber-700 border border-amber-200/80 mt-0.5">
                                            <span>⚠️</span>
                                            <span>+{{ $att->late_minutes }}m late</span>
                                        </span>
                                    @else
                                        <span class="text-[10px] text-emerald-600 font-bold block mt-0.5">On time</span>
                                    @endif
                                @else
                                    <span class="text-slate-400 italic">No check-in</span>
                                @endif
                            </td>

                            <!-- Out Time -->
                            <td class="px-6 py-4 font-mono align-middle">
                                @if($att->check_out)
                                    <div class="font-black text-slate-800 text-xs">{{ $att->formatted_check_out }}</div>
                                    @if($att->early_departure_minutes > 0)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-rose-50 text-rose-700 border border-rose-200/80 mt-0.5">
                                            -{{ $att->early_departure_minutes }}m early
                                        </span>
                                    @endif
                                @else
                                    @if($att->check_in)
                                        <span class="inline-flex items-center gap-1.5 text-emerald-700 font-black text-[11px] bg-emerald-50 px-2.5 py-1 rounded-full border border-emerald-200/80 shadow-2xs">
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
                                @if($att->shift->type === 'day' && $att->check_out)
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-xl bg-emerald-600 text-white font-black text-xs shadow-sm" title="Day Shift (Completed)">✓</span>
                                @elseif($att->shift->type === 'day' && $att->check_in)
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-xl border-2 border-emerald-500 bg-emerald-50 text-emerald-700 font-black text-[11px]" title="Day Shift (In Progress)">●</span>
                                @else
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-xl border border-slate-200 bg-slate-50 text-slate-300 font-mono text-xs">☐</span>
                                @endif
                            </td>

                            <!-- Night Checkbox Column -->
                            <td class="px-4 py-4 text-center align-middle">
                                @if($att->shift->type === 'night' && $att->check_out)
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-xl bg-indigo-600 text-white font-black text-xs shadow-sm" title="Night Shift (Completed)">✓</span>
                                @elseif($att->shift->type === 'night' && $att->check_in)
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-xl border-2 border-indigo-500 bg-indigo-50 text-indigo-700 font-black text-[11px]" title="Night Shift (In Progress)">●</span>
                                @else
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-xl border border-slate-200 bg-slate-50 text-slate-300 font-mono text-xs">☐</span>
                                @endif
                            </td>

                            <!-- Duration & Overtime -->
                            <td class="px-6 py-4 font-mono text-center align-middle">
                                <div class="font-black text-slate-900 text-xs">{{ $att->check_in ? $att->formatted_duration : '—' }}</div>
                                @if($att->overtime_hours > 0)
                                     <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-black text-purple-700 bg-purple-50 border border-purple-200 mt-0.5">
                                         +{{ $att->overtime_hours }}h OT
                                     </span>
                                @endif
                            </td>

                            <!-- Status Badge -->
                            <td class="px-6 py-4 text-center align-middle">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black border shadow-2xs {{ $badge['color'] }}">
                                    <span>{{ $badge['icon'] }}</span>
                                    <span>{{ $badge['label'] }}</span>
                                </span>
                            </td>

                            <!-- Actions -->
                            <td class="px-6 py-4 text-right align-middle">
                                <div class="flex items-center justify-end gap-1.5">
                                    
                                    <!-- Clock Out Action -->
                                    @if($att->check_in && !$att->check_out)
                                        <form action="{{ route('admin.attendance.quickClock') }}" method="POST" class="inline" onsubmit="return confirm('Punch out {{ $att->employee->full_name }} now?');">
                                            @csrf
                                            <input type="hidden" name="employee_id" value="{{ $att->employee_id }}">
                                            <input type="hidden" name="attendance_id" value="{{ $att->id }}">
                                            <input type="hidden" name="action" value="clock_out">
                                            <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-gradient-to-r from-rose-50 to-rose-100 hover:from-rose-100 hover:to-rose-200 text-rose-700 font-black text-[11px] border border-rose-300/80 shadow-2xs transition-all hover:scale-105 cursor-pointer" title="Admin Punch Out">
                                                Punch Out
                                            </button>
                                        </form>

                                    <!-- On Approved Leave -->
                                    @elseif(!$att->check_in && $att->status === 'leave')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 font-bold text-[11px] border border-blue-200">
                                            On Leave
                                        </span>

                                    <!-- Weekend Off -->
                                    @elseif(!$att->check_in && $att->status === 'off_day')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600 font-bold text-[11px] border border-slate-200" title="Non-working weekend day">
                                            Weekend Off
                                        </span>

                                    <!-- Clock In Action -->
                                    @elseif(!$att->check_in)
                                        <form action="{{ route('admin.attendance.quickClock') }}" method="POST" class="inline">
                                            @csrf
                                            <input type="hidden" name="employee_id" value="{{ $att->employee_id }}">
                                            <input type="hidden" name="attendance_id" value="{{ $att->id }}">
                                            <input type="hidden" name="action" value="clock_in">
                                            <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-gradient-to-r from-emerald-50 to-emerald-100 hover:from-emerald-100 hover:to-emerald-200 text-emerald-700 font-black text-[11px] border border-emerald-300/80 shadow-2xs transition-all hover:scale-105 cursor-pointer" title="Admin Punch In">
                                                Punch In
                                            </button>
                                        </form>

                                    <!-- Undo Accidental Punch Out Action -->
                                    @elseif($att->check_in && $att->check_out)
                                        <form action="{{ route('admin.attendance.quickClock') }}" method="POST" class="inline" onsubmit="return confirm('Undo punch-out for {{ $att->employee->full_name }} and restore their active shift?');">
                                            @csrf
                                            <input type="hidden" name="employee_id" value="{{ $att->employee_id }}">
                                            <input type="hidden" name="attendance_id" value="{{ $att->id }}">
                                            <input type="hidden" name="action" value="undo_clock_out">
                                            <button type="submit" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-gradient-to-r from-amber-50 to-amber-100 hover:from-amber-100 hover:to-amber-200 text-amber-800 font-black text-[11px] border border-amber-300/80 shadow-2xs transition-all hover:scale-105 cursor-pointer" title="Accidental punch out? Click to undo and restore shift in progress">
                                                <svg class="w-3.5 h-3.5 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a5 5 0 015 5v2M3 10l6-6m-6 6l6 6"/></svg>
                                                <span>Undo Punch Out</span>
                                            </button>
                                        </form>
                                    @endif

                                    <!-- Edit Record -->
                                    <a href="{{ route('admin.attendance.edit', $att) }}" class="p-2 text-slate-400 hover:text-brand-600 hover:bg-slate-100 rounded-xl transition-colors" title="Edit Record">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                    </a>

                                    <!-- Delete Record -->
                                    <form action="{{ route('admin.attendance.destroy', $att) }}" method="POST" onsubmit="return confirm('Delete this attendance record?');" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-xl transition-colors cursor-pointer" title="Delete Record">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </form>

                                </div>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-slate-400 text-xs">
                                <div class="max-w-xs mx-auto space-y-2">
                                    <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto text-xl">
                                        📋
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
            <div class="p-4 border-t border-slate-100 bg-slate-50/60">
                {{ $recentAttendance->links() }}
            </div>
        @endif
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
                gradPresent.addColorStop(0, 'rgba(16, 185, 129, 0.35)');
                gradPresent.addColorStop(1, 'rgba(16, 185, 129, 0.00)');

                const gradLate = ctx.createLinearGradient(0, 0, 0, 260);
                gradLate.addColorStop(0, 'rgba(245, 158, 11, 0.35)');
                gradLate.addColorStop(1, 'rgba(245, 158, 11, 0.00)');

                const gradAbsent = ctx.createLinearGradient(0, 0, 0, 260);
                gradAbsent.addColorStop(0, 'rgba(244, 63, 94, 0.35)');
                gradAbsent.addColorStop(1, 'rgba(244, 63, 94, 0.00)');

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
                                borderColor: '#f43f5e',
                                backgroundColor: gradAbsent,
                                borderWidth: 3,
                                pointBackgroundColor: '#f43f5e',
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
                                    font: { family: 'Plus Jakarta Sans', weight: '700', size: 11 }
                                }
                            },
                            tooltip: {
                                backgroundColor: '#0f172a',
                                titleFont: { family: 'Plus Jakarta Sans', weight: 'bold' },
                                bodyFont: { family: 'Plus Jakarta Sans' },
                                padding: 12,
                                cornerRadius: 12
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: { precision: 0, font: { family: 'Plus Jakarta Sans', weight: '600' } },
                                grid: { color: 'rgba(226, 232, 240, 0.6)' }
                            },
                            x: {
                                ticks: { font: { family: 'Plus Jakarta Sans', size: 10, weight: '600' } },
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
                            backgroundColor: ['#10b981', '#f59e0b', '#f43f5e', '#3b82f6', '#eab308'],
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
                                ticks: { font: { family: 'Plus Jakarta Sans', size: 10, weight: '600' } },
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
