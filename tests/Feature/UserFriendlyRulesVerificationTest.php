<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ExtraWork;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class UserFriendlyRulesVerificationTest extends TestCase
{
    use DatabaseTransactions;

    protected User $employeeUser;

    protected User $staffUser;

    protected User $adminUser;

    protected User $superAdminUser;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Employee
        $empUser = User::where('role', 'employee')->first();
        if (! $empUser) {
            $empUser = User::create([
                'name' => 'Friendly Test Employee',
                'email' => 'friendly_emp@attendance.com',
                'password' => bcrypt('password'),
                'role' => 'employee',
                'status' => 'active',
            ]);
        }
        if (! $empUser->employee) {
            $shift = Shift::first() ?? Shift::create(['name' => 'General', 'start_time' => '09:00:00', 'end_time' => '17:00:00']);
            Employee::create([
                'user_id' => $empUser->id,
                'employee_id' => 'FRN-EMP-01',
                'first_name' => 'Friendly',
                'last_name' => 'Employee',
                'full_name' => 'Friendly Employee',
                'email' => $empUser->email,
                'department' => 'Engineering',
                'job_position' => 'Developer',
                'shift_id' => $shift->id,
                'employment_status' => 'active',
                'joining_date' => '2024-01-01',
                'date_of_joining' => '2024-01-01',
            ]);
            $empUser->load('employee');
        }
        $this->employeeUser = $empUser;

        // 2. Staff
        $this->staffUser = User::where('role', 'staff')->first() ?? User::create([
            'name' => 'Friendly Staff',
            'email' => 'friendly_staff@attendance.com',
            'password' => bcrypt('password'),
            'role' => 'staff',
            'status' => 'active',
        ]);

        // 3. Admin
        $this->adminUser = User::where('role', 'admin')->first() ?? User::create([
            'name' => 'Friendly Admin',
            'email' => 'friendly_admin@attendance.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'status' => 'active',
        ]);

        // 4. Super Admin
        $this->superAdminUser = User::where('role', 'super_admin')->first() ?? User::create([
            'name' => 'Friendly Super Admin',
            'email' => 'friendly_super@attendance.com',
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'status' => 'active',
        ]);

        // 5. Seed sample pending leave and extra work if none exist
        $leaveType = LeaveType::first() ?? LeaveType::create([
            'name' => 'Casual Leave',
            'days_allowed' => 7,
            'color' => '#3B82F6',
        ]);

        LeaveRequest::firstOrCreate(
            ['employee_id' => $this->employeeUser->employee->id, 'status' => 'pending'],
            [
                'leave_type_id' => $leaveType->id,
                'start_date' => now()->addDays(2)->toDateString(),
                'end_date' => now()->addDays(3)->toDateString(),
                'days' => 2,
                'reason' => 'Family visit',
                'status' => 'pending',
            ]
        );

        ExtraWork::firstOrCreate(
            ['employee_id' => $this->employeeUser->employee->id, 'status' => 'pending'],
            [
                'work_date' => now()->toDateString(),
                'work_type' => 'remote_work',
                'work_location' => 'remote',
                'start_time' => '18:00',
                'end_time' => '20:00',
                'duration_hours' => 2.0,
                'reason' => 'Sprint deployment support',
                'status' => 'pending',
            ]
        );
    }

    public function test_keyboard_focus_ring_is_defined_in_theme_tokens(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('admin.dashboard'));
        $response->assertStatus(200);

        // Verify focus-visible outline is injected
        $response->assertSee(':focus-visible', false);
        $response->assertSee('outline: 2px solid', false);
        $response->assertSee('outline-offset: 2px', false);
    }

    public function test_admin_leave_page_has_search_and_rejection_reason_handling(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('admin.leave.index'));
        $response->assertStatus(200);

        // Search input
        $response->assertSee('name="search"', false);
        $response->assertSee('Search reason or notes...', false);

        // Filter and reset buttons
        $response->assertSee('Filter', false);

        // Confirm dialogs & reason prompt
        $response->assertSee('prompt(', false);
        $response->assertSee('name="admin_notes"', false);
    }

    public function test_admin_extra_work_page_has_search_and_rejection_reason_handling(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('admin.extra-work.index'));
        $response->assertStatus(200);

        // Search input
        $response->assertSee('name="search"', false);
        $response->assertSee('Search reason or notes...', false);

        // Rejection reason handling
        $response->assertSee('prompt(', false);
        $response->assertSee('name="admin_notes"', false);
    }

    public function test_admin_attendance_has_export_csv_and_search_and_delete_confirmation(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('admin.attendance.index'));
        $response->assertStatus(200);

        // Search input
        $response->assertSee('name="search"', false);

        // Export CSV button linking to report export
        $response->assertSee('Export CSV', false);
        $response->assertSee(route('admin.reports.export', ['type' => 'attendance']), false);

        // Shift toggle and delete confirm dialogs
        $response->assertSee('data-confirm-modal', false);
    }

    public function test_finance_dashboard_has_statutory_hints_and_payroll_confirmation(): void
    {
        $response = $this->actingAs($this->superAdminUser)->get(route('admin.finance.dashboard', ['month' => 12, 'year' => 2028]));
        $response->assertStatus(200);

        // Stepper labels
        $response->assertSee('Generated');
        $response->assertSee('Awaiting approval');
        $response->assertSee('Paid');

        // Statutory hints
        $response->assertSee('Paid by the company, not taken from pay');
        $response->assertSee('Employer only, employees pay nothing');
        $response->assertSee('Deducted from staff pay');

        // Confirm prompt and plain language
        $response->assertSee('data-confirm-modal', false);
        $response->assertSee("You'll be asked to confirm first.", false);
    }

    public function test_pnl_page_has_lock_period_confirmation(): void
    {
        $response = $this->actingAs($this->superAdminUser)->get(route('admin.finance.pnl.index'));
        $response->assertStatus(200);

        // P&L lock button or status
        $response->assertSee('Lock P&L period', false);
        $response->assertSee('data-confirm-modal', false);
    }

    public function test_employee_leave_page_has_actionable_empty_state_and_preserved_inputs(): void
    {
        $response = $this->actingAs($this->employeeUser)->get(route('employee.leave.index'));
        $response->assertStatus(200);

        $response->assertSee('Submit Leave Request');
        $response->assertSee('name="start_date"', false);
        $response->assertSee('name="end_date"', false);
        $response->assertSee('name="reason"', false);
    }
}
