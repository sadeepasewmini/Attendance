<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\ExtraWork;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $employee = auth()->user()->employee;
        if (! $employee) {
            abort(403);
        }

        $query = Attendance::with('shift')
            ->where('employee_id', $employee->id)
            ->latest('attendance_date');

        if ($request->filled('month')) {
            $date = Carbon::parse($request->month.'-01');
            $query->whereYear('attendance_date', $date->year)
                ->whereMonth('attendance_date', $date->month);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $attendances = $query->paginate(15)->withQueryString();

        $stats = [
            'present' => Attendance::where('employee_id', $employee->id)->where('status', 'present')->count(),
            'late' => Attendance::where('employee_id', $employee->id)->where('status', 'late')->count(),
            'absent' => Attendance::where('employee_id', $employee->id)->where('status', 'absent')->count(),
            'total_hours' => (float) Attendance::where('employee_id', $employee->id)->sum('working_hours'),
        ];

        return view('employee.attendance.index', compact('attendances', 'stats'));
    }

    /**
     * Personal Monthly Summary: Total days worked & total hours worked for this employee.
     */
    public function monthlySummary(Request $request)
    {
        $employee = auth()->user()->employee;
        if (! $employee) {
            abort(403, 'Employee profile not associated with this account.');
        }

        $month = $request->get('month', Carbon::now()->format('Y-m'));
        $parsedDate = Carbon::parse($month.'-01');
        $startOfMonth = $parsedDate->copy()->startOfMonth()->toDateString();
        $endOfMonth = $parsedDate->copy()->endOfMonth()->toDateString();

        // Strictly query ONLY this employee's records
        $attendances = Attendance::with('shift')
            ->where('employee_id', $employee->id)
            ->whereBetween('attendance_date', [$startOfMonth, $endOfMonth])
            ->orderBy('attendance_date', 'asc')
            ->get();

        $daysWorked = $attendances->filter(function ($a) {
            return in_array($a->status, ['present', 'late', 'half_day']) || ! is_null($a->check_in) || (float) $a->working_hours > 0;
        })->count();

        $totalHoursWorked = (float) $attendances->sum('working_hours');
        $daysPresent = $attendances->where('status', 'present')->count();
        $daysLate = $attendances->where('status', 'late')->count();
        $daysHalfDay = $attendances->where('status', 'half_day')->count();
        $daysAbsent = $attendances->where('status', 'absent')->count();
        $daysLeave = $attendances->where('status', 'leave')->count();
        $totalOvertime = (float) $attendances->sum('overtime_hours');
        $totalLateMinutes = (int) $attendances->sum('late_minutes');

        $extraWorks = ExtraWork::where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->whereBetween('work_date', [$startOfMonth, $endOfMonth])
            ->get();
        $remoteHours = (float) $extraWorks->where('work_type', 'remote_work')->sum('duration_hours');
        $extraOtHours = (float) $extraWorks->where('work_type', 'overtime')->sum('duration_hours');
        $totalExtraWorkHours = round($remoteHours + $extraOtHours, 2);
        $grandTotalHoursWorked = round($totalHoursWorked + $totalExtraWorkHours, 2);

        return view('employee.attendance.monthly_summary', compact(
            'employee',
            'month',
            'parsedDate',
            'attendances',
            'daysWorked',
            'totalHoursWorked',
            'daysPresent',
            'daysLate',
            'daysHalfDay',
            'daysAbsent',
            'daysLeave',
            'totalOvertime',
            'totalLateMinutes',
            'remoteHours',
            'extraOtHours',
            'totalExtraWorkHours',
            'grandTotalHoursWorked'
        ));
    }
}
