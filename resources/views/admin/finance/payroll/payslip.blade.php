<x-app-layout>
    <x-slot name="header">Payslip &bull; {{ $item->payslip_number }} ({{ $item->employee->full_name }})</x-slot>
    <x-slot name="title">Payslip {{ $item->payslip_number }} - {{ $item->employee->full_name }}</x-slot>

    <div class="space-y-6 max-w-4xl mx-auto">
    <!-- Action Bar (Hidden on Print) -->
    <div class="flex items-center justify-between gap-4 print:hidden">
        <a href="{{ route('admin.finance.payroll.show', $payroll) }}" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold bg-white text-slate-800 hover:bg-slate-50 transition-colors border border-slate-200">
            &larr; Back to Payroll Breakdown
        </a>

        <button type="button" onclick="window.print()" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold bg-[#E4262A] text-white hover:bg-[#C91F23] transition-colors shadow-sm cursor-pointer">
            <x-icon name="printer" class="w-4 h-4" />
            <span>Print Payslip</span>
        </button>
    </div>

    <!-- PRINTABLE PAYSLIP CONTAINER -->
    <div class="printable-slip bg-white rounded-2xl border border-slate-200 p-6 sm:p-10 shadow-sm space-y-8 print:border-0 print:shadow-none print:p-0 text-slate-800">
        <!-- Payslip Header -->
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 border-b border-slate-200 pb-6">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <span class="w-3 h-3 rounded-full bg-[#E4262A]"></span>
                    <h1 class="text-xl font-black text-slate-900 tracking-tight">{{ \App\Models\Setting::get('company_name', 'INSCRIPT (PVT) LTD') }}</h1>
                </div>
                <p class="text-xs text-slate-500 font-medium">{{ \App\Models\Setting::get('company_address', 'Hudson Road, Waratanna, Halloluwa, Kandy, Sri Lanka') }}</p>
                <p class="text-xs text-slate-500 font-medium">Email: {{ \App\Models\Setting::get('company_email', 'info@inscript.lk') }} &bull; Tel: {{ \App\Models\Setting::get('company_phone', '+94 70 7000 101') }}</p>
            </div>
            <div class="text-left sm:text-right space-y-1">
                <span class="px-3 py-1 rounded-full text-xs font-black bg-rose-50 dark:bg-rose-500/15 text-rose-700 dark:text-rose-300 border border-rose-200/80 dark:border-rose-500/30 uppercase tracking-wider inline-block">
                    CONFIDENTIAL PAYSLIP
                </span>
                <p class="text-xs font-bold text-slate-800">Payslip No: <code class="text-slate-900">{{ $item->payslip_number }}</code></p>
                <p class="text-xs text-slate-500">Pay Period: <strong class="text-slate-800">{{ $payroll->payroll_month->format('F Y') }}</strong></p>
            </div>
        </div>

        <!-- Employee & Bank Info Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 bg-slate-50/70 p-4 sm:p-5 rounded-2xl border border-slate-100 text-xs">
            <div class="space-y-1.5">
                <div class="flex justify-between sm:justify-start sm:gap-6">
                    <span class="text-slate-400 font-semibold w-28">Employee Name:</span>
                    <span class="font-black text-slate-900">{{ $item->employee->full_name }}</span>
                </div>
                <div class="flex justify-between sm:justify-start sm:gap-6">
                    <span class="text-slate-400 font-semibold w-28">Employee ID:</span>
                    <span class="font-bold text-slate-800">{{ $item->employee->employee_id }}</span>
                </div>
                <div class="flex justify-between sm:justify-start sm:gap-6">
                    <span class="text-slate-400 font-semibold w-28">Designation:</span>
                    <span class="font-bold text-slate-800">{{ $item->employee->job_position }}</span>
                </div>
                <div class="flex justify-between sm:justify-start sm:gap-6">
                    <span class="text-slate-400 font-semibold w-28">Shift Assigned:</span>
                    <span class="font-medium text-slate-700">{{ $item->employee->shift->name ?? 'Standard Day Shift' }}</span>
                </div>
            </div>

            <div class="space-y-1.5">
                <div class="flex justify-between sm:justify-start sm:gap-6">
                    <span class="text-slate-400 font-semibold w-28">Bank Name:</span>
                    <span class="font-bold text-slate-800">{{ $item->employee->salary->bank_name ?? 'Commercial Bank' }}</span>
                </div>
                <div class="flex justify-between sm:justify-start sm:gap-6">
                    <span class="text-slate-400 font-semibold w-28">Account No:</span>
                    <span class="font-bold text-slate-800">{{ $item->employee->salary->account_number ?? 'N/A' }}</span>
                </div>
                <div class="flex justify-between sm:justify-start sm:gap-6">
                    <span class="text-slate-400 font-semibold w-28">Payment Method:</span>
                    <span class="font-bold text-slate-800 uppercase">{{ ucwords(str_replace('_', ' ', $item->employee->salary->payment_method ?? 'Bank Transfer')) }}</span>
                </div>
                <div class="flex justify-between sm:justify-start sm:gap-6">
                    <span class="text-slate-400 font-semibold w-28">Payment Status:</span>
                    <span class="font-black uppercase {{ $item->payment_status === 'paid' ? 'text-emerald-700' : 'text-amber-700' }}">
                        {{ $item->payment_status }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Office Hours Performance Audit Card -->
        <div class="p-4 rounded-xl border border-slate-200 bg-white text-xs space-y-2">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <span class="font-black uppercase tracking-wider text-[11px] text-slate-700">Office Working Hours Audit</span>
                @if($item->is_office_time_reduced)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-black bg-rose-100 dark:bg-rose-500/15 text-rose-800 dark:text-rose-300 border border-rose-200 dark:border-rose-500/30">
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-600 dark:bg-rose-400"></span>
                        Status: Office Hours Below Requirement &bull; Additional Pay Reduction: {{ (float) finance_setting('office_reduction_penalty_percent', 50) }}% &bull; Basic Salary: Unchanged
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-black bg-emerald-100 dark:bg-emerald-500/15 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/30">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 dark:bg-emerald-400"></span>
                        Status: Requirement Met &bull; Additional Pay: 100% Paid &bull; Basic Salary: Unchanged
                    </span>
                @endif
            </div>
            <div class="grid grid-cols-3 gap-2 pt-1 text-center">
                <div class="bg-slate-50 p-2 rounded-lg">
                    <span class="text-[10px] text-slate-400 font-bold block">Required Office Hours</span>
                    <span class="font-black text-slate-800 text-sm">{{ number_format((float) $item->required_office_hours, 1) }} hrs</span>
                </div>
                <div class="bg-slate-50 p-2 rounded-lg">
                    <span class="text-[10px] text-slate-400 font-bold block">Actual Office Hours</span>
                    <span class="font-black text-slate-800 text-sm">{{ number_format((float) $item->actual_office_hours, 1) }} hrs</span>
                </div>
                <div class="p-2 rounded-lg border {{ $item->shortfall_hours > 0 ? 'bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border-rose-200/80 dark:border-rose-500/30' : 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border-emerald-200/80 dark:border-emerald-500/30' }}">
                    <span class="text-[10px] font-bold block">Office Hours Difference</span>
                    <span class="font-black text-sm">{{ (float) $item->actual_office_hours < (float) $item->required_office_hours ? '-' : '+' }}{{ number_format(abs((float) $item->actual_office_hours - (float) $item->required_office_hours), 1) }} hrs</span>
                </div>
            </div>
        </div>

        <!-- Earnings & Deductions Tables -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-xs">
            <!-- EARNINGS TABLE -->
            <div class="space-y-3">
                <h4 class="font-black uppercase text-slate-900 tracking-wider text-xs border-b border-slate-200 pb-2 flex items-center justify-between">
                    <span>Earnings</span>
                    <span class="text-[10px] text-slate-400">Amount ({{ finance_currency_code() }})</span>
                </h4>
                <div class="space-y-2">
                    <div class="flex items-center justify-between py-1">
                        <div>
                            <span class="font-bold text-slate-800">Basic Salary</span>
                            <span class="text-[10px] text-emerald-600 block font-semibold">Fixed standard basic (Unchanged)</span>
                        </div>
                        <span class="font-black text-slate-900">{{ finance_money($item->basic_salary) }}</span>
                    </div>

                    <div class="flex items-center justify-between py-1">
                        <div>
                            <span class="font-bold text-slate-800">Overtime (OT) Pay</span>
                            <span class="text-[10px] text-slate-400 block font-normal">{{ number_format((float) $item->ot_hours, 1) }} hrs</span>
                        </div>
                        <span class="font-bold text-slate-800">{{ finance_money($item->calculated_ot_amount) }}</span>
                    </div>

                    <div class="flex items-center justify-between py-1">
                        <div>
                            <span class="font-bold text-slate-800">Weekend Work Pay</span>
                            <span class="text-[10px] text-slate-400 block font-normal">{{ $item->weekend_days }} days</span>
                        </div>
                        <span class="font-bold text-slate-800">{{ finance_money($item->calculated_weekend_amount) }}</span>
                    </div>

                    <div class="flex items-center justify-between py-1">
                        <div>
                            <span class="font-bold text-slate-800">Night Work Pay</span>
                            <span class="text-[10px] text-slate-400 block font-normal">{{ (int) $item->overnight_hours }} {{ (int) $item->overnight_hours === 1 ? 'day' : 'days' }}</span>
                        </div>
                        <span class="font-bold text-slate-800">{{ finance_money($item->calculated_overnight_amount) }}</span>
                    </div>

                    <div class="flex items-center justify-between py-1">
                        <div>
                            <span class="font-bold text-slate-800">Work From Home (WFH) Pay</span>
                            <span class="text-[10px] text-slate-400 block font-normal">{{ $item->wfh_days }} days allowance</span>
                        </div>
                        <span class="font-bold text-slate-800">{{ finance_money($item->calculated_wfh_allowance) }}</span>
                    </div>

                    <!-- Step 1 & Step 3 Subtotal -->
                    <div class="py-1.5 px-2.5 rounded-lg bg-slate-50 border border-slate-200/80 space-y-1">
                        <div class="flex items-center justify-between text-slate-700 font-bold">
                            <span>Total Additional Pay (Step 1)</span>
                            <span>{{ finance_money($item->total_additional_earnings) }}</span>
                        </div>
                        @if($item->is_office_time_reduced)
                            <div class="flex items-center justify-between text-rose-600 font-semibold text-[11px]">
                                <span>&minus; {{ (float) finance_setting('office_reduction_penalty_percent', 50) }}% Shortfall Reduction (Step 3)</span>
                                <span>&minus;{{ finance_money($item->office_time_deduction_amount) }}</span>
                            </div>
                            <div class="flex items-center justify-between text-slate-900 font-black border-t border-slate-200 pt-1">
                                <span>Adjusted Additional Pay</span>
                                <span>{{ finance_money($item->total_additional_earnings - $item->office_time_deduction_amount) }}</span>
                            </div>
                        @else
                            <div class="flex items-center justify-between text-emerald-700 font-semibold text-[11px]">
                                <span>100% Additional Pay Paid (No Shortfall)</span>
                                <span>{{ finance_money($item->total_additional_earnings) }}</span>
                            </div>
                        @endif
                    </div>

                    @php
                        $adjustedAdditionalPay = round((float) $item->total_additional_earnings - (float) $item->office_time_deduction_amount, 2);
                        $bonusAdjustment = round((float) $item->gross_salary - ((float) $item->basic_salary + $adjustedAdditionalPay), 2);
                    @endphp
                    @if(abs($bonusAdjustment) >= 0.01)
                        <div class="flex items-center justify-between py-1">
                            <div>
                                <span class="font-bold {{ $bonusAdjustment >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">Bonus / Salary Adjustment</span>
                                <span class="text-[10px] text-slate-400 block font-normal">Manual payroll adjustment</span>
                            </div>
                            <span class="font-bold {{ $bonusAdjustment >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                                {{ $bonusAdjustment >= 0 ? '+' : '−' }}{{ finance_money(abs($bonusAdjustment)) }}
                            </span>
                        </div>
                    @endif

                    <div class="pt-3 border-t border-slate-200 flex items-center justify-between font-black">
                        <div>
                            <span class="uppercase text-slate-900 block">Gross Salary (Step 4)</span>
                            <span class="text-[10px] text-slate-400 font-normal">Basic Salary + Adjusted Additional Pay{{ abs($bonusAdjustment) >= 0.01 ? ' + Adjustments' : '' }}</span>
                        </div>
                        <span class="text-sm text-slate-900">{{ finance_money($item->gross_salary) }}</span>
                    </div>
                </div>
            </div>

            <!-- DEDUCTIONS TABLE -->
            <div class="space-y-3">
                <h4 class="font-black uppercase text-slate-900 tracking-wider text-xs border-b border-slate-200 pb-2 flex items-center justify-between">
                    <span>Authorized Deductions</span>
                    <span class="text-[10px] text-slate-400">Amount ({{ finance_currency_code() }})</span>
                </h4>
                <div class="space-y-2">
                    <!-- Employee EPF Only -->
                    <div class="flex items-center justify-between py-1">
                        <div>
                            <span class="font-bold text-teal-800">Employee EPF ({{ (float) finance_setting('employee_epf_rate', 8) }}% Only) (Step 5)</span>
                            <span class="text-[10px] text-slate-400 block font-normal">{{ (float) finance_setting('employee_epf_rate', 8) }}% of Gross Salary (No Employer EPF, No ETF)</span>
                        </div>
                        <span class="font-black text-teal-700">
                            &minus;{{ finance_money($item->employee_epf_amount) }}
                        </span>
                    </div>

                    @if($item->other_deductions > 0)
                        <div class="flex items-center justify-between py-1">
                            <div>
                                <span class="font-bold text-slate-800">Other Authorized Deductions</span>
                                <span class="text-[10px] text-slate-400 block font-normal">{{ $item->other_deductions_notes ?: 'Manual deduction' }}</span>
                            </div>
                            <span class="font-bold text-slate-800">&minus;{{ finance_money($item->other_deductions) }}</span>
                        </div>
                    @else
                        <div class="flex items-center justify-between py-1 text-slate-400">
                            <span>Other Authorized Deductions</span>
                            <span>{{ finance_money(0) }}</span>
                        </div>
                    @endif

                    <div class="pt-3 border-t border-slate-200 flex items-center justify-between font-black">
                        <span class="uppercase text-slate-900">Total Deductions</span>
                        <span class="text-sm text-teal-800">
                            &minus;{{ finance_money($item->employee_epf_amount + $item->other_deductions) }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- NET SALARY CALLOUT BOX -->
        <div class="bg-slate-900 text-white rounded-2xl p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="text-xs uppercase tracking-widest text-slate-400 font-bold block">NET SALARY PAYABLE (Step 6)</span>
                <p class="text-xs text-slate-300 mt-0.5">Gross Salary &minus; Employee EPF ({{ (float) finance_setting('employee_epf_rate', 8) }}%) &minus; Authorized Deductions</p>
            </div>
                <span class="text-xs text-slate-400">Transferred to registered bank account</span>
            </div>
            <div class="text-right">
                <span class="text-3xl font-black text-emerald-400 tracking-tight">
                    {{ finance_money($item->net_salary) }}
                </span>
            </div>
        </div>

        <!-- Signatures Footer -->
        <div class="pt-10 grid grid-cols-2 gap-8 text-xs text-slate-500">
            <div class="space-y-8">
                <div class="w-48 border-b border-slate-300"></div>
                <p class="font-bold text-slate-700">Prepared by / Super Admin</p>
            </div>
            <div class="space-y-8 text-right flex flex-col items-end">
                <div class="w-48 border-b border-slate-300"></div>
                <p class="font-bold text-slate-700">Employee Signature & Date</p>
            </div>
        </div>
    </div>
    </div>
</x-app-layout>
