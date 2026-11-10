@extends('finance.layouts.app', ['title' => 'Financial Reports Hub', 'headerTitle' => 'Financial Reporting & Audit Hub'])

@section('content')
<div class="space-y-6">

    <!-- HEADER & MONTH SELECTOR -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-base font-extrabold text-slate-900 tracking-tight">Financial & Management Reports</h2>
            <p class="text-xs text-slate-500 mt-0.5">
                Reporting Month: <span class="font-bold text-slate-800">{{ \Carbon\Carbon::createFromFormat('Y-m', $selectedMonth)->format('F Y') }}</span>
                &bull; Streamed Excel-compatible CSV exports and attendance impact analysis
            </p>
        </div>

        <form method="GET" action="{{ route('finance.reports.index') }}" class="flex items-center gap-2">
            <input type="month" name="month" value="{{ $selectedMonth }}"
                   class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
            <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-[#E4262A] text-white text-xs font-semibold hover:bg-[#c71d21]">
                Filter Period
            </button>
        </form>
    </div>

    <!-- ATTENDANCE 50% RULE AUDIT SAVINGS BANNER -->
    <div class="bg-gradient-to-r from-slate-900 to-slate-800 text-white p-6 rounded-2xl shadow-sm space-y-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <i data-lucide="shield-check" class="w-5 h-5 text-emerald-400"></i>
                <h3 class="text-sm font-extrabold tracking-tight">Attendance 50% OT/Night Adjustment Rule Impact</h3>
            </div>
            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                Cost Optimization Audit
            </span>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 pt-2">
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Total Policy Savings</span>
                <span class="text-xl font-extrabold font-mono text-emerald-400">LKR {{ number_format($totalPolicySavings, 2) }}</span>
                <span class="text-[10px] text-slate-400 block mt-0.5">Direct cost savings</span>
            </div>
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">OT Adjustments</span>
                <span class="text-base font-extrabold font-mono text-slate-200">LKR {{ number_format($otSavings, 2) }}</span>
                <span class="text-[10px] text-slate-400 block mt-0.5">50% reduction</span>
            </div>
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Night Pay Adjustments</span>
                <span class="text-base font-extrabold font-mono text-slate-200">LKR {{ number_format($nightSavings, 2) }}</span>
                <span class="text-[10px] text-slate-400 block mt-0.5">50% reduction</span>
            </div>
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Staff Below Req. Hours</span>
                <span class="text-xl font-extrabold font-mono text-amber-400">{{ $affectedEmployeesCount }} employees</span>
                <span class="text-[10px] text-slate-400 block mt-0.5">Deficient office hours</span>
            </div>
        </div>
    </div>

    <!-- 5 REPORT DOWNLOAD CARDS -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">

        <!-- 1. Monthly Payroll Cost Report -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs space-y-4 flex flex-col justify-between">
            <div class="space-y-2">
                <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center">
                    <i data-lucide="wallet" class="w-5 h-5"></i>
                </div>
                <h3 class="text-sm font-extrabold text-slate-900 tracking-tight">1. Monthly Payroll Cost Report</h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Itemized staff-wise payroll register with protected basic salary, allowances, overtime, night work, APIT tax, deductions, and net bank disbursement.
                </p>
            </div>
            @if($period)
                <a href="{{ route('finance.payroll.export', $period->id) }}"
                   class="w-full py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition shadow-2xs text-center flex items-center justify-center gap-2">
                    <i data-lucide="download" class="w-4 h-4"></i> Download Excel/CSV
                </a>
            @else
                <button disabled class="w-full py-2.5 rounded-xl bg-slate-100 text-slate-400 text-xs font-bold text-center cursor-not-allowed">
                    No Payroll Calculated Yet
                </button>
            @endif
        </div>

        <!-- 2. Attendance Cost & 50% Overtime Impact Report -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs space-y-4 flex flex-col justify-between">
            <div class="space-y-2">
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i data-lucide="calculator" class="w-5 h-5"></i>
                </div>
                <h3 class="text-sm font-extrabold text-slate-900 tracking-tight">2. Attendance & 50% OT Impact Report</h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Auditable breakdown of required office hours (9am-5pm) vs actual office hours worked, original vs reduced OT & night payments, and corporate cost savings.
                </p>
            </div>
            @if($period)
                <a href="{{ route('finance.reports.attendance-cost', ['month' => $selectedMonth]) }}"
                   class="w-full py-2.5 rounded-xl bg-[#E4262A] hover:bg-[#c71d21] text-white text-xs font-bold transition shadow-xs text-center flex items-center justify-center gap-2">
                    <i data-lucide="download" class="w-4 h-4"></i> Export Impact Analysis (CSV)
                </a>
            @else
                <button disabled class="w-full py-2.5 rounded-xl bg-slate-100 text-slate-400 text-xs font-bold text-center cursor-not-allowed">
                    No Attendance Payroll Run
                </button>
            @endif
        </div>

        <!-- 3. Monthly Profit & Loss Statement -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs space-y-4 flex flex-col justify-between">
            <div class="space-y-2">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i data-lucide="trending-up" class="w-5 h-5"></i>
                </div>
                <h3 class="text-sm font-extrabold text-slate-900 tracking-tight">3. Profit & Loss Financial Statement</h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Official income statement showing revenue, cost of sales, gross profit, operating expenses, finance costs, PBT, tax provision, and net profit.
                </p>
            </div>
            @if($pnl)
                <a href="{{ route('finance.profit-loss.export', $pnl->id) }}"
                   class="w-full py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition shadow-2xs text-center flex items-center justify-center gap-2">
                    <i data-lucide="download" class="w-4 h-4"></i> Export P&L Statement (CSV)
                </a>
            @else
                <a href="{{ route('finance.profit-loss.create', ['month' => $selectedMonth]) }}"
                   class="w-full py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition shadow-xs text-center flex items-center justify-center gap-2">
                    <i data-lucide="plus" class="w-4 h-4"></i> Prepare P&L For This Month
                </a>
            @endif
        </div>

        <!-- 4. Cash Flow & Operational Transactions Report -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs space-y-4 flex flex-col justify-between">
            <div class="space-y-2">
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                    <i data-lucide="coins" class="w-5 h-5"></i>
                </div>
                <h3 class="text-sm font-extrabold text-slate-900 tracking-tight">4. Cash Flow & Transactions Register</h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Comprehensive bank and petty cash receipts, operational expenditures, vendor settlements, and cash balance movements.
                </p>
            </div>
            <a href="{{ route('finance.reports.cashflow', ['month' => $selectedMonth]) }}"
               class="w-full py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition shadow-2xs text-center flex items-center justify-center gap-2">
                <i data-lucide="download" class="w-4 h-4"></i> Export Cash Flow (CSV)
            </a>
        </div>

        <!-- 5. Statutory Tax Compliance Register -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs space-y-4 flex flex-col justify-between">
            <div class="space-y-2">
                <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                    <i data-lucide="receipt" class="w-5 h-5"></i>
                </div>
                <h3 class="text-sm font-extrabold text-slate-900 tracking-tight">5. Statutory Tax Compliance Register</h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Inland Revenue Department APIT employee tax schedules, 30% corporate income tax liabilities, and 18% VAT calculations.
                </p>
            </div>
            <a href="{{ route('finance.tax.index', ['period' => $selectedMonth]) }}"
               class="w-full py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-900 text-xs font-bold transition text-center flex items-center justify-center gap-2">
                <i data-lucide="eye" class="w-4 h-4"></i> View Tax Register
            </a>
        </div>

    </div>

</div>
@endsection

