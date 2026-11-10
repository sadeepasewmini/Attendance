<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\FinanceTransaction;
use App\Models\PayrollPeriod;
use App\Models\PayrollRecord;
use App\Models\ProfitLossStatement;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanceReportController extends Controller
{
    /**
     * Display Financial Reports Hub.
     */
    public function index(Request $request): View
    {
        $selectedMonth = $request->input('month', Carbon::now()->format('Y-m'));

        $period = PayrollPeriod::where('year_month', $selectedMonth)->first();
        $pnl = ProfitLossStatement::where('reporting_month', $selectedMonth)->first();

        // Attendance Cost & Overtime Impact Summary
        $otTotalBefore = $period ? (float) $period->records()->sum('ot_payment_before_adjustment') : 0.0;
        $otTotalFinal = $period ? (float) $period->records()->sum('ot_payment_final') : 0.0;
        $otSavings = $period ? (float) $period->records()->sum('ot_adjustment_amount') : 0.0;

        $nightTotalBefore = $period ? (float) $period->records()->sum('night_payment_before_adjustment') : 0.0;
        $nightTotalFinal = $period ? (float) $period->records()->sum('night_payment_final') : 0.0;
        $nightSavings = $period ? (float) $period->records()->sum('night_adjustment_amount') : 0.0;

        $totalPolicySavings = $otSavings + $nightSavings;
        $affectedEmployeesCount = $period ? $period->records()->where('ot_night_reduction_applied', true)->count() : 0;

        return view('finance.reports.index', [
            'selectedMonth' => $selectedMonth,
            'period' => $period,
            'pnl' => $pnl,
            'otTotalBefore' => $otTotalBefore,
            'otTotalFinal' => $otTotalFinal,
            'otSavings' => $otSavings,
            'nightTotalBefore' => $nightTotalBefore,
            'nightTotalFinal' => $nightTotalFinal,
            'nightSavings' => $nightSavings,
            'totalPolicySavings' => $totalPolicySavings,
            'affectedEmployeesCount' => $affectedEmployeesCount,
        ]);
    }

    /**
     * Display Attendance Cost & 50% Reduction Impact Report.
     */
    public function attendanceCostReport(Request $request): View|StreamedResponse|RedirectResponse
    {
        if ($request->input('export') === 'csv') {
            return $this->exportAttendanceCost($request);
        }

        $selectedMonth = $request->input('month', Carbon::now()->format('Y-m'));
        $period = PayrollPeriod::where('year_month', $selectedMonth)->first();
        $records = $period ? PayrollRecord::with('employee')->where('payroll_period_id', $period->id)->get() : collect();

        $otTotalBefore = $period ? (float) $period->records()->sum('ot_payment_before_adjustment') : 0.0;
        $otTotalFinal = $period ? (float) $period->records()->sum('ot_payment_final') : 0.0;
        $otSavings = $period ? (float) $period->records()->sum('ot_adjustment_amount') : 0.0;

        $nightTotalBefore = $period ? (float) $period->records()->sum('night_payment_before_adjustment') : 0.0;
        $nightTotalFinal = $period ? (float) $period->records()->sum('night_payment_final') : 0.0;
        $nightSavings = $period ? (float) $period->records()->sum('night_adjustment_amount') : 0.0;

        $totalPolicySavings = $otSavings + $nightSavings;
        $affectedEmployeesCount = $records->where('ot_night_reduction_applied', true)->count();

        return view('finance.reports.attendance-cost', [
            'selectedMonth' => $selectedMonth,
            'period' => $period,
            'records' => $records,
            'otTotalBefore' => $otTotalBefore,
            'otTotalFinal' => $otTotalFinal,
            'otSavings' => $otSavings,
            'nightTotalBefore' => $nightTotalBefore,
            'nightTotalFinal' => $nightTotalFinal,
            'nightSavings' => $nightSavings,
            'totalPolicySavings' => $totalPolicySavings,
            'affectedEmployeesCount' => $affectedEmployeesCount,
        ]);
    }

    /**
     * Display Cash Flow & Transaction Summary Report.
     */
    public function cashFlowReport(Request $request): View|StreamedResponse
    {
        if ($request->input('export') === 'csv') {
            return $this->exportCashflow($request);
        }

        $start = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $end = $request->input('end_date', Carbon::now()->toDateString());

        $transactions = FinanceTransaction::whereBetween('transaction_date', [$start, $end])
            ->orderByDesc('transaction_date')
            ->paginate(20)
            ->withQueryString();

        $totals = [
            'income' => (float) FinanceTransaction::whereBetween('transaction_date', [$start, $end])->where('type', 'income')->sum('amount'),
            'expense' => (float) FinanceTransaction::whereBetween('transaction_date', [$start, $end])->where('type', 'expense')->sum('amount'),
        ];

        return view('finance.reports.cashflow', [
            'startDate' => $start,
            'endDate' => $end,
            'transactions' => $transactions,
            'totals' => $totals,
        ]);
    }

    /**
     * Export Attendance Cost & Overtime Policy Impact Report.
     */
    public function exportAttendanceCost(Request $request): StreamedResponse|RedirectResponse
    {
        $month = $request->input('month', Carbon::now()->format('Y-m'));
        $period = PayrollPeriod::where('year_month', $month)->first();

        if (! $period) {
            return redirect()->route('finance.reports.attendance-cost', ['month' => $month])
                ->with('error', "No payroll period records found for {$month}. Please calculate payroll first.");
        }

        $records = PayrollRecord::with('employee')->where('payroll_period_id', $period->id)->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"attendance-cost-report-{$month}.csv\"",
        ];

        return response()->stream(function () use ($records, $month) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['INSCRIPT (PRIVATE) LIMITED - ATTENDANCE COST & OVERTIME IMPACT REPORT']);
            fputcsv($handle, ['Reporting Month', $month]);
            fputcsv($handle, ['Attendance Policy Rule', '50% OT and Night Reduction applied if Actual Regular Hours < Required Regular Hours']);
            fputcsv($handle, []);

            fputcsv($handle, [
                'Employee ID',
                'Employee Name',
                'Required Hours',
                'Actual Hours',
                'Hours Status',
                'OT Hours',
                'OT Before Adj (LKR)',
                'OT Adjustment (50%)',
                'OT Final Payable',
                'Night Days',
                'Night Before Adj (LKR)',
                'Night Adjustment (50%)',
                'Night Final Payable',
                'Total Policy Savings (LKR)',
            ]);

            foreach ($records as $r) {
                fputcsv($handle, [
                    $r->employee->employee_id,
                    $r->employee->full_name,
                    number_format($r->required_office_hours, 2),
                    number_format($r->actual_office_hours, 2),
                    $r->ot_night_reduction_applied ? 'Shortage (< Required)' : 'Met (>= Required)',
                    number_format($r->ot_hours, 2),
                    number_format($r->ot_payment_before_adjustment, 2, '.', ''),
                    number_format($r->ot_adjustment_amount, 2, '.', ''),
                    number_format($r->ot_payment_final, 2, '.', ''),
                    $r->night_work_days,
                    number_format($r->night_payment_before_adjustment, 2, '.', ''),
                    number_format($r->night_adjustment_amount, 2, '.', ''),
                    number_format($r->night_payment_final, 2, '.', ''),
                    number_format($r->ot_adjustment_amount + $r->night_adjustment_amount, 2, '.', ''),
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Export Cashflow & Transactions Report.
     */
    public function exportCashflow(Request $request): StreamedResponse
    {
        $start = $request->input('start_date', Carbon::now()->startOfYear()->toDateString());
        $end = $request->input('end_date', Carbon::now()->toDateString());

        $transactions = FinanceTransaction::whereBetween('transaction_date', [$start, $end])
            ->orderBy('transaction_date')
            ->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"cashflow-transactions-{$start}-to-{$end}.csv\"",
        ];

        return response()->stream(function () use ($transactions, $start, $end) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['INSCRIPT (PRIVATE) LIMITED - CASHFLOW & TRANSACTION REPORT']);
            fputcsv($handle, ['Period', "{$start} to {$end}"]);
            fputcsv($handle, []);

            fputcsv($handle, ['Txn Number', 'Date', 'Type', 'Category', 'Payee / Payer', 'Method', 'Reference', 'Amount (LKR)', 'Description']);

            foreach ($transactions as $t) {
                fputcsv($handle, [
                    $t->transaction_number,
                    $t->transaction_date->toDateString(),
                    strtoupper($t->type),
                    $t->category,
                    $t->payee_payer,
                    strtoupper(str_replace('_', ' ', $t->payment_method)),
                    $t->reference_number,
                    number_format($t->amount, 2, '.', ''),
                    $t->description,
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }
}
