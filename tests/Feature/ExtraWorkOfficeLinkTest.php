<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\ExtraWork;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ExtraWorkOfficeLinkTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_extra_work_index_hydrates_office_attendance_link_when_attendance_id_is_null(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $shift = Shift::first() ?? Shift::create([
            'name' => 'Day Shift',
            'type' => 'day',
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
            'status' => 'active',
        ]);

        $empUser = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        $employee = Employee::create([
            'user_id' => $empUser->id,
            'employee_id' => 'EMP-LINK-'.uniqid(),
            'full_name' => 'Linked Office Employee',
            'email' => $empUser->email,
            'assigned_shift_id' => $shift->id,
            'status' => 'active',
            'joining_date' => '2026-01-01',
            'job_position' => 'Fullstack Dev',
        ]);

        Attendance::create([
            'employee_id' => $employee->id,
            'shift_id' => $shift->id,
            'attendance_date' => '2026-12-07',
            'check_in' => '12:25:00',
            'check_out' => '17:00:00',
            'working_hours' => 4.58,
            'regular_hours' => 4.58,
            'status' => 'late',
            'work_location' => 'office',
        ]);

        ExtraWork::create([
            'employee_id' => $employee->id,
            'attendance_id' => null,
            'work_date' => '2026-12-07',
            'work_location' => 'remote',
            'day_type' => 'workday',
            'work_type' => 'remote_work',
            'start_time' => '22:00:00',
            'end_time' => '03:20:00',
            'duration_hours' => 5.33,
            'reason' => 'Britishway & SCLOE',
            'status' => 'approved',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.extra-work.index', [
            'employee_id' => $employee->id,
            'date' => '2026-12-07',
        ]));

        $response->assertOk();
        $response->assertSee('Office Check');
        $response->assertSee('Late');
        $response->assertSee('12:25 PM');
        $response->assertSee('05:00 PM');
        $response->assertDontSee('No office log on this date');
    }
}
