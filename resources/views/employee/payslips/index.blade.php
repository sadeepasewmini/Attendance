@extends('layouts.app', ['title' => 'My Payslips'])

@section('content')
<div class="space-y-6 max-w-5xl mx-auto py-4">

    <!-- HEADER -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-lg font-extrabold text-slate-900 tracking-tight">My Published Payslips</h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Official confidential monthly salary compensation statements and attendance breakdown.
            </p>
        </div>
        <span class="px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700">
            {{ $payslips->total() ?? 0 }} Payslips Available
        </span>
    </div>

    <!-- PAYSLIPS GRID -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse($payslips as $ps)
            @php
                $rec = $ps->payrollRecord;
                $period = $rec?->payrollPeriod;
            @endphp
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-5 space-y-4 hover:border-slate-300 transition-all flex flex-col justify-between">
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold bg-purple-100 text-purple-800 font-mono">
                            {{ $ps->payslip_number }}
                        </span>
                        <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                            Published
                        </span>
                    </div>

                    <div>
                        <h3 class="text-base font-extrabold text-slate-900">
                            {{ $period ? \Carbon\Carbon::createFromFormat('Y-m', $period->year_month)->format('F Y') : 'Monthly Payroll' }}
                        </h3>
                        <p class="text-[11px] text-slate-400">Published on {{ $ps->published_at ? \Carbon\Carbon::parse($ps->published_at)->format('d M Y') : $ps->created_at->format('d M Y') }}</p>
                    </div>

                    <div class="space-y-1.5 pt-2 border-t border-slate-100 text-xs">
                        <div class="flex justify-between text-slate-600">
                            <span>Basic Salary:</span>
                            <span class="font-mono font-bold text-slate-900">LKR {{ number_format($rec?->basic_salary ?? 0, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-slate-600">
                            <span>Gross Pay:</span>
                            <span class="font-mono text-slate-700">LKR {{ number_format($rec?->gross_salary ?? 0, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-slate-600">
                            <span>Total Deductions:</span>
                            <span class="font-mono text-rose-600">- LKR {{ number_format($rec?->total_deductions ?? 0, 2) }}</span>
                        </div>
                        <div class="pt-2 border-t border-slate-100 flex justify-between font-extrabold">
                            <span class="text-slate-900">Net Salary:</span>
                            <span class="font-mono text-emerald-700 text-sm">LKR {{ number_format($rec?->net_salary ?? 0, 2) }}</span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2 pt-3 border-t border-slate-100">
                    <a href="{{ route('employee.payslips.show', $ps->id) }}"
                       class="flex-1 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-xs text-center transition">
                        View Details
                    </a>
                    <a href="{{ route('employee.payslips.print', $ps->id) }}" target="_blank"
                       class="px-3 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs text-center transition"
                       title="Print / Save PDF">
                        <i data-lucide="printer" class="w-4 h-4 inline-block"></i>
                    </a>
                </div>
            </div>
        @empty
            <div class="col-span-3 bg-white p-12 rounded-2xl border border-slate-200 text-center space-y-2">
                <i data-lucide="receipt" class="w-12 h-12 text-slate-300 mx-auto"></i>
                <h3 class="text-base font-extrabold text-slate-800">No Published Payslips Found</h3>
                <p class="text-xs text-slate-500">Your approved monthly payslips will automatically appear here once approved by Finance.</p>
            </div>
        @endforelse
    </div>

    @if($payslips->hasPages())
        <div class="p-4 bg-white rounded-2xl border border-slate-200">
            {{ $payslips->links() }}
        </div>
    @endif

</div>
@endsection

