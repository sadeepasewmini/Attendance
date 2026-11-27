<x-app-layout>
    <x-slot name="header">Expense Management</x-slot>
    <x-slot name="title">Expense Management</x-slot>

    <div class="space-y-6" x-data="{ addModal: false, editModal: false, currentTx: {} }">
    <!-- Page Banner -->
    <x-page-banner 
        title="Expense Management" 
        subtitle="Track rent, utilities, software subscriptions, staff welfare, equipment, and operating expenditures across 16 standard categories."
        icon="minus-circle"
        badge="SUPER ADMIN EXCLUSIVE"
        badgeIcon="shield-check">
        <x-slot:actions>
            @if($isSelectedPeriodLocked ?? false)
                <a href="{{ route('admin.finance.pnl.index', ['year' => \Carbon\Carbon::parse($selectedMonth.'-01')->year, 'month' => \Carbon\Carbon::parse($selectedMonth.'-01')->month]) }}" data-theme-ignore class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-amber-400/25 text-amber-100 border border-amber-200/40 hover:bg-amber-400/35 backdrop-blur-md transition-colors shadow-sm">
                    <x-icon name="lock" class="w-3.5 h-3.5 text-amber-100" />
                    <span>Period Locked (Manage in P&amp;L)</span>
                </a>
            @else
                <button type="button" @click="addModal = true" data-theme-ignore class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-black bg-white dark:bg-white hover:bg-[#F4F6F8] dark:hover:bg-[#F4F6F8] text-[#C71D21] border border-white/80 transition-all shadow-md shadow-black/10 cursor-pointer">
                    <x-icon name="plus" class="w-3.5 h-3.5 text-[#C71D21]" />
                    <span>Record New Expense</span>
                </button>
            @endif
        </x-slot:actions>
    </x-page-banner>

    <!-- Filter & Summary Bar -->
    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-sm flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <form method="GET" action="{{ route('admin.finance.expenses.index') }}" class="flex flex-wrap items-center gap-2.5 flex-1">
            <span class="text-xs font-black uppercase text-slate-500 tracking-wider">Filter:</span>
            <input type="month" name="month" value="{{ $selectedMonth }}" class="text-xs font-bold rounded-xl border-slate-200 bg-slate-50 py-1.5 px-3 focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A]">
            <select name="category_id" class="text-xs font-bold rounded-xl border-slate-200 bg-slate-50 py-1.5 px-3 focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A]">
                <option value="">All 16 Standard Categories</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-4 py-1.5 bg-[#E4262A] hover:bg-[#C91F23] text-white text-xs font-bold rounded-xl transition-all shadow-xs cursor-pointer">
                Apply
            </button>
        </form>

        <div class="text-right">
            <span class="text-xs font-bold text-slate-500 block">Period Total:</span>
            <span class="text-lg font-black text-rose-700">{{ finance_money($totalExpenses) }}</span>
        </div>
    </div>

    <!-- Expense Transactions Table -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden p-5 space-y-3">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50 text-slate-600 text-[11px] font-black uppercase tracking-wider">
                        <th class="py-3 px-4">Date</th>
                        <th class="py-3 px-4">Category</th>
                        <th class="py-3 px-4">Description / Payee</th>
                        <th class="py-3 px-4">Bill / Ref #</th>
                        <th class="py-3 px-4 text-right">Amount ({{ finance_currency_code() }})</th>
                        <th class="py-3 px-4">Recorded By</th>
                        <th class="py-3 px-4 text-center">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($transactions as $tx)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3 px-4 font-bold text-slate-800 whitespace-nowrap">{{ $tx->transaction_date->format('M d, Y') }}</td>
                            <td class="py-3 px-4 font-black text-slate-900">
                                <span>{{ $tx->category->name }}</span>
                                @if($tx->source && $tx->source !== 'manual')
                                    <span class="ml-1.5 inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-black uppercase bg-indigo-500/20 text-indigo-300 border border-indigo-400/30">
                                        {{ $tx->source === 'pnl_reversal' ? 'P&L Reversal' : 'P&L Sync' }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-slate-700 font-medium">
                                {{ $tx->description }}
                                @if($tx->notes)
                                    <span class="block text-[10px] text-slate-400 font-normal">{{ $tx->notes }}</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 font-mono font-bold text-slate-600">{{ $tx->reference_number ?: '-' }}</td>
                            <td class="py-3 px-4 text-right font-black text-rose-700 whitespace-nowrap">
                                {{ finance_money($tx->amount) }}
                            </td>
                            <td class="py-3 px-4 text-slate-500">{{ $tx->creator?->name ?? 'Super Admin' }}</td>
                            <td class="py-3 px-4 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <button type="button"
                                            @click="currentTx = {{ json_encode([
                                                'id' => $tx->id,
                                                'category_id' => $tx->category_id,
                                                'transaction_date' => $tx->transaction_date->format('Y-m-d'),
                                                'amount' => (string) $tx->amount,
                                                'description' => $tx->description,
                                                'reference_number' => $tx->reference_number ?? '',
                                                'notes' => $tx->notes ?? '',
                                            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}; editModal = true"
                                            class="p-2 min-h-[34px] min-w-[34px] inline-flex items-center justify-center rounded-lg hover:bg-slate-100 text-slate-500 hover:text-slate-900 cursor-pointer"
                                            title="Edit">
                                        <x-icon name="edit" class="w-3.5 h-3.5" />
                                    </button>
                                    @php
                                        $deleteExpenseConfirm = [
                                            'title' => 'Delete expense record?',
                                            'message' => "Delete expense record for \"{$tx->category->name}\"? This will update monthly expense totals.",
                                            'variant' => 'danger',
                                            'icon' => 'bin',
                                            'confirmText' => 'Delete expense',
                                            'submittingText' => 'Deleting…',
                                            'item' => [
                                                'name' => $tx->description ?: $tx->category->name,
                                                'subtitle' => $tx->category->name . ($tx->transaction_date ? ' · ' . $tx->transaction_date->format('M d, Y') : ''),
                                                'amount' => money($tx->amount),
                                            ],
                                        ];
                                    @endphp
                                    <form method="POST" action="{{ route('admin.finance.expenses.destroy', $tx) }}" data-confirm='@json($deleteExpenseConfirm)'>
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-2 min-h-[34px] min-w-[34px] inline-flex items-center justify-center rounded-lg hover:bg-red-50 text-red-500 hover:text-red-700 cursor-pointer" title="Delete">
                                            <x-icon name="trash" class="w-3.5 h-3.5" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-6 text-center text-slate-500 font-medium">No expense records found yet. Click Record Expense above to track operational expenditures.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pt-3">
            {{ $transactions->links() }}
        </div>
    </div>

    <!-- MODAL: RECORD NEW EXPENSE -->
    <div x-show="addModal" @keydown.escape.window="addModal = false" @pointerdown="if ($event.target === $el) $el.dataset.bd = '1'; else delete $el.dataset.bd;" @click.self="if ($el.dataset.bd === '1') { delete $el.dataset.bd; addModal = false; }" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" x-cloak>
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4">
            <h3 class="text-base font-black text-slate-900">Record Operating Expense</h3>
            <form method="POST" action="{{ route('admin.finance.expenses.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Standard Expense Category *</label>
                    <select name="category_id" required class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Transaction Date *</label>
                    <input type="date" name="transaction_date" value="{{ date('Y-m-d') }}" required class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Amount ({{ finance_currency_code() }}) *</label>
                    <input type="number" step="0.01" name="amount" required placeholder="0.00" class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Description / Payee *</label>
                    <input type="text" name="description" required placeholder="e.g. SLT Fiber monthly internet bill" class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Bill / Invoice Reference #</label>
                    <input type="text" name="reference_number" placeholder="e.g. BILL-9021-OCT" class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Notes</label>
                    <textarea name="notes" rows="2" class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5" placeholder="Optional notes"></textarea>
                </div>
                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" @click="addModal = false" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 cursor-pointer">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-[#E4262A] text-white hover:bg-[#C91F23] cursor-pointer">Save Expense</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: EDIT EXPENSE -->
    <div x-show="editModal" @keydown.escape.window="editModal = false" @pointerdown="if ($event.target === $el) $el.dataset.bd = '1'; else delete $el.dataset.bd;" @click.self="if ($el.dataset.bd === '1') { delete $el.dataset.bd; editModal = false; }" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" x-cloak>
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4">
            <h3 class="text-base font-black text-slate-900">Edit Expense Transaction</h3>
            <form :action="'{{ url('admin/finance/expenses') }}/' + currentTx.id" method="POST" class="space-y-3">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Standard Expense Category *</label>
                    <select name="category_id" x-model="currentTx.category_id" required class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Transaction Date *</label>
                    <input type="date" name="transaction_date" x-model="currentTx.transaction_date" required class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Amount ({{ finance_currency_code() }}) *</label>
                    <input type="number" step="0.01" name="amount" x-model="currentTx.amount" required class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Description / Payee *</label>
                    <input type="text" name="description" x-model="currentTx.description" required class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Bill / Invoice Reference #</label>
                    <input type="text" name="reference_number" x-model="currentTx.reference_number" class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Notes</label>
                    <textarea name="notes" rows="2" x-model="currentTx.notes" class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5"></textarea>
                </div>
                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" @click="editModal = false" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 cursor-pointer">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-[#E4262A] text-white hover:bg-[#C91F23] cursor-pointer">Update Expense</button>
                </div>
            </form>
        </div>
    </div>
    </div>
</x-app-layout>
