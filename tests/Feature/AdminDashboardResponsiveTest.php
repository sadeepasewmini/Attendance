<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Shift;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminDashboardResponsiveTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;

    protected User $employeeUser;

    protected Employee $employee;

    protected Shift $dayShift;

    protected Shift $nightShift;

    protected function setUp(): void
    {
        parent::setUp();

        $uniq = uniqid();

        // Create active admin user
        $this->adminUser = User::create([
            'name' => 'Admin Tester',
            'email' => 'admin_'.$uniq.'@test.com',
            'role' => 'admin',
            'status' => 'active',
            'password' => Hash::make('AdminPass123!'),
        ]);

        // Create shifts
        $this->dayShift = Shift::create([
            'name' => 'General Day Shift',
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
            'type' => 'day',
            'status' => 'active',
        ]);

        $this->nightShift = Shift::create([
            'name' => 'Executive Night Shift',
            'start_time' => '20:00:00',
            'end_time' => '05:00:00',
            'type' => 'night',
            'status' => 'active',
        ]);

        // Create employee user & record
        $this->employeeUser = User::create([
            'name' => 'Tharun Responsive Tester',
            'email' => 'tharun_'.$uniq.'@test.com',
            'role' => 'employee',
            'status' => 'active',
            'password' => Hash::make('Secret123!'),
        ]);

        $this->employee = Employee::create([
            'user_id' => $this->employeeUser->id,
            'employee_id' => 'EMP-'.rand(100000, 999999),
            'full_name' => 'Tharun Responsive Tester',
            'email' => $this->employeeUser->email,
            'phone' => '+94771234567',
            'job_position' => 'Web Developer',
            'joining_date' => Carbon::parse('2024-01-01'),
            'assigned_shift_id' => $this->dayShift->id,
            'status' => 'active',
        ]);
    }

    public function test_admin_dashboard_renders_cards_and_table_views_for_responsive_layouts(): void
    {
        $today = Carbon::today()->toDateString();

        Attendance::create([
            'employee_id' => $this->employee->id,
            'shift_id' => $this->dayShift->id,
            'attendance_date' => $today,
            'check_in' => '12:30:00',
            'status' => 'late',
            'late_minutes' => 210,
            'is_day_shift' => true,
            'is_night_shift' => false,
        ]);

        $response = $this->actingAs($this->adminUser)->get(route('admin.dashboard'));

        $response->assertStatus(200);

        // Assert Cards / Table switch control buttons exist
        $response->assertSee('viewMode === \'cards\'', false);
        $response->assertSee('viewMode === \'table\'', false);
        $response->assertSee('Cards');
        $response->assertSee('Table');

        // Assert Mobile Cards view container exists
        $response->assertSee('x-show="viewMode === \'cards\'"', false);

        // Assert Table view container has horizontal scroll and min-width constraint
        $response->assertSee('x-show="viewMode === \'table\'"', false);
        $response->assertSee('min-w-[880px]', false);
        $response->assertSee('min-w-[220px]', false);

        // Assert Employee details are present
        $response->assertSee($this->employee->full_name);
        $response->assertSee($this->employee->employee_id);
        $response->assertSee('Web Developer');
        $response->assertSee('12:30 PM');
        $response->assertSee('+210m late');
    }

    public function test_admin_dashboard_includes_shift_toggle_actions_in_mobile_cards(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('admin.dashboard'));

        $response->assertStatus(200);

        // Shift toggle action forms and buttons exist in both Cards and Table
        $response->assertSee('toggle-day-shift');
        $response->assertSee('toggle-night-shift');
        $response->assertSee('Shift Toggles:');
    }
}
