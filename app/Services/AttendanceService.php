<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Holiday;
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
        ?int $breakDuration = null,
        string $workLocation = 'office',
        bool $isNightShiftManual = false
    ): array {
        $classification = app(WorkTimeClassificationService::class)->classifyInterval(
            $attendanceDate,
            $checkIn,
            $checkOut,
            $workLocation,
            $shift,
            $breakDuration,
            $isNightShiftManual
        );

        $breakMinutes = $breakDuration !== null ? $breakDuration : ($shift->break_duration ?? 0);

        return [
            'status' => $classification['status'],
            'late_minutes' => $classification['late_minutes'],
            'early_departure_minutes' => $classification['early_departure_minutes'],
            'regular_hours' => $classification['regular_hours'],
            'working_hours' => $classification['regular_hours'],
            'overtime_hours' => $classification['overtime_hours'],
            'night_hours' => 0.00,
            'night_days' => $classification['night_days'] ?? 0,
            'is_night_day' => $classification['is_night_day'] ?? false,
            'remote_hours' => $classification['remote_hours'],
            'total_hours' => $classification['total_hours'],
            'break_duration' => $breakMinutes,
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
    public function recordCheckIn(
        Employee $employee,
        ?Carbon $time = null,
        ?string $notes = null,
        ?Attendance $attendance = null,
        ?string $lateReason = null,
        ?string $lateReasonNotes = null,
        mixed $recordedBy = null
    ): Attendance {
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
        $attendance->work_location = $attendance->work_location ?? 'office';
        $attendance->check_in = $recordedTime;
        $attendance->regular_hours = 0.00;
        $attendance->working_hours = 0.00;
        $attendance->overtime_hours = 0.00;
        $attendance->night_hours = 0.00;
        $attendance->status = $metrics['status'];
        $attendance->late_minutes = $metrics['late_minutes'];
        $attendance->break_duration = $shift->break_duration;
        if ($notes) {
            $attendance->notes = ($attendance->notes ? $attendance->notes."\n" : '').$notes;
        }

        $recorderId = is_numeric($recordedBy) ? (int) $recordedBy : ($recordedBy?->id ?? (auth()->check() ? auth()->id() : null));

        if (($metrics['status'] === 'late' || $metrics['late_minutes'] > 0) && $lateReason) {
            $attendance->late_reason = $lateReason;
            $attendance->late_reason_notes = $lateReasonNotes;
            $attendance->late_reason_recorded_by = $recorderId;
            $attendance->late_reason_recorded_at = Carbon::now();
            $attendance->late_review_status = 'pending_review';
        }

        $attendance->save();

        if (($metrics['status'] === 'late' || $metrics['late_minutes'] > 0) && $lateReason) {
            $attendance->recordLateArrivalAudit(
                'initial_reason_recorded',
                $recorderId,
                'Reason: '.$lateReason.($lateReasonNotes ? ' | Notes: '.$lateReasonNotes : '')
            );
        }

        return $attendance;
    }

    /**
     * Adjust punch-in timestamp according to company shift rules.
     * For Day Shift (09:00 - 17:00):
     * - Tapped before or at 9:00 AM (early arrival) => 9:00 AM
     * - Tapped after 9:00 AM => actual punch time (preserves late arrival minutes)
     */
    public function adjustPunchInTime(Shift $shift, Carbon $shiftDate, Carbon $time): Carbon
    {
        $isDayShift = $shift->type === 'day' || ($shift->start_time === '09:00:00' && $shift->end_time === '17:00:00');
        if (! $isDayShift) {
            return $time->copy();
        }

        $nineAm = $shiftDate->copy()->setTime(9, 0, 0);
        $timeOnShiftDate = $shiftDate->copy()->setTime($time->hour, $time->minute, $time->second);

        if ($timeOnShiftDate->lessThanOrEqualTo($nineAm)) {
            return $nineAm;
        }

        return $timeOnShiftDate;
    }

    /**
     * Adjust punch-out timestamp according to company shift rules.
     * For Day Shift (09:00 - 17:00):
     * - Tapped between 4:45 PM and 5:00 PM => snaps to 5:00 PM
     * - Tapped after 5:00 PM => actual punch time (preserves Overtime and Night Work)
     * - Tapped before 4:45 PM => actual punch time (early departure)
     */
    public function adjustPunchOutTime(Shift $shift, Carbon $shiftDate, Carbon $time): Carbon
    {
        $isDayShift = $shift->type === 'day' || ($shift->start_time === '09:00:00' && $shift->end_time === '17:00:00');
        if (! $isDayShift) {
            return $time->copy();
        }

        $fourFortyFivePm = $shiftDate->copy()->setTime(16, 45, 0);
        $fivePm = $shiftDate->copy()->setTime(17, 0, 0);
        $timeOnShiftDate = $shiftDate->copy()->setTime($time->hour, $time->minute, $time->second);

        if ($timeOnShiftDate->greaterThanOrEqualTo($fourFortyFivePm) && $timeOnShiftDate->lessThanOrEqualTo($fivePm)) {
            return $fivePm;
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
            $attendance->break_duration,
            $attendance->work_location ?? 'office'
        );

        $attendance->check_out = $recordedTime;
        $attendance->regular_hours = $metrics['regular_hours'];
        $attendance->working_hours = $metrics['regular_hours'];
        $attendance->overtime_hours = $metrics['overtime_hours'];
        $attendance->night_hours = $metrics['night_hours'];
        $attendance->early_departure_minutes = $metrics['early_departure_minutes'];
        $attendance->status = $metrics['status'];
        if ($notes) {
            $attendance->notes = ($attendance->notes ? $attendance->notes."\n" : '').$notes;
        }
        $attendance->save();

        // If overtime detected, record in Overtime
        if ($metrics['overtime_hours'] > 0) {
            Overtime::updateOrCreate(
                [
                    'employee_id' => $employee->id,
                    'attendance_id' => $attendance->id,
                ],
                [
                    'shift_id' => $shift->id,
                    'work_location' => $attendance->work_location ?? 'office',
                    'date' => $attendance->attendance_date,
                    'regular_hours' => $metrics['regular_hours'],
                    'overtime_hours' => $metrics['overtime_hours'],
                    'night_hours' => 0.00,
                    'status' => 'approved',
                    'reason' => 'Calculated automatically from shift timestamps',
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

        $attendanceDate = $attendance->attendance_date
            ? Carbon::parse($attendance->attendance_date)
            : Carbon::today();

        if (Carbon::now()->greaterThanOrEqualTo($attendanceDate->copy()->setTime(17, 0))) {
            throw new Exception('Undo punch-out is disabled after 5:00 PM.');
        }

        $previousCheckOut = $attendance->check_out ? Carbon::parse($attendance->check_out)->format('h:i A') : 'recorded time';

        // Revert check-out and reset duration metrics
        $attendance->check_out = null;
        $attendance->regular_hours = 0.00;
        $attendance->working_hours = 0.00;
        $attendance->overtime_hours = 0.00;
        $attendance->night_hours = 0.00;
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
     * Check if a given date is a working day (Monday - Friday and not an active holiday).
     */
    public function isWorkingDay(Carbon|string $date): bool
    {
        $dateObj = is_string($date) ? Carbon::parse($date) : $date;

        return ! $dateObj->isWeekend() && ! Holiday::isHoliday($dateObj);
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
     * - If the date is an active holiday, do NOT mark employees absent and do NOT create fake attendance records.
     * - Otherwise (working weekday), record is created with status 'absent' (awaiting clock-in).
     */
    public function ensureDailyAttendanceRecords(Carbon|string $date): void
    {
        $dateObj = is_string($date) ? Carbon::parse($date) : $date->copy();
        $dateStr = $dateObj->toDateString();
        $isWeekend = $dateObj->isWeekend();
        $isHoliday = Holiday::isHoliday($dateStr);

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

        // Do not mark employees absent or create fake records on active holidays
        if ($isHoliday && ! $isWeekend) {
            return;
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

        $missingEmployees = $activeEmployees->reject(fn ($employee) => isset($existingEmployeeIds[$employee->id]));
        if ($missingEmployees->isEmpty()) {
            return;
        }

        // Batch-load approved leaves for missing employees in a single query instead of per-employee queries
        $approvedLeavesByEmployee = LeaveRequest::with('leaveType')
            ->whereIn('employee_id', $missingEmployees->pluck('id')->all())
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $dateStr)
            ->whereDate('end_date', '>=', $dateStr)
            ->get()
            ->keyBy('employee_id');

        $now = now();
        $rowsToInsert = [];

        foreach ($missingEmployees as $employee) {
            $approvedLeave = $approvedLeavesByEmployee->get($employee->id);
            $shiftId = $employee->assigned_shift_id ?? ($defaultShift ? $defaultShift->id : null);

            $status = $approvedLeave ? 'leave' : ($isWeekend ? 'off_day' : 'absent');
            $notes = $approvedLeave
                ? 'Approved Leave: '.($approvedLeave->leaveType?->name ?? 'Leave')
                : ($isWeekend ? 'Weekend (Saturday/Sunday) - Non-working day' : null);

            $isNightType = $employee->shift?->type === 'night';

            $rowsToInsert[] = [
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
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if (! empty($rowsToInsert)) {
            Attendance::insert($rowsToInsert);
        }
    }
}
