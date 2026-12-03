<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Finance\FinanceAuditLog;
use App\Models\Finance\Payroll;
use App\Models\Finance\PayrollItem;
use App\Models\Finance\SalaryAdjustment;
use App\Services\Finance\PayrollCalculationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SalaryAdjustmentController extends Controller
{
    public function __construct(
        protected PayrollCalculationService $payrollService
    ) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $selectedMonth = $request->input('month', Carbon::now()->format('Y-m'));

        $query = SalaryAdjustment::with(['employee', 'adjuster', 'payrollItem']);

        if ($request->filled('month')) {
            $date = Carbon::parse($selectedMonth.'-01');
            $query->whereYear('payroll_month', $date->year)->whereMonth('payroll_month', $date->month);
        }

        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->input('employee_id'));
        }

        $adjustments = $query->latest()->paginate(20)->withQueryString();
        $employees = Employee::where('status', 'active')->orderBy('full_name')->get();

        return view('admin.finance.adjustments.index', compact('adjustments', 'employees', 'selectedMonth'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $validated = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'payroll_month' => ['required', 'date_format:Y-m'],
            'component' => ['required', 'string', 'in:ot,weekend,wfh,overnight,bonus,allowance,deduction'],
            'original_amount' => ['required', 'numeric'],
            'adjusted_amount' => ['required', 'numeric'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $monthDate = Carbon::parse($validated['payroll_month'].'-01')->toDateString();

        $payroll = Payroll::firstOrCreate(
            ['payroll_month' => $monthDate],
            ['title' => 'Payroll for '.Carbon::parse($monthDate)->format('F Y'), 'status' => 'draft']
        );

        $item = PayrollItem::firstOrCreate(
            ['payroll_id' => $payroll->id, 'employee_id' => $validated['employee_id']],
            ['payslip_number' => 'PAY-'.Carbon::parse($monthDate)->format('Ym').'-EMP'.$validated['employee_id']]
        );

        $difference = round($validated['adjusted_amount'] - $validated['original_amount'], 2);

        $adjustment = SalaryAdjustment::create([
            'payroll_item_id' => $item->id,
            'employee_id' => $validated['employee_id'],
            'payroll_month' => $monthDate,
            'component' => $validated['component'],
            'original_amount' => $validated['original_amount'],
            'adjusted_amount' => $validated['adjusted_amount'],
            'difference' => $difference,
            'reason' => $validated['reason'],
            'adjusted_by' => $request->user()->id,
        ]);

        FinanceAuditLog::log(
            actionType: 'salary_adjustment_created',
            module: 'adjustments',
            recordId: $adjustment->id,
            recordType: SalaryAdjustment::class,
            newValue: $adjustment->toArray(),
            reason: $validated['reason']
        );

        $this->payrollService->recalculateItem($item);

        return redirect()->route('admin.finance.adjustments.index', ['month' => $validated['payroll_month']])
            ->with('success', 'Salary adjustment recorded successfully.');
    }

    public function destroy(Request $request, SalaryAdjustment $adjustment): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $month = Carbon::parse($adjustment->payroll_month)->format('Y-m');
        $item = $adjustment->payrollItem;

        FinanceAuditLog::log(
            actionType: 'salary_adjustment_deleted',
            module: 'adjustments',
            recordId: $adjustment->id,
            recordType: SalaryAdjustment::class,
            oldValue: $adjustment->toArray(),
            reason: 'Adjustment removed by Super Admin'
        );

        $adjustment->delete();

        if ($item) {
            $this->payrollService->recalculateItem($item);
        }

        return redirect()->route('admin.finance.adjustments.index', ['month' => $month])
            ->with('success', 'Salary adjustment removed.');
    }
}
