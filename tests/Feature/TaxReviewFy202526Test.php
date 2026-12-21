<?php

namespace Tests\Feature;

use App\Models\Finance\FinanceSetting;
use App\Models\Finance\MonthlyPlStatement;
use App\Models\Finance\TaxAssessment;
use App\Models\Finance\TaxFixedAsset;
use App\Models\Finance\TaxLossCarryforward;
use App\Models\Finance\TaxPayment;
use App\Models\Finance\TaxRevenueReview;
use App\Models\Finance\TaxReviewChecklist;
use App\Models\Finance\TaxServiceExportContract;
use App\Models\User;
use App\Services\Finance\AnnualTaxService;
use App\Services\Finance\TaxReviewService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class TaxReviewFy202526Test extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;

    protected User $regularAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::firstOrCreate(
            ['email' => 'superadmin_taxreview@attendance.com'],
            [
                'name' => 'Super Admin Tax Review',
                'password' => bcrypt('password'),
                'role' => 'super_admin',
                'is_super_admin' => true,
                'status' => 'active',
            ]
        );

        $this->regularAdmin = User::firstOrCreate(
            ['email' => 'admin_taxreview@attendance.com'],
            [
                'name' => 'Regular Admin Tax Review',
                'password' => bcrypt('password'),
                'role' => 'admin',
                'is_super_admin' => false,
                'status' => 'active',
            ]
        );

        FinanceSetting::set('corporate_tax_rate', '30.00', 'tax');
        FinanceSetting::set('tax_organization_type', 'private_limited', 'tax');

        // Clean FY 2025/26 P&L and tax records inside transaction
        MonthlyPlStatement::where(function ($q) {
            $q->where(function ($s) {
                $s->where('year', 2025)->whereBetween('month', [4, 12]);
            })->orWhere(function ($s) {
                $s->where('year', 2026)->whereBetween('month', [1, 3]);
            });
        })->delete();

        TaxAssessment::where('assessment_scope', 'annual')
            ->where('financial_year', '2025/26')
            ->delete();
        TaxRevenueReview::where('tax_year', '2025/26')->delete();
        TaxLossCarryforward::where('tax_year', '2025/26')->delete();
        TaxServiceExportContract::where('tax_year', '2025/26')->delete();
        TaxReviewChecklist::where('tax_year', '2025/26')->delete();
    }

    public function test_super_admin_access_control_is_enforced_on_tax_review_endpoints(): void
    {
        $this->actingAs($this->regularAdmin)
            ->get(route('admin.finance.tax.index', ['tax_year' => '2025/26']))
            ->assertForbidden();

        $this->actingAs($this->regularAdmin)
            ->post(route('admin.finance.tax.review.revenue.store'), [])
            ->assertForbidden();

        $this->actingAs($this->regularAdmin)
            ->get(route('admin.finance.tax.reconciliation.print', ['tax_year' => '2025/26']))
            ->assertForbidden();
    }

    public function test_full_fy_2025_26_tax_review_calculations_and_reconciliation(): void
    {
        // Seed baseline FY 2025/26 accounting profit from PDF Section 3: 1,675,636.56
        MonthlyPlStatement::create([
            'year' => 2025,
            'month' => 4,
            'currency_code' => 'LKR',
            'total_income' => 5274703.48,
            'total_expenses' => 3599066.92,
            'net_profit' => 1675636.56,
            'tax_rate_percent' => 30,
            'tax_expense' => 0,
            'net_earnings' => 1675636.56,
            'status' => 'draft',
        ]);

        $annualService = app(AnnualTaxService::class);
        $assessment = $annualService->syncAnnualAssessment('2025/26', createIfMissing: true);
        $this->assertEquals(1675636.56, (float) $assessment->accounting_profit_before_tax);

        // 1. Project-by-Project Revenue Review:
        // Unpaid completed project: accounting 500,000, taxable 500,000 (unpaid != non-taxable)
        $this->actingAs($this->superAdmin)->post(route('admin.finance.tax.review.revenue.store'), [
            'tax_year' => '2025/26',
            'customer_name' => 'Local Client A',
            'project_name' => 'E-Commerce Portal',
            'contract_value' => 500000,
            'amount_invoiced' => 500000,
            'amount_received' => 0,
            'category' => 'completed_unpaid',
            'accounting_revenue_recognised' => 500000,
            'taxable_income_recognised' => 500000,
        ])->assertRedirect();

        // Advance invoice before work commenced: SLFRS 15 defers accounting rev (0), Sec 23 taxes 250,000
        $this->actingAs($this->superAdmin)->post(route('admin.finance.tax.review.revenue.store'), [
            'tax_year' => '2025/26',
            'customer_name' => 'Local Client B',
            'project_name' => 'CRM Build',
            'contract_value' => 500000,
            'amount_invoiced' => 250000,
            'amount_received' => 250000,
            'category' => 'invoiced_not_commenced',
            'accounting_revenue_recognised' => 0,
            'taxable_income_recognised' => 250000,
        ])->assertRedirect();

        $this->assertSame(2, TaxRevenueReview::where('tax_year', '2025/26')->count());

        // 2. Fixed Asset Register: Server cost 500,000, 100% business use, 20% Sec 16 allowance = 100,000; book depr 125,000 added back
        $this->actingAs($this->superAdmin)->post(route('admin.finance.tax.review.assets.store'), [
            'tax_year' => '2025/26',
            'asset_description' => 'Dell PowerEdge Server',
            'asset_category' => 'computers_servers',
            'acquisition_date' => '2025-05-01',
            'cost' => 500000,
            'business_use_percent' => 100,
            'book_depreciation' => 125000,
            'prior_tax_allowances' => 0,
            'capital_allowance_rate' => 20,
        ])->assertRedirect();

        $asset = TaxFixedAsset::where('assessment_id', $assessment->id)->first();
        $this->assertEquals(100000.00, (float) $asset->current_year_allowance);

        // 3. Carried-Forward Losses (Section 19):
        // (a) Expired loss from 2018/19 (> 6 years old for 2025/26) -> claimed forced to 0
        $this->actingAs($this->superAdmin)->post(route('admin.finance.tax.review.losses.store'), [
            'tax_year' => '2025/26',
            'origin_tax_year' => '2018/19',
            'rate_category' => 'standard_30',
            'origin_source' => 'Old Expired Loss',
            'original_loss_amount' => 300000,
            'previously_utilised_amount' => 0,
            'claimed_this_year' => 300000,
        ])->assertRedirect();

        $expiredLoss = TaxLossCarryforward::where('origin_tax_year', '2018/19')->first();
        $this->assertEquals(0.00, (float) $expiredLoss->claimed_this_year);

        // (b) Reduced-rate (15%) loss from 2023/24: 150,000 -> ring-fenced ONLY to 15% export profit
        $this->actingAs($this->superAdmin)->post(route('admin.finance.tax.review.losses.store'), [
            'tax_year' => '2025/26',
            'origin_tax_year' => '2023/24',
            'rate_category' => 'reduced_15',
            'origin_source' => 'Export Division Loss',
            'original_loss_amount' => 150000,
            'previously_utilised_amount' => 0,
            'claimed_this_year' => 150000,
        ])->assertRedirect();

        // (c) Standard-rate (30%) loss from 2024/25: 200,000
        $this->actingAs($this->superAdmin)->post(route('admin.finance.tax.review.losses.store'), [
            'tax_year' => '2025/26',
            'origin_tax_year' => '2024/25',
            'rate_category' => 'standard_30',
            'origin_source' => 'Standard Business Loss',
            'original_loss_amount' => 200000,
            'previously_utilised_amount' => 0,
            'claimed_this_year' => 200000,
        ])->assertRedirect();

        // 4. 15% Service-Export Test:
        // (a) Qualifying UK contract: 600,000 gross - 100,000 expenses = 500,000 net profit
        $this->actingAs($this->superAdmin)->post(route('admin.finance.tax.review.exports.store'), [
            'tax_year' => '2025/26',
            'customer_name' => 'UK FinTech Ltd',
            'customer_country' => 'United Kingdom',
            'service_description' => 'Custom SaaS Development',
            'utilisation_location' => 'London, UK',
            'utilised_outside_sl' => 1,
            'currency_code' => 'GBP',
            'foreign_currency_amount' => 1500,
            'lkr_gross_income' => 600000,
            'allocated_expenses' => 100000,
            'remitted_through_sl_bank' => 1,
            'bank_remittance_reference' => 'BOC-FX-2025-091',
            'has_signed_contract' => 1,
            'has_invoice' => 1,
            'has_bank_advice' => 1,
            'has_utilisation_proof' => 1,
        ])->assertRedirect();

        // (b) Non-qualifying overseas contract (missing bank remittance & utilisation proof): 300,000 -> must stay at 30%!
        $this->actingAs($this->superAdmin)->post(route('admin.finance.tax.review.exports.store'), [
            'tax_year' => '2025/26',
            'customer_name' => 'Foreign Client Without Bank Trail',
            'customer_country' => 'Singapore',
            'service_description' => 'Web Design',
            'utilisation_location' => 'Singapore',
            'utilised_outside_sl' => 1,
            'currency_code' => 'USD',
            'foreign_currency_amount' => 1000,
            'lkr_gross_income' => 300000,
            'allocated_expenses' => 0,
            'remitted_through_sl_bank' => 0,
            'has_signed_contract' => 1,
            'has_invoice' => 1,
            'has_bank_advice' => 0,
            'has_utilisation_proof' => 0,
        ])->assertRedirect();

        $contracts = TaxServiceExportContract::where('tax_year', '2025/26')->get();
        $this->assertTrue($contracts->firstWhere('customer_name', 'UK FinTech Ltd')->is_eligible_15_percent);
        $this->assertFalse($contracts->firstWhere('customer_name', 'Foreign Client Without Bank Trail')->is_eligible_15_percent);

        // 5. Tax Credit / Payment Register: 50,000 cash + 25,000 WHT credit = 75,000
        TaxPayment::create([
            'assessment_id' => $assessment->id,
            'payment_date' => '2025-11-14',
            'amount' => 50000,
            'wht_ait_credit' => 25000,
            'payment_reference' => 'IRD-2526-Q2',
            'payment_method' => 'bank_transfer',
        ]);

        // Verify Section 7 Reconciliation Math:
        // Accounting profit:      1,675,636.56
        // + Book depr add-back:     125,000.00
        // - Capital allowances:     100,000.00
        // + Revenue timing diff:    250,000.00  (750,000 taxable - 500,000 accounting)
        // = Profit before losses: 1,950,636.56
        //   15% export before loss: 500,000.00 - 150,000.00 (15% loss) = 350,000.00 @ 15% = 52,500.00
        //   30% std before loss:  1,450,636.56 - 200,000.00 (30% loss) = 1,250,636.56 @ 30% = 375,190.97
        // Gross income tax = 52,500.00 + 375,190.97 = 427,690.97
        // Less credits/payments (75,000.00) => Net tax payable = 352,690.97
        $reviewService = app(TaxReviewService::class);
        $workspace = $reviewService->buildReviewWorkspace('2025/26', $assessment);
        $rec = $workspace['reconciliation'];

        $this->assertEquals(1950636.56, $rec['profit_before_losses']);
        $this->assertEquals(350000.00, $rec['export_15_taxable_income']);
        $this->assertEquals(1250636.56, $rec['standard_30_taxable_income']);
        $this->assertEquals(427690.97, $rec['gross_income_tax']);
        $this->assertEquals(75000.00, $rec['tax_credits_and_payments']);
        $this->assertEquals(352690.97, $rec['net_tax_payable_or_refundable']);

        // Section 8 checklist should auto-populate 9 items
        $this->assertCount(9, $workspace['checklist']);

        // Printable view should render 200 OK with Section 7 lines
        $this->actingAs($this->superAdmin)
            ->get(route('admin.finance.tax.reconciliation.print', ['tax_year' => '2025/26']))
            ->assertOk()
            ->assertSee('Corporate Income Tax Reconciliation (Section 7 Format)')
            ->assertSee('427,690.97');

        // Apply Review Totals to Annual Assessment
        $this->actingAs($this->superAdmin)
            ->post(route('admin.finance.tax.review.apply', $assessment))
            ->assertRedirect();

        $assessment->refresh();
        $this->assertEquals(427690.97, (float) $assessment->estimated_tax_payable);
        $this->assertEquals(352690.97, (float) $assessment->outstanding_tax);

        // Amendment Act No. 11 of 2026: Y/A 2026/27 Component A must equal Y/A 2025/26 Gross Income Tax (427,690.97)
        $act11 = $reviewService->calculateAct11InstalmentSchedule('2026/27', 0.00);
        $this->assertTrue($act11['is_act11_effective']);
        $this->assertEquals(427690.97, $act11['component_a']);
        $this->assertEquals(round(427690.97 / 4, 2), $act11['rows'][0]['act11_instalment_amount']);
    }

    public function test_confirmed_or_locked_assessment_cannot_be_modified(): void
    {
        $assessment = TaxAssessment::create([
            'financial_year' => '2025/26',
            'period_month' => '2026-03-31',
            'assessment_scope' => 'annual',
            'accounting_profit_before_tax' => 1000000,
            'taxable_profit' => 1000000,
            'applicable_tax_rate' => 30,
            'estimated_tax_payable' => 300000,
            'outstanding_tax' => 300000,
            'status' => 'confirmed',
        ]);

        $this->actingAs($this->superAdmin)
            ->post(route('admin.finance.tax.review.apply', $assessment))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->actingAs($this->superAdmin)
            ->post(route('admin.finance.tax.review.revenue.store'), [
                'tax_year' => '2025/26',
                'customer_name' => 'Locked Test',
                'project_name' => 'Locked Project',
                'contract_value' => 100000,
                'amount_invoiced' => 100000,
                'amount_received' => 0,
                'category' => 'completed_unpaid',
                'accounting_revenue_recognised' => 100000,
                'taxable_income_recognised' => 100000,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(0, TaxRevenueReview::where('tax_year', '2025/26')->count());
        $this->assertEquals(300000.00, (float) $assessment->fresh()->estimated_tax_payable);
    }

    public function test_section_8_checklist_item_can_be_updated(): void
    {
        $service = app(TaxReviewService::class);
        $items = $service->ensureSection8Checklist('2025/26');
        $first = $items->first();

        $this->actingAs($this->superAdmin)
            ->post(route('admin.finance.tax.review.checklist.update', $first), [
                'status' => 'verified',
                'evidence_reference' => 'Drive/FY25-26/Project-Register.xlsx',
            ])
            ->assertRedirect();

        $first->refresh();
        $this->assertSame('verified', $first->status);
        $this->assertSame('Drive/FY25-26/Project-Register.xlsx', $first->evidence_reference);
    }
}
