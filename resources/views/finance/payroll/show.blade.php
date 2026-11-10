@extends('finance.layouts.app', ['title' => "Payroll: {$period->name}", 'headerTitle' => 'Payroll Period Review & Processing'])

@section('content')
<div class="space-y-6">

    <!-- BREADCRUMB & ACTIONS -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-center gap-2 text-xs">
            <a href="{{ route('finance.payroll.index') }}" class="text-slate-500 hover:text-slate-900 flex items-center gap-1 font-medium">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Back to Payroll Runs
            </a>
            <span class="text-slate-300">/</span>
            <span class="font-bold text-slate-800">{{ $period->name }}</span>
            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold
                @if($period->status === 'paid') bg-emerald-100 text-emerald-800
                @elseif($period->status === 'approved') bg-blue-100 text-blue-800
                @elseif($period->status === 'under_review') bg-amber-100 text-amber-800
                @else bg-slate-100 text-slate-800 @endif">
                {{ strtoupper(str_replace('_', ' ', $period->status)) }}
            </span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <!-- CSV Export -->
            <a href="{{ route('finance.payroll.export', $period->id) }}"
               class="px-3.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition shadow-2xs flex items-center gap-1.5">
                <i data-lucide="download" class="w-3.5 h-3.5 text-slate-500"></i> Export Bank Payroll (CSV)
            </a>

            <!-- Submit for Review (Accountant / Admin) -->
            @if($period->status === 'calculated')
                <form method="POST" action="{{ route('finance.payroll.submit', $period->id) }}">
                    @csrf
                    <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold transition shadow-xs flex items-center gap-1.5">
                        <i data-lucide="send" class="w-3.5 h-3.5"></i> Submit For Approval
                    </button>
                </form>
            @endif

            <!-- Approve (Finance Manager / Admin) -->
            @if(in_array($period->status, ['calculated', 'under_review']) && auth()->user()->canApproveFinance())
                <form method="POST" action="{{ route('finance.payroll.approve', $period->id) }}" onsubmit="return confirm('Approve this payroll run? This will finalize all figures and automatically publish employee payslips.');">
                    @csrf
                    <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition shadow-xs flex items-center gap-1.5">
                        <i data-lucide="check-circle" class="w-3.5 h-3.5"></i> Approve & Publish Payslips
                    </button>
                </form>
            @endif

            <!-- Mark as Paid -->
            @if($period->status === 'approved' && auth()->user()->canApproveFinance())
                <form method="POST" action="{{ route('finance.payroll.pay', $period->id) }}" onsubmit="return confirm('Confirm bank disbursement and mark all employee payslips as Paid?');">
                    @csrf
                    <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition shadow-xs flex items-center gap-1.5">
                        <i data-lucide="credit-card" class="w-3.5 h-3.5"></i> Mark Bank Disbursement Paid
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- SUMMARY CARDS -->
    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-3">
        <div class="bg-white p-3.5 rounded-xl border border-slate-200/80 shadow-2xs">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Employees</span>
            <span class="text-base font-extrabold text-slate-900 font-mono">{{ $summary['total_employees'] }}</span>
        </div>
        <div class="bg-white p-3.5 rounded-xl border border-slate-200/80 shadow-2xs">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Protected Base</span>
            <span class="text-xs font-extrabold text-slate-900 font-mono">LKR {{ number_format($summary['total_basic'], 0) }}</span>
        </div>
        <div class="bg-white p-3.5 rounded-xl border border-slate-200/80 shadow-2xs">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Gross Payroll</span>
            <span class="text-xs font-extrabold text-blue-700 font-mono">LKR {{ number_format($summary['total_gross'], 0) }}</span>
        </div>
        <div class="bg-white p-3.5 rounded-xl border border-slate-200/80 shadow-2xs">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Total OT</span>
            <span class="text-xs font-extrabold text-slate-900 font-mono">LKR {{ number_format($summary['total_ot'], 0) }}</span>
        </div>
        <div class="bg-white p-3.5 rounded-xl border border-slate-200/80 shadow-2xs">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Night Pay</span>
            <span class="text-xs font-extrabold text-slate-900 font-mono">LKR {{ number_format($summary['total_night'], 0) }}</span>
        </div>
        <div class="bg-white p-3.5 rounded-xl border border-slate-200/80 shadow-2xs">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Employee APIT</span>
            <span class="text-xs font-extrabold text-rose-600 font-mono">LKR {{ number_format($summary['total_tax'], 0) }}</span>
        </div>
        <div class="bg-white p-3.5 rounded-xl border border-slate-200/80 shadow-2xs">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Total Net Pay</span>
            <span class="text-xs font-extrabold text-emerald-700 font-mono">LKR {{ number_format($summary['total_net'], 0) }}</span>
        </div>
        <div class="bg-white p-3.5 rounded-xl border border-slate-200/80 shadow-2xs">
            <span class="text-[10px] font-bold uppercase tracking-wider text-amber-600 block">50% Adjusted</span>
            <span class="text-base font-extrabold text-amber-600 font-mono">{{ $summary['adjusted_employees_count'] }} staff</span>
        </div>
    </div>

    <!-- FILTER & SEARCH -->
    <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-2xs flex items-center justify-between">
        <form method="GET" action="{{ route('finance.payroll.show', $period->id) }}" class="flex items-center gap-2">
            <input type="text" name="search" value="{{ $search }}" placeholder="Search employee name or ID..."
                   class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-medium text-slate-700 w-64 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
            <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800">
                Search
            </button>
            @if($search)
                <a href="{{ route('finance.payroll.show', $period->id) }}" class="text-xs text-slate-500 hover:text-slate-800">Clear</a>
            @endif
        </form>

        <div class="text-xs text-slate-500">
            Showing <strong class="text-slate-800">{{ $records->total() }}</strong> total employee payroll records
        </div>
    </div>

    <!-- PAYROLL RECORDS TABLE -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase tracking-wider text-[11px]">
                        <th class="py-3 px-3">Emp ID</th>
                        <th class="py-3 px-3">Employee</th>
                        <th class="py-3 px-3 text-right">Basic</th>
                        <th class="py-3 px-3 text-right">Allowances</th>
                        <th class="py-3 px-2 text-center">Req / Act Hrs</th>
                        <th class="py-3 px-3 text-right">OT Pay</th>
                        <th class="py-3 px-3 text-right">Night Pay</th>
                        <th class="py-3 px-3 text-right">WFH Pay</th>
                        <th class="py-3 px-3 text-right">Gross Pay</th>
                        <th class="py-3 px-3 text-right">APIT Tax</th>
                        <th class="py-3 px-3 text-right">Total Deduct</th>
                        <th class="py-3 px-3 text-right">Net Salary</th>
                        <th class="py-3 px-2 text-center">Payslip</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @forelse($records as $rec)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-2.5 px-3 font-mono font-bold text-slate-900">{{ $rec->employee?->employee_id }}</td>
                            <td class="py-2.5 px-3">
                                <a href="{{ route('finance.salaries.show', ['id' => $rec->employee_id, 'month' => $period->year_month]) }}" class="font-bold text-slate-900 hover:text-[#E4262A]">
                                    {{ $rec->employee?->full_name }}
                                </a>
                                <div class="text-[10px] text-slate-500">{{ $rec->employee?->job_position }}</div>
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono text-slate-900 font-semibold">{{ number_format($rec->basic_salary, 2) }}</td>
                            <td class="py-2.5 px-3 text-right font-mono text-slate-600">{{ number_format($rec->allowances_total, 2) }}</td>
                            <td class="py-2.5 px-2 text-center font-mono">
                                <span class="text-slate-500">{{ number_format($rec->required_office_hours, 0) }}h</span> /
                                <span class="{{ $rec->ot_night_reduction_applied ? 'text-amber-600 font-bold' : 'text-emerald-700' }}">{{ number_format($rec->actual_office_hours, 1) }}h</span>
                                @if($rec->ot_night_reduction_applied)
                                    <span class="inline-block text-[9px] font-bold text-amber-700 bg-amber-50 px-1 rounded" title="50% OT/Night/WFH reduction applied">&darr;50%</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono">{{ number_format($rec->ot_payment_final, 2) }}</td>
                            <td class="py-2.5 px-3 text-right font-mono">{{ number_format($rec->night_payment_final, 2) }}</td>
                            <td class="py-2.5 px-3 text-right font-mono">{{ number_format($rec->remote_payment_final, 2) }}</td>
                            <td class="py-2.5 px-3 text-right font-mono font-bold text-blue-700">{{ number_format($rec->gross_salary, 2) }}</td>
                            <td class="py-2.5 px-3 text-right font-mono text-rose-600">{{ number_format($rec->employee_tax, 2) }}</td>
                            <td class="py-2.5 px-3 text-right font-mono text-rose-600">{{ number_format($rec->total_deductions, 2) }}</td>
                            <td class="py-2.5 px-3 text-right font-mono font-extrabold text-slate-950 bg-slate-50/50">{{ number_format($rec->net_salary, 2) }}</td>
                            <td class="py-2.5 px-2 text-center">
                                @if($rec->payslip)
                                    <a href="{{ route('employee.payslips.print', $rec->payslip->id) }}" target="_blank"
                                       class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-purple-50 text-purple-700 hover:bg-purple-100 font-bold text-[10px]">
                                        <i data-lucide="printer" class="w-3 h-3"></i> Slip
                                    </a>
                                @else
                                    <span class="text-slate-400 text-[10px]">Pending</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="py-8 text-center text-slate-400">
                                No records found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-slate-200 bg-slate-50/50">
            {{ $records->links() }}
        </div>
    </div>

</div>
@endsection

