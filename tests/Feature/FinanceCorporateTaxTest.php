<?php

namespace Tests\Feature;

use App\Models\Finance\FinanceSetting;
use App\Models\Finance\MonthlyPlStatement;
use App\Models\Finance\TaxAssessment;
use App\Models\Finance\TaxInstalment;
use App\Models\Finance\TaxRateRule;
use App\Models\User;
use App\Services\Finance\AnnualTaxService;
use App\Services\Finance\FinanceSynchronizationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class FinanceCorporateTaxTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;

    protected User $regularAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::firstOrCreate(
            ['email' => 'superadmin_tax_test@attendance.com'],
            [
                'name' => 'Super Admin Tax Tester',
                'password' => bcrypt('password'),
                'role' => 'super_admin',
                'is_super_admin' => true,
                'status' => 'active',
            ]
        );

        $this->regularAdmin = User::firstOrCreate(
            ['email' => 'admin_tax_test@attendance.com'],
            [
                'name' => 'Regular Admin Tax Tester',
                'password' => bcrypt('password'),
                'role' => 'admin',
                'is_super_admin' => false,
                'status' => 'active',
            ]
        );
    }

    public function test_monthly_pnl_sync_does_not_deduct_30_percent_monthly_tax(): void
    {
        $sync = app(FinanceSynchronizationService::class);
        $beforeMonthlyCount = TaxAssessment::where('assessment_scope', 'monthly')->count();

        $statement = MonthlyPlStatement::updateOrCreate(
            ['year' => 2032, 'month' => 4],
            [
                'currency_code' => 'LKR',
                'total_income' => 1500000,
                'total_expenses' => 500000,
                'net_profit' => 1000000,
                'tax_rate_percent' => 30,
                'tax_expense' => 0,
                'net_earnings' => 1000000,
                'status' => 'draft',
            ]
        );

        $updated = $sync->recalculateStatementAndTax($statement, createTaxIfMissing: false, allowConfirmedTaxUpdate: false, allowZeroLinesOverwrite: true);

        $this->assertEquals(0.00, (float) $updated->tax_expense);
        $this->assertEquals((float) $updated->net_profit, (float) $updated->net_earnings);
        $this->assertSame($beforeMonthlyCount, TaxAssessment::where('assessment_scope', 'monthly')->count());
    }

    public function test_annual_ya_2026_27_combined_12_month_profit_calculates_corporate_tax_and_instalments(): void
    {
        FinanceSetting::set('corporate_tax_rate', '30.00', 'tax');
        FinanceSetting::set('tax_organization_type', 'private_limited', 'tax');

        // Clean any existing 2026/27 statements/annual assessment in this transaction
        MonthlyPlStatement::where(function ($q) {
            $q->where(function ($s) {
                $s->where('year', 2026)->whereBetween('month', [4, 12]);
            })->orWhere(function ($s) {
                $s->where('year', 2027)->whereBetween('month', [1, 3]);
            });
        })->delete();

        TaxAssessment::where('assessment_scope', 'annual')
            ->where('financial_year', '2026/27')
            ->delete();
        TaxInstalment::where('tax_year', '2026/27')->delete();

        // Create 12 monthly P&L statements (Apr 2026 - Mar 2027) totaling LKR 12,000,000
        for ($m = 4; $m <= 12; $m++) {
            MonthlyPlStatement::create([
                'year' => 2026,
                'month' => $m,
                'currency_code' => 'LKR',
                'total_income' => 1500000,
                'total_expenses' => 500000,
                'net_profit' => 1000000,
                'tax_rate_percent' => 30,
                'tax_expense' => 0,
                'net_earnings' => 1000000,
                'status' => 'draft',
            ]);
        }
        for ($m = 1; $m <= 3; $m++) {
            MonthlyPlStatement::create([
                'year' => 2027,
                'month' => $m,
                'currency_code' => 'LKR',
                'total_income' => 1500000,
                'total_expenses' => 500000,
                'net_profit' => 1000000,
                'tax_rate_percent' => 30,
                'tax_expense' => 0,
                'net_earnings' => 1000000,
                'status' => 'draft',
            ]);
        }

        $service = app(AnnualTaxService::class);
        $annual = $service->syncAnnualAssessment('2026/27', createIfMissing: true);

        $this->assertNotNull($annual);
        $this->assertSame('annual', $annual->assessment_scope);
        $this->assertEquals(12000000.00, (float) $annual->accounting_profit_before_tax);
        $this->assertEquals(12000000.00, (float) $annual->taxable_profit);
        $this->assertEquals(30.00, (float) $annual->applicable_tax_rate);
        $this->assertEquals(3600000.00, (float) $annual->estimated_tax_payable);
        $this->assertEquals(3600000.00, (float) $annual->outstanding_tax);

        // Verify 4 statutory quarterly instalment dates (15 Aug, 15 Nov, 15 Feb, 15 May)
        $instalments = $service->ensureQuarterlyInstalments('2026/27', (float) $annual->estimated_tax_payable);
        $this->assertCount(4, $instalments);
        $this->assertSame(
            ['2026-08-15', '2026-11-15', '2027-02-15', '2027-05-15'],
            $instalments->map(fn ($i) => $i->due_date->toDateString())->all()
        );

        // Unpaid instalments must NOT reduce outstanding tax
        $this->assertEquals(3600000.00, (float) $annual->fresh()->outstanding_tax);

        // Record an actual Q1 payment of LKR 900,000
        $q1 = $instalments->firstWhere('instalment_number', 1);
        $response = $this->actingAs($this->superAdmin)
            ->post(route('admin.finance.tax.recordInstalmentPayment', $q1), [
                'payment_date' => '2026-08-14',
                'amount' => 900000,
                'wht_ait_credit' => 0,
                'payment_reference' => 'IRD-2026-Q1-001',
                'payment_method' => 'bank_transfer',
            ]);

        $response->assertRedirect();
        $annual->refresh();
        $this->assertEquals(900000.00, (float) $annual->tax_payments);
        $this->assertEquals(2700000.00, (float) $annual->outstanding_tax);
    }

    public function test_unverified_export_concession_rule_is_not_applied_and_non_super_admin_is_blocked(): void
    {
        TaxRateRule::create([
            'tax_year' => '2033/34',
            'organization_type' => 'private_limited',
            'business_sector' => 'Information Technology / Workforce Services',
            'income_category' => 'standard_business_income',
            'rate_percent' => 14.00,
            'is_exempt' => false,
            'requires_export_verification' => true,
            'export_conditions_verified' => false,
            'legal_reference' => 'Inland Revenue Act Sec 52',
            'effective_from' => '2033-04-01',
            'status' => 'approved',
        ]);

        FinanceSetting::set('corporate_tax_rate', '30.00', 'tax');
        $service = app(AnnualTaxService::class);
        $resolved = $service->resolveAnnualTaxRate('2033/34', 'private_limited', 'Information Technology / Workforce Services');

        // Unverified export rule must NOT override standard rate
        $this->assertEquals(30.00, $resolved['rate_percent']);

        // Regular admin must be blocked with 403
        $this->actingAs($this->regularAdmin)
            ->get(route('admin.finance.tax.index'))
            ->assertStatus(403);
    }
}
