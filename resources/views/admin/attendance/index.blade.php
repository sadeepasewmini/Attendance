<x-app-layout>
    <x-slot name="header">Attendance Management</x-slot>

    <!-- Top Action Header (Signature Red Page Banner matching Day & Night Shifts) -->
    <x-page-banner
        title="Master Attendance Records"
        subtitle="Centralized real-time workforce attendance tracking, shift deployments, and approval queues."
        icon="calendar-check"
        badge="Attendance Command"
    >
        <x-slot:actions>
            <div class="flex flex-col xs:flex-row xs:flex-wrap items-stretch xs:items-center gap-2 w-full sm:w-auto">
                <a href="{{ route('admin.reports.export', ['type' => 'attendance']) }}" class="w-full xs:w-auto xs:flex-1 sm:flex-initial inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all duration-200 hover:border-white/40 cursor-pointer shadow-xs active:scale-95 text-center shrink-0">
                    <x-icon name="download" class="w-3.5 h-3.5 text-white shrink-0" />
                    <span class="whitespace-nowrap">Export CSV</span>
                </a>
                <a href="{{ route('admin.reports.monthly') }}" class="w-full xs:w-auto xs:flex-1 sm:flex-initial inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all duration-200 hover:border-white/40 cursor-pointer shadow-xs active:scale-95 text-center shrink-0">
                    <x-icon name="bar-chart-2" class="w-3.5 h-3.5 text-white shrink-0" />
                    <span class="whitespace-nowrap">Monthly Summary</span>
                </a>
                <button onclick="document.getElementById('quickClockModal').classList.remove('hidden')" type="button" class="w-full xs:w-auto xs:flex-1 sm:flex-initial inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all duration-200 hover:border-white/40 cursor-pointer shadow-xs active:scale-95 text-center shrink-0">
                    <x-icon name="clock" class="w-3.5 h-3.5 text-white shrink-0" />
                    <span class="whitespace-nowrap">Log attendance</span>
                </button>
                <a href="{{ route('admin.attendance.create') }}" class="w-full xs:w-auto xs:flex-1 sm:flex-initial inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white hover:bg-[#F4F6F8] text-[#C71D21] text-xs font-black shadow-md shadow-black/10 transition-all duration-200 hover:scale-105 active:scale-95 border border-white/80 cursor-pointer text-center shrink-0">
                    <x-icon name="plus" class="w-3.5 h-3.5 text-[#C71D21] shrink-0" stroke-width="2.5" />
                    <span class="whitespace-nowrap">Add Attendance</span>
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
                            {{ $activeFilterHoliday->formatted_period }} ({{ $activeFilterHoliday->duration }} {{ $activeFilterHoliday->duration === 1 ? 'day' : 'days' }} &middot; {{ $activeFilterHoliday->type_label }}). Non-working day for office hours; genuine check-ins remain preserved.
                        </p>
                    @else
                        <p class="font-bold">
                            Holidays in Selected View ({{ $activeHolidaysInView->count() }}):
                            {{ $activeHolidaysInView->pluck('name')->implode(', ') }}
                        </p>
                        <p class="text-[11px] sm:text-xs text-indigo-800/80 dark:text-indigo-200/80">
                            Active holiday dates are excluded from expected office working days and will not mark employees absent.
                        </p>
                    @endif
                </div>
            </div>
            @if(\Illuminate\Support\Facades\Route::has('admin.holidays.index'))
                <a href="{{ route('admin.holidays.index') }}" class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-xl bg-white dark:bg-slate-900 border border-indigo-200 dark:border-indigo-700 text-indigo-700 dark:text-indigo-300 text-xs font-bold hover:bg-indigo-100/70 transition-colors shrink-0">
                    Manage Holidays &rarr;
                </a>
            @endif
        </div>
    @endif

    <!-- Search & Dynamic Filter Panel (Pixel-Perfect Alignment Across Viewports) -->
    <div class="bg-white p-3.5 xs:p-4 sm:p-5 lg:p-6 rounded-2xl sm:rounded-2xl border border-[#DDE4E9] shadow-xs">
        <form action="{{ route('admin.attendance.index') }}" method="GET" class="space-y-3 sm:space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-6 lg:grid-cols-12 gap-3 sm:gap-3.5 xl:gap-4 items-end">
                
                <!-- Employee Search (Generous width to avoid placeholder truncation) -->
                <div class="sm:col-span-2 md:col-span-3 lg:col-span-4 flex flex-col">
                    <label class="h-5 flex items-center text-[10px] sm:text-[11px] font-bold uppercase text-slate-500 mb-1.5 tracking-wider whitespace-nowrap">Search Employee</label>
                    <div class="relative h-10">
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by name or EMP-ID..." class="w-full h-full pl-9 pr-3 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs text-slate-800 placeholder-slate-400 shadow-2xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C71D21] transition-all">
                        <x-icon name="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    </div>
                </div>

                <!-- Specific Date -->
                <div class="col-span-1 md:col-span-3 lg:col-span-2 flex flex-col">
                    <label class="h-5 flex items-center text-[10px] sm:text-[11px] font-bold uppercase text-slate-500 mb-1.5 tracking-wider whitespace-nowrap">Single Date</label>
                    <div class="h-10">
                        <input type="date" name="date" value="{{ request('date') }}" class="w-full h-full px-3 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-mono text-slate-800 shadow-2xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C71D21] transition-all">
                    </div>
                </div>

                <!-- Shift Filter -->
                <div class="col-span-1 md:col-span-2 lg:col-span-2 flex flex-col">
                    <label class="h-5 flex items-center text-[10px] sm:text-[11px] font-bold uppercase text-slate-500 mb-1.5 tracking-wider whitespace-nowrap">Shift</label>
                    <div class="h-10">
                        <select name="shift_id" class="w-full h-full px-3 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs text-slate-800 shadow-2xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C71D21] transition-all cursor-pointer">
                            <option value="">All Shifts</option>
                            @foreach($shifts as $s)
                                <option value="{{ $s->id }}" {{ request('shift_id') == $s->id ? 'selected' : '' }}>
                                    {{ $s->type === 'night' ? '🌙' : '🌞' }} {{ $s->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Status Filter -->
                <div class="col-span-1 sm:col-span-1 md:col-span-2 lg:col-span-2 flex flex-col">
                    <label class="h-5 flex items-center text-[10px] sm:text-[11px] font-bold uppercase text-slate-500 mb-1.5 tracking-wider whitespace-nowrap">Status</label>
                    <div class="h-10">
                        <select name="status" class="w-full h-full px-3 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs text-slate-800 shadow-2xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C71D21] transition-all cursor-pointer">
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
                </div>

                <!-- Actions Filter & Reset (Uniform Baseline & Height) -->
                <div class="col-span-1 sm:col-span-1 md:col-span-2 lg:col-span-2 flex flex-col">
                    <div class="h-5 mb-1.5 hidden sm:flex items-center">
                        <span class="invisible select-none text-[10px] sm:text-[11px] font-bold uppercase tracking-wider">&nbsp;</span>
                    </div>
                    <div class="h-10 flex items-center gap-2">
                        <button type="submit" class="flex-1 h-full px-4 bg-[#C71D21] hover:bg-[#9F1619] active:scale-95 text-white rounded-xl text-xs font-bold shadow-xs transition-all cursor-pointer text-center inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                            <x-icon name="filter" class="w-3.5 h-3.5 text-white shrink-0" />
                            <span>Filter</span>
                        </button>
                        @if(request()->hasAny(['search', 'date', 'shift_id', 'status', 'start_date', 'end_date']))
                            <a href="{{ route('admin.attendance.index') }}" class="h-full px-3.5 bg-slate-100 hover:bg-slate-200 active:scale-95 text-slate-700 rounded-xl text-xs font-bold border border-[#DDE4E9] transition-all text-center inline-flex items-center justify-center shrink-0" title="Reset all filters">
                                Clear
                            </a>
                        @endif
                    </div>
                </div>

            </div>

            <!-- Active filter chips on mobile/tablet -->
            @if(request()->hasAny(['search', 'date', 'shift_id', 'status']))
                <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-[#DDE4E9] text-[11px]">
                    <span class="text-slate-400 font-bold uppercase tracking-wider text-[10px]">Active Filters:</span>
                    @if(request('search'))
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-red-50 text-[#C71D21] border border-red-200 font-medium">
                            <span>Search: <strong>{{ request('search') }}</strong></span>
                        </span>
                    @endif
                    @if(request('date'))
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 border border-[#DDE4E9] font-mono">
                            <span>Date: <strong>{{ request('date') }}</strong></span>
                        </span>
                    @endif
                    @if(request('shift_id'))
                        @php $activeShift = $shifts->firstWhere('id', request('shift_id')); @endphp
                        @if($activeShift)
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 font-medium">
                                <span>Shift: {{ $activeShift->name }}</span>
                            </span>
                        @endif
                    @endif
                    @if(request('status'))
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 font-medium capitalize">
                            <span>Status: {{ str_replace('_', ' ', request('status')) }}</span>
                        </span>
                    @endif
                </div>
            @endif
        </form>
    </div>

    <!-- Attendance Ledger Container with Dual Presentation (Card / Table View) -->
    <div x-data="{ viewMode: (window.innerWidth < 1024 ? 'cards' : 'table') }" 
         @resize.window="if(window.innerWidth >= 1024 && viewMode === 'cards') { viewMode = 'table'; }"
         class="bg-white rounded-2xl sm:rounded-2xl border border-[#DDE4E9] shadow-sm overflow-hidden">
        
        <!-- Header Controls Bar (Counts & View Mode Switcher) -->
        <div class="px-3.5 sm:px-6 py-3 sm:py-3.5 bg-[#F4F6F8]/70 border-b border-[#DDE4E9] flex flex-col xs:flex-row items-start xs:items-center justify-between gap-2.5">
            <div class="flex items-center gap-2 min-w-0">
                <span class="w-2 h-2 rounded-full bg-[#C71D21] shrink-0"></span>
                <p class="text-xs font-bold text-slate-700">
                    @if($attendances->total() > 0)
                        Showing <span class="font-extrabold text-slate-900">{{ $attendances->firstItem() }}</span> to <span class="font-extrabold text-slate-900">{{ $attendances->lastItem() }}</span> of <span class="font-extrabold text-slate-900">{{ $attendances->total() }}</span> attendance entries
                    @else
                        No attendance entries found
                    @endif
                </p>
            </div>

            <!-- View Switcher (Visible on mobile/tablet) -->
            <div class="inline-flex items-center p-0.5 bg-slate-200/70 rounded-xl text-xs font-bold shrink-0 self-end xs:self-auto">
                <button type="button" 
                        @click="viewMode = 'cards'" 
                        :class="viewMode === 'cards' ? 'bg-white text-slate-900 shadow-2xs font-black' : 'text-slate-600 hover:text-slate-900 font-bold'"
                        class="px-2.5 py-1.5 rounded-lg transition-all duration-150 inline-flex items-center gap-1.5 cursor-pointer">
                    <x-icon name="layout-grid" class="w-3.5 h-3.5" />
                    <span>Cards</span>
                </button>
                <button type="button" 
                        @click="viewMode = 'table'" 
                        :class="viewMode === 'table' ? 'bg-white text-slate-900 shadow-2xs font-black' : 'text-slate-600 hover:text-slate-900 font-bold'"
                        class="px-2.5 py-1.5 rounded-lg transition-all duration-150 inline-flex items-center gap-1.5 cursor-pointer">
                    <x-icon name="table" class="w-3.5 h-3.5" />
                    <span>Table</span>
                </button>
            </div>
        </div>

        <!-- 1. MOBILE RESPONSIVE CARDS VIEW -->
        <div x-show="viewMode === 'cards'" class="p-3 sm:p-4 grid grid-cols-1 md:grid-cols-2 gap-3 sm:gap-4">
            @forelse($attendances as $att)
                @php
                    $attHoliday = ($holidayMap ?? [])[$att->attendance_date->toDateString()] ?? null;
                    $hasRealOfficeCheckIn = ! empty($att->check_in) && ($att->work_location ?? 'office') !== 'remote';
                    $isWorkedOnHoliday = $attHoliday && ($hasRealOfficeCheckIn || in_array($att->status, ['late', 'half_day', 'off_day_work', 'holiday_worked'], true));
                    if ($att->status === 'holiday_worked' || $isWorkedOnHoliday) {
                        $effectiveStatus = 'holiday_worked';
                    } elseif ($attHoliday && in_array($att->status, ['absent', 'holiday', 'present'], true)) {
                        $effectiveStatus = 'holiday';
                    } elseif ($att->attendance_date && $att->attendance_date->isWeekend() && ! $hasRealOfficeCheckIn && $att->status !== 'leave') {
                        $effectiveStatus = 'off_day';
                    } else {
                        $effectiveStatus = $att->status;
                    }
                    $badge = match ($effectiveStatus) {
                        'holiday' => ['label' => 'Holiday', 'color' => 'bg-purple-50 text-purple-700 border-purple-200', 'icon' => '🎉'],
                        'holiday_worked' => ['label' => 'Holiday Worked', 'color' => 'bg-teal-50 text-teal-800 border-teal-300', 'icon' => '★'],
                        'off_day' => ['label' => 'Weekend Off', 'color' => 'bg-slate-100 text-slate-700 border-slate-200', 'icon' => '⚪'],
                        default => $att->status_badge,
                    };
                @endphp
                <div class="bg-white rounded-2xl border border-[#DDE4E9] p-3.5 sm:p-4 shadow-2xs hover:border-red-200 transition-all space-y-3">
                    
                    <!-- Card Top Row: Date & Status Badge -->
                    <div class="flex items-start justify-between gap-2 border-b border-[#DDE4E9] pb-2.5">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-mono font-bold text-xs text-slate-900">{{ $att->attendance_date->format('d/m/Y') }}</span>
                                <span class="text-[10px] text-slate-500 font-sans font-medium">({{ $att->attendance_date->format('D') }})</span>
                            </div>
                            @if($attHoliday)
                                <span class="mt-0.5 inline-flex items-center gap-1 text-[10px] font-semibold text-indigo-700 dark:text-indigo-300">
                                    🎉 Holiday: {{ $attHoliday->name }}
                                </span>
                            @endif
                        </div>
                        <div class="flex flex-col items-end gap-1 shrink-0">
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-black border shadow-2xs whitespace-nowrap shrink-0 {{ $badge['color'] }}" style="white-space: nowrap !important;">
                                <span class="shrink-0 {{ $badge['icon'] === '★' ? 'text-amber-500' : '' }}">{{ $badge['icon'] }}</span>
                                <span class="whitespace-nowrap" style="white-space: nowrap !important;">{!! str_replace(' ', '&nbsp;', $effectiveStatus === 'holiday' ? 'HOLIDAY' : $badge['label']) !!}</span>
                            </span>
                        </div>
                    </div>

                    <!-- Employee Details -->
                    <div class="flex items-center gap-3">
                        @if($att->employee)
                            <img src="{{ $att->employee->avatar_url }}" alt="" loading="lazy" decoding="async" class="w-10 h-10 rounded-xl object-cover ring-2 ring-slate-100 shrink-0">
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('admin.employees.show', $att->employee) }}" class="font-black text-slate-900 hover:text-[#C71D21] text-xs sm:text-sm block truncate transition-colors">
                                    {{ $att->employee->full_name }}
                                </a>
                                <div class="flex items-center gap-2 mt-0.5">
                                    <span class="text-[10px] text-slate-500 font-mono font-bold">{{ $att->employee->employee_id }}</span>
                                    <span class="text-slate-300">&bull;</span>
                                    <span class="text-[10px] text-slate-500 truncate">{{ $att->employee->shift->name ?? 'Default Shift' }}</span>
                                </div>
                            </div>
                        @else
                            <span class="text-xs text-slate-400 italic">Unknown Employee</span>
                        @endif
                    </div>

                    <!-- Timings & Shift Matrix (2-Column Grid) -->
                    <div class="grid grid-cols-2 gap-2 p-2.5 rounded-xl bg-[#F4F6F8] border border-[#DDE4E9] text-xs">
                        
                        <!-- Check In -->
                        <div>
                            <span class="block text-[9px] font-bold uppercase tracking-wider text-slate-400">Check In</span>
                            @if($att->check_in)
                                <span class="font-black text-slate-900 text-xs font-mono">{{ $att->formatted_check_in }}</span>
                                @if($att->late_minutes > 0)
                                    <span class="inline-flex items-center gap-0.5 px-1.5 py-0.2 rounded-md text-[9px] font-extrabold bg-amber-50 text-amber-700 border border-amber-200 mt-0.5 block w-max" @if($att->late_reason) title="Late Reason: {{ $att->late_reason }}" @endif>
                                        +{{ format_minutes_hm($att->late_minutes) }} late
                                    </span>
                                @endif
                            @else
                                <span class="text-slate-400 text-[11px] italic">No check-in</span>
                            @endif
                        </div>

                        <!-- Check Out -->
                        <div>
                            <span class="block text-[9px] font-bold uppercase tracking-wider text-slate-400">Check Out</span>
                            @if($att->check_out)
                                <span class="font-black text-slate-900 text-xs font-mono">{{ $att->formatted_check_out }}</span>
                                @if($att->early_departure_minutes > 0)
                                    <span class="inline-flex items-center gap-0.5 px-1.5 py-0.2 rounded-md text-[9px] font-extrabold bg-rose-50 text-rose-700 border border-rose-200 mt-0.5 block w-max">
                                        -{{ format_minutes_hm($att->early_departure_minutes) }} early
                                    </span>
                                @endif
                            @else
                                @if($att->check_in)
                                    <span class="inline-flex items-center gap-1 text-emerald-700 font-black text-[10px] bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200 whitespace-nowrap shrink-0" style="white-space: nowrap !important;">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                                        <span class="whitespace-nowrap" style="white-space: nowrap !important;">In&nbsp;progress</span>
                                    </span>
                                @else
                                    <span class="text-slate-400 font-sans">&mdash;</span>
                                @endif
                            @endif
                        </div>

                        <!-- Duration & Overtime -->
                        <div class="pt-1.5 border-t border-[#DDE4E9]/60">
                            <span class="block text-[9px] font-bold uppercase tracking-wider text-slate-400">Duration</span>
                            <span class="font-black text-slate-900 text-xs font-mono">{{ $att->formatted_duration }}</span>
                            @if($att->overtime_hours > 0)
                                <span class="inline-flex items-center gap-0.5 px-1.5 py-0.2 rounded-md text-[9px] font-black text-purple-700 bg-purple-50 border border-purple-200 mt-0.5 block w-max">
                                    +{{ format_hours_hm($att->overtime_hours) }} OT
                                </span>
                            @endif
                        </div>

                        <!-- Shift Assignment Toggles -->
                        <div class="pt-1.5 border-t border-[#DDE4E9]/60">
                            <span class="block text-[9px] font-bold uppercase tracking-wider text-slate-400 mb-1">Shift Toggles</span>
                            <div class="flex items-center gap-2">
                                <!-- Day Shift Form -->
                                @if(auth()->user()?->isAdmin() && $att->exists)
                                    <form action="{{ route('admin.attendance.toggleDayShift', $att) }}" method="POST" class="inline">
                                        @csrf
                                        @if($att->is_day_active)
                                            <button type="button" 
                                                    data-confirm-modal
                                                    data-variant="warning"
                                                    data-icon="sun"
                                                    data-title="Remove Day Shift for {{ addslashes($att->employee?->full_name ?? 'this employee') }}?"
                                                    data-message="This will remove the active Day Shift designation for {{ addslashes($att->employee?->full_name ?? 'this employee') }} today."
                                                    data-confirm-text="Remove Day Shift"
                                                    data-cancel-text="Cancel"
                                                    data-employee-name="{{ $att->employee?->full_name ?? 'Employee' }}"
                                                    data-employee-code="{{ $att->employee?->employee_id ?? 'EMP' }}"
                                                    data-employee-title="{{ $att->employee?->job_position ?? $att->employee?->shift?->name ?? 'Staff' }}"
                                                    data-employee-avatar="{{ $att->employee?->avatar_url }}"
                                                    data-employee-initials="{{ $att->employee ? mb_strtoupper(mb_substr($att->employee->full_name, 0, 1)) : '?' }}"
                                                    class="inline-flex items-center justify-center w-7 h-7 sm:w-8 sm:h-8 rounded-xl bg-amber-400 hover:bg-amber-500 text-amber-950 font-black text-xs shadow-xs ring-2 ring-amber-300 cursor-pointer active:scale-95 transition-all" 
                                                    title="Day Shift: Completed (Active) - Click to toggle">
                                                <span>🌞</span>
                                            </button>
                                        @else
                                            <button type="button" 
                                                    data-confirm-modal
                                                    data-variant="warning"
                                                    data-icon="sun"
                                                    data-title="Assign Day Shift to {{ addslashes($att->employee?->full_name ?? 'this employee') }}?"
                                                    data-message="This will assign Day Shift status to {{ addslashes($att->employee?->full_name ?? 'this employee') }} for today."
                                                    data-confirm-text="Assign Day Shift"
                                                    data-cancel-text="Cancel"
                                                    data-employee-name="{{ $att->employee?->full_name ?? 'Employee' }}"
                                                    data-employee-code="{{ $att->employee?->employee_id ?? 'EMP' }}"
                                                    data-employee-title="{{ $att->employee?->job_position ?? $att->employee?->shift?->name ?? 'Staff' }}"
                                                    data-employee-avatar="{{ $att->employee?->avatar_url }}"
                                                    data-employee-initials="{{ $att->employee ? mb_strtoupper(mb_substr($att->employee->full_name, 0, 1)) : '?' }}"
                                                    class="inline-flex items-center justify-center w-7 h-7 sm:w-8 sm:h-8 rounded-xl border border-[#DDE4E9] bg-[#F4F6F8] text-slate-400 hover:text-amber-600 hover:bg-amber-50 hover:border-amber-200 transition-all cursor-pointer active:scale-95" 
                                                    title="{{ $att->is_day_shift ? ($att->check_in ? 'Day Shift: In Progress (Punch Out Pending)' : 'Day Shift: Assigned (Punch In Pending)') : 'Day Shift: Not Assigned' }} - Click to toggle">
                                                <span class="text-xs opacity-40">🌞</span>
                                            </button>
                                        @endif
                                    </form>
                                @else
                                    @if($att->is_day_active)
                                        <span class="inline-flex items-center justify-center w-7 h-7 sm:w-8 sm:h-8 rounded-xl bg-amber-400 text-amber-950 font-black text-xs shadow-xs ring-2 ring-amber-300" title="Day Shift: Completed (Active)">
                                            <span>🌞</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center justify-center w-7 h-7 sm:w-8 sm:h-8 rounded-xl border border-[#DDE4E9] bg-[#F4F6F8] text-slate-300" title="{{ $att->is_day_shift ? ($att->check_in ? 'Day Shift: In Progress (Punch Out Pending)' : 'Day Shift: Assigned (Punch In Pending)') : 'Day Shift: Not Assigned' }}">
                                            <span class="text-xs opacity-25">🌞</span>
                                        </span>
                                    @endif
                                @endif

                                <!-- Night Shift Form -->
                                @if(auth()->user()?->isAdmin() && $att->exists)
                                    <form action="{{ route('admin.attendance.toggleNightShift', $att) }}" method="POST" class="inline">
                                        @csrf
                                        @if($att->is_night_shift)
                                            <button type="button" 
                                                    data-confirm-modal
                                                    data-variant="warning"
                                                    data-icon="moon"
                                                    data-title="Deactivate Night Shift for {{ addslashes($att->employee?->full_name ?? 'this employee') }}?"
                                                    data-message="This will deactivate the Night Shift designation for {{ addslashes($att->employee?->full_name ?? 'this employee') }}."
                                                    data-confirm-text="Deactivate Shift"
                                                    data-cancel-text="Cancel"
                                                    data-employee-name="{{ $att->employee?->full_name ?? 'Employee' }}"
                                                    data-employee-code="{{ $att->employee?->employee_id ?? 'EMP' }}"
                                                    data-employee-title="{{ $att->employee?->job_position ?? $att->employee?->shift?->name ?? 'Staff' }}"
                                                    data-employee-avatar="{{ $att->employee?->avatar_url }}"
                                                    data-employee-initials="{{ $att->employee ? mb_strtoupper(mb_substr($att->employee->full_name, 0, 1)) : '?' }}"
                                                    class="inline-flex items-center justify-center w-7 h-7 sm:w-8 sm:h-8 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-black text-xs shadow-xs ring-2 ring-indigo-300 cursor-pointer active:scale-95 transition-all" 
                                                    title="Night Shift: Active (Click to deactivate)">
                                                <span>🌙</span>
                                            </button>
                                        @else
                                            <button type="button" 
                                                    data-confirm-modal
                                                    data-variant="warning"
                                                    data-icon="moon"
                                                    data-title="Manually activate Night Shift for {{ addslashes($att->employee?->full_name ?? 'this employee') }}?"
                                                    data-message="This will record and activate Night Shift for {{ addslashes($att->employee?->full_name ?? 'this employee') }} today."
                                                    data-confirm-text="Activate Night Shift"
                                                    data-cancel-text="Cancel"
                                                    data-employee-name="{{ $att->employee?->full_name ?? 'Employee' }}"
                                                    data-employee-code="{{ $att->employee?->employee_id ?? 'EMP' }}"
                                                    data-employee-title="{{ $att->employee?->job_position ?? $att->employee?->shift?->name ?? 'Staff' }}"
                                                    data-employee-avatar="{{ $att->employee?->avatar_url }}"
                                                    data-employee-initials="{{ $att->employee ? mb_strtoupper(mb_substr($att->employee->full_name, 0, 1)) : '?' }}"
                                                    class="inline-flex items-center justify-center w-7 h-7 sm:w-8 sm:h-8 rounded-xl border border-[#DDE4E9] bg-[#F4F6F8] text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 hover:border-indigo-200 transition-all cursor-pointer active:scale-95" 
                                                    title="Night Shift: Not Marked (Click to manually activate)">
                                                <span class="text-xs opacity-40">🌙</span>
                                            </button>
                                        @endif
                                    </form>
                                @else
                                    @if($att->is_night_shift)
                                        <span class="inline-flex items-center justify-center w-7 h-7 sm:w-8 sm:h-8 rounded-xl bg-indigo-600 text-white font-black text-xs shadow-xs" title="Night Shift: Active">
                                            <span>🌙</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center justify-center w-7 h-7 sm:w-8 sm:h-8 rounded-xl border border-[#DDE4E9] bg-[#F4F6F8] text-slate-300" title="Night Shift: Not Marked">
                                            <span class="text-xs opacity-30">🌙</span>
                                        </span>
                                    @endif
                                @endif
                            </div>
                        </div>

                    </div>

                    <!-- Card Actions Bar -->
                    <div class="pt-2 border-t border-[#DDE4E9] flex items-center justify-between gap-2">
                        <!-- Punch / Status Action -->
                        <div>
                            @if($att->check_in && !$att->check_out)
                                <form action="{{ route('admin.attendance.quickClock') }}" method="POST" class="inline">
                                    @csrf
                                    <input type="hidden" name="employee_id" value="{{ $att->employee_id }}">
                                    <input type="hidden" name="attendance_id" value="{{ $att->id }}">
                                    <input type="hidden" name="action" value="clock_out">
                                    <button type="button" 
                                            data-confirm-modal
                                            data-variant="danger"
                                            data-icon="log-out"
                                            data-title="Punch out {{ $att->employee?->full_name ?? 'this employee' }}?"
                                            data-message="This records the check-out time and ends today's shift. You can undo it from the ledger."
                                            data-confirm-text="Punch out"
                                            data-cancel-text="Cancel"
                                            data-employee-name="{{ $att->employee?->full_name ?? 'Employee' }}"
                                            data-employee-code="{{ $att->employee?->employee_id ?? 'EMP' }}"
                                            data-employee-title="{{ $att->employee?->job_position ?? $att->employee?->shift?->name ?? 'Staff' }}"
                                            data-employee-avatar="{{ $att->employee?->avatar_url }}"
                                            data-employee-initials="{{ $att->employee ? mb_strtoupper(mb_substr($att->employee->full_name, 0, 1)) : '?' }}"
                                            data-check-in="{{ $att->formatted_check_in }}"
                                            data-check-in-raw="{{ $att->check_in ? $att->check_in->toIso8601String() : '' }}"
                                            class="px-3 py-1.5 rounded-xl bg-red-50 hover:bg-red-100 text-red-600 font-black text-xs border border-red-200 shadow-2xs transition-all active:scale-95 cursor-pointer inline-flex items-center gap-1 whitespace-nowrap shrink-0" 
                                            style="white-space: nowrap !important;">
                                        <x-icon name="log-out" class="w-3.5 h-3.5 shrink-0" />
                                        <span class="whitespace-nowrap" style="white-space: nowrap !important;">Punch&nbsp;Out</span>
                                    </button>
                                </form>
                            @elseif(!$att->check_in && $att->status === 'leave')
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 font-bold text-xs border border-blue-200 whitespace-nowrap shrink-0" style="white-space: nowrap !important;">
                                    Leave
                                </span>
                            @elseif(!$att->check_in && $att->status === 'off_day')
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600 font-bold text-xs border border-[#DDE4E9] whitespace-nowrap shrink-0" style="white-space: nowrap !important;">
                                    Weekend&nbsp;Off
                                </span>
                            @elseif(!$att->check_in && $att->status === 'wfh')
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 font-bold text-xs border border-blue-200 whitespace-nowrap shrink-0" title="Approved Work From Home" style="white-space: nowrap !important;">
                                    WFH
                                </span>
                            @elseif(!$att->check_in && $att->status === 'holiday_worked')
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-teal-50 text-teal-800 font-bold text-xs border border-teal-300 whitespace-nowrap shrink-0" title="Holiday Worked" style="white-space: nowrap !important;">
                                    <span class="text-amber-500">&#9733;</span>&nbsp;Holiday&nbsp;Worked
                                </span>
                            @elseif(!$att->check_in && $att->status !== 'holiday')
                                <form action="{{ route('admin.attendance.quickClock') }}" method="POST" class="inline">
                                    @csrf
                                    <input type="hidden" name="employee_id" value="{{ $att->employee_id }}">
                                    <input type="hidden" name="attendance_id" value="{{ $att->id }}">
                                    <input type="hidden" name="action" value="clock_in">
                                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-black text-xs border border-emerald-200 shadow-2xs transition-all active:scale-95 cursor-pointer inline-flex items-center gap-1 whitespace-nowrap shrink-0" style="white-space: nowrap !important;">
                                        <x-icon name="log-in" class="w-3.5 h-3.5 shrink-0" />
                                        <span class="whitespace-nowrap" style="white-space: nowrap !important;">Punch&nbsp;In</span>
                                    </button>
                                </form>
                            @elseif($att->check_in && $att->check_out)
                                @php
                                    $undoCutoff = ($att->attendance_date ? \Carbon\Carbon::parse($att->attendance_date) : now())->setTime(17, 0);
                                    $isUndoDisabled = now()->greaterThanOrEqualTo($undoCutoff);
                                @endphp
                                @if($isUndoDisabled)
                                    <button type="button"
                                            disabled
                                            aria-disabled="true"
                                            title="Undo Out is disabled after 5:00 PM"
                                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-slate-100 text-slate-400 font-black text-xs border border-slate-200 dark:bg-slate-800/60 dark:text-slate-500 dark:border-slate-700 opacity-60 cursor-not-allowed whitespace-nowrap shrink-0"
                                            style="white-space: nowrap !important;">
                                        <x-icon name="undo-2" class="w-3.5 h-3.5 shrink-0" />
                                        <span class="whitespace-nowrap" style="white-space: nowrap !important;">Undo&nbsp;Out</span>
                                    </button>
                                @else
                                    <form action="{{ route('admin.attendance.quickClock') }}" method="POST" class="inline">
                                        @csrf
                                        <input type="hidden" name="employee_id" value="{{ $att->employee_id }}">
                                        <input type="hidden" name="attendance_id" value="{{ $att->id }}">
                                        <input type="hidden" name="action" value="undo_clock_out">
                                        <button type="button" 
                                                data-confirm-modal
                                                data-variant="warning"
                                                data-icon="undo-2"
                                                data-title="Undo punch-out for {{ addslashes($att->employee?->full_name ?? 'this employee') }}?"
                                                data-message="This removes the recorded check-out and restores the active shift. Attendance will show as in progress again."
                                                data-confirm-text="Undo punch-out"
                                                data-cancel-text="Keep punched out"
                                                data-employee-name="{{ $att->employee?->full_name ?? 'Employee' }}"
                                                data-employee-code="{{ $att->employee?->employee_id ?? 'EMP' }}"
                                                data-employee-title="{{ $att->employee?->job_position ?? $att->employee?->shift?->name ?? 'Staff' }}"
                                                data-employee-avatar="{{ $att->employee?->avatar_url }}"
                                                data-employee-initials="{{ $att->employee ? mb_strtoupper(mb_substr($att->employee->full_name, 0, 1)) : '?' }}"
                                                data-check-out="{{ $att->check_out ? $att->check_out->format('h:i A') : '' }}"
                                                data-worked-duration="{{ $att->formatted_working_hours ?: ($att->working_hours > 0 ? format_hours_hm($att->working_hours) : '0h 00m') }}"
                                                data-new-status="Present &bull; In progress"
                                                data-success-toast="{{ $att->employee?->first_name ?? $att->employee?->full_name ?? 'Employee' }}'s shift is active again"
                                                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 font-black text-xs border border-amber-200 shadow-2xs transition-all active:scale-95 cursor-pointer whitespace-nowrap shrink-0" 
                                                title="Undo punch out" 
                                                style="white-space: nowrap !important;">
                                            <x-icon name="undo-2" class="w-3.5 h-3.5 text-amber-600 shrink-0" />
                                            <span class="whitespace-nowrap" style="white-space: nowrap !important;">Undo&nbsp;Out</span>
                                        </button>
                                    </form>
                                @endif
                            @endif
                        </div>

                        <!-- Secondary Actions (Edit & Delete) -->
                        @if($att->exists)
                            <div class="flex items-center gap-1">
                                <a href="{{ route('admin.attendance.edit', $att) }}" class="p-2 text-slate-500 hover:text-[#C71D21] hover:bg-red-50 rounded-xl transition-colors border border-[#DDE4E9]/80" title="Edit Attendance">
                                    <x-icon name="pencil" class="w-3.5 h-3.5" />
                                </a>
                                <form action="{{ route('admin.attendance.destroy', $att) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button" 
                                            data-confirm-modal
                                            data-variant="danger"
                                            data-icon="trash-2"
                                            data-title="Delete this record?"
                                            data-message="Delete attendance record for {{ addslashes($att->employee?->full_name ?? 'this employee') }} on {{ $att->attendance_date->format('M d, Y') }}? This removes the entry and recalculates daily hours."
                                            data-confirm-text="Delete record"
                                            data-cancel-text="Cancel"
                                            data-employee-name="{{ $att->employee?->full_name ?? 'Employee' }}"
                                            data-employee-code="{{ $att->employee?->employee_id ?? 'EMP' }}"
                                            data-employee-title="{{ $att->employee?->job_position ?? $att->employee?->shift?->name ?? 'Staff' }}"
                                            data-employee-avatar="{{ $att->employee?->avatar_url }}"
                                            data-employee-initials="{{ $att->employee ? mb_strtoupper(mb_substr($att->employee->full_name, 0, 1)) : '?' }}"
                                            class="p-2 text-slate-500 hover:text-rose-600 hover:bg-rose-50 rounded-xl transition-colors border border-[#DDE4E9]/80 cursor-pointer" 
                                            title="Delete">
                                        <x-icon name="trash-2" class="w-3.5 h-3.5" />
                                    </button>
                                </form>
                            </div>
                        @else
                            <div class="flex items-center gap-1">
                                <a href="{{ route('admin.attendance.create', ['employee_id' => $att->employee_id, 'date' => \Carbon\Carbon::parse($att->attendance_date)->toDateString(), 'status' => 'holiday']) }}" class="p-2 text-slate-500 hover:text-[#C71D21] hover:bg-red-50 rounded-xl transition-colors border border-[#DDE4E9]/80" title="Record / Edit Attendance">
                                    <x-icon name="pencil" class="w-3.5 h-3.5" />
                                </a>
                                <button type="button" disabled aria-disabled="true" class="p-2 text-slate-300 rounded-xl border border-[#DDE4E9]/60 opacity-50 cursor-not-allowed" title="No saved attendance record to delete">
                                    <x-icon name="trash-2" class="w-3.5 h-3.5" />
                                </button>
                            </div>
                        @endif
                    </div>

                </div>
            @empty
                <div class="col-span-full px-4 py-12 text-center text-slate-500 bg-white rounded-2xl border border-dashed border-[#DDE4E9]">
                    <div class="max-w-xs mx-auto space-y-2">
                        <div class="w-12 h-12 rounded-2xl bg-[#F4F6F8] border border-[#DDE4E9] text-slate-400 flex items-center justify-center mx-auto text-xl">
                            📋
                        </div>
                        <p class="font-bold text-slate-700">No attendance entries yet</p>
                        <p class="text-slate-500 text-xs">Clock in an employee using Admin Quick Clock or log a manual entry above to get started.</p>
                    </div>
                </div>
            @endforelse
        </div>

        <!-- Table Scroll Hint for Mobile/Tablet Viewports -->
        <div x-show="viewMode === 'table'" class="lg:hidden px-4 py-2 bg-[#F4F6F8] border-b border-[#DDE4E9]/80 flex items-center justify-between text-[11px] text-slate-500">
            <span class="inline-flex items-center gap-1.5 font-medium">
                <x-icon name="arrow-left-right" class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                <span>Swipe table horizontally to inspect all columns</span>
            </span>
            <span class="font-mono text-[10px] text-slate-400 uppercase tracking-wider font-bold">9 Columns</span>
        </div>

        <!-- 2. FULL MASTER ATTENDANCE TABLE (Horizontally Scrollable Container) -->
        <div x-show="viewMode === 'table'" class="overflow-x-auto w-full overscroll-x-contain">
            <table class="w-full text-left text-sm font-medium text-[#16232B] min-w-[960px]">
                <thead class="bg-[#F4F6F8]/90 text-slate-600 font-extrabold uppercase tracking-wider border-b border-[#DDE4E9] select-none text-[11px]">
                    <tr>
                        <th class="w-[110px] px-5 py-3.5 text-left align-middle whitespace-nowrap">Date</th>
                        <th class="min-w-[200px] px-5 py-3.5 text-left align-middle whitespace-nowrap">Employee</th>
                        <th class="min-w-[125px] px-5 py-3.5 text-left align-middle whitespace-nowrap">In Time</th>
                        <th class="min-w-[125px] px-5 py-3.5 text-left align-middle whitespace-nowrap">Out Time</th>
                        <th class="w-16 px-3 py-3.5 text-center align-middle whitespace-nowrap"><span class="inline-flex items-center justify-center gap-1"><span>🌞</span><span>Day</span></span></th>
                        <th class="w-16 px-3 py-3.5 text-center align-middle whitespace-nowrap"><span class="inline-flex items-center justify-center gap-1"><span>🌙</span><span>Night</span></span></th>
                        <th class="min-w-[110px] px-5 py-3.5 text-center align-middle whitespace-nowrap">Duration</th>
                        <th class="min-w-[130px] px-5 py-3.5 text-center align-middle whitespace-nowrap">Status</th>
                        <th class="min-w-[160px] px-5 py-3.5 text-right align-middle whitespace-nowrap">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#DDE4E9]">
                    @forelse($attendances as $att)
                        @php
                            $attHoliday = ($holidayMap ?? [])[$att->attendance_date->toDateString()] ?? null;
                            $hasRealOfficeCheckIn = ! empty($att->check_in) && ($att->work_location ?? 'office') !== 'remote';
                            $isWorkedOnHoliday = $attHoliday && ($hasRealOfficeCheckIn || in_array($att->status, ['late', 'half_day', 'off_day_work', 'holiday_worked'], true));
                            if ($att->status === 'holiday_worked' || $isWorkedOnHoliday) {
                                $effectiveStatus = 'holiday_worked';
                            } elseif ($attHoliday && in_array($att->status, ['absent', 'holiday', 'present'], true)) {
                                $effectiveStatus = 'holiday';
                            } elseif ($att->attendance_date && $att->attendance_date->isWeekend() && ! $hasRealOfficeCheckIn && $att->status !== 'leave') {
                                $effectiveStatus = 'off_day';
                            } else {
                                $effectiveStatus = $att->status;
                            }
                            $badge = match ($effectiveStatus) {
                                'holiday' => ['label' => 'Holiday', 'color' => 'bg-purple-50 text-purple-700 border-purple-200', 'icon' => '🎉'],
                                'holiday_worked' => ['label' => 'Holiday Worked', 'color' => 'bg-teal-50 text-teal-800 border-teal-300', 'icon' => '★'],
                                'off_day' => ['label' => 'Weekend Off', 'color' => 'bg-slate-100 text-slate-700 border-slate-200', 'icon' => '⚪'],
                                default => $att->status_badge,
                            };
                        @endphp
                        <tr class="hover:bg-red-50/20 transition-colors group">
                            <!-- Date Column -->
                            <td class="w-[140px] px-5 py-3.5 font-mono font-bold text-slate-900 align-middle whitespace-nowrap">
                                {{ $att->attendance_date->format('d/m/Y') }}
                                <span class="block text-[10px] text-slate-500 font-normal font-sans">{{ $att->attendance_date->format('l') }}</span>
                                @if($attHoliday)
                                    <span class="mt-0.5 inline-flex items-center gap-1 text-[10px] font-semibold font-sans text-indigo-700 dark:text-indigo-300" title="{{ $attHoliday->name }}">
                                        🎉 {{ \Illuminate\Support\Str::limit($attHoliday->name, 20) }}
                                    </span>
                                @endif
                            </td>

                            <!-- Name Column -->
                            <td class="min-w-[200px] px-5 py-3.5 align-middle">
                                @if($att->employee)
                                <div class="flex items-center gap-3">
                                    <img src="{{ $att->employee->avatar_url }}" alt="" class="w-8 h-8 rounded-xl object-cover ring-2 ring-slate-100 group-hover:ring-red-200 shadow-2xs transition-all shrink-0">
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.employees.show', $att->employee) }}" class="font-black text-slate-900 hover:text-[#C71D21] block truncate transition-colors text-xs">
                                            {{ $att->employee->full_name }}
                                        </a>
                                        <span class="text-[10px] text-slate-500 font-mono max-w-[140px] truncate block" title="{{ $att->employee->employee_id }}">{{ $att->employee->employee_id }}</span>
                                    </div>
                                </div>
                                @else
                                <span class="text-xs text-slate-400 italic">Unknown Employee</span>
                                @endif
                            </td>

                            <!-- In Time Column -->
                            <td class="min-w-[125px] px-5 py-3.5 font-mono align-middle whitespace-nowrap">
                                @if($att->check_in)
                                    <span class="font-black text-slate-900 text-xs">{{ $att->formatted_check_in }}</span>
                                    @if($att->late_minutes > 0)
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-extrabold bg-amber-50 text-amber-700 border border-amber-200 mt-0.5 block w-max" @if($att->late_reason) title="Late Reason: {{ $att->late_reason }}" @endif>
                                            +{{ format_minutes_hm($att->late_minutes) }} late
                                        </span>
                                    @endif
                                @else
                                    <span class="text-slate-400 italic text-[11px]">No check-in</span>
                                @endif
                                @php
                                    $larKey = $att->employee_id.'_'.$att->attendance_date->toDateString();
                                    $larForRow = ($lateArrivalRequestsMap ?? collect())->get($larKey);
                                @endphp
                                @if($larForRow)
                                    <a href="{{ route('admin.late-arrival-requests.index', ['employee_id' => $att->employee_id, 'attendance_date' => $att->attendance_date->toDateString()]) }}"
                                       class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-bold border mt-1 w-max {{ $larForRow->status_badge['class'] }}"
                                       title="Expected Arrival: {{ $larForRow->formatted_expected_arrival_time }} • {{ $larForRow->reason_category }}">
                                        Late Request &ndash; {{ $larForRow->status_badge['label'] }}
                                    </a>
                                @endif
                            </td>

                            <!-- Out Time Column -->
                            <td class="min-w-[125px] px-5 py-3.5 font-mono align-middle whitespace-nowrap">
                                @if($att->check_out)
                                    <span class="font-black text-slate-900 text-xs">{{ $att->formatted_check_out }}</span>
                                    @if($att->early_departure_minutes > 0)
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-extrabold bg-rose-50 text-rose-700 border border-rose-200 mt-0.5 block w-max">
                                            -{{ format_minutes_hm($att->early_departure_minutes) }} early
                                        </span>
                                    @endif
                                @else
                                    @if($att->check_in)
                                        <span class="inline-flex items-center gap-1.5 text-emerald-700 font-black text-[11px] bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200 shadow-2xs whitespace-nowrap shrink-0" style="white-space: nowrap !important;">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                                            <span class="whitespace-nowrap" style="white-space: nowrap !important;">In&nbsp;progress</span>
                                        </span>
                                    @else
                                        <span class="text-slate-400 font-sans">&mdash;</span>
                                    @endif
                                @endif
                            </td>

                            <!-- Day Shift Column -->
                            <td class="w-16 px-3 py-3.5 text-center align-middle whitespace-nowrap">
                                @if(auth()->user()?->isAdmin() && $att->exists)
                                    <form action="{{ route('admin.attendance.toggleDayShift', $att) }}" method="POST" class="inline-flex items-center justify-center">
                                        @csrf
                                        @if($att->is_day_active)
                                            <button type="button" 
                                                    data-confirm-modal
                                                    data-variant="warning"
                                                    data-icon="sun"
                                                    data-title="Remove Day Shift for {{ addslashes($att->employee?->full_name ?? 'this employee') }}?"
                                                    data-message="This will remove the active Day Shift designation for {{ addslashes($att->employee?->full_name ?? 'this employee') }} today."
                                                    data-confirm-text="Remove Day Shift"
                                                    data-cancel-text="Cancel"
                                                    data-employee-name="{{ $att->employee?->full_name ?? 'Employee' }}"
                                                    data-employee-code="{{ $att->employee?->employee_id ?? 'EMP' }}"
                                                    data-employee-title="{{ $att->employee?->job_position ?? $att->employee?->shift?->name ?? 'Staff' }}"
                                                    data-employee-avatar="{{ $att->employee?->avatar_url }}"
                                                    data-employee-initials="{{ $att->employee ? mb_strtoupper(mb_substr($att->employee->full_name, 0, 1)) : '?' }}"
                                                    class="group relative inline-flex items-center justify-center w-8 h-8 rounded-xl bg-amber-400 hover:bg-amber-500 text-amber-950 font-black text-xs shadow-sm ring-2 ring-amber-300 hover:ring-amber-400 transition-colors duration-200 cursor-pointer" 
                                                    title="Day Shift: Completed (Active) - Click to toggle">
                                                <span>🌞</span>
                                            </button>
                                        @else
                                            <button type="button" 
                                                    data-confirm-modal
                                                    data-variant="warning"
                                                    data-icon="sun"
                                                    data-title="Assign Day Shift to {{ addslashes($att->employee?->full_name ?? 'this employee') }}?"
                                                    data-message="This will assign Day Shift status to {{ addslashes($att->employee?->full_name ?? 'this employee') }} for today."
                                                    data-confirm-text="Assign Day Shift"
                                                    data-cancel-text="Cancel"
                                                    data-employee-name="{{ $att->employee?->full_name ?? 'Employee' }}"
                                                    data-employee-code="{{ $att->employee?->employee_id ?? 'EMP' }}"
                                                    data-employee-title="{{ $att->employee?->job_position ?? $att->employee?->shift?->name ?? 'Staff' }}"
                                                    data-employee-avatar="{{ $att->employee?->avatar_url }}"
                                                    data-employee-initials="{{ $att->employee ? mb_strtoupper(mb_substr($att->employee->full_name, 0, 1)) : '?' }}"
                                                    class="group relative inline-flex items-center justify-center w-8 h-8 rounded-xl border border-[#DDE4E9] bg-[#F4F6F8] hover:bg-amber-50 hover:border-amber-300 text-slate-400 hover:text-amber-600 transition-colors duration-200 shadow-2xs cursor-pointer" 
                                                    title="{{ $att->is_day_shift ? ($att->check_in ? 'Day Shift: In Progress (Punch Out Pending)' : 'Day Shift: Assigned (Punch In Pending)') : 'Day Shift: Not Assigned' }} - Click to toggle">
                                                <span class="text-xs opacity-35 group-hover:opacity-100 transition-all duration-200">🌞</span>
                                            </button>
                                        @endif
                                    </form>
                                @else
                                    @if($att->is_day_active)
                                        <span class="inline-flex items-center justify-center w-7 h-7 rounded-xl bg-amber-400 text-amber-950 font-black text-xs shadow-sm ring-2 ring-amber-300" title="Day Shift: Completed (Active)">
                                            <span>🌞</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center justify-center w-7 h-7 rounded-xl border border-[#DDE4E9] bg-[#F4F6F8] text-slate-300" title="{{ $att->is_day_shift ? ($att->check_in ? 'Day Shift: In Progress (Punch Out Pending)' : 'Day Shift: Assigned (Punch In Pending)') : 'Day Shift: Not Assigned' }}">
                                            <span class="text-xs opacity-25">🌞</span>
                                        </span>
                                    @endif
                                @endif
                            </td>

                            <!-- Night Shift Column -->
                            <td class="w-16 px-3 py-3.5 text-center align-middle whitespace-nowrap">
                                @if(auth()->user()?->isAdmin() && $att->exists)
                                    <form action="{{ route('admin.attendance.toggleNightShift', $att) }}" method="POST" class="inline-flex items-center justify-center">
                                        @csrf
                                        @if($att->is_night_shift)
                                            <button type="button" 
                                                    data-confirm-modal
                                                    data-variant="warning"
                                                    data-icon="moon"
                                                    data-title="Deactivate Night Shift for {{ addslashes($att->employee?->full_name ?? 'this employee') }}?"
                                                    data-message="This will deactivate the Night Shift designation for {{ addslashes($att->employee?->full_name ?? 'this employee') }}."
                                                    data-confirm-text="Deactivate Shift"
                                                    data-cancel-text="Cancel"
                                                    data-employee-name="{{ $att->employee?->full_name ?? 'Employee' }}"
                                                    data-employee-code="{{ $att->employee?->employee_id ?? 'EMP' }}"
                                                    data-employee-title="{{ $att->employee?->job_position ?? $att->employee?->shift?->name ?? 'Staff' }}"
                                                    data-employee-avatar="{{ $att->employee?->avatar_url }}"
                                                    data-employee-initials="{{ $att->employee ? mb_strtoupper(mb_substr($att->employee->full_name, 0, 1)) : '?' }}"
                                                    class="group relative inline-flex items-center justify-center w-8 h-8 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-black text-xs shadow-sm ring-2 ring-indigo-300 hover:ring-indigo-400 transition-colors duration-200 cursor-pointer" 
                                                    title="Night Shift is ACTIVE. Click to deactivate.">
                                                <span>🌙</span>
                                            </button>
                                        @else
                                            <button type="button" 
                                                    data-confirm-modal
                                                    data-variant="warning"
                                                    data-icon="moon"
                                                    data-title="Manually activate Night Shift for {{ addslashes($att->employee?->full_name ?? 'this employee') }}?"
                                                    data-message="This will record and activate Night Shift for {{ addslashes($att->employee?->full_name ?? 'this employee') }} today."
                                                    data-confirm-text="Activate Night Shift"
                                                    data-cancel-text="Cancel"
                                                    data-employee-name="{{ $att->employee?->full_name ?? 'Employee' }}"
                                                    data-employee-code="{{ $att->employee?->employee_id ?? 'EMP' }}"
                                                    data-employee-title="{{ $att->employee?->job_position ?? $att->employee?->shift?->name ?? 'Staff' }}"
                                                    data-employee-avatar="{{ $att->employee?->avatar_url }}"
                                                    data-employee-initials="{{ $att->employee ? mb_strtoupper(mb_substr($att->employee->full_name, 0, 1)) : '?' }}"
                                                    class="group relative inline-flex items-center justify-center w-8 h-8 rounded-xl border border-[#DDE4E9] bg-[#F4F6F8] hover:bg-indigo-50 hover:border-indigo-300 text-slate-400 hover:text-indigo-600 transition-colors duration-200 shadow-2xs cursor-pointer" 
                                                    title="Night Shift is NOT MARKED. Click to manually activate.">
                                                <span class="text-xs opacity-35 group-hover:opacity-100 transition-all duration-200">🌙</span>
                                            </button>
                                        @endif
                                    </form>
                                @else
                                    @if($att->is_night_shift)
                                        <span class="inline-flex items-center justify-center w-7 h-7 rounded-xl bg-indigo-600 text-white font-black text-xs shadow-sm" title="Night Shift is ACTIVE">
                                            <span>🌙</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center justify-center w-7 h-7 rounded-xl border border-[#DDE4E9] bg-[#F4F6F8] text-slate-300" title="Night Shift is NOT MARKED">
                                            <span class="text-xs opacity-25">🌙</span>
                                        </span>
                                    @endif
                                @endif
                            </td>

                            <!-- Duration Column -->
                            <td class="min-w-[110px] px-5 py-3.5 font-mono text-center align-middle whitespace-nowrap">
                                <span class="font-black text-slate-900 text-xs">{{ $att->formatted_duration }}</span>
                                @if($att->overtime_hours > 0)
                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-black text-purple-700 bg-purple-50 border border-purple-200 mt-0.5 block w-max mx-auto">
                                        +{{ format_hours_hm($att->overtime_hours) }} OT
                                    </span>
                                @endif
                            </td>

                            <!-- Status Column -->
                            <td class="min-w-[130px] px-5 py-3.5 text-center align-middle whitespace-nowrap">
                                <div class="inline-flex flex-col items-center gap-1">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-black border shadow-2xs whitespace-nowrap shrink-0 {{ $badge['color'] }}" style="white-space: nowrap !important;">
                                        <span class="shrink-0 {{ $badge['icon'] === '★' ? 'text-amber-500' : '' }}">{{ $badge['icon'] }}</span>
                                        <span class="whitespace-nowrap" style="white-space: nowrap !important;">{!! str_replace(' ', '&nbsp;', $effectiveStatus === 'holiday' ? 'HOLIDAY' : $badge['label']) !!}</span>
                                    </span>
                                </div>
                            </td>

                            <!-- Actions Column -->
                            <td class="min-w-[160px] px-5 py-3.5 text-right align-middle whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1.5">
                                    @if($att->check_in && !$att->check_out)
                                        <form action="{{ route('admin.attendance.quickClock') }}" method="POST" class="inline">
                                            @csrf
                                            <input type="hidden" name="employee_id" value="{{ $att->employee_id }}">
                                            <input type="hidden" name="attendance_id" value="{{ $att->id }}">
                                            <input type="hidden" name="action" value="clock_out">
                                            <button type="button" 
                                                    data-confirm-modal
                                                    data-variant="danger"
                                                    data-icon="log-out"
                                                    data-title="Punch out {{ $att->employee?->full_name ?? 'this employee' }}?"
                                                    data-message="This records the check-out time and ends today's shift. You can undo it from the ledger."
                                                    data-confirm-text="Punch out"
                                                    data-cancel-text="Cancel"
                                                    data-employee-name="{{ $att->employee?->full_name ?? 'Employee' }}"
                                                    data-employee-code="{{ $att->employee?->employee_id ?? 'EMP' }}"
                                                    data-employee-title="{{ $att->employee?->job_position ?? $att->employee?->shift?->name ?? 'Staff' }}"
                                                    data-employee-avatar="{{ $att->employee?->avatar_url }}"
                                                    data-employee-initials="{{ $att->employee ? mb_strtoupper(mb_substr($att->employee->full_name, 0, 1)) : '?' }}"
                                                    data-check-in="{{ $att->formatted_check_in }}"
                                                    data-check-in-raw="{{ $att->check_in ? $att->check_in->toIso8601String() : '' }}"
                                                    class="px-3 py-1.5 rounded-xl bg-red-50 hover:bg-red-100 text-red-600 hover:text-red-700 font-black text-[11px] border border-red-200 shadow-2xs transition-all hover:scale-105 active:scale-95 cursor-pointer whitespace-nowrap shrink-0" 
                                                    title="Punch Out" 
                                                    style="white-space: nowrap !important;">
                                                Punch&nbsp;Out
                                            </button>
                                        </form>
                                    @elseif(!$att->check_in && $att->status === 'leave')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 font-bold text-[11px] border border-blue-200 whitespace-nowrap shrink-0" style="white-space: nowrap !important;">
                                            Leave
                                        </span>
                                    @elseif(!$att->check_in && $att->status === 'off_day')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600 font-bold text-[11px] border border-[#DDE4E9] whitespace-nowrap shrink-0" title="Non-working weekend day" style="white-space: nowrap !important;">
                                            Weekend&nbsp;Off
                                        </span>
                                    @elseif(!$att->check_in && $att->status === 'wfh')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 font-bold text-[11px] border border-blue-200 whitespace-nowrap shrink-0" title="Approved Work From Home" style="white-space: nowrap !important;">
                                            WFH
                                        </span>
                                    @elseif(!$att->check_in && $att->status === 'holiday_worked')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-teal-50 text-teal-800 font-bold text-[11px] border border-teal-300 whitespace-nowrap shrink-0" title="Holiday Worked" style="white-space: nowrap !important;">
                                            <span class="text-amber-500">&#9733;</span>&nbsp;Holiday&nbsp;Worked
                                        </span>
                                    @elseif(!$att->check_in && $att->status !== 'holiday')
                                        <form action="{{ route('admin.attendance.quickClock') }}" method="POST" class="inline">
                                            @csrf
                                            <input type="hidden" name="employee_id" value="{{ $att->employee_id }}">
                                            <input type="hidden" name="attendance_id" value="{{ $att->id }}">
                                            <input type="hidden" name="action" value="clock_in">
                                            <button type="submit" class="px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-black text-[11px] border border-emerald-200 shadow-2xs transition-all hover:scale-105 active:scale-95 cursor-pointer whitespace-nowrap shrink-0" title="Punch In" style="white-space: nowrap !important;">
                                                Punch&nbsp;In
                                            </button>
                                        </form>
                                    @elseif($att->check_in && $att->check_out)
                                        @php
                                            $undoCutoff = ($att->attendance_date ? \Carbon\Carbon::parse($att->attendance_date) : now())->setTime(17, 0);
                                            $isUndoDisabled = now()->greaterThanOrEqualTo($undoCutoff);
                                        @endphp
                                        @if($isUndoDisabled)
                                            <button type="button"
                                                    disabled
                                                    aria-disabled="true"
                                                    title="Undo Out is disabled after 5:00 PM"
                                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-slate-100 text-slate-400 font-black text-[11px] border border-slate-200 dark:bg-slate-800/60 dark:text-slate-500 dark:border-slate-700 opacity-60 cursor-not-allowed whitespace-nowrap shrink-0"
                                                    style="white-space: nowrap !important;">
                                                <x-icon name="undo-2" class="w-3.5 h-3.5 shrink-0" />
                                                <span class="whitespace-nowrap" style="white-space: nowrap !important;">Undo&nbsp;Out</span>
                                            </button>
                                        @else
                                            <form action="{{ route('admin.attendance.quickClock') }}" method="POST" class="inline">
                                                @csrf
                                                <input type="hidden" name="employee_id" value="{{ $att->employee_id }}">
                                                <input type="hidden" name="attendance_id" value="{{ $att->id }}">
                                                <input type="hidden" name="action" value="undo_clock_out">
                                                <button type="button" 
                                                        data-confirm-modal
                                                        data-variant="warning"
                                                        data-icon="undo-2"
                                                        data-title="Undo punch-out for {{ addslashes($att->employee?->full_name ?? 'this employee') }}?"
                                                        data-message="This removes the recorded check-out and restores the active shift. Attendance will show as in progress again."
                                                        data-confirm-text="Undo punch-out"
                                                        data-cancel-text="Keep punched out"
                                                        data-employee-name="{{ $att->employee?->full_name ?? 'Employee' }}"
                                                        data-employee-code="{{ $att->employee?->employee_id ?? 'EMP' }}"
                                                        data-employee-title="{{ $att->employee?->job_position ?? $att->employee?->shift?->name ?? 'Staff' }}"
                                                        data-employee-avatar="{{ $att->employee?->avatar_url }}"
                                                        data-employee-initials="{{ $att->employee ? mb_strtoupper(mb_substr($att->employee->full_name, 0, 1)) : '?' }}"
                                                        data-check-out="{{ $att->check_out ? $att->check_out->format('h:i A') : '' }}"
                                                        data-worked-duration="{{ $att->formatted_working_hours ?: ($att->working_hours > 0 ? format_hours_hm($att->working_hours) : '0h 00m') }}"
                                                        data-new-status="Present &bull; In progress"
                                                        data-success-toast="{{ $att->employee?->first_name ?? $att->employee?->full_name ?? 'Employee' }}'s shift is active again"
                                                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 font-black text-[11px] border border-amber-200 shadow-2xs transition-all hover:scale-105 active:scale-95 cursor-pointer whitespace-nowrap shrink-0" 
                                                        title="Accidental punch out? Click to undo and restore shift in progress" 
                                                        style="white-space: nowrap !important;">
                                                    <x-icon name="undo-2" class="w-3.5 h-3.5 text-amber-600 shrink-0" />
                                                    <span class="whitespace-nowrap" style="white-space: nowrap !important;">Undo&nbsp;Out</span>
                                                </button>
                                            </form>
                                        @endif
                                    @endif

                                    @if($att->exists)
                                        <a href="{{ route('admin.attendance.edit', $att) }}" class="p-2 text-slate-400 hover:text-[#C71D21] hover:bg-red-50 rounded-xl transition-colors" title="Edit Attendance">
                                            <x-icon name="pencil" class="w-3.5 h-3.5" />
                                        </a>
                                        <form action="{{ route('admin.attendance.destroy', $att) }}" method="POST" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" 
                                                    data-confirm-modal
                                                    data-variant="danger"
                                                    data-icon="trash-2"
                                                    data-title="Delete this record?"
                                                    data-message="Delete attendance record for {{ addslashes($att->employee?->full_name ?? 'this employee') }} on {{ $att->attendance_date->format('M d, Y') }}? This removes the entry and recalculates working hours."
                                                    data-confirm-text="Delete record"
                                                    data-cancel-text="Cancel"
                                                    data-employee-name="{{ $att->employee?->full_name ?? 'Employee' }}"
                                                    data-employee-code="{{ $att->employee?->employee_id ?? 'EMP' }}"
                                                    data-employee-title="{{ $att->employee?->job_position ?? $att->employee?->shift?->name ?? 'Staff' }}"
                                                    data-employee-avatar="{{ $att->employee?->avatar_url }}"
                                                    data-employee-initials="{{ $att->employee ? mb_strtoupper(mb_substr($att->employee->full_name, 0, 1)) : '?' }}"
                                                    class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-xl transition-colors cursor-pointer" 
                                                    title="Delete">
                                                <x-icon name="trash-2" class="w-3.5 h-3.5" />
                                            </button>
                                        </form>
                                    @else
                                        <a href="{{ route('admin.attendance.create', ['employee_id' => $att->employee_id, 'date' => \Carbon\Carbon::parse($att->attendance_date)->toDateString(), 'status' => 'holiday']) }}" class="p-2 text-slate-400 hover:text-[#C71D21] hover:bg-red-50 rounded-xl transition-colors" title="Record / Edit Attendance">
                                            <x-icon name="pencil" class="w-3.5 h-3.5" />
                                        </a>
                                        <button type="button" disabled aria-disabled="true" class="p-2 text-slate-300 rounded-xl opacity-50 cursor-not-allowed" title="No saved attendance record to delete">
                                            <x-icon name="trash-2" class="w-3.5 h-3.5" />
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-12 text-center text-slate-500">
                                <div class="max-w-xs mx-auto space-y-2">
                                    <div class="w-12 h-12 rounded-2xl bg-[#F4F6F8] border border-[#DDE4E9] text-slate-400 flex items-center justify-center mx-auto text-xl">
                                        📋
                                    </div>
                                    <p class="font-bold text-slate-700">No attendance entries yet</p>
                                    <p class="text-slate-500 text-xs">Clock in an employee using Admin Quick Clock or log a manual entry above to get started.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination Section -->
        @if($attendances->hasPages())
            <div class="p-3.5 sm:p-4 border-t border-[#DDE4E9] bg-[#F4F6F8] overflow-x-auto">
                <div class="min-w-0">
                    {{ $attendances->links() }}
                </div>
            </div>
        @endif
    </div>

    <!-- QUICK CLOCK MODAL (Admin action on behalf of employee) -->
    <div id="quickClockModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-3.5 sm:p-4">
        <div class="bg-white rounded-2xl sm:rounded-2xl p-5 sm:p-8 max-w-md w-full shadow-2xl border border-[#DDE4E9] text-slate-800 max-h-[92vh] overflow-y-auto">
            <div class="flex items-center justify-between mb-3 sm:mb-4">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-xl bg-red-50 text-[#C71D21] flex items-center justify-center">
                        <x-icon name="clock" class="w-4 h-4 text-[#C71D21]" />
                    </div>
                    <h3 class="text-sm sm:text-base font-black text-slate-900 font-display">Admin Live Clock In/Out</h3>
                </div>
                <button type="button" onclick="document.getElementById('quickClockModal').classList.add('hidden')" class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-[#F4F6F8] flex items-center justify-center cursor-pointer transition-colors" aria-label="Close modal">
                    <x-icon name="x" class="w-4 h-4" />
                </button>
            </div>
            <p class="text-xs text-slate-500 mb-5 leading-relaxed">Instantly record check-in or check-out for an employee. Automatically factors night shift cross-midnight rules.</p>

            <form action="{{ route('admin.attendance.quickClock') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Select Employee *</label>
                    <select name="employee_id" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#C71D21] focus:bg-white transition-all cursor-pointer">
                        @foreach($employees as $e)
                            <option value="{{ $e->id }}">
                                {{ $e->full_name }} ({{ $e->employee_id }} - {{ $e->shift->name ?? 'No Shift' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Action *</label>
                    <div class="grid grid-cols-1 xs:grid-cols-2 gap-2.5 sm:gap-3">
                        <label class="flex items-center gap-2.5 p-3 border border-[#DDE4E9] rounded-xl cursor-pointer bg-[#F4F6F8] hover:bg-emerald-50/50 hover:border-emerald-200 transition-colors">
                            <input type="radio" name="action" value="clock_in" checked class="text-[#C71D21] focus:ring-[#C71D21]">
                            <span class="text-xs font-bold text-emerald-700 flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                <span>Clock In</span>
                            </span>
                        </label>
                        <label class="flex items-center gap-2.5 p-3 border border-[#DDE4E9] rounded-xl cursor-pointer bg-[#F4F6F8] hover:bg-rose-50/50 hover:border-rose-200 transition-colors">
                            <input type="radio" name="action" value="clock_out" class="text-[#C71D21] focus:ring-[#C71D21]">
                            <span class="text-xs font-bold text-rose-700 flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                                <span>Clock Out</span>
                            </span>
                        </label>
                    </div>
                </div>

                <div class="pt-4 flex flex-col-reverse xs:flex-row items-stretch xs:items-center justify-end gap-2.5 sm:gap-3 border-t border-[#DDE4E9]">
                    <button type="button" onclick="document.getElementById('quickClockModal').classList.add('hidden')" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold border border-[#DDE4E9] cursor-pointer transition-colors text-center">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2 bg-[#C71D21] hover:bg-[#9F1619] active:scale-95 text-white rounded-xl text-xs font-bold shadow-xs cursor-pointer transition-all text-center">
                        Submit Timestamp
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>