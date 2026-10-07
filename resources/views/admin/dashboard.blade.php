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
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs text-white/90 font-mono bg-black/20 border border-white/15 backdrop-blur-md">
                        <svg class="w-3.5 h-3.5 text-white/90" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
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

                <!-- Action Button Group -->
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('admin.attendance.create') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-[#E4262A] text-xs font-black shadow-md shadow-black/10 transition-all duration-200 hover:scale-105 active:scale-95 border border-white/80 cursor-pointer">
                        <svg class="w-3.5 h-3.5 text-[#E4262A]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                        <span>Add Attendance</span>
                    </a>
                    <a href="{{ route('admin.extra-work.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all duration-200 hover:border-white/40">
                        <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        <span>Extra Work @if($pendingExtraWorksCount > 0)<span class="px-1.5 py-0.5 bg-white text-[#E4262A] rounded-full text-[10px] font-black">{{ $pendingExtraWorksCount }}</span>@endif</span>
                    </a>
                    <a href="{{ route('admin.reports.monthly') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all duration-200 hover:border-white/40">
                        <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                        <span>Monthly Summary</span>
                    </a>
                    <a href="{{ route('admin.reports.export', ['type' => 'attendance']) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all duration-200 hover:border-white/40" title="Export Current Attendance CSV">
                        <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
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
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                </div>
            </div>
            <div class="mt-4">
                <div class="text-3xl font-black font-mono text-slate-900 tracking-tight">{{ $totalEmployees }}</div>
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
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <div class="mt-4">
                <div class="text-3xl font-black font-mono text-emerald-700 tracking-tight">{{ $presentToday }}</div>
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
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                </div>
            </div>
            <div class="mt-4">
                <div class="text-3xl font-black font-mono text-amber-700 tracking-tight">{{ $lateToday }}</div>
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
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <div class="mt-4">
                <div class="text-3xl font-black font-mono text-rose-700 tracking-tight">{{ $absentToday }}</div>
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
                <div class="text-3xl font-black font-mono text-amber-800 tracking-tight">{{ $dayShiftEmployees }}</div>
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
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                </div>
            </div>
            <div class="mt-4">
                <div class="text-3xl font-black font-mono text-indigo-800 tracking-tight">{{ $nightShiftEmployees }}</div>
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
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 absolute top-1 right-1 animate-ping"></span>
            </div>
            <div class="min-w-0">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Currently Active</p>
                <p class="text-lg font-black text-slate-900 font-mono mt-0.5">{{ $currentlyWorking }} <span class="text-xs font-bold text-emerald-700 font-sans">On Duty</span></p>
            </div>
        </div>

        <!-- Pulse 2: Work Hours Logged -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/90 shadow-xs flex items-center gap-3.5 hover:border-slate-300 transition-colors">
            <div class="w-11 h-11 rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center shrink-0 border border-sky-200">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div class="min-w-0">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Total Hours Today</p>
                <p class="text-lg font-black text-slate-900 font-mono mt-0.5">{{ number_format($totalWorkingHours, 1) }} <span class="text-xs font-semibold text-slate-500 font-sans">Hours</span></p>
            </div>
        </div>

        <!-- Pulse 3: Overtime Volume -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/90 shadow-xs flex items-center gap-3.5 hover:border-slate-300 transition-colors">
            <div class="w-11 h-11 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center shrink-0 border border-purple-200">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div class="min-w-0">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Overtime Volume</p>
                <p class="text-lg font-black text-purple-700 font-mono mt-0.5">{{ number_format($totalOvertimeHours, 1) }} <span class="text-xs font-semibold text-purple-600 font-sans">hrs OT</span></p>
            </div>
        </div>

        <!-- Pulse 4: Pending Leaves -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/90 shadow-xs flex items-center gap-3.5 hover:border-slate-300 transition-colors">
            <div class="w-11 h-11 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0 border border-amber-200">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </div>
            <div class="min-w-0">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Pending Leaves</p>
                <a href="{{ route('admin.leave.index') }}" class="text-lg font-black text-slate-900 font-mono mt-0.5 hover:text-[#E4262A] block transition-colors">
                    {{ $pendingLeaves }} <span class="text-xs font-bold text-amber-700 font-sans">Pending &rarr;</span>
                </a>
            </div>
        </div>

        <!-- Pulse 5: Attendance Rate -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/90 shadow-xs flex items-center gap-3.5 hover:border-slate-300 transition-colors">
            <div class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 border border-emerald-200">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Attendance Rate</p>
                <div class="flex items-center justify-between mt-0.5">
                    <span class="text-lg font-black text-emerald-700 font-mono">{{ $attendancePercentage }}%</span>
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
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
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
                                    <p class="text-[11px] text-slate-400 font-mono">{{ $emp->employee_id }} &bull; {{ $emp->job_position }}</p>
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
                                <tbody class="divide-y divide-slate-100 font-mono">
                                    <!-- Office Row -->
                                    <tr class="text-slate-700">
                                        <td class="py-2.5 font-sans font-bold flex items-center gap-1.5">
                                            <span>🏢</span> Office
                                        </td>
                                        <td class="py-2.5">
                                            {{ $officeAtt && $officeAtt->check_in ? \Carbon\Carbon::parse($officeAtt->check_in)->format('g:i A') : '8:00 AM' }} &ndash; {{ $officeAtt && $officeAtt->check_out ? \Carbon\Carbon::parse($officeAtt->check_out)->format('g:i A') : ($officeAtt && $officeAtt->check_in ? 'In Progress' : '5:00 PM') }}
                                        </td>
                                        <td class="py-2.5 text-right font-black text-slate-900">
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
                                                <span>{{ $tb['icon'] }}</span> {{ $tb['label'] }}
                                            </td>
                                            <td class="py-2.5">
                                                {{ \Carbon\Carbon::parse($ew->start_time)->format('g:i A') }} &ndash; {{ \Carbon\Carbon::parse($ew->end_time)->format('g:i A') }}
                                            </td>
                                            <td class="py-2.5 text-right font-black {{ $ew->status === 'approved' ? 'text-emerald-700' : 'text-amber-700' }}">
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
                                        <td class="py-2.5 text-right font-black text-slate-900 text-sm">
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
                            <span>🛡️ Extra hours are isolated from normal office attendance</span>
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
                        🏠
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
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-black bg-slate-100 text-slate-700 border border-slate-200 ml-1.5 shadow-2xs">
                            ⚪ Non-Working Weekend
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
                        <option value="present" {{ request('status') === 'present' ? 'selected' : '' }}>🟢 Present</option>
                        <option value="late" {{ request('status') === 'late' ? 'selected' : '' }}>🟠 Late</option>
                        <option value="absent" {{ request('status') === 'absent' ? 'selected' : '' }}>🔴 Absent</option>
                        <option value="half_day" {{ request('status') === 'half_day' ? 'selected' : '' }}>🟡 Half Day</option>
                        <option value="leave" {{ request('status') === 'leave' ? 'selected' : '' }}>🔵 Leave</option>
                        <option value="off_day" {{ request('status') === 'off_day' ? 'selected' : '' }}>⚪ Weekend Off</option>
                    </select>

                    <!-- Shift Dropdown -->
                    <select name="shift_id" onchange="this.form.submit()" class="px-3.5 py-2 bg-slate-50 hover:bg-white border border-slate-200 rounded-xl text-xs font-bold text-slate-700 shadow-2xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                        <option value="">All Shifts</option>
                        @foreach($shifts as $s)
                            <option value="{{ $s->id }}" {{ request('shift_id') == $s->id ? 'selected' : '' }}>
                                {{ $s->type === 'night' ? '🌙' : '🌞' }} {{ $s->name }}
                            </option>
                        @endforeach
                    </select>

                    @if(request('status') || request('shift_id') || (request('date') && request('date') !== \Carbon\Carbon::today()->toDateString()))
                        <a href="{{ route('admin.dashboard') }}" class="px-3 py-2 text-slate-600 hover:text-slate-900 text-xs font-bold bg-slate-100 hover:bg-slate-200 rounded-xl border border-slate-200 transition-colors shadow-2xs">
                            ✕ Reset
                        </a>
                    @endif
                </form>

                <!-- Quick Clock & Add Attendance Buttons -->
                <button type="button" onclick="document.getElementById('quickClockModal').classList.remove('hidden')" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 hover:text-slate-900 rounded-xl text-xs font-bold border border-slate-200 shadow-2xs transition-all cursor-pointer" title="Admin Quick Clock">
                    <svg class="w-3.5 h-3.5 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Quick Clock</span>
                </button>
                <a href="{{ route('admin.attendance.create') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-[#E4262A] hover:bg-[#C91F23] text-white rounded-xl text-xs font-bold shadow-md shadow-red-500/20 transition-all cursor-pointer" title="Manual Attendance Entry">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>+ Add</span>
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
                        <th class="px-6 py-4 text-right align-middle">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentAttendance as $att)
                        @php $badge = $att->status_badge; @endphp
                        <tr class="hover:bg-red-50/20 transition-colors group">
                            
                            <!-- Employee Column -->
                            <td class="px-6 py-4 align-middle">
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
                                            <span class="text-[10px] text-slate-500 font-mono font-bold">{{ $att->employee->employee_id }}</span>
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
                                                        <span>{{ $ewBadge['icon'] }}</span>
                                                        <span>{{ $ewBadge['label'] }} +{{ $ew->formatted_duration }}</span>
                                                        <span class="text-[9px] uppercase font-mono">({{ $ew->status }})</span>
                                                    </a>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            <!-- In Time -->
                            <td class="px-6 py-4 font-mono align-middle">
                                @if($att->check_in)
                                    <div class="font-black text-slate-900 text-xs">{{ $att->formatted_check_in }}</div>
                                    @if($att->late_minutes > 0)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-amber-50 text-amber-700 border border-amber-200 mt-0.5">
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
                                    <div class="font-black text-slate-900 text-xs">{{ $att->formatted_check_out }}</div>
                                    @if($att->early_departure_minutes > 0)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-rose-50 text-rose-700 border border-rose-200 mt-0.5">
                                            -{{ $att->early_departure_minutes }}m early
                                        </span>
                                    @endif
                                @else
                                    @if($att->check_in)
                                        <span class="inline-flex items-center gap-1.5 text-emerald-700 font-black text-[11px] bg-emerald-50 px-2.5 py-1 rounded-full border border-emerald-200 shadow-2xs">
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
                                <form action="{{ route('admin.attendance.toggleDayShift', $att) }}" method="POST" class="inline" onsubmit="return confirm('{{ $att->is_day_shift ? 'Remove Day Shift for ' . addslashes($att->employee->full_name) . '?' : 'Assign Day Shift to ' . addslashes($att->employee->full_name) . '?' }}');">
                                    @csrf
                                    @if($att->is_day_shift && $att->check_out)
                                        <button type="submit" 
                                                class="group relative inline-flex items-center justify-center w-7 h-7 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-black text-xs shadow-sm transition-all duration-200 hover:scale-110 cursor-pointer" 
                                                title="Day Shift (Completed) - Click to toggle">
                                            <span>✓</span>
                                        </button>
                                    @elseif($att->is_day_shift && $att->check_in)
                                        <button type="submit" 
                                                class="group relative inline-flex items-center justify-center w-7 h-7 rounded-xl border-2 border-amber-500 bg-amber-50 hover:bg-amber-100 text-amber-700 font-black text-[11px] shadow-2xs hover:shadow-xs transition-all duration-200 hover:scale-110 cursor-pointer" 
                                                title="Day Shift (In Progress) - Click to toggle">
                                            <span>●</span>
                                        </button>
                                    @elseif($att->is_day_shift)
                                        <button type="submit" 
                                                class="group relative inline-flex items-center justify-center w-7 h-7 rounded-xl bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-700 font-black text-xs shadow-2xs hover:shadow-xs transition-all duration-200 hover:scale-110 cursor-pointer" 
                                                title="Day Shift (Assigned) - Click to toggle">
                                            <span>🌞</span>
                                        </button>
                                    @else
                                        <button type="submit" 
                                                class="group relative inline-flex items-center justify-center w-7 h-7 rounded-xl border border-slate-200 bg-slate-50 hover:bg-amber-50 hover:border-amber-300 text-slate-400 hover:text-amber-600 transition-all duration-200 shadow-2xs hover:shadow-2xs hover:scale-110 cursor-pointer" 
                                                title="Click to assign {{ $att->employee->full_name }} to Day Shift">
                                            <span class="group-hover:hidden font-mono text-xs text-slate-400">☐</span>
                                            <span class="hidden group-hover:inline text-xs transition-transform duration-200">🌞</span>
                                        </button>
                                    @endif
                                </form>
                            </td>

                            <!-- Night Checkbox Column -->
                            <td class="px-4 py-4 text-center align-middle">
                                <form action="{{ route('admin.attendance.toggleNightShift', $att) }}" method="POST" class="inline" onsubmit="return confirm('{{ $att->is_night_shift ? 'Remove Night Shift for ' . addslashes($att->employee->full_name) . '?' : 'Assign Night Shift to ' . addslashes($att->employee->full_name) . '?' }}');">
                                    @csrf
                                    @if($att->is_night_shift && $att->check_out)
                                        <button type="submit" 
                                                class="group relative inline-flex items-center justify-center w-7 h-7 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-black text-xs shadow-sm transition-all duration-200 hover:scale-110 cursor-pointer" 
                                                title="Night Shift (Completed) - Click to toggle">
                                            <span>✓</span>
                                        </button>
                                    @elseif($att->is_night_shift && $att->check_in)
                                        <button type="submit" 
                                                class="group relative inline-flex items-center justify-center w-7 h-7 rounded-xl border-2 border-indigo-500 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-black text-[11px] shadow-2xs hover:shadow-xs transition-all duration-200 hover:scale-110 cursor-pointer" 
                                                title="Night Shift (In Progress) - Click to toggle">
                                            <span>●</span>
                                        </button>
                                    @elseif($att->is_night_shift)
                                        <button type="submit" 
                                                class="group relative inline-flex items-center justify-center w-7 h-7 rounded-xl bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 text-indigo-700 font-black text-xs shadow-2xs hover:shadow-xs transition-all duration-200 hover:scale-110 cursor-pointer" 
                                                title="Night Shift (Assigned) - Click to toggle">
                                            <span>🌙</span>
                                        </button>
                                    @else
                                        <button type="submit" 
                                                class="group relative inline-flex items-center justify-center w-7 h-7 rounded-xl border border-slate-200 bg-slate-50 hover:bg-indigo-50 hover:border-indigo-300 text-slate-400 hover:text-indigo-600 transition-all duration-200 shadow-2xs hover:shadow-2xs hover:scale-110 cursor-pointer" 
                                                title="Click to assign {{ $att->employee->full_name }} to Night Shift">
                                            <span class="group-hover:hidden font-mono text-xs text-slate-400">☐</span>
                                            <span class="hidden group-hover:inline text-xs transition-transform duration-200">🌙</span>
                                        </button>
                                    @endif
                                </form>
                            </td>

                            <!-- Duration & Overtime -->
                            <td class="px-6 py-4 font-mono text-center align-middle">
                                <div class="font-black text-slate-900 text-xs">{{ $att->check_in ? $att->formatted_duration : '—' }}</div>
                                @if($att->overtime_hours > 0)
                                     <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-black text-purple-700 bg-purple-50 border border-purple-200 mt-0.5">
                                         +{{ $att->overtime_hours }}h OT
                                     </span>
                                @endif
                                @if($att->extraWorks->isNotEmpty())
                                    @php
                                        $approvedExtra = $att->extraWorks->where('status', 'approved')->sum('duration_hours');
                                        $pendingExtra = $att->extraWorks->where('status', 'pending')->sum('duration_hours');
                                    @endphp
                                    <div class="mt-1 pt-1 border-t border-slate-100 text-[10px]">
                                        @if($approvedExtra > 0)
                                            <span class="block text-emerald-700 font-bold">+{{ number_format($approvedExtra, 1) }}h Appr Extra</span>
                                        @endif
                                        @if($pendingExtra > 0)
                                            <span class="block text-amber-700 font-bold">+{{ number_format($pendingExtra, 1) }}h Pending Extra</span>
                                        @endif
                                    </div>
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
                                            <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-red-50 hover:bg-red-100 text-red-600 hover:text-red-700 font-black text-[11px] border border-red-200 shadow-2xs transition-all hover:scale-105 cursor-pointer" title="Admin Punch Out">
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
                                            <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-black text-[11px] border border-emerald-200 shadow-2xs transition-all hover:scale-105 cursor-pointer" title="Admin Punch In">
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
                                            <button type="submit" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 font-black text-[11px] border border-amber-200 shadow-2xs transition-all hover:scale-105 cursor-pointer" title="Accidental punch out? Click to undo and restore shift in progress">
                                                <svg class="w-3.5 h-3.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a5 5 0 015 5v2M3 10l6-6m-6 6l6 6"/></svg>
                                                <span>Undo Punch Out</span>
                                            </button>
                                        </form>
                                    @endif

                                    <!-- Edit Record -->
                                    <a href="{{ route('admin.attendance.edit', $att) }}" class="p-2 text-slate-400 hover:text-[#E4262A] hover:bg-red-50 rounded-xl transition-colors" title="Edit Record">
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
                            <td colspan="8" class="px-6 py-12 text-center text-slate-500 text-xs">
                                <div class="max-w-xs mx-auto space-y-2">
                                    <div class="w-12 h-12 rounded-2xl bg-slate-50 border border-slate-200 text-slate-400 flex items-center justify-center mx-auto text-xl">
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
            <div class="p-4 border-t border-slate-200 bg-slate-50">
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
                                    font: { family: 'Plus Jakarta Sans', weight: '700', size: 11 }
                                }
                            },
                            tooltip: {
                                backgroundColor: '#FFFFFF',
                                borderColor: '#E2E8F0',
                                borderWidth: 1,
                                titleColor: '#0F172A',
                                bodyColor: '#475569',
                                titleFont: { family: 'Plus Jakarta Sans', weight: 'bold' },
                                bodyFont: { family: 'Plus Jakarta Sans' },
                                padding: 12,
                                cornerRadius: 12
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: { precision: 0, color: '#64748B', font: { family: 'Plus Jakarta Sans', weight: '600' } },
                                grid: { color: 'rgba(0, 0, 0, 0.05)' }
                            },
                            x: {
                                ticks: { color: '#64748B', font: { family: 'Plus Jakarta Sans', size: 10, weight: '600' } },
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
                                ticks: { precision: 0, color: '#64748B', font: { family: 'Plus Jakarta Sans', weight: '600' } },
                                grid: { color: 'rgba(0, 0, 0, 0.05)' }
                            },
                            x: {
                                ticks: { color: '#64748B', font: { family: 'Plus Jakarta Sans', weight: '700', size: 11 } },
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
                                    font: { family: 'Plus Jakarta Sans', weight: '700', size: 11 }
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
                                ticks: { color: '#64748B', font: { family: 'Plus Jakarta Sans', weight: '600' } },
                                grid: { color: 'rgba(0, 0, 0, 0.05)' }
                            },
                            x: {
                                ticks: { color: '#64748B', font: { family: 'Plus Jakarta Sans', size: 10, weight: '600' } },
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
                <button type="button" onclick="document.getElementById('quickClockModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-700 text-xl cursor-pointer">&times;</button>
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
                            <span class="text-xs font-bold text-emerald-700">🟢 Clock In</span>
                        </label>
                        <label class="flex items-center gap-2 p-3 border border-slate-200 rounded-xl cursor-pointer bg-slate-50 hover:bg-slate-100 transition-colors">
                            <input type="radio" name="action" value="clock_out" class="text-[#E4262A] focus:ring-[#E4262A]">
                            <span class="text-xs font-bold text-rose-700">🔴 Clock Out</span>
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
