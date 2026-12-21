<?php

namespace Tests\Feature;

use App\Models\Finance\FinanceSetting;
use App\Models\Finance\MonthlyPlStatement;
use App\Models\Finance\TaxAssessment;
use App\Models\Finance\TaxFixedAsset;
use App\Models\Finance\TaxInstalment;
use App\Models\Finance\TaxPayment;
use App\Models\User;
use App\Services\Finance\AnnualTaxService;
use App\Services\Finance\TaxReviewService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class TaxPhase1LegalAdjustmentsTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;

    protected User $regularAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::firstOrCreate(
            ['email' => 'superadmin_phase1@attendance.com'],
            [
                'name' => 'Super Admin Phase 1',
                'password' => bcrypt('password'),
                'role' => 'super_admin',
                'is_super_admin' => true,
                'status' => 'active',
            ]
        );

        $this->regularAdmin = User::firstOrCreate(
            ['email' => 'admin_phase1@attendance.com'],
            [
                'name' => 'Regular Admin Phase 1',
                'password' => bcrypt('password'),
                'role' => 'admin',
                'is_super_admin' => false,
                'status' => 'active',
            ]
        );

        FinanceSetting::set('corporate_tax_rate', '30.00', 'tax');
        FinanceSetting::set('tax_organization_type', 'private_limited', 'tax');

        TaxAssessment::where('assessment_scope', 'annual')
            ->whereIn('financial_year', ['2025/26', '2026/27'])
            ->delete();
        TaxInstalment::whereIn('tax_year', ['2025/26', '2026/27'])->delete();
    }

    public function test_expense_deductibility_and_disposal_balancing_flow_into_reconciliation(): void
    {
        MonthlyPlStatement::updateOrCreate(
            ['year' => 2025, 'month' => 4],
            [
                'currency_code' => 'LKR',
                'total_income' => 2000000,
                'total_expenses' => 1000000,
                'net_profit' => 1000000,
                'tax_rate_percent' => 30,
                'tax_expense' => 0,
                'net_earnings' => 1000000,
                'status' => 'draft',
            ]
        );

        $assessment = app(AnnualTaxService::class)->syncAnnualAssessment('2025/26', createIfMissing: true);

        // 1. Disallowed private/capital expense in P&L: 100,000 accounting, 0 deductible => +100,000 add-back
        $this->actingAs($this->superAdmin)->post(route('admin.finance.tax.review.expenses.store'), [
            'tax_year' => '2025/26',
            'expense_category' => 'capital_in_pnl',
            'description' => 'Office Renovation Expensed in P&L',
            'accounting_amount' => 100000,
            'deductible_amount' => 0,
            'statutory_conditions_met' => 0,
        ])->assertRedirect();

        // 2. Qualifying R&D Sec. 15 extra deduction: 50,000 accounting, 75,000 deductible => 25,000 extra deduction
        $this->actingAs($this->superAdmin)->post(route('admin.finance.tax.review.expenses.store'), [
            'tax_year' => '2025/26',
            'expense_category' => 'rnd_sec15',
            'description' => 'Verified R&D Project',
            'accounting_amount' => 50000,
            'deductible_amount' => 75000,
            'statutory_conditions_met' => 1,
        ])->assertRedirect();

        // 3. Disposed fixed asset during 2025/26:
        // Cost 200,000, prior allowances 120,000 => tax WDV 80,000.
        // Disposed 2025-10-01 for 110,000 => Balancing Charge = 30,000 (<= prior allowances 120,000), current year allowance = 0.
        $this->actingAs($this->superAdmin)->post(route('admin.finance.tax.review.assets.store'), [
            'tax_year' => '2025/26',
            'asset_description' => 'Disposed Laptop',
            'asset_category' => 'computers_servers',
            'acquisition_date' => '2023-06-01',
            'disposal_date' => '2025-10-01',
            'disposal_proceeds' => 110000,
            'cost' => 200000,
            'business_use_percent' => 100,
            'book_depreciation' => 0,
            'prior_tax_allowances' => 120000,
            'capital_allowance_rate' => 20,
        ])->assertRedirect();

        $asset = TaxFixedAsset::where('assessment_id', $assessment->id)->first();
        $this->assertEquals(0.00, (float) $asset->current_year_allowance);

        $workspace = app(TaxReviewService::class)->buildReviewWorkspace('2025/26', $assessment);
        $rec = $workspace['reconciliation'];

        // Accounting profit 1,000,000 + 100,000 (disallowed) + 30,000 (bal charge) - 25,000 (extra R&D) = 1,105,000
        $this->assertEquals(100000.00, $rec['expense_disallowed']);
        $this->assertEquals(30000.00, $rec['balancing_charges']);
        $this->assertEquals(0.00, $rec['balancing_allowances']);
        $this->assertEquals(1105000.00, $rec['profit_before_losses']);
    }

    public function test_statutory_parameters_are_editable_by_super_admin_only(): void
    {
        $service = app(TaxReviewService::class);
        $params = $service->ensureStatutoryParameters('2026/27');
        $ssclAnnual = $params->firstWhere('param_key', 'sscl_annual_threshold');

        // Default for 2026/27 must reflect SSCL Amendment Act No. 10 of 2026 (Rs. 36,000,000)
        $this->assertEquals(36000000.00, (float) $ssclAnnual->value);

        $this->actingAs($this->regularAdmin)
            ->post(route('admin.finance.tax.review.parameters.update', $ssclAnnual), [
                'value' => 40000000,
                'source_reference' => 'Unauthorized',
            ])
            ->assertForbidden();

        $this->actingAs($this->superAdmin)
            ->post(route('admin.finance.tax.review.parameters.update', $ssclAnnual), [
                'value' => 36000000,
                'source_reference' => 'Verified IRD Circular 2026',
            ])
            ->assertRedirect();

        $this->assertSame('Verified IRD Circular 2026', $ssclAnnual->fresh()->source_reference);
    }

    public function test_act_11_instalment_sync_populates_unpaid_quarters_without_overwriting_paid(): void
    {
        TaxAssessment::create([
            'financial_year' => '2025/26',
            'period_month' => '2026-03-31',
            'assessment_scope' => 'annual',
            'accounting_profit_before_tax' => 2000000,
            'taxable_profit' => 2000000,
            'applicable_tax_rate' => 30,
            'estimated_tax_payable' => 600000,
            'outstanding_tax' => 600000,
            'status' => 'confirmed',
        ]);

        // Pre-create Q1 as already paid (150,000) with a TaxPayment row for Y/A 2026/27
        $q1Inst = TaxInstalment::create([
            'tax_year' => '2026/27',
            'instalment_number' => 1,
            'due_date' => '2026-08-15',
            'calculation_basis' => 'manual',
            'calculated_amount' => 150000,
            'actual_paid_amount' => 150000,
            'wht_ait_credit' => 0,
            'outstanding_balance' => 0,
            'status' => 'paid',
        ]);

        TaxPayment::create([
            'assessment_id' => TaxAssessment::where('financial_year', '2025/26')->first()->id,
            'instalment_id' => $q1Inst->id,
            'payment_date' => '2026-08-14',
            'amount' => 150000,
            'wht_ait_credit' => 0,
            'payment_reference' => 'IRD-2627-Q1',
            'payment_method' => 'bank_transfer',
        ]);

        $this->actingAs($this->superAdmin)
            ->post(route('admin.finance.tax.instalments.syncAct11'), ['tax_year' => '2026/27'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $q1 = TaxInstalment::where('tax_year', '2026/27')->where('instalment_number', 1)->first();
        $q2 = TaxInstalment::where('tax_year', '2026/27')->where('instalment_number', 2)->first();

        // Q1 paid must remain untouched
        $this->assertSame('paid', $q1->status);
        $this->assertSame('manual', $q1->calculation_basis);

        // Q2: (A 600,000 - C 150,000) / B 3 = 150,000
        $this->assertSame('act_11_2026_preceding_year', $q2->calculation_basis);
        $this->assertEquals(150000.00, (float) $q2->calculated_amount);
    }
}
