<x-app-layout>
    <x-slot name="header">Financial Reports</x-slot>
    <x-slot name="title">Financial Reports & Statutory Exports</x-slot>

    <div class="space-y-6">
    <!-- Page Banner -->
    <x-page-banner 
        title="Financial Reports & Statutory Exports" 
        subtitle="Export executive P&L statements, monthly payroll breakdowns, {{ (float) finance_setting('employee_epf_rate', 8) }}% Employee EPF remittance schedules, and IRD tax filings."
        icon="file-text"
        badge="SUPER ADMIN EXCLUSIVE"
        badgeIcon="shield-check" />

    <!-- Period Selection Bar -->
    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <form method="GET" action="{{ route('admin.finance.reports.index') }}" class="flex flex-wrap items-center gap-2.5">
            <span class="text-xs font-black uppercase text-slate-500 tracking-wider">Report Month:</span>
            <input type="month" name="month" value="{{ $selectedMonth }}" class="text-xs font-bold rounded-xl border-slate-200 bg-slate-50 py-1.5 px-3 focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A]">
            <button type="submit" class="px-4 py-1.5 bg-[#E4262A] hover:bg-[#C91F23] text-white text-xs font-bold rounded-xl transition-all shadow-xs cursor-pointer">
                Select
            </button>
        </form>

        <span class="text-xs font-bold text-slate-500">
            Exporting for: <strong class="text-slate-900">{{ Carbon\Carbon::parse($selectedMonth.'-01')->format('F Y') }}</strong>
        </span>
    </div>

    <!-- Synchronized Period Summary Strip -->
    @if(isset($statement))
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
            <div class="bg-[#12202b] rounded-2xl p-4 border border-[rgba(255,255,255,0.08)] shadow-sm">
                <span class="text-[10px] font-black uppercase text-[#9DB1BB] tracking-wider block">Total Income</span>
                <span class="text-base font-black text-emerald-300 font-mono tabular-nums mt-1 block">{{ finance_money($statement->total_income) }}</span>
            </div>
            <div class="bg-[#12202b] rounded-2xl p-4 border border-[rgba(255,255,255,0.08)] shadow-sm">
                <span class="text-[10px] font-black uppercase text-[#9DB1BB] tracking-wider block">Total Expenses</span>
                <span class="text-base font-black text-rose-300 font-mono tabular-nums mt-1 block">{{ finance_money($statement->total_expenses) }}</span>
            </div>
            <div class="bg-[#12202b] rounded-2xl p-4 border border-[rgba(255,255,255,0.08)] shadow-sm">
                <span class="text-[10px] font-black uppercase text-[#9DB1BB] tracking-wider block">Net Profit (Before Tax)</span>
                <span class="text-base font-black {{ (float) $statement->net_profit >= 0 ? 'text-blue-300' : 'text-rose-300' }} font-mono tabular-nums mt-1 block">{{ finance_money($statement->net_profit) }}</span>
            </div>
            <div class="bg-[#12202b] rounded-2xl p-4 border border-[rgba(255,255,255,0.08)] shadow-sm">
                <span class="text-[10px] font-black uppercase text-[#9DB1BB] tracking-wider block">Net Profit Margin</span>
                <span class="text-base font-black text-emerald-300 font-mono tabular-nums mt-1 block">{{ number_format($netProfitMarginPercent ?? 0, 2) }}%</span>
            </div>
            <div class="bg-[#12202b] rounded-2xl p-4 border border-[rgba(255,255,255,0.08)] shadow-sm">
                <span class="text-[10px] font-black uppercase text-[#9DB1BB] tracking-wider block">Tax Provision / Payable</span>
                <span class="text-base font-black text-amber-300 font-mono tabular-nums mt-1 block">{{ finance_money($taxAssessment?->estimated_tax_payable ?? $statement->tax_expense) }}</span>
            </div>
        </div>
    @endif

    <!-- Reports Grid (Cards) -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <!-- Report 1: Monthly Payroll Summary -->
        <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-sm flex flex-col justify-between space-y-4 hover:border-[#E4262A] transition-colors">
            <div class="space-y-2">
                <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center">
                    <x-icon name="users" class="w-5 h-5" />
                </div>
                <h4 class="text-base font-black text-slate-900">Monthly Payroll Summary</h4>
                <p class="text-xs text-slate-500 font-medium">
                    Employee-wise breakdown of protected basic salary, actual office hours, {{ (float) finance_setting('office_reduction_penalty_percent', 50) }}% shortfall deduction, overtime, weekend work, remote allowance, gross, {{ (float) finance_setting('employee_epf_rate', 8) }}% employee EPF, and net salary.
                </p>
            </div>
            <div class="pt-2">
                <a href="{{ route('admin.finance.reports.export', ['type' => 'payroll_summary', 'month' => $selectedMonth]) }}" class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl text-xs font-bold bg-slate-900 text-white hover:bg-slate-800 transition-colors">
                    <x-icon name="download" class="w-3.5 h-3.5" />
                    <span>Download Payroll Summary (CSV)</span>
                </a>
            </div>
        </div>

        <!-- Report 2: Employee EPF Remittance Schedule -->
        <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-sm flex flex-col justify-between space-y-4 hover:border-[#E4262A] transition-colors">
            <div class="space-y-2">
                <div class="w-10 h-10 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center">
                    <x-icon name="shield-check" class="w-5 h-5" />
                </div>
                <h4 class="text-base font-black text-slate-900">Employee EPF Schedule ({{ (float) finance_setting('employee_epf_rate', 8) }}% Only)</h4>
                <p class="text-xs text-slate-500 font-medium">
                    Department of Labour Form C remittance schedule. Contains gross salary and {{ (float) finance_setting('employee_epf_rate', 8) }}% Employee EPF deductions only. No employer EPF or ETF.
                </p>
            </div>
            <div class="pt-2">
                <a href="{{ route('admin.finance.reports.export', ['type' => 'epf_schedule', 'month' => $selectedMonth]) }}" class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl text-xs font-bold bg-teal-600 text-white hover:bg-teal-700 transition-colors">
                    <x-icon name="download" class="w-3.5 h-3.5" />
                    <span>Download EPF Schedule (CSV)</span>
                </a>
            </div>
        </div>

        <!-- Report 3: Monthly Profit & Loss Statement -->
        <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-sm flex flex-col justify-between space-y-4 hover:border-[#E4262A] transition-colors">
            <div class="space-y-2">
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                    <x-icon name="trending-up" class="w-5 h-5" />
                </div>
                <h4 class="text-base font-black text-slate-900">Profit & Loss Statement (P&L)</h4>
                <p class="text-xs text-slate-500 font-medium">
                    Comprehensive P&L statement with category-level revenues, operational expense items, profit before tax, {{ (float) finance_setting('corporate_tax_rate', 30) }}% tax provision, and net earnings.
                </p>
            </div>
            <div class="pt-2">
                <a href="{{ route('admin.finance.pnl.index', ['year' => Carbon\Carbon::parse($selectedMonth.'-01')->year, 'month' => Carbon\Carbon::parse($selectedMonth.'-01')->month]) }}" class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl text-xs font-bold bg-[#E4262A] text-white hover:bg-[#C91F23] transition-colors">
                    <x-icon name="file-text" class="w-3.5 h-3.5" />
                    <span>Open P&L View / Export</span>
                </a>
            </div>
        </div>

        <!-- Report 4: Income by Category -->
        <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-sm flex flex-col justify-between space-y-4 hover:border-[#E4262A] transition-colors">
            <div class="space-y-2">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <x-icon name="plus-circle" class="w-5 h-5" />
                </div>
                <h4 class="text-base font-black text-slate-900">Monthly Revenue by Category</h4>
                <p class="text-xs text-slate-500 font-medium">
                    Detailed summary of web development income, design billings, interest income, and miscellaneous receipts.
                </p>
            </div>
            <div class="pt-2">
                <a href="{{ route('admin.finance.reports.export', ['type' => 'income_category', 'month' => $selectedMonth]) }}" class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl text-xs font-bold bg-emerald-600 text-white hover:bg-emerald-700 transition-colors">
                    <x-icon name="download" class="w-3.5 h-3.5" />
                    <span>Download Income Report (CSV)</span>
                </a>
            </div>
        </div>

        <!-- Report 5: Expenses by Category -->
        <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-sm flex flex-col justify-between space-y-4 hover:border-[#E4262A] transition-colors">
            <div class="space-y-2">
                <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                    <x-icon name="minus-circle" class="w-5 h-5" />
                </div>
                <h4 class="text-base font-black text-slate-900">Operating Expenses by Category</h4>
                <p class="text-xs text-slate-500 font-medium">
                    Monthly expenditure breakdown across Rent, Electricity, Water, WIFI, Software, Marketing, Hardware, and Bank Charges.
                </p>
            </div>
            <div class="pt-2">
                <a href="{{ route('admin.finance.reports.export', ['type' => 'expense_category', 'month' => $selectedMonth]) }}" class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl text-xs font-bold bg-rose-600 text-white hover:bg-rose-700 transition-colors">
                    <x-icon name="download" class="w-3.5 h-3.5" />
                    <span>Download Expense Report (CSV)</span>
                </a>
            </div>
        </div>

        <!-- Report 6: Tax Compliance Summary -->
        <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-sm flex flex-col justify-between space-y-4 hover:border-[#E4262A] transition-colors">
            <div class="space-y-2">
                <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <x-icon name="scale" class="w-5 h-5" />
                </div>
                <h4 class="text-base font-black text-slate-900">Tax Summary & IRD Provisions</h4>
                <p class="text-xs text-slate-500 font-medium">
                    Statutory corporate income tax assessment schedule with taxable profits, payments made, and outstanding liabilities.
                </p>
            </div>
            <div class="pt-2">
                <a href="{{ route('admin.finance.reports.export', ['type' => 'tax_summary', 'month' => $selectedMonth]) }}" class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl text-xs font-bold bg-indigo-600 text-white hover:bg-indigo-700 transition-colors">
                    <x-icon name="download" class="w-3.5 h-3.5" />
                    <span>Download Tax Summary (CSV)</span>
                </a>
            </div>
        </div>
    </div>
    </div>
</x-app-layout>
