<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Shift;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AttendanceLedgerOvertimeFormatTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;

    protected Employee $employee;

    protected Shift $shift;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::firstOrCreate(
            ['email' => 'admin_ot_tester@attendance.com'],
            [
                'name' => 'Admin OT Tester',
                'password' => bcrypt('password'),
                'role' => 'admin',
                'status' => 'active',
            ]
        );

        $this->shift = Shift::firstOrCreate(
            ['name' => 'General Day Shift'],
            [
                'type' => 'day',
                'start_time' => '09:00:00',
                'end_time' => '17:00:00',
                'grace_period' => 15,
                'break_duration' => 60,
                'status' => 'active',
            ]
        );

        $this->employee = Employee::firstOrCreate(
            ['employee_id' => 'EMP-TEST-OT'],
            [
                'user_id' => $this->admin->id,
                'full_name' => 'Overtime Tester',
                'email' => 'ot_tester@attendance.com',
                'phone' => '0771234567',
                'job_position' => 'Developer',
                'joining_date' => Carbon::now()->subMonths(6)->toDateString(),
                'assigned_shift_id' => $this->shift->id,
                'status' => 'active',
            ]
        );
    }

    public function test_overtime_duration_display_format_in_attendance_ledger(): void
    {
        Attendance::where('employee_id', $this->employee->id)->delete();

        // 1. Test 5.85 hours -> +5h 51m OT
        $att1 = Attendance::create([
            'employee_id' => $this->employee->id,
            'shift_id' => $this->shift->id,
            'attendance_date' => '2026-11-01',
            'check_in' => '2026-11-01 09:00:00',
            'check_out' => '2026-11-01 22:51:00',
            'regular_hours' => 8.0,
            'overtime_hours' => 5.85,
            'working_hours' => 13.85,
            'status' => 'present',
        ]);

        // 2. Test 2.50 hours -> +2h 30m OT
        $att2 = Attendance::create([
            'employee_id' => $this->employee->id,
            'shift_id' => $this->shift->id,
            'attendance_date' => '2026-11-02',
            'check_in' => '2026-11-02 09:00:00',
            'check_out' => '2026-11-02 19:30:00',
            'regular_hours' => 8.0,
            'overtime_hours' => 2.50,
            'working_hours' => 10.50,
            'status' => 'present',
        ]);

        // 3. Test 1.25 hours -> +1h 15m OT
        $att3 = Attendance::create([
            'employee_id' => $this->employee->id,
            'shift_id' => $this->shift->id,
            'attendance_date' => '2026-11-03',
            'check_in' => '2026-11-03 09:00:00',
            'check_out' => '2026-11-03 18:15:00',
            'regular_hours' => 8.0,
            'overtime_hours' => 1.25,
            'working_hours' => 9.25,
            'status' => 'present',
        ]);

        // 4. Test 0.50 hours -> +30m OT
        $att4 = Attendance::create([
            'employee_id' => $this->employee->id,
            'shift_id' => $this->shift->id,
            'attendance_date' => '2026-11-04',
            'check_in' => '2026-11-04 09:00:00',
            'check_out' => '2026-11-04 17:30:00',
            'regular_hours' => 8.0,
            'overtime_hours' => 0.50,
            'working_hours' => 8.50,
            'status' => 'present',
        ]);

        // 5. Test 1.00 hours -> +1h OT
        $att5 = Attendance::create([
            'employee_id' => $this->employee->id,
            'shift_id' => $this->shift->id,
            'attendance_date' => '2026-11-05',
            'check_in' => '2026-11-05 09:00:00',
            'check_out' => '2026-11-05 18:00:00',
            'regular_hours' => 8.0,
            'overtime_hours' => 1.00,
            'working_hours' => 9.00,
            'status' => 'present',
        ]);

        $response = $this->actingAs($this->admin)
            ->get('/admin/attendance?date_range=custom&start_date=2026-11-01&end_date=2026-11-05');

        $response->assertStatus(200);

        // Verify correct hours and minutes formatted overtime badge
        $response->assertSee('+5h 51m OT');
        $response->assertSee('+2h 30m OT');
        $response->assertSee('+1h 15m OT');
        $response->assertSee('+30m OT');
        $response->assertSee('+1h OT');

        // Verify old decimal formats are not shown
        $response->assertDontSee('+5.85h OT');
        $response->assertDontSee('+2.5h OT');
        $response->assertDontSee('+1.25h OT');
        $response->assertDontSee('+0.5h OT');
        $response->assertDontSee('+1h OT OT');
    }
}
