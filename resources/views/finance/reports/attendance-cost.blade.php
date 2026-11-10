@extends('finance.layouts.app', ['title' => 'Attendance & OT Cost Report', 'headerTitle' => 'Attendance Cost & Overtime Impact Report'])

@section('content')
<div class="space-y-6">

    <!-- HEADER & FILTERS -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <a href="{{ route('finance.reports.index') }}" class="text-slate-400 hover:text-slate-700 transition">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                </a>
                <h2 class="text-base font-extrabold text-slate-900 tracking-tight">Attendance & Overtime Impact Analysis</h2>
            </div>
            <p class="text-xs text-slate-500 mt-0.5">
                Reporting Month: <span class="font-bold text-slate-800">{{ \Carbon\Carbon::createFromFormat('Y-m', $selectedMonth)->format('F Y') }}</span>
                &bull; Complete audit of required vs actual regular office hours and policy reductions
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <form method="GET" action="{{ route('finance.reports.attendance-cost') }}" class="flex items-center gap-2">
                <input type="month" name="month" value="{{ $selectedMonth }}"
                       class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800 transition">
                    Filter
                </button>
            </form>

            @if($period && $records->isNotEmpty())
                <a href="{{ route('finance.reports.attendance-cost', ['month' => $selectedMonth, 'export' => 'csv']) }}"
                   class="px-4 py-2 rounded-xl bg-[#E4262A] text-white text-xs font-bold hover:bg-[#c71d21] transition shadow-xs flex items-center gap-2">
                    <i data-lucide="download" class="w-4 h-4"></i> Export CSV
                </a>
            @endif
        </div>
    </div>

    <!-- ATTENDANCE POLICY SUMMARY BANNER -->
    <div class="bg-gradient-to-r from-slate-900 via-slate-800 to-slate-900 text-white p-6 rounded-2xl shadow-sm space-y-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center border border-emerald-500/30">
                    <i data-lucide="shield-check" class="w-5 h-5"></i>
                </div>
                <div>
                    <h3 class="text-sm font-extrabold tracking-tight">50% Overtime & Night Payment Reduction Rule</h3>
                    <p class="text-[11px] text-slate-300">
                        Rule: If Actual Regular Office Hours &lt; Required Regular Office Hours, a 50% deduction applies to OT, WFH, and Night work. Basic Salary is 100% protected.
                    </p>
                </div>
            </div>
            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 shrink-0">
                Active Audit
            </span>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 pt-2 border-t border-slate-700/60">
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Total Policy Savings</span>
                <span class="text-xl font-extrabold font-mono text-emerald-400">LKR {{ number_format($totalPolicySavings, 2) }}</span>
                <span class="text-[10px] text-slate-400 block mt-0.5">Corporate cost reduction</span>
            </div>
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">OT Deductions Saved</span>
                <span class="text-base font-extrabold font-mono text-slate-200">LKR {{ number_format($otSavings, 2) }}</span>
                <span class="text-[10px] text-slate-400 block mt-0.5">50% OT reduction</span>
            </div>
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Night Deductions Saved</span>
                <span class="text-base font-extrabold font-mono text-slate-200">LKR {{ number_format($nightSavings, 2) }}</span>
                <span class="text-[10px] text-slate-400 block mt-0.5">50% Night reduction</span>
            </div>
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Deficient Staff Count</span>
                <span class="text-xl font-extrabold font-mono text-amber-400">{{ $affectedEmployeesCount }} employees</span>
                <span class="text-[10px] text-slate-400 block mt-0.5">Actual &lt; Required hours</span>
            </div>
        </div>
    </div>

    <!-- REPORT TABLE -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-extrabold text-slate-900 tracking-tight">Staff Attendance & Reduction Audit Register</h3>
            <span class="text-xs text-slate-500 font-semibold">{{ $records->count() }} employees recorded</span>
        </div>

        @if($records->isEmpty())
            <div class="p-12 text-center text-slate-500">
                <i data-lucide="clipboard-x" class="w-10 h-10 text-slate-300 mx-auto mb-2"></i>
                <p class="font-bold text-slate-700">No Payroll Attendance Records Found</p>
                <p class="text-xs text-slate-400 mt-1">
                    Payroll for {{ \Carbon\Carbon::createFromFormat('Y-m', $selectedMonth)->format('F Y') }} has not been calculated yet.
                </p>
                <a href="{{ route('finance.payroll.create') }}" class="inline-flex items-center gap-2 mt-4 px-4 py-2 rounded-xl bg-[#E4262A] text-white text-xs font-bold hover:bg-[#c71d21] transition shadow-xs">
                    <i data-lucide="play" class="w-4 h-4"></i> Run Payroll for this Month
                </a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs min-w-[900px]">
                    <thead class="bg-slate-50 text-slate-500 font-bold uppercase text-[10px] border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4">Employee</th>
                            <th class="py-3 px-4 text-center">Req. Hours</th>
                            <th class="py-3 px-4 text-center">Actual Hours</th>
                            <th class="py-3 px-4 text-center">Policy Status</th>
                            <th class="py-3 px-4 text-right">OT Pay (Before / Final)</th>
                            <th class="py-3 px-4 text-right">Night Pay (Before / Final)</th>
                            <th class="py-3 px-4 text-right">Total Savings</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($records as $r)
                            <tr class="hover:bg-slate-50/60 transition">
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-slate-900">{{ $r->employee->full_name }}</div>
                                    <span class="text-[10px] text-slate-500 font-mono">{{ $r->employee->employee_id }}</span>
                                </td>
                                <td class="py-3.5 px-4 text-center font-mono font-semibold text-slate-700">
                                    {{ number_format($r->required_office_hours, 1) }}h
                                </td>
                                <td class="py-3.5 px-4 text-center font-mono font-semibold {{ $r->actual_office_hours < $r->required_office_hours ? 'text-amber-700 font-bold' : 'text-emerald-700' }}">
                                    {{ number_format($r->actual_office_hours, 1) }}h
                                </td>
                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    @if($r->ot_night_reduction_applied)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-amber-50 text-amber-800 border border-amber-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-600"></span>
                                            50% Reduction Applied
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-50 text-emerald-800 border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            100% Paid (Met Hours)
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-right font-mono">
                                    @if($r->ot_payment_before_adjustment > 0)
                                        <div class="text-[11px] text-slate-400 line-through">LKR {{ number_format($r->ot_payment_before_adjustment, 2) }}</div>
                                        <div class="font-bold text-slate-900">LKR {{ number_format($r->ot_payment_final, 2) }}</div>
                                    @else
                                        <span class="text-slate-400">&mdash;</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-right font-mono">
                                    @if($r->night_payment_before_adjustment > 0)
                                        <div class="text-[11px] text-slate-400 line-through">LKR {{ number_format($r->night_payment_before_adjustment, 2) }}</div>
                                        <div class="font-bold text-slate-900">LKR {{ number_format($r->night_payment_final, 2) }}</div>
                                    @else
                                        <span class="text-slate-400">&mdash;</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-right font-mono">
                                    @php $savings = $r->ot_adjustment_amount + $r->night_adjustment_amount; @endphp
                                    @if($savings > 0)
                                        <span class="font-extrabold text-emerald-700">+LKR {{ number_format($savings, 2) }}</span>
                                    @else
                                        <span class="text-slate-400">LKR 0.00</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

</div>
@endsection

