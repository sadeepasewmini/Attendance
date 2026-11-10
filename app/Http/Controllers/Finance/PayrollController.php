<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\FinanceAuditLog;
use App\Models\PayrollPeriod;
use App\Models\PayrollRecord;
use App\Models\Payslip;
use App\Services\PayrollCalculationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PayrollController extends Controller
{
    /**
     * Display payroll periods list.
     */
    public function index(Request $request): View
    {
        $periods = PayrollPeriod::with(['calculator', 'approver'])
            ->withCount('records')
            ->orderBy('year_month', 'desc')
            ->paginate(12);

        return view('finance.payroll.index', [
            'periods' => $periods,
        ]);
    }

    /**
     * Show detailed payroll period view with all employee records.
     */
    public function show(int $id, Request $request): View
    {
        $period = PayrollPeriod::with(['calculator', 'submitter', 'approver', 'payer'])->findOrFail($id);
        $search = $request->input('search');

        $records = PayrollRecord::with(['employee', 'components'])
            ->where('payroll_period_id', $period->id)
            ->when($search, function ($q, $search) {
                $q->whereHas('employee', function ($eq) use ($search) {
                    $eq->where('full_name', 'like', "%{$search}%")
                        ->orWhere('employee_id', 'like', "%{$search}%");
                });
            })
            ->paginate(25)
            ->withQueryString();

        $summary = [
            'total_employees' => $period->records()->count(),
            'total_gross' => (float) $period->records()->sum('gross_salary'),
            'total_basic' => (float) $period->records()->sum('basic_salary'),
            'total_ot' => (float) $period->records()->sum('ot_payment_final'),
            'total_night' => (float) $period->records()->sum('night_payment_final'),
            'total_tax' => (float) $period->records()->sum('employee_tax'),
            'total_deductions' => (float) $period->records()->sum('total_deductions'),
            'total_net' => (float) $period->records()->sum('net_salary'),
            'adjusted_employees_count' => $period->records()->where('ot_night_reduction_applied', true)->count(),
        ];

        return view('finance.payroll.show', [
            'period' => $period,
            'records' => $records,
            'summary' => $summary,
            'search' => $search,
        ]);
    }

    /**
     * Calculate / Generate monthly payroll.
     */
    public function calculate(Request $request): RedirectResponse
    {
        $request->validate([
            'year_month' => ['required', 'regex:/^\d{4}-\d{2}$/'],
        ]);

        $yearMonth = $request->input('year_month');

        // Prevent calculating if already finalized
        $existing = PayrollPeriod::where('year_month', $yearMonth)->first();
        if ($existing && $existing->isLocked()) {
            return back()->with('error', "Payroll period {$yearMonth} is already {$existing->status} and cannot be recalculated.");
        }

        $startDate = Carbon::createFromFormat('Y-m', $yearMonth)->startOfMonth();
        $endDate = Carbon::createFromFormat('Y-m', $yearMonth)->endOfMonth();

        $period = PayrollPeriod::firstOrCreate(
            ['year_month' => $yearMonth],
            [
                'name' => Carbon::createFromFormat('Y-m', $yearMonth)->format('F Y').' Payroll',
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'status' => 'draft',
            ]
        );

        $result = PayrollCalculationService::processPeriodPayroll($period, auth()->id());

        FinanceAuditLog::record(
            action: 'payroll_calculated',
            entityName: "Payroll for {$yearMonth}",
            model: $period,
            newValues: ['processed_count' => $result['processed_count'], 'total_gross' => $result['total_gross']]
        );

        return redirect()->route('finance.payroll.show', $period->id)
            ->with('success', "Payroll for {$yearMonth} calculated successfully across {$result['processed_count']} active employees.");
    }

    /**
     * Submit payroll for approval.
     */
    public function submitForApproval(int $id): RedirectResponse
    {
        $period = PayrollPeriod::findOrFail($id);

        if ($period->isLocked()) {
            return back()->with('error', 'This payroll period is already finalized.');
        }

        $period->update([
            'status' => 'under_review',
            'submitted_at' => now(),
            'submitted_by' => auth()->id(),
        ]);

        FinanceAuditLog::record(
            action: 'payroll_submitted_for_approval',
            entityName: "Payroll Period {$period->name}",
            model: $period
        );

        return back()->with('success', "Payroll {$period->name} submitted for Finance Manager / Admin review and approval.");
    }

    /**
     * Approve payroll and generate published payslips.
     */
    public function approve(int $id): RedirectResponse
    {
        if (! auth()->user()->canApproveFinance()) {
            return back()->with('error', 'Only Finance Managers or Administrators have permission to approve payroll.');
        }

        $period = PayrollPeriod::with('records.employee')->findOrFail($id);

        DB::transaction(function () use ($period) {
            $period->update([
                'status' => 'approved',
                'approved_at' => now(),
                'approved_by' => auth()->id(),
            ]);

            // Create or update payslips for every employee in this approved period
            foreach ($period->records as $record) {
                Payslip::updateOrCreate(
                    ['payroll_record_id' => $record->id],
                    [
                        'employee_id' => $record->employee_id,
                        'payslip_number' => 'PAY-'.str_replace('-', '', $period->year_month).'-'.sprintf('%04d', $record->employee_id),
                        'year_month' => $period->year_month,
                        'is_published' => true,
                        'published_at' => now(),
                        'published_by' => auth()->id(),
                    ]
                );
            }

            FinanceAuditLog::record(
                action: 'payroll_approved',
                entityName: "Approved Payroll Period {$period->name}",
                model: $period
            );
        });

        return back()->with('success', "Payroll {$period->name} approved and locked. Official payslips have been published for employee access.");
    }

    /**
     * Mark approved payroll as Paid.
     */
    public function markAsPaid(int $id, Request $request): RedirectResponse
    {
        if (! auth()->user()->canApproveFinance()) {
            return back()->with('error', 'Only Finance Managers or Administrators can mark payroll as paid.');
        }

        $period = PayrollPeriod::findOrFail($id);

        if ($period->status !== 'approved') {
            return back()->with('error', 'Only approved payroll can be marked as paid.');
        }

        DB::transaction(function () use ($period, $request) {
            $ref = $request->input('payment_reference', 'BANK-DISBURSE-'.str_replace('-', '', $period->year_month));

            $period->update([
                'status' => 'paid',
                'paid_at' => now(),
                'paid_by' => auth()->id(),
                'notes' => $request->input('notes'),
            ]);

            $period->records()->update([
                'payment_status' => 'paid',
                'payment_reference' => $ref,
                'paid_at' => now(),
            ]);

            FinanceAuditLog::record(
                action: 'payroll_marked_paid',
                entityName: "Paid Payroll Period {$period->name}",
                model: $period,
                newValues: ['reference' => $ref]
            );
        });

        return back()->with('success', "Payroll {$period->name} marked as paid successfully.");
    }

    /**
     * Export complete payroll register as CSV.
     */
    public function exportCsv(int $id): StreamedResponse
    {
        $period = PayrollPeriod::findOrFail($id);
        $records = PayrollRecord::with('employee')->where('payroll_period_id', $period->id)->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"payroll-register-{$period->year_month}.csv\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($records, $period) {
            $handle = fopen('php://output', 'w');

            // BOM for UTF-8 Excel compatibility
            fwrite($handle, "\xEF\xBB\xBF");

            // Header Row
            fputcsv($handle, [
                'Employee ID',
                'Employee Name',
                'Designation',
                'Period',
                'Scheduled Days',
                'Present Days',
                'Absent Days',
                'Leave Days',
                'Required Office Hours',
                'Actual Regular Hours',
                'OT Hours',
                'Night Days',
                '50% Reduction Applied',
                'Basic Salary (LKR)',
                'Allowances Total (LKR)',
                'OT Final (LKR)',
                'Night Final (LKR)',
                'Other Earnings (LKR)',
                'Gross Salary (LKR)',
                'Employee Tax / APIT (LKR)',
                'Authorized Deductions (LKR)',
                'Total Deductions (LKR)',
                'Net Salary (LKR)',
                'Payment Status',
                'Payment Method',
            ]);

            foreach ($records as $r) {
                fputcsv($handle, [
                    $r->employee->employee_id,
                    $r->employee->full_name,
                    $r->employee->job_position,
                    $period->year_month,
                    $r->scheduled_working_days,
                    $r->present_days,
                    $r->absent_days,
                    $r->approved_leave_days,
                    number_format($r->required_office_hours, 2),
                    number_format($r->actual_office_hours, 2),
                    number_format($r->ot_hours, 2),
                    $r->night_work_days,
                    $r->ot_night_reduction_applied ? 'YES (50%)' : 'NO (100%)',
                    number_format($r->basic_salary, 2, '.', ''),
                    number_format($r->allowances_total, 2, '.', ''),
                    number_format($r->ot_payment_final, 2, '.', ''),
                    number_format($r->night_payment_final, 2, '.', ''),
                    number_format($r->other_earnings, 2, '.', ''),
                    number_format($r->gross_salary, 2, '.', ''),
                    number_format($r->employee_tax, 2, '.', ''),
                    number_format($r->authorized_deductions_total, 2, '.', ''),
                    number_format($r->total_deductions, 2, '.', ''),
                    number_format($r->net_salary, 2, '.', ''),
                    ucfirst($r->payment_status),
                    strtoupper(str_replace('_', ' ', $r->payment_method)),
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }
}
