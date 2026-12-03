<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\EmployeeEpfPayment;
use App\Models\Finance\FinanceAuditLog;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\Payroll;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class EmployeeEpfController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $selectedMonth = $request->input('month', Carbon::now()->format('Y-m'));
        $date = Carbon::parse($selectedMonth.'-01')->toDateString();

        $currentPayroll = Payroll::whereDate('payroll_month', $date)->with('items.employee')->first();
        $currentPayment = EmployeeEpfPayment::whereDate('period_month', $date)->first();

        // Overall monthly EPF records
        $epfMonths = Payroll::select('payroll_month', 'total_gross_salary', 'total_employee_epf', 'status')
            ->orderByDesc('payroll_month')
            ->take(24)
            ->get();

        $payments = EmployeeEpfPayment::orderByDesc('period_month')->take(24)->get()->keyBy(function ($p) {
            return Carbon::parse($p->period_month)->format('Y-m');
        });

        $epfRate = (float) FinanceSetting::get('employee_epf_rate', 8.00);

        return view('admin.finance.epf.index', compact(
            'selectedMonth',
            'currentPayroll',
            'currentPayment',
            'epfMonths',
            'payments',
            'epfRate'
        ));
    }

    public function storeRemittance(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $validated = $request->validate([
            'period_month' => ['required', 'date_format:Y-m'],
            'total_employee_epf_amount' => ['required', 'numeric', 'min:0'],
            'amount_paid' => ['required', 'numeric', 'min:0'],
            'payment_date' => ['required', 'date'],
            'payment_reference' => ['required', 'string', 'max:100'],
            'submission_reference' => ['nullable', 'string', 'max:100'],
            'bank_name' => ['nullable', 'string', 'max:120'],
            'receipt' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $monthDate = Carbon::parse($validated['period_month'].'-01')->toDateString();
        $payroll = Payroll::whereDate('payroll_month', $monthDate)->first();

        $receiptPath = null;
        if ($request->hasFile('receipt')) {
            $receiptPath = $request->file('receipt')->store('epf_receipts', 'public');
        }

        $payment = EmployeeEpfPayment::updateOrCreate(
            ['period_month' => $monthDate],
            [
                'payroll_id' => $payroll?->id,
                'total_employee_epf_amount' => $validated['total_employee_epf_amount'],
                'amount_paid' => $validated['amount_paid'],
                'payment_date' => $validated['payment_date'],
                'payment_reference' => $validated['payment_reference'],
                'submission_reference' => $validated['submission_reference'] ?? null,
                'bank_name' => $validated['bank_name'] ?? null,
                'status' => 'settled',
                'receipt_file_path' => $receiptPath,
                'recorded_by' => $request->user()->id,
                'notes' => $validated['notes'] ?? null,
            ]
        );

        FinanceAuditLog::log(
            actionType: 'employee_epf_remitted',
            module: 'epf',
            recordId: $payment->id,
            recordType: EmployeeEpfPayment::class,
            newValue: $payment->toArray(),
            reason: "Employee EPF remittance settled for {$validated['period_month']}"
        );

        return redirect()->route('admin.finance.epf.index', ['month' => $validated['period_month']])
            ->with('success', 'Employee EPF remittance payment recorded successfully.');
    }

    public function exportSchedule(Request $request): Response
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $selectedMonth = $request->input('month', Carbon::now()->format('Y-m'));
        $date = Carbon::parse($selectedMonth.'-01')->toDateString();

        $payroll = Payroll::whereDate('payroll_month', $date)->with('items.employee')->firstOrFail();
        $csvFileName = "EPF_C_Form_Employee_Only_{$selectedMonth}.csv";

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$csvFileName}\"",
        ];

        $currencyCode = finance_currency_code();
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, [
            'Employee ID',
            'Full Name',
            'EPF Number / NIC',
            "Gross Earnings ({$currencyCode})",
            'Employee Contribution Rate',
            "Employee EPF Deduction (8%) ({$currencyCode})",
        ]);

        foreach ($payroll->items as $item) {
            fputcsv($handle, [
                $item->employee->employee_id ?? '',
                $item->employee->full_name ?? '',
                $item->employee->employee_id ?? '',
                finance_money_raw($item->gross_salary),
                '8%',
                finance_money_raw($item->employee_epf_amount),
            ]);
        }

        // Summary row
        fputcsv($handle, [
            'TOTAL',
            '',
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
}
