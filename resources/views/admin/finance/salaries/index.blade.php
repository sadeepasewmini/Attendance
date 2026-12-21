<x-app-layout>
    <x-slot name="header">Employee Salaries</x-slot>
    <x-slot name="title">Employee Salaries</x-slot>

    <div class="space-y-6" x-data="{
        modifyModalOpen: false,
        emp: null,
        activeMonth: '{{ $selectedMonth }}',
        formData: {
            basic_salary: '',
            ot_hourly_rate: '',
            weekend_daily_rate: '',
            wfh_daily_allowance: '',
            overnight_hourly_rate: '',
            holiday_daily_rate: '',
            revision_reason: '',
            month: '{{ $selectedMonth }}',
            adjustment_type: 'none',
            adjustment_amount: '',
            adjustment_reason: ''
        },
        openModifyModal(data) {
            this.emp = data;
            this.formData.basic_salary = data.basic_salary;
            this.formData.ot_hourly_rate = data.ot_hourly_rate !== null ? data.ot_hourly_rate : '';
            this.formData.weekend_daily_rate = data.weekend_daily_rate !== null ? data.weekend_daily_rate : '';
            this.formData.wfh_daily_allowance = data.wfh_daily_allowance !== null ? data.wfh_daily_allowance : '';
            this.formData.overnight_hourly_rate = data.overnight_hourly_rate !== null ? data.overnight_hourly_rate : '';
            this.formData.holiday_daily_rate = data.holiday_daily_rate !== null ? data.holiday_daily_rate : '';
            this.formData.revision_reason = '';
            this.formData.month = '{{ $selectedMonth }}';
            this.formData.adjustment_type = 'none';
            this.formData.adjustment_amount = '';
            this.formData.adjustment_reason = '';
            this.modifyModalOpen = true;
        }
    }">
    <!-- Page Banner -->
    <x-page-banner 
        title="Employee Salary Profiles" 
        subtitle="Manage fixed basic salaries, overtime rates, weekend daily rates, remote daily allowances, night work rates, final total salaries, and banking credentials."
        icon="users"
        badge="SUPER ADMIN EXCLUSIVE"
        badgeIcon="shield-check">
        <x-slot:actions>
            <a href="{{ route('admin.finance.salaries.export', ['range' => $range, 'start_date' => $startDateStr, 'end_date' => $endDateStr, 'month' => $selectedMonth, 'search' => request('search')]) }}" data-theme-ignore class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-black bg-white dark:bg-white hover:bg-[#F4F6F8] dark:hover:bg-[#F4F6F8] text-[#C71D21] border border-white/80 transition-all shadow-md shadow-black/10">
                <x-icon name="download" class="w-3.5 h-3.5 text-[#C71D21]" />
                <span>Export Salaries (CSV)</span>
            </a>
        </x-slot:actions>
    </x-page-banner>

    <!-- Filters & Date Range Bar -->
    <div class="bg-[#12202b] rounded-2xl p-4 sm:p-5 border border-[rgba(255,255,255,0.08)] shadow-sm flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <!-- Search Input -->
        <form method="GET" action="{{ route('admin.finance.salaries.index') }}" class="flex items-center gap-2 flex-1 max-w-md">
            @if(request('range'))
                <input type="hidden" name="range" value="{{ request('range') }}">
            @endif
            @if(request('start_date'))
                <input type="hidden" name="start_date" value="{{ request('start_date') }}">
            @endif
            @if(request('end_date'))
                <input type="hidden" name="end_date" value="{{ request('end_date') }}">
            @endif
            @if(request('month'))
                <input type="hidden" name="month" value="{{ request('month') }}">
            @endif
            <div class="relative flex-1">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by employee name or ID..." class="w-full text-xs font-semibold rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white py-2.5 px-3 focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A]">
            </div>
            <button type="submit" class="px-3.5 py-2.5 rounded-xl text-xs font-bold bg-[#E4262A] text-white hover:bg-[#C91F23] transition-colors shadow-2xs cursor-pointer">
                Search
            </button>
            @if(request()->filled('search'))
                <a href="{{ route('admin.finance.salaries.index', array_filter(['range' => request('range'), 'start_date' => request('start_date'), 'end_date' => request('end_date'), 'month' => request('month')])) }}" class="px-3 py-2.5 rounded-xl text-xs font-semibold text-[#A9C4D5] hover:bg-[#14262F] transition-colors">
                    Clear
                </a>
            @endif
        </form>

        <!-- Right Side: Date Range Dropdown & Summary Badge -->
        <div class="flex flex-wrap items-center gap-3 justify-start lg:justify-end">
            <!-- Modern Date Range Dropdown Popover matching Monthly Report -->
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
                    url.searchParams.delete('page');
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
                    url.searchParams.delete('page');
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
                    url.searchParams.delete('page');
                    window.location.href = url.toString();
                }
            }" class="relative block sm:inline-block w-full sm:w-auto text-left" :class="open ? 'z-50' : 'z-30'">
                
                <!-- Dropdown Button Trigger -->
                <button @click="open = !open" 
                        type="button" 
                        id="dateRangeDropdownButton"
                        aria-haspopup="true"
                        :aria-expanded="open"
                        class="flex items-center justify-between gap-2 sm:gap-3 px-3 sm:px-4 py-2.5 bg-[#0f1b24] hover:bg-[#14262F] text-white rounded-2xl border border-[rgba(255,255,255,0.12)] shadow-md shadow-black/5 transition-all duration-200 focus:outline-hidden focus:ring-2 focus:ring-[#E4262A] cursor-pointer w-full sm:w-[320px] max-w-full group"
                        :class="open ? 'ring-2 ring-[#E4262A] border-[#E4262A]' : ''">
                    <div class="flex items-center gap-2 sm:gap-2.5 text-left min-w-0 flex-1">
                        <span class="p-1.5 rounded-xl bg-[#14262F] text-[#A9C4D5] group-hover:text-white transition-colors shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </span>
                        <div class="overflow-hidden min-w-0 flex-1">
                            <span class="block text-xs font-black text-white tracking-tight truncate" x-text="options.find(o => o.key === selectedRange)?.label || '{{ $rangeLabel }}'"></span>
                            <span class="block text-[11px] text-[#A9C4D5] font-medium truncate" title="{{ $dateRangeFormatted }}">{{ $dateRangeFormatted }}</span>
                        </div>
                    </div>
                    <svg class="w-4 h-4 text-[#A9C4D5] group-hover:text-white transition-transform duration-200 shrink-0 ml-1.5" 
                         :class="open ? 'rotate-180' : ''" 
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                <!-- Dropdown Menu / Popover -->
                <div x-show="open" 
                     x-cloak
                     @click.outside="open = false" 
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                     x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                     class="absolute left-0 sm:left-auto right-0 mt-2 w-full sm:w-[320px] max-w-full bg-[#12202b] rounded-2xl shadow-2xl border border-[rgba(255,255,255,0.12)] p-2 text-white z-50 overflow-hidden divide-y divide-[rgba(255,255,255,0.08)]"
                     style="display: none;">
                    
                    <div class="px-3 py-2 flex items-center justify-between text-[#718794]">
                        <span class="text-[10px] font-black uppercase tracking-wider text-[#718794]">Date Range Filter</span>
                        <span class="text-[10px] text-teal-400 font-bold" x-text="options.find(o => o.key === selectedRange)?.label || '{{ $rangeLabel }}'"></span>
                    </div>

                    <!-- Presets list -->
                    <div class="py-1 space-y-0.5">
                        <template x-for="opt in options" :key="opt.key">
                            <button type="button" 
                                    @click="selectOption(opt.key)" 
                                    :class="selectedRange === opt.key 
                                        ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300 font-black border-l-4 border-indigo-500 pl-2.5' 
                                        : 'text-[#A9C4D5] hover:bg-[#203E4D] hover:text-white font-medium'"
                                    class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs transition-colors text-left group cursor-pointer">
                                <div>
                                    <span class="block text-xs" x-text="opt.label"></span>
                                    <span class="block text-[10px] text-[#718794] group-hover:text-[#A9C4D5]" x-text="opt.subtitle"></span>
                                </div>
                                <span x-show="selectedRange === opt.key" class="text-indigo-400 font-bold shrink-0">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                </span>
                            </button>
                        </template>
                    </div>

                    <!-- Custom Date Range Pickers -->
                    <div x-show="isCustom || selectedRange === 'custom'" class="pt-3 pb-1 px-2.5 space-y-3 bg-[#0f1b24] border border-[rgba(255,255,255,0.08)] rounded-xl mt-1">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-black text-white uppercase tracking-wide">Custom Date Range</span>
                            <span class="text-[10px] text-[#718794] font-mono">Both dates inclusive</span>
                        </div>

                        <div class="grid grid-cols-2 gap-2 text-left">
                            <div>
                                <label class="block text-[10px] font-bold text-[#A9C4D5] mb-1">Start Date</label>
                                <input type="date" 
                                       id="customStartDate"
                                       x-model="customStart" 
                                       @input="hasError = (customStart && customEnd && customStart > customEnd)"
                                       class="w-full px-2.5 py-1.5 bg-[#0b141b] border border-[rgba(255,255,255,0.12)] rounded-xl text-xs font-mono font-semibold text-white focus:outline-none focus:border-indigo-400 shadow-2xs">
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-[#A9C4D5] mb-1">End Date</label>
                                <input type="date" 
                                       id="customEndDate"
                                       x-model="customEnd" 
                                       @input="hasError = (customStart && customEnd && customStart > customEnd)"
                                       class="w-full px-2.5 py-1.5 bg-[#0b141b] border border-[rgba(255,255,255,0.12)] rounded-xl text-xs font-mono font-semibold text-white focus:outline-none focus:border-indigo-400 shadow-2xs">
                            </div>
                        </div>

                        <!-- Real-time Validation Error Notice -->
                        <div x-show="hasError || (customStart && customEnd && customStart > customEnd)" class="p-2 rounded-lg bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-[11px] font-bold flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-rose-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            <span>Start date cannot be later than end date.</span>
                        </div>

                        <!-- Custom Range Action Buttons: Apply & Reset -->
                        <div class="flex items-center justify-end gap-2 pt-1 border-t border-[rgba(255,255,255,0.08)]">
                            <button type="button" 
                                    id="customRangeResetBtn"
                                    @click="resetRange()" 
                                    class="px-3 py-1.5 rounded-xl bg-[#203E4D] hover:bg-[#203E4D]/80 text-[#A9C4D5] hover:text-white font-bold text-xs transition-colors cursor-pointer">
                                Reset
                            </button>
                            <button type="button" 
                                    id="customRangeApplyBtn"
                                    @click="applyCustom()" 
                                    :disabled="!customStart || !customEnd || customStart > customEnd"
                                    class="px-4 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:bg-[#203E4D]/50 disabled:cursor-not-allowed text-white font-black text-xs shadow-md shadow-indigo-900/30 transition-all cursor-pointer">
                                Apply
                            </button>
                        </div>
                    </div>

                </div>
            </div>

            <!-- Total count badge -->
            <div class="text-xs font-bold text-[#A9C4D5] whitespace-nowrap hidden sm:block">
                <span>Total: <strong class="text-white">{{ $employees->total() }} Profiles</strong></span>
            </div>
        </div>
    </div>

    <!-- Salary Profiles Table -->
    <style>
        .sal {
            --sal-surface: #12202b;
            --sal-header: #0e1a23;
            --sal-text: #ffffff;
            --sal-muted: #A9C4D5;
            --sal-soft: #718794;
            --sal-border: rgba(255, 255, 255, 0.08);
            --sal-hover: #172a38;
            --sal-red: #E4262A;
            --sal-red-hover: #C41D21;
            --sal-green: #34d399;
            --sal-green-bg: rgba(16, 185, 129, 0.14);
            --sal-green-col: #102a27;
            --sal-green-col-hover: #14332f;
            --sal-green-col-head: #0c2623;
            --sal-green-border: rgba(52, 211, 153, 0.24);
            --sal-rose: #fb7185;
            --sal-rose-bg: rgba(244, 63, 94, 0.16);
            --sal-rose-border: rgba(244, 63, 94, 0.30);
            --sal-indigo: #a5b4fc;
            --sal-amber: #fcd34d;
            --sal-sky: #7dd3fc;
            --sal-purple: #d8b4fe;
            --sal-track: rgba(255, 255, 255, 0.10);
            --sal-avatar-bg: rgba(228, 38, 42, 0.20);
            --sal-avatar-text: #ff9497;
            --sal-inactive-bg: rgba(255, 255, 255, 0.07);
            --sal-btn-sec-bg: rgba(255, 255, 255, 0.07);
            --sal-btn-sec-hover: rgba(255, 255, 255, 0.14);
            --sal-shadow-l: 4px 0 10px -4px rgba(0, 0, 0, 0.45);
            --sal-shadow-r: -4px 0 10px -4px rgba(0, 0, 0, 0.45);
            background: var(--sal-surface);
            border: 1px solid var(--sal-border);
            border-radius: 16px;
            overflow: hidden;
            color: var(--sal-text);
            font-variant-numeric: tabular-nums;
        }
        html[data-theme="light"] .sal {
            --sal-surface: #ffffff;
            --sal-header: #F5F7FA;
            --sal-text: #0F1D2B;
            --sal-muted: #566879;
            --sal-soft: #64748B;
            --sal-border: #E2E8F0;
            --sal-hover: #F8FAFC;
            --sal-green: #047857;
            --sal-green-bg: #ECFDF5;
            --sal-green-col: #F0FDF4;
            --sal-green-col-hover: #E6FAEE;
            --sal-green-col-head: #DCFCE7;
            --sal-green-border: #BBF7D0;
            --sal-rose: #BE123C;
            --sal-rose-bg: #FFF1F2;
            --sal-rose-border: #FECDD3;
            --sal-indigo: #4338CA;
            --sal-amber: #B45309;
            --sal-sky: #0369A1;
            --sal-purple: #7E22CE;
            --sal-track: #E2E8F0;
            --sal-avatar-bg: #FEE2E2;
            --sal-avatar-text: #B91C1C;
            --sal-inactive-bg: #F1F5F9;
            --sal-btn-sec-bg: #F1F5F9;
            --sal-btn-sec-hover: #E2E8F0;
            --sal-shadow-l: 4px 0 10px -4px rgba(15, 29, 43, 0.08);
            --sal-shadow-r: -4px 0 10px -4px rgba(15, 29, 43, 0.08);
        }
        .sal-scroll {
            overflow-x: auto;
            width: 100%;
        }
        .sal-table {
            width: 100%;
            min-width: 1280px;
            border-collapse: separate;
            border-spacing: 0;
            text-align: left;
            font-size: 13px;
            color: var(--sal-text);
        }
        .sal-table th,
        .sal-table td {
            white-space: nowrap;
            padding: 14px;
            vertical-align: middle;
            border-bottom: 1px solid var(--sal-border);
        }
        .sal-table thead th {
            background: var(--sal-header);
            color: var(--sal-text);
            font-size: 12px;
            font-weight: 600;
            text-transform: none;
            letter-spacing: 0;
            line-height: 1.3;
            position: sticky;
            top: 0;
            z-index: 20;
        }
        .sal-table thead tr.sal-head-sub th {
            top: 52px;
            font-size: 11px;
            font-weight: 600;
            padding-top: 9px;
            padding-bottom: 9px;
        }
        .sal-head-cap {
            display: block;
            font-size: 11px;
            font-weight: 400;
            color: var(--sal-muted);
            margin-top: 2px;
        }
        .sal-sticky-l {
            position: sticky;
            left: 0;
            z-index: 10;
            background: var(--sal-surface);
            box-shadow: var(--sal-shadow-l);
        }
        .sal-sticky-r {
            position: sticky;
            right: 0;
            z-index: 10;
            background: var(--sal-surface);
            box-shadow: var(--sal-shadow-r);
        }
        .sal-table thead th.sal-sticky-l,
        .sal-table thead th.sal-sticky-r {
            background: var(--sal-header);
            z-index: 30;
        }
        .sal-row td {
            background: var(--sal-surface);
            transition: background-color 140ms ease;
        }
        .sal-row:hover td {
            background: var(--sal-hover);
        }
        .sal-row:hover td.sal-sticky-l,
        .sal-row:hover td.sal-sticky-r {
            background: var(--sal-hover);
        }
        .sal-table thead th.sal-net-head {
            background: var(--sal-green-col-head);
            color: var(--sal-green);
            border-left: 1px solid var(--sal-green-border);
            border-right: 1px solid var(--sal-green-border);
        }
        .sal-table td.sal-net-cell {
            background: var(--sal-green-col);
            border-left: 1px solid var(--sal-green-border);
            border-right: 1px solid var(--sal-green-border);
        }
        .sal-row:hover td.sal-net-cell {
            background: var(--sal-green-col-hover);
        }
        .sal-emp {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .sal-avatar {
            width: 34px;
            height: 34px;
            border-radius: 9999px;
            background: var(--sal-avatar-bg);
            color: var(--sal-avatar-text);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 700;
            flex-shrink: 0;
        }
        .sal-emp-top {
            display: flex;
            align-items: center;
            gap: 7px;
        }
        .sal-emp-name {
            font-weight: 700;
            font-size: 13px;
            color: var(--sal-text);
        }
        .sal-emp-sub {
            font-size: 11px;
            color: var(--sal-muted);
            margin-top: 2px;
        }
        .sal-pill {
            display: inline-flex;
            align-items: center;
            padding: 1px 7px;
            border-radius: 9999px;
            font-size: 10px;
            font-weight: 600;
            line-height: 1.5;
        }
        .sal-pill-active {
            background: var(--sal-green-bg);
            color: var(--sal-green);
        }
        .sal-pill-inactive {
            background: var(--sal-inactive-bg);
            color: var(--sal-muted);
        }
        .sal-basic-btn {
            display: inline-flex;
            align-items: center;
            justify-content: flex-end;
            gap: 6px;
            background: transparent;
            border: 0;
            padding: 4px 6px;
            margin: -4px -6px;
            border-radius: 8px;
            color: var(--sal-text);
            font-weight: 700;
            font-size: 13px;
            cursor: pointer;
            transition: color 140ms ease, background-color 140ms ease;
        }
        .sal-basic-btn:hover {
            color: var(--sal-red);
            background: var(--sal-btn-sec-bg);
        }
        .sal-basic-btn .sal-pencil {
            width: 13px;
            height: 13px;
            color: var(--sal-muted);
            opacity: 0;
            transition: opacity 140ms ease;
        }
        .sal-basic-btn:hover .sal-pencil,
        .sal-basic-btn:focus-visible .sal-pencil {
            opacity: 1;
        }
        .sal-hours-top {
            font-size: 12px;
            font-weight: 600;
            color: var(--sal-text);
        }
        .sal-bar-track {
            width: 130px;
            height: 5px;
            border-radius: 9999px;
            background: var(--sal-track);
            overflow: hidden;
            margin: 6px 0 5px;
        }
        .sal-bar-fill {
            height: 100%;
            border-radius: 9999px;
        }
        .sal-bar-ok { background: var(--sal-green); }
        .sal-bar-short { background: var(--sal-red); }
        .sal-hours-note {
            font-size: 11px;
            font-weight: 600;
        }
        .sal-hours-note-ok { color: var(--sal-green); }
        .sal-hours-note-short { color: var(--sal-rose); }
        .sal-earn-amt {
            font-size: 13px;
            font-weight: 700;
        }
        .sal-earn-sub {
            font-size: 11px;
            color: var(--sal-muted);
            margin-top: 2px;
        }
        .sal-is-zero {
            opacity: 0.48;
        }
        .sal-c-indigo { color: var(--sal-indigo); }
        .sal-c-amber { color: var(--sal-amber); }
        .sal-c-sky { color: var(--sal-sky); }
        .sal-c-purple { color: var(--sal-purple); }
        .sal-net-amt {
            font-size: 17px;
            font-weight: 800;
            color: var(--sal-green);
            line-height: 1.2;
        }
        .sal-net-cap {
            font-size: 11px;
            color: var(--sal-muted);
            margin-top: 2px;
        }
        .sal-net-list {
            margin-top: 7px;
            display: flex;
            flex-direction: column;
            gap: 2px;
            min-width: 150px;
        }
        .sal-net-kv {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            font-size: 11px;
            color: var(--sal-muted);
        }
        .sal-net-kv strong {
            font-weight: 600;
            color: var(--sal-text);
        }
        .sal-net-kv.is-epf strong {
            color: var(--sal-rose);
        }
        .sal-penalty-pill {
            display: inline-block;
            margin-top: 5px;
            padding: 2px 7px;
            border-radius: 9999px;
            font-size: 10px;
            font-weight: 600;
            background: var(--sal-rose-bg);
            color: var(--sal-rose);
            border: 1px solid var(--sal-rose-border);
        }
        .sal-bank-name {
            font-weight: 600;
            font-size: 13px;
            color: var(--sal-text);
        }
        .sal-bank-acc {
            font-size: 11px;
            color: var(--sal-muted);
            margin-top: 2px;
        }
        .sal-actions {
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .sal-btn-modify {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 7px 12px;
            border-radius: 10px;
            border: 0;
            background: var(--sal-red);
            color: #ffffff;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 140ms ease;
        }
        .sal-btn-modify:hover {
            background: var(--sal-red-hover);
        }
        .sal-btn-profile {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 10px;
            background: var(--sal-btn-sec-bg);
            color: var(--sal-muted);
            transition: background-color 140ms ease, color 140ms ease;
        }
        .sal-btn-profile:hover {
            background: var(--sal-btn-sec-hover);
            color: var(--sal-text);
        }
        .sal-empty {
            padding: 36px 14px !important;
            text-align: center;
            color: var(--sal-muted);
            font-size: 13px;
        }
        .sal-pagination {
            padding: 14px 18px;
            border-top: 1px solid var(--sal-border);
        }
    </style>

    <div class="sal">
        <div class="sal-scroll">
            <table class="sal-table">
                <thead>
                    <tr>
                        <th rowspan="2" class="sal-sticky-l">
                            Employee
                            <span class="sal-head-cap">Profile &amp; status</span>
                        </th>
                        <th rowspan="2" style="text-align: right;">
                            Basic salary
                            <span class="sal-head-cap">{{ finance_currency_code() }}</span>
                        </th>
                        <th rowspan="2">
                            Office hours
                            <span class="sal-head-cap">Actual of required</span>
                        </th>
                        <th colspan="6" style="text-align: center; border-bottom: 1px solid var(--sal-border);">
                            Additional earnings
                            <span class="sal-head-cap">Worked &times; rate</span>
                        </th>
                        <th rowspan="2" style="text-align: right;" class="sal-net-head">
                            Net salary
                            <span class="sal-head-cap">Gross, EPF &amp; penalty</span>
                        </th>
                        <th rowspan="2">
                            Bank &amp; account
                            <span class="sal-head-cap">Payout details</span>
                        </th>
                        <th rowspan="2" style="text-align: center;" class="sal-sticky-r">
                            Actions
                            <span class="sal-head-cap">Modify &amp; profile</span>
                        </th>
                    </tr>
                    <tr class="sal-head-sub">
                        <th style="text-align: right;">
                            Overtime
                            <span class="sal-head-cap">hrs &times; rate</span>
                        </th>
                        <th style="text-align: right;">
                            Weekend
                            <span class="sal-head-cap">days &times; rate</span>
                        </th>
                        <th style="text-align: right;">
                            WFH
                            <span class="sal-head-cap">days &times; rate</span>
                        </th>
                        <th style="text-align: right;">
                            Night
                            <span class="sal-head-cap">days &times; rate</span>
                        </th>
                        <th style="text-align: right;">
                            Holiday Work
                            <span class="sal-head-cap">days &times; rate</span>
                        </th>
                        <th style="text-align: right;">
                            Adjustment
                            <span class="sal-head-cap">bonus / deduct</span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $formatWholeRate = static fn (float $rate): string => fmod($rate, 1.0) === 0.0
                            ? number_format($rate, 0)
                            : number_format($rate, 2);
                        $epfRateDisplay = (float) finance_setting('employee_epf_rate', 8);
                        $penaltyRateDisplay = (float) finance_setting('office_reduction_penalty_percent', 50);
                        $fallbackPeriodLabel = $selectedMonth
                            ? \Carbon\Carbon::parse($selectedMonth . '-01')->format('M Y') . ' net'
                            : 'Estimated net';
                    @endphp
                    @forelse($employees as $emp)
                        @php
                            $salary = $emp->salary;
                            $basic = (float) ($salary->basic_salary ?? 0);
                            $item = $payrollItems->get($emp->id);

                            $counts = $monthlyCounts[$emp->id] ?? [
                                'required_office_hours' => 0.0,
                                'actual_office_hours' => 0.0,
                                'shortfall_hours' => 0.0,
                                'is_office_time_reduced' => false,
                                'ot_hours' => 0.0,
                                'weekend_days' => 0.0,
                                'wfh_days' => 0.0,
                                'night_days' => 0.0,
                                'net_salary' => 0.0,
                                'gross_salary' => 0.0,
                                'epf_amount' => 0.0,
                            ];
                            $reqHours = (float) ($counts['required_office_hours'] ?? 0.0);
                            $actHours = (float) ($counts['actual_office_hours'] ?? 0.0);
                            $shortfall = (float) ($counts['shortfall_hours'] ?? 0.0);
                            $otCount = (float) ($counts['ot_hours'] ?? 0.0);
                            $weekendCount = (float) ($counts['weekend_days'] ?? 0.0);
                            $wfhCount = (float) ($counts['wfh_days'] ?? 0.0);
                            $nightCount = (float) ($counts['night_days'] ?? 0.0);
                            $holidayCount = (float) ($counts['holiday_days'] ?? 0.0);
                            $adjustmentAmount = (float) ($counts['adjustment_amount'] ?? 0.0);
                            $adjustmentCount = (int) ($counts['adjustment_count'] ?? 0);
                            $adjustmentItems = $counts['adjustment_items'] ?? [];

                            $otRate = (float) ($salary->ot_hourly_rate ?? $defaultOtRate);
                            $weekendRate = (float) ($salary->weekend_daily_rate ?? $defaultWeekendRate);
                            $wfhRate = (float) ($salary->wfh_daily_allowance ?? $defaultWfhRate);
                            $nightRate = (float) ($salary->overnight_hourly_rate ?? $defaultNightRate);
                            $holidayRateOverride = $employeeHolidayRates[$emp->id] ?? null;
                            $holidayRate = (float) ($holidayRateOverride ?? $defaultHolidayRate ?? 5000.00);
                            $calcHoliday = round($holidayCount * $holidayRate, 2);

                            $calcOt = (float) ($counts['calc_ot_amount'] ?? round($otCount * $otRate, 2));
                            $calcWeekend = (float) ($counts['calc_weekend_amount'] ?? round($weekendCount * $weekendRate, 2));
                            $calcWfh = (float) ($counts['calc_wfh_amount'] ?? round($wfhCount * $wfhRate, 2));
                            $calcNight = (float) ($counts['calc_night_amount'] ?? round($nightCount * $nightRate, 2));
                            $totalAddEarnings = (float) ($counts['total_additional_earnings'] ?? round($calcOt + $calcWeekend + $calcWfh + $calcNight, 2));
                            $officeDeduction = (float) ($counts['office_deduction_amount'] ?? ($shortfall > 0.05 && $totalAddEarnings > 0 ? round($totalAddEarnings * ($penaltyPercent / 100.0), 2) : 0.0));

                            if ($isFullMonth && $payrollItems->has($emp->id)) {
                                $pItem = $payrollItems->get($emp->id);
                                $finalTotalSalary = (float) $pItem->net_salary;
                                $grossSalary = (float) $pItem->gross_salary;
                                $epfAmount = (float) $pItem->employee_epf_amount;
                                $otherDeductions = (float) ($pItem->other_deductions ?? 0);
                                $monthLabel = $pItem->payroll ? Carbon\Carbon::parse($pItem->payroll->payroll_month)->format('M Y') : null;
                                $isPaid = $pItem->payment_status === 'paid' || ($pItem->payroll && $pItem->payroll->status === 'paid');
                            } else {
                                $finalTotalSalary = (float) ($counts['net_salary'] ?? 0.0);
                                $grossSalary = (float) ($counts['gross_salary'] ?? $basic);
                                $epfAmount = (float) ($counts['epf_amount'] ?? round($grossSalary * ($epfRate / 100.0), 2));
                                $otherDeductions = (float) ($counts['other_deductions'] ?? 0);
                                $monthLabel = null;
                                $isPaid = false;
                            }

                            $isEmpActive = ($emp->status === 'active') && ($salary ? (bool) $salary->is_active : true);
                            $initials = collect(explode(' ', trim((string) $emp->full_name)))
                                ->filter()
                                ->map(static fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                                ->take(2)
                                ->implode('');
                            $hoursPct = $reqHours > 0 ? min(100, max(0, round(($actHours / $reqHours) * 100, 1))) : 100;
                            $isBehindHours = $shortfall > 0.05;

                            $empPayload = [
                                'id' => $emp->id,
                                'name' => $emp->full_name,
                                'employee_id' => $emp->employee_id,
                                'job_position' => $emp->job_position,
                                'basic_salary' => (float) ($salary->basic_salary ?? 0),
                                'ot_hourly_rate' => $salary?->ot_hourly_rate !== null ? (float) $salary->ot_hourly_rate : null,
                                'weekend_daily_rate' => $salary?->weekend_daily_rate !== null ? (float) $salary->weekend_daily_rate : null,
                                'wfh_daily_allowance' => $salary?->wfh_daily_allowance !== null ? (float) $salary->wfh_daily_allowance : null,
                                'overnight_hourly_rate' => $salary?->overnight_hourly_rate !== null ? (float) $salary->overnight_hourly_rate : null,
                                'holiday_daily_rate' => $holidayRateOverride !== null ? (float) $holidayRateOverride : null,
                                'default_ot_rate' => $defaultOtRate,
                                'default_weekend_rate' => $defaultWeekendRate,
                                'default_wfh_rate' => $defaultWfhRate,
                                'default_night_rate' => $defaultNightRate,
                                'default_holiday_rate' => $defaultHolidayRate ?? 5000.00,
                                'ot_count' => $otCount,
                                'calc_ot' => $calcOt,
                                'weekend_count' => $weekendCount,
                                'calc_weekend' => $calcWeekend,
                                'wfh_count' => $wfhCount,
                                'calc_wfh' => $calcWfh,
                                'night_count' => $nightCount,
                                'calc_night' => $calcNight,
                                'holiday_count' => $holidayCount,
                                'calc_holiday' => $calcHoliday,
                                'req_hours' => $reqHours,
                                'act_hours' => $actHours,
                                'shortfall_hours' => $shortfall,
                                'total_additional_earnings' => $totalAddEarnings,
                                'office_deduction_amount' => $officeDeduction,
                                'gross_salary' => $grossSalary,
                                'epf_amount' => $epfAmount,
                                'net_salary' => $finalTotalSalary,
                                'modify_url' => route('admin.finance.salaries.modify', $emp),
                                'edit_url' => route('admin.finance.salaries.edit', $emp),
                            ];
                        @endphp
                        <tr class="no-hover sal-row">
                            <td class="sal-sticky-l">
                                <div class="sal-emp">
                                    <span class="sal-avatar" aria-hidden="true">{{ $initials ?: '?' }}</span>
                                    <div>
                                        <div class="sal-emp-top">
                                            <span class="sal-emp-name">{{ $emp->full_name }}</span>
                                            <span class="sal-pill {{ $isEmpActive ? 'sal-pill-active' : 'sal-pill-inactive' }}">
                                                {{ $isEmpActive ? 'Active' : 'Inactive' }}
                                            </span>
                                        </div>
                                        <div class="sal-emp-sub">{{ $emp->employee_id }} &middot; {{ $emp->job_position }}</div>
                                    </div>
                                </div>
                            </td>
                            <td style="text-align: right;">
                                <button type="button"
                                        @click="openModifyModal(@js($empPayload))"
                                        class="sal-basic-btn"
                                        title="Click to modify salary for {{ $emp->full_name }}"
                                        aria-label="Modify basic salary for {{ $emp->full_name }}">
                                    <span>{{ money((float) ($salary->basic_salary ?? 0)) }}</span>
                                    <svg class="sal-pencil" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                    </svg>
                                </button>
                            </td>
                            <td>
                                <div class="sal-hours-top">{{ number_format($actHours, 1) }} h of {{ number_format($reqHours, 1) }} h</div>
                                <div class="sal-bar-track" aria-hidden="true">
                                    <div class="sal-bar-fill {{ $isBehindHours ? 'sal-bar-short' : 'sal-bar-ok' }}" style="width: {{ $hoursPct }}%;"></div>
                                </div>
                                @if($isBehindHours)
                                    <div class="sal-hours-note sal-hours-note-short">Short by {{ number_format($shortfall, 1) }} h</div>
                                @else
                                    <div class="sal-hours-note sal-hours-note-ok">Requirement met</div>
                                @endif
                            </td>
                            <td style="text-align: right;">
                                <div class="sal-earn-amt sal-c-indigo {{ $calcOt <= 0 ? 'sal-is-zero' : '' }}">{{ money($calcOt) }}</div>
                                <div class="sal-earn-sub">{{ number_format($otCount, 1) }} h &times; {{ $formatWholeRate($otRate) }}/hr</div>
                            </td>
                            <td style="text-align: right;">
                                <div class="sal-earn-amt sal-c-amber {{ $calcWeekend <= 0 ? 'sal-is-zero' : '' }}">{{ money($calcWeekend) }}</div>
                                <div class="sal-earn-sub">{{ (int) $weekendCount }} d &times; {{ $formatWholeRate($weekendRate) }}/day</div>
                            </td>
                            <td style="text-align: right;">
                                <div class="sal-earn-amt sal-c-sky {{ $calcWfh <= 0 ? 'sal-is-zero' : '' }}">{{ money($calcWfh) }}</div>
                                <div class="sal-earn-sub">{{ (int) $wfhCount }} d &times; {{ $formatWholeRate($wfhRate) }}/day</div>
                            </td>
                            <td style="text-align: right;">
                                <div class="sal-earn-amt sal-c-purple {{ $calcNight <= 0 ? 'sal-is-zero' : '' }}">{{ money($calcNight) }}</div>
                                <div class="sal-earn-sub">{{ (int) $nightCount }} d &times; {{ $formatWholeRate($nightRate) }}/day</div>
                            </td>
                            <td style="text-align: right;">
                                <div class="sal-earn-amt sal-c-amber {{ $calcHoliday <= 0 ? 'sal-is-zero' : '' }}">
                                    {{ money($calcHoliday) }}
                                </div>
                                <div class="sal-earn-sub">{{ (int) $holidayCount }} d &times; {{ $formatWholeRate($holidayRate) }}/day</div>
                            </td>
                            <td style="text-align: right;">
                                <div class="sal-earn-amt {{ $adjustmentAmount > 0 ? 'text-emerald-600 dark:text-emerald-400' : ($adjustmentAmount < 0 ? 'text-rose-600 dark:text-rose-400' : 'sal-is-zero') }}">
                                    {{ $adjustmentAmount > 0 ? '+' : ($adjustmentAmount < 0 ? '−' : '') }}{{ money(abs($adjustmentAmount)) }}
                                </div>
                                @if(!empty($adjustmentItems))
                                    <div class="mt-1 space-y-0.5 text-[10px] leading-tight">
                                        @foreach($adjustmentItems as $adjItem)
                                            @php $adjSigned = (float) ($adjItem['signed_amount'] ?? 0); @endphp
                                            <div class="flex items-center justify-end gap-1.5" title="{{ $adjItem['reason'] ?? '' }}">
                                                <span class="text-slate-500 dark:text-[#9DB1BB]">{{ $adjItem['label'] ?? 'Adj' }}</span>
                                                <span class="font-bold {{ $adjSigned >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                                    {{ $adjSigned >= 0 ? '+' : '−' }}{{ money(abs($adjSigned)) }}
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="sal-earn-sub">{{ $adjustmentCount }} {{ $adjustmentCount === 1 ? 'entry' : 'entries' }}</div>
                                @endif
                            </td>
                            <td style="text-align: right;" class="sal-net-cell">
                                <div class="sal-net-amt">{{ money($finalTotalSalary) }}</div>
                                <div class="sal-net-cap">{{ $monthLabel ? $monthLabel . ' net' : $fallbackPeriodLabel }}</div>
                                <div class="sal-net-list">
                                    <div class="sal-net-kv">
                                        <span>Gross</span>
                                        <strong>{{ money($grossSalary) }}</strong>
                                    </div>
                                    <div class="sal-net-kv is-epf">
                                        <span>EPF ({{ $epfRateDisplay }}%)</span>
                                        <strong>&minus;{{ money($epfAmount) }}</strong>
                                    </div>
                                    @if(($otherDeductions ?? 0) > 0)
                                        <div class="sal-net-kv is-epf">
                                            <span>Deductions</span>
                                            <strong>&minus;{{ money($otherDeductions) }}</strong>
                                        </div>
                                    @endif
                                </div>
                                @if(!empty($counts['is_office_time_reduced']) && $officeDeduction > 0)
                                    <span class="sal-penalty-pill" title="{{ $penaltyRateDisplay }}% shortfall penalty applied to additional earnings">
                                        Shortfall &minus;{{ money($officeDeduction) }}
                                    </span>
                                @endif
                            </td>
                            <td>
                                <div class="sal-bank-name">{{ $salary->bank_name ?? 'Not set' }}</div>
                                <div class="sal-bank-acc">{{ $salary->account_number ?? 'No account #' }}</div>
                            </td>
                            <td style="text-align: center;" class="sal-sticky-r">
                                <div class="sal-actions">
                                    <button type="button"
                                            @click="openModifyModal(@js($empPayload))"
                                            class="sal-btn-modify"
                                            title="Modify salary &amp; rates for {{ $emp->full_name }}">
                                        Modify
                                    </button>
                                    <a href="{{ route('admin.finance.salaries.edit', $emp) }}"
                                       class="sal-btn-profile"
                                       title="Full Profile &amp; Bank Details"
                                       aria-label="Open full salary profile for {{ $emp->full_name }}">
                                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        </svg>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr class="no-hover">
                            <td colspan="12" class="sal-empty">No employees found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($employees->hasPages())
            <div class="sal-pagination">
                {{ $employees->links() }}
            </div>
        @endif
    </div>

    <!-- Fast Modify Salary Modal -->
    <div x-show="modifyModalOpen" 
         x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto" 
         aria-labelledby="modify-salary-title" 
         role="dialog" 
         aria-modal="true"
         style="display: none;">
        
        <!-- Backdrop -->
        <div x-show="modifyModalOpen" 
             x-transition:enter="ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" 
             @click="modifyModalOpen = false"></div>

        <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
            <div x-show="modifyModalOpen" 
                 x-transition:enter="ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 class="relative transform overflow-hidden rounded-3xl bg-[#12202b] text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-2xl border border-[rgba(255,255,255,0.12)]">
                
                <!-- Modal Header -->
                <div class="bg-[#0f1b24] text-white px-6 py-5 flex items-center justify-between border-b border-[rgba(255,255,255,0.08)]">
                    <div class="flex items-center gap-3">
                        <span class="p-2.5 rounded-2xl bg-[#E4262A] text-white shadow-md shadow-[#E4262A]/30">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </span>
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-[10px] font-black uppercase tracking-wider bg-white/10 text-white px-2 py-0.5 rounded-md">Super Admin Feature</span>
                                <span class="text-[11px] text-[#A9C4D5] font-mono" x-text="'Period: ' + (activeMonth || 'Current')"></span>
                            </div>
                            <h3 class="text-base font-black text-white mt-0.5 tracking-tight" id="modify-salary-title">
                                Modify Salary & Rates &bull; <span class="text-[#ff6b6e]" x-text="emp?.name"></span>
                            </h3>
                            <p class="text-xs text-[#9DB1BB] font-medium" x-text="(emp?.employee_id || '') + ' • ' + (emp?.job_position || '')"></p>
                        </div>
                    </div>
                    <button type="button" @click="modifyModalOpen = false" class="text-slate-400 hover:text-white p-2 rounded-xl hover:bg-white/10 transition-colors cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <!-- Form -->
                <form :action="emp?.modify_url" method="POST" class="p-6 space-y-5">
                    @csrf
                    <input type="hidden" name="month" :value="formData.month">

                    <!-- Section 1: Base Salary & Rates -->
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-black uppercase tracking-wider text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-[#E4262A]"></span>
                                <span>Individual Compensation Profile</span>
                            </span>
                            <span class="text-[10px] font-bold text-[#718794]">Blank fields inherit company defaults</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 bg-[#0f1b24] p-4 rounded-2xl border border-[rgba(255,255,255,0.08)]">
                            <!-- Monthly Basic Salary -->
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-black text-[#A9C4D5] mb-1">
                                    Monthly Basic Salary ({{ finance_currency_code() }}) <span class="text-[#E4262A]">*</span>
                                </label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-xs font-bold text-[#718794]">{{ finance_currency_symbol() }}</span>
                                    <input type="number" 
                                           step="0.01" 
                                           name="basic_salary" 
                                           x-model="formData.basic_salary" 
                                           required 
                                           class="w-full pl-9 pr-3 py-2 text-sm font-black text-white bg-[#0b141b] border border-[rgba(255,255,255,0.12)] rounded-xl focus:border-[#E4262A] shadow-2xs">
                                </div>
                                <p class="text-[10px] text-[#718794] font-medium mt-1">100% Protected base salary. Cannot be reduced by office attendance shortfall.</p>
                            </div>

                            <!-- Overtime Rate -->
                            <div>
                                <label class="block text-[11px] font-bold text-[#A9C4D5] mb-1">Overtime Hourly Rate ({{ finance_currency_code() }})</label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-xs font-bold text-[#718794]">{{ finance_currency_symbol() }}</span>
                                    <input type="number" 
                                           step="0.01" 
                                           name="ot_hourly_rate" 
                                           x-model="formData.ot_hourly_rate" 
                                           :placeholder="'Default: ' + '{{ finance_currency_symbol() }} ' + (emp?.default_ot_rate || '{{ finance_money(finance_setting('default_ot_hourly_rate', 650), showSymbol: false) }}')"
                                           class="w-full pl-8 pr-2.5 py-1.5 text-xs font-bold text-white bg-[#0b141b] border border-[rgba(255,255,255,0.12)] rounded-xl focus:border-indigo-400 shadow-2xs placeholder-[#64748b]">
                                </div>
                            </div>

                            <!-- Weekend Rate -->
                            <div>
                                <label class="block text-[11px] font-bold text-[#A9C4D5] mb-1">Weekend Work Daily Rate ({{ finance_currency_code() }})</label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-xs font-bold text-[#718794]">{{ finance_currency_symbol() }}</span>
                                    <input type="number" 
                                           step="0.01" 
                                           name="weekend_daily_rate" 
                                           x-model="formData.weekend_daily_rate" 
                                           :placeholder="'Default: ' + '{{ finance_currency_symbol() }} ' + (emp?.default_weekend_rate || '{{ finance_money(finance_setting('default_weekend_daily_rate', 5000), showSymbol: false) }}')"
                                           class="w-full pl-8 pr-2.5 py-1.5 text-xs font-bold text-white bg-[#0b141b] border border-[rgba(255,255,255,0.12)] rounded-xl focus:border-indigo-400 shadow-2xs placeholder-[#64748b]">
                                </div>
                            </div>

                            <!-- WFH Allowance -->
                            <div>
                                <label class="block text-[11px] font-bold text-[#A9C4D5] mb-1">WFH Daily Allowance ({{ finance_currency_code() }})</label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-xs font-bold text-[#718794]">{{ finance_currency_symbol() }}</span>
                                    <input type="number" 
                                           step="0.01" 
                                           name="wfh_daily_allowance" 
                                           x-model="formData.wfh_daily_allowance" 
                                           :placeholder="'Default: ' + '{{ finance_currency_symbol() }} ' + (emp?.default_wfh_rate || '{{ finance_money(finance_setting('default_wfh_daily_allowance', 2000), showSymbol: false) }}')"
                                           class="w-full pl-8 pr-2.5 py-1.5 text-xs font-bold text-white bg-[#0b141b] border border-[rgba(255,255,255,0.12)] rounded-xl focus:border-indigo-400 shadow-2xs placeholder-[#64748b]">
                                </div>
                            </div>

                            <!-- Night Daily Rate -->
                            <div>
                                <label class="block text-[11px] font-bold text-[#A9C4D5] mb-1">Night Work Daily Rate ({{ finance_currency_code() }})</label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-xs font-bold text-[#718794]">{{ finance_currency_symbol() }}</span>
                                    <input type="number" 
                                           step="0.01" 
                                           name="overnight_hourly_rate" 
                                           x-model="formData.overnight_hourly_rate" 
                                           :placeholder="'Default: ' + '{{ finance_currency_symbol() }} ' + (emp?.default_night_rate || '{{ finance_money(finance_setting('default_overnight_hourly_rate', 750), showSymbol: false) }}')"
                                           class="w-full pl-8 pr-2.5 py-1.5 text-xs font-bold text-white bg-[#0b141b] border border-[rgba(255,255,255,0.12)] rounded-xl focus:border-indigo-400 shadow-2xs placeholder-[#64748b]">
                                </div>
                            </div>

                            <!-- Holiday Work Daily Rate -->
                            <div class="sm:col-span-2">
                                <label class="block text-[11px] font-bold text-[#A9C4D5] mb-1">Holiday Work Daily Rate ({{ finance_currency_code() }})</label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-xs font-bold text-[#718794]">{{ finance_currency_symbol() }}</span>
                                    <input type="number"
                                           step="0.01"
                                           name="holiday_daily_rate"
                                           x-model="formData.holiday_daily_rate"
                                           :placeholder="'Default: ' + '{{ finance_currency_symbol() }} ' + (emp?.default_holiday_rate || '{{ finance_money(finance_setting('default_holiday_daily_rate', 5000), showSymbol: false) }}')"
                                           class="w-full pl-8 pr-2.5 py-1.5 text-xs font-bold text-white bg-[#0b141b] border border-[rgba(255,255,255,0.12)] rounded-xl focus:border-amber-400 shadow-2xs placeholder-[#64748b]">
                                </div>
                            </div>

                            <!-- Revision Reason -->
                            <div class="sm:col-span-2">
                                <label class="block text-[11px] font-bold text-[#A9C4D5] mb-1">Reason for Salary Modification (Optional)</label>
                                <input type="text" 
                                       name="revision_reason" 
                                       x-model="formData.revision_reason" 
                                       placeholder="e.g. Individual rate revision approved by Super Admin"
                                       class="w-full px-3 py-1.5 text-xs font-semibold text-white bg-[#0b141b] border border-[rgba(255,255,255,0.12)] rounded-xl focus:border-indigo-400 shadow-2xs placeholder-[#64748b]">
                            </div>
                        </div>
                    </div>

                    <!-- Section 2: One-Off Monthly Adjustment (Optional) -->
                    <div class="border-t border-[rgba(255,255,255,0.08)] pt-4">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-black uppercase tracking-wider text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                                <span>One-Off Monthly Adjustment (Optional)</span>
                            </span>
                            <span class="text-[10px] font-bold bg-indigo-50 text-indigo-700 border-indigo-200 dark:text-indigo-300 dark:bg-indigo-950/60 px-2 py-0.5 rounded-md border dark:border-indigo-800" x-text="activeMonth || 'Current Month'"></span>
                        </div>

                        <div class="bg-[#0f1b24] p-4 rounded-2xl border border-[rgba(255,255,255,0.08)] space-y-3">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-[11px] font-bold text-[#A9C4D5] mb-1">Adjustment Type</label>
                                    <select name="adjustment_type" 
                                            x-model="formData.adjustment_type" 
                                            class="w-full px-2.5 py-1.5 text-xs font-bold text-white bg-[#0b141b] border border-[rgba(255,255,255,0.12)] rounded-xl focus:border-indigo-400 shadow-2xs">
                                        <option value="none">None (No Adjustment)</option>
                                        <option value="bonus">Performance Bonus (+)</option>
                                        <option value="allowance">Special Allowance (+)</option>
                                        <option value="deduction">Manual Deduction (-)</option>
                                        <option value="ot">OT Adjustment (+/-)</option>
                                    </select>
                                </div>

                                <div x-show="formData.adjustment_type !== 'none'">
                                    <label class="block text-[11px] font-bold text-[#A9C4D5] mb-1">Adjustment Amount ({{ finance_currency_code() }})</label>
                                    <div class="relative">
                                        <span class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-xs font-bold text-[#718794]">{{ finance_currency_symbol() }}</span>
                                        <input type="number" 
                                               step="0.01" 
                                               name="adjustment_amount" 
                                               x-model="formData.adjustment_amount" 
                                               placeholder="0.00"
                                               class="w-full pl-8 pr-2.5 py-1.5 text-xs font-black text-white bg-[#0b141b] border border-[rgba(255,255,255,0.12)] rounded-xl focus:border-indigo-400 shadow-2xs placeholder-[#64748b]">
                                    </div>
                                </div>

                                <div x-show="formData.adjustment_type !== 'none'" class="sm:col-span-1">
                                    <label class="block text-[11px] font-bold text-[#A9C4D5] mb-1">Adjustment Note / Reason</label>
                                    <input type="text" 
                                           name="adjustment_reason" 
                                           x-model="formData.adjustment_reason" 
                                           placeholder="e.g. Spot reward"
                                           class="w-full px-2.5 py-1.5 text-xs font-semibold text-white bg-[#0b141b] border border-[rgba(255,255,255,0.12)] rounded-xl focus:border-indigo-400 shadow-2xs placeholder-[#64748b]">
                                </div>
                            </div>
                            <p class="text-[10px] text-[#718794]">Apply a performance bonus, special allowance, or authorized deduction specifically to this month's calculation without modifying base contract terms.</p>
                        </div>
                    </div>

                    <!-- Section 3: Live Calculation Breakdown -->
                    <div class="bg-[#0b141b] text-white rounded-2xl p-4 space-y-2.5 border border-[rgba(255,255,255,0.08)]">
                        <div class="flex items-center justify-between border-b border-[rgba(255,255,255,0.08)] pb-2">
                            <span class="text-xs font-black uppercase tracking-wider text-[#A9C4D5]">Period Calculation Breakdown</span>
                            <span class="text-[10px] font-bold bg-emerald-50 text-emerald-700 border-emerald-200 dark:text-emerald-400 dark:bg-emerald-950/60 px-2 py-0.5 rounded border dark:border-emerald-800">Live Breakdown</span>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 text-xs">
                            <div>
                                <span class="text-[10px] text-[#718794] block">Basic Salary</span>
                                <span class="font-bold text-white">{{ finance_currency_symbol() }} <span x-text="Number(emp?.basic_salary || 0).toLocaleString('en-US', {minimumFractionDigits: {{ finance_currency_decimals() }}, maximumFractionDigits: {{ finance_currency_decimals() }}})"></span></span>
                            </div>
                            <div>
                                <span class="text-[10px] text-[#718794] block">OT Earnings (<span x-text="emp?.ot_count || 0"></span> hrs)</span>
                                <span class="font-bold text-indigo-700 dark:text-indigo-300">{{ finance_currency_symbol() }} <span x-text="Number(emp?.calc_ot || 0).toLocaleString('en-US', {minimumFractionDigits: {{ finance_currency_decimals() }}, maximumFractionDigits: {{ finance_currency_decimals() }}})"></span></span>
                            </div>
                            <div>
                                <span class="text-[10px] text-[#718794] block">Weekend Earnings (<span x-text="emp?.weekend_count || 0"></span> days)</span>
                                <span class="font-bold text-amber-700 dark:text-amber-300">{{ finance_currency_symbol() }} <span x-text="Number(emp?.calc_weekend || 0).toLocaleString('en-US', {minimumFractionDigits: {{ finance_currency_decimals() }}, maximumFractionDigits: {{ finance_currency_decimals() }}})"></span></span>
                            </div>
                            <div>
                                <span class="text-[10px] text-[#718794] block">Remote / WFH (<span x-text="emp?.wfh_count || 0"></span> days)</span>
                                <span class="font-bold text-sky-700 dark:text-sky-300">{{ finance_currency_symbol() }} <span x-text="Number(emp?.calc_wfh || 0).toLocaleString('en-US', {minimumFractionDigits: {{ finance_currency_decimals() }}, maximumFractionDigits: {{ finance_currency_decimals() }}})"></span></span>
                            </div>
                            <div>
                                <span class="text-[10px] text-[#718794] block">Night Earnings (<span x-text="emp?.night_count || 0"></span> days)</span>
                                <span class="font-bold text-purple-700 dark:text-purple-300">{{ finance_currency_symbol() }} <span x-text="Number(emp?.calc_night || 0).toLocaleString('en-US', {minimumFractionDigits: {{ finance_currency_decimals() }}, maximumFractionDigits: {{ finance_currency_decimals() }}})"></span></span>
                            </div>
                            <div>
                                <span class="text-[10px] text-[#718794] block">Holiday Work (<span x-text="emp?.holiday_count || 0"></span> days)</span>
                                <span class="font-bold text-amber-700 dark:text-amber-300">{{ finance_currency_symbol() }} <span x-text="Number(emp?.calc_holiday || 0).toLocaleString('en-US', {minimumFractionDigits: {{ finance_currency_decimals() }}, maximumFractionDigits: {{ finance_currency_decimals() }}})"></span></span>
                            </div>
                            <div>
                                <span class="text-[10px] text-[#718794] block">Total Additional Earnings</span>
                                <span class="font-bold text-white">{{ finance_currency_symbol() }} <span x-text="Number(emp?.total_additional_earnings || 0).toLocaleString('en-US', {minimumFractionDigits: {{ finance_currency_decimals() }}, maximumFractionDigits: {{ finance_currency_decimals() }}})"></span></span>
                            </div>
                            <div x-show="Number(emp?.office_deduction_amount || 0) > 0" class="col-span-2 sm:col-span-3 bg-rose-50 border-rose-200 text-rose-700 dark:bg-rose-950/40 p-2 rounded-xl border dark:border-rose-900/60 flex items-center justify-between dark:text-rose-300">
                                <span>{{ (float) finance_setting('office_reduction_penalty_percent', 50) }}% Office Shortfall Penalty applied to additional earnings:</span>
                                <span class="font-black">- {{ finance_currency_symbol() }} <span x-text="Number(emp?.office_deduction_amount || 0).toLocaleString('en-US', {minimumFractionDigits: {{ finance_currency_decimals() }}, maximumFractionDigits: {{ finance_currency_decimals() }}})"></span></span>
                            </div>
                        </div>
                        <div class="border-t border-[rgba(255,255,255,0.08)] pt-2 flex flex-wrap items-center justify-between gap-2 text-xs font-black">
                            <span class="text-[#A9C4D5]">Gross: {{ finance_currency_symbol() }} <span x-text="Number(emp?.gross_salary || 0).toLocaleString('en-US', {minimumFractionDigits: {{ finance_currency_decimals() }}, maximumFractionDigits: {{ finance_currency_decimals() }}})"></span></span>
                            <span class="text-rose-700 dark:text-rose-400">EPF ({{ (float) finance_setting('employee_epf_rate', 8) }}%): -{{ finance_currency_symbol() }} <span x-text="Number(emp?.epf_amount || 0).toLocaleString('en-US', {minimumFractionDigits: {{ finance_currency_decimals() }}, maximumFractionDigits: {{ finance_currency_decimals() }}})"></span></span>
                            <span class="text-emerald-700 dark:text-emerald-400 text-sm">Final Net: {{ finance_currency_symbol() }} <span x-text="Number(emp?.net_salary || 0).toLocaleString('en-US', {minimumFractionDigits: {{ finance_currency_decimals() }}, maximumFractionDigits: {{ finance_currency_decimals() }}})"></span></span>
                        </div>
                    </div>

                    <!-- Instant Recalculation Notice -->
                    <div class="p-3 rounded-xl bg-amber-50 border-amber-200 text-amber-800 dark:bg-amber-950/40 border dark:border-amber-800/60 dark:text-amber-200 flex items-center gap-2 text-xs">
                        <svg class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                        <span><strong>Instant Recalculation:</strong> Saving will immediately update this employee's salary profile and recalculate the payroll table for <strong><span x-text="activeMonth || 'the active month'"></span></strong>.</span>
                    </div>

                    <!-- Modal Actions -->
                    <div class="flex items-center justify-between pt-2 border-t border-[rgba(255,255,255,0.08)]">
                        <a :href="emp?.edit_url" class="text-xs font-bold text-teal-400 hover:text-teal-300 hover:underline flex items-center gap-1">
                            <span>Open Full Banking & Revisions Profile</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        </a>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="modifyModalOpen = false" class="px-4 py-2 rounded-xl text-xs font-bold bg-[#203E4D] hover:bg-[#203E4D]/80 text-[#A9C4D5] hover:text-white transition-colors cursor-pointer">
                                Cancel
                            </button>
                            <button type="submit" class="px-5 py-2 rounded-xl text-xs font-black bg-[#E4262A] hover:bg-[#C91F23] text-white shadow-md shadow-[#E4262A]/25 transition-all cursor-pointer flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <span>Save & Recalculate</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    </div>
    </div>
</x-app-layout>
