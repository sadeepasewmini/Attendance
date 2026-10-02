<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Overtime;
use App\Models\Shift;
use Carbon\Carbon;
use Illuminate\Http\Request;

class OvertimeController extends Controller
{
    public function index(Request $request)
    {
        $today = Carbon::today();

        $query = Overtime::with(['employee', 'shift', 'actionedByUser'])->latest('date');

        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        if ($request->filled('shift_id')) {
            $query->where('shift_id', $request->shift_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date')) {
            $query->where('date', $request->date);
        } elseif ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('date', [$request->start_date, $request->end_date]);
        }

        $overtimes = $query->paginate(15)->withQueryString();
        $employees = Employee::where('status', 'active')->orderBy('full_name')->get();
        $shifts = Shift::where('status', 'active')->get();

        $stats = [
            'today' => (float) Overtime::where('date', $today->toDateString())->where('status', 'approved')->sum('overtime_hours'),
            'week' => (float) Overtime::whereBetween('date', [$today->copy()->startOfWeek()->toDateString(), $today->copy()->endOfWeek()->toDateString()])->where('status', 'approved')->sum('overtime_hours'),
            'month' => (float) Overtime::whereYear('date', $today->year)->whereMonth('date', $today->month)->where('status', 'approved')->sum('overtime_hours'),
            'total' => (float) Overtime::where('status', 'approved')->sum('overtime_hours'),
        ];

        return view('staff.overtime.index', compact('overtimes', 'employees', 'shifts', 'stats'));
    }
}
