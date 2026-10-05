<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\Overtime;
use App\Models\Shift;
use Carbon\Carbon;
use Exception;

class AttendanceService
{
    /**
     * Calculate attendance metrics based on employee shift and timestamps.
     */
    public function calculateMetrics(
        Shift $shift,
        Carbon $attendanceDate,
        ?Carbon $checkIn,
        ?Carbon $checkOut,
        ?int $breakDuration = null
    ): array {
        $breakMinutes = $breakDuration !== null ? $breakDuration : ($shift->break_duration ?? 0);

        // Calculate scheduled start & end timestamps
        $scheduledStart = $attendanceDate->copy()->setTimeFromTimeString($shift->start_time);
        $scheduledEnd = $attendanceDate->copy()->setTimeFromTimeString($shift->end_time);

        if ($shift->crossesMidnight()) {
            $scheduledEnd->addDay();
        }

        $scheduledTotalMinutes = max(0, abs($scheduledEnd->diffInMinutes($scheduledStart)) - $breakMinutes);
        $scheduledWorkHours = round($scheduledTotalMinutes / 60, 2);

        $lateMinutes = 0;
        $earlyDepartureMinutes = 0;
        $workingHours = 0.00;
        $overtimeHours = 0.00;
        $status = 'present';

        if (! $checkIn) {
            return [
                'status' => 'absent',
                'late_minutes' => 0,
                'early_departure_minutes' => 0,
                'working_hours' => 0.00,
                'break_duration' => $breakMinutes,
                'overtime_hours' => 0.00,
            ];
        }

        // Late calculation (taking grace period into account)
        $graceThreshold = $scheduledStart->copy()->addMinutes($shift->grace_period ?? 0);
        if ($checkIn->greaterThan($graceThreshold)) {
            $lateMinutes = (int) abs($checkIn->diffInMinutes($scheduledStart));
            $status = 'late';
        }

        // If checked out
        if ($checkOut) {
            // Early departure calculation
            if ($checkOut->lessThan($scheduledEnd)) {
                $earlyDepartureMinutes = (int) abs($scheduledEnd->diffInMinutes($checkOut));
            }

            // Total worked minutes
            $totalWorkedMinutes = max(0, abs($checkOut->diffInMinutes($checkIn)) - $breakMinutes);
            $workingHours = round($totalWorkedMinutes / 60, 2);

            // Overtime: hours worked beyond the scheduled shift hours
            if ($workingHours > $scheduledWorkHours) {
                $overtimeHours = round($workingHours - $scheduledWorkHours, 2);
            }

            // Half-day logic: worked less than half the expected shift hours
            if ($scheduledWorkHours > 0 && $workingHours < ($scheduledWorkHours / 2)) {
                $status = 'half_day';
            }
        }

        return [
            'status' => $status,
            'late_minutes' => $lateMinutes,
            'early_departure_minutes' => $earlyDepartureMinutes,
            'working_hours' => $workingHours,
            'break_duration' => $breakMinutes,
            'overtime_hours' => $overtimeHours,
        ];
    }

    /**
     * Resolve the shift date for check-in or check-out.
     * Crucial for night shifts: if check-out occurs at 5:00 AM on Sep 30 for a night shift
     * starting at 8:00 PM on Sep 29, it must belong to Sep 29!
     */
    public function resolveShiftDateForEmployee(Employee $employee, Carbon $timestamp, bool $isCheckOut = false): Carbon
    {
        $shift = $employee->shift;

        if (! $shift || ! $shift->crossesMidnight()) {
            return $timestamp->copy()->startOfDay();
        }

        // Shift crosses midnight (e.g. 20:00 to 05:00)
        // If checking out: check if there's an open attendance record for yesterday
        if ($isCheckOut) {
            $yesterday = $timestamp->copy()->subDay()->startOfDay();
            $openYesterday = Attendance::where('employee_id', $employee->id)
                ->where('attendance_date', $yesterday->toDateString())
                ->whereNotNull('check_in')
                ->whereNull('check_out')
                ->first();

            if ($openYesterday) {
                return $yesterday;
            }
        }

        // If time is before noon (e.g. 00:00 to 11:59) and checkout or early morning checkin for night shift
        $cutoffHour = 12; // 12:00 PM cutoff
        if ($timestamp->hour < $cutoffHour) {
            // Check if there was an open check-in yesterday
            $yesterday = $timestamp->copy()->subDay()->startOfDay();
            $hasYesterdayRecord = Attendance::where('employee_id', $employee->id)
                ->where('attendance_date', $yesterday->toDateString())
                ->exists();

            if ($hasYesterdayRecord && $isCheckOut) {
                return $yesterday;
            }
        }

        return $timestamp->copy()->startOfDay();
    }

    /**
     * Process check-in for an employee.
     */
    public function recordCheckIn(Employee $employee, ?Carbon $time = null, ?string $notes = null, ?Attendance $attendance = null): Attendance
    {
        $time = $time ?? Carbon::now();
        $shift = $employee->shift ?? Shift::where('type', 'day')->first();

        if (! $shift) {
            throw new Exception('Employee does not have an assigned shift.');
        }

        if ($attendance) {
            $shiftDate = Carbon::parse($attendance->attendance_date);
        } else {
            $shiftDate = $this->resolveShiftDateForEmployee($employee, $time, false);

            // Check if attendance already exists for this shift date
            $attendance = Attendance::firstOrNew([
                'employee_id' => $employee->id,
                'attendance_date' => $shiftDate->toDateString(),
            ]);
        }

        if ($attendance->exists && $attendance->check_in) {
            throw new Exception("Check-in already recorded for {$employee->full_name} for this shift date.");
        }

        $recordedTime = $this->adjustPunchInTime($shift, $shiftDate, $time);

        $metrics = $this->calculateMetrics($shift, $shiftDate, $recordedTime, null, $shift->break_duration);

        $attendance->shift_id = $shift->id;
        $attendance->check_in = $recordedTime;
        $attendance->status = $metrics['status'];
        $attendance->late_minutes = $metrics['late_minutes'];
        $attendance->break_duration = $shift->break_duration;
        if ($notes) {
            $attendance->notes = ($attendance->notes ? $attendance->notes."\n" : '').$notes;
        }
        $attendance->save();

        return $attendance;
    }

    /**
     * Adjust punch-in timestamp according to company shift rules.
     * For Day Shift (09:00 - 17:00):
     * - Tapped at or before 10:00 AM (including before 9:00 AM and 9:00-10:00 AM) => 9:00 AM
     * - Tapped after 10:00 AM => actual punch time
     */
    public function adjustPunchInTime(Shift $shift, Carbon $shiftDate, Carbon $time): Carbon
    {
        $isDayShift = $shift->type === 'day' || ($shift->start_time === '09:00:00' && $shift->end_time === '17:00:00');
        if (! $isDayShift) {
            return $time->copy();
        }

        $tenAm = $shiftDate->copy()->setTime(10, 0, 0);
        $timeOnShiftDate = $shiftDate->copy()->setTime($time->hour, $time->minute, $time->second);

        if ($timeOnShiftDate->lessThanOrEqualTo($tenAm)) {
            return $shiftDate->copy()->setTime(9, 0, 0);
        }

        return $timeOnShiftDate;
    }

    /**
     * Adjust punch-out timestamp according to company shift rules.
     * For Day Shift (09:00 - 17:00):
     * - Tapped at or after 4:00 PM (16:00) => 5:00 PM (17:00)
     * - Tapped before 4:00 PM (< 16:00) => actual punch time
     */
    public function adjustPunchOutTime(Shift $shift, Carbon $shiftDate, Carbon $time): Carbon
    {
        $isDayShift = $shift->type === 'day' || ($shift->start_time === '09:00:00' && $shift->end_time === '17:00:00');
        if (! $isDayShift) {
            return $time->copy();
        }

        $fourPm = $shiftDate->copy()->setTime(16, 0, 0);
        $timeOnShiftDate = $shiftDate->copy()->setTime($time->hour, $time->minute, $time->second);

        if ($timeOnShiftDate->greaterThanOrEqualTo($fourPm)) {
            return $shiftDate->copy()->setTime(17, 0, 0);
        }

        return $timeOnShiftDate;
    }

    /**
     * Process check-out for an employee.
     */
    public function recordCheckOut(Employee $employee, ?Carbon $time = null, ?string $notes = null, ?Attendance $attendance = null): Attendance
    {
        $time = $time ?? Carbon::now();

        if (! $attendance) {
            $shiftDate = $this->resolveShiftDateForEmployee($employee, $time, true);

            $attendance = Attendance::where('employee_id', $employee->id)
                ->where('attendance_date', $shiftDate->toDateString())
                ->first();

            if (! $attendance || ! $attendance->check_in) {
                // Fallback: check today's date if yesterday had no open record
                $attendance = Attendance::where('employee_id', $employee->id)
                    ->where('attendance_date', $time->toDateString())
                    ->first();
            }
        }

        if (! $attendance || ! $attendance->check_in) {
            throw new Exception("No active check-in found to check out from for {$employee->full_name}.");
        }

        if ($attendance->check_out) {
            throw new Exception('Check-out has already been recorded for this attendance session.');
        }

        $shift = $attendance->shift ?? $employee->shift;
        $attendanceDate = Carbon::parse($attendance->attendance_date);
        $recordedTime = $this->adjustPunchOutTime($shift, $attendanceDate, $time);

        $checkInTime = Carbon::parse($attendance->check_in);

        // Prevent check-out before check-in (e.g. clock skew)
        if ($recordedTime->lessThan($checkInTime)) {
            $recordedTime = $checkInTime->copy()->addMinute();
        }

        $metrics = $this->calculateMetrics(
            $shift,
            $attendanceDate,
            $checkInTime,
            $recordedTime,
            $attendance->break_duration
        );

        $attendance->check_out = $recordedTime;
        $attendance->working_hours = $metrics['working_hours'];
        $attendance->overtime_hours = $metrics['overtime_hours'];
        $attendance->early_departure_minutes = $metrics['early_departure_minutes'];
        $attendance->status = $metrics['status'];
        if ($notes) {
            $attendance->notes = ($attendance->notes ? $attendance->notes."\n" : '').$notes;
        }
        $attendance->save();

        // If overtime detected, record overtime
        if ($metrics['overtime_hours'] > 0) {
            Overtime::updateOrCreate(
                [
                    'employee_id' => $employee->id,
                    'attendance_id' => $attendance->id,
                ],
                [
                    'shift_id' => $shift->id,
                    'date' => $attendance->attendance_date,
                    'regular_hours' => round(max(0, $metrics['working_hours'] - $metrics['overtime_hours']), 2),
                    'overtime_hours' => $metrics['overtime_hours'],
                    'status' => 'approved',
                    'reason' => 'Calculated automatically from shift end',
                ]
            );
        } else {
            Overtime::where('attendance_id', $attendance->id)->delete();
        }

        return $attendance;
    }

    /**
     * Undo / Revert an accidental check-out for an employee.
     * Restores the attendance record back to an active clocked-in state.
     */
    public function undoCheckOut(Employee $employee, ?Attendance $attendance = null, ?string $reason = null): Attendance
    {
        if (! $attendance) {
            $shiftDate = $this->resolveShiftDateForEmployee($employee, Carbon::now(), true);
            $attendance = Attendance::where('employee_id', $employee->id)
                ->where('attendance_date', $shiftDate->toDateString())
                ->whereNotNull('check_out')
                ->latest('attendance_date')
                ->first();

            if (! $attendance) {
                $attendance = Attendance::where('employee_id', $employee->id)
                    ->where('attendance_date', Carbon::today()->toDateString())
                    ->whereNotNull('check_out')
                    ->first();
            }
        }

        if (! $attendance || ! $attendance->check_out) {
            throw new Exception("No completed check-out found to undo for {$employee->full_name}.");
        }

        $previousCheckOut = $attendance->check_out ? Carbon::parse($attendance->check_out)->format('h:i A') : 'recorded time';

        // Revert check-out and reset duration metrics
        $attendance->check_out = null;
        $attendance->working_hours = 0.00;
        $attendance->overtime_hours = 0.00;
        $attendance->early_departure_minutes = 0;

        // Re-evaluate arrival status (late vs present)
        $shift = $attendance->shift ?? $employee->shift;
        if ($shift && $attendance->check_in) {
            $scheduledStart = Carbon::parse($attendance->attendance_date)->setTimeFromTimeString($shift->start_time);
            $graceThreshold = $scheduledStart->copy()->addMinutes($shift->grace_period ?? 0);
            $checkIn = Carbon::parse($attendance->check_in);

            if ($checkIn->greaterThan($graceThreshold)) {
                $attendance->status = 'late';
                $attendance->late_minutes = (int) abs($checkIn->diffInMinutes($scheduledStart));
            } else {
                $attendance->status = 'present';
                $attendance->late_minutes = 0;
            }
        } else {
            $attendance->status = 'present';
        }

        // Add audit trail note
        $noteMsg = "[Punch-out at {$previousCheckOut} undone by admin on ".Carbon::now()->format('d/m/Y h:i A').']';
        if ($reason) {
            $noteMsg .= ' Reason: '.$reason;
        }
        $attendance->notes = ($attendance->notes ? $attendance->notes."\n" : '').$noteMsg;
        $attendance->save();

        // Delete any generated overtime record for this attendance
        Overtime::where('attendance_id', $attendance->id)->delete();

        return $attendance;
    }

    /**
     * Check if a given date is a working day (Monday - Friday).
     */
    public function isWorkingDay(Carbon|string $date): bool
    {
        $dateObj = is_string($date) ? Carbon::parse($date) : $date;

        return ! $dateObj->isWeekend();
    }

    /**
     * Check if a given date is a weekend day (Saturday or Sunday).
     */
    public function isWeekend(Carbon|string $date): bool
    {
        $dateObj = is_string($date) ? Carbon::parse($date) : $date;

        return $dateObj->isWeekend();
    }

    /**
     * Ensure attendance records exist for all active employees on the given date.
     * If an employee doesn't have an attendance record for this date yet:
     * - If they have an approved leave request on this date, record is created with status 'leave'.
     * - If the date falls on Saturday or Sunday, record is created with status 'off_day' (Weekend Off).
     * - Otherwise (working weekday), record is created with status 'absent' (awaiting clock-in).
     */
    public function ensureDailyAttendanceRecords(Carbon|string $date): void
    {
        $dateObj = is_string($date) ? Carbon::parse($date) : $date->copy();
        $dateStr = $dateObj->toDateString();
        $isWeekend = $dateObj->isWeekend();

        // Heal any previous weekend records that were mistakenly recorded as absent without check-in
        if ($isWeekend) {
            Attendance::where('attendance_date', $dateStr)
                ->whereNull('check_in')
                ->where('status', 'absent')
                ->update([
                    'status' => 'off_day',
                    'notes' => 'Weekend (Saturday/Sunday) - Non-working day',
                ]);
        }

        $activeEmployees = Employee::where('status', 'active')
            ->with(['shift'])
            ->get();

        if ($activeEmployees->isEmpty()) {
            return;
        }

        $defaultShift = Shift::where('type', 'day')->first() ?? Shift::first();

        // Find existing attendance records for this date
        $existingEmployeeIds = Attendance::where('attendance_date', $dateStr)
            ->pluck('employee_id')
            ->flip()
            ->all();

        foreach ($activeEmployees as $employee) {
            if (isset($existingEmployeeIds[$employee->id])) {
                continue;
            }

            // Check if employee has approved leave on this date
            $hasApprovedLeave = LeaveRequest::where('employee_id', $employee->id)
                ->where('status', 'approved')
                ->whereDate('start_date', '<=', $dateStr)
                ->whereDate('end_date', '>=', $dateStr)
                ->exists();

            $shiftId = $employee->assigned_shift_id ?? ($defaultShift ? $defaultShift->id : null);

            $status = $hasApprovedLeave ? 'leave' : ($isWeekend ? 'off_day' : 'absent');
            $notes = $hasApprovedLeave
                ? 'On approved leave'
                : ($isWeekend ? 'Weekend (Saturday/Sunday) - Non-working day' : null);

            $isNightType = $employee->shift?->type === 'night';

            Attendance::create([
                'employee_id' => $employee->id,
                'shift_id' => $shiftId,
                'worked_day_shift' => ! $isNightType,
                'worked_night_shift' => $isNightType,
                'attendance_date' => $dateStr,
                'check_in' => null,
                'check_out' => null,
                'working_hours' => 0.00,
                'break_duration' => 0,
                'overtime_hours' => 0.00,
                'status' => $status,
                'late_minutes' => 0,
                'early_departure_minutes' => 0,
                'notes' => $notes,
                'created_by' => null,
            ]);
        }
    }
}
