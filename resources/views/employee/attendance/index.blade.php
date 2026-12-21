<x-app-layout>
    <x-slot name="header">My Attendance History</x-slot>

<div class="space-y-4 sm:space-y-6 w-full max-w-full overflow-hidden min-w-0" 
     x-data="{
        lateModalOpen: false,
        selectedAttId: null,
        selectedDate: '',
        selectedCheckIn: '',
        selectedLateMinutes: 0,
        modalReason: '',
        modalOtherExplanation: '',
        modalNotes: '',
        isEditMode: false,
        viewMode: (window.innerWidth < 768 ? 'cards' : 'table'),
        openLateModal(id, date, checkIn, mins, reason = '', notes = '') {
            this.selectedAttId = id;
            this.selectedDate = date;
            this.selectedCheckIn = checkIn;
            this.selectedLateMinutes = mins;
            this.modalReason = reason || '';
            this.modalOtherExplanation = (reason === 'Other') ? (notes || '') : '';
            this.modalNotes = (reason === 'Other') ? '' : (notes || '');
            this.isEditMode = !!reason;
            this.lateModalOpen = true;
        }
    }">

    <!-- Top Action Header -->
    <x-page-banner
        title="Personal Attendance Log"
        subtitle="Review your past check-in, check-out, working hours, and status records"
        icon="history"
        badge="Attendance History"
    >
        <x-slot:actions>
            <div class="flex flex-wrap sm:flex-nowrap items-center gap-2 w-full sm:w-auto shrink-0">
                <div class="px-3 sm:px-3.5 py-2 rounded-xl bg-white/15 backdrop-blur-md border border-white/25 text-white text-xs font-mono min-h-[38px] flex items-center justify-center shrink-0">
                    <span class="text-white/80 mr-1.5">Total Work:</span> <strong class="text-white font-bold">{{ format_hours_hm($stats['total_hours']) }}</strong>
                </div>
                <a href="{{ route('employee.attendance.monthlySummary') }}" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-[#E4262A] text-xs font-black shadow-md shadow-black/10 transition-all duration-200 hover:scale-105 active:scale-95 border border-white/80 cursor-pointer min-h-[38px] shrink-0">
                    <x-icon name="clipboard-list" class="w-3.5 h-3.5 text-[#E4262A] shrink-0" />
                    <span>Monthly Summary</span>
                </a>
            </div>
        </x-slot:actions>
    </x-page-banner>

    @if(!empty($activeFilterHoliday) || (isset($activeHolidaysInView) && $activeHolidaysInView->isNotEmpty()))
        <div class="rounded-2xl border border-indigo-200 dark:border-indigo-500/30 bg-indigo-50/85 dark:bg-indigo-950/30 px-4 py-3.5 sm:px-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-2xs">
            <div class="flex items-start sm:items-center gap-3">
                <span class="w-9 h-9 rounded-xl bg-indigo-600 text-white flex items-center justify-center shrink-0 text-base shadow-xs">🎉</span>
                <div class="text-xs sm:text-sm text-indigo-950 dark:text-indigo-100">
                    @if(!empty($activeFilterHoliday))
                        <p class="font-bold">Holiday Notice: {{ $activeFilterHoliday->name }}</p>
                        <p class="text-[11px] sm:text-xs text-indigo-800/80 dark:text-indigo-200/80">
                            {{ $activeFilterHoliday->formatted_period }} ({{ $activeFilterHoliday->type_label }}). Non-working day for scheduled office hours.
                        </p>
                    @else
                        <p class="font-bold">
                            Holidays in View ({{ $activeHolidaysInView->count() }}): {{ $activeHolidaysInView->pluck('name')->implode(', ') }}
                        </p>
                        <p class="text-[11px] sm:text-xs text-indigo-800/80 dark:text-indigo-200/80">
                            Active holidays are recognized automatically alongside your attendance logs.
                        </p>
                    @endif
                </div>
            </div>
            @if(\Illuminate\Support\Facades\Route::has('employee.holidays.index'))
                <a href="{{ route('employee.holidays.index') }}" class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-xl bg-white dark:bg-slate-900 border border-indigo-200 dark:border-indigo-700 text-indigo-700 dark:text-indigo-300 text-xs font-bold hover:bg-indigo-100/70 transition-colors shrink-0">
                    Holiday Calendar &rarr;
                </a>
            @endif
        </div>
    @endif

    <!-- Stats Summary (Responsive 2 cols on mobile, 4 on desktop) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 w-full max-w-full">
        <!-- 1. Present -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-[#EADFD8] shadow-xs flex flex-col justify-between hover:shadow-md transition-shadow min-w-0">
            <div class="flex items-center justify-between text-[#14683A] gap-1 min-w-0">
                <span class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-[#55626B] truncate">Days Present</span>
                <span class="w-7 h-7 rounded-xl bg-[#DDF3E6] text-[#14683A] border border-[#C3EAD2] flex items-center justify-center text-xs font-bold shrink-0">
                    <x-icon name="check" class="w-4 h-4" />
                </span>
            </div>
            <div class="mt-2.5 sm:mt-3 min-w-0">
                <p class="text-xl sm:text-2xl lg:text-3xl font-black font-mono text-[#1F2A33] tabular-nums truncate">{{ $stats['present'] }}</p>
                <span class="block text-[10px] sm:text-[11px] text-[#14683A] font-bold mt-0.5 truncate">On-Time &bull; Present</span>
            </div>
        </div>

        <!-- 2. Late -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-[#EADFD8] shadow-xs flex flex-col justify-between hover:shadow-md transition-shadow min-w-0">
            <div class="flex items-center justify-between text-[#7A4A00] gap-1 min-w-0">
                <span class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-[#55626B] truncate">Days Late</span>
                <span class="w-7 h-7 rounded-xl bg-[#FFF0D1] text-[#7A4A00] border border-[#FFE0A3] flex items-center justify-center text-xs font-bold shrink-0">
                    <x-icon name="clock" class="w-4 h-4" />
                </span>
            </div>
            <div class="mt-2.5 sm:mt-3 min-w-0">
                <p class="text-xl sm:text-2xl lg:text-3xl font-black font-mono text-[#7A4A00] tabular-nums truncate">{{ $stats['late'] }}</p>
                <span class="block text-[10px] sm:text-[11px] text-[#7A4A00] font-bold mt-0.5 truncate">Past Grace Period</span>
            </div>
        </div>

        <!-- 3. Absences -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-[#EADFD8] shadow-xs flex flex-col justify-between hover:shadow-md transition-shadow min-w-0">
            <div class="flex items-center justify-between text-[#9F1619] gap-1 min-w-0">
                <span class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-[#55626B] truncate">Absences</span>
                <span class="w-7 h-7 rounded-xl bg-[#FDE3E3] text-[#9F1619] border border-[#FAC7C7] flex items-center justify-center text-xs font-bold shrink-0">
                    <x-icon name="x" class="w-4 h-4" />
                </span>
            </div>
            <div class="mt-2.5 sm:mt-3 min-w-0">
                <p class="text-xl sm:text-2xl lg:text-3xl font-black font-mono text-[#9F1619] tabular-nums truncate">{{ $stats['absent'] }}</p>
                <span class="block text-[10px] sm:text-[11px] text-[#9F1619] font-bold mt-0.5 truncate">Missed Shifts</span>
            </div>
        </div>

        <!-- 4. Total Hours -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-[#EADFD8] shadow-xs flex flex-col justify-between hover:shadow-md transition-shadow min-w-0">
            <div class="flex items-center justify-between text-[#1F2A33] gap-1 min-w-0">
                <span class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-[#55626B] truncate">Work Hours</span>
                <span class="w-7 h-7 rounded-xl bg-[#FBF8F5] text-[#1F2A33] border border-[#EADFD8] flex items-center justify-center text-xs font-bold shrink-0">
                    <x-icon name="timer" class="w-4 h-4" />
                </span>
            </div>
            <div class="mt-2.5 sm:mt-3 min-w-0">
                <p class="text-xl sm:text-2xl lg:text-3xl font-black font-mono text-[#1F2A33] tabular-nums truncate">{{ format_hours_hm($stats['total_hours']) }}</p>
                <span class="block text-[10px] sm:text-[11px] text-[#55626B] font-semibold mt-0.5 truncate">Cumulative Logged</span>
            </div>
        </div>
    </div>

    <!-- Responsive Filter Bar (Month, Status, Search, and Action Buttons) -->
    <div class="bg-white p-4 sm:p-5 rounded-2xl border border-[#EADFD8] shadow-xs w-full max-w-full min-w-0">
        <form action="{{ route('employee.attendance.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <!-- Filter by Month -->
            <div>
                <label class="block text-[10px] sm:text-[11px] font-black uppercase tracking-wider text-[#55626B] mb-1.5">
                    Filter by Month
                </label>
                <input type="month" 
                       name="month" 
                       value="{{ request('month') }}" 
                       class="w-full px-3 py-2 bg-[#FBF8F5] border border-[#EADFD8] rounded-xl text-xs font-mono text-[#1F2A33] focus:bg-white focus:border-[#C71D21] focus:ring-2 focus:ring-[#C71D21]/20 transition-all min-h-[42px]">
            </div>

            <!-- Status Dropdown -->
            <div>
                <label class="block text-[10px] sm:text-[11px] font-black uppercase tracking-wider text-[#55626B] mb-1.5">
                    Attendance Status
                </label>
                <select name="status" class="w-full px-3 py-2 bg-[#FBF8F5] border border-[#EADFD8] rounded-xl text-xs font-semibold text-[#1F2A33] focus:bg-white focus:border-[#C71D21] focus:ring-2 focus:ring-[#C71D21]/20 transition-all min-h-[42px] cursor-pointer">
                    <option value="">All Statuses</option>
                    <option value="present" {{ request('status') === 'present' ? 'selected' : '' }}>Present</option>
                    <option value="late" {{ request('status') === 'late' ? 'selected' : '' }}>Late Arrival</option>
                    <option value="absent" {{ request('status') === 'absent' ? 'selected' : '' }}>Absent</option>
                    <option value="half_day" {{ request('status') === 'half_day' ? 'selected' : '' }}>Half Day</option>
                    <option value="leave" {{ request('status') === 'leave' ? 'selected' : '' }}>Approved Leave</option>
                    <option value="holiday" {{ request('status') === 'holiday' ? 'selected' : '' }}>Holiday</option>
                    <option value="holiday_worked" {{ request('status') === 'holiday_worked' ? 'selected' : '' }}>⭐ Holiday Worked</option>
                    <option value="off_day" {{ request('status') === 'off_day' ? 'selected' : '' }}>Weekend Off</option>
                    <option value="wfh" {{ request('status') === 'wfh' ? 'selected' : '' }}>Work From Home (WFH)</option>
                    <option value="hybrid" {{ request('status') === 'hybrid' ? 'selected' : '' }}>Hybrid Work (HYB)</option>
                </select>
            </div>

            <!-- Search Field -->
            <div>
                <label class="block text-[10px] sm:text-[11px] font-black uppercase tracking-wider text-[#55626B] mb-1.5">
                    Search Keyword
                </label>
                <div class="relative">
                    <input type="text" 
                           name="search" 
                           value="{{ request('search') }}" 
                           placeholder="Search shift or late reason..." 
                           class="w-full pl-8 pr-3 py-2 bg-[#FBF8F5] border border-[#EADFD8] rounded-xl text-xs font-medium text-[#1F2A33] placeholder-[#55626B]/60 focus:bg-white focus:border-[#C71D21] focus:ring-2 focus:ring-[#C71D21]/20 transition-all min-h-[42px]">
                    <div class="absolute left-2.5 top-1/2 -translate-y-1/2 text-[#55626B] pointer-events-none">
                        <x-icon name="search" class="w-3.5 h-3.5" />
                    </div>
                </div>
            </div>

            <!-- Actions (Apply & Reset) -->
            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 min-h-[42px] px-4 bg-[#E4262A] hover:bg-[#C71D21] text-white rounded-xl text-xs font-bold transition-all shadow-md shadow-red-950/20 flex items-center justify-center gap-1.5 cursor-pointer">
                    <x-icon name="filter" class="w-3.5 h-3.5 text-white" />
                    <span>Apply Filter</span>
                </button>
                @if(request()->hasAny(['month', 'status', 'search', 'date']))
                    <a href="{{ route('employee.attendance.index') }}" class="min-h-[42px] px-3.5 bg-[#FBF8F5] hover:bg-slate-100 text-[#55626B] border border-[#EADFD8] rounded-xl text-xs font-semibold flex items-center justify-center transition-colors shrink-0">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Attendance Shift Ledger Container -->
    <div class="bg-white rounded-2xl border border-[#EADFD8] shadow-xs overflow-hidden mb-6 sm:mb-8 w-full max-w-full min-w-0">
        
        <!-- Header Bar & Mobile View Switcher -->
        <div class="p-3.5 sm:p-5 bg-gradient-to-r from-slate-50/90 via-white to-slate-50/90 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 min-w-0">
            <div class="min-w-0">
                <h3 class="text-sm sm:text-base font-black text-slate-900 tracking-tight flex items-center gap-2">
                    <x-icon name="calendar-days" class="w-4 h-4 text-[#E4262A] shrink-0" />
                    <span>Attendance Shift Ledger</span>
                </h3>
                <p class="text-xs text-slate-500 mt-0.5 truncate">
                    Showing <strong class="text-slate-800">{{ $attendances->count() }}</strong> of <strong class="text-slate-800">{{ $attendances->total() }}</strong> total attendance records.
                </p>
            </div>

            <!-- Mobile View Switcher (Cards vs Table) -->
            <div class="flex items-center gap-1.5 self-start sm:self-auto shrink-0 bg-slate-100 p-1 rounded-xl">
                <button type="button" 
                        @click="viewMode = 'cards'" 
                        :class="viewMode === 'cards' ? 'bg-white text-slate-900 shadow-2xs font-black' : 'text-slate-500 hover:text-slate-800 font-semibold'"
                        class="px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5 min-h-[32px] cursor-pointer">
                    <span>📱</span>
                    <span>Cards</span>
                </button>
                <button type="button" 
                        @click="viewMode = 'table'" 
                        :class="viewMode === 'table' ? 'bg-white text-slate-900 shadow-2xs font-black' : 'text-slate-500 hover:text-slate-800 font-semibold'"
                        class="px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5 min-h-[32px] cursor-pointer">
                    <span>📋</span>
                    <span>Table</span>
                </button>
            </div>
        </div>

        <!-- 1. RESPONSIVE CARDS VIEW (Optimized for Mobile Screens) -->
        <div x-show="viewMode === 'cards'" class="p-3 sm:p-4 space-y-3">
            @forelse($attendances as $att)
                @php
                    $attHoliday = ($holidayMap ?? [])[$att->attendance_date->toDateString()] ?? null;
                    $isWorkedOnHoliday = $attHoliday && ($att->check_in || in_array($att->status, ['present', 'late', 'half_day', 'off_day_work'], true));
                    $effectiveStatus = ($attHoliday && !$isWorkedOnHoliday && in_array($att->status, ['absent', 'holiday'], true)) ? 'holiday' : $att->status;
                    $badge = $effectiveStatus === 'holiday'
                        ? ['label' => 'Holiday', 'color' => 'bg-purple-50 text-purple-700 border-purple-200', 'icon' => '🎉']
                        : $att->status_badge;
                @endphp
                <div class="p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200/90 bg-white hover:border-slate-300 shadow-2xs space-y-2.5 transition-all">
                    <!-- Top Row: Date & Status Badge -->
                    <div class="flex items-start justify-between gap-2 min-w-0">
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <span class="w-2 h-2 rounded-full {{ $attHoliday ? 'bg-indigo-500' : 'bg-slate-400' }} shrink-0"></span>
                                <span class="font-bold text-slate-900 font-mono text-xs sm:text-sm truncate">
                                    {{ $att->attendance_date->format('M d, Y') }}
                                </span>
                                <span class="text-[10px] sm:text-xs font-semibold px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 shrink-0">
                                    {{ $att->attendance_date->format('D') }}
                                </span>
                            </div>
                            @if($attHoliday)
                                <span class="mt-1 inline-flex items-center gap-1 text-[10px] font-semibold text-indigo-700 truncate">
                                    🎉 Holiday: {{ $attHoliday->name }}
                                </span>
                            @endif
                        </div>
                        <div class="flex flex-col items-end gap-1 shrink-0">
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] sm:text-[11px] font-bold border shrink-0 {{ $badge['color'] }}" style="white-space: nowrap !important;">
                                <span class="shrink-0">{{ $badge['icon'] }}</span>
                                <span class="whitespace-nowrap" style="white-space: nowrap !important;">{!! str_replace(' ', '&nbsp;', $effectiveStatus === 'holiday' ? 'HOLIDAY' : $badge['label']) !!}</span>
                            </span>
                            @if($isWorkedOnHoliday)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[9px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 whitespace-nowrap">
                                    🎉 HOLIDAY WORK
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- Shift Info -->
                    <div class="flex items-center justify-between text-xs text-slate-600 bg-slate-50 px-2.5 py-1.5 rounded-lg border border-slate-100 min-w-0">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <x-icon name="calendar-range" class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                            <span class="font-bold text-slate-800 truncate">{{ $att->shift->name ?? 'Standard Day Shift' }}</span>
                        </div>
                        @if($att->shift)
                            <span class="font-mono text-[11px] text-slate-500 shrink-0 tabular-nums">
                                {{ $att->shift->formatted_start_time }} &ndash; {{ $att->shift->formatted_end_time }}
                            </span>
                        @endif
                    </div>

                    <!-- 4-Box Metric Details Grid -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
                        <!-- Check-In -->
                        <div class="p-2 sm:p-2.5 rounded-lg bg-slate-50 border border-slate-100 min-w-0">
                            <span class="text-[9px] sm:text-[10px] text-slate-400 uppercase font-black block truncate">Check-In</span>
                            <span class="font-mono font-bold text-slate-800 text-xs block truncate tabular-nums">{{ $att->formatted_check_in ?? '—' }}</span>
                            @if($att->late_minutes > 0)
                                <span class="text-[10px] text-amber-700 font-bold block truncate tabular-nums">+{{ $att->late_minutes }}m late</span>
                            @endif
                        </div>

                        <!-- Check-Out -->
                        <div class="p-2 sm:p-2.5 rounded-lg bg-slate-50 border border-slate-100 min-w-0">
                            <span class="text-[9px] sm:text-[10px] text-slate-400 uppercase font-black block truncate">Check-Out</span>
                            @if($att->check_out)
                                <span class="font-mono font-bold text-slate-800 text-xs block truncate tabular-nums">{{ $att->formatted_check_out }}</span>
                            @elseif($att->check_in)
                                <span class="text-emerald-700 font-bold text-[10px] inline-flex items-center gap-1" style="white-space: nowrap !important;">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping shrink-0"></span>
                                    <span>In progress</span>
                                </span>
                            @else
                                <span class="text-slate-400 text-xs block">&mdash;</span>
                            @endif
                        </div>

                        <!-- Duration -->
                        <div class="p-2 sm:p-2.5 rounded-lg bg-emerald-50/60 border border-emerald-100 min-w-0">
                            <span class="text-[9px] sm:text-[10px] text-emerald-800 uppercase font-black block truncate">Duration</span>
                            <span class="font-mono font-black text-emerald-700 text-xs block truncate tabular-nums">{{ $att->formatted_duration }}</span>
                        </div>

                        <!-- Overtime -->
                        <div class="p-2 sm:p-2.5 rounded-lg bg-purple-50/60 border border-purple-100 min-w-0">
                            <span class="text-[9px] sm:text-[10px] text-purple-800 uppercase font-black block truncate">Overtime</span>
                            <span class="font-mono font-black text-purple-700 text-xs block truncate tabular-nums">{{ $att->overtime_hours > 0 ? '+' . format_hours_hm($att->overtime_hours) : '—' }}</span>
                        </div>
                    </div>

                    <!-- Late Reason Action & Details -->
                    @if($att->status === 'late' || (int)$att->late_minutes > 0 || $att->late_reason)
                        <div class="pt-2 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
                            @if($att->late_reason)
                                <div class="min-w-0 flex-1">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-50 text-amber-900 border border-amber-200">
                                        <span>⚠️</span>
                                        <span class="truncate">{{ $att->late_reason }}</span>
                                    </span>
                                    @if($att->late_reason_notes)
                                        <p class="text-[10px] text-slate-500 mt-0.5 truncate" title="{{ $att->late_reason_notes }}">{{ $att->late_reason_notes }}</p>
                                    @endif
                                </div>
                                <button type="button"
                                        @click="openLateModal({{ $att->id }}, '{{ $att->attendance_date->format('d/m/Y') }}', '{{ $att->formatted_check_in }}', {{ $att->late_minutes }}, '{{ addslashes($att->late_reason) }}', '{{ addslashes($att->late_reason_notes ?? '') }}')"
                                        class="text-xs font-bold text-slate-600 hover:text-slate-900 underline min-h-[36px] inline-flex items-center cursor-pointer shrink-0">
                                    View / Edit Reason &rarr;
                                </button>
                            @else
                                <div class="w-full">
                                    <button type="button"
                                            @click="openLateModal({{ $att->id }}, '{{ $att->attendance_date->format('d/m/Y') }}', '{{ $att->formatted_check_in }}', {{ $att->late_minutes }}, '', '')"
                                            class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl text-xs font-black bg-amber-400 hover:bg-amber-500 text-amber-950 shadow-sm transition-colors min-h-[38px] cursor-pointer">
                                        <span>✏️</span>
                                        <span>Enter Late Reason</span>
                                    </button>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            @empty
                <div class="p-8 text-center text-slate-400 text-xs">
                    <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2 text-xl">
                        📅
                    </div>
                    <p class="font-bold text-slate-700">No attendance records found</p>
                    <p class="text-slate-400 text-[11px] mt-0.5">Try selecting a different month or resetting your status filters.</p>
                </div>
            @endforelse
        </div>

        <!-- 2. CONTAINED HORIZONTALLY SCROLLABLE TABLE VIEW (Desktop, Tablet, or toggled) -->
        <div x-show="viewMode === 'table'" class="w-full max-w-full">
            <!-- Mobile Horizontal Swipe Tip -->
            <div class="md:hidden px-4 py-2 bg-slate-50 border-b border-slate-100 text-[11px] text-slate-500 flex items-center justify-between">
                <span>👉 Swipe horizontally to view all ledger columns</span>
                <span class="font-mono text-[10px] text-slate-400">7 columns</span>
            </div>

            <div class="w-full max-w-full overflow-x-auto relative isolate" style="scrollbar-width: thin;">
                <table class="w-full text-left text-xs min-w-[760px]">
                    <thead class="bg-slate-50/90 dark:bg-[#10232C] text-slate-500 dark:text-[#9DB1BB] font-extrabold uppercase tracking-wider border-b border-slate-200 dark:border-[#24404D]">
                        <tr>
                            <th class="px-4 sm:px-6 py-3.5 sm:py-4 text-left align-middle min-w-[140px]">Shift Date</th>
                            <th class="px-4 sm:px-6 py-3.5 sm:py-4 text-left align-middle min-w-[130px]">Shift Details</th>
                            <th class="px-4 sm:px-6 py-3.5 sm:py-4 text-left align-middle min-w-[110px]">Check-In</th>
                            <th class="px-4 sm:px-6 py-3.5 sm:py-4 text-left align-middle min-w-[110px]">Check-Out</th>
                            <th class="px-4 sm:px-6 py-3.5 sm:py-4 text-center align-middle min-w-[110px] bg-slate-100/50 dark:bg-[#142832]/80">Hours Logged</th>
                            <th class="px-4 sm:px-6 py-3.5 sm:py-4 text-center align-middle min-w-[90px] bg-purple-50/50 dark:bg-purple-950/30 text-purple-900 dark:text-purple-300">Overtime</th>
                            <th class="px-4 sm:px-6 py-3.5 sm:py-4 text-center align-middle min-w-[160px]">Status &amp; Late Reason</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($attendances as $att)
                            @php
                                $attHoliday = ($holidayMap ?? [])[$att->attendance_date->toDateString()] ?? null;
                                $isWorkedOnHoliday = $attHoliday && ($att->check_in || in_array($att->status, ['present', 'late', 'half_day', 'off_day_work'], true));
                                $effectiveStatus = ($attHoliday && !$isWorkedOnHoliday && in_array($att->status, ['absent', 'holiday'], true)) ? 'holiday' : $att->status;
                                $badge = $effectiveStatus === 'holiday'
                                    ? ['label' => 'Holiday', 'color' => 'bg-purple-50 text-purple-700 border-purple-200', 'icon' => '🎉']
                                    : $att->status_badge;
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-4 sm:px-6 py-3.5 sm:py-4 font-mono font-bold text-slate-900 align-middle">
                                    {{ $att->attendance_date->format('M d, Y') }} 
                                    <span class="block text-[10px] text-slate-400 font-normal font-sans">{{ $att->attendance_date->format('l') }}</span>
                                    @if($attHoliday)
                                        <span class="mt-0.5 inline-flex items-center gap-1 text-[10px] font-semibold font-sans text-indigo-700">
                                            🎉 {{ $attHoliday->name }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 sm:px-6 py-3.5 sm:py-4 align-middle">
                                    <span class="font-bold text-slate-800 block truncate">{{ $att->shift->name ?? 'Standard Day Shift' }}</span>
                                    @if($att->shift)
                                        <span class="font-mono text-[10px] text-slate-400 block tabular-nums">
                                            {{ $att->shift->formatted_start_time }} &ndash; {{ $att->shift->formatted_end_time }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 sm:px-6 py-3.5 sm:py-4 font-mono align-middle">
                                    <span class="font-bold text-slate-800 tabular-nums">{{ $att->formatted_check_in ?? '—' }}</span>
                                    @if($att->late_minutes > 0)
                                        <span class="text-[10px] text-amber-700 block font-bold tabular-nums">+{{ $att->late_minutes }}m late</span>
                                    @endif
                                </td>
                                <td class="px-4 sm:px-6 py-3.5 sm:py-4 font-mono align-middle">
                                    @if($att->check_out)
                                        <span class="font-bold text-slate-800 tabular-nums">{{ $att->formatted_check_out }}</span>
                                    @elseif($att->check_in)
                                        <span class="inline-flex items-center gap-1.5 text-emerald-700 font-bold text-[11px] bg-emerald-50 px-2.5 py-1 rounded-full border border-emerald-200 shadow-2xs whitespace-nowrap shrink-0" style="white-space: nowrap !important;">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping shrink-0"></span>
                                            <span class="whitespace-nowrap" style="white-space: nowrap !important;">In&nbsp;progress</span>
                                        </span>
                                    @else
                                        <span class="text-slate-400">&mdash;</span>
                                    @endif
                                </td>
                                <td class="px-4 sm:px-6 py-3.5 sm:py-4 font-mono font-black text-slate-900 text-center align-middle bg-slate-50/50 tabular-nums">
                                    {{ $att->formatted_duration }}
                                </td>
                                <td class="px-4 sm:px-6 py-3.5 sm:py-4 font-mono font-black text-purple-700 text-center align-middle bg-purple-50/30 tabular-nums">
                                    {{ $att->overtime_hours > 0 ? '+' . format_hours_hm($att->overtime_hours) : '—' }}
                                </td>
                                <td class="px-4 sm:px-6 py-3.5 sm:py-4 text-center align-middle">
                                    <div class="flex flex-col items-center gap-1.5">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold border whitespace-nowrap shrink-0 {{ $badge['color'] }}" style="white-space: nowrap !important;">
                                            <span class="shrink-0">{{ $badge['icon'] }}</span>
                                            <span class="whitespace-nowrap" style="white-space: nowrap !important;">{!! str_replace(' ', '&nbsp;', $effectiveStatus === 'holiday' ? 'HOLIDAY' : $badge['label']) !!}</span>
                                        </span>
                                        @if($isWorkedOnHoliday)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 whitespace-nowrap">
                                                🎉 HOLIDAY WORK
                                            </span>
                                        @endif
                                        @if($att->status === 'late' || (int)$att->late_minutes > 0 || $att->late_reason)
                                            <div class="mt-0.5 flex flex-col items-center gap-1">
                                                @if($att->late_reason)
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-50 text-amber-900 border border-amber-200 max-w-[150px] truncate" title="{{ $att->late_reason_notes }}">
                                                        <span>⚠️</span>
                                                        <span class="truncate">{{ $att->late_reason }}</span>
                                                    </span>
                                                    <button type="button"
                                                            @click="openLateModal({{ $att->id }}, '{{ $att->attendance_date->format('d/m/Y') }}', '{{ $att->formatted_check_in }}', {{ $att->late_minutes }}, '{{ addslashes($att->late_reason) }}', '{{ addslashes($att->late_reason_notes ?? '') }}')"
                                                            class="text-[10px] font-bold text-slate-600 hover:text-slate-900 underline min-h-[30px] inline-flex items-center cursor-pointer">
                                                        View / Edit
                                                    </button>
                                                @else
                                                    <button type="button"
                                                            @click="openLateModal({{ $att->id }}, '{{ $att->attendance_date->format('d/m/Y') }}', '{{ $att->formatted_check_in }}', {{ $att->late_minutes }}, '', '')"
                                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-black bg-amber-400 hover:bg-amber-500 text-amber-950 shadow-2xs transition-colors min-h-[30px] cursor-pointer">
                                                        <span>✏️</span>
                                                        <span>Enter Reason</span>
                                                    </button>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-slate-400 text-xs">
                                    <div class="max-w-xs mx-auto space-y-2">
                                        <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto text-xl">
                                            📅
                                        </div>
                                        <p class="font-bold text-slate-700">No attendance records found</p>
                                        <p class="text-slate-400 text-[11px]">Try adjusting your search criteria or resetting filters.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Touch-Friendly Pagination Container -->
        @if($attendances->hasPages())
            <div class="p-3.5 sm:p-4 border-t border-slate-100 overflow-x-auto w-full max-w-full">
                {{ $attendances->links() }}
            </div>
        @endif
    </div>

    <!-- EMPLOYEE LATE ARRIVAL REASON SUBMISSION MODAL (Responsive Scrollable Modal) -->
    <div x-show="lateModalOpen" 
         x-cloak 
         @pointerdown="if ($event.target === $el) $el.dataset.bd = '1'; else delete $el.dataset.bd;"
         @click.self="if ($el.dataset.bd === '1') { delete $el.dataset.bd; lateModalOpen = false; }"
         class="fixed inset-0 z-50 flex items-end md:items-center justify-center p-0 md:p-4 bg-slate-950/60 backdrop-blur-xs overflow-y-auto"
         @keydown.escape.window="lateModalOpen = false">
        
        <div class="bg-white w-full md:max-w-lg rounded-t-2xl md:rounded-3xl shadow-2xl border border-slate-200 overflow-hidden max-h-[90dvh] safe-pb flex flex-col md:my-auto">
            
            <!-- Modal Header -->
            <div class="px-4 sm:px-6 py-4 sm:py-5 bg-gradient-to-r from-amber-50 via-white to-amber-50/50 border-b border-amber-200/80 flex items-center justify-between shrink-0">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl sm:rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center text-base sm:text-lg font-black shadow-2xs border border-amber-200 shrink-0">
                        ⏱️
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-sm sm:text-base font-black text-slate-900 tracking-tight truncate" x-text="isEditMode ? 'Edit Late Arrival Reason' : 'Late Arrival Reason'"></h3>
                        <p class="text-[11px] sm:text-xs text-slate-500 truncate">Provide an official explanation for your late clock-in</p>
                    </div>
                </div>
                <button type="button" @click="lateModalOpen = false" class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center transition-colors cursor-pointer shrink-0" title="Close" aria-label="Close modal">
                    <x-icon name="x" class="w-4 h-4" />
                </button>
            </div>

            <!-- Modal Body Details -->
            <div class="px-4 sm:px-6 pt-4 pb-2 shrink-0">
                <div class="mb-2.5 px-3 py-2 bg-slate-50 rounded-xl border border-slate-200 flex items-center justify-between text-xs min-w-0">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider shrink-0 mr-2">Employee</span>
                    <span class="font-extrabold text-slate-900 truncate">{{ auth()->user()->employee?->full_name ?? auth()->user()->name }}</span>
                </div>
                <div class="grid grid-cols-3 gap-2 p-2.5 sm:p-3 bg-slate-50 rounded-xl border border-slate-200 text-center font-mono text-xs">
                    <div class="min-w-0">
                        <span class="block text-[9px] sm:text-[10px] font-bold text-slate-400 uppercase tracking-wider truncate">Date</span>
                        <span class="font-black text-slate-800 text-xs truncate block" x-text="selectedDate"></span>
                    </div>
                    <div class="min-w-0">
                        <span class="block text-[9px] sm:text-[10px] font-bold text-slate-400 uppercase tracking-wider truncate">Arrival</span>
                        <span class="font-black text-slate-800 text-xs truncate block" x-text="selectedCheckIn || '—'"></span>
                    </div>
                    <div class="min-w-0">
                        <span class="block text-[9px] sm:text-[10px] font-bold text-slate-400 uppercase tracking-wider truncate">Late By</span>
                        <span class="font-black text-amber-700 text-xs truncate block" x-text="'+' + selectedLateMinutes + 'm'"></span>
                    </div>
                </div>
            </div>

            <!-- Modal Form with Scrollable Content -->
            <form :action="'{{ url('employee/attendance') }}/' + selectedAttId + '/late-reason'" method="POST" class="p-4 sm:p-6 pt-2 space-y-3.5 sm:space-y-4 overflow-y-auto flex-1">
                @csrf

                <!-- Reason Selection -->
                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1.5">
                        Late Reason <span class="text-rose-500">*</span>
                    </label>
                    <select name="late_reason" x-model="modalReason" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:bg-white focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 transition-all min-h-[42px] cursor-pointer">
                        <option value="">Select late arrival reason...</option>
                        @foreach(\App\Models\Attendance::PREDEFINED_LATE_REASONS as $reason)
                            <option value="{{ $reason }}">{{ $reason }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Explanation Field (for 'Other') -->
                <div x-show="modalReason === 'Other'" class="space-y-1.5" x-cloak>
                    <label class="block text-xs font-black uppercase tracking-wider text-slate-700">
                        Explanation <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" 
                           name="late_reason_other_explanation" 
                           x-model="modalOtherExplanation" 
                           :required="modalReason === 'Other'"
                           placeholder="Specify your reason (e.g. vehicle breakdown, road maintenance)..."
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:bg-white focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 transition-all min-h-[42px]">
                </div>

                <!-- Additional Notes -->
                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1.5">
                        Additional Notes <span class="text-slate-400 font-normal lowercase">(optional)</span>
                    </label>
                    <textarea name="late_reason_notes" 
                              x-model="modalNotes" 
                              rows="3" 
                              placeholder="Provide optional context or details if needed..."
                              class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 transition-all leading-relaxed"></textarea>
                </div>

                <!-- Privacy Notice -->
                <div class="flex items-start gap-2 p-3 bg-slate-50 rounded-xl sm:rounded-2xl border border-slate-200/80 text-[11px] text-slate-500">
                    <span class="text-xs shrink-0">🔒</span>
                    <p class="leading-relaxed">
                        <strong>Privacy Notice:</strong> You are not required to disclose sensitive medical or confidential personal details. A general description is sufficient for internal attendance verification.
                    </p>
                </div>

                <!-- Modal Actions -->
                <div class="pt-2 flex items-center justify-end gap-2.5 sm:gap-3">
                    <button type="button" @click="lateModalOpen = false" class="px-4 py-2.5 text-xs font-bold text-slate-600 hover:text-slate-800 bg-slate-100 hover:bg-slate-200 rounded-xl transition-colors min-h-[42px] cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2.5 text-xs font-black text-white bg-amber-600 hover:bg-amber-700 active:scale-95 rounded-xl shadow-md shadow-amber-600/20 transition-all flex items-center gap-1.5 min-h-[42px] cursor-pointer">
                        <span>💾</span>
                        <span x-text="isEditMode ? 'Update Reason' : 'Submit Reason'"></span>
                    </button>
                </div>
            </form>

        </div>
    </div>

</div>

</x-app-layout>
