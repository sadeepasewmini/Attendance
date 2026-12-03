<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\EmployeeShift;
use App\Models\NightShiftAuditLog;
use App\Models\Shift;
use App\Models\User;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Tests\TestCase;

class DayNightIconAttendanceLogicTest extends TestCase
{
    protected User $admin;

    protected Employee $employee;

    protected Shift $dayShift;

    protected Shift $nightShift;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::where('role', 'admin')->first() ?? User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->employee = Employee::first() ?? Employee::factory()->create();
        $this->dayShift = Shift::where('type', 'day')->first() ?? Shift::create([
            'name' => 'Day Shift',
            'type' => 'day',
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
            'grace_period' => 15,
            'break_duration' => 60,
            'status' => 'active',
        ]);
        $this->nightShift = Shift::where('type', 'night')->first() ?? Shift::create([
            'name' => 'Night Shift',
            'type' => 'night',
            'start_time' => '20:00:00',
            'end_time' => '05:00:00',
            'grace_period' => 15,
            'break_duration' => 60,
            'status' => 'active',
        ]);

        NightShiftAuditLog::where('attendance_date', 'like', '2030-%')->delete();
        EmployeeShift::where('start_date', 'like', '2030-%')->delete();
        Attendance::where('attendance_date', 'like', '2030-%')->delete();
    }

    protected function tearDown(): void
    {
        NightShiftAuditLog::where('attendance_date', 'like', '2030-%')->delete();
        EmployeeShift::where('start_date', 'like', '2030-%')->delete();
        Attendance::where('attendance_date', 'like', '2030-%')->delete();
        parent::tearDown();
    }

    public function test_day_and_night_icons_are_both_inactive_before_punch_in(): void
    {
        $attendance = Attendance::create([
            'employee_id' => $this->employee->id,
            'shift_id' => $this->dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
            'is_night_shift' => false,
            'attendance_date' => '2030-11-01',
            'check_in' => null,
            'check_out' => null,
            'status' => 'absent',
        ]);

        $this->assertTrue($attendance->is_day_shift);
        $this->assertFalse($attendance->is_day_active, 'Day icon must remain inactive before Punch In.');
        $this->assertFalse($attendance->is_night_shift, 'Night icon must remain neutral before Punch In.');
    }

    public function test_day_icon_remains_inactive_after_punch_in_without_punch_out(): void
    {
        $attendance = Attendance::create([
            'employee_id' => $this->employee->id,
            'shift_id' => $this->dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
            'is_night_shift' => false,
            'attendance_date' => '2030-11-02',
            'check_in' => Carbon::parse('2030-11-02 09:00:00'),
            'check_out' => null,
            'status' => 'present',
        ]);

        $this->assertTrue($attendance->is_day_shift);
        $this->assertNotNull($attendance->check_in);
        $this->assertNull($attendance->check_out);
        $this->assertFalse($attendance->is_day_active, 'Day icon must remain inactive when only Punch In is recorded.');
        $this->assertFalse($attendance->is_night_shift, 'Night icon must remain neutral after Day punch in.');
    }

    public function test_day_icon_activates_after_successful_punch_out(): void
    {
        $attendance = Attendance::create([
            'employee_id' => $this->employee->id,
            'shift_id' => $this->dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
            'is_night_shift' => false,
            'attendance_date' => '2030-11-03',
            'check_in' => Carbon::parse('2030-11-03 09:00:00'),
            'check_out' => Carbon::parse('2030-11-03 17:00:00'),
            'working_hours' => 8.00,
            'status' => 'present',
        ]);

        $this->assertTrue($attendance->is_day_shift);
        $this->assertNotNull($attendance->check_in);
        $this->assertNotNull($attendance->check_out);
        $this->assertTrue($attendance->is_day_active, 'Day icon must become active after valid Punch In and Punch Out.');
        $this->assertFalse($attendance->is_night_shift, 'Night icon must remain neutral on Day Shift punch out.');
    }

    public function test_undoing_punch_out_reverts_day_icon_to_inactive(): void
    {
        $attendance = Attendance::create([
            'employee_id' => $this->employee->id,
            'shift_id' => $this->dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
            'is_night_shift' => false,
            'attendance_date' => '2030-11-04',
            'check_in' => Carbon::parse('2030-11-04 09:00:00'),
            'check_out' => Carbon::parse('2030-11-04 17:00:00'),
            'status' => 'present',
        ]);

        $this->assertTrue($attendance->is_day_active);

        // Undo punch out via AttendanceService
        $service = app(AttendanceService::class);
        $service->undoCheckOut($this->employee, $attendance, 'Testing undo punch out');

        $attendance->refresh();
        $this->assertNull($attendance->check_out);
        $this->assertFalse($attendance->is_day_active, 'Day icon must revert to inactive when Punch Out is undone.');
    }

    public function test_editing_attendance_record_updates_day_icon_state(): void
    {
        $attendance = Attendance::create([
            'employee_id' => $this->employee->id,
            'shift_id' => $this->dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
            'is_night_shift' => false,
            'attendance_date' => '2030-11-05',
            'check_in' => Carbon::parse('2030-11-05 09:00:00'),
            'check_out' => Carbon::parse('2030-11-05 17:00:00'),
            'status' => 'present',
        ]);

        $this->assertTrue($attendance->is_day_active);

        // Edit via controller update: clear punch out
        $response = $this->actingAs($this->admin)->put(route('admin.attendance.update', $attendance), [
            'shift_id' => $this->dayShift->id,
            'check_in' => '2030-11-05T09:00',
            'check_out' => null, // cleared punch out
            'status' => 'present',
            'notes' => 'Cleared punch out',
        ]);
        $response->assertSessionHasNoErrors();

        $attendance->refresh();
        $this->assertNull($attendance->check_out);
        $this->assertFalse($attendance->is_day_active, 'Day icon must be inactive when check_out is cleared via edit.');

        // Edit via controller update: set punch out back
        $response2 = $this->actingAs($this->admin)->put(route('admin.attendance.update', $attendance), [
            'shift_id' => $this->dayShift->id,
            'check_in' => '2030-11-05T09:00',
            'check_out' => '2030-11-05T17:00',
            'status' => 'present',
            'notes' => 'Restored punch out',
        ]);
        $response2->assertSessionHasNoErrors();

        $attendance->refresh();
        $this->assertNotNull($attendance->check_out);
        $this->assertTrue($attendance->is_day_active, 'Day icon must become active when check_out is restored.');
    }

    public function test_night_shift_activation_is_independent_from_day_punch_out(): void
    {
        $attendance = Attendance::create([
            'employee_id' => $this->employee->id,
            'shift_id' => $this->dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
            'is_night_shift' => false,
            'attendance_date' => '2030-11-06',
            'check_in' => Carbon::parse('2030-11-06 09:00:00'),
            'check_out' => Carbon::parse('2030-11-06 17:00:00'),
            'status' => 'present',
        ]);

        $this->assertTrue($attendance->is_day_active);
        $this->assertFalse($attendance->is_night_shift);

        // Explicitly activate Night Shift by admin
        $this->actingAs($this->admin)->post(route('admin.attendance.toggleNightShift', $attendance));

        $attendance->refresh();
        $this->assertTrue($attendance->is_night_shift, 'Night Shift must be explicitly activated by Admin.');
        $this->assertTrue($attendance->is_day_active, 'Day Shift icon remains active if both In and Out are recorded.');
    }

    public function test_attendance_views_render_active_and_inactive_day_icons_correctly(): void
    {
        $incompleteAtt = Attendance::create([
            'employee_id' => $this->employee->id,
            'shift_id' => $this->dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
            'is_night_shift' => false,
            'attendance_date' => '2030-11-07',
            'check_in' => Carbon::parse('2030-11-07 09:00:00'),
            'check_out' => null,
            'status' => 'present',
        ]);

        $completedAtt = Attendance::create([
            'employee_id' => $this->employee->id,
            'shift_id' => $this->dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
            'is_night_shift' => false,
            'attendance_date' => '2030-11-08',
            'check_in' => Carbon::parse('2030-11-08 09:00:00'),
            'check_out' => Carbon::parse('2030-11-08 17:00:00'),
            'status' => 'present',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.attendance.index', [
            'date' => '2030-11-08',
            'employee_id' => $this->employee->id,
        ]));
        $response->assertStatus(200);

        // Completed attendance has Day Shift: Completed (Active)
        $response->assertSee('Day Shift: Completed (Active)', false);

        $responseIncomplete = $this->actingAs($this->admin)->get(route('admin.attendance.index', [
            'date' => '2030-11-07',
            'employee_id' => $this->employee->id,
        ]));
        $responseIncomplete->assertStatus(200);

        // Incomplete attendance has Punch Out Pending
        $responseIncomplete->assertSee('Punch Out Pending', false);
    }

    public function test_toggle_night_shift_returns_json_for_confirmation_modal_without_double_toggling(): void
    {
        $attendance = Attendance::create([
            'employee_id' => $this->employee->id,
            'shift_id' => $this->dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
            'is_night_shift' => false,
            'attendance_date' => '2030-11-09',
            'check_in' => Carbon::parse('2030-11-09 12:30:00'),
            'check_out' => Carbon::parse('2030-11-09 17:00:00'),
            'working_hours' => 4.50,
            'regular_hours' => 4.50,
            'late_minutes' => 210,
            'status' => 'late',
        ]);

        // Simulate confirmation-modal fetch() request with Accept: application/json
        $activateResponse = $this->actingAs($this->admin)
            ->postJson(route('admin.attendance.toggleNightShift', $attendance));

        $activateResponse->assertOk()
            ->assertJson([
                'success' => true,
                'is_day_shift' => true,
                'is_day_active' => true,
                'is_night_shift' => true,
            ]);

        $attendance->refresh();
        $this->assertTrue($attendance->is_night_shift);
        $this->assertTrue($attendance->worked_night_shift);
        $this->assertTrue($attendance->is_day_active);
        $this->assertSame('late', $attendance->status);

        // Confirm audit log contains a single 'activated' entry and no unintended deactivation
        $this->assertDatabaseHas('night_shift_audit_logs', [
            'attendance_id' => $attendance->id,
            'action' => 'activated',
            'previous_status' => 0,
            'new_status' => 1,
        ]);

        // Also assert shared confirmation-modal does not re-submit the form after successful fetch()
        $modalBlade = file_get_contents(resource_path('views/components/confirmation-modal.blade.php'));
        $this->assertIsString($modalBlade);
        $this->assertStringNotContainsString('form.submit();', $modalBlade);
    }
}
