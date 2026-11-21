<x-app-layout>
    <x-slot name="header">Monthly Payroll &bull; {{ $payroll->payroll_month->format('F Y') }}</x-slot>
    <x-slot name="title">{{ $payroll->title }}</x-slot>

    <div class="space-y-6" x-data="{ markPaidModal: false }">
    <!-- Page Banner -->
    <x-page-banner 
        :title="$payroll->title" 
        subtitle="Individual employee earnings, office hours performance verification, 50% additional earnings penalty deduction, and 8% employee EPF."
        icon="dollar-sign"
        badge="SUPER ADMIN EXCLUSIVE"
        badgeIcon="shield-check">
        <x-slot:actions>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.finance.payroll.index', ['month' => $payroll->payroll_month->format('Y-m')]) }}" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold bg-white text-slate-800 hover:bg-slate-50 transition-colors shadow-sm">
                    &larr; Back to Payrolls
                </a>

                @if($payroll->status === 'draft' || $payroll->status === 'under_review')
                    <form method="POST" action="{{ route('admin.finance.payroll.approve', $payroll) }}" onsubmit="return confirm('Approve payroll for {{ $payroll->payroll_month->format('F Y') }}? Net payable of LKR {{ number_format((float) $payroll->total_net_salary, 2) }} will be locked and finalized for disbursement.');">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white transition-colors shadow-sm cursor-pointer">
                            <x-icon name="check-circle" class="w-3.5 h-3.5" />
                            <span>Approve Payroll</span>
                        </button>
                    </form>
                @elseif($payroll->status === 'approved')
                    <button @click="markPaidModal = true" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white transition-colors shadow-sm cursor-pointer">
                        <x-icon name="credit-card" class="w-3.5 h-3.5" />
                        <span>Disburse & Mark Paid</span>
                    </button>
                @endif

                <a href="{{ route('admin.finance.payroll.export', $payroll) }}" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold bg-slate-900/40 text-white hover:bg-slate-900/60 border border-white/20 transition-colors">
                    <x-icon name="download" class="w-3.5 h-3.5" />
                    <span>Export CSV</span>
                </a>
            </div>
        </x-slot:actions>
    </x-page-banner>

    <!-- Header Status Summary Card -->
    <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <span class="px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider {{ $payroll->status === 'paid' ? 'bg-emerald-100 text-emerald-800' : ($payroll->status === 'approved' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800') }}">
                Status: {{ $payroll->status }}
            </span>
            @if($payroll->status === 'approved' && $payroll->approver)
                <span class="text-xs text-slate-500 font-semibold">Approved by: <strong class="text-slate-800">{{ $payroll->approver->name }}</strong> on {{ $payroll->approved_at->format('M d, Y') }}</span>
            @elseif($payroll->status === 'paid' && $payroll->payer)
                <span class="text-xs text-slate-500 font-semibold">Paid by: <strong class="text-slate-800">{{ $payroll->payer->name }}</strong> (Ref: <code class="font-bold text-slate-800">{{ $payroll->payment_reference }}</code>)</span>
            @endif
        </div>

        @if(in_array($payroll->status, ['approved', 'paid'], true))
            <button type="button" disabled class="text-xs font-bold text-slate-400 cursor-not-allowed inline-flex items-center gap-1 opacity-60" title="Recalculation is disabled because payroll is already {{ $payroll->status }}.">
                <x-icon name="lock" class="w-3 h-3 text-slate-400" />
                <span>Recalculate All Items</span>
            </button>
        @else
            <form method="POST" action="{{ route('admin.finance.payroll.generate') }}" onsubmit="return confirm('Recalculate all items for this payroll? Attendance records and salary rates will be re-evaluated.');">
                @csrf
                <input type="hidden" name="payroll_month" value="{{ $payroll->payroll_month->format('Y-m') }}">
                <button type="submit" class="text-xs font-bold text-[#E4262A] hover:underline cursor-pointer inline-flex items-center gap-1">
                    <x-icon name="refresh-cw" class="w-3 h-3" />
                    <span>Recalculate All Items</span>
                </button>
            </form>
        @endif
    </div>

    <!-- Payroll Totals Summary Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl p-4 border border-slate-200/90 shadow-xs">
            <span class="text-[10px] font-black uppercase text-slate-400">Total Basic (Protected)</span>
            <p class="text-lg font-black text-slate-900 mt-1">Rs. {{ number_format((float) $payroll->total_basic_salary, 2) }}</p>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-200/90 shadow-xs">
            <span class="text-[10px] font-black uppercase text-rose-500">Total 50% Shortfall Deductions</span>
            <p class="text-lg font-black text-rose-600 mt-1">Rs. {{ number_format((float) $payroll->total_office_time_deductions, 2) }}</p>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-200/90 shadow-xs">
            <span class="text-[10px] font-black uppercase text-teal-600">Employee EPF (8% Only)</span>
            <p class="text-lg font-black text-teal-700 mt-1">Rs. {{ number_format((float) $payroll->total_employee_epf, 2) }}</p>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-200/90 shadow-xs">
            <span class="text-[10px] font-black uppercase text-emerald-600">Total Net Salary Payable</span>
            <p class="text-lg font-black text-emerald-700 mt-1">Rs. {{ number_format((float) $payroll->total_net_salary, 2) }}</p>
        </div>
    </div>

    <!-- Employee Items Table -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden space-y-3 p-5">
        <div class="flex items-center justify-between">
            <h4 class="text-sm font-black text-slate-900 uppercase tracking-tight">Employee Breakdown ({{ $payroll->items->count() }} Employees)</h4>
            <span class="text-xs text-slate-500 font-semibold">Rule: 50% penalty on additional earnings if actual office hours &lt; required office hours</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50 text-slate-600 text-[11px] font-black uppercase tracking-wider">
                        <th class="py-3 px-3">Employee</th>
                        <th class="py-3 px-3 text-right">Basic Salary</th>
                        <th class="py-3 px-3 text-center">
                            <div>Office Hours (Req / Act / Diff)</div>
                            <div class="text-[9px] font-bold text-slate-400 normal-case tracking-normal">Mon–Fri 9:00 AM – 5:00 PM Office Work</div>
                        </th>
                        <th class="py-3 px-3 text-center">Office Hours Status</th>
                        <th class="py-3 px-3 text-right">OT Pay</th>
                        <th class="py-3 px-3 text-right">Weekend</th>
                        <th class="py-3 px-3 text-right">WFH / Night</th>
                        <th class="py-3 px-3 text-right">Adjusted Add. Pay</th>
                        <th class="py-3 px-3 text-right font-black">Gross Salary</th>
                        <th class="py-3 px-3 text-right">Employee EPF (8%)</th>
                        <th class="py-3 px-3 text-right">Net Payable</th>
                        <th class="py-3 px-3 text-center">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($payroll->items as $item)
                        <tr class="hover:bg-slate-50/80 transition-colors {{ $item->is_office_time_reduced ? 'bg-amber-50/20' : '' }}">
                            <td class="py-3 px-3">
                                <div class="font-bold text-slate-900">{{ $item->employee?->full_name ?? 'Employee #' . $item->employee_id }}</div>
                                <div class="text-[10px] text-slate-400 font-bold">{{ $item->employee?->employee_id ?? 'N/A' }} &bull; {{ $item->payslip_number }}</div>
                            </td>
                            <td class="py-3 px-3 text-right font-black text-slate-800">
                                Rs. {{ number_format((float) $item->basic_salary, 2) }}
                                <span class="text-[9px] text-emerald-600 font-semibold block">Unchanged</span>
                            </td>
                            <td class="py-3 px-3 text-center">
                                <div class="font-bold text-slate-700">
                                    {{ number_format((float) $item->required_office_hours, 1) }} / {{ number_format((float) $item->actual_office_hours, 1) }}h
                                </div>
                                @if($item->shortfall_hours > 0.05)
                                    <span class="text-[10px] font-black text-rose-600 block">
                                        Diff: -{{ number_format((float) $item->shortfall_hours, 1) }}h
                                    </span>
                                @else
                                    <span class="text-[10px] font-bold text-emerald-600 block">
                                        Diff: +{{ number_format((float) $item->actual_office_hours - (float) $item->required_office_hours, 1) }}h
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-center">
                                @if($item->is_office_time_reduced)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-100 text-rose-800 border border-rose-200" title="Office shortfall: {{ number_format($item->shortfall_hours, 1) }}h. 50% reduction (-Rs. {{ number_format((float) $item->office_time_deduction_amount, 2) }}) applied to combined additional pay. Basic salary unchanged.">
                                        Below Req. (-50% Add. Pay)
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800 border border-emerald-200">
                                        Req. Met (100% Add. Pay)
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-right">
                                <div class="font-bold text-slate-800">Rs. {{ number_format((float) $item->adjusted_ot_amount, 2) }}</div>
                                <div class="text-[10px] text-slate-400">{{ number_format((float) $item->ot_hours, 1) }}h OT</div>
                            </td>
                            <td class="py-3 px-3 text-right">
                                <div class="font-bold text-slate-800">Rs. {{ number_format((float) $item->adjusted_weekend_amount, 2) }}</div>
                                <div class="text-[10px] text-slate-400">{{ $item->weekend_days }} days</div>
                            </td>
                            <td class="py-3 px-3 text-right">
                                <div class="font-bold text-slate-800">Rs. {{ number_format((float) ($item->adjusted_wfh_allowance + $item->adjusted_overnight_amount), 2) }}</div>
                                <div class="text-[10px] text-slate-400">{{ $item->wfh_days }}d WFH / {{ (int) $item->overnight_hours }}d Night</div>
                            </td>
                            <td class="py-3 px-3 text-right">
                                <div class="font-bold {{ $item->is_office_time_reduced ? 'text-amber-700' : 'text-slate-800' }}">
                                    Rs. {{ number_format((float) ($item->total_additional_earnings - $item->office_time_deduction_amount), 2) }}
                                </div>
                                @if($item->is_office_time_reduced)
                                    <span class="text-[9px] text-slate-400 block font-normal">Orig: Rs. {{ number_format((float) $item->total_additional_earnings, 0) }}</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-right font-black text-slate-900">
                                Rs. {{ number_format((float) $item->gross_salary, 2) }}
                            </td>
                            <td class="py-3 px-3 text-right font-black text-teal-700">
                                Rs. {{ number_format((float) $item->employee_epf_amount, 2) }}
                            </td>
                            <td class="py-3 px-3 text-right font-black text-emerald-700">
                                Rs. {{ number_format((float) $item->net_salary, 2) }}
                            </td>
                            <td class="py-3 px-3 text-center">
                                <a href="{{ route('admin.finance.payroll.payslip', [$payroll, $item]) }}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold bg-slate-100 hover:bg-slate-200 text-slate-800 transition-colors">
                                    <x-icon name="file-text" class="w-3.5 h-3.5" />
                                    <span>Payslip</span>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL: MARK AS PAID -->
    <div x-show="markPaidModal" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" x-cloak>
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4" @click.away="markPaidModal = false">
            <h3 class="text-base font-black text-slate-900">Disburse & Mark Payroll as Paid</h3>
            <p class="text-xs text-slate-600">Enter bank transfer / cheque batch reference for this payroll disbursement.</p>
            <form method="POST" action="{{ route('admin.finance.payroll.markPaid', $payroll) }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Payment Reference *</label>
                    <input type="text" name="payment_reference" required placeholder="e.g. BATCH-SAL-202610-COMMERCIAL" class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Notes (Optional)</label>
                    <textarea name="notes" rows="2" class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5" placeholder="e.g. Transferred via Commercial Bank Corporate portal"></textarea>
                </div>
                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" @click="markPaidModal = false" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-emerald-600 text-white hover:bg-emerald-700">Confirm Payment</button>
                </div>
            </form>
        </div>
    </div>
    </div>
</x-app-layout>
