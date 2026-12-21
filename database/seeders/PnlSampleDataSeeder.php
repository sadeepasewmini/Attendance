<?php

namespace Database\Seeders;

use App\Models\Finance\MonthlyPlLine;
use App\Models\Finance\MonthlyPlStatement;
use App\Services\Finance\AnnualTaxService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class PnlSampleDataSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('monthly_pl_statements') || ! Schema::hasTable('monthly_pl_lines')) {
            return;
        }

        // Seed Apr 2020 – Mar 2028 (FY 2020/21 through FY 2027/28)
        $startYears = range(2020, 2027);
        $annualTaxService = app(AnnualTaxService::class);

        foreach ($startYears as $idx => $startYear) {
            $growth = 1 + ($idx * 0.12);

            $months = [];
            for ($m = 4; $m <= 12; $m++) {
                $months[] = [$startYear, $m];
            }
            for ($m = 1; $m <= 3; $m++) {
                $months[] = [$startYear + 1, $m];
            }

            foreach ($months as $mIdx => [$year, $month]) {
                $existing = MonthlyPlStatement::where('year', $year)->where('month', $month)->first();
                if ($existing && ((float) $existing->total_income > 0 || (float) $existing->total_expenses > 0)) {
                    continue;
                }

                $seasonal = 1 + (($mIdx % 4) * 0.06);
                $swRev = round(850000 * $growth * $seasonal, 2);
                $hostRev = round(240000 * $growth, 2);
                $exportRev = round(380000 * $growth * $seasonal, 2);

                $salaries = round(520000 * $growth, 2);
                $cloudExp = round(115000 * $growth, 2);
                $officeExp = round(95000 * $growth, 2);
                $mktExp = round(65000 * $growth * $seasonal, 2);

                $totalIncome = round($swRev + $hostRev + $exportRev, 2);
                $totalExpenses = round($salaries + $cloudExp + $officeExp + $mktExp, 2);
                $netProfit = round($totalIncome - $totalExpenses, 2);
                $taxRate = 30.00;
                $taxExpense = $netProfit > 0 ? round($netProfit * ($taxRate / 100), 2) : 0.00;
                $netEarnings = round($netProfit - $taxExpense, 2);

                $status = $startYear <= 2024 ? 'finalized' : 'draft';

                $statement = $existing ?: MonthlyPlStatement::create([
                    'year' => $year,
                    'month' => $month,
                    'currency_code' => 'LKR',
                    'status' => $status,
                ]);

                $statement->update([
                    'status' => $existing ? $existing->status : $status,
                    'total_income' => $totalIncome,
                    'total_expenses' => $totalExpenses,
                    'net_profit' => $netProfit,
                    'tax_rate_percent' => $taxRate,
                    'tax_expense' => $taxExpense,
                    'net_earnings' => $netEarnings,
                    'notes' => '[SAMPLE DATA] Generated for FY '.$startYear.'/'.substr((string) ($startYear + 1), -2),
                ]);

                if ($statement->lines()->count() === 0) {
                    $lines = [
                        ['section' => 'income', 'label' => 'Software & Web Development Revenue', 'amount' => $swRev, 'sort_order' => 1],
                        ['section' => 'income', 'label' => 'Hosting & Maintenance Subscriptions', 'amount' => $hostRev, 'sort_order' => 2],
                        ['section' => 'income', 'label' => 'Export & Consulting Services', 'amount' => $exportRev, 'sort_order' => 3],
                        ['section' => 'expense', 'label' => 'Employee Salaries & Payroll', 'amount' => $salaries, 'sort_order' => 4],
                        ['section' => 'expense', 'label' => 'Cloud Hosting & Infrastructure', 'amount' => $cloudExp, 'sort_order' => 5],
                        ['section' => 'expense', 'label' => 'Office Rent & Utilities', 'amount' => $officeExp, 'sort_order' => 6],
                        ['section' => 'expense', 'label' => 'Marketing & R&D Expenditure', 'amount' => $mktExp, 'sort_order' => 7],
                    ];

                    foreach ($lines as $line) {
                        MonthlyPlLine::create([
                            'statement_id' => $statement->id,
                            'section' => $line['section'],
                            'label' => $line['label'],
                            'is_standard' => true,
                            'is_linked' => false,
                            'amount' => $line['amount'],
                            'note' => '[SAMPLE DATA]',
                            'sort_order' => $line['sort_order'],
                        ]);
                    }
                }
            }

            $taxYear = sprintf('%d/%02d', $startYear, ($startYear + 1) % 100);
            $annualTaxService->syncAnnualAssessment($taxYear, createIfMissing: true);
        }
    }
}
