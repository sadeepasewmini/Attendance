<x-app-layout>
    <x-slot name="header">EPF and ETF Management</x-slot>
    <x-slot name="title">EPF and ETF Statutory Contributions &bull; Super Admin</x-slot>

    @php
        $employeeEpfRate = (float) \App\Models\Finance\FinanceSetting::get('employee_epf_rate', 8.00);
        $employerEpfRate = (float) \App\Models\Finance\FinanceSetting::get('employer_epf_rate', 12.00);
        $employeeEtfRate = (float) \App\Models\Finance\FinanceSetting::get('employee_etf_rate', 0.00);
        $employerEtfRate = (float) \App\Models\Finance\FinanceSetting::get('employer_etf_rate', 3.00);
        $totalEpfRate = $employeeEpfRate + $employerEpfRate;
        $totalEtfRate = $employeeEtfRate + $employerEtfRate;
        $totalStatutoryRate = $totalEpfRate + $totalEtfRate;
        $currencyCode = finance_currency_code();
        $currencySymbol = finance_currency_symbol();

        $totalGross = (float) ($currentPayroll->total_gross_salary ?? 0);
        $totalEmployeeEpf = (float) ($currentPayroll->total_employee_epf ?? round($totalGross * ($employeeEpfRate / 100.0), 2));
        $totalEmployerEpf = round($totalGross * ($employerEpfRate / 100.0), 2);
        $totalEpfRemittance = round($totalEmployeeEpf + $totalEmployerEpf, 2);
        $totalEmployeeEtf = round($totalGross * ($employeeEtfRate / 100.0), 2);
        $totalEmployerEtf = round($totalGross * ($employerEtfRate / 100.0), 2);
        $totalEtfRemittance = round($totalEmployeeEtf + $totalEmployerEtf, 2);
        $totalStatutoryDue = round($totalEpfRemittance + $totalEtfRemittance, 2);
    @endphp

    <div class="space-y-6" x-data="{ remittanceModal: false }">
        <!-- Page Banner -->
        <x-page-banner
            title="EPF and ETF Statutory Contributions"
            subtitle="Statutory contributions calculated on total monthly earnings &bull; EPF: {{ $employeeEpfRate }}% employee + {{ $employerEpfRate }}% employer &bull; ETF: {{ $employeeEtfRate > 0 ? $employeeEtfRate . '% employee + ' . $employerEtfRate . '% employer' : $employerEtfRate . '% employer only' }}"
            icon="shield-check"
            badge="SUPER ADMIN EXCLUSIVE"
            badgeIcon="shield-check"
        >
            <x-slot:actions>
                <div class="flex flex-wrap items-center gap-2">
                    <form method="GET" action="{{ route('admin.finance.epf.index') }}" class="flex items-center gap-2 bg-white/15 backdrop-blur-md border border-white/25 rounded-xl p-1.5 shadow-xs">
                        <span class="text-[11px] font-black uppercase text-white/90 tracking-wider px-1 hidden sm:inline" data-theme-ignore>Period:</span>
                        <input type="month" name="month" value="{{ $selectedMonth }}" aria-label="Select Payroll Month" class="text-xs font-bold rounded-lg border-white/25 py-1 px-2.5 focus:ring-2 focus:ring-white/50 focus:border-white">
                        <button type="submit" data-theme-ignore class="px-3 py-1.5 rounded-lg bg-white dark:bg-white hover:bg-[#F4F6F8] dark:hover:bg-[#F4F6F8] text-[#C71D21] text-xs font-black transition-all shadow-xs cursor-pointer">
                            Change
                        </button>
                    </form>

                    <a href="{{ route('admin.finance.epf.export', ['month' => $selectedMonth]) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-white/15 hover:bg-white/25 text-white border border-white/25 backdrop-blur-md transition-all">
                        <x-icon name="download" class="w-3.5 h-3.5 text-white" />
                        <span>Export Schedule (CSV)</span>
                    </a>

                    <button type="button" @click="remittanceModal = true" data-theme-ignore class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-black bg-white dark:bg-white hover:bg-[#F4F6F8] dark:hover:bg-[#F4F6F8] text-[#C71D21] border border-white/80 transition-all shadow-md shadow-black/10 cursor-pointer">
                        <x-icon name="plus-circle" class="w-3.5 h-3.5 text-[#C71D21]" />
                        <span>Record Remittance</span>
                    </button>
                </div>
            </x-slot:actions>
        </x-page-banner>

        <!-- Statutory Rate Cards Strip -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <!-- 1. Total Earnings Base -->
            <div class="bg-[#14262F] rounded-2xl p-5 border border-[#24404D] shadow-sm">
                <span class="text-[10px] font-black uppercase text-[#9DB1BB] tracking-wider block">1. Total Monthly Earnings Base</span>
                <div class="mt-1 flex items-baseline gap-1">
                    <span class="text-xs font-bold text-[#9DB1BB]">{{ $currencyCode }}</span>
                    <span class="text-2xl font-black text-[#E8EEF1] font-mono tabular-nums">
                        {{ finance_money($totalGross, showSymbol: false) }}
                    </span>
                </div>
                <p class="text-[11px] text-[#9DB1BB] mt-1 font-medium">Statutory calculation base for all active staff</p>
            </div>

            <!-- 2. EPF Total -->
            <div class="bg-[#14262F] rounded-2xl p-5 border border-[#24404D] shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-black uppercase text-[#F2B84B] tracking-wider block">2. EPF Contribution ({{ $totalEpfRate }}%)</span>
                    <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-[#F2B84B]/15 text-[#F2B84B] border border-[#F2B84B]/30">{{ $employeeEpfRate }}% + {{ $employerEpfRate }}%</span>
                </div>
                <div class="mt-1 flex items-baseline gap-1">
                    <span class="text-xs font-bold text-[#F2B84B]">{{ $currencyCode }}</span>
                    <span class="text-2xl font-black text-[#F2B84B] font-mono tabular-nums">
                        {{ finance_money($totalEpfRemittance, showSymbol: false) }}
                    </span>
                </div>
                <div class="text-[10px] text-[#9DB1BB] mt-1 space-y-0.5">
                    <div>Employee ({{ $employeeEpfRate }}%): <strong class="text-[#E8EEF1] font-mono">{{ finance_money($totalEmployeeEpf) }}</strong></div>
                    <div>Employer ({{ $employerEpfRate }}%): <strong class="text-amber-300 font-mono">{{ finance_money($totalEmployerEpf) }}</strong></div>
                </div>
            </div>

            <!-- 3. ETF Total -->
            <div class="bg-[#14262F] rounded-2xl p-5 border border-[#24404D] shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-black uppercase text-cyan-400 tracking-wider block">3. ETF Contribution ({{ $totalEtfRate }}%)</span>
                    <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-cyan-400/15 text-cyan-300 border border-cyan-400/30">{{ $employeeEtfRate > 0 ? $employeeEtfRate . '% + ' . $employerEtfRate . '%' : 'Employer Only' }}</span>
                </div>
                <div class="mt-1 flex items-baseline gap-1">
                    <span class="text-xs font-bold text-cyan-400">{{ $currencyCode }}</span>
                    <span class="text-2xl font-black text-cyan-300 font-mono tabular-nums">
                        {{ finance_money($totalEtfRemittance, showSymbol: false) }}
                    </span>
                </div>
                @if($employeeEtfRate > 0)
                    <div class="text-[10px] text-[#9DB1BB] mt-1 space-y-0.5">
                        <div>Employee ({{ $employeeEtfRate }}%): <strong class="text-[#E8EEF1] font-mono">{{ finance_money($totalEmployeeEtf) }}</strong></div>
                        <div>Employer ({{ $employerEtfRate }}%): <strong class="text-cyan-300 font-mono">{{ finance_money($totalEmployerEtf) }}</strong></div>
                    </div>
                @else
                    <p class="text-[11px] text-[#9DB1BB] mt-1 font-medium">100% paid by company &bull; Employees pay {{ finance_money(0) }}</p>
                @endif
            </div>

            <!-- 4. Total Statutory Liability -->
            <div class="bg-[#14262F] rounded-2xl p-5 border border-[#24404D] shadow-sm">
                <span class="text-[10px] font-black uppercase text-emerald-400 tracking-wider block">4. Total Statutory Due ({{ $totalStatutoryRate }}%)</span>
                <div class="mt-1 flex items-baseline gap-1">
                    <span class="text-xs font-bold text-emerald-400">{{ $currencyCode }}</span>
                    <span class="text-2xl font-black text-emerald-300 font-mono tabular-nums">
                        {{ finance_money($totalStatutoryDue, showSymbol: false) }}
                    </span>
                </div>
                <div class="mt-1 flex items-center justify-between">
                    <span class="text-[10px] uppercase font-bold text-[#9DB1BB]">Remittance:</span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase {{ ($currentPayment && $currentPayment->status === 'settled') ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'bg-amber-500/20 text-amber-300 border border-amber-500/30' }}">
                        {{ $currentPayment ? $currentPayment->status : 'Pending' }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Statutory Accounting Principle Callout -->
        <div class="p-4 rounded-2xl bg-[#091219] border border-[#24404D] flex items-start gap-3">
            <x-icon name="info" class="w-5 h-5 text-[#F2B84B] shrink-0 mt-0.5" />
            <div class="text-xs text-[#9DB1BB] leading-relaxed space-y-1">
                <p><strong class="text-[#E8EEF1]">Statutory Rule (Sri Lanka):</strong> Only employee EPF ({{ $employeeEpfRate }}%) and income tax withheld reduce net salary payout to staff.</p>
                <p>Employer EPF ({{ $employerEpfRate }}%) and Employer ETF ({{ $employerEtfRate }}%) are statutory corporate contributions paid directly by the company. They do not reduce employee take-home pay, are treated as company costs, and are recognized in P&amp;L operating expenses.</p>
            </div>
        </div>

        <!-- SECTION 1: EPF REMITTANCE SCHEDULE -->
        <div class="bg-[#14262F] rounded-2xl border border-[#24404D] shadow-sm overflow-hidden p-5 sm:p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-[#24404D]">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-wider bg-[#F2B84B] text-[#1A1200]">
                            Section 1: EPF
                        </span>
                        <h2 class="text-base font-black text-[#E8EEF1] tracking-tight">
                            Employees' Provident Fund (EPF) Remittance Schedule
                        </h2>
                    </div>
                    <p class="text-xs text-[#9DB1BB] mt-0.5">
                        Central Bank of Sri Lanka &bull; Total Contribution: {{ $totalEpfRate }}% ({{ $employeeEpfRate }}% Employee Deducted + {{ $employerEpfRate }}% Employer Company Cost)
                    </p>
                </div>

                <div class="flex items-center gap-2 self-start sm:self-auto">
                    <span class="text-xs font-bold text-[#9DB1BB]">Total EPF:</span>
                    <span class="text-sm font-black text-[#F2B84B] font-mono tabular-nums px-2.5 py-1 rounded-xl bg-[#091219] border border-[#24404D]">
                        {{ finance_money($totalEpfRemittance) }}
                    </span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs min-w-[640px]">
                    <thead>
                        <tr class="border-b border-[#24404D] bg-[#091219] text-[#9DB1BB] text-[11px] font-black uppercase tracking-wider">
                            <th class="py-3 px-4">Employee ID</th>
                            <th class="py-3 px-4">Employee Full Name</th>
                            <th class="py-3 px-4 text-right">Monthly Earnings ({{ $currencyCode }})</th>
                            <th class="py-3 px-4 text-right">Employee {{ (float) $employeeEpfRate }}% (Deducted)</th>
                            <th class="py-3 px-4 text-right">Employer {{ (float) $employerEpfRate }}% (Company Cost)</th>
                            <th class="py-3 px-4 text-right">Total EPF Remittance ({{ (float) ($employeeEpfRate + $employerEpfRate) }}%)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#24404D]/60 text-[#E8EEF1]">
                        @if($currentPayroll && $currentPayroll->items->count() > 0)
                            @foreach($currentPayroll->items as $item)
                                @php
                                    $itemGross = (float) $item->gross_salary;
                                    $itemEmp8 = (float) $item->employee_epf_amount;
                                    $itemEmpr12 = round($itemGross * ($employerEpfRate / 100.0), 2);
                                    $itemTotalEpf = round($itemEmp8 + $itemEmpr12, 2);
                                @endphp
                                <tr class="hover:bg-[#091219]/60 transition-colors">
                                    <td class="py-3 px-4 font-bold text-[#9DB1BB] font-mono">{{ $item->employee->employee_id }}</td>
                                    <td class="py-3 px-4 font-black text-[#E8EEF1]">{{ $item->employee->full_name }}</td>
                                    <td class="py-3 px-4 text-right font-mono tabular-nums text-[#E8EEF1]">
                                        {{ finance_money($itemGross) }}
                                    </td>
                                    <td class="py-3 px-4 text-right font-mono tabular-nums text-[#F2B84B] font-bold">
                                        {{ finance_money($itemEmp8) }}
                                    </td>
                                    <td class="py-3 px-4 text-right font-mono tabular-nums text-amber-300 font-bold">
                                        {{ finance_money($itemEmpr12) }}
                                    </td>
                                    <td class="py-3 px-4 text-right font-mono tabular-nums text-emerald-400 font-black">
                                        {{ finance_money($itemTotalEpf) }}
                                    </td>
                                </tr>
                            @endforeach
                            <!-- EPF Totals Row -->
                            <tr class="bg-[#091219] font-black border-t-2 border-[#24404D]">
                                <td colspan="2" class="py-3 px-4 uppercase tracking-wider text-xs text-[#E8EEF1]">
                                    Total EPF Remittance ({{ $currentPayroll->total_employees }} Staff)
                                </td>
                                <td class="py-3 px-4 text-right font-mono tabular-nums text-xs text-[#E8EEF1]">
                                    {{ finance_money($totalGross) }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono tabular-nums text-xs text-[#F2B84B]">
                                    {{ finance_money($totalEmployeeEpf) }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono tabular-nums text-xs text-amber-300">
                                    {{ finance_money($totalEmployerEpf) }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono tabular-nums text-sm text-emerald-400">
                                    {{ finance_money($totalEpfRemittance) }}
                                </td>
                            </tr>
                        @else
                            <tr>
                                <td colspan="6" class="py-8 text-center text-[#9DB1BB] font-medium">
                                    No payroll records calculated for {{ Carbon\Carbon::parse($selectedMonth.'-01')->format('F Y') }}. Please generate monthly payroll first.
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>

        <!-- SECTION 2: ETF REMITTANCE SCHEDULE -->
        <div class="bg-[#14262F] rounded-2xl border border-[#24404D] shadow-sm overflow-hidden p-5 sm:p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-[#24404D]">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-wider bg-cyan-500 text-[#091219]">
                            Section 2: ETF
                        </span>
                        <h2 class="text-base font-black text-[#E8EEF1] tracking-tight">
                            Employees' Trust Fund (ETF) Remittance Schedule
                        </h2>
                    </div>
                    <p class="text-xs text-[#9DB1BB] mt-0.5">
                        Employees' Trust Fund Board Sri Lanka &bull; Total Contribution: {{ $totalEtfRate }}% ({{ $employeeEtfRate > 0 ? $employerEtfRate . '% Employer • ' . $employeeEtfRate . '% Employee' : '100% Employer Company Cost • 0% Employee' }})
                    </p>
                </div>

                <div class="flex items-center gap-2 self-start sm:self-auto">
                    <span class="text-xs font-bold text-[#9DB1BB]">Total ETF:</span>
                    <span class="text-sm font-black text-cyan-300 font-mono tabular-nums px-2.5 py-1 rounded-xl bg-[#091219] border border-[#24404D]">
                        {{ finance_money($totalEtfRemittance) }}
                    </span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs min-w-[640px]">
                    <thead>
                        <tr class="border-b border-[#24404D] bg-[#091219] text-[#9DB1BB] text-[11px] font-black uppercase tracking-wider">
                            <th class="py-3 px-4">Employee ID</th>
                            <th class="py-3 px-4">Employee Full Name</th>
                            <th class="py-3 px-4 text-right">Monthly Earnings ({{ $currencyCode }})</th>
                            <th class="py-3 px-4 text-center">Employee Share ({{ (float) $employeeEtfRate }}%)</th>
                            <th class="py-3 px-4 text-right">Employer ETF {{ (float) $employerEtfRate }}% (Company Cost)</th>
                            <th class="py-3 px-4 text-right">Total ETF Remittance ({{ (float) $totalEtfRate }}%)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#24404D]/60 text-[#E8EEF1]">
                        @if($currentPayroll && $currentPayroll->items->count() > 0)
                            @foreach($currentPayroll->items as $item)
                                @php
                                    $itemGross = (float) $item->gross_salary;
                                    $itemEmployeeEtf = round($itemGross * ($employeeEtfRate / 100.0), 2);
                                    $itemEtf3 = round($itemGross * ($employerEtfRate / 100.0), 2);
                                    $itemTotalEtf = round($itemEmployeeEtf + $itemEtf3, 2);
                                @endphp
                                <tr class="hover:bg-[#091219]/60 transition-colors">
                                    <td class="py-3 px-4 font-bold text-[#9DB1BB] font-mono">{{ $item->employee->employee_id }}</td>
                                    <td class="py-3 px-4 font-black text-[#E8EEF1]">{{ $item->employee->full_name }}</td>
                                    <td class="py-3 px-4 text-right font-mono tabular-nums text-[#E8EEF1]">
                                        {{ finance_money($itemGross) }}
                                    </td>
                                    <td class="py-3 px-4 text-center font-mono text-[11px] text-[#9DB1BB]">
                                        {{ finance_money($itemEmployeeEtf) }} ({{ (float) $employeeEtfRate }}%)
                                    </td>
                                    <td class="py-3 px-4 text-right font-mono tabular-nums text-cyan-300 font-bold">
                                        {{ finance_money($itemEtf3) }}
                                    </td>
                                    <td class="py-3 px-4 text-right font-mono tabular-nums text-cyan-300 font-black">
                                        {{ finance_money($itemTotalEtf) }}
                                    </td>
                                </tr>
                            @endforeach
                            <!-- ETF Totals Row -->
                            <tr class="bg-[#091219] font-black border-t-2 border-[#24404D]">
                                <td colspan="2" class="py-3 px-4 uppercase tracking-wider text-xs text-[#E8EEF1]">
                                    Total ETF Remittance ({{ $currentPayroll->total_employees }} Staff)
                                </td>
                                <td class="py-3 px-4 text-right font-mono tabular-nums text-xs text-[#E8EEF1]">
                                    {{ finance_money($totalGross) }}
                                </td>
                                <td class="py-3 px-4 text-center text-xs text-[#9DB1BB]">
                                    {{ finance_money($totalEmployeeEtf) }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono tabular-nums text-xs text-cyan-300">
                                    {{ finance_money($totalEmployerEtf) }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono tabular-nums text-sm text-cyan-300">
                                    {{ finance_money($totalEtfRemittance) }}
                                </td>
                            </tr>
                        @else
                            <tr>
                                <td colspan="6" class="py-8 text-center text-[#9DB1BB] font-medium">
                                    No payroll records calculated for {{ Carbon\Carbon::parse($selectedMonth.'-01')->format('F Y') }}. Please generate monthly payroll first.
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Historical Statutory Remittances -->
        <div class="bg-[#14262F] rounded-2xl border border-[#24404D] shadow-sm overflow-hidden p-5 sm:p-6 space-y-3">
            <h3 class="text-sm font-black text-[#E8EEF1] uppercase tracking-wider">
                Statutory Remittance History (Central Bank EPF &bull; ETF Board)
            </h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs min-w-[640px]">
                    <thead>
                        <tr class="border-b border-[#24404D] bg-[#091219] text-[#9DB1BB] text-[11px] font-black uppercase tracking-wider">
                            <th class="py-3 px-4">Period Month</th>
                            <th class="py-3 px-4 text-right">Employee EPF {{ $employeeEpfRate }}%</th>
                            <th class="py-3 px-4 text-right">Remitted Amount ({{ $currencyCode }})</th>
                            <th class="py-3 px-4">Payment Date</th>
                            <th class="py-3 px-4">Payment Reference</th>
                            <th class="py-3 px-4">Bank</th>
                            <th class="py-3 px-4 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#24404D]/60 text-[#E8EEF1]">
                        @forelse($payments as $p)
                            <tr class="hover:bg-[#091219]/60 transition-colors">
                                <td class="py-3 px-4 font-bold text-[#E8EEF1] font-mono">{{ Carbon\Carbon::parse($p->period_month)->format('M Y') }}</td>
                                <td class="py-3 px-4 text-right font-bold text-[#F2B84B] font-mono tabular-nums">
                                    {{ finance_money($p->total_employee_epf_amount) }}
                                </td>
                                <td class="py-3 px-4 text-right font-black text-emerald-400 font-mono tabular-nums">
                                    {{ finance_money($p->amount_paid) }}
                                </td>
                                <td class="py-3 px-4 text-[#9DB1BB] font-mono">{{ $p->payment_date ? $p->payment_date->format('M d, Y') : '-' }}</td>
                                <td class="py-3 px-4 font-mono font-bold text-[#E8EEF1]">{{ $p->payment_reference }}</td>
                                <td class="py-3 px-4 text-[#9DB1BB]">{{ $p->bank_name ?: '-' }}</td>
                                <td class="py-3 px-4 text-center">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase {{ $p->status === 'settled' ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'bg-amber-500/20 text-amber-300 border border-amber-500/30' }}">
                                        {{ $p->status }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-6 text-center text-[#9DB1BB] font-medium">No remittance payments recorded yet. Click Record Remittance above to record proof of payment.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- MODAL: RECORD REMITTANCE -->
        <div x-show="remittanceModal" @keydown.escape.window="remittanceModal = false" @pointerdown="if ($event.target === $el) $el.dataset.bd = '1'; else delete $el.dataset.bd;" @click.self="if ($el.dataset.bd === '1') { delete $el.dataset.bd; remittanceModal = false; }" class="fixed inset-0 z-50 overflow-y-auto bg-black/70 backdrop-blur-xs flex items-end md:items-center justify-center p-0 md:p-4" x-cloak>
            <div class="bg-[#14262F] rounded-t-2xl md:rounded-2xl md:max-w-md w-full p-5 pb-[calc(1.25rem+env(safe-area-inset-bottom,0px))] md:p-6 max-h-[90dvh] overflow-y-auto shadow-2xl border border-[#24404D] space-y-4 text-[#E8EEF1]">
                <h3 class="text-base font-black text-[#F2B84B]">Record Statutory Remittance Payment</h3>
                <p class="text-xs text-[#9DB1BB]">Record proof of statutory payment made to the Department of Labour / Central Bank EPF or ETF Board.</p>
                @php
                    $remittanceConfirm = [
                        'title' => 'Record statutory remittance?',
                        'message' => "Record statutory remittance payment for {$selectedMonth}? This will mark the period as remitted in the statutory ledger.",
                        'variant' => 'warning',
                        'icon' => 'check',
                        'confirmText' => 'Record Remittance',
                        'submittingText' => 'Recording…',
                    ];
                @endphp
                <form method="POST" action="{{ route('admin.finance.epf.storeRemittance') }}" enctype="multipart/form-data" class="space-y-3" data-confirm='@json($remittanceConfirm)'>
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-[#E8EEF1] mb-1">Period Month *</label>
                        <input type="month" name="period_month" value="{{ $selectedMonth }}" required class="w-full text-xs font-semibold rounded-xl border-[#24404D] bg-[#091219] text-[#E8EEF1] p-2.5 focus:ring-[#F2B84B] focus:border-[#F2B84B]">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#E8EEF1] mb-1">Total Employee EPF Withheld ({{ $currencyCode }}) *</label>
                        <input type="number" step="0.01" name="total_employee_epf_amount" value="{{ (float) ($currentPayroll->total_employee_epf ?? 0) }}" required class="w-full text-xs font-semibold rounded-xl border-[#24404D] bg-[#091219] text-[#E8EEF1] p-2.5 focus:ring-[#F2B84B] focus:border-[#F2B84B]">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#E8EEF1] mb-1">Amount Paid ({{ $currencyCode }}) *</label>
                        <input type="number" step="0.01" name="amount_paid" value="{{ (float) ($currentPayroll->total_employee_epf ?? 0) }}" required class="w-full text-xs font-semibold rounded-xl border-[#24404D] bg-[#091219] text-[#E8EEF1] p-2.5 focus:ring-[#F2B84B] focus:border-[#F2B84B]">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-bold text-[#E8EEF1] mb-1">Payment Date *</label>
                            <input type="date" name="payment_date" value="{{ date('Y-m-d') }}" required class="w-full text-xs font-semibold rounded-xl border-[#24404D] bg-[#091219] text-[#E8EEF1] p-2.5 focus:ring-[#F2B84B] focus:border-[#F2B84B]">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#E8EEF1] mb-1">Bank Name</label>
                            <input type="text" name="bank_name" placeholder="e.g. Commercial Bank" class="w-full text-xs font-semibold rounded-xl border-[#24404D] bg-[#091219] text-[#E8EEF1] p-2.5 focus:ring-[#F2B84B] focus:border-[#F2B84B]">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#E8EEF1] mb-1">Payment Reference / Cheque No *</label>
                        <input type="text" name="payment_reference" required placeholder="e.g. CHQ-901234 or EPF-REMIT-202611" class="w-full text-xs font-semibold rounded-xl border-[#24404D] bg-[#091219] text-[#E8EEF1] p-2.5 focus:ring-[#F2B84B] focus:border-[#F2B84B]">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#E8EEF1] mb-1">Remittance Receipt (PDF/Image)</label>
                        <input type="file" name="receipt" class="w-full text-xs text-[#9DB1BB] file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-[#091219] file:text-[#E8EEF1] hover:file:bg-[#24404D]">
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" @click="remittanceModal = false" class="px-4 py-2 rounded-xl text-xs font-bold text-[#9DB1BB] hover:text-white">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-xl text-xs font-black bg-[#F2B84B] hover:bg-[#e0a738] text-[#1A1200]">Save Remittance</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>