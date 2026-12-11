<?php

namespace Tests\Feature;

use App\Http\Controllers\WorkFromHomeController;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\ExtraWork;
use App\Models\Shift;
use App\Models\User;
use App\Services\WorkTimeClassificationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AttendanceWfhStatusTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;

    protected User $employeeUser;

    protected Employee $employee;

    protected Shift $dayShift;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dayShift = Shift::firstOrCreate(
            ['type' => 'day'],
            [
                'name' => 'Day Shift',
                'start_time' => '09:00:00',
                'end_time' => '17:00:00',
                'grace_period_minutes' => 15,
                'break_duration' => 0,
                'status' => 'active',
            ]
        );

        $this->admin = User::firstOrCreate(
            ['email' => 'wfh_admin@attendance.com'],
            [
                'name' => 'WFH Admin',
                'password' => bcrypt('StrongPass1234'),
                'role' => 'admin',
                'is_super_admin' => false,
                'status' => 'active',
            ]
        );

        $this->employeeUser = User::firstOrCreate(
            ['email' => 'wfh_emp@attendance.com'],
            [
                'name' => 'WFH Employee',
                'password' => bcrypt('StrongPass1234'),
                'role' => 'employee',
                'is_super_admin' => false,
                'status' => 'active',
            ]
        );

        $this->employee = Employee::firstOrCreate(
            ['user_id' => $this->employeeUser->id],
            [
                'employee_id' => 'EMP-WFH-01',
                'full_name' => 'WFH Employee',
                'email' => $this->employeeUser->email,
                'job_position' => 'Developer',
                'assigned_shift_id' => $this->dayShift->id,
                'status' => 'active',
                'joining_date' => '2026-01-01',
            ]
        );
    }

    public function test_admin_can_update_attendance_status_to_wfh_and_dropdown_is_rendered(): void
    {
        $att = Attendance::updateOrCreate(
            ['employee_id' => $this->employee->id, 'attendance_date' => '2026-12-08'],
            ['shift_id' => $this->dayShift->id, 'status' => 'absent', 'work_location' => 'office']
        );

        $this->actingAs($this->admin)
            ->get(route('admin.attendance.edit', $att))
            ->assertOk()
            ->assertSee('value="wfh"', false)
            ->assertSee('Work From Home (WFH)');

        $this->actingAs($this->admin)
            ->put(route('admin.attendance.update', $att), [
                'shift_id' => $this->dayShift->id,
                'status' => 'wfh',
                'notes' => 'Full day WFH',
            ])
            ->assertRedirect(route('admin.attendance.index'));

        $fresh = $att->fresh();
        $this->assertSame('wfh', $fresh->status);
        $this->assertSame('remote', $fresh->work_location);
        $this->assertEquals(0.0, (float) $fresh->regular_hours);

        $this->actingAs($this->admin)
            ->get(route('admin.attendance.index', ['status' => 'wfh']))
            ->assertOk()
            ->assertSee('WFH Employee')
            ->assertSee('bg-blue-50 text-blue-700', false);
    }

    public function test_full_day_wfh_counts_8_remote_hours_separately_without_double_counting_or_absent(): void
    {
        ExtraWork::where('employee_id', $this->employee->id)->whereDate('work_date', '2028-04-04')->delete();
        Attendance::updateOrCreate(
            ['employee_id' => $this->employee->id, 'attendance_date' => '2028-04-04'],
            ['shift_id' => $this->dayShift->id, 'status' => 'wfh', 'work_location' => 'remote']
        );

        $service = app(WorkTimeClassificationService::class);
        $summary = $service->getSummaryForEmployeeDateRange(
            $this->employee,
            Carbon::parse('2028-04-01'),
            Carbon::parse('2028-04-30')
        );

        $this->assertEquals(0.0, $summary['regular_office_hours']);
        $this->assertEquals(8.0, $summary['remote_hours']);
        $this->assertEquals(1, $summary['remote_work_days']);
        $this->assertEquals(0, $summary['days_absent']);

        // Adding an approved ExtraWork WFH on the same date must NOT double count remote_hours or remote_work_days
        ExtraWork::create([
            'employee_id' => $this->employee->id,
            'work_date' => '2028-04-04',
            'work_type' => 'remote_work',
            'work_location' => 'remote',
            'start_time' => '09:00',
            'end_time' => '17:00',
            'duration_hours' => 8.00,
            'reason' => 'Full day WFH',
            'status' => 'approved',
        ]);

        $summaryAfter = $service->getSummaryForEmployeeDateRange(
            $this->employee,
            Carbon::parse('2028-04-01'),
            Carbon::parse('2028-04-30')
        );
        $this->assertEquals(8.0, $summaryAfter['remote_hours']);
        $this->assertEquals(1, $summaryAfter['remote_work_days']);
    }

    public function test_approved_wfh_sync_sets_wfh_for_full_day_and_preserves_present_for_after_hours_remote(): void
    {
        // Case 1: Full-day WFH with no office attendance sets status = 'wfh'
        $fullDayWfh = ExtraWork::create([
            'employee_id' => $this->employee->id,
            'work_date' => '2026-12-09',
            'work_type' => 'remote_work',
            'work_location' => 'remote',
            'start_time' => '09:00',
            'end_time' => '17:00',
            'duration_hours' => 8.00,
            'reason' => 'Full day WFH',
            'status' => 'approved',
        ]);
        WorkFromHomeController::syncAttendanceForApprovedWfh($fullDayWfh);

        $attFull = Attendance::where('employee_id', $this->employee->id)->whereDate('attendance_date', '2026-12-09')->firstOrFail();
        $this->assertSame('wfh', $attFull->status);
        $this->assertSame('remote', $attFull->work_location);

        // Case 2: Employee attended office (Present) and worked remotely after hours -> status remains 'present'
        $officeAtt = Attendance::updateOrCreate(
            ['employee_id' => $this->employee->id, 'attendance_date' => '2026-12-10'],
            [
                'shift_id' => $this->dayShift->id,
                'check_in' => '2026-12-10 09:00:00',
                'check_out' => '2026-12-10 17:00:00',
                'regular_hours' => 8.00,
                'working_hours' => 8.00,
                'status' => 'present',
                'work_location' => 'office',
            ]
        );

        $afterHoursWfh = ExtraWork::create([
            'employee_id' => $this->employee->id,
            'attendance_id' => $officeAtt->id,
            'work_date' => '2026-12-10',
            'work_type' => 'remote_work',
            'work_location' => 'office_remote',
            'start_time' => '19:00',
            'end_time' => '21:00',
            'duration_hours' => 2.00,
            'reason' => 'After hours remote deployment',
            'status' => 'approved',
        ]);
        WorkFromHomeController::syncAttendanceForApprovedWfh($afterHoursWfh);

        $this->assertSame('present', $officeAtt->fresh()->status);
    }
}
