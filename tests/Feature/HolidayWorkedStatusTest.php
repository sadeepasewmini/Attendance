<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\Shift;
use App\Models\User;
use App\Services\WorkTimeClassificationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class HolidayWorkedStatusTest extends TestCase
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
            ['email' => 'hw_admin@attendance.com'],
            [
                'name' => 'HW Admin',
                'password' => bcrypt('StrongPass1234'),
                'role' => 'admin',
                'is_super_admin' => false,
                'status' => 'active',
            ]
        );

        $this->employeeUser = User::firstOrCreate(
            ['email' => 'hw_emp@attendance.com'],
            [
                'name' => 'HW Employee',
                'password' => bcrypt('StrongPass1234'),
                'role' => 'employee',
                'is_super_admin' => false,
                'status' => 'active',
            ]
        );

        $this->employee = Employee::firstOrCreate(
            ['user_id' => $this->employeeUser->id],
            [
                'employee_id' => 'EMP-HW-01',
                'full_name' => 'HW Employee',
                'email' => $this->employeeUser->email,
                'job_position' => 'Developer',
                'assigned_shift_id' => $this->dayShift->id,
                'status' => 'active',
                'joining_date' => '2026-01-01',
            ]
        );
    }

    public function test_admin_can_record_holiday_worked_status_and_dropdown_and_teal_badge_render(): void
    {
        Holiday::firstOrCreate(
            ['date' => '2028-05-01'],
            [
                'name' => 'May Day',
                'type' => 'public',
                'status' => 'active',
                'start_date' => '2028-05-01',
                'end_date' => '2028-05-01',
            ]
        );

        $att = Attendance::updateOrCreate(
            ['employee_id' => $this->employee->id, 'attendance_date' => '2028-05-01'],
            ['shift_id' => $this->dayShift->id, 'status' => 'holiday', 'work_location' => 'office']
        );

        $this->actingAs($this->admin)
            ->get(route('admin.attendance.edit', $att))
            ->assertOk()
            ->assertSee('value="holiday_worked"', false)
            ->assertSee('Holiday Worked');

        $this->actingAs($this->admin)
            ->put(route('admin.attendance.update', $att), [
                'shift_id' => $this->dayShift->id,
                'status' => 'holiday_worked',
                'check_in' => '2028-05-01T09:00',
                'check_out' => '2028-05-01T15:00',
                'break_duration' => 0,
                'notes' => 'Worked on May Day',
            ])
            ->assertRedirect(route('admin.attendance.index'));

        $fresh = $att->fresh();
        $this->assertSame('holiday_worked', $fresh->status);
        $this->assertEquals(0.0, (float) $fresh->regular_hours);
        $this->assertEquals(6.0, (float) $fresh->working_hours);
        $this->assertEquals(0.0, (float) $fresh->overtime_hours);

        $this->actingAs($this->admin)
            ->get(route('admin.attendance.index', ['status' => 'holiday_worked']))
            ->assertOk()
            ->assertSee('HW Employee')
            ->assertSee('bg-teal-50 text-teal-800', false);
    }

    public function test_holiday_worked_preserves_holiday_and_separates_hours_from_regular_office_hours(): void
    {
        Holiday::firstOrCreate(
            ['date' => '2028-06-15'],
            [
                'name' => 'Poson Poya',
                'type' => 'public',
                'status' => 'active',
                'start_date' => '2028-06-15',
                'end_date' => '2028-06-15',
            ]
        );

        Attendance::updateOrCreate(
            ['employee_id' => $this->employee->id, 'attendance_date' => '2028-06-15'],
            [
                'shift_id' => $this->dayShift->id,
                'check_in' => '2028-06-15 10:00:00',
                'check_out' => '2028-06-15 16:00:00',
                'regular_hours' => 0.00,
                'working_hours' => 6.00,
                'status' => 'holiday_worked',
                'work_location' => 'office',
            ]
        );

        $service = app(WorkTimeClassificationService::class);
        $summary = $service->getSummaryForEmployeeDateRange(
            $this->employee,
            Carbon::parse('2028-06-01'),
            Carbon::parse('2028-06-30')
        );

        $this->assertEquals(0.0, $summary['regular_office_hours']);
        $this->assertEquals(1, $summary['holiday_worked_days']);
        $this->assertEquals(6.0, $summary['holiday_worked_hours']);
        $this->assertEquals(0, $summary['days_absent']);

        $dayRow = collect($summary['daily_records'])->firstWhere('date', '2028-06-15');
        $this->assertNotNull($dayRow);
        $this->assertTrue($dayRow['is_holiday']);
        $this->assertTrue($dayRow['is_holiday_work']);
        $this->assertSame('holiday_worked', $dayRow['status']);

        $this->actingAs($this->employeeUser)
            ->get(route('employee.attendance.monthlySummary', ['month' => '2028-06']))
            ->assertOk()
            ->assertSee('HW');
    }
}
