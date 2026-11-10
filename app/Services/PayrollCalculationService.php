<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\EmployeeSalaryStructure;
use App\Models\ExtraWork;
use App\Models\LeaveRequest;
use App\Models\PayrollPeriod;
use App\Models\PayrollRecord;
use App\Models\SalaryAdjustment;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class PayrollCalculationService
{
    /**
     * Calculate or preview the payroll metrics and salary breakdown for an employee.
     *
     * Core Rule: If the time spent at the office is reduced (actual regular office hours < required office hours),
     * a 50% deduction is applied to Overtime (OT), Work-From-Home (WFH), and Overnight Pay.
     * The Basic Salary remains strictly unchanged (100% protected).
     */
    public static function calculateEmployeePayroll(Employee $employee, string $yearMonth, ?PayrollPeriod $period = null): array
    {
        $startDate = Carbon::createFromFormat('Y-m', $yearMonth)->startOfMonth();
        $endDate = Carbon::createFromFormat('Y-m', $yearMonth)->endOfMonth();

        // 1. Determine scheduled working days (Mondays through Fridays in the month)
        $scheduledWorkingDays = 0;
        $offDays = 0;
        $monthDays = CarbonPeriod::create($startDate, $endDate);

        foreach ($monthDays as $day) {
            if ($day->isWeekend()) {
                $offDays++;
            } else {
                $scheduledWorkingDays++;
            }
        }

        // Required regular office hours: 8 hours per scheduled working day (9:00 AM - 5:00 PM)
        $requiredOfficeHours = round($scheduledWorkingDays * 8.0, 2);

        // 2. Fetch actual approved attendance records for the employee in this month
        $attendances = Attendance::where('employee_id', $employee->id)
            ->whereBetween('attendance_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->get();

        // Fetch approved extra work records (remote work, overtime, night work)
        $extraWorks = ExtraWork::where('employee_id', $employee->id)
            ->whereBetween('work_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->where('status', 'approved')
            ->get();

        $presentDays = 0;
        $lateDays = 0;
        $absentDays = 0;
        $offDaysWorked = 0;
        $actualOfficeHours = 0.0;
        $otHours = 0.0;
        $nightDatesMap = [];
        $remoteHours = 0.0;

        foreach ($attendances as $att) {
            $isWeekend = $att->attendance_date ? Carbon::parse($att->attendance_date)->isWeekend() : false;
            $isRemoteAtt = ($att->work_location ?? 'office') === 'remote';

            if ($isWeekend) {
                if (in_array($att->status, ['present', 'late', 'half_day']) || (float) $att->working_hours > 0) {
                    $offDaysWorked++;
                }
            } else {
                if (in_array($att->status, ['present', 'late', 'half_day'])) {
                    $presentDays++;
                    if ($att->status === 'late') {
                        $lateDays++;
                    }
                } elseif ($att->status === 'absent') {
                    $absentDays++;
                }
            }

            if ($isRemoteAtt) {
                // Remote / Work-from-home attendance (does not count towards regular office hours)
                $remoteHours += (float) ($att->working_hours ?: ($att->regular_hours ?: 0.0));
            } else {
                // Regular office hours (strictly capped to regular 9 AM - 5 PM office hours)
                $actualOfficeHours += (float) ($att->regular_hours ?? 0.0);

                // Overtime hours (work between 5 PM and 7 PM at office)
                $otHours += (float) ($att->overtime_hours ?? 0.0);

                // Night work days (office work after 7 PM counted as distinct days)
                if ($att->night_days > 0 || ($att->check_out && Carbon::parse($att->check_out)->format('H:i:s') > '19:00:00')) {
                    $dStr = Carbon::parse($att->attendance_date)->toDateString();
                    $nightDatesMap[$dStr] = true;
                }
            }
        }

        // Incorporate approved ExtraWork
        foreach ($extraWorks as $ew) {
            $ewDateStr = Carbon::parse($ew->work_date)->toDateString();
            $isRemoteEW = $ew->work_type === 'remote_work' || $ew->work_location === 'remote';

            if ($isRemoteEW) {
                $remoteHours += (float) $ew->duration_hours;
            } elseif ($ew->work_type === 'overtime') {
                $otHours += (float) $ew->duration_hours;
            } elseif ($ew->work_type === 'night_work') {
                $nightDatesMap[$ewDateStr] = true;
            }
        }

        $nightWorkDays = count($nightDatesMap);

        // 3. Approved leave days in the month
        $approvedLeaveDays = (float) LeaveRequest::where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->where(function ($q) use ($startDate, $endDate) {
                $q->whereBetween('start_date', [$startDate->toDateString(), $endDate->toDateString()])
                    ->orWhereBetween('end_date', [$startDate->toDateString(), $endDate->toDateString()]);
            })
            ->sum('days');

        $actualOfficeHours = round($actualOfficeHours, 2);
        $otHours = round($otHours, 2);
        $remoteHours = round($remoteHours, 2);
        $shortageHours = max(0.0, round($requiredOfficeHours - $actualOfficeHours, 2));

        // Office hours threshold check
        $hoursThresholdMet = $actualOfficeHours >= $requiredOfficeHours;
        $isOfficeReduced = ! $hoursThresholdMet;

        // 4. Retrieve or fallback Salary Structure
        $salaryStructure = $employee->salaryStructure ?? EmployeeSalaryStructure::where('employee_id', $employee->id)->first();
        $basicSalary = $salaryStructure ? (float) $salaryStructure->basic_salary : 0.00;
        $fixedAllowances = $salaryStructure ? (float) $salaryStructure->fixed_allowances : 0.00;
        $transportAllowance = $salaryStructure ? (float) $salaryStructure->transport_allowance : 0.00;
        $mealAllowance = $salaryStructure ? (float) $salaryStructure->meal_allowance : 0.00;
        $accommodationAllowance = $salaryStructure ? (float) $salaryStructure->accommodation_allowance : 0.00;
        $hourlyRate = $salaryStructure ? $salaryStructure->effective_hourly_rate : ($basicSalary > 0 ? round($basicSalary / 200, 2) : 0.00);
        $otMultiplier = $salaryStructure ? (float) $salaryStructure->ot_rate_multiplier : 1.50;
        $nightDailyRate = $salaryStructure ? (float) $salaryStructure->night_daily_rate : 1500.00;
        $remoteHourlyRate = ($salaryStructure && $salaryStructure->remote_hourly_rate > 0) ? (float) $salaryStructure->remote_hourly_rate : $hourlyRate;

        // 5. Calculate Overtime, Night Payment, and Work-from-Home before adjustments
        $otPaymentBefore = round($otHours * $hourlyRate * $otMultiplier, 2);
        $nightPaymentBefore = round($nightWorkDays * $nightDailyRate, 2);
        $remotePaymentBefore = round($remoteHours * $remoteHourlyRate, 2);

        // 6. Apply 50% Reduction Rule on OT, Night Work, and Work-From-Home if Office Time is Reduced
        // If time spent at the office is reduced (actual < required): deduct 50% from OT, Night & WFH pay.
        // If actual >= required: 100% payable (0% deducted).
        // Basic Salary remains 100% UNCHANGED.
        $reductionRate = $isOfficeReduced ? 0.50 : 0.00;

        $otAdjustment = round($otPaymentBefore * $reductionRate, 2);
        $otPaymentFinal = round($otPaymentBefore - $otAdjustment, 2);

        $nightAdjustment = round($nightPaymentBefore * $reductionRate, 2);
        $nightPaymentFinal = round($nightPaymentBefore - $nightAdjustment, 2);

        $remoteAdjustment = round($remotePaymentBefore * $reductionRate, 2);
        $remotePaymentFinal = round($remotePaymentBefore - $remoteAdjustment, 2);

        // 7. Load Monthly Salary Adjustments (Allowances & Deductions)
        $adjustments = SalaryAdjustment::where('employee_id', $employee->id)
            ->where('year_month', $yearMonth)
            ->where('status', 'approved')
            ->get();

        $monthlyAllowancesTotal = $fixedAllowances + $transportAllowance + $mealAllowance + $accommodationAllowance;
        $otherEarnings = 0.00;
        $authorizedDeductionsTotal = 0.00;
        $loanDeductions = 0.00;
        $otherDeductions = 0.00;

        foreach ($adjustments as $adj) {
            if ($adj->isEarning()) {
                if (in_array($adj->category, ['transport_allowance', 'meal_allowance', 'accommodation_allowance', 'special_allowance'])) {
                    $monthlyAllowancesTotal += (float) $adj->amount;
                } else {
                    $otherEarnings += (float) $adj->amount;
                }
            } elseif ($adj->isDeduction()) {
                if (in_array($adj->category, ['advance_salary', 'loan_recovery'])) {
                    $loanDeductions += (float) $adj->amount;
                } else {
                    $otherDeductions += (float) $adj->amount;
                }
                $authorizedDeductionsTotal += (float) $adj->amount;
            }
        }

        // 8. Calculate Gross Salary (Basic Salary is 100% Protected and Unchanged)
        $grossSalary = round($basicSalary + $monthlyAllowancesTotal + $otPaymentFinal + $nightPaymentFinal + $remotePaymentFinal + $otherEarnings, 2);

        // 9. Calculate Applicable Employee Tax (APIT)
        $taxData = TaxCalculationService::calculateEmployeeApit($grossSalary, $yearMonth);
        $employeeTax = (float) $taxData['tax_amount'];

        // 10. Deductions & Net Salary
        $attendanceAdjustmentsTotal = round($otAdjustment + $nightAdjustment + $remoteAdjustment, 2);
        $totalDeductions = round($authorizedDeductionsTotal + $employeeTax, 2);
        $netSalary = max(0.00, round($grossSalary - $totalDeductions, 2));

        return [
            'employee' => $employee,
            'year_month' => $yearMonth,
            'scheduled_working_days' => $scheduledWorkingDays,
            'present_days' => $presentDays,
            'absent_days' => $absentDays,
            'approved_leave_days' => $approvedLeaveDays,
            'late_days' => $lateDays,
            'off_days' => $offDays,
            'off_days_worked' => $offDaysWorked,
            'required_office_hours' => $requiredOfficeHours,
            'actual_office_hours' => $actualOfficeHours,
            'attendance_percentage' => $requiredOfficeHours > 0 ? round(($actualOfficeHours / $requiredOfficeHours) * 100, 1) : 100.0,
            'ot_hours' => $otHours,
            'night_work_days' => $nightWorkDays,
            'remote_hours' => $remoteHours,
            'shortage_hours' => $shortageHours,
            'hours_threshold_met' => $hoursThresholdMet,
            'is_office_reduced' => $isOfficeReduced,
            'ot_night_reduction_applied' => $isOfficeReduced, // backwards compatibility alias
            'reduction_applied' => $isOfficeReduced,
            'reduction_percent' => $isOfficeReduced ? 50 : 0,
            'hourly_rate' => $hourlyRate,
            'ot_rate_multiplier' => $otMultiplier,
            'night_daily_rate' => $nightDailyRate,
            'remote_hourly_rate' => $remoteHourlyRate,
            'basic_salary' => $basicSalary,
            'fixed_allowances' => $fixedAllowances,
            'monthly_allowances' => round($monthlyAllowancesTotal, 2),
            'allowances_total' => round($monthlyAllowancesTotal, 2),
            'adjustment_rule_applied' => $isOfficeReduced,
            'ot_payment_before_adjustment' => $otPaymentBefore,
            'ot_adjustment_amount' => $otAdjustment,
            'ot_payment_final' => $otPaymentFinal,
            'night_payment_before_adjustment' => $nightPaymentBefore,
            'night_adjustment_amount' => $nightAdjustment,
            'night_payment_final' => $nightPaymentFinal,
            'remote_payment_before_adjustment' => $remotePaymentBefore,
            'remote_adjustment_amount' => $remoteAdjustment,
            'remote_payment_final' => $remotePaymentFinal,
            'other_earnings' => round($otherEarnings, 2),
            'gross_salary' => $grossSalary,
            'attendance_adjustments_total' => $attendanceAdjustmentsTotal,
            'loan_deductions' => round($loanDeductions, 2),
            'other_deductions' => round($otherDeductions, 2),
            'authorized_deductions_total' => round($authorizedDeductionsTotal, 2),
            'employee_tax' => $employeeTax,
            'tax_breakdown' => $taxData,
            'total_deductions' => $totalDeductions,
            'net_salary' => $netSalary,
            'adjustments' => $adjustments,
        ];
    }

    /**
     * Generate or recalculate payroll records for all active employees for a given PayrollPeriod.
     */
    public static function processPeriodPayroll(PayrollPeriod $period, int $userId): array
    {
        $employees = Employee::where('status', 'active')->with('salaryStructure')->get();
        $processedCount = 0;
        $totalGross = 0.00;
        $totalNet = 0.00;

        foreach ($employees as $employee) {
            $data = self::calculateEmployeePayroll($employee, $period->year_month, $period);

            // Update or create payroll record
            $record = PayrollRecord::updateOrCreate(
                [
                    'payroll_period_id' => $period->id,
                    'employee_id' => $employee->id,
                ],
                [
                    'scheduled_working_days' => $data['scheduled_working_days'],
                    'present_days' => $data['present_days'],
                    'absent_days' => $data['absent_days'],
                    'approved_leave_days' => $data['approved_leave_days'],
                    'late_days' => $data['late_days'],
                    'off_days' => $data['off_days'],
                    'off_days_worked' => $data['off_days_worked'],
                    'required_office_hours' => $data['required_office_hours'],
                    'actual_office_hours' => $data['actual_office_hours'],
                    'ot_hours' => $data['ot_hours'],
                    'night_work_days' => $data['night_work_days'],
                    'remote_hours' => $data['remote_hours'],
                    'shortage_hours' => $data['shortage_hours'],
                    'hours_threshold_met' => $data['hours_threshold_met'],
                    'ot_night_reduction_applied' => $data['ot_night_reduction_applied'],
                    'basic_salary' => $data['basic_salary'],
                    'allowances_total' => $data['allowances_total'],
                    'ot_payment_before_adjustment' => $data['ot_payment_before_adjustment'],
                    'ot_adjustment_amount' => $data['ot_adjustment_amount'],
                    'ot_payment_final' => $data['ot_payment_final'],
                    'night_payment_before_adjustment' => $data['night_payment_before_adjustment'],
                    'night_adjustment_amount' => $data['night_adjustment_amount'],
                    'night_payment_final' => $data['night_payment_final'],
                    'remote_payment_before_adjustment' => $data['remote_payment_before_adjustment'],
                    'remote_adjustment_amount' => $data['remote_adjustment_amount'],
                    'remote_payment_final' => $data['remote_payment_final'],
                    'other_earnings' => $data['other_earnings'],
                    'gross_salary' => $data['gross_salary'],
                    'attendance_adjustments_total' => $data['attendance_adjustments_total'],
                    'authorized_deductions_total' => $data['authorized_deductions_total'],
                    'employee_tax' => $data['employee_tax'],
                    'total_deductions' => $data['total_deductions'],
                    'net_salary' => $data['net_salary'],
                    'payment_method' => $employee->salaryStructure?->payment_method ?? 'bank_transfer',
                ]
            );

            // Rebuild itemized components
            $record->components()->delete();

            // Earnings components
            $record->components()->create([
                'type' => 'earning',
                'category' => 'basic_salary',
                'name' => 'Basic Salary (Protected)',
                'amount' => $data['basic_salary'],
                'is_taxable' => true,
            ]);

            if ($data['allowances_total'] > 0) {
                $record->components()->create([
                    'type' => 'earning',
                    'category' => 'allowances',
                    'name' => 'Allowances & Subsidies',
                    'amount' => $data['allowances_total'],
                    'is_taxable' => true,
                ]);
            }

            if ($data['ot_payment_final'] > 0 || $data['ot_hours'] > 0) {
                $record->components()->create([
                    'type' => 'earning',
                    'category' => 'overtime',
                    'name' => 'Overtime Payment'.($data['is_office_reduced'] ? ' (50% Adjusted)' : ''),
                    'amount' => $data['ot_payment_final'],
                    'is_taxable' => true,
                    'notes' => 'Original: LKR '.number_format($data['ot_payment_before_adjustment'], 2).', Adjusted: LKR '.number_format($data['ot_adjustment_amount'], 2).' ('.$data['ot_hours'].' hrs)',
                ]);
            }

            if ($data['night_payment_final'] > 0 || $data['night_work_days'] > 0) {
                $record->components()->create([
                    'type' => 'earning',
                    'category' => 'night_work',
                    'name' => 'Overnight / Night Work Payment'.($data['is_office_reduced'] ? ' (50% Adjusted)' : ''),
                    'amount' => $data['night_payment_final'],
                    'is_taxable' => true,
                    'notes' => 'Original: LKR '.number_format($data['night_payment_before_adjustment'], 2).', Adjusted: LKR '.number_format($data['night_adjustment_amount'], 2).' ('.$data['night_work_days'].' distinct days)',
                ]);
            }

            if ($data['remote_payment_final'] > 0 || $data['remote_hours'] > 0) {
                $record->components()->create([
                    'type' => 'earning',
                    'category' => 'remote_work',
                    'name' => 'Work-from-Home Payment'.($data['is_office_reduced'] ? ' (50% Adjusted)' : ''),
                    'amount' => $data['remote_payment_final'],
                    'is_taxable' => true,
                    'notes' => 'Original: LKR '.number_format($data['remote_payment_before_adjustment'], 2).', Adjusted: LKR '.number_format($data['remote_adjustment_amount'], 2).' ('.$data['remote_hours'].' hrs)',
                ]);
            }

            if ($data['other_earnings'] > 0) {
                $record->components()->create([
                    'type' => 'earning',
                    'category' => 'other_earnings',
                    'name' => 'Other Earnings & Bonuses',
                    'amount' => $data['other_earnings'],
                    'is_taxable' => true,
                ]);
            }

            // Deduction components
            if ($data['authorized_deductions_total'] > 0) {
                $record->components()->create([
                    'type' => 'deduction',
                    'category' => 'authorized_deductions',
                    'name' => 'Authorized Deductions & Recoveries',
                    'amount' => $data['authorized_deductions_total'],
                    'is_taxable' => false,
                ]);
            }

            if ($data['employee_tax'] > 0) {
                $record->components()->create([
                    'type' => 'deduction',
                    'category' => 'employee_tax',
                    'name' => 'Inland Revenue APIT',
                    'amount' => $data['employee_tax'],
                    'is_taxable' => false,
                ]);
            }

            $totalGross += $data['gross_salary'];
            $totalNet += $data['net_salary'];
            $processedCount++;
        }

        $period->update([
            'status' => 'calculated',
            'calculated_at' => now(),
            'calculated_by' => $userId,
        ]);

        return [
            'processed_count' => $processedCount,
            'total_gross' => $totalGross,
            'total_net' => $totalNet,
        ];
    }
}
