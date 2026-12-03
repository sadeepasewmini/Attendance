<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Shift;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AttendanceConfirmationModalTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;

    protected Employee $employee;

    protected Shift $shift;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::firstOrCreate(
            ['email' => 'admin_test_modal@attendance.com'],
            [
                'name' => 'Admin Modal Tester',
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
            ['employee_id' => 'EMP-TEST-MODAL'],
            [
                'user_id' => $this->admin->id,
                'full_name' => 'Ravindu Tester',
                'email' => 'ravindu_test@attendance.com',
                'phone' => '0771234567',
                'job_position' => 'Web Developer',
                'joining_date' => Carbon::now()->subMonths(6)->toDateString(),
                'assigned_shift_id' => $this->shift->id,
                'status' => 'active',
            ]
        );
    }

    public function test_attendance_ledger_renders_confirmation_modal_and_no_native_confirm(): void
    {
        $testDate = '2030-05-10';
        Attendance::where('employee_id', $this->employee->id)->where('attendance_date', $testDate)->delete();

        // Create an active checked-in attendance record
        $attendance = Attendance::create([
            'employee_id' => $this->employee->id,
            'shift_id' => $this->shift->id,
            'attendance_date' => $testDate,
            'check_in' => Carbon::parse("{$testDate} 09:15:00"),
            'status' => 'present',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.attendance.index', [
            'date' => $testDate,
            'search' => 'Ravindu Tester',
        ]));

        $response->assertOk();

        // Must NOT contain native browser onsubmit="return confirm"
        $response->assertDontSee('onsubmit="return confirm');

        // Must contain confirmation modal dialog component markup & attributes
        $response->assertSee('confirm-modal-card');
        $response->assertSee('confirm-modal-backdrop');
        $response->assertSee('role="dialog"', false);
        $response->assertSee('aria-modal="true"', false);
        $response->assertSee('id="confirm-modal-title"', false);
        $response->assertSee('id="confirm-modal-desc"', false);
        $response->assertSee('Esc to cancel &bull; Enter to confirm', false);

        // Punch Out button must have data-confirm-modal attributes
        $response->assertSee('data-confirm-modal');
        $response->assertSee('data-variant="danger"', false);
        $response->assertSee('data-icon="log-out"', false);
        $response->assertSee('Punch out Ravindu Tester?');
    }

    public function test_quick_clock_out_returns_json_and_success_message(): void
    {
        $testDate = '2030-05-11';
        Attendance::where('employee_id', $this->employee->id)->where('attendance_date', $testDate)->delete();

        $attendance = Attendance::create([
            'employee_id' => $this->employee->id,
            'shift_id' => $this->shift->id,
            'attendance_date' => $testDate,
            'check_in' => Carbon::parse("{$testDate} 09:00:00"),
            'status' => 'present',
        ]);

        $response = $this->actingAs($this->admin)->postJson(route('admin.attendance.quickClock'), [
            'employee_id' => $this->employee->id,
            'attendance_id' => $attendance->id,
            'action' => 'clock_out',
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
        ]);

        $this->assertStringContainsString('Clock-out recorded for Ravindu Tester at', $response->json('message'));

        $attendance->refresh();
        $this->assertNotNull($attendance->check_out);
    }

    public function test_quick_clock_undo_out_returns_json(): void
    {
        $testDate = '2030-05-12';
        Attendance::where('employee_id', $this->employee->id)->where('attendance_date', $testDate)->delete();

        $attendance = Attendance::create([
            'employee_id' => $this->employee->id,
            'shift_id' => $this->shift->id,
            'attendance_date' => $testDate,
            'check_in' => Carbon::parse("{$testDate} 09:00:00"),
            'check_out' => Carbon::parse("{$testDate} 17:00:00"),
            'status' => 'present',
        ]);

        $response = $this->actingAs($this->admin)->postJson(route('admin.attendance.quickClock'), [
            'employee_id' => $this->employee->id,
            'attendance_id' => $attendance->id,
            'action' => 'undo_clock_out',
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
        ]);

        $this->assertStringContainsString('Accidental punch-out undone for Ravindu Tester', $response->json('message'));

        $attendance->refresh();
        $this->assertNull($attendance->check_out);
    }
}
