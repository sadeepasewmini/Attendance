<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\EmployeeShift;
use App\Models\Shift;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShiftController extends Controller
{
    public function index()
    {
        $shifts = Shift::withCount(['employees'])->get();
        $employees = Employee::where('status', 'active')->orderBy('full_name')->get();

        return view('admin.shifts.index', compact('shifts', 'employees'));
    }

    public function create()
    {
        return view('admin.shifts.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'type' => 'required|in:day,night,custom',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i',
            'grace_period' => 'required|integer|min:0|max:120',
            'break_duration' => 'required|integer|min:0|max:180',
            'status' => 'required|in:active,inactive',
            'description' => 'nullable|string|max:500',
        ]);

        Shift::create($validated);

        return redirect()->route('admin.shifts.index')->with('success', 'Shift created successfully.');
    }

    public function show(Shift $shift)
    {
        return redirect()->route('admin.shifts.edit', $shift);
    }

    public function edit(Shift $shift)
    {
        return view('admin.shifts.edit', compact('shift'));
    }

    public function update(Request $request, Shift $shift, AttendanceService $attendanceService)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'type' => 'required|in:day,night,custom',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i',
            'grace_period' => 'required|integer|min:0|max:120',
            'break_duration' => 'required|integer|min:0|max:180',
            'status' => 'required|in:active,inactive',
            'description' => 'nullable|string|max:500',
        ]);

        $shift->update($validated);
        $shift->refresh();

        // Recalculate today's attendance records assigned to this shift so live late/status matches the updated schedule.
        $today = Carbon::today()->toDateString();
        $todayRecords = Attendance::where('shift_id', $shift->id)
            ->whereDate('attendance_date', $today)
            ->whereNotNull('check_in')
            ->get();

        $recalculated = 0;
        foreach ($todayRecords as $record) {
            if (in_array($record->status, ['leave', 'holiday', 'off_day', 'wfh', 'hybrid'], true)) {
                continue;
            }

            $shiftDate = Carbon::parse($record->attendance_date);
            $checkIn = Carbon::parse($record->check_in);

            if ($record->check_out) {
                $metrics = $attendanceService->calculateMetrics(
                    $shift,
                    $shiftDate,
                    $checkIn,
                    Carbon::parse($record->check_out),
                    (int) ($record->break_duration ?? $shift->break_duration ?? 0),
                    (bool) $record->is_manual_night_shift
                );
                $record->update([
                    'status' => $metrics['status'],
                    'late_minutes' => $metrics['late_minutes'],
                    'early_departure_minutes' => $metrics['early_departure_minutes'],
                    'working_hours' => $metrics['working_hours'],
                    'regular_hours' => $metrics['regular_hours'],
                    'overtime_hours' => $metrics['overtime_hours'],
                    'night_hours' => $metrics['night_hours'],
                ]);
            } else {
                $scheduledStart = $shiftDate->copy()->setTimeFromTimeString($shift->start_time);
                $graceThreshold = $scheduledStart->copy()->addMinutes((int) ($shift->grace_period ?? 0));
                if ($checkIn->greaterThan($graceThreshold)) {
                    $record->update([
                        'status' => 'late',
                        'late_minutes' => (int) abs($checkIn->diffInMinutes($scheduledStart)),
                    ]);
                } else {
                    $record->update([
                        'status' => 'present',
                        'late_minutes' => 0,
                    ]);
                }
            }

            $recalculated++;
        }

        $msg = 'Shift updated successfully.';
        if ($recalculated > 0) {
            $msg .= " Recalculated {$recalculated} attendance record(s) for today.";
        }

        return redirect()->route('admin.shifts.index')->with('success', $msg);
    }

    public function destroy(Shift $shift)
    {
        if ($shift->employees()->count() > 0) {
            return back()->withErrors(['shift' => 'Cannot delete this shift because it has assigned employees. Reassign employees first.']);
        }

        $shift->delete();

        return redirect()->route('admin.shifts.index')->with('success', 'Shift deleted successfully.');
    }

    public function assign(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'shift_id' => 'required|exists:shifts,id',
            'effective_date' => 'required|date',
            'notes' => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($validated) {
            $employee = Employee::findOrFail($validated['employee_id']);

            // Deactivate previous active assignment
            EmployeeShift::where('employee_id', $employee->id)
                ->where('is_active', true)
                ->update([
                    'is_active' => false,
                    'end_date' => Carbon::parse($validated['effective_date'])->subDay()->toDateString(),
                ]);

            // Create new shift history record
            EmployeeShift::create([
                'employee_id' => $employee->id,
                'shift_id' => $validated['shift_id'],
                'start_date' => $validated['effective_date'],
                'is_active' => true,
                'notes' => $validated['notes'] ?? 'Shift assigned/rotated by admin',
            ]);

            // Update employee assigned shift
            $employee->update([
                'assigned_shift_id' => $validated['shift_id'],
            ]);
        });

        return redirect()->route('admin.shifts.index')->with('success', 'Shift assignment updated successfully.');
    }
}
