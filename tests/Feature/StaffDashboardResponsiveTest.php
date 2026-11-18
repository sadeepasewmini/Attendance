<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\ExtraWork;
use App\Models\LeaveType;
use App\Models\Overtime;
use App\Models\Shift;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffDashboardResponsiveTest extends TestCase
{
    use DatabaseTransactions;

    protected User $staffUser;

    protected User $employeeUser;

    protected Employee $employee;

    protected Shift $dayShift;

    protected Shift $nightShift;

    protected ExtraWork $extraWork;

    protected function setUp(): void
    {
        parent::setUp();

        $uniq = uniqid();

        // Create active staff user
        $this->staffUser = User::create([
            'name' => 'Staff Tester',
            'email' => 'staff_'.$uniq.'@test.com',
            'role' => 'staff',
            'status' => 'active',
            'password' => Hash::make('StaffPass123!'),
        ]);

        // Create shift models
        $this->dayShift = Shift::create([
            'name' => 'Regular Day Shift',
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
            'type' => 'day',
            'status' => 'active',
        ]);

        $this->nightShift = Shift::create([
            'name' => 'Overnight Shift',
            'start_time' => '21:00:00',
            'end_time' => '05:00:00',
            'type' => 'night',
            'status' => 'active',
        ]);

        // Create employee user & record
        $this->employeeUser = User::create([
            'name' => 'Sample Employee',
            'email' => 'emp_'.$uniq.'@test.com',
            'role' => 'employee',
            'status' => 'active',
            'password' => Hash::make('EmployeePass123!'),
        ]);

        $this->employee = Employee::create([
            'user_id' => $this->employeeUser->id,
            'employee_id' => 'EMP-'.strtoupper(substr(uniqid(), -6)),
            'full_name' => 'Sample Employee',
            'email' => $this->employeeUser->email,
            'phone' => '0711234567',
            'assigned_shift_id' => $this->dayShift->id,
            'shift_id' => $this->dayShift->id,
            'job_position' => 'Software Engineer',
            'joining_date' => '2026-01-01',
            'status' => 'active',
            'annual_leave_quota' => 14,
            'sick_leave_quota' => 14,
            'casual_leave_quota' => 7,
        ]);

        // Create an attendance record
        Attendance::create([
            'employee_id' => $this->employee->id,
            'shift_id' => $this->dayShift->id,
            'attendance_date' => Carbon::today(),
            'check_in' => Carbon::today()->setTime(9, 15),
            'check_out' => Carbon::today()->setTime(17, 30),
            'status' => 'late',
            'late_minutes' => 15,
            'late_reason' => 'Traffic delay',
        ]);

        // Create an extra work record
        $this->extraWork = ExtraWork::create([
            'employee_id' => $this->employee->id,
            'category' => 'remote_extra_hours',
            'work_date' => Carbon::today()->toDateString(),
            'start_time' => '18:00:00',
            'end_time' => '20:00:00',
            'duration_hours' => 2.0,
            'tasks_completed' => 'Resolved critical bug',
            'reason' => 'Emergency sprint release',
            'status' => 'pending',
        ]);

        // Create an overtime record
        Overtime::create([
            'employee_id' => $this->employee->id,
            'shift_id' => $this->dayShift->id,
            'date' => Carbon::today(),
            'overtime_hours' => 1.5,
            'reason' => 'Server maintenance',
            'status' => 'approved',
        ]);

        // Create leave type
        LeaveType::firstOrCreate([
            'name' => 'Annual Leave',
        ], [
            'description' => 'Standard paid leave',
            'days_allowed' => 14,
            'color' => '#3B82F6',
            'is_paid' => true,
        ]);
    }

    /**
     * Page 01: Monitoring Console (/staff/dashboard)
     */
    public function test_staff_dashboard_monitoring_console_page_01_renders_responsive_elements(): void
    {
        $response = $this->actingAs($this->staffUser)->get('/staff/dashboard');

        $response->assertStatus(200);
        // Page title and banner
        $response->assertSee('Staff Monitoring Dashboard');
        $response->assertSee('Staff Supervisory Console');
        // Responsive KPI stats grid classes
        $response->assertSee('grid-cols-2 md:grid-cols-3 xl:grid-cols-6');
        // Secondary pulse strip responsive grid classes
        $response->assertSee('grid-cols-2 sm:grid-cols-3 lg:grid-cols-5');
        // Mobile cards vs table view switcher
        $response->assertSee("viewMode === 'cards'", false);
        $response->assertSee("viewMode === 'table'", false);
        // Swipe indicator for mobile wide table
        $response->assertSee('Swipe table horizontally');
    }

    /**
     * Page 02: View Employees (/staff/employees & /staff/employees/{employee})
     */
    public function test_staff_employees_directory_and_detail_page_02_renders_responsive_elements(): void
    {
        // Directory
        $response = $this->actingAs($this->staffUser)->get('/staff/employees');
        $response->assertStatus(200);
        $response->assertSee('Employee Directory');
        $response->assertSee('grid-cols-1 sm:grid-cols-3');
        $response->assertSee("viewMode === 'cards'", false);
        $response->assertSee('Sample Employee');
        $response->assertSee('Swipe table horizontally');

        // Show employee details
        $responseShow = $this->actingAs($this->staffUser)->get("/staff/employees/{$this->employee->id}");
        $responseShow->assertStatus(200);
        $responseShow->assertSee('Back to Roster');
        $responseShow->assertSee('Attendance Logs (Read-Only)');
        $responseShow->assertSee('Software Engineer');
        $responseShow->assertSee('Swipe table horizontally');
    }

    /**
     * Page 03: All Attendance (/staff/attendance)
     */
    public function test_staff_all_attendance_page_03_renders_responsive_elements(): void
    {
        $response = $this->actingAs($this->staffUser)->get('/staff/attendance');

        $response->assertStatus(200);
        $response->assertSee('All Attendance Monitoring');
        $response->assertSee('grid-cols-1 sm:grid-cols-2 lg:grid-cols-4');
        $response->assertSee("viewMode === 'cards'", false);
        $response->assertSee('Swipe table horizontally');
    }

    /**
     * Page 04 & 05: Day Shift & Night Shift Logs
     */
    public function test_staff_day_and_night_shift_logs_page_04_and_05_render_responsive_elements(): void
    {
        // Day Shift (/staff/attendance/day-shift)
        $respDay = $this->actingAs($this->staffUser)->get('/staff/attendance/day-shift');
        $respDay->assertStatus(200);
        $respDay->assertSee('Day Shift Attendance Monitoring');
        $respDay->assertSee("viewMode === 'cards'", false);
        $respDay->assertSee('Swipe table horizontally');

        // Night Shift (/staff/attendance/night-shift)
        $respNight = $this->actingAs($this->staffUser)->get('/staff/attendance/night-shift');
        $respNight->assertStatus(200);
        $respNight->assertSee('Night Shift Attendance Monitoring');
        $respNight->assertSee("viewMode === 'cards'", false);
        $respNight->assertSee('Swipe table horizontally');
    }

    /**
     * Page 06: Leave Records (/staff/leave)
     */
    public function test_staff_leave_records_page_06_renders_responsive_elements(): void
    {
        $response = $this->actingAs($this->staffUser)->get('/staff/leave');

        $response->assertStatus(200);
        $response->assertSee('Employee Leave Requests');
        $response->assertSee('grid-cols-1 sm:grid-cols-2 lg:grid-cols-4');
        $response->assertSee("viewMode === 'cards'", false);
        $response->assertSee('Swipe table horizontally');
    }

    /**
     * Page 07: Overtime Ledger (/staff/overtime)
     */
    public function test_staff_overtime_ledger_page_07_renders_responsive_elements(): void
    {
        $response = $this->actingAs($this->staffUser)->get('/staff/overtime');

        $response->assertStatus(200);
        $response->assertSee('Overtime Records');
        $response->assertSee("Today's OT", false);
        $response->assertSee('grid-cols-1 sm:grid-cols-2 lg:grid-cols-5');
        $response->assertSee("viewMode === 'cards'", false);
        $response->assertSee('Swipe table horizontally');
    }

    /**
     * Page 08: Remote & Extra Work (/staff/extra-work & show)
     */
    public function test_staff_extra_work_records_and_show_page_08_renders_responsive_elements(): void
    {
        // Index
        $response = $this->actingAs($this->staffUser)->get('/staff/extra-work');
        $response->assertStatus(200);
        $response->assertSee('Remote & Extra Work Logs', false);
        $response->assertSee('Pending Approvals');
        $response->assertSee("viewMode === 'cards'", false);
        $response->assertSee('Swipe table horizontally');

        // Show
        $respShow = $this->actingAs($this->staffUser)->get("/staff/extra-work/{$this->extraWork->id}");
        $respShow->assertStatus(200);
        $respShow->assertSee('Extra Work Inspection');
        $respShow->assertSee('Emergency sprint release');
    }

    /**
     * Page 09: Monthly Summary (/staff/reports/monthly)
     */
    public function test_staff_monthly_summary_page_09_renders_responsive_elements(): void
    {
        $response = $this->actingAs($this->staffUser)->get('/staff/reports/monthly');

        $response->assertStatus(200);
        $response->assertSee('Monthly Work Summary');
        $response->assertSee('Roster Table');
        $response->assertSee('Card Grid');
        $response->assertSee('Swipe left/right to view all columns');
        $response->assertSee('min-h-[42px]');
    }

    /**
     * Page 10: Exportable Reports (/staff/reports)
     */
    public function test_staff_exportable_reports_page_10_renders_responsive_elements(): void
    {
        $response = $this->actingAs($this->staffUser)->get('/staff/reports');

        $response->assertStatus(200);
        $response->assertSee('System Reports');
        $response->assertSee('Full Attendance Report');
        $response->assertSee("viewMode === 'cards'", false);
        $response->assertSee('Swipe horizontally to view full report columns');
    }

    /**
     * Page 11: Account Profile (/profile)
     */
    public function test_staff_account_profile_page_11_renders_responsive_elements(): void
    {
        $response = $this->actingAs($this->staffUser)->get('/profile');

        $response->assertStatus(200);
        $response->assertSee('Account Settings');
        $response->assertSee('Personal Information');
        $response->assertSee('Change Password');
        $response->assertSee('min-h-[44px]');
    }

    /**
     * Security: Staff cannot access Admin-only functionality
     */
    public function test_staff_cannot_access_unauthorized_admin_functionality(): void
    {
        // Admin staff management index
        $responseAdminStaff = $this->actingAs($this->staffUser)->get('/admin/staff');
        $responseAdminStaff->assertStatus(403);

        // Admin create employee route
        $responseAdminCreate = $this->actingAs($this->staffUser)->get('/admin/employees/create');
        $responseAdminCreate->assertStatus(403);
    }

    protected function tearDown(): void
    {
        if (isset($this->employee)) {
            Attendance::where('employee_id', $this->employee->id)->delete();
            ExtraWork::where('employee_id', $this->employee->id)->delete();
            Overtime::where('employee_id', $this->employee->id)->delete();
            $this->employee->delete();
        }
        if (isset($this->employeeUser)) {
            $this->employeeUser->delete();
        }
        if (isset($this->dayShift)) {
            $this->dayShift->delete();
        }
        if (isset($this->nightShift)) {
            $this->nightShift->delete();
        }
        if (isset($this->staff)) {
            $this->staff->delete();
        }
        if (isset($this->staffUser)) {
            $this->staffUser->delete();
        }
        parent::tearDown();
    }
}
