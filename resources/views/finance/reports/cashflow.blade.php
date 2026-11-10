@extends('finance.layouts.app', ['title' => 'Cash Flow Summary Report', 'headerTitle' => 'Cash Flow & Liquidity Report'])

@section('content')
<div class="space-y-6">

    <!-- HEADER & FILTERS -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <a href="{{ route('finance.reports.index') }}" class="text-slate-400 hover:text-slate-700 transition">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                </a>
                <h2 class="text-base font-extrabold text-slate-900 tracking-tight">Cash Flow & Liquidity Summary</h2>
            </div>
            <p class="text-xs text-slate-500 mt-0.5">
                Audit period: <span class="font-bold text-slate-800">{{ \Carbon\Carbon::parse($startDate)->format('M d, Y') }} &mdash; {{ \Carbon\Carbon::parse($endDate)->format('M d, Y') }}</span>
                &bull; Inflow receipts, disbursements, and cash balance movements
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <form method="GET" action="{{ route('finance.reports.cashflow') }}" class="flex flex-wrap items-center gap-2 text-xs">
                <div>
                    <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">From</label>
                    <input type="date" name="start_date" value="{{ $startDate }}"
                           class="px-2.5 py-1.5 rounded-lg border border-slate-200 font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                </div>
                <div>
                    <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">To</label>
                    <input type="date" name="end_date" value="{{ $endDate }}"
                           class="px-2.5 py-1.5 rounded-lg border border-slate-200 font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                </div>
                <div class="self-end">
                    <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-slate-900 text-white font-semibold hover:bg-slate-800 transition">
                        Filter
                    </button>
                </div>
            </form>

            <a href="{{ route('finance.reports.cashflow', ['start_date' => $startDate, 'end_date' => $endDate, 'export' => 'csv']) }}"
               class="self-end px-4 py-2 rounded-xl bg-[#E4262A] text-white text-xs font-bold hover:bg-[#c71d21] transition shadow-xs flex items-center gap-2">
                <i data-lucide="download" class="w-4 h-4"></i> Export CSV
            </a>
        </div>
    </div>

    <!-- METRICS CARDS -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block mb-1">Total Inflow (Receipts)</span>
            <span class="text-2xl font-extrabold text-emerald-700 font-mono">LKR {{ number_format($totals['income'], 2) }}</span>
            <span class="text-[11px] text-emerald-600 font-semibold block mt-1">Operational collections</span>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block mb-1">Total Outflow (Disbursements)</span>
            <span class="text-2xl font-extrabold text-amber-700 font-mono">LKR {{ number_format($totals['expense'], 2) }}</span>
            <span class="text-[11px] text-amber-600 font-semibold block mt-1">Payroll, vendors & expenses</span>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block mb-1">Net Operating Cash Flow</span>
            @php $net = $totals['income'] - $totals['expense']; @endphp
            <span class="text-2xl font-extrabold font-mono {{ $net >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                LKR {{ number_format($net, 2) }}
            </span>
            <span class="text-[11px] {{ $net >= 0 ? 'text-emerald-600' : 'text-rose-600' }} font-semibold block mt-1">
                {{ $net >= 0 ? 'Surplus liquidity' : 'Deficit liquidity' }}
            </span>
        </div>
    </div>

    <!-- TRANSACTIONS TABLE -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-extrabold text-slate-900 tracking-tight">Period Cash Flow Transactions</h3>
            <span class="text-xs text-slate-500 font-semibold">{{ $transactions->total() }} records found</span>
        </div>

        @if($transactions->isEmpty())
            <div class="p-12 text-center text-slate-500">
                <i data-lucide="inbox" class="w-10 h-10 text-slate-300 mx-auto mb-2"></i>
                <p class="font-bold text-slate-700">No Cash Flow Transactions Found</p>
                <p class="text-xs text-slate-400 mt-1">
                    No transactions match the selected date range.
                </p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs min-w-[800px]">
                    <thead class="bg-slate-50 text-slate-500 font-bold uppercase text-[10px] border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4">Txn #</th>
                            <th class="py-3 px-4">Date</th>
                            <th class="py-3 px-4">Type</th>
                            <th class="py-3 px-4">Category</th>
                            <th class="py-3 px-4">Payee / Payer</th>
                            <th class="py-3 px-4">Method</th>
                            <th class="py-3 px-4 text-right">Amount (LKR)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($transactions as $t)
                            <tr class="hover:bg-slate-50/60 transition">
                                <td class="py-3.5 px-4 font-mono font-bold text-slate-900">{{ $t->transaction_number }}</td>
                                <td class="py-3.5 px-4 text-slate-600">{{ $t->transaction_date->format('M d, Y') }}</td>
                                <td class="py-3.5 px-4">
                                    @if($t->type === 'income')
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            Inflow
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                            Outflow
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-slate-800 font-medium">{{ $t->category }}</td>
                                <td class="py-3.5 px-4 text-slate-700">{{ $t->payee_payer }}</td>
                                <td class="py-3.5 px-4 text-slate-500 uppercase text-[10px]">{{ str_replace('_', ' ', $t->payment_method) }}</td>
                                <td class="py-3.5 px-4 text-right font-mono font-bold {{ $t->type === 'income' ? 'text-emerald-700' : 'text-slate-900' }}">
                                    {{ $t->type === 'income' ? '+' : '-' }}LKR {{ number_format($t->amount, 2) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="p-4 border-t border-slate-100">
                {{ $transactions->links() }}
            </div>
        @endif
    </div>

</div>
@endsection

