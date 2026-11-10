@extends('layouts.app')

@section('title', 'Executive Command Center | Super Admin')

@section('content')
<div class="space-y-6">

    <!-- EXECUTIVE COMMAND HEADER -->
    <div class="bg-gradient-to-r from-slate-900 via-slate-950 to-slate-900 rounded-3xl p-6 sm:p-8 text-white shadow-xl border border-slate-800 relative overflow-hidden">
        <!-- Ambient Red Accent Light -->
        <div class="absolute -right-20 -top-20 w-80 h-80 bg-[#E4262A]/20 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -left-20 -bottom-20 w-80 h-80 bg-red-600/10 rounded-full blur-3xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
            <div class="space-y-2">
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-red-500/20 border border-red-500/30 text-red-300 text-xs font-mono font-bold tracking-wider uppercase backdrop-blur-md">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#E4262A] animate-pulse"></span>
                        Executive Command Center
                    </span>
                    <span class="text-xs text-slate-400 font-mono">INSCRIPT (PVT) LTD</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-white font-display">
                    Super Admin Oversight
                </h1>
                <p class="text-xs sm:text-sm text-slate-300 max-w-2xl font-medium">
                    Consolidated executive oversight across company financials, workforce payroll, real-time attendance, and organizational governance.
                </p>
            </div>

            <!-- Month & Date Selector Controls -->
            <form method="GET" action="{{ route('super_admin.dashboard') }}" class="flex flex-wrap sm:flex-nowrap items-center gap-2.5 bg-white/5 p-2 rounded-2xl border border-white/10 backdrop-blur-md">
                <div>
                    <label for="month" class="sr-only">Financial Month</label>
                    <select name="month" id="month" onchange="this.form.submit()" 
                            class="bg-slate-900/90 text-white text-xs font-bold rounded-xl px-3 py-2 border border-white/15 focus:outline-none focus:ring-2 focus:ring-[#E4262A] cursor-pointer">
                        @foreach($availableMonths as $val => $label)
                            <option value="{{ $val }}" {{ $selectedMonth === $val ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="date" class="sr-only">Attendance Date</label>
                    <input type="date" name="date" id="date" value="{{ $selectedDate }}" onchange="this.form.submit()"
                           class="bg-slate-900/90 text-white text-xs font-bold rounded-xl px-3 py-2 border border-white/15 focus:outline-none focus:ring-2 focus:ring-[#E4262A] cursor-pointer">
                </div>
                <a href="{{ route('super_admin.dashboard') }}" class="p-2 rounded-xl bg-white/10 hover:bg-white/20 text-slate-200 transition-colors" title="Reset to Current Date & Month">
                    <x-icon name="rotate-ccw" class="w-4 h-4" />
                </a>
            </form>
        </div>

        <!-- Quick Sub-bar Status Pills -->
        <div class="relative z-10 mt-6 pt-5 border-t border-white/10 flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="flex flex-wrap items-center gap-4 text-slate-300 font-medium">
                <span class="flex items-center gap-1.5">
                    <x-icon name="shield-check" class="w-4 h-4 text-emerald-400" />
                    <span>Role: <strong class="text-white">Super Admin</strong> (Full Authority)</span>
                </span>
                <span class="text-slate-600 hidden sm:inline">&bull;</span>
                <span class="flex items-center gap-1.5">
                    <x-icon name="lock" class="w-4 h-4 text-[#E4262A]" />
                    <span>Finance Portal: <strong class="text-emerald-400">Exclusive Access</strong></span>
                </span>
                <span class="text-slate-600 hidden sm:inline">&bull;</span>
                <span class="flex items-center gap-1.5">
                    <x-icon name="activity" class="w-4 h-4 text-blue-400" />
                    <span>System State: <strong class="text-emerald-400">Operational</strong></span>
                </span>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('finance.dashboard') }}" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-[#E4262A] hover:bg-red-700 text-white font-bold text-xs shadow-md transition-all">
                    <x-icon name="circle-dollar-sign" class="w-3.5 h-3.5" />
                    <span>Launch Finance Portal</span>
                </a>
            </div>
        </div>
    </div>

    <!-- PRIMARY 6-PILLAR EXECUTIVE KPI BENTO STRIP -->
    <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3.5 sm:gap-4">
        
        <!-- CARD 1: Net Profit -->
        <div class="bg-white rounded-2xl sm:rounded-3xl p-3.5 sm:p-4 2xl:p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-emerald-200 hover:-translate-y-0.5 transition-all duration-300 relative overflow-hidden group">
            <div class="absolute top-0 inset-x-0 h-1.5 bg-emerald-500"></div>
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 whitespace-nowrap">Net Profit</span>
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-2xl bg-emerald-50 border border-emerald-100 flex items-center justify-center text-emerald-600 group-hover:scale-110 transition-transform shrink-0">
                    <x-icon name="trending-up" class="w-4 h-4 sm:w-5 sm:h-5" />
                </div>
            </div>
            <div class="mt-3 sm:mt-4">
                <div class="text-xl sm:text-2xl font-black text-emerald-700 tracking-tight tabular-nums truncate">
                    LKR {{ number_format($netProfit, 0) }}
                </div>
                <div class="mt-1 flex items-center justify-between gap-1 text-[10px] sm:text-[11px]">
                    <span class="text-slate-500 whitespace-nowrap shrink-0">{{ $selectedMonth }}</span>
                    <span class="font-bold text-emerald-800 bg-emerald-50 px-1.5 sm:px-2 py-0.5 rounded-full border border-emerald-200 text-[9px] sm:text-[10px] whitespace-nowrap shrink-0">
                        {{ $netMargin }}% Margin
                    </span>
                </div>
            </div>
        </div>

        <!-- CARD 2: Total Gross Payroll -->
        <div class="bg-white rounded-2xl sm:rounded-3xl p-3.5 sm:p-4 2xl:p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-blue-200 hover:-translate-y-0.5 transition-all duration-300 relative overflow-hidden group">
            <div class="absolute top-0 inset-x-0 h-1.5 bg-blue-600"></div>
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 whitespace-nowrap">Gross Payroll</span>
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-2xl bg-blue-50 border border-blue-100 flex items-center justify-center text-blue-600 group-hover:scale-110 transition-transform shrink-0">
                    <x-icon name="banknote" class="w-4 h-4 sm:w-5 sm:h-5" />
                </div>
            </div>
            <div class="mt-3 sm:mt-4">
                <div class="text-xl sm:text-2xl font-black text-blue-700 tracking-tight tabular-nums truncate">
                    LKR {{ number_format($totalGross > 0 ? $totalGross : $totalBasic, 0) }}
                </div>
                <div class="mt-1 flex items-center justify-between gap-1 text-[10px] sm:text-[11px]">
                    <span class="text-slate-500 whitespace-nowrap shrink-0">Basic Base</span>
                    <span class="font-bold text-blue-800 bg-blue-50 px-1.5 sm:px-2 py-0.5 rounded-full border border-blue-200 text-[9px] sm:text-[10px] whitespace-nowrap shrink-0 font-mono">
                        LKR {{ number_format($totalBasic, 0) }}
                    </span>
                </div>
            </div>
        </div>

        <!-- CARD 3: Active Staff -->
        <div class="bg-white rounded-2xl sm:rounded-3xl p-3.5 sm:p-4 2xl:p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-red-200 hover:-translate-y-0.5 transition-all duration-300 relative overflow-hidden group">
            <div class="absolute top-0 inset-x-0 h-1.5 bg-[#E4262A]"></div>
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 whitespace-nowrap">Total Staff</span>
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-2xl bg-red-50 border border-red-100 flex items-center justify-center text-[#E4262A] group-hover:scale-110 transition-transform shrink-0">
                    <x-icon name="users" class="w-4 h-4 sm:w-5 sm:h-5" />
                </div>
            </div>
            <div class="mt-3 sm:mt-4">
                <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight tabular-nums">{{ $totalEmployees }}</div>
                <div class="mt-1 flex items-center justify-between gap-1 text-[10px] sm:text-[11px]">
                    <span class="text-slate-500 whitespace-nowrap shrink-0">Day {{ $dayShiftEmployees }}</span>
                    <span class="font-bold text-slate-700 bg-slate-100 px-1.5 sm:px-2 py-0.5 rounded-full border border-slate-200 text-[9px] sm:text-[10px] whitespace-nowrap shrink-0">
                        Night {{ $nightShiftEmployees }}
                    </span>
                </div>
            </div>
        </div>

        <!-- CARD 4: Attendance Today -->
        <div class="bg-white rounded-2xl sm:rounded-3xl p-3.5 sm:p-4 2xl:p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-emerald-200 hover:-translate-y-0.5 transition-all duration-300 relative overflow-hidden group">
            <div class="absolute top-0 inset-x-0 h-1.5 bg-emerald-500"></div>
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 whitespace-nowrap">Floor Present</span>
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-2xl bg-emerald-50 border border-emerald-100 flex items-center justify-center text-emerald-600 group-hover:scale-110 transition-transform shrink-0">
                    <x-icon name="calendar-check" class="w-4 h-4 sm:w-5 sm:h-5" />
                </div>
            </div>
            <div class="mt-3 sm:mt-4">
                <div class="text-2xl sm:text-3xl font-extrabold text-emerald-700 tracking-tight tabular-nums">{{ $presentToday }}</div>
                <div class="mt-1 flex items-center justify-between gap-1 text-[10px] sm:text-[11px]">
                    <span class="text-emerald-600 font-medium whitespace-nowrap shrink-0">On-Time</span>
                    <span class="font-bold text-emerald-800 bg-emerald-50 px-1.5 sm:px-2 py-0.5 rounded-full border border-emerald-200 text-[9px] sm:text-[10px] whitespace-nowrap shrink-0">
                        {{ $attendanceRate }}% Verified
                    </span>
                </div>
            </div>
        </div>

        <!-- CARD 5: Corporate Tax Liability -->
        <div class="bg-white rounded-2xl sm:rounded-3xl p-3.5 sm:p-4 2xl:p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-indigo-200 hover:-translate-y-0.5 transition-all duration-300 relative overflow-hidden group">
            <div class="absolute top-0 inset-x-0 h-1.5 bg-indigo-600"></div>
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 whitespace-nowrap">Tax Payable</span>
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-2xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-indigo-600 group-hover:scale-110 transition-transform shrink-0">
                    <x-icon name="receipt" class="w-4 h-4 sm:w-5 sm:h-5" />
                </div>
            </div>
            <div class="mt-3 sm:mt-4">
                <div class="text-xl sm:text-2xl font-black text-indigo-700 tracking-tight tabular-nums truncate">
                    LKR {{ number_format($taxPayable, 0) }}
                </div>
                <div class="mt-1 flex items-center justify-between gap-1 text-[10px] sm:text-[11px]">
                    <span class="text-slate-500 whitespace-nowrap shrink-0">CIT + VAT</span>
                    <span class="font-bold text-indigo-800 bg-indigo-50 px-1.5 sm:px-2 py-0.5 rounded-full border border-indigo-200 text-[9px] sm:text-[10px] whitespace-nowrap shrink-0">
                        {{ $pnl ? 'Approved' : 'Estimate' }}
                    </span>
                </div>
            </div>
        </div>

        <!-- CARD 6: Pending Approvals -->
        <div class="bg-white rounded-2xl sm:rounded-3xl p-3.5 sm:p-4 2xl:p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-amber-200 hover:-translate-y-0.5 transition-all duration-300 relative overflow-hidden group">
            <div class="absolute top-0 inset-x-0 h-1.5 bg-amber-500"></div>
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 whitespace-nowrap">Action Items</span>
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-2xl bg-amber-50 border border-amber-200 flex items-center justify-center text-amber-600 group-hover:scale-110 transition-transform shrink-0">
                    <x-icon name="alert-circle" class="w-4 h-4 sm:w-5 sm:h-5" />
                </div>
            </div>
            <div class="mt-3 sm:mt-4">
                <div class="text-2xl sm:text-3xl font-extrabold text-amber-700 tracking-tight tabular-nums">{{ $totalPendingCount }}</div>
                <div class="mt-1 flex items-center justify-between gap-1 text-[10px] sm:text-[11px]">
                    <span class="text-amber-600 font-medium whitespace-nowrap shrink-0">Pending</span>
                    <span class="font-bold text-amber-800 bg-amber-50 px-1.5 sm:px-2 py-0.5 rounded-full border border-amber-200 text-[9px] sm:text-[10px] whitespace-nowrap shrink-0">
                        Review Req.
                    </span>
                </div>
            </div>
        </div>

    </div>

    <!-- EXECUTIVE GATEWAY DIRECT PORTALS (5-COLUMN COMMAND GRID) -->
    <div class="space-y-3">
        <h3 class="text-xs font-black uppercase tracking-wider text-slate-400">
            Executive Command Portals &amp; Systems
        </h3>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            
            <!-- PORTAL 1: Finance Portal (Super Admin Exclusive) -->
            <a href="{{ route('finance.dashboard') }}" class="group bg-white p-5 rounded-3xl border border-slate-200/90 shadow-xs hover:shadow-lg hover:border-red-300 transition-all duration-300 flex flex-col justify-between relative overflow-hidden">
                <div class="absolute top-0 right-0 w-24 h-24 bg-red-500/5 rounded-bl-full pointer-events-none group-hover:scale-110 transition-transform"></div>
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <div class="w-12 h-12 rounded-2xl bg-red-50 text-[#E4262A] flex items-center justify-center border border-red-100 group-hover:bg-[#E4262A] group-hover:text-white transition-colors">
                            <x-icon name="circle-dollar-sign" class="w-6 h-6" />
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-red-100 text-[#E4262A] border border-red-200">
                            Super Admin Exclusive
                        </span>
                    </div>
                    <h4 class="text-base font-extrabold text-slate-900 group-hover:text-[#E4262A] transition-colors">
                        Finance &amp; Payroll Portal
                    </h4>
                    <p class="text-xs text-slate-500 mt-1">
                        P&amp;L Statements, Salary Structures, Corporate Tax, Accounting Journal, and Cost Analytics.
                    </p>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs font-bold text-[#E4262A]">
                    <span>Enter Portal</span>
                    <x-icon name="arrow-right" class="w-4 h-4 group-hover:translate-x-1 transition-transform" />
                </div>
            </a>

            <!-- PORTAL 2: Operations & Live Floor -->
            <a href="{{ route('admin.dashboard') }}" class="group bg-white p-5 rounded-3xl border border-slate-200/90 shadow-xs hover:shadow-lg hover:border-blue-300 transition-all duration-300 flex flex-col justify-between relative overflow-hidden">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center border border-blue-100 group-hover:bg-blue-600 group-hover:text-white transition-colors">
                            <x-icon name="layout-dashboard" class="w-6 h-6" />
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-blue-50 text-blue-700 border border-blue-200">
                            System Admin Level
                        </span>
                    </div>
                    <h4 class="text-base font-extrabold text-slate-900 group-hover:text-blue-600 transition-colors">
                        Operations &amp; Attendance
                    </h4>
                    <p class="text-xs text-slate-500 mt-1">
                        Daily operational attendance floor, check-ins, shift supervision, and overtime tracking.
                    </p>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs font-bold text-blue-600">
                    <span>View Operations</span>
                    <x-icon name="arrow-right" class="w-4 h-4 group-hover:translate-x-1 transition-transform" />
                </div>
            </a>

            <!-- PORTAL 3: User & Role Administration -->
            <a href="{{ route('admin.users.index') }}" class="group bg-white p-5 rounded-3xl border border-slate-200/90 shadow-xs hover:shadow-lg hover:border-purple-300 transition-all duration-300 flex flex-col justify-between relative overflow-hidden">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <div class="w-12 h-12 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center border border-purple-100 group-hover:bg-purple-600 group-hover:text-white transition-colors">
                            <x-icon name="shield" class="w-6 h-6" />
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-purple-50 text-purple-700 border border-purple-200">
                            {{ $userCounts['total'] }} Accounts
                        </span>
                    </div>
                    <h4 class="text-base font-extrabold text-slate-900 group-hover:text-purple-600 transition-colors">
                        User &amp; Role Governance
                    </h4>
                    <p class="text-xs text-slate-500 mt-1">
                        Manage Super Admins, System Admins, Staff supervisors, Employee accounts, and secure invitations.
                    </p>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs font-bold text-purple-600">
                    <span>Manage Roles</span>
                    <x-icon name="arrow-right" class="w-4 h-4 group-hover:translate-x-1 transition-transform" />
                </div>
            </a>

            <!-- PORTAL 4: Company Executive Reports -->
            <a href="{{ route('finance.reports.cashflow') }}" class="group bg-white p-5 rounded-3xl border border-slate-200/90 shadow-xs hover:shadow-lg hover:border-emerald-300 transition-all duration-300 flex flex-col justify-between relative overflow-hidden">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center border border-emerald-100 group-hover:bg-emerald-600 group-hover:text-white transition-colors">
                            <x-icon name="file-text" class="w-6 h-6" />
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200">
                            Audit &amp; Reporting
                        </span>
                    </div>
                    <h4 class="text-base font-extrabold text-slate-900 group-hover:text-emerald-600 transition-colors">
                        Executive Financial Reports
                    </h4>
                    <p class="text-xs text-slate-500 mt-1">
                        Comprehensive Cash Flow statement, Attendance Cost analysis, and exportable financial summaries.
                    </p>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs font-bold text-emerald-600">
                    <span>View Financial Reports</span>
                    <x-icon name="arrow-right" class="w-4 h-4 group-hover:translate-x-1 transition-transform" />
                </div>
            </a>

        </div>
    </div>

    <!-- DUAL PERSPECTIVE DEEP-DIVE: FINANCIAL COMPOSITION & WORKFORCE OPERATIONS -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        
        <!-- PANEL A: Financial Pulse & Protected Pay Policy -->
        <div class="bg-white rounded-3xl p-6 border border-slate-200/90 shadow-xs space-y-5">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <x-icon name="pie-chart" class="w-4 h-4" />
                    </div>
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900">Financial Pulse &amp; Salary Structure</h3>
                        <p class="text-[11px] text-slate-500">Breakdown for {{ $selectedMonth }}</p>
                    </div>
                </div>
                <span class="text-xs font-bold text-slate-600 font-mono">
                    Rev: LKR {{ number_format($companyRevenue, 0) }}
                </span>
            </div>

            <!-- Revenue vs Cost Progress Bar -->
            <div>
                <div class="flex justify-between text-xs font-bold text-slate-700 mb-1.5">
                    <span>Cost-to-Revenue Ratio</span>
                    <span>{{ $companyRevenue > 0 ? round(($totalExpenses / $companyRevenue) * 100, 1) : 0 }}%</span>
                </div>
                <div class="w-full h-3 bg-slate-100 rounded-full overflow-hidden flex">
                    @php
                        $expPct = $companyRevenue > 0 ? min(100, ($totalExpenses / $companyRevenue) * 100) : 0;
                        $profPct = max(0, 100 - $expPct);
                    @endphp
                    <div style="width: {{ $expPct }}%" class="bg-[#E4262A] h-full" title="Total Expenses"></div>
                    <div style="width: {{ $profPct }}%" class="bg-emerald-500 h-full" title="Net Profit"></div>
                </div>
                <div class="mt-2 flex items-center justify-between text-[11px] text-slate-500">
                    <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-[#E4262A]"></span> Expenses: LKR {{ number_format($totalExpenses, 0) }}</span>
                    <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-emerald-500"></span> Net Profit: LKR {{ number_format($netProfit, 0) }}</span>
                </div>
            </div>

            <!-- Policy Compliance Callout: Protected Base Pay -->
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                        <x-icon name="shield-check" class="w-4 h-4 text-emerald-600" />
                        Base Salary Protection Rule
                    </span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800">
                        100% Guaranteed
                    </span>
                </div>
                <p class="text-[11px] text-slate-600 leading-relaxed">
                    Basic salaries remain completely unaffected by office presence shortfalls. If office hours are under threshold, 50% deductions are strictly constrained to Overtime (OT), Work-From-Home (WFH), and Overnight compensation.
                </p>
            </div>

            <!-- Payroll Component Breakdown Grid -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 pt-2">
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Base Salaries</p>
                    <p class="text-xs font-extrabold text-slate-900 font-mono mt-1">LKR {{ number_format($totalBasic, 0) }}</p>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Overtime (OT)</p>
                    <p class="text-xs font-extrabold text-emerald-700 font-mono mt-1">LKR {{ number_format($totalOt, 0) }}</p>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Night Pay</p>
                    <p class="text-xs font-extrabold text-indigo-700 font-mono mt-1">LKR {{ number_format($totalNight, 0) }}</p>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Remote Pay</p>
                    <p class="text-xs font-extrabold text-amber-700 font-mono mt-1">LKR {{ number_format($totalRemote, 0) }}</p>
                </div>
            </div>
        </div>

        <!-- PANEL B: Live Workforce & Role Governance -->
        <div class="bg-white rounded-3xl p-6 border border-slate-200/90 shadow-xs space-y-5">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                        <x-icon name="users" class="w-4 h-4" />
                    </div>
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900">Workforce &amp; Role Distribution</h3>
                        <p class="text-[11px] text-slate-500">Status for {{ $selectedDate }}</p>
                    </div>
                </div>
                <span class="text-xs font-bold text-slate-700">
                    {{ $totalEmployees }} Active Staff
                </span>
            </div>

            <!-- Shift Status Bars -->
            <div class="grid grid-cols-2 gap-3">
                <div class="p-4 rounded-2xl bg-amber-50/60 border border-amber-200/60">
                    <div class="flex items-center justify-between text-xs font-bold text-amber-800">
                        <span class="flex items-center gap-1.5"><x-icon name="sun" class="w-4 h-4" /> Day Shift</span>
                        <span class="font-mono">09:00–17:00</span>
                    </div>
                    <div class="text-xl font-extrabold text-amber-900 mt-2 font-mono">{{ $dayShiftEmployees }}</div>
                    <p class="text-[10px] text-amber-700 mt-0.5">Primary office &amp; dev teams</p>
                </div>

                <div class="p-4 rounded-2xl bg-indigo-50/60 border border-indigo-200/60">
                    <div class="flex items-center justify-between text-xs font-bold text-indigo-800">
                        <span class="flex items-center gap-1.5"><x-icon name="moon" class="w-4 h-4" /> Night Shift</span>
                        <span class="font-mono">20:00–05:00</span>
                    </div>
                    <div class="text-xl font-extrabold text-indigo-900 mt-2 font-mono">{{ $nightShiftEmployees }}</div>
                    <p class="text-[10px] text-indigo-700 mt-0.5">Overnight operations workforce</p>
                </div>
            </div>

            <!-- Role Distribution Summary -->
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-3">
                <div class="flex items-center justify-between text-xs font-bold text-slate-800">
                    <span>Organizational Role Split</span>
                    <a href="{{ route('admin.users.index') }}" class="text-[11px] text-[#E4262A] hover:underline">Manage &rarr;</a>
                </div>
                <div class="grid grid-cols-4 gap-2 text-center">
                    <div class="p-2 rounded-xl bg-white border border-slate-200">
                        <p class="text-[9px] font-extrabold uppercase text-slate-400">Super Admin</p>
                        <p class="text-sm font-black text-red-600 font-mono mt-0.5">{{ $userCounts['super_admin'] }}</p>
                    </div>
                    <div class="p-2 rounded-xl bg-white border border-slate-200">
                        <p class="text-[9px] font-extrabold uppercase text-slate-400">System Admin</p>
                        <p class="text-sm font-black text-slate-900 font-mono mt-0.5">{{ $userCounts['admin'] }}</p>
                    </div>
                    <div class="p-2 rounded-xl bg-white border border-slate-200">
                        <p class="text-[9px] font-extrabold uppercase text-slate-400">Staff</p>
                        <p class="text-sm font-black text-slate-900 font-mono mt-0.5">{{ $userCounts['staff'] }}</p>
                    </div>
                    <div class="p-2 rounded-xl bg-white border border-slate-200">
                        <p class="text-[9px] font-extrabold uppercase text-slate-400">Employees</p>
                        <p class="text-sm font-black text-slate-900 font-mono mt-0.5">{{ $userCounts['employee'] }}</p>
                    </div>
                </div>
            </div>

            <!-- Today's Attendance Pulse Counts -->
            <div class="flex items-center justify-between text-xs pt-1 px-1 text-slate-600">
                <span>Present: <strong class="text-emerald-700">{{ $presentToday }}</strong></span>
                <span>Late: <strong class="text-amber-700">{{ $lateToday }}</strong></span>
                <span>Absent: <strong class="text-rose-700">{{ $absentToday }}</strong></span>
                <span>Leave: <strong class="text-blue-700">{{ $leaveToday }}</strong></span>
                <span>On Floor: <strong class="text-slate-900">{{ $currentlyWorking }}</strong></span>
            </div>
        </div>

    </div>

    <!-- PENDING EXECUTIVE ACTION ITEMS & RECENT AUDIT TRAIL -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        
        <!-- PENDING APPROVALS -->
        <div class="bg-white rounded-3xl p-6 border border-slate-200/90 shadow-xs space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <x-icon name="check-circle-2" class="w-4 h-4 text-amber-500" />
                    <h3 class="text-sm font-extrabold text-slate-900">Pending Executive Actions</h3>
                </div>
                <span class="text-xs font-bold px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200">
                    {{ $totalPendingCount }} Pending
                </span>
            </div>

            <div class="space-y-2.5">
                <!-- Finance Approvals -->
                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-red-50 text-[#E4262A] flex items-center justify-center">
                            <x-icon name="circle-dollar-sign" class="w-4 h-4" />
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-900">Finance &amp; P&amp;L Statements</p>
                            <p class="text-[11px] text-slate-500">Requires Super Admin approval sign-off</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-extrabold text-slate-700 font-mono">{{ $pendingFinanceApprovals }}</span>
                        <a href="{{ route('finance.profit-loss.index') }}" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 hover:border-slate-300 text-xs font-bold text-slate-700">Review</a>
                    </div>
                </div>

                <!-- Salary Adjustments -->
                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                            <x-icon name="calculator" class="w-4 h-4" />
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-900">Monthly Salary Adjustments</p>
                            <p class="text-[11px] text-slate-500">Bonuses, allowances, or loan deductions</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-extrabold text-slate-700 font-mono">{{ $pendingAdjustments }}</span>
                        <a href="{{ route('finance.adjustments.index', ['month' => $selectedMonth]) }}" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 hover:border-slate-300 text-xs font-bold text-slate-700">Review</a>
                    </div>
                </div>

                <!-- Leave Requests -->
                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center">
                            <x-icon name="calendar-x" class="w-4 h-4" />
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-900">Staff Leave Applications</p>
                            <p class="text-[11px] text-slate-500">Pending operational leaves</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-extrabold text-slate-700 font-mono">{{ $pendingLeaves }}</span>
                        <a href="{{ route('admin.leave.index') }}" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 hover:border-slate-300 text-xs font-bold text-slate-700">Review</a>
                    </div>
                </div>

                <!-- Extra Work Claims -->
                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                            <x-icon name="clock" class="w-4 h-4" />
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-900">Extra Work &amp; Overtime Claims</p>
                            <p class="text-[11px] text-slate-500">Off-day and weekend work claims</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-extrabold text-slate-700 font-mono">{{ $pendingExtraWork }}</span>
                        <a href="{{ route('admin.extra-work.index') }}" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 hover:border-slate-300 text-xs font-bold text-slate-700">Review</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- RECENT AUDIT TRAIL -->
        <div class="bg-white rounded-3xl p-6 border border-slate-200/90 shadow-xs space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <x-icon name="shield" class="w-4 h-4 text-slate-500" />
                    <h3 class="text-sm font-extrabold text-slate-900">Recent Executive Audit Log</h3>
                </div>
                <span class="text-[11px] font-bold text-slate-400 font-mono">Live Governance</span>
            </div>

            @if($recentAuditLogs->isEmpty())
                <div class="p-8 text-center text-slate-400 text-xs font-medium">
                    No security or financial audit log entries recorded yet.
                </div>
            @else
                <div class="space-y-2.5">
                    @foreach($recentAuditLogs as $log)
                        <div class="p-3 rounded-2xl bg-slate-50/80 border border-slate-100 flex items-center justify-between gap-3 text-xs">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-2 h-2 rounded-full bg-slate-400 shrink-0"></div>
                                <div class="min-w-0">
                                    <p class="font-bold text-slate-900 truncate">
                                        {{ ucfirst($log->action) }} &bull; {{ $log->entity_name ?? 'System' }}
                                    </p>
                                    <p class="text-[11px] text-slate-500 truncate">
                                        By {{ $log->user?->name ?? 'System' }} &bull; {{ $log->created_at->diffForHumans() }}
                                    </p>
                                </div>
                            </div>
                            <span class="font-mono text-[10px] text-slate-400 shrink-0">
                                {{ $log->ip_address ?? '127.0.0.1' }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

    </div>

</div>
@endsection

