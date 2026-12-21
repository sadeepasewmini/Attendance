<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\EmployeeShift;
use App\Models\Finance\AccountingPeriod;
use App\Models\Finance\Payroll;
use App\Models\Holiday;
use App\Models\LateArrivalRequest;
use App\Models\Overtime;
use App\Models\Shift;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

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

        // Load active holidays matching visible attendance dates and/or selected filter date
        $datesOnPage = $attendances->getCollection()
            ->pluck('attendance_date')
            ->filter()
            ->map(fn ($d) => Carbon::parse($d)->toDateString());

        $minDate = $request->filled('date')
            ? Carbon::parse($request->date)->toDateString()
            : ($request->filled('start_date') ? Carbon::parse($request->start_date)->toDateString() : ($datesOnPage->min() ?? Carbon::today()->toDateString()));
        $maxDate = $request->filled('date')
            ? Carbon::parse($request->date)->toDateString()
            : ($request->filled('end_date') ? Carbon::parse($request->end_date)->toDateString() : ($datesOnPage->max() ?? Carbon::today()->toDateString()));

        $holidayMap = Holiday::getActiveHolidayMapInRange($minDate, $maxDate);
        $activeFilterHoliday = $request->filled('date')
            ? ($holidayMap[Carbon::parse($request->date)->toDateString()] ?? null)
            : Holiday::getHolidayForDate(Carbon::today()->toDateString());
        $activeHolidaysInView = collect($holidayMap)->unique('id')->values();

        // When filtering a specific active holiday date, display virtual Holiday rows for active employees
        // who have no recorded attendance entry on that date (without writing fake rows to the database).
        if ($request->filled('date') && $activeFilterHoliday && (! $request->filled('status') || $request->status === 'holiday')) {
            $filterDateStr = Carbon::parse($request->date)->toDateString();
            $existingIdsOnDate = Attendance::whereDate('attendance_date', $filterDateStr)
                ->pluck('employee_id')
                ->all();

            $missingHolidayEmployeesQuery = Employee::with('shift')
                ->where('status', 'active')
                ->whereNotIn('id', $existingIdsOnDate)
                ->orderBy('full_name');

            if ($request->filled('search')) {
                $search = $request->search;
                $missingHolidayEmployeesQuery->where(function ($q) use ($search) {
                    $q->where('full_name', 'like', "%{$search}%")
                        ->orWhere('employee_id', 'like', "%{$search}%");
                });
            }

            if ($request->filled('employee_id')) {
                $missingHolidayEmployeesQuery->where('employee_id', $request->employee_id);
            }

            if ($request->filled('shift_id')) {
                $shiftFilter = $request->shift_id;
                $missingHolidayEmployeesQuery->where(function ($q) use ($shiftFilter) {
                    if (is_numeric($shiftFilter)) {
                        $q->where('assigned_shift_id', (int) $shiftFilter);
                    } else {
                        $q->whereHas('shift', fn ($sq) => $sq->where('type', $shiftFilter));
                    }
                });
            }

            $missingEmployees = $missingHolidayEmployeesQuery->get();
            if ($missingEmployees->isNotEmpty()) {
                $realRecords = $attendances->total() > 0 ? $query->get() : collect();
                $virtualRecords = $missingEmployees->map(function (Employee $emp) use ($filterDateStr, $activeFilterHoliday) {
                    $isNight = $emp->shift?->type === 'night';
                    $att = new Attendance([
                        'employee_id' => $emp->id,
                        'shift_id' => $emp->assigned_shift_id,
                        'worked_day_shift' => ! $isNight,
                        'worked_night_shift' => $isNight,
                        'attendance_date' => $filterDateStr,
                        'working_hours' => 0.00,
                        'break_duration' => 0,
                        'overtime_hours' => 0.00,
                        'status' => 'holiday',
                        'late_minutes' => 0,
                        'early_departure_minutes' => 0,
                        'notes' => $activeFilterHoliday->name,
                    ]);
                    $att->exists = false;
                    $att->setRelation('employee', $emp);
                    if ($emp->shift) {
                        $att->setRelation('shift', $emp->shift);
                    }

                    return $att;
                });

                $combined = $realRecords->concat($virtualRecords);
                $perPage = 15;
                $currentPage = LengthAwarePaginator::resolveCurrentPage();
                $attendances = (new LengthAwarePaginator(
                    $combined->forPage($currentPage, $perPage)->values(),
                    $combined->count(),
                    $perPage,
                    $currentPage,
                    ['path' => $request->url()]
                ))->withQueryString();
            }
        }

        $lateArrivalRequestsMap = LateArrivalRequest::whereIn('employee_id', $attendances->getCollection()->pluck('employee_id')->filter()->unique())
            ->whereBetween('attendance_date', [$minDate, $maxDate])
            ->where('status', '!=', 'cancelled')
            ->orderByDesc('id')
            ->get()
            ->unique(fn (LateArrivalRequest $r) => $r->employee_id.'_'.$r->attendance_date->toDateString())
            ->keyBy(fn (LateArrivalRequest $r) => $r->employee_id.'_'.$r->attendance_date->toDateString());

        return view('admin.attendance.index', compact(
            'attendances',
            'employees',
            'shifts',
            'holidayMap',
            'activeFilterHoliday',
            'activeHolidaysInView',
            'lateArrivalRequestsMap'
        ));
    }

    public function create(Request $request)
    {
        $employees = Employee::where('status', 'active')->orderBy('full_name')->get();
        $shifts = Shift::where('status', 'active')->get();

        $selectedEmployee = $request->filled('employee_id')
            ? Employee::with('shift')->find($request->integer('employee_id'))
            : null;
        $selectedDate = $request->filled('date')
            ? Carbon::parse($request->date)
            : null;

        return view('admin.attendance.create', compact('employees', 'shifts', 'selectedEmployee', 'selectedDate'));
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
            'status' => 'nullable|in:present,late,absent,half_day,leave,holiday,off_day,wfh,hybrid,holiday_worked',
            'work_location' => 'nullable|in:office,remote,office_remote',
            'notes' => 'nullable|string|max:500',
        ]);

        $employee = Employee::findOrFail($validated['employee_id']);
        $shift = Shift::findOrFail($validated['shift_id']);
        $attendanceDate = Carbon::parse($validated['attendance_date']);

        $checkIn = ! empty($validated['check_in']) ? Carbon::parse($validated['check_in']) : null;
        $checkOut = ! empty($validated['check_out']) ? Carbon::parse($validated['check_out']) : null;
        $breakMinutes = $validated['break_duration'] ?? $shift->break_duration;

        $metrics = $this->attendanceService->calculateMetrics($shift, $attendanceDate, $checkIn, $checkOut, $breakMinutes);

        // Check if unique record already exists for this employee and date
        $existing = Attendance::where('employee_id', $employee->id)
            ->where('attendance_date', $attendanceDate->toDateString())
            ->first();

        if ($existing) {
            return back()->withErrors(['attendance_date' => 'An attendance record already exists for this employee on '.$attendanceDate->toDateString().'. Please edit that record instead.'])->withInput();
        }

        $workLocation = $request->get('work_location', 'office');
        $requestedStatus = $validated['status'] ?? null;

        if ($requestedStatus === 'wfh') {
            $workLocation = 'remote';
            $metrics['status'] = 'wfh';
            $metrics['regular_hours'] = 0.00;
            $metrics['overtime_hours'] = 0.00;
            $metrics['night_hours'] = 0.00;
            $metrics['late_minutes'] = 0;
            $metrics['early_departure_minutes'] = 0;
        } elseif ($requestedStatus === 'hybrid') {
            $workedHours = 0.00;
            if ($checkIn && $checkOut) {
                $end = $checkOut->lessThan($checkIn) ? $checkIn->copy()->addMinute() : $checkOut;
                $netMins = max(0, (int) round($checkIn->diffInMinutes($end)) - (int) ($breakMinutes ?? 0));
                $workedHours = round($netMins / 60, 2);
            }
            $workLocation = 'office_remote';
            $metrics['status'] = 'hybrid';
            $metrics['regular_hours'] = $workedHours;
            $metrics['overtime_hours'] = 0.00;
            $metrics['night_hours'] = 0.00;
            $metrics['late_minutes'] = 0;
            $metrics['early_departure_minutes'] = 0;
        } elseif ($requestedStatus === 'holiday_worked') {
            $workedHours = 0.00;
            if ($checkIn && $checkOut) {
                $end = $checkOut->lessThan($checkIn) ? $checkIn->copy()->addMinute() : $checkOut;
                $netMins = max(0, (int) round($checkIn->diffInMinutes($end)) - (int) ($breakMinutes ?? 0));
                $workedHours = round($netMins / 60, 2);
            }
            $metrics['status'] = 'holiday_worked';
            $metrics['regular_hours'] = 0.00;
            $metrics['overtime_hours'] = 0.00;
            $metrics['night_hours'] = 0.00;
            $metrics['late_minutes'] = 0;
            $metrics['early_departure_minutes'] = 0;
            $holidayWorkedHours = $workedHours;
        }

        $att = Attendance::create([
            'employee_id' => $employee->id,
            'shift_id' => $shift->id,
            'work_location' => $workLocation,
            'worked_day_shift' => $shift->type === 'day',
            'worked_night_shift' => $shift->type === 'night',
            'attendance_date' => $attendanceDate->toDateString(),
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'regular_hours' => $metrics['regular_hours'],
            'working_hours' => $requestedStatus === 'holiday_worked' ? ($holidayWorkedHours ?? 0.00) : $metrics['regular_hours'],
            'break_duration' => $metrics['break_duration'],
            'overtime_hours' => $metrics['overtime_hours'],
            'night_hours' => $metrics['night_hours'],
            'status' => $metrics['status'],
            'late_minutes' => $metrics['late_minutes'],
            'early_departure_minutes' => $metrics['early_departure_minutes'],
            'late_reason' => null,
            'late_reason_notes' => null,
            'late_reason_recorded_by' => null,
            'late_reason_recorded_at' => null,
            'late_review_status' => null,
            'notes' => $validated['notes'] ?? null,
            'created_by' => auth()->id(),
        ]);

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

    public function show(Attendance $attendance)
    {
        return redirect()->route('admin.attendance.edit', $attendance);
    }

    public function edit(Attendance $attendance)
    {
        $attendance->load([
            'employee',
            'shift',
            'lateReasonRecordedByUser',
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
            'status' => 'required|in:present,late,absent,half_day,leave,holiday,off_day,wfh,hybrid,holiday_worked',
            'break_duration' => 'nullable|integer|min:0',
            'work_location' => 'nullable|in:office,remote,office_remote',
            'notes' => 'nullable|string|max:500',
            'recalculate' => 'nullable|boolean',
        ]);

        $shift = Shift::findOrFail($validated['shift_id']);
        $attendanceDate = Carbon::parse($attendance->attendance_date);
        $checkIn = ! empty($validated['check_in']) ? Carbon::parse($validated['check_in']) : null;
        $checkOut = ! empty($validated['check_out']) ? Carbon::parse($validated['check_out']) : null;
        $breakMinutes = $validated['break_duration'] ?? $attendance->break_duration;
        $workLocation = $request->get('work_location', $attendance->work_location ?? 'office');
        if (! $request->filled('work_location') && in_array($validated['status'], ['present', 'late', 'half_day'], true)) {
            $workLocation = 'office';
        }

        if ($validated['status'] === 'wfh') {
            $status = 'wfh';
            $workLocation = 'remote';
            $regularHours = 0.00;
            $workingHours = 0.00;
            $overtimeHours = 0.00;
            $nightHours = 0.00;
            $lateMinutes = 0;
            $earlyDeparture = 0;
        } elseif ($validated['status'] === 'hybrid') {
            $status = 'hybrid';
            $workLocation = 'office_remote';
            $overtimeHours = 0.00;
            $nightHours = 0.00;
            $lateMinutes = 0;
            $earlyDeparture = 0;
            if ($checkIn && $checkOut) {
                $end = $checkOut->lessThan($checkIn) ? $checkIn->copy()->addMinute() : $checkOut;
                $netMins = max(0, (int) round($checkIn->diffInMinutes($end)) - (int) ($breakMinutes ?? 0));
                $regularHours = round($netMins / 60, 2);
                $workingHours = $regularHours;
            } else {
                $regularHours = (float) ($attendance->regular_hours ?? 0.00);
                $workingHours = (float) ($attendance->working_hours ?? $regularHours);
            }
        } elseif ($validated['status'] === 'holiday_worked') {
            $status = 'holiday_worked';
            $regularHours = 0.00;
            $overtimeHours = 0.00;
            $nightHours = 0.00;
            $lateMinutes = 0;
            $earlyDeparture = 0;
            if ($checkIn && $checkOut) {
                $end = $checkOut->lessThan($checkIn) ? $checkIn->copy()->addMinute() : $checkOut;
                $netMins = max(0, (int) round($checkIn->diffInMinutes($end)) - (int) ($breakMinutes ?? 0));
                $workingHours = round($netMins / 60, 2);
            } else {
                $workingHours = (float) ($attendance->working_hours ?? 0.00);
            }
        } elseif ($checkIn) {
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
            $attendance->update($updateData);

            $attendance->recordLateArrivalAudit(
                'arrival_corrected',
                auth()->id(),
                'Arrival time updated to '.($checkIn ? $checkIn->format('h:i A') : 'N/A')."; status changed from {$attendance->getOriginal('status')} to {$status}. Previous reason [{$attendance->late_reason}] preserved."
            );
        } else {
            $attendance->update($updateData);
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

    public function destroy(Attendance $attendance)
    {
        Overtime::where('attendance_id', $attendance->id)->delete();
        $attendance->delete();

        $message = 'Attendance record deleted successfully.';
        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
            ]);
        }

        return redirect()->route('admin.attendance.index')->with('success', $message);
    }

    public function updateLateReason(Request $request, Attendance $attendance)
    {
        $validated = $request->validate([
            'late_reason' => [
                'required',
                'string',
                function ($attribute, $value, $fail) {
                    if (! in_array(Attendance::normalizeLateReason($value), Attendance::PREDEFINED_LATE_REASONS, true)) {
                        $fail('The selected late arrival reason is invalid.');
                    }
                },
            ],
            'late_reason_notes' => 'nullable|string|max:1000',
            'late_reason_other_explanation' => 'nullable|string|max:255',
        ]);

        $normalizedReason = Attendance::normalizeLateReason($validated['late_reason']);
        $otherExplanation = trim($validated['late_reason_other_explanation'] ?? '');
        $notes = trim($validated['late_reason_notes'] ?? '');

        if ($normalizedReason === 'Other') {
            if ($otherExplanation === '' && $notes === '') {
                return back()->withErrors(['late_reason_other_explanation' => 'Please provide an explanation when selecting "Other".'])->withInput();
            }

            $finalNotes = ($otherExplanation !== '')
                ? (($notes !== '' && $notes !== $otherExplanation) ? "{$otherExplanation} — {$notes}" : $otherExplanation)
                : $notes;
        } else {
            $finalNotes = $notes !== '' ? $notes : null;
        }

        $isEdit = ! empty($attendance->late_reason);
        $attendance->late_reason = $normalizedReason;
        $attendance->late_reason_notes = $finalNotes;
        $attendance->late_reason_recorded_by = auth()->id();
        $attendance->late_reason_recorded_at = Carbon::now();
        $attendance->save();

        $action = $isEdit ? 'admin_updated_reason' : 'admin_recorded_reason';
        $auditText = ($isEdit ? 'Admin updated reason: ' : 'Admin recorded reason: ').$normalizedReason.(! empty($attendance->late_reason_notes) ? " | Notes: {$attendance->late_reason_notes}" : '');

        $attendance->recordLateArrivalAudit($action, auth()->id(), $auditText);

        $message = $isEdit
            ? 'Late arrival reason updated successfully.'
            : 'Late arrival reason recorded successfully.';

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'attendance' => $attendance,
            ]);
        }

        return back()->with('success', $message);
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

                if ($request->wantsJson()) {
                    return response()->json([
                        'success' => true,
                        'message' => "Clock-in recorded for {$employee->full_name} at ".Carbon::parse($att->check_in)->format('h:i A'),
                        'attendance' => $att,
                        'is_day_active' => $att->is_day_active,
                        'is_night_shift' => $att->is_night_shift,
                    ]);
                }

                return back()->with('success', "Clock-in recorded for {$employee->full_name} at ".Carbon::parse($att->check_in)->format('h:i A'));
            } elseif ($request->action === 'clock_out') {
                $att = $this->attendanceService->recordCheckOut($employee, Carbon::now(), 'Clocked out by administrator', $attendance);

                if ($request->wantsJson()) {
                    return response()->json([
                        'success' => true,
                        'message' => "Clock-out recorded for {$employee->full_name} at ".Carbon::parse($att->check_out)->format('h:i A'),
                        'attendance' => $att,
                        'is_day_active' => $att->is_day_active,
                        'is_night_shift' => $att->is_night_shift,
                    ]);
                }

                return back()->with('success', "Clock-out recorded for {$employee->full_name} at ".Carbon::parse($att->check_out)->format('h:i A'));
            } else {
                $att = $this->attendanceService->undoCheckOut($employee, $attendance, 'Accidental check-out undone by administrator');

                if ($request->wantsJson()) {
                    return response()->json([
                        'success' => true,
                        'message' => "Accidental punch-out undone for {$employee->full_name}. Shift is now restored as active/in-progress.",
                        'attendance' => $att,
                        'is_day_active' => $att->is_day_active,
                        'is_night_shift' => $att->is_night_shift,
                    ]);
                }

                return back()->with('success', "Accidental punch-out undone for {$employee->full_name}. Shift is now restored as active/in-progress.");
            }
        } catch (\Exception $e) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'error' => $e->getMessage()], 422);
            }

            return back()->withErrors(['clock' => $e->getMessage()]);
        }
    }

    public function toggleDayShift(Attendance $attendance)
    {
        $user = auth()->user();
        if (! $user || ! $user->isAdmin()) {
            abort(403, 'Unauthorized. Only Admins and Super Admins can modify Day Shift designations.');
        }

        $dayShift = Shift::where('type', 'day')->first() ?? Shift::where('name', 'like', '%Day%')->first();
        $nightShift = Shift::where('type', 'night')->first() ?? Shift::where('name', 'like', '%Night%')->first();

        if (! $dayShift || ! $nightShift) {
            if (request()->wantsJson()) {
                return response()->json(['success' => false, 'error' => 'Shift configurations could not be found.'], 422);
            }

            return back()->withErrors(['shift' => 'Shift configurations could not be found.']);
        }

        $newDayState = ! $attendance->is_day_shift;
        $nightState = $attendance->is_night_shift;

        $this->updateShiftStates($attendance, $newDayState, $nightState, $dayShift, $nightShift);

        $employee = $attendance->employee;
        $msg = $newDayState
            ? ($nightState ? "🌞 & 🌙 {$employee->full_name} is now working BOTH Day and Night shifts!" : "🌞 {$employee->full_name} has been assigned to Day Shift.")
            : ($nightState ? "🌙 {$employee->full_name} is now working Night Shift only." : "⚪ {$employee->full_name} Day Shift removed.");

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'is_day_shift' => $attendance->is_day_shift,
                'is_day_active' => $attendance->is_day_active,
                'is_night_shift' => $attendance->is_night_shift,
            ]);
        }

        return back()->with('success', $msg);
    }

    public function toggleNightShift(Attendance $attendance)
    {
        $user = auth()->user();
        if (! $user || ! $user->isAdmin()) {
            abort(403, 'Unauthorized. Only Admins and Super Admins can activate or deactivate Night Shift.');
        }

        // Subject to payroll and accounting period locking rules
        $date = $attendance->attendance_date;
        $year = (int) $date->format('Y');
        $month = (int) $date->format('m');
        $periodKey = $date->format('Y-m');

        $isPeriodLocked = AccountingPeriod::isPeriodLocked($year, $month);
        $isPayrollLocked = Payroll::where('payroll_month', $periodKey.'-01')
            ->orWhere('payroll_month', $date->copy()->startOfMonth()->toDateString())
            ->get()
            ->contains(fn ($p) => $p->isLocked());

        if ($isPeriodLocked || $isPayrollLocked) {
            $lockMsg = 'Cannot modify Night Shift designation because the attendance / payroll period for this month is locked.';
            if (request()->wantsJson()) {
                return response()->json(['success' => false, 'error' => $lockMsg], 422);
            }

            return back()->withErrors(['night_shift' => $lockMsg]);
        }

        $dayShift = Shift::where('type', 'day')->first() ?? Shift::where('name', 'like', '%Day%')->first();
        $nightShift = Shift::where('type', 'night')->first() ?? Shift::where('name', 'like', '%Night%')->first();

        if (! $dayShift || ! $nightShift) {
            if (request()->wantsJson()) {
                return response()->json(['success' => false, 'error' => 'Shift configurations could not be found.'], 422);
            }

            return back()->withErrors(['shift' => 'Shift configurations could not be found.']);
        }

        $prevNightState = (bool) ($attendance->is_night_shift || $attendance->worked_night_shift);
        $newNightState = ! $prevNightState;
        $dayState = (bool) $attendance->is_day_shift;

        // Record audit trail of activation/deactivation
        $attendance->recordNightShiftAudit(
            $prevNightState,
            $newNightState,
            $user->id,
            $newNightState
                ? "Night Shift manually activated by {$user->name} ({$user->role_label})"
                : "Night Shift manually deactivated by {$user->name} ({$user->role_label})"
        );

        $this->updateShiftStates($attendance, $dayState, $newNightState, $dayShift, $nightShift);
        $attendance->refresh();

        $employee = $attendance->employee;
        $msg = $newNightState
            ? ($dayState ? "🌞 & 🌙 {$employee->full_name} Night Shift manually activated (working both shifts)." : "🌙 {$employee->full_name} Night Shift manually activated.")
            : "⚪ {$employee->full_name} Night Shift deactivated (returned to Not Marked).";

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'is_day_shift' => $attendance->is_day_shift,
                'is_day_active' => $attendance->is_day_active,
                'is_night_shift' => $attendance->is_night_shift,
            ]);
        }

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
            'is_night_shift' => $nightState,
            'night_shift_marked_by' => $nightState ? auth()->id() : null,
            'night_shift_marked_at' => $nightState ? now() : null,
            'shift_id' => $primaryShift->id,
            'status' => $status,
            'late_minutes' => $lateMinutes,
            'early_departure_minutes' => $earlyDeparture,
            'regular_hours' => $metrics['regular_hours'] ?? $attendance->regular_hours,
            'working_hours' => $workingHours,
            'overtime_hours' => $overtimeHours,
            'night_hours' => 0.00,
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
