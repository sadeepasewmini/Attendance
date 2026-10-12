<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\Overtime;
use App\Models\Shift;
use App\Services\AttendanceAnalyticsService;
use App\Services\WorkTimeClassificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

        return view('admin.reports.index', compact(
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
     * End of Month Report: Complete Monthly Work Summary of all employees in one sheet.
     */
    public function monthly(Request $request)
    {
        $month = $request->get('month', Carbon::now()->format('Y-m'));
        $search = $request->get('search');
        $shiftId = $request->get('shift_id') ? (int) $request->get('shift_id') : null;

        $data = $this->classificationService->getWorkforceMonthlySummary($month, $search, $shiftId);
        $shifts = Shift::all();

        return view('admin.reports.monthly', array_merge($data, [
            'shifts' => $shifts,
            'search' => $search,
            'shiftId' => $shiftId,
            'totalWorkingDaysInMonth' => $data['working_days'],
            'totalWeekendDaysInMonth' => $data['weekend_days'],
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
            'totalLateDaysAll' => $data['total_late_days_all'],
            'totalAbsentDaysAll' => $data['total_absent_days_all'],
            'totalLeaveDaysAll' => $data['total_leave_days_all'],
            'totalCumulativeHours' => $data['total_regular_office_hours_all'],
            'employeesWithExtraWork' => $data['employees_with_extra_work'],
        ]));
    }

    /**
     * Export Monthly Work Summary as CSV.
     */
    public function exportMonthly(Request $request): StreamedResponse
    {
        $month = $request->get('month', Carbon::now()->format('Y-m'));
        $data = $this->classificationService->getWorkforceMonthlySummary($month);

        $filename = "monthly_work_summary_{$month}.csv";

        return new StreamedResponse(function () use ($data, $month) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM

            fputcsv($handle, [
                'Employee ID',
                'Employee Name',
                'Assigned Shift',
                'Month',
                'Working Days',
                'Expected Hours',
                'Worked Days',
                'Regular Office Hours',
                'Overtime (OT) Hours',
                'Night Work (Days)',
                'Remote Work Hours',
                'Combined Productive Hours',
                'Pending Extra Work Hours',
                'Days Present (On-Time)',
                'Days Late',
                'Days Absent',
                'Weekend / Off Days',
                'Approved Leave Days',
                'Total Late Minutes',
            ]);

            foreach ($data['summary'] as $row) {
                $emp = $row['employee'];
                fputcsv($handle, [
                    $emp->employee_id,
                    $emp->full_name,
                    $row['shift_name'],
                    $month,
                    $row['working_days'],
                    number_format($row['expected_hours'], 1),
                    $row['days_worked'],
                    number_format($row['regular_office_hours'], 2),
                    number_format($row['total_overtime'], 2),
                    $row['night_days'],
                    number_format($row['remote_work_hours'], 2),
                    number_format($row['combined_total_hours'], 2),
                    number_format($row['pending_extra_hours'], 2),
                    $row['days_present'],
                    $row['days_late'],
                    $row['days_absent'],
                    $row['days_off'],
                    $row['days_leave'],
                    $row['total_late_minutes'],
                ]);
            }

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $type = $request->get('type', 'attendance');
        $startDate = $request->get('start_date', Carbon::today()->subDays(14)->toDateString());
        $endDate = $request->get('end_date', Carbon::today()->toDateString());
        $employeeId = $request->get('employee_id');
        $shiftId = $request->get('shift_id');
        $status = $request->get('status');

        $filename = "{$type}_report_{$startDate}_to_{$endDate}.csv";

        return new StreamedResponse(function () use ($type, $startDate, $endDate, $employeeId, $shiftId, $status) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM

            if ($type === 'late') {
                fputcsv($handle, ['Employee ID', 'Employee Name', 'Shift', 'Date', 'Expected Check-in', 'Actual Check-in', 'Late (Minutes)', 'Notes']);
                $records = Attendance::with(['employee', 'shift'])
                    ->whereBetween('attendance_date', [$startDate, $endDate])
                    ->where('late_minutes', '>', 0)
                    ->when($employeeId, fn ($q) => $q->where('employee_id', $employeeId))
                    ->when($shiftId, fn ($q) => $q->where('shift_id', $shiftId))
                    ->get();

                foreach ($records as $r) {
                    $expected = Carbon::parse($r->shift->start_time)->format('h:i A');
                    $actual = $r->check_in ? $r->check_in->format('h:i A') : 'N/A';
                    fputcsv($handle, [
                        $r->employee->employee_id ?? 'N/A',
                        $r->employee->full_name ?? 'N/A',
                        $r->shift->name ?? 'N/A',
                        $r->attendance_date->format('Y-m-d'),
                        $expected,
                        $actual,
                        $r->late_minutes,
                        $r->notes ?? '',
                    ]);
                }
            } elseif ($type === 'absence') {
                fputcsv($handle, ['Employee ID', 'Employee Name', 'Shift', 'Date', 'Status', 'Notes']);
                $records = Attendance::with(['employee', 'shift'])
                    ->whereBetween('attendance_date', [$startDate, $endDate])
                    ->where('status', 'absent')
                    ->when($employeeId, fn ($q) => $q->where('employee_id', $employeeId))
                    ->when($shiftId, fn ($q) => $q->where('shift_id', $shiftId))
                    ->get();

                foreach ($records as $r) {
                    fputcsv($handle, [
                        $r->employee->employee_id ?? 'N/A',
                        $r->employee->full_name ?? 'N/A',
                        $r->shift->name ?? 'N/A',
                        $r->attendance_date->format('Y-m-d'),
                        'Absent',
                        $r->notes ?? '',
                    ]);
                }
            } elseif ($type === 'overtime') {
                fputcsv($handle, ['Employee ID', 'Employee Name', 'Shift', 'Date', 'Regular Hours', 'Overtime Hours', 'Reason', 'Status']);
                $records = Overtime::with(['employee', 'shift'])
                    ->whereBetween('date', [$startDate, $endDate])
                    ->when($employeeId, fn ($q) => $q->where('employee_id', $employeeId))
                    ->when($shiftId, fn ($q) => $q->where('shift_id', $shiftId))
                    ->get();

                foreach ($records as $r) {
                    fputcsv($handle, [
                        $r->employee->employee_id ?? 'N/A',
                        $r->employee->full_name ?? 'N/A',
                        $r->shift->name ?? 'N/A',
                        $r->date->format('Y-m-d'),
                        $r->regular_hours,
                        $r->overtime_hours,
                        $r->reason ?? '',
                        ucfirst($r->status),
                    ]);
                }
            } elseif ($type === 'leave') {
                fputcsv($handle, ['Employee ID', 'Employee Name', 'Leave Type', 'Start Date', 'End Date', 'Days', 'Reason', 'Status', 'Admin Notes']);
                $records = LeaveRequest::with(['employee', 'leaveType'])
                    ->where(function ($query) use ($startDate, $endDate) {
                        $query->whereBetween('start_date', [$startDate, $endDate])
                            ->orWhereBetween('end_date', [$startDate, $endDate]);
                    })
                    ->when($employeeId, fn ($q) => $q->where('employee_id', $employeeId))
                    ->when($status, fn ($q) => $q->where('status', $status))
                    ->get();

                foreach ($records as $r) {
                    fputcsv($handle, [
                        $r->employee->employee_id ?? 'N/A',
                        $r->employee->full_name ?? 'N/A',
                        $r->leaveType->name ?? 'N/A',
                        $r->start_date->format('Y-m-d'),
                        $r->end_date->format('Y-m-d'),
                        $r->days,
                        $r->reason,
                        ucfirst($r->status),
                        $r->admin_notes ?? '',
                    ]);
                }
            } else {
                fputcsv($handle, ['Employee ID', 'Employee Name', 'Shift', 'Date', 'Check-In', 'Check-Out', 'Working Hours', 'Late (Mins)', 'Early Dep (Mins)', 'Overtime Hours', 'Status', 'Notes']);
                $records = Attendance::with(['employee', 'shift'])
                    ->whereBetween('attendance_date', [$startDate, $endDate])
                    ->when($employeeId, fn ($q) => $q->where('employee_id', $employeeId))
                    ->when($shiftId, fn ($q) => $q->where('shift_id', $shiftId))
                    ->when($status, fn ($q) => $q->where('status', $status))
                    ->get();

                foreach ($records as $r) {
                    fputcsv($handle, [
                        $r->employee->employee_id ?? 'N/A',
                        $r->employee->full_name ?? 'N/A',
                        $r->shift->name ?? 'N/A',
                        $r->attendance_date->format('Y-m-d'),
                        $r->check_in ? $r->check_in->format('Y-m-d h:i A') : '',
                        $r->check_out ? $r->check_out->format('Y-m-d h:i A') : '',
                        $r->working_hours,
                        $r->late_minutes,
                        $r->early_departure_minutes,
                        $r->overtime_hours,
                        ucfirst($r->status),
                        $r->notes ?? '',
                    ]);
                }
            }

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Dedicated Employee Attendance Analytics & Monthly Breakdown.
     */
    public function employeeAnalytics(Request $request, AttendanceAnalyticsService $analyticsService)
    {
        $search = $request->get('search');
        $employeesQuery = Employee::with('shift')->where('status', 'active');

        if ($search) {
            $employeesQuery->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('employee_id', 'like', "%{$search}%");
            });
        }

        $employees = $employeesQuery->orderBy('full_name')->get();

        // Determine employee
        $employeeId = $request->get('employee_id');
        $selectedEmployee = null;
        if ($employeeId) {
            $selectedEmployee = Employee::with('shift')->find($employeeId);
        }
        if (! $selectedEmployee) {
            $selectedEmployee = $employees->first() ?? Employee::with('shift')->where('status', 'active')->first();
        }

        // Determine month and year
        $year = $request->get('year');
        $month = $request->get('month');

        if ($month && str_contains($month, '-')) {
            $parts = explode('-', $month);
            $year = $parts[0];
            $month = $parts[1];
        }

        $now = Carbon::now();
        $year = $year ? (int) $year : (int) $now->format('Y');
        $monthNum = $month ? (int) $month : (int) $now->format('m');
        $monthStr = sprintf('%04d-%02d', $year, $monthNum);

        $analytics = null;
        if ($selectedEmployee) {
            $analytics = $analyticsService->calculateMonthlyAnalytics($selectedEmployee, $monthStr);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'employee' => $selectedEmployee,
                'analytics' => $analytics,
            ]);
        }

        $availableMonths = $analyticsService->getAvailableMonths();
        $availableYears = $analyticsService->getAvailableYears();
        $allActiveEmployees = Employee::with('shift')->where('status', 'active')->orderBy('full_name')->get();

        return view('admin.reports.analytics', compact(
            'selectedEmployee',
            'employees',
            'allActiveEmployees',
            'analytics',
            'year',
            'monthNum',
            'monthStr',
            'search',
            'availableMonths',
            'availableYears'
        ));
    }
}
