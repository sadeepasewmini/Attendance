<?php

namespace Tests\Feature;

use App\Mail\LeaveRequestStatusUpdatedMail;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Shift;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SuperAdminLeaveActionsTest extends TestCase
{
    protected User $superAdmin;

    protected User $admin;

    protected User $staff;

    protected User $employeeUser;

    protected Employee $employee;

    protected LeaveType $leaveType;

    protected Shift $shift;

    protected function setUp(): void
    {
        parent::setUp();

        $this->shift = Shift::firstOrCreate(
            ['type' => 'day'],
            [
                'name' => 'General Day Shift',
                'start_time' => '09:00:00',
                'end_time' => '17:00:00',
                'status' => 'active',
            ]
        );

        $this->leaveType = LeaveType::firstOrCreate(
            ['name' => 'Annual Vacation Test'],
            [
                'days_allowed' => 14,
                'color' => '#10B981',
                'status' => 'active',
            ]
        );

        $superAdmin = User::where('role', 'super_admin')->first();
        if (! $superAdmin) {
            $superAdmin = User::create([
                'name' => 'Super Admin Tester',
                'email' => 'super_admin_leave_'.uniqid().'@inscript.lk',
                'password' => bcrypt('password123'),
                'role' => 'super_admin',
                'is_super_admin' => true,
                'status' => 'active',
            ]);
        }
        $this->superAdmin = $superAdmin;

        $admin = User::where('role', 'admin')->where('is_super_admin', false)->first();
        if (! $admin) {
            $admin = User::create([
                'name' => 'General Admin Tester',
                'email' => 'admin_leave_'.uniqid().'@inscript.lk',
                'password' => bcrypt('password123'),
                'role' => 'admin',
                'is_super_admin' => false,
                'status' => 'active',
            ]);
        }
        $this->admin = $admin;

        $staff = User::where('role', 'staff')->first();
        if (! $staff) {
            $staff = User::create([
                'name' => 'Staff Monitor Tester',
                'email' => 'staff_leave_'.uniqid().'@inscript.lk',
                'password' => bcrypt('password123'),
                'role' => 'staff',
                'is_super_admin' => false,
                'status' => 'active',
            ]);
        }
        $this->staff = $staff;

        $empUser = User::create([
            'name' => 'Leave Action Employee',
            'email' => 'emp_leave_'.uniqid().'@inscript.lk',
            'password' => bcrypt('password123'),
            'role' => 'employee',
            'status' => 'active',
        ]);
        $this->employeeUser = $empUser;

        $this->employee = Employee::create([
            'user_id' => $empUser->id,
            'employee_id' => 'EMP-'.rand(20000, 99999),
            'full_name' => 'Leave Action Employee',
            'email' => $empUser->email,
            'job_position' => 'Software Engineer',
            'assigned_shift_id' => $this->shift->id,
            'status' => 'active',
            'annual_leave_quota' => 14,
            'sick_leave_quota' => 10,
            'casual_leave_quota' => 7,
            'joining_date' => Carbon::now()->subMonths(6)->toDateString(),
        ]);
    }

    protected function tearDown(): void
    {
        if (isset($this->employee)) {
            Attendance::where('employee_id', $this->employee->id)->delete();
            LeaveRequest::where('employee_id', $this->employee->id)->delete();
            $this->employee->delete();
        }

        if (isset($this->employeeUser)) {
            $this->employeeUser->delete();
        }

        parent::tearDown();
    }

    /**
     * Helper to get upcoming weekday Monday & Tuesday.
     */
    protected function getUpcomingWeekdays(): array
    {
        $start = Carbon::now()->addDays(7)->startOfWeek(); // Monday
        $end = $start->copy()->addDay(); // Tuesday

        return [$start->toDateString(), $end->toDateString()];
    }

    public function test_super_admin_can_view_leaves_summary_page_with_actions_column_and_labels(): void
    {
        [$start, $end] = $this->getUpcomingWeekdays();

        LeaveRequest::create([
            'employee_id' => $this->employee->id,
            'leave_type_id' => $this->leaveType->id,
            'start_date' => $start,
            'end_date' => $end,
            'days' => 2.0,
            'reason' => 'Annual leave for personal reasons',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->get(route('super_admin.leaves_extra_work.summary'));

        $response->assertOk();
        $response->assertSee('Actions', false);
        $response->assertSee('Approve', false);
        $response->assertSee('Reject', false);
        $response->assertSee('Delete', false);
        $response->assertSee('Super Admin Leave Management &amp; Approvals Enabled', false);
        $response->assertDontSee('Operations &bull; Read-Only Queue', false);
    }

    public function test_super_admin_can_approve_pending_leave_request_and_sync_attendance(): void
    {
        Mail::fake();

        [$start, $end] = $this->getUpcomingWeekdays();

        $leave = LeaveRequest::create([
            'employee_id' => $this->employee->id,
            'leave_type_id' => $this->leaveType->id,
            'start_date' => $start,
            'end_date' => $end,
            'days' => 2.0,
            'reason' => 'Family vacation trip',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->patch(route('super_admin.leaves.updateStatus', $leave), [
                'status' => 'approved',
                'admin_notes' => 'Approved by Super Admin testing suite',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $leave->refresh();
        $this->assertEquals('approved', $leave->status);
        $this->assertEquals($this->superAdmin->id, $leave->actioned_by);
        $this->assertNotNull($leave->actioned_at);
        $this->assertStringContainsString('Approved by Super Admin testing suite', $leave->admin_notes);

        // Verify Attendance Ledger synchronization
        $attendances = Attendance::where('employee_id', $this->employee->id)
            ->whereIn('attendance_date', [$start, $end])
            ->get();

        $this->assertCount(2, $attendances);
        foreach ($attendances as $att) {
            $this->assertEquals('leave', $att->status);
            $this->assertEquals(0.00, (float) $att->working_hours);
            $this->assertNull($att->check_in);
            $this->assertStringContainsString('Approved Leave', $att->notes);
        }

        // Verify audit log
        $this->assertDatabaseHas('finance_audit_logs', [
            'action_type' => 'leave_approved',
            'module' => 'leave',
            'record_id' => $leave->id,
        ]);

        // Verify notification dispatched to employee
        Mail::assertSent(LeaveRequestStatusUpdatedMail::class, function (LeaveRequestStatusUpdatedMail $mail) {
            return $mail->status === 'approved' && $mail->hasTo($this->employee->email);
        });
    }

    public function test_approval_prevents_duplicate_attendance_and_preserves_genuine_clock_in(): void
    {
        [$start, $end] = $this->getUpcomingWeekdays();

        // Create an existing genuine clock-in on $start
        Attendance::create([
            'employee_id' => $this->employee->id,
            'shift_id' => $this->shift->id,
            'attendance_date' => $start,
            'status' => 'present',
            'check_in' => $start.' 08:55:00',
            'check_out' => $start.' 17:05:00',
            'working_hours' => 8.00,
            'regular_hours' => 8.00,
            'overtime_hours' => 0.00,
        ]);

        $leave = LeaveRequest::create([
            'employee_id' => $this->employee->id,
            'leave_type_id' => $this->leaveType->id,
            'start_date' => $start,
            'end_date' => $end,
            'days' => 2.0,
            'reason' => 'Medical checkup',
            'status' => 'pending',
        ]);

        $this->actingAs($this->superAdmin)
            ->patch(route('super_admin.leaves.updateStatus', $leave), [
                'status' => 'approved',
            ]);

        // Genuine clock-in on $start MUST BE PRESERVED
        $startRecord = Attendance::where('employee_id', $this->employee->id)
            ->where('attendance_date', $start)
            ->first();

        $this->assertNotNull($startRecord);
        $this->assertEquals('present', $startRecord->status);
        $this->assertNotNull($startRecord->check_in);
        $this->assertStringContainsString('[Leave Conflict:', $startRecord->notes);

        // Day without clock-in ($end) should be marked as 'leave'
        $endRecord = Attendance::where('employee_id', $this->employee->id)
            ->where('attendance_date', $end)
            ->first();

        $this->assertNotNull($endRecord);
        $this->assertEquals('leave', $endRecord->status);
    }

    public function test_super_admin_can_reject_pending_leave_request_with_notes(): void
    {
        Mail::fake();

        [$start, $end] = $this->getUpcomingWeekdays();

        $leave = LeaveRequest::create([
            'employee_id' => $this->employee->id,
            'leave_type_id' => $this->leaveType->id,
            'start_date' => $start,
            'end_date' => $end,
            'days' => 2.0,
            'reason' => 'Offsite workshop',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->patch(route('super_admin.leaves.updateStatus', $leave), [
                'status' => 'rejected',
                'admin_notes' => 'Critical production release scheduled on these dates',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $leave->refresh();
        $this->assertEquals('rejected', $leave->status);
        $this->assertEquals($this->superAdmin->id, $leave->actioned_by);
        $this->assertStringContainsString('Critical production release scheduled', $leave->admin_notes);

        // Attendance ledger must NOT have leave records
        $attendanceCount = Attendance::where('employee_id', $this->employee->id)
            ->whereIn('attendance_date', [$start, $end])
            ->count();
        $this->assertEquals(0, $attendanceCount);

        // Verify audit log
        $this->assertDatabaseHas('finance_audit_logs', [
            'action_type' => 'leave_rejected',
            'module' => 'leave',
            'record_id' => $leave->id,
        ]);

        // Verify rejection notification dispatched to employee
        Mail::assertSent(LeaveRequestStatusUpdatedMail::class, function (LeaveRequestStatusUpdatedMail $mail) {
            return $mail->status === 'rejected' && $mail->hasTo($this->employee->email);
        });
    }

    public function test_super_admin_can_delete_pending_leave_request(): void
    {
        [$start, $end] = $this->getUpcomingWeekdays();

        $leave = LeaveRequest::create([
            'employee_id' => $this->employee->id,
            'leave_type_id' => $this->leaveType->id,
            'start_date' => $start,
            'end_date' => $end,
            'days' => 2.0,
            'reason' => 'Draft test request',
            'status' => 'pending',
        ]);

        $leaveId = $leave->id;

        $response = $this->actingAs($this->superAdmin)
            ->delete(route('super_admin.leaves.destroy', $leave));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('leave_requests', ['id' => $leaveId]);

        $this->assertDatabaseHas('finance_audit_logs', [
            'action_type' => 'leave_deleted',
            'module' => 'leave',
            'record_id' => $leaveId,
        ]);
    }

    public function test_super_admin_can_delete_approved_leave_request_and_reverse_attendance(): void
    {
        [$start, $end] = $this->getUpcomingWeekdays();

        $leave = LeaveRequest::create([
            'employee_id' => $this->employee->id,
            'leave_type_id' => $this->leaveType->id,
            'start_date' => $start,
            'end_date' => $end,
            'days' => 2.0,
            'reason' => 'Approved leave to delete',
            'status' => 'pending',
        ]);

        // First approve
        $this->actingAs($this->superAdmin)
            ->patch(route('super_admin.leaves.updateStatus', $leave), ['status' => 'approved']);

        // Verify attendance exists
        $this->assertDatabaseHas('attendance', [
            'employee_id' => $this->employee->id,
            'attendance_date' => $start,
            'status' => 'leave',
        ]);

        $leaveId = $leave->id;

        // Delete approved leave
        $response = $this->actingAs($this->superAdmin)
            ->delete(route('super_admin.leaves.destroy', $leave));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Leave request is deleted
        $this->assertDatabaseMissing('leave_requests', ['id' => $leaveId]);

        // Future leave attendance placeholders are reversed/removed
        $remainingLeaveAttendance = Attendance::where('employee_id', $this->employee->id)
            ->whereIn('attendance_date', [$start, $end])
            ->where('status', 'leave')
            ->count();
        $this->assertEquals(0, $remainingLeaveAttendance);
    }

    public function test_super_admin_can_delete_rejected_leave_request(): void
    {
        [$start, $end] = $this->getUpcomingWeekdays();

        $leave = LeaveRequest::create([
            'employee_id' => $this->employee->id,
            'leave_type_id' => $this->leaveType->id,
            'start_date' => $start,
            'end_date' => $end,
            'days' => 2.0,
            'reason' => 'Rejected leave to delete',
            'status' => 'rejected',
        ]);

        $leaveId = $leave->id;

        $response = $this->actingAs($this->superAdmin)
            ->delete(route('super_admin.leaves.destroy', $leave));

        $response->assertRedirect();
        $this->assertDatabaseMissing('leave_requests', ['id' => $leaveId]);
    }

    public function test_non_super_admin_roles_are_forbidden_from_super_admin_leave_action_endpoints(): void
    {
        [$start, $end] = $this->getUpcomingWeekdays();

        $leave = LeaveRequest::create([
            'employee_id' => $this->employee->id,
            'leave_type_id' => $this->leaveType->id,
            'start_date' => $start,
            'end_date' => $end,
            'days' => 2.0,
            'reason' => 'Authorization check',
            'status' => 'pending',
        ]);

        // 1. General Admin cannot access Super Admin endpoint
        $this->actingAs($this->admin)
            ->patch(route('super_admin.leaves.updateStatus', $leave), ['status' => 'approved'])
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->delete(route('super_admin.leaves.destroy', $leave))
            ->assertForbidden();

        // 2. Staff cannot access Super Admin endpoint
        $this->actingAs($this->staff)
            ->patch(route('super_admin.leaves.updateStatus', $leave), ['status' => 'approved'])
            ->assertForbidden();

        $this->actingAs($this->staff)
            ->delete(route('super_admin.leaves.destroy', $leave))
            ->assertForbidden();

        // 3. Employee cannot access Super Admin endpoint
        $this->actingAs($this->employeeUser)
            ->patch(route('super_admin.leaves.updateStatus', $leave), ['status' => 'approved'])
            ->assertForbidden();

        $this->actingAs($this->employeeUser)
            ->delete(route('super_admin.leaves.destroy', $leave))
            ->assertForbidden();

        // 4. Guest is redirected
        auth()->logout();
        $this->patch(route('super_admin.leaves.updateStatus', $leave), ['status' => 'approved'])
            ->assertRedirect(route('login'));
    }
}
