<?php

namespace Tests\Feature;

use App\Models\Finance\AccountingPeriod;
use App\Models\Finance\FinanceAuditLog;
use App\Models\Finance\FinanceCategory;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\FinanceTransaction;
use App\Models\Finance\MonthlyPlLine;
use App\Models\Finance\MonthlyPlStatement;
use App\Models\Finance\Payroll;
use App\Models\Finance\PlAuditLog;
use App\Models\Finance\TaxAdjustment;
use App\Models\Finance\TaxAssessment;
use App\Models\Finance\TaxConfiguration;
use App\Models\Finance\TaxPayment;
use App\Models\User;
use App\Services\Finance\FinanceSettings;
use App\Services\Finance\FinanceSynchronizationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class FinanceSynchronizationTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;

    protected User $adminUser;

    protected FinanceCategory $incomeCategory;

    protected FinanceCategory $expenseCategory;

    protected FinanceCategory $secondExpenseCategory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cleanupSyntheticTestData();

        $this->superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'is_super_admin' => true,
            'status' => 'active',
        ]);

        $this->adminUser = User::factory()->create([
            'role' => 'admin',
            'is_super_admin' => false,
            'status' => 'active',
        ]);

        FinanceSetting::set('currency', 'LKR', 'general');
        FinanceSetting::set('currency_symbol', 'Rs.', 'general');
        FinanceSetting::set('fy_start_month', '4', 'general');
        FinanceSetting::set('corporate_tax_rate', '30.00', 'tax');

        TaxConfiguration::updateOrCreate(
            ['tax_year' => '2098/99'],
            [
                'standard_rate_percent' => 30.00,
                'threshold_amount' => 0.00,
                'effective_from' => '2098-04-01',
                'is_active' => true,
            ]
        );

        $this->incomeCategory = FinanceCategory::firstOrCreate(
            ['code' => 'INC-TEST-SYNC'],
            ['name' => 'Sync Test Web Revenue', 'type' => 'income', 'is_system' => false]
        );

        $this->expenseCategory = FinanceCategory::firstOrCreate(
            ['code' => 'EXP-TEST-SYNC1'],
            ['name' => 'Sync Test Hosting', 'type' => 'expense', 'is_system' => false]
        );

        $this->secondExpenseCategory = FinanceCategory::firstOrCreate(
            ['code' => 'EXP-TEST-SYNC2'],
            ['name' => 'Sync Test Marketing', 'type' => 'expense', 'is_system' => false]
        );
    }

    protected function tearDown(): void
    {
        $this->cleanupSyntheticTestData();
        app(FinanceSettings::class)->flushCache();

        parent::tearDown();
    }

    protected function cleanupSyntheticTestData(): void
    {
        // Note: attendance_test uses MyISAM tables where DB rollback is a no-op, so clean synthetic 2098+ data explicitly.
        $statementIds = MonthlyPlStatement::where('year', '>=', 2098)->pluck('id');
        if ($statementIds->isNotEmpty()) {
            MonthlyPlLine::whereIn('statement_id', $statementIds)->delete();
            PlAuditLog::whereIn('statement_id', $statementIds)->delete();
            MonthlyPlStatement::whereIn('id', $statementIds)->delete();
        }

        AccountingPeriod::where('year', '>=', 2098)->delete();

        $txIds = FinanceTransaction::whereDate('accounting_month', '>=', '2098-01-01')->pluck('id');
        if ($txIds->isNotEmpty()) {
            FinanceAuditLog::where('record_type', FinanceTransaction::class)->whereIn('record_id', $txIds)->delete();
            FinanceTransaction::whereIn('id', $txIds)->delete();
        }

        $assessmentIds = TaxAssessment::whereDate('period_month', '>=', '2098-01-01')->pluck('id');
        if ($assessmentIds->isNotEmpty()) {
            TaxAdjustment::whereIn('assessment_id', $assessmentIds)->delete();
            TaxPayment::whereIn('assessment_id', $assessmentIds)->delete();
            TaxAssessment::whereIn('id', $assessmentIds)->delete();
        }

        TaxConfiguration::where('tax_year', '2098/99')->delete();
        Payroll::whereDate('payroll_month', '>=', '2098-01-01')->delete();
        FinanceCategory::whereIn('code', ['INC-TEST-SYNC', 'EXP-TEST-SYNC1', 'EXP-TEST-SYNC2'])->delete();

        if (isset($this->superAdmin) || isset($this->adminUser)) {
            $userIds = array_values(array_filter([
                $this->superAdmin->id ?? null,
                $this->adminUser->id ?? null,
            ]));
            if (! empty($userIds)) {
                FinanceAuditLog::whereIn('user_id', $userIds)->delete();
                User::whereIn('id', $userIds)->delete();
            }
        }
    }

    public function test_income_and_expense_crud_automatically_synchronizes_pnl_tax_dashboard_and_reports(): void
    {
        // 1. Create Income in 2098-05 (within FY 2098/99: Apr 2098 - Mar 2099)
        $incomeStore = $this->actingAs($this->superAdmin)->post(route('admin.finance.income.store'), [
            'category_id' => $this->incomeCategory->id,
            'transaction_date' => '2098-05-10',
            'amount' => 100000.00,
            'description' => 'Enterprise Portal Project',
            'reference_number' => 'INV-9805-1',
        ]);
        $incomeStore->assertRedirect(route('admin.finance.income.index', ['month' => '2098-05']));

        // 2. Create Expense in 2098-05
        $expenseStore = $this->actingAs($this->superAdmin)->post(route('admin.finance.expenses.store'), [
            'category_id' => $this->expenseCategory->id,
            'transaction_date' => '2098-05-12',
            'amount' => 40000.00,
            'description' => 'Cloud Server Infrastructure',
            'reference_number' => 'BILL-9805-1',
        ]);
        $expenseStore->assertRedirect(route('admin.finance.expenses.index', ['month' => '2098-05']));

        $statement = MonthlyPlStatement::where('year', 2098)->where('month', 5)->first();
        $this->assertNotNull($statement);
        $this->assertEquals(100000.00, (float) $statement->total_income);
        $this->assertEquals(40000.00, (float) $statement->total_expenses);
        $this->assertEquals(60000.00, (float) $statement->net_profit); // 100k - 40k
        $this->assertEquals(18000.00, (float) $statement->tax_expense); // 30% of 60k
        $this->assertEquals(42000.00, (float) $statement->net_earnings); // 60k - 18k
        $this->assertEquals(60.00, $statement->operating_margin);
        $this->assertEquals(42.00, $statement->net_profit_margin);

        $assessment = TaxAssessment::where('period_month', '2098-05-01')->first();
        $this->assertNotNull($assessment);
        $this->assertSame('2098/99', $assessment->financial_year);
        $this->assertEquals(60000.00, (float) $assessment->accounting_profit_before_tax);
        $this->assertEquals(60000.00, (float) $assessment->taxable_profit);
        $this->assertEquals(18000.00, (float) $assessment->estimated_tax_payable);
        $this->assertEquals(18000.00, (float) $assessment->outstanding_tax);

        // 3. Verify Dashboard, P&L, Tax, and Reports render matching LKR & Margin figures
        $dashRes = $this->actingAs($this->superAdmin)->get(route('admin.finance.dashboard', ['year' => 2098, 'month' => 5]));
        $dashRes->assertOk();
        $dashRes->assertSee('42.00%');
        $dashRes->assertSee('Rs. 18,000.00');

        $pnlRes = $this->actingAs($this->superAdmin)->get(route('admin.finance.pnl.index', ['year' => 2098, 'month' => 5]));
        $pnlRes->assertOk();
        $pnlRes->assertSee('Rs. 100,000.00');
        $pnlRes->assertSee('Rs. 40,000.00');
        $pnlRes->assertSee('Rs. 60,000.00');
        $pnlRes->assertDontSee('Corporate Income Tax Provision');
        $pnlRes->assertDontSee('Net Profit / (Loss) After Tax');
        $pnlRes->assertDontSee('Net Profit Margin (After Tax)');

        $taxCsvRes = $this->actingAs($this->superAdmin)->get(route('admin.finance.reports.export', ['type' => 'tax_summary', 'month' => '2098-05']));
        $taxCsvRes->assertOk();
        $this->assertStringContainsString('100000.00', $taxCsvRes->getContent());
        $this->assertStringContainsString('40000.00', $taxCsvRes->getContent());
        $this->assertStringContainsString('18000.00', $taxCsvRes->getContent());
        $this->assertStringContainsString('42.00%', $taxCsvRes->getContent());

        // 4. Edit Income amount & move Expense across category & month
        $incomeTx = FinanceTransaction::where('reference_number', 'INV-9805-1')->firstOrFail();
        $this->actingAs($this->superAdmin)->put(route('admin.finance.income.update', $incomeTx), [
            'category_id' => $this->incomeCategory->id,
            'transaction_date' => '2098-05-10',
            'amount' => 200000.00,
            'description' => 'Enterprise Portal Project (Revised)',
            'reference_number' => 'INV-9805-1',
        ])->assertRedirect();

        $expenseTx = FinanceTransaction::where('reference_number', 'BILL-9805-1')->firstOrFail();
        $this->actingAs($this->superAdmin)->put(route('admin.finance.expenses.update', $expenseTx), [
            'category_id' => $this->secondExpenseCategory->id,
            'transaction_date' => '2098-06-15', // Moved out of May into June!
            'amount' => 50000.00,
            'description' => 'Marketing Campaign',
            'reference_number' => 'BILL-9806-1',
        ])->assertRedirect();

        $statement->refresh();
        $assessment->refresh();
        $this->assertEquals(200000.00, (float) $statement->total_income);
        $this->assertEquals(0.00, (float) $statement->total_expenses);
        $this->assertEquals(200000.00, (float) $statement->net_profit);
        $this->assertEquals(60000.00, (float) $statement->tax_expense); // 30% of 200k
        $this->assertEquals(60000.00, (float) $assessment->estimated_tax_payable);

        $juneStmt = MonthlyPlStatement::where('year', 2098)->where('month', 6)->firstOrFail();
        $this->assertEquals(50000.00, (float) $juneStmt->total_expenses);
        $this->assertEquals(-50000.00, (float) $juneStmt->net_profit);
        $this->assertEquals(0.00, (float) $juneStmt->tax_expense); // Loss produces 0 tax

        // 5. Delete remaining Income in 2098-05 -> totals must drop cleanly to 0.00 (no stale fallback!)
        $this->actingAs($this->superAdmin)->delete(route('admin.finance.income.destroy', $incomeTx))
            ->assertRedirect();

        $statement->refresh();
        $assessment->refresh();
        $this->assertEquals(0.00, (float) $statement->total_income);
        $this->assertEquals(0.00, (float) $statement->net_profit);
        $this->assertEquals(0.00, (float) $statement->tax_expense);
        $this->assertEquals(0.00, $statement->net_profit_margin);
        $this->assertEquals(0.00, (float) $assessment->estimated_tax_payable);
    }

    public function test_bidirectional_pnl_adjustments_sync_source_transactions_and_prevent_duplicates(): void
    {
        // Initialize P&L for 2098-07 and seed a manual expense transaction of 20,000
        $this->actingAs($this->superAdmin)->post(route('admin.finance.expenses.store'), [
            'category_id' => $this->expenseCategory->id,
            'transaction_date' => '2098-07-05',
            'amount' => 20000.00,
            'description' => 'Hosting Base Fee',
        ]);

        $statement = app(FinanceSynchronizationService::class)->getOrInitializeStatement(2098, 7);
        $incomeLine = $statement->lines()->where('section', 'income')->where('label', $this->incomeCategory->name)->firstOrFail();
        $expenseLine = $statement->lines()->where('section', 'expense')->where('label', $this->expenseCategory->name)->firstOrFail();

        // Adjust Income line on P&L to 150,000 -> should create 1 synced Income transaction of 150,000
        $this->actingAs($this->superAdmin)->put(route('admin.finance.pnl.updateLine', [$statement, $incomeLine]), [
            'amount' => 150000.00,
            'override_reason' => 'Accrued Q2 consulting revenue',
        ])->assertRedirect();

        // Update Income line again to 180,000 -> must update single synced tx, NOT duplicate!
        $this->actingAs($this->superAdmin)->put(route('admin.finance.pnl.updateLine', [$statement, $incomeLine]), [
            'amount' => 180000.00,
            'override_reason' => 'Adjusted accrued revenue',
        ])->assertRedirect();

        $incomeSyncTxs = FinanceTransaction::where('category_id', $this->incomeCategory->id)
            ->whereYear('accounting_month', 2098)
            ->whereMonth('accounting_month', 7)
            ->get();
        $this->assertCount(1, $incomeSyncTxs);
        $this->assertEquals(180000.00, (float) $incomeSyncTxs->first()->amount);
        $this->assertSame('pnl_adjustment', $incomeSyncTxs->first()->source);

        // Adjust Hosting Expense line on P&L from 20,000 to 35,000 -> adds +15,000 sync adjustment while preserving 20,000 manual entry
        $this->actingAs($this->superAdmin)->put(route('admin.finance.pnl.updateLine', [$statement, $expenseLine]), [
            'amount' => 35000.00,
            'override_reason' => 'Accrued server overage charge',
        ])->assertRedirect();

        $hostingTotal = (float) FinanceTransaction::where('category_id', $this->expenseCategory->id)
            ->whereYear('accounting_month', 2098)
            ->whereMonth('accounting_month', 7)
            ->sum('amount');
        $this->assertEquals(35000.00, $hostingTotal);

        $statement->refresh();
        $assessment = TaxAssessment::where('period_month', '2098-07-01')->firstOrFail();
        $this->assertEquals(180000.00, (float) $statement->total_income);
        $this->assertEquals(35000.00, (float) $statement->total_expenses);
        $this->assertEquals(145000.00, (float) $statement->net_profit);
        $this->assertEquals(43500.00, (float) $statement->tax_expense); // 30% of 145k
        $this->assertEquals(43500.00, (float) $assessment->estimated_tax_payable);

        // Adding via P&L storeLine with an existing category merges cleanly rather than duplicating the line
        $this->actingAs($this->superAdmin)->post(route('admin.finance.pnl.storeLine', $statement), [
            'section' => 'income',
            'label' => $this->incomeCategory->name,
            'amount' => 20000.00,
            'note' => 'Additional accrued milestone',
        ])->assertRedirect();

        $this->assertEquals(
            1,
            $statement->lines()->where('section', 'income')->where('label', $this->incomeCategory->name)->count()
        );
        $statement->refresh();
        $this->assertEquals(200000.00, (float) $statement->total_income);
    }

    public function test_tax_adjustments_do_not_create_circularity_with_operating_profit_and_sync_to_pnl(): void
    {
        $this->actingAs($this->superAdmin)->post(route('admin.finance.income.store'), [
            'category_id' => $this->incomeCategory->id,
            'transaction_date' => '2098-08-10',
            'amount' => 100000.00,
            'description' => 'Aug Revenue',
        ]);

        $statement = MonthlyPlStatement::where('year', 2098)->where('month', 8)->firstOrFail();
        $assessment = TaxAssessment::where('period_month', '2098-08-01')->firstOrFail();

        // Add taxable addition (+20,000) -> Taxable profit becomes 120,000, Tax becomes 36,000
        $this->actingAs($this->superAdmin)->post(route('admin.finance.tax.storeAdjustment', $assessment), [
            'type' => 'addition',
            'description' => 'Non-deductible entertainment disallowance',
            'amount' => 20000.00,
        ])->assertRedirect();

        $assessment->refresh();
        $statement->refresh();

        // Crucial non-circularity check: Income, Expenses, and Pre-tax Profit remain 100k / 0 / 100k
        $this->assertEquals(100000.00, (float) $statement->total_income);
        $this->assertEquals(0.00, (float) $statement->total_expenses);
        $this->assertEquals(100000.00, (float) $statement->net_profit);

        // Tax Assessment and below-the-line P&L tax provision stay in exact sync
        $this->assertEquals(120000.00, (float) $assessment->taxable_profit);
        $this->assertEquals(36000.00, (float) $assessment->estimated_tax_payable);
        $this->assertEquals(36000.00, (float) $statement->tax_expense);
        $this->assertEquals(64000.00, (float) $statement->net_earnings); // 100k - 36k

        // Deleting TaxAdjustment restores both seamlessly
        $adj = TaxAdjustment::where('assessment_id', $assessment->id)->firstOrFail();
        $this->actingAs($this->superAdmin)->delete(route('admin.finance.tax.destroyAdjustment', [$assessment, $adj]))
            ->assertRedirect();

        $assessment->refresh();
        $statement->refresh();
        $this->assertEquals(100000.00, (float) $assessment->taxable_profit);
        $this->assertEquals(30000.00, (float) $assessment->estimated_tax_payable);
        $this->assertEquals(30000.00, (float) $statement->tax_expense);
    }

    public function test_locked_historical_periods_block_direct_mutations_and_reopened_periods_post_audited_reversals(): void
    {
        $this->actingAs($this->superAdmin)->post(route('admin.finance.income.store'), [
            'category_id' => $this->incomeCategory->id,
            'transaction_date' => '2098-09-05',
            'amount' => 50000.00,
            'description' => 'Initial Sept Invoice',
        ]);

        $incomeTx = FinanceTransaction::where('description', 'Initial Sept Invoice')->firstOrFail();
        $statement = MonthlyPlStatement::where('year', 2098)->where('month', 9)->firstOrFail();

        // Lock September 2098
        $this->actingAs($this->superAdmin)->post(route('admin.finance.pnl.lock', $statement))->assertRedirect();
        $this->assertTrue($statement->fresh()->isLocked());
        $this->assertTrue(AccountingPeriod::isPeriodLocked(2098, 9));

        // Direct store, update, delete, P&L edit, and Tax adjustment must all be blocked with zero change
        $this->actingAs($this->superAdmin)->post(route('admin.finance.income.store'), [
            'category_id' => $this->incomeCategory->id,
            'transaction_date' => '2098-09-20',
            'amount' => 10000.00,
            'description' => 'Blocked Invoice',
        ])->assertSessionHas('error');

        $this->actingAs($this->superAdmin)->put(route('admin.finance.income.update', $incomeTx), [
            'category_id' => $this->incomeCategory->id,
            'transaction_date' => '2098-09-05',
            'amount' => 99999.00,
            'description' => 'Blocked Edit',
        ])->assertSessionHas('error');

        $this->actingAs($this->superAdmin)->delete(route('admin.finance.income.destroy', $incomeTx))
            ->assertSessionHas('error');

        $incomeLine = $statement->lines()->where('section', 'income')->where('label', $this->incomeCategory->name)->firstOrFail();
        $this->actingAs($this->superAdmin)->put(route('admin.finance.pnl.updateLine', [$statement, $incomeLine]), [
            'amount' => 80000.00,
        ])->assertSessionHas('error');

        $assessment = TaxAssessment::where('period_month', '2098-09-01')->firstOrFail();
        $this->actingAs($this->superAdmin)->post(route('admin.finance.tax.storeAdjustment', $assessment), [
            'type' => 'addition',
            'description' => 'Blocked Tax Adj',
            'amount' => 5000.00,
        ])->assertSessionHas('error');

        $this->assertEquals(50000.00, (float) $statement->fresh()->total_income);
        $this->assertDatabaseMissing('finance_transactions', ['description' => 'Blocked Invoice']);

        // Reopen September 2098 with mandatory reason -> reducing line creates audited negative reversal entry while keeping original manual invoice untouched
        $this->actingAs($this->superAdmin)->post(route('admin.finance.pnl.reopen', $statement), [
            'reason' => 'Audit credit note issued after close',
        ])->assertRedirect();

        $this->actingAs($this->superAdmin)->put(route('admin.finance.pnl.updateLine', [$statement, $incomeLine]), [
            'amount' => 35000.00,
            'override_reason' => 'Credit note CN-9809 reversal',
        ])->assertRedirect();

        // Original invoice remains untouched at 50,000 and an audited reversal of -15,000 is recorded
        $this->assertEquals(50000.00, (float) $incomeTx->fresh()->amount);
        $reversal = FinanceTransaction::where('category_id', $this->incomeCategory->id)
            ->whereYear('accounting_month', 2098)
            ->whereMonth('accounting_month', 9)
            ->where('source', 'pnl_reversal')
            ->first();
        $this->assertNotNull($reversal);
        $this->assertEquals(-15000.00, (float) $reversal->amount);

        $statement->refresh();
        $assessment->refresh();
        $this->assertEquals(35000.00, (float) $statement->total_income);
        $this->assertEquals(10500.00, (float) $assessment->estimated_tax_payable);
    }

    public function test_april_to_march_financial_year_aggregation_and_legacy_pnl_balance_preservation(): void
    {
        // March 2098 belongs to FY 2097/98 (excluded from FY 2098/99)
        $this->actingAs($this->superAdmin)->post(route('admin.finance.income.store'), [
            'category_id' => $this->incomeCategory->id,
            'transaction_date' => '2098-03-15',
            'amount' => 900000.00,
            'description' => 'Prior FY Revenue',
        ]);

        // April 2098 and January 2099 belong to FY 2098/99 (1 April 2098 to 31 March 2099)
        $this->actingAs($this->superAdmin)->post(route('admin.finance.income.store'), [
            'category_id' => $this->incomeCategory->id,
            'transaction_date' => '2098-04-10',
            'amount' => 120000.00,
            'description' => 'FY 98/99 Q1 Start',
        ]);
        $this->actingAs($this->superAdmin)->post(route('admin.finance.income.store'), [
            'category_id' => $this->incomeCategory->id,
            'transaction_date' => '2099-01-10',
            'amount' => 80000.00,
            'description' => 'FY 98/99 Jan Revenue',
        ]);

        $syncService = app(FinanceSynchronizationService::class);
        $ytdJan2099 = $syncService->getYtdSummary(2099, 1);

        $this->assertSame('FY 2098/2099', $ytdJan2099['fy_label']);
        $this->assertSame('2098/99', $ytdJan2099['assessment_year']);
        $this->assertEquals(200000.00, $ytdJan2099['ytd_income']); // Excludes 900k from Mar 2098!
        $this->assertEquals(60000.00, $ytdJan2099['ytd_tax']);
        $this->assertEquals(70.00, $ytdJan2099['ytd_net_profit_margin_percent']);

        // Pre-existing unbacked P&L balance preservation check:
        $legacyStmt = MonthlyPlStatement::create([
            'year' => 2099,
            'month' => 2,
            'currency_code' => 'LKR',
            'status' => 'draft',
            'tax_rate_percent' => 30.00,
            'total_income' => 500000.00,
            'total_expenses' => 0.00,
            'net_profit' => 500000.00,
            'tax_expense' => 150000.00,
            'net_earnings' => 350000.00,
        ]);
        MonthlyPlLine::create([
            'statement_id' => $legacyStmt->id,
            'section' => 'income',
            'label' => $this->incomeCategory->name,
            'is_standard' => true,
            'amount' => 500000.00,
            'sort_order' => 1,
        ]);

        // Adding 25,000 manual income adds cleanly onto the existing 500,000 rather than overwriting it
        $this->actingAs($this->superAdmin)->post(route('admin.finance.income.store'), [
            'category_id' => $this->incomeCategory->id,
            'transaction_date' => '2099-02-05',
            'amount' => 25000.00,
            'description' => 'Feb Incremental Receipt',
        ]);

        $this->assertEquals(525000.00, (float) $legacyStmt->fresh()->total_income);
    }

    public function test_non_super_admin_and_approved_payroll_line_permissions_are_enforced(): void
    {
        $this->actingAs($this->adminUser)->post(route('admin.finance.income.store'), [
            'category_id' => $this->incomeCategory->id,
            'transaction_date' => '2098-10-05',
            'amount' => 1000.00,
            'description' => 'Unauthorized',
        ])->assertForbidden();

        // Approved payroll cannot be overwritten directly via P&L line edit
        $payroll = Payroll::create([
            'payroll_month' => '2098-10-01',
            'title' => 'Approved Payroll 2098-10',
            'status' => 'approved',
            'total_employees' => 1,
            'total_basic_salary' => 100000.00,
            'total_gross_salary' => 100000.00,
            'total_net_salary' => 92000.00,
            'total_company_cost' => 115000.00,
        ]);

        $statement = app(FinanceSynchronizationService::class)->getOrInitializeStatement(2098, 10);
        $salaryLine = $statement->lines()
            ->where('section', 'expense')
            ->where('link_source', 'Monthly Payroll #'.$payroll->id)
            ->firstOrFail();

        $this->actingAs($this->superAdmin)->put(route('admin.finance.pnl.updateLine', [$statement, $salaryLine]), [
            'amount' => 100.00,
        ])->assertSessionHas('error');

        $this->assertEquals(115000.00, (float) $salaryLine->fresh()->amount);
    }
}
