<x-app-layout>
    <x-slot name="header">Finance Dashboard</x-slot>
    <x-slot name="title">Finance Dashboard</x-slot>

    <div class="space-y-6">
    <!-- Page Banner -->
    <x-page-banner 
        title="Finance & Account Management" 
        subtitle="Exclusive executive financial intelligence, employee payroll, EPF remittances, and real-time P&L analytics."
        icon="wallet"
        badge="SUPER ADMIN EXCLUSIVE"
        badgeIcon="shield-check">
        <x-slot:actions>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.finance.pnl.index') }}" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold bg-white text-slate-900 hover:bg-slate-50 transition-colors shadow-sm">
                    <x-icon name="trending-up" class="w-3.5 h-3.5 text-[#E4262A]" />
                    <span>View P&L</span>
                </a>
                <a href="{{ route('admin.finance.payroll.index') }}" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold bg-slate-900/40 text-white hover:bg-slate-900/60 border border-white/20 transition-colors">
                    <x-icon name="dollar-sign" class="w-3.5 h-3.5" />
                    <span>Manage Payroll</span>
                </a>
            </div>
        </x-slot:actions>
    </x-page-banner>

    <!-- Month Filter & Overview Bar -->
    <div class="bg-white rounded-2xl p-4 border border-slate-200/90 shadow-sm flex flex-wrap items-center justify-between gap-4">
        <form method="GET" action="{{ route('admin.finance.dashboard') }}" class="flex flex-wrap items-center gap-2.5">
            <span class="text-xs font-black uppercase text-slate-500 tracking-wider">Accounting Period:</span>
            <div class="flex items-center gap-2">
                <select name="year" class="text-xs font-bold rounded-xl border-slate-200 bg-slate-50 py-1.5 px-3 focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A]">
                    @foreach(range(2020, Carbon\Carbon::now()->year + 1) as $y)
                        <option value="{{ $y }}" {{ $selectedYear == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endforeach
                </select>
                <select name="month" class="text-xs font-bold rounded-xl border-slate-200 bg-slate-50 py-1.5 px-3 focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A]">
                    @foreach(range(1, 12) as $m)
                        <option value="{{ $m }}" {{ $selectedMonth == $m ? 'selected' : '' }}>
                            {{ Carbon\Carbon::create(null, $m, 1)->format('F') }}
                        </option>
                    @endforeach
                </select>
                <button type="submit" class="px-3.5 py-1.5 bg-[#E4262A] hover:bg-[#C91F23] text-white text-xs font-bold rounded-xl transition-all shadow-xs cursor-pointer">
                    Apply
                </button>
            </div>
        </form>

        <div class="flex items-center gap-2">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold {{ $statement->isLocked() ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                <span class="w-1.5 h-1.5 rounded-full {{ $statement->isLocked() ? 'bg-amber-500' : 'bg-emerald-500 animate-pulse' }}"></span>
                Period Status: {{ strtoupper($statement->status) }}
            </span>
            <span class="text-xs font-bold text-slate-400">|</span>
            <span class="text-xs font-bold text-slate-600">{{ $ytd['fy_label'] }}</span>
        </div>
    </div>

    <!-- Core Financial KPI Grid (6 Cards) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <!-- 1. Total Revenue (MTD & YTD) -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm relative overflow-hidden group hover:border-slate-300 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-black uppercase text-slate-400 tracking-wider">Total Revenue (MTD)</span>
                <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <x-icon name="trending-up" class="w-5 h-5" />
                </div>
            </div>
            <div class="mt-3">
                <h3 class="text-2xl font-black text-slate-900 tracking-tight">
                    Rs. {{ number_format((float) $statement->total_income, 2) }}
                </h3>
                <p class="text-xs text-slate-500 font-semibold mt-1">
                    YTD Total: <span class="font-bold text-slate-800">Rs. {{ number_format($ytd['ytd_income'], 2) }}</span>
                </p>
            </div>
        </div>

        <!-- 2. Operating Expenses (MTD & YTD) -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm relative overflow-hidden group hover:border-slate-300 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-black uppercase text-slate-400 tracking-wider">Total Expenses (MTD)</span>
                <div class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                    <x-icon name="trending-down" class="w-5 h-5" />
                </div>
            </div>
            <div class="mt-3">
                <h3 class="text-2xl font-black text-slate-900 tracking-tight">
                    Rs. {{ number_format((float) $statement->total_expenses, 2) }}
                </h3>
                <p class="text-xs text-slate-500 font-semibold mt-1">
                    YTD Total: <span class="font-bold text-slate-800">Rs. {{ number_format($ytd['ytd_expenses'], 2) }}</span>
                </p>
            </div>
        </div>

        <!-- 3. Net Profit / Margin -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm relative overflow-hidden group hover:border-slate-300 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-black uppercase text-slate-400 tracking-wider">Operating Profit Before Tax</span>
                <div class="w-9 h-9 rounded-xl {{ $statement->net_profit >= 0 ? 'bg-blue-50 text-blue-600' : 'bg-red-50 text-red-600' }} flex items-center justify-center">
                    <x-icon name="dollar-sign" class="w-5 h-5" />
                </div>
            </div>
            <div class="mt-3">
                <h3 class="text-2xl font-black {{ $statement->net_profit >= 0 ? 'text-blue-900' : 'text-red-600' }} tracking-tight">
                    Rs. {{ number_format((float) $statement->net_profit, 2) }}
                </h3>
                <p class="text-xs text-slate-500 font-semibold mt-1">
                    After Tax: <span class="font-bold text-slate-800">Rs. {{ number_format((float) $statement->net_earnings, 2) }}</span>
                </p>
            </div>
        </div>

        <!-- 4. Monthly Payroll Liability -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm relative overflow-hidden group hover:border-slate-300 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-black uppercase text-slate-400 tracking-wider">Monthly Net Payroll</span>
                <div class="w-9 h-9 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center">
                    <x-icon name="users" class="w-5 h-5" />
                </div>
            </div>
            <div class="mt-3">
                <h3 class="text-2xl font-black text-slate-900 tracking-tight">
                    Rs. {{ number_format((float) ($currentPayroll->total_net_salary ?? 0), 2) }}
                </h3>
                <div class="flex items-center justify-between text-xs text-slate-500 font-semibold mt-1">
                    <span>{{ $currentPayroll ? $currentPayroll->total_employees.' Employees' : 'Not generated yet' }}</span>
                    @if($currentPayroll)
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $currentPayroll->status === 'paid' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                            {{ strtoupper($currentPayroll->status) }}
                        </span>
                    @endif
                </div>
            </div>
        </div>

        <!-- 5. Employee EPF Deducted (8% ONLY - NO Employer EPF, NO ETF) -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm relative overflow-hidden group hover:border-slate-300 transition-all">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-xs font-black uppercase text-slate-400 tracking-wider">Employee EPF (8% Only)</span>
                    <span class="block text-[10px] font-bold text-slate-400">Deducted from salary</span>
                </div>
                <div class="w-9 h-9 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center">
                    <x-icon name="shield-check" class="w-5 h-5" />
                </div>
            </div>
            <div class="mt-3">
                <h3 class="text-2xl font-black text-slate-900 tracking-tight">
                    Rs. {{ number_format((float) ($currentPayroll->total_employee_epf ?? 0), 2) }}
                </h3>
                <p class="text-xs text-slate-500 font-semibold mt-1">
                    Unremitted Liability: <span class="font-bold text-teal-700">Rs. {{ number_format($employeeEpfPayable, 2) }}</span>
                </p>
            </div>
        </div>

        <!-- 6. Tax Provision -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm relative overflow-hidden group hover:border-slate-300 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-black uppercase text-slate-400 tracking-wider">Corporate Tax (30%)</span>
                <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <x-icon name="scale" class="w-5 h-5" />
                </div>
            </div>
            <div class="mt-3">
                <h3 class="text-2xl font-black text-slate-900 tracking-tight">
                    Rs. {{ number_format($taxPayable, 2) }}
                </h3>
                <p class="text-xs text-slate-500 font-semibold mt-1">
                    Provision Rate: <span class="font-bold text-slate-800">{{ $statement->tax_rate_percent }}% of Profit Before Tax</span>
                </p>
            </div>
        </div>
    </div>

    <!-- Quick Navigation Panels & Actions -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        <a href="{{ route('admin.finance.payroll.index', ['month' => sprintf('%04d-%02d', $selectedYear, $selectedMonth)]) }}" class="p-4 bg-white rounded-2xl border border-slate-200/90 hover:border-[#E4262A] shadow-xs flex flex-col items-center text-center gap-2 group transition-all">
            <div class="w-10 h-10 rounded-xl bg-red-50 text-[#E4262A] group-hover:bg-[#E4262A] group-hover:text-white transition-colors flex items-center justify-center">
                <x-icon name="dollar-sign" class="w-5 h-5" />
            </div>
            <span class="text-xs font-black text-slate-800">Monthly Payroll</span>
        </a>

        <a href="{{ route('admin.finance.salaries.index') }}" class="p-4 bg-white rounded-2xl border border-slate-200/90 hover:border-[#E4262A] shadow-xs flex flex-col items-center text-center gap-2 group transition-all">
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 group-hover:bg-blue-600 group-hover:text-white transition-colors flex items-center justify-center">
                <x-icon name="users" class="w-5 h-5" />
            </div>
            <span class="text-xs font-black text-slate-800">Salary Profiles</span>
        </a>

        <a href="{{ route('admin.finance.epf.index', ['month' => sprintf('%04d-%02d', $selectedYear, $selectedMonth)]) }}" class="p-4 bg-white rounded-2xl border border-slate-200/90 hover:border-[#E4262A] shadow-xs flex flex-col items-center text-center gap-2 group transition-all">
            <div class="w-10 h-10 rounded-xl bg-teal-50 text-teal-600 group-hover:bg-teal-600 group-hover:text-white transition-colors flex items-center justify-center">
                <x-icon name="shield-check" class="w-5 h-5" />
            </div>
            <span class="text-xs font-black text-slate-800">EPF (8% Only)</span>
        </a>

        <a href="{{ route('admin.finance.income.index', ['month' => sprintf('%04d-%02d', $selectedYear, $selectedMonth)]) }}" class="p-4 bg-white rounded-2xl border border-slate-200/90 hover:border-[#E4262A] shadow-xs flex flex-col items-center text-center gap-2 group transition-all">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 group-hover:bg-emerald-600 group-hover:text-white transition-colors flex items-center justify-center">
                <x-icon name="plus-circle" class="w-5 h-5" />
            </div>
            <span class="text-xs font-black text-slate-800">Record Income</span>
        </a>

        <a href="{{ route('admin.finance.expenses.index', ['month' => sprintf('%04d-%02d', $selectedYear, $selectedMonth)]) }}" class="p-4 bg-white rounded-2xl border border-slate-200/90 hover:border-[#E4262A] shadow-xs flex flex-col items-center text-center gap-2 group transition-all">
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 group-hover:bg-amber-600 group-hover:text-white transition-colors flex items-center justify-center">
                <x-icon name="minus-circle" class="w-5 h-5" />
            </div>
            <span class="text-xs font-black text-slate-800">Record Expense</span>
        </a>

        <a href="{{ route('admin.finance.reports.index') }}" class="p-4 bg-white rounded-2xl border border-slate-200/90 hover:border-[#E4262A] shadow-xs flex flex-col items-center text-center gap-2 group transition-all">
            <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 group-hover:bg-purple-600 group-hover:text-white transition-colors flex items-center justify-center">
                <x-icon name="file-text" class="w-5 h-5" />
            </div>
            <span class="text-xs font-black text-slate-800">Finance Reports</span>
        </a>
    </div>

    <!-- 6-Month Financial Trend & Recent Activity -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- 6-Month Performance Trend -->
        <div class="lg:col-span-2 bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h4 class="text-sm font-black text-slate-900 uppercase tracking-tight">Recent 6 Months Performance</h4>
                    <p class="text-xs text-slate-500 font-semibold">Income vs Operating Expenses Trend</p>
                </div>
                <a href="{{ route('admin.finance.pnl.index') }}" class="text-xs font-bold text-[#E4262A] hover:underline">Full P&L &rarr;</a>
            </div>

            <div class="space-y-3 pt-2">
                @foreach($trendMonths as $item)
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div class="flex items-center gap-3">
                            <span class="w-20 text-xs font-bold text-slate-700">{{ $item['label'] }}</span>
                            <div class="text-xs text-slate-500 space-x-2">
                                <span>Inc: <strong class="text-emerald-700">Rs. {{ number_format($item['income'], 0) }}</strong></span>
                                <span>Exp: <strong class="text-rose-700">Rs. {{ number_format($item['expenses'], 0) }}</strong></span>
                            </div>
                        </div>
                        <div>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-black {{ $item['net_profit'] >= 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                                Net: Rs. {{ number_format($item['net_profit'], 0) }}
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Recent Audit Trail -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h4 class="text-sm font-black text-slate-900 uppercase tracking-tight">Audit Trail</h4>
                    <p class="text-xs text-slate-500 font-semibold">Recent Financial Actions</p>
                </div>
                <a href="{{ route('admin.finance.audit-logs.index') }}" class="text-xs font-bold text-[#E4262A] hover:underline">All &rarr;</a>
            </div>

            <div class="space-y-3">
                @forelse($recentAuditLogs as $log)
                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100 text-xs space-y-1">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-slate-900">{{ ucwords(str_replace('_', ' ', $log->action_type)) }}</span>
                            <span class="text-[10px] text-slate-400">{{ $log->created_at->diffForHumans() }}</span>
                        </div>
                        <p class="text-slate-600 text-[11px] truncate">{{ $log->reason ?: 'Executed by '.$log->user?->name }}</p>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 text-center py-4">No audit logs recorded yet.</p>
                @endforelse
            </div>
        </div>
    </div>
    </div>
</x-app-layout>
