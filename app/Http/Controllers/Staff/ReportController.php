<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\Overtime;
use App\Models\Shift;
use App\Services\WorkTimeClassificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct(
        protected WorkTimeClassificationService $classificationService
    ) {}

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
                    $q->filterByShift($shiftId);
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
                    $q->filterByShift($shiftId);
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
                    $q->filterByShift($shiftId);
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
                    $q->filterByShift($shiftId);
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
     * Resolve date range filter parameters (defaults to Last 30 Days).
     */
    protected function resolveDateRange(Request $request): array
    {
        $tz = config('app.timezone', 'Asia/Colombo');
        $now = Carbon::now($tz);

        $range = $request->get('range');

        // Backward compatibility: if month is provided and range is not, use month
        if (! $range && $request->filled('month')) {
            $month = $request->get('month');
            $parsedMonth = Carbon::parse($month.'-01', $tz);
            $startDate = $parsedMonth->copy()->startOfMonth()->startOfDay();
            $endDate = $parsedMonth->copy()->endOfMonth()->endOfDay();

            return [
                'range' => 'month',
                'rangeLabel' => $parsedMonth->format('F Y'),
                'startDate' => $startDate,
                'endDate' => $endDate,
                'dateRangeFormatted' => $startDate->format('F j, Y').' – '.$endDate->format('F j, Y'),
                'month' => $parsedMonth->format('Y-m'),
                'parsedDate' => $parsedMonth,
            ];
        }

        if (! $range) {
            $range = 'this_month';
        }

        switch ($range) {
            case 'today':
                $rangeLabel = 'Today';
                $startDate = $now->copy()->startOfDay();
                $endDate = $now->copy()->endOfDay();
                break;

            case 'yesterday':
                $rangeLabel = 'Yesterday';
                $startDate = $now->copy()->subDay()->startOfDay();
                $endDate = $now->copy()->subDay()->endOfDay();
                break;

            case 'last_7_days':
                $rangeLabel = 'Last 7 Days';
                $startDate = $now->copy()->subDays(6)->startOfDay();
                $endDate = $now->copy()->endOfDay();
                break;

            case 'last_30_days':
                $rangeLabel = 'Last 30 Days';
                $startDate = $now->copy()->subDays(29)->startOfDay();
                $endDate = $now->copy()->endOfDay();
                break;

            case 'this_month':
                $rangeLabel = 'This Month';
                $startDate = $now->copy()->startOfMonth()->startOfDay();
                $endDate = $now->copy()->endOfMonth()->endOfDay();
                break;

            case 'last_month':
                $rangeLabel = 'Last Month';
                $startDate = $now->copy()->subMonthNoOverflow()->startOfMonth()->startOfDay();
                $endDate = $now->copy()->subMonthNoOverflow()->endOfMonth()->endOfDay();
                break;

            case 'last_year':
                $rangeLabel = 'Last Year';
                $startDate = $now->copy()->subYear()->startOfYear()->startOfDay();
                $endDate = $now->copy()->subYear()->endOfYear()->endOfDay();
                break;

            case 'custom':
                $rangeLabel = 'Custom Range';
                if ($request->filled('start_date') && $request->filled('end_date')) {
                    $customStart = Carbon::parse($request->get('start_date'), $tz)->startOfDay();
                    $customEnd = Carbon::parse($request->get('end_date'), $tz)->endOfDay();
                    if ($customStart->lte($customEnd)) {
                        $startDate = $customStart;
                        $endDate = $customEnd;
                    } else {
                        $range = 'this_month';
                        $rangeLabel = 'This Month';
                        $startDate = $now->copy()->startOfMonth()->startOfDay();
                        $endDate = $now->copy()->endOfMonth()->endOfDay();
                    }
                } else {
                    $startDate = $now->copy()->startOfMonth()->startOfDay();
                    $endDate = $now->copy()->endOfMonth()->endOfDay();
                }
                break;

            default:
                $range = 'this_month';
                $rangeLabel = 'This Month';
                $startDate = $now->copy()->startOfMonth()->startOfDay();
                $endDate = $now->copy()->endOfMonth()->endOfDay();
                break;
        }

        $dateRangeFormatted = $startDate->isSameDay($endDate)
            ? $startDate->format('F j, Y')
            : $startDate->format('F j, Y').' – '.$endDate->format('F j, Y');

        return [
            'range' => $range,
            'rangeLabel' => $rangeLabel,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'dateRangeFormatted' => $dateRangeFormatted,
            'month' => $endDate->format('Y-m'),
            'parsedDate' => $endDate->copy()->startOfMonth(),
        ];
    }

    /**
     * Staff Display-Only: Monthly Work Summary for all employees.
     */
    public function monthly(Request $request)
    {
        $rangeInfo = $this->resolveDateRange($request);
        $search = $request->get('search');
        $shiftId = $request->get('shift_id') ? (int) $request->get('shift_id') : null;

        $data = $this->classificationService->getWorkforceSummaryForDateRange(
            $rangeInfo['startDate'],
            $rangeInfo['endDate'],
            $search,
            $shiftId,
            $rangeInfo['range']
        );
        $shifts = Shift::all();

        $startDate = $rangeInfo['startDate'];
        $endDate = $rangeInfo['endDate'];
        $range = $rangeInfo['range'];
        $rangeLabel = $rangeInfo['rangeLabel'];
        $dateRangeFormatted = $rangeInfo['dateRangeFormatted'];

        return view('staff.reports.monthly', array_merge($data, [
            'shifts' => $shifts,
            'search' => $search,
            'shiftId' => $shiftId,
            'range' => $range,
            'rangeLabel' => $rangeLabel,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'dateRangeFormatted' => $dateRangeFormatted,
            'month' => $rangeInfo['month'],
            'parsedDate' => $rangeInfo['parsedDate'],
            'totalWorkingDaysInMonth' => $data['working_days'],
            'totalWeekendDaysInMonth' => $data['weekend_days'],
            'totalHolidaysInMonth' => $data['total_holidays'] ?? 0,
            'totalHolidayWeekdaysInMonth' => $data['holiday_weekdays'] ?? 0,
            'holidayMap' => $data['holiday_map'] ?? [],
            'totalRegularOfficeHoursAll' => $data['total_regular_office_hours_all'],
            'totalOvertimeAll' => $data['total_overtime_all'],
            'totalNightHoursAll' => 0.00,
            'totalNightDaysAll' => $data['total_night_days_all'],
            'totalApprovedRemoteHoursAll' => $data['total_approved_remote_hours_all'],
            'totalApprovedExtraOtHoursAll' => $data['total_approved_extra_ot_hours_all'],
            'totalApprovedExtraHoursAll' => $data['total_approved_extra_hours_all'],
            'totalPendingExtraCountAll' => $data['total_pending_extra_count_all'],
            'totalPendingExtraHoursAll' => $data['total_pending_extra_hours_all'],
            'totalDaysWorkedAll' => $data['total_days_worked_all'],
            'totalRegularOfficeDaysAll' => $data['total_regular_office_days_all'] ?? $data['total_days_worked_all'],
            'totalOtDaysAll' => $data['total_ot_days_all'] ?? 0,
            'totalRemoteDaysAll' => $data['total_remote_days_all'] ?? 0,
            'totalLateDaysAll' => $data['total_late_days_all'],
            'totalAbsentDaysAll' => $data['total_absent_days_all'],
            'totalLeaveDaysAll' => $data['total_leave_days_all'],
            'totalOffDaysWorkedAll' => $data['total_off_days_worked_all'] ?? 0,
            'totalOffDayHoursAll' => $data['total_off_day_hours_all'] ?? 0.0,
            'employeesWithOffDayWork' => $data['employees_with_off_day_work'] ?? 0,
            'totalCumulativeHours' => $data['total_regular_office_hours_all'],
            'employeesWithExtraWork' => $data['employees_with_extra_work'],
        ]));
    }
}
