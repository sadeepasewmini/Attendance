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
            <a href="{{ route('admin.finance.salaries.export', ['range' => $range, 'start_date' => $startDateStr, 'end_date' => $endDateStr, 'month' => $selectedMonth, 'search' => request('search')]) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-white text-slate-900 hover:bg-slate-50 transition-colors shadow-2xs">
                <x-icon name="download" class="w-3.5 h-3.5 text-[#E4262A]" />
                <span>Export Salaries (CSV)</span>
            </a>
        </x-slot:actions>
    </x-page-banner>

    <!-- Filters & Date Range Bar -->
    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-sm flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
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
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by employee name or ID..." class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 py-2.5 px-3 focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A]">
            </div>
            <button type="submit" class="px-3.5 py-2.5 rounded-xl text-xs font-bold bg-[#E4262A] text-white hover:bg-[#C91F23] transition-colors shadow-2xs cursor-pointer">
                Search
            </button>
            @if(request()->filled('search'))
                <a href="{{ route('admin.finance.salaries.index', array_filter(['range' => request('range'), 'start_date' => request('start_date'), 'end_date' => request('end_date'), 'month' => request('month')])) }}" class="px-3 py-2.5 rounded-xl text-xs font-semibold text-slate-500 hover:bg-slate-100 transition-colors">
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
                        class="flex items-center justify-between gap-2 sm:gap-3 px-3 sm:px-4 py-2.5 bg-white hover:bg-slate-50 text-slate-900 rounded-2xl border border-slate-200/90 shadow-md shadow-black/5 transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 cursor-pointer w-full sm:w-[320px] max-w-full group"
                        :class="open ? 'ring-2 ring-indigo-500 border-indigo-500' : ''">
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
                     class="absolute left-0 sm:left-auto right-0 mt-2 w-full sm:w-[320px] max-w-full bg-white rounded-2xl shadow-2xl border border-slate-200/90 p-2 text-slate-800 z-50 overflow-hidden divide-y divide-slate-100"
                     style="display: none;">
                    
                    <div class="px-3 py-2 flex items-center justify-between text-slate-400">
                        <span class="text-[10px] font-black uppercase tracking-wider text-slate-400">Date Range Filter</span>
                        <span class="text-[10px] text-indigo-600 font-bold" x-text="options.find(o => o.key === selectedRange)?.label || '{{ $rangeLabel }}'"></span>
                    </div>

                    <!-- Presets list -->
                    <div class="py-1 space-y-0.5">
                        <template x-for="opt in options" :key="opt.key">
                            <button type="button" 
                                    @click="selectOption(opt.key)" 
                                    :class="selectedRange === opt.key 
                                        ? 'bg-indigo-50 text-indigo-700 font-black border-l-4 border-indigo-600 pl-2.5' 
                                        : 'text-slate-700 hover:bg-slate-50 hover:text-slate-900 font-medium'"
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

                    <!-- Custom Date Range Pickers -->
                    <div x-show="isCustom || selectedRange === 'custom'" class="pt-3 pb-1 px-2.5 space-y-3 bg-slate-50/70 rounded-xl mt-1">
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
                        <div class="flex items-center justify-end gap-2 pt-1 border-t border-slate-200/80">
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

            <!-- Total count badge -->
            <div class="text-xs font-bold text-slate-500 whitespace-nowrap hidden sm:block">
                <span>Total: <strong class="text-slate-800">{{ $employees->total() }} Profiles</strong></span>
            </div>
        </div>
    </div>

    <!-- Salary Profiles Table -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden p-5 space-y-3">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50 text-slate-600 text-[11px] font-black uppercase tracking-wider">
                        <th class="py-3 px-4">Employee</th>
                        <th class="py-3 px-4 text-right">Basic Salary (LKR)</th>
                        <th class="py-3 px-4 text-center">
                            <div>OFFICE HOURS</div>
                            <div class="text-[9px] font-bold text-slate-400 normal-case tracking-normal">Mon–Fri 9:00 AM – 5:00 PM (REQ / ACT / SHORT)</div>
                        </th>
                        <th class="py-3 px-4 text-right">
                            <div>OT Rate (hr)</div>
                            <div class="text-[9px] font-bold text-slate-400 normal-case tracking-normal">Rate &bull; Worked Count &bull; Earning</div>
                        </th>
                        <th class="py-3 px-4 text-right">
                            <div>Weekend (day)</div>
                            <div class="text-[9px] font-bold text-slate-400 normal-case tracking-normal">Rate &bull; Worked Count &bull; Earning</div>
                        </th>
                        <th class="py-3 px-4 text-right">
                            <div>WFH (day)</div>
                            <div class="text-[9px] font-bold text-slate-400 normal-case tracking-normal">Rate &bull; Worked Count &bull; Earning</div>
                        </th>
                        <th class="py-3 px-4 text-right">
                            <div>Night (day)</div>
                            <div class="text-[9px] font-bold text-slate-400 normal-case tracking-normal">Rate &bull; Worked Count &bull; Earning</div>
                        </th>
                        <th class="py-3 px-4 text-right bg-emerald-50/70 text-emerald-950 font-black">
                            <div>Final Total Salary (LKR)</div>
                            <div class="text-[9px] font-bold text-emerald-800 normal-case tracking-normal">Gross &bull; EPF (8%) &bull; Net</div>
                        </th>
                        <th class="py-3 px-4">Bank & Account</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-center">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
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

                            $otRate = (float) ($salary->ot_hourly_rate ?? $defaultOtRate);
                            $weekendRate = (float) ($salary->weekend_daily_rate ?? $defaultWeekendRate);
                            $wfhRate = (float) ($salary->wfh_daily_allowance ?? $defaultWfhRate);
                            $nightRate = (float) ($salary->overnight_hourly_rate ?? $defaultNightRate);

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
                                $monthLabel = $pItem->payroll ? Carbon\Carbon::parse($pItem->payroll->payroll_month)->format('M Y') : null;
                                $isPaid = $pItem->payment_status === 'paid' || ($pItem->payroll && $pItem->payroll->status === 'paid');
                            } else {
                                $finalTotalSalary = (float) ($counts['net_salary'] ?? 0.0);
                                $grossSalary = (float) ($counts['gross_salary'] ?? $basic);
                                $epfAmount = (float) ($counts['epf_amount'] ?? round($grossSalary * ($epfRate / 100.0), 2));
                                $monthLabel = null;
                                $isPaid = false;
                            }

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
                                'default_ot_rate' => $defaultOtRate,
                                'default_weekend_rate' => $defaultWeekendRate,
                                'default_wfh_rate' => $defaultWfhRate,
                                'default_night_rate' => $defaultNightRate,
                                'ot_count' => $otCount,
                                'calc_ot' => $calcOt,
                                'weekend_count' => $weekendCount,
                                'calc_weekend' => $calcWeekend,
                                'wfh_count' => $wfhCount,
                                'calc_wfh' => $calcWfh,
                                'night_count' => $nightCount,
                                'calc_night' => $calcNight,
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
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3 px-4">
                                <div class="font-bold text-slate-900">{{ $emp->full_name }}</div>
                                <div class="text-[10px] text-slate-400 font-bold">{{ $emp->employee_id }} &bull; {{ $emp->job_position }}</div>
                            </td>
                            <td class="py-3 px-4 text-right">
                                <button type="button" 
                                        @click="openModifyModal(@js($empPayload))"
                                        class="text-right font-black text-slate-900 hover:text-[#E4262A] transition-colors cursor-pointer group inline-flex items-center justify-end gap-1"
                                        title="Click to modify salary for {{ $emp->full_name }}">
                                    <span>Rs. {{ number_format((float) ($salary->basic_salary ?? 0), 2) }}</span>
                                    <svg class="w-3 h-3 text-slate-400 opacity-0 group-hover:opacity-100 transition-opacity shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                </button>
                            </td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <div class="font-bold text-slate-800 text-xs">
                                    {{ number_format($reqHours, 1) }} / {{ number_format($actHours, 1) }}h
                                </div>
                                @if($shortfall > 0.05)
                                    <div class="text-[11px] font-black text-[#E4262A] mt-0.5">
                                        Shortfall: {{ number_format($shortfall, 1) }}h
                                    </div>
                                @else
                                    <div class="text-[11px] font-bold text-emerald-600 mt-0.5">
                                        Requirement Met
                                    </div>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-right">
                                <div class="font-bold text-slate-800 text-[11px]">
                                    Rs. {{ number_format($otRate, 2) }} <span class="text-[9px] text-slate-400 font-normal">/hr</span>
                                </div>
                                <div class="mt-0.5">
                                    @if($otCount > 0)
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-black bg-indigo-50 text-indigo-700 border border-indigo-200">
                                            {{ number_format($otCount, 1) }} hrs
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-400">
                                            0.0 hrs
                                        </span>
                                    @endif
                                </div>
                                <div class="text-[10px] font-bold {{ $calcOt > 0 ? 'text-indigo-600' : 'text-slate-400' }} mt-0.5 font-mono">
                                    = Rs. {{ number_format($calcOt, 2) }}
                                </div>
                            </td>
                            <td class="py-3 px-4 text-right">
                                <div class="font-bold text-slate-800 text-[11px]">
                                    Rs. {{ number_format($weekendRate, 2) }} <span class="text-[9px] text-slate-400 font-normal">/day</span>
                                </div>
                                <div class="mt-0.5">
                                    @if($weekendCount > 0)
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-black bg-amber-50 text-amber-700 border border-amber-200">
                                            {{ (int) $weekendCount }} {{ (int) $weekendCount === 1 ? 'day' : 'days' }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-400">
                                            0 days
                                        </span>
                                    @endif
                                </div>
                                <div class="text-[10px] font-bold {{ $calcWeekend > 0 ? 'text-amber-700' : 'text-slate-400' }} mt-0.5 font-mono">
                                    = Rs. {{ number_format($calcWeekend, 2) }}
                                </div>
                            </td>
                            <td class="py-3 px-4 text-right">
                                <div class="font-bold text-slate-800 text-[11px]">
                                    Rs. {{ number_format($wfhRate, 2) }} <span class="text-[9px] text-slate-400 font-normal">/day</span>
                                </div>
                                <div class="mt-0.5">
                                    @if($wfhCount > 0)
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-black bg-sky-50 text-sky-700 border border-sky-200">
                                            {{ (int) $wfhCount }} {{ (int) $wfhCount === 1 ? 'day' : 'days' }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-400">
                                            0 days
                                        </span>
                                    @endif
                                </div>
                                <div class="text-[10px] font-bold {{ $calcWfh > 0 ? 'text-sky-700' : 'text-slate-400' }} mt-0.5 font-mono">
                                    = Rs. {{ number_format($calcWfh, 2) }}
                                </div>
                            </td>
                            <td class="py-3 px-4 text-right">
                                <div class="font-bold text-slate-800 text-[11px]">
                                    Rs. {{ number_format($nightRate, 2) }} <span class="text-[9px] text-slate-400 font-normal">/day</span>
                                </div>
                                <div class="mt-0.5">
                                    @if($nightCount > 0)
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-black bg-purple-50 text-purple-700 border border-purple-200">
                                            {{ (int) $nightCount }} {{ (int) $nightCount === 1 ? 'day' : 'days' }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-400">
                                            0 days
                                        </span>
                                    @endif
                                </div>
                                <div class="text-[10px] font-bold {{ $calcNight > 0 ? 'text-purple-700' : 'text-slate-400' }} mt-0.5 font-mono">
                                    = Rs. {{ number_format($calcNight, 2) }}
                                </div>
                            </td>
                            <td class="py-3 px-4 text-right bg-emerald-50/20 dark:bg-emerald-950/20">
                                <div class="font-black text-emerald-700 dark:text-emerald-400 text-sm sm:text-base">
                                    Rs. {{ number_format($finalTotalSalary, 2) }}
                                </div>
                                <div class="text-[9px] text-slate-400 font-medium">
                                    {{ $isFullMonth ? ($monthLabel ? $monthLabel . ' Net' : 'Estimated Month Net') : 'Estimated Period Net' }}
                                </div>
                                <div class="text-[10px] space-y-0.5 mt-1 text-right">
                                    <div class="text-slate-700 dark:text-slate-300 font-semibold flex items-center justify-end gap-1">
                                        <span class="text-slate-400 font-normal">Gross:</span>
                                        <span>Rs. {{ number_format($grossSalary, 2) }}</span>
                                    </div>
                                    <div class="text-rose-600 dark:text-rose-400 font-semibold flex items-center justify-end gap-1">
                                        <span class="text-slate-400 font-normal">EPF (8%):</span>
                                        <span>- Rs. {{ number_format($epfAmount, 2) }}</span>
                                    </div>
                                    @if(!empty($counts['is_office_time_reduced']))
                                        <div class="text-amber-700 dark:text-amber-300 font-bold text-[9px] bg-amber-50 dark:bg-amber-950/50 rounded px-1.5 py-0.5 border border-amber-200 dark:border-amber-800 mt-0.5 inline-block">
                                            50% Shortfall penalty: -Rs. {{ number_format($officeDeduction, 2) }}
                                        </div>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-bold text-slate-800">{{ $salary->bank_name ?? 'Not set' }}</div>
                                <div class="text-[10px] font-mono text-slate-500">{{ $salary->account_number ?? 'No Account #' }}</div>
                            </td>
                            <td class="py-3 px-4 text-center">
                                @php
                                    $isEmpActive = ($emp->status === 'active') && ($salary ? (bool) $salary->is_active : true);
                                @endphp
                                <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase {{ $isEmpActive ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $isEmpActive ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5 justify-center">
                                    <button type="button" 
                                            @click="openModifyModal(@js($empPayload))" 
                                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-bold bg-[#E4262A] text-white hover:bg-[#C91F23] transition-colors shadow-xs cursor-pointer group"
                                            title="Modify Salary & Rates">
                                        <svg class="w-3.5 h-3.5 text-white/90 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                        </svg>
                                        <span>Modify</span>
                                    </button>
                                    <a href="{{ route('admin.finance.salaries.edit', $emp) }}" 
                                       class="inline-flex items-center justify-center p-1.5 rounded-xl text-slate-500 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 transition-colors"
                                       title="Full Profile & Bank Details">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        </svg>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="py-6 text-center text-slate-400 font-medium">No employees found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pt-3">
            {{ $employees->links() }}
        </div>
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
                 class="relative transform overflow-hidden rounded-3xl bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-2xl border border-slate-200">
                
                <!-- Modal Header -->
                <div class="bg-gradient-to-r from-slate-900 via-slate-800 to-slate-900 text-white px-6 py-5 flex items-center justify-between border-b border-slate-700">
                    <div class="flex items-center gap-3">
                        <span class="p-2.5 rounded-2xl bg-[#E4262A] text-white shadow-md shadow-[#E4262A]/30">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </span>
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-[10px] font-black uppercase tracking-wider bg-white/10 text-white px-2 py-0.5 rounded-md">Super Admin Feature</span>
                                <span class="text-[11px] text-slate-300 font-mono" x-text="'Period: ' + (activeMonth || 'Current')"></span>
                            </div>
                            <h3 class="text-base font-black text-white mt-0.5 tracking-tight" id="modify-salary-title">
                                Modify Salary & Rates &bull; <span class="text-[#ff6b6e]" x-text="emp?.name"></span>
                            </h3>
                            <p class="text-xs text-slate-300 font-medium" x-text="(emp?.employee_id || '') + ' • ' + (emp?.job_position || '')"></p>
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
                            <span class="text-xs font-black uppercase tracking-wider text-slate-800 flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-[#E4262A]"></span>
                                <span>Individual Compensation Profile</span>
                            </span>
                            <span class="text-[10px] font-bold text-slate-400">Blank fields inherit company defaults</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 bg-slate-50/70 p-4 rounded-2xl border border-slate-200/80">
                            <!-- Monthly Basic Salary -->
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-black text-slate-800 mb-1">
                                    Monthly Basic Salary (LKR) <span class="text-[#E4262A]">*</span>
                                </label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-xs font-bold text-slate-400">Rs.</span>
                                    <input type="number" 
                                           step="0.01" 
                                           name="basic_salary" 
                                           x-model="formData.basic_salary" 
                                           required 
                                           class="w-full pl-9 pr-3 py-2 text-sm font-black text-slate-900 bg-white border border-slate-300 rounded-xl focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A] shadow-2xs">
                                </div>
                                <p class="text-[10px] text-slate-500 font-medium mt-1">100% Protected base salary. Cannot be reduced by office attendance shortfall.</p>
                            </div>

                            <!-- Overtime Rate -->
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">Overtime Hourly Rate (LKR)</label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-xs font-bold text-slate-400">Rs.</span>
                                    <input type="number" 
                                           step="0.01" 
                                           name="ot_hourly_rate" 
                                           x-model="formData.ot_hourly_rate" 
                                           :placeholder="'Default: Rs. ' + (emp?.default_ot_rate || '650.00')"
                                           class="w-full pl-8 pr-2.5 py-1.5 text-xs font-bold text-slate-800 bg-white border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-2xs">
                                </div>
                            </div>

                            <!-- Weekend Rate -->
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">Weekend Work Daily Rate (LKR)</label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-xs font-bold text-slate-400">Rs.</span>
                                    <input type="number" 
                                           step="0.01" 
                                           name="weekend_daily_rate" 
                                           x-model="formData.weekend_daily_rate" 
                                           :placeholder="'Default: Rs. ' + (emp?.default_weekend_rate || '5,000.00')"
                                           class="w-full pl-8 pr-2.5 py-1.5 text-xs font-bold text-slate-800 bg-white border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-2xs">
                                </div>
                            </div>

                            <!-- WFH Allowance -->
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">WFH Daily Allowance (LKR)</label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-xs font-bold text-slate-400">Rs.</span>
                                    <input type="number" 
                                           step="0.01" 
                                           name="wfh_daily_allowance" 
                                           x-model="formData.wfh_daily_allowance" 
                                           :placeholder="'Default: Rs. ' + (emp?.default_wfh_rate || '2,000.00')"
                                           class="w-full pl-8 pr-2.5 py-1.5 text-xs font-bold text-slate-800 bg-white border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-2xs">
                                </div>
                            </div>

                            <!-- Night Daily Rate -->
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">Night Work Daily Rate (LKR)</label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-xs font-bold text-slate-400">Rs.</span>
                                    <input type="number" 
                                           step="0.01" 
                                           name="overnight_hourly_rate" 
                                           x-model="formData.overnight_hourly_rate" 
                                           :placeholder="'Default: Rs. ' + (emp?.default_night_rate || '750.00')"
                                           class="w-full pl-8 pr-2.5 py-1.5 text-xs font-bold text-slate-800 bg-white border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-2xs">
                                </div>
                            </div>

                            <!-- Revision Reason -->
                            <div class="sm:col-span-2">
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">Reason for Salary Modification (Optional)</label>
                                <input type="text" 
                                       name="revision_reason" 
                                       x-model="formData.revision_reason" 
                                       placeholder="e.g. Individual rate revision approved by Super Admin"
                                       class="w-full px-3 py-1.5 text-xs font-semibold text-slate-800 bg-white border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-2xs">
                            </div>
                        </div>
                    </div>

                    <!-- Section 2: One-Off Monthly Adjustment (Optional) -->
                    <div class="border-t border-slate-100 pt-4">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-black uppercase tracking-wider text-slate-800 flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                                <span>One-Off Monthly Adjustment (Optional)</span>
                            </span>
                            <span class="text-[10px] font-bold text-indigo-600 bg-indigo-50 px-2 py-0.5 rounded-md" x-text="activeMonth || 'Current Month'"></span>
                        </div>

                        <div class="bg-indigo-50/40 p-4 rounded-2xl border border-indigo-100/80 space-y-3">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Adjustment Type</label>
                                    <select name="adjustment_type" 
                                            x-model="formData.adjustment_type" 
                                            class="w-full px-2.5 py-1.5 text-xs font-bold text-slate-800 bg-white border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-2xs">
                                        <option value="none">None (No Adjustment)</option>
                                        <option value="bonus">Performance Bonus (+)</option>
                                        <option value="allowance">Special Allowance (+)</option>
                                        <option value="deduction">Manual Deduction (-)</option>
                                        <option value="ot">OT Adjustment (+/-)</option>
                                    </select>
                                </div>

                                <div x-show="formData.adjustment_type !== 'none'">
                                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Adjustment Amount (LKR)</label>
                                    <div class="relative">
                                        <span class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-xs font-bold text-slate-400">Rs.</span>
                                        <input type="number" 
                                               step="0.01" 
                                               name="adjustment_amount" 
                                               x-model="formData.adjustment_amount" 
                                               placeholder="0.00"
                                               class="w-full pl-8 pr-2.5 py-1.5 text-xs font-black text-slate-900 bg-white border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-2xs">
                                    </div>
                                </div>

                                <div x-show="formData.adjustment_type !== 'none'" class="sm:col-span-1">
                                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Adjustment Note / Reason</label>
                                    <input type="text" 
                                           name="adjustment_reason" 
                                           x-model="formData.adjustment_reason" 
                                           placeholder="e.g. Spot reward"
                                           class="w-full px-2.5 py-1.5 text-xs font-semibold text-slate-800 bg-white border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-2xs">
                                </div>
                            </div>
                            <p class="text-[10px] text-slate-500">Apply a performance bonus, special allowance, or authorized deduction specifically to this month's calculation without modifying base contract terms.</p>
                        </div>
                    </div>

                    <!-- Section 3: Live Calculation Breakdown -->
                    <div class="bg-slate-900 text-white rounded-2xl p-4 space-y-2.5 border border-slate-700">
                        <div class="flex items-center justify-between border-b border-slate-800 pb-2">
                            <span class="text-xs font-black uppercase tracking-wider text-slate-300">Period Calculation Breakdown</span>
                            <span class="text-[10px] font-bold text-emerald-400 bg-emerald-950/60 px-2 py-0.5 rounded border border-emerald-800">Live Breakdown</span>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 text-xs">
                            <div>
                                <span class="text-[10px] text-slate-400 block">Basic Salary</span>
                                <span class="font-bold text-white">Rs. <span x-text="Number(emp?.basic_salary || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})"></span></span>
                            </div>
                            <div>
                                <span class="text-[10px] text-slate-400 block">OT Earnings (<span x-text="emp?.ot_count || 0"></span> hrs)</span>
                                <span class="font-bold text-indigo-300">Rs. <span x-text="Number(emp?.calc_ot || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})"></span></span>
                            </div>
                            <div>
                                <span class="text-[10px] text-slate-400 block">Weekend Earnings (<span x-text="emp?.weekend_count || 0"></span> days)</span>
                                <span class="font-bold text-amber-300">Rs. <span x-text="Number(emp?.calc_weekend || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})"></span></span>
                            </div>
                            <div>
                                <span class="text-[10px] text-slate-400 block">Remote / WFH (<span x-text="emp?.wfh_count || 0"></span> days)</span>
                                <span class="font-bold text-sky-300">Rs. <span x-text="Number(emp?.calc_wfh || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})"></span></span>
                            </div>
                            <div>
                                <span class="text-[10px] text-slate-400 block">Night Earnings (<span x-text="emp?.night_count || 0"></span> days)</span>
                                <span class="font-bold text-purple-300">Rs. <span x-text="Number(emp?.calc_night || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})"></span></span>
                            </div>
                            <div>
                                <span class="text-[10px] text-slate-400 block">Total Additional Earnings</span>
                                <span class="font-bold text-white">Rs. <span x-text="Number(emp?.total_additional_earnings || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})"></span></span>
                            </div>
                            <div x-show="Number(emp?.office_deduction_amount || 0) > 0" class="col-span-2 sm:col-span-3 bg-rose-950/40 p-2 rounded-xl border border-rose-900/60 flex items-center justify-between text-rose-300">
                                <span>50% Office Shortfall Penalty applied to additional earnings:</span>
                                <span class="font-black">- Rs. <span x-text="Number(emp?.office_deduction_amount || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})"></span></span>
                            </div>
                        </div>
                        <div class="border-t border-slate-800 pt-2 flex flex-wrap items-center justify-between gap-2 text-xs font-black">
                            <span class="text-slate-300">Gross: Rs. <span x-text="Number(emp?.gross_salary || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})"></span></span>
                            <span class="text-rose-400">EPF (8%): -Rs. <span x-text="Number(emp?.epf_amount || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})"></span></span>
                            <span class="text-emerald-400 text-sm">Final Net: Rs. <span x-text="Number(emp?.net_salary || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})"></span></span>
                        </div>
                    </div>

                    <!-- Instant Recalculation Notice -->
                    <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 flex items-center gap-2 text-xs">
                        <svg class="w-4 h-4 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                        <span><strong>Instant Recalculation:</strong> Saving will immediately update this employee's salary profile and recalculate the payroll table for <strong><span x-text="activeMonth || 'the active month'"></span></strong>.</span>
                    </div>

                    <!-- Modal Actions -->
                    <div class="flex items-center justify-between pt-2 border-t border-slate-100">
                        <a :href="emp?.edit_url" class="text-xs font-bold text-slate-600 hover:text-slate-900 hover:underline flex items-center gap-1">
                            <span>Open Full Banking & Revisions Profile</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        </a>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="modifyModalOpen = false" class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-100 hover:bg-slate-200 text-slate-700 transition-colors cursor-pointer">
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
