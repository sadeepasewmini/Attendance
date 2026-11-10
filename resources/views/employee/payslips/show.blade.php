@extends('layouts.app', ['title' => "Payslip {$payslip->payslip_number}"])

@section('content')
<div class="space-y-6 max-w-4xl mx-auto py-4">

    <!-- TOP NAV -->
    <div class="flex items-center justify-between">
        <a href="{{ route('employee.payslips.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-900 flex items-center gap-1.5">
            <i data-lucide="arrow-left" class="w-4 h-4"></i> Back to My Payslips
        </a>
        <a href="{{ route('employee.payslips.print', $payslip->id) }}" target="_blank"
           class="px-4 py-2 rounded-xl bg-[#E4262A] text-white text-xs font-bold hover:bg-[#c71d21] transition shadow-xs flex items-center gap-2">
            <i data-lucide="printer" class="w-4 h-4"></i> Print / Save Official Payslip (PDF)
        </a>
    </div>

    <!-- MAIN PAYSLIP CARD -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-8 space-y-6">

        <!-- HEADER -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-slate-200">
            <div>
                <div class="flex items-center gap-2">
                    <span class="w-8 h-8 rounded-lg bg-[#E4262A] text-white flex items-center justify-center font-black text-sm">IN</span>
                    <span class="text-base font-extrabold text-slate-900 tracking-tight">INSCRIPT (PRIVATE) LIMITED</span>
                </div>
                <div class="text-[11px] text-slate-500 mt-1">
                    No. 123, Galle Road, Colombo 03, Sri Lanka &bull; Reg: PV-98765
                </div>
            </div>
            <div class="text-left sm:text-right">
                <div class="text-base font-black text-slate-900 font-mono">{{ $payslip->payslip_number }}</div>
                <div class="text-xs font-bold text-slate-700">
                    Pay Period: {{ $period ? \Carbon\Carbon::createFromFormat('Y-m', $period->year_month)->format('F Y') : 'Monthly' }}
                </div>
                <div class="text-[10px] text-emerald-700 font-bold uppercase mt-0.5">Status: {{ $record->payment_status }}</div>
            </div>
        </div>

        <!-- EMPLOYEE INFO & ATTENDANCE STATS -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs">
            <div class="space-y-1.5">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Employee Information</div>
                <div class="text-sm font-extrabold text-slate-900">{{ $employee->full_name }}</div>
                <div class="text-slate-600">ID: <strong class="font-mono text-slate-800">{{ $employee->employee_id }}</strong></div>
                <div class="text-slate-600">Designation: <strong class="text-slate-800">{{ $employee->job_position }}</strong></div>
                <div class="text-slate-600">Joined Date: <strong class="text-slate-800">{{ ($employee->joining_date ?? $employee->joined_date) ? \Carbon\Carbon::parse($employee->joining_date ?? $employee->joined_date)->format('d M Y') : 'N/A' }}</strong></div>
            </div>

            <div class="space-y-1.5">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Attendance Statistics</div>
                <div class="flex justify-between text-slate-700">
                    <span>Scheduled Working Days:</span>
                    <strong class="font-mono">{{ $record->scheduled_working_days }} days</strong>
                </div>
                <div class="flex justify-between text-slate-700">
                    <span>Present Days:</span>
                    <strong class="font-mono text-emerald-700">{{ $record->present_days }} days</strong>
                </div>
                <div class="flex justify-between text-slate-700">
                    <span>Office Hours (Req / Actual):</span>
                    <strong class="font-mono">{{ number_format($record->required_office_hours, 1) }}h / {{ number_format($record->actual_office_hours, 1) }}h</strong>
                </div>
                <div class="flex justify-between text-slate-700">
                    <span>Overtime Worked:</span>
                    <strong class="font-mono">{{ number_format($record->ot_hours, 1) }} hours</strong>
                </div>
                <div class="flex justify-between text-slate-700">
                    <span>Overnight Work:</span>
                    <strong class="font-mono">{{ $record->night_work_days }} distinct calendar days</strong>
                </div>
                <div class="flex justify-between text-slate-700">
                    <span>Work-from-Home (WFH):</span>
                    <strong class="font-mono">{{ number_format($record->remote_hours, 1) }} hours</strong>
                </div>
            </div>
        </div>

        <!-- EARNINGS & DEDUCTIONS TABLES -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">

            <!-- EARNINGS -->
            <div class="space-y-3">
                <div class="pb-2 border-b-2 border-slate-900 font-extrabold text-slate-900 uppercase tracking-wide flex justify-between">
                    <span>Earnings</span>
                    <span>Amount (LKR)</span>
                </div>

                <div class="space-y-2">
                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <div>
                            <div class="font-bold text-slate-900">Basic Salary</div>
                            <div class="text-[10px] text-emerald-600 font-semibold">Protected Base Pay</div>
                        </div>
                        <span class="font-mono font-bold text-slate-900">{{ number_format($record->basic_salary, 2) }}</span>
                    </div>

                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-700">Allowances & Bonuses</span>
                        <span class="font-mono text-slate-900">{{ number_format($record->allowances_total, 2) }}</span>
                    </div>

                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <div>
                            <div class="text-slate-700">Overtime Payment</div>
                            @if($record->ot_night_reduction_applied)
                                <div class="text-[10px] text-amber-700">(50% shortage adjustment applied)</div>
                            @endif
                        </div>
                        <span class="font-mono font-bold text-slate-900">{{ number_format($record->ot_payment_final, 2) }}</span>
                    </div>

                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <div>
                            <div class="text-slate-700">Night Work / Overnight Pay</div>
                            @if($record->ot_night_reduction_applied)
                                <div class="text-[10px] text-amber-700">(50% shortage adjustment applied)</div>
                            @endif
                        </div>
                        <span class="font-mono font-bold text-slate-900">{{ number_format($record->night_payment_final, 2) }}</span>
                    </div>

                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <div>
                            <div class="text-slate-700">Work-from-Home (WFH) Payment</div>
                            @if($record->ot_night_reduction_applied)
                                <div class="text-[10px] text-amber-700">(50% shortage adjustment applied)</div>
                            @endif
                        </div>
                        <span class="font-mono font-bold text-slate-900">{{ number_format($record->remote_payment_final, 2) }}</span>
                    </div>

                    <div class="pt-2 border-t-2 border-slate-200 flex justify-between font-extrabold text-slate-900">
                        <span class="uppercase">Total Gross Earnings</span>
                        <span class="font-mono text-blue-700">LKR {{ number_format($record->gross_salary, 2) }}</span>
                    </div>
                </div>
            </div>

            <!-- DEDUCTIONS -->
            <div class="space-y-3">
                <div class="pb-2 border-b-2 border-slate-900 font-extrabold text-slate-900 uppercase tracking-wide flex justify-between">
                    <span>Deductions</span>
                    <span>Amount (LKR)</span>
                </div>

                <div class="space-y-2">
                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-700">Employee APIT (Income Tax)</span>
                        <span class="font-mono text-rose-600 font-bold">{{ number_format($record->employee_tax, 2) }}</span>
                    </div>

                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-700">EPF Employee Contribution (8%)</span>
                        <span class="font-mono text-slate-700">{{ number_format($record->basic_salary * 0.08, 2) }}</span>
                    </div>

                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-700">Loan / Advance Recovery</span>
                        <span class="font-mono text-slate-700">{{ number_format($record->loan_deductions, 2) }}</span>
                    </div>

                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-700">Other Deductions</span>
                        <span class="font-mono text-slate-700">{{ number_format($record->other_deductions, 2) }}</span>
                    </div>

                    <div class="pt-2 border-t-2 border-slate-200 flex justify-between font-extrabold text-slate-900">
                        <span class="uppercase">Total Deductions</span>
                        <span class="font-mono text-rose-600">LKR {{ number_format($record->total_deductions, 2) }}</span>
                    </div>
                </div>
            </div>

        </div>

        <!-- NET SALARY BANNER -->
        <div class="p-6 rounded-2xl bg-slate-900 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="text-xs uppercase tracking-wider text-slate-400 font-bold block">Net Take-Home Salary</span>
                <span class="text-xs text-slate-300">Direct electronic fund transfer to registered bank account</span>
            </div>
            <div class="text-left sm:text-right">
                <span class="text-2xl font-black font-mono text-emerald-400">LKR {{ number_format($record->net_salary, 2) }}</span>
            </div>
        </div>

    </div>

</div>
@endsection

