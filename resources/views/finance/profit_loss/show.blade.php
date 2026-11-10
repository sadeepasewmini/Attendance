@extends('finance.layouts.app', ['title' => "P&L Statement: {$statement->statement_title}", 'headerTitle' => 'Profit & Loss Statement Review'])

@section('content')
<div class="space-y-6">

    <!-- BREADCRUMB & ACTIONS -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-center gap-2 text-xs">
            <a href="{{ route('finance.profit-loss.index') }}" class="text-slate-500 hover:text-slate-900 flex items-center gap-1 font-medium">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Back to Statements
            </a>
            <span class="text-slate-300">/</span>
            <span class="font-bold text-slate-800">{{ $statement->statement_title }}</span>
            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold
                @if($statement->status === 'approved') bg-emerald-100 text-emerald-800
                @elseif($statement->status === 'submitted') bg-amber-100 text-amber-800
                @else bg-slate-100 text-slate-700 @endif">
                {{ strtoupper($statement->status) }}
            </span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <!-- Print view -->
            <a href="{{ route('finance.profit-loss.print', $statement->id) }}" target="_blank"
               class="px-3.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition shadow-2xs flex items-center gap-1.5">
                <i data-lucide="printer" class="w-3.5 h-3.5 text-purple-600"></i> Print / PDF
            </a>

            <!-- CSV Export -->
            <a href="{{ route('finance.profit-loss.export', $statement->id) }}"
               class="px-3.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition shadow-2xs flex items-center gap-1.5">
                <i data-lucide="download" class="w-3.5 h-3.5 text-slate-500"></i> Export CSV
            </a>

            <!-- Edit Statement (Super Admin or Draft) -->
            @if(auth()->user()->isSuperAdmin() || $statement->status === 'draft')
                <a href="{{ route('finance.profit-loss.edit', $statement->id) }}"
                   class="px-3.5 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-bold hover:bg-slate-800 transition shadow-xs flex items-center gap-1.5"
                   title="Edit P&L statement line items and figures">
                    <i data-lucide="edit" class="w-3.5 h-3.5"></i> Edit Statement (Past & Current Months)
                </a>
            @endif

            @if($statement->status === 'draft')
                <form method="POST" action="{{ route('finance.profit-loss.submit', $statement->id) }}">
                    @csrf
                    <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold transition shadow-xs flex items-center gap-1.5">
                        <i data-lucide="send" class="w-3.5 h-3.5"></i> Submit For Approval
                    </button>
                </form>
            @endif

            <!-- Approve (Finance Manager / Admin) -->
            @if($statement->status === 'submitted' && auth()->user()->canApproveFinance())
                <form method="POST" action="{{ route('finance.profit-loss.approve', $statement->id) }}" onsubmit="return confirm('Approve and formally lock this Profit & Loss Statement?');">
                    @csrf
                    <button type="submit" class="px-4 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition shadow-xs flex items-center gap-1.5">
                        <i data-lucide="check-circle" class="w-3.5 h-3.5"></i> Approve Statement
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- MAIN STATEMENT CONTAINER -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-8 max-w-4xl mx-auto space-y-6">

        <!-- STATEMENT HEADER -->
        <div class="text-center pb-6 border-b border-slate-200 space-y-1">
            <h1 class="text-xl font-extrabold text-slate-900 tracking-tight uppercase">{{ $statement->company_name }}</h1>
            <h2 class="text-sm font-bold text-slate-700 uppercase tracking-wider">Statement of Profit or Loss and Comprehensive Income</h2>
            <p class="text-xs text-slate-500">
                For the period <span class="font-bold text-slate-800">{{ \Carbon\Carbon::parse($statement->period_start)->format('d F Y') }}</span>
                to <span class="font-bold text-slate-800">{{ \Carbon\Carbon::parse($statement->period_end)->format('d F Y') }}</span>
                &bull; Financial Year: {{ $statement->financial_year }}
            </p>
            <p class="text-[11px] text-slate-400">All figures presented in Sri Lankan Rupees (LKR)</p>
        </div>

        <!-- LINE ITEMS TABLE -->
        <table class="w-full text-xs">
            <thead>
                <tr class="border-b border-slate-300 text-slate-500 font-bold uppercase text-[10px]">
                    <th class="py-2 text-left w-3/5">Accounting Classification & Line Items</th>
                    <th class="py-2 text-right w-1/5">Sub-items (LKR)</th>
                    <th class="py-2 text-right w-1/5">Total (LKR)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">

                <!-- 1. REVENUE -->
                <tr class="bg-slate-50/50">
                    <td colspan="3" class="py-2.5 font-bold uppercase tracking-wider text-slate-800 text-[11px]">
                        1. Revenue / Turnover
                    </td>
                </tr>
                @foreach($revenueItems as $item)
                    <tr>
                        <td class="py-2 pl-4 text-slate-700">
                            <span class="font-semibold text-slate-900">{{ $item->category }}:</span> {{ $item->description }}
                        </td>
                        <td class="py-2 text-right font-mono text-slate-600">{{ number_format($item->amount, 2) }}</td>
                        <td class="py-2 text-right font-mono text-slate-400">-</td>
                    </tr>
                @endforeach
                <tr class="font-bold text-slate-900 border-t border-slate-200">
                    <td class="py-2.5 pl-2 uppercase">Total Revenue</td>
                    <td class="py-2.5 text-right font-mono text-slate-400">-</td>
                    <td class="py-2.5 text-right font-mono font-extrabold text-emerald-700 text-sm">
                        LKR {{ number_format($statement->total_revenue, 2) }}
                    </td>
                </tr>

                <!-- 2. COST OF SALES -->
                <tr class="bg-slate-50/50">
                    <td colspan="3" class="py-2.5 font-bold uppercase tracking-wider text-slate-800 text-[11px] pt-4">
                        2. Cost of Sales
                    </td>
                </tr>
                @foreach($costOfSalesItems as $item)
                    <tr>
                        <td class="py-2 pl-4 text-slate-700">
                            <span class="font-semibold text-slate-900">{{ $item->category }}:</span> {{ $item->description }}
                        </td>
                        <td class="py-2 text-right font-mono text-slate-600">({{ number_format($item->amount, 2) }})</td>
                        <td class="py-2 text-right font-mono text-slate-400">-</td>
                    </tr>
                @endforeach
                <tr class="font-bold text-slate-900 border-t border-slate-200">
                    <td class="py-2.5 pl-2 uppercase">Total Cost of Sales</td>
                    <td class="py-2.5 text-right font-mono text-slate-400">-</td>
                    <td class="py-2.5 text-right font-mono text-slate-800">
                        ({{ number_format($statement->total_cost_of_sales, 2) }})
                    </td>
                </tr>

                <!-- GROSS PROFIT -->
                <tr class="bg-blue-50/80 font-extrabold text-blue-900 border-y-2 border-blue-300">
                    <td class="py-3 pl-2 uppercase tracking-wide text-xs">
                        Gross Profit
                        <span class="text-[10px] font-normal text-blue-700 ml-2">
                            Margin: {{ $statement->total_revenue > 0 ? round(($statement->gross_profit / $statement->total_revenue) * 100, 1) : 0 }}%
                        </span>
                    </td>
                    <td class="py-3 text-right font-mono text-slate-400">-</td>
                    <td class="py-3 text-right font-mono text-blue-900 text-sm">
                        LKR {{ number_format($statement->gross_profit, 2) }}
                    </td>
                </tr>

                <!-- 3. OPERATING EXPENSES -->
                <tr class="bg-slate-50/50">
                    <td colspan="3" class="py-2.5 font-bold uppercase tracking-wider text-slate-800 text-[11px] pt-4">
                        3. Operating & Administrative Expenses
                    </td>
                </tr>
                @foreach($opExpenseItems as $item)
                    <tr>
                        <td class="py-2 pl-4 text-slate-700">
                            <span class="font-semibold text-slate-900">{{ $item->category }}:</span> {{ $item->description }}
                        </td>
                        <td class="py-2 text-right font-mono text-slate-600">({{ number_format($item->amount, 2) }})</td>
                        <td class="py-2 text-right font-mono text-slate-400">-</td>
                    </tr>
                @endforeach
                <tr class="font-bold text-slate-900 border-t border-slate-200">
                    <td class="py-2.5 pl-2 uppercase">Total Operating Expenses</td>
                    <td class="py-2.5 text-right font-mono text-slate-400">-</td>
                    <td class="py-2.5 text-right font-mono text-amber-700">
                        ({{ number_format($statement->total_operating_expenses, 2) }})
                    </td>
                </tr>

                <!-- OPERATING PROFIT (EBIT) -->
                <tr class="bg-slate-100 font-extrabold text-slate-900 border-y border-slate-300">
                    <td class="py-3 pl-2 uppercase tracking-wide text-xs">
                        Operating Profit / EBIT
                        <span class="text-[10px] font-normal text-slate-600 ml-2">
                            Operating Margin: {{ $statement->total_revenue > 0 ? round(($statement->operating_profit / $statement->total_revenue) * 100, 1) : 0 }}%
                        </span>
                    </td>
                    <td class="py-3 text-right font-mono text-slate-400">-</td>
                    <td class="py-3 text-right font-mono text-slate-950 text-sm">
                        LKR {{ number_format($statement->operating_profit, 2) }}
                    </td>
                </tr>

                <!-- 4. FINANCE EXPENSES -->
                <tr class="bg-slate-50/50">
                    <td colspan="3" class="py-2.5 font-bold uppercase tracking-wider text-slate-800 text-[11px] pt-4">
                        4. Finance Costs & Bank Charges
                    </td>
                </tr>
                @foreach($financeExpenseItems as $item)
                    <tr>
                        <td class="py-2 pl-4 text-slate-700">
                            <span class="font-semibold text-slate-900">{{ $item->category }}:</span> {{ $item->description }}
                        </td>
                        <td class="py-2 text-right font-mono text-slate-600">({{ number_format($item->amount, 2) }})</td>
                        <td class="py-2 text-right font-mono text-slate-400">-</td>
                    </tr>
                @endforeach
                <tr class="font-bold text-slate-900 border-t border-slate-200">
                    <td class="py-2.5 pl-2 uppercase">Total Finance Costs</td>
                    <td class="py-2.5 text-right font-mono text-slate-400">-</td>
                    <td class="py-2.5 text-right font-mono text-purple-700">
                        ({{ number_format($statement->total_finance_costs, 2) }})
                    </td>
                </tr>

                <!-- PROFIT BEFORE TAX -->
                <tr class="font-extrabold text-slate-900 border-t-2 border-slate-300">
                    <td class="py-3 pl-2 uppercase tracking-wide text-xs">Profit Before Tax (PBT)</td>
                    <td class="py-3 text-right font-mono text-slate-400">-</td>
                    <td class="py-3 text-right font-mono text-slate-950 text-sm">
                        LKR {{ number_format($statement->profit_before_tax, 2) }}
                    </td>
                </tr>

                <!-- TAX EXPENSE -->
                <tr>
                    <td class="py-2.5 pl-2 text-slate-700">Income Tax Expense (30% Corporate Tax Provision)</td>
                    <td class="py-2.5 text-right font-mono text-rose-600">({{ number_format($statement->income_tax_expense, 2) }})</td>
                    <td class="py-2.5 text-right font-mono text-rose-600">
                        ({{ number_format($statement->income_tax_expense, 2) }})
                    </td>
                </tr>

                <!-- NET PROFIT AFTER TAX -->
                <tr class="bg-slate-900 text-white font-extrabold border-y-4 border-[#E4262A]">
                    <td class="py-3.5 pl-3 uppercase tracking-wider text-sm">
                        Net Profit After Tax (NPAT)
                        <span class="text-xs font-normal text-slate-300 ml-2">
                            Net Margin: {{ $statement->total_revenue > 0 ? round(($statement->net_profit_after_tax / $statement->total_revenue) * 100, 1) : 0 }}%
                        </span>
                    </td>
                    <td class="py-3.5 text-right font-mono text-slate-400">-</td>
                    <td class="py-3.5 text-right font-mono text-base font-black {{ $statement->net_profit_after_tax >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                        LKR {{ number_format($statement->net_profit_after_tax, 2) }}
                    </td>
                </tr>

            </tbody>
        </table>

        <!-- NOTES -->
        @if($statement->notes)
            <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl space-y-1 text-xs">
                <span class="font-bold text-slate-800">Financial Commentary & Notes:</span>
                <p class="text-slate-600 whitespace-pre-line">{{ $statement->notes }}</p>
            </div>
        @endif

        <!-- SIGN-OFF METADATA -->
        <div class="grid grid-cols-2 gap-8 pt-8 border-t border-slate-200 text-xs">
            <div class="space-y-1">
                <span class="text-slate-500 uppercase font-bold text-[10px] block">Prepared By</span>
                <p class="font-bold text-slate-900">{{ $statement->preparer?->name ?? 'Accountant' }}</p>
                <p class="text-[11px] text-slate-400">{{ $statement->statement_date ? \Carbon\Carbon::parse($statement->statement_date)->format('d F Y') : '-' }}</p>
            </div>
            <div class="space-y-1 text-right">
                <span class="text-slate-500 uppercase font-bold text-[10px] block">Approved & Certified By</span>
                <p class="font-bold text-slate-900">{{ $statement->approver?->name ?? 'Pending Certification' }}</p>
                <p class="text-[11px] text-slate-400">{{ $statement->approved_at ? \Carbon\Carbon::parse($statement->approved_at)->format('d F Y H:i') : '-' }}</p>
            </div>
        </div>

    </div>

</div>
@endsection

