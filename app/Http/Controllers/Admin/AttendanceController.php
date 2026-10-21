<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\EmployeeShift;
use App\Models\Overtime;
use App\Models\Shift;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    protected AttendanceService $attendanceService;

    public function __construct(AttendanceService $attendanceService)
    {
        $this->attendanceService = $attendanceService;
    }

    public function index(Request $request)
    {
        $this->attendanceService->ensureDailyAttendanceRecords(Carbon::today());
        if ($request->filled('date')) {
            $this->attendanceService->ensureDailyAttendanceRecords($request->date);
        }

        $query = Attendance::with(['employee.shift', 'shift'])->whereHas('employee')->latest('attendance_date');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('employee', function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('employee_id', 'like', "%{$search}%");
            });
        }

        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        if ($request->filled('shift_id')) {
            $query->filterByShift($request->shift_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date')) {
            $query->where('attendance_date', $request->date);
        } elseif ($request->filled('month')) {
            $parsedMonth = Carbon::parse($request->month.'-01');
            $query->whereBetween('attendance_date', [
                $parsedMonth->copy()->startOfMonth()->toDateString(),
                $parsedMonth->copy()->endOfMonth()->toDateString(),
            ]);
        } elseif ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('attendance_date', [$request->start_date, $request->end_date]);
        }

        $attendances = $query->paginate(15)->withQueryString();
        $employees = Employee::where('status', 'active')->orderBy('full_name')->get();
        $shifts = Shift::where('status', 'active')->get();

        return view('admin.attendance.index', compact('attendances', 'employees', 'shifts'));
    }

    public function create()
    {
        $employees = Employee::where('status', 'active')->orderBy('full_name')->get();
        $shifts = Shift::where('status', 'active')->get();

        return view('admin.attendance.create', compact('employees', 'shifts'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'shift_id' => 'required|exists:shifts,id',
            'attendance_date' => 'required|date',
            'check_in' => 'nullable|date_format:Y-m-d\TH:i',
            'check_out' => 'nullable|date_format:Y-m-d\TH:i',
            'break_duration' => 'nullable|integer|min:0',
            'notes' => 'nullable|string|max:500',
            'late_reason' => 'nullable|string|max:191',
            'late_reason_notes' => 'nullable|string|max:1000',
        ]);

        $employee = Employee::findOrFail($validated['employee_id']);
        $shift = Shift::findOrFail($validated['shift_id']);
        $attendanceDate = Carbon::parse($validated['attendance_date']);

        $checkIn = ! empty($validated['check_in']) ? Carbon::parse($validated['check_in']) : null;
        $checkOut = ! empty($validated['check_out']) ? Carbon::parse($validated['check_out']) : null;
        $breakMinutes = $validated['break_duration'] ?? $shift->break_duration;

        $metrics = $this->attendanceService->calculateMetrics($shift, $attendanceDate, $checkIn, $checkOut, $breakMinutes);

        $isLate = ($metrics['status'] === 'late' || (int) $metrics['late_minutes'] > 0);

        if ($isLate && empty($validated['late_reason'])) {
            return back()->withErrors(['late_reason' => 'A late arrival reason is required when an employee is marked late.'])->withInput();
        }

        if ($isLate && $validated['late_reason'] === 'Other' && empty(trim($validated['late_reason_notes'] ?? ''))) {
            return back()->withErrors(['late_reason_notes' => 'Please provide an explanation in the notes when selecting "Other".'])->withInput();
        }

        // Check if unique record already exists for this employee and date
        $existing = Attendance::where('employee_id', $employee->id)
            ->where('attendance_date', $attendanceDate->toDateString())
            ->first();

        if ($existing) {
            return back()->withErrors(['attendance_date' => 'An attendance record already exists for this employee on '.$attendanceDate->toDateString().'. Please edit that record instead.'])->withInput();
        }

        $att = Attendance::create([
            'employee_id' => $employee->id,
            'shift_id' => $shift->id,
            'work_location' => $request->get('work_location', 'office'),
            'worked_day_shift' => $shift->type === 'day',
            'worked_night_shift' => $shift->type === 'night',
            'attendance_date' => $attendanceDate->toDateString(),
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'regular_hours' => $metrics['regular_hours'],
            'working_hours' => $metrics['regular_hours'],
            'break_duration' => $metrics['break_duration'],
            'overtime_hours' => $metrics['overtime_hours'],
            'night_hours' => $metrics['night_hours'],
            'status' => $metrics['status'],
            'late_minutes' => $metrics['late_minutes'],
            'early_departure_minutes' => $metrics['early_departure_minutes'],
            'late_reason' => $isLate ? $validated['late_reason'] : null,
            'late_reason_notes' => $isLate ? ($validated['late_reason_notes'] ?? null) : null,
            'late_reason_recorded_by' => $isLate ? auth()->id() : null,
            'late_reason_recorded_at' => $isLate ? Carbon::now() : null,
            'late_review_status' => $isLate ? 'pending_review' : null,
            'notes' => $validated['notes'] ?? null,
            'created_by' => auth()->id(),
        ]);

        if ($isLate && ! empty($validated['late_reason'])) {
            $att->recordLateArrivalAudit(
                'initial_reason_recorded',
                auth()->id(),
                'Reason: '.$validated['late_reason'].(! empty($validated['late_reason_notes']) ? ' | Notes: '.$validated['late_reason_notes'] : '')
            );
        }

        if ($metrics['overtime_hours'] > 0) {
            Overtime::updateOrCreate(
                ['employee_id' => $employee->id, 'attendance_id' => $att->id],
                [
                    'shift_id' => $shift->id,
                    'work_location' => $att->work_location ?? 'office',
                    'date' => $attendanceDate->toDateString(),
                    'regular_hours' => $metrics['regular_hours'],
                    'overtime_hours' => $metrics['overtime_hours'],
                    'night_hours' => 0.00,
                    'status' => 'approved',
                    'actioned_by' => auth()->id(),
                ]
            );
        }

        return redirect()->route('admin.attendance.index')->with('success', 'Attendance record created successfully.');
    }

    public function edit(Attendance $attendance)
    {
        $attendance->load([
            'employee',
            'shift',
            'lateReasonRecordedByUser',
            'lateReviewedByUser',
            'lateArrivalHistories.changedByUser',
        ]);
        $shifts = Shift::where('status', 'active')->get();

        return view('admin.attendance.edit', compact('attendance', 'shifts'));
    }

    public function update(Request $request, Attendance $attendance)
    {
        $validated = $request->validate([
            'shift_id' => 'required|exists:shifts,id',
            'check_in' => 'nullable|date_format:Y-m-d\TH:i',
            'check_out' => 'nullable|date_format:Y-m-d\TH:i',
            'status' => 'required|in:present,late,absent,half_day,leave,holiday,off_day',
            'break_duration' => 'nullable|integer|min:0',
            'notes' => 'nullable|string|max:500',
            'recalculate' => 'nullable|boolean',
            'work_location' => 'nullable|in:office,remote',
            'late_reason' => 'nullable|string|max:191',
            'late_reason_notes' => 'nullable|string|max:1000',
            'late_review_status' => 'nullable|in:pending_review,reviewed,follow_up_required',
            'late_review_notes' => 'nullable|string|max:1000',
        ]);

        $shift = Shift::findOrFail($validated['shift_id']);
        $attendanceDate = Carbon::parse($attendance->attendance_date);
        $checkIn = ! empty($validated['check_in']) ? Carbon::parse($validated['check_in']) : null;
        $checkOut = ! empty($validated['check_out']) ? Carbon::parse($validated['check_out']) : null;
        $breakMinutes = $validated['break_duration'] ?? $attendance->break_duration;
        $workLocation = $request->get('work_location', $attendance->work_location ?? 'office');

        if ($checkIn) {
            $metrics = $this->attendanceService->calculateMetrics($shift, $attendanceDate, $checkIn, $checkOut, $breakMinutes, $workLocation);
            $status = $metrics['status'];
            $regularHours = $metrics['regular_hours'];
            $workingHours = $metrics['regular_hours'];
            $overtimeHours = $metrics['overtime_hours'];
            $nightHours = $metrics['night_hours'];
            $lateMinutes = $metrics['late_minutes'];
            $earlyDeparture = $metrics['early_departure_minutes'];
        } else {
            $status = $validated['status'];
            $regularHours = 0.00;
            $workingHours = 0.00;
            $overtimeHours = 0.00;
            $nightHours = 0.00;
            $lateMinutes = 0;
            $earlyDeparture = 0;
        }

        $wasLate = ($attendance->status === 'late' || (int) $attendance->late_minutes > 0 || ! empty($attendance->late_reason));
        $isNowLate = ($status === 'late' || $lateMinutes > 0);

        if ($isNowLate && empty($validated['late_reason'])) {
            return back()->withErrors(['late_reason' => 'A late arrival reason is required when an employee is marked late.'])->withInput();
        }

        if ($isNowLate && $validated['late_reason'] === 'Other' && empty(trim($validated['late_reason_notes'] ?? ''))) {
            return back()->withErrors(['late_reason_notes' => 'Please provide an explanation in the notes when selecting "Other".'])->withInput();
        }

        $updateData = [
            'shift_id' => $shift->id,
            'work_location' => $workLocation,
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'status' => $status,
            'break_duration' => $breakMinutes,
            'regular_hours' => $regularHours,
            'working_hours' => $workingHours,
            'overtime_hours' => $overtimeHours,
            'night_hours' => $nightHours,
            'late_minutes' => $lateMinutes,
            'early_departure_minutes' => $earlyDeparture,
            'notes' => $validated['notes'] ?? null,
        ];

        // Audit & History Handling
        if ($wasLate && ! $isNowLate) {
            // Requirement 2: "If the arrival time is corrected and the employee is no longer Late,
            // do not automatically delete the existing reason; preserve the audit history and update the current status appropriately."
            $attendance->update($updateData);

            $attendance->recordLateArrivalAudit(
                'arrival_corrected',
                auth()->id(),
                'Arrival time updated to '.($checkIn ? $checkIn->format('h:i A') : 'N/A')."; status changed from {$attendance->getOriginal('status')} to {$status}. Previous reason [{$attendance->late_reason}] preserved."
            );
        } else {
            $reasonChanged = (! empty($validated['late_reason']) && $attendance->late_reason !== $validated['late_reason'])
                || ($attendance->late_reason_notes !== ($validated['late_reason_notes'] ?? null));
            $reviewChanged = (! empty($validated['late_review_status']) && $attendance->late_review_status !== $validated['late_review_status'])
                || ($attendance->late_review_notes !== ($validated['late_review_notes'] ?? null));

            if (! empty($validated['late_reason'])) {
                $updateData['late_reason'] = $validated['late_reason'];
                $updateData['late_reason_notes'] = $validated['late_reason_notes'] ?? null;
                $updateData['late_reason_recorded_by'] = auth()->id();
                $updateData['late_reason_recorded_at'] = Carbon::now();
                if (empty($attendance->late_review_status) && empty($validated['late_review_status'])) {
                    $updateData['late_review_status'] = 'pending_review';
                }
            }

            if (! empty($validated['late_review_status'])) {
                $updateData['late_review_status'] = $validated['late_review_status'];
                $updateData['late_review_notes'] = $validated['late_review_notes'] ?? null;
                $updateData['late_reviewed_by'] = auth()->id();
                $updateData['late_reviewed_at'] = Carbon::now();
            }

            $attendance->update($updateData);

            if ($reasonChanged && ! empty($validated['late_reason'])) {
                $attendance->recordLateArrivalAudit(
                    'reason_updated',
                    auth()->id(),
                    "Reason updated to: {$validated['late_reason']}".(! empty($validated['late_reason_notes']) ? " | Notes: {$validated['late_reason_notes']}" : '')
                );
            }

            if ($reviewChanged && ! empty($validated['late_review_status'])) {
                $attendance->recordLateArrivalAudit(
                    'review_status_updated',
                    auth()->id(),
                    "Review status changed to: {$validated['late_review_status']}".(! empty($validated['late_review_notes']) ? " | Notes: {$validated['late_review_notes']}" : '')
                );
            }
        }

        if ($overtimeHours > 0) {
            Overtime::updateOrCreate(
                ['employee_id' => $attendance->employee_id, 'attendance_id' => $attendance->id],
                [
                    'shift_id' => $shift->id,
                    'work_location' => $workLocation,
                    'date' => $attendance->attendance_date,
                    'regular_hours' => $regularHours,
                    'overtime_hours' => $overtimeHours,
                    'night_hours' => 0.00,
                    'status' => 'approved',
                    'actioned_by' => auth()->id(),
                ]
            );
        } else {
            Overtime::where('attendance_id', $attendance->id)->delete();
        }

        return redirect()->route('admin.attendance.index')->with('success', 'Attendance record updated successfully.');
    }

    /**
     * Quick update for late arrival reason and review status.
     * Accessible by Admin and authorized Staff; Employees are forbidden.
     */
    public function updateLateReason(Request $request, Attendance $attendance)
    {
        $user = auth()->user();
        if ($user && in_array($user->role, ['employee'])) {
            abort(403, 'Employees are not authorized to review late reasons or modify review determinations.');
        }

        $validated = $request->validate([
            'late_reason' => 'nullable|string|in:'.implode(',', Attendance::PREDEFINED_LATE_REASONS),
            'late_reason_notes' => 'nullable|string|max:1000',
            'late_review_status' => 'nullable|in:pending_review,reviewed,follow_up_required',
            'late_review_notes' => 'nullable|string|max:1000',
        ]);

        if (empty($attendance->late_reason) && empty($validated['late_reason'])) {
            return back()->withErrors(['late_reason' => 'A late arrival reason is required.'])->withInput();
        }

        if (! empty($validated['late_reason']) && $validated['late_reason'] === 'Other' && empty(trim($validated['late_reason_notes'] ?? ''))) {
            return back()->withErrors(['late_reason_notes' => 'Please provide an explanation in the notes when selecting "Other".'])->withInput();
        }

        $reasonChanged = false;
        if (! empty($validated['late_reason']) && $attendance->late_reason !== $validated['late_reason']) {
            $attendance->late_reason = $validated['late_reason'];
            $reasonChanged = true;
        }

        if (array_key_exists('late_reason_notes', $validated) && $attendance->late_reason_notes !== $validated['late_reason_notes']) {
            $attendance->late_reason_notes = $validated['late_reason_notes'];
            $reasonChanged = true;
        }

        if ($reasonChanged) {
            $attendance->late_reason_recorded_by = auth()->id();
            $attendance->late_reason_recorded_at = Carbon::now();
        }

        $reviewStatusChanged = (! empty($validated['late_review_status']) && $attendance->late_review_status !== $validated['late_review_status']);
        $reviewNotesChanged = (array_key_exists('late_review_notes', $validated) && $attendance->late_review_notes !== $validated['late_review_notes']);

        if ($reviewStatusChanged || $reviewNotesChanged) {
            if (! empty($validated['late_review_status'])) {
                $attendance->late_review_status = $validated['late_review_status'];
            }
            if (array_key_exists('late_review_notes', $validated)) {
                $attendance->late_review_notes = $validated['late_review_notes'];
            }
            $attendance->late_reviewed_by = auth()->id();
            $attendance->late_reviewed_at = Carbon::now();
        }

        $attendance->save();

        if ($reasonChanged) {
            $attendance->recordLateArrivalAudit(
                'reason_updated',
                auth()->id(),
                "Reason updated to: {$attendance->late_reason}".(! empty($attendance->late_reason_notes) ? " | Notes: {$attendance->late_reason_notes}" : '')
            );
        }

        if ($reviewStatusChanged) {
            $actionLabel = match ($attendance->late_review_status) {
                'reviewed' => 'Marked as Reviewed',
                'follow_up_required' => 'Follow-up Required / Further Explanation Requested',
                default => 'Review status set to Pending Review',
            };
            $attendance->recordLateArrivalAudit(
                'review_status_updated',
                auth()->id(),
                "{$actionLabel} by {$user->name}".(! empty($attendance->late_review_notes) ? " | Comments: {$attendance->late_review_notes}" : '')
            );
        } elseif ($reviewNotesChanged) {
            $attendance->recordLateArrivalAudit(
                'review_comments_added',
                auth()->id(),
                "Review comments added/updated: {$attendance->late_review_notes}"
            );
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Late arrival reason and review status updated successfully.',
                'attendance' => $attendance->fresh(['lateReasonRecordedByUser', 'lateReviewedByUser']),
            ]);
        }

        return back()->with('success', 'Late arrival reason review updated successfully.');
    }

    public function destroy(Attendance $attendance)
    {
        Overtime::where('attendance_id', $attendance->id)->delete();
        $attendance->delete();

        return redirect()->route('admin.attendance.index')->with('success', 'Attendance record deleted successfully.');
    }

    public function quickClock(Request $request)
    {
        $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'attendance_id' => 'nullable|exists:attendance,id',
            'action' => 'required|in:clock_in,clock_out,undo_clock_out',
        ]);

        $employee = Employee::findOrFail($request->employee_id);
        $attendance = $request->filled('attendance_id') ? Attendance::find($request->attendance_id) : null;

        try {
            if ($request->action === 'clock_in') {
                $lateReason = $request->get('late_reason');
                $lateReasonNotes = $request->get('late_reason_notes');
                $att = $this->attendanceService->recordCheckIn($employee, Carbon::now(), 'Clocked in by administrator', $attendance, $lateReason, $lateReasonNotes, auth()->user());

                return back()->with('success', "Clock-in recorded for {$employee->full_name} at ".Carbon::parse($att->check_in)->format('h:i A'));
            } elseif ($request->action === 'clock_out') {
                $att = $this->attendanceService->recordCheckOut($employee, Carbon::now(), 'Clocked out by administrator', $attendance);

                return back()->with('success', "Clock-out recorded for {$employee->full_name} at ".Carbon::parse($att->check_out)->format('h:i A'));
            } else {
                $att = $this->attendanceService->undoCheckOut($employee, $attendance, 'Accidental check-out undone by administrator');

                return back()->with('success', "Accidental punch-out undone for {$employee->full_name}. Shift is now restored as active/in-progress.");
            }
        } catch (\Exception $e) {
            return back()->withErrors(['clock' => $e->getMessage()]);
        }
    }

    public function toggleDayShift(Attendance $attendance)
    {
        $dayShift = Shift::where('type', 'day')->first() ?? Shift::where('name', 'like', '%Day%')->first();
        $nightShift = Shift::where('type', 'night')->first() ?? Shift::where('name', 'like', '%Night%')->first();

        if (! $dayShift || ! $nightShift) {
            return back()->withErrors(['shift' => 'Shift configurations could not be found.']);
        }

        $newDayState = ! $attendance->is_day_shift;
        $nightState = $attendance->is_night_shift;

        $this->updateShiftStates($attendance, $newDayState, $nightState, $dayShift, $nightShift);

        $employee = $attendance->employee;
        $msg = $newDayState
            ? ($nightState ? "🌞 & 🌙 {$employee->full_name} is now working BOTH Day and Night shifts!" : "🌞 {$employee->full_name} has been assigned to Day Shift.")
            : ($nightState ? "🌙 {$employee->full_name} is now working Night Shift only." : "⚪ {$employee->full_name} Day Shift removed.");

        return back()->with('success', $msg);
    }

    public function toggleNightShift(Attendance $attendance)
    {
        $dayShift = Shift::where('type', 'day')->first() ?? Shift::where('name', 'like', '%Day%')->first();
        $nightShift = Shift::where('type', 'night')->first() ?? Shift::where('name', 'like', '%Night%')->first();

        if (! $dayShift || ! $nightShift) {
            return back()->withErrors(['shift' => 'Shift configurations could not be found.']);
        }

        $dayState = $attendance->is_day_shift;
        $newNightState = ! $attendance->is_night_shift;

        $this->updateShiftStates($attendance, $dayState, $newNightState, $dayShift, $nightShift);

        $employee = $attendance->employee;
        $msg = $newNightState
            ? ($dayState ? "🌞 & 🌙 {$employee->full_name} is now working BOTH Day and Night shifts!" : "🌙 {$employee->full_name} has been assigned to Night Shift.")
            : ($dayState ? "🌞 {$employee->full_name} is now working Day Shift only." : "⚪ {$employee->full_name} Night Shift removed.");

        return back()->with('success', $msg);
    }

    protected function updateShiftStates(Attendance $attendance, bool $dayState, bool $nightState, Shift $dayShift, Shift $nightShift): void
    {
        $primaryShift = ($nightState && ! $dayState) ? $nightShift : $dayShift;

        $workingHours = $attendance->working_hours;
        $overtimeHours = $attendance->overtime_hours;
        $breakDuration = $primaryShift->break_duration ?? 0;
        $status = $attendance->status;
        $lateMinutes = $attendance->late_minutes;
        $earlyDeparture = $attendance->early_departure_minutes;

        if ($attendance->check_in) {
            $metrics = $this->attendanceService->calculateMetrics(
                $primaryShift,
                $attendance->attendance_date,
                $attendance->check_in,
                $attendance->check_out,
                $breakDuration
            );

            $status = $metrics['status'];
            $lateMinutes = $metrics['late_minutes'];
            $earlyDeparture = $metrics['early_departure_minutes'];
            $workingHours = $metrics['working_hours'];
            $overtimeHours = $metrics['overtime_hours'];
        } elseif ($dayState && $nightState) {
            $breakDuration = 60;
        }

        $attendance->update([
            'worked_day_shift' => $dayState,
            'worked_night_shift' => $nightState,
            'shift_id' => $primaryShift->id,
            'status' => $status,
            'late_minutes' => $lateMinutes,
            'early_departure_minutes' => $earlyDeparture,
            'regular_hours' => $metrics['regular_hours'] ?? $attendance->regular_hours,
            'working_hours' => $workingHours,
            'overtime_hours' => $overtimeHours,
            'night_hours' => $metrics['night_hours'] ?? $attendance->night_hours,
            'break_duration' => $breakDuration,
        ]);

        $employee = $attendance->employee;
        if ($employee) {
            EmployeeShift::where('employee_id', $employee->id)
                ->where('is_active', true)
                ->update([
                    'is_active' => false,
                    'end_date' => $attendance->attendance_date->copy()->subDay()->toDateString(),
                ]);

            $shiftNameDesc = ($dayState && $nightState) ? 'Day & Night Shifts' : $primaryShift->name;

            EmployeeShift::create([
                'employee_id' => $employee->id,
                'shift_id' => $primaryShift->id,
                'start_date' => $attendance->attendance_date->toDateString(),
                'is_active' => true,
                'notes' => "Shift updated to {$shiftNameDesc} via Attendance table",
            ]);

            $employee->update([
                'assigned_shift_id' => $primaryShift->id,
            ]);
        }

        if ($overtimeHours > 0) {
            Overtime::updateOrCreate(
                ['employee_id' => $attendance->employee_id, 'attendance_id' => $attendance->id],
                [
                    'shift_id' => $primaryShift->id,
                    'date' => $attendance->attendance_date,
                    'regular_hours' => round(max(0, $workingHours - $overtimeHours), 2),
                    'overtime_hours' => $overtimeHours,
                    'status' => 'approved',
                    'actioned_by' => auth()->id(),
                ]
            );
        } else {
            Overtime::where('attendance_id', $attendance->id)->delete();
        }
    }
}
