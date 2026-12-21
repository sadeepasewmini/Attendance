<x-app-layout>
    <x-slot name="header">Corporate Tax Management</x-slot>
    <x-slot name="title">Advanced Corporate Tax Management — {{ $profile['company_name'] ?? 'INSCRIPT (PVT) LTD' }}</x-slot>

    @include('admin.finance.tax.partials.tax-ui-styles')

    @php
        $fd = $foundationData ?? [];
        $kpis = $fd['kpis'] ?? [];
        $charts = $fd['charts'] ?? ['income' => [], 'expense' => [], 'position' => [], 'trend' => []];
        $fy = $fd['financial_year'] ?? null;
        $fyList = $fd['financial_years'] ?? collect();
        $profile = $fd['company_profile'] ?? [];
        $amendments = $fd['amendments_2026'] ?? [];
        $wizardSteps = $fd['wizard_steps'] ?? [];
        $hasVerifiedRule = $fd['has_verified_rule'] ?? false;
        $auditLogs = $fd['audit_logs'] ?? collect();
        $hasPnl = ($kpis['months_recorded'] ?? 0) > 0;
        $isLocked = ($currentAssessment && in_array($currentAssessment->status, ['confirmed', 'paid'], true)) || ($fy && $fy->isLocked());
        $currency = finance_currency_code();
        $fyStatusLabel = $fy ? (\App\Models\Finance\TaxFinancialYear::STATUSES[$fy->status] ?? $fy->status) : 'Open';
        $isRefundable = ($kpis['refundable'] ?? 0) > 0;
        $wizardDoneCount = collect($wizardSteps)->where('done', true)->count();
        $wizardTotalCount = max(1, count($wizardSteps));
        $wizardPct = (int) round(($wizardDoneCount / $wizardTotalCount) * 100);

        $navGroups = [
            'Overview' => [
                'dashboard' => ['step' => '01', 'icon' => 'layout-dashboard', 'label' => 'Tax Dashboard', 'desc' => 'Annual KPIs, charts & wizard'],
                'financial_years' => ['step' => '02', 'icon' => 'calendar', 'label' => 'Financial Year Management', 'desc' => 'Apr–Mar years & locking'],
                'configuration' => ['step' => '03', 'icon' => 'sliders-horizontal', 'label' => 'Tax Configuration', 'desc' => 'Profile, rate rules & 2026 Act'],
            ],
            'Review' => [
                'revenue_review' => ['step' => '04', 'icon' => 'file-spreadsheet', 'label' => 'Revenue & Project Review', 'desc' => 'SLFRS 15 vs Sec. 23'],
                'income_classification' => ['step' => '05', 'icon' => 'layers', 'label' => 'Income Classification', 'desc' => 'Local vs foreign streams'],
                'expense_review' => ['step' => '06', 'icon' => 'receipt', 'label' => 'Expense Tax Review', 'desc' => 'Sec. 10–12 deductibility'],
                'capital_allowances' => ['step' => '07', 'icon' => 'building-2', 'label' => 'Capital Allowances', 'desc' => 'Sec. 16 asset register'],
                'rnd_marketing' => ['step' => '08', 'icon' => 'flask-conical', 'label' => 'R&D & Marketing Review', 'desc' => 'Sec. 15 & 15A eligibility'],
                'losses' => ['step' => '09', 'icon' => 'trending-down', 'label' => 'Previous Year Tax Losses', 'desc' => 'Sec. 19 6-yr carry-forward'],
                'foreign_export' => ['step' => '10', 'icon' => 'globe', 'label' => 'Foreign Income & Export Tax', 'desc' => '15% statutory test'],
            ],
            'Compute' => [
                'adjustments' => ['step' => '11', 'icon' => 'git-compare', 'label' => 'Tax Adjustments', 'desc' => 'Add-backs & deductions'],
                'computation' => ['step' => '12', 'icon' => 'calculator', 'label' => 'Tax Computation', 'desc' => '10-step tax calculation'],
                'credits_payments' => ['step' => '13', 'icon' => 'credit-card', 'label' => 'Tax Credits & Payments', 'desc' => 'Instalments, WHT & AIT'],
                'reconciliation' => ['step' => '14', 'icon' => 'scale', 'label' => 'Tax Reconciliation', 'desc' => 'Accounting vs taxable profit'],
            ],
            'Output' => [
                'reports' => ['step' => '15', 'icon' => 'file-text', 'label' => 'Tax Reports', 'desc' => 'PDF & Excel schedules'],
                'audit_trail' => ['step' => '16', 'icon' => 'history', 'label' => 'Audit Trail', 'desc' => 'Immutable tax log'],
            ],
        ];
    @endphp

    <div
        class="tx"
        x-data="{
            activeSection: '{{ $activeSection ?? 'dashboard' }}',
            selectSection(key) {
                this.activeSection = key;
                try { sessionStorage.setItem('tx_active_section_' + window.location.pathname, key); } catch (e) {}
                if (window.innerWidth < 1024 && this.$refs.mainPane) {
                    this.$refs.mainPane.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            }
        }"
        x-init="
            try {
                const params = new URLSearchParams(window.location.search);
                if (!params.has('section')) {
                    const saved = sessionStorage.getItem('tx_active_section_' + window.location.pathname);
                    if (saved) activeSection = saved;
                } else {
                    sessionStorage.setItem('tx_active_section_' + window.location.pathname, activeSection);
                }
            } catch (e) {}
            if (window.lucide) { window.lucide.createIcons(); }
        "
    >
        <!-- ==================== HERO ==================== -->
        <header class="tx-hero">
            <div class="tx-hero-left">
                <div class="tx-hero-chips">
                    <span class="tx-chip tx-chip--accent">
                        <i data-lucide="shield-check" style="width:12px;height:12px;"></i>
                        SUPER ADMIN EXCLUSIVE
                    </span>
                    <span class="tx-chip {{ $isLocked ? 'tx-chip--ok' : 'tx-chip--warn' }}">
                        {{ $fyStatusLabel }}@if(! $isLocked) &middot; ESTIMATE @endif
                    </span>
                    <span class="tx-chip">Rule {{ $fy->rule_version ?? 'v2025.1' }}</span>
                    <span class="tx-chip">Last Calculated: {{ $kpis['last_calculated_at'] ?? '—' }}</span>
                </div>
                <h1>Corporate Tax Management</h1>
                <p class="tx-hero-sub">
                    <strong>{{ $profile['company_name'] ?? 'INSCRIPT (PVT) LTD' }}</strong> &middot;
                    Sri Lanka Year of Assessment {{ $taxYearShort }} ({{ $assessmentRange['description'] }}) &middot;
                    Currency: <strong>{{ $currency }}</strong>
                </p>
            </div>

            <div class="tx-hero-glass">
                <div>
                    <div class="tx-hero-pos-label">{{ $isRefundable ? 'Refundable Position' : 'Remaining Tax Payable' }}</div>
                    <div class="tx-hero-pos-val tx-num">
                        @if($hasPnl)
                            {{ $isRefundable ? money($kpis['refundable']) : money($kpis['remaining_payable'] ?? 0) }}
                        @else
                            &mdash; (Awaiting P&amp;L)
                        @endif
                    </div>
                </div>

                <form method="GET" action="{{ route('admin.finance.tax.index') }}" class="tx-fy-form">
                    <input type="hidden" name="section" :value="activeSection">
                    <label for="taxYearSelect" class="tx-sr-only">Financial Year</label>
                    <select id="taxYearSelect" name="tax_year" class="tx-fy-select">
                        @foreach($availableTaxYears as $yr)
                            <option value="{{ $yr }}" {{ $yr === $taxYearShort ? 'selected' : '' }}>FY {{ $yr }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="tx-btn tx-btn--primary">
                        <i data-lucide="calendar"></i>
                        <span>Load FY</span>
                    </button>
                </form>
            </div>
        </header>

        <!-- ==================== ALERTS ==================== -->
        @if(! $hasVerifiedRule)
            <div role="alert" class="tx-alert tx-alert--warn">
                <i data-lucide="alert-triangle"></i>
                <div>
                    <strong>Legislation Verification Notice:</strong> Tax legislation for FY {{ $taxYearShort }} has not yet been marked as verified in Financial Year Management / Tax Configuration. Review rates and 2026 amendments before finalization.
                </div>
            </div>
        @endif

        @if(! $hasPnl)
            <div role="alert" class="tx-alert tx-alert--info">
                <i data-lucide="alert-circle"></i>
                <div>
                    <strong>Unreviewed / Missing P&amp;L:</strong> {{ $kpis['months_recorded'] ?? 0 }}/12 monthly P&amp;L statements recorded for FY {{ $taxYearShort }}. Missing figures are shown as <strong>&mdash;</strong> instead of zero.
                </div>
            </div>
        @endif

        @if($errors->any())
            <div role="alert" class="tx-alert tx-alert--neg">
                <i data-lucide="alert-circle"></i>
                <div>
                    <strong>Validation Error:</strong>
                    <ul style="margin: 0.25rem 0 0 1rem; padding: 0;">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <!-- ==================== SHELL: SIDEBAR NAV + CONTENT ==================== -->
        <div class="tx-shell">
            <nav class="tx-nav" aria-label="Tax Management Navigation">
                @foreach($navGroups as $groupLabel => $items)
                    <div class="tx-nav-group">{{ $groupLabel }}</div>
                    @foreach($items as $secKey => $secMeta)
                        <button
                            type="button"
                            @click="selectSection('{{ $secKey }}')"
                            :class="activeSection === '{{ $secKey }}' ? 'is-active' : ''"
                            :aria-current="activeSection === '{{ $secKey }}' ? 'page' : false"
                            class="tx-nav-item"
                        >
                            <span class="tx-nav-icon">
                                <i data-lucide="{{ $secMeta['icon'] }}"></i>
                            </span>
                            <span class="tx-nav-text">
                                <span class="tx-nav-title">{{ $secMeta['label'] }}</span>
                                <span class="tx-nav-desc">{{ $secMeta['desc'] }}</span>
                            </span>
                            <span class="tx-nav-step">{{ $secMeta['step'] }}</span>
                        </button>
                    @endforeach
                @endforeach
            </nav>

            <main class="tx-main" x-ref="mainPane">
                <!-- ==================== 1. TAX DASHBOARD ==================== -->
                <div x-show="activeSection === 'dashboard'" class="tx-pane">
                    <!-- a) Four Headline KPI Cards -->
                    <div class="tx-kpi-grid-lg">
                        <div class="tx-kpi-lg tx-kpi-lg--info">
                            <div class="tx-kpi-lg-top">
                                <span class="tx-kpi-lg-label">Accounting Profit Before Tax</span>
                                <span class="tx-kpi-lg-icon"><i data-lucide="landmark"></i></span>
                            </div>
                            <div class="tx-kpi-lg-val tx-num">{{ $hasPnl ? money($kpis['accounting_profit'] ?? 0) : '—' }}</div>
                            <div class="tx-kpi-lg-sub">{{ $kpis['months_recorded'] ?? 0 }}/12 P&amp;L months</div>
                        </div>

                        <div class="tx-kpi-lg tx-kpi-lg--warn">
                            <div class="tx-kpi-lg-top">
                                <span class="tx-kpi-lg-label">Taxable Profit</span>
                                <span class="tx-kpi-lg-icon"><i data-lucide="calculator"></i></span>
                            </div>
                            <div class="tx-kpi-lg-val tx-num">{{ ($hasPnl || ($reviewWorkspace['revenue_summary']['count'] ?? 0) > 0) ? money($kpis['taxable_profit'] ?? 0) : '—' }}</div>
                            <div class="tx-kpi-lg-sub">{{ $isLocked ? 'Confirmed' : 'Estimate' }}</div>
                        </div>

                        <div class="tx-kpi-lg">
                            <div class="tx-kpi-lg-top">
                                <span class="tx-kpi-lg-label">Gross Corporate Tax</span>
                                <span class="tx-kpi-lg-icon"><i data-lucide="scale"></i></span>
                            </div>
                            <div class="tx-kpi-lg-val tx-num">{{ $hasPnl ? money($kpis['gross_tax'] ?? 0) : '—' }}</div>
                            <div class="tx-kpi-lg-sub">Before credits &amp; payments</div>
                        </div>

                        <div class="tx-kpi-lg tx-kpi-lg--ok">
                            <div class="tx-kpi-lg-top">
                                <span class="tx-kpi-lg-label">{{ $isRefundable ? 'Tax Refundable' : 'Remaining Tax Payable' }}</span>
                                <span class="tx-kpi-lg-icon"><i data-lucide="coins"></i></span>
                            </div>
                            <div class="tx-kpi-lg-val tx-num">{{ $hasPnl ? money($isRefundable ? $kpis['refundable'] : ($kpis['remaining_payable'] ?? 0)) : '—' }}</div>
                            <div class="tx-kpi-lg-sub">{{ $isRefundable ? 'Refundable excess credits' : 'Balance due' }}</div>
                        </div>
                    </div>

                    <!-- b) Position at a Glance (Remaining 8 KPIs) -->
                    <div class="tx-card">
                        <div class="tx-sechead">
                            <div>
                                <h2>Position at a glance</h2>
                                <p>Income, expenses, rate buckets, credits, and open review items for FY {{ $taxYearShort }}</p>
                            </div>
                        </div>
                        <div class="tx-kpi-grid-sm">
                            <div class="tx-kpi-sm">
                                <div class="tx-kpi-sm-label">Total Accounting Income</div>
                                <div class="tx-kpi-sm-val tx-num">{{ $hasPnl ? money($kpis['total_income'] ?? 0) : '—' }}</div>
                                <div class="tx-kpi-sm-sub">Accrual P&amp;L revenue</div>
                            </div>
                            <div class="tx-kpi-sm">
                                <div class="tx-kpi-sm-label">Total Accounting Expenses</div>
                                <div class="tx-kpi-sm-val tx-num">{{ $hasPnl ? money($kpis['total_expenses'] ?? 0) : '—' }}</div>
                                <div class="tx-kpi-sm-sub">Before disallowances</div>
                            </div>
                            <div class="tx-kpi-sm">
                                <div class="tx-kpi-sm-label">Standard Rate Income (30%)</div>
                                <div class="tx-kpi-sm-val tx-num">{{ $hasPnl ? money($kpis['standard_income'] ?? 0) : '—' }}</div>
                                <div class="tx-kpi-sm-sub">{{ number_format($activeCorporateTaxRate, 2) }}% standard rate</div>
                            </div>
                            <div class="tx-kpi-sm">
                                <div class="tx-kpi-sm-label">Qualifying Service-Export (15%)</div>
                                <div class="tx-kpi-sm-val tx-num">{{ money($kpis['export_income'] ?? 0) }}</div>
                                <div class="tx-kpi-sm-sub">Verified contracts only</div>
                            </div>
                            <div class="tx-kpi-sm">
                                <div class="tx-kpi-sm-label">Verified Tax Credits</div>
                                <div class="tx-kpi-sm-val tx-num">{{ money($kpis['verified_credits'] ?? 0) }}</div>
                                <div class="tx-kpi-sm-sub">AIT &amp; WHT certificates</div>
                            </div>
                            <div class="tx-kpi-sm">
                                <div class="tx-kpi-sm-label">Tax Already Paid</div>
                                <div class="tx-kpi-sm-val tx-num">{{ money($kpis['tax_paid'] ?? 0) }}</div>
                                <div class="tx-kpi-sm-sub">Instalments &amp; settlements</div>
                            </div>
                            <div class="tx-kpi-sm">
                                <div class="tx-kpi-sm-label">Pending Tax Reviews</div>
                                <div class="tx-kpi-sm-val tx-num">{{ $kpis['pending_reviews'] ?? 0 }}</div>
                                <div class="tx-kpi-sm-sub">Checklist &amp; foreign items</div>
                            </div>
                            <div class="tx-kpi-sm">
                                <div class="tx-kpi-sm-label">Unverified Tax Adjustments</div>
                                <div class="tx-kpi-sm-val tx-num">{{ $kpis['unverified_adjustments'] ?? 0 }}</div>
                                <div class="tx-kpi-sm-sub">Draft / under review</div>
                            </div>
                        </div>
                    </div>

                    <!-- c) Four Chart Cards (A–D) -->
                    <div class="tx-charts-grid">
                        <div class="tx-card">
                            <div class="tx-sechead"><h3>A. Income Breakdown</h3></div>
                            @php $incTotal = array_sum(array_map('abs', $charts['income'] ?: [])); $maxInc = max(1.0, (float) max(array_map('abs', $charts['income'] ?: [1.0]))); @endphp
                            @if($incTotal > 0)
                                @foreach($charts['income'] as $lbl => $val)
                                    <div class="tx-bar-row">
                                        <div class="tx-bar-head">
                                            <span>{{ $lbl }}</span>
                                            <span class="tx-num" style="font-weight:700;">{{ money($val) }}</span>
                                        </div>
                                        <div class="tx-bar-track">
                                            <div class="tx-bar-fill {{ $val < 0 ? 'tx-bar-fill--neg' : '' }}" style="width: {{ min(100, round((abs($val) / $maxInc) * 100, 1)) }}%;"></div>
                                        </div>
                                    </div>
                                @endforeach
                            @else
                                <div class="tx-bar-empty">No income records classified for FY {{ $taxYearShort }} yet.</div>
                            @endif
                        </div>

                        <div class="tx-card">
                            <div class="tx-sechead"><h3>B. Expense Breakdown</h3></div>
                            @php $expTotal = array_sum(array_map('abs', $charts['expense'] ?: [])); $maxExp = max(1.0, (float) max(array_map('abs', $charts['expense'] ?: [1.0]))); @endphp
                            @if($expTotal > 0)
                                @foreach($charts['expense'] as $lbl => $val)
                                    <div class="tx-bar-row">
                                        <div class="tx-bar-head">
                                            <span>{{ $lbl }}</span>
                                            <span class="tx-num" style="font-weight:700;">{{ money($val) }}</span>
                                        </div>
                                        <div class="tx-bar-track">
                                            <div class="tx-bar-fill {{ $val < 0 ? 'tx-bar-fill--neg' : 'tx-bar-fill--warn' }}" style="width: {{ min(100, round((abs($val) / $maxExp) * 100, 1)) }}%;"></div>
                                        </div>
                                    </div>
                                @endforeach
                            @else
                                <div class="tx-bar-empty">No categorized expense transactions recorded in FY {{ $taxYearShort }} yet.</div>
                            @endif
                        </div>

                        <div class="tx-card">
                            <div class="tx-sechead"><h3>C. Tax Position</h3></div>
                            @php $posTotal = array_sum(array_map('abs', $charts['position'] ?: [])); $maxPos = max(1.0, (float) max(array_map('abs', $charts['position'] ?: [1.0]))); @endphp
                            @if($posTotal > 0)
                                @foreach($charts['position'] as $lbl => $val)
                                    <div class="tx-bar-row">
                                        <div class="tx-bar-head">
                                            <span>{{ $lbl }}</span>
                                            <span class="tx-num" style="font-weight:700;">{{ money($val) }}</span>
                                        </div>
                                        <div class="tx-bar-track">
                                            <div class="tx-bar-fill {{ $val < 0 ? 'tx-bar-fill--neg' : 'tx-bar-fill--ok' }}" style="width: {{ min(100, round((abs($val) / $maxPos) * 100, 1)) }}%;"></div>
                                        </div>
                                    </div>
                                @endforeach
                            @else
                                <div class="tx-bar-empty">No tax position computed for FY {{ $taxYearShort }} yet.</div>
                            @endif
                        </div>

                        <div class="tx-card">
                            <div class="tx-sechead"><h3>D. Annual Tax Trend</h3></div>
                            @if(count($charts['trend']) > 0)
                                @php $maxTr = max(1.0, (float) max(array_map(fn($t) => max(abs($t['taxable_profit']), abs($t['tax_liability'])), $charts['trend']))); @endphp
                                @foreach($charts['trend'] as $tr)
                                    <div class="tx-bar-row">
                                        <div class="tx-bar-head">
                                            <span style="font-weight:700;">FY {{ $tr['year'] }}</span>
                                            <span class="tx-num">Taxable: {{ money($tr['taxable_profit']) }} &middot; Tax: <strong>{{ money($tr['tax_liability']) }}</strong></span>
                                        </div>
                                        <div class="tx-bar-track">
                                            <div class="tx-bar-fill {{ $tr['tax_liability'] < 0 ? 'tx-bar-fill--neg' : '' }}" style="width: {{ min(100, round((abs($tr['tax_liability']) / $maxTr) * 100, 1)) }}%;"></div>
                                        </div>
                                    </div>
                                @endforeach
                            @else
                                <div class="tx-bar-empty">No historical annual assessments recorded yet.</div>
                            @endif
                        </div>
                    </div>

                    <!-- c2) Connected P&L Statements (Apr–Mar) -->
                    <div class="tx-card">
                        <div class="tx-sechead">
                            <div>
                                <h2>Connected Monthly P&amp;L Statements (FY {{ $taxYearShort }})</h2>
                                <p>Live accrual figures from Profit &amp; Loss feeding Accounting Profit Before Tax (1 April – 31 March).</p>
                            </div>
                            <div class="tx-sechead-actions">
                                <form method="POST" action="{{ route('admin.finance.tax.syncPnl') }}" style="display:inline;">
                                    @csrf
                                    <input type="hidden" name="tax_year" value="{{ $taxYearShort }}">
                                    <button type="submit" class="tx-btn tx-btn--primary tx-btn--sm">
                                        <i data-lucide="refresh-cw"></i>
                                        <span>Sync from P&amp;L</span>
                                    </button>
                                </form>
                                <a href="{{ route('admin.finance.pnl.index') }}" class="tx-btn tx-btn--ghost tx-btn--sm">
                                    <i data-lucide="external-link"></i>
                                    <span>Open P&amp;L</span>
                                </a>
                            </div>
                        </div>

                        <div class="tx-table-wrap">
                            <table class="tx-table">
                                <thead>
                                    <tr>
                                        <th>Period</th>
                                        <th class="is-num">Total Income</th>
                                        <th class="is-num">Total Expenses</th>
                                        <th class="is-num">Net Profit Before Tax</th>
                                        <th>P&amp;L Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse(($annualAccounting['months'] ?? collect()) as $pnlRow)
                                        @php
                                            $pnlLabel = \Carbon\Carbon::createFromDate($pnlRow->year, $pnlRow->month, 1)->format('M Y');
                                        @endphp
                                        <tr>
                                            <td style="font-weight:700;">{{ $pnlLabel }}</td>
                                            <td class="is-num tx-num">{{ money($pnlRow->total_income) }}</td>
                                            <td class="is-num tx-num">{{ money($pnlRow->total_expenses) }}</td>
                                            <td class="is-num tx-num" style="font-weight:700; color:{{ $pnlRow->net_profit < 0 ? 'var(--tx-neg)' : 'var(--tx-ok)' }};">{{ money($pnlRow->net_profit) }}</td>
                                            <td>
                                                <span class="tx-badge {{ $pnlRow->isLocked() ? 'tx-badge--ok' : 'tx-badge--info' }}">
                                                    {{ $pnlRow->isLocked() ? 'Finalized' : ucfirst($pnlRow->status) }}
                                                </span>
                                            </td>
                                            <td>
                                                <a href="{{ route('admin.finance.pnl.index', ['year' => $pnlRow->year, 'month' => $pnlRow->month]) }}" class="tx-btn tx-btn--ghost tx-btn--sm">
                                                    <span>View P&amp;L</span>
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" style="text-align:center; color:var(--muted); padding:1.25rem;">
                                                No Monthly P&amp;L statements recorded for FY {{ $taxYearShort }} yet.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                @if(($annualAccounting['months'] ?? collect())->isNotEmpty())
                                    <tfoot>
                                        <tr style="border-top:2px solid var(--border); font-weight:800;">
                                            <td>FY {{ $taxYearShort }} Total ({{ $annualAccounting['months_recorded'] ?? 0 }}/12 months)</td>
                                            <td class="is-num tx-num">{{ money($annualAccounting['total_income'] ?? 0) }}</td>
                                            <td class="is-num tx-num">{{ money($annualAccounting['total_expenses'] ?? 0) }}</td>
                                            <td class="is-num tx-num">{{ money($annualAccounting['accounting_profit_before_tax'] ?? 0) }}</td>
                                            <td colspan="2">Synced to Tax Assessment</td>
                                        </tr>
                                    </tfoot>
                                @endif
                            </table>
                        </div>
                    </div>

                    <!-- d) 10-Step Guided Annual Tax Preparation Wizard -->
                    <div class="tx-card">
                        <div class="tx-wiz-head">
                            <div>
                                <h3 style="margin:0; font-size:0.95rem; font-weight:800;">Guided Annual Tax Preparation Wizard (FY {{ $taxYearShort }})</h3>
                                <p style="margin:0.2rem 0 0; font-size:0.75rem; color:var(--muted);">Save progress anytime across sessions; click any step to open that review screen.</p>
                            </div>
                            <span class="tx-badge tx-badge--info tx-num">{{ $wizardDoneCount }} / {{ count($wizardSteps) }} Complete</span>
                        </div>
                        <div class="tx-wiz-progress" aria-label="Wizard completion progress">
                            <div class="tx-wiz-progress-fill" style="width: {{ $wizardPct }}%;"></div>
                        </div>
                        <div class="tx-wiz-grid">
                            @foreach($wizardSteps as $ws)
                                <button type="button" @click="selectSection('{{ $ws['section'] }}')" class="tx-wiz-step {{ $ws['done'] ? 'is-done' : '' }}">
                                    <span class="tx-wiz-check">
                                        <span>Step {{ $ws['step'] }}</span>
                                        @if($ws['done'])
                                            <i data-lucide="check-circle-2" style="width:14px;height:14px;"></i>
                                        @endif
                                    </span>
                                    <span style="font-size:0.75rem; font-weight:700;">{{ $ws['title'] }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- ==================== 2. FINANCIAL YEAR MANAGEMENT ==================== -->
                <div x-show="activeSection === 'financial_years'" class="tx-pane">
                    <div class="tx-card">
                        <div class="tx-sechead">
                            <div>
                                <h2>Financial Year Management (1 April – 31 March)</h2>
                                <p>Manage opening balances, rule versions, legislation verification, and year locking.</p>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('admin.finance.tax.financialYears.store') }}" class="tx-form-panel" style="margin-bottom:1rem;">
                            @csrf
                            <div class="tx-field">
                                <label for="fy_year_label">Financial Year</label>
                                <select id="fy_year_label" name="year_label" required class="tx-input">
                                    @foreach($availableTaxYears as $yr)
                                        <option value="{{ $yr }}" {{ $yr === $taxYearShort ? 'selected' : '' }}>FY {{ $yr }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="tx-field">
                                <label for="fy_open_loss">Opening Loss Balance (LKR)</label>
                                <input id="fy_open_loss" type="number" step="0.01" name="opening_loss_balance" value="{{ $fy->opening_loss_balance ?? 0 }}" class="tx-input tx-num">
                            </div>
                            <div class="tx-field">
                                <label for="fy_open_credit">Opening Credit Balance (LKR)</label>
                                <input id="fy_open_credit" type="number" step="0.01" name="opening_credit_balance" value="{{ $fy->opening_credit_balance ?? 0 }}" class="tx-input tx-num">
                            </div>
                            <div class="tx-field" style="justify-content:center;">
                                <label style="display:flex;align-items:center;gap:0.45rem;cursor:pointer;color:var(--ink);">
                                    <input type="checkbox" name="legislation_verified" value="1" {{ ($fy?->legislation_verified ?? false) ? 'checked' : '' }}>
                                    <span>Legislation Verified</span>
                                </label>
                            </div>
                            <div style="grid-column: 1 / -1; display:flex; justify-content:flex-end;">
                                <button type="submit" class="tx-btn tx-btn--primary">
                                    <i data-lucide="check"></i>
                                    <span>Save Financial Year</span>
                                </button>
                            </div>
                        </form>

                        <div class="tx-table-wrap">
                            <table class="tx-table">
                                <thead>
                                    <tr>
                                        <th>Year</th>
                                        <th>Period</th>
                                        <th>Rule Version</th>
                                        <th>Status</th>
                                        <th style="text-align:right;">Workflow Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($fyList as $fyRow)
                                        @php
                                            $fyBadge = $fyRow->isLocked() ? 'tx-badge--ok' : (in_array($fyRow->status, ['under_review', 'in_progress', 'approved'], true) ? 'tx-badge--info' : 'tx-badge--mute');
                                        @endphp
                                        <tr>
                                            <td style="font-weight:700;">FY {{ $fyRow->year_label }}</td>
                                            <td>{{ $fyRow->start_date?->format('Y-m-d') }} to {{ $fyRow->end_date?->format('Y-m-d') }}</td>
                                            <td class="tx-num">{{ $fyRow->rule_version }}</td>
                                            <td><span class="tx-badge {{ $fyBadge }}">{{ str_replace('_', ' ', $fyRow->status) }}</span></td>
                                            <td style="text-align:right;">
                                                @if(! $fyRow->isLocked())
                                                    <form method="POST" action="{{ route('admin.finance.tax.financialYears.status', $fyRow) }}" style="display:inline-flex;gap:0.4rem;align-items:center;">
                                                        @csrf
                                                        <select name="status" class="tx-input" style="height:30px;width:auto;">
                                                            @foreach(\App\Models\Finance\TaxFinancialYear::STATUSES as $sKey => $sLabel)
                                                                <option value="{{ $sKey }}" {{ $fyRow->status === $sKey ? 'selected' : '' }}>{{ $sLabel }}</option>
                                                            @endforeach
                                                        </select>
                                                        <button type="submit" class="tx-btn tx-btn--primary tx-btn--sm">Update</button>
                                                    </form>
                                                @else
                                                    <span class="tx-badge tx-badge--ok"><i data-lucide="lock" style="width:11px;height:11px;"></i> Locked</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:1.25rem;">Financial year table pending migration.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- ==================== 3. TAX CONFIGURATION ==================== -->
                <div x-show="activeSection === 'configuration'" class="tx-pane">
                    <div class="tx-card">
                        <div class="tx-sechead">
                            <div>
                                <h2>Company Tax Profile ({{ $profile['company_name'] ?? 'INSCRIPT (PVT) LTD' }})</h2>
                                <p>Legal entity name, IRD TIN, and accounting basis used across computations and reports.</p>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('admin.finance.tax.profile.update') }}" class="tx-form-panel">
                            @csrf
                            <div class="tx-field">
                                <label for="cfg_company_name">Company Name</label>
                                <input id="cfg_company_name" type="text" name="tax_company_name" value="{{ $profile['company_name'] ?? 'INSCRIPT (PVT) LTD' }}" required class="tx-input">
                            </div>
                            <div class="tx-field">
                                <label for="cfg_tin">IRD TIN Number</label>
                                <input id="cfg_tin" type="text" name="tax_tin_number" value="{{ $profile['tin'] ?? '' }}" placeholder="Enter IRD TIN" class="tx-input">
                            </div>
                            <div class="tx-field">
                                <label for="cfg_method">Tax Accounting Method</label>
                                <input id="cfg_method" type="text" name="tax_accounting_method" value="{{ $profile['accounting_method'] ?? 'Accrual Basis (Sec. 23 & SLFRS 15)' }}" required class="tx-input">
                            </div>
                            <div class="tx-field">
                                <button type="submit" class="tx-btn tx-btn--primary">
                                    <i data-lucide="check"></i>
                                    <span>Save Tax Profile</span>
                                </button>
                            </div>
                        </form>
                    </div>

                    <div class="tx-card">
                        <div class="tx-sechead">
                            <div>
                                <h3>2026 Amendment Review Log (Inland Revenue Amendment Act No. 11 of 2026)</h3>
                                <p>Verified statutory effective dates and applicability to FY {{ $taxYearShort }}.</p>
                            </div>
                        </div>
                        <div class="tx-table-wrap">
                            <table class="tx-table">
                                <thead>
                                    <tr>
                                        <th>Amended Provision</th>
                                        <th>Effective Date</th>
                                        <th>FY 2025/26?</th>
                                        <th>Impact &amp; Legal Source</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($amendments as $am)
                                        <tr>
                                            <td style="font-weight:700;">{{ $am['provision'] }}</td>
                                            <td class="tx-num">{{ $am['effective_date'] }}</td>
                                            <td>
                                                <span class="tx-badge {{ $am['applies_fy_2025_26'] ? 'tx-badge--warn' : 'tx-badge--mute' }}">
                                                    {{ $am['applies_fy_2025_26'] ? 'YES' : 'Future Y/A' }}
                                                </span>
                                            </td>
                                            <td>
                                                <div>{{ $am['impact'] }}</div>
                                                <div style="font-size:0.68rem;color:var(--muted);margin-top:0.2rem;">{{ $am['source'] }}</div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- ==================== 4–15. SCHEDULE WORKSPACES ==================== -->
                <div x-show="['revenue_review','income_classification','expense_review','capital_allowances','rnd_marketing','losses','foreign_export','adjustments','computation','credits_payments','reconciliation','reports'].includes(activeSection)" class="tx-pane">
                    <div class="tx-card">
                        <div class="tx-sechead" style="margin-bottom:0;border-bottom:0;padding-bottom:0;">
                            <div>
                                <h2 x-text="({
                                    revenue_review: 'Revenue & Project Revenue Recognition (SLFRS 15 & Sec. 23)',
                                    income_classification: 'Income Classification — Local & Foreign Income',
                                    expense_review: 'Expense Tax Review (Sections 10–12)',
                                    capital_allowances: 'Capital Asset Register & Section 16 Allowances',
                                    rnd_marketing: 'R&D (Sec. 15) & Marketing (Sec. 15A) Review',
                                    losses: 'Previous-Year Tax Losses (Section 19)',
                                    foreign_export: 'Foreign Income & 15% Service-Export Eligibility',
                                    adjustments: 'Tax Adjustments & Reconciliation Bridge',
                                    computation: 'Annual Corporate Tax Computation Engine',
                                    credits_payments: 'Tax Credits, Instalments & Payment Schedule',
                                    reconciliation: 'Accounting Profit to Taxable Profit Reconciliation',
                                    reports: 'Tax Reports, PDF & CSV/Excel Exports'
                                })[activeSection]"></h2>
                                <p>FY {{ $taxYearShort }} &middot; All schedules feed directly into Section 7 Computation &amp; Audit Trail.</p>
                            </div>
                            <div style="display:flex;flex-wrap:wrap;gap:0.5rem;">
                                <a href="{{ route('admin.finance.tax.reconciliation.print', ['tax_year' => $taxYearShort, 'format' => 'pdf']) }}" class="tx-btn tx-btn--primary tx-btn--sm">
                                    <i data-lucide="download"></i>
                                    <span>Download PDF</span>
                                </a>
                                <a href="{{ route('admin.finance.tax.export.excel', ['tax_year' => $taxYearShort]) }}" class="tx-btn tx-btn--ghost tx-btn--sm">
                                    <i data-lucide="file-spreadsheet"></i>
                                    <span>Export Excel</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    @include('admin.finance.tax.partials.review-workspace')
                </div>

                <!-- ==================== 16. AUDIT TRAIL ==================== -->
                <div x-show="activeSection === 'audit_trail'" class="tx-pane">
                    <div class="tx-card">
                        <div class="tx-sechead">
                            <div>
                                <h2>Immutable Tax Audit Trail</h2>
                                <p>Complete history of tax configuration, schedule edits, approvals, and locks.</p>
                            </div>
                            <span class="tx-badge tx-badge--info tx-num">{{ $auditLogs->count() }} Entries</span>
                        </div>
                        <div class="tx-table-wrap">
                            <table class="tx-table">
                                <thead>
                                    <tr>
                                        <th>Timestamp</th>
                                        <th>Action</th>
                                        <th>Reason / Details</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($auditLogs as $log)
                                        <tr>
                                            <td class="tx-num" style="font-family:monospace;color:var(--muted);">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                                            <td><span class="tx-badge tx-badge--info">{{ $log->action_type }}</span></td>
                                            <td>{{ $log->reason }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="3" style="text-align:center;color:var(--muted);padding:1.25rem;">No tax audit logs recorded yet.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
</x-app-layout>
