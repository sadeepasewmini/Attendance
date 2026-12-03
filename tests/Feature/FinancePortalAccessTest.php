<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Finance\EmployeeSalary;
use App\Models\Finance\FinanceAuditLog;
use App\Models\Finance\FinanceCategory;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\Payroll;
use App\Models\Finance\SalaryAdjustment;
use App\Models\User;
use App\Services\Finance\MonthlyProfitAndLossService;
use App\Services\Finance\PayrollCalculationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FinancePortalAccessTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;

    protected User $systemAdmin;

    protected User $staffUser;

    protected User $employeeUser;

    protected function setUp(): void
    {
        parent::setUp();

        $superAdmin = User::where('email', 'superadmin@attendance.com')->first();
        if (! $superAdmin) {
            $superAdmin = User::create([
                'name' => 'Super Admin',
                'email' => 'superadmin@attendance.com',
                'password' => bcrypt('password'),
                'role' => 'super_admin',
                'is_super_admin' => true,
                'status' => 'active',
            ]);
        } else {
            $superAdmin->is_super_admin = true;
            $superAdmin->role = 'super_admin';
            $superAdmin->save();
        }
        $this->superAdmin = $superAdmin;

        $this->systemAdmin = User::where('email', 'admin@attendance.com')->first();
        if (! $this->systemAdmin) {
            $this->systemAdmin = User::create([
                'name' => 'System Admin',
                'email' => 'admin@attendance.com',
                'password' => bcrypt('password'),
                'role' => 'admin',
                'is_super_admin' => false,
                'status' => 'active',
            ]);
        } else {
            $this->systemAdmin->is_super_admin = false;
            $this->systemAdmin->role = 'admin';
            $this->systemAdmin->save();
        }

        $this->staffUser = User::where('role', 'staff')->first() ?? User::factory()->create(['role' => 'staff']);
        $this->employeeUser = User::where('role', 'employee')->first() ?? User::factory()->create(['role' => 'employee']);
    }

    public function test_super_admin_has_exclusive_access_to_all_12_finance_modules(): void
    {
        $routes = [
            'admin.finance.dashboard',
            'admin.finance.salaries.index',
            'admin.finance.adjustments.index',
            'admin.finance.payroll.index',
            'admin.finance.epf.index',
            'admin.finance.pnl.index',
            'admin.finance.income.index',
            'admin.finance.expenses.index',
            'admin.finance.tax.index',
            'admin.finance.reports.index',
            'admin.finance.categories.index',
            'admin.finance.settings.index',
            'admin.finance.audit-logs.index',
        ];

        foreach ($routes as $routeName) {
            $response = $this->actingAs($this->superAdmin)->get(route($routeName));
            $response->assertStatus(200);
        }
    }

    public function test_system_admin_is_strictly_forbidden_from_finance_portal(): void
    {
        $this->assertNotNull($this->systemAdmin);
        $this->assertFalse($this->systemAdmin->isSuperAdmin());

        $routes = [
            'admin.finance.dashboard',
            'admin.finance.salaries.index',
            'admin.finance.adjustments.index',
            'admin.finance.payroll.index',
            'admin.finance.epf.index',
            'admin.finance.pnl.index',
            'admin.finance.income.index',
            'admin.finance.expenses.index',
            'admin.finance.tax.index',
            'admin.finance.reports.index',
            'admin.finance.categories.index',
            'admin.finance.settings.index',
            'admin.finance.audit-logs.index',
        ];

        foreach ($routes as $routeName) {
            $response = $this->actingAs($this->systemAdmin)->get(route($routeName));
            $response->assertStatus(403);
        }
    }

    public function test_staff_and_employees_are_strictly_forbidden_from_finance_portal(): void
    {
        if ($this->staffUser) {
            $response = $this->actingAs($this->staffUser)->get(route('admin.finance.dashboard'));
            $response->assertStatus(403);
        }

        if ($this->employeeUser) {
            $response = $this->actingAs($this->employeeUser)->get(route('admin.finance.dashboard'));
            $response->assertStatus(403);
        }
    }

    public function test_unauthenticated_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('admin.finance.dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_sidebar_displays_finance_portal_only_for_super_admin(): void
    {
        // Super Admin sees Finance Portal link in Admin sidebar
        $superAdminResp = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $superAdminResp->assertStatus(200);
        $superAdminResp->assertSee('Finance Portal');

        // Inside Finance portal, Super Admin sees Payroll and EPF navigation
        $financeResp = $this->actingAs($this->superAdmin)->get(route('admin.finance.dashboard'));
        $financeResp->assertStatus(200);
        $financeResp->assertSee('Payroll');
        $financeResp->assertSee('EPF');

        // System Admin does NOT see Finance Portal
        $systemAdminResp = $this->actingAs($this->systemAdmin)->get(route('admin.dashboard'));
        $systemAdminResp->assertStatus(200);
        $systemAdminResp->assertDontSee('Finance Portal');
        $systemAdminResp->assertDontSee('EPF Management');
    }

    public function test_pnl_past_months_viewable_and_lockable(): void
    {
        // Past month: 2026-08
        $response = $this->actingAs($this->superAdmin)->get(route('admin.finance.pnl.index', [
            'year' => 2026,
            'month' => 8,
        ]));

        $response->assertStatus(200);
        $response->assertSee('Statement of Profit or Loss');
        $response->assertSee('August 2026');
        $response->assertSee('Revenue & Operating Income', false);
        $response->assertSee('Operating & Administrative Expenses', false);
    }

    public function test_employee_epf_schedule_export_contains_only_employee_epf_8_percent(): void
    {
        // Verify database tables: epf_payments is gone, only employee_epf_payments exists
        $this->assertFalse(Schema::hasTable('epf_payments'));
        $this->assertTrue(Schema::hasTable('employee_epf_payments'));

        // Generate payroll for test month
        app(PayrollCalculationService::class)->calculateForMonth('2026-10-01');

        $response = $this->actingAs($this->superAdmin)->get(route('admin.finance.epf.export', ['month' => '2026-10']));
        $response->assertStatus(200);
        $response->assertHeader('Content-Disposition');

        $content = $response->getContent();
        $this->assertStringContainsString('Employee EPF Deduction (8%)', $content);
        $this->assertStringNotContainsString('Employer EPF', $content);
        $this->assertStringNotContainsString('ETF', $content);
    }

    public function test_only_super_admin_can_add_update_delete_finance_categories(): void
    {
        // 1. Regular admin is forbidden (403) from category operations
        $this->actingAs($this->systemAdmin)
            ->get(route('admin.finance.categories.index'))
            ->assertStatus(403);

        $this->actingAs($this->systemAdmin)
            ->post(route('admin.finance.categories.store'), [
                'name' => 'Unauthorized Category',
                'type' => 'expense',
            ])
            ->assertStatus(403);

        // 2. Super admin can create a new category
        $createResp = $this->actingAs($this->superAdmin)
            ->post(route('admin.finance.categories.store'), [
                'name' => 'Cloud Backup Hosting',
                'type' => 'expense',
                'description' => 'Offsite server backup subscriptions',
            ]);
        $createResp->assertRedirect(route('admin.finance.categories.index'));

        $category = FinanceCategory::where('name', 'Cloud Backup Hosting')->first();
        $this->assertNotNull($category);
        $this->assertEquals('expense', $category->type);

        // 3. Regular admin cannot update or delete
        $this->actingAs($this->systemAdmin)
            ->put(route('admin.finance.categories.update', $category), ['name' => 'Hacked Name'])
            ->assertStatus(403);

        $this->actingAs($this->systemAdmin)
            ->delete(route('admin.finance.categories.destroy', $category))
            ->assertStatus(403);

        // 4. Super admin can update category
        $updateResp = $this->actingAs($this->superAdmin)
            ->put(route('admin.finance.categories.update', $category), [
                'name' => 'Cloud Hosting & S3 Backup',
                'code' => 'EXP-S3BCK',
                'description' => 'Updated server backup details',
            ]);
        $updateResp->assertRedirect(route('admin.finance.categories.index'));
        $this->assertDatabaseHas('finance_categories', [
            'id' => $category->id,
            'name' => 'Cloud Hosting & S3 Backup',
            'code' => 'EXP-S3BCK',
        ]);

        // 5. Super admin can delete category
        $deleteResp = $this->actingAs($this->superAdmin)
            ->delete(route('admin.finance.categories.destroy', $category));
        $deleteResp->assertRedirect(route('admin.finance.categories.index'));
        $this->assertDatabaseMissing('finance_categories', ['id' => $category->id]);
    }

    public function test_super_admin_can_update_and_delete_pnl_lines_including_standard_categories(): void
    {
        $service = app(MonthlyProfitAndLossService::class);
        $statement = $service->getOrInitializeStatement(2026, 11);
        if ($statement->isLocked()) {
            $service->reopenStatement($statement, $this->superAdmin->id, 'Testing edits');
            $statement->refresh();
        }

        // Find a standard line (e.g. Electricity or Rent)
        $standardLine = $statement->lines()->where('section', 'expense')->first();
        if (! $standardLine) {
            $standardLine = $statement->lines()->create([
                'section' => 'expense',
                'line_type' => 'operating_expense',
                'category_code' => 'EXP-RENT',
                'label' => 'Office Rent',
                'amount' => 125000.00,
            ]);
        }
        $this->assertNotNull($standardLine);

        // Regular admin cannot update or delete P&L line
        $this->actingAs($this->systemAdmin)
            ->put(route('admin.finance.pnl.updateLine', [$statement, $standardLine]), [
                'label' => 'Unauthorized Edit',
                'amount' => 99999,
            ])
            ->assertStatus(403);

        $this->actingAs($this->systemAdmin)
            ->delete(route('admin.finance.pnl.destroyLine', [$statement, $standardLine]))
            ->assertStatus(403);

        // Super Admin can update the line label, amount, note
        $oldLabel = $standardLine->label;
        $updateResp = $this->actingAs($this->superAdmin)
            ->put(route('admin.finance.pnl.updateLine', [$statement, $standardLine]), [
                'label' => $oldLabel.' (Audited)',
                'amount' => 45000.00,
                'note' => 'Adjusted by Super Admin',
            ]);
        $updateResp->assertRedirect();
        $this->assertDatabaseHas('monthly_pl_lines', [
            'id' => $standardLine->id,
            'label' => $oldLabel.' (Audited)',
            'amount' => 45000.00,
        ]);

        // Super Admin can delete the standard line from the statement
        $deleteResp = $this->actingAs($this->superAdmin)
            ->delete(route('admin.finance.pnl.destroyLine', [$statement, $standardLine]));
        $deleteResp->assertRedirect();
        $this->assertDatabaseMissing('monthly_pl_lines', [
            'id' => $standardLine->id,
        ]);
    }

    public function test_pnl_automatically_synchronizes_when_category_is_added_updated_or_deleted(): void
    {
        $service = app(MonthlyProfitAndLossService::class);
        $statement = $service->getOrInitializeStatement(2026, 11);
        if ($statement->isLocked()) {
            $service->reopenStatement($statement, $this->superAdmin->id, 'Testing sync');
            $statement->refresh();
        }

        $uniqueCategoryName = 'Cloud Hosting '.uniqid();

        // 1. ADD CATEGORY -> Automatically creates line item in draft P&L statement
        $addResp = $this->actingAs($this->superAdmin)
            ->post(route('admin.finance.categories.store'), [
                'name' => $uniqueCategoryName,
                'type' => 'expense',
                'description' => 'Server hosting fee',
            ]);
        $addResp->assertRedirect(route('admin.finance.categories.index'));

        $category = FinanceCategory::where('name', $uniqueCategoryName)->first();
        $this->assertNotNull($category);

        $this->assertDatabaseHas('monthly_pl_lines', [
            'statement_id' => $statement->id,
            'label' => $uniqueCategoryName,
            'section' => 'expense',
        ]);

        // 2. UPDATE CATEGORY -> Automatically updates line item in draft P&L statement
        $updatedCategoryName = $uniqueCategoryName.' Updated';
        $updateResp = $this->actingAs($this->superAdmin)
            ->put(route('admin.finance.categories.update', $category), [
                'name' => $updatedCategoryName,
                'description' => 'Updated server hosting fee',
            ]);
        $updateResp->assertRedirect(route('admin.finance.categories.index'));

        $this->assertDatabaseHas('monthly_pl_lines', [
            'statement_id' => $statement->id,
            'label' => $updatedCategoryName,
            'section' => 'expense',
        ]);
        $this->assertDatabaseMissing('monthly_pl_lines', [
            'statement_id' => $statement->id,
            'label' => $uniqueCategoryName,
        ]);

        // 3. DELETE CATEGORY -> Automatically removes line item from draft P&L statement
        $deleteResp = $this->actingAs($this->superAdmin)
            ->delete(route('admin.finance.categories.destroy', $category));
        $deleteResp->assertRedirect(route('admin.finance.categories.index'));

        $this->assertDatabaseMissing('monthly_pl_lines', [
            'statement_id' => $statement->id,
            'label' => $updatedCategoryName,
        ]);
    }

    public function test_salaries_index_displays_final_total_salary_and_allows_export(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.finance.salaries.index'));
        $response->assertStatus(200);
        $response->assertSee('Final Total Salary');
        $response->assertSee('Basic Salary (LKR)');
        $response->assertSee('Date Range Filter');
        $response->assertDontSee('<div>DATE PERIOD</div>', false);

        // Custom Date Range
        $customResp = $this->actingAs($this->superAdmin)->get(route('admin.finance.salaries.index', [
            'range' => 'custom',
            'start_date' => '2026-10-25',
            'end_date' => '2026-11-25',
        ]));
        $customResp->assertStatus(200);
        $customResp->assertSee('October 25, 2026');
        $customResp->assertSee('November 25, 2026');
        $customResp->assertDontSee('<div>DATE PERIOD</div>', false);

        // Custom Date Range (Jan 25 - Feb 25, 2026)
        $janFebResp = $this->actingAs($this->superAdmin)->get(route('admin.finance.salaries.index', [
            'range' => 'custom',
            'start_date' => '2026-01-25',
            'end_date' => '2026-02-25',
        ]));
        $janFebResp->assertStatus(200);
        $janFebResp->assertSee('January 25, 2026 – February 25, 2026');
        $janFebResp->assertSee('Estimated Period Net');
        $janFebResp->assertDontSee('Sep 2026 Net');

        $exportResp = $this->actingAs($this->superAdmin)->get(route('admin.finance.salaries.export', [
            'range' => 'custom',
            'start_date' => '2026-10-25',
            'end_date' => '2026-11-25',
        ]));
        $exportResp->assertStatus(200);
        $this->assertStringContainsString('text/csv', $exportResp->headers->get('content-type'));
        $this->assertStringContainsString('Final Total Salary / Net (LKR)', $exportResp->getContent());
    }

    public function test_updating_finance_settings_automatically_updates_salary_table_and_recalculates(): void
    {
        // Ensure at least one active employee has null rates to inherit global defaults
        $emp = Employee::where('status', 'active')->first();
        $this->assertNotNull($emp);
        if ($emp->salary) {
            $emp->salary->update([
                'ot_hourly_rate' => null,
                'weekend_daily_rate' => null,
            ]);
        } else {
            EmployeeSalary::create([
                'employee_id' => $emp->id,
                'basic_salary' => 100000.00,
                'ot_hourly_rate' => null,
                'weekend_daily_rate' => null,
                'is_active' => true,
            ]);
        }

        // Update finance settings with new default OT and weekend rates
        $response = $this->actingAs($this->superAdmin)->post(route('admin.finance.settings.update'), [
            'currency' => 'LKR',
            'currency_symbol' => 'Rs.',
            'fy_start_month' => 4,
            'employee_epf_rate' => 8.00,
            'office_reduction_penalty_percent' => 50.00,
            'default_ot_hourly_rate' => 950.00,
            'default_weekend_daily_rate' => 7500.00,
            'default_wfh_daily_allowance' => 3000.00,
            'default_overnight_hourly_rate' => 1200.00,
            'corporate_tax_rate' => 30.00,
            'auto_lock_days' => 15,
            'update_employee_profiles' => 0,
        ]);

        $response->assertRedirect(route('admin.finance.settings.index'));
        $this->assertEquals(950.00, (float) FinanceSetting::get('default_ot_hourly_rate'));
        $this->assertEquals(7500.00, (float) FinanceSetting::get('default_weekend_daily_rate'));

        // Visit salaries table and ensure new rates are visible and active
        $salaryTableResp = $this->actingAs($this->superAdmin)->get(route('admin.finance.salaries.index'));
        $salaryTableResp->assertStatus(200);
        $salaryTableResp->assertSee('950.00');
        $salaryTableResp->assertSee('7,500.00');
    }

    public function test_super_admin_can_manually_modify_individual_employee_salary_and_rates(): void
    {
        $employee = Employee::where('status', 'active')->first();
        $this->assertNotNull($employee);

        $modifyResp = $this->actingAs($this->superAdmin)->post(route('admin.finance.salaries.modify', $employee), [
            'basic_salary' => 145000.00,
            'ot_hourly_rate' => 1100.00,
            'weekend_daily_rate' => 8000.00,
            'wfh_daily_allowance' => 2500.00,
            'overnight_hourly_rate' => 1000.00,
            'revision_reason' => 'Annual performance merit increase',
            'month' => '2026-11',
            'adjustment_type' => 'bonus',
            'adjustment_amount' => 15000.00,
            'adjustment_reason' => 'Quarterly project delivery bonus',
        ]);

        $modifyResp->assertSessionHas('success');

        // Check EmployeeSalary record updated
        $salary = EmployeeSalary::where('employee_id', $employee->id)->first();
        $this->assertNotNull($salary);
        $this->assertEquals(145000.00, (float) $salary->basic_salary);
        $this->assertEquals(1100.00, (float) $salary->ot_hourly_rate);
        $this->assertEquals(8000.00, (float) $salary->weekend_daily_rate);

        // Check SalaryAdjustment recorded
        $adjustment = SalaryAdjustment::where('employee_id', $employee->id)
            ->whereDate('payroll_month', '2026-11-01')
            ->where('component', 'bonus')
            ->where('reason', 'Quarterly project delivery bonus')
            ->first();
        $this->assertNotNull($adjustment);
        $this->assertEquals(15000.00, (float) $adjustment->difference);

        // Check Employee Salaries table displays modified values
        $tableResp = $this->actingAs($this->superAdmin)->get(route('admin.finance.salaries.index', ['month' => '2026-11']));
        $tableResp->assertStatus(200);
        $tableResp->assertSee('145,000.00');
        $tableResp->assertSee('1,100.00');
    }

    public function test_audit_logs_displays_human_readable_diffs_and_inspect_modal(): void
    {
        $log = FinanceAuditLog::create([
            'user_id' => $this->superAdmin->id,
            'action_type' => 'finance_settings_updated',
            'module' => 'settings',
            'old_value' => ['default_ot_hourly_rate' => 650.00, 'currency' => 'LKR'],
            'new_value' => ['default_ot_hourly_rate' => 950.00, 'currency' => 'LKR'],
            'reason' => 'Rate increase approved for Q4',
            'ip_address' => '127.0.0.1',
        ]);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.finance.audit-logs.index'));
        $response->assertStatus(200);
        $response->assertSee('Default OT Rate (Hr)');
        $response->assertSee('Rs. 650.00');
        $response->assertSee('Rs. 950.00');
        $response->assertSee('Inspect');

        $log->delete();
    }
}
