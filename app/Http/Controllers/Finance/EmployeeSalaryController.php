<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeSalaryStructure;
use App\Models\FinanceAuditLog;
use App\Models\PayrollPeriod;
use App\Models\PayrollRecord;
use App\Models\SalaryRevision;
use App\Services\PayrollCalculationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EmployeeSalaryController extends Controller
{
    /**
     * Display all employees with their salary, attendance metrics, and payment status.
     */
    public function index(Request $request): View
    {
        $selectedMonth = $request->input('month', Carbon::now()->format('Y-m'));
        $search = $request->input('search');
        $status = $request->input('status', 'active');

        $query = Employee::with(['salaryStructure', 'user'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($search, function ($q, $search) {
                $q->where(function ($sq) use ($search) {
                    $sq->where('full_name', 'like', "%{$search}%")
                        ->orWhere('employee_id', 'like', "%{$search}%")
                        ->orWhere('job_position', 'like', "%{$search}%");
                });
            });

        $employees = $query->paginate(15)->withQueryString();

        // Get payroll records for the month if calculated
        $period = PayrollPeriod::where('year_month', $selectedMonth)->first();
        $records = $period
            ? PayrollRecord::where('payroll_period_id', $period->id)->get()->keyBy('employee_id')
            : collect();

        // Calculate dynamic summary figures for the table
        $employeeRows = $employees->map(function ($emp) use ($records, $selectedMonth) {
            $record = $records->get($emp->id);

            if ($record) {
                return (object) [
                    'employee' => $emp,
                    'record' => $record,
                    'basic_salary' => (float) $record->basic_salary,
                    'allowances' => (float) $record->allowances_total,
                    'attendance_count' => $record->present_days,
                    'required_hours' => (float) $record->required_office_hours,
                    'actual_hours' => (float) $record->actual_office_hours,
                    'ot_amount' => (float) $record->ot_payment_final,
                    'night_payment' => (float) $record->night_payment_final,
                    'wfh_payment' => (float) $record->remote_payment_final,
                    'wfh_hours' => (float) $record->remote_hours,
                    'deductions' => (float) $record->total_deductions,
                    'gross_salary' => (float) $record->gross_salary,
                    'net_salary' => (float) $record->net_salary,
                    'payment_status' => $record->payment_status,
                    'reduction_applied' => $record->ot_night_reduction_applied,
                ];
            }

            // Real-time calculation if period not finalized
            $calc = PayrollCalculationService::calculateEmployeePayroll($emp, $selectedMonth);

            return (object) [
                'employee' => $emp,
                'record' => null,
                'basic_salary' => $calc['basic_salary'],
                'allowances' => $calc['allowances_total'],
                'attendance_count' => $calc['present_days'],
                'required_hours' => $calc['required_office_hours'],
                'actual_hours' => $calc['actual_office_hours'],
                'ot_amount' => $calc['ot_payment_final'],
                'night_payment' => $calc['night_payment_final'],
                'wfh_payment' => $calc['remote_payment_final'],
                'wfh_hours' => $calc['remote_hours'],
                'deductions' => $calc['total_deductions'],
                'gross_salary' => $calc['gross_salary'],
                'net_salary' => $calc['net_salary'],
                'payment_status' => 'pending',
                'reduction_applied' => $calc['ot_night_reduction_applied'],
            ];
        });

        return view('finance.salaries.index', [
            'employees' => $employees,
            'employeeRows' => $employeeRows,
            'selectedMonth' => $selectedMonth,
            'search' => $search,
            'status' => $status,
            'period' => $period,
        ]);
    }

    /**
     * Display a comprehensive employee-specific salary dashboard.
     */
    public function show(int $id, Request $request): View
    {
        $employee = Employee::with(['salaryStructure', 'user', 'salaryRevisions.requester', 'salaryRevisions.approver'])->findOrFail($id);
        $selectedMonth = $request->input('month', Carbon::now()->format('Y-m'));

        // Calculate complete breakdown for the employee in this month
        $breakdown = PayrollCalculationService::calculateEmployeePayroll($employee, $selectedMonth);

        // Fetch payroll record if finalized
        $period = PayrollPeriod::where('year_month', $selectedMonth)->first();
        $record = $period
            ? PayrollRecord::where('payroll_period_id', $period->id)->where('employee_id', $employee->id)->first()
            : null;

        // Historical salary revisions
        $revisions = SalaryRevision::where('employee_id', $employee->id)
            ->with(['requester', 'approver'])
            ->latest()
            ->get();

        return view('finance.salaries.show', [
            'employee' => $employee,
            'selectedMonth' => $selectedMonth,
            'breakdown' => $breakdown,
            'record' => $record,
            'revisions' => $revisions,
        ]);
    }

    /**
     * Submit an authorized basic salary revision request.
     */
    public function requestRevision(Request $request, int $employeeId): RedirectResponse
    {
        $request->validate([
            'new_basic_salary' => ['required', 'numeric', 'min:0'],
            'new_fixed_allowances' => ['nullable', 'numeric', 'min:0'],
            'effective_date' => ['required', 'date'],
            'reason' => ['required', 'string', 'min:5'],
        ]);

        $employee = Employee::with('salaryStructure')->findOrFail($employeeId);
        $structure = $employee->salaryStructure;

        $oldBasic = $structure ? (float) $structure->basic_salary : 0.00;
        $oldAllowances = $structure ? (float) $structure->fixed_allowances : 0.00;
        $newBasic = (float) $request->input('new_basic_salary');
        $newAllowances = (float) $request->input('new_fixed_allowances', $oldAllowances);

        // Auto-approve if user is Admin, otherwise set pending
        $isAdmin = auth()->user()->isAdmin();

        $revision = SalaryRevision::create([
            'employee_id' => $employee->id,
            'old_basic_salary' => $oldBasic,
            'new_basic_salary' => $newBasic,
            'old_fixed_allowances' => $oldAllowances,
            'new_fixed_allowances' => $newAllowances,
            'effective_date' => $request->input('effective_date'),
            'reason' => $request->input('reason'),
            'status' => $isAdmin ? 'approved' : 'pending',
            'requested_by' => auth()->id(),
            'approved_by' => $isAdmin ? auth()->id() : null,
            'approved_at' => $isAdmin ? now() : null,
        ]);

        // If admin, apply directly to salary structure
        if ($isAdmin) {
            EmployeeSalaryStructure::updateOrCreate(
                ['employee_id' => $employee->id],
                [
                    'basic_salary' => $newBasic,
                    'fixed_allowances' => $newAllowances,
                    'hourly_rate' => round($newBasic / 200, 2),
                    'effective_date' => $request->input('effective_date'),
                    'updated_by' => auth()->id(),
                ]
            );

            FinanceAuditLog::record(
                action: 'salary_revision_applied',
                entityName: "Salary Revision for {$employee->full_name}",
                model: $revision,
                oldValues: ['basic_salary' => $oldBasic, 'allowances' => $oldAllowances],
                newValues: ['basic_salary' => $newBasic, 'allowances' => $newAllowances]
            );

            return back()->with('success', 'Basic salary successfully updated to LKR '.number_format($newBasic, 2)." for {$employee->full_name}. Complete revision history recorded.");
        }

        FinanceAuditLog::record(
            action: 'salary_revision_requested',
            entityName: "Salary Revision Request for {$employee->full_name}",
            model: $revision,
            newValues: ['new_basic' => $newBasic, 'reason' => $request->input('reason')]
        );

        return back()->with('success', 'Salary revision of LKR '.number_format($newBasic, 2).' submitted for Administrator approval.');
    }

    /**
     * Admin approves a pending salary revision.
     */
    public function approveRevision(Request $request, int $revisionId): RedirectResponse
    {
        if (! auth()->user()->isAdmin()) {
            return back()->with('error', 'Only Administrators have permission to approve basic salary revisions.');
        }

        $revision = SalaryRevision::with('employee')->findOrFail($revisionId);

        if ($revision->status !== 'pending') {
            return back()->with('error', 'This revision has already been processed.');
        }

        DB::transaction(function () use ($revision) {
            $revision->update([
                'status' => 'approved',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);

            EmployeeSalaryStructure::updateOrCreate(
                ['employee_id' => $revision->employee_id],
                [
                    'basic_salary' => $revision->new_basic_salary,
                    'fixed_allowances' => $revision->new_fixed_allowances,
                    'hourly_rate' => round($revision->new_basic_salary / 200, 2),
                    'effective_date' => $revision->effective_date,
                    'updated_by' => auth()->id(),
                ]
            );

            FinanceAuditLog::record(
                action: 'salary_revision_approved',
                entityName: "Approved Salary Revision for {$revision->employee->full_name}",
                model: $revision,
                oldValues: ['basic_salary' => $revision->old_basic_salary],
                newValues: ['basic_salary' => $revision->new_basic_salary]
            );
        });

        return back()->with('success', 'Salary revision approved. New basic salary of LKR '.number_format($revision->new_basic_salary, 2).' is now active.');
    }

    /**
     * Admin rejects a pending salary revision.
     */
    public function rejectRevision(Request $request, int $revisionId): RedirectResponse
    {
        if (! auth()->user()->isAdmin()) {
            return back()->with('error', 'Only Administrators have permission to reject salary revisions.');
        }

        $revision = SalaryRevision::findOrFail($revisionId);
        $revision->update([
            'status' => 'rejected',
            'rejection_reason' => $request->input('rejection_reason', 'Rejected by administrator.'),
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        FinanceAuditLog::record(
            action: 'salary_revision_rejected',
            entityName: "Rejected Salary Revision ID {$revision->id}",
            model: $revision,
            newValues: ['status' => 'rejected']
        );

        return back()->with('success', 'Salary revision was rejected.');
    }
}
