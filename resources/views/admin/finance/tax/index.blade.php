<x-app-layout>
    <x-slot name="header">Tax Management</x-slot>
    <x-slot name="title">Tax Management</x-slot>

    @php
        $currencyCode = finance_currency_code();
        $corporateTaxRate = (float) ($activeCorporateTaxRate ?? finance_setting('corporate_tax_rate', 30.00));
        $orgLabels = \App\Models\Finance\TaxRateRule::ORGANIZATION_TYPES;
        $nextPaymentSeq = str_pad((string) (\App\Models\Finance\TaxPayment::count() + 1), 3, '0', STR_PAD_LEFT);
    @endphp

    <div
        class="space-y-6"
        x-data="{
            configModal: false,
            paymentModal: false,
            adjustmentModal: false,
            computationModal: false,
            instalmentConfigModal: false,
            instalmentPaymentModal: false,
            rateRuleModal: false,
            selectedAssessmentId: null,
            selectedAssessmentObj: null,
            selectedInstalmentId: null,
            selectedInstalmentObj: null,
            nextSeq: '{{ $nextPaymentSeq }}',
            paymentDate: '{{ date('Y-m-d') }}',
            autoPaymentRef: 'IRD-PAY-{{ date('Y') }}-{{ $nextPaymentSeq }}',
            autoReceiptNo: 'REC-{{ date('Y') }}-{{ $nextPaymentSeq }}',
            refTouched: false,
            receiptTouched: false,
            syncTaxRefs() {
                const yr = (this.paymentDate || '{{ date('Y-m-d') }}').slice(0, 4);
                if (!this.refTouched) {
                    this.autoPaymentRef = `IRD-PAY-${yr}-${this.nextSeq}`;
                }
                if (!this.receiptTouched) {
                    this.autoReceiptNo = `REC-${yr}-${this.nextSeq}`;
                }
            }
        }"
        x-effect="if (paymentModal) { syncTaxRefs(); }"
    >
        <!-- Page Banner -->
        <x-page-banner
            title="Corporate Tax Management"
            subtitle="Sri Lankan Year of Assessment (1 April – 31 March) Corporate Income Tax, statutory quarterly instalments, and IRD payment tracking."
            icon="scale"
            badge="SUPER ADMIN EXCLUSIVE"
            badgeIcon="shield-check"
        >
            <x-slot:actions>
                <a href="{{ route('admin.finance.settings.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-white/15 hover:bg-white/25 text-white border border-white/25 backdrop-blur-md transition-all cursor-pointer">
                    <x-icon name="settings" class="w-3.5 h-3.5 text-white" />
                    <span>Finance Settings</span>
                </a>
                <button type="button" @click="configModal = true" data-theme-ignore class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-black bg-white dark:bg-white hover:bg-[#F4F6F8] dark:hover:bg-[#F4F6F8] text-[#C71D21] border border-white/80 transition-all shadow-md shadow-black/10 cursor-pointer">
                    <x-icon name="edit" class="w-3.5 h-3.5 text-[#C71D21]" />
                    <span>Configure Tax &amp; Profile</span>
                </button>
            </x-slot:actions>
        </x-page-banner>

        <!-- Annual Financial Overview (April – March Year of Assessment) -->
        <div class="bg-[#12202b] rounded-2xl border border-[rgba(255,255,255,0.08)] shadow-sm p-5 space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div>
                    <span class="text-[11px] font-black uppercase text-teal-400 tracking-wider">April&ndash;March Year of Assessment Overview</span>
                    <h4 class="text-base font-black text-white">
                        Y/A {{ $taxYearShort }} ({{ $assessmentRange['description'] }})
                        <span class="ml-2 px-2 py-0.5 rounded text-[10px] font-black uppercase bg-indigo-500/20 text-indigo-300 border border-indigo-400/30">
                            {{ number_format($corporateTaxRate, 2) }}% {{ $rateInfo['is_exempt'] ? '(Exempt)' : '' }}
                        </span>
                    </h4>
                    <p class="text-xs text-[#9DB1BB] mt-0.5">
                        Entity: <strong class="text-white">INSCRIPT (PVT) LTD</strong> &middot;
                        Profile: <strong class="text-[#A9C4D5]">{{ $orgLabels[$organizationType] ?? $organizationType }}</strong> ({{ $countryCode }}) &middot;
                        P&amp;L Months Recorded: <strong class="text-white">{{ $fySummary['months_recorded'] }}/12</strong>
                    </p>
                </div>

                <form method="GET" action="{{ route('admin.finance.tax.index') }}" class="flex flex-wrap items-center gap-2">
                    <label for="taxYearSelect" class="text-[11px] font-bold uppercase text-[#9DB1BB]">Year of Assessment:</label>
                    <select id="taxYearSelect" name="tax_year" class="text-xs font-bold rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white py-1.5 px-3">
                        @foreach($availableTaxYears as $yr)
                            <option value="{{ $yr }}" {{ $yr === $taxYearShort ? 'selected' : '' }}>Y/A {{ $yr }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="px-3.5 py-1.5 rounded-xl text-xs font-bold bg-[#E4262A] hover:bg-[#C91F23] text-white cursor-pointer">
                        Load Y/A
                    </button>
                </form>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 text-xs">
                <div class="p-4 rounded-xl bg-[#0f1b24] border border-[rgba(255,255,255,0.06)]">
                    <span class="text-[10px] font-black uppercase text-[#9DB1BB] block">FY Accounting Profit</span>
                    <span class="text-lg font-black text-white font-mono tabular-nums mt-1.5 block">{{ money($fySummary['profit_before_tax']) }}</span>
                    <span class="text-[10px] text-[#718794] mt-1 block">Combined 12-month P&amp;L (Apr–Mar)</span>
                </div>
                <div class="p-4 rounded-xl bg-[#0f1b24] border border-[rgba(255,255,255,0.06)]">
                    <span class="text-[10px] font-black uppercase text-[#9DB1BB] block">FY Taxable Profit</span>
                    <span class="text-lg font-black text-blue-300 font-mono tabular-nums mt-1.5 block">{{ money($fySummary['taxable_profit']) }}</span>
                    <span class="text-[10px] text-[#718794] mt-1 block">After adjustments, allowances &amp; relief</span>
                </div>
                <div class="p-4 rounded-xl bg-[#0f1b24] border border-[rgba(255,255,255,0.06)]">
                    <span class="text-[10px] font-black uppercase text-[#9DB1BB] block">FY Estimated Corporate Tax</span>
                    <span class="text-lg font-black text-white font-mono tabular-nums mt-1.5 block">{{ money($fySummary['tax_payable']) }}</span>
                    <span class="text-[10px] text-[#718794] mt-1 block">Annual CIT (not monthly 30% deductions)</span>
                </div>
                <div class="p-4 rounded-xl bg-[#0f1b24] border border-[rgba(255,255,255,0.06)]">
                    <span class="text-[10px] font-black uppercase text-[#9DB1BB] block">FY Tax Paid</span>
                    <span class="text-lg font-black text-emerald-400 font-mono tabular-nums mt-1.5 block">{{ money($fySummary['tax_paid']) }}</span>
                    <span class="text-[10px] text-[#718794] mt-1 block">Actual IRD payments &amp; credits: {{ money($fySummary['tax_credits']) }}</span>
                </div>
                <div class="p-4 rounded-xl bg-[#0f1b24] border border-[rgba(255,255,255,0.06)]">
                    <span class="text-[10px] font-black uppercase text-[#9DB1BB] block">FY Outstanding Tax</span>
                    <span class="text-lg font-black {{ $fySummary['outstanding_tax'] > 0 ? 'text-amber-400' : 'text-emerald-400' }} font-mono tabular-nums mt-1.5 block">{{ money($fySummary['outstanding_tax']) }}</span>
                    @if($currentAssessment && $currentAssessment->outstanding_tax > 0)
                        <button type="button" @click="selectedAssessmentId = {{ $currentAssessment->id }}; paymentModal = true" class="text-[11px] font-bold text-teal-400 hover:text-teal-300 hover:underline mt-1 cursor-pointer">
                            + Record IRD Payment
                        </button>
                    @else
                        <span class="text-[10px] text-emerald-400 mt-1 block">No balance outstanding</span>
                    @endif
                </div>
            </div>
        </div>

        <!-- Annual Tax Assessments & Provisions Schedule -->
        <div class="bg-[#12202b] rounded-2xl border border-[rgba(255,255,255,0.08)] shadow-sm overflow-hidden p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h4 class="text-sm font-black text-white uppercase tracking-tight">Tax Assessments &amp; Provisions Schedule</h4>
                    <p class="text-xs text-[#9DB1BB] mt-0.5">Annual corporate income tax assessments computed from combined April&ndash;March P&amp;L results.</p>
                </div>
                <div class="flex items-center gap-2">
                    @if($currentAssessment)
                        <button type="button" @click="computationModal = true" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-indigo-600 hover:bg-indigo-500 text-white transition-colors cursor-pointer">
                            Taxable Profit Computation
                        </button>
                    @endif
                    <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-[#0f1b24] text-[#A9C4D5] border border-[rgba(255,255,255,0.08)]">
                        Currency: <strong class="text-white">{{ $currencyCode }}</strong>
                    </span>
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-[rgba(255,255,255,0.08)]">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="border-b border-[rgba(255,255,255,0.08)] bg-[#0f1b24] text-[#A9C4D5] text-[11px] font-black uppercase tracking-wider">
                            <th class="py-3.5 px-4">Year of Assessment</th>
                            <th class="py-3.5 px-4 text-right">Accounting Profit ({{ $currencyCode }})</th>
                            <th class="py-3.5 px-4 text-right">Taxable Profit ({{ $currencyCode }})</th>
                            <th class="py-3.5 px-4 text-center">Applicable Rate</th>
                            <th class="py-3.5 px-4 text-right">Estimated Annual Tax ({{ $currencyCode }})</th>
                            <th class="py-3.5 px-4 text-right">Tax Paid ({{ $currencyCode }})</th>
                            <th class="py-3.5 px-4 text-right">Tax Credits ({{ $currencyCode }})</th>
                            <th class="py-3.5 px-4 text-right">Outstanding Tax ({{ $currencyCode }})</th>
                            <th class="py-3.5 px-4 text-center">Status</th>
                            <th class="py-3.5 px-4 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[rgba(255,255,255,0.06)] bg-[#12202b] text-white">
                        @forelse($assessments as $ass)
                            <tr class="hover:bg-[#203E4D] transition-colors duration-150">
                                <td class="py-3.5 px-4 font-bold text-white">
                                    Y/A {{ $ass->financial_year }}
                                    <span class="block text-[10px] font-normal text-[#9DB1BB]">Annual Assessment</span>
                                </td>
                                <td class="py-3.5 px-4 text-right font-medium text-[#A9C4D5] font-mono tabular-nums">{{ money((float) $ass->accounting_profit_before_tax) }}</td>
                                <td class="py-3.5 px-4 text-right font-bold text-blue-300 font-mono tabular-nums">
                                    {{ money((float) $ass->taxable_profit) }}
                                    @if(abs((float) $ass->net_tax_adjustments) > 0.009)
                                        <span class="block text-[10px] font-normal text-[#9DB1BB]">Net Adj: {{ money((float) $ass->net_tax_adjustments) }}</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-black bg-indigo-500/20 text-indigo-300 border border-indigo-400/30">
                                        {{ number_format((float) $ass->applicable_tax_rate, 2) }}%
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-right font-bold text-white font-mono tabular-nums">{{ money((float) ($ass->final_tax_payable ?? $ass->estimated_tax_payable)) }}</td>
                                <td class="py-3.5 px-4 text-right font-bold text-emerald-400 font-mono tabular-nums">{{ money((float) $ass->tax_payments) }}</td>
                                <td class="py-3.5 px-4 text-right font-medium text-teal-300 font-mono tabular-nums">{{ money((float) $ass->effective_tax_credits) }}</td>
                                <td class="py-3.5 px-4 text-right font-black {{ $ass->outstanding_tax > 0 ? 'text-amber-400' : 'text-[#718794]' }} font-mono tabular-nums">
                                    {{ money((float) $ass->outstanding_tax) }}
                                </td>
                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center justify-center whitespace-nowrap px-2.5 py-0.5 rounded-md text-[10px] font-black uppercase {{ $ass->status === 'paid' ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/30' : 'bg-amber-500/20 text-amber-300 border border-amber-400/30' }}">
                                        {{ str_replace('_', ' ', $ass->status) }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            @click="selectedAssessmentId = {{ $ass->id }}; selectedAssessmentObj = {{ json_encode([
                                                'id' => $ass->id,
                                                'label' => 'Y/A ' . $ass->financial_year,
                                                'adjustments' => $ass->adjustments->map(fn ($adj) => [
                                                    'id' => $adj->id,
                                                    'type' => $adj->type,
                                                    'description' => $adj->description,
                                                    'amount' => finance_money((float) $adj->amount),
                                                ])->values()->all(),
                                            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}; adjustmentModal = true"
                                            class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-[#0f1b24] text-[#A9C4D5] hover:text-white border border-[rgba(255,255,255,0.12)] transition-colors cursor-pointer"
                                        >
                                            Adjust
                                        </button>
                                        @if($ass->outstanding_tax > 0)
                                            <button type="button" @click="selectedAssessmentId = {{ $ass->id }}; paymentModal = true" class="px-2.5 py-1 rounded-lg text-xs font-bold bg-indigo-500/20 text-indigo-300 hover:bg-indigo-500/30 border border-indigo-400/30 transition-colors cursor-pointer">
                                                Pay
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="py-8 text-center text-[#9DB1BB] font-medium">No annual tax assessments recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Quarterly Tax Instalment Schedule (Sri Lanka IRD: 15 Aug, 15 Nov, 15 Feb, 15 May) -->
        <div class="bg-[#12202b] rounded-2xl border border-[rgba(255,255,255,0.08)] shadow-sm overflow-hidden p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h4 class="text-sm font-black text-white uppercase tracking-tight">Quarterly Tax Instalments &mdash; Y/A {{ $taxYearShort }}</h4>
                    <p class="text-xs text-[#9DB1BB] mt-0.5">
                        Statutory IRD due dates: 15 Aug, 15 Nov, 15 Feb, 15 May (following year).
                        @if($taxYearShort === '2026/27')
                            <span class="text-teal-300 font-semibold">Verify calculation basis against IRD Circular SEC/2026/E/06 (Re-Revised).</span>
                        @endif
                    </p>
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-[rgba(255,255,255,0.08)]">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="border-b border-[rgba(255,255,255,0.08)] bg-[#0f1b24] text-[#A9C4D5] text-[11px] font-black uppercase tracking-wider">
                            <th class="py-3 px-4">Instalment</th>
                            <th class="py-3 px-4">Due Date</th>
                            <th class="py-3 px-4">Calculation Basis</th>
                            <th class="py-3 px-4 text-right">Calculated ({{ $currencyCode }})</th>
                            <th class="py-3 px-4 text-right">Actual Paid ({{ $currencyCode }})</th>
                            <th class="py-3 px-4 text-right">Tax Credit ({{ $currencyCode }})</th>
                            <th class="py-3 px-4 text-right">Outstanding ({{ $currencyCode }})</th>
                            <th class="py-3 px-4">Payment Date / Ref</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[rgba(255,255,255,0.06)] bg-[#12202b] text-white">
                        @foreach($instalments as $inst)
                            <tr class="hover:bg-[#203E4D] transition-colors">
                                <td class="py-3 px-4 font-black text-white">Q{{ $inst->instalment_number }}</td>
                                <td class="py-3 px-4 font-semibold text-[#A9C4D5]">{{ $inst->due_date?->format('d M Y') }}</td>
                                <td class="py-3 px-4 text-[#9DB1BB]">
                                    <span class="font-semibold text-white">{{ str_replace('_', ' ', ucfirst($inst->calculation_basis)) }}</span>
                                    @if($inst->formula_notes)
                                        <span class="block text-[10px] text-[#718794] max-w-xs truncate" title="{{ $inst->formula_notes }}">{{ $inst->formula_notes }}</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right font-mono tabular-nums font-bold">{{ money((float) $inst->calculated_amount) }}</td>
                                <td class="py-3 px-4 text-right font-mono tabular-nums font-bold text-emerald-400">{{ money((float) $inst->actual_paid_amount) }}</td>
                                <td class="py-3 px-4 text-right font-mono tabular-nums text-teal-300">{{ money((float) $inst->wht_ait_credit) }}</td>
                                <td class="py-3 px-4 text-right font-mono tabular-nums font-black {{ $inst->outstanding_balance > 0 ? 'text-amber-400' : 'text-[#718794]' }}">{{ money((float) $inst->outstanding_balance) }}</td>
                                <td class="py-3 px-4 text-[11px] text-[#9DB1BB]">
                                    @if($inst->payment_reference)
                                        <span class="text-white font-semibold">{{ $inst->payment_reference }}</span>
                                        <span class="block text-[10px]">{{ $inst->payment_date?->format('d M Y') }}</span>
                                    @else
                                        <span>&mdash;</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center justify-center whitespace-nowrap px-2.5 py-0.5 rounded-md text-[10px] font-black uppercase {{ $inst->status === 'paid' ? 'bg-emerald-500/20 text-emerald-300' : ($inst->status === 'overdue' ? 'bg-rose-500/20 text-rose-300' : 'bg-amber-500/20 text-amber-300') }}">
                                        {{ str_replace('_', ' ', $inst->status) }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            @click="selectedInstalmentId = {{ $inst->id }}; selectedInstalmentObj = {{ json_encode([
                                                'id' => $inst->id,
                                                'label' => 'Q' . $inst->instalment_number . ' (' . $inst->tax_year . ')',
                                                'calculation_basis' => $inst->calculation_basis,
                                                'calculated_amount' => (string) $inst->calculated_amount,
                                                'formula_notes' => $inst->formula_notes ?? '',
                                                'status' => $inst->status,
                                            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}; instalmentConfigModal = true"
                                            class="px-2 py-1 rounded-lg text-[11px] font-bold bg-[#0f1b24] text-[#A9C4D5] hover:text-white border border-[rgba(255,255,255,0.12)] cursor-pointer"
                                        >
                                            Set
                                        </button>
                                        <button
                                            type="button"
                                            @click="selectedInstalmentId = {{ $inst->id }}; instalmentPaymentModal = true"
                                            class="px-2 py-1 rounded-lg text-[11px] font-bold bg-indigo-500/20 text-indigo-300 hover:bg-indigo-500/30 border border-indigo-400/30 cursor-pointer"
                                        >
                                            Pay
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Two-Column Section: Configurable Tax Rate Rules & Optional Tax Reserve -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Tax Rate Rules -->
            <div class="bg-[#12202b] rounded-2xl border border-[rgba(255,255,255,0.08)] shadow-sm p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h4 class="text-sm font-black text-white uppercase tracking-tight">Tax Rate Rules &amp; Concessions</h4>
                        <p class="text-xs text-[#9DB1BB]">Configurable by country, organization type, sector, income category &amp; Y/A. Export concessions require verification.</p>
                    </div>
                    <button type="button" @click="rateRuleModal = true" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-indigo-600 hover:bg-indigo-500 text-white cursor-pointer">
                        + Add Rule
                    </button>
                </div>

                <div class="space-y-2 max-h-64 overflow-y-auto">
                    @forelse($taxRateRules as $rule)
                        <div class="p-3 rounded-xl bg-[#0f1b24] border border-[rgba(255,255,255,0.08)] flex items-center justify-between gap-3 text-xs">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-black text-white">Y/A {{ $rule->tax_year }}</span>
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-black bg-indigo-500/20 text-indigo-300">{{ $rule->is_exempt ? 'EXEMPT (0%)' : number_format((float) $rule->rate_percent, 2) . '%' }}</span>
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase {{ $rule->status === 'approved' ? 'bg-emerald-500/20 text-emerald-300' : 'bg-amber-500/20 text-amber-300' }}">{{ str_replace('_', ' ', $rule->status) }}</span>
                                </div>
                                <p class="text-[11px] text-[#9DB1BB] mt-1">
                                    {{ $orgLabels[$rule->organization_type] ?? $rule->organization_type }} &middot; {{ $rule->business_sector }} &middot; {{ $rule->income_category }}
                                </p>
                            </div>
                            @if($rule->status === 'pending_approval')
                                <form method="POST" action="{{ route('admin.finance.tax.approveRateRule', $rule) }}">
                                    @csrf
                                    @if($rule->requires_export_verification)
                                        <input type="hidden" name="verify_export_conditions" value="1">
                                    @endif
                                    <button type="submit" class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-emerald-600 hover:bg-emerald-500 text-white cursor-pointer">
                                        Approve
                                    </button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="text-xs text-[#718794] italic py-4 text-center">No custom sector/organization rate rules added. Standard Y/A configuration applies.</p>
                    @endforelse
                </div>
            </div>

            <!-- Optional Tax Reserve (Disabled by Default) -->
            <div class="bg-[#12202b] rounded-2xl border border-[rgba(255,255,255,0.08)] shadow-sm p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h4 class="text-sm font-black text-white uppercase tracking-tight">Optional Tax Reserve (Budgeting Only)</h4>
                        <p class="text-xs text-amber-300 mt-0.5">Tax Reserve &ne; Corporate Tax Expense &ne; Tax Payment. Disabled by default; never reduces monthly profit.</p>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-md text-[10px] font-black uppercase border {{ $reserveSummary['enabled'] ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/20 dark:text-emerald-300 dark:border-emerald-500/30' : 'bg-slate-100 text-slate-700 border-slate-300 dark:bg-slate-700 dark:text-slate-200 dark:border-slate-600' }}">
                        {{ $reserveSummary['enabled'] ? 'Enabled' : 'Disabled' }}
                    </span>
                </div>

                <form method="POST" action="{{ route('admin.finance.tax.updateReserveSettings') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-2 text-xs items-end">
                    @csrf
                    <label class="flex items-center gap-2 text-[#A9C4D5] font-bold pb-2">
                        <input type="checkbox" name="tax_reserve_enabled" value="1" {{ $reserveSummary['enabled'] ? 'checked' : '' }} class="rounded bg-[#0f1b24] border-slate-600">
                        <span>Enable Reserve</span>
                    </label>
                    <div>
                        <label class="block text-[10px] font-bold text-[#9DB1BB] mb-1">Mode</label>
                        <select name="tax_reserve_mode" class="w-full text-xs rounded-lg bg-[#0f1b24] border-[rgba(255,255,255,0.12)] text-white p-2">
                            <option value="percentage" {{ $reserveSummary['default_mode'] === 'percentage' ? 'selected' : '' }}>Percentage</option>
                            <option value="fixed" {{ $reserveSummary['default_mode'] === 'fixed' ? 'selected' : '' }}>Fixed Amount</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-[#9DB1BB] mb-1">Rate % / Fixed</label>
                        <input type="number" step="0.01" name="tax_reserve_rate_percent" value="{{ $reserveSummary['default_rate_percent'] }}" class="w-full text-xs rounded-lg bg-[#0f1b24] border-[rgba(255,255,255,0.12)] text-white p-2">
                    </div>
                    <button type="submit" class="px-3 py-2 rounded-lg text-xs font-bold bg-[#14262F] hover:bg-[#1f3a47] text-white border border-[rgba(255,255,255,0.12)] cursor-pointer">
                        Save Reserve
                    </button>
                </form>

                @if($reserveSummary['enabled'])
                    <div class="pt-3 border-t border-[rgba(255,255,255,0.08)] flex items-center justify-between text-xs">
                        <span class="text-[#9DB1BB]">Y/A {{ $taxYearShort }} Reserved: <strong class="text-white font-mono">{{ money($reserveSummary['total_reserved']) }}</strong></span>
                        <span class="text-[#9DB1BB]">Transferred to Bank: <strong class="text-emerald-400 font-mono">{{ money($reserveSummary['total_transferred']) }}</strong></span>
                    </div>
                @endif
            </div>
        </div>

        <!-- Historical Monthly Tax Records (Legacy 30% Estimates — Preserved for Audit & Reconciliation) -->
        @if($allHistoricalMonthly->isNotEmpty())
            <div class="bg-[#12202b] rounded-2xl border border-amber-500/30 shadow-sm p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h4 class="text-sm font-black text-amber-300 uppercase tracking-tight">Historical Monthly Tax Records (Legacy 30% Calculation)</h4>
                        <p class="text-xs text-[#9DB1BB] mt-0.5">
                            Preserved for audit trail. Monthly 30% estimates are NOT treated as statutory annual tax assessments; actual IRD payments recorded against them can be reconciled to the Annual Y/A assessment.
                        </p>
                    </div>
                    @if($currentAssessment)
                        @php
                            $reconcileConfirm = [
                                'title' => "Reconcile historical payments to Y/A {$taxYearShort}?",
                                'message' => "This moves actual IRD tax payments linked to legacy monthly records in Y/A {$taxYearShort} onto the Annual Tax Assessment without deleting historical records.",
                                'variant' => 'warning',
                                'icon' => 'refresh',
                                'confirmText' => 'Reconcile Payments',
                                'submittingText' => 'Reconciling…',
                            ];
                        @endphp
                        <form method="POST" action="{{ route('admin.finance.tax.reconcileHistorical', $currentAssessment) }}" data-confirm='@json($reconcileConfirm)'>
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-amber-500/20 hover:bg-amber-500/30 text-amber-200 border border-amber-400/30 cursor-pointer">
                                Reconcile Actual Payments to Y/A {{ $taxYearShort }}
                            </button>
                        </form>
                    @endif
                </div>

                <div class="overflow-x-auto rounded-xl border border-[rgba(255,255,255,0.08)]">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="border-b border-[rgba(255,255,255,0.08)] bg-[#0f1b24] text-[#A9C4D5] text-[10px] font-black uppercase tracking-wider">
                                <th class="py-2.5 px-4">Legacy Record</th>
                                <th class="py-2.5 px-4">Y/A</th>
                                <th class="py-2.5 px-4 text-right">Monthly Profit ({{ $currencyCode }})</th>
                                <th class="py-2.5 px-4 text-right">Old 30% Estimate ({{ $currencyCode }})</th>
                                <th class="py-2.5 px-4 text-right">Actual Payments ({{ $currencyCode }})</th>
                                <th class="py-2.5 px-4 text-center">Classification</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[rgba(255,255,255,0.06)] bg-[#12202b] text-white">
                            @foreach($allHistoricalMonthly as $hist)
                                <tr>
                                    <td class="py-2.5 px-4 font-bold">#{{ $hist->id }} &middot; {{ $hist->period_month?->format('M Y') }}</td>
                                    <td class="py-2.5 px-4 text-[#A9C4D5]">{{ $hist->financial_year }}</td>
                                    <td class="py-2.5 px-4 text-right font-mono">{{ money((float) $hist->accounting_profit_before_tax) }}</td>
                                    <td class="py-2.5 px-4 text-right font-mono text-amber-300">{{ money((float) $hist->estimated_tax_payable) }}</td>
                                    <td class="py-2.5 px-4 text-right font-mono text-emerald-400">{{ money((float) $hist->payments->sum('amount')) }}</td>
                                    <td class="py-2.5 px-4 text-center">
                                        @if($hist->payments->isNotEmpty())
                                            <span class="px-2 py-0.5 rounded text-[10px] font-black bg-emerald-500/20 text-emerald-300">Has Actual IRD Payments</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded text-[10px] font-black bg-amber-500/20 text-amber-300">Legacy Estimate Only</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <!-- MODAL: CONFIGURE TAX RATES & ORGANIZATION PROFILE -->
        <div x-show="configModal" @keydown.escape.window="configModal = false" @pointerdown="if ($event.target === $el) $el.dataset.bd = '1'; else delete $el.dataset.bd;" @click.self="if ($el.dataset.bd === '1') { delete $el.dataset.bd; configModal = false; }" class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4" x-cloak>
            <div class="bg-[#12202b] rounded-2xl max-w-md w-full p-6 shadow-2xl border border-[rgba(255,255,255,0.12)] space-y-4 text-white">
                <h3 class="text-base font-black text-white pb-2 border-b border-[rgba(255,255,255,0.08)]">Corporate Tax Configuration</h3>
                <form method="POST" action="{{ route('admin.finance.tax.updateConfig') }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-[#A9C4D5] mb-1">Year of Assessment *</label>
                        <input type="text" name="tax_year" value="{{ $taxYearShort }}" required class="w-full text-xs font-semibold rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white p-2.5">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#A9C4D5] mb-1">Organization Type *</label>
                        <select name="organization_type" class="w-full text-xs font-semibold rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white p-2.5">
                            @foreach($orgLabels as $key => $label)
                                <option value="{{ $key }}" {{ $organizationType === $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-bold text-[#A9C4D5] mb-1">Country (ISO)</label>
                            <input type="text" name="country_code" value="{{ $countryCode }}" maxlength="2" class="w-full text-xs font-semibold rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white p-2.5">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#A9C4D5] mb-1">Standard Rate (%) *</label>
                            <input type="number" step="0.01" name="standard_rate_percent" value="{{ $corporateTaxRate }}" required class="w-full text-xs font-semibold rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white p-2.5">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#A9C4D5] mb-1">Business Sector</label>
                        <input type="text" name="business_sector" value="{{ $businessSector }}" class="w-full text-xs font-semibold rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white p-2.5">
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-[rgba(255,255,255,0.08)]">
                        <button type="button" @click="configModal = false" class="px-4 py-2 rounded-xl text-xs font-bold text-[#A9C4D5] hover:bg-[#14262F] cursor-pointer">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-indigo-600 text-white hover:bg-indigo-500 cursor-pointer">Save &amp; Recalculate</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL: ANNUAL TAXABLE PROFIT COMPUTATION -->
        @if($currentAssessment)
            <div x-show="computationModal" @keydown.escape.window="computationModal = false" @pointerdown="if ($event.target === $el) $el.dataset.bd = '1'; else delete $el.dataset.bd;" @click.self="if ($el.dataset.bd === '1') { delete $el.dataset.bd; computationModal = false; }" class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4" x-cloak>
                <div class="bg-[#12202b] rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-[rgba(255,255,255,0.12)] space-y-4 text-white">
                    <h3 class="text-base font-black text-white pb-2 border-b border-[rgba(255,255,255,0.08)]">Annual Taxable Profit Computation &mdash; Y/A {{ $taxYearShort }}</h3>
                    <form method="POST" action="{{ route('admin.finance.tax.updateAnnualAdjustments', $currentAssessment) }}" class="space-y-3 text-xs">
                        @csrf
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block font-bold text-[#A9C4D5] mb-1">Non-Deductible Expenses (+)</label>
                                <input type="number" step="0.01" min="0" name="non_deductible_expenses" value="{{ $currentAssessment->non_deductible_expenses }}" class="w-full rounded-xl bg-[#0f1b24] border-[rgba(255,255,255,0.12)] text-white p-2.5">
                            </div>
                            <div>
                                <label class="block font-bold text-[#A9C4D5] mb-1">Allowable Deductions (-)</label>
                                <input type="number" step="0.01" min="0" name="allowable_expenses" value="{{ $currentAssessment->allowable_expenses }}" class="w-full rounded-xl bg-[#0f1b24] border-[rgba(255,255,255,0.12)] text-white p-2.5">
                            </div>
                            <div>
                                <label class="block font-bold text-[#A9C4D5] mb-1">Capital Allowances (-)</label>
                                <input type="number" step="0.01" min="0" name="capital_allowances" value="{{ $currentAssessment->capital_allowances }}" class="w-full rounded-xl bg-[#0f1b24] border-[rgba(255,255,255,0.12)] text-white p-2.5">
                            </div>
                            <div>
                                <label class="block font-bold text-[#A9C4D5] mb-1">Loss Relief Applied (-)</label>
                                <input type="number" step="0.01" min="0" name="loss_relief_applied" value="{{ $currentAssessment->loss_relief_applied }}" class="w-full rounded-xl bg-[#0f1b24] border-[rgba(255,255,255,0.12)] text-white p-2.5">
                            </div>
                            <div>
                                <label class="block font-bold text-[#A9C4D5] mb-1">Exempt Income (-)</label>
                                <input type="number" step="0.01" min="0" name="exempt_income" value="{{ $currentAssessment->exempt_income }}" class="w-full rounded-xl bg-[#0f1b24] border-[rgba(255,255,255,0.12)] text-white p-2.5">
                            </div>
                            <div>
                                <label class="block font-bold text-[#A9C4D5] mb-1">Eligible Tax Credits (-)</label>
                                <input type="number" step="0.01" min="0" name="tax_credits" value="{{ $currentAssessment->tax_credits }}" class="w-full rounded-xl bg-[#0f1b24] border-[rgba(255,255,255,0.12)] text-white p-2.5">
                            </div>
                            <div>
                                <label class="block font-bold text-[#A9C4D5] mb-1">Concessionary Income</label>
                                <input type="number" step="0.01" min="0" name="concessionary_income" value="{{ $currentAssessment->concessionary_income }}" class="w-full rounded-xl bg-[#0f1b24] border-[rgba(255,255,255,0.12)] text-white p-2.5">
                            </div>
                            <div>
                                <label class="block font-bold text-[#A9C4D5] mb-1">Concessionary Rate (%)</label>
                                <input type="number" step="0.01" min="0" max="100" name="concessionary_tax_rate" value="{{ $currentAssessment->concessionary_tax_rate }}" class="w-full rounded-xl bg-[#0f1b24] border-[rgba(255,255,255,0.12)] text-white p-2.5">
                            </div>
                        </div>
                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-[rgba(255,255,255,0.08)]">
                            <button type="button" @click="computationModal = false" class="px-4 py-2 rounded-xl font-bold text-[#A9C4D5] hover:bg-[#14262F] cursor-pointer">Cancel</button>
                            <button type="submit" class="px-4 py-2 rounded-xl font-bold bg-indigo-600 text-white hover:bg-indigo-500 cursor-pointer">Recalculate Annual Tax</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        <!-- MODAL: RECORD TAX PAYMENT -->
        <div x-show="paymentModal" @keydown.escape.window="paymentModal = false" @pointerdown="if ($event.target === $el) $el.dataset.bd = '1'; else delete $el.dataset.bd;" @click.self="if ($el.dataset.bd === '1') { delete $el.dataset.bd; paymentModal = false; }" class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-end md:items-center justify-center p-0 md:p-4" x-cloak>
            <div class="bg-[#12202b] rounded-t-2xl md:rounded-2xl md:max-w-md w-full p-5 pb-[calc(1.25rem+env(safe-area-inset-bottom,0px))] md:p-6 max-h-[90dvh] overflow-y-auto shadow-2xl border border-[rgba(255,255,255,0.12)] space-y-4 text-white">
                <h3 class="text-base font-black text-white pb-2 border-b border-[rgba(255,255,255,0.08)]">Record Tax Payment to IRD</h3>
                <form :action="'{{ url('admin/finance/tax') }}/' + selectedAssessmentId + '/payment'" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-[#A9C4D5] mb-1">Payment Date *</label>
                        <input type="date" name="payment_date" x-model="paymentDate" @change="syncTaxRefs()" required class="w-full text-xs font-semibold rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white p-2.5">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#A9C4D5] mb-1">Payment Amount ({{ $currencyCode }}) *</label>
                        <input type="number" step="0.01" name="amount" required placeholder="0.00" class="w-full text-xs font-semibold rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white p-2.5">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#A9C4D5] mb-1">Challan / Payment Reference *</label>
                        <input type="text" name="payment_reference" x-model="autoPaymentRef" @input="refTouched = true" required placeholder="e.g. IRD-PAY-2026-Q1-019" class="w-full text-xs font-semibold rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white p-2.5">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#A9C4D5] mb-1">Payment Method *</label>
                        <select name="payment_method" required class="w-full text-xs font-semibold rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white p-2.5">
                            <option value="bank_transfer">Bank Transfer / EFT</option>
                            <option value="cheque">Cheque</option>
                            <option value="online_portal">IRD Online Portal</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#A9C4D5] mb-1">Receipt Number</label>
                        <input type="text" name="receipt_number" x-model="autoReceiptNo" @input="receiptTouched = true" placeholder="e.g. REC-8021" class="w-full text-xs font-semibold rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white p-2.5">
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-[rgba(255,255,255,0.08)]">
                        <button type="button" @click="paymentModal = false" class="px-4 py-2 rounded-xl text-xs font-bold text-[#A9C4D5] hover:bg-[#14262F] cursor-pointer">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-indigo-600 text-white hover:bg-indigo-500 cursor-pointer">Record Payment</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL: INSTALMENT CONFIGURE -->
        <div x-show="instalmentConfigModal" @keydown.escape.window="instalmentConfigModal = false" @pointerdown="if ($event.target === $el) $el.dataset.bd = '1'; else delete $el.dataset.bd;" @click.self="if ($el.dataset.bd === '1') { delete $el.dataset.bd; instalmentConfigModal = false; }" class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4" x-cloak>
            <div class="bg-[#12202b] rounded-2xl max-w-md w-full p-6 shadow-2xl border border-[rgba(255,255,255,0.12)] space-y-4 text-white">
                <h3 class="text-base font-black text-white pb-2 border-b border-[rgba(255,255,255,0.08)]">Configure Instalment <span class="text-teal-300" x-text="selectedInstalmentObj?.label"></span></h3>
                <form :action="'{{ url('admin/finance/tax/instalments') }}/' + selectedInstalmentId" method="POST" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-bold text-[#A9C4D5] mb-1">Calculation Basis *</label>
                        <select name="calculation_basis" x-model="selectedInstalmentObj.calculation_basis" class="w-full rounded-xl bg-[#0f1b24] border-[rgba(255,255,255,0.12)] text-white p-2.5">
                            <option value="estimated_annual_configurable">Estimated Annual (Configurable)</option>
                            <option value="prior_year_uplift">Prior Year Tax Uplift Basis</option>
                            <option value="ird_circular_sec_2026_e_06">IRD Circular SEC/2026/E/06 (Re-Revised)</option>
                            <option value="custom_assessment">Custom Statutory Assessment</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-[#A9C4D5] mb-1">Calculated Instalment Amount ({{ $currencyCode }}) *</label>
                        <input type="number" step="0.01" min="0" name="calculated_amount" x-model="selectedInstalmentObj.calculated_amount" required class="w-full rounded-xl bg-[#0f1b24] border-[rgba(255,255,255,0.12)] text-white p-2.5">
                    </div>
                    <div>
                        <label class="block font-bold text-[#A9C4D5] mb-1">Formula / Statutory Notes</label>
                        <textarea name="formula_notes" rows="2" x-model="selectedInstalmentObj.formula_notes" class="w-full rounded-xl bg-[#0f1b24] border-[rgba(255,255,255,0.12)] text-white p-2.5"></textarea>
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-[rgba(255,255,255,0.08)]">
                        <button type="button" @click="instalmentConfigModal = false" class="px-4 py-2 rounded-xl font-bold text-[#A9C4D5] hover:bg-[#14262F] cursor-pointer">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-xl font-bold bg-indigo-600 text-white hover:bg-indigo-500 cursor-pointer">Save Instalment</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL: INSTALMENT PAYMENT -->
        <div x-show="instalmentPaymentModal" @keydown.escape.window="instalmentPaymentModal = false" @pointerdown="if ($event.target === $el) $el.dataset.bd = '1'; else delete $el.dataset.bd;" @click.self="if ($el.dataset.bd === '1') { delete $el.dataset.bd; instalmentPaymentModal = false; }" class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4" x-cloak>
            <div class="bg-[#12202b] rounded-2xl max-w-md w-full p-6 shadow-2xl border border-[rgba(255,255,255,0.12)] space-y-4 text-white">
                <h3 class="text-base font-black text-white pb-2 border-b border-[rgba(255,255,255,0.08)]">Record Quarterly Instalment Payment</h3>
                <form :action="'{{ url('admin/finance/tax/instalments') }}/' + selectedInstalmentId + '/payment'" method="POST" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-bold text-[#A9C4D5] mb-1">Payment Date *</label>
                        <input type="date" name="payment_date" value="{{ date('Y-m-d') }}" required class="w-full rounded-xl bg-[#0f1b24] border-[rgba(255,255,255,0.12)] text-white p-2.5">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block font-bold text-[#A9C4D5] mb-1">Paid Amount ({{ $currencyCode }}) *</label>
                            <input type="number" step="0.01" min="0.01" name="amount" required class="w-full rounded-xl bg-[#0f1b24] border-[rgba(255,255,255,0.12)] text-white p-2.5">
                        </div>
                        <div>
                            <label class="block font-bold text-[#A9C4D5] mb-1">WHT/AIT Credit ({{ $currencyCode }})</label>
                            <input type="number" step="0.01" min="0" name="wht_ait_credit" value="0" class="w-full rounded-xl bg-[#0f1b24] border-[rgba(255,255,255,0.12)] text-white p-2.5">
                        </div>
                    </div>
                    <div>
                        <label class="block font-bold text-[#A9C4D5] mb-1">Payment Reference *</label>
                        <input type="text" name="payment_reference" required placeholder="e.g. IRD-Q1-2026-001" class="w-full rounded-xl bg-[#0f1b24] border-[rgba(255,255,255,0.12)] text-white p-2.5">
                    </div>
                    <div>
                        <label class="block font-bold text-[#A9C4D5] mb-1">Payment Method *</label>
                        <select name="payment_method" required class="w-full rounded-xl bg-[#0f1b24] border-[rgba(255,255,255,0.12)] text-white p-2.5">
                            <option value="bank_transfer">Bank Transfer / EFT</option>
                            <option value="online_portal">IRD Online Portal</option>
                            <option value="cheque">Cheque</option>
                        </select>
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-[rgba(255,255,255,0.08)]">
                        <button type="button" @click="instalmentPaymentModal = false" class="px-4 py-2 rounded-xl font-bold text-[#A9C4D5] hover:bg-[#14262F] cursor-pointer">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-xl font-bold bg-indigo-600 text-white hover:bg-indigo-500 cursor-pointer">Record Instalment Payment</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL: ADD TAX RATE RULE -->
        <div x-show="rateRuleModal" @keydown.escape.window="rateRuleModal = false" @pointerdown="if ($event.target === $el) $el.dataset.bd = '1'; else delete $el.dataset.bd;" @click.self="if ($el.dataset.bd === '1') { delete $el.dataset.bd; rateRuleModal = false; }" class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4" x-cloak>
            <div class="bg-[#12202b] rounded-2xl max-w-md w-full p-6 shadow-2xl border border-[rgba(255,255,255,0.12)] space-y-4 text-white">
                <h3 class="text-base font-black text-white pb-2 border-b border-[rgba(255,255,255,0.08)]">Add Tax Rate Rule</h3>
                <form method="POST" action="{{ route('admin.finance.tax.storeRateRule') }}" class="space-y-3 text-xs">
                    @csrf
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block font-bold text-[#A9C4D5] mb-1">Year of Assessment *</label>
                            <input type="text" name="tax_year" value="{{ $taxYearShort }}" required class="w-full rounded-xl bg-[#0f1b24] border-[rgba(255,255,255,0.12)] text-white p-2.5">
                        </div>
                        <div>
                            <label class="block font-bold text-[#A9C4D5] mb-1">Rate (%) *</label>
                            <input type="number" step="0.01" min="0" max="100" name="rate_percent" value="30.00" required class="w-full rounded-xl bg-[#0f1b24] border-[rgba(255,255,255,0.12)] text-white p-2.5">
                        </div>
                    </div>
                    <div>
                        <label class="block font-bold text-[#A9C4D5] mb-1">Organization Type *</label>
                        <select name="organization_type" required class="w-full rounded-xl bg-[#0f1b24] border-[rgba(255,255,255,0.12)] text-white p-2.5">
                            @foreach($orgLabels as $key => $label)
                                <option value="{{ $key }}" {{ $organizationType === $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block font-bold text-[#A9C4D5] mb-1">Business Sector *</label>
                            <input type="text" name="business_sector" value="{{ $businessSector }}" required class="w-full rounded-xl bg-[#0f1b24] border-[rgba(255,255,255,0.12)] text-white p-2.5">
                        </div>
                        <div>
                            <label class="block font-bold text-[#A9C4D5] mb-1">Income Category *</label>
                            <input type="text" name="income_category" value="standard_business_income" required class="w-full rounded-xl bg-[#0f1b24] border-[rgba(255,255,255,0.12)] text-white p-2.5">
                        </div>
                    </div>
                    <div>
                        <label class="block font-bold text-[#A9C4D5] mb-1">Effective From *</label>
                        <input type="date" name="effective_from" value="{{ $assessmentRange['start_date']->toDateString() }}" required class="w-full rounded-xl bg-[#0f1b24] border-[rgba(255,255,255,0.12)] text-white p-2.5">
                    </div>
                    <label class="flex items-center gap-2 text-[#A9C4D5]">
                        <input type="checkbox" name="requires_export_verification" value="1" class="rounded bg-[#0f1b24] border-slate-600">
                        <span>Requires statutory export verification</span>
                    </label>
                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-[rgba(255,255,255,0.08)]">
                        <button type="button" @click="rateRuleModal = false" class="px-4 py-2 rounded-xl font-bold text-[#A9C4D5] hover:bg-[#14262F] cursor-pointer">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-xl font-bold bg-indigo-600 text-white hover:bg-indigo-500 cursor-pointer">Save Rule</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL: TAX ADJUSTMENTS -->
        <div x-show="adjustmentModal" @keydown.escape.window="adjustmentModal = false" @pointerdown="if ($event.target === $el) $el.dataset.bd = '1'; else delete $el.dataset.bd;" @click.self="if ($el.dataset.bd === '1') { delete $el.dataset.bd; adjustmentModal = false; }" class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4" x-cloak>
            <div class="bg-[#12202b] rounded-2xl max-w-md w-full p-6 shadow-2xl border border-[rgba(255,255,255,0.12)] space-y-4 text-white">
                <div class="pb-2 border-b border-[rgba(255,255,255,0.08)] flex items-center justify-between">
                    <h3 class="text-base font-black text-white">Taxable Profit Adjustments</h3>
                    <span class="text-xs font-bold text-[#9DB1BB]" x-text="selectedAssessmentObj?.label || ''"></span>
                </div>

                <div class="space-y-2 max-h-40 overflow-y-auto" x-show="(selectedAssessmentObj?.adjustments || []).length > 0">
                    <template x-for="adj in (selectedAssessmentObj?.adjustments || [])" :key="adj.id">
                        <div class="flex items-center justify-between gap-2 p-2.5 rounded-xl bg-[#0f1b24] border border-[rgba(255,255,255,0.08)] text-xs">
                            <div>
                                <span class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase" :class="adj.type === 'addition' ? 'bg-amber-500/20 text-amber-300' : 'bg-emerald-500/20 text-emerald-300'" x-text="adj.type"></span>
                                <span class="font-bold text-white ml-1" x-text="adj.description"></span>
                                <span class="block text-[11px] font-mono text-[#A9C4D5] mt-0.5" x-text="adj.amount"></span>
                            </div>
                            <form :action="'{{ url('admin/finance/tax') }}/' + selectedAssessmentId + '/adjustments/' + adj.id" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="p-1.5 rounded-lg bg-rose-500/15 text-rose-300 hover:bg-rose-500/30 text-[10px] font-bold cursor-pointer">Remove</button>
                            </form>
                        </div>
                    </template>
                </div>

                <form :action="'{{ url('admin/finance/tax') }}/' + selectedAssessmentId + '/adjustments'" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-[#A9C4D5] mb-1">Adjustment Type *</label>
                        <select name="type" required class="w-full text-xs font-semibold rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white p-2.5">
                            <option value="addition">Addition (Increases Taxable Profit)</option>
                            <option value="deduction">Deduction (Reduces Taxable Profit)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#A9C4D5] mb-1">Description *</label>
                        <input type="text" name="description" required placeholder="e.g. Non-deductible depreciation add-back" class="w-full text-xs font-semibold rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white p-2.5">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#A9C4D5] mb-1">Amount ({{ $currencyCode }}) *</label>
                        <input type="number" step="0.01" min="0.01" name="amount" required placeholder="0.00" class="w-full text-xs font-semibold rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white p-2.5">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#A9C4D5] mb-1">Notes</label>
                        <textarea name="notes" rows="2" class="w-full text-xs font-semibold rounded-xl border-[rgba(255,255,255,0.12)] bg-[#0f1b24] text-white p-2.5"></textarea>
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-[rgba(255,255,255,0.08)]">
                        <button type="button" @click="adjustmentModal = false" class="px-4 py-2 rounded-xl text-xs font-bold text-[#A9C4D5] hover:bg-[#14262F] transition-colors">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-indigo-600 text-white hover:bg-indigo-500 transition-colors shadow-sm cursor-pointer">Save Adjustment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
