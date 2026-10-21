<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Shift;
use App\Models\User;
use App\Services\WorkTimeClassificationService;
use Carbon\Carbon;
use Tests\TestCase;

class LateArrivalReasonTrackingTest extends TestCase
{
    protected function tearDown(): void
    {
        // Clean up test records created for 2026-10-15, 2026-10-16, 2026-10-17
        Attendance::whereIn('attendance_date', ['2026-10-15', '2026-10-16', '2026-10-17'])->delete();
        parent::tearDown();
    }

    /**
     * Test 1: Predefined reasons list and review statuses are correctly defined.
     */
    public function test_predefined_reasons_and_review_statuses_constants(): void
    {
        $expectedReasons = [
            'Traffic congestion',
            'Public transport delay',
            'Weather conditions',
            'Personal emergency',
            'Medical appointment or health-related reason',
            'Family emergency',
            'Work-related assignment',
            'Other',
        ];

        $this->assertEquals($expectedReasons, Attendance::PREDEFINED_LATE_REASONS);
        $this->assertArrayHasKey('pending_review', Attendance::LATE_REVIEW_STATUSES);
        $this->assertArrayHasKey('reviewed', Attendance::LATE_REVIEW_STATUSES);
        $this->assertArrayHasKey('follow_up_required', Attendance::LATE_REVIEW_STATUSES);
    }

    /**
     * Test 2: Late attendance creation requires late_reason when arrival exceeds 9:00 AM.
     */
    public function test_late_attendance_requires_late_reason_when_creating_record(): void
    {
        $admin = User::where('role', 'admin')->first();
        $employee = Employee::first();
        $dayShift = Shift::where('type', 'day')->first();

        // 1. Omit late_reason on late check-in (09:45 AM) -> validation error
        $response = $this->actingAs($admin)->post('/admin/attendance', [
            'employee_id' => $employee->id,
            'shift_id' => $dayShift->id,
            'attendance_date' => '2026-10-15',
            'check_in' => '2026-10-15T09:45',
            'check_out' => '2026-10-15T17:00',
        ]);

        $response->assertSessionHasErrors(['late_reason']);

        // 2. Select 'Other' without additional notes -> validation error
        $responseOther = $this->actingAs($admin)->post('/admin/attendance', [
            'employee_id' => $employee->id,
            'shift_id' => $dayShift->id,
            'attendance_date' => '2026-10-15',
            'check_in' => '2026-10-15T09:45',
            'check_out' => '2026-10-15T17:00',
            'late_reason' => 'Other',
            'late_reason_notes' => '',
        ]);

        $responseOther->assertSessionHasErrors(['late_reason_notes']);

        // 3. Valid predefined reason -> succeeds
        $responseValid = $this->actingAs($admin)->post('/admin/attendance', [
            'employee_id' => $employee->id,
            'shift_id' => $dayShift->id,
            'attendance_date' => '2026-10-15',
            'check_in' => '2026-10-15T09:45',
            'check_out' => '2026-10-15T17:00',
            'late_reason' => 'Traffic congestion',
            'late_reason_notes' => 'Heavy rain and road blockage',
        ]);

        $responseValid->assertSessionHas('success');

        $record = Attendance::where('employee_id', $employee->id)
            ->where('attendance_date', '2026-10-15')
            ->first();

        $this->assertNotNull($record);
        $this->assertEquals('late', $record->status);
        $this->assertEquals(45, $record->late_minutes);
        $this->assertEquals('Traffic congestion', $record->late_reason);
        $this->assertEquals('Heavy rain and road blockage', $record->late_reason_notes);
        $this->assertEquals($admin->id, $record->late_reason_recorded_by);
        $this->assertNotNull($record->late_reason_recorded_at);

        // Verify audit history was created
        $this->assertDatabaseHas('late_arrival_histories', [
            'attendance_id' => $record->id,
            'action' => 'initial_reason_recorded',
            'changed_by' => $admin->id,
        ]);
    }

    /**
     * Test 3: On-time employee is not required to enter a late reason.
     */
    public function test_ontime_attendance_does_not_require_late_reason(): void
    {
        $admin = User::where('role', 'admin')->first();
        $employee = Employee::first();
        $dayShift = Shift::where('type', 'day')->first();

        // Check-in at 08:50 AM without late_reason
        $response = $this->actingAs($admin)->post('/admin/attendance', [
            'employee_id' => $employee->id,
            'shift_id' => $dayShift->id,
            'attendance_date' => '2026-10-16',
            'check_in' => '2026-10-16T08:50',
            'check_out' => '2026-10-16T17:00',
        ]);

        $response->assertSessionHas('success');

        $record = Attendance::where('employee_id', $employee->id)
            ->where('attendance_date', '2026-10-16')
            ->first();

        $this->assertNotNull($record);
        $this->assertEquals('present', $record->status);
        $this->assertEquals(0, $record->late_minutes);
        $this->assertNull($record->late_reason);
    }

    /**
     * Test 4: Correcting arrival time so employee is no longer Late preserves existing reason and creates audit record.
     */
    public function test_correcting_arrival_time_preserves_reason_and_creates_audit_history(): void
    {
        $admin = User::where('role', 'admin')->first();
        $employee = Employee::first();
        $dayShift = Shift::where('type', 'day')->first();

        // Create initial late record
        $this->actingAs($admin)->post('/admin/attendance', [
            'employee_id' => $employee->id,
            'shift_id' => $dayShift->id,
            'attendance_date' => '2026-10-15',
            'check_in' => '2026-10-15T09:40',
            'check_out' => '2026-10-15T17:00',
            'late_reason' => 'Public transport delay',
            'late_reason_notes' => 'Train stopped on tracks',
        ]);

        $attendance = Attendance::where('employee_id', $employee->id)
            ->where('attendance_date', '2026-10-15')
            ->firstOrFail();

        $this->assertEquals('late', $attendance->status);
        $this->assertEquals('Public transport delay', $attendance->late_reason);

        // Now correct the check-in time to 08:55 AM (no longer late)
        $updateResponse = $this->actingAs($admin)->put("/admin/attendance/{$attendance->id}", [
            'shift_id' => $dayShift->id,
            'status' => 'present',
            'check_in' => '2026-10-15T08:55',
            'check_out' => '2026-10-15T17:00',
        ]);

        $updateResponse->assertSessionHas('success');

        $fresh = $attendance->fresh();
        $this->assertEquals('present', $fresh->status);
        $this->assertEquals(0, $fresh->late_minutes);
        // Reason MUST be preserved per requirement
        $this->assertEquals('Public transport delay', $fresh->late_reason);
        $this->assertEquals('Train stopped on tracks', $fresh->late_reason_notes);

        // Verify audit history includes 'arrival_corrected'
        $this->assertDatabaseHas('late_arrival_histories', [
            'attendance_id' => $fresh->id,
            'action' => 'arrival_corrected',
            'changed_by' => $admin->id,
        ]);
    }

    /**
     * Test 5: Admin can review and update late reason and review status.
     */
    public function test_admin_can_update_late_reason_and_review_status(): void
    {
        $admin = User::where('role', 'admin')->first();
        $employee = Employee::first();
        $dayShift = Shift::where('type', 'day')->first();

        // Create late record
        $attendance = Attendance::create([
            'employee_id' => $employee->id,
            'shift_id' => $dayShift->id,
            'attendance_date' => '2026-10-15',
            'check_in' => '2026-10-15 09:30:00',
            'check_out' => '2026-10-15 17:00:00',
            'status' => 'late',
            'late_minutes' => 30,
            'late_reason' => 'Traffic congestion',
            'late_review_status' => 'pending_review',
        ]);

        // Admin updates reason and marks as reviewed
        $response = $this->actingAs($admin)->post("/admin/attendance/{$attendance->id}/late-reason", [
            'late_reason' => 'Weather conditions',
            'late_reason_notes' => 'Flash flood on highway verified',
            'late_review_status' => 'reviewed',
            'late_review_notes' => 'Approved weather exception',
        ]);

        $response->assertSessionHas('success');

        $fresh = $attendance->fresh();
        $this->assertEquals('Weather conditions', $fresh->late_reason);
        $this->assertEquals('Flash flood on highway verified', $fresh->late_reason_notes);
        $this->assertEquals('reviewed', $fresh->late_review_status);
        $this->assertEquals('Approved weather exception', $fresh->late_review_notes);
        $this->assertEquals($admin->id, $fresh->late_reviewed_by);
        $this->assertNotNull($fresh->late_reviewed_at);

        // Lateness status must NOT automatically excuse or alter attendance status
        $this->assertEquals('late', $fresh->status);
        $this->assertEquals(30, $fresh->late_minutes);
    }

    /**
     * Test 6: Employee can record late arrival reason for their own late shift.
     */
    public function test_employee_can_submit_late_reason_for_own_record(): void
    {
        $employeeUser = User::where('role', 'employee')->first();
        $employee = $employeeUser->employee;
        $dayShift = Shift::where('type', 'day')->first();

        $attendance = Attendance::create([
            'employee_id' => $employee->id,
            'shift_id' => $dayShift->id,
            'attendance_date' => '2026-10-15',
            'check_in' => '2026-10-15 09:40:00',
            'check_out' => '2026-10-15 17:00:00',
            'status' => 'late',
            'late_minutes' => 40,
        ]);

        $response = $this->actingAs($employeeUser)->post("/employee/attendance/{$attendance->id}/late-reason", [
            'late_reason' => 'Medical appointment or health-related reason',
            'late_reason_notes' => 'Morning consultation',
        ]);

        $response->assertSessionHas('success');

        $fresh = $attendance->fresh();
        $this->assertEquals('Medical appointment or health-related reason', $fresh->late_reason);
        $this->assertEquals('Morning consultation', $fresh->late_reason_notes);
        $this->assertEquals('pending_review', $fresh->late_review_status);
        $this->assertEquals($employeeUser->id, $fresh->late_reason_recorded_by);
        $this->assertNotNull($fresh->late_reason_recorded_at);

        $this->assertDatabaseHas('late_arrival_histories', [
            'attendance_id' => $attendance->id,
            'action' => 'employee_submitted_reason',
            'changed_by' => $employeeUser->id,
        ]);
    }

    /**
     * Test 7: Employee CANNOT record late reason for another employee's record (403 Forbidden).
     */
    public function test_employee_cannot_submit_late_reason_for_another_employee(): void
    {
        $employeeUser = User::where('role', 'employee')->first();
        $otherEmployee = Employee::where('id', '!=', $employeeUser->employee->id)->first();
        $dayShift = Shift::where('type', 'day')->first();

        $attendance = Attendance::create([
            'employee_id' => $otherEmployee->id,
            'shift_id' => $dayShift->id,
            'attendance_date' => '2026-10-15',
            'check_in' => '2026-10-15 09:40:00',
            'check_out' => '2026-10-15 17:00:00',
            'status' => 'late',
            'late_minutes' => 40,
        ]);

        $response = $this->actingAs($employeeUser)->post("/employee/attendance/{$attendance->id}/late-reason", [
            'late_reason' => 'Personal emergency',
        ]);

        $response->assertStatus(403);
    }

    /**
     * Test 8: Staff cannot mutate late reasons (403 Forbidden).
     */
    public function test_staff_cannot_mutate_late_reasons(): void
    {
        $staff = User::where('role', 'staff')->first();
        $employee = Employee::first();
        $dayShift = Shift::where('type', 'day')->first();

        $attendance = Attendance::create([
            'employee_id' => $employee->id,
            'shift_id' => $dayShift->id,
            'attendance_date' => '2026-10-15',
            'check_in' => '2026-10-15 09:30:00',
            'check_out' => '2026-10-15 17:00:00',
            'status' => 'late',
            'late_minutes' => 30,
        ]);

        $response = $this->actingAs($staff)->post("/admin/attendance/{$attendance->id}/late-reason", [
            'late_reason' => 'Traffic congestion',
        ]);

        $response->assertStatus(403);
    }

    /**
     * Test 9: Monthly Work Summary includes late reasons integration and retains accurate counts.
     */
    public function test_monthly_work_summary_integration(): void
    {
        $admin = User::where('role', 'admin')->first();
        $employee = Employee::first();
        $dayShift = Shift::where('type', 'day')->first();

        // Create late record with reason
        Attendance::create([
            'employee_id' => $employee->id,
            'shift_id' => $dayShift->id,
            'attendance_date' => '2026-10-15',
            'check_in' => '2026-10-15 09:45:00',
            'check_out' => '2026-10-15 17:00:00',
            'status' => 'late',
            'late_minutes' => 45,
            'late_reason' => 'Public transport delay',
            'late_reason_notes' => 'Bus breakdown on Route 100',
            'late_review_status' => 'pending_review',
        ]);

        // Check service output
        $service = app(WorkTimeClassificationService::class);
        $summary = $service->getWorkforceSummaryForDateRange(
            Carbon::parse('2026-10-01'),
            Carbon::parse('2026-10-31')
        );

        $this->assertArrayHasKey('allLateRecords', $summary);
        $this->assertNotEmpty($summary['allLateRecords']);

        $lateRecord = collect($summary['allLateRecords'])->firstWhere('date', '2026-10-15');
        $this->assertNotNull($lateRecord);
        $this->assertEquals('Public transport delay', $lateRecord['late_reason']);
        $this->assertEquals(45, $lateRecord['late_minutes']);

        // Check view response renders
        $response = $this->actingAs($admin)->get('/admin/reports/monthly?month=2026-10');
        $response->assertStatus(200);
        $response->assertSee('View Reasons');
        $response->assertSee('Late Arrival Reasons');
        $response->assertSee('Public transport delay');
    }

    /**
     * Test 10: Employees can submit late reasons only for their own eligible late records.
     */
    public function test_employee_can_submit_reason_only_for_own_late_record(): void
    {
        $employeeUsers = User::where('role', 'employee')->whereHas('employee')->take(2)->get();
        $user1 = $employeeUsers[0];
        $user2 = $employeeUsers[1];
        $emp1 = $user1->employee;
        $dayShift = Shift::where('type', 'day')->first();

        // Late attendance for employee 1
        $attendance = Attendance::create([
            'employee_id' => $emp1->id,
            'shift_id' => $dayShift->id,
            'attendance_date' => '2026-10-15',
            'check_in' => '2026-10-15 09:40:00',
            'check_out' => '2026-10-15 17:00:00',
            'status' => 'late',
            'late_minutes' => 40,
        ]);

        // 1. Employee 2 tries to submit for Employee 1's record -> 403 Forbidden
        $responseForbidden = $this->actingAs($user2)->post("/employee/attendance/{$attendance->id}/late-reason", [
            'late_reason' => 'Traffic congestion',
        ]);
        $responseForbidden->assertStatus(403);

        // 2. Employee 1 submits their own reason -> success
        $responseSuccess = $this->actingAs($user1)->post("/employee/attendance/{$attendance->id}/late-reason", [
            'late_reason' => 'Weather conditions',
            'late_reason_notes' => 'Heavy monsoon rain and flooding',
        ]);
        $responseSuccess->assertSessionHas('success');

        $attendance->refresh();
        $this->assertEquals('Weather conditions', $attendance->late_reason);
        $this->assertEquals('Heavy monsoon rain and flooding', $attendance->late_reason_notes);
        $this->assertEquals($user1->id, $attendance->late_reason_recorded_by);
        $this->assertEquals('pending_review', $attendance->late_review_status);

        // 3. Prevent duplicate creation: Editing existing submission updates the same attendance record
        $responseEdit = $this->actingAs($user1)->post("/employee/attendance/{$attendance->id}/late-reason", [
            'late_reason' => 'Public transport delay',
            'late_reason_notes' => 'Train derailed on coastal line',
        ]);
        $responseEdit->assertSessionHas('success');

        $attendance->refresh();
        $this->assertEquals('Public transport delay', $attendance->late_reason);
        $this->assertEquals('Train derailed on coastal line', $attendance->late_reason_notes);

        // Confirm only 1 attendance record exists
        $this->assertEquals(1, Attendance::where('employee_id', $emp1->id)->where('attendance_date', '2026-10-15')->count());
    }

    /**
     * Test 11: Admin and authorized Staff can perform review actions and add review comments.
     */
    public function test_admin_and_authorized_staff_can_review_reasons_and_add_comments(): void
    {
        $admin = User::where('role', 'admin')->first();
        $staff = User::where('role', 'staff')->first();
        $emp = Employee::first();
        $dayShift = Shift::where('type', 'day')->first();

        $attendance = Attendance::create([
            'employee_id' => $emp->id,
            'shift_id' => $dayShift->id,
            'attendance_date' => '2026-10-15',
            'check_in' => '2026-10-15 09:35:00',
            'check_out' => '2026-10-15 17:00:00',
            'status' => 'late',
            'late_minutes' => 35,
            'late_reason' => 'Traffic congestion',
            'late_reason_notes' => 'Accident on main road',
            'late_review_status' => 'pending_review',
        ]);

        // 1. Staff requests further explanation (Follow-up Required)
        $responseStaff = $this->actingAs($staff)->post("/attendance/{$attendance->id}/review-late-reason", [
            'late_review_status' => 'follow_up_required',
            'late_review_notes' => 'Please provide police traffic notice or receipt.',
        ]);
        $responseStaff->assertSessionHas('success');

        $attendance->refresh();
        $this->assertEquals('follow_up_required', $attendance->late_review_status);
        $this->assertEquals('Please provide police traffic notice or receipt.', $attendance->late_review_notes);
        $this->assertEquals($staff->id, $attendance->late_reviewed_by);

        // 2. Admin marks as Reviewed with final comment
        $responseAdmin = $this->actingAs($admin)->post("/attendance/{$attendance->id}/review-late-reason", [
            'late_review_status' => 'reviewed',
            'late_review_notes' => 'Notice verified by HR.',
        ]);
        $responseAdmin->assertSessionHas('success');

        $attendance->refresh();
        $this->assertEquals('reviewed', $attendance->late_review_status);
        $this->assertEquals('Notice verified by HR.', $attendance->late_review_notes);
        $this->assertEquals($admin->id, $attendance->late_reviewed_by);

        // Verify audit logs were created for both reviews
        $this->assertDatabaseHas('late_arrival_histories', [
            'attendance_id' => $attendance->id,
            'action' => 'review_status_updated',
            'changed_by' => $staff->id,
        ]);
        $this->assertDatabaseHas('late_arrival_histories', [
            'attendance_id' => $attendance->id,
            'action' => 'review_status_updated',
            'changed_by' => $admin->id,
        ]);
    }

    /**
     * Test 12: Employees cannot review their own submissions or change review status.
     */
    public function test_employee_cannot_review_late_reasons_or_change_review_status(): void
    {
        $employeeUser = User::where('role', 'employee')->first();
        $emp = $employeeUser->employee;
        $dayShift = Shift::where('type', 'day')->first();

        $attendance = Attendance::create([
            'employee_id' => $emp->id,
            'shift_id' => $dayShift->id,
            'attendance_date' => '2026-10-15',
            'check_in' => '2026-10-15 09:30:00',
            'check_out' => '2026-10-15 17:00:00',
            'status' => 'late',
            'late_minutes' => 30,
            'late_reason' => 'Personal emergency',
            'late_review_status' => 'pending_review',
        ]);

        $response = $this->actingAs($employeeUser)->post("/attendance/{$attendance->id}/review-late-reason", [
            'late_review_status' => 'reviewed',
            'late_review_notes' => 'Self-approved',
        ]);

        $response->assertStatus(403);
        $attendance->refresh();
        $this->assertEquals('pending_review', $attendance->late_review_status);
    }

    /**
     * Test 13: Reviewing reasons does not change attendance status, late duration, or percentage.
     */
    public function test_reviewing_reasons_preserves_attendance_status_and_late_minutes(): void
    {
        $admin = User::where('role', 'admin')->first();
        $emp = Employee::first();
        $dayShift = Shift::where('type', 'day')->first();

        $attendance = Attendance::create([
            'employee_id' => $emp->id,
            'shift_id' => $dayShift->id,
            'attendance_date' => '2026-10-15',
            'check_in' => '2026-10-15 09:50:00',
            'check_out' => '2026-10-15 17:00:00',
            'status' => 'late',
            'late_minutes' => 50,
            'late_reason' => 'Traffic congestion',
            'late_review_status' => 'pending_review',
        ]);

        // Review the reason
        $this->actingAs($admin)->post("/attendance/{$attendance->id}/review-late-reason", [
            'late_review_status' => 'reviewed',
            'late_review_notes' => 'Excused for records but lateness logged.',
        ]);

        $attendance->refresh();
        $this->assertEquals('late', $attendance->status);
        $this->assertEquals(50, $attendance->late_minutes);

        // Check service calculations
        $service = app(WorkTimeClassificationService::class);
        $summary = $service->getMonthlySummaryForEmployee($emp, '2026-10');
        $this->assertGreaterThanOrEqual(1, $summary['days_late']);
    }

    /**
     * Test 14: CSV exports include late arrival reasons and review statuses.
     */
    public function test_csv_exports_include_late_reasons_and_review_details(): void
    {
        $admin = User::where('role', 'admin')->first();
        $emp = Employee::first();
        $dayShift = Shift::where('type', 'day')->first();

        Attendance::create([
            'employee_id' => $emp->id,
            'shift_id' => $dayShift->id,
            'attendance_date' => '2026-10-15',
            'check_in' => '2026-10-15 09:45:00',
            'check_out' => '2026-10-15 17:00:00',
            'status' => 'late',
            'late_minutes' => 45,
            'late_reason' => 'Family emergency',
            'late_reason_notes' => 'Child doctor visit',
            'late_review_status' => 'reviewed',
            'late_reviewed_by' => $admin->id,
            'late_review_notes' => 'Medical certificate verified',
            'late_reviewed_at' => Carbon::now(),
        ]);

        // 1. Export type=late
        $responseLate = $this->actingAs($admin)->get('/admin/reports/export?type=late&start_date=2026-10-15&end_date=2026-10-15');
        $responseLate->assertStatus(200);
        $contentLate = $responseLate->streamedContent();

        $this->assertStringContainsString('Late Reason', $contentLate);
        $this->assertStringContainsString('Review Status', $contentLate);
        $this->assertStringContainsString('Reviewed By', $contentLate);
        $this->assertStringContainsString('Review Comments', $contentLate);
        $this->assertStringContainsString('Family emergency', $contentLate);
        $this->assertStringContainsString('Medical certificate verified', $contentLate);

        // 2. Export type=attendance
        $responseAtt = $this->actingAs($admin)->get('/admin/reports/export?type=attendance&start_date=2026-10-15&end_date=2026-10-15');
        $responseAtt->assertStatus(200);
        $contentAtt = $responseAtt->streamedContent();

        $this->assertStringContainsString('Late Reason', $contentAtt);
        $this->assertStringContainsString('Review Status', $contentAtt);
        $this->assertStringContainsString('Family emergency', $contentAtt);
    }
}
