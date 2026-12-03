<x-app-layout>
    <x-slot name="header">Monthly Payroll</x-slot>
    <x-slot name="title">Monthly Payroll</x-slot>

    <div class="space-y-6">
    <!-- Page Banner -->
    <x-page-banner 
        title="Monthly Payroll Management" 
        subtitle="Automated salary calculation with {{ (float) finance_setting('office_reduction_penalty_percent', 50) }}% office-time reduction rule, {{ (float) finance_setting('employee_epf_rate', 8) }}% Employee EPF withholding, and payslip generation."
        icon="dollar-sign"
        badge="SUPER ADMIN EXCLUSIVE"
        badgeIcon="shield-check">
        <x-slot:actions>
            @if($currentPayroll && in_array($currentPayroll->status, ['approved', 'paid'], true))
                <button type="button" disabled data-theme-ignore class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold bg-white/10 text-white/75 cursor-not-allowed border border-white/20 backdrop-blur-md shadow-xs" title="Recalculation is disabled because payroll is already {{ $currentPayroll->status }}.">
                    <x-icon name="lock" class="w-3.5 h-3.5 text-white/75" />
                    <span>Generate / Recalculate Payroll</span>
                </button>
            @else
                @php
                    $payrollMonthLabel = \Carbon\Carbon::parse($selectedMonth.'-01')->format('F Y');
                    $payrollGenConfirm = [
                        'title' => "Generate payroll for {$payrollMonthLabel}?",
                        'message' => "Generate payroll for {$selectedMonth}? Salary, overtime, EPF, ETF, and tax will be calculated from attendance.",
                        'variant' => 'warning',
                        'icon' => 'refresh',
                        'confirmText' => 'Generate / Recalculate',
                        'submittingText' => 'Generating…',
                    ];
                    if ($currentPayroll) {
                        $payrollGenConfirm['details'] = [
                            ['label' => 'Employees Included', 'value' => (string) $currentPayroll->total_employees],
                        ];
                    }
                @endphp
                <form method="POST" action="{{ route('admin.finance.payroll.generate') }}" class="flex items-center gap-2" data-confirm='@json($payrollGenConfirm)'>
                    @csrf
                    <input type="hidden" name="payroll_month" value="{{ $selectedMonth }}">
                    <button type="submit" data-theme-ignore class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-black bg-white dark:bg-white hover:bg-[#F4F6F8] dark:hover:bg-[#F4F6F8] text-[#C71D21] border border-white/80 transition-all shadow-md shadow-black/10 cursor-pointer">
                        <x-icon name="refresh-cw" class="w-3.5 h-3.5 text-[#C71D21]" />
                        <span>Generate / Recalculate Payroll</span>
                    </button>
                </form>
            @endif
        </x-slot:actions>
    </x-page-banner>

    <!-- Month Selector Bar -->
    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <form method="GET" action="{{ route('admin.finance.payroll.index') }}" class="flex flex-wrap items-center gap-2.5">
            <span class="text-xs font-black uppercase text-slate-500 tracking-wider">Payroll Month:</span>
            <input type="month" name="month" value="{{ $selectedMonth }}" class="text-xs font-bold rounded-xl border-slate-200 bg-slate-50 py-1.5 px-3 focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A]">
            <button type="submit" class="px-4 py-1.5 bg-[#E4262A] hover:bg-[#C91F23] text-white text-xs font-bold rounded-xl transition-all shadow-xs cursor-pointer">
                Select Month
            </button>
        </form>

        @if($currentPayroll)
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.finance.payroll.show', $currentPayroll) }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-bold bg-slate-900 text-white hover:bg-slate-800 transition-colors">
                    <span>View Payroll Details &rarr;</span>
                </a>
                <a href="{{ route('admin.finance.payroll.export', $currentPayroll) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-bold border border-slate-200 text-slate-700 hover:bg-slate-50 transition-colors">
                    <x-icon name="download" class="w-3.5 h-3.5 text-[#E4262A]" />
                    <span>CSV</span>
                </a>
            </div>
        @endif
    </div>

    @if($currentPayroll)
        <!-- Current Month Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm">
                <span class="text-xs font-black uppercase text-slate-400 tracking-wider">Total Gross Salary</span>
                <h3 class="text-2xl font-black text-slate-900 mt-2">{{ finance_money($currentPayroll->total_gross_salary) }}</h3>
                <p class="text-xs text-slate-500 font-semibold mt-1">{{ $currentPayroll->total_employees }} Employees Included</p>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-black uppercase text-slate-400 tracking-wider">Office {{ (float) finance_setting('office_reduction_penalty_percent', 50) }}% Shortfall Deductions</span>
                    <span class="px-1.5 py-0.5 rounded bg-rose-50 text-[10px] font-black text-rose-600">PENALTY</span>
                </div>
                <h3 class="text-2xl font-black text-rose-600 mt-2">{{ finance_money($currentPayroll->total_office_time_deductions) }}</h3>
                <p class="text-xs text-slate-500 font-semibold mt-1">Deducted from additional earnings only</p>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm">
                <span class="text-xs font-black uppercase text-slate-400 tracking-wider">Employee EPF ({{ (float) finance_setting('employee_epf_rate', 8) }}% Only)</span>
                <h3 class="text-2xl font-black text-teal-700 mt-2">{{ finance_money($currentPayroll->total_employee_epf) }}</h3>
                <p class="text-xs text-slate-500 font-semibold mt-1">Withheld for Labour Dept remittance</p>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm">
                <span class="text-xs font-black uppercase text-slate-400 tracking-wider">Net Salary Payable</span>
                <h3 class="text-2xl font-black text-emerald-700 mt-2">{{ finance_money($currentPayroll->total_net_salary) }}</h3>
                <div class="flex items-center justify-between text-xs mt-1">
                    <span class="font-semibold text-slate-500">Disbursement Status:</span>
                    <span class="font-bold px-2 py-0.5 rounded text-[10px] uppercase {{ $currentPayroll->status === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                        {{ $currentPayroll->status }}
                    </span>
                </div>
            </div>
        </div>
    @else
        <div class="bg-white rounded-2xl p-10 border border-slate-200/90 text-center space-y-3">
            <div class="w-12 h-12 rounded-2xl bg-red-50 text-[#E4262A] mx-auto flex items-center justify-center">
                <x-icon name="calendar" class="w-6 h-6" />
            </div>
            <h3 class="text-base font-black text-slate-800">No Payroll Record Found for {{ Carbon\Carbon::parse($selectedMonth.'-01')->format('F Y') }}</h3>
            <p class="text-xs text-slate-500 max-w-md mx-auto">Click below to automatically calculate working hours, overtime, weekend work, remote allowances, and {{ (float) finance_setting('office_reduction_penalty_percent', 50) }}% office shortfall deductions for all active employees.</p>
            @php
                $emptyMonthLabel = \Carbon\Carbon::parse($selectedMonth.'-01')->format('F Y');
                $emptyPayrollConfirm = [
                    'title' => "Generate payroll for {$emptyMonthLabel}?",
                    'message' => "Generate payroll for {$emptyMonthLabel}? Salary, overtime, EPF, ETF, and tax will be calculated from attendance.",
                    'variant' => 'warning',
                    'icon' => 'refresh',
                    'confirmText' => 'Generate Payroll',
                    'submittingText' => 'Generating…',
                ];
            @endphp
            <form method="POST" action="{{ route('admin.finance.payroll.generate') }}" data-confirm='@json($emptyPayrollConfirm)'>
                @csrf
                <input type="hidden" name="payroll_month" value="{{ $selectedMonth }}">
                <button type="submit" class="px-5 py-2.5 bg-[#E4262A] hover:bg-[#C91F23] text-white text-xs font-bold rounded-xl transition-all shadow-md cursor-pointer">
                    Calculate & Generate {{ Carbon\Carbon::parse($selectedMonth.'-01')->format('F Y') }} Payroll
                </button>
            </form>
        </div>
    @endif

    <!-- Past Payroll Records Table -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden space-y-3 p-5">
        <h4 class="text-sm font-black text-slate-900 uppercase tracking-tight">Recent Payroll Periods</h4>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50 text-slate-500 text-[11px] font-black uppercase tracking-wider">
                        <th class="py-3 px-4">Period Month</th>
                        <th class="py-3 px-4">Title</th>
                        <th class="py-3 px-4">Employees</th>
                        <th class="py-3 px-4 text-right">Gross Total ({{ finance_currency_code() }})</th>
                        <th class="py-3 px-4 text-right">Office Reductions ({{ finance_currency_code() }})</th>
                        <th class="py-3 px-4 text-right">Employee EPF {{ (float) finance_setting('employee_epf_rate', 8) }}% ({{ finance_currency_code() }})</th>
                        <th class="py-3 px-4 text-right">Net Payable ({{ finance_currency_code() }})</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-center">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($pastPayrolls as $p)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3 px-4 font-bold text-slate-800">{{ $p->payroll_month->format('M Y') }}</td>
                            <td class="py-3 px-4 text-slate-600">{{ $p->title }}</td>
                            <td class="py-3 px-4 font-bold text-slate-700">{{ $p->total_employees }}</td>
                            <td class="py-3 px-4 text-right font-bold text-slate-800">{{ finance_money($p->total_gross_salary) }}</td>
                            <td class="py-3 px-4 text-right font-bold text-rose-600">{{ finance_money($p->total_office_time_deductions) }}</td>
                            <td class="py-3 px-4 text-right font-bold text-teal-700">{{ finance_money($p->total_employee_epf) }}</td>
                            <td class="py-3 px-4 text-right font-black text-emerald-700">{{ finance_money($p->total_net_salary) }}</td>
                            <td class="py-3 px-4 text-center">
                                <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase {{ $p->status === 'paid' ? 'bg-emerald-100 text-emerald-800' : ($p->status === 'approved' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800') }}">
                                    {{ $p->status }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center space-x-1.5">
                                <a href="{{ route('admin.finance.payroll.show', $p) }}" class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-slate-100 hover:bg-slate-200 text-slate-800 transition-colors">
                                    View Details
                                </a>
                                <a href="{{ route('admin.finance.payroll.export', $p) }}" class="p-1 text-slate-500 hover:text-[#E4262A]" title="Export CSV">
                                    <x-icon name="download" class="w-3.5 h-3.5 inline" />
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-6 text-center text-slate-500 font-medium">No past payroll records yet. Select a month and click Generate Payroll above to create the first run.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($pastPayrolls->hasPages())
            <div class="pt-2">
                {{ $pastPayrolls->links() }}
            </div>
        @endif
    </div>
    </div>
</x-app-layout>
