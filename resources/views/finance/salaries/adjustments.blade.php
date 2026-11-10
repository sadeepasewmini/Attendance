@extends('finance.layouts.app', ['title' => 'Monthly Salary Adjustments', 'headerTitle' => 'Salary Adjustments & Allowances'])

@section('content')
<div class="space-y-6">

    <!-- TOP BAR -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-base font-extrabold text-slate-900 tracking-tight">Authorized Monthly Adjustments</h2>
            <p class="text-xs text-slate-500 mt-0.5">
                Month: <span class="font-bold text-slate-800">{{ \Carbon\Carbon::createFromFormat('Y-m', $selectedMonth)->format('F Y') }}</span>
                &bull; Allowances, Bonuses, Commissions, Advance Recoveries & Tax Deductions
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form method="GET" action="{{ route('finance.adjustments.index') }}" class="flex items-center gap-2">
                <input type="month" name="month" value="{{ $selectedMonth }}"
                       class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">

                <select name="employee_id" class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 max-w-[200px]">
                    <option value="">All Employees</option>
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}" {{ $selectedEmployeeId == $emp->id ? 'selected' : '' }}>
                            {{ $emp->full_name }} ({{ $emp->employee_id }})
                        </option>
                    @endforeach
                </select>

                <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800 transition">
                    Filter
                </button>
            </form>

            <button @click="$dispatch('open-adjustment-modal')"
                    class="px-3.5 py-1.5 rounded-lg bg-[#E4262A] text-white text-xs font-bold hover:bg-[#c71d21] transition shadow-xs flex items-center gap-1.5">
                <i data-lucide="plus" class="w-3.5 h-3.5"></i> Add Adjustment
            </button>
        </div>
    </div>

    <!-- SECURITY POLICY ALERT -->
    <div class="bg-amber-50/80 border border-amber-200 p-3.5 rounded-xl flex items-center gap-2.5 text-xs text-amber-900">
        <i data-lucide="shield-alert" class="w-4 h-4 text-amber-600 shrink-0"></i>
        <span>
            <strong>Basic Salary Protection:</strong> Basic salary is strictly excluded from monthly adjustments. Only authorized variable allowances (transport, meal, commission, bonuses) and authorized deductions (advances, loans, tax) are managed here.
        </span>
    </div>

    <!-- ADJUSTMENTS TABLE -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase tracking-wider">
                        <th class="py-3 px-3">Date</th>
                        <th class="py-3 px-3">Employee</th>
                        <th class="py-3 px-3">Type</th>
                        <th class="py-3 px-3">Category</th>
                        <th class="py-3 px-3">Title / Description</th>
                        <th class="py-3 px-3 text-right">Amount (LKR)</th>
                        <th class="py-3 px-3">Created By</th>
                        <th class="py-3 px-2 text-center">Status</th>
                        <th class="py-3 px-3 text-center">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @forelse($adjustments as $adj)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3 px-3 text-slate-500 font-mono">{{ $adj->created_at->format('d M Y') }}</td>
                            <td class="py-3 px-3">
                                <div class="font-bold text-slate-900">{{ $adj->employee?->full_name }}</div>
                                <div class="text-[10px] text-slate-500 font-mono">{{ $adj->employee?->employee_id }}</div>
                            </td>
                            <td class="py-3 px-3">
                                @if($adj->type === 'earning')
                                    <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                        + Earning
                                    </span>
                                @else
                                    <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-800">
                                        - Deduction
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-slate-800 font-semibold">
                                {{ ucwords(str_replace('_', ' ', $adj->category)) }}
                            </td>
                            <td class="py-3 px-3">
                                <div class="font-bold text-slate-900">{{ $adj->title }}</div>
                                @if($adj->description)
                                    <div class="text-[10px] text-slate-500 truncate max-w-xs">{{ $adj->description }}</div>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-right font-mono font-bold {{ $adj->type === 'earning' ? 'text-emerald-700' : 'text-rose-600' }}">
                                {{ $adj->type === 'earning' ? '+' : '-' }} {{ number_format($adj->amount, 2) }}
                            </td>
                            <td class="py-3 px-3 text-slate-600">{{ $adj->creator?->name ?? 'System' }}</td>
                            <td class="py-3 px-2 text-center">
                                <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700">
                                    {{ ucfirst($adj->status) }}
                                </span>
                            </td>
                            <td class="py-3 px-3 text-center">
                                <form method="POST" action="{{ route('finance.adjustments.destroy', $adj->id) }}" onsubmit="return confirm('Remove this adjustment item?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1 rounded text-slate-400 hover:text-rose-600 transition" title="Delete Adjustment">
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-8 text-center text-slate-400">
                                No salary adjustments recorded for {{ $selectedMonth }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-slate-200 bg-slate-50/50">
            {{ $adjustments->links() }}
        </div>
    </div>

    <!-- CREATE ADJUSTMENT MODAL -->
    <div x-data="{ open: false, type: 'earning' }"
         @open-adjustment-modal.window="open = true"
         x-show="open"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.away="open = false" class="bg-white rounded-2xl border border-slate-200 max-w-lg w-full p-6 shadow-2xl space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <i data-lucide="sliders-horizontal" class="w-5 h-5 text-[#E4262A]"></i>
                    <h3 class="text-base font-extrabold text-slate-900 tracking-tight">Record Salary Adjustment</h3>
                </div>
                <button @click="open = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('finance.adjustments.store') }}" class="space-y-4 text-xs">
                @csrf

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Target Employee *</label>
                    <select name="employee_id" required class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                        <option value="">Select Employee...</option>
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}" {{ $selectedEmployeeId == $emp->id ? 'selected' : '' }}>
                                {{ $emp->full_name }} ({{ $emp->employee_id }} - {{ $emp->job_position }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Payroll Month *</label>
                        <input type="month" name="year_month" value="{{ $selectedMonth }}" required
                               class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Adjustment Type *</label>
                        <select name="type" x-model="type" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                            <option value="earning">Additional Earning (+)</option>
                            <option value="deduction">Deduction (-)</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Category *</label>
                    <template x-if="type === 'earning'">
                        <select name="category" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                            @foreach($earningCategories as $cat)
                                <option value="{{ $cat }}">{{ ucwords(str_replace('_', ' ', $cat)) }}</option>
                            @endforeach
                        </select>
                    </template>
                    <template x-if="type === 'deduction'">
                        <select name="category" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                            @foreach($deductionCategories as $cat)
                                <option value="{{ $cat }}">{{ ucwords(str_replace('_', ' ', $cat)) }}</option>
                            @endforeach
                        </select>
                    </template>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Title / Label *</label>
                        <input type="text" name="title" required placeholder="e.g. Project Delivery Bonus"
                               class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Amount (LKR) *</label>
                        <input type="number" step="0.01" name="amount" required placeholder="0.00"
                               class="w-full px-3 py-2 rounded-lg border border-slate-200 font-mono font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Description / Internal Justification</label>
                    <textarea name="description" rows="2" placeholder="Optional notes for payroll review..."
                              class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#E4262A]"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" @click="open = false" class="px-4 py-2 rounded-lg border border-slate-200 font-semibold text-slate-600 hover:bg-slate-50">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#E4262A] text-white font-bold hover:bg-[#c71d21] shadow-xs">
                        Save Adjustment
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

