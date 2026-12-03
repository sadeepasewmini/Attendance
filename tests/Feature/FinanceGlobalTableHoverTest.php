<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class FinanceGlobalTableHoverTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;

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
    }

    public function test_theme_tokens_contain_global_dark_table_hover_architecture(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.finance.salaries.index'));

        $response->assertStatus(200);

        // 1. Root cause fix: dark-blue/teal hover background #203E4D
        $response->assertSee('#203E4D', false);
        $response->assertSee('[data-role="super_admin"] table tbody tr:not(.no-hover):hover', false);

        // 2. High contrast text colors on hover: White primary, soft blue-gray secondary
        $response->assertSee('color: #FFFFFF !important;', false);
        $response->assertSee('color: #A9C4D5 !important;', false);

        // 3. Smooth transition timing
        $response->assertSee('180ms ease-in-out', false);

        // 4. Semantic financial colors preservation
        $response->assertSee('#34D399', false); // Emerald for net/payable
        $response->assertSee('#F87171', false); // Rose for deductions/shortfall
        $response->assertSee('#FCD34D', false); // Amber for warnings/penalties

        // 5. Responsive / Touch device safety
        $response->assertSee('@media (hover: none)', false);
    }

    public function test_monthly_payroll_recent_payroll_periods_table_has_global_hover_fix(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.finance.payroll.index'));

        $response->assertStatus(200);
        $response->assertSee('Recent Payroll Periods');
        $response->assertSee('data-role="super_admin"', false);
        $response->assertSee('#203E4D', false);
    }

    public function test_employee_salaries_table_has_global_hover_fix(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.finance.salaries.index'));

        $response->assertStatus(200);
        $response->assertSee('Employee Salaries');
        $response->assertSee('data-role="super_admin"', false);
        $response->assertSee('#203E4D', false);
        $response->assertSee('col-final-salary', false);
    }

    public function test_all_finance_portal_table_pages_render_with_dark_tokens_and_global_hover(): void
    {
        $routes = [
            'admin.finance.salaries.index',
            'admin.finance.payroll.index',
            'admin.finance.adjustments.index',
            'admin.finance.income.index',
            'admin.finance.expenses.index',
            'admin.finance.pnl.index',
            'admin.finance.epf.index',
            'admin.finance.categories.index',
            'admin.finance.tax.index',
            'admin.finance.audit-logs.index',
            'admin.finance.settings.index',
            'admin.finance.reports.index',
        ];

        foreach ($routes as $routeName) {
            $response = $this->actingAs($this->superAdmin)->get(route($routeName));

            $this->assertEquals(
                200,
                $response->status(),
                "Route [{$routeName}] failed to return HTTP 200"
            );

            $response->assertSee('data-role="super_admin"', false);
            $response->assertSee('#203E4D', false);
            $response->assertSee('color: #A9C4D5 !important;', false);
            $response->assertSee('color: #FFFFFF !important;', false);
        }
    }
}
