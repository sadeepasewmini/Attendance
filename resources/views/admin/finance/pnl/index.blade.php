<x-app-layout>
    <x-slot name="header">Profit & Loss Statement</x-slot>
    <x-slot name="title">Profit & Loss Statement</x-slot>

    <div class="space-y-6" x-data="{ addLineModal: false, editLineModal: false, currentLine: {}, reopenModal: false }">
    <!-- Page Banner -->
    <x-page-banner 
        title="Profit & Loss Statement (P&L)" 
        subtitle="Accrual basis financial reporting, category-wise revenue & expense tracking, period closing, and Sri Lankan financial year analysis."
        icon="trending-up"
        badge="SUPER ADMIN EXCLUSIVE"
        badgeIcon="shield-check">
        <x-slot:actions>
            <div class="flex flex-wrap items-center gap-2">
                @if($statement->isLocked())
                    <button type="button" @click="reopenModal = true" data-theme-ignore class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-black bg-amber-400 hover:bg-amber-300 text-[#1A1200] transition-colors shadow-md cursor-pointer">
                        <x-icon name="lock" class="w-3.5 h-3.5 text-[#1A1200]" />
                        <span>Reopen Period</span>
                    </button>
                @else
                    @php
                        $pnlPeriodLabel = \Carbon\Carbon::createFromDate($selectedYear, $selectedMonth, 1)->format('F Y');
                        $lockConfirm = [
                            'title' => "Lock {$pnlPeriodLabel}?",
                            'message' => "Lock P&L statement for {$pnlPeriodLabel}? Financial figures will be locked from further edits until it is reopened.",
                            'variant' => 'warning',
                            'icon' => 'lock',
                            'confirmText' => 'Lock P&L period',
                            'submittingText' => 'Locking…',
                            'note' => [
                                'type' => 'warning',
                                'text' => 'Once locked, adding, editing, or deleting line items is blocked until an authorized user reopens the period.',
                            ],
                        ];
                    @endphp
                    <form method="POST" action="{{ route('admin.finance.pnl.lock', $statement) }}" data-confirm='@json($lockConfirm)'>
                        @csrf
                        <button type="submit" data-theme-ignore class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-black bg-white dark:bg-white hover:bg-[#F4F6F8] dark:hover:bg-[#F4F6F8] text-[#C71D21] border border-white/80 transition-all shadow-md shadow-black/10 cursor-pointer">
                            <x-icon name="lock" class="w-3.5 h-3.5 text-[#C71D21]" />
                            <span>Lock P&L period</span>
                        </button>
                    </form>
                @endif

                <a href="{{ route('admin.finance.categories.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-white/15 hover:bg-white/25 text-white border border-white/25 backdrop-blur-md transition-all">
                    <x-icon name="tag" class="w-3.5 h-3.5 text-white" />
                    <span>Manage Categories</span>
                </a>

                <a href="{{ route('admin.finance.pnl.export', $statement) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-white/15 hover:bg-white/25 text-white border border-white/25 backdrop-blur-md transition-all">
                    <x-icon name="download" class="w-3.5 h-3.5 text-white" />
                    <span>Export CSV</span>
                </a>

                <a href="{{ route('admin.finance.pnl.pdf', $statement) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-white/15 hover:bg-white/25 text-white border border-white/25 backdrop-blur-md transition-all">
                    <x-icon name="download" class="w-3.5 h-3.5 text-white" />
                    <span>Download PDF</span>
                </a>

                <a href="{{ route('admin.finance.tax.index', ['tax_year' => $annualTaxYear]) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-white/15 hover:bg-white/25 text-white border border-white/25 backdrop-blur-md transition-all">
                    <x-icon name="landmark" class="w-3.5 h-3.5 text-white" />
                    <span>Tax (FY {{ $annualTaxYear }})</span>
                </a>
            </div>
        </x-slot:actions>
    </x-page-banner>

    <!-- Connected Corporate Tax Management Strip -->
    <div class="bg-[#14262F] rounded-2xl border border-[#24404D] px-4 py-3 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3 text-xs">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#0D1B24] border border-[#24404D] text-[#F2B84B] font-black">
                <x-icon name="landmark" class="w-3.5 h-3.5" />
                <span>Connected to Corporate Tax &bull; FY {{ $annualTaxYear }}</span>
            </span>
            <span class="text-[#9DB1BB]">
                Y/A Accounting Profit: <strong class="text-white font-mono tabular-nums">{{ finance_money($annualTaxAssessment?->accounting_profit_before_tax ?? $ytd['ytd_profit'] ?? 0) }}</strong>
            </span>
            <span class="text-[#9DB1BB]">
                Taxable Profit: <strong class="text-white font-mono tabular-nums">{{ finance_money($annualTaxAssessment?->taxable_profit ?? 0) }}</strong>
            </span>
            <span class="text-[#9DB1BB]">
                Net Tax Payable: <strong class="text-[#F2B84B] font-mono tabular-nums">{{ finance_money($annualTaxAssessment?->net_tax_payable ?? 0) }}</strong>
            </span>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">
                {{ strtoupper($annualTaxAssessment?->status ?? 'auto-synced') }}
            </span>
        </div>
        <a href="{{ route('admin.finance.tax.index', ['tax_year' => $annualTaxYear]) }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#F2B84B] hover:text-white transition-colors shrink-0">
            <span>Open Corporate Tax Management</span>
            <x-icon name="arrow-right" class="w-3.5 h-3.5" />
        </a>
    </div>

    <!-- Filter & Action Bar (Clean Flexbox - NO Overlapping Elements) -->
    <div class="bg-[#12202b] rounded-2xl p-4 sm:p-5 border border-[rgba(255,255,255,0.08)] shadow-sm flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <!-- Left: Month Navigation & Period Selector Form -->
        <form method="GET" action="{{ route('admin.finance.pnl.index') }}" class="flex flex-wrap items-center gap-2">
            <input type="hidden" name="view" value="{{ $viewMode }}">

            <a href="{{ route('admin.finance.pnl.index', ['year' => $prevMonthDate->year, 'month' => $prevMonthDate->month, 'view' => $viewMode]) }}" 
               class="px-2.5 py-1.5 rounded-xl border border-[rgba(255,255,255,0.12)] bg-[#0f1b24] hover:bg-white/10 text-white text-xs font-bold transition-colors inline-flex items-center gap-1"
               title="Jump to {{ $prevMonthDate->format('F Y') }}">
                &larr; <span>Prev</span>
            </a>

            <select name="month" class="text-xs font-bold rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white py-1.5 px-3 focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A]">
                @foreach(range(1, 12) as $m)
                    <option value="{{ $m }}" {{ $selectedMonth == $m ? 'selected' : '' }} class="bg-[#0f1b24] text-white">
                        {{ Carbon\Carbon::create(null, $m, 1)->format('F') }}
                    </option>
                @endforeach
            </select>

            <select name="year" class="text-xs font-bold rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white py-1.5 px-3 focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A]">
                @foreach(range(2020, Carbon\Carbon::now()->year + 1) as $y)
                    <option value="{{ $y }}" {{ $selectedYear == $y ? 'selected' : '' }} class="bg-[#0f1b24] text-white">{{ $y }}</option>
                @endforeach
            </select>

            <button type="submit" class="px-4 py-1.5 bg-[#E4262A] hover:bg-[#C91F23] text-white text-xs font-bold rounded-xl transition-all shadow-xs cursor-pointer">
                Apply
            </button>

            <a href="{{ route('admin.finance.pnl.index', ['year' => $nextMonthDate->year, 'month' => $nextMonthDate->month, 'view' => $viewMode]) }}" 
               class="px-2.5 py-1.5 rounded-xl border border-[rgba(255,255,255,0.12)] bg-[#0f1b24] hover:bg-white/10 text-white text-xs font-bold transition-colors inline-flex items-center gap-1"
               title="Jump to {{ $nextMonthDate->format('F Y') }}">
                <span>Next</span> &rarr;
            </a>
        </form>

        <!-- Right: View Mode Toggle (Monthly P&L vs YTD Summary) & Export -->
        <div class="flex flex-wrap items-center gap-3">
            <div class="inline-flex rounded-xl bg-[#0f1b24] p-1 border border-[rgba(255,255,255,0.08)] shrink-0">
                <a href="{{ route('admin.finance.pnl.index', ['year' => $selectedYear, 'month' => $selectedMonth, 'view' => 'monthly']) }}"
                   class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all {{ $viewMode === 'monthly' ? 'bg-white/15 text-white shadow-xs' : 'text-[#94a3b8] hover:text-white' }}">
                    Monthly View
                </a>
                <a href="{{ route('admin.finance.pnl.index', ['year' => $selectedYear, 'month' => $selectedMonth, 'view' => 'ytd']) }}"
                   class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all {{ $viewMode === 'ytd' ? 'bg-indigo-600 text-white shadow-xs' : 'text-[#94a3b8] hover:text-white' }}">
                    YTD Summary
                </a>
            </div>

            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold {{ $statement->isLocked() ? 'bg-amber-500/15 text-amber-300 border border-amber-400/30' : 'bg-emerald-500/15 text-emerald-300 border border-emerald-400/30' }}">
                @if($statement->isLocked())
                    <x-icon name="lock" class="w-3.5 h-3.5 text-amber-400" />
                    <span>Locked</span>
                @else
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span>OPEN (EDITABLE)</span>
                @endif
            </span>
        </div>
    </div>

    @if($viewMode === 'ytd')
        <!-- YTD SUMMARY VIEW -->
        <div class="space-y-6">
            <!-- YTD Financial KPI Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Card 1: Total Revenue -->
                <div class="bg-[#12202b] rounded-2xl p-5 border border-[rgba(255,255,255,0.08)] shadow-sm">
                    <span class="text-xs font-black uppercase text-[#94a3b8] tracking-wider">YTD Revenue</span>
                    <h3 class="text-2xl font-black text-[#34d399] mt-2 font-mono tabular-nums">{{ finance_money($ytd['ytd_income']) }}</h3>
                    <p class="text-xs text-[#94a3b8] font-semibold mt-1">Aggregated across {{ $ytd['months_count'] }} months</p>
                </div>
                <div class="bg-[#12202b] rounded-2xl p-5 border border-[rgba(255,255,255,0.08)] shadow-sm">
                    <span class="text-xs font-black uppercase text-[#94a3b8] tracking-wider">YTD Operating Expenses</span>
                    <h3 class="text-2xl font-black text-[#fb7185] mt-2 font-mono tabular-nums">{{ finance_money($ytd['ytd_expenses']) }}</h3>
                    <p class="text-xs text-[#94a3b8] font-semibold mt-1">YOA {{ $ytd['assessment_year'] ?? $ytd['fy_label'] }} ({{ $ytd['period_description'] ?? '1 April to 31 March' }})</p>
                </div>
                <div class="bg-[#12202b] rounded-2xl p-5 border border-[rgba(255,255,255,0.08)] shadow-sm">
                    <span class="text-xs font-black uppercase text-[#94a3b8] tracking-wider">YTD Operating Profit</span>
                    <h3 class="text-2xl font-black {{ $ytd['ytd_net_profit'] >= 0 ? 'text-[#93c5fd]' : 'text-[#f87171]' }} mt-2 font-mono tabular-nums">
                        {{ finance_money($ytd['ytd_net_profit']) }}
                    </h3>
                    <p class="text-xs text-[#94a3b8] font-semibold mt-1">Operating profit before taxes</p>
                </div>
                <div class="bg-[#12202b] rounded-2xl p-5 border border-[rgba(255,255,255,0.08)] shadow-sm">
                    <span class="text-xs font-black uppercase text-[#94a3b8] tracking-wider">YTD Net Earnings</span>
                    <h3 class="text-2xl font-black text-white mt-2 font-mono tabular-nums">{{ finance_money($ytd['ytd_net_earnings']) }}</h3>
                    <p class="text-xs text-[#94a3b8] font-semibold mt-1">
                        After {{ number_format((float) finance_setting('corporate_tax_rate', 30.0), 0) }}% Tax Provision ({{ finance_money($ytd['ytd_tax']) }})
                        &bull; Margin: <strong class="text-[#34d399]">{{ number_format((float) ($ytd['ytd_net_profit_margin_percent'] ?? 0), 2) }}%</strong>
                    </p>
                </div>
            </div>

            <!-- YTD Category Breakdown Tables -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Revenue Breakdown -->
                <div class="bg-[#12202b] rounded-2xl p-5 border border-[rgba(255,255,255,0.08)] shadow-sm space-y-4">
                    <h4 class="text-sm font-black text-white uppercase tracking-tight flex items-center gap-2">
                        <x-icon name="trending-up" class="w-4 h-4 text-[#34d399]" />
                        <span>YTD Revenue by Category</span>
                    </h4>
                    <div class="divide-y divide-[rgba(255,255,255,0.06)]">
                        @foreach($ytd['income_breakdown'] as $cat => $amt)
                            <div class="py-2.5 flex items-center justify-between text-xs">
                                <span class="font-bold text-[#A9C4D5]">{{ $cat }}</span>
                                <span class="font-black font-mono tabular-nums text-[#34d399]">{{ finance_money($amt) }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Expense Breakdown -->
                <div class="bg-[#12202b] rounded-2xl p-5 border border-[rgba(255,255,255,0.08)] shadow-sm space-y-4">
                    <h4 class="text-sm font-black text-white uppercase tracking-tight flex items-center gap-2">
                        <x-icon name="trending-down" class="w-4 h-4 text-[#fb7185]" />
                        <span>YTD Operating Expenses by Category</span>
                    </h4>
                    <div class="divide-y divide-[rgba(255,255,255,0.06)]">
                        @foreach($ytd['expense_breakdown'] as $cat => $amt)
                            <div class="py-2.5 flex items-center justify-between text-xs">
                                <span class="font-bold text-[#A9C4D5]">{{ $cat }}</span>
                                <span class="font-black font-mono tabular-nums text-[#fb7185]">{{ finance_money($amt) }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

    @else
        <!-- MONTHLY P&L STATEMENT VIEW -->
        <div class="bg-[#12202b] rounded-2xl border border-[rgba(255,255,255,0.08)] shadow-sm overflow-hidden">
            <!-- Statement Header -->
            <div class="p-5 sm:p-6 bg-[#0f1b24] border-b border-[rgba(255,255,255,0.08)] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-black text-white tracking-tight">
                        Statement of Profit or Loss & Other Comprehensive Income
                    </h2>
                    <p class="text-xs text-[#94a3b8] font-semibold mt-0.5">
                        For the month of <strong class="text-white">{{ Carbon\Carbon::createFromDate($selectedYear, $selectedMonth, 1)->format('F Y') }}</strong> &bull; Currency: <strong class="text-[#93c5fd]">{{ finance_currency_code() }}</strong>
                    </p>
                </div>
                <div>
                    @if(!$statement->isLocked())
                        <button type="button" @click="addLineModal = true" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-bold bg-[#E4262A] text-white hover:bg-[#C91F23] transition-colors shadow-xs cursor-pointer">
                            <x-icon name="plus" class="w-3.5 h-3.5" />
                            <span>Add Custom Line</span>
                        </button>
                    @endif
                </div>
            </div>

            <!-- Statement Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-[rgba(255,255,255,0.08)] bg-[#0f1b24] text-[#94a3b8] text-[11px] font-black uppercase tracking-wider">
                            <th class="py-3 px-4 sm:px-6">Description / Category</th>
                            <th class="py-3 px-4">Source / Link</th>
                            <th class="py-3 px-4 text-right">Amount ({{ finance_currency_code() }})</th>
                            <th class="py-3 px-4 text-center w-28">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[rgba(255,255,255,0.06)]">
                        <!-- SECTION 1: REVENUE -->
                        <tr class="bg-[rgba(16,185,129,0.10)] border-l-[3px] border-l-[#10b981] border-b border-[rgba(255,255,255,0.06)] font-black">
                            <td colspan="4" class="py-2.5 px-4 sm:px-6 uppercase tracking-wider text-[11px] text-[#34d399]">
                                <div class="flex items-center gap-2">
                                    <x-icon name="trending-up" class="w-4 h-4 text-[#10b981]" />
                                    <span>1. Revenue &amp; Operating Income</span>
                                </div>
                            </td>
                        </tr>
                        @forelse($statement->lines->where('section', 'income') as $line)
                            <tr class="border-b border-[rgba(255,255,255,0.06)] hover:bg-[#203E4D] transition-colors">
                                <td class="py-3 px-4 sm:px-6 font-bold text-white">
                                    {{ $line->label }}
                                    @if($line->note)
                                        <span class="block text-[11px] font-normal text-[#94a3b8]">{{ $line->note }}</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-[#94a3b8]">
                                    @if($line->is_linked)
                                        <span class="inline-flex items-center gap-1 text-[11px] font-bold text-[#c084fc] bg-[#c084fc]/15 border border-[#c084fc]/30 px-2 py-0.5 rounded">
                                            <x-icon name="link" class="w-3 h-3" />
                                            {{ $line->link_source }}
                                        </span>
                                    @else
                                        <span class="text-[#94a3b8] text-[11px]">{{ $line->is_standard ? 'Standard Category' : 'Custom Entry' }}</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right font-black font-mono tabular-nums text-xs sm:text-sm {{ (float)$line->amount == 0 ? 'text-[#64748b]' : 'text-[#34d399]' }}">
                                    {{ finance_money($line->amount) }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if(!$statement->isLocked())
                                        <div class="flex items-center justify-center gap-1.5">
                                            <button type="button" @click="currentLine = {{ json_encode($line, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}; editLineModal = true" class="p-1.5 rounded-lg hover:bg-white/10 text-[#94a3b8] hover:text-white cursor-pointer transition-colors" title="Edit Line Item">
                                                <x-icon name="edit" class="w-3.5 h-3.5" />
                                            </button>
                                            @php
                                                $pnlPeriodLabel = \Carbon\Carbon::createFromDate($selectedYear, $selectedMonth, 1)->format('F Y');
                                                $oldIncome = (float) $statement->total_income;
                                                $newIncome = $oldIncome - (float) $line->amount;
                                                $oldOperatingProfit = (float) $statement->total_income - (float) $statement->total_expenses;
                                                $newOperatingProfit = $newIncome - (float) $statement->total_expenses;
                                                $deleteIncomeLineConfirm = [
                                                    'title' => 'Delete line item?',
                                                    'message' => "You're about to remove this line from the {$pnlPeriodLabel} statement. This can't be undone.",
                                                    'variant' => 'danger',
                                                    'icon' => 'bin',
                                                    'confirmText' => 'Delete line item',
                                                    'submittingText' => 'Deleting…',
                                                    'item' => [
                                                        'name' => $line->label,
                                                        'subtitle' => 'Revenue & Operating Income',
                                                        'amount' => money($line->amount),
                                                    ],
                                                    'impact' => [
                                                        [
                                                            'label' => 'Total revenue',
                                                            'oldValue' => money($oldIncome),
                                                            'newValue' => money($newIncome),
                                                            'trend' => (float) $line->amount > 0 ? 'down' : 'neutral',
                                                        ],
                                                        [
                                                            'label' => 'Operating profit before tax',
                                                            'oldValue' => money($oldOperatingProfit),
                                                            'newValue' => money($newOperatingProfit),
                                                            'trend' => (float) $line->amount > 0 ? 'down' : 'neutral',
                                                        ],
                                                    ],
                                                    'note' => $statement->isLocked()
                                                        ? ['type' => 'danger', 'text' => 'This period is locked. Reopen the period first before deleting line items.']
                                                        : ['type' => 'warning', 'text' => 'The period is open, so totals recalculate immediately. The deletion is saved in the audit log.'],
                                                ];
                                            @endphp
                                            <form method="POST" action="{{ route('admin.finance.pnl.destroyLine', [$statement, $line]) }}" data-confirm='@json($deleteIncomeLineConfirm)' class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="p-1.5 rounded-lg hover:bg-rose-500/20 text-rose-400 hover:text-rose-300 cursor-pointer transition-colors" title="Delete">
                                                    <x-icon name="trash" class="w-3.5 h-3.5" />
                                                </button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="text-[10px] text-[#94a3b8] font-bold uppercase">Locked</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr class="border-b border-[rgba(255,255,255,0.06)]">
                                <td colspan="4" class="py-4 px-6 text-center text-xs text-[#94a3b8] italic">
                                    No income lines recorded. Click "+ Add Custom Line" above to add an entry.
                                </td>
                            </tr>
                        @endforelse
                        <tr class="bg-[rgba(16,185,129,0.10)] font-black border-t border-[rgba(16,185,129,0.30)] border-b border-[rgba(255,255,255,0.06)]">
                            <td class="py-3 px-4 sm:px-6 uppercase tracking-wider text-xs text-[#34d399]">Total Revenue</td>
                            <td class="py-3 px-4 text-center text-[#64748b] text-[11px]">&mdash;</td>
                            <td class="py-3 px-4 text-right font-black font-mono tabular-nums text-sm sm:text-base text-[#34d399]">
                                {{ finance_money($statement->total_income) }}
                            </td>
                            <td class="py-3 px-4 text-center text-[#64748b] text-[11px]">&mdash;</td>
                        </tr>

                        <!-- SECTION 2: OPERATING EXPENSES -->
                        <tr class="bg-[rgba(244,63,94,0.10)] border-l-[3px] border-l-[#f43f5e] border-b border-[rgba(255,255,255,0.06)] font-black">
                            <td colspan="4" class="py-2.5 px-4 sm:px-6 uppercase tracking-wider text-[11px] text-[#fb7185]">
                                <div class="flex items-center gap-2">
                                    <x-icon name="trending-down" class="w-4 h-4 text-[#f43f5e]" />
                                    <span>2. Operating &amp; Administrative Expenses</span>
                                </div>
                            </td>
                        </tr>
                        @forelse($statement->lines->where('section', 'expense') as $line)
                            <tr class="border-b border-[rgba(255,255,255,0.06)] hover:bg-[#203E4D] transition-colors">
                                <td class="py-3 px-4 sm:px-6 font-bold text-white">
                                    {{ $line->label }}
                                    @if($line->note)
                                        <span class="block text-[11px] font-normal text-[#94a3b8]">{{ $line->note }}</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-[#94a3b8]">
                                    @if($line->is_linked)
                                        <span class="inline-flex items-center gap-1 text-[11px] font-bold text-[#c084fc] bg-[#c084fc]/15 border border-[#c084fc]/30 px-2 py-0.5 rounded">
                                            <x-icon name="link" class="w-3 h-3" />
                                            {{ $line->link_source }}
                                        </span>
                                    @else
                                        <span class="text-[#94a3b8] text-[11px]">{{ $line->is_standard ? 'Standard Category' : 'Custom Entry' }}</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right font-black font-mono tabular-nums text-xs sm:text-sm {{ (float)$line->amount == 0 ? 'text-[#64748b]' : 'text-[#fb7185]' }}">
                                    {{ finance_money($line->amount) }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if(!$statement->isLocked())
                                        <div class="flex items-center justify-center gap-1.5">
                                            <button type="button" @click="currentLine = {{ json_encode($line, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}; editLineModal = true" class="p-1.5 rounded-lg hover:bg-white/10 text-[#94a3b8] hover:text-white cursor-pointer transition-colors" title="Edit Line Item">
                                                <x-icon name="edit" class="w-3.5 h-3.5" />
                                            </button>
                                            @php
                                                $pnlPeriodLabel = \Carbon\Carbon::createFromDate($selectedYear, $selectedMonth, 1)->format('F Y');
                                                $oldExpenses = (float) $statement->total_expenses;
                                                $newExpenses = $oldExpenses - (float) $line->amount;
                                                $oldOperatingProfit = (float) $statement->total_income - $oldExpenses;
                                                $newOperatingProfit = (float) $statement->total_income - $newExpenses;
                                                $deleteExpenseLineConfirm = [
                                                    'title' => 'Delete line item?',
                                                    'message' => "You're about to remove this line from the {$pnlPeriodLabel} statement. This can't be undone.",
                                                    'variant' => 'danger',
                                                    'icon' => 'bin',
                                                    'confirmText' => 'Delete line item',
                                                    'submittingText' => 'Deleting…',
                                                    'item' => [
                                                        'name' => $line->label,
                                                        'subtitle' => 'Operating & Administrative Expenses',
                                                        'amount' => money($line->amount),
                                                    ],
                                                    'impact' => [
                                                        [
                                                            'label' => 'Total operating expenses',
                                                            'oldValue' => money($oldExpenses),
                                                            'newValue' => money($newExpenses),
                                                            'trend' => 'neutral',
                                                        ],
                                                        [
                                                            'label' => 'Operating profit before tax',
                                                            'oldValue' => money($oldOperatingProfit),
                                                            'newValue' => money($newOperatingProfit),
                                                            'trend' => (float) $line->amount > 0 ? 'up' : 'neutral',
                                                        ],
                                                    ],
                                                    'note' => $statement->isLocked()
                                                        ? ['type' => 'danger', 'text' => 'This period is locked. Reopen the period first before deleting line items.']
                                                        : ['type' => 'warning', 'text' => 'The period is open, so totals recalculate immediately. The deletion is saved in the audit log.'],
                                                ];
                                            @endphp
                                            <form method="POST" action="{{ route('admin.finance.pnl.destroyLine', [$statement, $line]) }}" data-confirm='@json($deleteExpenseLineConfirm)' class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="p-1.5 rounded-lg hover:bg-rose-500/20 text-rose-400 hover:text-rose-300 cursor-pointer transition-colors" title="Delete">
                                                    <x-icon name="trash" class="w-3.5 h-3.5" />
                                                </button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="text-[10px] text-[#94a3b8] font-bold uppercase">Locked</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr class="border-b border-[rgba(255,255,255,0.06)]">
                                <td colspan="4" class="py-4 px-6 text-center text-xs text-[#94a3b8] italic">
                                    No operating expense lines recorded. Click "+ Add Custom Line" above to add an entry.
                                </td>
                            </tr>
                        @endforelse
                        <tr class="bg-[rgba(244,63,94,0.10)] font-black border-t border-[rgba(244,63,94,0.30)] border-b border-[rgba(255,255,255,0.06)]">
                            <td class="py-3 px-4 sm:px-6 uppercase tracking-wider text-xs text-[#fb7185]">Total Operating Expenses</td>
                            <td class="py-3 px-4 text-center text-[#64748b] text-[11px]">&mdash;</td>
                            <td class="py-3 px-4 text-right font-black font-mono tabular-nums text-sm sm:text-base text-[#fb7185]">
                                {{ finance_money($statement->total_expenses) }}
                            </td>
                            <td class="py-3 px-4 text-center text-[#64748b] text-[11px]">&mdash;</td>
                        </tr>

                        <!-- SECTION 3: PROFIT & TAX TOTALS -->
                        <!-- Net Profit -->
                        <tr class="bg-[rgba(59,130,246,0.12)] font-black border-t border-[rgba(59,130,246,0.30)] border-b border-[rgba(255,255,255,0.06)]">
                            <td class="py-3.5 px-4 sm:px-6 uppercase tracking-wider text-xs sm:text-sm text-[#93c5fd]">
                                Net Profit
                            </td>
                            <td class="py-3.5 px-4 text-center text-[#64748b] text-[11px]">&mdash;</td>
                            <td class="py-3.5 px-4 text-right font-black font-mono tabular-nums text-base sm:text-lg {{ $statement->net_profit >= 0 ? 'text-[#93c5fd]' : 'text-[#f87171]' }}">
                                {{ finance_money($statement->net_profit) }}
                            </td>
                            <td class="py-3.5 px-4 text-center text-[#64748b] text-[11px]">&mdash;</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- P&L UNLOCK HISTORY (Audit Trail) -->
    <div class="bg-[#14262F] rounded-2xl border border-[#24404D] shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-[#24404D] flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h3 class="text-sm sm:text-base font-black text-[#E8EEF1] flex items-center gap-2">
                    <x-icon name="shield-alert" class="w-4 h-4 text-amber-400 shrink-0" />
                    <span>P&amp;L Unlock History</span>
                </h3>
                <p class="text-xs text-[#9DB1BB] mt-0.5">
                    Permanent audit trail for {{ Carbon\Carbon::createFromDate($selectedYear, $selectedMonth, 1)->format('F Y') }} (P&amp;L #{{ $statement->id }}) &bull; Newest first
                </p>
            </div>
            <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-[#091219] text-[#9DB1BB] border border-[#24404D] self-start sm:self-auto">
                {{ isset($unlockHistory) ? $unlockHistory->total() : 0 }} {{ (isset($unlockHistory) && $unlockHistory->total() === 1) ? 'Unlock' : 'Unlocks' }}
            </span>
        </div>

        @if(isset($unlockHistory) && $unlockHistory->count() > 0)
            @php $tz = config('app.timezone', 'Asia/Colombo'); @endphp
            <!-- Desktop & Tablet Table -->
            <div class="hidden md:block overflow-x-auto table-sticky-first">
                <table class="w-full text-left text-xs min-w-[680px]">
                    <thead>
                        <tr class="border-b border-[#24404D] bg-[#091219] text-[#9DB1BB] text-[11px] font-black uppercase tracking-wider">
                            <th class="py-3 px-4">Unlocked By</th>
                            <th class="py-3 px-4">Date</th>
                            <th class="py-3 px-4">Time</th>
                            <th class="py-3 px-4">Reason</th>
                            <th class="py-3 px-4 text-center">Previous Status</th>
                            <th class="py-3 px-4 text-center">Current Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#24404D]/60 text-[#E8EEF1]">
                        @foreach($unlockHistory as $log)
                            @php $localTs = $log->created_at?->copy()->timezone($tz); @endphp
                            <tr class="hover:bg-[#091219]/60 transition-colors">
                                <td class="py-3 px-4 font-bold text-[#E8EEF1]">
                                    {{ $log->user?->name ?? 'Authorized User' }}
                                    @if($log->user?->email)
                                        <span class="block text-[10px] font-normal text-[#9DB1BB]">{{ $log->user->email }}</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 font-mono text-[#E8EEF1] whitespace-nowrap">{{ $localTs?->format('d M Y') ?? '—' }}</td>
                                <td class="py-3 px-4 font-mono text-[#9DB1BB] whitespace-nowrap">{{ $localTs?->format('h:i A') ?? '—' }}</td>
                                <td class="py-3 px-4 text-[#E8EEF1] max-w-md break-words">{{ $log->reason }}</td>
                                <td class="py-3 px-4 text-center whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase bg-amber-500/20 text-amber-300 border border-amber-500/30">
                                        {{ ucfirst($log->old_value ?: 'Locked') }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-center whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                                        {{ ucfirst($log->new_value ?: 'Unlocked') }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Mobile Stacked Cards -->
            <div class="md:hidden divide-y divide-[#24404D]/60">
                @foreach($unlockHistory as $log)
                    @php $localTs = $log->created_at?->copy()->timezone($tz); @endphp
                    <div class="p-4 space-y-2 text-xs">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-bold text-[#E8EEF1] truncate">{{ $log->user?->name ?? 'Authorized User' }}</p>
                                <p class="text-[11px] font-mono text-[#9DB1BB]">{{ $localTs?->format('d M Y') }} &bull; {{ $localTs?->format('h:i A') }}</p>
                            </div>
                            <div class="flex items-center gap-1 shrink-0">
                                <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase bg-amber-500/20 text-amber-300 border border-amber-500/30">{{ ucfirst($log->old_value ?: 'Locked') }}</span>
                                <span class="text-[#9DB1BB]">&rarr;</span>
                                <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">{{ ucfirst($log->new_value ?: 'Unlocked') }}</span>
                            </div>
                        </div>
                        <p class="text-[#E8EEF1] bg-[#091219] border border-[#24404D] rounded-xl px-3 py-2 break-words">{{ $log->reason }}</p>
                    </div>
                @endforeach
            </div>

            @if($unlockHistory->hasPages())
                <div class="px-5 py-3 border-t border-[#24404D] bg-[#091219]/40">
                    {{ $unlockHistory->links() }}
                </div>
            @endif
        @else
            <div class="px-5 py-8 text-center text-xs text-[#9DB1BB] font-medium">
                No unlock history available.
            </div>
        @endif
    </div>

    <!-- MODAL: ADD CUSTOM LINE ITEM -->
    <div x-show="addLineModal" @keydown.escape.window="addLineModal = false" @pointerdown="if ($event.target === $el) $el.dataset.bd = '1'; else delete $el.dataset.bd;" @click.self="if ($el.dataset.bd === '1') { delete $el.dataset.bd; addLineModal = false; }" class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-xs flex items-center justify-center p-4" x-cloak>
        <div class="bg-[#12202b] text-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-[rgba(255,255,255,0.12)] space-y-4">
            <h3 class="text-base font-black text-white">Add Custom P&amp;L Line Item</h3>
            <form method="POST" action="{{ route('admin.finance.pnl.storeLine', $statement) }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-[#A9C4D5] mb-1">Section</label>
                    <select name="section" required class="w-full text-xs font-semibold rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white p-2.5">
                        <option value="income" class="bg-[#0f1b24] text-white">Revenue / Income</option>
                        <option value="expense" class="bg-[#0f1b24] text-white">Operating Expense</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#A9C4D5] mb-1">Label / Description</label>
                    <input type="text" name="label" required placeholder="e.g. Software License Royalty" class="w-full text-xs font-semibold rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white placeholder-[#64748b] p-2.5">
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#A9C4D5] mb-1">Amount ({{ finance_currency_code() }})</label>
                    <input type="number" step="0.01" name="amount" required placeholder="0.00" class="w-full text-xs font-semibold rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white placeholder-[#64748b] p-2.5">
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#A9C4D5] mb-1">Note (Optional)</label>
                    <textarea name="note" rows="2" class="w-full text-xs font-semibold rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white placeholder-[#64748b] p-2.5" placeholder="Context or accounting memo"></textarea>
                </div>
                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" @click="addLineModal = false" class="px-4 py-2 rounded-xl text-xs font-bold text-[#94a3b8] hover:text-white hover:bg-white/10 transition-colors">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-[#E4262A] text-white hover:bg-[#C91F23] transition-colors shadow-xs">Add Line</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: EDIT LINE ITEM -->
    <div x-show="editLineModal" @keydown.escape.window="editLineModal = false" @pointerdown="if ($event.target === $el) $el.dataset.bd = '1'; else delete $el.dataset.bd;" @click.self="if ($el.dataset.bd === '1') { delete $el.dataset.bd; editLineModal = false; }" class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-xs flex items-center justify-center p-4" x-cloak>
        <div class="bg-[#12202b] text-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-[rgba(255,255,255,0.12)] space-y-4">
            <h3 class="text-base font-black text-white">Edit Line Item</h3>
            <p class="text-xs text-[#94a3b8]" x-text="'Item: ' + (currentLine.label || '')"></p>
            <form :action="'{{ url('admin/finance/pnl/' . $statement->id . '/lines') }}/' + currentLine.id" method="POST" class="space-y-3">
                @csrf
                @method('PUT')
                    <div>
                        <label class="block text-xs font-bold text-[#A9C4D5] mb-1">Line Name / Category *</label>
                        <input type="text" name="label" x-model="currentLine.label" required class="w-full text-xs font-semibold rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white p-2.5">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#A9C4D5] mb-1">Amount ({{ finance_currency_code() }}) *</label>
                        <input type="number" step="0.01" name="amount" x-model="currentLine.amount" required class="w-full text-xs font-semibold rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white p-2.5">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#A9C4D5] mb-1">Note (Optional)</label>
                        <textarea name="note" rows="2" x-model="currentLine.note" class="w-full text-xs font-semibold rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white p-2.5" placeholder="Context or accounting memo"></textarea>
                    </div>
                <div>
                    <label class="block text-xs font-bold text-[#A9C4D5] mb-1">Reason for Modification</label>
                    <input type="text" name="override_reason" placeholder="e.g. Audit reconciliation or category update" class="w-full text-xs font-semibold rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white placeholder-[#64748b] p-2.5">
                </div>
                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" @click="editLineModal = false" class="px-4 py-2 rounded-xl text-xs font-bold text-[#94a3b8] hover:text-white hover:bg-white/10 transition-colors">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-[#E4262A] text-white hover:bg-[#C91F23] transition-colors shadow-xs">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: REOPEN PERIOD (Requires Mandatory Reason) -->
    <div x-show="reopenModal" x-data="{ unlockReason: '', submitting: false }" @keydown.escape.window="if (!submitting) reopenModal = false" @pointerdown="if ($event.target === $el) $el.dataset.bd = '1'; else delete $el.dataset.bd;" @click.self="if ($el.dataset.bd === '1' && !submitting) { delete $el.dataset.bd; reopenModal = false; }" class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-xs flex items-end md:items-center justify-center p-0 md:p-4" x-cloak>
        <div class="bg-[#12202b] text-white rounded-t-2xl md:rounded-2xl md:max-w-md w-full p-5 pb-[calc(1.25rem+env(safe-area-inset-bottom,0px))] md:p-6 max-h-[90dvh] overflow-y-auto shadow-2xl border border-[rgba(255,255,255,0.12)] space-y-4">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 text-amber-400">
                    <x-icon name="alert-triangle" class="w-5 h-5 shrink-0" />
                    <h3 class="text-base font-black text-white">Unlock / Reopen P&amp;L</h3>
                </div>
                <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase bg-amber-500/20 text-amber-300 border border-amber-500/30">Locked</span>
            </div>
            <div class="rounded-xl border border-[rgba(255,255,255,0.10)] bg-[#0f1b24] px-3.5 py-2.5 text-xs space-y-1">
                <div>P&amp;L Reference: <strong class="text-white">P&amp;L #{{ $statement->id }} &bull; {{ Carbon\Carbon::createFromDate($selectedYear, $selectedMonth, 1)->format('F Y') }}</strong></div>
                <div>Current Status: <strong class="text-amber-300">{{ ucfirst($statement->status) }} (Locked)</strong></div>
            </div>
            <p class="text-xs text-[#A9C4D5]">
                Enter a meaningful reason before unlocking. Your identity, date, exact time, and reason will be permanently recorded in P&amp;L Unlock History.
            </p>
            <form method="POST" action="{{ route('admin.finance.pnl.reopen', $statement) }}" class="space-y-3" @submit="if (submitting || unlockReason.trim().length < 3) { $event.preventDefault(); return; } submitting = true">
                @csrf
                <div class="flex flex-wrap gap-1.5">
                    @foreach(['Correction of previously entered financial data', 'Incorrect expense entry', 'Income adjustment required', 'Audit correction', 'Management requested revision'] as $preset)
                        <button type="button" @click="unlockReason = '{{ $preset }}'" class="px-2 py-1 rounded-lg text-[10px] font-semibold bg-[#0f1b24] hover:bg-[#203E4D] text-[#A9C4D5] border border-[rgba(255,255,255,0.10)] cursor-pointer transition-colors">
                            {{ $preset }}
                        </button>
                    @endforeach
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#A9C4D5] mb-1">Unlock Reason *</label>
                    <textarea name="reason" x-model="unlockReason" rows="3" required minlength="3" placeholder="e.g. Correction of previously entered financial data" class="w-full text-xs font-semibold rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white placeholder-[#64748b] p-2.5"></textarea>
                </div>
                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" @click="reopenModal = false" :disabled="submitting" class="px-4 py-2 rounded-xl text-xs font-bold text-[#94a3b8] hover:text-white hover:bg-white/10 transition-colors cursor-pointer">Cancel</button>
                    <button type="submit" :disabled="submitting || unlockReason.trim().length < 3" class="px-4 py-2 rounded-xl text-xs font-bold bg-amber-500 text-[#1A1200] hover:bg-amber-400 font-black transition-colors shadow-xs cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">Confirm Unlock</button>
                </div>
            </form>
        </div>
    </div>
    </div>
</x-app-layout>
