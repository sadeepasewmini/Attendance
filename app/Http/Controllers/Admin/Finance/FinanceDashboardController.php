<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\FinanceAuditLog;
use App\Models\Finance\FinanceTransaction;
use App\Models\Finance\MonthlyPlStatement;
use App\Models\Finance\Payroll;
use App\Models\Finance\TaxAssessment;
use App\Services\Finance\MonthlyProfitAndLossService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinanceDashboardController extends Controller
{
    public function __construct(
        protected MonthlyProfitAndLossService $plService
    ) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $now = Carbon::now();
        $selectedYear = (int) $request->input('year', $now->year);
        $selectedMonth = (int) $request->input('month', $now->month);

        $statement = $this->plService->getOrInitializeStatement($selectedYear, $selectedMonth);
        $ytd = $this->plService->getYtdSummary($selectedYear, $selectedMonth);

        $periodDate = Carbon::createFromDate($selectedYear, $selectedMonth, 1)->format('Y-m-d');
        $currentPayroll = Payroll::whereDate('payroll_month', $periodDate)->with('items')->first();

        // Pending payroll info
        $pendingPayrollsCount = Payroll::where('status', 'draft')->orWhere('status', 'under_review')->count();
        $pendingPayrollAmount = (float) Payroll::where('status', 'draft')->orWhere('status', 'under_review')->sum('total_net_salary');

        // Employee EPF Payable (8% Employee EPF only)
        $employeeEpfPayable = (float) Payroll::where('status', '!=', 'paid')->sum('total_employee_epf');

        // Estimated Tax Liability
        $taxAssessment = TaxAssessment::where('period_month', $periodDate)->first();
        $taxPayable = $taxAssessment ? (float) $taxAssessment->outstanding_tax : (float) $statement->tax_expense;

        // Recent 6 months trend for chart/metrics
        $trendMonths = [];
        $trendCurr = Carbon::createFromDate($selectedYear, $selectedMonth, 1)->subMonths(5);
        $targetDate = Carbon::createFromDate($selectedYear, $selectedMonth, 1);

        while ($trendCurr->lessThanOrEqualTo($targetDate)) {
            $st = MonthlyPlStatement::where('year', $trendCurr->year)
                ->where('month', $trendCurr->month)
                ->first();

            $trendMonths[] = [
                'label' => $trendCurr->format('M Y'),
                'income' => $st ? (float) $st->total_income : 0.0,
                'expenses' => $st ? (float) $st->total_expenses : 0.0,
                'net_profit' => $st ? (float) $st->net_profit : 0.0,
            ];

            $trendCurr->addMonth();
        }

        // Recent Finance Transactions
        $recentTransactions = FinanceTransaction::with('category')
            ->latest('transaction_date')
            ->take(8)
            ->get();

        // Recent Audit Activity
        $recentAuditLogs = FinanceAuditLog::with('user')
            ->latest()
            ->take(6)
            ->get();

        return view('admin.finance.dashboard', compact(
            'selectedYear',
            'selectedMonth',
            'statement',
            'ytd',
            'currentPayroll',
            'pendingPayrollsCount',
            'pendingPayrollAmount',
            'employeeEpfPayable',
            'taxPayable',
            'trendMonths',
            'recentTransactions',
            'recentAuditLogs'
        ));
    }
}
