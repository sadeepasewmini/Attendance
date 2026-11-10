@extends('finance.layouts.app', ['title' => 'Tax Management & APIT', 'headerTitle' => 'Tax Calculation & Inland Revenue Compliance'])

@section('content')
<div class="space-y-6">

    <!-- TOP HEADER & PERIOD FILTER -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-base font-extrabold text-slate-900 tracking-tight">Statutory Tax Management (Inland Revenue Department)</h2>
            <p class="text-xs text-slate-500 mt-0.5">
                Period: <span class="font-bold text-slate-800">{{ \Carbon\Carbon::createFromFormat('Y-m', $selectedPeriod)->format('F Y') }}</span>
                &bull; Sri Lankan APIT Progressive Slabs, 30% Corporate Tax, and 18% VAT Compliance
            </p>
        </div>

        <div class="flex items-center gap-2">
            <form method="GET" action="{{ route('finance.tax.index') }}" class="flex items-center gap-2">
                <input type="month" name="period" value="{{ $selectedPeriod }}"
                       class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-[#E4262A] text-white text-xs font-semibold hover:bg-[#c71d21]">
                    Filter
                </button>
            </form>
            <a href="{{ route('finance.tax.settings') }}" class="px-3.5 py-1.5 rounded-lg border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50 flex items-center gap-1.5">
                <i data-lucide="settings-2" class="w-3.5 h-3.5 text-slate-500"></i> Tax Slabs
            </a>
        </div>
    </div>

    <!-- 3 TAX SUMMARY CARDS -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

        <!-- 1. EMPLOYEE APIT -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <span class="p-2 rounded-xl bg-rose-50 text-rose-600">
                        <i data-lucide="user-check" class="w-4 h-4"></i>
                    </span>
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900 tracking-tight">Employee APIT</h3>
                        <p class="text-[10px] text-slate-500">Advance Personal Income Tax</p>
                    </div>
                </div>
                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-800">Progressive</span>
            </div>

            <div class="space-y-2 text-xs">
                <div class="flex justify-between text-slate-600">
                    <span>Taxable Monthly Payroll:</span>
                    <span class="font-mono font-bold text-slate-800">LKR {{ number_format($totalTaxablePayroll, 2) }}</span>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>Tax-Free Base Exemption:</span>
                    <span class="font-mono text-emerald-600 font-semibold">LKR 100,000 / mo</span>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>Applicable IRD Slabs:</span>
                    <span class="font-mono text-slate-700">6% to 36%</span>
                </div>
                <div class="pt-2 border-t border-slate-100 flex justify-between font-extrabold text-sm">
                    <span class="text-slate-900">Total APIT Deducted:</span>
                    <span class="font-mono text-rose-600">LKR {{ number_format($totalApitDeducted, 2) }}</span>
                </div>
            </div>

            <div class="pt-2">
                <form method="POST" action="{{ route('finance.tax.calculate') }}">
                    @csrf
                    <input type="hidden" name="tax_rule_id" value="{{ $taxRules->where('tax_type', 'employee_apit')->first()?->id ?? 1 }}">
                    <input type="hidden" name="tax_type" value="employee_apit">
                    <input type="hidden" name="period" value="{{ $selectedPeriod }}">
                    <input type="hidden" name="taxable_amount" value="{{ $totalTaxablePayroll }}">
                    <input type="hidden" name="calculated_tax" value="{{ $totalApitDeducted }}">
                    <input type="hidden" name="final_tax_payable" value="{{ $totalApitDeducted }}">
                    <button type="submit" class="w-full py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition shadow-2xs">
                        Finalize APIT Liability
                    </button>
                </form>
            </div>
        </div>

        <!-- 2. CORPORATE INCOME TAX (30%) -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <span class="p-2 rounded-xl bg-blue-50 text-blue-600">
                        <i data-lucide="building-2" class="w-4 h-4"></i>
                    </span>
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900 tracking-tight">Corporate Income Tax</h3>
                        <p class="text-[10px] text-slate-500">Statutory 30% Company Rate</p>
                    </div>
                </div>
                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-blue-800">30% CIT</span>
            </div>

            <div class="space-y-2 text-xs">
                <div class="flex justify-between text-slate-600">
                    <span>Accounting Profit (PBT):</span>
                    <span class="font-mono font-bold text-slate-800">LKR {{ number_format($pbt, 2) }}</span>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>Statutory Tax Rate:</span>
                    <span class="font-mono text-slate-700 font-semibold">30.00%</span>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>Tax Source:</span>
                    <span class="text-slate-700 font-medium">{{ $pnl ? 'Approved P&L' : 'Provisional estimate' }}</span>
                </div>
                <div class="pt-2 border-t border-slate-100 flex justify-between font-extrabold text-sm">
                    <span class="text-slate-900">Corporate Tax Payable:</span>
                    <span class="font-mono text-blue-700">LKR {{ number_format($corpTaxData['calculated_tax'] ?? $corpTaxData['tax_payable'] ?? 0, 2) }}</span>
                </div>
            </div>

            <div class="pt-2">
                <form method="POST" action="{{ route('finance.tax.calculate') }}">
                    @csrf
                    <input type="hidden" name="tax_rule_id" value="{{ $taxRules->where('tax_type', 'company_income_tax')->first()?->id ?? 2 }}">
                    <input type="hidden" name="tax_type" value="company_income_tax">
                    <input type="hidden" name="period" value="{{ $selectedPeriod }}">
                    <input type="hidden" name="taxable_amount" value="{{ $pbt }}">
                    <input type="hidden" name="applicable_rate" value="30.00">
                    <input type="hidden" name="calculated_tax" value="{{ $corpTaxData['calculated_tax'] ?? $corpTaxData['tax_payable'] ?? 0 }}">
                    <input type="hidden" name="final_tax_payable" value="{{ $corpTaxData['calculated_tax'] ?? $corpTaxData['tax_payable'] ?? 0 }}">
                    <button type="submit" class="w-full py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition shadow-2xs">
                        Finalize CIT Liability
                    </button>
                </form>
            </div>
        </div>

        <!-- 3. VALUE ADDED TAX (VAT - 18%) -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <span class="p-2 rounded-xl bg-amber-50 text-amber-600">
                        <i data-lucide="percent" class="w-4 h-4"></i>
                    </span>
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900 tracking-tight">Value Added Tax (VAT)</h3>
                        <p class="text-[10px] text-slate-500">Standard 18% Output VAT</p>
                    </div>
                </div>
                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800">18% VAT</span>
            </div>

            <div class="space-y-2 text-xs">
                <div class="flex justify-between text-slate-600">
                    <span>Taxable Turnover / Sales:</span>
                    <span class="font-mono font-bold text-slate-800">LKR {{ number_format($taxableSales, 2) }}</span>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>Standard VAT Rate:</span>
                    <span class="font-mono text-slate-700 font-semibold">18.00%</span>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>Output Sales Tax:</span>
                    <span class="font-mono text-slate-700">LKR {{ number_format($vatData['calculated_tax'] ?? $vatData['output_vat'] ?? 0, 2) }}</span>
                </div>
                <div class="pt-2 border-t border-slate-100 flex justify-between font-extrabold text-sm">
                    <span class="text-slate-900">Net Output VAT:</span>
                    <span class="font-mono text-amber-700">LKR {{ number_format($vatData['calculated_tax'] ?? $vatData['net_vat_payable'] ?? 0, 2) }}</span>
                </div>
            </div>

            <div class="pt-2">
                <form method="POST" action="{{ route('finance.tax.calculate') }}">
                    @csrf
                    <input type="hidden" name="tax_rule_id" value="{{ $taxRules->where('tax_type', 'vat')->first()?->id ?? 3 }}">
                    <input type="hidden" name="tax_type" value="vat">
                    <input type="hidden" name="period" value="{{ $selectedPeriod }}">
                    <input type="hidden" name="taxable_amount" value="{{ $taxableSales }}">
                    <input type="hidden" name="applicable_rate" value="18.00">
                    <input type="hidden" name="calculated_tax" value="{{ $vatData['calculated_tax'] ?? $vatData['output_vat'] ?? 0 }}">
                    <input type="hidden" name="final_tax_payable" value="{{ $vatData['calculated_tax'] ?? $vatData['net_vat_payable'] ?? 0 }}">
                    <button type="submit" class="w-full py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition shadow-2xs">
                        Finalize VAT Liability
                    </button>
                </form>
            </div>
        </div>

    </div>

    <!-- RECORDED TAX CALCULATIONS & PAYMENT STATUS -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-6 space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div>
                <h3 class="text-sm font-extrabold text-slate-900 tracking-tight">Recorded Tax Liabilities & Payment Status</h3>
                <p class="text-xs text-slate-500">Official statutory filings and bank payment records for {{ $selectedPeriod }}.</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase tracking-wider text-[11px]">
                        <th class="py-2.5 px-3">Tax Type</th>
                        <th class="py-2.5 px-3 text-right">Taxable Base</th>
                        <th class="py-2.5 px-3 text-center">Rate</th>
                        <th class="py-2.5 px-3 text-right">Tax Payable</th>
                        <th class="py-2.5 px-3 text-right">Total Paid</th>
                        <th class="py-2.5 px-3 text-right">Outstanding</th>
                        <th class="py-2.5 px-3 text-center">Filing Status</th>
                        <th class="py-2.5 px-3 text-center">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @forelse($calculations as $calc)
                        @php
                            $totalPaid = (float) $calc->payments->sum('amount');
                            $balance = max(0, (float) $calc->final_tax_payable - $totalPaid);
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3 px-3">
                                <div class="font-bold text-slate-900">{{ ucwords(str_replace('_', ' ', $calc->tax_type)) }}</div>
                                <div class="text-[10px] text-slate-400 font-mono">ID: #{{ $calc->id }} &bull; {{ $calc->period }}</div>
                            </td>
                            <td class="py-3 px-3 text-right font-mono text-slate-700">
                                LKR {{ number_format($calc->taxable_amount, 2) }}
                            </td>
                            <td class="py-3 px-3 text-center font-mono font-semibold text-slate-600">
                                {{ $calc->applicable_rate ? $calc->applicable_rate.'%' : 'Progressive' }}
                            </td>
                            <td class="py-3 px-3 text-right font-mono font-bold text-slate-900">
                                LKR {{ number_format($calc->final_tax_payable, 2) }}
                            </td>
                            <td class="py-3 px-3 text-right font-mono text-emerald-700 font-bold">
                                LKR {{ number_format($totalPaid, 2) }}
                            </td>
                            <td class="py-3 px-3 text-right font-mono font-extrabold {{ $balance > 0 ? 'text-rose-600' : 'text-slate-400' }}">
                                LKR {{ number_format($balance, 2) }}
                            </td>
                            <td class="py-3 px-3 text-center">
                                @if($balance <= 0 && $totalPaid > 0)
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Fully Settled</span>
                                @elseif($totalPaid > 0)
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Partially Paid</span>
                                @else
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800">Unpaid Liability</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-center">
                                @if($balance > 0)
                                    <button @click="$dispatch('open-payment-modal', { calcId: {{ $calc->id }}, balance: {{ $balance }}, type: '{{ ucwords(str_replace('_', ' ', $calc->tax_type)) }}' })"
                                            class="px-2.5 py-1 rounded bg-[#E4262A] text-white text-[11px] font-bold hover:bg-[#c71d21] shadow-2xs">
                                        Record Payment
                                    </button>
                                @else
                                    <span class="text-emerald-600 font-bold text-xs flex items-center justify-center gap-1">
                                        <i data-lucide="check" class="w-3.5 h-3.5"></i> Settled
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-slate-400">
                                No finalized tax calculations found for {{ $selectedPeriod }}. Click "Finalize" on any category above to record liability.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- PAYMENT MODAL -->
    <div x-data="{ open: false, calcId: null, balance: 0, type: '' }"
         @open-payment-modal.window="open = true; calcId = $event.detail.calcId; balance = $event.detail.balance; type = $event.detail.type"
         x-show="open"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.away="open = false" class="bg-white rounded-2xl border border-slate-200 max-w-md w-full p-6 shadow-2xl space-y-4 text-xs">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <i data-lucide="credit-card" class="w-5 h-5 text-[#E4262A]"></i>
                    <h3 class="text-base font-extrabold text-slate-900 tracking-tight">Record Inland Revenue Tax Payment</h3>
                </div>
                <button @click="open = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('finance.tax.payment') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="tax_calculation_id" :value="calcId">

                <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-1">
                    <span class="font-bold text-slate-800" x-text="type"></span>
                    <div class="flex justify-between text-slate-600">
                        <span>Outstanding Balance:</span>
                        <span class="font-mono font-bold text-rose-600" x-text="'LKR ' + new Intl.NumberFormat().format(balance)"></span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Payment Date *</label>
                        <input type="date" name="payment_date" value="{{ date('Y-m-d') }}" required
                               class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Amount Paid (LKR) *</label>
                        <input type="number" step="0.01" name="amount" :value="balance" required
                               class="w-full px-3 py-2 rounded-lg border border-slate-200 font-mono font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Payment Reference</label>
                        <input type="text" name="payment_reference" placeholder="e.g. Bank Ref / Check #"
                               class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">IRD Receipt #</label>
                        <input type="text" name="receipt_number" placeholder="Official IRD receipt"
                               class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800">
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Internal Notes</label>
                    <textarea name="notes" rows="2" placeholder="Optional audit notes..."
                              class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" @click="open = false" class="px-4 py-2 rounded-lg border border-slate-200 font-semibold text-slate-600">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#E4262A] text-white font-bold hover:bg-[#c71d21]">
                        Confirm Tax Payment
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

