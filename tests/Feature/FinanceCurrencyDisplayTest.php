<?php

namespace Tests\Feature;

use App\Models\Finance\FinanceAuditLog;
use App\Models\Finance\FinanceCategory;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\FinanceTransaction;
use App\Models\Finance\MonthlyPlStatement;
use App\Models\Finance\Payroll;
use App\Models\User;
use App\Services\Finance\FinanceSettings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FinanceCurrencyDisplayTest extends TestCase
{
    use DatabaseTransactions;

    protected string $originalCurrency = 'LKR';

    protected string $originalSymbol = 'Rs.';

    /** @var array<int, int> */
    protected array $createdUserIds = [];

    /** @var array<int, int> */
    protected array $createdCategoryIds = [];

    /** @var array<int, int> */
    protected array $createdTransactionIds = [];

    /** @var array<int, int> */
    protected array $createdPayrollIds = [];

    protected int $maxAuditLogIdBefore = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalCurrency = (string) FinanceSetting::get('currency', 'LKR');
        $this->originalSymbol = (string) FinanceSetting::get('currency_symbol', 'Rs.');
        $this->maxAuditLogIdBefore = (int) (FinanceAuditLog::max('id') ?? 0);
    }

    protected function tearDown(): void
    {
        if (! empty($this->createdTransactionIds)) {
            FinanceTransaction::whereIn('id', $this->createdTransactionIds)->delete();
        }

        if (! empty($this->createdPayrollIds)) {
            Payroll::whereIn('id', $this->createdPayrollIds)->delete();
        }

        if (! empty($this->createdCategoryIds)) {
            FinanceCategory::whereIn('id', $this->createdCategoryIds)->delete();
        }

        MonthlyPlStatement::where('year', 2099)->each(function (MonthlyPlStatement $statement): void {
            $statement->lines()->delete();
            $statement->delete();
        });

        FinanceAuditLog::where('id', '>', $this->maxAuditLogIdBefore)->delete();

        if (! empty($this->createdUserIds)) {
            User::whereIn('id', $this->createdUserIds)->delete();
        }

        FinanceSetting::set('currency', $this->originalCurrency, 'general');
        FinanceSetting::set('currency_symbol', $this->originalSymbol, 'general');
        app(FinanceSettings::class)->flushCache();

        parent::tearDown();
    }

    public function test_currency_helpers_format_zero_decimal_and_standard_currencies_and_cache_in_memory(): void
    {
        FinanceSetting::set('currency', 'LKR', 'general');
        FinanceSetting::set('currency_symbol', 'Rs.', 'general');

        $this->assertSame('LKR', finance_currency_code());
        $this->assertSame('Rs.', finance_currency_symbol());
        $this->assertSame(2, finance_currency_decimals());
        $this->assertSame('Rs. 1,500.00', finance_money(1500));
        $this->assertSame('1,500.50', finance_money(1500.5, showSymbol: false));
        $this->assertSame('1500.00', finance_money_raw(1500));
        $this->assertSame('Rs. 1,500.00', money(1500));

        FinanceSetting::set('currency', 'JPY', 'general');
        FinanceSetting::set('currency_symbol', '¥', 'general');

        $this->assertSame('JPY', finance_currency_code());
        $this->assertSame('¥', finance_currency_symbol());
        $this->assertSame(0, finance_currency_decimals());
        $this->assertSame('¥ 1,500', finance_money(1500));
        $this->assertSame('¥ 1,500', finance_money(1500.00, 2));
        $this->assertSame('1,500', finance_money(1500, showSymbol: false));
        $this->assertSame('1500', finance_money_raw(1500));
        $this->assertSame('¥ 1,500', money(1500));

        // Repeated per-row formatting calls must not re-query finance_settings.
        DB::flushQueryLog();
        DB::enableQueryLog();
        for ($i = 0; $i < 25; $i++) {
            finance_money(1000 + $i);
            finance_currency_code();
        }
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertCount(0, $queries);

        foreach (['KRW' => '₩', 'VND' => '₫'] as $code => $symbol) {
            FinanceSetting::set('currency', $code, 'general');
            FinanceSetting::set('currency_symbol', $symbol, 'general');

            $this->assertSame(0, finance_currency_decimals());
            $this->assertSame($symbol.' 25,000', finance_money(25000));
            $this->assertSame('25000', finance_money_raw(25000));
        }
    }

    public function test_saving_currency_change_on_settings_shows_non_conversion_warning(): void
    {
        FinanceSetting::set('currency', 'LKR', 'general');
        FinanceSetting::set('currency_symbol', 'Rs.', 'general');

        $superAdmin = $this->createSuperAdmin();

        $payload = [
            'currency' => 'JPY',
            'currency_symbol' => '¥',
            'fy_start_month' => finance_setting('fy_start_month', 4),
            'auto_lock_days' => finance_setting('auto_lock_days', 10),
            'office_reduction_penalty_percent' => finance_setting('office_reduction_penalty_percent', 50.00),
            'default_ot_hourly_rate' => finance_setting('default_ot_hourly_rate', 650.00),
            'default_weekend_daily_rate' => finance_setting('default_weekend_daily_rate', 5000.00),
            'default_wfh_daily_allowance' => finance_setting('default_wfh_daily_allowance', 2000.00),
            'default_overnight_hourly_rate' => finance_setting('default_overnight_hourly_rate', 750.00),
            'employee_epf_rate' => finance_setting('employee_epf_rate', 8.00),
            'employer_epf_rate' => finance_setting('employer_epf_rate', 12.00),
            'employee_etf_rate' => finance_setting('employee_etf_rate', 0.00),
            'employer_etf_rate' => finance_setting('employer_etf_rate', 3.00),
            'corporate_tax_rate' => finance_setting('corporate_tax_rate', 30.00),
        ];

        $response = $this->actingAs($superAdmin)
            ->followingRedirects()
            ->post(route('admin.finance.settings.update'), $payload);

        $response->assertOk();
        $response->assertSee('Changing currency only changes the label. Existing amounts are NOT converted.');
    }

    public function test_finance_pages_render_jpy_zero_decimals_without_rs_or_lkr(): void
    {
        FinanceSetting::set('currency', 'JPY', 'general');
        FinanceSetting::set('currency_symbol', '¥', 'general');

        $superAdmin = $this->createSuperAdmin();
        $fixture = $this->createPeriodFixture($superAdmin, '2099-05');

        $incomeResponse = $this->actingAs($superAdmin)->get(route('admin.finance.income.index', ['month' => '2099-05']));
        $incomeResponse->assertOk();
        $incomeResponse->assertSee('¥ 12,500');
        $incomeResponse->assertSee('Amount (JPY)');
        $incomeResponse->assertDontSee('Rs.');
        $incomeResponse->assertDontSee('LKR');

        $expensesResponse = $this->actingAs($superAdmin)->get(route('admin.finance.expenses.index', ['month' => '2099-05']));
        $expensesResponse->assertOk();
        $expensesResponse->assertSee('¥ 4,500');
        $expensesResponse->assertSee('Amount (JPY)');
        $expensesResponse->assertDontSee('Rs.');
        $expensesResponse->assertDontSee('LKR');

        $dashboardResponse = $this->actingAs($superAdmin)->get(route('admin.finance.dashboard', ['year' => 2099, 'month' => 5]));
        $dashboardResponse->assertOk();
        $dashboardResponse->assertSee('JPY');
        $dashboardResponse->assertSee('185,000');
        $dashboardResponse->assertSee('170,200');
        $dashboardResponse->assertSee('¥ 14,800');
        $dashboardResponse->assertDontSee('Rs.');
        $dashboardResponse->assertDontSee('LKR');

        $payrollIndexResponse = $this->actingAs($superAdmin)->get(route('admin.finance.payroll.index', ['month' => '2099-05']));
        $payrollIndexResponse->assertOk();
        $payrollIndexResponse->assertSee('¥ 185,000');
        $payrollIndexResponse->assertSee('¥ 170,200');
        $payrollIndexResponse->assertSee('Gross Total (JPY)');
        $payrollIndexResponse->assertDontSee('Rs.');
        $payrollIndexResponse->assertDontSee('LKR');

        $payrollShowResponse = $this->actingAs($superAdmin)->get(route('admin.finance.payroll.show', $fixture['payroll']));
        $payrollShowResponse->assertOk();
        $payrollShowResponse->assertSee('¥ 170,200');
        $payrollShowResponse->assertSee('JPY 170,200');
        $payrollShowResponse->assertDontSee('Rs.');
        $payrollShowResponse->assertDontSee('LKR');

        $epfResponse = $this->actingAs($superAdmin)->get(route('admin.finance.epf.index', ['month' => '2099-05']));
        $epfResponse->assertOk();
        $epfResponse->assertSee('Monthly Earnings (JPY)');
        $epfResponse->assertSee('¥ 14,800');
        $epfResponse->assertDontSee('Rs.');
        $epfResponse->assertDontSee('LKR');

        $pnlResponse = $this->actingAs($superAdmin)->get(route('admin.finance.pnl.index', ['year' => 2099, 'month' => 5]));
        $pnlResponse->assertOk();
        $pnlResponse->assertSee('Amount (JPY)');
        $pnlResponse->assertDontSee('Rs.');
        $pnlResponse->assertDontSee('LKR');

        $epfExportResponse = $this->actingAs($superAdmin)->get(route('admin.finance.epf.export', ['month' => '2099-05']));
        $epfExportResponse->assertOk();
        $this->assertStringContainsString('Gross Earnings (JPY)', $epfExportResponse->getContent());
        $this->assertStringContainsString('185000', $epfExportResponse->getContent());
        $this->assertStringNotContainsString('LKR', $epfExportResponse->getContent());
        $this->assertStringNotContainsString('Rs.', $epfExportResponse->getContent());
    }

    public function test_finance_pages_render_lkr_two_decimals_without_yen_or_jpy(): void
    {
        FinanceSetting::set('currency', 'LKR', 'general');
        FinanceSetting::set('currency_symbol', 'Rs.', 'general');

        $superAdmin = $this->createSuperAdmin();
        $this->createPeriodFixture($superAdmin, '2099-06');

        $incomeResponse = $this->actingAs($superAdmin)->get(route('admin.finance.income.index', ['month' => '2099-06']));
        $incomeResponse->assertOk();
        $incomeResponse->assertSee('Rs. 12,500.00');
        $incomeResponse->assertSee('Amount (LKR)');
        $incomeResponse->assertDontSee('¥');
        $incomeResponse->assertDontSee('JPY');

        $expensesResponse = $this->actingAs($superAdmin)->get(route('admin.finance.expenses.index', ['month' => '2099-06']));
        $expensesResponse->assertOk();
        $expensesResponse->assertSee('Rs. 4,500.00');
        $expensesResponse->assertSee('Amount (LKR)');
        $expensesResponse->assertDontSee('¥');
        $expensesResponse->assertDontSee('JPY');

        $dashboardResponse = $this->actingAs($superAdmin)->get(route('admin.finance.dashboard', ['year' => 2099, 'month' => 6]));
        $dashboardResponse->assertOk();
        $dashboardResponse->assertSee('LKR');
        $dashboardResponse->assertSee('185,000.00');
        $dashboardResponse->assertSee('170,200.00');
        $dashboardResponse->assertSee('Rs. 14,800.00');
        $dashboardResponse->assertDontSee('¥');
        $dashboardResponse->assertDontSee('JPY');

        $payrollResponse = $this->actingAs($superAdmin)->get(route('admin.finance.payroll.index', ['month' => '2099-06']));
        $payrollResponse->assertOk();
        $payrollResponse->assertSee('Rs. 185,000.00');
        $payrollResponse->assertSee('Rs. 170,200.00');
        $payrollResponse->assertSee('Gross Total (LKR)');
        $payrollResponse->assertDontSee('¥');
        $payrollResponse->assertDontSee('JPY');
    }

    protected function createSuperAdmin(): User
    {
        $user = User::factory()->create([
            'role' => 'super_admin',
            'status' => 'active',
        ]);
        $this->createdUserIds[] = $user->id;

        return $user;
    }

    /**
     * @return array{payroll: Payroll, income_category: FinanceCategory, expense_category: FinanceCategory}
     */
    protected function createPeriodFixture(User $creator, string $month): array
    {
        Payroll::where('payroll_month', $month.'-01')->delete();

        $incomeCategory = FinanceCategory::create([
            'name' => 'Test Sales '.uniqid(),
            'type' => 'income',
            'code' => 'TINC-'.random_int(100, 999),
            'is_system' => false,
        ]);
        $this->createdCategoryIds[] = $incomeCategory->id;

        $expenseCategory = FinanceCategory::create([
            'name' => 'Test Hosting '.uniqid(),
            'type' => 'expense',
            'code' => 'TEXP-'.random_int(100, 999),
            'is_system' => false,
        ]);
        $this->createdCategoryIds[] = $expenseCategory->id;

        $incomeTx = FinanceTransaction::create([
            'category_id' => $incomeCategory->id,
            'type' => 'income',
            'transaction_date' => $month.'-15',
            'amount' => 12500.00,
            'description' => 'Currency Test Income',
            'reference_number' => 'REF-INC-01',
            'accounting_month' => $month.'-01',
            'source' => 'manual',
            'created_by' => $creator->id,
        ]);
        $this->createdTransactionIds[] = $incomeTx->id;

        $expenseTx = FinanceTransaction::create([
            'category_id' => $expenseCategory->id,
            'type' => 'expense',
            'transaction_date' => $month.'-16',
            'amount' => 4500.00,
            'description' => 'Currency Test Expense',
            'reference_number' => 'REF-EXP-01',
            'accounting_month' => $month.'-01',
            'source' => 'manual',
            'created_by' => $creator->id,
        ]);
        $this->createdTransactionIds[] = $expenseTx->id;

        $payroll = Payroll::create([
            'payroll_month' => $month.'-01',
            'title' => 'Test Payroll '.$month,
            'status' => 'draft',
            'total_employees' => 1,
            'total_basic_salary' => 150000.00,
            'total_additional_earnings' => 35000.00,
            'total_office_time_deductions' => 5000.00,
            'total_gross_salary' => 185000.00,
            'total_employee_epf' => 14800.00,
            'total_other_deductions' => 0.00,
            'total_net_salary' => 170200.00,
            'total_company_cost' => 212750.00,
        ]);
        $this->createdPayrollIds[] = $payroll->id;

        return [
            'payroll' => $payroll,
            'income_category' => $incomeCategory,
            'expense_category' => $expenseCategory,
        ];
    }
}
