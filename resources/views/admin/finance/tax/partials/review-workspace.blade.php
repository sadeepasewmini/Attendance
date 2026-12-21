@php
    $tablesReady = $reviewWorkspace['tables_ready'] ?? false;
    $phase1Ready = $reviewWorkspace['phase1_ready'] ?? false;
    $rec = $reviewWorkspace['reconciliation'];
    $revSum = $reviewWorkspace['revenue_summary'];
    $expRevSum = $reviewWorkspace['expense_summary'] ?? ['count' => 0];
    $assetSum = $reviewWorkspace['asset_summary'];
    $lossSum = $reviewWorkspace['loss_summary'];
    $expSum = $reviewWorkspace['export_summary'];
    $credSum = $reviewWorkspace['credits_summary'];
    $act11 = $reviewWorkspace['act11_schedule'];
    $p2 = $phase2Summary ?? ['ready' => false, 'wht_entries' => collect(), 'apit_records' => collect(), 'payrolls' => collect(), 'suffered_total' => 0, 'suffered_matched_total' => 0, 'deducted_payable_total' => 0, 'apit_total' => 0];
    $p3 = $phase3Summary ?? ['ready' => false, 'thresholds' => ['annual_turnover' => 0, 'max_quarter_turnover' => 0, 'vat' => ['status_label' => 'Below Threshold'], 'sscl' => ['status_label' => 'Below Threshold']], 'returns' => collect()];
    $p4 = $phase4Calendar ?? ['items' => [], 'overdue_count' => 0, 'due_soon_count' => 0, 'total_estimated_interest' => 0, 'total_estimated_penalty' => 0];
    $docs = $evidenceDocuments ?? collect();

    $hasPnl = ($fySummary['months_recorded'] ?? 0) > 0;
    $isLocked = $currentAssessment && in_array($currentAssessment->status, ['confirmed', 'paid'], true);
    $isReviewed = $currentAssessment && ! $isLocked && $currentAssessment->finalized_at !== null;
    $workflowStatus = $isLocked ? 'Locked' : ($isReviewed ? 'Reviewed' : 'Draft');
    $statusClasses = $isLocked
        ? 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30'
        : ($isReviewed ? 'bg-blue-500/15 text-blue-300 border-blue-500/30' : 'bg-amber-500/15 text-amber-300 border-amber-500/30');

    $checklistTotal = max(1, $reviewWorkspace['checklist']->count());
    $checklistDone = $reviewWorkspace['checklist']->whereIn('status', ['obtained', 'verified', 'not_applicable'])->count();
    $reviewPct = (int) round(($checklistDone / $checklistTotal) * 100);
    $missingDisplay = fn (?float $val, bool $available = true) => $available && $val !== null ? 'LKR '.number_format($val, 2) : '— (Not recorded)';
@endphp

<section
    aria-label="INSCRIPT Corporate Tax Workspace"
    class="tx-ws"
    x-data="{
        screen: 'overview',
        setScreen(s) {
            this.screen = s;
            try { sessionStorage.setItem('tx_ws_screen_' + window.location.pathname, s); } catch (e) {}
        },
        init() {
            try {
                const saved = sessionStorage.getItem('tx_ws_screen_' + window.location.pathname);
                if (saved) this.screen = saved;
            } catch (e) {}
            this.$watch('screen', (val) => {
                try { sessionStorage.setItem('tx_ws_screen_' + window.location.pathname, val); } catch (e) {}
            });
        },
        lastSyncedSection: null,
        editRevenueModal: false,
        editRevenue: {},
        editAssetModal: false,
        editAsset: {},
        editLossModal: false,
        editLoss: {},
        editExportModal: false,
        editExport: {}
    }"
    x-effect="
        if (typeof activeSection !== 'undefined' && activeSection !== lastSyncedSection) {
            lastSyncedSection = activeSection;
            const map = {
                revenue_review: 'revenue',
                income_classification: 'revenue',
                expense_review: 'revenue',
                rnd_marketing: 'revenue',
                capital_allowances: 'assets_losses',
                losses: 'assets_losses',
                foreign_export: 'exports',
                adjustments: 'computation',
                computation: 'computation',
                reconciliation: 'computation',
                reports: 'computation',
                credits_payments: 'payments_calendar'
            };
            if (map[activeSection]) {
                screen = map[activeSection];
            }
        }
    "
>
    <!-- Slim Workspace Bar -->
    <div class="tx-ws-top">
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-xs font-bold">Y/A {{ $taxYearShort }} (LKR)</span>
            <span class="tx-badge {{ $isLocked ? 'tx-badge--ok' : ($isReviewed ? 'tx-badge--info' : 'tx-badge--warn') }}">
                Status: {{ $workflowStatus }}
            </span>
            @if(! $isLocked)
                <span class="tx-badge tx-badge--warn">
                    ESTIMATE (UNCONFIRMED)
                </span>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if($currentAssessment && ! $isLocked)
                <form method="POST" action="{{ route('admin.finance.tax.assessment.lock', $currentAssessment) }}" class="inline">
                    @csrf
                    <input type="hidden" name="action" value="mark_reviewed">
                    <button type="submit" class="tx-btn tx-btn--ghost tx-btn--sm">
                        <i data-lucide="check"></i>
                        <span>Mark Reviewed</span>
                    </button>
                </form>
                <form method="POST" action="{{ route('admin.finance.tax.assessment.lock', $currentAssessment) }}" class="inline" onsubmit="return confirm('Lock and confirm Y/A {{ $taxYearShort }}? Locked periods cannot be modified.');">
                    @csrf
                    <input type="hidden" name="action" value="lock_confirmed">
                    <button type="submit" class="tx-btn tx-btn--primary tx-btn--sm">
                        <i data-lucide="lock"></i>
                        <span>Lock &amp; Confirm</span>
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- Numbered Pill Tabs -->
    <nav role="tablist" aria-label="Tax Management Screens" class="tx-ws-tabs">
        @foreach([
            'overview' => '01 Overview',
            'computation' => '02 Computation',
            'revenue' => '03 Revenue Review (' . $revSum['count'] . ')',
            'assets_losses' => '04 Assets & Losses (' . $assetSum['count'] . ' / ' . $lossSum['rows']->count() . ')',
            'exports' => '05 15% Export Test (' . $expSum['count'] . ')',
            'payments_calendar' => '06 Payments & Calendar',
        ] as $key => $label)
            <button
                type="button"
                role="tab"
                :aria-selected="screen === '{{ $key }}'"
                @click="screen = '{{ $key }}'"
                :class="screen === '{{ $key }}' ? 'is-active' : ''"
                class="tx-ws-tab"
            >
                {{ $label }}
            </button>
        @endforeach
    </nav>

    <div class="p-5 space-y-5 text-xs">
        <!-- ==================== SCREEN 1: OVERVIEW ==================== -->
        <div x-show="screen === 'overview'" role="tabpanel" class="space-y-4">
            @if(! $hasPnl)
                <div class="p-3.5 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-200 text-xs">
                    <strong>Missing Accounting Data:</strong> No monthly P&amp;L statements are recorded for Y/A {{ $taxYearShort }}. Unrecorded figures are shown as <strong>&mdash;</strong> instead of zero.
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="p-4 rounded-xl bg-[#12202b] border border-[#1e3547]">
                    <div class="text-[10px] font-bold uppercase text-slate-300">Accounting Profit (P&amp;L)</div>
                    <div class="text-lg font-bold text-white font-mono mt-1">{{ $missingDisplay($rec['accounting_profit_before_tax'], $hasPnl) }}</div>
                    <div class="text-[11px] text-slate-400 mt-1">{{ $fySummary['months_recorded'] }}/12 months recorded</div>
                </div>
                <div class="p-4 rounded-xl bg-[#12202b] border border-[#1e3547]">
                    <div class="text-[10px] font-bold uppercase text-slate-300 flex items-center justify-between">
                        <span>Taxable Income</span>
                        @if(! $isLocked)<span class="text-[9px] px-1.5 py-0.5 rounded bg-amber-500/15 text-amber-300">ESTIMATE</span>@endif
                    </div>
                    <div class="text-lg font-bold text-white font-mono mt-1">{{ $missingDisplay($rec['total_taxable_income'], $hasPnl || $revSum['count'] > 0) }}</div>
                    <div class="text-[11px] text-slate-400 mt-1">15% Export: {{ $missingDisplay($rec['export_15_taxable_income'], $hasPnl || $expSum['count'] > 0) }}</div>
                </div>
                <div class="p-4 rounded-xl bg-[#12202b] border border-[#1e3547]">
                    <div class="text-[10px] font-bold uppercase text-slate-300 flex items-center justify-between">
                        <span>Gross Tax Payable</span>
                        @if(! $isLocked)<span class="text-[9px] px-1.5 py-0.5 rounded bg-amber-500/15 text-amber-300">ESTIMATE</span>@endif
                    </div>
                    <div class="text-lg font-bold text-white font-mono mt-1">{{ $missingDisplay($rec['gross_income_tax'], $hasPnl || $revSum['count'] > 0) }}</div>
                    <div class="text-[11px] text-slate-400 mt-1">Credits &amp; Paid: {{ money($rec['tax_credits_and_payments']) }}</div>
                </div>
                <div class="p-4 rounded-xl bg-[#12202b] border border-[#1e3547]">
                    <div class="text-[10px] font-bold uppercase text-slate-300">Outstanding Balance</div>
                    <div class="text-lg font-bold {{ $rec['net_tax_payable_or_refundable'] > 0 ? 'text-amber-300' : 'text-emerald-300' }} font-mono mt-1">
                        {{ $hasPnl || $revSum['count'] > 0 ? 'LKR '.number_format(abs($rec['net_tax_payable_or_refundable']), 2).($rec['is_refundable'] ? ' (Refund)' : '') : '— (Not computed)' }}
                    </div>
                    <div class="text-[11px] text-slate-400 mt-1">Final due: {{ $rec['final_payment_due_date'] }}</div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <div class="p-4 rounded-xl bg-[#12202b] border border-[#1e3547] space-y-2.5">
                    <div class="flex items-center justify-between">
                        <h4 class="font-bold text-white">Review Progress (Section 8 Records)</h4>
                        <span class="font-mono font-bold text-amber-300">{{ $checklistDone }}/{{ $reviewWorkspace['checklist']->count() }} ({{ $reviewPct }}%)</span>
                    </div>
                    <div class="w-full h-2.5 rounded-full bg-[#0f1b24] overflow-hidden border border-[#1e3547]">
                        <div class="h-full bg-[#c71d21]" style="width: {{ $reviewPct }}%;"></div>
                    </div>
                    <div class="grid grid-cols-2 gap-2 pt-1 text-[11px] text-slate-300">
                        <div>Revenue items: <strong class="text-white">{{ $revSum['count'] }}</strong></div>
                        <div>Fixed assets: <strong class="text-white">{{ $assetSum['count'] }}</strong></div>
                        <div>Export contracts: <strong class="text-white">{{ $expSum['count'] }}</strong></div>
                        <div>Evidence uploads: <strong class="text-white">{{ $docs->count() }}</strong></div>
                    </div>
                </div>

                <div class="p-4 rounded-xl bg-[#12202b] border border-[#1e3547] space-y-2">
                    <div class="flex items-center justify-between">
                        <h4 class="font-bold text-white">Upcoming &amp; Overdue Due Dates</h4>
                        <button type="button" @click="screen = 'payments_calendar'" class="text-[11px] font-semibold text-amber-300 hover:underline cursor-pointer">View All &rarr;</button>
                    </div>
                    @forelse(array_slice($p4['items'], 0, 4) as $dueRow)
                        <div class="flex items-center justify-between py-1.5 border-b border-[#1e3547] last:border-0">
                            <div>
                                <span class="font-semibold text-white">{{ $dueRow['title'] }}</span>
                                <span class="text-[10px] text-slate-400 ml-1">({{ $dueRow['due_date'] }})</span>
                            </div>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $dueRow['status'] === 'overdue' ? 'bg-rose-500/20 text-rose-300' : ($dueRow['status'] === 'paid' ? 'bg-emerald-500/20 text-emerald-300' : 'bg-amber-500/20 text-amber-300') }}">
                                {{ str_replace('_', ' ', $dueRow['status']) }}
                            </span>
                        </div>
                    @empty
                        <div class="text-slate-400 py-3">No scheduled obligations yet for Y/A {{ $taxYearShort }}.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- ==================== SCREEN 2: COMPUTATION ==================== -->
        <div x-show="screen === 'computation'" role="tabpanel" class="space-y-4">
            <div class="p-3.5 rounded-xl bg-[#12202b] border border-[#1e3547] flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="text-[11px] text-slate-300">
                    <strong class="text-white">Formal Section 7 Tax Reconciliation</strong> &middot;
                    @if($act11['is_act11_effective'])
                        Act No. 11 of 2026: <strong>(A &minus; C) / B</strong> with Component A = <strong>{{ money($act11['component_a']) }}</strong>.
                    @else
                        Y/A {{ $taxYearShort }} Gross Tax (<strong>{{ money($rec['gross_income_tax']) }}</strong>) becomes Component A for Y/A {{ $act11['next_tax_year'] }} instalments under Act No. 11 of 2026.
                    @endif
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('admin.finance.tax.reconciliation.print', ['tax_year' => $taxYearShort]) }}" target="_blank" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-[#1a2e3d] hover:bg-[#233c50] text-white border border-[#2a475e]">Print View</a>
                    <a href="{{ route('admin.finance.tax.reconciliation.print', ['tax_year' => $taxYearShort, 'format' => 'pdf']) }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-[#c71d21] hover:bg-[#a8181c] text-white">Download PDF</a>
                    @if($currentAssessment && ! $isLocked)
                        <form method="POST" action="{{ route('admin.finance.tax.review.apply', $currentAssessment) }}">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-700 hover:bg-emerald-600 text-white cursor-pointer">Apply to Assessment</button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-[#1e3547] bg-[#12202b]">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-[#0f1b24] text-[10px] uppercase tracking-wider text-slate-300 border-b border-[#1e3547]">
                        <tr>
                            <th class="px-4 py-2.5">Reconciliation Line</th>
                            <th class="px-4 py-2.5">Legal Basis</th>
                            <th class="px-4 py-2.5">Supporting Schedule / Evidence</th>
                            <th class="px-4 py-2.5 text-right">Amount (LKR)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#1e3547]">
                        <tr>
                            <td class="px-4 py-2 font-bold text-white">1. Accounting profit before tax</td>
                            <td class="px-4 py-2 text-slate-300">Financial Statements</td>
                            <td class="px-4 py-2 text-slate-400">12-month P&amp;L ({{ $fySummary['months_recorded'] }}/12 months)</td>
                            <td class="px-4 py-2 text-right font-mono font-bold">{{ $missingDisplay($rec['accounting_profit_before_tax'], $hasPnl) }}</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-2">2. Add: non-deductible expenses &amp; balancing charges</td>
                            <td class="px-4 py-2 text-slate-300">IRA Sec. 10, 11, 16</td>
                            <td class="px-4 py-2 text-slate-400">Book depr. ({{ money($rec['book_depreciation_add_back']) }}) + Disallowed ({{ money($rec['expense_disallowed'] ?? 0) }})</td>
                            <td class="px-4 py-2 text-right font-mono text-amber-300">+ {{ number_format($rec['non_deductible_expenses'], 2) }}</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-2">3. Less: allowable deductions &amp; exempt income</td>
                            <td class="px-4 py-2 text-slate-300">IRA Sec. 11, 12, 15, 15A</td>
                            <td class="px-4 py-2 text-slate-400">Verified expense schedule &amp; exemptions</td>
                            <td class="px-4 py-2 text-right font-mono text-emerald-300">- {{ number_format($rec['allowable_deductions'], 2) }}</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-2">4. Less: capital allowances</td>
                            <td class="px-4 py-2 text-slate-300">IRA Sec. 16 &amp; 4th Sch.</td>
                            <td class="px-4 py-2 text-slate-400">Fixed Asset Register ({{ $assetSum['count'] }} asset(s))</td>
                            <td class="px-4 py-2 text-right font-mono text-emerald-300">- {{ number_format($rec['capital_allowances'], 2) }}</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-2">5. Revenue timing adjustments</td>
                            <td class="px-4 py-2 text-slate-300">IRA Sec. 21, 23; SLFRS 15</td>
                            <td class="px-4 py-2 text-slate-400">Project Revenue Review ({{ $revSum['count'] }} contract(s))</td>
                            <td class="px-4 py-2 text-right font-mono {{ $rec['revenue_timing_adjustment'] >= 0 ? 'text-amber-300' : 'text-emerald-300' }}">
                                {{ $rec['revenue_timing_adjustment'] >= 0 ? '+ ' : '- ' }}{{ number_format(abs($rec['revenue_timing_adjustment']), 2) }}
                            </td>
                        </tr>
                        <tr class="bg-[#0f1b24]/60">
                            <td class="px-4 py-2 font-bold text-white">6. Adjusted profit before losses</td>
                            <td class="px-4 py-2 text-slate-300">Subtotal</td>
                            <td class="px-4 py-2 text-slate-400">&mdash;</td>
                            <td class="px-4 py-2 text-right font-mono font-bold">{{ number_format($rec['profit_before_losses'], 2) }}</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-2">7. Less: eligible carried-forward losses</td>
                            <td class="px-4 py-2 text-slate-300">IRA Sec. 19(1) &amp; 19(3)</td>
                            <td class="px-4 py-2 text-slate-400">6-year &amp; reduced-rate ring-fenced ({{ $lossSum['rows']->count() }} row(s))</td>
                            <td class="px-4 py-2 text-right font-mono text-emerald-300">- {{ number_format($rec['eligible_losses_applied'], 2) }}</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-2 text-blue-300 font-semibold">8a. Taxable income — 15% Service Exports</td>
                            <td class="px-4 py-2 text-slate-300">IRD Tax Chart {{ $taxYearShort }}</td>
                            <td class="px-4 py-2 text-slate-400">{{ $expSum['eligible_count'] }} qualifying export contract(s)</td>
                            <td class="px-4 py-2 text-right font-mono text-blue-300">{{ number_format($rec['export_15_taxable_income'], 2) }}</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-2 font-semibold text-white">8b. Taxable income — Standard ({{ number_format($rec['standard_rate_percent'], 2) }}%)</td>
                            <td class="px-4 py-2 text-slate-300">IRD Standard Rate</td>
                            <td class="px-4 py-2 text-slate-400">Standard business &amp; non-qualifying foreign income</td>
                            <td class="px-4 py-2 text-right font-mono">{{ number_format($rec['standard_30_taxable_income'], 2) }}</td>
                        </tr>
                        <tr class="bg-[#0f1b24]/60">
                            <td class="px-4 py-2 font-bold text-white">9. Gross income tax {{ ! $isLocked ? '(ESTIMATE)' : '' }}</td>
                            <td class="px-4 py-2 text-slate-300">15% + {{ number_format($rec['standard_rate_percent'], 0) }}%</td>
                            <td class="px-4 py-2 text-slate-400">15%: {{ number_format($rec['tax_at_15'], 2) }} | Std: {{ number_format($rec['tax_at_30'], 2) }}</td>
                            <td class="px-4 py-2 text-right font-mono font-bold">{{ number_format($rec['gross_income_tax'], 2) }}</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-2">10. Less: verified tax credits &amp; payments</td>
                            <td class="px-4 py-2 text-slate-300">Instalments, WHT &amp; AIT</td>
                            <td class="px-4 py-2 text-slate-400">{{ $credSum['payments']->count() }} payment/certificate record(s)</td>
                            <td class="px-4 py-2 text-right font-mono text-emerald-300">- {{ number_format($rec['tax_credits_and_payments'], 2) }}</td>
                        </tr>
                        <tr class="bg-[#0f1b24]">
                            <td class="px-4 py-3 font-bold text-white">11. Net tax {{ $rec['is_refundable'] ? 'refundable' : 'payable' }} {{ ! $isLocked ? '(ESTIMATE)' : '' }}</td>
                            <td class="px-4 py-3 text-slate-300">Due: {{ $rec['final_payment_due_date'] }}</td>
                            <td class="px-4 py-3 text-slate-400">{{ $docs->count() }} supporting evidence file(s)</td>
                            <td class="px-4 py-3 text-right font-mono font-bold text-amber-300">{{ number_format(abs($rec['net_tax_payable_or_refundable']), 2) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ==================== SCREEN 3: REVENUE REVIEW ==================== -->
        <div x-show="screen === 'revenue'" role="tabpanel" class="space-y-4">
            <div class="p-3 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-200 text-[11px]">
                <strong>Accrual Rule (Sec. 21 &amp; 23):</strong> Unpaid invoices or unfinished projects are never automatically removed from taxable income. Document SLFRS 15 and tax entitlement separately.
            </div>

            @if($tablesReady && ! $isLocked)
                <form method="POST" action="{{ route('admin.finance.tax.review.revenue.store') }}" class="p-4 rounded-xl bg-[#12202b] border border-[#1e3547] grid grid-cols-1 md:grid-cols-4 gap-3">
                    @csrf
                    <input type="hidden" name="tax_year" value="{{ $taxYearShort }}">
                    <input type="text" name="customer_name" required placeholder="Customer Name *" class="rounded-lg bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5 focus:ring-2 focus:ring-[#c71d21]">
                    <input type="text" name="project_name" required placeholder="Project Name *" class="rounded-lg bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5 focus:ring-2 focus:ring-[#c71d21]">
                    <select name="category" required class="rounded-lg bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                        @foreach(\App\Models\Finance\TaxRevenueReview::CATEGORIES as $k => $lbl)
                            <option value="{{ $k }}">{{ $lbl }}</option>
                        @endforeach
                    </select>
                    <input type="number" step="0.01" name="contract_value" required placeholder="Contract Value *" class="rounded-lg bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                    <input type="number" step="0.01" name="amount_invoiced" required placeholder="Invoiced *" class="rounded-lg bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                    <input type="number" step="0.01" name="amount_received" required placeholder="Received *" class="rounded-lg bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                    <input type="number" step="0.01" name="accounting_revenue_recognised" required placeholder="Earned Rev (SLFRS 15) *" class="rounded-lg bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                    <input type="number" step="0.01" name="taxable_income_recognised" required placeholder="Taxable Income (Sec 23) *" class="rounded-lg bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                    <input type="text" name="completion_evidence" placeholder="Reason / Evidence (SOW, milestone, email...)" class="md:col-span-3 rounded-lg bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                    <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-[#c71d21] hover:bg-[#a8181c] text-white cursor-pointer">+ Add Project</button>
                </form>
            @endif

            <div class="overflow-x-auto rounded-xl border border-[#1e3547] bg-[#12202b]">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-[#0f1b24] text-[10px] uppercase text-slate-300 border-b border-[#1e3547]">
                        <tr>
                            <th class="px-3 py-2">Project &amp; Status</th>
                            <th class="px-3 py-2 text-right">Invoiced</th>
                            <th class="px-3 py-2 text-right">Outstanding</th>
                            <th class="px-3 py-2 text-right">Earned Rev</th>
                            <th class="px-3 py-2 text-right">Tax Diff</th>
                            <th class="px-3 py-2">Reason / Evidence</th>
                            <th class="px-3 py-2 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#1e3547]">
                        @forelse($reviewWorkspace['revenue_reviews'] as $rev)
                            <tr>
                                <td class="px-3 py-2">
                                    <div class="font-bold text-white">{{ $rev->customer_name }} &mdash; {{ $rev->project_name }}</div>
                                    <div class="text-[10px] text-slate-400">{{ \App\Models\Finance\TaxRevenueReview::CATEGORIES[$rev->category] ?? $rev->category }}</div>
                                </td>
                                <td class="px-3 py-2 text-right font-mono">{{ number_format($rev->amount_invoiced, 2) }}</td>
                                <td class="px-3 py-2 text-right font-mono text-amber-300">{{ number_format($rev->amount_outstanding, 2) }}</td>
                                <td class="px-3 py-2 text-right font-mono">{{ number_format($rev->accounting_revenue_recognised, 2) }}</td>
                                <td class="px-3 py-2 text-right font-mono {{ $rev->timing_difference >= 0 ? 'text-amber-300' : 'text-emerald-300' }}">{{ number_format($rev->timing_difference, 2) }}</td>
                                <td class="px-3 py-2 text-[11px] text-slate-300">{{ $rev->completion_evidence ?: '—' }}</td>
                                <td class="px-3 py-2 text-right whitespace-nowrap space-x-2">
                                    @if(! $isLocked)
                                        <button type="button" @click="editRevenue = {{ Js::from($rev) }}; editRevenueModal = true" class="text-blue-300 hover:underline font-semibold cursor-pointer">Edit</button>
                                        <form method="POST" action="{{ route('admin.finance.tax.review.revenue.destroy', $rev) }}" class="inline" onsubmit="return confirm('Delete this project revenue review?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-rose-400 hover:underline font-semibold cursor-pointer">Delete</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-3 py-6 text-center text-slate-400">No project revenue reviews recorded for Y/A {{ $taxYearShort }}.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ==================== SCREEN 4: ASSETS AND LOSSES ==================== -->
        <div x-show="screen === 'assets_losses'" role="tabpanel" class="space-y-5">
            <!-- Fixed Assets -->
            <div class="space-y-3">
                <h4 class="font-bold text-white text-sm">Fixed Asset Register &amp; Section 16 Capital Allowances</h4>
                @if($tablesReady && ! $isLocked)
                    <form method="POST" action="{{ route('admin.finance.tax.review.assets.store') }}" class="p-4 rounded-xl bg-[#12202b] border border-[#1e3547] grid grid-cols-1 md:grid-cols-4 gap-3">
                        @csrf
                        <input type="hidden" name="tax_year" value="{{ $taxYearShort }}">
                        <input type="text" name="asset_description" required placeholder="Asset Description *" class="rounded-lg bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                        <select name="asset_category" class="rounded-lg bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                            @foreach(\App\Models\Finance\TaxFixedAsset::ASSET_CATEGORIES as $k => $lbl)
                                <option value="{{ $k }}">{{ $lbl }}</option>
                            @endforeach
                        </select>
                        <input type="date" name="acquisition_date" required class="rounded-lg bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                        <input type="number" step="0.01" name="cost" required placeholder="Cost (LKR) *" class="rounded-lg bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                        <input type="number" step="0.01" name="business_use_percent" value="100.00" required placeholder="Bus. Use %" class="rounded-lg bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                        <input type="number" step="0.01" name="book_depreciation" value="0.00" required placeholder="Book Depr." class="rounded-lg bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                        <input type="number" step="0.01" name="prior_tax_allowances" value="0.00" placeholder="Prior Allow." class="rounded-lg bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                        <div class="flex gap-2">
                            <input type="number" step="0.01" name="capital_allowance_rate" value="20.00" required class="w-1/2 rounded-lg bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2 py-1.5">
                            <button type="submit" class="w-1/2 px-2 py-1.5 rounded-lg text-xs font-semibold bg-[#c71d21] hover:bg-[#a8181c] text-white cursor-pointer">+ Add Asset</button>
                        </div>
                    </form>
                @endif

                <div class="overflow-x-auto rounded-xl border border-[#1e3547] bg-[#12202b]">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-[#0f1b24] text-[10px] uppercase text-slate-300 border-b border-[#1e3547]">
                            <tr>
                                <th class="px-3 py-2">Asset</th>
                                <th class="px-3 py-2 text-right">Cost</th>
                                <th class="px-3 py-2 text-right">Book Depr. (+Back)</th>
                                <th class="px-3 py-2 text-right">Sec. 16 Allowance</th>
                                <th class="px-3 py-2 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#1e3547]">
                            @forelse($reviewWorkspace['fixed_assets'] as $asset)
                                <tr>
                                    <td class="px-3 py-2 font-bold text-white">{{ $asset->asset_name }} <span class="text-[10px] text-slate-400 font-normal">({{ $asset->purchase_date?->format('Y-m-d') }})</span></td>
                                    <td class="px-3 py-2 text-right font-mono">{{ number_format($asset->cost, 2) }}</td>
                                    <td class="px-3 py-2 text-right font-mono text-amber-300">+ {{ number_format($asset->accounting_depreciation, 2) }}</td>
                                    <td class="px-3 py-2 text-right font-mono text-emerald-300">- {{ number_format($asset->current_year_allowance, 2) }}</td>
                                    <td class="px-3 py-2 text-right whitespace-nowrap space-x-2">
                                        @if(! $isLocked)
                                            <button type="button" @click="editAsset = {{ Js::from($asset) }}; editAssetModal = true" class="text-blue-300 hover:underline font-semibold cursor-pointer">Edit</button>
                                            <form method="POST" action="{{ route('admin.finance.tax.review.assets.destroy', $asset) }}" class="inline" onsubmit="return confirm('Delete this asset?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-rose-400 hover:underline font-semibold cursor-pointer">Delete</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-3 py-5 text-center text-slate-400">No fixed assets recorded for Y/A {{ $taxYearShort }}.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Carried-Forward Losses -->
            <div class="space-y-3">
                <h4 class="font-bold text-white text-sm">Carried-Forward Losses (Section 19: 6-Year Limit &amp; Reduced-Rate Ring-Fencing)</h4>
                @if($tablesReady && ! $isLocked)
                    <form method="POST" action="{{ route('admin.finance.tax.review.losses.store') }}" class="p-4 rounded-xl bg-[#12202b] border border-[#1e3547] grid grid-cols-1 md:grid-cols-6 gap-2.5">
                        @csrf
                        <input type="hidden" name="tax_year" value="{{ $taxYearShort }}">
                        <input type="text" name="origin_tax_year" required placeholder="Origin Y/A (2022/23) *" class="rounded-lg bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                        <select name="rate_category" class="rounded-lg bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                            @foreach(\App\Models\Finance\TaxLossCarryforward::RATE_CATEGORIES as $k => $lbl)
                                <option value="{{ $k }}">{{ $lbl }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="origin_source" required placeholder="Origin Source *" class="rounded-lg bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                        <input type="number" step="0.01" name="original_loss_amount" required placeholder="Original Loss *" class="rounded-lg bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                        <input type="number" step="0.01" name="claimed_this_year" required placeholder="Claim This Year *" class="rounded-lg bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                        <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-[#c71d21] hover:bg-[#a8181c] text-white cursor-pointer">+ Add Loss</button>
                    </form>
                @endif

                <div class="overflow-x-auto rounded-xl border border-[#1e3547] bg-[#12202b]">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-[#0f1b24] text-[10px] uppercase text-slate-300 border-b border-[#1e3547]">
                            <tr>
                                <th class="px-3 py-2">Origin Y/A &amp; Expiry</th>
                                <th class="px-3 py-2">Rate Bucket</th>
                                <th class="px-3 py-2 text-right">Remaining</th>
                                <th class="px-3 py-2 text-right">Eligible Claim</th>
                                <th class="px-3 py-2 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#1e3547]">
                            @forelse($lossSum['rows'] as $row)
                                @php
                                    $l = $row['model'];
                                    $originStart = \App\Models\Finance\TaxLossCarryforward::extractStartYear($l->origin_tax_year);
                                    $expiryYa = $originStart ? sprintf('%04d/%02d', $originStart + 6, ($originStart + 7) % 100) : '—';
                                @endphp
                                <tr>
                                    <td class="px-3 py-2">
                                        <span class="font-bold text-white">{{ $l->origin_tax_year }}</span>
                                        <span class="text-[10px] text-slate-400 ml-1">(Expires after {{ $expiryYa }})</span>
                                        @if(! $row['within_six_years'])
                                            <span class="ml-1 px-1.5 py-0.5 rounded bg-rose-500/20 text-rose-300 text-[10px] font-bold">EXPIRED</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2">{{ \App\Models\Finance\TaxLossCarryforward::RATE_CATEGORIES[$l->rate_category] ?? $l->rate_category }}</td>
                                    <td class="px-3 py-2 text-right font-mono">{{ number_format($row['remaining_balance'], 2) }}</td>
                                    <td class="px-3 py-2 text-right font-mono text-emerald-300">{{ number_format($row['eligible_claim'], 2) }}</td>
                                    <td class="px-3 py-2 text-right whitespace-nowrap space-x-2">
                                        @if(! $isLocked)
                                            <button type="button" @click="editLoss = {{ Js::from($l) }}; editLossModal = true" class="text-blue-300 hover:underline font-semibold cursor-pointer">Edit</button>
                                            <form method="POST" action="{{ route('admin.finance.tax.review.losses.destroy', $l) }}" class="inline" onsubmit="return confirm('Delete this loss entry?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-rose-400 hover:underline font-semibold cursor-pointer">Delete</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-3 py-5 text-center text-slate-400">No carried-forward losses recorded for Y/A {{ $taxYearShort }}.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ==================== SCREEN 5: 15% EXPORT TEST ==================== -->
        <div x-show="screen === 'exports'" role="tabpanel" class="space-y-4">
            @if($tablesReady && ! $isLocked)
                <form method="POST" action="{{ route('admin.finance.tax.review.exports.store') }}" class="p-4 rounded-xl bg-[#12202b] border border-[#1e3547] space-y-3">
                    @csrf
                    <input type="hidden" name="tax_year" value="{{ $taxYearShort }}">
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                        <input type="text" name="customer_name" required placeholder="Foreign Customer *" class="rounded-lg bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                        <input type="text" name="customer_country" required placeholder="Country *" class="rounded-lg bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                        <input type="text" name="service_description" required placeholder="Service Description *" class="rounded-lg bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                        <input type="text" name="utilisation_location" required placeholder="Where Utilised *" class="rounded-lg bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                        <input type="text" name="currency_code" required value="USD" placeholder="Currency (USD/GBP) *" class="rounded-lg bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                        <input type="number" step="0.01" name="foreign_currency_amount" required placeholder="FX Amount *" class="rounded-lg bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                        <input type="number" step="0.01" name="lkr_gross_income" required placeholder="LKR Gross Income *" class="rounded-lg bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                        <input type="number" step="0.01" name="allocated_expenses" required value="0.00" placeholder="Allocated Expenses *" class="rounded-lg bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                    </div>
                    <div class="flex flex-wrap items-center gap-4 text-[11px]">
                        <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="utilised_outside_sl" value="1" class="rounded"> Utilised Outside SL</label>
                        <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="remitted_through_sl_bank" value="1" class="rounded"> Remitted via SL Bank</label>
                        <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="has_signed_contract" value="1" class="rounded"> Signed Contract</label>
                        <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="has_invoice" value="1" class="rounded"> Invoice</label>
                        <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="has_bank_advice" value="1" class="rounded"> Bank Advice</label>
                        <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="has_utilisation_proof" value="1" class="rounded"> Utilisation Proof</label>
                        <button type="submit" class="ml-auto px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-[#c71d21] hover:bg-[#a8181c] text-white cursor-pointer">+ Test Export Contract</button>
                    </div>
                </form>
            @endif

            <div class="overflow-x-auto rounded-xl border border-[#1e3547] bg-[#12202b]">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-[#0f1b24] text-[10px] uppercase text-slate-300 border-b border-[#1e3547]">
                        <tr>
                            <th class="px-3 py-2">Contract &amp; Foreign Use</th>
                            <th class="px-3 py-2">FX &amp; Bank Remittance</th>
                            <th class="px-3 py-2 text-right">Net Profit (LKR)</th>
                            <th class="px-3 py-2">Result</th>
                            <th class="px-3 py-2 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#1e3547]">
                        @forelse($reviewWorkspace['export_contracts'] as $c)
                            <tr>
                                <td class="px-3 py-2">
                                    <div class="font-bold text-white">{{ $c->customer_name }} ({{ $c->customer_country }})</div>
                                    <div class="text-[10px] text-slate-400">Utilised: {{ $c->utilisation_location }}</div>
                                </td>
                                <td class="px-3 py-2 text-[11px]">{{ $c->currency_code }} {{ number_format($c->foreign_currency_amount, 2) }} &middot; {{ $c->remitted_through_sl_bank ? 'SL Bank Remitted' : 'Not Remitted' }}</td>
                                <td class="px-3 py-2 text-right font-mono font-bold">{{ number_format($c->net_export_profit, 2) }}</td>
                                <td class="px-3 py-2">
                                    @if($c->is_eligible_15_percent)
                                        <span class="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300 text-[10px] font-bold">Qualifies (15%)</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded bg-amber-500/20 text-amber-300 text-[10px] font-bold">Standard rate (30%)</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2 text-right whitespace-nowrap space-x-2">
                                    @if(! $isLocked)
                                        <button type="button" @click="editExport = {{ Js::from($c) }}; editExportModal = true" class="text-blue-300 hover:underline font-semibold cursor-pointer">Edit</button>
                                        <form method="POST" action="{{ route('admin.finance.tax.review.exports.destroy', $c) }}" class="inline" onsubmit="return confirm('Delete this export contract?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-rose-400 hover:underline font-semibold cursor-pointer">Delete</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-3 py-6 text-center text-slate-400">No export contracts tested for Y/A {{ $taxYearShort }}.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ==================== SCREEN 6: PAYMENTS AND CALENDAR ==================== -->
        <div x-show="screen === 'payments_calendar'" role="tabpanel" class="space-y-5">
            <div class="p-4 rounded-xl bg-[#12202b] border border-[#1e3547] flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h4 class="font-bold text-white">Instalments, Credits &amp; Statutory Calendar</h4>
                    <p class="text-[11px] text-slate-300">Overdue: <strong class="text-rose-300">{{ $p4['overdue_count'] }}</strong> &middot; Est. Interest (Sec. 159): <strong class="text-amber-300">{{ money($p4['total_estimated_interest']) }}</strong> &middot; Est. Penalty (Sec. 179): <strong class="text-amber-300">{{ money($p4['total_estimated_penalty']) }}</strong></p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @if($act11['is_act11_effective'])
                        <form method="POST" action="{{ route('admin.finance.tax.instalments.syncAct11') }}">
                            @csrf
                            <input type="hidden" name="tax_year" value="{{ $taxYearShort }}">
                            <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-[#1a2e3d] hover:bg-[#233c50] text-white border border-[#2a475e] cursor-pointer">Sync Act 11 Instalments</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('admin.finance.tax.reminders.send') }}">
                        @csrf
                        <input type="hidden" name="tax_year" value="{{ $taxYearShort }}">
                        <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-[#c71d21] hover:bg-[#a8181c] text-white cursor-pointer">Send Reminders</button>
                    </form>
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-[#1e3547] bg-[#12202b]">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-[#0f1b24] text-[10px] uppercase text-slate-300 border-b border-[#1e3547]">
                        <tr>
                            <th class="px-3 py-2">Obligation</th>
                            <th class="px-3 py-2">Due Date</th>
                            <th class="px-3 py-2 text-right">Outstanding</th>
                            <th class="px-3 py-2 text-right">Est. Interest / Penalty</th>
                            <th class="px-3 py-2">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#1e3547]">
                        @forelse($p4['items'] as $row)
                            <tr>
                                <td class="px-3 py-2 font-semibold text-white">{{ $row['tax_type'] }} &mdash; {{ $row['title'] }}</td>
                                <td class="px-3 py-2 font-mono">{{ $row['due_date'] }}</td>
                                <td class="px-3 py-2 text-right font-mono">{{ number_format($row['outstanding'], 2) }}</td>
                                <td class="px-3 py-2 text-right font-mono text-amber-300">{{ number_format($row['estimated_interest'] + $row['estimated_penalty'], 2) }}</td>
                                <td class="px-3 py-2 uppercase text-[10px] font-bold">{{ str_replace('_', ' ', $row['status']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-3 py-5 text-center text-slate-400">No calendar obligations found for Y/A {{ $taxYearShort }}.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Section 8 Records Checklist & Evidence Uploads -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <div class="p-4 rounded-xl bg-[#12202b] border border-[#1e3547] space-y-2.5">
                    <h4 class="font-bold text-white">Section 8 Required Records Checklist</h4>
                    @forelse($reviewWorkspace['checklist'] as $item)
                        <form method="POST" action="{{ route('admin.finance.tax.review.checklist.update', $item) }}" class="p-2.5 rounded-lg bg-[#0f1b24] border border-[#1e3547] space-y-1.5">
                            @csrf
                            <div class="text-[11px] font-semibold text-white">{{ $item->title }}</div>
                            <div class="flex flex-wrap items-center gap-2">
                                <input type="text" name="evidence_reference" value="{{ $item->evidence_reference }}" placeholder="Evidence ref..." class="flex-1 rounded bg-[#12202b] border border-[#1e3547] text-white text-[11px] px-2 py-1">
                                <select name="status" class="rounded bg-[#12202b] border border-[#1e3547] text-white text-[11px] px-2 py-1">
                                    @foreach(\App\Models\Finance\TaxReviewChecklist::STATUSES as $sKey => $sLabel)
                                        <option value="{{ $sKey }}" {{ $item->status === $sKey ? 'selected' : '' }}>{{ $sLabel }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="px-2.5 py-1 rounded text-[11px] font-semibold bg-[#c71d21] hover:bg-[#a8181c] text-white cursor-pointer">Save</button>
                            </div>
                        </form>
                    @empty
                        <div class="text-slate-400">Checklist unavailable until migrated.</div>
                    @endforelse
                </div>

                <div class="p-4 rounded-xl bg-[#12202b] border border-[#1e3547] space-y-3">
                    <h4 class="font-bold text-white">Supporting Evidence Uploads</h4>
                    @if(! $isLocked)
                        <form method="POST" action="{{ route('admin.finance.tax.evidence.store') }}" enctype="multipart/form-data" class="p-3 rounded-lg bg-[#0f1b24] border border-[#1e3547] space-y-2">
                            @csrf
                            <input type="hidden" name="tax_year" value="{{ $taxYearShort }}">
                            <select name="document_type" class="w-full rounded bg-[#12202b] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                                @foreach(\App\Models\Finance\TaxEvidenceDocument::DOCUMENT_TYPES as $k => $lbl)
                                    <option value="{{ $k }}">{{ $lbl }}</option>
                                @endforeach
                            </select>
                            <input type="text" name="title" required placeholder="Document Title *" class="w-full rounded bg-[#12202b] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <input type="file" name="file" required class="text-[11px] text-slate-300">
                                <button type="submit" class="px-3 py-1.5 rounded text-xs font-semibold bg-[#c71d21] hover:bg-[#a8181c] text-white cursor-pointer">Upload</button>
                            </div>
                        </form>
                    @endif
                    <div class="divide-y divide-[#1e3547]">
                        @forelse($docs as $doc)
                            <div class="py-2 flex items-center justify-between gap-2">
                                <div>
                                    <div class="font-semibold text-white">{{ $doc->title }}</div>
                                    <div class="text-[10px] text-slate-400">{{ $doc->original_filename }}</div>
                                </div>
                                <div class="space-x-2 whitespace-nowrap">
                                    <a href="{{ route('admin.finance.tax.evidence.download', $doc) }}" class="text-blue-300 hover:underline font-semibold">Download</a>
                                    @if(! $isLocked)
                                        <form method="POST" action="{{ route('admin.finance.tax.evidence.destroy', $doc) }}" class="inline" onsubmit="return confirm('Delete this evidence file?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-rose-400 hover:underline font-semibold cursor-pointer">Delete</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="py-4 text-center text-slate-400">No evidence uploaded yet for Y/A {{ $taxYearShort }}.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- EDIT MODALS (Revenue, Asset, Loss, Export) -->
    <div x-show="editRevenueModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4">
        <form method="POST" :action="'{{ url('/admin/finance/tax/review/revenue') }}/' + editRevenue.id" class="w-full max-w-lg bg-[#12202b] border border-[#1e3547] rounded-2xl p-5 space-y-3">
            @csrf
            @method('PUT')
            <h4 class="font-bold text-white text-sm">Edit Project Revenue Review</h4>
            <div class="grid grid-cols-2 gap-2.5">
                <input type="text" name="customer_name" x-model="editRevenue.customer_name" required class="rounded bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                <input type="text" name="project_name" x-model="editRevenue.project_name" required class="rounded bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                <select name="category" x-model="editRevenue.category" class="col-span-2 rounded bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                    @foreach(\App\Models\Finance\TaxRevenueReview::CATEGORIES as $k => $lbl)
                        <option value="{{ $k }}">{{ $lbl }}</option>
                    @endforeach
                </select>
                <input type="number" step="0.01" name="contract_value" x-model="editRevenue.contract_value" required class="rounded bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                <input type="number" step="0.01" name="amount_invoiced" x-model="editRevenue.amount_invoiced" required class="rounded bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                <input type="number" step="0.01" name="amount_received" x-model="editRevenue.amount_received" required class="rounded bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                <input type="number" step="0.01" name="accounting_revenue_recognised" x-model="editRevenue.accounting_revenue_recognised" required class="rounded bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                <input type="number" step="0.01" name="taxable_income_recognised" x-model="editRevenue.taxable_income_recognised" required class="col-span-2 rounded bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                <input type="text" name="completion_evidence" x-model="editRevenue.completion_evidence" placeholder="Evidence / Reason" class="col-span-2 rounded bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="editRevenueModal = false" class="px-3 py-1.5 rounded-lg text-xs bg-[#0f1b24] text-slate-300 border border-[#1e3547] cursor-pointer">Cancel</button>
                <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-[#c71d21] text-white cursor-pointer">Save Changes</button>
            </div>
        </form>
    </div>

    <div x-show="editAssetModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4">
        <form method="POST" :action="'{{ url('/admin/finance/tax/review/assets') }}/' + editAsset.id" class="w-full max-w-lg bg-[#12202b] border border-[#1e3547] rounded-2xl p-5 space-y-3">
            @csrf
            @method('PUT')
            <h4 class="font-bold text-white text-sm">Edit Fixed Asset</h4>
            <div class="grid grid-cols-2 gap-2.5">
                <input type="text" name="asset_description" x-model="editAsset.asset_name" required class="col-span-2 rounded bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                <select name="asset_category" x-model="editAsset.asset_category" class="rounded bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                    @foreach(\App\Models\Finance\TaxFixedAsset::ASSET_CATEGORIES as $k => $lbl)
                        <option value="{{ $k }}">{{ $lbl }}</option>
                    @endforeach
                </select>
                <input type="date" name="acquisition_date" :value="(editAsset.purchase_date || '').slice(0, 10)" required class="rounded bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                <input type="number" step="0.01" name="cost" x-model="editAsset.cost" required class="rounded bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                <input type="number" step="0.01" name="business_use_percent" x-model="editAsset.business_use_percent" required class="rounded bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                <input type="number" step="0.01" name="book_depreciation" x-model="editAsset.accounting_depreciation" required class="rounded bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                <input type="number" step="0.01" name="prior_tax_allowances" x-model="editAsset.prior_tax_allowances" class="rounded bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                <input type="number" step="0.01" name="capital_allowance_rate" x-model="editAsset.tax_allowance_rate" required class="col-span-2 rounded bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="editAssetModal = false" class="px-3 py-1.5 rounded-lg text-xs bg-[#0f1b24] text-slate-300 border border-[#1e3547] cursor-pointer">Cancel</button>
                <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-[#c71d21] text-white cursor-pointer">Save Changes</button>
            </div>
        </form>
    </div>

    <div x-show="editLossModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4">
        <form method="POST" :action="'{{ url('/admin/finance/tax/review/losses') }}/' + editLoss.id" class="w-full max-w-lg bg-[#12202b] border border-[#1e3547] rounded-2xl p-5 space-y-3">
            @csrf
            @method('PUT')
            <h4 class="font-bold text-white text-sm">Edit Carried-Forward Loss</h4>
            <div class="grid grid-cols-2 gap-2.5">
                <input type="text" name="origin_tax_year" x-model="editLoss.origin_tax_year" required class="rounded bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                <select name="rate_category" x-model="editLoss.rate_category" class="rounded bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                    @foreach(\App\Models\Finance\TaxLossCarryforward::RATE_CATEGORIES as $k => $lbl)
                        <option value="{{ $k }}">{{ $lbl }}</option>
                    @endforeach
                </select>
                <input type="text" name="origin_source" x-model="editLoss.origin_source" required class="col-span-2 rounded bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                <input type="number" step="0.01" name="original_loss_amount" x-model="editLoss.original_loss_amount" required class="rounded bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                <input type="number" step="0.01" name="claimed_this_year" x-model="editLoss.claimed_this_year" required class="rounded bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="editLossModal = false" class="px-3 py-1.5 rounded-lg text-xs bg-[#0f1b24] text-slate-300 border border-[#1e3547] cursor-pointer">Cancel</button>
                <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-[#c71d21] text-white cursor-pointer">Save Changes</button>
            </div>
        </form>
    </div>

    <div x-show="editExportModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4">
        <form method="POST" :action="'{{ url('/admin/finance/tax/review/exports') }}/' + editExport.id" class="w-full max-w-lg bg-[#12202b] border border-[#1e3547] rounded-2xl p-5 space-y-3">
            @csrf
            @method('PUT')
            <h4 class="font-bold text-white text-sm">Edit 15% Export Contract</h4>
            <div class="grid grid-cols-2 gap-2.5">
                <input type="text" name="customer_name" x-model="editExport.customer_name" required class="rounded bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                <input type="text" name="customer_country" x-model="editExport.customer_country" required class="rounded bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                <input type="text" name="service_description" x-model="editExport.service_description" required class="rounded bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                <input type="text" name="utilisation_location" x-model="editExport.utilisation_location" required class="rounded bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                <input type="text" name="currency_code" x-model="editExport.currency_code" required class="rounded bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                <input type="number" step="0.01" name="foreign_currency_amount" x-model="editExport.foreign_currency_amount" required class="rounded bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                <input type="number" step="0.01" name="lkr_gross_income" x-model="editExport.lkr_gross_income" required class="rounded bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
                <input type="number" step="0.01" name="allocated_expenses" x-model="editExport.allocated_expenses" required class="rounded bg-[#0f1b24] border border-[#1e3547] text-white text-xs px-2.5 py-1.5">
            </div>
            <div class="flex flex-wrap gap-3 text-[11px]">
                <label class="inline-flex items-center gap-1"><input type="checkbox" name="utilised_outside_sl" value="1" :checked="editExport.utilised_outside_sl"> Outside SL</label>
                <label class="inline-flex items-center gap-1"><input type="checkbox" name="remitted_through_sl_bank" value="1" :checked="editExport.remitted_through_sl_bank"> SL Bank</label>
                <label class="inline-flex items-center gap-1"><input type="checkbox" name="has_signed_contract" value="1" :checked="editExport.has_signed_contract"> Contract</label>
                <label class="inline-flex items-center gap-1"><input type="checkbox" name="has_invoice" value="1" :checked="editExport.has_invoice"> Invoice</label>
                <label class="inline-flex items-center gap-1"><input type="checkbox" name="has_bank_advice" value="1" :checked="editExport.has_bank_advice"> Bank Advice</label>
                <label class="inline-flex items-center gap-1"><input type="checkbox" name="has_utilisation_proof" value="1" :checked="editExport.has_utilisation_proof"> Utilisation Proof</label>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="editExportModal = false" class="px-3 py-1.5 rounded-lg text-xs bg-[#0f1b24] text-slate-300 border border-[#1e3547] cursor-pointer">Cancel</button>
                <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-[#c71d21] text-white cursor-pointer">Save Changes</button>
            </div>
        </form>
    </div>
</section>
