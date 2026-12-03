<?php

namespace Tests\Feature;

use App\Models\Finance\FinanceAuditLog;
use App\Models\Finance\FinanceSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class FinanceEpfEtfRuleSettingTest extends TestCase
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
                'email' => 'superadmin_epf_test_'.uniqid().'@attendance.com',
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
                'name' => 'Admin Test',
                'email' => 'admin_epf_test_'.uniqid().'@attendance.com',
                'password' => bcrypt('password'),
                'role' => 'admin',
                'is_super_admin' => false,
                'status' => 'active',
            ]);
        }
        $this->adminUser = $adminUser;
    }

    /**
     * Test 1: Super admin can view Finance Settings with the "EPF and ETF at a glance" benchmark table.
     */
    public function test_super_admin_can_view_epf_and_etf_rule_in_finance_settings(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.finance.settings.index'));

        $response->assertStatus(200);
        $response->assertSee('Statutory EPF &amp; ETF Contribution Rules', false);
        $response->assertSee('EPF and ETF at a glance');
        $response->assertSee('8%');
        $response->assertSee('12%');
        $response->assertSee('3%');
        $response->assertSee('total monthly earnings');
        $response->assertSee('employee_epf_rate');
        $response->assertSee('employer_epf_rate');
        $response->assertSee('employee_etf_rate');
        $response->assertSee('employer_etf_rate');
    }

    /**
     * Test 2: Super admin can update EPF and ETF contribution rates and settings persist in DB.
     */
    public function test_super_admin_can_update_epf_and_etf_contribution_rates(): void
    {
        $payload = [
            'currency' => 'LKR',
            'currency_symbol' => 'Rs.',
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
            'corporate_tax_rate' => 30.00,
            'auto_lock_days' => 10,
        ];

        $response = $this->actingAs($this->superAdmin)->post(route('admin.finance.settings.update'), $payload);

        $response->assertRedirect(route('admin.finance.settings.index'));

        $this->assertEquals(8.00, (float) FinanceSetting::get('employee_epf_rate'));
        $this->assertEquals(12.00, (float) FinanceSetting::get('employer_epf_rate'));
        $this->assertEquals(0.00, (float) FinanceSetting::get('employee_etf_rate'));
        $this->assertEquals(3.00, (float) FinanceSetting::get('employer_etf_rate'));

        // Verify audit log was recorded
        $log = FinanceAuditLog::where('action_type', 'finance_settings_updated')->latest()->first();
        $this->assertNotNull($log);
        $this->assertEquals('settings', $log->module);
    }

    /**
     * Test 3: Settings page binds input rates dynamically to reference table and helper labels.
     */
    public function test_settings_page_binds_input_rates_dynamically_to_table_and_labels(): void
    {
        FinanceSetting::set('employer_epf_rate', 20.00, 'payroll');
        FinanceSetting::set('employee_etf_rate', 12.00, 'payroll');

        $response = $this->actingAs($this->superAdmin)->get(route('admin.finance.settings.index'));

        $response->assertStatus(200);
        $response->assertSee('x-model="empEpf"', false);
        $response->assertSee('x-model="emprEpf"', false);
        $response->assertSee('x-model="empEtf"', false);
        $response->assertSee('x-model="emprEtf"', false);
        $response->assertSee('value="20"', false);
        $response->assertSee('value="12"', false);

        // Reset
        FinanceSetting::set('employer_epf_rate', 12.00, 'payroll');
        FinanceSetting::set('employee_etf_rate', 0.00, 'payroll');
    }

    /**
     * Test 4: Standard admin is forbidden from viewing or modifying finance settings.
     */
    public function test_standard_admin_is_forbidden_from_modifying_finance_settings(): void
    {
        $viewResponse = $this->actingAs($this->adminUser)->get(route('admin.finance.settings.index'));
        $viewResponse->assertStatus(403);

        $postResponse = $this->actingAs($this->adminUser)->post(route('admin.finance.settings.update'), [
            'currency' => 'LKR',
            'employee_epf_rate' => 8.00,
        ]);
        $postResponse->assertStatus(403);
    }
}
