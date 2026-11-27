<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\FinanceAuditLog;
use App\Models\Finance\FinanceTransaction;
use App\Models\Finance\Payroll;
use App\Models\Finance\TaxConfiguration;
use App\Services\Finance\AnnualTaxService;
use App\Services\Finance\FinanceSynchronizationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinanceDashboardController extends Controller
{
    public function __construct(
        protected FinanceSynchronizationService $syncService
    ) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $now = Carbon::now();
        $selectedYear = (int) $request->input('year', $now->year);
        $selectedMonth = (int) $request->input('month', $now->month);

        $statement = $this->syncService->getOrInitializeStatement($selectedYear, $selectedMonth);
        $ytd = $this->syncService->getYtdSummary($selectedYear, $selectedMonth);

        $periodDate = Carbon::createFromDate($selectedYear, $selectedMonth, 1)->format('Y-m-d');
        $currentPayroll = Payroll::whereDate('payroll_month', $periodDate)->with('items')->first();

        // Pending payroll info
        $pendingPayrollsCount = Payroll::where('status', 'draft')->orWhere('status', 'under_review')->count();
        $pendingPayrollAmount = (float) Payroll::where('status', 'draft')->orWhere('status', 'under_review')->sum('total_net_salary');

        // Employee EPF Payable (Employee EPF only)
        $employeeEpfPayable = (float) Payroll::where('status', '!=', 'paid')->sum('total_employee_epf');

        // Synchronized Annual Corporate Tax Liability for the selected Year of Assessment
        $assessmentRange = TaxConfiguration::getAssessmentYearRange(
            Carbon::createFromDate($selectedYear, $selectedMonth, 1)
        );
        $taxAssessment = app(AnnualTaxService::class)
            ->syncAnnualAssessment($assessmentRange['label_short'], createIfMissing: false);
        $taxPayable = $taxAssessment ? (float) $taxAssessment->outstanding_tax : 0.00;

        $operatingMarginPercent = $statement->operating_margin;
        $netProfitMarginPercent = $statement->net_profit_margin;

        // Recent 6 months trend for chart/metrics
        $trendMonths = [];
        $trendCurr = Carbon::createFromDate($selectedYear, $selectedMonth, 1)->subMonths(5);
        $targetDate = Carbon::createFromDate($selectedYear, $selectedMonth, 1);

        while ($trendCurr->lessThanOrEqualTo($targetDate)) {
            $trendMonths[] = $this->syncService->getTrendMetricsForMonth($trendCurr);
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
            'taxAssessment',
            'operatingMarginPercent',
            'netProfitMarginPercent',
            'trendMonths',
            'recentTransactions',
            'recentAuditLogs'
        ));
    }
}
