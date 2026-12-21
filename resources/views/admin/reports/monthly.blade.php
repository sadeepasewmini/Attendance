<x-app-layout>
    <x-slot name="header">Monthly Work Summary</x-slot>

    @php
        $prevMonth = $parsedDate->copy()->subMonth()->format('Y-m');
        $nextMonth = $parsedDate->copy()->addMonth()->format('Y-m');
        $isCurrentMonth = $month === \Carbon\Carbon::now()->format('Y-m');
        $targetWorkingDays = max(1, (int)($totalWorkingDaysInMonth ?? 22));
        
        // Workforce compliance rates
        $workforceCapacityDays = max(1, $totalWorkforce * $targetWorkingDays);
        $workforceAttendanceRate = round(($totalDaysWorkedAll / $workforceCapacityDays) * 100, 1);
        $totalOnTimeAll = $summary->sum('days_present');
        $punctualityRateAll = $totalDaysWorkedAll > 0 ? round(($totalOnTimeAll / $totalDaysWorkedAll) * 100, 1) : 0;

        // Chart.js data arrays
        $chartEmployeeNames = $summary->pluck('employee.full_name')->toArray();
        $chartDaysWorked = $summary->pluck('days_worked')->toArray();
        $chartHoursWorked = $summary->pluck('total_hours')->map(fn($h) => round((float)$h, 1))->toArray();
        $chartExtraWorkHours = $summary->pluck('total_approved_extra_hours')->map(fn($h) => round((float)$h, 1))->toArray();
        $chartOvertimeHours = $summary->pluck('total_overtime')->map(fn($ot) => round((float)$ot, 1))->toArray();
    @endphp

    <!-- 1. STANDARDIZED PAGE BANNER -->
    <x-page-banner class="no-print"
        title="Monthly Work Summary"
        subtitle="Period: {{ $dateRangeFormatted }} ({{ $rangeLabel }}) &bull; {{ $totalWorkingDaysInMonth ?? 22 }} Working Days (Mon&ndash;Fri) &bull; {{ $totalWeekendDaysInMonth ?? 8 }} Weekend Off{{ ($totalHolidayWeekdaysInMonth ?? 0) > 0 ? ' • ' . $totalHolidayWeekdaysInMonth . ' Holiday Off' : '' }}"
        icon="clipboard-list"
        badge="End of Month Work Summary"
        badge-icon="chart-bar"
    >
        <x-slot:actions>
            <a href="{{ route('admin.reports.monthly.pdf', array_merge(request()->query(), ['range' => $range, 'start_date' => $startDate->toDateString(), 'end_date' => $endDate->toDateString()])) }}" 
               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 dark:bg-slate-900/40 dark:hover:bg-slate-900/60 text-white text-xs font-bold backdrop-blur-md border border-white/25 dark:border-white/20 transition-all duration-200 cursor-pointer">
                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                <span>Export PDF</span>
            </a>

            <a href="{{ route('admin.reports.monthly.export', array_merge(request()->query(), ['range' => $range, 'start_date' => $startDate->toDateString(), 'end_date' => $endDate->toDateString()])) }}" 
               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white hover:bg-[#F4F6F8] text-[#C71D21] text-xs font-black shadow-lg shadow-black/10 transition-all duration-200 hover:scale-105 active:scale-95 border border-white/80 cursor-pointer">
                <svg class="w-4 h-4 text-[#C71D21]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>Export CSV Report</span>
            </a>
        </x-slot:actions>
    </x-page-banner>

    <!-- PRINT-ONLY EXECUTIVE AUDIT HEADER (Visible only on print / PDF save) -->
    <div class="print-only mb-6 p-6 border-b-2 border-slate-900 bg-white">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-4">
                <img src="{{ asset('images/inscript-logo.svg') }}" alt="Inscript Logo" class="h-10 w-auto">
                <div>
                    <h1 class="text-xl font-black text-slate-950 uppercase tracking-tight">INSCRIPT (PRIVATE) LIMITED</h1>
                    <p class="text-xs text-slate-600 font-semibold tracking-wide">Hudson Road, Waratanna, Halloluwa, Kandy &bull; +94 70 7000 101 &bull; inscript.lk</p>
                    <p class="text-[11px] text-slate-500 font-medium mt-0.5">Workforce Attendance, Shift &amp; Remote Work Audit Report</p>
                </div>
            </div>
            <div class="text-right">
                <span class="text-base font-extrabold text-slate-900 tabular-nums">{{ $dateRangeFormatted }}</span>
                <span class="block text-xs font-bold text-slate-700 mt-0.5">Period: {{ $rangeLabel }} ({{ $parsedDate->format('F Y') }})</span>
                <span class="block text-[10px] text-slate-500 tabular-nums mt-0.5">Generated: {{ \Carbon\Carbon::now()->format('d/m/Y H:i') }}</span>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 mt-6 pt-4 border-t border-[#DDE4E9] text-xs">
            <div>
                <span class="text-[10px] text-slate-500 uppercase font-bold block">Active Workforce</span>
                <span class="font-bold text-slate-900 tabular-nums">{{ $totalWorkforce }} Employees</span>
            </div>
            <div>
                <span class="text-[10px] text-slate-500 uppercase font-bold block">Working Days</span>
                <span class="font-bold text-slate-900 tabular-nums">{{ $totalWorkingDaysInMonth ?? 22 }} Days ({{ $totalWeekendDaysInMonth ?? 8 }} Weekend{{ ($totalHolidayWeekdaysInMonth ?? 0) > 0 ? ', ' . $totalHolidayWeekdaysInMonth . ' Holiday' : '' }} Off)</span>
            </div>
            <div>
                <span class="text-[10px] text-slate-500 uppercase font-bold block">Expected Hours</span>
                <span class="font-extrabold text-slate-900 tabular-nums">{{ format_hours_hm($totalWorkforceExpectedHours) }}</span>
            </div>
            <div>
                <span class="text-[10px] text-slate-500 uppercase font-bold block">Total Hours Worked</span>
                <span class="font-extrabold text-slate-900 tabular-nums">{{ format_hours_hm($totalCumulativeHours) }}</span>
            </div>
            <div>
                <span class="text-[10px] text-slate-500 uppercase font-bold block">Remote Work</span>
                <span class="font-extrabold text-sky-800 tabular-nums">{{ format_hours_hm($totalApprovedRemoteHoursAll) }}</span>
            </div>
            <div>
                <span class="text-[10px] text-slate-500 uppercase font-bold block">Overtime Hours</span>
                <span class="font-extrabold text-purple-800 tabular-nums">{{ format_hours_hm($totalOvertimeAll) }}</span>
            </div>
        </div>
    </div>

    <!-- DATE RANGE SELECTION & FILTER BAR -->
    <div class="no-print bg-white dark:bg-slate-800 rounded-2xl p-3.5 sm:p-5 shadow-sm border border-[#DDE4E9]/80 dark:border-slate-700/80 mb-6 flex flex-col lg:flex-row lg:items-center justify-between gap-3 sm:gap-4 w-full max-w-full">
        <div class="flex flex-wrap items-center gap-2 sm:gap-2.5 min-w-0 flex-1">
            <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-indigo-50 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 text-xs font-bold min-w-0 max-w-full">
                <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                <span class="truncate">Active Period: <strong class="font-mono">{{ $dateRangeFormatted }}</strong></span>
            </span>
            <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-300 shrink-0">
                {{ $rangeLabel }}
            </span>
            <span class="text-xs text-slate-500 dark:text-slate-400 hidden xl:inline truncate">
                &bull; Complete monthly work and attendance summary of all employees in one table
            </span>
        </div>

        <div class="w-full lg:w-auto min-w-0 shrink-0">
            <!-- 1. MODERN DATE RANGE DROPDOWN -->
                <div x-data="{
                    open: false,
                    selectedRange: '{{ $range }}',
                    rangeLabel: '{{ $rangeLabel }}',
                    isCustom: {{ $range === 'custom' ? 'true' : 'false' }},
                    customStart: '{{ $startDate->toDateString() }}',
                    customEnd: '{{ $endDate->toDateString() }}',
                    hasError: false,

                    options: [
                        { key: 'today', label: 'Today', subtitle: 'Current date only' },
                        { key: 'yesterday', label: 'Yesterday', subtitle: 'Previous calendar date' },
                        { key: 'last_7_days', label: 'Last 7 Days', subtitle: 'Past 7 days inclusive' },
                        { key: 'last_30_days', label: 'Last 30 Days', subtitle: 'Past 30 days' },
                        { key: 'this_month', label: 'This Month', subtitle: 'Current calendar month (Default)' },
                        { key: 'last_month', label: 'Last Month', subtitle: 'Previous calendar month' },
                        { key: 'last_year', label: 'Last Year', subtitle: 'Previous calendar year' },
                        { key: 'custom', label: 'Custom Range', subtitle: 'Select start & end dates' }
                    ],

                    selectOption(key) {
                        if (key === 'custom') {
                            this.isCustom = true;
                            return;
                        }
                        this.selectedRange = key;
                        this.open = false;
                        const url = new URL(window.location.href);
                        url.searchParams.set('range', key);
                        url.searchParams.delete('start_date');
                        url.searchParams.delete('end_date');
                        url.searchParams.delete('month');
                        window.location.href = url.toString();
                    },

                    applyCustom() {
                        if (!this.customStart || !this.customEnd || this.customStart > this.customEnd) {
                            this.hasError = true;
                            return;
                        }
                        this.hasError = false;
                        this.open = false;
                        const url = new URL(window.location.href);
                        url.searchParams.set('range', 'custom');
                        url.searchParams.set('start_date', this.customStart);
                        url.searchParams.set('end_date', this.customEnd);
                        url.searchParams.delete('month');
                        window.location.href = url.toString();
                    },

                    resetRange() {
                        this.customStart = '{{ \Carbon\Carbon::now(config('app.timezone', 'Asia/Colombo'))->startOfMonth()->toDateString() }}';
                        this.customEnd = '{{ \Carbon\Carbon::now(config('app.timezone', 'Asia/Colombo'))->endOfMonth()->toDateString() }}';
                        this.hasError = false;
                        const url = new URL(window.location.href);
                        url.searchParams.set('range', 'this_month');
                        url.searchParams.delete('start_date');
                        url.searchParams.delete('end_date');
                        url.searchParams.delete('month');
                        window.location.href = url.toString();
                    }
                }" class="relative block sm:inline-block w-full sm:w-auto text-left" :class="open ? 'z-50' : 'z-30'">
                    
                    <!-- Dropdown Button Trigger (White background, rounded corners, subtle border and shadow, clear dark text, blue/purple focus outline, downward chevron) -->
                    <button @click="open = !open" 
                            type="button" 
                            id="dateRangeDropdownButton"
                            aria-haspopup="true"
                            :aria-expanded="open"
                            class="flex items-center justify-between gap-2 sm:gap-3 px-3 sm:px-4 py-2.5 bg-white hover:bg-[#F4F6F8] text-slate-900 rounded-2xl border border-[#DDE4E9] shadow-md shadow-black/5 transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 cursor-pointer w-full sm:w-[320px] max-w-full group">
                        <div class="flex items-center gap-2 sm:gap-2.5 text-left min-w-0 flex-1">
                            <span class="p-1.5 rounded-xl bg-indigo-50 text-indigo-600 group-hover:bg-indigo-100 transition-colors shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                            </span>
                            <div class="overflow-hidden min-w-0 flex-1">
                                <span class="block text-xs font-black text-slate-900 tracking-tight truncate" x-text="options.find(o => o.key === selectedRange)?.label || '{{ $rangeLabel }}'"></span>
                                <span class="block text-[11px] text-slate-500 font-medium truncate" title="{{ $dateRangeFormatted }}">{{ $dateRangeFormatted }}</span>
                            </div>
                        </div>
                        <svg class="w-4 h-4 text-slate-400 group-hover:text-slate-600 transition-transform duration-200 shrink-0 ml-1.5" 
                             :class="open ? 'rotate-180' : ''" 
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <!-- Dropdown Menu / Popover with Smooth Interaction -->
                    <div x-show="open" 
                         x-cloak
                         @click.outside="open = false" 
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                         x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                         class="absolute left-0 sm:left-auto right-0 mt-2 w-full sm:w-[320px] max-w-full bg-white rounded-2xl shadow-2xl border border-[#DDE4E9] p-2 text-slate-800 z-50 overflow-hidden divide-y divide-[#DDE4E9]"
                         style="display: none;">
                        
                        <div class="px-3 py-2 flex items-center justify-between text-slate-400">
                            <span class="text-[10px] font-black uppercase tracking-wider text-slate-400">Date Range Filter</span>
                            <span class="text-[10px] text-indigo-600 font-bold" x-text="options.find(o => o.key === selectedRange)?.label"></span>
                        </div>

                        <!-- Presets list (Today, Yesterday, Last 7 Days, Last 30 Days, Last Month, Last Year, Custom Range) -->
                        <div class="py-1 space-y-0.5">
                            <template x-for="opt in options" :key="opt.key">
                                <button type="button" 
                                        @click="selectOption(opt.key)" 
                                        :class="selectedRange === opt.key 
                                            ? 'bg-indigo-50 text-indigo-700 font-black border-l-4 border-indigo-600 pl-2.5' 
                                            : 'text-slate-700 hover:bg-[#F4F6F8] hover:text-slate-900 font-medium'"
                                        class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs transition-colors text-left group cursor-pointer">
                                    <div>
                                        <span class="block text-xs" x-text="opt.label"></span>
                                        <span class="block text-[10px] text-slate-400 group-hover:text-slate-500" x-text="opt.subtitle"></span>
                                    </div>
                                    <span x-show="selectedRange === opt.key" class="text-indigo-600 font-bold shrink-0">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                    </span>
                                </button>
                            </template>
                        </div>

                        <!-- Custom Date Range Pickers (Start Date, End Date, Apply, Reset, Validation) -->
                        <div x-show="isCustom || selectedRange === 'custom'" class="pt-3 pb-1 px-2.5 space-y-3 bg-[#F4F6F8]/70 rounded-xl mt-1">
                            <div class="flex items-center justify-between">
                                <span class="text-[11px] font-black text-slate-800 uppercase tracking-wide">Custom Date Range</span>
                                <span class="text-[10px] text-slate-500 font-mono">Both dates inclusive</span>
                            </div>

                            <div class="grid grid-cols-2 gap-2 text-left">
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-600 mb-1">Start Date</label>
                                    <input type="date" 
                                           id="customStartDate"
                                           x-model="customStart" 
                                           @input="hasError = (customStart && customEnd && customStart > customEnd)"
                                           class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-xl text-xs font-mono font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-2xs">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-600 mb-1">End Date</label>
                                    <input type="date" 
                                           id="customEndDate"
                                           x-model="customEnd" 
                                           @input="hasError = (customStart && customEnd && customStart > customEnd)"
                                           class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-xl text-xs font-mono font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-2xs">
                                </div>
                            </div>

                            <!-- Real-time Validation Error Notice -->
                            <div x-show="hasError || (customStart && customEnd && customStart > customEnd)" class="p-2 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-[11px] font-bold flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                <span>Start date cannot be later than end date.</span>
                            </div>

                            <!-- Custom Range Action Buttons: Apply & Reset -->
                            <div class="flex items-center justify-end gap-2 pt-1 border-t border-[#DDE4E9]/80">
                                <button type="button" 
                                        id="customRangeResetBtn"
                                        @click="resetRange()" 
                                        class="px-3 py-1.5 rounded-xl bg-slate-200/80 hover:bg-slate-300 text-slate-700 font-bold text-xs transition-colors cursor-pointer">
                                    Reset
                                </button>
                                <button type="button" 
                                        id="customRangeApplyBtn"
                                        @click="applyCustom()" 
                                        :disabled="!customStart || !customEnd || customStart > customEnd"
                                        class="px-4 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:bg-slate-300 disabled:cursor-not-allowed text-white font-black text-xs shadow-md shadow-indigo-500/20 transition-all cursor-pointer">
                                    Apply
                                </button>
                            </div>
                        </div>

                    </div>
                </div>
        </div>
    </div>

    <!-- 2. ONE MAIN SUMMARY SHEET CONTAINER WITH CLIENT CONTROLS, SORTING, FILTERING & MODAL -->
    <div x-data="{
        viewMode: 'table',
        searchQuery: '{{ addslashes(request('search', '')) }}',
        shiftFilter: '{{ request('shift_id', 'all') }}',
        statusFilter: 'all',
        selectedEmployee: null,

        // Late Reasons Modal State & Methods
        lateReasonsModalOpen: false,
        lateReasonFilterEmployee: 'all',
        lateReasonFilterCategory: 'all',
        lateReasonFilterStartDate: '{{ $startDate->toDateString() }}',
        lateReasonFilterEndDate: '{{ $endDate->toDateString() }}',
        allLateRecords: {{ Js::from($all_late_records ?? []) }},

        openLateReasonsModal(empId = 'all') {
            this.lateReasonFilterEmployee = empId ? String(empId) : 'all';
            this.lateReasonsModalOpen = true;
        },

        closeLateReasonsModal() {
            this.lateReasonsModalOpen = false;
        },

        filteredLateRecords() {
            return this.allLateRecords.filter(rec => {
                if (this.lateReasonFilterEmployee !== 'all' && String(rec.employee_id) !== String(this.lateReasonFilterEmployee)) {
                    return false;
                }
                if (this.lateReasonFilterCategory !== 'all' && rec.late_reason !== this.lateReasonFilterCategory) {
                    return false;
                }
                if (this.lateReasonFilterStartDate && rec.date < this.lateReasonFilterStartDate) {
                    return false;
                }
                if (this.lateReasonFilterEndDate && rec.date > this.lateReasonFilterEndDate) {
                    return false;
                }
                return true;
            });
        },

        openDetails(data) {
            this.selectedEmployee = data;
        },

        closeDetails() {
            this.selectedEmployee = null;
        }
    }" class="space-y-4 w-full max-w-full min-w-0 overflow-hidden">

        <!-- 6. TOP SUMMARY CARDS (ORGANIZATION-LEVEL BASELINE METRICS) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 sm:gap-4 w-full max-w-full min-w-0">
            
            <!-- Card 1: Total Employees -->
            <div class="bg-white px-3.5 py-3 pt-4 sm:px-4 sm:py-3.5 sm:pt-5 rounded-2xl border border-[#DDE4E9] shadow-2xs hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300 relative overflow-hidden group flex flex-col justify-between min-h-[105px]">
                <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-slate-700 to-slate-900"></div>
                <div class="flex items-center justify-between gap-1 mb-1">
                    <span class="text-[10px] font-black uppercase tracking-wider text-slate-500 truncate" title="Total Employees">Total Employees</span>
                    <span class="text-xs sm:text-sm shrink-0">👥</span>
                </div>
                <div class="mt-auto">
                    <span class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight tabular-nums block truncate">{{ $totalWorkforce }}</span>
                    <span class="block text-[10px] sm:text-[11px] text-slate-400 font-semibold mt-0.5 truncate" title="Active Staff">Active Staff</span>
                </div>
            </div>

            <!-- Card 2: Working Days -->
            <div class="bg-white px-3.5 py-3 pt-4 sm:px-4 sm:py-3.5 sm:pt-5 rounded-2xl border border-sky-200/90 shadow-2xs hover:shadow-lg hover:shadow-sky-500/10 hover:-translate-y-0.5 transition-all duration-300 relative overflow-hidden group flex flex-col justify-between min-h-[105px]">
                <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-sky-500 to-cyan-400"></div>
                <div class="flex items-center justify-between gap-1 mb-1">
                    <span class="text-[10px] font-black uppercase tracking-wider text-sky-800 truncate" title="Working Days">Working Days</span>
                    <span class="text-xs sm:text-sm shrink-0">📅</span>
                </div>
                <div class="mt-auto">
                    <span class="text-2xl sm:text-3xl font-extrabold text-sky-700 tracking-tight tabular-nums block truncate">{{ $totalWorkingDaysInMonth ?? 22 }}</span>
                    <span class="block text-[10px] sm:text-[11px] text-sky-600/90 font-bold mt-0.5 truncate" title="{{ $totalCalendarDays ?? (($totalWorkingDaysInMonth ?? 0) + ($totalWeekendDaysInMonth ?? 0) + ($totalHolidayWeekdaysInMonth ?? 0)) }} Calendar Days = {{ $totalWorkingDaysInMonth ?? 0 }} Working + {{ $totalWeekendDaysInMonth ?? 0 }} Weekend + {{ $totalHolidayWeekdaysInMonth ?? 0 }} Holiday">{{ $totalCalendarDays ?? (($totalWorkingDaysInMonth ?? 0) + ($totalWeekendDaysInMonth ?? 0) + ($totalHolidayWeekdaysInMonth ?? 0)) }} Cal. Days &bull; {{ $totalWeekendDaysInMonth ?? 8 }} Wknd{{ ($totalHolidayWeekdaysInMonth ?? 0) > 0 ? ' · ' . $totalHolidayWeekdaysInMonth . ' Hol.' : '' }}</span>
                </div>
            </div>

            <!-- Card 3: Expected Hours -->
            <div class="bg-white px-3.5 py-3 pt-4 sm:px-4 sm:py-3.5 sm:pt-5 rounded-2xl border border-indigo-200/90 shadow-2xs hover:shadow-lg hover:shadow-indigo-500/10 hover:-translate-y-0.5 transition-all duration-300 relative overflow-hidden group flex flex-col justify-between min-h-[105px]">
                <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-indigo-500 to-blue-600"></div>
                <div class="flex items-center justify-between gap-1 mb-1">
                    <span class="text-[10px] font-black uppercase tracking-wider text-indigo-800 truncate" title="Expected Hours">Expected Hours</span>
                    <span class="text-xs sm:text-sm shrink-0">⏱️</span>
                </div>
                <div class="mt-auto">
                    @php
                        $perEmployeeExpectedHours = $totalWorkforce > 0
                            ? ($totalWorkforceExpectedHours / $totalWorkforce)
                            : ($targetWorkingDays * 8);
                    @endphp
                    <span class="text-2xl sm:text-3xl font-extrabold text-indigo-700 tracking-tight tabular-nums block truncate">{{ format_hours_hm($perEmployeeExpectedHours) }}</span>
                    <span class="block text-[10px] sm:text-[11px] text-indigo-600/90 font-bold mt-0.5 truncate" title="Per Employee Work Target">Per Employee Target</span>
                </div>
            </div>

            <!-- Card 4: Off-Day Work (Clickable Filter) -->
            <div role="button" tabindex="0"
                 @click="statusFilter = (statusFilter === 'off_day_work' ? 'all' : 'off_day_work')"
                 @keydown.enter.prevent="statusFilter = (statusFilter === 'off_day_work' ? 'all' : 'off_day_work')"
                 @keydown.space.prevent="statusFilter = (statusFilter === 'off_day_work' ? 'all' : 'off_day_work')"
                 :class="statusFilter === 'off_day_work' ? 'ring-2 ring-amber-500 bg-amber-50/60 shadow-md' : 'bg-white hover:shadow-lg hover:shadow-amber-500/10'"
                 class="px-3.5 py-3 pt-4 sm:px-4 sm:py-3.5 sm:pt-5 rounded-2xl border border-amber-200/90 shadow-2xs hover:-translate-y-0.5 transition-all duration-300 relative overflow-hidden group flex flex-col justify-between min-h-[105px] cursor-pointer"
                 title="Click to filter employees who worked on Off Days">
                <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-amber-500 via-orange-500 to-amber-600"></div>
                <div class="flex items-center justify-between gap-1 mb-1">
                    <span class="text-[10px] font-black uppercase tracking-wider text-amber-800 truncate" title="Off-Days">Off-Days</span>
                    <span class="text-xs sm:text-sm shrink-0">🗓️</span>
                </div>
                <div class="mt-auto">
                    @php
                        $cardNonHolidayWeekends = $nonHolidayWeekends ?? (($totalWeekendDaysInMonth ?? 0) - ($weekendHolidays ?? 0));
                    @endphp
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl sm:text-3xl font-extrabold text-amber-700 tracking-tight tabular-nums block truncate" title="Non-holiday weekend off-days in period">
                            {{ $cardNonHolidayWeekends }}
                        </span>
                        <span class="text-[11px] font-bold text-amber-600/90 truncate">
                            Weekends
                        </span>
                    </div>
                    <div class="text-[10px] sm:text-[11px] text-amber-800 font-bold mt-0.5 truncate" title="Total weekend days including weekend holidays">
                        {{ $totalWeekendDaysInMonth ?? 0 }} Total Sat/Sun
                    </div>
                </div>
            </div>

            <!-- Card 5: Holidays -->
            <div class="bg-white px-3.5 py-3 pt-4 sm:px-4 sm:py-3.5 sm:pt-5 rounded-2xl border border-purple-200/90 shadow-2xs hover:shadow-lg hover:shadow-purple-500/10 hover:-translate-y-0.5 transition-all duration-300 relative overflow-hidden group flex flex-col justify-between min-h-[105px]">
                <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-purple-500 to-indigo-500"></div>
                <div class="flex items-center justify-between gap-1 mb-1">
                    <span class="text-[10px] font-black uppercase tracking-wider text-purple-800 truncate" title="Holidays">Holidays</span>
                    <span class="text-xs sm:text-sm shrink-0">🎉</span>
                </div>
                <div class="mt-auto">
                    <span class="text-2xl sm:text-3xl font-extrabold text-purple-700 tracking-tight tabular-nums block truncate" title="Active public/company holidays in period">{{ $totalHolidaysInMonth ?? 0 }}</span>
                    <span class="block text-[10px] sm:text-[11px] text-purple-600/90 font-bold mt-0.5 truncate" title="Weekday vs Weekend Holidays">{{ $totalHolidayWeekdaysInMonth ?? 0 }} Weekday &bull; {{ $weekendHolidays ?? 0 }} Weekend</span>
                </div>
            </div>

        </div>

        <!-- 7. SEARCH & FILTERS TOOLBAR -->
        <div class="no-print p-3 sm:p-4 md:p-5 rounded-2xl sm:rounded-2xl bg-white border border-[#DDE4E9] shadow-2xs flex flex-col xl:flex-row xl:items-center justify-between gap-3 sm:gap-4 w-full max-w-full min-w-0 overflow-hidden">
            
            <!-- Left: View Mode Toggle & Status Filters -->
            <div class="flex flex-col md:flex-row md:items-center gap-2.5 sm:gap-3 min-w-0 flex-1">
                
                <!-- View Mode Toggle (Full-width segmented control on mobile, compact on tablet/desktop) -->
                <div class="flex items-center bg-slate-100 p-1 rounded-xl w-full sm:w-auto shrink-0 shadow-inner">
                    <button @click="viewMode = 'table'" 
                            :class="viewMode === 'table' ? 'bg-white text-slate-900 shadow-2xs font-black' : 'text-slate-500 hover:text-slate-800 font-semibold'"
                            type="button" 
                            class="flex-1 sm:flex-initial justify-center flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs transition-all cursor-pointer">
                        <span>📋</span>
                        <span class="whitespace-nowrap">Roster Table</span>
                    </button>
                    <button @click="viewMode = 'grid'" 
                            :class="viewMode === 'grid' ? 'bg-white text-slate-900 shadow-2xs font-black' : 'text-slate-500 hover:text-slate-800 font-semibold'"
                            type="button" 
                            class="flex-1 sm:flex-initial justify-center flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs transition-all cursor-pointer">
                        <span>🗂️</span>
                        <span class="whitespace-nowrap">Card Grid</span>
                    </button>
                </div>

                <div class="h-6 w-px bg-slate-200 hidden md:block shrink-0"></div>

                <!-- Status Filter Tabs: Smooth Horizontal Scrollable Pill Row -->
                <div class="w-full min-w-0 overflow-hidden">
                    <div class="flex items-center gap-1.5 overflow-x-auto pb-1 pt-0.5 max-w-full text-xs"
                         style="scrollbar-width: none; -ms-overflow-style: none;">
                        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider shrink-0 mr-1 select-none">Status:</span>
                        
                        <button @click="statusFilter = 'all'" 
                                :class="statusFilter === 'all' ? 'bg-[#C71D21] text-white shadow-md shadow-[#C71D21]/20 font-black' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 font-semibold'"
                                type="button"
                                class="shrink-0 whitespace-nowrap px-3 py-1.5 rounded-xl transition-all cursor-pointer">
                            All ({{ $summary->count() }})
                        </button>

                        <button @click="statusFilter = 'present'" 
                                :class="statusFilter === 'present' ? 'bg-emerald-600 text-white shadow-2xs font-black' : 'bg-emerald-50 text-emerald-800 hover:bg-emerald-100 font-semibold'"
                                type="button"
                                class="shrink-0 whitespace-nowrap px-3 py-1.5 rounded-xl transition-all cursor-pointer">
                            🟢 Present
                        </button>

                        <button @click="statusFilter = 'late'" 
                                :class="statusFilter === 'late' ? 'bg-amber-600 text-white shadow-2xs font-black' : 'bg-amber-50 text-amber-800 hover:bg-amber-100 font-semibold'"
                                type="button"
                                class="shrink-0 whitespace-nowrap px-3 py-1.5 rounded-xl transition-all cursor-pointer">
                            🟠 Late
                        </button>

                        <button @click="statusFilter = 'absent'" 
                                :class="statusFilter === 'absent' ? 'bg-rose-600 text-white shadow-2xs font-black' : 'bg-rose-50 text-rose-800 hover:bg-rose-100 font-semibold'"
                                type="button"
                                class="shrink-0 whitespace-nowrap px-3 py-1.5 rounded-xl transition-all cursor-pointer">
                            🔴 Absent
                        </button>

                        <button @click="statusFilter = 'leave'" 
                                :class="statusFilter === 'leave' ? 'bg-blue-600 text-white shadow-2xs font-black' : 'bg-blue-50 text-blue-800 hover:bg-blue-100 font-semibold'"
                                type="button"
                                class="shrink-0 whitespace-nowrap px-3 py-1.5 rounded-xl transition-all cursor-pointer">
                            🔵 Leave
                        </button>

                        <button @click="statusFilter = 'off_day_work'" 
                                :class="statusFilter === 'off_day_work' ? 'bg-amber-600 text-white shadow-2xs font-black' : 'bg-amber-50 text-amber-800 hover:bg-amber-100 font-semibold'"
                                type="button"
                                class="shrink-0 whitespace-nowrap px-3 py-1.5 rounded-xl transition-all cursor-pointer"
                                title="Filter employees who worked on Off Days">
                            🗓️ Worked Off Days ({{ $employeesWithOffDayWork ?? 0 }})
                        </button>

                        <button @click="statusFilter = 'no_off_day_work'" 
                                :class="statusFilter === 'no_off_day_work' ? 'bg-slate-700 text-white shadow-2xs font-black' : 'bg-slate-100 text-slate-700 hover:bg-slate-200 font-semibold'"
                                type="button"
                                class="shrink-0 whitespace-nowrap px-3 py-1.5 rounded-xl transition-all cursor-pointer"
                                title="Filter employees who did not work on Off Days">
                            Did Not Work Off Days
                        </button>

                        <!-- Open Full Late Reasons Modal Action -->
                        <button @click="openLateReasonsModal('all')" 
                                type="button"
                                class="shrink-0 whitespace-nowrap px-3 py-1.5 rounded-xl bg-amber-100 hover:bg-amber-200 text-amber-950 border border-amber-300 font-extrabold transition-all flex items-center gap-1.5 shadow-2xs cursor-pointer"
                                title="Open Late Arrival Reasons Panel">
                            <span>📋</span>
                            <span>Late Reasons</span>
                            <span class="px-1.5 py-0.2 rounded-full bg-amber-600 text-white text-[10px] font-bold">{{ count($all_late_records ?? []) }}</span>
                        </button>
                    </div>
                </div>

            </div>

            <!-- Right: Search Employee & Shift Filter -->
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 sm:gap-2.5 w-full xl:w-auto shrink-0">
                
                <!-- Live Search Box -->
                <div class="relative w-full sm:w-64">
                    <input type="text" 
                           x-model="searchQuery"
                           placeholder="Search Employee (Name, ID)..." 
                           class="w-full px-3.5 py-2 pl-9 pr-8 bg-[#F4F6F8] hover:bg-white focus:bg-white border border-slate-300 rounded-xl text-xs font-bold focus:ring-2 focus:ring-[#C71D21] shadow-2xs transition-all">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <button x-show="searchQuery" @click="searchQuery = ''" type="button" class="absolute right-2.5 top-2.5 text-slate-400 hover:text-slate-600 text-xs">✕</button>
                </div>

                <!-- Shift Filter & Reset Button Group -->
                <div class="flex items-center gap-2 w-full sm:w-auto">
                    <!-- Shift Filter -->
                    <select x-model="shiftFilter" class="flex-1 sm:flex-initial w-full sm:w-auto px-3 py-2 bg-[#F4F6F8] hover:bg-white border border-slate-300 rounded-xl text-xs font-bold text-slate-700 shadow-2xs focus:ring-2 focus:ring-[#C71D21]">
                        <option value="all">All Shifts</option>
                        <option value="day">🌞 Day Shift</option>
                        <option value="night">🌙 Night Shift</option>
                        <option value="custom">⚙️ Custom Shift</option>
                        @foreach($shifts as $s)
                            <option value="{{ $s->id }}">{{ $s->type === 'night' ? '🌙' : '🌞' }} {{ $s->name }}</option>
                        @endforeach
                    </select>

                    <!-- Clear / Reset Filter Button -->
                    <button x-show="searchQuery || shiftFilter !== 'all' || statusFilter !== 'all'" 
                            @click="searchQuery = ''; shiftFilter = 'all'; statusFilter = 'all'" 
                            type="button"
                            class="shrink-0 px-3 py-2 text-xs font-bold text-slate-600 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 rounded-xl shadow-2xs transition-colors whitespace-nowrap">
                        ✕ Reset
                    </button>
                </div>
            </div>

        </div>

        <!-- 2. ONE MAIN SUMMARY SHEET: TABLE VIEW (MAIN FOCUS OF PAGE) -->
        <div x-show="viewMode === 'table'" class="bg-white rounded-2xl sm:rounded-2xl border border-[#DDE4E9] shadow-sm overflow-hidden w-full max-w-full min-w-0">
            
            <!-- Table Usability Notification & Freeze Panes Bar -->
            <div class="px-6 py-3.5 bg-[#F4F6F8] border-b border-[#DDE4E9] flex flex-wrap items-center justify-between text-xs text-slate-500 font-semibold gap-2">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span>All Employees displayed together in <strong>One Single Sheet</strong> ({{ $summary->count() }} active staff)</span>
                </div>
                <div class="flex items-center gap-3 text-[11px] text-slate-400 font-medium">
                    <span>💡 Sticky Header &amp; Employee column enabled &bull; Horizontal scroll on desktop</span>
                </div>
            </div>

            <!-- Spreadsheet Scroll Container with Sticky Header & First Column -->
            <div class="w-full max-w-full overflow-x-auto max-h-[750px] relative isolate" style="scrollbar-width: thin;">
                <table class="w-full text-left text-sm font-medium text-[#16232B] border-collapse">
                    
                    <!-- TWO-ROW STICKY TABLE HEADER -->
                    <thead class="text-slate-600 text-[11px] font-bold uppercase tracking-wider">
                        <!-- Row 1: Column Groups -->
                        <tr>
                            <th rowspan="2" class="sticky top-0 left-0 z-30 bg-slate-100 px-5 py-3 text-left align-middle border-b-2 border-slate-300 shadow-[2px_0_5px_-2px_rgba(0,0,0,0.08)] min-w-[220px]">
                                <span>Employee</span>
                            </th>
                            <th rowspan="2" class="sticky top-0 z-20 bg-slate-100 px-4 py-3 text-left align-middle border-b-2 border-slate-300 min-w-[140px]">
                                <span>Shift</span>
                            </th>
                            <th colspan="2" class="sticky top-0 z-20 h-[34px] px-3 py-2 text-center align-middle bg-slate-100 text-slate-700 border-t-2 border-t-slate-400 border-l border-b border-slate-200">
                                Schedule
                            </th>
                            <th colspan="2" class="sticky top-0 z-20 h-[34px] px-3 py-2 text-center align-middle bg-slate-100 text-slate-700 border-t-2 border-t-emerald-500 border-l border-b border-slate-200">
                                Regular Office
                            </th>
                            <th colspan="3" class="sticky top-0 z-20 h-[34px] px-3 py-2 text-center align-middle bg-slate-100 text-slate-700 border-t-2 border-t-purple-500 border-l border-b border-slate-200">
                                Overtime &amp; Night
                            </th>
                            <th colspan="4" class="sticky top-0 z-20 h-[34px] px-3 py-2 text-center align-middle bg-slate-100 text-slate-700 border-t-2 border-t-teal-500 border-l border-b border-slate-200">
                                Remote &amp; Off-Day Work
                            </th>
                            <th colspan="3" class="sticky top-0 z-20 h-[34px] px-3 py-2 text-center align-middle bg-slate-100 text-slate-700 border-t-2 border-t-indigo-500 border-l border-b border-slate-200">
                                Calendar
                            </th>
                            <th colspan="3" class="sticky top-0 z-20 h-[34px] px-3 py-2 text-center align-middle bg-slate-100 text-slate-700 border-t-2 border-t-amber-500 border-l border-b border-slate-200">
                                Attendance
                            </th>
                            <th rowspan="2" class="no-print sticky top-0 z-20 bg-slate-100 px-4 py-3 text-center align-middle border-l border-slate-200 border-b-2 border-b-slate-300 min-w-[110px]">
                                <span>Action</span>
                            </th>
                        </tr>

                        <!-- Row 2: Individual Column Headers -->
                        <tr>
                            <!-- 3. Working Days -->
                            <th class="sticky top-[34px] z-20 bg-slate-50 px-3.5 py-3 text-center align-middle border-l border-slate-200 border-b-2 border-b-slate-300 min-w-[105px]" title="Eligible Working Days in Period">
                                <span>Working Days</span>
                            </th>

                            <!-- 4. Expected Hours -->
                            <th class="sticky top-[34px] z-20 bg-slate-50 px-3.5 py-3 text-center align-middle border-b-2 border-b-slate-300 min-w-[110px]" title="Expected Working Hours for Period">
                                <span>Expected Hours</span>
                            </th>

                            <!-- 5. Regular Office Days -->
                            <th class="sticky top-[34px] z-20 bg-slate-50 px-3.5 py-3 text-center align-middle border-l border-slate-200 border-b-2 border-b-slate-300 min-w-[125px]" title="Regular Office Work Days">
                                <span>Regular Office Days</span>
                            </th>

                            <!-- 6. Regular Office Hours (9:00 AM - 5:00 PM) -->
                            <th class="sticky top-[34px] z-20 bg-slate-50 px-3.5 py-3 text-center align-middle border-b-2 border-b-slate-300 min-w-[130px]" title="9:00 AM - 5:00 PM Office Hours">
                                <span>Regular Office Hours</span>
                            </th>

                            <!-- 7. OT Days (5:00 PM - 7:00 PM Office) -->
                            <th class="sticky top-[34px] z-20 bg-slate-50 px-3 py-3 text-center align-middle border-l border-slate-200 border-b-2 border-b-slate-300 min-w-[95px]" title="Overtime Days (5:00 PM - 7:00 PM)">
                                <span>OT Days</span>
                            </th>

                            <!-- 8. OT Hours (5:00 PM - 7:00 PM Office) -->
                            <th class="sticky top-[34px] z-20 bg-slate-50 px-3.5 py-3 text-center align-middle border-b-2 border-b-slate-300 min-w-[100px]" title="Overtime Hours (5:00 PM - 7:00 PM)">
                                <span>OT Hours</span>
                            </th>

                            <!-- 9. Night Work Days (7:00 PM Onwards Office - Days Only) -->
                            <th class="sticky top-[34px] z-20 bg-slate-50 px-3.5 py-3 text-center align-middle border-b-2 border-b-slate-300 min-w-[125px]" title="Office Work After 7:00 PM (Days Only)">
                                <span>Night Work Days</span>
                            </th>

                            <!-- 10. Work From Home -->
                            <th class="sticky top-[34px] z-20 bg-slate-50 px-3 py-3 text-center align-middle border-l border-slate-200 border-b-2 border-b-slate-300 min-w-[120px]" title="Approved Work From Home (WFH) Days">
                                <span>Work From Home</span>
                            </th>

                            <!-- 11. After-Hours Remote -->
                            <th class="sticky top-[34px] z-20 bg-slate-50 px-3 py-3 text-center align-middle border-b-2 border-b-slate-300 min-w-[130px]" title="After-Hours Remote (AHR) Hours &amp; Days">
                                <span>After-Hours Remote</span>
                            </th>

                            <!-- 12. Weekend Remote -->
                            <th class="sticky top-[34px] z-20 bg-slate-50 px-3 py-3 text-center align-middle border-b-2 border-b-slate-300 min-w-[125px]" title="Weekend Remote (WR) Hours &amp; Days">
                                <span>Weekend Remote</span>
                            </th>

                            <!-- 13. Weekend Office -->
                            <th class="sticky top-[34px] z-20 bg-slate-50 px-3 py-3 text-center align-middle border-b-2 border-b-slate-300 min-w-[125px]" title="Weekend Office (WO) Hours &amp; Days">
                                <span>Weekend Office</span>
                            </th>

                            <!-- 14. Scheduled Off Days (Sat/Sun Only) -->
                            <th class="sticky top-[34px] z-20 bg-slate-50 px-3 py-3 text-center align-middle border-l border-slate-200 border-b-2 border-b-slate-300 min-w-[110px]" title="Regular Weekly Off-Days (Saturday &amp; Sunday)">
                                <span>Scheduled Off Days</span>
                            </th>

                            <!-- 15. Holidays (Official Public/Company Holidays) -->
                            <th class="sticky top-[34px] z-20 bg-slate-50 px-3 py-3 text-center align-middle border-b-2 border-b-slate-300 min-w-[95px]" title="Official Public, Mercantile, or Company Holidays in Month">
                                <span>Holidays</span>
                            </th>

                            <!-- 16. Holiday Worked -->
                            <th class="sticky top-[34px] z-20 bg-slate-50 px-3 py-3 text-center align-middle border-b-2 border-b-slate-300 min-w-[115px]" title="Number of Official Holidays Worked by Employee">
                                <span>Holiday Worked</span>
                            </th>

                            <!-- 17. Leave Days -->
                            <th class="sticky top-[34px] z-20 bg-slate-50 px-3 py-3 text-center align-middle border-l border-slate-200 border-b-2 border-b-slate-300 min-w-[85px]" title="Approved Leave Days">
                                <span>Leave Days</span>
                            </th>

                            <!-- 18. Late Days -->
                            <th class="sticky top-[34px] z-20 bg-slate-50 px-3 py-3 text-center align-middle border-b-2 border-b-slate-300 min-w-[85px]" title="Late Days">
                                <span>Late Days</span>
                            </th>

                            <!-- 19. Attendance % -->
                            <th class="sticky top-[34px] z-20 bg-slate-50 px-3.5 py-3 text-center align-middle border-b-2 border-b-slate-300 min-w-[115px]" title="Attendance Percentage (Actual Regular Office Hours / Expected Hours)">
                                <span>Attendance %</span>
                            </th>
                        </tr>
                    </thead>

                    <!-- TABLE BODY (ALL EMPLOYEES DISPLAYED TOGETHER IN ONE MAIN SHEET) -->
                    <tbody class="divide-y divide-[#DDE4E9]">
                        @forelse($summary as $row)
                            @php
                                $emp = $row['employee'];
                                $attendancePct = $row['working_days'] > 0 ? round(($row['days_worked'] / $row['working_days']) * 100, 1) : 0;
                                $rowJson = [
                                    'id' => $emp->id,
                                    'name' => $emp->full_name,
                                    'emp_id' => $emp->employee_id,
                                    'avatar' => $emp->avatar_url,
                                    'position' => $emp->job_position,
                                    'shift_name' => $row['shift_name'],
                                    'shift_type' => $row['shift_type'],
                                    'shift_time' => $row['shift_time'],
                                    'working_days' => $row['working_days'],
                                    'expected_hours' => $row['expected_hours'],
                                    'regular_office_days' => $row['regular_office_days'] ?? $row['days_worked'],
                                    'days_worked' => $row['days_worked'],
                                    'regular_office_hours' => $row['regular_office_hours'] ?? $row['total_hours'],
                                    'total_hours' => $row['regular_office_hours'] ?? $row['total_hours'],
                                    'days_late' => $row['days_late'],
                                    'total_late_minutes' => $row['total_late_minutes'],
                                    'days_absent' => $row['days_absent'],
                                    'days_leave' => $row['days_leave'],
                                    'scheduled_off_days' => $row['scheduled_off_days'] ?? $totalWeekendDaysInMonth ?? 8,
                                    'off_days_worked' => $row['off_days_worked'] ?? 0,
                                    'off_day_hours' => $row['off_day_hours'] ?? 0.0,
                                    'off_day_work_percentage' => $row['off_day_work_percentage'] ?? 0.0,
                                    'off_dates_worked' => $row['off_dates_worked'] ?? [],
                                    'remote_work_hours' => $row['remote_work_hours'],
                                    'remote_work_days' => $row['remote_days'] ?? $row['remote_work_days'],
                                    'overtime_hours' => $row['ot_hours'] ?? $row['total_overtime'],
                                    'ot_days' => $row['ot_days'] ?? 0,
                                    'night_hours' => 0,
                                    'night_days' => $row['night_days'] ?? 0,
                                    'attendance_percentage' => $row['attendance_percentage'] ?? $row['hours_pct'] ?? 0,
                                    'combined_total_hours' => $row['combined_total_hours'],
                                    'daily_records' => $row['daily_records'],
                                ];
                            @endphp
                            <tr x-show="(statusFilter === 'all' 
                                        || (statusFilter === 'present' && {{ ($row['regular_office_days'] ?? $row['days_worked']) > 0 ? 'true' : 'false' }})
                                        || (statusFilter === 'late' && {{ $row['days_late'] > 0 ? 'true' : 'false' }})
                                        || (statusFilter === 'absent' && {{ $row['days_absent'] > 0 ? 'true' : 'false' }})
                                        || (statusFilter === 'leave' && {{ $row['days_leave'] > 0 ? 'true' : 'false' }})
                                        || (statusFilter === 'off_day_work' && {{ ($row['off_days_worked'] ?? 0) > 0 ? 'true' : 'false' }})
                                        || (statusFilter === 'no_off_day_work' && {{ ($row['off_days_worked'] ?? 0) === 0 ? 'true' : 'false' }}))
                                        && (shiftFilter === 'all' || shiftFilter === '{{ $row['shift_type'] }}' || shiftFilter === '{{ $emp->assigned_shift_id }}')
                                        && (searchQuery === '' || {{ json_encode(strtolower($emp->full_name . ' ' . $emp->employee_id)) }}.includes(searchQuery.toLowerCase()))"
                                class="hover:bg-slate-50 transition-colors group">
                                
                                <!-- Column 1: Employee (Sticky Left Column) -->
                                <td class="sticky left-0 z-10 bg-white group-hover:bg-slate-50 px-5 py-3.5 align-middle shadow-[2px_0_5px_-2px_rgba(0,0,0,0.06)]">
                                    <div class="flex items-center gap-3">
                                        <img src="{{ $emp->avatar_url }}" alt="{{ $emp->full_name }}" class="w-9 h-9 rounded-2xl object-cover ring-2 ring-slate-100 group-hover:ring-[#C71D21]/40 transition-all shadow-2xs shrink-0">
                                        <div class="min-w-0">
                                            <a href="{{ route('admin.employees.show', $emp) }}" class="font-black text-slate-900 hover:text-[#C71D21] block text-xs tracking-tight truncate">
                                                {{ $emp->full_name }}
                                            </a>
                                            <div class="flex items-center gap-1.5 mt-0.5">
                                                <span class="text-[10px] text-slate-400 font-mono font-bold">{{ $emp->employee_id }}</span>
                                                <span class="text-slate-300">&bull;</span>
                                                <span class="text-[10px] text-slate-500 font-medium truncate">{{ $emp->job_position }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Column 2: Shift -->
                                <td class="px-4 py-3.5 align-middle">
                                    <div class="space-y-0.5">
                                        <span class="inline-flex items-center gap-1.5 font-bold text-slate-800 text-xs">
                                            <span>{{ $row['shift_type'] === 'night' ? '🌙' : '🌞' }}</span>
                                            <span>{{ $row['shift_name'] }}</span>
                                        </span>
                                        <span class="text-[10px] text-slate-400 block font-mono">{{ $row['shift_time'] }}</span>
                                    </div>
                                </td>

                                <!-- Column 3: Working Days -->
                                <td class="px-3.5 py-3.5 text-center tabular-nums align-middle border-l border-slate-200">
                                    <span class="text-xs font-bold text-slate-800">{{ $row['working_days'] }}</span>
                                    <span class="text-[9px] text-slate-400 block font-normal">Days</span>
                                </td>

                                <!-- Column 4: Expected Hours -->
                                <td class="px-3.5 py-3.5 text-center tabular-nums align-middle">
                                    <span class="text-xs font-bold text-slate-800">{{ format_hours_hm($row['expected_hours']) }}</span>
                                </td>

                                <!-- Column 5: Regular Office Days -->
                                <td class="px-3.5 py-3.5 text-center tabular-nums align-middle border-l border-slate-200">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-emerald-100 text-emerald-950 font-bold text-xs border border-emerald-300/70">
                                        {{ $row['regular_office_days'] ?? $row['days_worked'] }}d
                                    </span>
                                </td>

                                <!-- Column 6: Regular Office Hours -->
                                <td class="px-3.5 py-3.5 text-center tabular-nums align-middle">
                                    <span class="text-xs font-bold text-slate-900 block">{{ format_hours_hm($row['regular_office_hours'] ?? $row['total_hours']) }}</span>
                                    <span class="text-[9px] text-slate-400 block font-normal">9AM - 5PM</span>
                                </td>

                                <!-- Column 7: OT Days -->
                                <td class="px-3 py-3.5 text-center tabular-nums align-middle border-l border-slate-200">
                                    @if(($row['ot_days'] ?? 0) > 0)
                                        <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-purple-100 text-purple-900 border border-purple-200 inline-block">
                                            {{ $row['ot_days'] }}d
                                        </span>
                                    @else
                                        <span class="text-slate-300">&mdash;</span>
                                    @endif
                                </td>

                                <!-- Column 8: OT Hours -->
                                <td class="px-3.5 py-3.5 text-center tabular-nums align-middle">
                                    @if(($row['ot_hours'] ?? $row['total_overtime']) > 0)
                                        <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-purple-100 text-purple-900 border border-purple-200 inline-block">
                                            +{{ format_hours_hm($row['ot_hours'] ?? $row['total_overtime']) }}
                                        </span>
                                    @else
                                        <span class="text-slate-300">&mdash;</span>
                                    @endif
                                </td>

                                <!-- Column 9: Night Work Days (Days Only, Never Hours) -->
                                <td class="px-3.5 py-3.5 text-center tabular-nums align-middle whitespace-nowrap">
                                    @if(($row['night_days'] ?? 0) > 0)
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-indigo-100 text-indigo-900 border border-indigo-200 inline-flex items-center justify-center whitespace-nowrap shadow-2xs">
                                            🌙 {{ $row['night_days'] }} {{ $row['night_days'] == 1 ? 'Day' : 'Days' }}
                                        </span>
                                    @else
                                        <span class="text-slate-300">&mdash;</span>
                                    @endif
                                </td>

                                <!-- Column 10: WFH (Days) -->
                                <td class="px-3 py-3.5 text-center tabular-nums align-middle border-l border-slate-200">
                                    @php $wfhDays = $row['full_day_wfh_days'] ?? $row['remote_days'] ?? $row['remote_work_days'] ?? 0; @endphp
                                    @if($wfhDays > 0 || ($row['half_day_wfh_days'] ?? 0) > 0 || ($row['hybrid_days'] ?? 0) > 0)
                                        @if($wfhDays > 0)
                                            <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-blue-100 text-blue-900 border border-blue-200 inline-block">
                                                {{ $wfhDays }}d
                                            </span>
                                        @endif
                                        @if(($row['half_day_wfh_days'] ?? 0) > 0 || ($row['hybrid_days'] ?? 0) > 0)
                                            <div class="text-[9px] text-slate-500 mt-1 space-x-1">
                                                @if(($row['half_day_wfh_days'] ?? 0) > 0)<span class="text-sky-700 font-bold">Half:{{ $row['half_day_wfh_days'] }}d</span>@endif
                                                @if(($row['hybrid_days'] ?? 0) > 0)<span class="text-purple-700 font-bold">HYB:{{ $row['hybrid_days'] }}d</span>@endif
                                            </div>
                                        @endif
                                    @else
                                        <span class="text-slate-300">&mdash;</span>
                                    @endif
                                </td>

                                <!-- Column 11: AHR (Hours & Days) -->
                                <td class="px-3 py-3.5 text-center tabular-nums align-middle">
                                    @if(($row['ahr_hours'] ?? 0) > 0 || ($row['ahr_days'] ?? 0) > 0)
                                        <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-teal-100 text-teal-900 border border-teal-200 inline-block">
                                            +{{ format_hours_hm($row['ahr_hours'] ?? 0) }}
                                        </span>
                                        <span class="block text-[10px] font-bold text-teal-700 mt-0.5">{{ $row['ahr_days'] ?? 0 }}d</span>
                                    @else
                                        <span class="text-slate-300">&mdash;</span>
                                    @endif
                                </td>

                                <!-- Column 12: WR (Hours & Days) -->
                                <td class="px-3 py-3.5 text-center tabular-nums align-middle">
                                    @if(($row['wr_hours'] ?? 0) > 0 || ($row['wr_days'] ?? 0) > 0)
                                        <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-amber-100 text-amber-900 border border-amber-200 inline-block">
                                            +{{ format_hours_hm($row['wr_hours'] ?? 0) }}
                                        </span>
                                        <span class="block text-[10px] font-bold text-amber-700 mt-0.5">{{ $row['wr_days'] ?? 0 }}d</span>
                                    @else
                                        <span class="text-slate-300">&mdash;</span>
                                    @endif
                                </td>

                                <!-- Column 13: WO (Hours & Days) -->
                                <td class="px-3 py-3.5 text-center tabular-nums align-middle">
                                    @if(($row['wo_hours'] ?? 0) > 0 || ($row['wo_days'] ?? 0) > 0)
                                        <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-orange-100 text-orange-900 border border-orange-200 inline-block">
                                            +{{ format_hours_hm($row['wo_hours'] ?? 0) }}
                                        </span>
                                        <span class="block text-[10px] font-bold text-orange-800 mt-0.5">{{ $row['wo_days'] ?? 0 }}d</span>
                                    @else
                                        <span class="text-slate-300">&mdash;</span>
                                    @endif
                                </td>

                                <!-- Column 14: Scheduled Off Days (Sat/Sun Only) -->
                                <td class="px-3 py-3.5 text-center tabular-nums align-middle border-l border-slate-200">
                                    <span class="text-xs font-bold text-slate-700">{{ $totalWeekendDaysInMonth ?? $row['weekend_days'] ?? 8 }}</span>
                                    <span class="text-[9px] text-slate-400 block font-normal">Sat / Sun</span>
                                </td>

                                <!-- Column 15: Holidays -->
                                <td class="px-3 py-3.5 text-center tabular-nums align-middle">
                                    @php $holidayQty = (int) ($row['total_holidays'] ?? $totalHolidays ?? 0); @endphp
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-bold {{ $holidayQty > 0 ? 'bg-indigo-100 text-indigo-900 border border-indigo-200' : 'text-slate-400' }} inline-block">
                                        {{ $holidayQty }}
                                    </span>
                                    <span class="text-[9px] text-slate-400 block font-normal mt-0.5">{{ $holidayQty === 1 ? 'Holiday' : 'Holidays' }}</span>
                                </td>

                                <!-- Column 16: Holiday Worked -->
                                <td class="px-3 py-3.5 text-center tabular-nums align-middle">
                                    @php $hwDays = (int) ($row['holiday_days_worked'] ?? 0); @endphp
                                    @if($hwDays > 0)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-extrabold bg-teal-100 text-teal-900 border border-teal-300 shadow-2xs">
                                            <span class="text-amber-500">&#9733;</span> {{ $hwDays }}d
                                        </span>
                                    @else
                                        <span class="text-slate-300">0d</span>
                                    @endif
                                </td>

                                <!-- Column 17: Leave Days -->
                                <td class="px-3 py-3.5 text-center tabular-nums align-middle border-l border-slate-200">
                                    @if($row['days_leave'] > 0)
                                        <span class="px-2 py-0.5 rounded-lg bg-blue-50 text-blue-900 font-bold border border-blue-200 text-xs">
                                            {{ $row['days_leave'] }}
                                        </span>
                                    @else
                                        <span class="text-slate-300">0</span>
                                    @endif
                                </td>

                                <!-- Column 17: Late Days -->
                                <td class="px-3 py-3.5 text-center tabular-nums align-middle">
                                    @if($row['days_late'] > 0)
                                        <span class="px-2 py-0.5 rounded-lg bg-amber-50 text-amber-900 font-bold border border-amber-200 text-xs">
                                            {{ $row['days_late'] }}
                                        </span>
                                        @if($row['total_late_minutes'] > 0)
                                            <span class="block text-[9px] text-amber-600 font-bold mt-0.5">+{{ format_minutes_hm($row['total_late_minutes']) }}</span>
                                        @endif
                                        <button @click="openLateReasonsModal('{{ $emp->id }}')" 
                                                type="button" 
                                                class="no-print mt-1.5 inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-amber-100 hover:bg-amber-200 text-amber-900 border border-amber-300 transition-all shadow-2xs hover:scale-105 cursor-pointer"
                                                title="View Late Arrival Reasons for {{ $emp->full_name }}">
                                            <span>📋</span>
                                            <span>View Reasons</span>
                                        </button>
                                    @else
                                        <span class="text-slate-300">0</span>
                                    @endif
                                </td>

                                <!-- Column 19: Attendance % (Actual Regular Office Hours / Expected Hours) -->
                                <td class="px-3.5 py-3.5 text-center tabular-nums align-middle">
                                    <span class="text-xs font-extrabold {{ ($row['attendance_percentage'] ?? 0) >= 90 ? 'text-emerald-700' : (($row['attendance_percentage'] ?? 0) >= 75 ? 'text-amber-700' : 'text-rose-700') }}">
                                        {{ number_format($row['attendance_percentage'] ?? $row['hours_pct'] ?? 0, 1) }}%
                                    </span>
                                    <div class="w-14 mx-auto bg-slate-200 rounded-full h-1 mt-1 overflow-hidden">
                                        <div class="{{ ($row['attendance_percentage'] ?? 0) >= 90 ? 'bg-emerald-500' : (($row['attendance_percentage'] ?? 0) >= 75 ? 'bg-amber-500' : 'bg-rose-500') }} h-1 rounded-full" style="width: {{ min(100, $row['attendance_percentage'] ?? 0) }}%"></div>
                                    </div>
                                </td>

                                <!-- Column 20: Actions -->
                                <td class="no-print px-4 py-3.5 text-center align-middle border-l border-slate-200">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <a href="{{ route('admin.reports.analytics', ['employee_id' => $emp->id, 'month' => request('month', now()->format('Y-m'))]) }}" 
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-red-50 hover:bg-[#C71D21] text-[#C71D21] hover:text-white font-bold text-xs border border-red-100 transition-all shadow-2xs"
                                            title="View Monthly Attendance Analytics & Pie Chart">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"/></svg>
                                            <span>Analytics</span>
                                        </a>
                                        <button @click="openDetails({{ Js::from($rowJson) }})" 
                                                type="button" 
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-800 text-slate-700 hover:text-white font-bold text-xs shadow-2xs hover:shadow-md transition-all cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            <span>Details</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="20" class="px-6 py-12 text-center text-slate-400 text-xs">
                                    <div class="max-w-xs mx-auto space-y-2">
                                        <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto text-xl">
                                            📋
                                        </div>
                                        <p class="font-bold text-slate-700">No active employees found</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>


                </table>
            </div>
        </div>

        <!-- VIEW 2: EMPLOYEE CARDS BENTO GRID (PRESERVED FOR DUAL-VIEW) -->
        <div x-show="viewMode === 'grid'" x-cloak class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($summary as $row)
                @php
                    $emp = $row['employee'];
                    $attendancePct = $row['working_days'] > 0 ? round(($row['days_worked'] / $row['working_days']) * 100, 1) : 0;
                    $rowJson = [
                        'id' => $emp->id,
                        'name' => $emp->full_name,
                        'emp_id' => $emp->employee_id,
                        'avatar' => $emp->avatar_url,
                        'position' => $emp->job_position,
                        'shift_name' => $row['shift_name'],
                        'shift_type' => $row['shift_type'],
                        'shift_time' => $row['shift_time'],
                        'working_days' => $row['working_days'],
                        'expected_hours' => $row['expected_hours'],
                        'days_worked' => $row['days_worked'],
                        'regular_office_hours' => $row['regular_office_hours'] ?? $row['total_hours'],
                        'total_hours' => $row['regular_office_hours'] ?? $row['total_hours'],
                        'days_late' => $row['days_late'],
                        'total_late_minutes' => $row['total_late_minutes'],
                        'days_absent' => $row['days_absent'],
                        'days_leave' => $row['days_leave'],
                        'remote_work_hours' => $row['remote_work_hours'],
                        'remote_work_days' => $row['remote_work_days'],
                        'overtime_hours' => $row['total_overtime'],
                        'night_hours' => $row['total_night_hours'] ?? 0,
                        'combined_total_hours' => $row['combined_total_hours'],
                        'daily_records' => $row['daily_records'],
                    ];
                @endphp
                <div x-show="(statusFilter === 'all' 
                            || (statusFilter === 'present' && {{ ($row['regular_office_days'] ?? $row['days_worked']) > 0 ? 'true' : 'false' }})
                            || (statusFilter === 'late' && {{ $row['days_late'] > 0 ? 'true' : 'false' }})
                            || (statusFilter === 'absent' && {{ $row['days_absent'] > 0 ? 'true' : 'false' }})
                            || (statusFilter === 'leave' && {{ $row['days_leave'] > 0 ? 'true' : 'false' }})
                            || (statusFilter === 'off_day_work' && {{ ($row['off_days_worked'] ?? 0) > 0 ? 'true' : 'false' }})
                            || (statusFilter === 'no_off_day_work' && {{ ($row['off_days_worked'] ?? 0) === 0 ? 'true' : 'false' }}))
                            && (shiftFilter === 'all' || shiftFilter === '{{ $row['shift_type'] }}' || shiftFilter === '{{ $emp->assigned_shift_id }}')
                            && (searchQuery === '' || {{ json_encode(strtolower($emp->full_name . ' ' . $emp->employee_id)) }}.includes(searchQuery.toLowerCase()))"
                     class="bg-white rounded-2xl p-6 border border-[#DDE4E9] shadow-2xs hover:shadow-xl hover:-translate-y-1 transition-all duration-300 flex flex-col justify-between group">
                    <div>
                        <!-- Employee Header -->
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <img src="{{ $emp->avatar_url }}" alt="{{ $emp->full_name }}" class="w-12 h-12 rounded-2xl object-cover ring-2 ring-slate-100 group-hover:ring-[#C71D21] transition-all shadow-2xs">
                                <div>
                                    <h4 class="font-black text-slate-900 text-sm tracking-tight group-hover:text-[#C71D21] transition-colors">{{ $emp->full_name }}</h4>
                                    <p class="text-[11px] text-slate-500 font-semibold">{{ $emp->job_position }}</p>
                                    <span class="text-[10px] text-slate-400 font-mono">{{ $emp->employee_id }}</span>
                                </div>
                            </div>
                            
                            <span class="px-2.5 py-1 rounded-xl text-[10px] font-black uppercase tracking-wider {{ $row['shift_type'] === 'night' ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                {{ $row['shift_type'] === 'night' ? '🌙 Night' : '🌞 Day' }}
                            </span>
                        </div>

                        <!-- Progress Bar & Days Worked -->
                        <div class="mt-5 p-4 rounded-2xl bg-[#F4F6F8] border border-[#DDE4E9]">
                            <div class="flex items-center justify-between text-xs mb-2">
                                <span class="font-extrabold text-slate-700">Days Worked:</span>
                                <span class="font-extrabold text-emerald-700 tabular-nums">{{ $row['regular_office_days'] ?? $row['days_worked'] }} / {{ $row['working_days'] }} days ({{ $attendancePct }}%)</span>
                            </div>
                            <div class="w-full bg-slate-200/80 rounded-full h-2 overflow-hidden">
                                <div class="bg-gradient-to-r from-emerald-500 to-teal-400 h-2 rounded-full" style="width: {{ min(100, $attendancePct) }}%"></div>
                            </div>
                        </div>

                        <!-- Classification Metric Pills -->
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 mt-4 text-center text-xs">
                            <div class="p-2 rounded-xl bg-slate-100/80 border border-[#DDE4E9]" title="9:00 AM - 5:00 PM Office">
                                <span class="text-[9px] font-extrabold uppercase text-slate-600 block">Regular</span>
                                <span class="font-bold text-slate-900 text-xs tabular-nums">{{ format_hours_hm($row['regular_office_hours'] ?? $row['total_hours']) }}</span>
                            </div>
                            <div class="p-2 rounded-xl bg-purple-50/70 border border-purple-100" title="5:00 PM - 7:00 PM Office">
                                <span class="text-[9px] font-extrabold uppercase text-purple-800 block">OT</span>
                                <span class="font-bold text-purple-700 text-xs tabular-nums">+{{ format_hours_hm($row['total_overtime']) }}</span>
                            </div>
                            <div class="p-2 rounded-xl bg-indigo-50/70 border border-indigo-100" title="Office Work After 7:00 PM">
                                <span class="text-[9px] font-extrabold uppercase text-indigo-800 block">Night</span>
                                <span class="font-bold text-indigo-700 text-xs tabular-nums">🌙 {{ $row['night_days'] ?? 0 }} {{ ($row['night_days'] ?? 0) == 1 ? 'Day' : 'Days' }}</span>
                            </div>
                            <div class="p-2 rounded-xl bg-sky-50/70 border border-sky-100" title="Scheduled Remote & Additional Work">
                                <span class="text-[9px] font-extrabold uppercase text-sky-800 block">Remote</span>
                                <span class="font-bold text-sky-700 text-xs tabular-nums">+{{ format_hours_hm($row['remote_work_hours']) }}</span>
                                @if(($row['ahr_hours'] ?? 0) > 0)
                                    <span class="block text-[9px] font-bold text-teal-700">AHR +{{ format_hours_hm($row['ahr_hours']) }}</span>
                                @endif
                            </div>
                        </div>

                        <!-- Off-Day Work Pill if worked -->
                        @if(($row['off_days_worked'] ?? 0) > 0)
                            <div class="mt-3 p-2 rounded-xl bg-amber-50/80 border border-amber-200 text-xs flex items-center justify-between text-amber-950">
                                <span class="font-bold text-[11px] flex items-center gap-1.5">
                                    <span>🗓️</span>
                                    <span>Off-Day Work:</span>
                                </span>
                                <span class="font-extrabold text-xs tabular-nums text-amber-800">
                                    {{ $row['off_days_worked'] }}d ({{ format_hours_hm($row['off_day_hours']) }}) &bull; {{ number_format($row['off_day_work_percentage'], 1) }}%
                                    @if(($row['holiday_days_worked'] ?? 0) > 0)
                                        <span class="ml-1 px-1.5 py-0.5 rounded text-[10px] bg-teal-100 text-teal-800 border border-teal-300">🎉 {{ $row['holiday_days_worked'] }}d Holiday Worked</span>
                                    @endif
                                </span>
                            </div>
                        @endif

                        <!-- Combined Productive strip -->
                        <div class="mt-3 p-2 rounded-xl bg-brand-50/50 border border-brand-100 text-xs flex items-center justify-between text-brand-900">
                            <span class="font-bold text-[11px]">Combined Total:</span>
                            <span class="font-bold text-xs tabular-nums">{{ format_hours_hm($row['combined_total_hours']) }}</span>
                        </div>

                        <!-- Late & Absent Alerts -->
                        <div class="flex flex-wrap items-center gap-2 mt-3 text-[11px] font-semibold">
                            @if($row['days_late'] > 0)
                                <button @click="openLateReasonsModal('{{ $emp->id }}')" 
                                        type="button" 
                                        class="px-2 py-0.5 rounded-md bg-amber-100 hover:bg-amber-200 text-amber-900 border border-amber-300 font-bold transition-colors cursor-pointer"
                                        title="View Late Arrival Reasons for {{ $emp->full_name }}">
                                    📋 {{ $row['days_late'] }} Late (View Reasons)
                                </button>
                            @endif
                            @if($row['days_absent'] > 0)
                                <span class="px-2 py-0.5 rounded-md bg-rose-50 text-rose-800 border border-rose-200 font-bold">🔴 {{ $row['days_absent'] }} Absent</span>
                            @endif
                            @if($row['days_leave'] > 0)
                                <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-800 border border-blue-200 font-bold">🔵 {{ $row['days_leave'] }} Leave</span>
                            @endif
                        </div>
                    </div>

                    <!-- Footer Action -->
                    <div class="mt-5 pt-4 border-t border-[#DDE4E9] flex items-center justify-between">
                        <span class="text-[11px] text-slate-400 font-mono">{{ $row['scheduled_off_days'] ?? $totalWeekendDaysInMonth ?? 8 }} Scheduled Off</span>
                        <button @click="openDetails({{ Js::from($rowJson) }})" 
                                type="button" 
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-red-50 hover:bg-[#C71D21] text-[#C71D21] hover:text-white font-black text-xs transition-all shadow-2xs">
                            <span>View Details</span>
                            <span>&rarr;</span>
                        </button>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- 9. OPTIONAL EMPLOYEE DETAILS MODAL (SECTION 9: WITHOUT LEAVING THE PAGE) -->
        <div x-show="selectedEmployee !== null" 
             x-cloak 
             @keydown.escape.window="closeDetails()"
             class="fixed inset-0 z-[70] overflow-y-auto" 
             style="display: none;">
            
            <!-- Backdrop -->
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" @click="closeDetails()"></div>

            <!-- Modal Dialog Window -->
            <div class="relative min-h-screen flex items-center justify-center p-4 sm:p-6">
                <div class="relative bg-white w-full max-w-4xl rounded-2xl shadow-2xl border border-[#DDE4E9] overflow-hidden text-left" 
                     @click.stop>
                    
                    <template x-if="selectedEmployee !== null">
                        <div>
                            <!-- Modal Header Banner -->
                            <div class="bg-gradient-to-r from-slate-900 via-slate-800 to-slate-900 text-white p-6 relative">
                                <button @click="closeDetails()" 
                                        type="button" 
                                        class="absolute top-5 right-5 p-2 rounded-2xl bg-white/10 hover:bg-white/20 text-white transition-colors cursor-pointer">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>

                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                    <div class="flex items-center gap-4">
                                        <img :src="selectedEmployee.avatar" :alt="selectedEmployee.name" class="w-14 h-14 rounded-2xl object-cover ring-2 ring-white/30 shadow-md">
                                        <div>
                                            <div class="flex items-center gap-2">
                                                <h3 class="text-xl font-black text-white" x-text="selectedEmployee.name"></h3>
                                                <span class="px-2 py-0.5 rounded-lg text-[10px] font-black uppercase tracking-wider bg-white/15 text-white border border-white/20" x-text="selectedEmployee.shift_type === 'night' ? '🌙 Night' : '🌞 Day'"></span>
                                            </div>
                                            <p class="text-xs text-slate-300 font-semibold" x-text="selectedEmployee.position + ' • ' + selectedEmployee.emp_id"></p>
                                            <span class="text-[11px] text-slate-400 font-mono mt-0.5 block" x-text="'Assigned Shift: ' + selectedEmployee.shift_name + ' (' + selectedEmployee.shift_time + ')'"></span>
                                        </div>
                                    </div>

                                    <div class="text-right sm:pr-8">
                                        <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block">Month Overview</span>
                                        <span class="text-base font-extrabold text-white tabular-nums">{{ $parsedDate->format('F Y') }}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Modal Content Body -->
                            <div class="p-6 space-y-6 max-h-[70vh] overflow-y-auto">
                                
                                <!-- Month Performance Snapshot Metrics Cards (Strict Work Classification) -->
                                <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-2.5">
                                    <div class="p-3 rounded-2xl bg-[#F4F6F8] border border-[#DDE4E9]/80">
                                        <span class="text-[9px] font-extrabold uppercase text-slate-400 block">Working Target</span>
                                        <span class="text-sm font-bold text-slate-800 tabular-nums" x-text="selectedEmployee.working_days + ' Days'"></span>
                                        <span class="text-[9px] text-slate-400 tabular-nums block" x-text="selectedEmployee.expected_hours + 'h target'"></span>
                                    </div>

                                    <div class="p-3 rounded-2xl bg-slate-100 border border-slate-300">
                                        <span class="text-[9px] font-extrabold uppercase text-slate-700 block">Regular Office</span>
                                        <span class="text-sm font-bold text-slate-900 tabular-nums" x-text="window.formatHoursHm(selectedEmployee.regular_office_hours || selectedEmployee.total_hours)"></span>
                                        <span class="text-[9px] text-slate-500 tabular-nums block">9AM - 5PM</span>
                                    </div>

                                    <div class="p-3 rounded-2xl bg-purple-50 border border-purple-200/80">
                                        <span class="text-[9px] font-extrabold uppercase text-purple-700 block">Overtime (OT)</span>
                                        <span class="text-sm font-bold text-purple-800 tabular-nums" x-text="'+' + window.formatHoursHm(selectedEmployee.overtime_hours)"></span>
                                        <span class="text-[9px] text-purple-600 font-semibold block">5PM - 7PM</span>
                                    </div>

                                    <div class="p-3 rounded-2xl bg-indigo-50 border border-indigo-200/80">
                                        <span class="text-[9px] font-extrabold uppercase text-indigo-700 block">Night Work:</span>
                                        <span class="text-sm font-bold text-indigo-800 tabular-nums" x-text="(selectedEmployee.night_days || 0) + ' ' + ((selectedEmployee.night_days || 0) === 1 ? 'Day' : 'Days')"></span>
                                        <span class="text-[9px] text-indigo-600 font-semibold block">7PM+ Office</span>
                                    </div>

                                    <div class="p-3 rounded-2xl bg-sky-50 border border-sky-200/80">
                                        <span class="text-[9px] font-extrabold uppercase text-sky-700 block">Remote Work</span>
                                        <span class="text-sm font-bold text-sky-800 tabular-nums" x-text="'+' + window.formatHoursHm(selectedEmployee.remote_work_hours)"></span>
                                        <span class="text-[9px] text-sky-600 tabular-nums block" x-text="selectedEmployee.remote_work_days + ' days'"></span>
                                    </div>

                                    <div class="p-3 rounded-2xl bg-amber-50 border border-amber-200/80">
                                        <span class="text-[9px] font-extrabold uppercase text-amber-700 block">Off-Day Work</span>
                                        <span class="text-sm font-bold text-amber-800 tabular-nums" x-text="(selectedEmployee.off_days_worked || 0) + 'd (' + window.formatHoursHm(selectedEmployee.off_day_hours || 0) + ')'"></span>
                                        <span class="text-[9px] text-amber-600 font-semibold block" x-text="(selectedEmployee.off_day_work_percentage || 0).toFixed(1) + '% of ' + (selectedEmployee.scheduled_off_days || 0) + ' off-days'"></span>
                                    </div>

                                    <div class="p-3 rounded-2xl bg-amber-50/50 border border-amber-200/60">
                                        <span class="text-[9px] font-extrabold uppercase text-amber-700 block">Late Days</span>
                                        <span class="text-sm font-bold text-amber-800 tabular-nums" x-text="selectedEmployee.days_late"></span>
                                        <span class="text-[9px] text-amber-600 tabular-nums block" x-text="'+' + selectedEmployee.total_late_minutes + ' min'"></span>
                                    </div>

                                    <div class="p-3 rounded-2xl bg-brand-50 border border-brand-200/80">
                                        <span class="text-[9px] font-extrabold uppercase text-brand-800 block">Combined Total</span>
                                        <span class="text-sm font-bold text-brand-900 tabular-nums" x-text="window.formatHoursHm(selectedEmployee.combined_total_hours)"></span>
                                        <span class="text-[9px] text-[#C71D21] font-semibold block">Productive</span>
                                    </div>
                                </div>

                                <!-- Detailed Daily Calendar Breakdown Table -->
                                <div class="border border-[#DDE4E9] rounded-2xl overflow-hidden">
                                    <div class="bg-[#F4F6F8] px-4 py-3 border-b border-[#DDE4E9] flex items-center justify-between">
                                        <h4 class="font-extrabold text-slate-800 text-xs uppercase tracking-wider flex items-center gap-2">
                                            <span>📅</span>
                                            <span>Day-By-Day Monthly Attendance Log &bull; {{ $parsedDate->format('F Y') }}</span>
                                        </h4>
                                        <span class="text-[11px] text-slate-400 font-semibold">Saturdays &amp; Sundays are Off Days</span>
                                    </div>

                                    <div class="w-full max-w-full overflow-x-auto max-h-[440px] relative isolate" style="scrollbar-width: thin;">
                                        <table class="w-full text-left text-sm font-medium text-[#16232B] border-collapse">
                                            <thead class="bg-[#F4F6F8]/70 text-[#4B5C66] text-xs font-semibold uppercase tracking-wider border-b border-[#DDE4E9] text-slate-600 font-extrabold uppercase tracking-wider sticky top-0 z-10 border-b border-[#DDE4E9]">
                                                <tr>
                                                    <th class="px-3 py-2.5 whitespace-nowrap min-w-[90px]">Date</th>
                                                    <th class="px-3 py-2.5 text-center whitespace-nowrap min-w-[130px]">Status</th>
                                                    <th class="px-3 py-2.5 text-center whitespace-nowrap min-w-[85px]">Check-In</th>
                                                    <th class="px-3 py-2.5 text-center whitespace-nowrap min-w-[85px]">Check-Out</th>
                                                    <th class="px-3 py-2.5 text-center whitespace-nowrap min-w-[80px] bg-slate-200/60" title="9:00 AM - 5:00 PM">Regular</th>
                                                    <th class="px-3 py-2.5 text-center whitespace-nowrap min-w-[70px] bg-purple-50 text-purple-900" title="5:00 PM - 7:00 PM">OT</th>
                                                    <th class="px-3 py-2.5 text-center whitespace-nowrap min-w-[95px] bg-indigo-50 text-indigo-900" title="7:00 PM Onwards">Night</th>
                                                    <th class="px-3 py-2.5 text-center whitespace-nowrap min-w-[85px] bg-sky-50 text-sky-900" title="Home/Remote">Remote</th>
                                                    <th class="px-3 py-2.5 text-center whitespace-nowrap min-w-[85px] bg-amber-50 text-amber-900" title="Off-Day Work Hours">Off-Day</th>
                                                    <th class="px-3 py-2.5 text-center whitespace-nowrap min-w-[110px] bg-brand-50 text-brand-900" title="Total Productive Hours">Total Productive Hours</th>
                                                    <th class="px-4 py-2.5 whitespace-nowrap min-w-[200px]">Notes</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-[#DDE4E9] font-mono">
                                                <template x-for="day in selectedEmployee.daily_records" :key="day.date">
                                                    <tr :class="day.is_weekend ? 'bg-[#F4F6F8] text-slate-400' : 'hover:bg-[#F4F6F8] text-slate-800'">
                                                        <!-- Date -->
                                                        <td class="px-3 py-2 font-sans font-bold whitespace-nowrap">
                                                             <span x-text="day.day + ' ' + day.day_name"></span>
                                                            <template x-if="day.is_weekend">
                                                                <span class="text-[10px] text-slate-400 font-normal ml-1">(Weekend)</span>
                                                            </template>
                                                        </td>

                                                        <!-- Status Badge -->
                                                        <td class="px-3 py-2 text-center font-sans whitespace-nowrap">
                                                            <template x-if="day.is_holiday_work">
                                                                <span class="inline-flex items-center justify-center whitespace-nowrap px-2.5 py-0.5 rounded-full text-[10px] font-black bg-teal-100 text-teal-900 border border-teal-300 shadow-2xs">🎉 Holiday Worked</span>
                                                            </template>
                                                            <template x-if="!day.is_holiday_work && (day.is_off_day_work || day.status === 'off_day_work')">
                                                                <span class="inline-flex items-center justify-center whitespace-nowrap px-2.5 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-900 border border-amber-300 shadow-2xs">⭐ Off-Day Work</span>
                                                            </template>
                                                            <template x-if="!day.is_off_day_work && day.status === 'present'">
                                                                <span class="inline-flex items-center justify-center whitespace-nowrap px-2.5 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800 border border-emerald-200">🟢 Present</span>
                                                            </template>
                                                            <template x-if="!day.is_off_day_work && day.status === 'late'">
                                                                <span class="inline-flex items-center justify-center whitespace-nowrap px-2.5 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-800 border border-amber-200" x-text="'🟠 Late (' + day.late_minutes + 'm)'"></span>
                                                            </template>
                                                            <template x-if="!day.is_off_day_work && day.status === 'half_day'">
                                                                <span class="inline-flex items-center justify-center whitespace-nowrap px-2.5 py-0.5 rounded-full text-[10px] font-black bg-yellow-100 text-yellow-800 border border-yellow-200">🟡 Half Day</span>
                                                            </template>
                                                            <template x-if="!day.is_off_day_work && day.status === 'absent'">
                                                                <span class="inline-flex items-center justify-center whitespace-nowrap px-2.5 py-0.5 rounded-full text-[10px] font-black bg-rose-100 text-rose-800 border border-rose-200">🔴 Absent</span>
                                                            </template>
                                                            <template x-if="!day.is_off_day_work && day.status === 'leave'">
                                                                <span class="inline-flex items-center justify-center whitespace-nowrap px-2.5 py-0.5 rounded-full text-[10px] font-black bg-blue-100 text-blue-800 border border-blue-200">🔵 Leave</span>
                                                            </template>
                                                            <template x-if="!day.is_off_day_work && day.status === 'off_day'">
                                                                <span class="inline-flex items-center justify-center whitespace-nowrap px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500 border border-[#DDE4E9]">⚪ Off Day</span>
                                                            </template>
                                                            <template x-if="!day.is_off_day_work && day.status === 'scheduled'">
                                                                <span class="inline-flex items-center justify-center whitespace-nowrap px-2.5 py-0.5 rounded-full text-[10px] font-medium bg-slate-100 text-slate-400 border border-[#DDE4E9]">Scheduled</span>
                                                            </template>
                                                        </td>

                                                        <!-- Check-in -->
                                                        <td class="px-3 py-2 text-center whitespace-nowrap" x-text="day.check_in || '&mdash;'"></td>

                                                        <!-- Check-out -->
                                                        <td class="px-3 py-2 text-center whitespace-nowrap" x-text="day.check_out || '&mdash;'"></td>

                                                        <!-- Regular Office Hours -->
                                                        <td class="px-3 py-2 text-center font-bold text-slate-900 bg-slate-100/50 whitespace-nowrap" x-text="day.regular_hours > 0 ? window.formatHoursHm(day.regular_hours) : (day.working_hours > 0 && !day.is_off_day ? window.formatHoursHm(day.working_hours) : '&mdash;')"></td>

                                                        <!-- Overtime -->
                                                        <td class="px-3 py-2 text-center text-purple-700 font-bold bg-purple-50/30 whitespace-nowrap" x-text="day.overtime_hours > 0 ? ('+' + window.formatHoursHm(day.overtime_hours)) : '&mdash;'"></td>

                                                        <!-- Night Work -->
                                                        <td class="px-3 py-2 text-center text-indigo-700 font-bold bg-indigo-50/30 whitespace-nowrap">
                                                            <span x-show="day.night_days > 0" class="inline-flex items-center justify-center whitespace-nowrap px-2.5 py-0.5 rounded-full text-[10px] font-black bg-indigo-100 text-indigo-900 border border-indigo-200 shadow-2xs">🌙 1 Day</span>
                                                            <span x-show="!day.night_days || day.night_days == 0" class="text-slate-300">&mdash;</span>
                                                        </td>

                                                        <!-- Remote Hours -->
                                                        <td class="px-3 py-2 text-center text-sky-700 font-bold bg-sky-50/30 whitespace-nowrap" x-text="day.remote_hours > 0 ? ('+' + window.formatHoursHm(day.remote_hours)) : '&mdash;'"></td>

                                                        <!-- Off-Day Work Hours -->
                                                        <td class="px-3 py-2 text-center text-amber-800 font-bold bg-amber-50/30 whitespace-nowrap" x-text="day.off_day_hours > 0 ? window.formatHoursHm(day.off_day_hours) : '&mdash;'"></td>

                                                        <!-- Total Productive -->
                                                        <td class="px-3 py-2 text-center text-brand-900 font-black bg-brand-50/40 whitespace-nowrap" x-text="day.total_hours > 0 ? window.formatHoursHm(day.total_hours) : '&mdash;'"></td>

                                                        <!-- Notes & Late Reason -->
                                                        <td class="px-4 py-2 font-sans text-slate-500 text-[11px]">
                                                            <template x-if="day.late_reason">
                                                                <div class="mb-1">
                                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-300">
                                                                        <span>⚠️</span>
                                                                        <span x-text="day.late_reason"></span>
                                                                    </span>
                                                                    <template x-if="day.late_reason_notes">
                                                                        <span class="block text-[10px] text-slate-600 italic mt-0.5" x-text="day.late_reason_notes"></span>
                                                                    </template>
                                                                    <template x-if="day.late_review_status">
                                                                        <span class="inline-block mt-0.5 text-[9px] font-extrabold px-1.5 py-0.2 rounded"
                                                                              :class="day.late_review_status === 'reviewed' ? 'bg-emerald-100 text-emerald-800' : (day.late_review_status === 'follow_up_required' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800')"
                                                                              x-text="day.late_review_status.replace('_', ' ').toUpperCase()"></span>
                                                                    </template>
                                                                </div>
                                                            </template>
                                                            <span x-text="day.notes || '&mdash;'"></span>
                                                        </td>
                                                    </tr>
                                                </template>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                            </div>

                            <!-- Modal Footer -->
                            <div class="p-4 bg-[#F4F6F8] border-t border-[#DDE4E9] flex flex-wrap items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <a :href="'/admin/reports/analytics?employee_id=' + selectedEmployee.id + '&month={{ $month }}'" 
                                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#C71D21] text-white hover:bg-[#C71D21] font-bold text-xs transition-colors shadow-2xs">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"/></svg>
                                        <span>Open Analytics &amp; Pie Chart</span>
                                    </a>
                                    <a :href="'/admin/attendance?search=' + encodeURIComponent(selectedEmployee.name) + '&month={{ $month }}'" 
                                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 hover:text-slate-900 font-bold text-xs transition-colors border border-[#DDE4E9]">
                                        <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                                        <span>Ledger</span>
                                        <span>&rarr;</span>
                                    </a>
                                </div>

                                <button @click="closeDetails()" 
                                        type="button" 
                                        class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs transition-colors cursor-pointer">
                                    Close Details
                                </button>
                            </div>
                        </div>
                    </template>

                </div>
            </div>
        </div>

        <!-- 10. LATE ARRIVAL REASONS MODAL & REVIEW PANEL -->
        <div x-show="lateReasonsModalOpen" 
             x-cloak 
             @keydown.escape.window="closeLateReasonsModal()"
             class="fixed inset-0 z-[70] overflow-y-auto" 
             style="display: none;">
            
            <!-- Backdrop -->
            <div x-show="lateReasonsModalOpen" 
                 x-transition:enter="ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @click="closeLateReasonsModal()" 
                 class="fixed inset-0 bg-slate-950/70 backdrop-blur-sm transition-opacity"></div>

            <div class="flex min-h-full items-center justify-center p-3 sm:p-5 text-center">
                <div x-show="lateReasonsModalOpen" 
                     x-transition:enter="ease-out duration-300"
                     x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave="ease-in duration-200"
                     x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     @click.stop
                     class="relative w-full max-w-5xl transform overflow-hidden rounded-2xl bg-white text-left shadow-2xl transition-all border border-[#DDE4E9] my-8">
                     
                     <!-- Modal Header -->
                     <div class="p-6 bg-gradient-to-r from-amber-500 via-amber-600 to-orange-600 text-white flex items-center justify-between">
                         <div class="flex items-center gap-3.5">
                             <div class="w-10 h-10 rounded-2xl bg-white/20 backdrop-blur-md flex items-center justify-center text-xl shadow-inner">
                                 📋
                             </div>
                             <div>
                                 <h3 class="text-lg font-black tracking-tight">Late Arrival Reasons Ledger</h3>
                                 <p class="text-xs text-amber-100 font-medium">Detailed audit of employee-managed late reasons, arrival times, durations, and notes</p>
                             </div>
                         </div>
                         <button @click="closeLateReasonsModal()" type="button" class="p-2 rounded-xl bg-white/10 hover:bg-white/20 text-white transition-colors cursor-pointer">
                             <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                         </button>
                     </div>

                     <!-- Modal Filters Toolbar -->
                     <div class="p-4 sm:p-5 bg-[#F4F6F8] border-b border-[#DDE4E9] flex flex-wrap items-center justify-between gap-3 text-xs">
                         <div class="flex flex-wrap items-center gap-2.5">
                             <!-- Employee Filter -->
                             <div>
                                 <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Filter Employee</label>
                                 <select x-model="lateReasonFilterEmployee" class="px-3 py-1.5 bg-white border border-slate-300 rounded-xl text-xs font-semibold text-slate-800 focus:ring-2 focus:ring-amber-500">
                                     <option value="all">👥 All Employees ({{ $summary->count() }})</option>
                                     @foreach($summary as $s)
                                         <option value="{{ $s['employee']->id }}">{{ $s['employee']->full_name }} ({{ $s['employee']->employee_id }})</option>
                                     @endforeach
                                 </select>
                             </div>

                             <!-- Reason Category Filter -->
                             <div>
                                 <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Reason Category</label>
                                 <select x-model="lateReasonFilterCategory" class="px-3 py-1.5 bg-white border border-slate-300 rounded-xl text-xs font-semibold text-slate-800 focus:ring-2 focus:ring-amber-500">
                                     <option value="all">🏷️ All Reason Categories</option>
                                     @foreach(\App\Models\Attendance::PREDEFINED_LATE_REASONS as $reason)
                                         <option value="{{ $reason }}">{{ $reason }}</option>
                                     @endforeach
                                 </select>
                             </div>

                             <!-- Date Range Filters -->
                             <div>
                                 <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">From Date</label>
                                 <input type="date" x-model="lateReasonFilterStartDate" class="px-3 py-1.5 bg-white border border-slate-300 rounded-xl text-xs font-mono text-slate-800 focus:ring-2 focus:ring-amber-500">
                             </div>

                             <div>
                                 <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">To Date</label>
                                 <input type="date" x-model="lateReasonFilterEndDate" class="px-3 py-1.5 bg-white border border-slate-300 rounded-xl text-xs font-mono text-slate-800 focus:ring-2 focus:ring-amber-500">
                             </div>
                         </div>

                         <div class="flex items-center gap-2">
                             <button @click="lateReasonFilterEmployee = 'all'; lateReasonFilterCategory = 'all'; lateReasonFilterStartDate = '{{ $startDate->toDateString() }}'; lateReasonFilterEndDate = '{{ $endDate->toDateString() }}';" 
                                     type="button" 
                                     class="px-3 py-1.5 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold text-xs transition-colors cursor-pointer">
                                 Reset Filters
                             </button>
                             <span class="px-3 py-1.5 rounded-xl bg-amber-100 text-amber-950 font-extrabold border border-amber-300" 
                                   x-text="'Showing ' + filteredLateRecords().length + ' records'"></span>
                         </div>
                     </div>

                     <!-- Modal Table Content -->
                     <div class="p-6 max-h-[60vh] overflow-y-auto">
                         <template x-if="filteredLateRecords().length === 0">
                             <div class="py-12 text-center">
                                 <span class="text-3xl block mb-2">🎉</span>
                                 <h4 class="text-sm font-bold text-slate-800">No Late Arrival Records Found</h4>
                                 <p class="text-xs text-slate-500 mt-1">There are no late arrival reasons matching your current filter criteria.</p>
                             </div>
                         </template>

                         <template x-if="filteredLateRecords().length > 0">
                             <div class="w-full max-w-full overflow-x-auto rounded-2xl border border-[#DDE4E9]" style="scrollbar-width: thin;">
                                 <table class="w-full text-left text-sm font-medium text-[#16232B]">
                                     <thead class="bg-[#F4F6F8] text-slate-600 font-bold uppercase text-[10px] tracking-wider border-b border-[#DDE4E9]">
                                         <tr>
                                             <th class="px-4 py-3">Date</th>
                                             <th class="px-4 py-3">Employee</th>
                                             <th class="px-3.5 py-3 text-center">Arrival Time</th>
                                             <th class="px-3.5 py-3 text-center">Late Duration</th>
                                             <th class="px-4 py-3">Late Reason</th>
                                             <th class="px-4 py-3">Additional Notes</th>
                                             <th class="px-4 py-3">Audit Details</th>
                                         </tr>
                                     </thead>
                                     <tbody class="divide-y divide-[#DDE4E9]">
                                         <template x-for="rec in filteredLateRecords()" :key="rec.attendance_id">
                                             <tr class="hover:bg-amber-50/30 transition-colors">
                                                 <td class="px-4 py-3 font-mono font-bold text-slate-900 whitespace-nowrap" x-text="rec.formatted_date"></td>
                                                 <td class="px-4 py-3 whitespace-nowrap">
                                                     <div class="flex items-center gap-2.5">
                                                         <img :src="rec.avatar_url" class="w-7 h-7 rounded-lg object-cover ring-1 ring-slate-200">
                                                         <div>
                                                             <span class="font-bold text-slate-900 block" x-text="rec.employee_name"></span>
                                                             <span class="text-[10px] text-slate-400 font-mono" x-text="rec.employee_code"></span>
                                                         </div>
                                                     </div>
                                                 </td>
                                                 <td class="px-3.5 py-3 text-center font-mono font-bold text-slate-800 whitespace-nowrap" x-text="rec.check_in || '&mdash;'"></td>
                                                 <td class="px-3.5 py-3 text-center whitespace-nowrap">
                                                     <span class="px-2 py-0.5 rounded-md bg-amber-100 text-amber-950 font-bold text-[11px] border border-amber-200" x-text="rec.late_minutes + ' mins'"></span>
                                                 </td>
                                                 <td class="px-4 py-3 whitespace-nowrap">
                                                     <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-amber-50 text-amber-900 border border-amber-300 inline-block" x-text="rec.late_reason || 'Unspecified'"></span>
                                                 </td>
                                                 <td class="px-4 py-3 max-w-xs text-slate-600">
                                                     <span class="text-[11px] italic" x-text="rec.late_reason_notes || '&mdash;'"></span>
                                                 </td>
                                                 <td class="px-4 py-3 text-[11px] text-slate-500 whitespace-nowrap">
                                                     <div x-show="rec.recorded_by">
                                                         <span>By: <strong class="text-slate-700" x-text="rec.recorded_by"></strong></span>
                                                         <span class="block text-[10px] text-slate-400" x-text="rec.recorded_at"></span>
                                                     </div>
                                                     <span x-show="!rec.recorded_by" class="text-slate-300">&mdash;</span>
                                                 </td>
                                             </tr>
                                         </template>
                                     </tbody>
                                 </table>
                             </div>
                         </template>
                     </div>

                     <!-- Modal Footer -->
                     <div class="p-4 bg-[#F4F6F8] border-t border-[#DDE4E9] flex items-center justify-between">
                         <span class="text-[11px] text-slate-500 italic">
                             ⚠️ Recording a late arrival reason does not automatically excuse tardiness.
                         </span>
                         <button @click="closeLateReasonsModal()" type="button" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs transition-colors cursor-pointer">
                             Close Panel
                         </button>
                     </div>
                </div>
            </div>
        </div>

    </div>

    <!-- MONTHLY ANALYTICS STUDIO CHARTS (ACCORDION / TOGGLEABLE) -->
    <div class="no-print mt-6 space-y-6">
        
        <!-- Row 1: Volume and Comparison Bar Charts -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            
            <!-- CHART 1: Days Worked per Employee vs Target -->
            <div class="bg-white p-4 sm:p-6 rounded-2xl sm:rounded-2xl overflow-hidden border border-[#DDE4E9] shadow-sm hover:shadow-md transition-shadow">
                <div class="flex flex-wrap sm:flex-nowrap items-start sm:items-center justify-between gap-2.5 sm:gap-4 mb-4">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                            <h3 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider">
                                Workforce Attendance Volume
                            </h3>
                            <span class="text-xs font-normal text-slate-400">&bull; {{ $rangeLabel }}</span>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5">Total days worked across active employees in the selected period</p>
                    </div>
                    <div class="shrink-0 self-start sm:self-center">
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-bold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-full border border-emerald-100 whitespace-nowrap" style="white-space: nowrap !important;">
                            Target: {{ $totalWorkingDaysInMonth ?? 22 }} Days
                        </span>
                    </div>
                </div>
                <div class="h-64 relative">
                    <canvas id="monthlyDaysWorkedChart"></canvas>
                </div>
            </div>

            <!-- CHART 2: Hours Worked & Overtime Comparison -->
            <div class="bg-white p-4 sm:p-6 rounded-2xl sm:rounded-2xl overflow-hidden border border-[#DDE4E9] shadow-sm hover:shadow-md transition-shadow">
                <div class="flex flex-wrap sm:flex-nowrap items-start sm:items-center justify-between gap-2.5 sm:gap-4 mb-4">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                            <h3 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider">
                                Logged Hours &amp; Overtime
                            </h3>
                            <span class="text-xs font-normal text-slate-400">&bull; Hours</span>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5">Regular shift hours vs approved remote work and overtime</p>
                    </div>
                    <div class="shrink-0 self-start sm:self-center">
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-bold text-brand-700 bg-brand-50 px-2.5 py-1 rounded-full border border-brand-100 whitespace-nowrap" style="white-space: nowrap !important;">
                            Regular &amp; OT
                        </span>
                    </div>
                </div>
                <div class="h-64 relative">
                    <canvas id="monthlyHoursChart"></canvas>
                </div>
            </div>

        </div>



    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            
            // Chart 1: Days Worked per Employee
            const daysCtx = document.getElementById('monthlyDaysWorkedChart');
            if (daysCtx) {
                new Chart(daysCtx, {
                    type: 'bar',
                    data: {
                        labels: {!! json_encode($chartEmployeeNames) !!},
                        datasets: [
                            {
                                label: 'Days Worked',
                                data: {!! json_encode($chartDaysWorked) !!},
                                backgroundColor: '#10b981',
                                hoverBackgroundColor: '#059669',
                                borderRadius: 10,
                                barPercentage: 0.6
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: {
                            padding: {
                                left: 6,
                                right: 6
                            }
                        },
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
                                max: {{ max(25, (int)($totalWorkingDaysInMonth ?? 22) + 2) }},
                                ticks: { precision: 0, font: { family: 'Inter', weight: '500' } },
                                grid: { color: 'rgba(226, 232, 240, 0.6)' }
                            },
                            x: {
                                ticks: { font: { family: 'Inter', weight: '600', size: 11 } },
                                grid: { display: false }
                            }
                        }
                    }
                });
            }

            // Chart 2: Hours Worked, Extra Work & Overtime Comparison
            const hoursCtx = document.getElementById('monthlyHoursChart');
            if (hoursCtx) {
                new Chart(hoursCtx, {
                    type: 'bar',
                    data: {
                        labels: {!! json_encode($chartEmployeeNames) !!},
                        datasets: [
                            {
                                label: 'Office Hours Worked',
                                data: {!! json_encode($chartHoursWorked) !!},
                                backgroundColor: '#C71D21',
                                hoverBackgroundColor: '#b91c1c',
                                borderRadius: 10,
                                barPercentage: 0.6
                            },
                            {
                                label: 'Remote & Extra Work',
                                data: {!! json_encode($chartExtraWorkHours) !!},
                                backgroundColor: '#0284c7',
                                hoverBackgroundColor: '#0369a1',
                                borderRadius: 10,
                                barPercentage: 0.6
                            },
                            {
                                label: 'Shift Overtime',
                                data: {!! json_encode($chartOvertimeHours) !!},
                                backgroundColor: '#a855f7',
                                hoverBackgroundColor: '#7e22ce',
                                borderRadius: 10,
                                barPercentage: 0.6
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: {
                            padding: {
                                left: 6,
                                right: 6
                            }
                        },
                        plugins: {
                            legend: {
                                position: 'top',
                                labels: {
                                    boxWidth: 10,
                                    usePointStyle: true,
                                    font: { family: 'Inter', weight: '600', size: 11 }
                                }
                            },
                            tooltip: {
                                backgroundColor: '#0f172a',
                                cornerRadius: 12,
                                padding: 12
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: { font: { family: 'Inter', weight: '500' } },
                                grid: { color: 'rgba(226, 232, 240, 0.6)' }
                            },
                            x: {
                                ticks: { font: { family: 'Inter', weight: '600', size: 11 } },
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
