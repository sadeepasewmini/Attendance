<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\Company;
use App\Models\Finance\FinanceAuditLog;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\MonthlyPlStatement;
use App\Models\Finance\Payroll;
use App\Models\Finance\TaxAdjustment;
use App\Models\Finance\TaxApitRecord;
use App\Models\Finance\TaxAssessment;
use App\Models\Finance\TaxConfiguration;
use App\Models\Finance\TaxEvidenceDocument;
use App\Models\Finance\TaxExpenseReview;
use App\Models\Finance\TaxFinancialYear;
use App\Models\Finance\TaxFixedAsset;
use App\Models\Finance\TaxIndirectTaxEntry;
use App\Models\Finance\TaxInstalment;
use App\Models\Finance\TaxLossCarryforward;
use App\Models\Finance\TaxPayment;
use App\Models\Finance\TaxRateRule;
use App\Models\Finance\TaxReserveEntry;
use App\Models\Finance\TaxRevenueReview;
use App\Models\Finance\TaxReviewChecklist;
use App\Models\Finance\TaxServiceExportContract;
use App\Models\Finance\TaxStatutoryParameter;
use App\Models\Finance\TaxWithholdingEntry;
use App\Models\Setting;
use App\Services\Finance\AdvancedTaxFoundationService;
use App\Services\Finance\AnnualTaxService;
use App\Services\Finance\CompanyContext;
use App\Services\Finance\FinanceSynchronizationService;
use App\Services\Finance\TaxApitWhtService;
use App\Services\Finance\TaxComplianceService;
use App\Services\Finance\TaxExcelExportService;
use App\Services\Finance\TaxReviewService;
use App\Services\Finance\TaxVatSsclService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TaxManagementController extends Controller
{
    public function __construct(
        protected FinanceSynchronizationService $syncService,
        protected AnnualTaxService $annualTaxService,
        protected TaxReviewService $taxReviewService,
        protected TaxApitWhtService $apitWhtService,
        protected TaxVatSsclService $vatSsclService,
        protected TaxComplianceService $complianceService,
        protected TaxExcelExportService $excelExportService,
        protected AdvancedTaxFoundationService $foundationService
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

        $config = TaxConfiguration::whereIn('tax_year', [$taxYearShort, $taxYearFull])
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

        $reviewWorkspace = $this->taxReviewService->buildReviewWorkspace($taxYearShort, $currentAssessment);
        $phase2Summary = $this->apitWhtService->buildSummary($taxYearShort);
        $phase3Summary = $this->vatSsclService->buildSummary($taxYearShort);
        $phase4Calendar = $this->complianceService->buildCalendar($taxYearShort);
        $evidenceDocuments = collect();
        if (Schema::hasTable('tax_evidence_documents')) {
            if (Schema::hasColumn('tax_evidence_documents', 'tax_year')) {
                $evidenceDocuments = TaxEvidenceDocument::where('tax_year', $taxYearShort)->orderByDesc('id')->get();
            } elseif ($currentAssessment && Schema::hasColumn('tax_evidence_documents', 'assessment_id')) {
                $evidenceDocuments = TaxEvidenceDocument::where('assessment_id', $currentAssessment->id)->orderByDesc('id')->get();
            }
        }

        $foundationData = $this->foundationService->buildDashboardBundle($taxYearShort, $currentAssessment, $reviewWorkspace);
        $activeSection = $request->input('section', 'dashboard');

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
            'businessSector',
            'reviewWorkspace',
            'phase2Summary',
            'phase3Summary',
            'phase4Calendar',
            'evidenceDocuments',
            'foundationData',
            'activeSection'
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

        if ($this->taxReviewService->isAssessmentLocked($assessment)) {
            return back()->with('error', "Y/A {$assessment->financial_year} assessment is {$assessment->status} and locked against edits.");
        }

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

        if ($this->taxReviewService->isAssessmentLocked($assessment)) {
            return back()->with('error', "Y/A {$assessment->financial_year} assessment is {$assessment->status} and locked against adjustments.");
        }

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

        if ($this->taxReviewService->isAssessmentLocked($assessment)) {
            return back()->with('error', "Y/A {$assessment->financial_year} assessment is {$assessment->status} and locked against adjustment deletion.");
        }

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

    public function storeRevenueReview(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        if (! $this->taxReviewService->hasReviewTables()) {
            return back()->with('error', 'Tax Review tables are not migrated yet.');
        }

        $validated = $request->validate([
            'tax_year' => ['required', 'string', 'max:20'],
            'customer_name' => ['required', 'string', 'max:150'],
            'project_name' => ['required', 'string', 'max:200'],
            'contract_reference' => ['nullable', 'string', 'max:100'],
            'invoice_number' => ['nullable', 'string', 'max:100'],
            'invoice_date' => ['nullable', 'date'],
            'start_date' => ['nullable', 'date'],
            'completion_date' => ['nullable', 'date'],
            'contract_value' => ['required', 'numeric', 'min:0'],
            'amount_invoiced' => ['required', 'numeric', 'min:0'],
            'amount_received' => ['required', 'numeric', 'min:0'],
            'category' => ['required', 'in:'.implode(',', array_keys(TaxRevenueReview::CATEGORIES))],
            'accounting_revenue_recognised' => ['required', 'numeric', 'min:0'],
            'taxable_income_recognised' => ['required', 'numeric', 'min:0'],
            'slfrs15_basis' => ['nullable', 'string', 'max:150'],
            'tax_basis' => ['nullable', 'string', 'max:150'],
            'completion_evidence' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'is_confirmed' => ['nullable', 'boolean'],
        ]);

        $range = $this->annualTaxService->parseAssessmentYear($validated['tax_year']);
        $assessment = TaxAssessment::where('assessment_scope', 'annual')
            ->where('financial_year', $range['label_short'])
            ->first();

        if ($this->taxReviewService->isAssessmentLocked($assessment)) {
            return back()->with('error', "Y/A {$range['label_short']} assessment is {$assessment->status} and locked.");
        }

        $amountOutstanding = max(0.00, round((float) $validated['amount_invoiced'] - (float) $validated['amount_received'], 2));

        $review = TaxRevenueReview::create([
            'tax_year' => $range['label_short'],
            'assessment_id' => $assessment?->id,
            'customer_name' => $validated['customer_name'],
            'project_name' => $validated['project_name'],
            'contract_reference' => $validated['contract_reference'] ?? null,
            'invoice_number' => $validated['invoice_number'] ?? null,
            'invoice_date' => $validated['invoice_date'] ?? null,
            'start_date' => $validated['start_date'] ?? null,
            'completion_date' => $validated['completion_date'] ?? null,
            'contract_value' => $validated['contract_value'],
            'amount_invoiced' => $validated['amount_invoiced'],
            'amount_received' => $validated['amount_received'],
            'amount_outstanding' => $amountOutstanding,
            'category' => $validated['category'],
            'accounting_revenue_recognised' => $validated['accounting_revenue_recognised'],
            'taxable_income_recognised' => $validated['taxable_income_recognised'],
            'slfrs15_basis' => $validated['slfrs15_basis'] ?? 'SLFRS 15',
            'tax_basis' => $validated['tax_basis'] ?? 'IRA Sec. 21 & 23 (Accrual)',
            'completion_evidence' => $validated['completion_evidence'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'is_confirmed' => $request->boolean('is_confirmed'),
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);

        FinanceAuditLog::log(
            actionType: 'tax_revenue_review_created',
            module: 'tax',
            recordId: $review->id,
            recordType: TaxRevenueReview::class,
            newValue: $review->toArray(),
            reason: "Added project revenue review '{$review->project_name}' for Y/A {$range['label_short']}"
        );

        return back()->with('success', "Project revenue review '{$review->project_name}' added.");
    }

    public function destroyRevenueReview(Request $request, TaxRevenueReview $review): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        if ($this->taxReviewService->isAssessmentLocked($review->assessment)) {
            return back()->with('error', "Y/A {$review->tax_year} assessment is locked.");
        }

        $old = $review->toArray();
        $review->delete();

        FinanceAuditLog::log(
            actionType: 'tax_revenue_review_deleted',
            module: 'tax',
            recordId: $old['id'],
            recordType: TaxRevenueReview::class,
            oldValue: $old,
            reason: "Removed project revenue review '{$old['project_name']}'"
        );

        return back()->with('success', 'Project revenue review removed.');
    }

    public function storeFixedAsset(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        if (! $this->taxReviewService->hasReviewTables()) {
            return back()->with('error', 'Tax Review tables are not migrated yet.');
        }

        $validated = $request->validate([
            'tax_year' => ['required', 'string', 'max:20'],
            'asset_description' => ['required', 'string', 'max:200'],
            'asset_category' => ['required', 'in:'.implode(',', array_keys(TaxFixedAsset::ASSET_CATEGORIES))],
            'acquisition_date' => ['required', 'date'],
            'disposal_date' => ['nullable', 'date'],
            'disposal_proceeds' => ['nullable', 'numeric', 'min:0'],
            'cost' => ['required', 'numeric', 'min:0.01'],
            'business_use_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'book_depreciation' => ['required', 'numeric', 'min:0'],
            'prior_tax_allowances' => ['nullable', 'numeric', 'min:0'],
            'capital_allowance_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $range = $this->annualTaxService->parseAssessmentYear($validated['tax_year']);
        $existingAssessment = TaxAssessment::where('assessment_scope', 'annual')
            ->where('financial_year', $range['label_short'])
            ->first();

        if ($this->taxReviewService->isAssessmentLocked($existingAssessment)) {
            return back()->with('error', "Y/A {$range['label_short']} assessment is {$existingAssessment->status} and locked.");
        }

        $assessment = $existingAssessment ?? $this->annualTaxService->syncAnnualAssessment($range['label_short'], createIfMissing: true);

        $isDisposedInYear = ! empty($validated['disposal_date'])
            && Carbon::parse($validated['disposal_date'])->between($range['start_date'], $range['end_date']);

        $claimedAllowance = TaxFixedAsset::computeMaxAllowance(
            (float) $validated['cost'],
            (float) $validated['business_use_percent'],
            (float) ($validated['prior_tax_allowances'] ?? 0),
            (float) $validated['capital_allowance_rate'],
            $isDisposedInYear
        );

        $asset = TaxFixedAsset::create([
            'assessment_id' => $assessment->id,
            'asset_name' => $validated['asset_description'],
            'asset_category' => $validated['asset_category'],
            'purchase_date' => $validated['acquisition_date'],
            'disposal_date' => $validated['disposal_date'] ?? null,
            'disposal_proceeds' => $validated['disposal_proceeds'] ?? 0.00,
            'cost' => $validated['cost'],
            'business_use_percent' => $validated['business_use_percent'],
            'accounting_depreciation' => $validated['book_depreciation'],
            'prior_tax_allowances' => $validated['prior_tax_allowances'] ?? 0.00,
            'tax_allowance_rate' => $validated['capital_allowance_rate'],
            'current_year_allowance' => $claimedAllowance,
            'review_status' => 'verified',
            'notes' => $validated['notes'] ?? null,
        ]);

        FinanceAuditLog::log(
            actionType: 'tax_fixed_asset_created',
            module: 'tax',
            recordId: $asset->id,
            recordType: TaxFixedAsset::class,
            newValue: $asset->toArray(),
            reason: "Added fixed asset '{$asset->asset_name}' (Sec. 16 allowance: ".finance_money($claimedAllowance).')'
        );

        return back()->with('success', "Fixed asset '{$asset->asset_name}' added (Allowance: ".finance_money($claimedAllowance).').');
    }

    public function destroyFixedAsset(Request $request, TaxFixedAsset $asset): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        if ($this->taxReviewService->isAssessmentLocked($asset->assessment)) {
            return back()->with('error', 'Assessment is locked.');
        }

        $old = $asset->toArray();
        $asset->delete();

        FinanceAuditLog::log(
            actionType: 'tax_fixed_asset_deleted',
            module: 'tax',
            recordId: $old['id'],
            recordType: TaxFixedAsset::class,
            oldValue: $old,
            reason: "Removed fixed asset '{$old['asset_name']}'"
        );

        return back()->with('success', 'Fixed asset removed from register.');
    }

    public function storeLossCarryforward(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        if (! $this->taxReviewService->hasReviewTables()) {
            return back()->with('error', 'Tax Review tables are not migrated yet.');
        }

        $validated = $request->validate([
            'tax_year' => ['required', 'string', 'max:20'],
            'origin_tax_year' => ['required', 'string', 'max:20', 'regex:/^\d{4}\/\d{2,4}$/'],
            'rate_category' => ['required', 'in:'.implode(',', array_keys(TaxLossCarryforward::RATE_CATEGORIES))],
            'origin_source' => ['required', 'string', 'max:150'],
            'original_loss_amount' => ['required', 'numeric', 'min:0.01'],
            'previously_utilised_amount' => ['nullable', 'numeric', 'min:0'],
            'claimed_this_year' => ['required', 'numeric', 'min:0'],
            'assessment_reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $range = $this->annualTaxService->parseAssessmentYear($validated['tax_year']);
        $originRange = $this->annualTaxService->parseAssessmentYear($validated['origin_tax_year']);
        $assessment = $this->annualTaxService->syncAnnualAssessment($range['label_short'], createIfMissing: false);

        if ($this->taxReviewService->isAssessmentLocked($assessment)) {
            return back()->with('error', "Y/A {$range['label_short']} assessment is {$assessment->status} and locked.");
        }

        $remaining = max(0.00, round((float) $validated['original_loss_amount'] - (float) ($validated['previously_utilised_amount'] ?? 0), 2));
        $withinSixYears = TaxLossCarryforward::isWithinSixYearLimit($originRange['label_short'], $range['label_short']);
        $claimed = $withinSixYears ? min($remaining, (float) $validated['claimed_this_year']) : 0.00;

        $loss = TaxLossCarryforward::create([
            'tax_year' => $range['label_short'],
            'origin_tax_year' => $originRange['label_short'],
            'rate_category' => $validated['rate_category'],
            'origin_source' => $validated['origin_source'],
            'original_loss_amount' => $validated['original_loss_amount'],
            'previously_utilised_amount' => $validated['previously_utilised_amount'] ?? 0.00,
            'claimed_this_year' => $claimed,
            'assessment_reference' => $validated['assessment_reference'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        FinanceAuditLog::log(
            actionType: 'tax_loss_carryforward_created',
            module: 'tax',
            recordId: $loss->id,
            recordType: TaxLossCarryforward::class,
            newValue: $loss->toArray(),
            reason: "Added Section 19 loss from Y/A {$originRange['label_short']} for Y/A {$range['label_short']}"
        );

        $msg = $withinSixYears
            ? "Loss from Y/A {$originRange['label_short']} recorded (Claimed: ".finance_money($claimed).').'
            : "Loss from Y/A {$originRange['label_short']} recorded as EXPIRED (>6-year Section 19 limit; claimed set to 0).";

        return back()->with($withinSixYears ? 'success' : 'warning', $msg);
    }

    public function destroyLossCarryforward(Request $request, TaxLossCarryforward $loss): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $assessment = TaxAssessment::where('assessment_scope', 'annual')
            ->where('financial_year', $loss->tax_year)
            ->first();

        if ($this->taxReviewService->isAssessmentLocked($assessment)) {
            return back()->with('error', "Y/A {$loss->tax_year} assessment is locked.");
        }

        $old = $loss->toArray();
        $loss->delete();

        FinanceAuditLog::log(
            actionType: 'tax_loss_carryforward_deleted',
            module: 'tax',
            recordId: $old['id'],
            recordType: TaxLossCarryforward::class,
            oldValue: $old,
            reason: "Removed carried-forward loss from Y/A {$old['origin_tax_year']}"
        );

        return back()->with('success', 'Loss carry-forward entry removed.');
    }

    public function storeExportContract(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        if (! $this->taxReviewService->hasReviewTables()) {
            return back()->with('error', 'Tax Review tables are not migrated yet.');
        }

        $validated = $request->validate([
            'tax_year' => ['required', 'string', 'max:20'],
            'customer_name' => ['required', 'string', 'max:150'],
            'customer_country' => ['required', 'string', 'max:100'],
            'contract_reference' => ['nullable', 'string', 'max:100'],
            'service_description' => ['required', 'string', 'max:255'],
            'utilisation_location' => ['required', 'string', 'max:150'],
            'utilised_outside_sl' => ['nullable', 'boolean'],
            'currency_code' => ['required', 'string', 'max:10'],
            'foreign_currency_amount' => ['required', 'numeric', 'min:0'],
            'lkr_gross_income' => ['required', 'numeric', 'min:0'],
            'allocated_expenses' => ['required', 'numeric', 'min:0'],
            'remitted_through_sl_bank' => ['nullable', 'boolean'],
            'bank_remittance_reference' => ['nullable', 'string', 'max:120'],
            'remittance_date' => ['nullable', 'date'],
            'has_signed_contract' => ['nullable', 'boolean'],
            'has_invoice' => ['nullable', 'boolean'],
            'has_bank_advice' => ['nullable', 'boolean'],
            'has_utilisation_proof' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $range = $this->annualTaxService->parseAssessmentYear($validated['tax_year']);
        $assessment = TaxAssessment::where('assessment_scope', 'annual')
            ->where('financial_year', $range['label_short'])
            ->first();

        if ($this->taxReviewService->isAssessmentLocked($assessment)) {
            return back()->with('error', "Y/A {$range['label_short']} assessment is {$assessment->status} and locked.");
        }

        $attrs = [
            'utilised_outside_sl' => $request->boolean('utilised_outside_sl'),
            'remitted_through_sl_bank' => $request->boolean('remitted_through_sl_bank'),
            'has_signed_contract' => $request->boolean('has_signed_contract'),
            'has_invoice' => $request->boolean('has_invoice'),
            'has_bank_advice' => $request->boolean('has_bank_advice'),
            'has_utilisation_proof' => $request->boolean('has_utilisation_proof'),
            'currency_code' => strtoupper($validated['currency_code']),
            'foreign_currency_amount' => $validated['foreign_currency_amount'],
        ];

        $isEligible = TaxServiceExportContract::meetsStatutoryExportCriteria($attrs);
        $netProfit = round((float) $validated['lkr_gross_income'] - (float) $validated['allocated_expenses'], 2);

        $contract = TaxServiceExportContract::create([
            'tax_year' => $range['label_short'],
            'assessment_id' => $assessment?->id,
            'customer_name' => $validated['customer_name'],
            'customer_country' => $validated['customer_country'],
            'contract_reference' => $validated['contract_reference'] ?? null,
            'service_description' => $validated['service_description'],
            'utilisation_location' => $validated['utilisation_location'],
            'utilised_outside_sl' => $attrs['utilised_outside_sl'],
            'currency_code' => $attrs['currency_code'],
            'foreign_currency_amount' => $validated['foreign_currency_amount'],
            'lkr_gross_income' => $validated['lkr_gross_income'],
            'allocated_expenses' => $validated['allocated_expenses'],
            'net_export_profit' => $netProfit,
            'remitted_through_sl_bank' => $attrs['remitted_through_sl_bank'],
            'bank_remittance_reference' => $validated['bank_remittance_reference'] ?? null,
            'remittance_date' => $validated['remittance_date'] ?? null,
            'has_signed_contract' => $attrs['has_signed_contract'],
            'has_invoice' => $attrs['has_invoice'],
            'has_bank_advice' => $attrs['has_bank_advice'],
            'has_utilisation_proof' => $attrs['has_utilisation_proof'],
            'is_eligible_15_percent' => $isEligible,
            'notes' => $validated['notes'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        FinanceAuditLog::log(
            actionType: 'tax_export_contract_created',
            module: 'tax',
            recordId: $contract->id,
            recordType: TaxServiceExportContract::class,
            newValue: $contract->toArray(),
            reason: "Added service-export test for '{$contract->customer_name}' (15% eligible: ".($isEligible ? 'YES' : 'NO').')'
        );

        return back()->with(
            $isEligible ? 'success' : 'warning',
            $isEligible
                ? "Export contract '{$contract->customer_name}' passed 15% statutory test."
                : "Export contract '{$contract->customer_name}' FAILED 15% statutory test (remains at 30% standard rate until all evidence & remittance conditions are met)."
        );
    }

    public function destroyExportContract(Request $request, TaxServiceExportContract $contract): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        if ($this->taxReviewService->isAssessmentLocked($contract->assessment)) {
            return back()->with('error', "Y/A {$contract->tax_year} assessment is locked.");
        }

        $old = $contract->toArray();
        $contract->delete();

        FinanceAuditLog::log(
            actionType: 'tax_export_contract_deleted',
            module: 'tax',
            recordId: $old['id'],
            recordType: TaxServiceExportContract::class,
            oldValue: $old,
            reason: "Removed service-export contract '{$old['customer_name']}'"
        );

        return back()->with('success', 'Service-export contract removed.');
    }

    public function updateChecklistItem(Request $request, TaxReviewChecklist $item): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $validated = $request->validate([
            'status' => ['required', 'in:'.implode(',', array_keys(TaxReviewChecklist::STATUSES))],
            'evidence_reference' => ['nullable', 'string', 'max:255'],
            'evidence_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,xlsx,xls,csv,doc,docx', 'max:10240'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $evidenceRef = $validated['evidence_reference'] ?? $item->evidence_reference;
        if ($request->hasFile('evidence_file')) {
            $path = $request->file('evidence_file')->store('tax-evidence/'.str_replace('/', '-', $item->tax_year), 'public');
            $evidenceRef = $path;
        }

        $item->update([
            'status' => $validated['status'],
            'evidence_reference' => $evidenceRef,
            'notes' => $validated['notes'] ?? null,
            'verified_by' => in_array($validated['status'], ['obtained', 'verified'], true) ? $request->user()->id : null,
            'verified_at' => in_array($validated['status'], ['obtained', 'verified'], true) ? now() : null,
        ]);

        FinanceAuditLog::log(
            actionType: 'tax_checklist_updated',
            module: 'tax',
            recordId: $item->id,
            recordType: TaxReviewChecklist::class,
            newValue: $item->only(['status', 'evidence_reference']),
            reason: "Updated Section 8 checklist '{$item->item_key}' to {$validated['status']}"
        );

        return back()->with('success', 'Section 8 checklist item updated.');
    }

    public function applyReviewToAssessment(Request $request, TaxAssessment $assessment): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);
        abort_unless($assessment->assessment_scope === 'annual', 422);

        if ($this->taxReviewService->isAssessmentLocked($assessment)) {
            return back()->with('error', "Y/A {$assessment->financial_year} assessment is {$assessment->status} and locked. Cannot overwrite confirmed/paid periods.");
        }

        $this->taxReviewService->applyReviewToAssessment($assessment);

        return back()->with('success', "Section 7 Tax Review reconciliation applied to Y/A {$assessment->financial_year} annual assessment.");
    }

    public function printReconciliation(Request $request): View|Response
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $taxYear = $request->input('tax_year', '2025/26');
        $range = $this->annualTaxService->parseAssessmentYear($taxYear);
        $assessment = $this->annualTaxService->syncAnnualAssessment($range['label_short'], createIfMissing: false);
        $workspace = $this->taxReviewService->buildReviewWorkspace($range['label_short'], $assessment);

        if ($request->input('format') === 'pdf') {
            $pdf = Pdf::loadView('admin.finance.tax.pdf.reconciliation', [
                'workspace' => $workspace,
                'assessment' => $assessment,
                'generatedAt' => now()->format('d M Y, H:i'),
                'isPdf' => true,
            ])->setPaper('a4', 'portrait');

            return $pdf->download('INSCRIPT-Tax-Reconciliation-'.str_replace('/', '-', $range['label_short']).'.pdf');
        }

        return view('admin.finance.tax.pdf.reconciliation', [
            'workspace' => $workspace,
            'assessment' => $assessment,
            'generatedAt' => now()->format('d M Y, H:i'),
            'isPdf' => false,
        ]);
    }

    public function storeExpenseReview(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        if (! $this->taxReviewService->hasPhase1Tables()) {
            return back()->with('error', 'Phase 1 Tax Review tables are not migrated yet.');
        }

        $validated = $request->validate([
            'tax_year' => ['required', 'string', 'max:20'],
            'expense_category' => ['required', 'in:'.implode(',', array_keys(TaxExpenseReview::CATEGORIES))],
            'description' => ['required', 'string', 'max:200'],
            'legal_section' => ['nullable', 'string', 'max:80'],
            'accounting_amount' => ['required', 'numeric', 'min:0'],
            'deductible_amount' => ['required', 'numeric', 'min:0'],
            'statutory_conditions_met' => ['nullable', 'boolean'],
            'evidence_reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $range = $this->annualTaxService->parseAssessmentYear($validated['tax_year']);
        $existingAssessment = TaxAssessment::where('assessment_scope', 'annual')
            ->where('financial_year', $range['label_short'])
            ->first();

        if ($this->taxReviewService->isAssessmentLocked($existingAssessment)) {
            return back()->with('error', "Y/A {$range['label_short']} assessment is {$existingAssessment->status} and locked.");
        }

        $assessment = $existingAssessment ?? $this->annualTaxService->syncAnnualAssessment($range['label_short'], createIfMissing: true);

        $conditionsMet = $request->boolean('statutory_conditions_met');
        $accountingAmount = round((float) $validated['accounting_amount'], 2);
        $deductibleAmount = round((float) $validated['deductible_amount'], 2);
        $disallowedAmount = max(0.00, round($accountingAmount - $deductibleAmount, 2));
        $extraAllowable = $conditionsMet ? max(0.00, round($deductibleAmount - $accountingAmount, 2)) : 0.00;

        $classification = $extraAllowable > 0
            ? 'extra_allowable'
            : ($disallowedAmount > 0 ? 'disallowed' : 'allowable');

        $item = TaxExpenseReview::create([
            'assessment_id' => $assessment->id,
            'tax_category' => $validated['expense_category'],
            'classification' => $classification,
            'allowable_amount' => $extraAllowable > 0 ? $extraAllowable : $deductibleAmount,
            'disallowed_amount' => $disallowedAmount,
            'supporting_document_path' => $validated['evidence_reference'] ?? null,
            'legal_reference' => $validated['legal_section'] ?? ($validated['description']),
            'review_notes' => trim($validated['description'].(! empty($validated['notes']) ? ' | '.$validated['notes'] : '')),
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        FinanceAuditLog::log(
            actionType: 'tax_expense_review_created',
            module: 'tax',
            recordId: $item->id,
            recordType: TaxExpenseReview::class,
            newValue: $item->toArray(),
            reason: "Added expense deductibility review '{$validated['description']}' for Y/A {$range['label_short']}"
        );

        return back()->with('success', "Expense review '{$validated['description']}' recorded.");
    }

    public function destroyExpenseReview(Request $request, TaxExpenseReview $expense): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        if ($this->taxReviewService->isAssessmentLocked($expense->assessment)) {
            return back()->with('error', 'Assessment is locked.');
        }

        $old = $expense->toArray();
        $expense->delete();

        FinanceAuditLog::log(
            actionType: 'tax_expense_review_deleted',
            module: 'tax',
            recordId: $old['id'],
            recordType: TaxExpenseReview::class,
            oldValue: $old,
            reason: "Removed expense review #{$old['id']}"
        );

        return back()->with('success', 'Expense review entry removed.');
    }

    public function updateStatutoryParameter(Request $request, TaxStatutoryParameter $parameter): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $validated = $request->validate([
            'value' => ['required', 'numeric', 'min:0'],
            'effective_from' => ['nullable', 'date'],
            'source_reference' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $old = $parameter->only(['value', 'effective_from', 'source_reference']);

        $parameter->update([
            'value' => $validated['value'],
            'effective_from' => $validated['effective_from'] ?? $parameter->effective_from,
            'source_reference' => $validated['source_reference'],
            'notes' => $validated['notes'] ?? $parameter->notes,
            'updated_by' => $request->user()->id,
        ]);

        FinanceAuditLog::log(
            actionType: 'tax_statutory_parameter_updated',
            module: 'tax',
            recordId: $parameter->id,
            recordType: TaxStatutoryParameter::class,
            oldValue: $old,
            newValue: $parameter->only(['value', 'effective_from', 'source_reference']),
            reason: "Updated statutory parameter '{$parameter->param_key}' for Y/A {$parameter->tax_year}"
        );

        return back()->with('success', "Statutory parameter '{$parameter->label}' updated.");
    }

    public function syncAct11Instalments(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $validated = $request->validate([
            'tax_year' => ['required', 'string', 'max:20'],
        ]);

        $range = $this->annualTaxService->parseAssessmentYear($validated['tax_year']);
        $updatedCount = $this->taxReviewService->syncAct11InstalmentsToSchedule($range['label_short'], $request->user()->id);

        if ($updatedCount === 0) {
            return back()->with('info', 'Amendment Act No. 11 of 2026 (A - C)/B instalment formula applies from Y/A 2026/27 onwards (or all instalments are already paid).');
        }

        FinanceAuditLog::log(
            actionType: 'tax_act11_instalments_synced',
            module: 'tax',
            recordId: null,
            recordType: TaxInstalment::class,
            newValue: ['tax_year' => $range['label_short'], 'updated_count' => $updatedCount],
            reason: "Synced Act No. 11 of 2026 (A - C)/B amounts to {$updatedCount} unpaid instalment(s) for Y/A {$range['label_short']}"
        );

        return back()->with('success', "Synced Amendment Act No. 11 of 2026 instalment amounts to {$updatedCount} unpaid instalment(s) for Y/A {$range['label_short']}.");
    }

    public function updateRevenueReview(Request $request, TaxRevenueReview $review): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        if ($this->taxReviewService->isAssessmentLocked($review->assessment)) {
            return back()->with('error', "Y/A {$review->tax_year} assessment is locked.");
        }

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:150'],
            'project_name' => ['required', 'string', 'max:200'],
            'category' => ['required', 'in:'.implode(',', array_keys(TaxRevenueReview::CATEGORIES))],
            'contract_value' => ['required', 'numeric', 'min:0'],
            'amount_invoiced' => ['required', 'numeric', 'min:0'],
            'amount_received' => ['required', 'numeric', 'min:0'],
            'accounting_revenue_recognised' => ['required', 'numeric', 'min:0'],
            'taxable_income_recognised' => ['required', 'numeric', 'min:0'],
            'completion_evidence' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $review->update([
            'customer_name' => $validated['customer_name'],
            'project_name' => $validated['project_name'],
            'category' => $validated['category'],
            'contract_value' => $validated['contract_value'],
            'amount_invoiced' => $validated['amount_invoiced'],
            'amount_received' => $validated['amount_received'],
            'amount_outstanding' => max(0.00, round((float) $validated['amount_invoiced'] - (float) $validated['amount_received'], 2)),
            'accounting_revenue_recognised' => $validated['accounting_revenue_recognised'],
            'taxable_income_recognised' => $validated['taxable_income_recognised'],
            'completion_evidence' => $validated['completion_evidence'] ?? $review->completion_evidence,
            'notes' => $validated['notes'] ?? $review->notes,
            'updated_by' => $request->user()->id,
        ]);

        FinanceAuditLog::log(
            actionType: 'tax_revenue_review_updated',
            module: 'tax',
            recordId: $review->id,
            recordType: TaxRevenueReview::class,
            newValue: $review->toArray(),
            reason: "Updated project revenue review '{$review->project_name}'"
        );

        return back()->with('success', "Project revenue review '{$review->project_name}' updated.");
    }

    public function updateFixedAsset(Request $request, TaxFixedAsset $asset): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        if ($this->taxReviewService->isAssessmentLocked($asset->assessment)) {
            return back()->with('error', 'Assessment is locked.');
        }

        $validated = $request->validate([
            'asset_description' => ['required', 'string', 'max:200'],
            'asset_category' => ['required', 'in:'.implode(',', array_keys(TaxFixedAsset::ASSET_CATEGORIES))],
            'acquisition_date' => ['required', 'date'],
            'disposal_date' => ['nullable', 'date'],
            'disposal_proceeds' => ['nullable', 'numeric', 'min:0'],
            'cost' => ['required', 'numeric', 'min:0.01'],
            'business_use_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'book_depreciation' => ['required', 'numeric', 'min:0'],
            'prior_tax_allowances' => ['nullable', 'numeric', 'min:0'],
            'capital_allowance_rate' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $range = $this->annualTaxService->parseAssessmentYear($asset->assessment?->financial_year ?? '2025/26');
        $isDisposedInYear = ! empty($validated['disposal_date'])
            && Carbon::parse($validated['disposal_date'])->between($range['start_date'], $range['end_date']);

        $claimed = TaxFixedAsset::computeMaxAllowance(
            (float) $validated['cost'],
            (float) $validated['business_use_percent'],
            (float) ($validated['prior_tax_allowances'] ?? 0),
            (float) $validated['capital_allowance_rate'],
            $isDisposedInYear
        );

        $asset->update([
            'asset_name' => $validated['asset_description'],
            'asset_category' => $validated['asset_category'],
            'purchase_date' => $validated['acquisition_date'],
            'disposal_date' => $validated['disposal_date'] ?? null,
            'disposal_proceeds' => $validated['disposal_proceeds'] ?? 0.00,
            'cost' => $validated['cost'],
            'business_use_percent' => $validated['business_use_percent'],
            'accounting_depreciation' => $validated['book_depreciation'],
            'prior_tax_allowances' => $validated['prior_tax_allowances'] ?? 0.00,
            'tax_allowance_rate' => $validated['capital_allowance_rate'],
            'current_year_allowance' => $claimed,
        ]);

        FinanceAuditLog::log(
            actionType: 'tax_fixed_asset_updated',
            module: 'tax',
            recordId: $asset->id,
            recordType: TaxFixedAsset::class,
            newValue: $asset->toArray(),
            reason: "Updated fixed asset '{$asset->asset_name}'"
        );

        return back()->with('success', "Fixed asset '{$asset->asset_name}' updated.");
    }

    public function updateLossCarryforward(Request $request, TaxLossCarryforward $loss): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $assessment = TaxAssessment::where('assessment_scope', 'annual')
            ->where('financial_year', $loss->tax_year)
            ->first();

        if ($this->taxReviewService->isAssessmentLocked($assessment)) {
            return back()->with('error', "Y/A {$loss->tax_year} assessment is locked.");
        }

        $validated = $request->validate([
            'origin_tax_year' => ['required', 'string', 'max:20', 'regex:/^\d{4}\/\d{2,4}$/'],
            'rate_category' => ['required', 'in:'.implode(',', array_keys(TaxLossCarryforward::RATE_CATEGORIES))],
            'origin_source' => ['required', 'string', 'max:150'],
            'original_loss_amount' => ['required', 'numeric', 'min:0.01'],
            'previously_utilised_amount' => ['nullable', 'numeric', 'min:0'],
            'claimed_this_year' => ['required', 'numeric', 'min:0'],
        ]);

        $originRange = $this->annualTaxService->parseAssessmentYear($validated['origin_tax_year']);
        $remaining = max(0.00, round((float) $validated['original_loss_amount'] - (float) ($validated['previously_utilised_amount'] ?? 0), 2));
        $withinSixYears = TaxLossCarryforward::isWithinSixYearLimit($originRange['label_short'], $loss->tax_year);
        $claimed = $withinSixYears ? min($remaining, (float) $validated['claimed_this_year']) : 0.00;

        $loss->update([
            'origin_tax_year' => $originRange['label_short'],
            'rate_category' => $validated['rate_category'],
            'origin_source' => $validated['origin_source'],
            'original_loss_amount' => $validated['original_loss_amount'],
            'previously_utilised_amount' => $validated['previously_utilised_amount'] ?? 0.00,
            'claimed_this_year' => $claimed,
        ]);

        return back()->with('success', "Loss carry-forward from Y/A {$originRange['label_short']} updated.");
    }

    public function updateExportContract(Request $request, TaxServiceExportContract $contract): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        if ($this->taxReviewService->isAssessmentLocked($contract->assessment)) {
            return back()->with('error', "Y/A {$contract->tax_year} assessment is locked.");
        }

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:150'],
            'customer_country' => ['required', 'string', 'max:100'],
            'service_description' => ['required', 'string', 'max:255'],
            'utilisation_location' => ['required', 'string', 'max:150'],
            'currency_code' => ['required', 'string', 'max:10'],
            'foreign_currency_amount' => ['required', 'numeric', 'min:0'],
            'lkr_gross_income' => ['required', 'numeric', 'min:0'],
            'allocated_expenses' => ['required', 'numeric', 'min:0'],
            'bank_remittance_reference' => ['nullable', 'string', 'max:120'],
        ]);

        $attrs = [
            'utilised_outside_sl' => $request->boolean('utilised_outside_sl'),
            'remitted_through_sl_bank' => $request->boolean('remitted_through_sl_bank'),
            'has_signed_contract' => $request->boolean('has_signed_contract'),
            'has_invoice' => $request->boolean('has_invoice'),
            'has_bank_advice' => $request->boolean('has_bank_advice'),
            'has_utilisation_proof' => $request->boolean('has_utilisation_proof'),
            'currency_code' => strtoupper($validated['currency_code']),
            'foreign_currency_amount' => $validated['foreign_currency_amount'],
        ];

        $contract->update([
            'customer_name' => $validated['customer_name'],
            'customer_country' => $validated['customer_country'],
            'service_description' => $validated['service_description'],
            'utilisation_location' => $validated['utilisation_location'],
            'utilised_outside_sl' => $attrs['utilised_outside_sl'],
            'currency_code' => $attrs['currency_code'],
            'foreign_currency_amount' => $validated['foreign_currency_amount'],
            'lkr_gross_income' => $validated['lkr_gross_income'],
            'allocated_expenses' => $validated['allocated_expenses'],
            'net_export_profit' => round((float) $validated['lkr_gross_income'] - (float) $validated['allocated_expenses'], 2),
            'remitted_through_sl_bank' => $attrs['remitted_through_sl_bank'],
            'bank_remittance_reference' => $validated['bank_remittance_reference'] ?? null,
            'has_signed_contract' => $attrs['has_signed_contract'],
            'has_invoice' => $attrs['has_invoice'],
            'has_bank_advice' => $attrs['has_bank_advice'],
            'has_utilisation_proof' => $attrs['has_utilisation_proof'],
            'is_eligible_15_percent' => TaxServiceExportContract::meetsStatutoryExportCriteria($attrs),
        ]);

        return back()->with('success', "Export contract '{$contract->customer_name}' updated.");
    }

    public function lockAssessment(Request $request, TaxAssessment $assessment): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);
        abort_unless($assessment->assessment_scope === 'annual', 422);

        if ($assessment->status === 'paid') {
            return back()->with('error', "Y/A {$assessment->financial_year} is already paid and permanently locked.");
        }

        $validated = $request->validate([
            'action' => ['required', 'in:mark_reviewed,lock_confirmed'],
        ]);

        if ($validated['action'] === 'lock_confirmed') {
            $assessment->update([
                'status' => 'confirmed',
                'finalized_by' => $request->user()->id,
                'finalized_at' => now(),
            ]);

            FinanceAuditLog::log(
                actionType: 'tax_assessment_locked',
                module: 'tax',
                recordId: $assessment->id,
                recordType: TaxAssessment::class,
                newValue: ['status' => 'confirmed', 'finalized_by' => $request->user()->id],
                reason: "Locked Y/A {$assessment->financial_year} annual corporate tax assessment"
            );

            return back()->with('success', "Y/A {$assessment->financial_year} assessment locked (Confirmed).");
        }

        $assessment->update([
            'finalized_by' => $request->user()->id,
            'finalized_at' => now(),
        ]);

        FinanceAuditLog::log(
            actionType: 'tax_assessment_reviewed',
            module: 'tax',
            recordId: $assessment->id,
            recordType: TaxAssessment::class,
            newValue: ['reviewed_by' => $request->user()->id, 'reviewed_at' => now()->toDateTimeString()],
            reason: "Marked Y/A {$assessment->financial_year} annual assessment as Reviewed"
        );

        return back()->with('success', "Y/A {$assessment->financial_year} marked as Reviewed (still editable until Locked).");
    }

    public function storeWithholdingEntry(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        if (! $this->apitWhtService->hasPhase2Tables()) {
            return back()->with('error', 'Phase 2 WHT/APIT tables are not migrated yet.');
        }

        $validated = $request->validate([
            'tax_year' => ['required', 'string', 'max:20'],
            'direction' => ['required', 'in:'.implode(',', array_keys(TaxWithholdingEntry::DIRECTIONS))],
            'wht_category' => ['required', 'in:'.implode(',', array_keys(TaxWithholdingEntry::CATEGORIES))],
            'counterparty_name' => ['required', 'string', 'max:150'],
            'counterparty_tin' => ['nullable', 'string', 'max:60'],
            'transaction_date' => ['required', 'date'],
            'gross_amount' => ['required', 'numeric', 'min:0.01'],
            'rate_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'certificate_number' => ['nullable', 'string', 'max:100'],
            'certificate_verified' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $range = $this->annualTaxService->parseAssessmentYear($validated['tax_year']);
        $assessment = TaxAssessment::where('assessment_scope', 'annual')
            ->where('financial_year', $range['label_short'])
            ->first();

        $txDate = Carbon::parse($validated['transaction_date']);
        $dueDate = $txDate->copy()->addMonthNoOverflow()->day(15)->toDateString();
        $taxAmount = isset($validated['tax_amount']) && $validated['tax_amount'] !== ''
            ? round((float) $validated['tax_amount'], 2)
            : round((float) $validated['gross_amount'] * ((float) $validated['rate_percent'] / 100.0), 2);

        $entry = TaxWithholdingEntry::create([
            'tax_year' => $range['label_short'],
            'assessment_id' => $assessment?->id,
            'direction' => $validated['direction'],
            'wht_category' => $validated['wht_category'],
            'counterparty_name' => $validated['counterparty_name'],
            'counterparty_tin' => $validated['counterparty_tin'] ?? null,
            'transaction_date' => $txDate->toDateString(),
            'due_date' => $dueDate,
            'gross_amount' => $validated['gross_amount'],
            'rate_percent' => $validated['rate_percent'],
            'tax_amount' => $taxAmount,
            'certificate_number' => $validated['certificate_number'] ?? null,
            'certificate_verified' => $request->boolean('certificate_verified'),
            'status' => 'pending',
            'notes' => $validated['notes'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        FinanceAuditLog::log(
            actionType: 'tax_wht_entry_created',
            module: 'tax',
            recordId: $entry->id,
            recordType: TaxWithholdingEntry::class,
            newValue: $entry->toArray(),
            reason: "Recorded {$entry->direction} WHT/AIT entry for {$entry->counterparty_name}"
        );

        return back()->with('success', 'WHT/AIT entry recorded.');
    }

    public function matchWithholdingToCit(Request $request, TaxWithholdingEntry $entry): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $assessment = TaxAssessment::where('assessment_scope', 'annual')
            ->where('financial_year', $entry->tax_year)
            ->first() ?? $this->annualTaxService->syncAnnualAssessment($entry->tax_year, createIfMissing: true);

        try {
            $this->apitWhtService->matchWhtCreditToCit($entry, $assessment, $request->user()->id);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Matched WHT/AIT certificate #{$entry->certificate_number} to Y/A {$assessment->financial_year}.");
    }

    public function markWithholdingRemitted(Request $request, TaxWithholdingEntry $entry): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $validated = $request->validate([
            'remitted_date' => ['required', 'date'],
            'ird_payment_reference' => ['required', 'string', 'max:100'],
        ]);

        $entry->update([
            'status' => 'remitted',
            'remitted_date' => $validated['remitted_date'],
            'ird_payment_reference' => $validated['ird_payment_reference'],
        ]);

        return back()->with('success', 'WHT remittance recorded.');
    }

    public function destroyWithholdingEntry(Request $request, TaxWithholdingEntry $entry): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        if ($entry->matched_to_cit) {
            return back()->with('error', 'Cannot delete a WHT/AIT entry already matched to CIT.');
        }

        $entry->delete();

        return back()->with('success', 'WHT/AIT entry removed.');
    }

    public function syncPayrollApit(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $validated = $request->validate([
            'tax_year' => ['required', 'string', 'max:20'],
            'payroll_id' => ['required', 'exists:payrolls,id'],
        ]);

        $payroll = Payroll::findOrFail($validated['payroll_id']);
        $count = $this->apitWhtService->syncPayrollApit($validated['tax_year'], $payroll, $request->user()->id);

        return back()->with('success', "Computed/synced monthly APIT for {$count} employee(s) from {$payroll->title}.");
    }

    public function markApitRemitted(Request $request, TaxApitRecord $apit): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $validated = $request->validate([
            'remitted_date' => ['required', 'date'],
            'ird_payment_reference' => ['required', 'string', 'max:100'],
        ]);

        $apit->update([
            'status' => 'remitted',
            'remitted_date' => $validated['remitted_date'],
            'ird_payment_reference' => $validated['ird_payment_reference'],
        ]);

        return back()->with('success', "APIT for {$apit->employee_name} marked remitted.");
    }

    public function updateIndirectTaxStatus(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        FinanceSetting::set('tax_vat_registered', $request->boolean('vat_registered') ? '1' : '0', 'tax', 'VAT registration status');
        FinanceSetting::set('tax_sscl_registered', $request->boolean('sscl_registered') ? '1' : '0', 'tax', 'SSCL registration status');

        FinanceAuditLog::log(
            actionType: 'tax_indirect_registration_updated',
            module: 'tax',
            recordId: null,
            recordType: FinanceSetting::class,
            newValue: ['vat_registered' => $request->boolean('vat_registered'), 'sscl_registered' => $request->boolean('sscl_registered')],
            reason: 'Updated VAT / SSCL registration flags'
        );

        return back()->with('success', 'VAT & SSCL registration status updated.');
    }

    public function storeIndirectTaxEntry(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        if (! $this->vatSsclService->hasPhase3Tables()) {
            return back()->with('error', 'Phase 3 VAT/SSCL tables are not migrated yet.');
        }

        $validated = $request->validate([
            'tax_year' => ['required', 'string', 'max:20'],
            'tax_type' => ['required', 'in:vat,sscl'],
            'entry_direction' => ['required', 'in:output_sale,input_purchase'],
            'supply_classification' => ['required', 'in:'.implode(',', array_keys(TaxIndirectTaxEntry::CLASSIFICATIONS))],
            'invoice_date' => ['required', 'date'],
            'invoice_number' => ['required', 'string', 'max:100'],
            'counterparty_name' => ['required', 'string', 'max:150'],
            'counterparty_vat_tin' => ['nullable', 'string', 'max:60'],
            'net_amount' => ['required', 'numeric', 'min:0'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'export_evidence_verified' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $range = $this->annualTaxService->parseAssessmentYear($validated['tax_year']);
        $rate = (float) $validated['tax_rate'];
        // Zero-rated service exports require verified export evidence; otherwise apply standard rate if not verified
        if ($validated['supply_classification'] === 'zero_rated_export_0' && ! $request->boolean('export_evidence_verified')) {
            $rate = 0.00;
        }
        $taxAmount = round((float) $validated['net_amount'] * ($rate / 100.0), 2);
        $grossAmount = round((float) $validated['net_amount'] + $taxAmount, 2);
        $invDate = Carbon::parse($validated['invoice_date']);

        $entry = TaxIndirectTaxEntry::create([
            'tax_year' => $range['label_short'],
            'tax_type' => $validated['tax_type'],
            'entry_direction' => $validated['entry_direction'],
            'supply_classification' => $validated['supply_classification'],
            'period_month' => $invDate->copy()->startOfMonth()->toDateString(),
            'invoice_date' => $invDate->toDateString(),
            'invoice_number' => $validated['invoice_number'],
            'counterparty_name' => $validated['counterparty_name'],
            'counterparty_vat_tin' => $validated['counterparty_vat_tin'] ?? null,
            'net_amount' => $validated['net_amount'],
            'tax_rate' => $rate,
            'tax_amount' => $taxAmount,
            'gross_amount' => $grossAmount,
            'export_evidence_verified' => $request->boolean('export_evidence_verified'),
            'notes' => $validated['notes'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', strtoupper($entry->tax_type)." invoice #{$entry->invoice_number} recorded.");
    }

    public function generateIndirectTaxReturn(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $validated = $request->validate([
            'tax_year' => ['required', 'string', 'max:20'],
            'tax_type' => ['required', 'in:vat,sscl'],
            'period_label' => ['required', 'string', 'max:40'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
        ]);

        try {
            $ret = $this->vatSsclService->generateReturnSchedule(
                $validated['tax_year'],
                $validated['tax_type'],
                $validated['period_label'],
                Carbon::parse($validated['period_start']),
                Carbon::parse($validated['period_end']),
                $request->user()->id
            );
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', strtoupper($ret->tax_type)." return schedule {$ret->period_label} generated (Net Payable: ".finance_money($ret->net_tax_payable).').');
    }

    public function destroyIndirectTaxEntry(Request $request, TaxIndirectTaxEntry $entry): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);
        $entry->delete();

        return back()->with('success', 'Indirect tax entry removed.');
    }

    public function sendTaxReminders(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $taxYear = $request->input('tax_year', '2025/26');
        $sent = $this->complianceService->sendUpcomingReminders($taxYear);

        return back()->with(
            $sent > 0 ? 'success' : 'info',
            $sent > 0
                ? "Dispatched {$sent} tax compliance reminder(s) for Y/A {$taxYear} to Super Admin notifications."
                : "No due-soon or overdue tax obligations found for Y/A {$taxYear}."
        );
    }

    public function uploadEvidence(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        if (! Schema::hasTable('tax_evidence_documents')) {
            return back()->with('error', 'Phase 5 evidence table is not migrated yet.');
        }

        $validated = $request->validate([
            'tax_year' => ['required', 'string', 'max:20'],
            'document_type' => ['required', 'in:'.implode(',', array_keys(TaxEvidenceDocument::DOCUMENT_TYPES))],
            'title' => ['required', 'string', 'max:200'],
            'file' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,xls,xlsx,csv,doc,docx'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $range = $this->annualTaxService->parseAssessmentYear($validated['tax_year']);
        $assessment = TaxAssessment::where('assessment_scope', 'annual')
            ->where('financial_year', $range['label_short'])
            ->first();

        if ($this->taxReviewService->isAssessmentLocked($assessment)) {
            return back()->with('error', "Y/A {$range['label_short']} assessment is {$assessment->status} and locked.");
        }

        $file = $request->file('file');
        $path = $file->store('tax-evidence/'.str_replace('/', '-', $range['label_short']), 'local');

        $doc = TaxEvidenceDocument::create([
            'tax_year' => $range['label_short'],
            'assessment_id' => $assessment?->id,
            'document_type' => $validated['document_type'],
            'title' => $validated['title'],
            'file_path' => $path,
            'original_filename' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType(),
            'file_size' => $file->getSize() ?: 0,
            'notes' => $validated['notes'] ?? null,
            'uploaded_by' => $request->user()->id,
        ]);

        FinanceAuditLog::log(
            actionType: 'tax_evidence_uploaded',
            module: 'tax',
            recordId: $doc->id,
            recordType: TaxEvidenceDocument::class,
            newValue: ['title' => $doc->title, 'document_type' => $doc->document_type, 'filename' => $doc->original_filename],
            reason: "Uploaded tax evidence '{$doc->title}' for Y/A {$range['label_short']}"
        );

        return back()->with('success', "Evidence '{$doc->title}' uploaded.");
    }

    public function downloadEvidence(Request $request, TaxEvidenceDocument $document): StreamedResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->download($document->file_path, $document->original_filename);
    }

    public function destroyEvidence(Request $request, TaxEvidenceDocument $document): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        if ($this->taxReviewService->isAssessmentLocked($document->assessment)) {
            return back()->with('error', "Y/A {$document->tax_year} assessment is locked.");
        }

        Storage::disk('local')->delete($document->file_path);
        $document->delete();

        return back()->with('success', 'Evidence document removed.');
    }

    public function exportExcel(Request $request): Response
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $taxYear = $request->input('tax_year', '2025/26');
        $range = $this->annualTaxService->parseAssessmentYear($taxYear);
        $assessment = $this->annualTaxService->syncAnnualAssessment($range['label_short'], createIfMissing: false);

        $workspace = $this->taxReviewService->buildReviewWorkspace($range['label_short'], $assessment);
        $phase2 = $this->apitWhtService->buildSummary($range['label_short']);
        $phase3 = $this->vatSsclService->buildSummary($range['label_short']);
        $phase4 = $this->complianceService->buildCalendar($range['label_short']);

        $xml = $this->excelExportService->buildWorkbookXml($workspace, $phase2, $phase3, $phase4);
        $filename = 'INSCRIPT-Tax-Review-'.str_replace('/', '-', $range['label_short']).'.xls';

        return response($xml, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function storeFinancialYear(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        if (! $this->foundationService->hasFoundationTables()) {
            return back()->with('error', 'Financial Year table is not migrated yet.');
        }

        $validated = $request->validate([
            'year_label' => ['required', 'string', 'max:20', 'regex:/^\d{4}\/\d{2,4}$/'],
            'opening_loss_balance' => ['nullable', 'numeric', 'min:0'],
            'opening_credit_balance' => ['nullable', 'numeric', 'min:0'],
            'rule_version' => ['nullable', 'string', 'max:40'],
            'legislation_verified' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $range = $this->annualTaxService->parseAssessmentYear($validated['year_label']);
        $existing = TaxFinancialYear::where('year_label', $range['label_short'])->first();
        if ($existing && $existing->isLocked()) {
            return back()->with('error', "Financial Year {$range['label_short']} is {$existing->status} and locked.");
        }

        $fy = TaxFinancialYear::updateOrCreate(
            ['year_label' => $range['label_short']],
            [
                'start_date' => $range['start_date']->toDateString(),
                'end_date' => $range['end_date']->toDateString(),
                'opening_loss_balance' => $validated['opening_loss_balance'] ?? 0.00,
                'opening_credit_balance' => $validated['opening_credit_balance'] ?? 0.00,
                'rule_version' => $validated['rule_version'] ?? ('v'.$range['start_year'].'.1'),
                'legislation_verified' => $request->boolean('legislation_verified'),
                'notes' => $validated['notes'] ?? null,
                'prepared_by' => $request->user()->id,
            ]
        );

        FinanceAuditLog::log(
            actionType: 'tax_financial_year_saved',
            module: 'tax',
            recordId: $fy->id,
            recordType: TaxFinancialYear::class,
            newValue: $fy->toArray(),
            reason: "Configured Financial Year {$fy->year_label}"
        );

        return back()->with('success', "Financial Year {$fy->year_label} saved.");
    }

    public function updateFinancialYearStatus(Request $request, TaxFinancialYear $financialYear): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        if ($financialYear->isLocked()) {
            return back()->with('error', "Financial Year {$financialYear->year_label} is {$financialYear->status} and cannot be modified silently.");
        }

        $validated = $request->validate([
            'status' => ['required', 'in:'.implode(',', array_keys(TaxFinancialYear::STATUSES))],
        ]);

        $oldStatus = $financialYear->status;
        $updates = ['status' => $validated['status']];
        if ($validated['status'] === 'approved') {
            $updates['approved_by'] = $request->user()->id;
            $updates['approved_at'] = now();
        }
        if (in_array($validated['status'], ['finalized', 'closed'], true)) {
            $updates['finalized_by'] = $request->user()->id;
            $updates['finalized_at'] = now();
        }

        $financialYear->update($updates);

        FinanceAuditLog::log(
            actionType: 'tax_financial_year_status_changed',
            module: 'tax',
            recordId: $financialYear->id,
            recordType: TaxFinancialYear::class,
            oldValue: ['status' => $oldStatus],
            newValue: ['status' => $validated['status']],
            reason: "Changed Financial Year {$financialYear->year_label} status from {$oldStatus} to {$validated['status']}"
        );

        return back()->with('success', "Financial Year {$financialYear->year_label} updated to ".ucfirst(str_replace('_', ' ', $validated['status'])).'.');
    }

    public function updateTaxProfile(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $validated = $request->validate([
            'tax_company_name' => ['required', 'string', 'max:150'],
            'tax_tin_number' => ['nullable', 'string', 'max:60'],
            'tax_accounting_method' => ['required', 'string', 'max:120'],
        ]);

        FinanceSetting::set('tax_company_name', $validated['tax_company_name'], 'tax', 'Company legal name for tax');
        FinanceSetting::set('tax_tin_number', $validated['tax_tin_number'] ?? '', 'tax', 'IRD Taxpayer Identification Number');
        FinanceSetting::set('tax_accounting_method', $validated['tax_accounting_method'], 'tax', 'Tax accounting method');

        // Sync company name to System & Organization Settings and default Company record
        Setting::set('company_name', $validated['tax_company_name'], 'general');
        if (Schema::hasTable('companies')) {
            Company::where('is_default', true)->update([
                'legal_name' => $validated['tax_company_name'],
                'tin' => $validated['tax_tin_number'] ?? null,
            ]);
        }

        // Sync company name to System & Organization Settings and default Company record
        Setting::set('company_name', $validated['tax_company_name'], 'general');
        if (Schema::hasTable('companies')) {
            Company::where('is_default', true)->update([
                'legal_name' => $validated['tax_company_name'],
                'tin' => $validated['tax_tin_number'] ?? null,
            ]);
        }

        FinanceAuditLog::log(
            actionType: 'tax_company_profile_updated',
            module: 'tax',
            recordId: null,
            recordType: FinanceSetting::class,
            newValue: $validated,
            reason: 'Updated INSCRIPT Company Tax Profile'
        );

        return back()->with('success', 'Company Tax Profile updated.');
    }

    public function switchCompany(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $validated = $request->validate([
            'company_id' => ['required', 'integer', 'exists:companies,id'],
        ]);

        $company = Company::findOrFail((int) $validated['company_id']);
        CompanyContext::switchInSession($request->user(), $company);

        return back()->with('success', "Switched active tax company to {$company->legal_name}.");
    }

    public function syncPnl(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $taxYear = (string) $request->input('tax_year', TaxConfiguration::getAssessmentYear());
        $range = $this->annualTaxService->parseAssessmentYear($taxYear);
        $assessment = $this->annualTaxService->syncAnnualAssessment($range['label_short'], createIfMissing: true);

        return redirect()
            ->route('admin.finance.tax.index', ['tax_year' => $range['label_short']])
            ->with('success', "Synchronized FY {$range['label_short']} accounting profit and totals from P&L Statements (".($assessment?->status ?? 'draft').').');
    }
}
