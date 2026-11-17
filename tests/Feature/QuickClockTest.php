<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\User;
use Carbon\Carbon;
use Tests\TestCase;

class QuickClockTest extends TestCase
{
    protected function tearDown(): void
    {
        // Reset Tharun and Saduka to their seeded state for today (2026-09-30)
        $todayStr = Carbon::today()->toDateString();

        $tharun = Employee::where('full_name', 'Tharun')->first();
        if ($tharun) {
            Attendance::where('employee_id', $tharun->id)
                ->where('attendance_date', $todayStr)
                ->update([
                    'check_in' => $todayStr.' 11:33:00',
                    'check_out' => null,
                    'status' => 'late',
                    'working_hours' => 0,
                    'overtime_hours' => 0,
                    'late_minutes' => 153,
                    'early_departure_minutes' => 0,
                ]);
        }

        $saduka = Employee::where('full_name', 'Saduka')->first();
        if ($saduka) {
            Attendance::where('employee_id', $saduka->id)
                ->where('attendance_date', $todayStr)
                ->update([
                    'check_in' => $todayStr.' 09:00:00',
                    'check_out' => null,
                    'status' => 'present',
                    'working_hours' => 0,
                    'overtime_hours' => 0,
                    'late_minutes' => 0,
                    'early_departure_minutes' => 0,
                ]);
        }

        parent::tearDown();
    }

    public function test_admin_can_punch_in_and_punch_out(): void
    {
        $admin = User::where('role', 'admin')->first() ?? User::factory()->create(['role' => 'admin']);
        $tharun = Employee::where('full_name', 'Tharun')->first() ?? Employee::first() ?? Employee::factory()->create(['full_name' => 'Tharun']);
        $today = Carbon::today();

        $att = Attendance::firstOrCreate(
            ['employee_id' => $tharun->id, 'attendance_date' => $today->toDateString()],
            ['status' => 'absent']
        );

        // Reset to unclocked so we can test Punch In
        $att->update(['check_in' => null, 'check_out' => null, 'status' => 'absent']);

        // 1. Admin Punch In
        $response = $this->actingAs($admin)->post(route('admin.attendance.quickClock'), [
            'employee_id' => $tharun->id,
            'attendance_id' => $att->id,
            'action' => 'clock_in',
        ]);
        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $att->refresh();
        $this->assertNotNull($att->check_in);

        // 2. Admin Punch Out
        $response = $this->actingAs($admin)->post(route('admin.attendance.quickClock'), [
            'employee_id' => $tharun->id,
            'attendance_id' => $att->id,
            'action' => 'clock_out',
        ]);
        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $att->refresh();
        $this->assertNotNull($att->check_out);

        // 3. Admin Undo Punch Out
        $response = $this->actingAs($admin)->post(route('admin.attendance.quickClock'), [
            'employee_id' => $tharun->id,
            'attendance_id' => $att->id,
            'action' => 'undo_clock_out',
        ]);
        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $att->refresh();
        $this->assertNull($att->check_out);
    }
}
