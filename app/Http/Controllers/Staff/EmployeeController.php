<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Shift;
use Illuminate\Http\Request;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $query = Employee::with(['shift', 'user'])->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('employee_id', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('job_position', 'like', "%{$search}%");
            });
        }

        if ($request->filled('shift_id')) {
            $query->where('assigned_shift_id', $request->shift_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $employees = $query->paginate(12)->withQueryString();
        $shifts = Shift::where('status', 'active')->get();

        return view('staff.employees.index', compact('employees', 'shifts'));
    }

    public function show(Employee $employee)
    {
        $employee->load(['shift', 'user', 'shiftHistory.shift']);
        $recentAttendances = $employee->attendances()->latest('attendance_date')->take(10)->get();
        $recentLeaves = $employee->leaveRequests()->with('leaveType')->latest('start_date')->take(5)->get();
        $recentOvertimes = $employee->overtimes()->latest('date')->take(5)->get();

        return view('staff.employees.show', compact('employee', 'recentAttendances', 'recentLeaves', 'recentOvertimes'));
    }
}
