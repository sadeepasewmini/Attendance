<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Shift;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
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
        } elseif ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('attendance_date', [$request->start_date, $request->end_date]);
        }

        $attendances = $query->paginate(15)->withQueryString();
        $employees = Employee::where('status', 'active')->orderBy('full_name')->get();
        $shifts = Shift::where('status', 'active')->get();
        $title = 'All Attendance Monitoring';

        return view('staff.attendance.index', compact('attendances', 'employees', 'shifts', 'title'));
    }

    public function dayShift(Request $request)
    {
        $query = Attendance::with(['employee.shift', 'shift'])
            ->whereHas('employee')
            ->filterByShift('day')
            ->latest('attendance_date');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('employee', function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('employee_id', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date')) {
            $query->where('attendance_date', $request->date);
        }

        $attendances = $query->paginate(15)->withQueryString();
        $employees = Employee::where('status', 'active')->orderBy('full_name')->get();
        $shifts = Shift::where('type', 'day')->get();
        $title = 'Day Shift Attendance Monitoring';

        return view('staff.attendance.index', compact('attendances', 'employees', 'shifts', 'title'));
    }

    public function nightShift(Request $request)
    {
        $query = Attendance::with(['employee.shift', 'shift'])
            ->whereHas('employee')
            ->filterByShift('night')
            ->latest('attendance_date');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('employee', function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('employee_id', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date')) {
            $query->where('attendance_date', $request->date);
        }

        $attendances = $query->paginate(15)->withQueryString();
        $employees = Employee::where('status', 'active')->orderBy('full_name')->get();
        $shifts = Shift::where('type', 'night')->get();
        $title = 'Night Shift Attendance Monitoring (Midnight Crossings)';

        return view('staff.attendance.index', compact('attendances', 'employees', 'shifts', 'title'));
    }

    public function show(Attendance $attendance)
    {
        $attendance->load(['employee.shift', 'shift', 'overtime']);

        return view('staff.attendance.show', compact('attendance'));
    }
}
