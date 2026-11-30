<?php

namespace Tests\Feature;

use App\Models\Finance\FinanceAuditLog;
use App\Models\Finance\FinanceSetting;
use App\Models\User;
use App\Services\Finance\FinanceSettings;
use App\Services\Finance\PayrollCalculationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class FinanceAuditLogsDisplayTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        app(FinanceSettings::class)->flushCache();

        parent::tearDown();
    }

    public function test_non_super_admin_cannot_access_finance_audit_logs(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.finance.audit-logs.index'));

        $response->assertForbidden();
    }

    public function test_audit_logs_view_uses_high_contrast_dark_theme_classes_and_dynamic_currency(): void
    {
        $superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'is_super_admin' => true,
            'status' => 'active',
        ]);

        FinanceAuditLog::create([
            'user_id' => $superAdmin->id,
            'action_type' => 'payroll_calculated',
            'module' => 'payroll',
            'new_value' => [
                'month' => '2099-07',
                'employees' => 5,
                'total_net' => 658212.53,
                'total_gross' => 715448.40,
                'total_employee_epf' => 57235.87,
            ],
            'reason' => 'Calculated monthly payroll audit fixture',
            'ip_address' => '127.0.0.1',
        ]);

        FinanceSetting::set('currency', 'JPY', 'general');
        FinanceSetting::set('currency_symbol', '¥', 'general');

        $response = $this->actingAs($superAdmin)->get(route('admin.finance.audit-logs.index', ['module' => 'payroll']));

        $response->assertOk();
        $response->assertSee('¥ 658,213');
        $response->assertSee('¥ 715,448');
        $response->assertSee('¥ 57,236');
        $response->assertDontSee('Rs. 658,212.53');

        // High-contrast light & dark classes for modal and diff chips
        $response->assertSee('text-emerald-800 dark:text-emerald-300 font-bold bg-emerald-50 dark:bg-emerald-500/15', false);
        $response->assertSee('text-rose-800 dark:text-rose-300 bg-rose-50 dark:bg-rose-500/15', false);
        $response->assertSee('bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-400/30', false);
        $response->assertSee('bg-emerald-100 dark:bg-emerald-500/20 text-emerald-800 dark:text-emerald-300', false);

        // Ensure broken low-contrast light-tint modal classes were removed
        $response->assertDontSee('text-emerald-800 font-bold bg-emerald-50/30', false);
        $response->assertDontSee('bg-emerald-50/30', false);
        $response->assertDontSee('text-rose-700 bg-rose-50/30', false);
        $response->assertDontSee('bg-amber-50/60', false);
    }

    public function test_audit_log_formats_percentage_rates_without_currency_symbol_and_money_with_active_currency(): void
    {
        FinanceSetting::set('currency', 'LKR', 'general');
        FinanceSetting::set('currency_symbol', 'Rs.', 'general');

        $this->assertSame('8.0%', FinanceAuditLog::formatValue('employee_epf_rate', 8));
        $this->assertSame('30.0%', FinanceAuditLog::formatValue('corporate_tax_rate', 30));
        $this->assertSame('50.0%', FinanceAuditLog::formatValue('office_reduction_penalty_percent', 50));
        $this->assertSame('Rs. 658,212.53', FinanceAuditLog::formatValue('total_net', 658212.53));
        $this->assertSame('Rs. 5,000.00', FinanceAuditLog::formatValue('default_weekend_daily_rate', 5000));

        FinanceSetting::set('currency', 'JPY', 'general');
        FinanceSetting::set('currency_symbol', '¥', 'general');

        $this->assertSame('¥ 658,213', FinanceAuditLog::formatValue('total_net', 658212.53));
        $this->assertSame('¥ 5,000', FinanceAuditLog::formatValue('default_weekend_daily_rate', 5000));
    }

    public function test_payroll_calculation_logs_active_penalty_and_epf_rates_in_audit_reason(): void
    {
        FinanceSetting::set('office_reduction_penalty_percent', '35', 'payroll');
        FinanceSetting::set('employee_epf_rate', '10', 'payroll');

        $service = app(PayrollCalculationService::class);
        $service->calculateForMonth('2099-08', true);

        $latestAudit = FinanceAuditLog::where('action_type', 'payroll_calculated')
            ->latest('id')
            ->first();

        $this->assertNotNull($latestAudit);
        $this->assertSame(
            'Calculated monthly payroll with 35% office shortfall reduction and 10% employee EPF',
            $latestAudit->reason
        );
    }
}
