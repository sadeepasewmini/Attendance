<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Shift;
use App\Models\User;
use App\Services\LeaveAttendanceSynchronizationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class LeaveAttendanceSynchronizationTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;

    protected User $superAdminUser;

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
            ['name' => 'Medical Sick Leave'],
            [
                'days_allowed' => 14,
                'color' => '#E11D48',
                'status' => 'active',
            ]
        );

        $adminUser = User::where('role', 'admin')->first();
        if (! $adminUser) {
            $adminUser = User::create([
                'name' => 'Admin Reviewer',
                'email' => 'admin_reviewer@example.com',
                'password' => bcrypt('password'),
                'role' => 'admin',
                'status' => 'active',
            ]);
        }
        $this->adminUser = $adminUser;

        $superAdmin = User::where('role', 'super_admin')->first();
        if (! $superAdmin) {
            $superAdmin = User::create([
                'name' => 'Super Admin',
                'email' => 'superadmin_test@example.com',
                'password' => bcrypt('password'),
                'role' => 'super_admin',
                'is_super_admin' => true,
                'status' => 'active',
            ]);
        }
        $this->superAdminUser = $superAdmin;

        $employeeUser = User::create([
            'name' => 'Test Employee User',
            'email' => 'sync_employee_'.uniqid().'@example.com',
            'password' => bcrypt('password'),
            'role' => 'employee',
            'status' => 'active',
        ]);
        $this->employeeUser = $employeeUser;

        $this->employee = Employee::create([
            'user_id' => $employeeUser->id,
            'employee_id' => 'EMP-'.rand(10000, 99999),
            'full_name' => 'Sync Test Employee',
            'email' => $employeeUser->email,
            'job_position' => 'Software Engineer',
            'assigned_shift_id' => $this->shift->id,
            'status' => 'active',
            'annual_leave_quota' => 14,
            'sick_leave_quota' => 10,
            'casual_leave_quota' => 7,
            'joining_date' => Carbon::now()->subMonths(6)->toDateString(),
        ]);
    }

    /**
     * Helper to get next upcoming Monday & Tuesday (working days)
     */
    protected function getUpcomingWorkdays(int $offsetWeeks = 1): array
    {
        $monday = Carbon::now()->addWeeks($offsetWeeks)->startOfWeek(); // Monday
        $tuesday = $monday->copy()->addDay(); // Tuesday
        $wednesday = $tuesday->copy()->addDay(); // Wednesday
        $friday = $monday->copy()->endOfWeek()->subDays(2); // Friday
        $sunday = $monday->copy()->endOfWeek(); // Sunday

        return [
            'monday' => $monday->toDateString(),
            'tuesday' => $tuesday->toDateString(),
            'wednesday' => $wednesday->toDateString(),
            'friday' => $friday->toDateString(),
            'sunday' => $sunday->toDateString(),
        ];
    }

    /**
     * Test 1: Employee submits pending leave request; status is pending and NO attendance records are marked as leave.
     */
    public function test_employee_can_submit_pending_leave_request_without_creating_leave_attendance_records(): void
    {
        $dates = $this->getUpcomingWorkdays(2);

        $response = $this->actingAs($this->employeeUser)->post(route('employee.leave.store'), [
            'leave_type_id' => $this->leaveType->id,
            'start_date' => $dates['monday'],
            'end_date' => $dates['tuesday'],
            'reason' => 'Doctor appointment and recovery',
        ]);

        $response->assertRedirect(route('employee.leave.index'));
        $response->assertSessionHas('success');

        $leave = LeaveRequest::where('employee_id', $this->employee->id)->latest()->first();
        $this->assertNotNull($leave);
        $this->assertEquals('pending', $leave->status);
        $this->assertEquals(2, $leave->days);

        // Verify Attendance ledger does NOT have 'leave' status entries for these dates
        $attendanceCount = Attendance::where('employee_id', $this->employee->id)
            ->whereIn('attendance_date', [$dates['monday'], $dates['tuesday']])
            ->where('status', 'leave')
            ->count();

        $this->assertEquals(0, $attendanceCount, 'Pending leave must NOT create leave attendance records');
    }

    /**
     * Test 2: Admin creates pending leave request on behalf of employee; status is pending, no leave attendance record.
     */
    public function test_admin_can_submit_pending_leave_request_on_behalf_of_employee_without_leave_attendance(): void
    {
        $dates = $this->getUpcomingWorkdays(3);

        $response = $this->actingAs($this->adminUser)->post(route('admin.leave.store'), [
            'employee_id' => $this->employee->id,
            'leave_type_id' => $this->leaveType->id,
            'start_date' => $dates['monday'],
            'end_date' => $dates['wednesday'],
            'reason' => 'Family event noted by admin',
            'status' => 'pending',
        ]);

        $response->assertRedirect(route('admin.leave.index'));

        $leave = LeaveRequest::where('employee_id', $this->employee->id)
            ->where('start_date', $dates['monday'])
            ->first();

        $this->assertNotNull($leave);
        $this->assertEquals('pending', $leave->status);
        $this->assertEquals(3, $leave->days);

        $attendanceCount = Attendance::where('employee_id', $this->employee->id)
            ->whereIn('attendance_date', [$dates['monday'], $dates['tuesday'], $dates['wednesday']])
            ->where('status', 'leave')
            ->count();

        $this->assertEquals(0, $attendanceCount);
    }

    /**
     * Test 3: Admin directly creates an approved leave request; automatically synchronizes with Attendance Ledger.
     */
    public function test_admin_can_directly_create_approved_leave_request_which_synchronizes_attendance_ledger(): void
    {
        $dates = $this->getUpcomingWorkdays(4);

        $response = $this->actingAs($this->adminUser)->post(route('admin.leave.store'), [
            'employee_id' => $this->employee->id,
            'leave_type_id' => $this->leaveType->id,
            'start_date' => $dates['monday'],
            'end_date' => $dates['tuesday'],
            'reason' => 'Pre-approved annual conference leave',
            'status' => 'approved',
            'admin_notes' => 'Granted in executive committee',
        ]);

        $response->assertRedirect(route('admin.leave.index'));

        $leave = LeaveRequest::where('employee_id', $this->employee->id)
            ->where('start_date', $dates['monday'])
            ->first();

        $this->assertNotNull($leave);
        $this->assertEquals('approved', $leave->status);
        $this->assertEquals(2, $leave->days);
        $this->assertEquals($this->adminUser->id, $leave->actioned_by);

        // Verify Attendance records are created with status 'leave'
        $attendances = Attendance::where('employee_id', $this->employee->id)
            ->whereIn('attendance_date', [$dates['monday'], $dates['tuesday']])
            ->get();

        $this->assertCount(2, $attendances);
        foreach ($attendances as $att) {
            $this->assertEquals('leave', $att->status);
            $this->assertStringContainsString('Approved Leave', $att->notes);
            $this->assertEquals(0.00, (float) $att->working_hours);
            $this->assertNull($att->check_in);
        }
    }

    /**
     * Test 4: Pending leave request reflects dynamically in Admin Dashboard counters and approvals queue.
     */
    public function test_pending_leave_request_appears_on_admin_dashboard_kpis_and_waiting_queue(): void
    {
        $dates = $this->getUpcomingWorkdays(5);

        $leave = LeaveRequest::create([
            'employee_id' => $this->employee->id,
            'leave_type_id' => $this->leaveType->id,
            'start_date' => $dates['monday'],
            'end_date' => $dates['tuesday'],
            'days' => 2,
            'reason' => 'Dashboard pending test leave',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->adminUser)->get(route('admin.dashboard'));
        $response->assertStatus(200);

        // Must display pending items in dashboard
        $response->assertSee('Waiting for you');
        $response->assertSee('Dashboard pending test leave');
        $response->assertSee($this->employee->full_name);
    }

    /**
     * Test 5: Admin approves pending leave request; updates status, actioned_by, and synchronizes working days to Attendance.
     */
    public function test_admin_approving_pending_leave_request_synchronizes_attendance_ledger(): void
    {
        $dates = $this->getUpcomingWorkdays(6);

        $leave = LeaveRequest::create([
            'employee_id' => $this->employee->id,
            'leave_type_id' => $this->leaveType->id,
            'start_date' => $dates['monday'],
            'end_date' => $dates['wednesday'],
            'days' => 3,
            'reason' => 'Pending request awaiting approval',
            'status' => 'pending',
        ]);

        // Pre-create an 'absent' record for Monday to test conversion of existing attendance
        Attendance::create([
            'employee_id' => $this->employee->id,
            'attendance_date' => $dates['monday'],
            'shift_id' => $this->shift->id,
            'status' => 'absent',
            'working_hours' => 0.00,
        ]);

        $response = $this->actingAs($this->adminUser)->patch(route('admin.leave.updateStatus', $leave), [
            'status' => 'approved',
            'admin_notes' => 'Approved by supervisor',
        ]);

        $response->assertRedirect(route('admin.leave.index'));

        $leave->refresh();
        $this->assertEquals('approved', $leave->status);
        $this->assertEquals($this->adminUser->id, $leave->actioned_by);
        $this->assertNotNull($leave->actioned_at);

        // Check Attendance Ledger for all 3 days
        $attendances = Attendance::where('employee_id', $this->employee->id)
            ->whereIn('attendance_date', [$dates['monday'], $dates['tuesday'], $dates['wednesday']])
            ->get();

        $this->assertCount(3, $attendances);
        foreach ($attendances as $att) {
            $this->assertEquals('leave', $att->status);
            $this->assertStringContainsString('Approved Leave', $att->notes);
        }
    }

    /**
     * Test 6: Admin rejects pending leave request; does NOT create or mark leave attendance records.
     */
    public function test_admin_rejecting_pending_leave_request_does_not_create_leave_attendance_record(): void
    {
        $dates = $this->getUpcomingWorkdays(7);

        $leave = LeaveRequest::create([
            'employee_id' => $this->employee->id,
            'leave_type_id' => $this->leaveType->id,
            'start_date' => $dates['monday'],
            'end_date' => $dates['tuesday'],
            'days' => 2,
            'reason' => 'Request to be rejected',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->adminUser)->patch(route('admin.leave.updateStatus', $leave), [
            'status' => 'rejected',
            'admin_notes' => 'Critical production release during these days',
        ]);

        $response->assertRedirect(route('admin.leave.index'));

        $leave->refresh();
        $this->assertEquals('rejected', $leave->status);

        $attendanceCount = Attendance::where('employee_id', $this->employee->id)
            ->whereIn('attendance_date', [$dates['monday'], $dates['tuesday']])
            ->where('status', 'leave')
            ->count();

        $this->assertEquals(0, $attendanceCount);
    }

    /**
     * Test 7: Cancelling or rejecting a previously approved leave reverses attendance records.
     */
    public function test_cancelling_or_rejecting_previously_approved_leave_reverses_attendance_records(): void
    {
        $dates = $this->getUpcomingWorkdays(8);

        // Create approved leave
        $leave = LeaveRequest::create([
            'employee_id' => $this->employee->id,
            'leave_type_id' => $this->leaveType->id,
            'start_date' => $dates['monday'],
            'end_date' => $dates['tuesday'],
            'days' => 2,
            'reason' => 'Approved leave to be cancelled',
            'status' => 'approved',
            'actioned_by' => $this->adminUser->id,
            'actioned_at' => Carbon::now(),
        ]);

        // Synchronize attendance
        app(LeaveAttendanceSynchronizationService::class)->syncApprovedLeave($leave);

        $this->assertEquals(2, Attendance::where('employee_id', $this->employee->id)
            ->whereIn('attendance_date', [$dates['monday'], $dates['tuesday']])
            ->where('status', 'leave')
            ->count());

        // Now reject / cancel this approved leave
        $response = $this->actingAs($this->adminUser)->patch(route('admin.leave.updateStatus', $leave), [
            'status' => 'rejected',
            'admin_notes' => 'Cancelled by HR request',
        ]);

        $response->assertRedirect(route('admin.leave.index'));

        // Since dates are in the future, placeholder attendance records must be reversed / deleted
        $leaveAttendanceCount = Attendance::where('employee_id', $this->employee->id)
            ->whereIn('attendance_date', [$dates['monday'], $dates['tuesday']])
            ->where('status', 'leave')
            ->count();

        $this->assertEquals(0, $leaveAttendanceCount, 'Reversed leave must not remain with status leave in attendance');
    }

    /**
     * Test 8: Editing an approved leave's dates reverses obsolete dates and synchronizes new dates.
     */
    public function test_editing_approved_leave_dates_reverses_obsolete_dates_and_synchronizes_new_dates(): void
    {
        $dates = $this->getUpcomingWorkdays(9);

        // Initially approved for Monday to Tuesday
        $leave = LeaveRequest::create([
            'employee_id' => $this->employee->id,
            'leave_type_id' => $this->leaveType->id,
            'start_date' => $dates['monday'],
            'end_date' => $dates['tuesday'],
            'days' => 2,
            'reason' => 'Leave dates to be modified',
            'status' => 'approved',
            'actioned_by' => $this->adminUser->id,
            'actioned_at' => Carbon::now(),
        ]);

        app(LeaveAttendanceSynchronizationService::class)->syncApprovedLeave($leave);

        // Admin updates dates to Tuesday and Wednesday (Monday is now obsolete, Wednesday is new)
        $response = $this->actingAs($this->adminUser)->put(route('admin.leave.update', $leave), [
            'employee_id' => $this->employee->id,
            'leave_type_id' => $this->leaveType->id,
            'start_date' => $dates['tuesday'],
            'end_date' => $dates['wednesday'],
            'status' => 'approved',
            'reason' => 'Dates shifted forward by one day',
        ]);

        $response->assertRedirect(route('admin.leave.index'));

        // Monday (obsolete) should NO longer be leave
        $mondayAttendance = Attendance::where('employee_id', $this->employee->id)
            ->where('attendance_date', $dates['monday'])
            ->where('status', 'leave')
            ->first();
        $this->assertNull($mondayAttendance, 'Obsolete date must be reversed from leave');

        // Tuesday & Wednesday should be leave
        $newAttendances = Attendance::where('employee_id', $this->employee->id)
            ->whereIn('attendance_date', [$dates['tuesday'], $dates['wednesday']])
            ->where('status', 'leave')
            ->count();
        $this->assertEquals(2, $newAttendances, 'New dates must be synchronized as leave');
    }

    /**
     * Test 9: Strict genuine check-in protection: genuine attendance is never overwritten with leave.
     */
    public function test_leave_approval_never_overwrites_existing_genuine_physical_check_in(): void
    {
        $dates = $this->getUpcomingWorkdays(10);

        // Create an existing genuine physical attendance record
        $genuineAttendance = Attendance::create([
            'employee_id' => $this->employee->id,
            'attendance_date' => $dates['monday'],
            'shift_id' => $this->shift->id,
            'check_in' => $dates['monday'].' 08:55:00',
            'check_out' => $dates['monday'].' 17:05:00',
            'working_hours' => 8.17,
            'regular_hours' => 8.00,
            'overtime_hours' => 0.17,
            'status' => 'present',
            'notes' => 'Genuine badge swipe at main office lobby',
        ]);

        // Create leave request covering Monday
        $leave = LeaveRequest::create([
            'employee_id' => $this->employee->id,
            'leave_type_id' => $this->leaveType->id,
            'start_date' => $dates['monday'],
            'end_date' => $dates['monday'],
            'days' => 1,
            'reason' => 'Emergency leave approved after employee worked',
            'status' => 'pending',
        ]);

        $this->actingAs($this->adminUser)->patch(route('admin.leave.updateStatus', $leave), [
            'status' => 'approved',
        ]);

        $genuineAttendance->refresh();

        // The record MUST remain 'present' with its genuine working hours and check-in intact!
        $this->assertEquals('present', $genuineAttendance->status);
        $this->assertEquals(8.17, (float) $genuineAttendance->working_hours);
        $this->assertNotNull($genuineAttendance->check_in);
        $this->assertStringContainsString('[Leave Conflict:', $genuineAttendance->notes);

        $leave->refresh();
        $this->assertStringContainsString('Attendance Conflict', $leave->admin_notes);
    }

    /**
     * Test 10: Duplicate or overlapping leave request is prevented with validation error.
     */
    public function test_duplicate_or_overlapping_leave_request_is_prevented_with_validation_error(): void
    {
        $dates = $this->getUpcomingWorkdays(11);

        // Existing approved leave on Monday - Wednesday
        LeaveRequest::create([
            'employee_id' => $this->employee->id,
            'leave_type_id' => $this->leaveType->id,
            'start_date' => $dates['monday'],
            'end_date' => $dates['wednesday'],
            'days' => 3,
            'reason' => 'Initial approved trip',
            'status' => 'approved',
        ]);

        // Employee attempts to submit overlapping leave on Tuesday
        $response = $this->actingAs($this->employeeUser)->post(route('employee.leave.store'), [
            'leave_type_id' => $this->leaveType->id,
            'start_date' => $dates['tuesday'],
            'end_date' => $dates['tuesday'],
            'reason' => 'Overlapping test attempt',
        ]);

        $response->assertSessionHasErrors('start_date');

        // Admin attempts to submit overlapping leave for same employee
        $adminResponse = $this->actingAs($this->adminUser)->post(route('admin.leave.store'), [
            'employee_id' => $this->employee->id,
            'leave_type_id' => $this->leaveType->id,
            'start_date' => $dates['wednesday'],
            'end_date' => $dates['wednesday'],
            'reason' => 'Admin overlapping attempt',
            'status' => 'pending',
        ]);

        $adminResponse->assertSessionHasErrors('start_date');
    }

    /**
     * Test 11: Weekends (Sat/Sun) are excluded from leave days calculation and not marked as leave attendance.
     */
    public function test_weekends_are_excluded_from_leave_days_and_not_marked_as_leave_attendance(): void
    {
        // Spanning Friday to Monday (Friday + Sat + Sun + Monday = 4 calendar days, but only 2 working days)
        $friday = Carbon::now()->addWeeks(12)->startOfWeek()->addDays(4); // Friday
        $monday = $friday->copy()->addDays(3); // Monday
        $saturday = $friday->copy()->addDay()->toDateString();
        $sunday = $friday->copy()->addDays(2)->toDateString();

        $leave = LeaveRequest::create([
            'employee_id' => $this->employee->id,
            'leave_type_id' => $this->leaveType->id,
            'start_date' => $friday->toDateString(),
            'end_date' => $monday->toDateString(),
            'days' => 2,
            'reason' => 'Long weekend holiday',
            'status' => 'approved',
            'actioned_by' => $this->adminUser->id,
            'actioned_at' => Carbon::now(),
        ]);

        app(LeaveAttendanceSynchronizationService::class)->syncApprovedLeave($leave);

        // Friday and Monday must be leave
        $this->assertEquals('leave', Attendance::where('employee_id', $this->employee->id)
            ->where('attendance_date', $friday->toDateString())
            ->value('status'));

        $this->assertEquals('leave', Attendance::where('employee_id', $this->employee->id)
            ->where('attendance_date', $monday->toDateString())
            ->value('status'));

        // Saturday and Sunday must NOT be marked as leave
        $weekendLeaveCount = Attendance::where('employee_id', $this->employee->id)
            ->whereIn('attendance_date', [$saturday, $sunday])
            ->where('status', 'leave')
            ->count();

        $this->assertEquals(0, $weekendLeaveCount, 'Weekends must never be marked as leave in attendance');
    }

    /**
     * Test 12: Quotas reflect accurately: approved leaves deduct quota, pending leaves do not.
     */
    public function test_approved_leave_updates_employee_used_and_remaining_quota(): void
    {
        $dates = $this->getUpcomingWorkdays(1);

        $initialUsed = $this->employee->used_leave_days;
        $initialRemaining = $this->employee->remaining_leave_days;

        // Pending leave does not deduct quota
        $pendingLeave = LeaveRequest::create([
            'employee_id' => $this->employee->id,
            'leave_type_id' => $this->leaveType->id,
            'start_date' => $dates['monday'],
            'end_date' => $dates['tuesday'],
            'days' => 2,
            'reason' => 'Quota pending check',
            'status' => 'pending',
        ]);

        $this->employee->refresh();
        $this->assertEquals($initialUsed, $this->employee->used_leave_days);
        $this->assertEquals($initialRemaining, $this->employee->remaining_leave_days);

        // When approved, quota is deducted
        $this->actingAs($this->adminUser)->patch(route('admin.leave.updateStatus', $pendingLeave), [
            'status' => 'approved',
        ]);

        $this->employee->refresh();
        $this->assertEquals($initialUsed + 2, $this->employee->used_leave_days);
        $this->assertEquals($initialRemaining - 2, $this->employee->remaining_leave_days);
    }

    /**
     * Test 13: Super Admin summary dashboard is strictly read-only and cannot approve/modify leaves.
     */
    public function test_super_admin_cannot_approve_or_modify_leave_requests_via_read_only_protection(): void
    {
        $dates = $this->getUpcomingWorkdays(14);

        $leave = LeaveRequest::create([
            'employee_id' => $this->employee->id,
            'leave_type_id' => $this->leaveType->id,
            'start_date' => $dates['monday'],
            'end_date' => $dates['tuesday'],
            'days' => 2,
            'reason' => 'Super admin read-only attempt',
            'status' => 'pending',
        ]);

        // Attempting to approve as Super Admin should be rejected with 403 Forbidden
        $response = $this->actingAs($this->superAdminUser)->patch(route('admin.leave.updateStatus', $leave), [
            'status' => 'approved',
        ]);

        $response->assertStatus(403);

        $leave->refresh();
        $this->assertEquals('pending', $leave->status, 'Super admin must not be able to modify leave status');
    }

    /**
     * Test 14: Employee can cancel their own pending leave request, but cannot cancel approved leaves.
     */
    public function test_employee_can_cancel_own_pending_leave_request(): void
    {
        $dates = $this->getUpcomingWorkdays(15);

        $pendingLeave = LeaveRequest::create([
            'employee_id' => $this->employee->id,
            'leave_type_id' => $this->leaveType->id,
            'start_date' => $dates['monday'],
            'end_date' => $dates['tuesday'],
            'days' => 2,
            'reason' => 'Pending leave to cancel',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->employeeUser)->delete(route('employee.leave.destroy', $pendingLeave));
        $response->assertRedirect(route('employee.leave.index'));
        $this->assertDatabaseMissing('leave_requests', ['id' => $pendingLeave->id]);

        // If leave was approved, employee cannot delete it directly
        $approvedLeave = LeaveRequest::create([
            'employee_id' => $this->employee->id,
            'leave_type_id' => $this->leaveType->id,
            'start_date' => $dates['wednesday'],
            'end_date' => $dates['wednesday'],
            'days' => 1,
            'reason' => 'Approved leave protected',
            'status' => 'approved',
        ]);

        $failResponse = $this->actingAs($this->employeeUser)->delete(route('employee.leave.destroy', $approvedLeave));
        $failResponse->assertSessionHasErrors('leave');
        $this->assertDatabaseHas('leave_requests', ['id' => $approvedLeave->id]);
    }
}
