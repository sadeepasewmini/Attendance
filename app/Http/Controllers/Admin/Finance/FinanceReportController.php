<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\FinanceCategory;
use App\Models\Finance\MonthlyPlStatement;
use App\Models\Finance\Payroll;
use App\Models\Finance\TaxAssessment;
use App\Services\Finance\MonthlyProfitAndLossService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class FinanceReportController extends Controller
{
    public function __construct(
        protected MonthlyProfitAndLossService $plService
    ) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $selectedMonth = $request->input('month', Carbon::now()->format('Y-m'));
        $date = Carbon::parse($selectedMonth.'-01');

        $availableMonths = Payroll::orderByDesc('payroll_month')->pluck('payroll_month')->map(function ($d) {
            return Carbon::parse($d)->format('Y-m');
        })->unique();

        if ($availableMonths->isEmpty()) {
            $availableMonths = collect([$selectedMonth]);
        }

        return view('admin.finance.reports.index', compact('selectedMonth', 'availableMonths'));
    }

    public function export(Request $request, string $type): Response
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $monthStr = $request->input('month', Carbon::now()->format('Y-m'));
        $date = Carbon::parse($monthStr.'-01');

        return match ($type) {
            'payroll_summary' => $this->exportPayrollSummary($date),
            'epf_schedule' => $this->exportEpfSchedule($date),
            'income_category' => $this->exportCategoryTransactions('income', $date),
            'expense_category' => $this->exportCategoryTransactions('expense', $date),
            'tax_summary' => $this->exportTaxSummary($date),
            default => abort(404, 'Unknown report type'),
        };
    }

    protected function exportPayrollSummary(Carbon $date): Response
    {
        $payroll = Payroll::whereDate('payroll_month', $date->toDateString())->with('items.employee')->firstOrFail();
        $fileName = 'Payroll_Summary_'.$date->format('Y_m').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ];

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['INSCRIPT (PVT) LTD - Monthly Payroll Summary']);
        fputcsv($handle, ['Month:', $date->format('F Y')]);
        fputcsv($handle, []);
        fputcsv($handle, ['EMP ID', 'Name', 'Basic Salary (LKR)', 'Office Shortfall', '50% Reduction', 'Additional Earnings (LKR)', 'Gross (LKR)', 'Employee EPF 8% (LKR)', 'Other Deductions (LKR)', 'Net Salary (LKR)']);

        foreach ($payroll->items as $item) {
            fputcsv($handle, [
                $item->employee->employee_id ?? '',
                $item->employee->full_name ?? '',
                number_format((float) $item->basic_salary, 2, '.', ''),
                number_format((float) $item->shortfall_hours, 2, '.', '').' hrs',
                $item->is_office_time_reduced ? 'YES (50%)' : 'NO',
                number_format((float) $item->total_additional_earnings, 2, '.', ''),
                number_format((float) $item->gross_salary, 2, '.', ''),
                number_format((float) $item->employee_epf_amount, 2, '.', ''),
                number_format((float) $item->other_deductions, 2, '.', ''),
                number_format((float) $item->net_salary, 2, '.', ''),
            ]);
        }

        fputcsv($handle, [
            'TOTAL',
            '',
            number_format((float) $payroll->total_basic_salary, 2, '.', ''),
            '',
            '',
            number_format((float) $payroll->total_additional_earnings, 2, '.', ''),
            number_format((float) $payroll->total_gross_salary, 2, '.', ''),
            number_format((float) $payroll->total_employee_epf, 2, '.', ''),
            number_format((float) $payroll->total_other_deductions, 2, '.', ''),
            number_format((float) $payroll->total_net_salary, 2, '.', ''),
        ]);

        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        return response($content, 200, $headers);
    }

    protected function exportEpfSchedule(Carbon $date): Response
    {
        $payroll = Payroll::whereDate('payroll_month', $date->toDateString())->with('items.employee')->firstOrFail();
        $fileName = 'Employee_EPF_Schedule_'.$date->format('Y_m').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ];

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['INSCRIPT (PVT) LTD - Employee EPF (8% Only) Remittance Schedule']);
        fputcsv($handle, ['Month:', $date->format('F Y')]);
        fputcsv($handle, []);
        fputcsv($handle, ['EMP ID', 'Employee Name', 'Gross Salary (LKR)', 'Employee EPF Rate', 'Employee EPF Deducted (LKR)']);

        foreach ($payroll->items as $item) {
            fputcsv($handle, [
                $item->employee->employee_id ?? '',
                $item->employee->full_name ?? '',
                number_format((float) $item->gross_salary, 2, '.', ''),
                '8.00%',
                number_format((float) $item->employee_epf_amount, 2, '.', ''),
            ]);
        }

        fputcsv($handle, [
            'TOTAL',
            '',
            number_format((float) $payroll->total_gross_salary, 2, '.', ''),
            '',
            number_format((float) $payroll->total_employee_epf, 2, '.', ''),
        ]);

        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        return response($content, 200, $headers);
    }

    protected function exportCategoryTransactions(string $type, Carbon $date): Response
    {
        $categories = FinanceCategory::where('type', $type)->with(['transactions' => function ($q) use ($date) {
            $q->whereYear('accounting_month', $date->year)->whereMonth('accounting_month', $date->month);
        }])->get();

        $fileName = ucfirst($type).'_Report_'.$date->format('Y_m').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ];

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ["INSCRIPT (PVT) LTD - Monthly {$type} by Category"]);
        fputcsv($handle, ['Month:', $date->format('F Y')]);
        fputcsv($handle, []);
        fputcsv($handle, ['Category Code', 'Category Name', 'Transaction Count', 'Total Amount (LKR)']);

        $grandTotal = 0;
        foreach ($categories as $cat) {
            $catTotal = (float) $cat->transactions->sum('amount');
            $grandTotal += $catTotal;
            fputcsv($handle, [
                $cat->code ?? '',
                $cat->name,
                $cat->transactions->count(),
                number_format($catTotal, 2, '.', ''),
            ]);
        }

        fputcsv($handle, ['TOTAL', '', '', number_format($grandTotal, 2, '.', '')]);

        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        return response($content, 200, $headers);
    }

    protected function exportTaxSummary(Carbon $date): Response
    {
        $statement = MonthlyPlStatement::where('year', $date->year)->where('month', $date->month)->first();
        $assessment = TaxAssessment::where('period_month', $date->toDateString())->first();

        $fileName = 'Tax_Summary_'.$date->format('Y_m').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ];

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['INSCRIPT (PVT) LTD - Monthly Tax Provision & Assessment']);
        fputcsv($handle, ['Month:', $date->format('F Y')]);
        fputcsv($handle, []);
        fputcsv($handle, ['Metric', 'Amount (LKR)']);
        fputcsv($handle, ['Accounting Profit Before Tax', number_format((float) ($statement->net_profit ?? 0), 2, '.', '')]);
        fputcsv($handle, ['Applicable Tax Rate', ($statement->tax_rate_percent ?? 30).'%']);
        fputcsv($handle, ['Tax Provision / Liability', number_format((float) ($statement->tax_expense ?? 0), 2, '.', '')]);
        fputcsv($handle, ['Tax Payments Made', number_format((float) ($assessment->tax_payments ?? 0), 2, '.', '')]);
        fputcsv($handle, ['Outstanding Tax Balance', number_format((float) ($assessment->outstanding_tax ?? ($statement->tax_expense ?? 0)), 2, '.', '')]);

        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        return response($content, 200, $headers);
    }
}
