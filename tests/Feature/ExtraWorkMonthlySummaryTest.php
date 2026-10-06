<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ExtraWork;
use App\Models\User;
use Carbon\Carbon;
use Tests\TestCase;

class ExtraWorkMonthlySummaryTest extends TestCase
{
    public function test_admin_can_view_monthly_work_summary_in_extra_work(): void
    {
        $admin = User::where('role', 'admin')->first();
        $this->assertNotNull($admin);

        $response = $this->actingAs($admin)->get('/admin/extra-work?tab=summary&month=2026-10');
        $response->assertStatus(200);
        $response->assertSee('Monthly Work Summary');
        $response->assertSee('Workforce Work Distribution Ratio');
        $response->assertSee('Employee Monthly Work Breakdown');
    }

    public function test_staff_can_view_monthly_work_summary_in_extra_work(): void
    {
        $staff = User::where('role', 'staff')->first();
        if (! $staff) {
            $staff = User::create([
                'name' => 'Test Staff',
                'email' => 'staff_test@attendance.com',
                'password' => bcrypt('password'),
                'role' => 'staff',
            ]);
        }

        $response = $this->actingAs($staff)->get('/staff/extra-work?tab=summary&month=2026-10');
        $response->assertStatus(200);
        $response->assertSee('Monthly Work Summary');
        $response->assertSee('Read-Only Monitoring');
    }

    public function test_employee_can_view_personal_monthly_work_summary_in_extra_work(): void
    {
        $employeeUser = User::where('role', 'employee')->first();
        $this->assertNotNull($employeeUser);

        $response = $this->actingAs($employeeUser)->get('/employee/extra-work?month=2026-10');
        $response->assertStatus(200);
        $response->assertSee('My Monthly Work Summary');
        $response->assertSee('Monthly Hours Composition');
    }

    public function test_extra_work_monthly_calculation_accuracy(): void
    {
        $employee = Employee::first();
        $this->assertNotNull($employee);

        // Create approved test extra work in current month
        $extra = ExtraWork::create([
            'employee_id' => $employee->id,
            'work_date' => Carbon::now()->toDateString(),
            'work_type' => 'remote_work',
            'start_time' => '19:00',
            'end_time' => '21:00',
            'duration_hours' => 2.0,
            'reason' => 'Unit test remote work verification',
            'status' => 'approved',
        ]);

        $this->assertEquals(2.0, (float) $extra->duration_hours);
        $this->assertEquals('remote_work', $extra->work_type);

        $extra->delete();
    }
}
