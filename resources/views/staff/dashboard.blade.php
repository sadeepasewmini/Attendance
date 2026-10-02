<x-app-layout>
    <x-slot name="header">Staff Monitoring Dashboard</x-slot>

    <!-- STAFF MONITORING HERO BANNER -->
    <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-sky-950 rounded-3xl p-6 sm:p-8 text-white shadow-2xl border border-slate-800/80 relative overflow-hidden">
        <!-- Ambient decorative glow -->
        <div class="absolute -top-24 -right-24 w-96 h-96 bg-sky-500/20 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-24 -left-24 w-80 h-80 bg-indigo-500/15 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-full h-full bg-[radial-gradient(#334155_1px,transparent_1px)] [background-size:16px_16px] opacity-15 pointer-events-none"></div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            
            <!-- Left Info & Branding -->
            <div class="space-y-3">
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-[11px] font-black tracking-wider uppercase bg-sky-500/20 text-sky-300 border border-sky-500/30 shadow-xs">
                        <span class="w-2 h-2 rounded-full bg-sky-400 animate-ping"></span>
                        Staff Supervisory Console
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs text-slate-300 font-mono bg-white/5 border border-white/10">
                        <svg class="w-3.5 h-3.5 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        <span>Display-Only Live Mode</span>
                    </span>
                </div>

                <h2 class="text-2xl sm:text-3xl lg:text-4xl font-black tracking-tight text-white flex flex-wrap items-center gap-2 font-display">
                    <span>Shift Operations</span>
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-sky-400 via-cyan-300 to-indigo-300">&bull; Live Monitoring Center</span>
                </h2>
                
                <p class="text-xs sm:text-sm text-slate-300/90 max-w-2xl leading-relaxed">
                    Real-time read-only supervisory visibility into active shifts, daily employee punctuality, leave status, and overtime verification across day and night cycles.
                </p>
            </div>

            <!-- Right Digital Clock & Quick Shift Shortcuts -->
            <div class="flex flex-col sm:flex-row lg:flex-col items-start lg:items-end gap-3.5">
                
                <!-- Live Active Staff Pill -->
                <div class="px-5 py-3 rounded-2xl bg-white/10 backdrop-blur-xl border border-white/15 shadow-xl flex items-center gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-sky-500/20 text-sky-400 flex items-center justify-center border border-sky-500/30 text-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    </div>
                    <div>
                        <div class="text-xs font-extrabold uppercase tracking-wider text-slate-300">
                            Currently Active on Duty
                        </div>
                        <div class="font-mono text-xl font-black text-sky-300 drop-shadow-sm flex items-center gap-2 mt-0.5">
                            <span>{{ $currentlyWorking }} Workers</span>
                            <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        </div>
                    </div>
                </div>

                <!-- Shift Shortcut Buttons -->
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('staff.attendance.dayShift') }}" class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl bg-gradient-to-r from-amber-500/20 to-yellow-500/20 hover:from-amber-500/30 hover:to-yellow-500/30 text-amber-200 text-xs font-bold border border-amber-400/30 backdrop-blur-md transition-all duration-200 hover:scale-105">
                        <span class="text-sm">🌞</span>
                        <span>Day Shift (09-17h)</span>
                    </a>
                    <a href="{{ route('staff.attendance.nightShift') }}" class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl bg-gradient-to-r from-indigo-500/20 to-violet-500/20 hover:from-indigo-500/30 hover:to-violet-500/30 text-indigo-200 text-xs font-bold border border-indigo-400/30 backdrop-blur-md transition-all duration-200 hover:scale-105">
                        <span class="text-sm">🌙</span>
                        <span>Night Shift (20-05h)</span>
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
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                </div>
            </div>
            <div class="mt-4">
                <div class="text-3xl font-black font-mono text-slate-900 tracking-tight">{{ $totalEmployees }}</div>
                <div class="mt-1 flex items-center justify-between text-[11px]">
                    <span class="text-slate-400">Headcount</span>
                    <span class="font-bold text-slate-600 bg-slate-100 px-2 py-0.5 rounded-full">Active</span>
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
                <div class="text-3xl font-black font-mono text-emerald-700 tracking-tight">{{ $presentCount }}</div>
                <div class="mt-1 flex items-center justify-between text-[11px]">
                    <span class="text-emerald-600/80">On-Time</span>
                    <span class="font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-100">Verified</span>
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
                <div class="text-3xl font-black font-mono text-amber-700 tracking-tight">{{ $lateCount }}</div>
                <div class="mt-1 flex items-center justify-between text-[11px]">
                    <span class="text-amber-600/80">Past Grace</span>
                    <span class="font-bold text-amber-800 bg-amber-50 px-2 py-0.5 rounded-full border border-amber-200">Late</span>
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
                <div class="text-3xl font-black font-mono text-rose-700 tracking-tight">{{ $absentCount }}</div>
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
                <div class="text-3xl font-black font-mono text-yellow-700 tracking-tight">{{ $dayShiftCount }}</div>
                <div class="mt-1 flex items-center justify-between text-[11px]">
                    <span class="text-yellow-700/80">Scheduled</span>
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
                <div class="text-3xl font-black font-mono text-indigo-700 tracking-tight">{{ $nightShiftCount }}</div>
                <div class="mt-1 flex items-center justify-between text-[11px]">
                    <span class="text-indigo-700/80">Overnight</span>
                    <span class="font-bold text-indigo-800 bg-indigo-50 px-2 py-0.5 rounded-full border border-indigo-200">20:00 - 05:00</span>
                </div>
            </div>
        </div>

    </div>

    <!-- STAFF ANALYTICS STUDIO: 2 VISUAL GAUGES -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        
        <!-- CHART 1: Today's Punctuality Breakdown -->
        <div class="bg-white p-6 rounded-3xl border border-slate-200/90 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider flex items-center gap-2">
                        <span>Attendance Punctuality Breakdown</span>
                        <span class="text-xs font-normal text-slate-400">&bull; Live</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">Ratio of on-time, late arrivals, and absent staff members today</p>
                </div>
                <div class="flex items-center gap-1.5 text-[11px] font-bold text-sky-700 bg-sky-50 px-3 py-1 rounded-full border border-sky-100">
                    <span>{{ $presentCount + $lateCount }} / {{ $totalEmployees }} Active</span>
                </div>
            </div>
            <div class="h-60 flex items-center justify-center relative">
                <canvas id="staffStatusChart"></canvas>
            </div>
        </div>

        <!-- CHART 2: Shift Deployment Balance -->
        <div class="bg-white p-6 rounded-3xl border border-slate-200/90 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider flex items-center gap-2">
                        <span>Shift Deployment Balance</span>
                        <span class="text-xs font-normal text-slate-400">&bull; Distribution</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">Active workforce split across Day (09-17h) and Night (20-05h) rosters</p>
                </div>
                <div class="flex items-center gap-1.5 text-[11px] font-bold text-indigo-700 bg-indigo-50 px-3 py-1 rounded-full border border-indigo-100">
                    <span>Dual Shift</span>
                </div>
            </div>
            <div class="h-60 flex items-center justify-center relative">
                <canvas id="staffShiftChart"></canvas>
            </div>
        </div>

    </div>

    <!-- FILTER BUTTONS (Period, Shift, Status) -->
    <div class="bg-white p-6 rounded-3xl border border-slate-200/90 shadow-sm space-y-4">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h3 class="text-xs font-black uppercase tracking-wider text-slate-400 flex items-center gap-2">
                    <svg class="w-4 h-4 text-sky-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                    <span>Monitoring Filter Controls</span>
                </h3>
                <p class="text-sm font-black text-slate-900 mt-0.5">Showing records for: <span class="text-sky-600 font-mono">{{ $periodLabel }}</span></p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('staff.attendance.dayShift') }}" class="px-3.5 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-bold transition-all shadow-2xs">
                    🌞 Day Shift Only
                </a>
                <a href="{{ route('staff.attendance.nightShift') }}" class="px-3.5 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-800 border border-indigo-200 text-xs font-bold transition-all shadow-2xs">
                    🌙 Night Shift Only
                </a>
            </div>
        </div>

        <!-- Filter Pill Selectors -->
        <div class="flex flex-wrap items-center gap-2 pt-3 border-t border-slate-100">
            <!-- Period Filters -->
            <span class="text-[11px] font-black uppercase tracking-wider text-slate-400 mr-1">Period:</span>
            <a href="{{ route('staff.dashboard', array_merge(request()->query(), ['period' => 'today'])) }}" class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all {{ $period === 'today' ? 'bg-sky-600 text-white shadow-md shadow-sky-500/30' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">Today</a>
            <a href="{{ route('staff.dashboard', array_merge(request()->query(), ['period' => 'yesterday'])) }}" class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all {{ $period === 'yesterday' ? 'bg-sky-600 text-white shadow-md shadow-sky-500/30' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">Yesterday</a>
            <a href="{{ route('staff.dashboard', array_merge(request()->query(), ['period' => 'this_week'])) }}" class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all {{ $period === 'this_week' ? 'bg-sky-600 text-white shadow-md shadow-sky-500/30' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">This Week</a>
            <a href="{{ route('staff.dashboard', array_merge(request()->query(), ['period' => 'this_month'])) }}" class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all {{ $period === 'this_month' ? 'bg-sky-600 text-white shadow-md shadow-sky-500/30' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">This Month</a>

            <!-- Status Filters -->
            <span class="text-[11px] font-black uppercase tracking-wider text-slate-400 ml-4 mr-1">Status:</span>
            <a href="{{ route('staff.dashboard', array_merge(request()->except('status'))) }}" class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all {{ empty($statusFilter) ? 'bg-slate-900 text-white shadow-md shadow-slate-900/30' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">All</a>
            <a href="{{ route('staff.dashboard', array_merge(request()->query(), ['status' => 'present'])) }}" class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all {{ $statusFilter === 'present' ? 'bg-emerald-600 text-white shadow-md shadow-emerald-500/30' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">🟢 Present</a>
            <a href="{{ route('staff.dashboard', array_merge(request()->query(), ['status' => 'late'])) }}" class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all {{ $statusFilter === 'late' ? 'bg-amber-600 text-white shadow-md shadow-amber-500/30' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">🟠 Late</a>
            <a href="{{ route('staff.dashboard', array_merge(request()->query(), ['status' => 'absent'])) }}" class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all {{ $statusFilter === 'absent' ? 'bg-rose-600 text-white shadow-md shadow-rose-500/30' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">🔴 Absent</a>
        </div>
    </div>

    <!-- READ-ONLY ATTENDANCE TABLE -->
    <div class="bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-slate-200 bg-gradient-to-r from-slate-50/90 via-white to-slate-50/90 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h3 class="text-base font-black text-slate-900 tracking-tight font-display flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-sky-500"></span>
                    <span>Attendance Logs (Read-Only Supervision)</span>
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">Real-time attendance timeline verified by staff observers</p>
            </div>
            <span class="text-xs font-mono font-bold text-slate-700 bg-slate-100 px-3 py-1.5 rounded-full border border-slate-200 shadow-2xs">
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
                                        <a href="{{ route('staff.employees.show', $att->employee) }}" class="font-black text-slate-900 hover:text-sky-600 block text-xs tracking-tight">
                                            {{ $att->employee->full_name }}
                                        </a>
                                        <div class="flex items-center gap-1.5 mt-0.5">
                                            <span class="text-[10px] text-slate-400 font-mono font-bold">{{ $att->employee->employee_id }}</span>
                                            <span class="text-slate-300">&bull;</span>
                                            <span class="text-[10px] font-bold text-sky-700 bg-sky-50 px-1.5 py-0.5 rounded border border-sky-100">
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
