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
                    <button @click="reopenModal = true" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-black bg-amber-400 hover:bg-amber-300 text-[#1A1200] transition-colors shadow-sm cursor-pointer">
                        <x-icon name="lock" class="w-3.5 h-3.5" />
                        <span>Reopen Period</span>
                    </button>
                @else
                    <form method="POST" action="{{ route('admin.finance.pnl.lock', $statement) }}" onsubmit="return confirm('Lock P&L statement for {{ Carbon\Carbon::createFromDate($selectedYear, $selectedMonth, 1)->format('F Y') }}? Financial figures will be locked from further edits.');">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-white text-slate-900 hover:bg-slate-50 transition-colors shadow-sm cursor-pointer">
                            <x-icon name="lock" class="w-3.5 h-3.5 text-amber-600" />
                            <span>Lock P&L period</span>
                        </button>
                    </form>
                @endif

                <a href="{{ route('admin.finance.categories.index') }}" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold bg-white/20 hover:bg-white/30 text-white border border-white/25 transition-colors">
                    <x-icon name="tag" class="w-3.5 h-3.5" />
                    <span>Manage Categories</span>
                </a>

                <a href="{{ route('admin.finance.pnl.export', $statement) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-slate-900/40 text-white hover:bg-slate-900/60 border border-white/20 transition-colors">
                    <x-icon name="download" class="w-3.5 h-3.5" />
                    <span>Export CSV</span>
                </a>
            </div>
        </x-slot:actions>
    </x-page-banner>

    <!-- Filter & Action Bar (Clean Flexbox - NO Overlapping Elements) -->
    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-sm flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <!-- Left: Month Navigation & Period Selector Form -->
        <form method="GET" action="{{ route('admin.finance.pnl.index') }}" class="flex flex-wrap items-center gap-2">
            <input type="hidden" name="view" value="{{ $viewMode }}">

            <a href="{{ route('admin.finance.pnl.index', ['year' => $prevMonthDate->year, 'month' => $prevMonthDate->month, 'view' => $viewMode]) }}" 
               class="px-2.5 py-1.5 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold transition-colors inline-flex items-center gap-1"
               title="Jump to {{ $prevMonthDate->format('F Y') }}">
                &larr; <span>Prev</span>
            </a>

            <select name="month" class="text-xs font-bold rounded-xl border-slate-200 bg-slate-50 py-1.5 px-3 focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A]">
                @foreach(range(1, 12) as $m)
                    <option value="{{ $m }}" {{ $selectedMonth == $m ? 'selected' : '' }}>
                        {{ Carbon\Carbon::create(null, $m, 1)->format('F') }}
                    </option>
                @endforeach
            </select>

            <select name="year" class="text-xs font-bold rounded-xl border-slate-200 bg-slate-50 py-1.5 px-3 focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A]">
                @foreach(range(2020, Carbon\Carbon::now()->year + 1) as $y)
                    <option value="{{ $y }}" {{ $selectedYear == $y ? 'selected' : '' }}>{{ $y }}</option>
                @endforeach
            </select>

            <button type="submit" class="px-4 py-1.5 bg-[#E4262A] hover:bg-[#C91F23] text-white text-xs font-bold rounded-xl transition-all shadow-xs cursor-pointer">
                Apply
            </button>

            <a href="{{ route('admin.finance.pnl.index', ['year' => $nextMonthDate->year, 'month' => $nextMonthDate->month, 'view' => $viewMode]) }}" 
               class="px-2.5 py-1.5 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold transition-colors inline-flex items-center gap-1"
               title="Jump to {{ $nextMonthDate->format('F Y') }}">
                <span>Next</span> &rarr;
            </a>
        </form>

        <!-- Right: View Mode Toggle (Monthly P&L vs YTD Summary) & Export -->
        <div class="flex flex-wrap items-center gap-3">
            <div class="inline-flex rounded-xl bg-slate-100 p-1 border border-slate-200/80 shrink-0">
                <a href="{{ route('admin.finance.pnl.index', ['year' => $selectedYear, 'month' => $selectedMonth, 'view' => 'monthly']) }}"
                   class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all {{ $viewMode === 'monthly' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    Monthly View
                </a>
                <a href="{{ route('admin.finance.pnl.index', ['year' => $selectedYear, 'month' => $selectedMonth, 'view' => 'ytd']) }}"
                   class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all {{ $viewMode === 'ytd' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    YTD Summary
                </a>
            </div>

            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold {{ $statement->isLocked() ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                @if($statement->isLocked())
                    <x-icon name="lock" class="w-3.5 h-3.5 text-amber-600" />
                    <span>Locked</span>
                @else
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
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
                <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm">
                    <span class="text-xs font-black uppercase text-slate-400 tracking-wider">YTD Revenue</span>
                    <h3 class="text-2xl font-black text-emerald-700 mt-2">Rs. {{ number_format($ytd['ytd_income'], 2) }}</h3>
                    <p class="text-xs text-slate-500 font-semibold mt-1">Aggregated across {{ $ytd['months_count'] }} months</p>
                </div>
                <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm">
                    <span class="text-xs font-black uppercase text-slate-400 tracking-wider">YTD Operating Expenses</span>
                    <h3 class="text-2xl font-black text-rose-700 mt-2">Rs. {{ number_format($ytd['ytd_expenses'], 2) }}</h3>
                    <p class="text-xs text-slate-500 font-semibold mt-1">YOA {{ $ytd['assessment_year'] ?? $ytd['fy_label'] }} ({{ $ytd['period_description'] ?? '1 April to 31 March' }})</p>
                </div>
                <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm">
                    <span class="text-xs font-black uppercase text-slate-400 tracking-wider">YTD Operating Profit</span>
                    <h3 class="text-2xl font-black {{ $ytd['ytd_net_profit'] >= 0 ? 'text-blue-700' : 'text-red-700' }} mt-2">
                        Rs. {{ number_format($ytd['ytd_net_profit'], 2) }}
                    </h3>
                    <p class="text-xs text-slate-500 font-semibold mt-1">Operating profit before taxes</p>
                </div>
                <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm">
                    <span class="text-xs font-black uppercase text-slate-400 tracking-wider">YTD Net Earnings</span>
                    <h3 class="text-2xl font-black text-slate-900 mt-2">Rs. {{ number_format($ytd['ytd_net_earnings'], 2) }}</h3>
                    <p class="text-xs text-slate-500 font-semibold mt-1">After 30% Tax Provision (Rs. {{ number_format($ytd['ytd_tax'], 2) }})</p>
                </div>
            </div>

            <!-- YTD Category Breakdown Tables -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Revenue Breakdown -->
                <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm space-y-4">
                    <h4 class="text-sm font-black text-slate-900 uppercase tracking-tight flex items-center gap-2">
                        <x-icon name="trending-up" class="w-4 h-4 text-emerald-600" />
                        <span>YTD Revenue by Category</span>
                    </h4>
                    <div class="divide-y divide-slate-100">
                        @foreach($ytd['income_breakdown'] as $cat => $amt)
                            <div class="py-2.5 flex items-center justify-between text-xs">
                                <span class="font-bold text-slate-700">{{ $cat }}</span>
                                <span class="font-black text-emerald-700">Rs. {{ number_format((float) $amt, 2) }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Expense Breakdown -->
                <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm space-y-4">
                    <h4 class="text-sm font-black text-slate-900 uppercase tracking-tight flex items-center gap-2">
                        <x-icon name="trending-down" class="w-4 h-4 text-rose-600" />
                        <span>YTD Operating Expenses by Category</span>
                    </h4>
                    <div class="divide-y divide-slate-100">
                        @foreach($ytd['expense_breakdown'] as $cat => $amt)
                            <div class="py-2.5 flex items-center justify-between text-xs">
                                <span class="font-bold text-slate-700">{{ $cat }}</span>
                                <span class="font-black text-rose-700">Rs. {{ number_format((float) $amt, 2) }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

    @else
        <!-- MONTHLY P&L STATEMENT VIEW -->
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
            <!-- Statement Header -->
            <div class="p-5 sm:p-6 bg-slate-50/70 border-b border-slate-200/90 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-black text-slate-900 tracking-tight">
                        Statement of Profit or Loss & Other Comprehensive Income
                    </h2>
                    <p class="text-xs text-slate-500 font-semibold mt-0.5">
                        For the month of <strong class="text-slate-800">{{ Carbon\Carbon::createFromDate($selectedYear, $selectedMonth, 1)->format('F Y') }}</strong> &bull; Currency: <strong>{{ $statement->currency_code }}</strong>
                    </p>
                </div>
                <div>
                    @if(!$statement->isLocked())
                        <button @click="addLineModal = true" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-[#E4262A] text-white hover:bg-[#C91F23] transition-colors shadow-xs cursor-pointer">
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
                        <tr class="border-b border-slate-200 bg-slate-100/70 text-slate-600 text-[11px] font-black uppercase tracking-wider">
                            <th class="py-3 px-4 sm:px-6">Description / Category</th>
                            <th class="py-3 px-4">Source / Link</th>
                            <th class="py-3 px-4 text-right">Amount (LKR)</th>
                            <th class="py-3 px-4 text-center w-28">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <!-- SECTION 1: REVENUE -->
                        <tr class="bg-slate-50/90 font-black text-slate-800">
                            <td colspan="4" class="py-2.5 px-4 sm:px-6 uppercase tracking-wider text-[11px] text-emerald-800 flex items-center gap-2">
                                <x-icon name="trending-up" class="w-4 h-4" />
                                <span>1. Revenue & Operating Income</span>
                            </td>
                        </tr>
                        @foreach($statement->lines->where('section', 'income') as $line)
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="py-3 px-4 sm:px-6 font-bold text-slate-800">
                                    {{ $line->label }}
                                    @if($line->note)
                                        <span class="block text-[11px] font-normal text-slate-500">{{ $line->note }}</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-slate-500">
                                    {{ $line->is_standard ? 'Standard Category' : 'Custom Entry' }}
                                </td>
                                <td class="py-3 px-4 text-right font-black text-emerald-700">
                                    Rs. {{ number_format((float) $line->amount, 2) }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if(!$statement->isLocked())
                                        <div class="flex items-center justify-center gap-1.5">
                                            <button @click="currentLine = {{ json_encode($line) }}; editLineModal = true" class="p-1 rounded hover:bg-slate-200 text-slate-600 hover:text-slate-900 cursor-pointer" title="Edit Line Item">
                                                <x-icon name="edit" class="w-3.5 h-3.5" />
                                            </button>
                                            <form method="POST" action="{{ route('admin.finance.pnl.destroyLine', [$statement, $line]) }}" onsubmit="return confirm('Delete line item \'{{ $line->label }}\'?');" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="p-1 rounded hover:bg-red-100 text-red-500 hover:text-red-700 cursor-pointer" title="Delete">
                                                    <x-icon name="trash" class="w-3.5 h-3.5" />
                                                </button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="text-[10px] text-slate-400 font-bold uppercase">Locked</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        <tr class="bg-emerald-50/50 font-black text-emerald-900 border-t border-b border-emerald-200">
                            <td class="py-3 px-4 sm:px-6 uppercase">Total Revenue</td>
                            <td></td>
                            <td class="py-3 px-4 text-right font-black text-sm text-emerald-800">
                                Rs. {{ number_format((float) $statement->total_income, 2) }}
                            </td>
                            <td></td>
                        </tr>

                        <!-- SECTION 2: OPERATING EXPENSES -->
                        <tr class="bg-slate-50/90 font-black text-slate-800">
                            <td colspan="4" class="py-2.5 px-4 sm:px-6 uppercase tracking-wider text-[11px] text-rose-800 flex items-center gap-2">
                                <x-icon name="trending-down" class="w-4 h-4" />
                                <span>2. Operating & Administrative Expenses</span>
                            </td>
                        </tr>
                        @foreach($statement->lines->where('section', 'expense') as $line)
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="py-3 px-4 sm:px-6 font-bold text-slate-800">
                                    {{ $line->label }}
                                    @if($line->note)
                                        <span class="block text-[11px] font-normal text-slate-500">{{ $line->note }}</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-slate-500">
                                    @if($line->is_linked)
                                        <span class="inline-flex items-center gap-1 text-[11px] font-bold text-purple-700 bg-purple-50 px-2 py-0.5 rounded">
                                            <x-icon name="link" class="w-3 h-3" />
                                            {{ $line->link_source }}
                                        </span>
                                    @else
                                        <span class="text-slate-400">{{ $line->is_standard ? 'Standard Category' : 'Custom Entry' }}</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right font-black text-rose-700">
                                    Rs. {{ number_format((float) $line->amount, 2) }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if(!$statement->isLocked())
                                        <div class="flex items-center justify-center gap-1.5">
                                            <button @click="currentLine = {{ json_encode($line) }}; editLineModal = true" class="p-1 rounded hover:bg-slate-200 text-slate-600 hover:text-slate-900 cursor-pointer" title="Edit Line Item">
                                                <x-icon name="edit" class="w-3.5 h-3.5" />
                                            </button>
                                            <form method="POST" action="{{ route('admin.finance.pnl.destroyLine', [$statement, $line]) }}" onsubmit="return confirm('Delete line item \'{{ $line->label }}\'?');" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="p-1 rounded hover:bg-red-100 text-red-500 hover:text-red-700 cursor-pointer" title="Delete">
                                                    <x-icon name="trash" class="w-3.5 h-3.5" />
                                                </button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="text-[10px] text-slate-400 font-bold uppercase">Locked</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        <tr class="bg-rose-50/50 font-black text-rose-900 border-t border-b border-rose-200">
                            <td class="py-3 px-4 sm:px-6 uppercase">Total Operating Expenses</td>
                            <td></td>
                            <td class="py-3 px-4 text-right font-black text-sm text-rose-800">
                                Rs. {{ number_format((float) $statement->total_expenses, 2) }}
                            </td>
                            <td></td>
                        </tr>

                        <!-- SECTION 3: PROFIT & TAX TOTALS -->
                        <tr class="bg-blue-50/70 font-black text-blue-900 text-sm">
                            <td class="py-3.5 px-4 sm:px-6 uppercase">Operating Profit / (Loss) Before Tax</td>
                            <td></td>
                            <td class="py-3.5 px-4 text-right font-black text-base {{ $statement->net_profit >= 0 ? 'text-blue-900' : 'text-red-600' }}">
                                Rs. {{ number_format((float) $statement->net_profit, 2) }}
                            </td>
                            <td></td>
                        </tr>
                        <tr class="bg-slate-50 font-bold text-slate-700">
                            <td class="py-3 px-4 sm:px-6">Corporate Income Tax Provision ({{ $statement->tax_rate_percent }}%)</td>
                            <td></td>
                            <td class="py-3 px-4 text-right font-black text-slate-800">
                                Rs. {{ number_format((float) $statement->tax_expense, 2) }}
                            </td>
                            <td></td>
                        </tr>
                        <tr class="bg-slate-900 text-white font-black text-base">
                            <td class="py-4 px-4 sm:px-6 uppercase tracking-wider">Net Profit / (Loss) After Tax</td>
                            <td></td>
                            <td class="py-4 px-4 text-right font-black text-lg {{ $statement->net_earnings >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                                Rs. {{ number_format((float) $statement->net_earnings, 2) }}
                            </td>
                            <td></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- MODAL: ADD CUSTOM LINE ITEM -->
    <div x-show="addLineModal" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" x-cloak>
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4" @click.away="addLineModal = false">
            <h3 class="text-base font-black text-slate-900">Add Custom P&L Line Item</h3>
            <form method="POST" action="{{ route('admin.finance.pnl.storeLine', $statement) }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Section</label>
                    <select name="section" required class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                        <option value="income">Revenue / Income</option>
                        <option value="expense">Operating Expense</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Label / Description</label>
                    <input type="text" name="label" required placeholder="e.g. Software License Royalty" class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Amount (LKR)</label>
                    <input type="number" step="0.01" name="amount" required placeholder="0.00" class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Note (Optional)</label>
                    <textarea name="note" rows="2" class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5" placeholder="Context or accounting memo"></textarea>
                </div>
                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" @click="addLineModal = false" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-[#E4262A] text-white hover:bg-[#C91F23]">Add Line</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: EDIT LINE ITEM -->
    <div x-show="editLineModal" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" x-cloak>
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4" @click.away="editLineModal = false">
            <h3 class="text-base font-black text-slate-900">Edit Line Item</h3>
            <p class="text-xs text-slate-500" x-text="'Item: ' + (currentLine.label || '')"></p>
            <form :action="'{{ url('admin/finance/pnl/' . $statement->id . '/lines') }}/' + currentLine.id" method="POST" class="space-y-3">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Line Name / Category *</label>
                    <input type="text" name="label" :value="currentLine.label" required class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Amount (LKR) *</label>
                    <input type="number" step="0.01" name="amount" :value="currentLine.amount" required class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Note (Optional)</label>
                    <textarea name="note" rows="2" :value="currentLine.note" class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5" placeholder="Context or accounting memo"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Reason for Modification</label>
                    <input type="text" name="override_reason" placeholder="e.g. Audit reconciliation or category update" class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>
                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" @click="editLineModal = false" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-[#E4262A] text-white hover:bg-[#C91F23]">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: REOPEN PERIOD (Requires Mandatory Reason) -->
    <div x-show="reopenModal" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" x-cloak>
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4" @click.away="reopenModal = false">
            <div class="flex items-center gap-2 text-amber-600">
                <x-icon name="alert-triangle" class="w-5 h-5" />
                <h3 class="text-base font-black text-slate-900">Reopen Accounting Period</h3>
            </div>
            <p class="text-xs text-slate-600">
                You are about to reopen the finalized accounting period for <strong>{{ Carbon\Carbon::createFromDate($selectedYear, $selectedMonth, 1)->format('F Y') }}</strong>. A mandatory reason is required and will be permanently recorded in the financial audit log.
            </p>
            <form method="POST" action="{{ route('admin.finance.pnl.reopen', $statement) }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Reason for Reopening *</label>
                    <textarea name="reason" rows="3" required placeholder="e.g. Received revised electricity bill from utility board" class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5"></textarea>
                </div>
                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" @click="reopenModal = false" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-amber-600 text-white hover:bg-amber-700">Confirm Reopen</button>
                </div>
            </form>
        </div>
    </div>
    </div>
</x-app-layout>
