<x-app-layout>
    <x-slot name="header">EPF Management</x-slot>
    <x-slot name="title">EPF Management (Employee EPF Only)</x-slot>

    <div class="space-y-6" x-data="{ remittanceModal: false }">
    <!-- Page Banner -->
    <x-page-banner 
        title="EPF Management (Employee EPF Only)" 
        subtitle="Track 8% Employee EPF deducted from monthly payroll and manage statutory remittance payments to the Department of Labour."
        icon="shield-check"
        badge="8% EMPLOYEE EPF ONLY &bull; NO EMPLOYER EPF &bull; NO ETF"
        badgeIcon="shield-check">
        <x-slot:actions>
            <div class="flex flex-wrap items-center gap-2">
                <button @click="remittanceModal = true" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-white text-slate-900 hover:bg-slate-50 transition-colors shadow-sm cursor-pointer">
                    <x-icon name="plus-circle" class="w-3.5 h-3.5 text-teal-600" />
                    <span>Record EPF Remittance</span>
                </button>
                <a href="{{ route('admin.finance.epf.export', ['month' => $selectedMonth]) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-slate-900/40 text-white hover:bg-slate-900/60 border border-white/20 transition-colors">
                    <x-icon name="download" class="w-3.5 h-3.5" />
                    <span>Export EPF Schedule (CSV)</span>
                </a>
            </div>
        </x-slot:actions>
    </x-page-banner>

    <!-- Month Selector Bar -->
    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <form method="GET" action="{{ route('admin.finance.epf.index') }}" class="flex flex-wrap items-center gap-2.5">
            <span class="text-xs font-black uppercase text-slate-500 tracking-wider">Payroll Month:</span>
            <input type="month" name="month" value="{{ $selectedMonth }}" class="text-xs font-bold rounded-xl border-slate-200 bg-slate-50 py-1.5 px-3 focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A]">
            <button type="submit" class="px-4 py-1.5 bg-[#E4262A] hover:bg-[#C91F23] text-white text-xs font-bold rounded-xl transition-all shadow-xs cursor-pointer">
                Select
            </button>
        </form>

        <div class="flex items-center gap-3">
            <span class="text-xs font-bold text-slate-600">Employee Contribution Rate:</span>
            <span class="px-2.5 py-1 rounded-full text-xs font-black bg-teal-50 text-teal-700 border border-teal-200">
                {{ $epfRate }}%
            </span>
        </div>
    </div>

    <!-- Monthly Contribution Overview Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm">
            <span class="text-xs font-black uppercase text-slate-400 tracking-wider">Gross Payroll Base</span>
            <h3 class="text-2xl font-black text-slate-900 mt-2">
                Rs. {{ number_format((float) ($currentPayroll->total_gross_salary ?? 0), 2) }}
            </h3>
            <p class="text-xs text-slate-500 font-semibold mt-1">Base for 8% employee contribution</p>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm">
            <span class="text-xs font-black uppercase text-slate-400 tracking-wider">Total Employee EPF Withheld</span>
            <h3 class="text-2xl font-black text-teal-700 mt-2">
                Rs. {{ number_format((float) ($currentPayroll->total_employee_epf ?? 0), 2) }}
            </h3>
            <p class="text-xs text-slate-500 font-semibold mt-1">8% deducted from employee salaries</p>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm">
            <span class="text-xs font-black uppercase text-slate-400 tracking-wider">Labour Dept Remittance Status</span>
            <div class="mt-2 flex items-center justify-between">
                <span class="px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider {{ ($currentPayment && $currentPayment->status === 'settled') ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                    {{ $currentPayment ? $currentPayment->status : 'Pending Remittance' }}
                </span>
                @if($currentPayment && $currentPayment->payment_reference)
                    <span class="text-xs font-bold text-slate-500 font-mono">{{ $currentPayment->payment_reference }}</span>
                @endif
            </div>
            @if($currentPayment && $currentPayment->payment_date)
                <p class="text-xs text-slate-500 font-semibold mt-1">Paid on: {{ $currentPayment->payment_date->format('M d, Y') }}</p>
            @endif
        </div>
    </div>

    <!-- Employee EPF Contribution Breakdown Schedule -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden p-5 space-y-3">
        <div class="flex items-center justify-between">
            <h4 class="text-sm font-black text-slate-900 uppercase tracking-tight">
                Employee EPF Deductions Schedule - {{ Carbon\Carbon::parse($selectedMonth.'-01')->format('F Y') }}
            </h4>
            <span class="text-xs text-slate-500 font-semibold">Form C Schedule (Employee Deductions Only)</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50 text-slate-600 text-[11px] font-black uppercase tracking-wider">
                        <th class="py-3 px-4">Employee ID</th>
                        <th class="py-3 px-4">Employee Full Name</th>
                        <th class="py-3 px-4 text-right">Gross Salary (LKR)</th>
                        <th class="py-3 px-4 text-center">Rate</th>
                        <th class="py-3 px-4 text-right">Employee EPF Deducted (LKR)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @if($currentPayroll && $currentPayroll->items->count() > 0)
                        @foreach($currentPayroll->items as $item)
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="py-3 px-4 font-bold text-slate-700">{{ $item->employee->employee_id }}</td>
                                <td class="py-3 px-4 font-black text-slate-900">{{ $item->employee->full_name }}</td>
                                <td class="py-3 px-4 text-right font-bold text-slate-800">
                                    Rs. {{ number_format((float) $item->gross_salary, 2) }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-teal-50 text-teal-700">8%</span>
                                </td>
                                <td class="py-3 px-4 text-right font-black text-teal-700">
                                    Rs. {{ number_format((float) $item->employee_epf_amount, 2) }}
                                </td>
                            </tr>
                        @endforeach
                        <tr class="bg-teal-50/70 font-black text-teal-900 border-t border-teal-200">
                            <td colspan="2" class="py-3 px-4 uppercase tracking-wider">Total Monthly EPF Remittance</td>
                            <td class="py-3 px-4 text-right text-slate-900">Rs. {{ number_format((float) $currentPayroll->total_gross_salary, 2) }}</td>
                            <td></td>
                            <td class="py-3 px-4 text-right text-teal-800 font-black text-sm">
                                Rs. {{ number_format((float) $currentPayroll->total_employee_epf, 2) }}
                            </td>
                        </tr>
                    @else
                        <tr>
                            <td colspan="5" class="py-6 text-center text-slate-400 font-medium">
                                No payroll items found for {{ Carbon\Carbon::parse($selectedMonth.'-01')->format('F Y') }}. Please generate payroll first.
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>

    <!-- Historical EPF Remittances to Department of Labour -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden p-5 space-y-3">
        <h4 class="text-sm font-black text-slate-900 uppercase tracking-tight">Statutory Remittance History (Central Bank / Labour Dept)</h4>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50 text-slate-600 text-[11px] font-black uppercase tracking-wider">
                        <th class="py-3 px-4">Period Month</th>
                        <th class="py-3 px-4 text-right">Withheld EPF (LKR)</th>
                        <th class="py-3 px-4 text-right">Remitted Amount (LKR)</th>
                        <th class="py-3 px-4">Payment Date</th>
                        <th class="py-3 px-4">Cheque / Ref No.</th>
                        <th class="py-3 px-4">Bank</th>
                        <th class="py-3 px-4 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($payments as $p)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3 px-4 font-bold text-slate-800">{{ Carbon\Carbon::parse($p->period_month)->format('M Y') }}</td>
                            <td class="py-3 px-4 text-right font-bold text-slate-800">Rs. {{ number_format((float) $p->total_employee_epf_amount, 2) }}</td>
                            <td class="py-3 px-4 text-right font-black text-emerald-700">Rs. {{ number_format((float) $p->amount_paid, 2) }}</td>
                            <td class="py-3 px-4 text-slate-600">{{ $p->payment_date ? $p->payment_date->format('M d, Y') : '-' }}</td>
                            <td class="py-3 px-4 font-mono font-bold text-slate-700">{{ $p->payment_reference }}</td>
                            <td class="py-3 px-4 text-slate-600">{{ $p->bank_name ?: '-' }}</td>
                            <td class="py-3 px-4 text-center">
                                <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase {{ $p->status === 'settled' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $p->status }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-6 text-center text-slate-400 font-medium">No remittance records recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL: RECORD EPF REMITTANCE -->
    <div x-show="remittanceModal" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" x-cloak>
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4" @click.away="remittanceModal = false">
            <h3 class="text-base font-black text-slate-900">Record EPF Remittance Payment</h3>
            <p class="text-xs text-slate-600">Record proof of statutory payment made to the EPF Department (Employee 8% contributions).</p>
            <form method="POST" action="{{ route('admin.finance.epf.storeRemittance') }}" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Period Month *</label>
                    <input type="month" name="period_month" value="{{ $selectedMonth }}" required class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Total Employee EPF Withheld (LKR) *</label>
                    <input type="number" step="0.01" name="total_employee_epf_amount" value="{{ (float) ($currentPayroll->total_employee_epf ?? 0) }}" required class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Amount Paid (LKR) *</label>
                    <input type="number" step="0.01" name="amount_paid" value="{{ (float) ($currentPayroll->total_employee_epf ?? 0) }}" required class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Payment Date *</label>
                        <input type="date" name="payment_date" value="{{ date('Y-m-d') }}" required class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Bank Name</label>
                        <input type="text" name="bank_name" placeholder="e.g. Commercial Bank" class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Payment Reference / Cheque No *</label>
                    <input type="text" name="payment_reference" required placeholder="e.g. CHQ-901234 or EPF-REMIT-202610" class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Remittance Receipt (PDF/Image)</label>
                    <input type="file" name="receipt" class="w-full text-xs font-semibold text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                </div>
                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" @click="remittanceModal = false" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-teal-600 text-white hover:bg-teal-700">Save Remittance</button>
                </div>
            </form>
        </div>
    </div>
    </div>
</x-app-layout>
