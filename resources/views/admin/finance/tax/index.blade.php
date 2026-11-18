<x-app-layout>
    <x-slot name="header">Tax Management</x-slot>
    <x-slot name="title">Tax Management</x-slot>

    <div class="space-y-6" x-data="{ configModal: false, paymentModal: false, selectedAssessmentId: null }">
    <!-- Page Banner -->
    <x-page-banner 
        title="Corporate Tax Management" 
        subtitle="Manage statutory corporate income tax (CIT) assessments, quarterly estimates, and Inland Revenue Department (IRD) payments."
        icon="scale"
        badge="SUPER ADMIN EXCLUSIVE"
        badgeIcon="shield-check">
        <x-slot:actions>
            <button @click="configModal = true" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-white text-slate-900 hover:bg-slate-50 transition-colors shadow-sm cursor-pointer">
                <x-icon name="settings" class="w-3.5 h-3.5 text-indigo-600" />
                <span>Configure Tax Rates</span>
            </button>
        </x-slot:actions>
    </x-page-banner>

    <!-- Tax Parameters & Current Liability Overview -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm">
            <span class="text-xs font-black uppercase text-slate-400 tracking-wider">Applicable Tax Rate</span>
            <h3 class="text-2xl font-black text-indigo-700 mt-2">
                {{ $config->standard_rate_percent ?? 30 }}%
            </h3>
            <p class="text-xs text-slate-500 font-semibold mt-1">
                Assessment Year: <strong class="text-slate-800">{{ $config->tax_year ?? $taxYearShort }}</strong>
                <span class="block text-[11px] text-slate-400 mt-0.5">{{ $assessmentRange['description'] }}</span>
            </p>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm">
            <span class="text-xs font-black uppercase text-slate-400 tracking-wider">Estimated Tax Payable (MTD)</span>
            <h3 class="text-2xl font-black text-slate-900 mt-2">
                Rs. {{ number_format((float) ($currentAssessment->estimated_tax_payable ?? 0), 2) }}
            </h3>
            <p class="text-xs text-slate-500 font-semibold mt-1">Based on Accounting Profit Before Tax</p>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm">
            <span class="text-xs font-black uppercase text-slate-400 tracking-wider">Outstanding Tax Liability</span>
            <h3 class="text-2xl font-black {{ ($currentAssessment && $currentAssessment->outstanding_tax > 0) ? 'text-amber-600' : 'text-emerald-600' }} mt-2">
                Rs. {{ number_format((float) ($currentAssessment->outstanding_tax ?? 0), 2) }}
            </h3>
            <div class="mt-1 flex items-center justify-between text-xs">
                <span class="text-slate-500 font-semibold">Total Paid: Rs. {{ number_format((float) ($currentAssessment->tax_payments ?? 0), 2) }}</span>
                @if($currentAssessment && $currentAssessment->outstanding_tax > 0)
                    <button @click="selectedAssessmentId = {{ $currentAssessment->id }}; paymentModal = true" class="text-xs font-bold text-indigo-600 hover:underline cursor-pointer">
                        + Pay Now
                    </button>
                @endif
            </div>
        </div>
    </div>

    <!-- Monthly Tax Assessments Table -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden p-5 space-y-3">
        <h4 class="text-sm font-black text-slate-900 uppercase tracking-tight">Tax Assessments & Provisions Schedule</h4>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50 text-slate-600 text-[11px] font-black uppercase tracking-wider">
                        <th class="py-3 px-4">Period Month</th>
                        <th class="py-3 px-4 text-right">Accounting Profit (LKR)</th>
                        <th class="py-3 px-4 text-center">Tax Rate</th>
                        <th class="py-3 px-4 text-right">Estimated Tax (LKR)</th>
                        <th class="py-3 px-4 text-right">Tax Paid (LKR)</th>
                        <th class="py-3 px-4 text-right">Outstanding (LKR)</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-center">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($assessments as $ass)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3 px-4 font-bold text-slate-800">{{ $ass->period_month ? $ass->period_month->format('M Y') : $ass->financial_year }}</td>
                            <td class="py-3 px-4 text-right font-medium text-slate-700">Rs. {{ number_format((float) $ass->accounting_profit_before_tax, 2) }}</td>
                            <td class="py-3 px-4 text-center">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-50 text-indigo-700">{{ $ass->applicable_tax_rate }}%</span>
                            </td>
                            <td class="py-3 px-4 text-right font-bold text-slate-900">Rs. {{ number_format((float) $ass->estimated_tax_payable, 2) }}</td>
                            <td class="py-3 px-4 text-right font-bold text-emerald-700">Rs. {{ number_format((float) $ass->tax_payments, 2) }}</td>
                            <td class="py-3 px-4 text-right font-black {{ $ass->outstanding_tax > 0 ? 'text-amber-600' : 'text-slate-400' }}">
                                Rs. {{ number_format((float) $ass->outstanding_tax, 2) }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase {{ $ass->status === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $ass->status }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if($ass->outstanding_tax > 0)
                                    <button @click="selectedAssessmentId = {{ $ass->id }}; paymentModal = true" class="px-2.5 py-1 rounded-lg text-xs font-bold bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition-colors cursor-pointer">
                                        Pay
                                    </button>
                                @else
                                    <span class="text-slate-400 font-bold text-[10px] uppercase">Settled</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-6 text-center text-slate-400 font-medium">No tax assessments recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL: CONFIGURE TAX RATES -->
    <div x-show="configModal" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" x-cloak>
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4" @click.away="configModal = false">
            <h3 class="text-base font-black text-slate-900">Corporate Tax Configuration</h3>
            <form method="POST" action="{{ route('admin.finance.tax.updateConfig') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Assessment Year *</label>
                    <input type="text" name="tax_year" value="{{ $config->tax_year ?? $taxYearShort }}" required class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                    <p class="text-[10px] text-slate-500 mt-1">Sri Lanka Assessment Year runs from 1 April to 31 March (e.g. 2025/26 spans 1 April 2025 to 31 March 2026).</p>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Standard Corporate Tax Rate (%) *</label>
                    <input type="number" step="0.01" name="standard_rate_percent" value="{{ $config->standard_rate_percent ?? 30.00 }}" required class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tax-Free Threshold (LKR)</label>
                    <input type="number" step="0.01" name="threshold_amount" value="{{ $config->threshold_amount ?? 1200000.00 }}" class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Notes</label>
                    <textarea name="notes" rows="2" class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">{{ $config->notes ?? '' }}</textarea>
                </div>
                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" @click="configModal = false" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-indigo-600 text-white hover:bg-indigo-700">Save Configuration</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: RECORD TAX PAYMENT -->
    <div x-show="paymentModal" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" x-cloak>
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4" @click.away="paymentModal = false">
            <h3 class="text-base font-black text-slate-900">Record Tax Payment to IRD</h3>
            <form :action="'{{ url('admin/finance/tax') }}/' + selectedAssessmentId + '/payment'" method="POST" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Payment Date *</label>
                    <input type="date" name="payment_date" value="{{ date('Y-m-d') }}" required class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Payment Amount (LKR) *</label>
                    <input type="number" step="0.01" name="amount" required placeholder="0.00" class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Challan / Payment Reference *</label>
                    <input type="text" name="payment_reference" required placeholder="e.g. IRD-PAY-2026-Q3-019" class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Payment Method *</label>
                    <select name="payment_method" required class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                        <option value="bank_transfer">Bank Transfer / EFT</option>
                        <option value="cheque">Cheque</option>
                        <option value="online_portal">IRD Online Portal</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Receipt Number</label>
                    <input type="text" name="receipt_number" placeholder="e.g. REC-8021" class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 p-2.5">
                </div>
                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" @click="paymentModal = false" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-indigo-600 text-white hover:bg-indigo-700">Record Payment</button>
                </div>
            </form>
        </div>
    </div>
    </div>
</x-app-layout>
