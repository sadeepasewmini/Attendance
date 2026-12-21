<?php

namespace Database\Seeders;

use App\Models\Finance\TaxAdjustment;
use App\Models\Finance\TaxConfiguration;
use App\Models\Finance\TaxExpenseReview;
use App\Models\Finance\TaxFinancialYear;
use App\Models\Finance\TaxFixedAsset;
use App\Models\Finance\TaxIncomeClassification;
use App\Models\Finance\TaxIndirectTaxEntry;
use App\Models\Finance\TaxInstalment;
use App\Models\Finance\TaxLossCarryforward;
use App\Models\Finance\TaxRevenueReview;
use App\Models\Finance\TaxReviewChecklist;
use App\Models\Finance\TaxRndMarketingReview;
use App\Models\Finance\TaxServiceExportContract;
use App\Models\Finance\TaxWithholdingEntry;
use App\Services\Finance\AnnualTaxService;
use App\Services\Finance\TaxReviewService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class TaxSampleDataSeeder extends Seeder
{
    /** @var array<string, array<string, bool>> */
    private array $columnCache = [];

    private function filterColumns(string $table, array $data): array
    {
        if (! isset($this->columnCache[$table])) {
            $this->columnCache[$table] = array_flip(Schema::getColumnListing($table));
        }

        return array_intersect_key($data, $this->columnCache[$table]);
    }

    public function run(): void
    {
        $taxYear = '2025/26';

        if (Schema::hasTable('tax_configurations')) {
            TaxConfiguration::firstOrCreate(
                ['tax_year' => $taxYear],
                [
                    'standard_rate_percent' => 30.00,
                    'threshold_amount' => 0.00,
                    'effective_from' => '2025-04-01',
                    'is_active' => true,
                    'notes' => '[SAMPLE DATA] Y/A 2025/26 Corporate Tax Configuration (30% standard rate).',
                ]
            );
        }

        if (Schema::hasTable('tax_financial_years')) {
            TaxFinancialYear::firstOrCreate(
                ['year_label' => $taxYear],
                [
                    'start_date' => '2025-04-01',
                    'end_date' => '2026-03-31',
                    'status' => 'in_progress',
                    'opening_loss_balance' => 650000.00,
                    'opening_credit_balance' => 145000.00,
                    'rule_version' => 'v2025.1',
                    'legislation_verified' => false,
                ]
            );
        }

        $assessment = null;
        if (Schema::hasTable('tax_assessments')) {
            $assessment = app(AnnualTaxService::class)->syncAnnualAssessment($taxYear, true);
        }

        $assessmentId = $assessment?->id;

        if (Schema::hasTable('tax_revenue_reviews') && TaxRevenueReview::where('tax_year', $taxYear)->count() === 0) {
            $revenues = [
                [
                    'tax_year' => $taxYear,
                    'assessment_id' => $assessmentId,
                    'customer_name' => 'Ceylon Retail Holdings (Pvt) Ltd',
                    'project_name' => 'E-Commerce Platform Revamp',
                    'contract_reference' => 'CON-2025-014',
                    'invoice_number' => 'INV-2026-081',
                    'invoice_date' => '2026-03-18',
                    'start_date' => '2026-04-10',
                    'category' => 'invoiced_not_commenced',
                    'contract_value' => 1800000.00,
                    'amount_invoiced' => 900000.00,
                    'amount_received' => 900000.00,
                    'amount_outstanding' => 0.00,
                    'completion_percent' => 0.00,
                    'accounting_revenue_recognised' => 0.00,
                    'taxable_income_recognised' => 0.00,
                    'adjustment_reason' => '[SAMPLE DATA] Advance milestone invoiced before 31 Mar 2026; work commences Apr 2026 (deferred under SLFRS 15).',
                ],
                [
                    'tax_year' => $taxYear,
                    'assessment_id' => $assessmentId,
                    'customer_name' => 'Lanka Logistics PLC',
                    'project_name' => 'Fleet Tracking Web Portal',
                    'contract_reference' => 'CON-2025-022',
                    'invoice_number' => 'INV-2026-044',
                    'invoice_date' => '2026-01-20',
                    'start_date' => '2025-11-01',
                    'category' => 'commenced_incomplete',
                    'contract_value' => 3200000.00,
                    'amount_invoiced' => 2400000.00,
                    'amount_received' => 1600000.00,
                    'amount_outstanding' => 800000.00,
                    'completion_percent' => 65.00,
                    'accounting_revenue_recognised' => 2080000.00,
                    'taxable_income_recognised' => 2400000.00,
                    'adjustment_reason' => '[SAMPLE DATA] Milestone billed exceeds % completion; Rs. 320,000 timing difference reviewed.',
                ],
                [
                    'tax_year' => $taxYear,
                    'assessment_id' => $assessmentId,
                    'customer_name' => 'Kandy Heritage Hotels (Pvt) Ltd',
                    'project_name' => 'Booking & POS Integration',
                    'contract_reference' => 'CON-2025-009',
                    'invoice_number' => 'INV-2026-052',
                    'invoice_date' => '2026-02-15',
                    'start_date' => '2025-08-01',
                    'category' => 'completed_unpaid',
                    'contract_value' => 1450000.00,
                    'amount_invoiced' => 1450000.00,
                    'amount_received' => 750000.00,
                    'amount_outstanding' => 700000.00,
                    'completion_percent' => 100.00,
                    'accounting_revenue_recognised' => 1450000.00,
                    'taxable_income_recognised' => 1450000.00,
                    'adjustment_reason' => '[SAMPLE DATA] Completed and delivered; unpaid balance remains fully taxable under accrual basis.',
                ],
                [
                    'tax_year' => $taxYear,
                    'assessment_id' => $assessmentId,
                    'customer_name' => 'Multiple Retainer Clients',
                    'project_name' => 'Cloud Hosting, SSL & Maintenance Subscriptions',
                    'contract_reference' => 'RET-2025-GRP',
                    'invoice_number' => 'INV-2025-2026',
                    'invoice_date' => '2025-10-01',
                    'start_date' => '2025-04-01',
                    'category' => 'hosting_subscriptions_maintenance',
                    'contract_value' => 2400000.00,
                    'amount_invoiced' => 2400000.00,
                    'amount_received' => 2250000.00,
                    'amount_outstanding' => 150000.00,
                    'completion_percent' => 100.00,
                    'accounting_revenue_recognised' => 2100000.00,
                    'taxable_income_recognised' => 2100000.00,
                    'adjustment_reason' => '[SAMPLE DATA] Annual hosting & SLA maintenance earned pro-rata across FY 2025/26.',
                ],
            ];

            foreach ($revenues as $row) {
                TaxRevenueReview::create($this->filterColumns('tax_revenue_reviews', $row));
            }
        }

        if (Schema::hasTable('tax_fixed_assets') && $assessmentId && TaxFixedAsset::where('assessment_id', $assessmentId)->count() === 0) {
            $assets = [
                [
                    'assessment_id' => $assessmentId,
                    'asset_category' => 'computers_servers',
                    'asset_name' => 'MacBook Pro & Dell Dev Workstations (x4)',
                    'purchase_date' => '2025-05-12',
                    'cost' => 1600000.00,
                    'useful_life_years' => 5,
                    'capital_allowance_rate' => 20.00,
                    'book_depreciation' => 320000.00,
                    'annual_capital_allowance' => 320000.00,
                    'tax_written_down_value' => 1280000.00,
                    'notes' => '[SAMPLE DATA] Class 1 IT hardware — 20% straight-line capital allowance.',
                ],
                [
                    'assessment_id' => $assessmentId,
                    'asset_category' => 'software',
                    'asset_name' => 'Enterprise JetBrains & Design Suite Licenses',
                    'purchase_date' => '2025-06-01',
                    'cost' => 450000.00,
                    'useful_life_years' => 5,
                    'capital_allowance_rate' => 20.00,
                    'book_depreciation' => 90000.00,
                    'annual_capital_allowance' => 90000.00,
                    'tax_written_down_value' => 360000.00,
                    'notes' => '[SAMPLE DATA] Capitalised software licenses.',
                ],
                [
                    'assessment_id' => $assessmentId,
                    'asset_category' => 'office_equipment',
                    'asset_name' => 'UPS Backup & Network Rack Equipment',
                    'purchase_date' => '2025-08-15',
                    'cost' => 350000.00,
                    'useful_life_years' => 5,
                    'capital_allowance_rate' => 20.00,
                    'book_depreciation' => 70000.00,
                    'annual_capital_allowance' => 70000.00,
                    'tax_written_down_value' => 280000.00,
                    'notes' => '[SAMPLE DATA] Office power & networking infrastructure.',
                ],
            ];

            foreach ($assets as $asset) {
                TaxFixedAsset::create($this->filterColumns('tax_fixed_assets', $asset));
            }
        }

        if (Schema::hasTable('tax_loss_carryforwards') && TaxLossCarryforward::where('tax_year', $taxYear)->count() === 0) {
            $lossData = [
                'tax_year' => $taxYear,
                'origin_tax_year' => '2022/23',
                'rate_category' => 'standard_30',
                'origin_source' => 'Business loss per Y/A 2022/23 IRD Return',
                'original_loss_amount' => 950000.00,
                'previously_utilised_amount' => 300000.00,
                'claimed_this_year' => 650000.00,
                'remaining_balance' => 0.00,
                'expiry_tax_year' => '2028/29',
                'is_expired' => false,
                'assessment_reference' => 'IRD-RET-2022-23',
                'notes' => '[SAMPLE DATA] Within 6-year carry-forward window; applied against 30% standard-rate business income.',
            ];
            TaxLossCarryforward::create($this->filterColumns('tax_loss_carryforwards', $lossData));
        }

        if (Schema::hasTable('tax_service_export_contracts') && TaxServiceExportContract::where('tax_year', $taxYear)->count() === 0) {
            TaxServiceExportContract::create($this->filterColumns('tax_service_export_contracts', [
                'tax_year' => $taxYear,
                'assessment_id' => $assessmentId,
                'customer_name' => 'Nordic Cloud Systems AB',
                'customer_country' => 'Sweden',
                'contract_reference' => 'EXP-2025-003',
                'service_description' => 'Custom SaaS Backend & API Engineering (utilised in EU)',
                'utilisation_location' => 'Sweden / EU',
                'utilised_outside_sl' => true,
                'currency_code' => 'USD',
                'foreign_currency_amount' => 18500.00,
                'lkr_gross_income' => 5550000.00,
                'allocated_expenses' => 1850000.00,
                'net_export_profit' => 3700000.00,
                'remitted_through_sl_bank' => true,
                'bank_remittance_reference' => 'SWIFT-CMB-2026-8841',
                'qualifies_15_percent' => true,
                'notes' => '[SAMPLE DATA] Qualifies for 15% service-export rate: utilised outside SL & remitted via SL licensed bank.',
            ]));

            TaxServiceExportContract::create($this->filterColumns('tax_service_export_contracts', [
                'tax_year' => $taxYear,
                'assessment_id' => $assessmentId,
                'customer_name' => 'GlobalTech Asia Pte Ltd',
                'customer_country' => 'Singapore',
                'contract_reference' => 'EXP-2025-007',
                'service_description' => 'Onshore Sri Lanka Branch Portal Support',
                'utilisation_location' => 'Sri Lanka',
                'utilised_outside_sl' => false,
                'currency_code' => 'USD',
                'foreign_currency_amount' => 4000.00,
                'lkr_gross_income' => 1200000.00,
                'allocated_expenses' => 400000.00,
                'net_export_profit' => 800000.00,
                'remitted_through_sl_bank' => true,
                'bank_remittance_reference' => 'SWIFT-CMB-2026-9012',
                'qualifies_15_percent' => false,
                'notes' => '[SAMPLE DATA] Fails utilisation-outside-SL test; taxed at 30% standard rate.',
            ]));
        }

        if (Schema::hasTable('tax_expense_reviews') && $assessmentId && TaxExpenseReview::where('assessment_id', $assessmentId)->count() === 0) {
            $expenses = [
                [
                    'assessment_id' => $assessmentId,
                    'tax_category' => 'operating',
                    'classification' => 'allowable',
                    'allowable_amount' => 780000.00,
                    'disallowed_amount' => 0.00,
                    'legal_reference' => 'Inland Revenue Act Sec. 11',
                    'review_notes' => '[SAMPLE DATA] AWS & DigitalOcean Cloud — Production server hosting & database infrastructure.',
                ],
                [
                    'assessment_id' => $assessmentId,
                    'tax_category' => 'private_non_business',
                    'classification' => 'disallowed',
                    'allowable_amount' => 0.00,
                    'disallowed_amount' => 145000.00,
                    'legal_reference' => 'Inland Revenue Act Sec. 10',
                    'review_notes' => '[SAMPLE DATA] Unvouched entertainment & non-business costs added back to taxable profit.',
                ],
            ];

            foreach ($expenses as $exp) {
                TaxExpenseReview::create($this->filterColumns('tax_expense_reviews', $exp));
            }
        }

        if (Schema::hasTable('tax_income_classifications') && TaxIncomeClassification::where('tax_year', $taxYear)->count() === 0) {
            TaxIncomeClassification::create([
                'tax_year' => $taxYear,
                'income_reference' => 'INC-2025-001',
                'customer_name' => 'Nordic Cloud Systems AB',
                'customer_country' => 'Sweden',
                'service_description' => 'SaaS Backend Engineering (Export)',
                'income_category' => 'qualifying_service_export',
                'currency_code' => 'USD',
                'foreign_amount' => 18500.00,
                'exchange_rate' => 300.0000,
                'lkr_amount' => 5550000.00,
                'recognised_amount' => 5550000.00,
                'utilised_outside_sl' => true,
                'utilisation_location' => 'Sweden / EU',
                'remitted_through_sl_bank' => true,
                'qualifying_amount' => 5550000.00,
                'eligibility_status' => 'eligible',
                'tax_review_status' => 'reviewed',
                'notes' => '[SAMPLE DATA] Verified service-export stream.',
            ]);

            TaxIncomeClassification::create([
                'tax_year' => $taxYear,
                'income_reference' => 'INC-2025-002',
                'customer_name' => 'Local Enterprise Clients',
                'customer_country' => 'Sri Lanka',
                'service_description' => 'Web & Software Development (Domestic)',
                'income_category' => 'local_service',
                'currency_code' => 'LKR',
                'foreign_amount' => 0.00,
                'exchange_rate' => 1.0000,
                'lkr_amount' => 6930000.00,
                'recognised_amount' => 6930000.00,
                'utilised_outside_sl' => false,
                'utilisation_location' => 'Sri Lanka',
                'remitted_through_sl_bank' => false,
                'qualifying_amount' => 0.00,
                'eligibility_status' => 'not_eligible',
                'tax_review_status' => 'reviewed',
                'notes' => '[SAMPLE DATA] Domestic income taxed at 30% standard rate.',
            ]);
        }

        if (Schema::hasTable('tax_rnd_marketing_reviews') && TaxRndMarketingReview::where('tax_year', $taxYear)->count() === 0) {
            TaxRndMarketingReview::create([
                'tax_year' => $taxYear,
                'review_type' => 'rnd_sec15',
                'project_or_campaign_name' => 'AI Attendance Anomaly Detection R&D',
                'description' => 'Internal R&D prototype for automated attendance anomaly scoring.',
                'technical_objective_or_purpose' => 'Develop proprietary ML pipeline for workforce analytics.',
                'supplier' => 'Internal Engineering Team',
                'period_start' => '2025-07-01',
                'period_end' => '2025-12-31',
                'actual_expenditure' => 420000.00,
                'recommended_deduction' => 420000.00,
                'approved_deduction' => 0.00,
                'eligibility_status' => 'requires_professional_review',
                'legal_reference' => 'IRA Sec. 15',
                'reviewer_notes' => '[SAMPLE DATA] Ordinary deduction allowed; extra Sec. 15 relief flagged for accountant review.',
            ]);
        }

        if (Schema::hasTable('tax_withholding_entries') && TaxWithholdingEntry::where('tax_year', $taxYear)->count() === 0) {
            TaxWithholdingEntry::create([
                'tax_year' => $taxYear,
                'assessment_id' => $assessmentId,
                'direction' => 'suffered_by_us',
                'wht_category' => 'ait_interest',
                'counterparty_name' => 'Commercial Bank of Ceylon PLC',
                'counterparty_tin' => '134000123',
                'transaction_date' => '2025-12-31',
                'gross_amount' => 450000.00,
                'rate_percent' => 10.00,
                'tax_amount' => 45000.00,
                'certificate_number' => 'AIT-COMB-2025-441',
                'status' => 'matched_to_cit',
                'notes' => '[SAMPLE DATA] AIT deducted on corporate fixed deposit interest.',
            ]);
        }

        if (Schema::hasTable('tax_indirect_tax_entries') && TaxIndirectTaxEntry::where('tax_year', $taxYear)->count() === 0) {
            TaxIndirectTaxEntry::create($this->filterColumns('tax_indirect_tax_entries', [
                'tax_year' => $taxYear,
                'tax_type' => 'vat',
                'entry_direction' => 'output',
                'supply_classification' => 'zero_rated_export_0',
                'period_month' => '2026-01-01',
                'invoice_date' => '2026-01-18',
                'invoice_number' => 'INV-EXP-2026-01',
                'counterparty_name' => 'Nordic Cloud Systems AB',
                'net_amount' => 5550000.00,
                'tax_rate' => 0.00,
                'tax_amount' => 0.00,
                'gross_amount' => 5550000.00,
                'export_evidence_verified' => true,
                'notes' => '[SAMPLE DATA] Zero-rated software export supply.',
            ]));
        }

        if (Schema::hasTable('tax_instalments') && TaxInstalment::where('tax_year', $taxYear)->count() === 0) {
            $instalments = [
                ['instalment_number' => 1, 'due_date' => '2025-08-15', 'calculated_amount' => 250000.00, 'actual_paid_amount' => 250000.00, 'status' => 'paid', 'payment_date' => '2025-08-14', 'payment_reference' => 'IRD-Q1-2025'],
                ['instalment_number' => 2, 'due_date' => '2025-11-15', 'calculated_amount' => 250000.00, 'actual_paid_amount' => 250000.00, 'status' => 'paid', 'payment_date' => '2025-11-14', 'payment_reference' => 'IRD-Q2-2025'],
                ['instalment_number' => 3, 'due_date' => '2026-02-15', 'calculated_amount' => 250000.00, 'actual_paid_amount' => 0.00, 'status' => 'pending', 'payment_date' => null, 'payment_reference' => null],
                ['instalment_number' => 4, 'due_date' => '2026-05-15', 'calculated_amount' => 250000.00, 'actual_paid_amount' => 0.00, 'status' => 'pending', 'payment_date' => null, 'payment_reference' => null],
            ];

            foreach ($instalments as $inst) {
                TaxInstalment::create([
                    'tax_year' => $taxYear,
                    'instalment_number' => $inst['instalment_number'],
                    'due_date' => $inst['due_date'],
                    'calculation_basis' => 'estimated_current_year',
                    'calculated_amount' => $inst['calculated_amount'],
                    'actual_paid_amount' => $inst['actual_paid_amount'],
                    'wht_ait_credit' => 0.00,
                    'outstanding_balance' => max(0, $inst['calculated_amount'] - $inst['actual_paid_amount']),
                    'payment_date' => $inst['payment_date'],
                    'payment_reference' => $inst['payment_reference'],
                    'status' => $inst['status'],
                    'notes' => '[SAMPLE DATA] Quarterly CIT instalment.',
                ]);
            }
        }

        if (Schema::hasTable('tax_adjustments') && $assessmentId && TaxAdjustment::where('assessment_id', $assessmentId)->count() === 0) {
            TaxAdjustment::create([
                'assessment_id' => $assessmentId,
                'type' => 'addition',
                'description' => '[SAMPLE DATA] Disallowed entertainment & non-business costs (Sec. 10)',
                'amount' => 145000.00,
                'notes' => 'Sample tax add-back.',
            ]);
            TaxAdjustment::create([
                'assessment_id' => $assessmentId,
                'type' => 'deduction',
                'description' => '[SAMPLE DATA] Sec. 16 Capital Allowances on IT Hardware & Software',
                'amount' => 480000.00,
                'notes' => 'Sample tax deduction.',
            ]);
        }

        if (Schema::hasTable('tax_review_checklists')) {
            app(TaxReviewService::class)->ensureSection8Checklist($taxYear);
            TaxReviewChecklist::where('tax_year', $taxYear)
                ->whereIn('item_key', ['project_register', 'signed_agreements', 'fixed_asset_register'])
                ->update([
                    'status' => 'obtained',
                    'evidence_reference' => '[SAMPLE DATA] Uploaded to workspace archive',
                ]);
        }
    }
}
