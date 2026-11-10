@extends('finance.layouts.app', ['title' => 'Transactions & Cashflow', 'headerTitle' => 'Financial Transactions & Cash Receipts'])

@section('content')
<div class="space-y-6">

    <!-- HEADER & FILTERS -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-base font-extrabold text-slate-900 tracking-tight">Income & Expense Transactions</h2>
            <p class="text-xs text-slate-500 mt-0.5">
                Record receipts, vendor disbursements, operational payments, and invoice settlements.
            </p>
        </div>

        <button @click="$dispatch('open-txn-modal')"
                class="px-4 py-2 rounded-xl bg-[#E4262A] text-white text-xs font-bold hover:bg-[#c71d21] transition shadow-xs flex items-center gap-2">
            <i data-lucide="plus" class="w-4 h-4"></i> Record New Transaction
        </button>
    </div>

    <!-- CASH FLOW SUMMARY METRICS -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-2xs">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Total Inflow (Receipts)</span>
            <span class="text-lg font-extrabold text-emerald-700 font-mono">LKR {{ number_format($totals['income'], 2) }}</span>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-2xs">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Total Outflow (Disbursements)</span>
            <span class="text-lg font-extrabold text-amber-700 font-mono">LKR {{ number_format($totals['expense'], 2) }}</span>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-2xs">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Period Net Cashflow</span>
            @php $net = $totals['income'] - $totals['expense']; @endphp
            <span class="text-lg font-extrabold font-mono {{ $net >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                LKR {{ number_format($net, 2) }}
            </span>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-2xs flex flex-wrap items-center justify-between gap-3">
        <form method="GET" action="{{ route('finance.accounting.transactions') }}" class="flex flex-wrap items-center gap-2 text-xs">
            <input type="text" name="search" value="{{ $search }}" placeholder="Search txn #, payee, note..."
                   class="px-3 py-1.5 rounded-lg border border-slate-200 w-52 font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">

            <select name="type" class="px-3 py-1.5 rounded-lg border border-slate-200 font-semibold text-slate-700">
                <option value="">All Types</option>
                <option value="income" {{ $selectedType === 'income' ? 'selected' : '' }}>Income Only</option>
                <option value="expense" {{ $selectedType === 'expense' ? 'selected' : '' }}>Expense Only</option>
            </select>

            <input type="date" name="start_date" value="{{ $startDate }}" class="px-3 py-1.5 rounded-lg border border-slate-200 text-slate-700 font-medium">
            <span class="text-slate-400">to</span>
            <input type="date" name="end_date" value="{{ $endDate }}" class="px-3 py-1.5 rounded-lg border border-slate-200 text-slate-700 font-medium">

            <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-slate-900 text-white font-bold hover:bg-slate-800">
                Filter
            </button>
            @if($search || $selectedType)
                <a href="{{ route('finance.accounting.transactions') }}" class="text-slate-500 hover:text-slate-800">Reset</a>
            @endif
        </form>
    </div>

    <!-- TRANSACTIONS TABLE -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase tracking-wider text-[11px]">
                        <th class="py-3 px-3">Date</th>
                        <th class="py-3 px-3">Txn #</th>
                        <th class="py-3 px-3">Type</th>
                        <th class="py-3 px-3">Category</th>
                        <th class="py-3 px-3">Payee / Payer</th>
                        <th class="py-3 px-3">Ledger Account</th>
                        <th class="py-3 px-3">Method</th>
                        <th class="py-3 px-3 text-right">Amount (LKR)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @forelse($transactions as $txn)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3 px-3 text-slate-500 font-mono">{{ \Carbon\Carbon::parse($txn->transaction_date)->format('d M Y') }}</td>
                            <td class="py-3 px-3 font-mono font-bold text-slate-900">{{ $txn->transaction_number }}</td>
                            <td class="py-3 px-3">
                                @if($txn->type === 'income')
                                    <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">Income</span>
                                @else
                                    <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800">Expense</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 font-semibold text-slate-800">{{ ucwords(str_replace('_', ' ', $txn->category)) }}</td>
                            <td class="py-3 px-3 text-slate-900 font-bold">{{ $txn->payee_payer ?? '-' }}</td>
                            <td class="py-3 px-3 text-slate-600">
                                {{ $txn->account ? "{$txn->account->code} - {$txn->account->name}" : 'General Cash' }}
                            </td>
                            <td class="py-3 px-3">
                                <span class="inline-flex px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-bold">
                                    {{ strtoupper($txn->payment_method) }}
                                </span>
                            </td>
                            <td class="py-3 px-3 text-right font-mono font-bold {{ $txn->type === 'income' ? 'text-emerald-700' : 'text-slate-900' }}">
                                {{ $txn->type === 'income' ? '+' : '-' }} {{ number_format($txn->amount, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-slate-400">
                                No transactions found for the selected period.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-slate-200 bg-slate-50/50">
            {{ $transactions->links() }}
        </div>
    </div>

    <!-- RECORD TRANSACTION MODAL -->
    <div x-data="{ open: false, type: 'income' }"
         @open-txn-modal.window="open = true"
         x-show="open"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.away="open = false" class="bg-white rounded-2xl border border-slate-200 max-w-lg w-full p-6 shadow-2xl space-y-4 text-xs">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="text-base font-extrabold text-slate-900 tracking-tight">Record Financial Transaction</h3>
                <button @click="open = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('finance.accounting.transactions.store') }}" class="space-y-4">
                @csrf

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Transaction Type *</label>
                        <select name="type" x-model="type" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800 font-bold focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                            <option value="income">Income / Inflow (+)</option>
                            <option value="expense">Expense / Outflow (-)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Transaction Date *</label>
                        <input type="date" name="transaction_date" value="{{ date('Y-m-d') }}" required
                               class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Category *</label>
                        <template x-if="type === 'income'">
                            <select name="category" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800">
                                @foreach($incomeCategories as $c)
                                    <option value="{{ $c }}">{{ ucwords(str_replace('_', ' ', $c)) }}</option>
                                @endforeach
                            </select>
                        </template>
                        <template x-if="type === 'expense'">
                            <select name="category" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800">
                                @foreach($expenseCategories as $c)
                                    <option value="{{ $c }}">{{ ucwords(str_replace('_', ' ', $c)) }}</option>
                                @endforeach
                            </select>
                        </template>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Amount (LKR) *</label>
                        <input type="number" step="0.01" name="amount" required placeholder="0.00"
                               class="w-full px-3 py-2 rounded-lg border border-slate-200 font-mono font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Ledger Account</label>
                        <select name="account_id" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800">
                            <option value="">Select Account...</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->code }} - {{ $acc->name }} ({{ $acc->type }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Payment Method *</label>
                        <select name="payment_method" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800">
                            <option value="bank_transfer">Bank Transfer (SLIPS/CEFT)</option>
                            <option value="cheque">Cheque</option>
                            <option value="cash">Petty Cash</option>
                            <option value="online_gateway">Online Payment Gateway</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Payee / Payer</label>
                        <input type="text" name="payee_payer" placeholder="Client or Vendor name"
                               class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Invoice / Reference #</label>
                        <input type="text" name="reference_number" placeholder="e.g. INV-2026-081"
                               class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800">
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Description / Memo</label>
                    <textarea name="description" rows="2" placeholder="Transaction purpose details..."
                              class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" @click="open = false" class="px-4 py-2 rounded-lg border border-slate-200 font-semibold text-slate-600">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#E4262A] text-white font-bold hover:bg-[#c71d21]">
                        Record Transaction
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

