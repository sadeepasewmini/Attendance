<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Shift;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DurationFormattingTest extends TestCase
{
    use DatabaseTransactions;

    public function test_duration_helpers_format_exact_hours_and_minutes(): void
    {
        $this->assertSame('4h 40m', format_hours_hm(4.67));
        $this->assertSame('4h 49m', format_hours_hm(4.82));
        $this->assertSame('5h 40m', format_hours_hm(5.67));
        $this->assertSame('5h 47m', format_hours_hm(5.78));
        $this->assertSame('8h 00m', format_hours_hm(8.00));
        $this->assertSame('0h 30m', format_hours_hm(0.50));
        $this->assertSame('0h 00m', format_hours_hm(0));
        $this->assertSame('5h 00m', format_hours_hm(4.996));
        $this->assertSame('3h 20m', format_minutes_hm(200));
        $this->assertSame('4h 40m', format_seconds_hm(280 * 60));
    }

    public function test_attendance_formatted_duration_uses_timestamps_and_avoids_60m_rounding(): void
    {
        $att = new Attendance([
            'check_in' => Carbon::parse('2026-11-10 09:00:00'),
            'check_out' => Carbon::parse('2026-11-10 13:40:00'),
            'break_duration' => 0,
            'working_hours' => 4.67,
        ]);

        $this->assertSame('4h 40m', $att->formatted_duration);

        $attNoTimestamps = new Attendance(['working_hours' => 4.996]);
        $this->assertSame('5h 00m', $attNoTimestamps->formatted_duration);
    }

    public function test_monthly_csv_export_outputs_hours_and_minutes_format(): void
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
        $emp = Employee::create([
            'user_id' => $empUser->id,
            'employee_id' => 'EMP-DUR-'.uniqid(),
            'full_name' => 'Duration Test Staff',
            'email' => $empUser->email,
            'assigned_shift_id' => $shift->id,
            'status' => 'active',
            'joining_date' => '2026-01-01',
            'job_position' => 'Engineer',
        ]);

        Attendance::create([
            'employee_id' => $emp->id,
            'shift_id' => $shift->id,
            'attendance_date' => '2026-11-10',
            'check_in' => '2026-11-10 09:00:00',
            'check_out' => '2026-11-10 13:40:00',
            'status' => 'present',
            'work_location' => 'office',
            'regular_hours' => 4.67,
            'working_hours' => 4.67,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.reports.monthly.export', ['month' => '2026-11']));
        $response->assertOk();
        $csv = $response->streamedContent();

        $this->assertStringContainsString('4h 40m', $csv);
    }
}
