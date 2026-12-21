<x-app-layout>
    <x-slot name="header">Staff &bull; Attendance Monitoring</x-slot>

    <div class="space-y-4 sm:space-y-6 w-full max-w-full overflow-hidden min-w-0" x-data="{
        viewMode: 'cards',
        init() {
            if (window.innerWidth >= 1024) {
                this.viewMode = 'table';
            }
        }
    }">
        <!-- Top Action Header -->
        <x-page-banner
            :title="$title ?? 'Attendance Monitoring'"
            subtitle="Read-only monitoring of employee attendance, timestamps, and work hours"
            icon="calendar-check"
            badge="Staff Supervisory"
        >
            <x-slot:actions>
                <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                    <a href="{{ route('staff.attendance.index') }}" 
                       class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl text-xs font-bold transition-all min-h-[42px] sm:min-h-0 flex-1 sm:flex-initial text-center shrink-0 {{ request()->routeIs('staff.attendance.index') ? 'bg-white text-[#0F766E] shadow-md font-black' : 'bg-white/15 text-white border border-white/25 hover:bg-white/25' }}">
                        <span>All Records</span>
                    </a>
                    <a href="{{ route('staff.attendance.dayShift') }}" 
                       class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl text-xs font-bold transition-all min-h-[42px] sm:min-h-0 flex-1 sm:flex-initial text-center shrink-0 {{ request()->routeIs('staff.attendance.dayShift') ? 'bg-white text-amber-800 shadow-md font-black' : 'bg-white/15 text-white border border-white/25 hover:bg-white/25' }}">
                        <span>🌞 Day Shift</span>
                    </a>
                    <a href="{{ route('staff.attendance.nightShift') }}" 
                       class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl text-xs font-bold transition-all min-h-[42px] sm:min-h-0 flex-1 sm:flex-initial text-center shrink-0 {{ request()->routeIs('staff.attendance.nightShift') ? 'bg-white text-indigo-800 shadow-md font-black' : 'bg-white/15 text-white border border-white/25 hover:bg-white/25' }}">
                        <span>🌙 Night Shift</span>
                    </a>
                </div>
            </x-slot:actions>
        </x-page-banner>

        @if(!empty($activeFilterHoliday) || (isset($activeHolidaysInView) && $activeHolidaysInView->isNotEmpty()))
            <div class="rounded-2xl border border-indigo-200 dark:border-indigo-500/30 bg-indigo-50/80 dark:bg-indigo-950/30 px-4 py-3.5 sm:px-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-2xs">
                <div class="flex items-start sm:items-center gap-3">
                    <span class="w-9 h-9 rounded-xl bg-indigo-600 text-white flex items-center justify-center shrink-0 text-base shadow-xs">🎉</span>
                    <div class="text-xs sm:text-sm text-indigo-950 dark:text-indigo-100">
                        @if(!empty($activeFilterHoliday))
                            <p class="font-bold">Holiday Period Active: {{ $activeFilterHoliday->name }}</p>
                            <p class="text-[11px] sm:text-xs text-indigo-800/80 dark:text-indigo-200/80">
                                {{ $activeFilterHoliday->formatted_period }} ({{ $activeFilterHoliday->duration }} {{ $activeFilterHoliday->duration === 1 ? 'day' : 'days' }} &middot; {{ $activeFilterHoliday->type_label }}). Non-working day for office hours; genuine attendance remains preserved.
                            </p>
                        @else
                            <p class="font-bold">
                                Holidays in Selected View ({{ $activeHolidaysInView->count() }}):
                                {{ $activeHolidaysInView->pluck('name')->implode(', ') }}
                            </p>
                            <p class="text-[11px] sm:text-xs text-indigo-800/80 dark:text-indigo-200/80">
                                Active holiday dates are excluded from expected office working days.
                            </p>
                        @endif
                    </div>
                </div>
                @if(\Illuminate\Support\Facades\Route::has('staff.holidays.index'))
                    <a href="{{ route('staff.holidays.index') }}" class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-xl bg-white dark:bg-slate-900 border border-indigo-200 dark:border-indigo-700 text-indigo-700 dark:text-indigo-300 text-xs font-bold hover:bg-indigo-100/70 transition-colors shrink-0">
                        View Holiday Calendar &rarr;
                    </a>
                @endif
            </div>
        @endif

        <!-- Filters Bar -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-[#D5E0E3] shadow-xs">
            <form action="{{ url()->current() }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <div class="min-w-0">
                    <label class="block text-xs font-semibold text-[#50626B] uppercase tracking-wider mb-1.5">Search Employee</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Name or ID..." 
                           class="w-full px-3.5 py-2.5 sm:py-2 bg-[#F1F5F6] border border-[#D5E0E3] rounded-xl text-xs text-[#12303A] placeholder-[#50626B]/50 shadow-2xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0F766E] min-h-[42px] sm:min-h-0">
                </div>

                <div class="min-w-0">
                    <label class="block text-xs font-semibold text-[#50626B] uppercase tracking-wider mb-1.5">Date</label>
                    <input type="date" name="date" value="{{ request('date') }}" 
                           class="w-full px-3.5 py-2.5 sm:py-2 bg-[#F1F5F6] border border-[#D5E0E3] rounded-xl text-xs font-mono text-[#12303A] shadow-2xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0F766E] min-h-[42px] sm:min-h-0">
                </div>

                <div class="min-w-0">
                    <label class="block text-xs font-semibold text-[#50626B] uppercase tracking-wider mb-1.5">Status</label>
                    <select name="status" class="w-full px-3.5 py-2.5 sm:py-2 bg-[#F1F5F6] border border-[#D5E0E3] rounded-xl text-xs text-[#12303A] shadow-2xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0F766E] min-h-[42px] sm:min-h-0">
                        <option value="">All Statuses</option>
                        <option value="present" {{ request('status') === 'present' ? 'selected' : '' }}>🟢 Present</option>
                        <option value="late" {{ request('status') === 'late' ? 'selected' : '' }}>🟠 Late</option>
                        <option value="absent" {{ request('status') === 'absent' ? 'selected' : '' }}>🔴 Absent</option>
                        <option value="half_day" {{ request('status') === 'half_day' ? 'selected' : '' }}>🟡 Half Day</option>
                        <option value="leave" {{ request('status') === 'leave' ? 'selected' : '' }}>🔵 Leave</option>
                        <option value="holiday" {{ request('status') === 'holiday' ? 'selected' : '' }}>🎉 Holiday</option>
                        <option value="holiday_worked" {{ request('status') === 'holiday_worked' ? 'selected' : '' }}>⭐ Holiday Worked</option>
                        <option value="off_day" {{ request('status') === 'off_day' ? 'selected' : '' }}>⚪ Weekend Off</option>
                        <option value="wfh" {{ request('status') === 'wfh' ? 'selected' : '' }}>🏠 Work From Home (WFH)</option>
                        <option value="hybrid" {{ request('status') === 'hybrid' ? 'selected' : '' }}>🔀 Hybrid Work (HYB)</option>
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 py-2.5 sm:py-2 px-4 bg-[#0F766E] hover:bg-[#0B5C55] text-white rounded-xl text-xs font-bold shadow-xs transition-all min-h-[42px] sm:min-h-0 text-center cursor-pointer">
                        Filter Roster
                    </button>
                    @if(request()->hasAny(['search', 'date', 'status']))
                        <a href="{{ url()->current() }}" class="py-2.5 sm:py-2 px-3.5 bg-[#F1F5F6] hover:bg-[#D9EFEC] text-[#50626B] rounded-xl text-xs font-semibold transition-all min-h-[42px] sm:min-h-0 flex items-center justify-center">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Attendance Table Card & View Toggle -->
        <div class="bg-white rounded-2xl border border-[#D5E0E3] shadow-xs overflow-hidden w-full max-w-full">
            <div class="p-4 sm:p-5 border-b border-[#D5E0E3] flex flex-col sm:flex-row sm:items-center justify-between gap-3 min-w-0">
                <div class="min-w-0">
                    <h3 class="text-sm sm:text-base font-bold text-[#12303A] tracking-tight flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#0F766E] shrink-0"></span>
                        <span>Attendance Timeline</span>
                    </h3>
                    <p class="text-xs text-[#50626B] mt-0.5 truncate">Total {{ $attendances->total() }} records matching your search</p>
                </div>

                <!-- View Switcher -->
                <div class="flex items-center gap-1 bg-[#F1F5F6] p-1 rounded-xl shrink-0 self-start sm:self-auto border border-[#D5E0E3]">
                    <button type="button" 
                            @click="viewMode = 'cards'"
                            :class="viewMode === 'cards' ? 'bg-white text-[#12303A] shadow-2xs font-bold' : 'text-[#50626B] hover:text-[#12303A] font-semibold'"
                            class="px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5 min-h-[32px] cursor-pointer">
                        <x-icon name="layout-grid" class="w-3.5 h-3.5 shrink-0" />
                        <span>Cards</span>
                    </button>
                    <button type="button" 
                            @click="viewMode = 'table'"
                            :class="viewMode === 'table' ? 'bg-white text-[#12303A] shadow-2xs font-bold' : 'text-[#50626B] hover:text-[#12303A] font-semibold'"
                            class="px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5 min-h-[32px] cursor-pointer">
                        <x-icon name="table" class="w-3.5 h-3.5 shrink-0" />
                        <span>Table</span>
                    </button>
                </div>
            </div>

            <!-- 1. MOBILE RESPONSIVE CARDS VIEW -->
            <div x-show="viewMode === 'cards'" class="p-3.5 sm:p-5">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 sm:gap-4">
                    @forelse($attendances as $att)
                        @php
                            $attHoliday = ($holidayMap ?? [])[$att->attendance_date->toDateString()] ?? null;
                            $isWorkedOnHoliday = $attHoliday && ($att->check_in || in_array($att->status, ['present', 'late', 'half_day', 'off_day_work'], true));
                            $effectiveStatus = ($attHoliday && !$isWorkedOnHoliday && in_array($att->status, ['absent', 'holiday'], true)) ? 'holiday' : $att->status;
                            $badge = $att->status_badge;
                        @endphp
                        <div class="bg-white p-4 sm:p-5 rounded-xl border border-[#D5E0E3] shadow-2xs hover:border-[#0F766E]/50 transition-all flex flex-col justify-between gap-3.5 min-w-0">
                            <!-- Card Header: Date & Status -->
                            <div class="flex items-start justify-between gap-2 min-w-0">
                                <div class="min-w-0">
                                    <span class="text-xs font-mono font-bold text-[#12303A] block">
                                        {{ $att->attendance_date->format('d/m/Y') }}
                                    </span>
                                    <span class="text-[11px] text-[#50626B] font-medium block">
                                        {{ $att->attendance_date->format('l') }}
                                    </span>
                                    @if($attHoliday)
                                        <span class="mt-0.5 inline-flex items-center gap-1 text-[10px] font-semibold text-indigo-700 truncate">
                                            🎉 {{ $attHoliday->name }}
                                        </span>
                                    @endif
                                </div>
                                <div class="flex flex-col items-end gap-1 shrink-0">
                                    <x-status-chip :status="$effectiveStatus" :label="$effectiveStatus === 'holiday' ? '🎉 HOLIDAY' : null" />
                                    @if($isWorkedOnHoliday)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[9px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 whitespace-nowrap">
                                            🎉 HOLIDAY WORK
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <!-- Middle Section: Employee & Shift -->
                            <div class="p-3 bg-[#F1F5F6]/60 rounded-xl border border-[#D5E0E3] space-y-2">
                                @if($att->employee)
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <img src="{{ $att->employee->avatar_url }}" alt="" class="w-9 h-9 rounded-xl object-cover ring-1 ring-[#D5E0E3] shrink-0">
                                    <div class="min-w-0">
                                        <p class="font-bold text-[#12303A] text-xs truncate">{{ $att->employee->full_name }}</p>
                                        <p class="text-[11px] text-[#50626B] font-mono">{{ $att->employee->employee_id }}</p>
                                    </div>
                                </div>
                                @endif

                                <div class="grid grid-cols-2 gap-2 pt-2 border-t border-[#D5E0E3] text-[11px]">
                                    <div>
                                        <span class="text-[10px] uppercase font-bold text-[#50626B] block">Check-In</span>
                                        @if($att->check_in)
                                            <span class="font-mono font-bold text-[#12303A]">{{ $att->formatted_check_in }}</span>
                                            @if($att->late_minutes > 0)
                                                <span class="text-[10px] text-amber-700 block font-semibold">+{{ $att->late_minutes }}m late</span>
                                            @endif
                                        @else
                                            <span class="text-[#50626B] italic">No check-in</span>
                                        @endif
                                    </div>
                                    <div>
                                        <span class="text-[10px] uppercase font-bold text-[#50626B] block">Check-Out</span>
                                        @if($att->check_out)
                                            <span class="font-mono font-bold text-[#12303A]">{{ $att->formatted_check_out }}</span>
                                        @else
                                            <span class="text-[#50626B] italic">{{ $att->check_in ? 'In progress' : '—' }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <!-- Footer: Hours & Inspection -->
                            <div class="pt-2 border-t border-[#D5E0E3] flex items-center justify-between text-xs">
                                <div>
                                    <span class="text-[10px] text-[#50626B] block">Work Duration:</span>
                                    <span class="font-mono font-bold text-[#12303A]">{{ $att->formatted_duration }}</span>
                                </div>
                                <a href="{{ route('staff.attendance.show', $att) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-[#F1F5F6] hover:bg-[#D9EFEC] text-[#50626B] hover:text-[#0F766E] text-xs font-bold transition-all shadow-2xs min-h-[34px]">
                                    <span>Inspect</span>
                                    <span>&rarr;</span>
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full py-12 text-center text-[#50626B] text-xs">
                            <x-icon name="calendar-x" class="w-10 h-10 mx-auto text-[#50626B]/50 mb-2" />
                            <p class="font-bold text-[#12303A] text-sm">No attendance records found.</p>
                            <p class="mt-1">Try adjusting your date range or status filters above.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- 2. CONTAINED HORIZONTAL TABLE VIEW (12px muted headers, 13px row padding, hairline dividers, no zebra) -->
            <div x-show="viewMode === 'table'" class="w-full">
                <!-- Mobile Swipe Hint -->
                <div class="sm:hidden px-4 py-2 bg-[#F1F5F6] border-b border-[#D5E0E3] flex items-center justify-between text-[11px] text-[#50626B] font-medium">
                    <span>&larr; Swipe table horizontally &rarr;</span>
                    <span class="font-mono text-[10px]">9 Columns</span>
                </div>

                <div class="overflow-x-auto overscroll-x-contain pb-2">
                    <table class="w-full text-left text-xs min-w-[850px] whitespace-nowrap">
                        <thead class="bg-[#F1F5F6]/80 text-[#50626B] border-b border-[#D5E0E3]">
                            <tr>
                                <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-left align-middle">Date</th>
                                <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-left align-middle">Name</th>
                                <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-left align-middle">In Time</th>
                                <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-left align-middle">Out Time</th>
                                <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-center align-middle"><span class="inline-flex items-center justify-center gap-1"><span>🌞</span><span>Day</span></span></th>
                                <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-center align-middle"><span class="inline-flex items-center justify-center gap-1"><span>🌙</span><span>Night</span></span></th>
                                <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-center align-middle">Work Hours</th>
                                <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-center align-middle">Status</th>
                                <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-right align-middle">Inspection</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#D5E0E3] bg-white">
                            @forelse($attendances as $att)
                                @php
                                    $attHoliday = ($holidayMap ?? [])[$att->attendance_date->toDateString()] ?? null;
                                    $isWorkedOnHoliday = $attHoliday && ($att->check_in || in_array($att->status, ['present', 'late', 'half_day', 'off_day_work'], true));
                                    $effectiveStatus = ($attHoliday && !$isWorkedOnHoliday && in_array($att->status, ['absent', 'holiday'], true)) ? 'holiday' : $att->status;
                                @endphp
                                <tr class="hover:bg-[#F1F5F6]/60 transition-colors">
                                    <td class="py-3.5 px-4 sm:px-6 font-mono font-medium text-[#12303A] align-middle">
                                        {{ $att->attendance_date->format('d/m/Y') }}
                                        <span class="block text-[10px] text-[#50626B] font-normal font-sans">{{ $att->attendance_date->format('l') }}</span>
                                        @if($attHoliday)
                                            <span class="mt-0.5 inline-flex items-center gap-1 text-[10px] font-semibold font-sans text-indigo-700" title="{{ $attHoliday->name }}">
                                                🎉 {{ \Illuminate\Support\Str::limit($attHoliday->name, 22) }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 sm:px-6 align-middle">
                                        @if($att->employee)
                                        <div class="flex items-center gap-3">
                                            <img src="{{ $att->employee->avatar_url }}" alt="" class="w-8 h-8 rounded-full object-cover ring-1 ring-[#D5E0E3] shrink-0">
                                            <div class="min-w-0">
                                                <p class="font-bold text-[#12303A] truncate">{{ $att->employee->full_name }}</p>
                                                <span class="text-[11px] text-[#50626B] font-mono">{{ $att->employee->employee_id }}</span>
                                            </div>
                                        </div>
                                        @else
                                        <span class="text-xs text-[#50626B] italic">Unknown Employee</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 sm:px-6 font-mono align-middle">
                                        @if($att->check_in)
                                            <span class="font-bold text-[#12303A] text-xs">{{ $att->formatted_check_in }}</span>
                                            @if($att->late_minutes > 0)
                                                <span class="inline-flex items-center gap-0.5 px-1.5 py-0.2 rounded text-[10px] font-bold bg-[#FFF0D1] text-[#7A4A00] block w-max mt-0.5">
                                                    +{{ $att->late_minutes }}m late
                                                </span>
                                            @endif
                                        @else
                                            <span class="text-[#50626B] italic">No check-in</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 sm:px-6 font-mono align-middle">
                                        @if($att->check_out)
                                            <span class="font-bold text-[#12303A] text-xs">{{ $att->formatted_check_out }}</span>
                                        @else
                                            @if($att->check_in)
                                                <span class="inline-flex items-center gap-1.5 text-emerald-700 font-bold text-[11px] bg-[#DDF3E6] px-2.5 py-0.5 rounded-full border border-[#C3EAD2] whitespace-nowrap shrink-0">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping shrink-0"></span>
                                                    <span>In&nbsp;progress</span>
                                                </span>
                                            @else
                                                <span class="text-[#50626B] font-sans">&mdash;</span>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 sm:px-6 text-center align-middle">
                                        @if($att->is_day_active)
                                            <span class="inline-flex items-center justify-center w-6 h-6 rounded-lg bg-amber-400 text-amber-950 font-black text-xs shadow-xs ring-2 ring-amber-300" title="Day Shift: Completed (Active)">🌞</span>
                                        @else
                                            <span class="inline-flex items-center justify-center w-6 h-6 rounded-lg border border-[#D5E0E3] bg-[#F1F5F6] text-[#50626B]/50 text-xs" title="{{ $att->is_day_shift ? ($att->check_in ? 'Day Shift: In Progress (Pending Punch Out)' : 'Day Shift: Assigned (Pending Punch In)') : 'Not Assigned to Day Shift' }}">🌞</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 sm:px-6 text-center align-middle">
                                        @if($att->is_night_shift)
                                            <span class="inline-flex items-center justify-center w-6 h-6 rounded-lg bg-indigo-600 text-white font-bold text-xs shadow-xs ring-2 ring-indigo-300" title="Night Shift: Active">🌙</span>
                                        @else
                                            <span class="inline-flex items-center justify-center w-6 h-6 rounded-lg border border-[#D5E0E3] bg-[#F1F5F6] text-[#50626B]/50 text-xs" title="Not Assigned to Night Shift">🌙</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 sm:px-6 font-mono text-center align-middle">
                                        <span class="font-bold text-[#12303A] text-xs">{{ $att->formatted_duration }}</span>
                                        @if($att->overtime_hours > 0)
                                            <span class="inline-flex items-center gap-1 px-1.5 py-0.2 rounded text-[10px] font-bold text-purple-700 bg-purple-50 border border-purple-200 mt-0.5 block w-max mx-auto">
                                                +{{ $att->overtime_hours }}h OT
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 sm:px-6 text-center align-middle">
                                        <div class="inline-flex flex-col items-center gap-1">
                                            <x-status-chip :status="$effectiveStatus" :label="$effectiveStatus === 'holiday' ? '🎉 HOLIDAY' : null" />
                                            @if($isWorkedOnHoliday)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[9px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 whitespace-nowrap" title="Worked during {{ $attHoliday->name }}">
                                                    🎉 HOLIDAY WORK
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 sm:px-6 text-right align-middle">
                                        <a href="{{ route('staff.attendance.show', $att) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-[#F1F5F6] hover:bg-[#D9EFEC] text-[#50626B] hover:text-[#0F766E] text-xs font-bold transition-all shadow-2xs min-h-[32px]">
                                            <span>Inspect</span>
                                            <span>&rarr;</span>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="py-12 text-center text-[#50626B]">No attendance entries match your filters.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if($attendances->hasPages())
                <div class="p-4 border-t border-[#D5E0E3] bg-[#F1F5F6]/40">
                    {{ $attendances->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
