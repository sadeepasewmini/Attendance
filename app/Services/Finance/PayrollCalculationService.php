<?php

namespace App\Services\Finance;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\ExtraWork;
use App\Models\Finance\EmployeeSalary;
use App\Models\Finance\FinanceAuditLog;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\Payroll;
use App\Models\Finance\PayrollItem;
use App\Models\Finance\SalaryAdjustment;
use App\Models\Holiday;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PayrollCalculationService
{
    /**
     * Calculate and generate payroll for a given month.
     */
    public function calculateForMonth(Carbon|string $month, bool $force = false): Payroll
    {
        $date = $month instanceof Carbon ? $month->copy()->startOfMonth() : Carbon::parse($month)->startOfMonth();
        $periodKey = $date->format('Y-m');

        return DB::transaction(function () use ($date, $force) {
            $payroll = Payroll::firstOrCreate(
                ['payroll_month' => $date->format('Y-m-d')],
                [
                    'title' => 'Payroll for '.$date->format('F Y'),
                    'status' => 'draft',
                ]
            );

            // Do not recalculate or modify finalized, paid, or approved payrolls unless forced (e.g. global settings change)
            if (! $force && ! $payroll->wasRecentlyCreated && ($payroll->isLocked() || in_array($payroll->status, ['approved', 'paid'], true))) {
                return $payroll;
            }

            $employees = Employee::where('status', 'active')
                ->where(function ($q) use ($date) {
                    $q->whereNull('joining_date')
                        ->orWhereDate('joining_date', '<=', $date->copy()->endOfMonth());
                })
                ->whereHas('salary', function ($q) {
                    $q->where('is_active', true);
                })
                ->with(['salary', 'shift'])
                ->get();

            // Prune orphaned/deleted employee items from this payroll
            PayrollItem::where('payroll_id', $payroll->id)
                ->whereNotIn('employee_id', $employees->pluck('id'))
                ->delete();

            $totalBasic = 0;
            $totalAdditional = 0;
            $totalOfficeDeductions = 0;
            $totalGross = 0;
            $totalEmployeeEpf = 0;
            $totalOtherDeductions = 0;
            $totalNet = 0;
            $totalCompanyCost = 0;
            $employeeCount = 0;

            $defaultOtRate = (float) FinanceSetting::get('default_ot_hourly_rate', 650.00);
            $defaultWeekendRate = (float) FinanceSetting::get('default_weekend_daily_rate', 5000.00);
            $defaultWfhRate = (float) FinanceSetting::get('default_wfh_daily_allowance', 2000.00);
            $defaultNightRate = (float) FinanceSetting::get('default_overnight_hourly_rate', 750.00);
            $defaultHolidayRate = (float) FinanceSetting::get('default_holiday_daily_rate', 5000.00);
            $penaltyPercent = (float) FinanceSetting::get('office_reduction_penalty_percent', 50.00);
            $epfRate = (float) FinanceSetting::get('employee_epf_rate', 8.00);
            $employerEpfRate = (float) FinanceSetting::get('employer_epf_rate', 12.00);
            $employeeEtfRate = (float) FinanceSetting::get('employee_etf_rate', 0.00);
            $employerEtfRate = (float) FinanceSetting::get('employer_etf_rate', 3.00);

            $holidays = Holiday::getActiveHolidayDatesInRange(
                $date->copy()->startOfMonth(),
                $date->copy()->endOfMonth()
            );

            foreach ($employees as $employee) {
                /** @var EmployeeSalary $salary */
                $salary = $employee->salary;
                if (! $salary) {
                    continue;
                }

                $employeeCount++;

                // 1. Calculate Required Office Hours
                $requiredOfficeHours = $this->calculateRequiredOfficeHours($employee, $date, $holidays);

                // 2. Calculate Actual Office Hours (Monday to Friday only, 9:00 AM – 5:00 PM; weekends strictly excluded)
                $officeHoursQuery = Attendance::where('employee_id', $employee->id)
                    ->whereYear('attendance_date', $date->year)
                    ->whereMonth('attendance_date', $date->month)
                    ->where(function ($q) {
                        $q->whereNull('work_location')->orWhereNotIn('work_location', ['remote', 'remote_work', 'wfh']);
                    });

                if (DB::connection()->getDriverName() === 'sqlite') {
                    $officeHoursQuery->whereRaw("strftime('%w', attendance_date) NOT IN ('0', '6')");
                } else {
                    $officeHoursQuery->whereNotIn(DB::raw('DAYOFWEEK(attendance_date)'), [1, 7]);
                }

                $actualOfficeHours = (float) $officeHoursQuery->sum('regular_hours');

                $shortfallHours = max(0.0, round($requiredOfficeHours - $actualOfficeHours, 2));

                // 3. Calculate Overtime (OT)
                $attOtHours = (float) Attendance::where('employee_id', $employee->id)
                    ->whereYear('attendance_date', $date->year)
                    ->whereMonth('attendance_date', $date->month)
                    ->sum('overtime_hours');

                $extraOtHours = (float) ExtraWork::where('employee_id', $employee->id)
                    ->whereYear('work_date', $date->year)
                    ->whereMonth('work_date', $date->month)
                    ->whereIn('work_type', ['overtime', 'after_hours_office'])
                    ->where('status', 'approved')
                    ->whereNull('attendance_id')
                    ->sum('duration_hours');

                $otHours = round($attOtHours + $extraOtHours, 2);
                $otRate = $salary->ot_hourly_rate ?: $defaultOtRate;
                $calcOtAmount = round($otHours * $otRate, 2);

                // 4. Calculate Weekend Work (strictly worked days, excluding off_day/absent/leave)
                $weekendAttQuery = Attendance::where('employee_id', $employee->id)
                    ->whereYear('attendance_date', $date->year)
                    ->whereMonth('attendance_date', $date->month)
                    ->whereIn('status', ['present', 'late', 'half_day'])
                    ->where(function ($q) {
                        $q->where('working_hours', '>', 0)
                            ->orWhere('regular_hours', '>', 0)
                            ->orWhereNotNull('check_in');
                    });

                if (DB::connection()->getDriverName() === 'sqlite') {
                    $weekendAttQuery->whereRaw("strftime('%w', attendance_date) IN ('0', '6')");
                } else {
                    $weekendAttQuery->whereIn(DB::raw('DAYOFWEEK(attendance_date)'), [1, 7]);
                }

                $weekendAttendanceDates = $weekendAttQuery->pluck('attendance_date')
                    ->map(fn ($d) => Carbon::parse($d)->toDateString())
                    ->toArray();

                $extraWeekendDates = ExtraWork::where('employee_id', $employee->id)
                    ->whereYear('work_date', $date->year)
                    ->whereMonth('work_date', $date->month)
                    ->where('status', 'approved')
                    ->where(function ($q) {
                        $q->whereIn('work_type', ['weekend', 'weekend_remote', 'weekend_office'])
                            ->orWhere(function ($sub) {
                                if (DB::connection()->getDriverName() === 'sqlite') {
                                    $sub->whereRaw("strftime('%w', work_date) IN ('0', '6')");
                                } else {
                                    $sub->whereIn(DB::raw('DAYOFWEEK(work_date)'), [1, 7]);
                                }
                            });
                    })
                    ->pluck('work_date')
                    ->map(fn ($d) => Carbon::parse($d)->toDateString())
                    ->toArray();

                $weekendDays = (float) count(array_unique(array_merge($weekendAttendanceDates, $extraWeekendDates)));
                $weekendRate = $salary->weekend_daily_rate ?: $defaultWeekendRate;
                $calcWeekendAmount = round($weekendDays * $weekendRate, 2);

                // 5. Calculate WFH (Remote) Days
                $wfhAttendanceDates = Attendance::where('employee_id', $employee->id)
                    ->whereYear('attendance_date', $date->year)
                    ->whereMonth('attendance_date', $date->month)
                    ->where(function ($q) {
                        $q->whereIn('work_location', ['remote', 'remote_work', 'wfh', 'office_remote'])
                            ->orWhereIn('status', ['wfh', 'hybrid']);
                    })
                    ->whereIn('status', ['present', 'late', 'half_day', 'wfh', 'hybrid'])
                    ->pluck('attendance_date')
                    ->map(fn ($d) => Carbon::parse($d)->toDateString())
                    ->toArray();

                $extraWfhDates = ExtraWork::where('employee_id', $employee->id)
                    ->whereYear('work_date', $date->year)
                    ->whereMonth('work_date', $date->month)
                    ->where('status', 'approved')
                    ->where(function ($q) {
                        $q->whereIn('work_type', ['remote_work', 'remote', 'hybrid'])
                            ->whereNotIn('work_type', ['after_hours_remote', 'after_hours_office', 'weekend_remote', 'weekend_office', 'overtime', 'night_work', 'weekend']);
                    })
                    ->pluck('work_date')
                    ->map(fn ($d) => Carbon::parse($d)->toDateString())
                    ->toArray();

                $wfhDays = (float) count(array_unique(array_merge($wfhAttendanceDates, $extraWfhDates)));
                $wfhRate = $salary->wfh_daily_allowance ?: $defaultWfhRate;
                $calcWfhAllowance = round($wfhDays * $wfhRate, 2);

                // 6. Calculate Night Work Days
                $nightAttendanceDates = Attendance::where('employee_id', $employee->id)
                    ->whereYear('attendance_date', $date->year)
                    ->whereMonth('attendance_date', $date->month)
                    ->whereIn('status', ['present', 'late', 'half_day'])
                    ->where(function ($q) {
                        $q->where('is_night_shift', 1)
                            ->orWhere('worked_night_shift', 1);
                    })
                    ->pluck('attendance_date')
                    ->map(fn ($d) => Carbon::parse($d)->toDateString())
                    ->toArray();

                $extraNightDates = ExtraWork::where('employee_id', $employee->id)
                    ->whereYear('work_date', $date->year)
                    ->whereMonth('work_date', $date->month)
                    ->where('status', 'approved')
                    ->where('work_type', 'night_work')
                    ->pluck('work_date')
                    ->map(fn ($d) => Carbon::parse($d)->toDateString())
                    ->toArray();

                $nightDays = (float) count(array_unique(array_merge($nightAttendanceDates, $extraNightDates)));
                $nightRate = $salary->overnight_hourly_rate ?: $defaultNightRate;
                $calcNightAmount = round($nightDays * $nightRate, 2);

                // 7. Calculate Holiday Work Days
                $holidayAttendanceDates = ! empty($holidays)
                    ? Attendance::where('employee_id', $employee->id)
                        ->whereYear('attendance_date', $date->year)
                        ->whereMonth('attendance_date', $date->month)
                        ->whereIn('status', ['present', 'late', 'half_day'])
                        ->where(function ($q) {
                            $q->where('working_hours', '>', 0)
                                ->orWhere('regular_hours', '>', 0)
                                ->orWhereNotNull('check_in');
                        })
                        ->pluck('attendance_date')
                        ->map(fn ($d) => Carbon::parse($d)->toDateString())
                        ->filter(fn ($d) => in_array($d, $holidays, true))
                        ->toArray()
                    : [];

                $extraHolidayDates = ExtraWork::where('employee_id', $employee->id)
                    ->whereYear('work_date', $date->year)
                    ->whereMonth('work_date', $date->month)
                    ->where('status', 'approved')
                    ->get()
                    ->filter(function ($e) use ($holidays) {
                        $dStr = Carbon::parse($e->work_date)->toDateString();

                        return $e->work_type === 'holiday' || in_array($dStr, $holidays, true);
                    })
                    ->map(fn ($e) => Carbon::parse($e->work_date)->toDateString())
                    ->toArray();

                $holidayDays = (float) count(array_unique(array_merge($holidayAttendanceDates, $extraHolidayDates)));
                $empHolidayOverride = FinanceSetting::get("employee_holiday_daily_rate_{$employee->id}");
                $holidayRate = ($empHolidayOverride !== null && $empHolidayOverride !== '')
                    ? (float) $empHolidayOverride
                    : $defaultHolidayRate;
                $calcHolidayAmount = round($holidayDays * $holidayRate, 2);

                // Check for authorized manual adjustments for this employee and month
                $adjustments = SalaryAdjustment::where('employee_id', $employee->id)
                    ->whereYear('payroll_month', $date->year)
                    ->whereMonth('payroll_month', $date->month)
                    ->get();

                $otAdj = (float) $adjustments->where('component', 'ot')->sum('difference');
                $weekendAdj = (float) $adjustments->where('component', 'weekend')->sum('difference');
                $wfhAdj = (float) $adjustments->where('component', 'wfh')->sum('difference');
                $nightAdj = (float) $adjustments->where('component', 'overnight')->sum('difference');
                $bonusAdj = (float) $adjustments->whereIn('component', ['bonus', 'allowance'])->sum('difference');
                $manualDeductionAdj = (float) $adjustments->where('component', 'deduction')->sum(fn ($adj) => abs((float) $adj->difference));

                $preOt = max(0.0, round($calcOtAmount + $otAdj, 2));
                $preWeekend = max(0.0, round($calcWeekendAmount + $weekendAdj, 2));
                $preWfh = max(0.0, round($calcWfhAllowance + $wfhAdj, 2));
                $preNight = max(0.0, round($calcNightAmount + $nightAdj, 2));

                // Step 1: Total Additional Pay = OT Pay + Weekend Work Pay + Night Work Pay + WFH Pay + Holiday Work Pay
                $totalAdditionalEarnings = round($preOt + $preWeekend + $preWfh + $preNight + $calcHolidayAmount, 2);

                // Step 2 & 3: Check office working hours and calculate Adjusted Additional Pay
                $isOfficeReduced = false;
                $officeDeductionAmount = 0.00;
                $adjOt = $preOt;
                $adjWeekend = $preWeekend;
                $adjWfh = $preWfh;
                $adjNight = $preNight;

                if ($shortfallHours > 0.05 && $totalAdditionalEarnings > 0) {
                    $isOfficeReduced = true;
                    // Condition B: 50% Reduction on combined additional payments
                    $officeDeductionAmount = round($totalAdditionalEarnings * ($penaltyPercent / 100.0), 2);
                    $factor = (100.0 - $penaltyPercent) / 100.0;
                    $adjOt = round($preOt * $factor, 2);
                    $adjWeekend = round($preWeekend * $factor, 2);
                    $adjWfh = round($preWfh * $factor, 2);
                    $adjNight = round($preNight * $factor, 2);
                    $adjustedAdditionalPay = round($totalAdditionalEarnings - $officeDeductionAmount, 2);
                } else {
                    $adjustedAdditionalPay = $totalAdditionalEarnings;
                }

                // Basic Salary (Protected - completely unchanged)
                $basicSalary = (float) $salary->basic_salary;

                // Step 4: Gross Salary = Basic Salary + Adjusted Additional Pay
                $grossSalary = round($basicSalary + $adjustedAdditionalPay + $bonusAdj, 2);

                // Step 5: Employee EPF & Statutory Contributions
                $epfCalcBase = $grossSalary;
                $employeeEpfAmount = round($epfCalcBase * ($epfRate / 100.0), 2);

                // Statutory Employer Contributions (Sri Lanka):
                // Employer EPF: 12% (paid by company, not deducted from pay)
                // ETF: Employer 3% only (employees pay 0% / None)
                $employerEpfAmount = round($epfCalcBase * ($employerEpfRate / 100.0), 2);
                $employeeEtfAmount = round($epfCalcBase * ($employeeEtfRate / 100.0), 2);
                $employerEtfAmount = round($epfCalcBase * ($employerEtfRate / 100.0), 2);

                // Step 6: Net Salary = Gross Salary - Employee EPF - Other Authorized Deductions (No ETF deducted from employee pay)
                $otherDeductions = max(0.0, round($manualDeductionAdj, 2));
                $netSalary = round($grossSalary - $employeeEpfAmount - $otherDeductions, 2);

                // Company Cost = Gross salary + Employer EPF (12%) + Employer ETF (3%)
                $itemCompanyCost = round($grossSalary + $employerEpfAmount + $employerEtfAmount, 2);

                $payslipNumber = sprintf('PAY-%s-%s', $date->format('Ym'), $employee->employee_id);

                // Save or update payroll item
                PayrollItem::updateOrCreate(
                    [
                        'payroll_id' => $payroll->id,
                        'employee_id' => $employee->id,
                    ],
                    [
                        'payslip_number' => $payslipNumber,
                        'basic_salary' => $basicSalary,
                        'required_office_hours' => $requiredOfficeHours,
                        'actual_office_hours' => $actualOfficeHours,
                        'shortfall_hours' => $shortfallHours,
                        'is_office_time_reduced' => $isOfficeReduced,
                        'ot_hours' => $otHours,
                        'calculated_ot_amount' => $calcOtAmount,
                        'adjusted_ot_amount' => $adjOt,
                        'weekend_days' => $weekendDays,
                        'calculated_weekend_amount' => $calcWeekendAmount,
                        'adjusted_weekend_amount' => $adjWeekend,
                        'wfh_days' => $wfhDays,
                        'calculated_wfh_allowance' => $calcWfhAllowance,
                        'adjusted_wfh_allowance' => $adjWfh,
                        'overnight_hours' => $nightDays,
                        'calculated_overnight_amount' => $calcNightAmount,
                        'adjusted_overnight_amount' => $adjNight,
                        'total_additional_earnings' => $totalAdditionalEarnings,
                        'office_time_deduction_amount' => $officeDeductionAmount,
                        'gross_salary' => $grossSalary,
                        'epf_calculation_base' => $epfCalcBase,
                        'employee_epf_rate' => $epfRate,
                        'employee_epf_amount' => $employeeEpfAmount,
                        'other_deductions' => $otherDeductions,
                        'net_salary' => $netSalary,
                        'total_company_cost' => $itemCompanyCost,
                        'payment_status' => 'pending',
                    ]
                );

                $totalBasic += $basicSalary;
                $totalAdditional += $totalAdditionalEarnings;
                $totalOfficeDeductions += $officeDeductionAmount;
                $totalGross += $grossSalary;
                $totalEmployeeEpf += $employeeEpfAmount;
                $totalOtherDeductions += $otherDeductions;
                $totalNet += $netSalary;
                $totalCompanyCost += $itemCompanyCost;
            }

            // Update Payroll header
            $payroll->update([
                'total_employees' => $employeeCount,
                'total_basic_salary' => $totalBasic,
                'total_additional_earnings' => $totalAdditional,
                'total_office_time_deductions' => $totalOfficeDeductions,
                'total_gross_salary' => $totalGross,
                'total_employee_epf' => $totalEmployeeEpf,
                'total_other_deductions' => $totalOtherDeductions,
                'total_net_salary' => $totalNet,
                'total_company_cost' => $totalCompanyCost,
            ]);

            $penaltyLabel = rtrim(rtrim(number_format($penaltyPercent, 2, '.', ''), '0'), '.');
            $epfLabel = rtrim(rtrim(number_format($epfRate, 2, '.', ''), '0'), '.');

            FinanceAuditLog::log(
                actionType: 'payroll_calculated',
                module: 'payroll',
                recordId: $payroll->id,
                recordType: Payroll::class,
                newValue: [
                    'month' => $date->format('Y-m'),
                    'employees' => $employeeCount,
                    'total_gross' => $totalGross,
                    'total_net' => $totalNet,
                    'total_employee_epf' => $totalEmployeeEpf,
                ],
                reason: "Calculated monthly payroll with {$penaltyLabel}% office shortfall reduction and {$epfLabel}% employee EPF"
            );

            app(FinanceSynchronizationService::class)->syncPayrollForPeriod($date->year, $date->month);

            return $payroll->load('items.employee');
        });
    }

    /**
     * Calculate required office hours for an employee in a given month.
     */
    public function calculateRequiredOfficeHours(Employee $employee, Carbon $month, array $holidays): float
    {
        return $this->calculateRequiredOfficeHoursForRange(
            $employee,
            $month->copy()->startOfMonth(),
            $month->copy()->endOfMonth(),
            $holidays
        );
    }

    /**
     * Calculate centralized standard working hours for a date range based on the company standard schedule.
     * Standard schedule: Monday to Friday (weekends excluded), public holidays excluded, 8.0 hours/day.
     */
    public function calculateCentralizedStandardWorkingHours(Carbon $startDate, Carbon $endDate, array $holidays = [], float $dailyHours = 8.00): float
    {
        $start = $startDate->copy()->startOfDay();
        $end = $endDate->copy()->endOfDay();
        $workingDays = 0;
        $current = $start->copy();

        while ($current->lessThanOrEqualTo($end)) {
            $dateStr = $current->format('Y-m-d');
            if (! $current->isWeekend() && ! in_array($dateStr, $holidays, true)) {
                $workingDays++;
            }
            $current->addDay();
        }

        return round($workingDays * $dailyHours, 2);
    }

    /**
     * Calculate required office hours for an employee across any date range.
     * Centralized Expected Hours Calculation:
     * Guarantees that all employees following the same standard working schedule receive the identical Expected Hours.
     * Expected Hours = Total Standard Working Days in Selected Period × 8 Hours
     * (or shift expected work hours if an approved alternative shift schedule exists).
     */
    public function calculateRequiredOfficeHoursForRange(Employee $employee, Carbon $startDate, Carbon $endDate, array $holidays): float
    {
        $shift = $employee->shift;
        $dailyHours = ($shift && (float) $shift->expected_work_hours > 0) ? (float) $shift->expected_work_hours : 8.00;

        return $this->calculateCentralizedStandardWorkingHours($startDate, $endDate, $holidays, $dailyHours);
    }

    /**
     * Recalculate a single payroll item after authorized adjustments.
     */
    public function recalculateItem(PayrollItem $item): void
    {
        $payroll = $item->payroll;
        if (! $payroll || in_array($payroll->status, ['paid'], true)) {
            return;
        }

        $date = Carbon::parse($payroll->payroll_month);
        $penaltyPercent = (float) FinanceSetting::get('office_reduction_penalty_percent', 50.00);
        $epfRate = (float) FinanceSetting::get('employee_epf_rate', 8.00);
        $employerEpfRate = (float) FinanceSetting::get('employer_epf_rate', 12.00);
        $employeeEtfRate = (float) FinanceSetting::get('employee_etf_rate', 0.00);
        $employerEtfRate = (float) FinanceSetting::get('employer_etf_rate', 3.00);

        $adjustments = SalaryAdjustment::where('employee_id', $item->employee_id)
            ->whereYear('payroll_month', $date->year)
            ->whereMonth('payroll_month', $date->month)
            ->get();

        $otAdj = (float) $adjustments->where('component', 'ot')->sum('difference');
        $weekendAdj = (float) $adjustments->where('component', 'weekend')->sum('difference');
        $wfhAdj = (float) $adjustments->where('component', 'wfh')->sum('difference');
        $nightAdj = (float) $adjustments->where('component', 'overnight')->sum('difference');
        $bonusAdj = (float) $adjustments->whereIn('component', ['bonus', 'allowance'])->sum('difference');
        $manualDeductionAdj = (float) $adjustments->where('component', 'deduction')->sum(fn ($adj) => abs((float) $adj->difference));

        $preOt = max(0.0, round(((float) $item->calculated_ot_amount) + $otAdj, 2));
        $preWeekend = max(0.0, round(((float) $item->calculated_weekend_amount) + $weekendAdj, 2));
        $preWfh = max(0.0, round(((float) $item->calculated_wfh_allowance) + $wfhAdj, 2));
        $preNight = max(0.0, round(((float) $item->calculated_overnight_amount) + $nightAdj, 2));
        $preservedHoliday = max(0.0, round(
            (float) $item->total_additional_earnings
            - ((float) $item->calculated_ot_amount + (float) $item->calculated_weekend_amount + (float) $item->calculated_wfh_allowance + (float) $item->calculated_overnight_amount),
            2
        ));

        $totalAdditional = round($preOt + $preWeekend + $preWfh + $preNight + $preservedHoliday, 2);

        $isOfficeReduced = false;
        $officeDeduction = 0.00;
        $adjOt = $preOt;
        $adjWeekend = $preWeekend;
        $adjWfh = $preWfh;
        $adjNight = $preNight;

        if ($item->shortfall_hours > 0.05 && $totalAdditional > 0) {
            $isOfficeReduced = true;
            $officeDeduction = round($totalAdditional * ($penaltyPercent / 100.0), 2);
            $factor = (100.0 - $penaltyPercent) / 100.0;
            $adjOt = round($preOt * $factor, 2);
            $adjWeekend = round($preWeekend * $factor, 2);
            $adjWfh = round($preWfh * $factor, 2);
            $adjNight = round($preNight * $factor, 2);
            $adjustedAdditional = round($totalAdditional - $officeDeduction, 2);
        } else {
            $adjustedAdditional = $totalAdditional;
        }

        $basicSalary = (float) $item->basic_salary;
        $grossSalary = round($basicSalary + $adjustedAdditional + $bonusAdj, 2);
        $employeeEpf = round($grossSalary * ($epfRate / 100.0), 2);
        $employerEpf = round($grossSalary * ($employerEpfRate / 100.0), 2);
        $employeeEtf = round($grossSalary * ($employeeEtfRate / 100.0), 2);
        $employerEtf = round($grossSalary * ($employerEtfRate / 100.0), 2);
        $itemCompanyCost = round($grossSalary + $employerEpf + $employerEtf, 2);

        $otherDeductions = max(0.0, round($manualDeductionAdj, 2));
        $netSalary = round($grossSalary - $employeeEpf - $employeeEtf - $otherDeductions, 2);

        $item->update([
            'is_office_time_reduced' => $isOfficeReduced,
            'adjusted_ot_amount' => $adjOt,
            'adjusted_weekend_amount' => $adjWeekend,
            'adjusted_wfh_allowance' => $adjWfh,
            'adjusted_overnight_amount' => $adjNight,
            'total_additional_earnings' => $totalAdditional,
            'office_time_deduction_amount' => $officeDeduction,
            'gross_salary' => $grossSalary,
            'epf_calculation_base' => $grossSalary,
            'employee_epf_amount' => $employeeEpf,
            'other_deductions' => $otherDeductions,
            'net_salary' => $netSalary,
            'total_company_cost' => $itemCompanyCost,
        ]);

        $this->recalculatePayrollTotals($payroll);
    }

    /**
     * Recalculate and update the aggregate totals of a payroll.
     */
    public function recalculatePayrollTotals(Payroll $payroll): void
    {
        $items = $payroll->items()->get();

        $payroll->update([
            'total_employees' => $items->count(),
            'total_basic_salary' => $items->sum('basic_salary'),
            'total_additional_earnings' => $items->sum('total_additional_earnings'),
            'total_office_time_deductions' => $items->sum('office_time_deduction_amount'),
            'total_gross_salary' => $items->sum('gross_salary'),
            'total_employee_epf' => $items->sum('employee_epf_amount'),
            'total_other_deductions' => $items->sum('other_deductions'),
            'total_net_salary' => $items->sum('net_salary'),
            'total_company_cost' => $items->sum('total_company_cost'),
        ]);
    }
}
