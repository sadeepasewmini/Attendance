<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\FinanceAuditLog;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\MonthlyPlStatement;
use App\Models\Finance\TaxAdjustment;
use App\Models\Finance\TaxAssessment;
use App\Models\Finance\TaxConfiguration;
use App\Models\Finance\TaxInstalment;
use App\Models\Finance\TaxPayment;
use App\Models\Finance\TaxRateRule;
use App\Models\Finance\TaxReserveEntry;
use App\Services\Finance\AnnualTaxService;
use App\Services\Finance\FinanceSynchronizationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TaxManagementController extends Controller
{
    public function __construct(
        protected FinanceSynchronizationService $syncService,
        protected AnnualTaxService $annualTaxService
    ) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $requestedYear = $request->input('tax_year');
        if (! $requestedYear && $request->filled('month')) {
            $requestedYear = TaxConfiguration::getAssessmentYear(Carbon::parse($request->input('month').'-01'));
        }

        $assessmentRange = $this->annualTaxService->parseAssessmentYear($requestedYear);
        $taxYearShort = $assessmentRange['label_short'];
        $taxYearFull = $assessmentRange['label_full'];
        $selectedMonth = $request->input('month', Carbon::now()->format('Y-m'));

        $organizationType = (string) FinanceSetting::get('tax_organization_type', 'private_limited');
        $countryCode = (string) FinanceSetting::get('tax_country_code', 'LK');
        $businessSector = (string) FinanceSetting::get('tax_business_sector', 'Information Technology / Workforce Services');

        $rateInfo = $this->annualTaxService->resolveAnnualTaxRate($taxYearShort, $organizationType, $businessSector);
        $activeCorporateTaxRate = $rateInfo['rate_percent'];

        $config = TaxConfiguration::where('tax_year', $taxYearShort)
            ->orWhere('tax_year', $taxYearFull)
            ->first() ?: (TaxConfiguration::where('is_active', true)->first() ?: TaxConfiguration::latest()->first());

        $annualAccounting = $this->annualTaxService->getAnnualAccountingResults($taxYearShort);
        $currentAssessment = $this->annualTaxService->syncAnnualAssessment($taxYearShort, createIfMissing: true);

        $assessments = TaxAssessment::with(['adjustments', 'payments'])
            ->where('assessment_scope', 'annual')
            ->orderByDesc('financial_year')
            ->get();

        $instalments = $this->annualTaxService->ensureQuarterlyInstalments(
            $taxYearShort,
            (float) ($currentAssessment?->estimated_tax_payable ?? 0)
        );

        $historicalMonthlyAssessments = $this->annualTaxService->getHistoricalMonthlyAssessments($taxYearShort);
        $allHistoricalMonthly = $this->annualTaxService->getHistoricalMonthlyAssessments();

        $taxRateRules = TaxRateRule::orderByDesc('tax_year')->orderByDesc('id')->get();
        $reserveSummary = $this->annualTaxService->getTaxReserveSummary($taxYearShort);

        $availableTaxYears = collect(['2025/26', '2026/27', '2027/28'])
            ->merge($assessments->pluck('financial_year'))
            ->merge(TaxConfiguration::pluck('tax_year'))
            ->push($taxYearShort)
            ->unique()
            ->sortDesc()
            ->values();

        $fySummary = [
            'profit_before_tax' => (float) ($currentAssessment?->accounting_profit_before_tax ?? $annualAccounting['accounting_profit_before_tax']),
            'taxable_profit' => (float) ($currentAssessment?->taxable_profit ?? 0),
            'tax_payable' => (float) ($currentAssessment?->final_tax_payable ?? $currentAssessment?->estimated_tax_payable ?? 0),
            'tax_paid' => (float) ($currentAssessment?->tax_payments ?? 0),
            'tax_credits' => (float) ($currentAssessment?->effective_tax_credits ?? 0),
            'outstanding_tax' => (float) ($currentAssessment?->outstanding_tax ?? 0),
            'months_recorded' => $annualAccounting['months_recorded'],
        ];

        $statement = MonthlyPlStatement::where('year', $assessmentRange['start_year'])
            ->where('month', 4)
            ->first();

        return view('admin.finance.tax.index', compact(
            'config',
            'assessments',
            'currentAssessment',
            'selectedMonth',
            'statement',
            'assessmentRange',
            'taxYearShort',
            'activeCorporateTaxRate',
            'rateInfo',
            'fySummary',
            'annualAccounting',
            'instalments',
            'historicalMonthlyAssessments',
            'allHistoricalMonthly',
            'taxRateRules',
            'reserveSummary',
            'availableTaxYears',
            'organizationType',
            'countryCode',
            'businessSector'
        ));
    }

    public function updateConfig(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $validated = $request->validate([
            'tax_year' => ['required', 'string', 'max:20'],
            'standard_rate_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'threshold_amount' => ['nullable', 'numeric', 'min:0'],
            'organization_type' => ['nullable', 'string', 'in:'.implode(',', array_keys(TaxRateRule::ORGANIZATION_TYPES))],
            'country_code' => ['nullable', 'string', 'size:2'],
            'business_sector' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $range = $this->annualTaxService->parseAssessmentYear($validated['tax_year']);

        DB::transaction(function () use ($validated, $range) {
            $config = TaxConfiguration::updateOrCreate(
                ['tax_year' => $range['label_short']],
                [
                    'standard_rate_percent' => $validated['standard_rate_percent'],
                    'threshold_amount' => $validated['threshold_amount'] ?? 0.00,
                    'notes' => $validated['notes'] ?? null,
                    'is_active' => true,
                ]
            );

            FinanceSetting::set('corporate_tax_rate', $validated['standard_rate_percent'], 'tax', 'Corporate income tax rate %');

            if (! empty($validated['organization_type'])) {
                FinanceSetting::set('tax_organization_type', $validated['organization_type'], 'tax', 'Corporate tax organization type');
            }
            if (! empty($validated['country_code'])) {
                FinanceSetting::set('tax_country_code', strtoupper($validated['country_code']), 'tax', 'Corporate tax country code');
            }
            if (! empty($validated['business_sector'])) {
                FinanceSetting::set('tax_business_sector', $validated['business_sector'], 'tax', 'Corporate tax business sector');
            }

            $this->annualTaxService->syncAnnualAssessment($range['label_short'], createIfMissing: true);

            FinanceAuditLog::log(
                actionType: 'tax_configuration_updated',
                module: 'tax',
                recordId: $config->id,
                recordType: TaxConfiguration::class,
                newValue: $config->toArray(),
                reason: "Corporate tax configuration updated for Y/A {$range['label_short']}"
            );
        });

        return back()->with('success', "Tax configuration for Y/A {$range['label_short']} updated and annual assessment recalculated.");
    }

    public function updateAnnualAdjustments(Request $request, TaxAssessment $assessment): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);
        abort_unless($assessment->assessment_scope === 'annual', 422);

        $validated = $request->validate([
            'non_deductible_expenses' => ['nullable', 'numeric', 'min:0'],
            'allowable_expenses' => ['nullable', 'numeric', 'min:0'],
            'capital_allowances' => ['nullable', 'numeric', 'min:0'],
            'loss_relief_applied' => ['nullable', 'numeric', 'min:0'],
            'exempt_income' => ['nullable', 'numeric', 'min:0'],
            'concessionary_income' => ['nullable', 'numeric', 'min:0'],
            'concessionary_tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'tax_credits' => ['nullable', 'numeric', 'min:0'],
            'final_tax_payable' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($assessment, $validated) {
            $old = $assessment->only([
                'non_deductible_expenses',
                'allowable_expenses',
                'capital_allowances',
                'loss_relief_applied',
                'exempt_income',
                'concessionary_income',
                'concessionary_tax_rate',
                'tax_credits',
                'final_tax_payable',
                'taxable_profit',
                'estimated_tax_payable',
                'outstanding_tax',
            ]);

            $assessment->update([
                'non_deductible_expenses' => $validated['non_deductible_expenses'] ?? 0,
                'allowable_expenses' => $validated['allowable_expenses'] ?? 0,
                'capital_allowances' => $validated['capital_allowances'] ?? 0,
                'loss_relief_applied' => $validated['loss_relief_applied'] ?? 0,
                'exempt_income' => $validated['exempt_income'] ?? 0,
                'concessionary_income' => $validated['concessionary_income'] ?? 0,
                'concessionary_tax_rate' => $validated['concessionary_tax_rate'] ?? 0,
                'tax_credits' => $validated['tax_credits'] ?? 0,
                'final_tax_payable' => $validated['final_tax_payable'] !== '' ? $validated['final_tax_payable'] : null,
                'notes' => $validated['notes'] ?? $assessment->notes,
            ]);

            $updated = $this->annualTaxService->recalculateAnnualAssessment($assessment);

            FinanceAuditLog::log(
                actionType: 'annual_tax_computation_updated',
                module: 'tax',
                recordId: $updated->id,
                recordType: TaxAssessment::class,
                oldValue: $old,
                newValue: $updated->only(array_keys($old)),
                reason: "Updated annual taxable profit computation for Y/A {$updated->financial_year}"
            );
        });

        return back()->with('success', "Annual taxable profit and corporate tax liability recalculated for Y/A {$assessment->financial_year}.");
    }

    public function recordPayment(Request $request, TaxAssessment $assessment): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $validated = $request->validate([
            'instalment_id' => ['nullable', 'exists:tax_instalments,id'],
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'wht_ait_credit' => ['nullable', 'numeric', 'min:0'],
            'payment_reference' => ['required', 'string', 'max:100'],
            'payment_method' => ['required', 'string', 'max:50'],
            'receipt_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($assessment, $validated) {
            $payment = TaxPayment::create([
                'assessment_id' => $assessment->id,
                'instalment_id' => $validated['instalment_id'] ?? null,
                'payment_date' => $validated['payment_date'],
                'amount' => $validated['amount'],
                'wht_ait_credit' => $validated['wht_ait_credit'] ?? 0.00,
                'payment_reference' => $validated['payment_reference'],
                'payment_method' => $validated['payment_method'],
                'receipt_number' => $validated['receipt_number'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            if (! empty($validated['instalment_id'])) {
                $instalment = TaxInstalment::find($validated['instalment_id']);
                if ($instalment) {
                    $this->annualTaxService->refreshInstalmentStatus($instalment);
                }
            }

            if ($assessment->assessment_scope === 'annual') {
                $this->annualTaxService->recalculateAnnualAssessment($assessment);
            } else {
                $this->syncService->recalculateTaxAssessment($assessment);
            }

            FinanceAuditLog::log(
                actionType: 'tax_payment_recorded',
                module: 'tax',
                recordId: $payment->id,
                recordType: TaxPayment::class,
                newValue: $payment->toArray(),
                reason: 'Tax payment of '.finance_money($validated['amount']).' recorded'
            );
        });

        return back()->with('success', 'Tax payment recorded and annual assessment updated successfully.');
    }

    public function updateInstalment(Request $request, TaxInstalment $instalment): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $validated = $request->validate([
            'calculation_basis' => ['required', 'string', 'max:100'],
            'calculated_amount' => ['required', 'numeric', 'min:0'],
            'formula_notes' => ['nullable', 'string', 'max:1000'],
            'status' => ['nullable', 'in:pending,partial,paid,overdue,not_required'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($instalment, $validated, $request) {
            $old = $instalment->only(['calculation_basis', 'calculated_amount', 'formula_notes', 'status']);

            $instalment->update([
                'calculation_basis' => $validated['calculation_basis'],
                'calculated_amount' => $validated['calculated_amount'],
                'formula_notes' => $validated['formula_notes'] ?? $instalment->formula_notes,
                'status' => $validated['status'] ?? $instalment->status,
                'notes' => $validated['notes'] ?? $instalment->notes,
                'recorded_by' => $request->user()->id,
            ]);

            $updated = $this->annualTaxService->refreshInstalmentStatus($instalment);

            FinanceAuditLog::log(
                actionType: 'tax_instalment_updated',
                module: 'tax',
                recordId: $updated->id,
                recordType: TaxInstalment::class,
                oldValue: $old,
                newValue: $updated->only(array_keys($old)),
                reason: "Updated Q{$updated->instalment_number} instalment for Y/A {$updated->tax_year}"
            );
        });

        return back()->with('success', "Quarterly instalment Q{$instalment->instalment_number} updated.");
    }

    public function recordInstalmentPayment(Request $request, TaxInstalment $instalment): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $validated = $request->validate([
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'wht_ait_credit' => ['nullable', 'numeric', 'min:0'],
            'payment_reference' => ['required', 'string', 'max:100'],
            'payment_method' => ['required', 'string', 'max:50'],
            'receipt_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($instalment, $validated, $request) {
            $annualAssessment = $this->annualTaxService->syncAnnualAssessment($instalment->tax_year, createIfMissing: true);

            $payment = TaxPayment::create([
                'assessment_id' => $annualAssessment->id,
                'instalment_id' => $instalment->id,
                'payment_date' => $validated['payment_date'],
                'amount' => $validated['amount'],
                'wht_ait_credit' => $validated['wht_ait_credit'] ?? 0.00,
                'payment_reference' => $validated['payment_reference'],
                'payment_method' => $validated['payment_method'],
                'receipt_number' => $validated['receipt_number'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            $instalment->update(['recorded_by' => $request->user()->id]);
            $this->annualTaxService->refreshInstalmentStatus($instalment);
            $this->annualTaxService->recalculateAnnualAssessment($annualAssessment);

            FinanceAuditLog::log(
                actionType: 'tax_instalment_payment_recorded',
                module: 'tax',
                recordId: $payment->id,
                recordType: TaxPayment::class,
                newValue: $payment->toArray(),
                reason: "Recorded Q{$instalment->instalment_number} ({$instalment->tax_year}) payment of ".finance_money($validated['amount'])
            );
        });

        return back()->with('success', "Payment recorded for Q{$instalment->instalment_number} and synced to Y/A {$instalment->tax_year}.");
    }

    public function storeRateRule(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $validated = $request->validate([
            'tax_year' => ['required', 'string', 'max:20'],
            'organization_type' => ['required', 'string', 'in:'.implode(',', array_keys(TaxRateRule::ORGANIZATION_TYPES))],
            'business_sector' => ['required', 'string', 'max:100'],
            'income_category' => ['required', 'string', 'max:100'],
            'rate_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'is_exempt' => ['nullable', 'boolean'],
            'requires_export_verification' => ['nullable', 'boolean'],
            'export_conditions_verified' => ['nullable', 'boolean'],
            'statutory_conditions' => ['nullable', 'string', 'max:1000'],
            'legal_reference' => ['nullable', 'string', 'max:255'],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $range = $this->annualTaxService->parseAssessmentYear($validated['tax_year']);

        $rule = TaxRateRule::create([
            'tax_year' => $range['label_short'],
            'organization_type' => $validated['organization_type'],
            'business_sector' => $validated['business_sector'],
            'income_category' => $validated['income_category'],
            'rate_percent' => $request->boolean('is_exempt') ? 0.00 : $validated['rate_percent'],
            'is_exempt' => $request->boolean('is_exempt'),
            'requires_export_verification' => $request->boolean('requires_export_verification'),
            'export_conditions_verified' => $request->boolean('export_conditions_verified'),
            'statutory_conditions' => $validated['statutory_conditions'] ?? null,
            'legal_reference' => $validated['legal_reference'] ?? 'Inland Revenue Act No. 24 of 2017',
            'effective_from' => $validated['effective_from'],
            'effective_to' => $validated['effective_to'] ?? null,
            'status' => 'pending_approval',
            'created_by' => $request->user()->id,
            'notes' => $validated['notes'] ?? null,
        ]);

        FinanceAuditLog::log(
            actionType: 'tax_rate_rule_created',
            module: 'tax',
            recordId: $rule->id,
            recordType: TaxRateRule::class,
            newValue: $rule->toArray(),
            reason: "Created tax rate rule ({$rule->rate_percent}%) for {$rule->organization_type} / {$rule->tax_year}"
        );

        return back()->with('success', 'Tax rate rule created (pending approval). Approve it to apply to annual calculations.');
    }

    public function approveRateRule(Request $request, TaxRateRule $rule): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        if ($rule->requires_export_verification && ! $rule->export_conditions_verified && ! $request->boolean('verify_export_conditions')) {
            return back()->with('error', 'Export concession rule requires explicit statutory export verification before approval.');
        }

        DB::transaction(function () use ($rule, $request) {
            $rule->update([
                'status' => 'approved',
                'export_conditions_verified' => $rule->requires_export_verification
                    ? ($rule->export_conditions_verified || $request->boolean('verify_export_conditions'))
                    : $rule->export_conditions_verified,
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);

            $this->annualTaxService->syncAnnualAssessment($rule->tax_year, createIfMissing: false);

            FinanceAuditLog::log(
                actionType: 'tax_rate_rule_approved',
                module: 'tax',
                recordId: $rule->id,
                recordType: TaxRateRule::class,
                newValue: $rule->toArray(),
                reason: "Approved tax rate rule #{$rule->id} ({$rule->rate_percent}%) for Y/A {$rule->tax_year}"
            );
        });

        return back()->with('success', "Tax rate rule #{$rule->id} approved and annual tax assessment updated.");
    }

    public function updateReserveSettings(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $validated = $request->validate([
            'tax_reserve_enabled' => ['nullable', 'boolean'],
            'tax_reserve_mode' => ['required', 'in:percentage,fixed'],
            'tax_reserve_rate_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'tax_reserve_fixed_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $enabled = $request->boolean('tax_reserve_enabled') ? '1' : '0';
        FinanceSetting::set('tax_reserve_enabled', $enabled, 'tax', 'Optional monthly tax budgeting reserve toggle');
        FinanceSetting::set('tax_reserve_mode', $validated['tax_reserve_mode'], 'tax', 'Optional tax reserve calculation mode');
        FinanceSetting::set('tax_reserve_rate_percent', (string) ($validated['tax_reserve_rate_percent'] ?? 0), 'tax', 'Optional tax reserve percentage');
        FinanceSetting::set('tax_reserve_fixed_amount', (string) ($validated['tax_reserve_fixed_amount'] ?? 0), 'tax', 'Optional tax reserve fixed amount');

        FinanceAuditLog::log(
            actionType: 'tax_reserve_settings_updated',
            module: 'tax',
            recordId: null,
            recordType: FinanceSetting::class,
            newValue: $validated,
            reason: 'Updated optional Tax Reserve settings (non-expense budgeting only)'
        );

        return back()->with('success', 'Optional Tax Reserve settings updated (does not affect P&L expenses or statutory tax).');
    }

    public function storeReserveEntry(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        if (! $this->annualTaxService->isTaxReserveEnabled()) {
            return back()->with('error', 'Optional Tax Reserve is currently disabled. Enable it first to record reserve allocations.');
        }

        $validated = $request->validate([
            'tax_year' => ['required', 'string', 'max:20'],
            'period_month' => ['required', 'date'],
            'mode' => ['required', 'in:percentage,fixed,manual_adjustment'],
            'rate_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'base_amount' => ['nullable', 'numeric'],
            'allocated_amount' => ['required', 'numeric', 'min:0'],
            'bank_account_name' => ['nullable', 'string', 'max:150'],
            'bank_transfer_reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $entry = TaxReserveEntry::create([
            'tax_year' => $this->annualTaxService->parseAssessmentYear($validated['tax_year'])['label_short'],
            'period_month' => Carbon::parse($validated['period_month'])->startOfMonth()->toDateString(),
            'mode' => $validated['mode'],
            'rate_percent' => $validated['rate_percent'] ?? null,
            'base_amount' => $validated['base_amount'] ?? 0.00,
            'allocated_amount' => $validated['allocated_amount'],
            'manual_adjustment' => 0.00,
            'effective_reserve_amount' => $validated['allocated_amount'],
            'transferred_to_bank' => ! empty($validated['bank_transfer_reference']),
            'bank_account_name' => $validated['bank_account_name'] ?? null,
            'bank_transfer_reference' => $validated['bank_transfer_reference'] ?? null,
            'transfer_date' => ! empty($validated['bank_transfer_reference']) ? now()->toDateString() : null,
            'notes' => $validated['notes'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        FinanceAuditLog::log(
            actionType: 'tax_reserve_recorded',
            module: 'tax',
            recordId: $entry->id,
            recordType: TaxReserveEntry::class,
            newValue: $entry->toArray(),
            reason: 'Recorded optional Tax Reserve allocation (budgeting only; non-expense)'
        );

        return back()->with('success', 'Tax reserve allocation recorded separately from P&L expenses.');
    }

    public function reconcileHistorical(Request $request, TaxAssessment $assessment): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);
        abort_unless($assessment->assessment_scope === 'annual', 422);

        $movedCount = $this->annualTaxService->reconcileHistoricalPaymentsToAnnual($assessment);

        return back()->with(
            $movedCount > 0 ? 'success' : 'info',
            $movedCount > 0
                ? "Reconciled {$movedCount} actual historical IRD payment(s) into Y/A {$assessment->financial_year} without deleting historical records."
                : 'No unreconciled payments found on legacy monthly estimates for this Year of Assessment.'
        );
    }

    public function storeAdjustment(Request $request, TaxAssessment $assessment): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        if ($assessment->assessment_scope !== 'annual') {
            $periodDate = $assessment->period_month ? Carbon::parse($assessment->period_month) : null;
            if ($periodDate && $this->syncService->isPeriodLocked($periodDate->year, $periodDate->month)) {
                return back()->with('error', "Accounting period {$periodDate->format('Y-m')} is locked/finalized. Reopen the period in P&L before adding tax adjustments.");
            }
        }

        $validated = $request->validate([
            'type' => ['required', 'in:addition,deduction'],
            'description' => ['required', 'string', 'max:200'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($assessment, $validated) {
            $adjustment = TaxAdjustment::create([
                'assessment_id' => $assessment->id,
                'type' => $validated['type'],
                'description' => $validated['description'],
                'amount' => $validated['amount'],
                'notes' => $validated['notes'] ?? null,
            ]);

            $this->syncService->recalculateTaxAssessment(
                $assessment,
                "Tax {$validated['type']} recorded: {$validated['description']}",
                recomputeAdjustmentsFromRows: true
            );

            FinanceAuditLog::log(
                actionType: 'tax_adjustment_recorded',
                module: 'tax',
                recordId: $adjustment->id,
                recordType: TaxAdjustment::class,
                newValue: $adjustment->toArray(),
                reason: "Tax {$validated['type']} of ".finance_money($validated['amount'])." recorded: {$validated['description']}"
            );
        });

        return back()->with('success', 'Tax adjustment recorded and annual taxable profit recalculated.');
    }

    public function destroyAdjustment(Request $request, TaxAssessment $assessment, TaxAdjustment $adjustment): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);
        abort_unless((int) $adjustment->assessment_id === (int) $assessment->id, 404);

        if ($assessment->assessment_scope !== 'annual') {
            $periodDate = $assessment->period_month ? Carbon::parse($assessment->period_month) : null;
            if ($periodDate && $this->syncService->isPeriodLocked($periodDate->year, $periodDate->month)) {
                return back()->with('error', "Accounting period {$periodDate->format('Y-m')} is locked/finalized. Reopen the period before removing tax adjustments.");
            }
        }

        DB::transaction(function () use ($assessment, $adjustment) {
            $old = $adjustment->toArray();
            $adjustment->delete();

            $this->syncService->recalculateTaxAssessment(
                $assessment,
                "Tax adjustment removed: {$old['description']}",
                recomputeAdjustmentsFromRows: true
            );

            FinanceAuditLog::log(
                actionType: 'tax_adjustment_deleted',
                module: 'tax',
                recordId: $old['id'],
                recordType: TaxAdjustment::class,
                oldValue: $old,
                reason: "Tax adjustment '{$old['description']}' deleted"
            );
        });

        return back()->with('success', 'Tax adjustment removed and annual taxable profit recalculated.');
    }
}
