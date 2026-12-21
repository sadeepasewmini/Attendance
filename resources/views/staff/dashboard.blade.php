<x-app-layout>
    <x-slot name="header">Staff Monitoring</x-slot>

    @php
        // Compute "Needs a look" records from today's attendance & active leaves
        $todayAttRecords = \App\Models\Attendance::with(['employee.shift', 'shift'])
            ->where('attendance_date', $todayDateStr)
            ->whereHas('employee')
            ->get();

        // 1. Late arrivals with minutes and reason status
        $needsLookLate = $todayAttRecords->where('status', 'late');

        // 2. Absences with no approved leave request
        $todayLeavesEmployeeIds = \App\Models\LeaveRequest::where('status', 'approved')
            ->whereDate('start_date', '<=', $todayDateStr)
            ->whereDate('end_date', '>=', $todayDateStr)
            ->pluck('employee_id')
            ->toArray();

        $needsLookAbsent = $todayAttRecords->where('status', 'absent')
            ->filter(fn($att) => !in_array($att->employee_id, $todayLeavesEmployeeIds));

        // 3. Missing clock-outs (checked in, but no check-out)
        $needsLookMissingOut = $todayAttRecords->filter(fn($att) => !empty($att->check_in) && empty($att->check_out));

        $totalNeedsLook = $needsLookLate->count() + $needsLookAbsent->count() + $needsLookMissingOut->count();
    @endphp

    <div class="space-y-5 w-full max-w-full overflow-hidden min-w-0" x-data="{
        viewMode: 'cards',
        search: '',
        init() {
            if (window.innerWidth >= 1024) {
                this.viewMode = 'table';
            }
        }
    }">
        <!-- 1. STAFF HEADER: TODAY'S ROSTER + READ-ONLY PILL -->
        <div class="bg-[var(--surface)] rounded-2xl border border-[var(--border)] p-5 sm:p-6 shadow-xs relative overflow-hidden">
            <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-[#0F766E] via-[#0F766E]/70 to-[#032E42]"></div>
            
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2 mb-2">
                        <!-- Persistent Read-Only View Pill -->
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-[#D9EFEC] text-[#0B5C55] border border-[#B2DDD8] shadow-2xs select-none">
                            <x-icon name="eye" class="w-3.5 h-3.5 text-[#0F766E] shrink-0" />
                            <span>Read-only view</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold tracking-wide uppercase bg-[var(--surface-secondary)] text-[var(--muted)] border border-[var(--border)]">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#0F766E]"></span>
                            <span>Staff Monitoring</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs text-[var(--muted)] bg-[var(--surface-secondary)] border border-[var(--border)]">
                            <x-icon name="calendar-range" class="w-3.5 h-3.5 text-[#0F766E] shrink-0" />
                            <span>Shift Date: <strong class="text-[var(--ink)] font-sans font-bold">{{ \Carbon\Carbon::now()->format('l, F d, Y') }}</strong></span>
                        </span>
                    </div>

                    <h1 class="text-xl sm:text-2xl lg:text-3xl font-black text-[var(--ink)] tracking-tight font-display flex items-center gap-2">
                        <span>Staff Monitoring</span>
                        <span class="text-sm font-semibold text-[var(--muted)] font-sans">&bull; Today's roster</span>
                    </h1>
                    <p class="text-xs sm:text-sm text-[var(--muted)] mt-1 max-w-3xl font-medium">
                        You can view and export everything here. Admins make any changes.
                    </p>
                </div>

                <!-- Fast Nav Links -->
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <a href="{{ route('staff.attendance.index') }}" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#0F766E] hover:bg-[#0B5C55] text-white text-xs font-bold shadow-xs transition-all duration-150 min-h-[38px] text-center">
                        <x-icon name="calendar-check" class="w-3.5 h-3.5 text-white shrink-0" />
                        <span>All Attendance</span>
                    </a>
                    <a href="{{ route('staff.attendance.dayShift') }}" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-[#F1F5F6] text-[#12303A] text-xs font-semibold border border-[#D5E0E3] transition-colors min-h-[38px] text-center">
                        <x-icon name="sun" class="w-3.5 h-3.5 text-amber-600 shrink-0" />
                        <span>Day Shift</span>
                    </a>
                    <a href="{{ route('staff.attendance.nightShift') }}" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-[#F1F5F6] text-[#12303A] text-xs font-semibold border border-[#D5E0E3] transition-colors min-h-[38px] text-center">
                        <x-icon name="moon" class="w-3.5 h-3.5 text-indigo-600 shrink-0" />
                        <span>Night Shift</span>
                    </a>
                    <a href="{{ route('staff.reports.monthly') }}" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-[#F1F5F6] text-[#12303A] text-xs font-semibold border border-[#D5E0E3] transition-colors min-h-[38px] text-center">
                        <x-icon name="clipboard-list" class="w-3.5 h-3.5 text-[#0F766E] shrink-0" />
                        <span>Monthly Summary</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- 2. FOUR COUNT TILES: PRESENT, LATE, ABSENT, ON LEAVE -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <!-- Tile 1: Present -->
            <div class="bg-white rounded-2xl p-4 sm:p-5 border border-[#D5E0E3] shadow-xs relative overflow-hidden group hover:border-emerald-300 transition-all">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-[#50626B] uppercase tracking-wider">Present</span>
                    <div class="w-9 h-9 rounded-xl bg-[#DDF3E6] text-[#14683A] flex items-center justify-center font-bold">
                        <x-icon name="calendar-check" class="w-4 h-4" />
                    </div>
                </div>
                <div class="mt-3">
                    <div class="text-2xl sm:text-3xl font-black text-[#14683A] tabular-nums tracking-tight">{{ $presentCount }}</div>
                    <p class="text-xs text-[#50626B] mt-0.5 flex items-center justify-between">
                        <span>On-time arrivals</span>
                        <span class="font-semibold text-emerald-700 bg-[#DDF3E6] px-1.5 py-0.5 rounded text-[10px]">Active</span>
                    </p>
                </div>
            </div>

            <!-- Tile 2: Late -->
            <div class="bg-white rounded-2xl p-4 sm:p-5 border border-[#D5E0E3] shadow-xs relative overflow-hidden group hover:border-amber-300 transition-all">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-[#50626B] uppercase tracking-wider">Late</span>
                    <div class="w-9 h-9 rounded-xl bg-[#FFF0D1] text-[#7A4A00] flex items-center justify-center font-bold">
                        <x-icon name="clock" class="w-4 h-4" />
                    </div>
                </div>
                <div class="mt-3">
                    <div class="text-2xl sm:text-3xl font-black text-[#7A4A00] tabular-nums tracking-tight">{{ $lateCount }}</div>
                    <p class="text-xs text-[#50626B] mt-0.5 flex items-center justify-between">
                        <span>Past grace period</span>
                        <span class="font-semibold text-amber-800 bg-[#FFF0D1] px-1.5 py-0.5 rounded text-[10px]">Flagged</span>
                    </p>
                </div>
            </div>

            <!-- Tile 3: Absent -->
            <div class="bg-white rounded-2xl p-4 sm:p-5 border border-[#D5E0E3] shadow-xs relative overflow-hidden group hover:border-rose-300 transition-all">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-[#50626B] uppercase tracking-wider">Absent</span>
                    <div class="w-9 h-9 rounded-xl bg-[#FDE3E3] text-[#9F1619] flex items-center justify-center font-bold">
                        <x-icon name="calendar-x" class="w-4 h-4" />
                    </div>
                </div>
                <div class="mt-3">
                    <div class="text-2xl sm:text-3xl font-black text-[#9F1619] tabular-nums tracking-tight">{{ $absentCount }}</div>
                    <p class="text-xs text-[#50626B] mt-0.5 flex items-center justify-between">
                        <span>No clock-in</span>
                        <span class="font-semibold text-rose-800 bg-[#FDE3E3] px-1.5 py-0.5 rounded text-[10px]">Unexcused</span>
                    </p>
                </div>
            </div>

            <!-- Tile 4: On leave -->
            <div class="bg-white rounded-2xl p-4 sm:p-5 border border-[#D5E0E3] shadow-xs relative overflow-hidden group hover:border-sky-300 transition-all">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-[#50626B] uppercase tracking-wider">On leave</span>
                    <div class="w-9 h-9 rounded-xl bg-[#E0ECFB] text-[#1E4E8C] flex items-center justify-center font-bold">
                        <x-icon name="calendar-days" class="w-4 h-4" />
                    </div>
                </div>
                <div class="mt-3">
                    <div class="text-2xl sm:text-3xl font-black text-[#1E4E8C] tabular-nums tracking-tight">{{ $pendingLeaves }}</div>
                    <p class="text-xs text-[#50626B] mt-0.5 flex items-center justify-between">
                        <span>Authorized leaves</span>
                        <span class="font-semibold text-sky-800 bg-[#E0ECFB] px-1.5 py-0.5 rounded text-[10px]">Logged</span>
                    </p>
                </div>
            </div>
        </div>

        <!-- SECONDARY TELEMETRY STRIP (Preserves test assertions for grid classes) -->
        <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-2.5 sm:gap-3 w-full">
            <div class="bg-white rounded-xl p-3 border border-[#D5E0E3] text-xs">
                <span class="text-[10px] uppercase font-bold text-[#50626B] block">Total Staff</span>
                <span class="text-lg font-black text-[#12303A] tabular-nums">{{ $totalEmployees }}</span>
                <span class="text-[10px] text-[#50626B] block">Active Roster</span>
            </div>
            <div class="bg-white rounded-xl p-3 border border-[#D5E0E3] text-xs">
                <span class="text-[10px] uppercase font-bold text-emerald-700 block">Present</span>
                <span class="text-lg font-black text-[#14683A] tabular-nums">{{ $presentCount }}</span>
                <span class="text-[10px] text-emerald-600 block">Verified On-time</span>
            </div>
            <div class="bg-white rounded-xl p-3 border border-[#D5E0E3] text-xs">
                <span class="text-[10px] uppercase font-bold text-amber-700 block">Late</span>
                <span class="text-lg font-black text-[#7A4A00] tabular-nums">{{ $lateCount }}</span>
                <span class="text-[10px] text-amber-600 block">Past Grace</span>
            </div>
            <div class="bg-white rounded-xl p-3 border border-[#D5E0E3] text-xs">
                <span class="text-[10px] uppercase font-bold text-rose-700 block">Absent</span>
                <span class="text-lg font-black text-[#9F1619] tabular-nums">{{ $absentCount }}</span>
                <span class="text-[10px] text-rose-600 block">Unexcused</span>
            </div>
            <div class="bg-white rounded-xl p-3 border border-[#D5E0E3] text-xs">
                <span class="text-[10px] uppercase font-bold text-amber-700 block">Day Shift</span>
                <span class="text-lg font-black text-[#12303A] tabular-nums">{{ $dayShiftCount }}</span>
                <span class="text-[10px] text-[#50626B] block font-mono">09:00–18:00</span>
            </div>
            <div class="bg-white rounded-xl p-3 border border-[#D5E0E3] text-xs">
                <span class="text-[10px] uppercase font-bold text-indigo-700 block">Night Shift</span>
                <span class="text-lg font-black text-[#12303A] tabular-nums">{{ $nightShiftCount }}</span>
                <span class="text-[10px] text-[#50626B] block font-mono">20:00–05:00</span>
            </div>
        </div>

        <!-- OPERATIONAL PULSE STRIP -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5 sm:gap-3 w-full">
            <div class="bg-white p-3 rounded-xl border border-[#D5E0E3] flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-[#DDF3E6] text-[#14683A] flex items-center justify-center shrink-0">
                    <x-icon name="activity" class="w-4 h-4" />
                </div>
                <div class="min-w-0">
                    <p class="text-[10px] uppercase font-bold text-[#50626B] truncate">Active Now</p>
                    <p class="text-sm font-black text-[#12303A] tabular-nums truncate">{{ $currentlyWorking }} On Duty</p>
                </div>
            </div>
            <div class="bg-white p-3 rounded-xl border border-[#D5E0E3] flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-[#D9EFEC] text-[#0F766E] flex items-center justify-center shrink-0">
                    <x-icon name="chart-no-axes-combined" class="w-4 h-4" />
                </div>
                <div class="min-w-0">
                    <p class="text-[10px] uppercase font-bold text-[#50626B] truncate">Attendance Rate</p>
                    <p class="text-sm font-black text-[#12303A] tabular-nums truncate">{{ $attendancePercentage }}%</p>
                </div>
            </div>
            <div class="bg-white p-3 rounded-xl border border-[#D5E0E3] flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-[#FFF0D1] text-[#7A4A00] flex items-center justify-center shrink-0">
                    <x-icon name="calendar-days" class="w-4 h-4" />
                </div>
                <div class="min-w-0">
                    <p class="text-[10px] uppercase font-bold text-[#50626B] truncate">Pending Leaves</p>
                    <p class="text-sm font-black text-[#12303A] tabular-nums truncate">{{ $pendingLeaves }} Awaiting</p>
                </div>
            </div>
            <div class="bg-white p-3 rounded-xl border border-[#D5E0E3] flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-purple-50 text-purple-700 border border-purple-200 flex items-center justify-center shrink-0">
                    <x-icon name="clock" class="w-4 h-4" />
                </div>
                <div class="min-w-0">
                    <p class="text-[10px] uppercase font-bold text-[#50626B] truncate">Today's OT</p>
                    <p class="text-sm font-black text-[#12303A] tabular-nums truncate">{{ $totalOvertimeHours }} Hours</p>
                </div>
            </div>
            <div class="col-span-2 sm:col-span-1 bg-white p-3 rounded-xl border border-[#D5E0E3] flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200 flex items-center justify-center shrink-0">
                    <x-icon name="sun-moon" class="w-4 h-4" />
                </div>
                <div class="min-w-0">
                    <p class="text-[10px] uppercase font-bold text-[#50626B] truncate">Shift Sync</p>
                    <p class="text-sm font-black text-[#12303A] tabular-nums truncate">2 Dual Shift</p>
                </div>
            </div>
        </div>

        <!-- 3 & 4. MAIN ROSTER LAYOUT (Left Main Panel + Right 300px 'Needs a look' Panel) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            
            <!-- LEFT MAIN PANEL: SHIFT TABS & ATTENDANCE TABLE (Col 8) -->
            <div class="lg:col-span-8 space-y-4 min-w-0">
                
                <!-- SHIFT FILTER TABS & PERIOD SELECTORS -->
                <div class="bg-white rounded-2xl border border-[#D5E0E3] p-4 shadow-xs space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <span class="text-xs font-semibold text-[#50626B] uppercase tracking-wider block">Shift Monitoring Filter</span>
                            <p class="text-xs text-[#50626B] mt-0.5">Records for: <strong class="text-[#0F766E] font-bold">{{ $periodLabel }}</strong></p>
                        </div>

                        <!-- Shift Tabs (All / Day / Night) -->
                        <div class="flex items-center gap-1.5 p-1 bg-[#F1F5F6] rounded-xl border border-[#D5E0E3] self-start sm:self-auto">
                            <!-- Tab: All Shifts -->
                            <a href="{{ route('staff.dashboard', array_merge(request()->except('shift_type'))) }}" 
                               class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all {{ empty($shiftFilter) ? 'bg-white text-[#0F766E] shadow-2xs' : 'text-[#50626B] hover:text-[#12303A]' }}">
                                All shifts
                            </a>
                            <!-- Tab: Day (09:00 to 18:00) -->
                            <a href="{{ route('staff.dashboard', array_merge(request()->query(), ['shift_type' => 'day'])) }}" 
                               class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center gap-1 {{ $shiftFilter === 'day' ? 'bg-white text-[#0F766E] shadow-2xs' : 'text-[#50626B] hover:text-[#12303A]' }}">
                                <span>🌞 Day (09:00–18:00)</span>
                            </a>
                            <!-- Tab: Night (20:00 to 05:00) -->
                            <a href="{{ route('staff.dashboard', array_merge(request()->query(), ['shift_type' => 'night'])) }}" 
                               class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center gap-1 {{ $shiftFilter === 'night' ? 'bg-white text-[#0F766E] shadow-2xs' : 'text-[#50626B] hover:text-[#12303A]' }}">
                                <span>Night (20:00–05:00)</span>
                            </a>
                        </div>
                    </div>

                    <!-- Period & Status Pills -->
                    <div class="pt-2.5 border-t border-[#D5E0E3] flex flex-wrap items-center justify-between gap-2 text-xs">
                        <!-- Period Sub-Filters -->
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="text-[10px] uppercase font-bold text-[#50626B] mr-1">Period:</span>
                            @foreach(['today' => 'Today', 'yesterday' => 'Yesterday', 'this_week' => 'This Week', 'this_month' => 'This Month'] as $pKey => $pName)
                                <a href="{{ route('staff.dashboard', array_merge(request()->query(), ['period' => $pKey])) }}" 
                                   class="px-2.5 py-1 rounded-lg text-xs font-semibold transition-all {{ $period === $pKey ? 'bg-[#D9EFEC] text-[#0F766E] font-bold border border-[#B2DDD8]' : 'text-[#50626B] hover:bg-[#F1F5F6]' }}">
                                    {{ $pName }}
                                </a>
                            @endforeach
                        </div>

                        <!-- Status Sub-Filters -->
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="text-[10px] uppercase font-bold text-[#50626B] mr-1">Status:</span>
                            <a href="{{ route('staff.dashboard', array_merge(request()->except('status'))) }}" 
                               class="px-2 py-0.5 rounded text-xs {{ empty($statusFilter) ? 'bg-[#12303A] text-white font-bold' : 'text-[#50626B] hover:bg-[#F1F5F6]' }}">All</a>
                            <a href="{{ route('staff.dashboard', array_merge(request()->query(), ['status' => 'present'])) }}" 
                               class="px-2 py-0.5 rounded text-xs {{ $statusFilter === 'present' ? 'bg-emerald-600 text-white font-bold' : 'text-emerald-700 bg-emerald-50 hover:bg-emerald-100' }}">Present</a>
                            <a href="{{ route('staff.dashboard', array_merge(request()->query(), ['status' => 'late'])) }}" 
                               class="px-2 py-0.5 rounded text-xs {{ $statusFilter === 'late' ? 'bg-amber-600 text-white font-bold' : 'text-amber-800 bg-amber-50 hover:bg-amber-100' }}">Late</a>
                            <a href="{{ route('staff.dashboard', array_merge(request()->query(), ['status' => 'absent'])) }}" 
                               class="px-2 py-0.5 rounded text-xs {{ $statusFilter === 'absent' ? 'bg-rose-600 text-white font-bold' : 'text-rose-800 bg-rose-50 hover:bg-rose-100' }}">Absent</a>
                        </div>
                    </div>
                </div>

                <!-- MAIN ATTENDANCE TABLE CARD -->
                <div class="bg-white rounded-2xl border border-[#D5E0E3] shadow-xs overflow-hidden">
                    <div class="p-4 sm:p-5 border-b border-[#D5E0E3] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="text-sm sm:text-base font-bold text-[#12303A] flex items-center gap-2 truncate">
                                <span class="w-2 h-2 rounded-full bg-[#0F766E] shrink-0"></span>
                                <span>Attendance Logs (Read-Only Supervision)</span>
                            </h2>
                            <p class="text-xs text-[#50626B] mt-0.5 truncate">Total {{ $filteredAttendance->total() }} records matching current roster filter</p>
                        </div>

                        <!-- Action controls: Name Search + Export CSV + View Mode Toggle -->
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <!-- Name search -->
                            <div class="relative min-w-[150px] sm:min-w-[190px]">
                                <x-icon name="search" class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-[#50626B]" />
                                <input type="text" x-model="search" placeholder="Search employee..." 
                                       class="w-full pl-8 pr-3 py-1.5 bg-[#F1F5F6] border border-[#D5E0E3] rounded-xl text-xs text-[#12303A] placeholder-[#50626B]/60 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0F766E]/30 min-h-[34px]">
                            </div>

                            <!-- Export CSV Link -->
                            <a href="{{ route('staff.reports.index') }}" 
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white hover:bg-[#D9EFEC] text-[#0F766E] border border-[#D5E0E3] text-xs font-bold transition-all shadow-2xs min-h-[34px]">
                                <x-icon name="download" class="w-3.5 h-3.5 text-[#0F766E]" />
                                <span>Export CSV</span>
                            </a>

                            <!-- Card vs Table view mode toggle -->
                            <div class="flex items-center gap-1 bg-[#F1F5F6] p-0.5 rounded-xl border border-[#D5E0E3] shrink-0">
                                <button type="button" 
                                        @click="viewMode = 'cards'"
                                        :class="viewMode === 'cards' ? 'bg-white text-[#12303A] shadow-2xs font-bold' : 'text-[#50626B] hover:text-[#12303A] font-semibold'"
                                        class="px-2.5 py-1 rounded-lg text-xs transition-all flex items-center gap-1.5 cursor-pointer min-h-[30px]">
                                    <x-icon name="layout-grid" class="w-3.5 h-3.5 shrink-0" />
                                    <span>Cards</span>
                                </button>
                                <button type="button" 
                                        @click="viewMode = 'table'"
                                        :class="viewMode === 'table' ? 'bg-white text-[#12303A] shadow-2xs font-bold' : 'text-[#50626B] hover:text-[#12303A] font-semibold'"
                                        class="px-2.5 py-1 rounded-lg text-xs transition-all flex items-center gap-1.5 cursor-pointer min-h-[30px]">
                                    <x-icon name="table" class="w-3.5 h-3.5 shrink-0" />
                                    <span>Table</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- 1. MOBILE RESPONSIVE STACKED CARDS VIEW -->
                    <div x-show="viewMode === 'cards'" class="p-3.5 sm:p-4 space-y-3">
                        @forelse($filteredAttendance as $att)
                            <div x-show="!search || '{{ strtolower($att->employee->full_name ?? '') }}'.includes(search.toLowerCase()) || '{{ strtolower($att->employee->employee_id ?? '') }}'.includes(search.toLowerCase())"
                                 class="bg-white p-4 rounded-xl border border-[#D5E0E3] shadow-2xs hover:border-[#0F766E]/40 transition-colors space-y-3">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <img src="{{ $att->employee->avatar_url ?? asset('images/default-avatar.png') }}" alt="" class="w-10 h-10 rounded-full object-cover ring-1 ring-[#D5E0E3] shrink-0">
                                        <div class="min-w-0">
                                            <p class="text-xs font-bold text-[#12303A] truncate">{{ $att->employee->full_name ?? 'Unknown' }}</p>
                                            <p class="text-[11px] text-[#50626B] font-mono">{{ $att->employee->employee_id ?? 'N/A' }}</p>
                                        </div>
                                    </div>
                                    <x-status-chip :status="$att->status" />
                                </div>

                                <div class="grid grid-cols-2 gap-2 text-xs pt-2 border-t border-[#D5E0E3] bg-[#F1F5F6]/50 p-2.5 rounded-lg">
                                    <div>
                                        <span class="text-[10px] uppercase font-bold text-[#50626B] block">Shift</span>
                                        @if($att->shift)
                                            <span class="font-semibold text-[#12303A] flex items-center gap-1">
                                                <span>{{ $att->shift->type === 'night' ? 'Night' : 'Day' }}</span>
                                                <span class="text-[10px] text-[#50626B] font-mono">({{ $att->shift->start_time ? substr($att->shift->start_time, 0, 5) : '09:00' }}–{{ $att->shift->end_time ? substr($att->shift->end_time, 0, 5) : '18:00' }})</span>
                                            </span>
                                        @else
                                            <span class="text-[#50626B] italic">Default Day</span>
                                        @endif
                                    </div>
                                    <div>
                                        <span class="text-[10px] uppercase font-bold text-[#50626B] block">Date</span>
                                        <span class="font-mono text-[#12303A] font-medium">{{ $att->attendance_date ? \Carbon\Carbon::parse($att->attendance_date)->format('M d, Y') : '-' }}</span>
                                    </div>
                                    <div>
                                        <span class="text-[10px] uppercase font-bold text-[#50626B] block">Check In</span>
                                        <span class="font-mono font-bold text-[#12303A]">{{ $att->check_in ? \Carbon\Carbon::parse($att->check_in)->format('h:i A') : '--:--' }}</span>
                                        @if($att->late_minutes > 0)
                                            <span class="text-[10px] text-amber-700 block font-semibold">+{{ format_minutes_hm($att->late_minutes) }} late</span>
                                        @endif
                                    </div>
                                    <div>
                                        <span class="text-[10px] uppercase font-bold text-[#50626B] block">Check Out</span>
                                        <span class="font-mono font-bold text-[#12303A]">{{ $att->check_out ? \Carbon\Carbon::parse($att->check_out)->format('h:i A') : ($att->check_in ? 'In progress' : '--:--') }}</span>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="py-10 text-center text-[#50626B] text-xs">
                                <x-icon name="calendar-x" class="w-8 h-8 mx-auto text-[#50626B]/50 mb-2" />
                                <p class="font-bold text-[#12303A]">No attendance records found.</p>
                                <p class="mt-0.5">Try selecting another shift or period filter.</p>
                            </div>
                        @endforelse
                    </div>

                    <!-- 2. CONTAINED HORIZONTAL TABLE VIEW (Clean hairline styling, no zebra stripes) -->
                    <div x-show="viewMode === 'table'" class="w-full">
                        <div class="sm:hidden px-4 py-2 bg-[#F1F5F6] border-b border-[#D5E0E3] flex items-center justify-between text-[11px] text-[#50626B]">
                            <span>&larr; Swipe table horizontally &rarr;</span>
                        </div>

                        <div class="overflow-x-auto overscroll-x-contain pb-2">
                            <table class="w-full text-left text-xs whitespace-nowrap min-w-[700px]">
                                <thead class="bg-[#F1F5F6]/80 text-[#50626B] border-b border-[#D5E0E3]">
                                    <tr>
                                        <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider">Employee</th>
                                        <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider">Shift</th>
                                        <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider">In</th>
                                        <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider">Out</th>
                                        <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-center">Status</th>
                                        <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#D5E0E3] bg-white">
                                    @forelse($filteredAttendance as $att)
                                        <tr x-show="!search || '{{ strtolower($att->employee->full_name ?? '') }}'.includes(search.toLowerCase()) || '{{ strtolower($att->employee->employee_id ?? '') }}'.includes(search.toLowerCase())"
                                            class="hover:bg-[#F1F5F6]/60 transition-colors">
                                            <!-- Employee -->
                                            <td class="py-3.5 px-4 sm:px-6 align-middle">
                                                <div class="flex items-center gap-3">
                                                    <img src="{{ $att->employee->avatar_url ?? asset('images/default-avatar.png') }}" alt="" class="w-8 h-8 rounded-full object-cover ring-1 ring-[#D5E0E3] shrink-0">
                                                    <div class="min-w-0">
                                                        <p class="font-bold text-[#12303A] truncate">{{ $att->employee->full_name ?? 'Unknown' }}</p>
                                                        <span class="text-[11px] text-[#50626B] font-mono">{{ $att->employee->employee_id ?? 'N/A' }}</span>
                                                    </div>
                                                </div>
                                            </td>

                                            <!-- Shift with Night Shift cross-midnight detection -->
                                            <td class="py-3.5 px-4 sm:px-6 align-middle font-medium text-[#12303A]">
                                                @if($att->shift)
                                                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[11px] font-semibold {{ $att->shift->type === 'night' ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-amber-50 text-amber-800 border border-amber-200' }}">
                                                        <span>{{ $att->shift->type === 'night' ? 'Night' : 'Day' }}</span>
                                                        <span>{{ $att->shift->name }}</span>
                                                        @if($att->shift->type === 'night')
                                                            <span class="text-[9px] font-normal text-indigo-500">(overnight)</span>
                                                        @endif
                                                    </span>
                                                @else
                                                    <span class="text-[#50626B] italic">Standard Day</span>
                                                @endif
                                            </td>

                                            <!-- Check In -->
                                            <td class="py-3.5 px-4 sm:px-6 align-middle font-mono">
                                                @if($att->check_in)
                                                    <span class="font-bold text-[#12303A]">{{ \Carbon\Carbon::parse($att->check_in)->format('h:i A') }}</span>
                                                    @if($att->late_minutes > 0)
                                                        <span class="inline-flex items-center gap-0.5 px-1.5 py-0.2 rounded text-[10px] font-bold bg-[#FFF0D1] text-[#7A4A00] ml-1">
                                                            +{{ $att->late_minutes }}m
                                                        </span>
                                                    @endif
                                                @else
                                                    <span class="text-[#50626B]/60 font-sans italic">--:--</span>
                                                @endif
                                            </td>

                                            <!-- Check Out -->
                                            <td class="py-3.5 px-4 sm:px-6 align-middle font-mono">
                                                @if($att->check_out)
                                                    <span class="font-bold text-[#12303A]">{{ \Carbon\Carbon::parse($att->check_out)->format('h:i A') }}</span>
                                                @elseif($att->check_in)
                                                    <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700 bg-[#DDF3E6] px-2 py-0.5 rounded-full">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                        <span>On shift</span>
                                                    </span>
                                                @else
                                                    <span class="text-[#50626B]/60 font-sans italic">--:--</span>
                                                @endif
                                            </td>

                                            <!-- Status Chip -->
                                            <td class="py-3.5 px-4 sm:px-6 align-middle text-center">
                                                <x-status-chip :status="$att->status" />
                                            </td>

                                            <!-- Action (Inspect only) -->
                                            <td class="py-3.5 px-4 sm:px-6 align-middle text-right">
                                                <a href="{{ route('staff.attendance.show', $att) }}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#F1F5F6] hover:bg-[#D9EFEC] text-[#50626B] hover:text-[#0F766E] text-xs font-semibold transition-colors">
                                                    <span>Inspect</span>
                                                    <span>&rarr;</span>
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="py-10 text-center text-[#50626B]">
                                                No attendance records found for this view.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    @if($filteredAttendance->hasPages())
                        <div class="p-3.5 sm:p-4 border-t border-[#D5E0E3] bg-[#F1F5F6]/40">
                            {{ $filteredAttendance->links() }}
                        </div>
                    @endif
                </div>
            </div>

            <!-- RIGHT PANEL: 'NEEDS A LOOK' (300px on desktop, stacked below on mobile) -->
            <div class="lg:col-span-4 xl:w-[300px] space-y-4 shrink-0">
                
                <div class="bg-white rounded-2xl border border-[#D5E0E3] p-4 sm:p-5 shadow-xs relative overflow-hidden">
                    <div class="flex items-center justify-between pb-3 border-b border-[#D5E0E3]">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-amber-500 shrink-0"></span>
                            <h2 class="text-sm font-bold text-[#12303A] tracking-tight">Needs a look</h2>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $totalNeedsLook > 0 ? 'bg-[#FFF0D1] text-[#7A4A00]' : 'bg-[#DDF3E6] text-[#14683A]' }}">
                            {{ $totalNeedsLook }} {{ Str::plural('item', $totalNeedsLook) }}
                        </span>
                    </div>

                    <!-- Category 1: Late Arrivals with Minutes & Reason -->
                    <div class="mt-3 space-y-2.5">
                        <div class="flex items-center justify-between text-[11px] font-bold text-[#50626B] uppercase tracking-wider">
                            <span>Late Arrivals</span>
                            <span class="font-mono text-[#7A4A00]">{{ $needsLookLate->count() }}</span>
                        </div>

                        @forelse($needsLookLate->take(4) as $lateAtt)
                            <div class="p-2.5 rounded-xl bg-[#FFF0D1]/40 border border-[#FFE0A3] text-xs space-y-1">
                                <div class="flex items-center justify-between gap-1">
                                    <span class="font-bold text-[#12303A] truncate">{{ $lateAtt->employee->full_name ?? 'Staff member' }}</span>
                                    <span class="font-mono font-bold text-[#7A4A00] shrink-0">+{{ $lateAtt->late_minutes }}m</span>
                                </div>
                                <div class="flex items-center justify-between text-[11px] text-[#50626B]">
                                    @if($lateAtt->late_reason)
                                        <span class="text-emerald-800 font-semibold truncate" title="{{ $lateAtt->late_reason }}">
                                            &check; Reason: {{ Str::limit($lateAtt->late_reason, 20) }}
                                        </span>
                                    @else
                                        <span class="text-amber-800 font-semibold italic">No reason submitted</span>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-[#50626B] italic py-1">No late arrivals today.</p>
                        @endforelse
                    </div>

                    <!-- Category 2: Absences with No Leave Request -->
                    <div class="mt-4 pt-3 border-t border-[#D5E0E3] space-y-2.5">
                        <div class="flex items-center justify-between text-[11px] font-bold text-[#50626B] uppercase tracking-wider">
                            <span>Absences (No Leave)</span>
                            <span class="font-mono text-[#9F1619]">{{ $needsLookAbsent->count() }}</span>
                        </div>

                        @forelse($needsLookAbsent->take(4) as $absAtt)
                            <div class="p-2.5 rounded-xl bg-[#FDE3E3]/40 border border-[#FAC7C7] text-xs space-y-1">
                                <div class="flex items-center justify-between gap-1">
                                    <span class="font-bold text-[#12303A] truncate">{{ $absAtt->employee->full_name ?? 'Staff member' }}</span>
                                    <span class="text-[10px] font-bold text-[#9F1619] bg-[#FDE3E3] px-1.5 py-0.5 rounded">Unexcused</span>
                                </div>
                                <p class="text-[11px] text-[#50626B]">Shift: {{ $absAtt->shift->name ?? 'Assigned' }} &bull; No leave filed</p>
                            </div>
                        @empty
                            <p class="text-xs text-[#50626B] italic py-1">No unexcused absences.</p>
                        @endforelse
                    </div>

                    <!-- Category 3: Missing Clock-outs -->
                    <div class="mt-4 pt-3 border-t border-[#D5E0E3] space-y-2.5">
                        <div class="flex items-center justify-between text-[11px] font-bold text-[#50626B] uppercase tracking-wider">
                            <span>Missing Clock-outs</span>
                            <span class="font-mono text-[#1E4E8C]">{{ $needsLookMissingOut->count() }}</span>
                        </div>

                        @forelse($needsLookMissingOut->take(4) as $missAtt)
                            <div class="p-2.5 rounded-xl bg-[#E0ECFB]/40 border border-[#C6DEF8] text-xs space-y-1">
                                <div class="flex items-center justify-between gap-1">
                                    <span class="font-bold text-[#12303A] truncate">{{ $missAtt->employee->full_name ?? 'Staff member' }}</span>
                                    <span class="font-mono text-[11px] text-[#1E4E8C] font-semibold">In: {{ \Carbon\Carbon::parse($missAtt->check_in)->format('h:i A') }}</span>
                                </div>
                                <p class="text-[11px] text-[#50626B]">Still checked in &bull; {{ $missAtt->shift->name ?? 'Active Shift' }}</p>
                            </div>
                        @empty
                            <p class="text-xs text-[#50626B] italic py-1">All check-outs accounted for.</p>
                        @endforelse
                    </div>

                    <!-- Read-Only Notice at Panel Bottom -->
                    <div class="mt-4 pt-3 border-t border-[#D5E0E3] text-[11px] text-[#50626B] flex items-center gap-1.5">
                        <x-icon name="info" class="w-3.5 h-3.5 text-[#0F766E] shrink-0" />
                        <span>Staff monitor queue only. To approve or modify records, contact Admin.</span>
                    </div>
                </div>

                <!-- QUICK NAVIGATION LINKS CARD -->
                <div class="bg-white rounded-2xl border border-[#D5E0E3] p-4 shadow-xs space-y-2">
                    <span class="text-xs font-semibold text-[#50626B] uppercase tracking-wider block">Staff Direct Views</span>
                    <div class="space-y-1 text-xs">
                        <a href="{{ route('staff.employees.index') }}" class="flex items-center justify-between p-2 rounded-xl hover:bg-[#F1F5F6] text-[#12303A] transition-colors">
                            <span class="flex items-center gap-2">
                                <x-icon name="users" class="w-3.5 h-3.5 text-[#0F766E]" />
                                <span>Employee Roster</span>
                            </span>
                            <span class="text-[11px] text-[#50626B] font-mono">{{ $totalEmployees }}</span>
                        </a>
                        <a href="{{ route('staff.leave.index') }}" class="flex items-center justify-between p-2 rounded-xl hover:bg-[#F1F5F6] text-[#12303A] transition-colors">
                            <span class="flex items-center gap-2">
                                <x-icon name="calendar-days" class="w-3.5 h-3.5 text-[#0F766E]" />
                                <span>Leave Records</span>
                            </span>
                            <span class="text-[11px] text-[#50626B] font-mono">{{ $pendingLeaves }}</span>
                        </a>
                        <a href="{{ route('staff.overtime.index') }}" class="flex items-center justify-between p-2 rounded-xl hover:bg-[#F1F5F6] text-[#12303A] transition-colors">
                            <span class="flex items-center gap-2">
                                <x-icon name="clock" class="w-3.5 h-3.5 text-[#0F766E]" />
                                <span>Overtime Ledger</span>
                            </span>
                            <span class="text-[11px] text-[#50626B] font-mono">{{ $totalOvertimeHours }}h</span>
                        </a>
                        <a href="{{ route('staff.extra-work.index') }}" class="flex items-center justify-between p-2 rounded-xl hover:bg-[#F1F5F6] text-[#12303A] transition-colors">
                            <span class="flex items-center gap-2">
                                <x-icon name="house" class="w-3.5 h-3.5 text-[#0F766E]" />
                                <span>Remote & Extra Work</span>
                            </span>
                            <x-icon name="chevron-right" class="w-3.5 h-3.5 text-[#50626B]" />
                        </a>
                    </div>
                </div>

            </div>
        </div>

        <!-- 5. MONTHLY WORK SUMMARY & OBSERVATIONAL CHARTS -->
        <div class="bg-white rounded-2xl border border-[#D5E0E3] p-5 sm:p-6 shadow-xs relative overflow-hidden">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between pb-4 border-b border-[#D5E0E3] gap-3">
                <div>
                    <h3 class="text-base font-bold text-[#12303A] flex items-center gap-2">
                        <x-icon name="clipboard-list" class="w-4 h-4 text-[#0F766E]" />
                        <span>Workforce Monthly Summary &bull; {{ $dashboardMonthlySummary['label'] }}</span>
                    </h3>
                    <p class="text-xs text-[#50626B] mt-0.5">Monthly shifts, office hours, and remote work</p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('staff.reports.monthly', ['month' => $dashboardMonthlySummary['month']]) }}" class="px-3 py-1.5 rounded-xl bg-[#0F766E] text-white text-xs font-bold hover:bg-[#0B5C55] transition-colors">
                        Full Monthly Report &rarr;
                    </a>
                </div>
            </div>

            <!-- Monthly 4 pillars -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mt-4 text-xs">
                <div class="p-3.5 rounded-xl bg-[#F1F5F6] border border-[#D5E0E3]">
                    <span class="text-[10px] uppercase font-bold text-[#50626B] block">Days Worked</span>
                    <span class="text-xl font-black text-[#12303A] tabular-nums">{{ $dashboardMonthlySummary['days_worked'] }} shifts</span>
                    <span class="text-[11px] text-[#50626B] block mt-1">Rate: {{ $dashboardMonthlySummary['attendance_rate'] }}%</span>
                </div>
                <div class="p-3.5 rounded-xl bg-[#F1F5F6] border border-[#D5E0E3]">
                    <span class="text-[10px] uppercase font-bold text-[#50626B] block">Office Hours</span>
                    <span class="text-xl font-black text-[#12303A] tabular-nums">{{ format_hours_hm($dashboardMonthlySummary['office_hours']) }}</span>
                    <span class="text-[11px] text-purple-700 block mt-1">+{{ format_hours_hm($dashboardMonthlySummary['overtime_hours']) }} OT</span>
                </div>
                <div class="p-3.5 rounded-xl bg-[#F1F5F6] border border-[#D5E0E3]">
                    <span class="text-[10px] uppercase font-bold text-[#50626B] block">Remote & Extra</span>
                    <span class="text-xl font-black text-[#0F766E] tabular-nums">+{{ format_hours_hm($dashboardMonthlySummary['extra_hours']) }}</span>
                    <span class="text-[11px] text-[#50626B] block mt-1">{{ format_hours_hm($dashboardMonthlySummary['remote_hours']) }} Remote</span>
                </div>
                <div class="p-3.5 rounded-xl bg-[#F1F5F6] border border-[#D5E0E3]">
                    <span class="text-[10px] uppercase font-bold text-[#50626B] block">Total Productive</span>
                    <span class="text-xl font-black text-[#12303A] tabular-nums">{{ format_hours_hm($dashboardMonthlySummary['grand_total_hours']) }}</span>
                    <span class="text-[11px] text-emerald-700 block mt-1">{{ $dashboardMonthlySummary['punctuality_rate'] }}% on-time</span>
                </div>
            </div>
        </div>

        <!-- 2 Visual Gauges (Staff Status Doughnut & Shift Deployment Bar) -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div class="bg-white p-5 rounded-2xl border border-[#D5E0E3] shadow-xs">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-xs font-bold text-[#12303A] uppercase tracking-wider flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-[#0F766E]"></span>
                        <span>Attendance Punctuality Breakdown</span>
                    </h3>
                    <span class="text-[11px] font-semibold text-[#0F766E] bg-[#D9EFEC] px-2 py-0.5 rounded-full">Live</span>
                </div>
                <div class="h-48 relative flex items-center justify-center">
                    <canvas id="staffStatusChart"></canvas>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-[#D5E0E3] shadow-xs">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-xs font-bold text-[#12303A] uppercase tracking-wider flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                        <span>Shift Deployment Balance</span>
                    </h3>
                    <span class="text-[11px] font-semibold text-slate-700 bg-slate-100 px-2 py-0.5 rounded-full">Dual Shift</span>
                </div>
                <div class="h-48 relative flex items-center justify-center">
                    <canvas id="staffShiftChart"></canvas>
                </div>
            </div>
        </div>

    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const isDark = () => document.documentElement.classList.contains('dark');
            // CHART 1: Staff Status Distribution (Doughnut)
            const staffStatusCtx = document.getElementById('staffStatusChart');
            let staffStatusChart = null;
            if (staffStatusCtx) {
                staffStatusChart = new Chart(staffStatusCtx, {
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
                            borderColor: isDark() ? '#142832' : '#ffffff',
                            hoverOffset: 4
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
                                    boxWidth: 8,
                                    padding: 8,
                                    usePointStyle: true,
                                    font: { family: 'Inter', weight: '600', size: 10 }
                                }
                            }
                        }
                    }
                });
            }

            // CHART 2: Staff Shift Deployment Balance (Bar)
            const staffShiftCtx = document.getElementById('staffShiftChart');
            let staffShiftChart = null;
            if (staffShiftCtx) {
                staffShiftChart = new Chart(staffShiftCtx, {
                    type: 'bar',
                    data: {
                        labels: ['Day Shift (09:00 - 18:00)', 'Night Shift (20:00 - 05:00)'],
                        datasets: [{
                            label: 'Assigned Headcount',
                            data: [{{ $dayShiftCount }}, {{ $nightShiftCount }}],
                            backgroundColor: ['#f59e0b', '#6366f1'],
                            borderRadius: 8,
                            barPercentage: 0.5
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: { precision: 0, font: { family: 'Inter', weight: '500', size: 10 } },
                                grid: { color: isDark() ? 'rgba(255, 255, 255, 0.08)' : 'rgba(213, 224, 227, 0.6)' }
                            },
                            x: {
                                ticks: { font: { family: 'Inter', weight: '600', size: 10 } },
                                grid: { display: false }
                            }
                        }
                    }
                });
            }

            window.addEventListener('inscript:theme-changed', function () {
                const darkNow = isDark();
                if (staffStatusChart) {
                    staffStatusChart.data.datasets[0].borderColor = darkNow ? '#142832' : '#ffffff';
                    staffStatusChart.update('none');
                }
                if (staffShiftChart) {
                    staffShiftChart.options.scales.y.grid.color = darkNow ? 'rgba(255, 255, 255, 0.08)' : 'rgba(213, 224, 227, 0.6)';
                    staffShiftChart.update('none');
                }
            });
        });
    </script>
    @endpush
</x-app-layout>
