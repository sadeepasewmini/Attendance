<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Payslip;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployeePayslipController extends Controller
{
    /**
     * List current employee's published payslips.
     */
    public function index(Request $request): View
    {
        $user = auth()->user();
        $employee = $user->employee;

        if (! $employee) {
            return view('employee.payslips.index', [
                'employee' => null,
                'payslips' => collect(),
            ]);
        }

        $payslips = Payslip::with(['payrollRecord.payrollPeriod'])
            ->where('employee_id', $employee->id)
            ->where('is_published', true)
            ->orderByDesc('id')
            ->paginate(12);

        return view('employee.payslips.index', [
            'employee' => $employee,
            'payslips' => $payslips,
        ]);
    }

    /**
     * Display a single payslip in browser view.
     */
    public function show(int $id): View
    {
        $payslip = Payslip::with([
            'employee',
            'payrollRecord.payrollPeriod',
            'payrollRecord.components',
        ])->findOrFail($id);

        $this->authorizeView($payslip);

        return view('employee.payslips.show', [
            'payslip' => $payslip,
            'employee' => $payslip->employee,
            'record' => $payslip->payrollRecord,
            'period' => $payslip->payrollRecord?->payrollPeriod,
        ]);
    }

    /**
     * Printable / PDF-ready view of the payslip.
     */
    public function printView(int $id): View
    {
        $payslip = Payslip::with([
            'employee',
            'payrollRecord.payrollPeriod',
            'payrollRecord.components',
        ])->findOrFail($id);

        $this->authorizeView($payslip);

        return view('employee.payslips.print', [
            'payslip' => $payslip,
            'employee' => $payslip->employee,
            'record' => $payslip->payrollRecord,
            'period' => $payslip->payrollRecord?->payrollPeriod,
        ]);
    }

    /**
     * Ensure current user can only view their own payslip unless authorized finance user.
     */
    protected function authorizeView(Payslip $payslip): void
    {
        $user = auth()->user();

        // Admin or Finance role can view any payslip
        if ($user->isAdmin() || $user->hasFinanceAccess()) {
            return;
        }

        // Employee can only view their own published payslip
        $employeeId = $user->employee?->id;
        if (! $employeeId || $payslip->employee_id !== $employeeId) {
            abort(403, 'Unauthorized. You can only view your own published payslips.');
        }

        if (! $payslip->is_published) {
            abort(403, 'This payslip has not yet been published.');
        }
    }
}
