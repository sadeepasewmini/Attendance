<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Overtime;
use Carbon\Carbon;
use Illuminate\Http\Request;

class OvertimeController extends Controller
{
    public function index(Request $request)
    {
        $employee = auth()->user()->employee;
        if (! $employee) {
            abort(403);
        }

        $today = Carbon::today();

        $query = Overtime::with('shift')
            ->where('employee_id', $employee->id)
            ->latest('date');

        if ($request->filled('month')) {
            $date = Carbon::parse($request->month.'-01');
            $query->whereYear('date', $date->year)->whereMonth('date', $date->month);
        }

        $overtimes = $query->paginate(12)->withQueryString();

        $stats = [
            'total' => (float) Overtime::where('employee_id', $employee->id)->where('status', 'approved')->sum('overtime_hours'),
            'month' => (float) Overtime::where('employee_id', $employee->id)->where('status', 'approved')->whereYear('date', $today->year)->whereMonth('date', $today->month)->sum('overtime_hours'),
            'count' => Overtime::where('employee_id', $employee->id)->where('status', 'approved')->count(),
        ];

        return view('employee.overtime.index', compact('overtimes', 'stats'));
    }
}
