<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Shift;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DashboardChartExcludesWfhTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_dashboard_7_day_chart_excludes_wfh_records(): void
    {
        $tz = config('app.timezone', 'Asia/Colombo');
        $today = Carbon::now($tz)->startOfDay();
        $todayStr = $today->toDateString();

        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $shift = Shift::first() ?? Shift::create([
            'name' => 'Day Shift',
            'type' => 'day',
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
            'status' => 'active',
        ]);

        $wfhUser = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        $wfhEmp = Employee::create([
            'user_id' => $wfhUser->id,
            'employee_id' => 'EMP-WFH-'.uniqid(),
            'full_name' => 'WFH Staff',
            'email' => $wfhUser->email,
            'assigned_shift_id' => $shift->id,
            'status' => 'active',
            'joining_date' => '2026-01-01',
            'job_position' => 'Engineer',
        ]);

        // Pure remote WFH row
        Attendance::create([
            'employee_id' => $wfhEmp->id,
            'shift_id' => $shift->id,
            'attendance_date' => $todayStr,
            'status' => 'present',
            'work_location' => 'remote',
            'regular_hours' => 0.0,
            'working_hours' => 0.0,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));
        $response->assertOk();

        /** @var array<int, int> $trendPresent */
        $trendPresent = $response->viewData('trendPresent');
        $baselineCount = Attendance::query()
            ->whereDate('attendance_date', $todayStr)
            ->where('status', 'present')
            ->where(fn ($q) => $q->whereNull('work_location')->orWhere('work_location', '!=', 'remote'))
            ->where(fn ($q) => $q->whereNotNull('check_in')->orWhere('working_hours', '>', 0))
            ->count();

        $this->assertSame($baselineCount, end($trendPresent));
    }

    public function test_weekend_remote_attendance_without_office_log_displays_weekend_off_on_dashboard(): void
    {
        $tz = config('app.timezone', 'Asia/Colombo');
        Carbon::setTestNow(Carbon::parse('2026-12-06 10:00:00', $tz));

        try {
            $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
            $shift = Shift::first() ?? Shift::create([
                'name' => 'Day Shift',
                'type' => 'day',
                'start_time' => '09:00:00',
                'end_time' => '17:00:00',
                'status' => 'active',
            ]);

            $wfhUser = User::factory()->create(['role' => 'employee', 'status' => 'active']);
            $wfhEmp = Employee::create([
                'user_id' => $wfhUser->id,
                'employee_id' => 'EMP-WKD-'.uniqid(),
                'full_name' => 'Weekend Remote Staff',
                'email' => $wfhUser->email,
                'assigned_shift_id' => $shift->id,
                'status' => 'active',
                'joining_date' => '2026-01-01',
                'job_position' => 'Engineer',
            ]);

            Attendance::create([
                'employee_id' => $wfhEmp->id,
                'shift_id' => $shift->id,
                'attendance_date' => '2026-12-06',
                'status' => 'present',
                'work_location' => 'remote',
                'regular_hours' => 0.0,
                'working_hours' => 0.0,
            ]);

            $response = $this->actingAs($admin)->get(route('admin.dashboard'));
            $response->assertOk();
            $response->assertSee('Weekend Remote Staff');
            $response->assertSee('Weekend Off');
            $response->assertDontSee('Present</span>');
        } finally {
            Carbon::setTestNow();
        }
    }
}
