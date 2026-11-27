<?php

namespace App\Jobs;

use App\Models\Finance\MonthlyPlStatement;
use App\Models\Finance\Payroll;
use App\Models\Finance\PeriodRecalculationHistory;
use App\Models\Finance\TaxAssessment;
use App\Models\Finance\TaxConfiguration;
use App\Services\Finance\FinanceSettings;
use App\Services\Finance\FinanceSynchronizationService;
use App\Services\Finance\PayrollCalculationService;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class RecalculateFinancePortalJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public ?int $auditId = null
    ) {}

    public function handle(
        FinanceSettings $settings,
        PayrollCalculationService $payrollService,
        FinanceSynchronizationService $syncService
    ): void {
        // 1. Recalculate all Payrolls (chunked by period)
        Payroll::orderBy('payroll_month')->chunk(10, function ($payrolls) use ($payrollService) {
            foreach ($payrolls as $payroll) {
                DB::transaction(function () use ($payroll, $payrollService) {
                    $oldTotals = [
                        'total_basic' => (float) $payroll->total_basic,
                        'total_gross' => (float) $payroll->total_gross,
                        'total_employee_epf' => (float) $payroll->total_employee_epf,
                        'total_net' => (float) $payroll->total_net,
                        'total_company_cost' => (float) $payroll->total_company_cost,
                    ];

                    $date = Carbon::parse($payroll->payroll_month);
                    $updatedPayroll = $payrollService->calculateForMonth($date, force: true);

                    $newTotals = [
                        'total_basic' => (float) $updatedPayroll->total_basic,
                        'total_gross' => (float) $updatedPayroll->total_gross,
                        'total_employee_epf' => (float) $updatedPayroll->total_employee_epf,
                        'total_net' => (float) $updatedPayroll->total_net,
                        'total_company_cost' => (float) $updatedPayroll->total_company_cost,
                    ];

                    PeriodRecalculationHistory::create([
                        'settings_audit_id' => $this->auditId,
                        'period_key' => $date->format('Y-m'),
                        'module' => 'payroll',
                        'old_totals' => $oldTotals,
                        'new_totals' => $newTotals,
                        'status' => 'completed',
                        'recalculated_at' => now(),
                    ]);
                });
            }
        });

        // 2. Sync TaxConfiguration rate with Finance Settings before recalculating P&L & Tax
        TaxConfiguration::query()->update([
            'standard_rate_percent' => $settings->getCorporateTaxRate(),
        ]);

        // 3. Recalculate all Profit & Loss statements (and sync their linked Payroll lines) via centralized service
        MonthlyPlStatement::with(['lines'])->orderBy('year')->orderBy('month')->chunk(10, function ($statements) use ($syncService) {
            foreach ($statements as $statement) {
                DB::transaction(function () use ($statement, $syncService) {
                    $oldTotals = [
                        'total_income' => (float) $statement->total_income,
                        'total_expenses' => (float) $statement->total_expenses,
                        'net_profit' => (float) $statement->net_profit,
                        'tax_rate_percent' => (float) $statement->tax_rate_percent,
                        'tax_expense' => (float) $statement->tax_expense,
                        'net_earnings' => (float) $statement->net_earnings,
                        'currency_code' => $statement->currency_code,
                    ];

                    $periodDate = Carbon::createFromDate($statement->year, $statement->month, 1)->format('Y-m-d');
                    $payroll = Payroll::whereDate('payroll_month', $periodDate)->first();
                    if ($payroll) {
                        foreach ($statement->lines as $line) {
                            if ($line->is_linked && $line->section === 'expense') {
                                $line->amount = (float) $payroll->total_company_cost;
                                $line->save();
                            }
                        }
                    }

                    $updated = $syncService->recalculateStatementAndTax(
                        $statement,
                        createTaxIfMissing: false,
                        allowConfirmedTaxUpdate: true,
                        allowZeroLinesOverwrite: false
                    );

                    $newTotals = [
                        'total_income' => (float) $updated->total_income,
                        'total_expenses' => (float) $updated->total_expenses,
                        'net_profit' => (float) $updated->net_profit,
                        'tax_rate_percent' => (float) $updated->tax_rate_percent,
                        'tax_expense' => (float) $updated->tax_expense,
                        'net_earnings' => (float) $updated->net_earnings,
                        'currency_code' => $updated->currency_code,
                    ];

                    PeriodRecalculationHistory::create([
                        'settings_audit_id' => $this->auditId,
                        'period_key' => sprintf('%04d-%02d', $updated->year, $updated->month),
                        'module' => 'pnl',
                        'old_totals' => $oldTotals,
                        'new_totals' => $newTotals,
                        'status' => 'completed',
                        'recalculated_at' => now(),
                    ]);
                });
            }
        });

        // 4. Recalculate Annual Tax Assessments & record history (legacy monthly 30% estimates are preserved untouched)
        TaxAssessment::with(['adjustments', 'payments'])
            ->where('assessment_scope', 'annual')
            ->orderBy('financial_year')
            ->chunk(10, function ($assessments) use ($syncService) {
                foreach ($assessments as $assessment) {
                    DB::transaction(function () use ($assessment, $syncService) {
                        $oldTotals = [
                            'applicable_tax_rate' => (float) $assessment->applicable_tax_rate,
                            'taxable_profit' => (float) $assessment->taxable_profit,
                            'estimated_tax_payable' => (float) $assessment->estimated_tax_payable,
                            'outstanding_tax' => (float) $assessment->outstanding_tax,
                            'status' => $assessment->status,
                        ];

                        $updated = $syncService->recalculateTaxAssessment($assessment);

                        $newTotals = [
                            'applicable_tax_rate' => (float) $updated->applicable_tax_rate,
                            'taxable_profit' => (float) $updated->taxable_profit,
                            'estimated_tax_payable' => (float) $updated->estimated_tax_payable,
                            'outstanding_tax' => (float) $updated->outstanding_tax,
                            'status' => $updated->status,
                        ];

                        PeriodRecalculationHistory::create([
                            'settings_audit_id' => $this->auditId,
                            'period_key' => $updated->period_month ? Carbon::parse($updated->period_month)->format('Y-m') : $updated->financial_year,
                            'module' => 'tax',
                            'old_totals' => $oldTotals,
                            'new_totals' => $newTotals,
                            'status' => 'completed',
                            'recalculated_at' => now(),
                        ]);
                    });
                }
            });
    }
}
