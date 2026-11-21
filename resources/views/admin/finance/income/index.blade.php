<x-app-layout>
    <x-slot name="header">Income Management</x-slot>
    <x-slot name="title">Income Management</x-slot>

    <div class="space-y-6" x-data="{ addModal: false }">
    <!-- Page Banner -->
    <x-page-banner 
        title="Income Management" 
        subtitle="Record client web service billings, design project payments, interest earned, and operational revenues."
        icon="plus-circle"
        badge="SUPER ADMIN EXCLUSIVE"
        badgeIcon="shield-check">
        <x-slot:actions>
            <button @click="addModal = true" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-white text-slate-900 hover:bg-slate-50 transition-colors shadow-sm cursor-pointer">
                <x-icon name="plus" class="w-3.5 h-3.5 text-emerald-600" />
                <span>Record New Income</span>
            </button>
        </x-slot:actions>
    </x-page-banner>

    <!-- Filter & Summary Bar -->
    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-sm flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <form method="GET" action="{{ route('admin.finance.income.index') }}" class="flex flex-wrap items-center gap-2.5 flex-1">
            <span class="text-xs font-black uppercase text-slate-500 tracking-wider">Filter:</span>
            <input type="month" name="month" value="{{ $selectedMonth }}" class="text-xs font-bold rounded-xl border-slate-200 bg-slate-50 py-1.5 px-3 focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A]">
            <select name="category_id" class="text-xs font-bold rounded-xl border-slate-200 bg-slate-50 py-1.5 px-3 focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A]">
                <option value="">All Categories</option>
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
            <span class="text-lg font-black text-emerald-700">Rs. {{ number_format($totalIncome, 2) }}</span>
        </div>
    </div>

    <!-- Income Transactions Table -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden p-5 space-y-3">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50 text-slate-600 text-[11px] font-black uppercase tracking-wider">
                        <th class="py-3 px-4">Date</th>
                        <th class="py-3 px-4">Category</th>
                        <th class="py-3 px-4">Description</th>
                        <th class="py-3 px-4">Reference #</th>
                        <th class="py-3 px-4 text-right">Amount (LKR)</th>
                        <th class="py-3 px-4">Recorded By</th>
                        <th class="py-3 px-4 text-center">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($transactions as $tx)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3 px-4 font-bold text-slate-800">{{ $tx->transaction_date->format('M d, Y') }}</td>
                            <td class="py-3 px-4 font-black text-slate-900">{{ $tx->category->name }}</td>
                            <td class="py-3 px-4 text-slate-700 font-medium">
                                {{ $tx->description }}
                                @if($tx->notes)
                                    <span class="block text-[10px] text-slate-400 font-normal">{{ $tx->notes }}</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 font-mono font-bold text-slate-600">{{ $tx->reference_number ?: '-' }}</td>
                            <td class="py-3 px-4 text-right font-black text-emerald-700">
                                Rs. {{ number_format((float) $tx->amount, 2) }}
                            </td>
                            <td class="py-3 px-4 text-slate-500">{{ $tx->creator?->name ?? 'Super Admin' }}</td>
                            <td class="py-3 px-4 text-center">
                                <form method="POST" action="{{ route('admin.finance.income.destroy', $tx) }}" onsubmit="return confirm('Delete income record for &quot;{{ addslashes($tx->category->name) }}&quot; (LKR {{ number_format((float) $tx->amount, 2) }})? This will update monthly revenue totals.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1 rounded hover:bg-red-50 text-red-500 hover:text-red-700 cursor-pointer" title="Delete">
                                        <x-icon name="trash" class="w-3.5 h-3.5" />
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-6 text-center text-slate-500 font-medium">No income records found yet. Click Record Income above to log customer payments and receipts.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pt-3">
            {{ $transactions->links() }}
        </div>
    </div>

    <!-- MODAL: RECORD NEW INCOME -->
    <div x-show="addModal" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" x-cloak>
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4" @click.away="addModal = false">
            <h3 class="text-base font-black text-slate-900">Record Income Transaction</h3>
            <form method="POST" action="{{ route('admin.finance.income.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Category *</label>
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
                    <label class="block text-xs font-bold text-slate-700 mb-1">Amount (LKR) *</label>
                    <input type="number" step="0.01" name="amount" required placeholder="0.00" class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Description / Client *</label>
                    <input type="text" name="description" required placeholder="e.g. Website development milestone 2 - Client Apex" class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Invoice / Reference #</label>
                    <input type="text" name="reference_number" placeholder="e.g. INV-2026-0042" class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Notes</label>
                    <textarea name="notes" rows="2" class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5" placeholder="Optional notes or remittance memo"></textarea>
                </div>
                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" @click="addModal = false" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-emerald-600 text-white hover:bg-emerald-700">Save Income</button>
                </div>
            </form>
        </div>
    </div>
    </div>
</x-app-layout>
