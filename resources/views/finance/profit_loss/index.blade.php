@extends('finance.layouts.app', ['title' => 'Profit & Loss Statements', 'headerTitle' => 'Monthly Profit & Loss Statements'])

@section('content')
<div class="space-y-6">

    <!-- HEADER -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-base font-extrabold text-slate-900 tracking-tight">Income Statements (P&L)</h2>
            <p class="text-xs text-slate-500 mt-0.5">
                Structured monthly manual entry and automated financial reconciliation with real-time Gross Profit, Operating Profit, and Net Profit.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <form method="GET" action="{{ route('finance.profit-loss.create') }}" class="flex items-center gap-2">
                <input type="month" name="month" value="{{ date('Y-m') }}"
                       class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#E4262A]"
                       title="Select any past or current month to prepare or edit P&L">
                <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-bold hover:bg-slate-800 transition shadow-2xs">
                    Prepare / Edit Month
                </button>
            </form>

            <a href="{{ route('finance.profit-loss.create') }}"
               class="px-4 py-1.5 rounded-lg bg-[#E4262A] text-white text-xs font-bold hover:bg-[#c71d21] transition shadow-xs flex items-center gap-2">
                <i data-lucide="plus" class="w-4 h-4"></i> New Statement
            </a>
        </div>
    </div>

    <!-- STATEMENTS TABLE -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase tracking-wider text-[11px]">
                        <th class="py-3 px-4">Reporting Month</th>
                        <th class="py-3 px-4">Statement Title</th>
                        <th class="py-3 px-3 text-right">Total Revenue</th>
                        <th class="py-3 px-3 text-right">Cost of Sales</th>
                        <th class="py-3 px-3 text-right">Gross Profit</th>
                        <th class="py-3 px-3 text-right">Opex</th>
                        <th class="py-3 px-3 text-right">Net Profit</th>
                        <th class="py-3 px-3 text-center">Status</th>
                        <th class="py-3 px-4">Prepared By</th>
                        <th class="py-3 px-4 text-center">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @forelse($statements as $stmt)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3 px-4 font-mono font-bold text-slate-900">
                                {{ \Carbon\Carbon::createFromFormat('Y-m', $stmt->reporting_month)->format('F Y') }}
                            </td>
                            <td class="py-3 px-4">
                                <a href="{{ route('finance.profit-loss.show', $stmt->id) }}" class="font-bold text-slate-900 hover:text-[#E4262A]">
                                    {{ $stmt->statement_title }}
                                </a>
                                <div class="text-[10px] text-slate-500">{{ $stmt->financial_year }} &bull; {{ $stmt->period_start }} to {{ $stmt->period_end }}</div>
                            </td>
                            <td class="py-3 px-3 text-right font-mono text-emerald-700 font-semibold">
                                LKR {{ number_format($stmt->total_revenue, 2) }}
                            </td>
                            <td class="py-3 px-3 text-right font-mono text-slate-600">
                                LKR {{ number_format($stmt->total_cost_of_sales, 2) }}
                            </td>
                            <td class="py-3 px-3 text-right font-mono font-bold text-blue-700">
                                LKR {{ number_format($stmt->gross_profit, 2) }}
                            </td>
                            <td class="py-3 px-3 text-right font-mono text-amber-700">
                                LKR {{ number_format($stmt->total_operating_expenses, 2) }}
                            </td>
                            <td class="py-3 px-3 text-right font-mono font-extrabold {{ $stmt->net_profit_after_tax >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                LKR {{ number_format($stmt->net_profit_after_tax, 2) }}
                            </td>
                            <td class="py-3 px-3 text-center">
                                @if($stmt->status === 'approved')
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Approved</span>
                                @elseif($stmt->status === 'submitted')
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Pending Approval</span>
                                @else
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">Draft</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-slate-600">
                                {{ $stmt->preparer?->name ?? 'System' }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <a href="{{ route('finance.profit-loss.show', $stmt->id) }}" class="p-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700" title="View Statement">
                                        <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                    </a>
                                    <a href="{{ route('finance.profit-loss.edit', $stmt->id) }}" class="p-1.5 rounded-lg bg-slate-100 hover:bg-amber-100 text-amber-700 hover:text-amber-900" title="Edit Statement (Past & Current Months)">
                                        <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                    </a>
                                    <a href="{{ route('finance.profit-loss.print', $stmt->id) }}" target="_blank" class="p-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-purple-700" title="Print Statement">
                                        <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                                    </a>
                                    <a href="{{ route('finance.profit-loss.export', $stmt->id) }}" class="p-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700" title="Export CSV">
                                        <i data-lucide="download" class="w-3.5 h-3.5"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="py-8 text-center text-slate-400">
                                No Profit & Loss statements recorded yet. Click "New Monthly P&L Statement" to enter one.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-slate-200 bg-slate-50/50">
            {{ $statements->links() }}
        </div>
    </div>

</div>
@endsection

