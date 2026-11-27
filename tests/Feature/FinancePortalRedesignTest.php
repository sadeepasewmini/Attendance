<?php

namespace Tests\Feature;

use App\Models\Finance\FinanceAuditLog;
use App\Models\Finance\MonthlyPlStatement;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class FinancePortalRedesignTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;

    protected User $admin;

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

        $admin = User::where('email', 'admin_test@attendance.com')->first();
        if (! $admin) {
            $admin = User::create([
                'name' => 'Admin User',
                'email' => 'admin_test@attendance.com',
                'password' => bcrypt('password'),
                'role' => 'admin',
                'is_super_admin' => false,
                'status' => 'active',
            ]);
        }
        $this->admin = $admin;
    }

    public function test_finance_dashboard_renders_with_super_admin_dark_tokens_and_sidebar(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.finance.dashboard'));

        $response->assertStatus(200);

        // 1. Data-role is super_admin for dark theme tokens
        $response->assertSee('data-role="super_admin"', false);

        // 2. Section label and SUPER ADMIN badge
        $response->assertSee('Finance &amp; Accounts', false);
        $response->assertSee('SUPER ADMIN');
        $response->assertSee('Finance Portal');

        // 3. Navigation items in unified admin menu for Super Admin
        $response->assertSee('Finance Dashboard');
        $response->assertSee('Employee Salaries');
        $response->assertSee('Salary Adjustments');
        $response->assertSee('Monthly Payroll');
        $response->assertSee('EPF and ETF');
        $response->assertSee('Profit &amp; Loss (P&amp;L)', false);
        $response->assertSee('Income Management');
        $response->assertSee('Expense Management');
        $response->assertSee('Finance Categories');
        $response->assertSee('Tax Management');
        $response->assertSee('Financial Reports');
        $response->assertSee('Finance Settings');
        $response->assertSee('Finance Audit Logs');

        // Verify there is NO separate "Back to admin" button; top Dashboard returns to operations
        $response->assertDontSee('Back to admin');
    }

    public function test_standard_admin_cannot_see_finance_menu_section(): void
    {
        $admin = User::find(1044);
        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertDontSee('Finance &amp; Accounts', false);
        $response->assertDontSee('SUPER ADMIN');
        $response->assertDontSee('Finance Portal');
    }

    public function test_finance_dashboard_displays_payroll_run_card_with_stepper_and_three_figures(): void
    {
        $now = Carbon::now();
        $expectedPayrollTitle = $now->format('F Y').' payroll';

        $response = $this->actingAs($this->superAdmin)->get(route('admin.finance.dashboard'));

        $response->assertStatus(200);

        // Title format
        $response->assertSee('Finance Dashboard');
        $response->assertSee($expectedPayrollTitle);

        // Stepper labels
        $response->assertSee('Generated');
        $response->assertSee('Awaiting approval');
        $response->assertSee('Paid');

        // Three figures in LKR
        $response->assertSee('Gross pay');
        $response->assertSee('Deductions');
        $response->assertSee('Net payable');
        $response->assertSee('LKR');

        // Exact pre-approval condition text
        $response->assertSee('Before you approve: attendance is final, adjustments are reviewed, and EPF and ETF are calculated.');
        $response->assertSee("You'll be asked to confirm first.", false);
    }

    public function test_finance_dashboard_displays_chart_and_due_this_month(): void
    {
        // Add sample audit log
        FinanceAuditLog::create([
            'user_id' => $this->superAdmin->id,
            'action_type' => 'payroll_approved',
            'module' => 'payroll',
            'reason' => 'Executive monthly signoff',
            'ip_address' => '127.0.0.1',
        ]);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.finance.dashboard'));

        $response->assertStatus(200);

        // Grouped bar chart canvas and accessible legend
        $response->assertSee('incomeExpensesBarChart');
        $response->assertSee('Income and expenses, last 6 months');
        $response->assertSee('[▲ Inflow]', false);
        $response->assertSee('[▼ Cost]', false);

        // Due this month panel - exactly 4 statutory rows
        $response->assertSee('Due this month');
        $response->assertSee('EPF employee 8%');
        $response->assertSee('EPF employer 12%');
        $response->assertSee('Paid by the company, not taken from pay');
        $response->assertSee('ETF employer 3%');
        $response->assertSee('Employer only, employees pay nothing');
        $response->assertSee('Income tax withheld');

        // Explanatory rule note
        $response->assertSee('Only employee EPF and tax reduce net pay. Employer EPF and ETF are company costs and belong in P&amp;L expenses.', false);

        // Recent changes
        $response->assertSee('Recent changes');
        $response->assertSee('Executive monthly signoff');
    }

    public function test_pnl_page_shows_locked_chip_when_statement_is_locked(): void
    {
        $statement = MonthlyPlStatement::where('status', 'finalized')->first();
        if (! $statement) {
            $statement = MonthlyPlStatement::create([
                'year' => 2026,
                'month' => 1,
                'status' => 'finalized',
                'currency_code' => 'LKR',
                'total_income' => 500000.00,
                'total_expenses' => 300000.00,
                'net_profit' => 200000.00,
                'tax_expense' => 60000.00,
                'net_earnings' => 140000.00,
                'finalized_at' => now(),
                'finalized_by' => $this->superAdmin->id,
            ]);
        }

        $response = $this->actingAs($this->superAdmin)->get(route('admin.finance.pnl.index', [
            'year' => $statement->year,
            'month' => $statement->month,
        ]));

        $response->assertStatus(200);
        $response->assertSee('Locked');
    }
}
