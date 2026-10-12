<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Services\WorkTimeClassificationService;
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
     * Personal Monthly Summary: Total days worked & strictly classified hours for this employee.
     */
    public function monthlySummary(Request $request, WorkTimeClassificationService $classificationService)
    {
        $employee = auth()->user()->employee;
        if (! $employee) {
            abort(403, 'Employee profile not associated with this account.');
        }

        $month = $request->get('month', Carbon::now()->format('Y-m'));
        $data = $classificationService->getMonthlySummaryForEmployee($employee, $month);

        $parsedDate = $data['parsed_date'];
        $attendances = $data['attendances'];
        $extraWorks = $data['extra_works'];
        $daysWorked = $data['days_worked'];
        $daysPresent = $data['days_present'];
        $daysLate = $data['days_late'];
        $daysHalfDay = $data['days_half_day'];
        $daysAbsent = $data['days_absent'];
        $daysLeave = $data['days_leave'];
        $daysOff = $data['days_off'];

        // Strictly distinct categories
        $regularOfficeHours = $data['regular_office_hours'];
        $totalHoursWorked = $regularOfficeHours; // strictly regular office work, NEVER mixed with OT/Night/Remote!
        $totalOvertime = $data['overtime_hours'];
        $totalNightHours = 0.00;
        $totalNightDays = $data['night_days'];
        $approvedRemoteHours = $data['remote_hours'];

        // Approved extra aggregates
        $approvedExtraOtHours = (float) $extraWorks->where('status', 'approved')->where('work_type', 'overtime')->sum('duration_hours');
        $approvedExtraNightHours = 0.00;
        $totalApprovedExtraHours = round($approvedExtraOtHours + $approvedRemoteHours, 2);

        $pendingExtraHours = $data['pending_extra_hours'];
        $pendingExtraCount = $data['pending_extra_count'];
        $grandTotalHours = $data['grand_total_hours'];
        $totalLateMinutes = (int) $attendances->sum('late_minutes');

        $extraWorksByDay = $extraWorks->groupBy(function ($ew) {
            return (int) $ew->work_date->format('j');
        });

        $dailyRecords = $data['daily_records'];

        return view('employee.attendance.monthly_summary', compact(
            'employee',
            'month',
            'parsedDate',
            'attendances',
            'daysWorked',
            'totalHoursWorked',
            'regularOfficeHours',
            'daysPresent',
            'daysLate',
            'daysHalfDay',
            'daysAbsent',
            'daysLeave',
            'daysOff',
            'totalOvertime',
            'totalNightHours',
            'totalNightDays',
            'totalLateMinutes',
            'extraWorks',
            'approvedRemoteHours',
            'approvedExtraOtHours',
            'approvedExtraNightHours',
            'totalApprovedExtraHours',
            'pendingExtraHours',
            'pendingExtraCount',
            'grandTotalHours',
            'extraWorksByDay',
            'dailyRecords',
            'data'
        ));
    }
}
