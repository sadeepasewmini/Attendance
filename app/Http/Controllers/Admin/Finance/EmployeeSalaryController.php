<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\ExtraWork;
use App\Models\Finance\EmployeeSalary;
use App\Models\Finance\FinanceAuditLog;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\Payroll;
use App\Models\Finance\PayrollItem;
use App\Models\Finance\SalaryAdjustment;
use App\Models\Finance\SalaryRevision;
use App\Models\Holiday;
use App\Services\Finance\PayrollCalculationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EmployeeSalaryController extends Controller
{
    protected function resolveDateRange(Request $request): array
    {
        $tz = config('app.timezone', 'Asia/Colombo');
        $now = Carbon::now($tz);

        $range = $request->get('range');

        // Backward compatibility: if month is provided and range is not, use month
        if (! $range && $request->filled('month')) {
            $month = $request->get('month');
            $parsedMonth = Carbon::parse($month.'-01', $tz);
            $startDate = $parsedMonth->copy()->startOfMonth()->startOfDay();
            $endDate = $parsedMonth->copy()->endOfMonth()->endOfDay();

            return [
                'range' => 'month',
                'rangeLabel' => $parsedMonth->format('F Y'),
                'startDate' => $startDate,
                'endDate' => $endDate,
                'dateRangeFormatted' => $startDate->format('F j, Y').' – '.$endDate->format('F j, Y'),
                'month' => $parsedMonth->format('Y-m'),
                'parsedDate' => $parsedMonth,
                'isCustomRange' => false,
            ];
        }

        if (! $range && $request->filled('start_date') && $request->filled('end_date')) {
            $range = 'custom';
        }

        if (! $range) {
            $range = 'this_month';
        }

        switch ($range) {
            case 'today':
                $rangeLabel = 'Today';
                $startDate = $now->copy()->startOfDay();
                $endDate = $now->copy()->endOfDay();
                break;

            case 'yesterday':
                $rangeLabel = 'Yesterday';
                $startDate = $now->copy()->subDay()->startOfDay();
                $endDate = $now->copy()->subDay()->endOfDay();
                break;

            case 'last_7_days':
                $rangeLabel = 'Last 7 Days';
                $startDate = $now->copy()->subDays(6)->startOfDay();
                $endDate = $now->copy()->endOfDay();
                break;

            case 'last_30_days':
                $rangeLabel = 'Last 30 Days';
                $startDate = $now->copy()->subDays(29)->startOfDay();
                $endDate = $now->copy()->endOfDay();
                break;

            case 'this_month':
                $rangeLabel = 'This Month';
                $startDate = $now->copy()->startOfMonth()->startOfDay();
                $endDate = $now->copy()->endOfMonth()->endOfDay();
                break;

            case 'last_month':
                $rangeLabel = 'Last Month';
                $startDate = $now->copy()->subMonthNoOverflow()->startOfMonth()->startOfDay();
                $endDate = $now->copy()->subMonthNoOverflow()->endOfMonth()->endOfDay();
                break;

            case 'last_year':
                $rangeLabel = 'Last Year';
                $startDate = $now->copy()->subYear()->startOfYear()->startOfDay();
                $endDate = $now->copy()->subYear()->endOfYear()->endOfDay();
                break;

            case 'custom':
                $rangeLabel = 'Custom Range';
                if ($request->filled('start_date') && $request->filled('end_date')) {
                    $customStart = Carbon::parse($request->get('start_date'), $tz)->startOfDay();
                    $customEnd = Carbon::parse($request->get('end_date'), $tz)->endOfDay();
                    if ($customStart->lte($customEnd)) {
                        $startDate = $customStart;
                        $endDate = $customEnd;
                    } else {
                        $startDate = $customEnd;
                        $endDate = $customStart;
                    }
                } else {
                    $startDate = $now->copy()->startOfMonth()->startOfDay();
                    $endDate = $now->copy()->endOfMonth()->endOfDay();
                }
                break;

            default:
                $range = 'this_month';
                $rangeLabel = 'This Month';
                $startDate = $now->copy()->startOfMonth()->startOfDay();
                $endDate = $now->copy()->endOfMonth()->endOfDay();
                break;
        }

        $dateRangeFormatted = $startDate->isSameDay($endDate)
            ? $startDate->format('F j, Y')
            : $startDate->format('F j, Y').' – '.$endDate->format('F j, Y');

        return [
            'range' => $range,
            'rangeLabel' => $rangeLabel,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'dateRangeFormatted' => $dateRangeFormatted,
            'month' => $endDate->format('Y-m'),
            'parsedDate' => $endDate->copy()->startOfMonth(),
            'isCustomRange' => ($range === 'custom'),
        ];
    }

    public function index(Request $request): View
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $rangeInfo = $this->resolveDateRange($request);
        $range = $rangeInfo['range'];
        $rangeLabel = $rangeInfo['rangeLabel'];
        $startDate = $rangeInfo['startDate'];
        $endDate = $rangeInfo['endDate'];
        $dateRangeFormatted = $rangeInfo['dateRangeFormatted'];
        $selectedMonth = $rangeInfo['month'];
        $isCustomRange = $rangeInfo['isCustomRange'];

        $startDateStr = $startDate->toDateString();
        $endDateStr = $endDate->toDateString();
        $daysInPeriod = (int) round($startDate->diffInDays($endDate) + 1);
        $isFullMonth = (! $isCustomRange) && $startDate->isSameDay($startDate->copy()->startOfMonth()) && $endDate->isSameDay($startDate->copy()->endOfMonth());

        $payroll = $isFullMonth
            ? Payroll::whereDate('payroll_month', $startDate->copy()->startOfMonth()->toDateString())->first()
            : null;

        $payrollItems = $payroll
            ? $payroll->items()->with('payroll')->get()->keyBy('employee_id')
            : collect();

        $query = Employee::with(['salary', 'shift', 'user']);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('employee_id', 'like', "%{$search}%")
                    ->orWhere('job_position', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $employees = $query->orderBy('employee_id')->paginate(15)->withQueryString();
        $employeeIds = $employees->pluck('id');

        $holidays = Holiday::getActiveHolidayDatesInRange($startDate, $endDate);

        $workingDaysInPeriod = 0;
        $cur = $startDate->copy();
        while ($cur->lessThanOrEqualTo($endDate)) {
            $dStr = $cur->format('Y-m-d');
            if (! $cur->isWeekend() && ! in_array($dStr, $holidays, true)) {
                $workingDaysInPeriod++;
            }
            $cur->addDay();
        }

        $payrollCalcService = app(PayrollCalculationService::class);

        $defaultOtRate = (float) FinanceSetting::get('default_ot_hourly_rate', 650.00);
        $defaultWeekendRate = (float) FinanceSetting::get('default_weekend_daily_rate', 5000.00);
        $defaultWfhRate = (float) FinanceSetting::get('default_wfh_daily_allowance', 2000.00);
        $defaultNightRate = (float) FinanceSetting::get('default_overnight_hourly_rate', 750.00);
        $defaultHolidayRate = (float) FinanceSetting::get('default_holiday_daily_rate', 5000.00);
        $penaltyPercent = (float) FinanceSetting::get('office_reduction_penalty_percent', 50.00);
        $epfRate = (float) FinanceSetting::get('employee_epf_rate', 8.00);

        // Auto-recalculate payroll if any employee's salary profile, finance settings, or adjustments were updated
        if ($isFullMonth && $payroll && ! $payroll->isLocked() && ! in_array($payroll->status, ['approved', 'paid'], true)) {
            $latestSettingUpdate = FinanceSetting::max('updated_at');
            $settingChanged = $latestSettingUpdate && Carbon::parse($latestSettingUpdate)->greaterThan($payroll->updated_at);
            $latestAdjUpdate = SalaryAdjustment::whereDate('payroll_month', $startDate->copy()->startOfMonth()->toDateString())->max('updated_at');
            $adjChanged = $latestAdjUpdate && Carbon::parse($latestAdjUpdate)->greaterThan($payroll->updated_at);

            $needsSync = $settingChanged || $adjChanged;
            if (! $needsSync) {
                foreach ($employees as $emp) {
                    $sal = $emp->salary;
                    $pi = $payrollItems->get($emp->id);
                    if ($sal && $pi && $sal->updated_at && $pi->updated_at && $sal->updated_at->greaterThan($pi->updated_at)) {
                        $needsSync = true;
                        break;
                    }
                    if ($pi) {
                        $expectedHours = $payrollCalcService->calculateRequiredOfficeHoursForRange($emp, $startDate, $endDate, $holidays);
                        if (abs((float) $pi->required_office_hours - (float) $expectedHours) > 0.01) {
                            $needsSync = true;
                            break;
                        }
                    }
                }
            }
            if ($needsSync) {
                $payrollCalcService->calculateForMonth($startDate->format('Y-m'));
                $payrollItems = $payroll->items()->with('payroll')->get()->keyBy('employee_id');
            }
        }

        $rates = compact(
            'defaultOtRate',
            'defaultWeekendRate',
            'defaultWfhRate',
            'defaultNightRate',
            'defaultHolidayRate',
            'penaltyPercent',
            'epfRate'
        );

        $employeeHolidayRates = FinanceSetting::where('key', 'like', 'employee_holiday_daily_rate_%')
            ->pluck('value', 'key')
            ->mapWithKeys(fn ($val, $key) => [(int) str_replace('employee_holiday_daily_rate_', '', $key) => (float) $val])
            ->all();
        $rates['employeeHolidayRates'] = $employeeHolidayRates;

        $monthlyCounts = $this->calculateEmployeePeriodMetrics(
            $employees,
            $startDate,
            $endDate,
            $holidays,
            $isFullMonth,
            $payrollItems,
            $payrollCalcService,
            $rates
        );

        return view('admin.finance.salaries.index', compact(
            'employees',
            'selectedMonth',
            'payroll',
            'payrollItems',
            'monthlyCounts',
            'range',
            'rangeLabel',
            'startDate',
            'endDate',
            'startDateStr',
            'endDateStr',
            'dateRangeFormatted',
            'daysInPeriod',
            'workingDaysInPeriod',
            'isCustomRange',
            'isFullMonth',
            'defaultOtRate',
            'defaultWeekendRate',
            'defaultWfhRate',
            'defaultNightRate',
            'defaultHolidayRate',
            'employeeHolidayRates',
            'penaltyPercent',
            'epfRate'
        ));
    }

    public function export(Request $request): Response
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $rangeInfo = $this->resolveDateRange($request);
        $range = $rangeInfo['range'];
        $rangeLabel = $rangeInfo['rangeLabel'];
        $startDate = $rangeInfo['startDate'];
        $endDate = $rangeInfo['endDate'];
        $datePeriodFormatted = $rangeInfo['dateRangeFormatted'];
        $selectedMonth = $rangeInfo['month'];
        $isCustomRange = $rangeInfo['isCustomRange'];

        $startDateStr = $startDate->toDateString();
        $endDateStr = $endDate->toDateString();
        $isFullMonth = (! $isCustomRange) && $startDate->isSameDay($startDate->copy()->startOfMonth()) && $endDate->isSameDay($startDate->copy()->endOfMonth());

        $payroll = $isFullMonth
            ? Payroll::whereDate('payroll_month', $startDate->copy()->startOfMonth()->toDateString())->first()
            : null;

        $payrollItems = $payroll
            ? $payroll->items()->with('payroll')->get()->keyBy('employee_id')
            : collect();

        $query = Employee::with(['salary', 'shift']);
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('employee_id', 'like', "%{$search}%")
                    ->orWhere('job_position', 'like', "%{$search}%");
            });
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $employees = $query->orderBy('employee_id')->get();
        $employeeIds = $employees->pluck('id');

        $holidays = Holiday::getActiveHolidayDatesInRange($startDate, $endDate);

        $payrollCalcService = app(PayrollCalculationService::class);

        $defaultOtRate = (float) FinanceSetting::get('default_ot_hourly_rate', 650.00);
        $defaultWeekendRate = (float) FinanceSetting::get('default_weekend_daily_rate', 5000.00);
        $defaultWfhRate = (float) FinanceSetting::get('default_wfh_daily_allowance', 2000.00);
        $defaultNightRate = (float) FinanceSetting::get('default_overnight_hourly_rate', 750.00);
        $defaultHolidayRate = (float) FinanceSetting::get('default_holiday_daily_rate', 5000.00);
        $penaltyPercent = (float) FinanceSetting::get('office_reduction_penalty_percent', 50.00);
        $epfRate = (float) FinanceSetting::get('employee_epf_rate', 8.00);

        // Auto-recalculate payroll if any employee's salary profile, finance settings, or adjustments were updated
        if ($isFullMonth && $payroll && ! $payroll->isLocked() && ! in_array($payroll->status, ['approved', 'paid'], true)) {
            $latestSettingUpdate = FinanceSetting::max('updated_at');
            $settingChanged = $latestSettingUpdate && Carbon::parse($latestSettingUpdate)->greaterThan($payroll->updated_at);
            $latestAdjUpdate = SalaryAdjustment::whereDate('payroll_month', $startDate->copy()->startOfMonth()->toDateString())->max('updated_at');
            $adjChanged = $latestAdjUpdate && Carbon::parse($latestAdjUpdate)->greaterThan($payroll->updated_at);

            $needsSync = $settingChanged || $adjChanged;
            if (! $needsSync) {
                foreach ($employees as $emp) {
                    $sal = $emp->salary;
                    $pi = $payrollItems->get($emp->id);
                    if ($sal && $pi && $sal->updated_at && $pi->updated_at && $sal->updated_at->greaterThan($pi->updated_at)) {
                        $needsSync = true;
                        break;
                    }
                    if ($pi) {
                        $expectedHours = $payrollCalcService->calculateRequiredOfficeHoursForRange($emp, $startDate, $endDate, $holidays);
                        if (abs((float) $pi->required_office_hours - (float) $expectedHours) > 0.01) {
                            $needsSync = true;
                            break;
                        }
                    }
                }
            }
            if ($needsSync) {
                $payrollCalcService->calculateForMonth($startDate->format('Y-m'));
                $payrollItems = $payroll->items()->with('payroll')->get()->keyBy('employee_id');
            }
        }

        $rates = compact(
            'defaultOtRate',
            'defaultWeekendRate',
            'defaultWfhRate',
            'defaultNightRate',
            'defaultHolidayRate',
            'penaltyPercent',
            'epfRate'
        );

        $monthlyCounts = $this->calculateEmployeePeriodMetrics(
            $employees,
            $startDate,
            $endDate,
            $holidays,
            $isFullMonth,
            $payrollItems,
            $payrollCalcService,
            $rates
        );

        $filename = "employee-salaries-{$startDateStr}-to-{$endDateStr}.csv";
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $curr = finance_currency_code();
        $epfRate = (float) finance_setting('employee_epf_rate', 8.00);

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, [
            'Employee ID',
            'Employee Name',
            'Job Position',
            'Date Period',
            "Basic Salary ({$curr})",
            'Required Office Hours',
            'Actual Office Hours',
            'Shortfall Office Hours',
            "OT Rate/Hr ({$curr})",
            'OT Hours Count',
            "Weekend Rate/Day ({$curr})",
            'Weekend Days Count',
            "WFH Rate/Day ({$curr})",
            'WFH Days Count',
            "Night Rate/Day ({$curr})",
            'Night Days Count',
            "Final Total Salary / Net ({$curr})",
            "Gross Salary ({$curr})",
            "Employee EPF {$epfRate}% ({$curr})",
            'Salary Basis / Month',
            'Bank Name',
            'Account Number',
            'Status',
        ]);

        foreach ($employees as $emp) {
            $salary = $emp->salary;
            $basic = (float) ($salary->basic_salary ?? 0);
            $counts = $monthlyCounts[$emp->id] ?? [];
            $reqHours = (float) ($counts['required_office_hours'] ?? 0.0);
            $actHours = (float) ($counts['actual_office_hours'] ?? 0.0);
            $shortfall = (float) ($counts['shortfall_hours'] ?? 0.0);
            $otCount = (float) ($counts['ot_hours'] ?? 0.0);
            $weekendCount = (float) ($counts['weekend_days'] ?? 0.0);
            $wfhCount = (float) ($counts['wfh_days'] ?? 0.0);
            $nightCount = (float) ($counts['night_days'] ?? 0.0);
            $finalTotalSalary = (float) ($counts['net_salary'] ?? 0.0);
            $grossSalary = (float) ($counts['gross_salary'] ?? 0.0);
            $epfAmount = (float) ($counts['epf_amount'] ?? 0.0);

            $pItem = ($isFullMonth && $payrollItems->has($emp->id)) ? $payrollItems->get($emp->id) : null;
            $basis = $pItem?->payroll ? 'Payroll '.Carbon::parse($pItem->payroll->payroll_month)->format('M Y') : ($isFullMonth ? 'Estimated Month Net' : 'Estimated Period Net');
            $isActive = ($emp->status === 'active') && ($salary ? (bool) $salary->is_active : true);

            fputcsv($handle, [
                $emp->employee_id,
                $emp->full_name,
                $emp->job_position,
                $datePeriodFormatted,
                finance_money_raw($basic),
                number_format($reqHours, 2, '.', ''),
                number_format($actHours, 2, '.', ''),
                number_format($shortfall, 2, '.', ''),
                finance_money_raw((float) ($salary->ot_hourly_rate ?? $defaultOtRate)),
                number_format($otCount, 2, '.', ''),
                finance_money_raw((float) ($salary->weekend_daily_rate ?? $defaultWeekendRate)),
                number_format($weekendCount, 2, '.', ''),
                finance_money_raw((float) ($salary->wfh_daily_allowance ?? $defaultWfhRate)),
                number_format($wfhCount, 2, '.', ''),
                finance_money_raw((float) ($salary->overnight_hourly_rate ?? $defaultNightRate)),
                number_format($nightCount, 2, '.', ''),
                finance_money_raw($finalTotalSalary),
                finance_money_raw($grossSalary),
                finance_money_raw($epfAmount),
                $basis,
                $salary->bank_name ?? '',
                $salary->account_number ?? '',
                $isActive ? 'Active' : 'Inactive',
            ]);
        }

        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        return response($content, 200, $headers);
    }

    public function edit(Request $request, Employee $employee): View
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $salary = $employee->salary ?: new EmployeeSalary(['employee_id' => $employee->id]);
        $revisions = SalaryRevision::where('employee_id', $employee->id)
            ->with('approver')
            ->latest('effective_date')
            ->get();

        $defaultOtRate = (float) FinanceSetting::get('default_ot_hourly_rate', 650.00);
        $defaultWeekendRate = (float) FinanceSetting::get('default_weekend_daily_rate', 5000.00);
        $defaultWfhRate = (float) FinanceSetting::get('default_wfh_daily_allowance', 2000.00);
        $defaultNightRate = (float) FinanceSetting::get('default_overnight_hourly_rate', 750.00);
        $defaultHolidayRate = (float) FinanceSetting::get('default_holiday_daily_rate', 5000.00);
        $holidayRateOverride = FinanceSetting::get("employee_holiday_daily_rate_{$employee->id}");

        return view('admin.finance.salaries.edit', compact(
            'employee',
            'salary',
            'revisions',
            'defaultOtRate',
            'defaultWeekendRate',
            'defaultWfhRate',
            'defaultNightRate',
            'defaultHolidayRate',
            'holidayRateOverride'
        ));
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $validated = $request->validate([
            'basic_salary' => ['required', 'numeric', 'min:0'],
            'ot_hourly_rate' => ['nullable', 'numeric', 'min:0'],
            'weekend_daily_rate' => ['nullable', 'numeric', 'min:0'],
            'wfh_daily_allowance' => ['nullable', 'numeric', 'min:0'],
            'overnight_hourly_rate' => ['nullable', 'numeric', 'min:0'],
            'holiday_daily_rate' => ['nullable', 'numeric', 'min:0'],
            'bank_name' => ['nullable', 'string', 'max:120'],
            'account_number' => ['nullable', 'string', 'max:60'],
            'account_name' => ['nullable', 'string', 'max:150'],
            'branch_name' => ['nullable', 'string', 'max:120'],
            'payment_method' => ['required', 'string', 'in:bank_transfer,cash,cheque'],
            'is_active' => ['boolean'],
            'revision_reason' => ['nullable', 'string', 'max:500'],
            'effective_date' => ['nullable', 'date'],
        ]);

        DB::transaction(function () use ($validated, $employee, $request) {
            $salary = $employee->salary;
            $oldBasic = $salary ? (float) $salary->basic_salary : 0.00;
            $newBasic = (float) $validated['basic_salary'];

            $isNew = ! $salary;

            $salary = EmployeeSalary::updateOrCreate(
                ['employee_id' => $employee->id],
                [
                    'basic_salary' => $newBasic,
                    'ot_hourly_rate' => $validated['ot_hourly_rate'] ?? null,
                    'weekend_daily_rate' => $validated['weekend_daily_rate'] ?? null,
                    'wfh_daily_allowance' => $validated['wfh_daily_allowance'] ?? null,
                    'overnight_hourly_rate' => $validated['overnight_hourly_rate'] ?? null,
                    'bank_name' => $validated['bank_name'] ?? null,
                    'account_number' => $validated['account_number'] ?? null,
                    'account_name' => $validated['account_name'] ?? null,
                    'branch_name' => $validated['branch_name'] ?? null,
                    'payment_method' => $validated['payment_method'],
                    'is_active' => $request->boolean('is_active', true),
                ]
            );

            $holidayKey = "employee_holiday_daily_rate_{$employee->id}";
            if (isset($validated['holiday_daily_rate']) && $validated['holiday_daily_rate'] !== '') {
                FinanceSetting::set($holidayKey, (float) $validated['holiday_daily_rate'], 'payroll');
            } else {
                FinanceSetting::where('key', $holidayKey)->delete();
            }

            // Record revision if basic salary changed
            if (! $isNew && abs($oldBasic - $newBasic) > 0.01) {
                SalaryRevision::create([
                    'employee_id' => $employee->id,
                    'previous_basic_salary' => $oldBasic,
                    'revised_basic_salary' => $newBasic,
                    'effective_date' => $validated['effective_date'] ?: now()->toDateString(),
                    'reason' => $validated['revision_reason'] ?: 'Salary profile updated by Super Admin',
                    'approved_by' => $request->user()->id,
                ]);

                FinanceAuditLog::log(
                    actionType: 'salary_revised',
                    module: 'salaries',
                    recordId: $salary->id,
                    recordType: EmployeeSalary::class,
                    oldValue: ['basic_salary' => $oldBasic],
                    newValue: ['basic_salary' => $newBasic],
                    reason: $validated['revision_reason'] ?: 'Salary revised by Super Admin'
                );
            } else {
                FinanceAuditLog::log(
                    actionType: $isNew ? 'salary_profile_created' : 'salary_profile_updated',
                    module: 'salaries',
                    recordId: $salary->id,
                    recordType: EmployeeSalary::class,
                    newValue: $validated,
                    reason: 'Salary profile configured'
                );
            }
        });

        // Automatically recalculate current payroll month to keep employee salary profiles and payrolls in sync
        try {
            $currentMonth = Carbon::now()->format('Y-m');
            app(PayrollCalculationService::class)->calculateForMonth($currentMonth);
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('admin.finance.salaries.index')
            ->with('success', "Salary profile for {$employee->full_name} updated successfully.");
    }

    public function modify(Request $request, Employee $employee): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $validated = $request->validate([
            'basic_salary' => ['required', 'numeric', 'min:0'],
            'ot_hourly_rate' => ['nullable', 'numeric', 'min:0'],
            'weekend_daily_rate' => ['nullable', 'numeric', 'min:0'],
            'wfh_daily_allowance' => ['nullable', 'numeric', 'min:0'],
            'overnight_hourly_rate' => ['nullable', 'numeric', 'min:0'],
            'holiday_daily_rate' => ['nullable', 'numeric', 'min:0'],
            'revision_reason' => ['nullable', 'string', 'max:500'],
            'month' => ['nullable', 'string', 'max:7'],
            'adjustment_type' => ['nullable', 'string', 'in:none,bonus,allowance,deduction,ot,weekend,wfh,overnight'],
            'adjustment_amount' => ['nullable', 'numeric'],
            'adjustment_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $monthStr = $validated['month'] ?? Carbon::now()->format('Y-m');
        $monthDate = Carbon::parse($monthStr.'-01')->toDateString();

        DB::transaction(function () use ($validated, $employee, $request, $monthDate) {
            $salary = $employee->salary;
            $oldBasic = $salary ? (float) $salary->basic_salary : 0.00;
            $newBasic = (float) $validated['basic_salary'];
            $isNew = ! $salary;

            $salary = EmployeeSalary::updateOrCreate(
                ['employee_id' => $employee->id],
                [
                    'basic_salary' => $newBasic,
                    'ot_hourly_rate' => $validated['ot_hourly_rate'] ?? null,
                    'weekend_daily_rate' => $validated['weekend_daily_rate'] ?? null,
                    'wfh_daily_allowance' => $validated['wfh_daily_allowance'] ?? null,
                    'overnight_hourly_rate' => $validated['overnight_hourly_rate'] ?? null,
                    'is_active' => true,
                ]
            );

            $holidayKey = "employee_holiday_daily_rate_{$employee->id}";
            if (isset($validated['holiday_daily_rate']) && $validated['holiday_daily_rate'] !== '') {
                FinanceSetting::set($holidayKey, (float) $validated['holiday_daily_rate'], 'payroll');
            } else {
                FinanceSetting::where('key', $holidayKey)->delete();
            }

            // Record revision if basic salary changed
            if (! $isNew && abs($oldBasic - $newBasic) > 0.01) {
                SalaryRevision::create([
                    'employee_id' => $employee->id,
                    'previous_basic_salary' => $oldBasic,
                    'revised_basic_salary' => $newBasic,
                    'effective_date' => now()->toDateString(),
                    'reason' => $validated['revision_reason'] ?: 'Salary revised from Employee Salaries table',
                    'approved_by' => $request->user()->id,
                ]);

                FinanceAuditLog::log(
                    actionType: 'salary_revised',
                    module: 'salaries',
                    recordId: $salary->id,
                    recordType: EmployeeSalary::class,
                    oldValue: ['basic_salary' => $oldBasic],
                    newValue: ['basic_salary' => $newBasic],
                    reason: $validated['revision_reason'] ?: 'Modified from Employee Salaries table'
                );
            }

            // If a one-off monthly adjustment was provided
            if (! empty($validated['adjustment_type']) && $validated['adjustment_type'] !== 'none' && ! empty($validated['adjustment_amount']) && (float) $validated['adjustment_amount'] != 0.0) {
                $payroll = Payroll::firstOrCreate(
                    ['payroll_month' => $monthDate],
                    ['title' => 'Payroll for '.Carbon::parse($monthDate)->format('F Y'), 'status' => 'draft']
                );

                $item = PayrollItem::firstOrCreate(
                    ['payroll_id' => $payroll->id, 'employee_id' => $employee->id],
                    ['payslip_number' => 'PAY-'.Carbon::parse($monthDate)->format('Ym').'-EMP'.$employee->id]
                );

                $adjAmt = (float) $validated['adjustment_amount'];
                $comp = $validated['adjustment_type'];
                $diff = ($comp === 'deduction') ? -abs($adjAmt) : abs($adjAmt);

                SalaryAdjustment::create([
                    'payroll_item_id' => $item->id,
                    'employee_id' => $employee->id,
                    'payroll_month' => $monthDate,
                    'component' => $comp,
                    'original_amount' => 0.00,
                    'adjusted_amount' => $diff,
                    'difference' => $diff,
                    'reason' => $validated['adjustment_reason'] ?: 'Manual adjustment from Salaries table',
                    'adjusted_by' => $request->user()->id,
                ]);

                FinanceAuditLog::log(
                    actionType: 'salary_adjustment_created',
                    module: 'adjustments',
                    recordId: $item->id,
                    recordType: SalaryAdjustment::class,
                    newValue: [
                        'employee_id' => $employee->id,
                        'component' => $comp,
                        'difference' => $diff,
                        'month' => $monthDate,
                    ],
                    reason: $validated['adjustment_reason'] ?: 'Manual adjustment from Salaries table'
                );
            }
        });

        // Auto-recalculate payroll for this month so table updates immediately
        try {
            app(PayrollCalculationService::class)->calculateForMonth($monthStr);
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->back()->with('success', "Salary for {$employee->full_name} updated and recalculated successfully.");
    }

    /**
     * Calculate period metrics for employees across any date range with deduplicated dates
     * and strictly worked attendance records.
     */
    protected function calculateEmployeePeriodMetrics(
        $employees,
        Carbon $startDate,
        Carbon $endDate,
        array $holidays,
        bool $isFullMonth,
        $payrollItems,
        PayrollCalculationService $payrollCalcService,
        array $rates
    ): array {
        $startDateStr = $startDate->toDateString();
        $endDateStr = $endDate->toDateString();
        $employeeIds = $employees->pluck('id');

        $attendancesByEmp = Attendance::whereBetween('attendance_date', [$startDateStr, $endDateStr])
            ->whereIn('employee_id', $employeeIds)
            ->get()
            ->groupBy('employee_id');

        $extraWorksByEmp = ExtraWork::whereBetween('work_date', [$startDateStr, $endDateStr])
            ->whereIn('employee_id', $employeeIds)
            ->where('status', 'approved')
            ->get()
            ->groupBy('employee_id');

        $adjustmentsByEmp = SalaryAdjustment::whereIn('employee_id', $employeeIds)
            ->whereBetween('payroll_month', [
                $startDate->copy()->startOfMonth()->toDateString(),
                $endDate->copy()->endOfMonth()->toDateString(),
            ])
            ->get()
            ->groupBy('employee_id');

        $defaultOtRate = $rates['defaultOtRate'];
        $defaultWeekendRate = $rates['defaultWeekendRate'];
        $defaultWfhRate = $rates['defaultWfhRate'];
        $defaultNightRate = $rates['defaultNightRate'];
        $defaultHolidayRate = $rates['defaultHolidayRate'] ?? 5000.00;
        $employeeHolidayRates = $rates['employeeHolidayRates'] ?? [];
        $penaltyPercent = $rates['penaltyPercent'];
        $epfRate = $rates['epfRate'];

        $metrics = [];
        foreach ($employees as $emp) {
            $salary = $emp->salary;
            $basic = (float) ($salary->basic_salary ?? 0);
            $empAtts = $attendancesByEmp->get($emp->id, collect());
            $empExtras = $extraWorksByEmp->get($emp->id, collect());
            $empAdjustments = $adjustmentsByEmp->get($emp->id, collect());

            $holidayAttDates = $empAtts->filter(function ($a) use ($holidays) {
                $dStr = Carbon::parse($a->attendance_date)->toDateString();

                return in_array($dStr, $holidays, true)
                    && in_array($a->status, ['present', 'late', 'half_day'], true)
                    && (((float) $a->working_hours > 0) || ((float) $a->regular_hours > 0) || $a->check_in !== null);
            })->map(fn ($a) => Carbon::parse($a->attendance_date)->toDateString())->all();

            $holidayExtraDates = $empExtras->filter(function ($e) use ($holidays) {
                $dStr = Carbon::parse($e->work_date)->toDateString();

                return $e->work_type === 'holiday' || in_array($dStr, $holidays, true);
            })->map(fn ($e) => Carbon::parse($e->work_date)->toDateString())->all();

            $holidayCount = (float) count(array_unique(array_merge($holidayAttDates, $holidayExtraDates)));
            $adjustmentAmount = round((float) $empAdjustments->sum('difference'), 2);
            $adjustmentCount = $empAdjustments->count();
            $bonusAdjustmentAmount = round((float) $empAdjustments->whereIn('component', ['bonus', 'allowance'])->sum('difference'), 2);
            $deductionAdjustmentAmount = round((float) $empAdjustments->where('component', 'deduction')->sum(fn ($adj) => abs((float) $adj->difference)), 2);
            $adjustmentItems = $empAdjustments->map(function ($adj) {
                $comp = strtolower((string) $adj->component);
                $label = match ($comp) {
                    'ot' => 'OT',
                    'weekend' => 'Weekend',
                    'wfh' => 'WFH',
                    'overnight' => 'Night',
                    'bonus' => 'Bonus',
                    'allowance' => 'Allowance',
                    'deduction' => 'Deduct',
                    default => ucfirst($comp),
                };
                $signed = $comp === 'deduction'
                    ? -abs((float) $adj->difference)
                    : (float) $adj->difference;

                return [
                    'label' => $label,
                    'signed_amount' => round($signed, 2),
                    'reason' => (string) ($adj->reason ?? ''),
                ];
            })->values()->all();

            if ($isFullMonth && $payrollItems->has($emp->id)) {
                $pItem = $payrollItems->get($emp->id);
                $metrics[$emp->id] = [
                    'required_office_hours' => (float) $pItem->required_office_hours,
                    'actual_office_hours' => (float) $pItem->actual_office_hours,
                    'shortfall_hours' => (float) $pItem->shortfall_hours,
                    'is_office_time_reduced' => (bool) $pItem->is_office_time_reduced,
                    'ot_hours' => (float) $pItem->ot_hours,
                    'weekend_days' => (float) $pItem->weekend_days,
                    'wfh_days' => (float) $pItem->wfh_days,
                    'night_days' => (float) $pItem->overnight_hours,
                    'holiday_days' => $holidayCount,
                    'adjustment_amount' => $adjustmentAmount,
                    'adjustment_count' => $adjustmentCount,
                    'adjustment_items' => $adjustmentItems,
                    'calc_ot_amount' => (float) $pItem->calculated_ot_amount,
                    'calc_weekend_amount' => (float) $pItem->calculated_weekend_amount,
                    'calc_wfh_amount' => (float) $pItem->calculated_wfh_allowance,
                    'calc_night_amount' => (float) $pItem->calculated_overnight_amount,
                    'total_additional_earnings' => (float) $pItem->total_additional_earnings,
                    'office_deduction_amount' => (float) $pItem->office_time_deduction_amount,
                    'net_salary' => (float) $pItem->net_salary,
                    'gross_salary' => (float) $pItem->gross_salary,
                    'epf_amount' => (float) $pItem->employee_epf_amount,
                    'other_deductions' => (float) $pItem->other_deductions,
                ];

                continue;
            }

            $reqHours = $payrollCalcService->calculateRequiredOfficeHoursForRange($emp, $startDate, $endDate, $holidays);

            // 1. Actual Office Hours (Mon-Fri 9-5, non-remote regular hours)
            $actHours = (float) $empAtts->filter(function ($a) {
                $d = Carbon::parse($a->attendance_date);
                if ($d->isWeekend()) {
                    return false;
                }

                return ! in_array($a->work_location, ['remote', 'remote_work', 'wfh'], true);
            })->sum('regular_hours');

            $shortfall = max(0.0, round($reqHours - $actHours, 2));

            // 2. OT Hours (attendance OT + approved overtime extra work without attendance)
            $attOt = (float) $empAtts->sum('overtime_hours');
            $extraOt = (float) $empExtras->where('work_type', 'overtime')->whereNull('attendance_id')->sum('duration_hours');
            $otCount = round($attOt + $extraOt, 2);

            // 3. Weekend Work Days (strictly worked attendance or approved weekend extra work, deduplicated by date)
            $weekendAttDates = $empAtts->filter(function ($a) {
                return Carbon::parse($a->attendance_date)->isWeekend()
                    && in_array($a->status, ['present', 'late', 'half_day'], true)
                    && (((float) $a->working_hours > 0) || ((float) $a->regular_hours > 0) || $a->check_in !== null);
            })->map(fn ($a) => Carbon::parse($a->attendance_date)->toDateString())->all();

            $weekendExtraDates = $empExtras->filter(function ($e) {
                return Carbon::parse($e->work_date)->isWeekend() || $e->work_type === 'weekend';
            })->map(fn ($e) => Carbon::parse($e->work_date)->toDateString())->all();

            $weekendCount = (float) count(array_unique(array_merge($weekendAttDates, $weekendExtraDates)));

            // 4. WFH (Remote) Days
            $wfhAttDates = $empAtts->filter(function ($a) {
                return in_array($a->work_location, ['remote', 'remote_work', 'wfh'], true)
                    && in_array($a->status, ['present', 'late', 'half_day'], true);
            })->map(fn ($a) => Carbon::parse($a->attendance_date)->toDateString())->all();

            $wfhExtraDates = $empExtras->filter(function ($e) {
                return in_array($e->work_type, ['remote_work', 'remote'], true)
                    || in_array($e->work_location, ['remote', 'remote_work', 'wfh'], true);
            })->map(fn ($e) => Carbon::parse($e->work_date)->toDateString())->all();

            $wfhCount = (float) count(array_unique(array_merge($wfhAttDates, $wfhExtraDates)));

            // 5. Night Work Days
            $nightAttDates = $empAtts->filter(function ($a) {
                return ($a->is_night_shift == 1 || $a->worked_night_shift == 1)
                    && in_array($a->status, ['present', 'late', 'half_day'], true);
            })->map(fn ($a) => Carbon::parse($a->attendance_date)->toDateString())->all();

            $nightExtraDates = $empExtras->filter(function ($e) {
                return $e->work_type === 'night_work';
            })->map(fn ($e) => Carbon::parse($e->work_date)->toDateString())->all();

            $nightCount = (float) count(array_unique(array_merge($nightAttDates, $nightExtraDates)));

            // Additional earnings & deductions
            $calcOt = $otCount * (float) ($salary->ot_hourly_rate ?? $defaultOtRate);
            $calcWeekend = $weekendCount * (float) ($salary->weekend_daily_rate ?? $defaultWeekendRate);
            $calcWfh = $wfhCount * (float) ($salary->wfh_daily_allowance ?? $defaultWfhRate);
            $calcNight = $nightCount * (float) ($salary->overnight_hourly_rate ?? $defaultNightRate);
            $empHolidayRate = (float) ($employeeHolidayRates[$emp->id] ?? $defaultHolidayRate);
            $calcHoliday = $holidayCount * $empHolidayRate;

            $addEarnings = $calcOt + $calcWeekend + $calcWfh + $calcNight + $calcHoliday;
            $officeDeduction = ($shortfall > 0.05) ? round($addEarnings * ($penaltyPercent / 100.0), 2) : 0.0;
            $grossSalary = round($basic + ($addEarnings - $officeDeduction) + $bonusAdjustmentAmount, 2);
            $epfAmount = round($grossSalary * ($epfRate / 100.0), 2);
            $finalTotalSalary = round($grossSalary - $epfAmount - $deductionAdjustmentAmount, 2);

            $metrics[$emp->id] = [
                'required_office_hours' => (float) $reqHours,
                'actual_office_hours' => (float) $actHours,
                'shortfall_hours' => (float) $shortfall,
                'is_office_time_reduced' => ($shortfall > 0.05 && $addEarnings > 0),
                'ot_hours' => $otCount,
                'weekend_days' => $weekendCount,
                'wfh_days' => $wfhCount,
                'night_days' => $nightCount,
                'holiday_days' => $holidayCount,
                'adjustment_amount' => $adjustmentAmount,
                'adjustment_count' => $adjustmentCount,
                'adjustment_items' => $adjustmentItems,
                'calc_ot_amount' => round($calcOt, 2),
                'calc_weekend_amount' => round($calcWeekend, 2),
                'calc_wfh_amount' => round($calcWfh, 2),
                'calc_night_amount' => round($calcNight, 2),
                'total_additional_earnings' => round($addEarnings, 2),
                'office_deduction_amount' => round($officeDeduction, 2),
                'net_salary' => $finalTotalSalary,
                'gross_salary' => $grossSalary,
                'epf_amount' => $epfAmount,
                'other_deductions' => $deductionAdjustmentAmount,
            ];
        }

        return $metrics;
    }
}
