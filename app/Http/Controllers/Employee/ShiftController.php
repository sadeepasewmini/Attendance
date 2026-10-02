<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\EmployeeShift;

class ShiftController extends Controller
{
    public function index()
    {
        $employee = auth()->user()->employee;
        if (! $employee) {
            abort(403);
        }

        $employee->load('shift');
        $shiftHistory = EmployeeShift::with('shift')
            ->where('employee_id', $employee->id)
            ->latest('start_date')
            ->get();

        return view('employee.shift.index', compact('employee', 'shiftHistory'));
    }
}
