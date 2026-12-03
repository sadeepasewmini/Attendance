<x-app-layout>
    <x-slot name="header">Finance Dashboard</x-slot>
    <x-slot name="title">Finance Dashboard &bull; Super Admin</x-slot>

    <div class="space-y-6">

        <!-- Page Banner -->
        <x-page-banner
            title="Finance Dashboard"
            icon="landmark"
            badge="SUPER ADMIN EXCLUSIVE"
            badgeIcon="shield-check"
        >
            <x-slot:subtitleSlot>
                Super Admin Finance Command &bull; {{ $ytd['fy_label'] }} &bull; Statement Status:
                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-black uppercase tracking-wide {{ $statement->isLocked() ? 'bg-amber-400/25 text-amber-100 border border-amber-200/40' : 'bg-emerald-500/25 text-emerald-100 border border-emerald-200/40' }}" data-theme-ignore>
                    {{ $statement->status }}
                </span>
            </x-slot:subtitleSlot>

            <x-slot:actions>
                <!-- Month & Year Switcher -->
                <form method="GET" action="{{ route('admin.finance.dashboard') }}" class="flex flex-wrap items-center gap-2 bg-white/15 backdrop-blur-md border border-white/25 rounded-2xl p-2 shadow-xs">
                    <span class="text-[11px] font-black uppercase text-white/90 tracking-wider px-1.5 hidden sm:inline" data-theme-ignore>Period:</span>
                    <select name="year" aria-label="Select Accounting Year" class="text-xs font-bold rounded-xl border-white/25 py-1.5 px-3 focus:ring-2 focus:ring-white/50 focus:border-white cursor-pointer">
                        @foreach(range(2020, Carbon\Carbon::now()->year + 1) as $y)
                            <option value="{{ $y }}" {{ $selectedYear == $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endforeach
                    </select>
                    <select name="month" aria-label="Select Accounting Month" class="text-xs font-bold rounded-xl border-white/25 py-1.5 px-3 focus:ring-2 focus:ring-white/50 focus:border-white cursor-pointer">
                        @foreach(range(1, 12) as $m)
                            <option value="{{ $m }}" {{ $selectedMonth == $m ? 'selected' : '' }}>
                                {{ Carbon\Carbon::create(null, $m, 1)->format('F') }}
                            </option>
                        @endforeach
                    </select>
                    <button type="submit" data-theme-ignore class="px-4 py-1.5 rounded-xl bg-white dark:bg-white hover:bg-[#F4F6F8] dark:hover:bg-[#F4F6F8] text-[#C71D21] text-xs font-black shadow-md shadow-black/10 transition-all border border-white/80 cursor-pointer">
                        Change
                    </button>
                </form>
            </x-slot:actions>
        </x-page-banner>

        <!-- 2. PAYROLL RUN CARD -->
        @php
            $hasPayroll = (bool) $currentPayroll;
            $payrollStatus = $currentPayroll ? $currentPayroll->status : 'not_generated';
            
            // Stepper states:
            // Step 1: Generated
            // Step 2: Awaiting approval
            // Step 3: Paid
            $step1Done = $hasPayroll;
            $step1Current = ! $hasPayroll;

            $step2Done = $hasPayroll && in_array($payrollStatus, ['approved', 'paid'], true);
            $step2Current = $hasPayroll && in_array($payrollStatus, ['draft', 'under_review'], true);

            $step3Done = $hasPayroll && $payrollStatus === 'paid';
            $step3Current = $hasPayroll && $payrollStatus === 'approved';

            $grossPay = (float) ($currentPayroll->total_gross_salary ?? 0);
            $deductions = (float) (($currentPayroll->total_office_time_deductions ?? 0) + ($currentPayroll->total_employee_epf ?? 0) + ($currentPayroll->total_other_deductions ?? 0));
            $netPayable = (float) ($currentPayroll->total_net_salary ?? 0);

            // Statutory figures for Due this month (driven by Finance Settings)
            $epfEmpRate = ((float) finance_setting('employee_epf_rate', 8.00)) / 100.0;
            $epfEmprRate = ((float) finance_setting('employer_epf_rate', 12.00)) / 100.0;
            $etfEmprRate = ((float) finance_setting('employer_etf_rate', 3.00)) / 100.0;

            $epfBase = (float) ($currentPayroll->total_gross_salary ?? 0);
            $epfEmp8 = (float) ($currentPayroll->total_employee_epf ?? ($epfBase * $epfEmpRate));
            if ($epfEmp8 == 0 && $employeeEpfPayable > 0) {
                $epfEmp8 = (float) $employeeEpfPayable;
                $epfBase = $epfEmpRate > 0 ? ($epfEmp8 / $epfEmpRate) : 0.0;
            }
            $epfEmpr12 = round($epfBase * $epfEmprRate, 2);
            $etfEmpr3 = round($epfBase * $etfEmprRate, 2);
            $taxWithheld = (float) $taxPayable;
        @endphp

        <div class="bg-[#14262F] rounded-2xl p-5 sm:p-6 border border-[#24404D] shadow-sm space-y-6">
            
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-[#24404D]">
                <div>
                    <span class="text-[11px] font-black uppercase text-[#F2B84B] tracking-wider">Payroll Run Control</span>
                    <h2 class="text-lg font-black text-[#E8EEF1] tracking-tight">
                        {{ \Carbon\Carbon::createFromDate($selectedYear, $selectedMonth, 1)->format('F Y') }} payroll
                    </h2>
                </div>

                <!-- Status Stepper (Generated -> Awaiting approval -> Paid) -->
                <div class="flex items-center gap-2 sm:gap-4 overflow-x-auto py-1">
                    
                    <!-- Step 1: Generated -->
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-black {{ $step1Done ? 'bg-emerald-500 text-white shadow-xs' : ($step1Current ? 'bg-[#F2B84B] text-[#1A1200]' : 'bg-[#091219] text-[#9DB1BB] border border-[#24404D]') }}">
                            @if($step1Done)
                                <x-icon name="check" class="w-4 h-4 text-white" />
                            @else
                                1
                            @endif
                        </div>
                        <span class="text-xs font-bold {{ $step1Done ? 'text-emerald-400' : ($step1Current ? 'text-[#F2B84B]' : 'text-[#9DB1BB]') }}">
                            Generated
                        </span>
                    </div>

                    <div class="w-6 sm:w-10 h-0.5 {{ $step1Done ? 'bg-emerald-500' : 'bg-[#24404D]' }}"></div>

                    <!-- Step 2: Awaiting approval -->
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-black {{ $step2Done ? 'bg-emerald-500 text-white shadow-xs' : ($step2Current ? 'bg-[#F2B84B] text-[#1A1200] ring-2 ring-[#F2B84B]/40' : 'bg-[#091219] text-[#9DB1BB] border border-[#24404D]') }}">
                            @if($step2Done)
                                <x-icon name="check" class="w-4 h-4 text-white" />
                            @else
                                2
                            @endif
                        </div>
                        <span class="text-xs font-bold {{ $step2Done ? 'text-emerald-400' : ($step2Current ? 'text-[#F2B84B]' : 'text-[#9DB1BB]') }}">
                            Awaiting approval
                        </span>
                    </div>

                    <div class="w-6 sm:w-10 h-0.5 {{ $step2Done ? 'bg-emerald-500' : 'bg-[#24404D]' }}"></div>

                    <!-- Step 3: Paid -->
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-black {{ $step3Done ? 'bg-emerald-500 text-white shadow-xs' : ($step3Current ? 'bg-[#F2B84B] text-[#1A1200] ring-2 ring-[#F2B84B]/40' : 'bg-[#091219] text-[#9DB1BB] border border-[#24404D]') }}">
                            @if($step3Done)
                                <x-icon name="check" class="w-4 h-4 text-white" />
                            @else
                                3
                            @endif
                        </div>
                        <span class="text-xs font-bold {{ $step3Done ? 'text-emerald-400' : ($step3Current ? 'text-[#F2B84B]' : 'text-[#9DB1BB]') }}">
                            Paid
                        </span>
                    </div>

                </div>
            </div>

            <!-- Pre-Approval Notice Banner -->
            <div class="p-3.5 rounded-xl bg-[#091219] border border-[#24404D] flex items-center gap-2.5">
                <x-icon name="info" class="w-4 h-4 text-[#F2B84B] shrink-0" />
                <p class="text-xs text-[#9DB1BB]">
                    Before you approve: attendance is final, adjustments are reviewed, and EPF and ETF are calculated.
                </p>
            </div>

            <!-- Three Figures & Primary Next Action Button -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-center">
                
                <!-- Figure 1: Gross Pay -->
                <div class="bg-[#091219] rounded-xl p-4 border border-[#24404D]">
                    <span class="text-[10px] font-black uppercase text-[#9DB1BB] tracking-wider block">Gross pay</span>
                    <div class="mt-1 flex items-baseline gap-1">
                        <span class="text-xs font-bold text-[#9DB1BB]">{{ finance_currency_code() }}</span>
                        <span class="text-xl sm:text-2xl font-black text-[#E8EEF1] font-mono tabular-nums">
                            {{ finance_money($grossPay, showSymbol: false) }}
                        </span>
                    </div>
                    <span class="text-[10px] text-[#9DB1BB] block mt-0.5">Basic + OT + Allowances</span>
                </div>

                <!-- Figure 2: Deductions -->
                <div class="bg-[#091219] rounded-xl p-4 border border-[#24404D]">
                    <span class="text-[10px] font-black uppercase text-[#9DB1BB] tracking-wider block">Deductions</span>
                    <div class="mt-1 flex items-baseline gap-1">
                        <span class="text-xs font-bold text-rose-400">{{ finance_currency_code() }}</span>
                        <span class="text-xl sm:text-2xl font-black text-rose-300 font-mono tabular-nums">
                            {{ finance_money($deductions, showSymbol: false) }}
                        </span>
                    </div>
                    <span class="text-[10px] text-[#9DB1BB] block mt-0.5">EPF {{ (float) finance_setting('employee_epf_rate', 8) }}% + Office Time Adj</span>
                </div>

                <!-- Figure 3: Net Payable -->
                <div class="bg-[#091219] rounded-xl p-4 border border-[#F2B84B]/40 bg-[#F2B84B]/5">
                    <span class="text-[10px] font-black uppercase text-[#F2B84B] tracking-wider block">Net payable</span>
                    <div class="mt-1 flex items-baseline gap-1">
                        <span class="text-xs font-bold text-[#F2B84B]">{{ finance_currency_code() }}</span>
                        <span class="text-xl sm:text-2xl font-black text-[#F2B84B] font-mono tabular-nums">
                            {{ finance_money($netPayable, showSymbol: false) }}
                        </span>
                    </div>
                    <span class="text-[10px] text-[#9DB1BB] block mt-0.5">{{ $currentPayroll ? $currentPayroll->total_employees.' Active Staff' : 'No staff calculated' }}</span>
                </div>

                <!-- Primary Gold Action Button -->
                <div class="flex flex-col gap-2 justify-center">
                    @if(! $hasPayroll)
                        @php
                            $dashPeriodLabel = \Carbon\Carbon::createFromDate($selectedYear, $selectedMonth, 1)->format('F Y');
                            $dashGenerateConfirm = [
                                'title' => "Generate payroll for {$dashPeriodLabel}?",
                                'message' => "Generate monthly payroll for {$dashPeriodLabel}? Salary, overtime, EPF, and tax will be calculated from attendance.",
                                'variant' => 'warning',
                                'icon' => 'refresh',
                                'confirmText' => 'Generate Payroll',
                                'submittingText' => 'Generating…',
                            ];
                        @endphp
                        <!-- Generate Payroll Button -->
                        <form action="{{ route('admin.finance.payroll.generate') }}" method="POST" data-confirm='@json($dashGenerateConfirm)'>
                            @csrf
                            <input type="hidden" name="payroll_month" value="{{ sprintf('%04d-%02d-01', $selectedYear, $selectedMonth) }}">
                            <button type="submit" class="w-full py-3.5 px-4 rounded-xl bg-[#F2B84B] hover:bg-[#e0a738] text-[#1A1200] font-black text-sm tracking-tight transition-all shadow-md flex items-center justify-center gap-2 cursor-pointer">
                                <x-icon name="plus-circle" class="w-4 h-4 text-[#1A1200]" />
                                <span>Generate Payroll</span>
                            </button>
                        </form>
                        <span class="text-[11px] text-center text-[#9DB1BB]">You'll be asked to confirm first.</span>
                    @elseif($payrollStatus === 'draft' || $payrollStatus === 'under_review')
                        @php
                            $dashPeriodLabel = \Carbon\Carbon::createFromDate($selectedYear, $selectedMonth, 1)->format('F Y');
                            $dashApproveConfirm = [
                                'title' => 'Approve payroll?',
                                'message' => "Approve payroll #{$currentPayroll->id} for {$dashPeriodLabel}? Approved payroll can't be recalculated.",
                                'variant' => 'success',
                                'icon' => 'check',
                                'confirmText' => 'Approve payroll',
                                'submittingText' => 'Approving…',
                                'details' => [
                                    ['label' => 'Gross Salary', 'value' => money($currentPayroll->total_gross_salary)],
                                    ['label' => 'Net Payout', 'value' => money($netPayable)],
                                ],
                            ];
                        @endphp
                        <!-- Approve Payroll Button -->
                        <form action="{{ route('admin.finance.payroll.approve', $currentPayroll) }}" method="POST" data-confirm='@json($dashApproveConfirm)'>
                            @csrf
                            <button type="submit" class="w-full py-3.5 px-4 rounded-xl bg-[#F2B84B] hover:bg-[#e0a738] text-[#1A1200] font-black text-sm tracking-tight transition-all shadow-md flex items-center justify-center gap-2 cursor-pointer">
                                <x-icon name="check-circle" class="w-4 h-4 text-[#1A1200]" />
                                <span>Approve payroll</span>
                            </button>
                        </form>
                        <span class="text-[11px] text-center text-[#9DB1BB]">You'll be asked to confirm first.</span>
                    @elseif($payrollStatus === 'approved')
                        <!-- Mark as Paid Button (Opens modal or inline prompt) -->
                        <div x-data="{ openPayModal: false }">
                            <button @click="openPayModal = true" type="button" class="w-full py-3.5 px-4 rounded-xl bg-[#F2B84B] hover:bg-[#e0a738] text-[#1A1200] font-black text-sm tracking-tight transition-all shadow-md flex items-center justify-center gap-2 cursor-pointer">
                                <x-icon name="banknote" class="w-4 h-4 text-[#1A1200]" />
                                <span>Mark as paid</span>
                            </button>
                            <span class="block text-[11px] text-center text-[#9DB1BB] mt-1">You'll be asked to confirm first.</span>

                            <!-- Mark as Paid Modal -->
                            <div x-show="openPayModal" x-cloak @keydown.escape.window="openPayModal = false" @pointerdown="if ($event.target === $el) $el.dataset.bd = '1'; else delete $el.dataset.bd;" @click.self="if ($el.dataset.bd === '1') { delete $el.dataset.bd; openPayModal = false; }" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-xs">
                                <div class="bg-[#14262F] border border-[#24404D] rounded-2xl max-w-md w-full p-6 text-left shadow-2xl text-[#E8EEF1]">
                                    <h3 class="text-base font-black text-[#F2B84B]">Confirm Payroll Disbursement</h3>
                                    <p class="text-xs text-[#9DB1BB] mt-1">
                                        Mark payroll #{{ $currentPayroll->id }} as paid for {{ \Carbon\Carbon::createFromDate($selectedYear, $selectedMonth, 1)->format('F Y') }}. Total payout: <strong class="text-white">{{ finance_currency_code() }} {{ finance_money($netPayable, showSymbol: false) }}</strong>.
                                    </p>

                                    <form action="{{ route('admin.finance.payroll.markPaid', $currentPayroll) }}" method="POST" class="mt-4 space-y-3">
                                        @csrf
                                        <div>
                                            <label class="block text-xs font-bold text-[#E8EEF1] mb-1">Bank Payment Reference *</label>
                                            <input type="text" name="payment_reference" required placeholder="e.g. TXN-COMM-202611-001" class="w-full rounded-xl bg-[#091219] border-[#24404D] text-[#E8EEF1] text-xs p-2.5 focus:ring-[#F2B84B] focus:border-[#F2B84B]">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-[#E8EEF1] mb-1">Notes (Optional)</label>
                                            <textarea name="notes" rows="2" placeholder="Disbursed via Corporate Online Banking" class="w-full rounded-xl bg-[#091219] border-[#24404D] text-[#E8EEF1] text-xs p-2.5 focus:ring-[#F2B84B] focus:border-[#F2B84B]"></textarea>
                                        </div>
                                        <div class="flex items-center justify-end gap-2 pt-2">
                                            <button @click="openPayModal = false" type="button" class="px-4 py-2 text-xs font-bold text-[#9DB1BB] hover:text-white rounded-xl">Cancel</button>
                                            <button type="submit" class="px-5 py-2.5 bg-[#F2B84B] hover:bg-[#e0a738] text-[#1A1200] font-black text-xs rounded-xl shadow-sm">Confirm Disbursement</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @else
                        <!-- Already Paid Status -->
                        <div class="p-3 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-center">
                            <span class="inline-flex items-center gap-1.5 text-xs font-black text-emerald-400">
                                <x-icon name="check-check" class="w-4 h-4 text-emerald-400" />
                                <span>Paid &amp; Settled</span>
                            </span>
                            @if($currentPayroll->payment_reference)
                                <span class="block text-[10px] text-[#9DB1BB] font-mono mt-0.5 truncate">{{ $currentPayroll->payment_reference }}</span>
                            @endif
                        </div>
                    @endif

                    @if($hasPayroll)
                        <a href="{{ route('admin.finance.payroll.show', $currentPayroll) }}" class="text-center text-xs font-bold text-[#9DB1BB] hover:text-[#F2B84B] transition-colors py-1">
                            View Payslips &amp; Breakdown &rarr;
                        </a>
                    @endif
                </div>

            </div>

        </div>

        <!-- 3. CORE ROW: CHART (LEFT) + DUE THIS MONTH & RECENT CHANGES (RIGHT) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            
            <!-- Left: Income & Expenses Grouped Bars (8 Cols on desktop) -->
            <div class="lg:col-span-7 xl:col-span-8 bg-[#14262F] rounded-2xl p-5 sm:p-6 border border-[#24404D] shadow-sm space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-[#24404D]">
                    <div>
                        <h3 class="text-sm font-black text-[#E8EEF1] uppercase tracking-wider">
                            Income and expenses, last 6 months
                        </h3>
                        <p class="text-xs text-[#9DB1BB]">Monthly corporate inflows vs operational expenses</p>
                    </div>

                    <!-- Accessible Non-Colour Legend -->
                    <div class="flex items-center gap-4 text-xs font-bold">
                        <div class="flex items-center gap-1.5">
                            <span class="w-3 h-3 rounded-xs bg-[#F2B84B] inline-block"></span>
                            <span class="text-[#E8EEF1] flex items-center gap-1">
                                <span>Income</span>
                                <span class="text-[10px] font-mono text-[#F2B84B]">[&uarr; Inflow]</span>
                            </span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="w-3 h-3 rounded-xs bg-[#6FA3BA] inline-block"></span>
                            <span class="text-[#E8EEF1] flex items-center gap-1">
                                <span>Expenses</span>
                                <span class="text-[10px] font-mono text-[#6FA3BA]">[&darr; Cost]</span>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Chart Container -->
                <div class="relative h-72 sm:h-80 w-full">
                    <canvas id="incomeExpensesBarChart"></canvas>
                </div>

                <!-- Monthly summary quick strip -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-2 border-t border-[#24404D] text-center">
                    <div class="p-2 rounded-xl bg-[#091219]">
                        <span class="text-[10px] uppercase font-bold text-[#9DB1BB] block">Month Revenue</span>
                        <span class="text-xs font-black text-[#F2B84B] font-mono tabular-nums">
                            {{ finance_money($statement->total_income, 0) }}
                        </span>
                    </div>
                    <div class="p-2 rounded-xl bg-[#091219]">
                        <span class="text-[10px] uppercase font-bold text-[#9DB1BB] block">Month Expenses</span>
                        <span class="text-xs font-black text-[#6FA3BA] font-mono tabular-nums">
                            {{ finance_money($statement->total_expenses, 0) }}
                        </span>
                    </div>
                    <div class="p-2 rounded-xl bg-[#091219]">
                        <span class="text-[10px] uppercase font-bold text-[#9DB1BB] block">Operating Profit</span>
                        <span class="text-xs font-black {{ $statement->net_profit >= 0 ? 'text-emerald-400' : 'text-rose-400' }} font-mono tabular-nums">
                            {{ finance_money($statement->net_profit, 0) }}
                        </span>
                    </div>
                    <div class="p-2 rounded-xl bg-[#091219]">
                        <span class="text-[10px] uppercase font-bold text-[#9DB1BB] block">Net Profit Margin</span>
                        <span class="text-xs font-black {{ $netProfitMarginPercent >= 0 ? 'text-emerald-300' : 'text-rose-300' }} font-mono tabular-nums">
                            {{ number_format($netProfitMarginPercent, 2) }}%
                        </span>
                        <span class="block text-[9px] text-[#9DB1BB] font-mono">
                            After Tax: {{ finance_money($statement->net_earnings, 0) }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Right: Due This Month & Recent Changes (4 Cols on desktop) -->
            <div class="lg:col-span-5 xl:col-span-4 space-y-6">
                
                <!-- Due This Month Panel -->
                <div class="bg-[#14262F] rounded-2xl p-5 border border-[#24404D] shadow-sm space-y-3">
                    <div class="flex items-center justify-between pb-2 border-b border-[#24404D]">
                        <div class="flex items-center gap-2">
                            <x-icon name="calendar" class="w-4 h-4 text-[#F2B84B]" />
                            <h4 class="text-xs font-black uppercase text-[#E8EEF1] tracking-wider">Due this month</h4>
                        </div>
                        <span class="text-[10px] font-bold text-[#9DB1BB]">Statutory &amp; Tax</span>
                    </div>

                    <div class="space-y-2.5">
                        <!-- Row 1: EPF employee -->
                        <div class="p-3 rounded-xl bg-[#091219] border border-[#24404D] flex items-center justify-between">
                            <div>
                                <div class="flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-[#F2B84B]"></span>
                                    <span class="text-xs font-black text-[#E8EEF1]">EPF employee {{ (float) finance_setting('employee_epf_rate', 8) }}%</span>
                                </div>
                                <span class="text-[10px] text-[#9DB1BB] block mt-0.5">Deducted from staff pay</span>
                            </div>
                            <div class="text-right">
                                <span class="text-sm font-black text-[#F2B84B] font-mono tabular-nums">
                                    {{ finance_money($epfEmp8) }}
                                </span>
                                <a href="{{ route('admin.finance.epf.index', ['month' => sprintf('%04d-%02d', $selectedYear, $selectedMonth)]) }}" class="block text-[10px] text-[#9DB1BB] hover:text-white font-bold">
                                    Remit &rarr;
                                </a>
                            </div>
                        </div>

                        <!-- Row 2: EPF employer -->
                        <div class="p-3 rounded-xl bg-[#091219] border border-[#24404D] flex items-center justify-between">
                            <div>
                                <div class="flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                                    <span class="text-xs font-black text-[#E8EEF1]">EPF employer {{ (float) finance_setting('employer_epf_rate', 12) }}%</span>
                                </div>
                                <span class="text-[10px] text-[#9DB1BB] block mt-0.5">Paid by the company, not taken from pay</span>
                            </div>
                            <div class="text-right">
                                <span class="text-sm font-black text-amber-300 font-mono tabular-nums">
                                    {{ finance_money($epfEmpr12) }}
                                </span>
                                <span class="block text-[10px] text-[#9DB1BB] font-mono">Company cost</span>
                            </div>
                        </div>

                        <!-- Row 3: ETF employer -->
                        <div class="p-3 rounded-xl bg-[#091219] border border-[#24404D] flex items-center justify-between">
                            <div>
                                <div class="flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-cyan-400"></span>
                                    <span class="text-xs font-black text-[#E8EEF1]">ETF employer {{ (float) finance_setting('employer_etf_rate', 3) }}%</span>
                                </div>
                                <span class="text-[10px] text-[#9DB1BB] block mt-0.5">Employer only, employees pay nothing</span>
                            </div>
                            <div class="text-right">
                                <span class="text-sm font-black text-cyan-300 font-mono tabular-nums">
                                    {{ finance_money($etfEmpr3) }}
                                </span>
                                <span class="block text-[10px] text-[#9DB1BB] font-mono">Company cost</span>
                            </div>
                        </div>

                        <!-- Row 4: Income tax withheld -->
                        <div class="p-3 rounded-xl bg-[#091219] border border-[#24404D] flex items-center justify-between">
                            <div>
                                <div class="flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-blue-400"></span>
                                    <span class="text-xs font-black text-[#E8EEF1]">Income tax withheld</span>
                                </div>
                                <span class="text-[10px] text-[#9DB1BB] block mt-0.5">Provision Rate: {{ (float) finance_setting('corporate_tax_rate', 30.0) }}% of PBT</span>
                            </div>
                            <div class="text-right">
                                <span class="text-sm font-black text-[#E8EEF1] font-mono tabular-nums">
                                    {{ finance_money($taxWithheld) }}
                                </span>
                                <a href="{{ route('admin.finance.tax.index') }}" class="block text-[10px] text-[#9DB1BB] hover:text-white font-bold">
                                    Assessments &rarr;
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Statutory Rule Explanation Note -->
                    <div class="pt-2 border-t border-[#24404D]/60 text-[11px] text-[#9DB1BB] leading-relaxed">
                        <strong class="text-[#E8EEF1]">Rule:</strong> Only employee EPF and tax reduce net pay. Employer EPF and ETF are company costs and belong in P&amp;L expenses.
                    </div>
                </div>

                <!-- Recent Changes (Finance Audit Log) -->
                <div class="bg-[#14262F] rounded-2xl p-5 border border-[#24404D] shadow-sm space-y-3">
                    <div class="flex items-center justify-between pb-2 border-b border-[#24404D]">
                        <div class="flex items-center gap-2">
                            <x-icon name="history" class="w-4 h-4 text-[#F2B84B]" />
                            <h4 class="text-xs font-black uppercase text-[#E8EEF1] tracking-wider">Recent changes</h4>
                        </div>
                        <a href="{{ route('admin.finance.audit-logs.index') }}" class="text-[10px] font-bold text-[#F2B84B] hover:underline">
                            Audit log &rarr;
                        </a>
                    </div>

                    <div class="space-y-2.5 max-h-60 overflow-y-auto">
                        @forelse($recentAuditLogs as $log)
                            <div class="p-2.5 rounded-xl bg-[#091219] border border-[#24404D]/80 text-xs space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-[#E8EEF1] truncate">
                                        {{ ucwords(str_replace('_', ' ', $log->action_type)) }}
                                    </span>
                                    <span class="text-[10px] text-[#9DB1BB] font-mono shrink-0">
                                        {{ $log->created_at->diffForHumans() }}
                                    </span>
                                </div>
                                <p class="text-[#9DB1BB] text-[11px] truncate">
                                    {{ $log->reason ?: 'Performed by '.($log->user?->name ?? 'System Super Admin') }}
                                </p>
                            </div>
                        @empty
                            <p class="text-xs text-[#9DB1BB] text-center py-4">No recent financial modifications recorded.</p>
                        @endforelse
                    </div>
                </div>

            </div>

        </div>

        <!-- Quick Modules Launchpad -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            <a href="{{ route('admin.finance.payroll.index', ['month' => sprintf('%04d-%02d', $selectedYear, $selectedMonth)]) }}" class="p-4 bg-[#14262F] rounded-2xl border border-[#24404D] hover:border-[#F2B84B] shadow-xs flex flex-col items-center text-center gap-2 group transition-all">
                <div class="w-10 h-10 rounded-xl bg-[#091219] text-[#F2B84B] group-hover:bg-[#F2B84B] group-hover:text-[#1A1200] transition-colors flex items-center justify-center">
                    <x-icon name="banknote" class="w-5 h-5" />
                </div>
                <span class="text-xs font-bold text-[#E8EEF1]">Monthly Payroll</span>
            </a>

            <a href="{{ route('admin.finance.salaries.index') }}" class="p-4 bg-[#14262F] rounded-2xl border border-[#24404D] hover:border-[#F2B84B] shadow-xs flex flex-col items-center text-center gap-2 group transition-all">
                <div class="w-10 h-10 rounded-xl bg-[#091219] text-[#9DB1BB] group-hover:bg-[#F2B84B] group-hover:text-[#1A1200] transition-colors flex items-center justify-center">
                    <x-icon name="users" class="w-5 h-5" />
                </div>
                <span class="text-xs font-bold text-[#E8EEF1]">Employee Salaries</span>
            </a>

            <a href="{{ route('admin.finance.epf.index', ['month' => sprintf('%04d-%02d', $selectedYear, $selectedMonth)]) }}" class="p-4 bg-[#14262F] rounded-2xl border border-[#24404D] hover:border-[#F2B84B] shadow-xs flex flex-col items-center text-center gap-2 group transition-all">
                <div class="w-10 h-10 rounded-xl bg-[#091219] text-teal-400 group-hover:bg-[#F2B84B] group-hover:text-[#1A1200] transition-colors flex items-center justify-center">
                    <x-icon name="shield-check" class="w-5 h-5" />
                </div>
                <span class="text-xs font-bold text-[#E8EEF1]">EPF and ETF</span>
            </a>

            <a href="{{ route('admin.finance.pnl.index') }}" class="p-4 bg-[#14262F] rounded-2xl border border-[#24404D] hover:border-[#F2B84B] shadow-xs flex flex-col items-center text-center gap-2 group transition-all">
                <div class="w-10 h-10 rounded-xl bg-[#091219] text-emerald-400 group-hover:bg-[#F2B84B] group-hover:text-[#1A1200] transition-colors flex items-center justify-center">
                    <x-icon name="trending-up" class="w-5 h-5" />
                </div>
                <span class="text-xs font-bold text-[#E8EEF1]">Profit &amp; Loss (P&amp;L)</span>
            </a>

            <a href="{{ route('admin.finance.income.index', ['month' => sprintf('%04d-%02d', $selectedYear, $selectedMonth)]) }}" class="p-4 bg-[#14262F] rounded-2xl border border-[#24404D] hover:border-[#F2B84B] shadow-xs flex flex-col items-center text-center gap-2 group transition-all">
                <div class="w-10 h-10 rounded-xl bg-[#091219] text-emerald-400 group-hover:bg-[#F2B84B] group-hover:text-[#1A1200] transition-colors flex items-center justify-center">
                    <x-icon name="arrow-down-left" class="w-5 h-5" />
                </div>
                <span class="text-xs font-bold text-[#E8EEF1]">Income Management</span>
            </a>

            <a href="{{ route('admin.finance.expenses.index', ['month' => sprintf('%04d-%02d', $selectedYear, $selectedMonth)]) }}" class="p-4 bg-[#14262F] rounded-2xl border border-[#24404D] hover:border-[#F2B84B] shadow-xs flex flex-col items-center text-center gap-2 group transition-all">
                <div class="w-10 h-10 rounded-xl bg-[#091219] text-rose-400 group-hover:bg-[#F2B84B] group-hover:text-[#1A1200] transition-colors flex items-center justify-center">
                    <x-icon name="arrow-up-right" class="w-5 h-5" />
                </div>
                <span class="text-xs font-bold text-[#E8EEF1]">Expense Management</span>
            </a>
        </div>

    </div>

    <!-- Chart.js Script for Grouped Bars -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const ctx = document.getElementById('incomeExpensesBarChart');
            if (!ctx) return;

            const trendData = @json($trendMonths);
            const labels = trendData.map(item => item.label);
            const incomeData = trendData.map(item => item.income);
            const expenseData = trendData.map(item => item.expenses);

            const isDark = () => document.documentElement.classList.contains('dark');
            const getChartPalette = () => {
                const dark = isDark();
                return {
                    incomeBg: dark ? '#F2B84B' : '#D97706',
                    incomeBorder: dark ? '#D99C2C' : '#B45309',
                    expenseBg: dark ? '#6FA3BA' : '#0284C7',
                    expenseBorder: dark ? '#528399' : '#0369A1',
                    tick: dark ? '#9DB1BB' : '#475569',
                    grid: dark ? '#24404D' : '#E2E8F0',
                    tooltipBg: dark ? '#091219' : '#0F172A',
                    tooltipBorder: dark ? '#24404D' : '#334155',
                    tooltipTitle: '#F8FAFC',
                    tooltipBody: '#CBD5E1',
                };
            };
            const p = getChartPalette();

            const financeBarChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: 'Income [▲ Inflow]',
                            data: incomeData,
                            backgroundColor: p.incomeBg,
                            borderColor: p.incomeBorder,
                            borderWidth: 1.5,
                            borderRadius: 6,
                            borderSkipped: false,
                        },
                        {
                            label: 'Expenses [▼ Cost]',
                            data: expenseData,
                            backgroundColor: p.expenseBg,
                            borderColor: p.expenseBorder,
                            borderWidth: 1.5,
                            borderRadius: 6,
                            borderSkipped: false,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false,
                    },
                    plugins: {
                        legend: {
                            display: false, // Customized header legend used
                        },
                        tooltip: {
                            backgroundColor: p.tooltipBg,
                            titleColor: p.tooltipTitle,
                            bodyColor: p.tooltipBody,
                            borderColor: p.tooltipBorder,
                            borderWidth: 1,
                            padding: 12,
                            boxPadding: 6,
                            usePointStyle: true,
                            callbacks: {
                                label: function(context) {
                                    const symbol = @json(finance_currency_symbol() . ' ');
                                    const decimals = {{ finance_currency_decimals() }};
                                    return ` ${context.dataset.label}: ${symbol}${context.parsed.y.toLocaleString('en-US', { minimumFractionDigits: decimals, maximumFractionDigits: decimals })}`;
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: {
                                display: false,
                                drawBorder: false,
                            },
                            ticks: {
                                color: p.tick,
                                font: {
                                    family: 'Inter, sans-serif',
                                    size: 11,
                                    weight: '600'
                                }
                            }
                        },
                        y: {
                            grid: {
                                color: p.grid,
                                drawBorder: false,
                            },
                            ticks: {
                                color: p.tick,
                                font: {
                                    family: 'Inter, sans-serif',
                                    size: 10
                                },
                                callback: function(value) {
                                    const symbol = @json(finance_currency_symbol() . ' ');
                                    if (value >= 1000000) return symbol + (value / 1000000).toFixed(1) + 'M';
                                    if (value >= 1000) return symbol + (value / 1000).toFixed(0) + 'k';
                                    return symbol + value;
                                }
                            }
                        }
                    }
                }
            });

            const syncFinanceChartTheme = () => {
                const next = getChartPalette();
                financeBarChart.data.datasets[0].backgroundColor = next.incomeBg;
                financeBarChart.data.datasets[0].borderColor = next.incomeBorder;
                financeBarChart.data.datasets[1].backgroundColor = next.expenseBg;
                financeBarChart.data.datasets[1].borderColor = next.expenseBorder;
                financeBarChart.options.plugins.tooltip.backgroundColor = next.tooltipBg;
                financeBarChart.options.plugins.tooltip.borderColor = next.tooltipBorder;
                financeBarChart.options.scales.x.ticks.color = next.tick;
                financeBarChart.options.scales.y.ticks.color = next.tick;
                financeBarChart.options.scales.y.grid.color = next.grid;
                financeBarChart.update('none');
            };

            window.addEventListener('inscript:theme-changed', syncFinanceChartTheme);
            new MutationObserver(syncFinanceChartTheme).observe(document.documentElement, { attributes: true, attributeFilter: ['class', 'data-theme'] });
        });
    </script>
</x-app-layout>