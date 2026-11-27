<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\Shift;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

class LeaveAttendanceSynchronizationService
{
    /**
     * Calculate number of working days (Monday - Friday, excluding active holidays) between two dates inclusive.
     */
    public function calculateWorkingDays(Carbon|string $startDate, Carbon|string $endDate): int
    {
        $start = is_string($startDate) ? Carbon::parse($startDate)->startOfDay() : $startDate->copy()->startOfDay();
        $end = is_string($endDate) ? Carbon::parse($endDate)->startOfDay() : $endDate->copy()->startOfDay();

        if ($start->gt($end)) {
            return 0;
        }

        $holidayDates = Holiday::getActiveHolidayDatesInRange($start, $end);

        $days = 0;
        $period = CarbonPeriod::create($start, $end);
        foreach ($period as $date) {
            if (! $date->isWeekend() && ! in_array($date->toDateString(), $holidayDates, true)) {
                $days++;
            }
        }

        return $days;
    }

    /**
     * Check if an active (pending or approved) leave request already overlaps the given dates.
     */
    public function hasOverlappingLeave(
        int $employeeId,
        Carbon|string $startDate,
        Carbon|string $endDate,
        ?int $ignoreLeaveId = null
    ): bool {
        $startStr = is_string($startDate) ? Carbon::parse($startDate)->toDateString() : $startDate->toDateString();
        $endStr = is_string($endDate) ? Carbon::parse($endDate)->toDateString() : $endDate->toDateString();

        $query = LeaveRequest::where('employee_id', $employeeId)
            ->whereIn('status', ['pending', 'approved'])
            ->where(function ($q) use ($startStr, $endStr) {
                $q->whereDate('start_date', '<=', $endStr)
                    ->whereDate('end_date', '>=', $startStr);
            });

        if ($ignoreLeaveId) {
            $query->where('id', '!=', $ignoreLeaveId);
        }

        return $query->exists();
    }

    /**
     * Synchronize an approved leave request into the Attendance Ledger.
     *
     * @return array{synced: int, conflicts: int, skipped_weekends: int}
     */
    public function syncApprovedLeave(LeaveRequest $leave): array
    {
        return DB::transaction(function () use ($leave) {
            // Reload with lock to avoid race conditions
            /** @var LeaveRequest $lockedLeave */
            $lockedLeave = LeaveRequest::with(['employee.shift', 'leaveType'])
                ->lockForUpdate()
                ->findOrFail($leave->id);

            $employee = $lockedLeave->employee;
            if (! $employee) {
                return ['synced' => 0, 'conflicts' => 0, 'skipped_weekends' => 0];
            }

            $leaveTypeName = $lockedLeave->leaveType ? $lockedLeave->leaveType->name : 'Leave';
            $defaultShift = Shift::where('type', 'day')->first() ?? Shift::first();
            $shiftId = $employee->assigned_shift_id ?? ($defaultShift ? $defaultShift->id : null);
            $isNightType = $employee->shift?->type === 'night';

            $start = Carbon::parse($lockedLeave->start_date)->startOfDay();
            $end = Carbon::parse($lockedLeave->end_date)->startOfDay();

            $synced = 0;
            $conflicts = 0;
            $skippedWeekends = 0;
            $conflictNotes = [];
            $holidayDates = Holiday::getActiveHolidayDatesInRange($start, $end);

            $period = CarbonPeriod::create($start, $end);
            foreach ($period as $date) {
                $dateStr = $date->toDateString();

                if ($date->isWeekend() || in_array($dateStr, $holidayDates, true)) {
                    $skippedWeekends++;

                    continue;
                }

                /** @var Attendance|null $existing */
                $existing = Attendance::where('employee_id', $employee->id)
                    ->where('attendance_date', $dateStr)
                    ->lockForUpdate()
                    ->first();

                // Strict Conflict Check: Never overwrite genuine physical attendance
                $hasGenuineClockIn = $existing && ($existing->check_in !== null || (float) $existing->working_hours > 0);

                if ($hasGenuineClockIn) {
                    $conflicts++;
                    $timeStr = $existing->check_in ? Carbon::parse($existing->check_in)->format('h:i A') : 'active shift';
                    $conflictTag = "[Leave Conflict: Approved {$leaveTypeName} on {$dateStr} but employee checked in at {$timeStr}. Genuine attendance preserved.]";

                    if (! str_contains($existing->notes ?? '', '[Leave Conflict:')) {
                        $existing->notes = trim(($existing->notes ? $existing->notes.' | ' : '').$conflictTag);
                        $existing->save();
                    }

                    $conflictNotes[] = "[Attendance Conflict on {$dateStr}: Employee had active clock-in at {$timeStr}; genuine attendance preserved.]";

                    continue;
                }

                $leaveNote = "Approved Leave: {$leaveTypeName}";

                if ($existing) {
                    $existing->update([
                        'status' => 'leave',
                        'notes' => $leaveNote,
                        'working_hours' => 0.00,
                        'regular_hours' => 0.00,
                        'overtime_hours' => 0.00,
                        'night_hours' => 0.00,
                        'check_in' => null,
                        'check_out' => null,
                        'late_minutes' => 0,
                        'early_departure_minutes' => 0,
                        'shift_id' => $existing->shift_id ?? $shiftId,
                        'worked_day_shift' => ! $isNightType,
                        'worked_night_shift' => $isNightType,
                    ]);
                } else {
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
                        'regular_hours' => 0.00,
                        'night_hours' => 0.00,
                        'status' => 'leave',
                        'late_minutes' => 0,
                        'early_departure_minutes' => 0,
                        'notes' => $leaveNote,
                        'created_by' => auth()->id() ?? null,
                    ]);
                }

                $synced++;
            }

            if (! empty($conflictNotes)) {
                $appendNotes = implode("\n", $conflictNotes);
                $lockedLeave->admin_notes = trim(($lockedLeave->admin_notes ? $lockedLeave->admin_notes."\n" : '').$appendNotes);
                $lockedLeave->save();
            }

            return [
                'synced' => $synced,
                'conflicts' => $conflicts,
                'skipped_weekends' => $skippedWeekends,
            ];
        });
    }

    /**
     * Reverse leave attendance records (e.g. when leave is cancelled, rejected, or edited).
     */
    public function reverseLeaveAttendance(
        LeaveRequest $leave,
        Carbon|string|null $rangeStart = null,
        Carbon|string|null $rangeEnd = null
    ): int {
        return DB::transaction(function () use ($leave, $rangeStart, $rangeEnd) {
            $start = Carbon::parse($rangeStart ?? $leave->start_date)->startOfDay();
            $end = Carbon::parse($rangeEnd ?? $leave->end_date)->startOfDay();
            $today = Carbon::today();

            $reversed = 0;
            $period = CarbonPeriod::create($start, $end);

            foreach ($period as $date) {
                if ($date->isWeekend()) {
                    continue;
                }

                $dateStr = $date->toDateString();

                /** @var Attendance|null $record */
                $record = Attendance::where('employee_id', $leave->employee_id)
                    ->where('attendance_date', $dateStr)
                    ->lockForUpdate()
                    ->first();

                if (! $record) {
                    continue;
                }

                // Never modify genuine check-ins
                if ($record->check_in !== null || (float) $record->working_hours > 0) {
                    continue;
                }

                // Only reverse records that were marked as leave
                if ($record->status !== 'leave') {
                    continue;
                }

                if ($date->isFuture() && ! $date->isToday()) {
                    // Future placeholder attendance is safely removed
                    $record->delete();
                    $reversed++;
                } else {
                    // Past or today without check-in reverts to absent
                    $record->update([
                        'status' => 'absent',
                        'notes' => $date->isToday()
                            ? 'Awaiting clock-in (Leave cancelled)'
                            : 'Absent (Leave cancelled)',
                    ]);
                    $reversed++;
                }
            }

            return $reversed;
        });
    }

    /**
     * Handle editing of an approved leave request's dates.
     */
    public function syncEditedLeave(
        LeaveRequest $leave,
        Carbon|string $oldStartDate,
        Carbon|string $oldEndDate
    ): void {
        DB::transaction(function () use ($leave, $oldStartDate, $oldEndDate) {
            $oldStart = Carbon::parse($oldStartDate)->startOfDay();
            $oldEnd = Carbon::parse($oldEndDate)->startOfDay();
            $newStart = Carbon::parse($leave->start_date)->startOfDay();
            $newEnd = Carbon::parse($leave->end_date)->startOfDay();

            // Find obsolete dates: in old range but not in new range
            $oldPeriod = CarbonPeriod::create($oldStart, $oldEnd);
            foreach ($oldPeriod as $oldDate) {
                if ($oldDate->lt($newStart) || $oldDate->gt($newEnd)) {
                    $this->reverseLeaveAttendance($leave, $oldDate, $oldDate);
                }
            }

            // If leave is approved, sync all dates in new range
            if ($leave->status === 'approved') {
                $this->syncApprovedLeave($leave);
            }
        });
    }
}
