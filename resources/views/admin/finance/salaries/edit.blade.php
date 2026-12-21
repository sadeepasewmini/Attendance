<x-app-layout>
    <x-slot name="header">Edit Salary Profile &bull; {{ $employee->full_name }}</x-slot>
    <x-slot name="title">Edit Salary Profile - {{ $employee->full_name }}</x-slot>

    <div class="space-y-6 max-w-4xl mx-auto">
    <!-- Page Banner -->
    <x-page-banner 
        :title="'Salary Profile: ' . $employee->full_name" 
        subtitle="Configure compensation structure, allowances, and bank remittance instructions. Changes to basic salary require a revision reason."
        icon="user-check"
        badge="SUPER ADMIN EXCLUSIVE"
        badgeIcon="shield-check">
        <x-slot:actions>
            <a href="{{ route('admin.finance.salaries.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all">
                <span>&larr; Back to Profiles</span>
            </a>
        </x-slot:actions>
    </x-page-banner>

    <form method="POST" action="{{ route('admin.finance.salaries.update', $employee) }}" class="space-y-6">
        @csrf
        @method('PUT')

        <!-- SECTION 1: BASIC SALARY & REVISION REASON -->
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-6 space-y-4">
            <h3 class="text-sm font-black text-slate-900 uppercase tracking-tight flex items-center gap-2">
                <x-icon name="dollar-sign" class="w-4 h-4 text-[#E4262A]" />
                <span>Basic Salary (Protected Fixed Component)</span>
            </h3>
            <p class="text-xs text-slate-500">
                The basic salary is fixed and cannot be touched or reduced by attendance deductions, overtime penalties, or EPF calculations.
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Monthly Basic Salary ({{ finance_currency_code() }}) *</label>
                    <input type="number" step="0.01" name="basic_salary" value="{{ old('basic_salary', $salary->basic_salary) }}" required class="w-full text-sm font-black rounded-xl border border-slate-300 bg-slate-50 p-2.5 focus:outline-hidden focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A]">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Effective Date of Revision</label>
                    <input type="date" name="effective_date" value="{{ old('effective_date', date('Y-m-d')) }}" class="w-full text-xs font-semibold rounded-xl border border-slate-300 bg-slate-50 p-2.5 focus:outline-hidden focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A]">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Revision Reason / Authority</label>
                    <input type="text" name="revision_reason" value="{{ old('revision_reason') }}" placeholder="e.g. Annual performance increment or probation confirmation" class="w-full text-xs font-semibold rounded-xl border border-slate-300 bg-slate-50 p-2.5 focus:outline-hidden focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A]">
                </div>
            </div>
        </div>

        <!-- SECTION 2: ADDITIONAL RATES & ALLOWANCES -->
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-6 space-y-4">
            <h3 class="text-sm font-black text-slate-900 uppercase tracking-tight flex items-center gap-2">
                <x-icon name="clock" class="w-4 h-4 text-blue-600" />
                <span>Overtime, Weekend & Remote Work Rates</span>
            </h3>
            <p class="text-xs text-slate-500">
                Subject to the {{ (float) finance_setting('office_reduction_penalty_percent', 50) }}% office shortfall reduction rule: if required office hours are not met, {{ (float) finance_setting('office_reduction_penalty_percent', 50) }}% is deducted from earnings derived from these rates.
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Overtime Hourly Rate ({{ finance_currency_code() }})</label>
                    <input type="number" step="0.01" name="ot_hourly_rate" value="{{ old('ot_hourly_rate', $salary->ot_hourly_rate ?? $defaultOtRate) }}" class="w-full text-xs font-semibold rounded-xl border border-slate-300 bg-slate-50 p-2.5 focus:outline-hidden focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A]" placeholder="Default: {{ finance_money($defaultOtRate, showSymbol: false) }}">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Weekend Work Daily Rate ({{ finance_currency_code() }})</label>
                    <input type="number" step="0.01" name="weekend_daily_rate" value="{{ old('weekend_daily_rate', $salary->weekend_daily_rate ?? $defaultWeekendRate) }}" class="w-full text-xs font-semibold rounded-xl border border-slate-300 bg-slate-50 p-2.5 focus:outline-hidden focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A]" placeholder="Default: {{ finance_money($defaultWeekendRate, showSymbol: false) }}">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Work From Home (WFH) Daily Allowance ({{ finance_currency_code() }})</label>
                    <input type="number" step="0.01" name="wfh_daily_allowance" value="{{ old('wfh_daily_allowance', $salary->wfh_daily_allowance ?? $defaultWfhRate) }}" class="w-full text-xs font-semibold rounded-xl border border-slate-300 bg-slate-50 p-2.5 focus:outline-hidden focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A]" placeholder="Default: {{ finance_money($defaultWfhRate, showSymbol: false) }}">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Night Work Daily Rate ({{ finance_currency_code() }})</label>
                    <input type="number" step="0.01" name="overnight_hourly_rate" value="{{ old('overnight_hourly_rate', $salary->overnight_hourly_rate ?? $defaultNightRate) }}" class="w-full text-xs font-semibold rounded-xl border border-slate-300 bg-slate-50 p-2.5 focus:outline-hidden focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A]" placeholder="Default: {{ finance_money($defaultNightRate, showSymbol: false) }}">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Holiday Work Daily Rate ({{ finance_currency_code() }})</label>
                    <input type="number" step="0.01" name="holiday_daily_rate" value="{{ old('holiday_daily_rate', $holidayRateOverride ?? ($defaultHolidayRate ?? 5000)) }}" class="w-full text-xs font-semibold rounded-xl border border-slate-300 bg-slate-50 p-2.5 focus:outline-hidden focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A]" placeholder="Default: {{ finance_money($defaultHolidayRate ?? 5000, showSymbol: false) }}">
                </div>
            </div>
        </div>

        <!-- SECTION 3: BANKING DETAILS & PAYMENT METHOD -->
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-6 space-y-4">
            <h3 class="text-sm font-black text-slate-900 uppercase tracking-tight flex items-center gap-2">
                <x-icon name="credit-card" class="w-4 h-4 text-emerald-600" />
                <span>Bank Details & Payment Method</span>
            </h3>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Payment Method *</label>
                    <select name="payment_method" required class="w-full text-xs font-semibold rounded-xl border border-slate-300 bg-slate-50 p-2.5 focus:outline-hidden focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A]">
                        <option value="bank_transfer" {{ old('payment_method', $salary->payment_method) === 'bank_transfer' ? 'selected' : '' }}>Bank Transfer (EFT)</option>
                        <option value="cheque" {{ old('payment_method', $salary->payment_method) === 'cheque' ? 'selected' : '' }}>Cheque</option>
                        <option value="cash" {{ old('payment_method', $salary->payment_method) === 'cash' ? 'selected' : '' }}>Cash</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Bank Name</label>
                    <input type="text" name="bank_name" value="{{ old('bank_name', $salary->bank_name ?? 'Commercial Bank') }}" class="w-full text-xs font-semibold rounded-xl border border-slate-300 bg-slate-50 p-2.5 focus:outline-hidden focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A]">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Branch Name</label>
                    <input type="text" name="branch_name" value="{{ old('branch_name', $salary->branch_name ?? 'Kandy Branch') }}" class="w-full text-xs font-semibold rounded-xl border border-slate-300 bg-slate-50 p-2.5 focus:outline-hidden focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A]">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Bank Account Number</label>
                    <input type="text" name="account_number" value="{{ old('account_number', $salary->account_number) }}" class="w-full text-xs font-semibold rounded-xl border border-slate-300 bg-slate-50 p-2.5 font-mono focus:outline-hidden focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A]">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Account Holder Name</label>
                    <input type="text" name="account_name" value="{{ old('account_name', $salary->account_name ?? $employee->full_name) }}" class="w-full text-xs font-semibold rounded-xl border border-slate-300 bg-slate-50 p-2.5 focus:outline-hidden focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A]">
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('admin.finance.salaries.index') }}" class="px-5 py-2.5 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 transition-colors">
                Cancel
            </a>
            <button type="submit" class="px-6 py-2.5 rounded-xl text-xs font-bold bg-[#E4262A] text-white hover:bg-[#C91F23] transition-all shadow-md cursor-pointer">
                Save Salary Profile
            </button>
        </div>
    </form>

    <!-- Salary Revision Audit History -->
    @if($revisions->count() > 0)
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-6 space-y-4">
            <h4 class="text-sm font-black text-slate-900 uppercase tracking-tight">Salary Revision Audit Trail</h4>
            <div class="divide-y divide-slate-100">
                @foreach($revisions as $rev)
                    <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                        <div>
                            <span class="font-bold text-slate-800">Revised to {{ finance_money($rev->revised_basic_salary) }}</span>
                            <span class="text-slate-400 font-medium"> (Previous: {{ finance_money($rev->previous_basic_salary) }})</span>
                            <p class="text-[11px] text-slate-500 mt-0.5">{{ $rev->reason }}</p>
                        </div>
                        <div class="text-right text-[11px] text-slate-400 font-semibold">
                            <span>Effective: {{ $rev->effective_date->format('M d, Y') }}</span>
                            <span class="block">By: {{ $rev->approver?->name ?? 'Super Admin' }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
    </div>
</x-app-layout>
