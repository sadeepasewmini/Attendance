<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\ExtraWork;
use App\Models\LeaveRequest;
use App\Models\Overtime;
use App\Models\Shift;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $type = $request->get('type', 'attendance');
        $startDate = $request->get('start_date', Carbon::today()->subDays(14)->toDateString());
        $endDate = $request->get('end_date', Carbon::today()->toDateString());
        $employeeId = $request->get('employee_id');
        $shiftId = $request->get('shift_id');
        $status = $request->get('status');

        $employees = Employee::where('status', 'active')->orderBy('full_name')->get();
        $shifts = Shift::all();

        $data = [];

        switch ($type) {
            case 'late':
                $q = Attendance::with(['employee', 'shift'])
                    ->whereBetween('attendance_date', [$startDate, $endDate])
                    ->where('late_minutes', '>', 0)
                    ->latest('attendance_date');
                if ($employeeId) {
                    $q->where('employee_id', $employeeId);
                }
                if ($shiftId) {
                    $q->where('shift_id', $shiftId);
                }
                $data = $q->paginate(15)->withQueryString();
                break;

            case 'absence':
                $q = Attendance::with(['employee', 'shift'])
                    ->whereBetween('attendance_date', [$startDate, $endDate])
                    ->where('status', 'absent')
                    ->latest('attendance_date');
                if ($employeeId) {
                    $q->where('employee_id', $employeeId);
                }
                if ($shiftId) {
                    $q->where('shift_id', $shiftId);
                }
                $data = $q->paginate(15)->withQueryString();
                break;

            case 'overtime':
                $q = Overtime::with(['employee', 'shift'])
                    ->whereBetween('date', [$startDate, $endDate])
                    ->latest('date');
                if ($employeeId) {
                    $q->where('employee_id', $employeeId);
                }
                if ($shiftId) {
                    $q->where('shift_id', $shiftId);
                }
                $data = $q->paginate(15)->withQueryString();
                break;

            case 'leave':
                $q = LeaveRequest::with(['employee', 'leaveType'])
                    ->where(function ($query) use ($startDate, $endDate) {
                        $query->whereBetween('start_date', [$startDate, $endDate])
                            ->orWhereBetween('end_date', [$startDate, $endDate]);
                    })
                    ->latest('start_date');
                if ($employeeId) {
                    $q->where('employee_id', $employeeId);
                }
                if ($status) {
                    $q->where('status', $status);
                }
                $data = $q->paginate(15)->withQueryString();
                break;

            case 'attendance':
            default:
                $q = Attendance::with(['employee', 'shift'])
                    ->whereBetween('attendance_date', [$startDate, $endDate])
                    ->latest('attendance_date');
                if ($employeeId) {
                    $q->where('employee_id', $employeeId);
                }
                if ($shiftId) {
                    $q->where('shift_id', $shiftId);
                }
                if ($status) {
                    $q->where('status', $status);
                }
                $data = $q->paginate(15)->withQueryString();
                break;
        }

        return view('staff.reports.index', compact(
            'type',
            'startDate',
            'endDate',
            'employeeId',
            'shiftId',
            'status',
            'employees',
            'shifts',
            'data'
        ));
    }

    /**
     * Staff Display-Only: Monthly Work Summary for all employees.
     */
    public function monthly(Request $request)
    {
        $month = $request->get('month', Carbon::now()->format('Y-m'));
        $parsedDate = Carbon::parse($month.'-01');
        $startOfMonth = $parsedDate->copy()->startOfMonth()->toDateString();
        $endOfMonth = $parsedDate->copy()->endOfMonth()->toDateString();

        $daysInMonth = $parsedDate->daysInMonth;
        $totalWorkingDaysInMonth = 0;
        $totalWeekendDaysInMonth = 0;
        $curDate = $parsedDate->copy()->startOfMonth();
        $endOfMonthObj = $parsedDate->copy()->endOfMonth();
        while ($curDate->lte($endOfMonthObj)) {
            if ($curDate->isWeekend()) {
                $totalWeekendDaysInMonth++;
            } else {
                $totalWorkingDaysInMonth++;
            }
            $curDate->addDay();
        }

        $search = $request->get('search');
        $shiftId = $request->get('shift_id');

        $query = Employee::with(['shift', 'user'])->where('status', 'active');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('employee_id', 'like', "%{$search}%");
            });
        }

        if ($shiftId) {
            $query->where('assigned_shift_id', $shiftId);
        }

        $employees = $query->orderBy('full_name')->get();

        $extraWorksInMonth = ExtraWork::whereBetween('work_date', [$startOfMonth, $endOfMonth])
            ->get()
            ->groupBy('employee_id');

        $summary = $employees->map(function ($emp) use ($startOfMonth, $endOfMonth, $extraWorksInMonth) {
            $attendances = Attendance::where('employee_id', $emp->id)
                ->whereBetween('attendance_date', [$startOfMonth, $endOfMonth])
                ->get();

            $daysPresent = $attendances->where('status', 'present')->count();
            $daysLate = $attendances->where('status', 'late')->count();
            $daysHalfDay = $attendances->where('status', 'half_day')->count();
            $daysAbsent = $attendances->where('status', 'absent')->count();
            $daysLeave = $attendances->where('status', 'leave')->count();
            $daysOff = $attendances->where('status', 'off_day')->count();

            $daysWorked = $attendances->filter(function ($a) {
                return in_array($a->status, ['present', 'late', 'half_day']) || ! is_null($a->check_in) || (float) $a->working_hours > 0;
            })->count();

            $totalHours = (float) $attendances->sum('working_hours');
            $totalOvertime = (float) $attendances->sum('overtime_hours');
            $totalLateMinutes = (int) $attendances->sum('late_minutes');

            // Remote & Extra Work aggregation
            $empExtraWorks = $extraWorksInMonth->get($emp->id, collect());
            $approvedExtraWorks = $empExtraWorks->where('status', 'approved');
            $remoteWorkHours = (float) $approvedExtraWorks->where('work_type', 'remote_work')->sum('duration_hours');
            $remoteWorkDays = $approvedExtraWorks->where('work_type', 'remote_work')->pluck('work_date')->unique()->count();
            $extraOtHours = (float) $approvedExtraWorks->where('work_type', 'overtime')->sum('duration_hours');
            $totalApprovedExtraHours = (float) $approvedExtraWorks->sum('duration_hours');
            $pendingExtraHours = (float) $empExtraWorks->where('status', 'pending')->sum('duration_hours');
            $pendingExtraCount = (int) $empExtraWorks->where('status', 'pending')->count();
            $combinedTotalHours = round($totalHours + $totalApprovedExtraHours, 2);

            return [
                'employee' => $emp,
                'days_worked' => $daysWorked,
                'days_present' => $daysPresent,
                'days_late' => $daysLate,
                'days_half_day' => $daysHalfDay,
                'days_absent' => $daysAbsent,
                'days_leave' => $daysLeave,
                'days_off' => $daysOff,
                'total_hours' => $totalHours,
                'total_overtime' => $totalOvertime,
                'total_late_minutes' => $totalLateMinutes,
                'total_records' => $attendances->count(),
                'remote_work_hours' => $remoteWorkHours,
                'remote_work_days' => $remoteWorkDays,
                'extra_ot_hours' => $extraOtHours,
                'total_approved_extra_hours' => $totalApprovedExtraHours,
                'pending_extra_hours' => $pendingExtraHours,
                'pending_extra_count' => $pendingExtraCount,
                'combined_total_hours' => $combinedTotalHours,
                'extra_works' => $empExtraWorks,
            ];
        });

        $totalWorkforce = $employees->count();
        $totalCumulativeHours = $summary->sum('total_hours');
        $totalDaysWorkedAll = $summary->sum('days_worked');
        $totalOvertimeAll = $summary->sum('total_overtime');
        $avgDaysWorked = $totalWorkforce > 0 ? round($totalDaysWorkedAll / $totalWorkforce, 1) : 0;
        $avgHoursPerEmp = $totalWorkforce > 0 ? round($totalCumulativeHours / $totalWorkforce, 1) : 0;

        // Workforce Extra Work Totals
        $totalApprovedRemoteHoursAll = (float) $summary->sum('remote_work_hours');
        $totalApprovedExtraOtHoursAll = (float) $summary->sum('extra_ot_hours');
        $totalApprovedExtraHoursAll = (float) $summary->sum('total_approved_extra_hours');
        $totalPendingExtraCountAll = (int) $summary->sum('pending_extra_count');
        $totalPendingExtraHoursAll = (float) $summary->sum('pending_extra_hours');
        $grandTotalHoursAll = round($totalCumulativeHours + $totalApprovedExtraHoursAll, 2);
        $employeesWithExtraWork = $summary->filter(fn ($r) => $r['extra_works']->isNotEmpty())->count();

        $shifts = Shift::all();

        return view('staff.reports.monthly', compact(
            'month',
            'parsedDate',
            'daysInMonth',
            'totalWorkingDaysInMonth',
            'totalWeekendDaysInMonth',
            'summary',
            'shifts',
            'totalWorkforce',
            'totalCumulativeHours',
            'totalDaysWorkedAll',
            'totalOvertimeAll',
            'avgDaysWorked',
            'avgHoursPerEmp',
            'totalApprovedRemoteHoursAll',
            'totalApprovedExtraOtHoursAll',
            'totalApprovedExtraHoursAll',
            'totalPendingExtraCountAll',
            'totalPendingExtraHoursAll',
            'grandTotalHoursAll',
            'employeesWithExtraWork',
            'search',
            'shiftId'
        ));
    }
}
