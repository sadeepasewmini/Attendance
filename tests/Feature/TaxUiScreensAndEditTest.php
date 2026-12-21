<?php

namespace Tests\Feature;

use App\Models\Finance\MonthlyPlStatement;
use App\Models\Finance\TaxAssessment;
use App\Models\Finance\TaxFixedAsset;
use App\Models\Finance\TaxLossCarryforward;
use App\Models\Finance\TaxRevenueReview;
use App\Models\Finance\TaxServiceExportContract;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class TaxUiScreensAndEditTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::firstOrCreate(
            ['email' => 'superadmin_ui@attendance.com'],
            [
                'name' => 'Super Admin UI',
                'password' => bcrypt('password'),
                'role' => 'super_admin',
                'is_super_admin' => true,
                'status' => 'active',
            ]
        );

        MonthlyPlStatement::where('year', 2025)->whereBetween('month', [4, 12])->delete();
        MonthlyPlStatement::where('year', 2026)->whereBetween('month', [1, 3])->delete();
        TaxAssessment::where('assessment_scope', 'annual')->where('financial_year', '2025/26')->delete();
        TaxRevenueReview::where('tax_year', '2025/26')->delete();
        TaxLossCarryforward::where('tax_year', '2025/26')->delete();
        TaxServiceExportContract::where('tax_year', '2025/26')->delete();
    }

    public function test_all_six_tax_ui_screens_render_with_missing_data_guards_and_estimate_badges(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.finance.tax.index', ['tax_year' => '2025/26']));

        $response->assertOk()
            ->assertSee('01 Overview')
            ->assertSee('02 Computation')
            ->assertSee('03 Revenue Review')
            ->assertSee('04 Assets &amp; Losses', false)
            ->assertSee('05 15% Export Test')
            ->assertSee('06 Payments &amp; Calendar', false)
            ->assertSee('ESTIMATE (UNCONFIRMED)')
            ->assertSee('Status: Draft')
            ->assertSee('— (Not recorded)');
    }

    public function test_edit_endpoints_update_revenue_asset_loss_and_export_records(): void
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
            'status' => 'estimated',
        ]);

        $rev = TaxRevenueReview::create([
            'tax_year' => '2025/26',
            'assessment_id' => $assessment->id,
            'customer_name' => 'Old Client',
            'project_name' => 'Old Project',
            'category' => 'completed_unpaid',
            'contract_value' => 100000,
            'amount_invoiced' => 100000,
            'amount_received' => 0,
            'amount_outstanding' => 100000,
            'accounting_revenue_recognised' => 100000,
            'taxable_income_recognised' => 100000,
        ]);

        $this->actingAs($this->superAdmin)->put(route('admin.finance.tax.review.revenue.update', $rev), [
            'customer_name' => 'Updated Client',
            'project_name' => 'Updated Project',
            'category' => 'completed_unpaid',
            'contract_value' => 120000,
            'amount_invoiced' => 120000,
            'amount_received' => 20000,
            'accounting_revenue_recognised' => 120000,
            'taxable_income_recognised' => 120000,
        ])->assertRedirect();

        $this->assertSame('Updated Client', $rev->fresh()->customer_name);
        $this->assertEquals(100000.00, (float) $rev->fresh()->amount_outstanding);

        $asset = TaxFixedAsset::create([
            'assessment_id' => $assessment->id,
            'asset_name' => 'Old Server',
            'asset_category' => 'computers_servers',
            'purchase_date' => '2025-05-01',
            'cost' => 100000,
            'business_use_percent' => 100,
            'accounting_depreciation' => 25000,
            'prior_tax_allowances' => 0,
            'tax_allowance_rate' => 20,
            'current_year_allowance' => 20000,
        ]);

        $this->actingAs($this->superAdmin)->put(route('admin.finance.tax.review.assets.update', $asset), [
            'asset_description' => 'Updated Server',
            'asset_category' => 'computers_servers',
            'acquisition_date' => '2025-05-01',
            'cost' => 200000,
            'business_use_percent' => 100,
            'book_depreciation' => 50000,
            'prior_tax_allowances' => 0,
            'capital_allowance_rate' => 20,
        ])->assertRedirect();

        $this->assertSame('Updated Server', $asset->fresh()->asset_name);
        $this->assertEquals(40000.00, (float) $asset->fresh()->current_year_allowance);

        $loss = TaxLossCarryforward::create([
            'tax_year' => '2025/26',
            'origin_tax_year' => '2023/24',
            'rate_category' => 'standard_30',
            'origin_source' => 'Old Loss',
            'original_loss_amount' => 100000,
            'previously_utilised_amount' => 0,
            'claimed_this_year' => 50000,
        ]);

        $this->actingAs($this->superAdmin)->put(route('admin.finance.tax.review.losses.update', $loss), [
            'origin_tax_year' => '2023/24',
            'rate_category' => 'standard_30',
            'origin_source' => 'Updated Loss',
            'original_loss_amount' => 100000,
            'claimed_this_year' => 80000,
        ])->assertRedirect();

        $this->assertEquals(80000.00, (float) $loss->fresh()->claimed_this_year);

        $export = TaxServiceExportContract::create([
            'tax_year' => '2025/26',
            'assessment_id' => $assessment->id,
            'customer_name' => 'US Client',
            'customer_country' => 'USA',
            'service_description' => 'SaaS',
            'utilisation_location' => 'USA',
            'utilised_outside_sl' => false,
            'currency_code' => 'USD',
            'foreign_currency_amount' => 1000,
            'lkr_gross_income' => 300000,
            'allocated_expenses' => 50000,
            'net_export_profit' => 250000,
            'is_eligible_15_percent' => false,
        ]);

        $this->actingAs($this->superAdmin)->put(route('admin.finance.tax.review.exports.update', $export), [
            'customer_name' => 'US Client',
            'customer_country' => 'USA',
            'service_description' => 'SaaS',
            'utilisation_location' => 'USA',
            'currency_code' => 'USD',
            'foreign_currency_amount' => 1000,
            'lkr_gross_income' => 300000,
            'allocated_expenses' => 50000,
            'utilised_outside_sl' => 1,
            'remitted_through_sl_bank' => 1,
            'has_signed_contract' => 1,
            'has_invoice' => 1,
            'has_bank_advice' => 1,
            'has_utilisation_proof' => 1,
        ])->assertRedirect();

        $this->assertTrue($export->fresh()->is_eligible_15_percent);
    }
}
