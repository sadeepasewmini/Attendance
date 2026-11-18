<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\FinanceAuditLog;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\Payroll;
use App\Models\Finance\PayrollItem;
use App\Services\Finance\PayrollCalculationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PayrollController extends Controller
{
    public function __construct(
        protected PayrollCalculationService $payrollService
    ) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $selectedMonth = $request->input('month', Carbon::now()->format('Y-m'));
        $date = Carbon::parse($selectedMonth.'-01')->toDateString();

        $currentPayroll = Payroll::whereDate('payroll_month', $date)
            ->with(['items.employee.shift', 'approver', 'payer'])
            ->first();

        $pastPayrolls = Payroll::orderByDesc('payroll_month')->paginate(12)->withQueryString();

        return view('admin.finance.payroll.index', compact('currentPayroll', 'pastPayrolls', 'selectedMonth'));
    }

    public function generate(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $request->validate([
            'payroll_month' => ['required', 'date_format:Y-m'],
        ]);

        $month = $request->input('payroll_month');
        $dateStr = Carbon::parse($month.'-01')->format('Y-m-d');
        $existing = Payroll::whereDate('payroll_month', $dateStr)->first();

        if ($existing && in_array($existing->status, ['approved', 'paid'], true)) {
            return redirect()->route('admin.finance.payroll.show', $existing)
                ->with('error', "Cannot recalculate payroll: Period is already {$existing->status}.");
        }

        $payroll = $this->payrollService->calculateForMonth($month.'-01');

        return redirect()->route('admin.finance.payroll.show', $payroll)
            ->with('success', "Payroll for {$payroll->title} generated successfully.");
    }

    public function show(Request $request, Payroll $payroll): View
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $payroll->load(['items.employee.shift', 'approver', 'payer']);
        $selectedMonth = $payroll->payroll_month ? $payroll->payroll_month->format('Y-m') : Carbon::now()->format('Y-m');

        return view('admin.finance.payroll.show', compact('payroll', 'selectedMonth'));
    }

    public function payslip(Request $request, Payroll $payroll, PayrollItem $item): View
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $item->load(['employee.shift', 'employee.user', 'adjustments']);
        $currency = FinanceSetting::get('currency_symbol', 'Rs.');

        return view('admin.finance.payroll.payslip', compact('payroll', 'item', 'currency'));
    }

    public function approve(Request $request, Payroll $payroll): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        if ($payroll->isLocked()) {
            return back()->with('error', 'This payroll is locked and cannot be modified.');
        }

        $payroll->update([
            'status' => 'approved',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        FinanceAuditLog::log(
            actionType: 'payroll_approved',
            module: 'payroll',
            recordId: $payroll->id,
            recordType: Payroll::class,
            newValue: ['status' => 'approved', 'approved_by' => $request->user()->id],
            reason: 'Payroll approved by Super Admin'
        );

        return back()->with('success', "Payroll #{$payroll->id} approved successfully.");
    }

    public function markPaid(Request $request, Payroll $payroll): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $validated = $request->validate([
            'payment_reference' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $payroll->update([
            'status' => 'paid',
            'paid_by' => $request->user()->id,
            'paid_at' => now(),
            'payment_reference' => $validated['payment_reference'],
            'notes' => $validated['notes'] ?? $payroll->notes,
        ]);

        $payroll->items()->update(['payment_status' => 'paid']);

        FinanceAuditLog::log(
            actionType: 'payroll_paid',
            module: 'payroll',
            recordId: $payroll->id,
            recordType: Payroll::class,
            newValue: ['status' => 'paid', 'ref' => $validated['payment_reference']],
            reason: 'Payroll disbursed and marked as paid'
        );

        return back()->with('success', "Payroll #{$payroll->id} marked as disbursed/paid.");
    }

    public function export(Request $request, Payroll $payroll): Response
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $payroll->load('items.employee');
        $csvFileName = 'Payroll_'.$payroll->payroll_month->format('Y_m').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$csvFileName}\"",
        ];

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, [
            'Payslip No',
            'Employee ID',
            'Employee Name',
            'Basic Salary (LKR)',
            'Required Office Hours',
            'Actual Office Hours',
            'Shortfall Hours',
            'Office Reduction Applied (50%)',
            'Office Reduction Amount (LKR)',
            'OT Hours',
            'OT Amount (LKR)',
            'Weekend Days',
            'Weekend Amount (LKR)',
            'WFH Days',
            'WFH Allowance (LKR)',
            'Overnight Hours',
            'Overnight Amount (LKR)',
            'Total Additional Earnings (LKR)',
            'Gross Salary (LKR)',
            'Employee EPF 8% (LKR)',
            'Other Deductions (LKR)',
            'Net Salary (LKR)',
            'Company Cost (LKR)',
            'Status',
        ]);

        foreach ($payroll->items as $item) {
            fputcsv($handle, [
                $item->payslip_number,
                $item->employee->employee_id ?? '',
                $item->employee->full_name ?? '',
                number_format((float) $item->basic_salary, 2, '.', ''),
                number_format((float) $item->required_office_hours, 2, '.', ''),
                number_format((float) $item->actual_office_hours, 2, '.', ''),
                number_format((float) $item->shortfall_hours, 2, '.', ''),
                $item->is_office_time_reduced ? 'YES (50%)' : 'NO',
                number_format((float) $item->office_time_deduction_amount, 2, '.', ''),
                number_format((float) $item->ot_hours, 2, '.', ''),
                number_format((float) $item->adjusted_ot_amount, 2, '.', ''),
                number_format((float) $item->weekend_days, 2, '.', ''),
                number_format((float) $item->adjusted_weekend_amount, 2, '.', ''),
                number_format((float) $item->wfh_days, 2, '.', ''),
                number_format((float) $item->adjusted_wfh_allowance, 2, '.', ''),
                number_format((float) $item->overnight_hours, 2, '.', ''),
                number_format((float) $item->adjusted_overnight_amount, 2, '.', ''),
                number_format((float) $item->total_additional_earnings, 2, '.', ''),
                number_format((float) $item->gross_salary, 2, '.', ''),
                number_format((float) $item->employee_epf_amount, 2, '.', ''),
                number_format((float) $item->other_deductions, 2, '.', ''),
                number_format((float) $item->net_salary, 2, '.', ''),
                number_format((float) $item->total_company_cost, 2, '.', ''),
                strtoupper($item->payment_status),
            ]);
        }

        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        return response($content, 200, $headers);
    }
}
