<?php

namespace Tests\Feature;

use App\Models\Finance\MonthlyPlStatement;
use App\Models\Finance\Payroll;
use App\Models\Finance\TaxAssessment;
use App\Models\Finance\TaxConfiguration;
use App\Models\Finance\TaxPayment;
use App\Models\User;
use App\Services\Finance\FinanceSettings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class FinanceSettingsSingleSourceOfTruthTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $superAdmin = User::where('role', 'super_admin')->first();
        if (! $superAdmin) {
            $superAdmin = User::create([
                'name' => 'Super Admin Test',
                'email' => 'superadmin_ssot_'.uniqid().'@attendance.com',
                'password' => bcrypt('password'),
                'role' => 'super_admin',
                'is_super_admin' => true,
                'status' => 'active',
            ]);
        }
        $this->superAdmin = $superAdmin;

        $adminUser = User::where('role', 'admin')->first();
        if (! $adminUser) {
            $adminUser = User::create([
                'name' => 'Regular Admin Test',
                'email' => 'admin_ssot_'.uniqid().'@attendance.com',
                'password' => bcrypt('password'),
                'role' => 'admin',
                'is_super_admin' => false,
                'status' => 'active',
            ]);
        }
        $this->adminUser = $adminUser;
    }

    /**
     * Test 1: FinanceSettings singleton caches values and flushes cache on save.
     */
    public function test_finance_settings_singleton_caches_and_invalidates_properly(): void
    {
        /** @var FinanceSettings $service */
        $service = app(FinanceSettings::class);
        $service->set('test_key_xyz', 'value_initial');

        $this->assertSame('value_initial', $service->get('test_key_xyz'));
        $this->assertTrue(Cache::has(FinanceSettings::CACHE_KEY));

        // Update via service
        $service->set('test_key_xyz', 'value_updated');
        $this->assertSame('value_updated', $service->get('test_key_xyz'));

        // Helper functions
        $this->assertSame('value_updated', finance_setting('test_key_xyz'));
    }

    /**
     * Test 2: money() helper and @money Blade directive format amounts using active currency.
     */
    public function test_money_helper_and_blade_directive_format_correctly(): void
    {
        /** @var FinanceSettings $service */
        $service = app(FinanceSettings::class);
        $service->set('currency', 'LKR');
        $service->set('currency_symbol', 'Rs.');

        $this->assertSame('Rs. 1,500.00', money(1500));
        $this->assertSame('1,500.00', money(1500, showSymbol: false));

        // Test Blade directive rendering
        $rendered = Blade::render('@money(2500)');
        $this->assertSame('Rs. 2,500.00', $rendered);
    }

    /**
     * Test 3: Updating corporate tax rate in Finance Settings recalculates P&L, Tax Assessments, and syncs TaxConfiguration.
     */
    public function test_updating_corporate_tax_rate_recalculates_all_periods_and_syncs_tax_config(): void
    {
        // 1. Create or update a draft and a locked/finalized P&L statement
        $draftStmt = MonthlyPlStatement::updateOrCreate(
            ['year' => 2028, 'month' => 9],
            [
                'status' => 'draft',
                'currency_code' => 'LKR',
                'tax_rate_percent' => 30.00,
                'total_income' => 100000.00,
                'total_expenses' => 60000.00,
                'net_profit' => 40000.00,
                'tax_expense' => 12000.00,
                'net_earnings' => 28000.00,
            ]
        );

        $lockedStmt = MonthlyPlStatement::updateOrCreate(
            ['year' => 2028, 'month' => 8],
            [
                'status' => 'finalized',
                'currency_code' => 'LKR',
                'tax_rate_percent' => 30.00,
                'total_income' => 200000.00,
                'total_expenses' => 100000.00,
                'net_profit' => 100000.00,
                'tax_expense' => 30000.00,
                'net_earnings' => 70000.00,
            ]
        );

        // 2. Create or update a TaxAssessment with a recorded payment
        $assessment = TaxAssessment::updateOrCreate(
            ['period_month' => '2028-08-01'],
            [
                'financial_year' => '2028/29',
                'accounting_profit_before_tax' => 100000.00,
                'net_tax_adjustments' => 0.00,
                'taxable_profit' => 100000.00,
                'applicable_tax_rate' => 30.00,
                'estimated_tax_payable' => 30000.00,
                'tax_credits' => 0.00,
                'tax_payments' => 10000.00,
                'outstanding_tax' => 20000.00,
                'status' => 'estimated',
            ]
        );
        $assessment->payments()->delete();

        TaxPayment::create([
            'assessment_id' => $assessment->id,
            'payment_date' => '2028-08-15',
            'amount' => 10000.00,
            'payment_reference' => 'TEST-PAY-001',
            'payment_method' => 'bank_transfer',
        ]);

        // 3. Super Admin posts new Finance Settings with corporate tax rate = 25.00%
        $response = $this->actingAs($this->superAdmin)->post(route('admin.finance.settings.update'), [
            'currency' => 'EUR',
            'currency_symbol' => '€',
            'fy_start_month' => 4,
            'employee_epf_rate' => 8.00,
            'employer_epf_rate' => 12.00,
            'employee_etf_rate' => 0.00,
            'employer_etf_rate' => 3.00,
            'office_reduction_penalty_percent' => 50.00,
            'default_ot_hourly_rate' => 650.00,
            'default_weekend_daily_rate' => 5000.00,
            'default_wfh_daily_allowance' => 2000.00,
            'default_overnight_hourly_rate' => 750.00,
            'corporate_tax_rate' => 25.00,
            'auto_lock_days' => 15,
        ]);

        $response->assertRedirect(route('admin.finance.settings.index'));

        // 4. Assert Finance Settings updated
        $this->assertEquals(25.00, (float) finance_setting('corporate_tax_rate'));
        $this->assertEquals('EUR', finance_setting('currency'));
        $this->assertEquals('€', finance_setting('currency_symbol'));

        // 5. Assert TaxConfiguration standard_rate_percent was synchronized to 25.00%
        $this->assertEquals(25.00, (float) TaxConfiguration::first()->standard_rate_percent);

        // 6. Assert both draft and locked P&L statements were recalculated with 25.00% tax rate
        $draftStmt->refresh();
        $this->assertEquals(25.00, (float) $draftStmt->tax_rate_percent);
        $this->assertEquals(10000.00, (float) $draftStmt->tax_expense); // 25% of 40,000
        $this->assertEquals(30000.00, (float) $draftStmt->net_earnings);
        $this->assertEquals('EUR', $draftStmt->currency_code);

        $lockedStmt->refresh();
        $this->assertEquals(25.00, (float) $lockedStmt->tax_rate_percent);
        $this->assertEquals(25000.00, (float) $lockedStmt->tax_expense); // 25% of 100,000
        $this->assertEquals(75000.00, (float) $lockedStmt->net_earnings);
        $this->assertEquals('EUR', $lockedStmt->currency_code);

        // 7. Assert Tax Assessment was recalculated to 25.00% without losing recorded payment
        $assessment->refresh();
        $this->assertEquals(25.00, (float) $assessment->applicable_tax_rate);
        $this->assertEquals(25000.00, (float) $assessment->estimated_tax_payable); // 25% of 100,000
        $this->assertEquals(10000.00, (float) $assessment->tax_payments); // Existing payment intact
        $this->assertEquals(15000.00, (float) $assessment->outstanding_tax); // 25,000 - 10,000

        // 8. Assert Recalculation History records were logged
        $this->assertDatabaseHas('period_recalculation_histories', [
            'module' => 'pnl',
            'status' => 'completed',
        ]);
        $this->assertDatabaseHas('period_recalculation_histories', [
            'module' => 'tax',
            'status' => 'completed',
        ]);
    }

    /**
     * Test 4: Tax Management page reflects the rate from Finance Settings.
     */
    public function test_tax_management_page_shows_rate_governed_by_finance_settings(): void
    {
        finance_settings()->set('corporate_tax_rate', 28.50);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.finance.tax.index'));
        $response->assertStatus(200);
        $response->assertSee('28.50%');
        $response->assertSee('Single Source of Truth');
        $response->assertSee('Governed by Finance Settings');
    }

    /**
     * Test 5: Non-super admin cannot update finance settings.
     */
    public function test_non_super_admin_is_forbidden_from_updating_finance_settings(): void
    {
        $response = $this->actingAs($this->adminUser)->post(route('admin.finance.settings.update'), [
            'corporate_tax_rate' => 15.00,
        ]);

        $response->assertStatus(403);
    }

    /**
     * Test 6: Updating EPF rate and penalty in settings recalculates payroll periods.
     */
    public function test_updating_epf_rate_and_penalty_recalculates_payroll_periods(): void
    {
        // 1. Post settings with 10% EPF rate and 40% penalty
        $response = $this->actingAs($this->superAdmin)->post(route('admin.finance.settings.update'), [
            'currency' => 'LKR',
            'currency_symbol' => 'Rs.',
            'fy_start_month' => 4,
            'employee_epf_rate' => 10.00,
            'employer_epf_rate' => 12.00,
            'employee_etf_rate' => 0.00,
            'employer_etf_rate' => 3.00,
            'office_reduction_penalty_percent' => 40.00,
            'default_ot_hourly_rate' => 650.00,
            'default_weekend_daily_rate' => 5000.00,
            'default_wfh_daily_allowance' => 2000.00,
            'default_overnight_hourly_rate' => 750.00,
            'corporate_tax_rate' => 28.00,
            'auto_lock_days' => 10,
        ]);

        $response->assertRedirect(route('admin.finance.settings.index'));

        $this->assertEquals(10.00, (float) finance_setting('employee_epf_rate'));
        $this->assertEquals(40.00, (float) finance_setting('office_reduction_penalty_percent'));

        // Check recalculation history logged payroll
        $this->assertDatabaseHas('period_recalculation_histories', [
            'module' => 'payroll',
            'status' => 'completed',
        ]);
    }
}
