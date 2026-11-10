@extends('finance.layouts.app', ['title' => 'Executive Finance Dashboard', 'headerTitle' => 'Executive Finance Command Center'])

@section('content')
<div class="space-y-6">

    <!-- TOP FILTER BAR -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-base font-extrabold text-slate-900 tracking-tight">Financial Overview</h2>
            <p class="text-xs text-slate-600">Reporting Period: <span class="font-bold text-slate-800">{{ \Carbon\Carbon::createFromFormat('Y-m', $selectedMonth)->format('F Y') }}</span></p>
        </div>

        <form method="GET" action="{{ route('finance.dashboard') }}" class="flex flex-wrap items-center gap-2">
            <a href="{{ route('finance.dashboard', ['month' => $previousMonth]) }}"
               class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition">
                &larr; Previous Month
            </a>
            <input type="month" name="month" value="{{ $selectedMonth }}"
                   class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
            <button type="submit"
                    class="px-3.5 py-1.5 rounded-lg bg-[#E4262A] text-white text-xs font-semibold hover:bg-[#c71d21] transition shadow-xs">
                Filter Period
            </button>
            <a href="{{ route('finance.dashboard', ['month' => date('Y-m')]) }}"
               class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition">
                Current
            </a>
        </form>
    </div>

    <!-- 11 KPI METRIC CARDS -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6 gap-3 sm:gap-4">
        <!-- 1. Total Employees -->
        <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between text-slate-500 mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Active Staff</span>
                <i data-lucide="users" class="w-4 h-4 text-slate-600"></i>
            </div>
            <div class="text-xl font-extrabold text-slate-900 font-mono">{{ number_format($totalEmployees) }}</div>
            <div class="text-[10px] text-slate-600 mt-1">Total active headcount</div>
        </div>

        <!-- 2. Basic Salaries -->
        <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between text-slate-500 mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Basic Payroll</span>
                <i data-lucide="shield-check" class="w-4 h-4 text-emerald-600"></i>
            </div>
            <div class="text-base sm:text-lg font-extrabold text-slate-900 font-mono">LKR {{ number_format($totalBasic, 0) }}</div>
            <div class="text-[10px] text-emerald-600 font-medium mt-1">Protected base pay</div>
        </div>

        <!-- 3. Gross Payroll -->
        <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between text-slate-500 mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Gross Payroll</span>
                <i data-lucide="briefcase" class="w-4 h-4 text-blue-600"></i>
            </div>
            <div class="text-base sm:text-lg font-extrabold text-blue-700 font-mono">LKR {{ number_format($totalGross, 0) }}</div>
            <div class="text-[10px] text-slate-600 mt-1">Base + OT + Night + Allw</div>
        </div>

        <!-- 4. OT Payments -->
        <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between text-slate-500 mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Total OT</span>
                <i data-lucide="clock" class="w-4 h-4 text-amber-600"></i>
            </div>
            <div class="text-base sm:text-lg font-extrabold text-slate-900 font-mono">LKR {{ number_format($totalOt, 0) }}</div>
            <div class="text-[10px] text-amber-700 font-medium mt-1">Post-adjustment payable</div>
        </div>

        <!-- 5. Night Work Payments -->
        <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between text-slate-500 mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Night Pay</span>
                <i data-lucide="moon" class="w-4 h-4 text-indigo-600"></i>
            </div>
            <div class="text-base sm:text-lg font-extrabold text-slate-900 font-mono">LKR {{ number_format($totalNight, 0) }}</div>
            <div class="text-[10px] text-slate-600 mt-1">By distinct night days</div>
        </div>

        <!-- 6. Total Deductions -->
        <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between text-slate-500 mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Deductions</span>
                <i data-lucide="minus-circle" class="w-4 h-4 text-rose-600"></i>
            </div>
            <div class="text-base sm:text-lg font-extrabold text-rose-600 font-mono">LKR {{ number_format($totalDeductions, 0) }}</div>
            <div class="text-[10px] text-slate-600 mt-1">Taxes + Advances + Loans</div>
        </div>

        <!-- 7. Net Payroll -->
        <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between text-slate-500 mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Net Payroll</span>
                <i data-lucide="credit-card" class="w-4 h-4 text-purple-600"></i>
            </div>
            <div class="text-base sm:text-lg font-extrabold text-purple-700 font-mono">LKR {{ number_format($totalNet, 0) }}</div>
            <div class="text-[10px] text-slate-600 mt-1">Total bank disbursement</div>
        </div>

        <!-- 8. Company Income -->
        <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between text-slate-500 mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Gross Income</span>
                <i data-lucide="trending-up" class="w-4 h-4 text-emerald-600"></i>
            </div>
            <div class="text-base sm:text-lg font-extrabold text-emerald-600 font-mono">LKR {{ number_format($companyIncome, 0) }}</div>
            <div class="text-[10px] text-slate-600 mt-1">From P&L / Receipts</div>
        </div>

        <!-- 9. Company Expenses -->
        <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between text-slate-500 mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Total Expenses</span>
                <i data-lucide="trending-down" class="w-4 h-4 text-amber-600"></i>
            </div>
            <div class="text-base sm:text-lg font-extrabold text-amber-700 font-mono">LKR {{ number_format($companyExpenses, 0) }}</div>
            <div class="text-[10px] text-slate-600 mt-1">COS + Opex + Finance</div>
        </div>

        <!-- 10. Net Profit -->
        <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between text-slate-500 mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Net Profit</span>
                <i data-lucide="pie-chart" class="w-4 h-4 {{ $netProfit >= 0 ? 'text-emerald-600' : 'text-rose-600' }}"></i>
            </div>
            <div class="text-base sm:text-lg font-extrabold {{ $netProfit >= 0 ? 'text-emerald-700' : 'text-rose-700' }} font-mono">
                LKR {{ number_format($netProfit, 0) }}
            </div>
            <div class="text-[10px] text-slate-600 mt-1">After tax provision</div>
        </div>

        <!-- 11. Tax Payable -->
        <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-2xs col-span-2 sm:col-span-1">
            <div class="flex items-center justify-between text-slate-500 mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Tax Payable</span>
                <i data-lucide="receipt" class="w-4 h-4 text-[#E4262A]"></i>
            </div>
            <div class="text-base sm:text-lg font-extrabold text-[#E4262A] font-mono">LKR {{ number_format($taxPayable, 0) }}</div>
            <div class="text-[10px] text-slate-600 mt-1">IRD APIT + Corp + VAT</div>
        </div>
    </div>

    <!-- QUICK ACTIONS -->
    <div class="bg-gradient-to-r from-slate-900 to-slate-800 text-white p-5 rounded-2xl shadow-sm flex flex-col md:flex-row items-center justify-between gap-4">
        <div>
            <h3 class="text-sm font-extrabold tracking-tight">Finance Action Shortcuts</h3>
            <p class="text-xs text-slate-300 mt-0.5">Quickly initiate calculations, prepare statements, or review audit trails.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('finance.payroll.index') }}" class="px-3.5 py-1.5 rounded-lg bg-[#E4262A] text-white text-xs font-semibold hover:bg-[#c71d21] transition shadow-xs flex items-center gap-1.5">
                <i data-lucide="play" class="w-3.5 h-3.5"></i> Run Monthly Payroll
            </a>
            <a href="{{ route('finance.profit-loss.create') }}" class="px-3.5 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-white text-xs font-semibold transition border border-white/10 flex items-center gap-1.5">
                <i data-lucide="plus-circle" class="w-3.5 h-3.5"></i> Enter P&L
            </a>
            <a href="{{ route('finance.tax.index') }}" class="px-3.5 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-white text-xs font-semibold transition border border-white/10 flex items-center gap-1.5">
                <i data-lucide="receipt" class="w-3.5 h-3.5"></i> Calculate Taxes
            </a>
            <a href="{{ route('finance.reports.index') }}" class="px-3.5 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-white text-xs font-semibold transition border border-white/10 flex items-center gap-1.5">
                <i data-lucide="download" class="w-3.5 h-3.5"></i> Export Reports
            </a>
        </div>
    </div>

    <!-- 6 CHARTS GRID -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        <!-- Chart 1: Monthly Income vs Expenses Trend -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900 tracking-tight">1. Monthly Income vs Expenses</h3>
                    <p class="text-[11px] text-slate-600">6-Month Trend (Figures in '000 LKR)</p>
                </div>
                <span class="p-2 bg-slate-50 rounded-lg text-slate-500">
                    <i data-lucide="bar-chart" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="h-64">
                <canvas id="chartIncomeVsExpense"></canvas>
            </div>
        </div>

        <!-- Chart 2: Monthly Profit & Loss Trend -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900 tracking-tight">2. Monthly Net Profit Trend</h3>
                    <p class="text-[11px] text-slate-600">Net Profit After Tax trajectory ('000 LKR)</p>
                </div>
                <span class="p-2 bg-slate-50 rounded-lg text-slate-500">
                    <i data-lucide="trending-up" class="w-4 h-4 text-emerald-600"></i>
                </span>
            </div>
            <div class="h-64">
                <canvas id="chartProfitTrend"></canvas>
            </div>
        </div>

        <!-- Chart 3: Employee Salary Distribution -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900 tracking-tight">3. Employee Salary Distribution</h3>
                    <p class="text-[11px] text-slate-600">Basic salary brackets across all 362 employees</p>
                </div>
                <span class="p-2 bg-slate-50 rounded-lg text-slate-500">
                    <i data-lucide="pie-chart" class="w-4 h-4 text-blue-600"></i>
                </span>
            </div>
            <div class="h-64 flex items-center justify-center">
                <canvas id="chartSalaryDist"></canvas>
            </div>
        </div>

        <!-- Chart 4: Salary vs Overtime vs Night Payments -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900 tracking-tight">4. Salary vs OT vs Night Work</h3>
                    <p class="text-[11px] text-slate-600">Compensation component breakdown for {{ $selectedMonth }}</p>
                </div>
                <span class="p-2 bg-slate-50 rounded-lg text-slate-500">
                    <i data-lucide="layers" class="w-4 h-4 text-amber-600"></i>
                </span>
            </div>
            <div class="h-64 flex items-center justify-center">
                <canvas id="chartCompBreakdown"></canvas>
            </div>
        </div>

        <!-- Chart 5: Monthly Payroll Comparison -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900 tracking-tight">5. Monthly Payroll Trajectory</h3>
                    <p class="text-[11px] text-slate-600">Historical Gross Payroll disbursements ('000 LKR)</p>
                </div>
                <span class="p-2 bg-slate-50 rounded-lg text-slate-500">
                    <i data-lucide="wallet" class="w-4 h-4 text-purple-600"></i>
                </span>
            </div>
            <div class="h-64">
                <canvas id="chartPayrollHistory"></canvas>
            </div>
        </div>

        <!-- Chart 6: Tax Payable Summary -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900 tracking-tight">6. Tax Payable Summary</h3>
                    <p class="text-[11px] text-slate-600">Estimated Sri Lankan IRD obligations (LKR)</p>
                </div>
                <span class="p-2 bg-slate-50 rounded-lg text-slate-500">
                    <i data-lucide="receipt" class="w-4 h-4 text-[#E4262A]"></i>
                </span>
            </div>
            <div class="h-64 flex items-center justify-center">
                <canvas id="chartTaxSummary"></canvas>
            </div>
        </div>

    </div>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const months = @json($trendMonths);
    const incomeData = @json($incomeTrend);
    const expenseData = @json($expenseTrend);
    const profitData = @json($profitTrend);
    const salaryBands = @json($salaryBands);

    // Chart 1: Income vs Expense
    new Chart(document.getElementById('chartIncomeVsExpense'), {
        type: 'bar',
        data: {
            labels: months,
            datasets: [
                {
                    label: 'Income (K LKR)',
                    data: incomeData,
                    backgroundColor: '#10B981',
                    borderRadius: 6
                },
                {
                    label: 'Expenses (K LKR)',
                    data: expenseData,
                    backgroundColor: '#F59E0B',
                    borderRadius: 6
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } }
        }
    });

    // Chart 2: Net Profit Trend
    new Chart(document.getElementById('chartProfitTrend'), {
        type: 'line',
        data: {
            labels: months,
            datasets: [{
                label: 'Net Profit (K LKR)',
                data: profitData,
                borderColor: '#10B981',
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                tension: 0.3,
                fill: true,
                pointRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } }
        }
    });

    // Chart 3: Salary Distribution
    new Chart(document.getElementById('chartSalaryDist'), {
        type: 'doughnut',
        data: {
            labels: Object.keys(salaryBands),
            datasets: [{
                data: Object.values(salaryBands),
                backgroundColor: ['#60A5FA', '#3B82F6', '#1D4ED8', '#1E3A8A']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } }
        }
    });

    // Chart 4: Compensation Breakdown
    new Chart(document.getElementById('chartCompBreakdown'), {
        type: 'pie',
        data: {
            labels: ['Basic Salary', 'Overtime (OT)', 'Night Work'],
            datasets: [{
                data: [
                    {{ $compBasic }},
                    {{ $compOt }},
                    {{ $compNight }}
                ],
                backgroundColor: ['#3B82F6', '#F59E0B', '#6366F1']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } }
        }
    });

    // Chart 5: Payroll Trajectory
    new Chart(document.getElementById('chartPayrollHistory'), {
        type: 'bar',
        data: {
            labels: months,
            datasets: [{
                label: 'Gross Payroll (K LKR)',
                data: expenseData,
                backgroundColor: '#8B5CF6',
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } }
        }
    });

    // Chart 6: Tax Payable Summary
    new Chart(document.getElementById('chartTaxSummary'), {
        type: 'doughnut',
        data: {
            labels: ['Employee APIT', '30% Corporate Tax', '18% VAT Est.'],
            datasets: [{
                data: [
                    {{ $taxEmployeeApit }},
                    {{ $taxCompany }},
                    {{ $taxVat }}
                ],
                backgroundColor: ['#EF4444', '#F97316', '#F59E0B']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } }
        }
    });
});
</script>
@endpush

