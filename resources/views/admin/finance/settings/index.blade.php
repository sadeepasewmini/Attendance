<x-app-layout>
    <x-slot name="header">Finance Settings</x-slot>
    <x-slot name="title">Finance & Accounting Settings</x-slot>

    <div class="space-y-6 max-w-4xl mx-auto">
    <!-- Page Banner -->
    <x-page-banner 
        title="Finance & Accounting Settings" 
        subtitle="Manage global financial parameters, standard payroll rates, 50% office shortfall reduction rule, and statutory 8% Employee EPF."
        icon="settings"
        badge="SUPER ADMIN EXCLUSIVE"
        badgeIcon="shield-check" />

    <form method="POST" action="{{ route('admin.finance.settings.update') }}" class="space-y-6">
        @csrf

        <!-- SECTION 1: GENERAL & FINANCIAL YEAR -->
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-6 space-y-4">
            <h3 class="text-sm font-black text-slate-900 uppercase tracking-tight flex items-center gap-2">
                <x-icon name="globe" class="w-4 h-4 text-slate-700" />
                <span>General Accounting & Currency</span>
            </h3>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Currency Code *</label>
                    <input type="text" name="currency" value="{{ old('currency', $settings['currency'] ?? 'LKR') }}" required class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5 font-mono">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Currency Symbol *</label>
                    <input type="text" name="currency_symbol" value="{{ old('currency_symbol', $settings['currency_symbol'] ?? 'Rs.') }}" required class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Financial Year Start Month *</label>
                    <select name="fy_start_month" required class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                        <option value="4" {{ ($settings['fy_start_month'] ?? 4) == 4 ? 'selected' : '' }}>April (Sri Lankan Financial Year)</option>
                        <option value="1" {{ ($settings['fy_start_month'] ?? 4) == 1 ? 'selected' : '' }}>January (Calendar Year)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Auto-Lock Period Window (Days after month-end) *</label>
                    <input type="number" name="auto_lock_days" value="{{ old('auto_lock_days', $settings['auto_lock_days'] ?? 10) }}" required min="1" max="90" class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>
            </div>
        </div>

        <!-- SECTION 2: PAYROLL & 50% OFFICE REDUCTION RULE -->
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-6 space-y-4">
            <h3 class="text-sm font-black text-slate-900 uppercase tracking-tight flex items-center gap-2">
                <x-icon name="dollar-sign" class="w-4 h-4 text-[#E4262A]" />
                <span>Payroll & Office Shortfall Reduction Rule</span>
            </h3>
            <p class="text-xs text-slate-500">
                When actual office attendance hours are less than required office hours for the month, the specified penalty percentage is deducted from additional earnings (OT + Weekend + Remote + Night). Basic salary is never affected.
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Office Shortfall Penalty (%) *</label>
                    <div class="relative">
                        <input type="number" step="0.01" name="office_reduction_penalty_percent" value="{{ old('office_reduction_penalty_percent', $settings['office_reduction_penalty_percent'] ?? 50.00) }}" required class="w-full text-xs font-black rounded-xl border-slate-200 bg-slate-50 p-2.5 pr-8">
                        <span class="absolute right-3 top-2.5 text-xs font-bold text-slate-400">%</span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Default Overtime Hourly Rate (LKR) *</label>
                    <input type="number" step="0.01" name="default_ot_hourly_rate" value="{{ old('default_ot_hourly_rate', $settings['default_ot_hourly_rate'] ?? 650.00) }}" required class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Default Weekend Daily Rate (LKR) *</label>
                    <input type="number" step="0.01" name="default_weekend_daily_rate" value="{{ old('default_weekend_daily_rate', $settings['default_weekend_daily_rate'] ?? 5000.00) }}" required class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Default Remote Work Daily Allowance (LKR) *</label>
                    <input type="number" step="0.01" name="default_wfh_daily_allowance" value="{{ old('default_wfh_daily_allowance', $settings['default_wfh_daily_allowance'] ?? 2000.00) }}" required class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Default Night Work Daily Rate (LKR) *</label>
                    <input type="number" step="0.01" name="default_overnight_hourly_rate" value="{{ old('default_overnight_hourly_rate', $settings['default_overnight_hourly_rate'] ?? 750.00) }}" required class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>
            </div>

            <!-- Auto-sync Options -->
            <div class="pt-3 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-700 select-none">
                    <input type="checkbox" name="update_employee_profiles" value="1" class="rounded text-[#E4262A] focus:ring-[#E4262A]">
                    <span>Also update individual employee profiles that use default rates to the new rates above</span>
                </label>
                <span class="text-[11px] font-bold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-lg border border-emerald-200">
                    Auto-recalculates active salary table on save
                </span>
            </div>
        </div>

        <!-- SECTION 3: STATUTORY EMPLOYEE EPF (8% ONLY) -->
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-black text-slate-900 uppercase tracking-tight flex items-center gap-2">
                    <x-icon name="shield-check" class="w-4 h-4 text-teal-600" />
                    <span>Statutory Employee EPF (8% Only)</span>
                </h3>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-teal-50 text-teal-700 border border-teal-200">
                    EMPLOYEE EPF ONLY &bull; NO EMPLOYER EPF &bull; NO ETF
                </span>
            </div>
            <p class="text-xs text-slate-500">
                Statutory deduction withheld directly from employee gross salary. INSCRIPT manages Employee EPF only.
            </p>

            <div class="max-w-xs pt-2">
                <label class="block text-xs font-bold text-slate-700 mb-1">Employee EPF Deduction Rate (%) *</label>
                <div class="relative">
                    <input type="number" step="0.01" name="employee_epf_rate" value="{{ old('employee_epf_rate', $settings['employee_epf_rate'] ?? 8.00) }}" required class="w-full text-xs font-black rounded-xl border-slate-200 bg-slate-50 p-2.5 pr-8">
                    <span class="absolute right-3 top-2.5 text-xs font-bold text-slate-400">%</span>
                </div>
            </div>
        </div>

        <!-- SECTION 4: CORPORATE TAX (30%) -->
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-6 space-y-4">
            <h3 class="text-sm font-black text-slate-900 uppercase tracking-tight flex items-center gap-2">
                <x-icon name="scale" class="w-4 h-4 text-indigo-600" />
                <span>Corporate Income Tax Rate</span>
            </h3>

            <div class="max-w-xs pt-2">
                <label class="block text-xs font-bold text-slate-700 mb-1">Corporate Tax Rate (%) *</label>
                <div class="relative">
                    <input type="number" step="0.01" name="corporate_tax_rate" value="{{ old('corporate_tax_rate', $settings['corporate_tax_rate'] ?? 30.00) }}" required class="w-full text-xs font-black rounded-xl border-slate-200 bg-slate-50 p-2.5 pr-8">
                    <span class="absolute right-3 top-2.5 text-xs font-bold text-slate-400">%</span>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-2">
            <button type="submit" class="px-6 py-2.5 rounded-xl text-xs font-bold bg-[#E4262A] text-white hover:bg-[#C91F23] transition-all shadow-md cursor-pointer">
                Save Finance Settings
            </button>
        </div>
    </form>
    </div>
</x-app-layout>
