<x-app-layout>
    <x-slot name="header">Salary Adjustments</x-slot>
    <x-slot name="title">Salary Adjustments</x-slot>

    <div class="space-y-6" x-data="{ addModal: false }">
    <!-- Page Banner -->
    <x-page-banner 
        title="Salary Adjustments" 
        subtitle="Manage one-off performance bonuses, special allowances, travel reimbursements, and manual deductions."
        icon="sliders"
        badge="SUPER ADMIN EXCLUSIVE"
        badgeIcon="shield-check">
        <x-slot:actions>
            <button type="button" @click="addModal = true" data-theme-ignore class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-black bg-white dark:bg-white hover:bg-[#F4F6F8] dark:hover:bg-[#F4F6F8] text-[#C71D21] border border-white/80 transition-all shadow-md shadow-black/10 cursor-pointer">
                <x-icon name="plus-circle" class="w-3.5 h-3.5 text-[#C71D21]" />
                <span>New Adjustment</span>
            </button>
        </x-slot:actions>
    </x-page-banner>

    <!-- Filter Bar -->
    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <form method="GET" action="{{ route('admin.finance.adjustments.index') }}" class="flex flex-wrap items-center gap-2.5">
            <span class="text-xs font-black uppercase text-slate-500 tracking-wider">Payroll Month:</span>
            <input type="month" name="month" value="{{ $selectedMonth }}" class="text-xs font-bold rounded-xl border-slate-200 bg-slate-50 py-1.5 px-3 focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A]">
            <button type="submit" class="px-4 py-1.5 bg-[#E4262A] hover:bg-[#C91F23] text-white text-xs font-bold rounded-xl transition-all shadow-xs cursor-pointer">
                Filter
            </button>
        </form>

        <span class="text-xs font-bold text-slate-500">
            Total Adjustments: <strong class="text-slate-800">{{ $adjustments->total() }}</strong>
        </span>
    </div>

    <!-- Adjustments Table -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden p-5 space-y-3">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50 text-slate-600 text-[11px] font-black uppercase tracking-wider">
                        <th class="py-3 px-4">Employee</th>
                        <th class="py-3 px-4">Month</th>
                        <th class="py-3 px-4">Component</th>
                        <th class="py-3 px-4 text-right">Original ({{ finance_currency_code() }})</th>
                        <th class="py-3 px-4 text-right">Adjusted ({{ finance_currency_code() }})</th>
                        <th class="py-3 px-4 text-right">Difference ({{ finance_currency_code() }})</th>
                        <th class="py-3 px-4">Reason / Authorized By</th>
                        <th class="py-3 px-4 text-center">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($adjustments as $adj)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3 px-4">
                                <div class="font-bold text-slate-900">{{ $adj->employee->full_name }}</div>
                                <div class="text-[10px] text-slate-400 font-bold">{{ $adj->employee->employee_id }}</div>
                            </td>
                            <td class="py-3 px-4 font-bold text-slate-700">{{ $adj->payroll_month->format('M Y') }}</td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase bg-slate-100 text-slate-700">
                                    {{ $adj->component }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-right font-medium text-slate-600">{{ finance_money($adj->original_amount) }}</td>
                            <td class="py-3 px-4 text-right font-black text-slate-900">{{ finance_money($adj->adjusted_amount) }}</td>
                            <td class="py-3 px-4 text-right font-black {{ $adj->difference >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                {{ $adj->difference >= 0 ? '+' : '' }}{{ finance_money($adj->difference) }}
                            </td>
                            <td class="py-3 px-4">
                                <p class="text-slate-800 font-medium">{{ $adj->reason }}</p>
                                <span class="text-[10px] text-slate-400 font-semibold block">By {{ $adj->adjuster?->name ?? 'Super Admin' }} on {{ $adj->created_at->format('M d, Y') }}</span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                @php
                                    $adjEmpName = $adj->employee?->full_name ?? 'this employee';
                                    $deleteAdjConfirm = [
                                        'title' => 'Remove salary adjustment?',
                                        'message' => "Remove salary adjustment for {$adjEmpName}? This difference will no longer be applied to payroll.",
                                        'variant' => 'danger',
                                        'icon' => 'bin',
                                        'confirmText' => 'Remove adjustment',
                                        'submittingText' => 'Removing…',
                                        'item' => [
                                            'name' => $adjEmpName,
                                            'subtitle' => $adj->reason ?: 'Salary Adjustment',
                                            'amount' => ($adj->difference >= 0 ? '+' : '') . money($adj->difference),
                                        ],
                                    ];
                                @endphp
                                <form method="POST" action="{{ route('admin.finance.adjustments.destroy', $adj) }}" data-confirm='@json($deleteAdjConfirm)'>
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
                            <td colspan="8" class="py-6 text-center text-slate-500 font-medium">No salary adjustments recorded yet. Click Add Adjustment above to apply manual corrections before payroll approval.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pt-3">
            {{ $adjustments->links() }}
        </div>
    </div>

    <!-- MODAL: NEW SALARY ADJUSTMENT -->
    <div x-show="addModal" @keydown.escape.window="addModal = false" @pointerdown="if ($event.target === $el) $el.dataset.bd = '1'; else delete $el.dataset.bd;" @click.self="if ($el.dataset.bd === '1') { delete $el.dataset.bd; addModal = false; }" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" x-cloak>
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4">
            <h3 class="text-base font-black text-slate-900">Record Salary Adjustment</h3>
            <form method="POST" action="{{ route('admin.finance.adjustments.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Employee *</label>
                    <select name="employee_id" required class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->full_name }} ({{ $emp->employee_id }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Target Payroll Month *</label>
                    <input type="month" name="payroll_month" value="{{ $selectedMonth }}" required class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Component *</label>
                    <select name="component" required class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                        <option value="bonus">One-off Bonus</option>
                        <option value="allowance">Special Allowance</option>
                        <option value="ot">Overtime Correction</option>
                        <option value="weekend">Weekend Work Correction</option>
                        <option value="wfh">Remote Work Correction</option>
                        <option value="overnight">Night Work Correction</option>
                        <option value="deduction">Advance / Other Deduction</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Original Amount ({{ finance_currency_code() }}) *</label>
                        <input type="number" step="0.01" name="original_amount" value="0.00" required class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Adjusted Amount ({{ finance_currency_code() }}) *</label>
                        <input type="number" step="0.01" name="adjusted_amount" required placeholder="0.00" class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Reason / Memo *</label>
                    <textarea name="reason" rows="2" required placeholder="e.g. Q3 completion bonus approved by MD" class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5"></textarea>
                </div>
                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" @click="addModal = false" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-[#E4262A] text-white hover:bg-[#C91F23]">Save Adjustment</button>
                </div>
            </form>
        </div>
    </div>
    </div>
</x-app-layout>
