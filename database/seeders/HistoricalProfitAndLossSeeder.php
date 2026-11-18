<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\Finance\AccountingPeriod;
use App\Models\Finance\FinanceCategory;
use App\Models\Finance\FinanceTransaction;
use App\Models\Finance\MonthlyPlLine;
use App\Models\Finance\MonthlyPlStatement;
use App\Models\Finance\Payroll;
use App\Models\User;
use App\Services\Finance\PayrollCalculationService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class HistoricalProfitAndLossSeeder extends Seeder
{
    /**
     * Run the database seeds for historical P&L statements: 2020 January to 2026 November.
     */
    public function run(): void
    {
        // 1. Clean up any leftover test employees
        Employee::whereIn('employee_id', ['EMP-TEST-999', 'EMP-COND-001'])->delete();

        // 2. Ensure standard Category capitalization
        FinanceCategory::where('code', 'EXP-SALARY')->update(['name' => 'Salary']);

        $adminUser = User::where('role', 'super_admin')->first()
            ?? User::where('role', 'admin')->first()
            ?? User::first();
        $adminId = $adminUser?->id ?? 1;

        $payrollService = app(PayrollCalculationService::class);

        $startDate = Carbon::parse('2020-01-01');
        $endDate = Carbon::parse('2026-11-01');

        $incomeCategories = FinanceCategory::where('type', 'income')->get()->keyBy('code');
        $expenseCategories = FinanceCategory::where('type', 'expense')->get()->keyBy('code');

        $current = $startDate->copy();
        $totalStatements = 0;

        DB::beginTransaction();
        try {
            while ($current->lessThanOrEqualTo($endDate)) {
                $year = $current->year;
                $month = $current->month;
                $periodDateStr = $current->format('Y-m-d');
                $isCurrentMonth = ($current->format('Y-m') === '2026-11');

                // 1. Ensure / Calculate Payroll for this month
                $payroll = $payrollService->calculateForMonth($periodDateStr);
                if (! $isCurrentMonth && $payroll->status === 'draft') {
                    $payroll->update([
                        'status' => 'paid',
                        'approved_by' => $adminId,
                        'approved_at' => $current->copy()->endOfMonth()->subDay(),
                        'paid_by' => $adminId,
                        'paid_at' => $current->copy()->endOfMonth(),
                        'payment_reference' => 'BANK-TRF-'.$current->format('Ym'),
                    ]);
                }

                // 2. Monthly P&L Statement
                $statement = MonthlyPlStatement::updateOrCreate(
                    ['year' => $year, 'month' => $month],
                    [
                        'currency_code' => 'LKR',
                        'status' => $isCurrentMonth ? 'draft' : 'finalized',
                        'tax_rate_percent' => 30.00,
                        'finalized_by' => $isCurrentMonth ? null : $adminId,
                        'finalized_at' => $isCurrentMonth ? null : $current->copy()->endOfMonth()->addDays(5),
                    ]
                );

                // Remove existing lines to recreate accurately
                $statement->lines()->delete();

                // Year progress index: 0.0 in Jan 2020 -> ~6.9 in Nov 2026
                $yearProgress = ($year - 2020) + (($month - 1) / 12.0);

                // Realistic IT software company revenue & expenses
                $webIncome = round(1120000 + ($yearProgress * 215000) + (sin($month * 0.5) * 45000), -2);
                $interestIncome = round(11000 + ($yearProgress * 2200) + (($month % 3 === 0) ? 3500 : 0), -1);
                $otherIncome = round(16000 + ($yearProgress * 3100) + (($month % 4 === 0) ? 8000 : 0), -1);

                $rentExpense = round(65000 + (floor($yearProgress) * 9000), 2);
                $elecExpense = round(22000 + ($yearProgress * 2400) + (($month >= 4 && $month <= 8) ? 4500 : 0), -1);
                $waterExpense = round(3200 + ($yearProgress * 320), -1);
                $wifiExpense = round(14500 + ($yearProgress * 1300), -1);
                $subsExpense = round(32000 + ($yearProgress * 3800), -1);
                $welfareExpense = round(18000 + ($yearProgress * 2200), -1);
                $mktgExpense = round(24000 + ($yearProgress * 3400), -1);
                $equipExpense = round(16000 + ($yearProgress * 2500), -1);
                $deprExpense = 12500.00;
                $gatewayExpense = round($webIncome * 0.0085, 2);
                $commExpense = round(22000 + ($yearProgress * 2800), -1);
                $fincExpense = round(7500 + ($yearProgress * 700), -1);
                $bankExpense = round(2500 + ($yearProgress * 300), -1);
                $otherExpense = round(8500 + ($yearProgress * 950), -1);
                $salaryExpense = (float) $payroll->total_company_cost;

                $incomeValues = [
                    'INC-WEB' => ['name' => 'Web Service Income', 'amt' => $webIncome],
                    'INC-INT' => ['name' => 'Interest Received', 'amt' => $interestIncome],
                    'INC-OTH' => ['name' => 'Other Income', 'amt' => $otherIncome],
                ];

                $expenseValues = [
                    'EXP-SAL' => ['name' => 'Salary', 'amt' => $salaryExpense, 'is_linked' => true, 'link' => 'Monthly Payroll #'.$payroll->id],
                    'EXP-RENT' => ['name' => 'Rent', 'amt' => $rentExpense],
                    'EXP-ELEC' => ['name' => 'Electricity', 'amt' => $elecExpense],
                    'EXP-WATER' => ['name' => 'Water', 'amt' => $waterExpense],
                    'EXP-WIFI' => ['name' => 'WIFI', 'amt' => $wifiExpense],
                    'EXP-SUBS' => ['name' => 'Subscription', 'amt' => $subsExpense],
                    'EXP-WELF' => ['name' => 'Welfare', 'amt' => $welfareExpense],
                    'EXP-MKTG' => ['name' => 'Marketing', 'amt' => $mktgExpense],
                    'EXP-EQUP' => ['name' => 'Computer equipment', 'amt' => $equipExpense],
                    'EXP-DEPR' => ['name' => 'Depreciation', 'amt' => $deprExpense],
                    'EXP-GATE' => ['name' => 'Gateway Charges', 'amt' => $gatewayExpense],
                    'EXP-COMM' => ['name' => 'Commission', 'amt' => $commExpense],
                    'EXP-FINC' => ['name' => 'Finance Cost', 'amt' => $fincExpense],
                    'EXP-BNKC' => ['name' => 'Bank Charges', 'amt' => $bankExpense],
                    'EXP-OTHR' => ['name' => 'Other', 'amt' => $otherExpense],
                ];

                $sortOrder = 1;
                $totalIncome = 0;
                foreach ($incomeValues as $code => $data) {
                    $totalIncome += $data['amt'];
                    MonthlyPlLine::create([
                        'statement_id' => $statement->id,
                        'section' => 'income',
                        'label' => $data['name'],
                        'is_standard' => true,
                        'is_linked' => false,
                        'amount' => $data['amt'],
                        'sort_order' => $sortOrder++,
                    ]);

                    // Record finance transaction if category exists
                    $cat = $incomeCategories->get($code);
                    if ($cat) {
                        FinanceTransaction::updateOrCreate(
                            [
                                'category_id' => $cat->id,
                                'accounting_month' => $periodDateStr,
                            ],
                            [
                                'type' => 'income',
                                'transaction_date' => $current->copy()->addDays(14)->format('Y-m-d'),
                                'amount' => $data['amt'],
                                'description' => $data['name'].' for '.$current->format('F Y'),
                                'reference_number' => 'INV-'.$current->format('Ym').'-01',
                                'source' => 'system',
                                'created_by' => $adminId,
                            ]
                        );
                    }
                }

                $totalExpenses = 0;
                foreach ($expenseValues as $code => $data) {
                    $totalExpenses += $data['amt'];
                    MonthlyPlLine::create([
                        'statement_id' => $statement->id,
                        'section' => 'expense',
                        'label' => $data['name'],
                        'is_standard' => true,
                        'is_linked' => $data['is_linked'] ?? false,
                        'link_source' => $data['link'] ?? null,
                        'amount' => $data['amt'],
                        'sort_order' => $sortOrder++,
                    ]);

                    // Record finance transaction for non-salary expenses
                    if (empty($data['is_linked'])) {
                        $cat = $expenseCategories->get($code);
                        if ($cat) {
                            FinanceTransaction::updateOrCreate(
                                [
                                    'category_id' => $cat->id,
                                    'accounting_month' => $periodDateStr,
                                ],
                                [
                                    'type' => 'expense',
                                    'transaction_date' => $current->copy()->addDays(20)->format('Y-m-d'),
                                    'amount' => $data['amt'],
                                    'description' => $data['name'].' expense for '.$current->format('F Y'),
                                    'reference_number' => 'EXP-'.$current->format('Ym').'-'.substr($code, 4),
                                    'source' => 'system',
                                    'created_by' => $adminId,
                                ]
                            );
                        }
                    }
                }

                $netProfit = round($totalIncome - $totalExpenses, 2);
                $taxExpense = round(max(0, $netProfit * 0.30), 2);
                $netEarnings = round($netProfit - $taxExpense, 2);

                $statement->update([
                    'total_income' => $totalIncome,
                    'total_expenses' => $totalExpenses,
                    'net_profit' => $netProfit,
                    'tax_expense' => $taxExpense,
                    'net_earnings' => $netEarnings,
                ]);

                // 3. Accounting Period tracking
                $periodKey = $current->format('Y-m');
                AccountingPeriod::updateOrCreate(
                    ['period_key' => $periodKey],
                    [
                        'year' => $year,
                        'month' => $month,
                        'is_locked' => ! $isCurrentMonth,
                        'locked_at' => $isCurrentMonth ? null : $current->copy()->endOfMonth()->addDays(5),
                        'locked_by' => $isCurrentMonth ? null : $adminId,
                    ]
                );

                $totalStatements++;
                $current->addMonth();
            }

            DB::commit();
            $this->command?->info("Successfully seeded {$totalStatements} monthly P&L statements from January 2020 to November 2026.");
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
