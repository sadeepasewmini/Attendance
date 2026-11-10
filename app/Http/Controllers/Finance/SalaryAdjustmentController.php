<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\FinanceAuditLog;
use App\Models\SalaryAdjustment;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SalaryAdjustmentController extends Controller
{
    /**
     * Display authorized monthly salary adjustments.
     */
    public function index(Request $request): View
    {
        $selectedMonth = $request->input('month', Carbon::now()->format('Y-m'));
        $employeeId = $request->input('employee_id');

        $adjustments = SalaryAdjustment::with(['employee', 'creator'])
            ->where('year_month', $selectedMonth)
            ->when($employeeId, fn ($q) => $q->where('employee_id', $employeeId))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $employees = Employee::where('status', 'active')->orderBy('full_name')->get();

        return view('finance.salaries.adjustments', [
            'adjustments' => $adjustments,
            'selectedMonth' => $selectedMonth,
            'employees' => $employees,
            'selectedEmployeeId' => $employeeId,
            'earningCategories' => SalaryAdjustment::EARNING_CATEGORIES,
            'deductionCategories' => SalaryAdjustment::DEDUCTION_CATEGORIES,
        ]);
    }

    /**
     * Store a new authorized salary adjustment.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'year_month' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'type' => ['required', 'in:earning,deduction'],
            'category' => ['required', 'string', 'max:60'],
            'title' => ['required', 'string', 'max:191'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        // Explicit security rule: Basic Salary cannot be adjusted through monthly adjustments
        if (strtolower($validated['category']) === 'basic_salary') {
            return back()->with('error', 'Security Policy Violation: Basic salary is a protected component and cannot be changed through monthly adjustments.');
        }

        $adjustment = SalaryAdjustment::create([
            'employee_id' => $validated['employee_id'],
            'year_month' => $validated['year_month'],
            'type' => $validated['type'],
            'category' => $validated['category'],
            'title' => $validated['title'],
            'amount' => $validated['amount'],
            'description' => $validated['description'],
            'status' => 'approved',
            'created_by' => auth()->id(),
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        FinanceAuditLog::record(
            action: 'salary_adjustment_created',
            entityName: "Salary Adjustment for Employee ID {$adjustment->employee_id}",
            model: $adjustment,
            newValues: $validated
        );

        return back()->with('success', 'Salary adjustment successfully created and added to monthly calculation.');
    }

    /**
     * Remove a salary adjustment.
     */
    public function destroy(int $id): RedirectResponse
    {
        $adjustment = SalaryAdjustment::findOrFail($id);

        FinanceAuditLog::record(
            action: 'salary_adjustment_deleted',
            entityName: "Deleted Salary Adjustment ID {$adjustment->id}",
            model: $adjustment,
            oldValues: $adjustment->toArray()
        );

        $adjustment->delete();

        return back()->with('success', 'Salary adjustment was removed.');
    }
}
