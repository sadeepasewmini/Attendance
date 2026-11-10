@extends('finance.layouts.app', ['title' => 'Chart of Accounts', 'headerTitle' => 'General Ledger Chart of Accounts'])

@section('content')
<div class="space-y-6">

    <!-- HEADER & ACTION -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-base font-extrabold text-slate-900 tracking-tight">Standard Chart of Accounts (COA)</h2>
            <p class="text-xs text-slate-500 mt-0.5">
                Structured numbering system for assets, liabilities, equity, revenues, cost of sales, and operating expenses.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <form method="GET" action="{{ route('finance.accounting.accounts') }}" class="flex items-center gap-2">
                <select name="type" onchange="this.form.submit()" class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700">
                    <option value="">All Account Types</option>
                    <option value="asset" {{ $selectedType === 'asset' ? 'selected' : '' }}>Assets (1xxx)</option>
                    <option value="liability" {{ $selectedType === 'liability' ? 'selected' : '' }}>Liabilities (2xxx)</option>
                    <option value="equity" {{ $selectedType === 'equity' ? 'selected' : '' }}>Equity (3xxx)</option>
                    <option value="revenue" {{ $selectedType === 'revenue' ? 'selected' : '' }}>Revenue (4xxx)</option>
                    <option value="cost_of_sales" {{ $selectedType === 'cost_of_sales' ? 'selected' : '' }}>Cost of Sales (5xxx)</option>
                    <option value="expense" {{ $selectedType === 'expense' ? 'selected' : '' }}>Expenses (6xxx)</option>
                </select>
            </form>

            <button @click="$dispatch('open-account-modal')"
                    class="px-3.5 py-1.5 rounded-lg bg-[#E4262A] text-white text-xs font-bold hover:bg-[#c71d21] transition shadow-xs flex items-center gap-1.5">
                <i data-lucide="plus" class="w-3.5 h-3.5"></i> Add Account
            </button>
        </div>
    </div>

    <!-- ACCOUNTS TABLE -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase tracking-wider text-[11px]">
                        <th class="py-3 px-4">Account Code</th>
                        <th class="py-3 px-4">Account Name</th>
                        <th class="py-3 px-3">Classification</th>
                        <th class="py-3 px-4">Description</th>
                        <th class="py-3 px-2 text-center">Status</th>
                        <th class="py-3 px-3 text-center">Ledger</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @forelse($accounts as $acc)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3 px-4 font-mono font-extrabold text-slate-900">
                                {{ $acc->code }}
                            </td>
                            <td class="py-3 px-4 font-bold text-slate-900">
                                {{ $acc->name }}
                            </td>
                            <td class="py-3 px-3">
                                <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold
                                    @if($acc->type === 'asset') bg-blue-100 text-blue-800
                                    @elseif($acc->type === 'liability') bg-rose-100 text-rose-800
                                    @elseif($acc->type === 'equity') bg-purple-100 text-purple-800
                                    @elseif($acc->type === 'revenue') bg-emerald-100 text-emerald-800
                                    @elseif($acc->type === 'cost_of_sales') bg-cyan-100 text-cyan-800
                                    @else bg-amber-100 text-amber-800 @endif">
                                    {{ strtoupper(str_replace('_', ' ', $acc->type)) }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-slate-600 max-w-xs truncate" title="{{ $acc->description }}">
                                {{ $acc->description ?? '-' }}
                            </td>
                            <td class="py-3 px-2 text-center">
                                @if($acc->is_active)
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700">Active</span>
                                @else
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500">Disabled</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-center">
                                <a href="{{ route('finance.accounting.ledger', ['account_id' => $acc->id]) }}"
                                   class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-[11px] transition">
                                    View Ledger
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400">
                                No accounts found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- ADD ACCOUNT MODAL -->
    <div x-data="{ open: false }"
         @open-account-modal.window="open = true"
         x-show="open"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.away="open = false" class="bg-white rounded-2xl border border-slate-200 max-w-md w-full p-6 shadow-2xl space-y-4 text-xs">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="text-base font-extrabold text-slate-900 tracking-tight">Create Chart of Account</h3>
                <button @click="open = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('finance.accounting.accounts.store') }}" class="space-y-4">
                @csrf

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Account Code *</label>
                        <input type="text" name="code" required placeholder="e.g. 1010"
                               class="w-full px-3 py-2 rounded-lg border border-slate-200 font-mono font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Account Type *</label>
                        <select name="type" required class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                            <option value="asset">Asset (1xxx)</option>
                            <option value="liability">Liability (2xxx)</option>
                            <option value="equity">Equity (3xxx)</option>
                            <option value="revenue">Revenue (4xxx)</option>
                            <option value="cost_of_sales">Cost of Sales (5xxx)</option>
                            <option value="expense">Operating Expense (6xxx)</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Account Name *</label>
                    <input type="text" name="name" required placeholder="e.g. Seylan Bank Operational Account"
                           class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800 font-bold focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Description / Notes</label>
                    <textarea name="description" rows="2" placeholder="Account purpose..."
                              class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" @click="open = false" class="px-4 py-2 rounded-lg border border-slate-200 font-semibold text-slate-600">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#E4262A] text-white font-bold hover:bg-[#c71d21]">
                        Create Account
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

