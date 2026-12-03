<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\FinanceCategory;
use App\Models\Finance\MonthlyPlStatement;
use App\Models\Finance\Payroll;
use App\Models\Finance\TaxAssessment;
use App\Models\Finance\TaxConfiguration;
use App\Services\Finance\AnnualTaxService;
use App\Services\Finance\FinanceSynchronizationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class FinanceReportController extends Controller
{
    public function __construct(
        protected FinanceSynchronizationService $syncService
    ) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $selectedMonth = $request->input('month', Carbon::now()->format('Y-m'));
        $date = Carbon::parse($selectedMonth.'-01');

        $statement = $this->syncService->getOrInitializeStatement($date->year, $date->month);
        $assessmentRange = TaxConfiguration::getAssessmentYearRange($date);
        $taxAssessment = app(AnnualTaxService::class)
            ->syncAnnualAssessment($assessmentRange['label_short'], createIfMissing: false);

        $netProfitMarginPercent = $statement->net_profit_margin;

        $availableMonths = Payroll::orderByDesc('payroll_month')->pluck('payroll_month')->map(function ($d) {
            return Carbon::parse($d)->format('Y-m');
        })->unique();

        if ($availableMonths->isEmpty()) {
            $availableMonths = collect([$selectedMonth]);
        }

        return view('admin.finance.reports.index', compact(
            'selectedMonth',
            'availableMonths',
            'statement',
            'taxAssessment',
            'netProfitMarginPercent'
        ));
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
        $curr = finance_currency_code();
        $epfRate = (float) finance_setting('employee_epf_rate', 8.00);
        $penaltyPct = (float) finance_setting('office_reduction_penalty_percent', 50.00);

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ];

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['INSCRIPT (PVT) LTD - Monthly Payroll Summary']);
        fputcsv($handle, ['Month:', $date->format('F Y')]);
        fputcsv($handle, []);
        fputcsv($handle, ['EMP ID', 'Name', "Basic Salary ({$curr})", 'Office Shortfall', "{$penaltyPct}% Reduction", "Additional Earnings ({$curr})", "Gross ({$curr})", "Employee EPF {$epfRate}% ({$curr})", "Other Deductions ({$curr})", "Net Salary ({$curr})"]);

        foreach ($payroll->items as $item) {
            fputcsv($handle, [
                $item->employee->employee_id ?? '',
                $item->employee->full_name ?? '',
                finance_money_raw($item->basic_salary),
                number_format((float) $item->shortfall_hours, 2, '.', '').' hrs',
                $item->is_office_time_reduced ? "YES ({$penaltyPct}%)" : 'NO',
                finance_money_raw($item->total_additional_earnings),
                finance_money_raw($item->gross_salary),
                finance_money_raw($item->employee_epf_amount),
                finance_money_raw($item->other_deductions),
                finance_money_raw($item->net_salary),
            ]);
        }

        fputcsv($handle, [
            'TOTAL',
            '',
            finance_money_raw($payroll->total_basic_salary),
            '',
            '',
            finance_money_raw($payroll->total_additional_earnings),
            finance_money_raw($payroll->total_gross_salary),
            finance_money_raw($payroll->total_employee_epf),
            finance_money_raw($payroll->total_other_deductions),
            finance_money_raw($payroll->total_net_salary),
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
        $curr = finance_currency_code();
        $epfRate = (float) finance_setting('employee_epf_rate', 8.00);

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ];

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ["INSCRIPT (PVT) LTD - Employee EPF ({$epfRate}% Only) Remittance Schedule"]);
        fputcsv($handle, ['Month:', $date->format('F Y')]);
        fputcsv($handle, []);
        fputcsv($handle, ['EMP ID', 'Employee Name', "Gross Salary ({$curr})", 'Employee EPF Rate', "Employee EPF Deducted ({$curr})"]);

        foreach ($payroll->items as $item) {
            fputcsv($handle, [
                $item->employee->employee_id ?? '',
                $item->employee->full_name ?? '',
                finance_money_raw($item->gross_salary),
                number_format($epfRate, 2).'%',
                finance_money_raw($item->employee_epf_amount),
            ]);
        }

        fputcsv($handle, [
            'TOTAL',
            '',
            finance_money_raw($payroll->total_gross_salary),
            '',
            finance_money_raw($payroll->total_employee_epf),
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
        $curr = finance_currency_code();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ];

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ["INSCRIPT (PVT) LTD - Monthly {$type} by Category"]);
        fputcsv($handle, ['Month:', $date->format('F Y')]);
        fputcsv($handle, []);
        fputcsv($handle, ['Category Code', 'Category Name', 'Transaction Count', "Total Amount ({$curr})"]);

        $grandTotal = 0;
        foreach ($categories as $cat) {
            $catTotal = (float) $cat->transactions->sum('amount');
            $grandTotal += $catTotal;
            fputcsv($handle, [
                $cat->code ?? '',
                $cat->name,
                $cat->transactions->count(),
                finance_money_raw($catTotal),
            ]);
        }

        fputcsv($handle, ['TOTAL', '', '', finance_money_raw($grandTotal)]);

        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        return response($content, 200, $headers);
    }

    protected function exportTaxSummary(Carbon $date): Response
    {
        $statement = MonthlyPlStatement::where('year', $date->year)->where('month', $date->month)->first();
        $assessment = TaxAssessment::with(['adjustments', 'payments'])
            ->where('period_month', $date->toDateString())
            ->first();

        if ($statement && $assessment) {
            $assessment = $this->syncService->reconcileDraftAssessmentWithStatement($assessment, $statement);
        }

        $fileName = 'Tax_Summary_'.$date->format('Y_m').'.csv';
        $curr = finance_currency_code();
        $taxRate = (float) ($assessment?->applicable_tax_rate ?? $statement?->tax_rate_percent ?? $this->syncService->resolveTaxRate($date));

        $profitBeforeTax = (float) ($statement?->net_profit ?? $assessment?->accounting_profit_before_tax ?? 0);
        $taxableProfit = (float) ($assessment?->taxable_profit ?? $profitBeforeTax);
        $taxProvision = (float) ($assessment?->estimated_tax_payable ?? $statement?->tax_expense ?? 0);

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ];

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['INSCRIPT (PVT) LTD - Monthly Tax Provision & Assessment']);
        fputcsv($handle, ['Month:', $date->format('F Y')]);
        fputcsv($handle, []);
        fputcsv($handle, ['Metric', "Amount ({$curr})"]);
        fputcsv($handle, ['Total Income', finance_money_raw($statement?->total_income ?? 0)]);
        fputcsv($handle, ['Total Operating Expenses', finance_money_raw($statement?->total_expenses ?? 0)]);
        fputcsv($handle, ['Accounting Profit Before Tax', finance_money_raw($profitBeforeTax)]);
        fputcsv($handle, ['Net Tax Adjustments', finance_money_raw($assessment?->net_tax_adjustments ?? 0)]);
        fputcsv($handle, ['Taxable Profit', finance_money_raw($taxableProfit)]);
        fputcsv($handle, ['Applicable Tax Rate', number_format($taxRate, 2).'%']);
        fputcsv($handle, ['Tax Provision / Liability', finance_money_raw($taxProvision)]);
        fputcsv($handle, ['Tax Payments Made', finance_money_raw($assessment?->tax_payments ?? 0)]);
        fputcsv($handle, ['Outstanding Tax Balance', finance_money_raw($assessment?->outstanding_tax ?? $taxProvision)]);
        fputcsv($handle, ['Net Profit Margin', number_format($statement?->net_profit_margin ?? 0.0, 2).'%']);

        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        return response($content, 200, $headers);
    }
}
