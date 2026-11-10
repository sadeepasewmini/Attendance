<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\FinanceTransaction;
use App\Models\PayrollPeriod;
use App\Models\PayrollRecord;
use App\Models\ProfitLossStatement;
use App\Models\TaxCalculation;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinanceDashboardController extends Controller
{
    /**
     * Display the Finance & Accounting Command Dashboard.
     */
    public function index(Request $request): View
    {
        $selectedMonth = $request->input('month', Carbon::now()->format('Y-m'));
        $previousMonth = Carbon::createFromFormat('Y-m', $selectedMonth)->subMonth()->format('Y-m');

        // Total Active Workforce
        $totalEmployees = Employee::where('status', 'active')->count();

        // Payroll Metrics for Selected Month
        $currentPeriod = PayrollPeriod::where('year_month', $selectedMonth)->first();
        $payrollRecords = $currentPeriod
            ? PayrollRecord::where('payroll_period_id', $currentPeriod->id)->get()
            : collect();

        $totalBasic = (float) $payrollRecords->sum('basic_salary');
        $totalGross = (float) $payrollRecords->sum('gross_salary');
        $totalOt = (float) $payrollRecords->sum('ot_payment_final');
        $totalNight = (float) $payrollRecords->sum('night_payment_final');
        $totalRemote = (float) $payrollRecords->sum('remote_payment_final');
        $totalDeductions = (float) $payrollRecords->sum('total_deductions');
        $totalNet = (float) $payrollRecords->sum('net_salary');

        // If no records in current month, fallback to employee salary structures for total basic
        if ($totalBasic <= 0) {
            $totalBasic = (float) Employee::where('status', 'active')
                ->with('salaryStructure')
                ->get()
                ->sum(fn ($e) => (float) ($e->salaryStructure?->basic_salary ?? 0));
        }

        // P&L Metrics for Selected Month (or latest approved)
        $pnl = ProfitLossStatement::where('reporting_month', $selectedMonth)->first()
            ?? ProfitLossStatement::where('status', 'approved')->latest('reporting_month')->first();

        // If transactions exist, also sum transactions for real cashflow
        $txStart = Carbon::createFromFormat('Y-m', $selectedMonth)->startOfMonth()->toDateString();
        $txEnd = Carbon::createFromFormat('Y-m', $selectedMonth)->endOfMonth()->toDateString();

        $txIncome = (float) FinanceTransaction::where('type', 'income')
            ->whereBetween('transaction_date', [$txStart, $txEnd])
            ->sum('amount');

        $txExpenses = (float) FinanceTransaction::where('type', 'expense')
            ->whereBetween('transaction_date', [$txStart, $txEnd])
            ->sum('amount');

        $companyIncome = $pnl ? (float) $pnl->total_revenue : $txIncome;
        $companyExpenses = $pnl ? (float) ($pnl->total_cost_of_sales + $pnl->total_operating_expenses + $pnl->total_finance_costs) : ($txExpenses + $totalGross);
        $netProfit = $pnl ? (float) $pnl->net_profit_after_tax : ($companyIncome - $companyExpenses);

        // Tax Payable for Selected Period
        $taxPayable = (float) TaxCalculation::where('period', $selectedMonth)->sum('final_tax_payable');
        if ($taxPayable <= 0 && $pnl) {
            $taxPayable = (float) $pnl->income_tax_expense;
        }

        // --- CHART DATA GENERATION ---

        // 1. Income vs Expenses (Last 6 Months Trend)
        $trendMonths = [];
        $incomeTrend = [];
        $expenseTrend = [];
        $profitTrend = [];

        for ($i = 5; $i >= 0; $i--) {
            $m = Carbon::createFromFormat('Y-m', $selectedMonth)->subMonths($i);
            $ym = $m->format('Y-m');
            $trendMonths[] = $m->format('M Y');

            $mPnl = ProfitLossStatement::where('reporting_month', $ym)->first();
            $mPeriod = PayrollPeriod::where('year_month', $ym)->first();
            $mPayrollGross = $mPeriod ? (float) $mPeriod->records()->sum('gross_salary') : 0.0;

            $inc = $mPnl ? (float) $mPnl->total_revenue : 0.0;
            $exp = $mPnl ? (float) ($mPnl->total_cost_of_sales + $mPnl->total_operating_expenses + $mPnl->total_finance_costs) : $mPayrollGross;
            $prof = $mPnl ? (float) $mPnl->net_profit_after_tax : ($inc - $exp);

            $incomeTrend[] = round($inc / 1000, 1); // in K LKR for readability
            $expenseTrend[] = round($exp / 1000, 1);
            $profitTrend[] = round($prof / 1000, 1);
        }

        // 2. Salary Distribution Bands
        $bandUnder100 = 0;
        $band100to150 = 0;
        $band150to200 = 0;
        $bandOver200 = 0;

        foreach ($payrollRecords as $rec) {
            $b = (float) $rec->basic_salary;
            if ($b < 100000) {
                $bandUnder100++;
            } elseif ($b <= 150000) {
                $band100to150++;
            } elseif ($b <= 200000) {
                $band150to200++;
            } else {
                $bandOver200++;
            }
        }

        if ($payrollRecords->isEmpty()) {
            $allStructs = Employee::where('status', 'active')->with('salaryStructure')->get();
            foreach ($allStructs as $e) {
                $b = (float) ($e->salaryStructure?->basic_salary ?? 0);
                if ($b < 100000) {
                    $bandUnder100++;
                } elseif ($b <= 150000) {
                    $band100to150++;
                } elseif ($b <= 200000) {
                    $band150to200++;
                } else {
                    $bandOver200++;
                }
            }
        }

        // 3. Salary vs Overtime vs Night Payments
        $compBasic = $totalBasic;
        $compOt = $totalOt;
        $compNight = $totalNight;
        $compRemote = $totalRemote;

        // 4. Tax Payable Summary Breakdown
        $taxEmployeeApit = (float) $payrollRecords->sum('employee_tax');
        $taxCompany = $pnl ? (float) $pnl->income_tax_expense : 0.0;
        $taxVat = round($companyIncome * 0.18, 2);

        return view('finance.dashboard', [
            'selectedMonth' => $selectedMonth,
            'previousMonth' => $previousMonth,
            'totalEmployees' => $totalEmployees,
            'totalBasic' => $totalBasic,
            'totalGross' => $totalGross,
            'totalOt' => $totalOt,
            'totalNight' => $totalNight,
            'totalRemote' => $totalRemote,
            'totalDeductions' => $totalDeductions,
            'totalNet' => $totalNet,
            'companyIncome' => $companyIncome,
            'companyExpenses' => $companyExpenses,
            'netProfit' => $netProfit,
            'taxPayable' => $taxPayable,
            'currentPeriod' => $currentPeriod,
            'pnl' => $pnl,
            'trendMonths' => $trendMonths,
            'incomeTrend' => $incomeTrend,
            'expenseTrend' => $expenseTrend,
            'profitTrend' => $profitTrend,
            'salaryBands' => [
                '< 100K' => $bandUnder100,
                '100K - 150K' => $band100to150,
                '150K - 200K' => $band150to200,
                '> 200K' => $bandOver200,
            ],
            'compBasic' => $compBasic,
            'compOt' => $compOt,
            'compNight' => $compNight,
            'compRemote' => $compRemote,
            'taxEmployeeApit' => $taxEmployeeApit,
            'taxCompany' => $taxCompany,
            'taxVat' => $taxVat,
        ]);
    }
}
