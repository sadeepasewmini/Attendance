<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Shift;
use App\Models\User;
use App\Services\WorkTimeClassificationService;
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
     * Test 1: Predefined reasons list matches the required categories exactly.
     */
    public function test_predefined_reasons_constants(): void
    {
        $expectedReasons = [
            'Traffic Congestion',
            'Public Transport Delay',
            'Weather Conditions',
            'Personal Emergency',
            'Family Emergency',
            'Work-Related Assignment',
            'Other',
        ];

        $this->assertEquals($expectedReasons, Attendance::PREDEFINED_LATE_REASONS);
    }

    /**
     * Test 2: Employee can enter a late arrival reason for their own late attendance record.
     */
    public function test_employee_can_submit_late_reason_for_own_record(): void
    {
        $employeeUser = User::where('role', 'employee')->whereHas('employee')->firstOrFail();
        $employee = $employeeUser->employee;
        $dayShift = Shift::where('type', 'day')->first();

        $attendance = Attendance::create([
            'employee_id' => $employee->id,
            'shift_id' => $dayShift->id,
            'attendance_date' => '2026-10-15',
            'check_in' => '2026-10-15 09:35:00',
            'check_out' => '2026-10-15 17:00:00',
            'status' => 'late',
            'late_minutes' => 35,
        ]);

        $response = $this->actingAs($employeeUser)->post("/employee/attendance/{$attendance->id}/late-reason", [
            'late_reason' => 'Traffic Congestion',
            'late_reason_notes' => 'Heavy traffic on Expressway due to morning road construction',
        ]);

        $response->assertSessionHas('success');

        $fresh = $attendance->fresh();
        $this->assertEquals('Traffic Congestion', $fresh->late_reason);
        $this->assertEquals('Heavy traffic on Expressway due to morning road construction', $fresh->late_reason_notes);
        $this->assertEquals($employeeUser->id, $fresh->late_reason_recorded_by);
        $this->assertNotNull($fresh->late_reason_recorded_at);

        // Attendance calculations remain unchanged (not excused)
        $this->assertEquals('late', $fresh->status);
        $this->assertEquals(35, $fresh->late_minutes);

        // Audit log created
        $this->assertDatabaseHas('late_arrival_histories', [
            'attendance_id' => $attendance->id,
            'action' => 'employee_submitted_reason',
            'changed_by' => $employeeUser->id,
        ]);
    }

    /**
     * Test 3: If 'Other' is selected, an explanation is required.
     */
    public function test_other_reason_requires_explanation(): void
    {
        $employeeUser = User::where('role', 'employee')->whereHas('employee')->firstOrFail();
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

        // 1. Submit 'Other' without explanation or notes -> fails validation
        $responseFail = $this->actingAs($employeeUser)->post("/employee/attendance/{$attendance->id}/late-reason", [
            'late_reason' => 'Other',
            'late_reason_other_explanation' => '',
            'late_reason_notes' => '',
        ]);
        $responseFail->assertSessionHasErrors(['late_reason_other_explanation']);

        // 2. Submit 'Other' with required explanation field -> succeeds
        $responseSuccess = $this->actingAs($employeeUser)->post("/employee/attendance/{$attendance->id}/late-reason", [
            'late_reason' => 'Other',
            'late_reason_other_explanation' => 'Car battery died before leaving home',
            'late_reason_notes' => 'Mechanic jump-started the vehicle',
        ]);
        $responseSuccess->assertSessionHas('success');

        $fresh = $attendance->fresh();
        $this->assertEquals('Other', $fresh->late_reason);
        $this->assertStringContainsString('Car battery died before leaving home', $fresh->late_reason_notes);
    }

    /**
     * Test 4: Employees can edit their own late arrival reason without creating duplicate records.
     */
    public function test_employee_can_edit_own_late_reason_preventing_duplicates(): void
    {
        $employeeUser = User::where('role', 'employee')->whereHas('employee')->firstOrFail();
        $employee = $employeeUser->employee;
        $dayShift = Shift::where('type', 'day')->first();

        $attendance = Attendance::create([
            'employee_id' => $employee->id,
            'shift_id' => $dayShift->id,
            'attendance_date' => '2026-10-15',
            'check_in' => '2026-10-15 09:50:00',
            'check_out' => '2026-10-15 17:00:00',
            'status' => 'late',
            'late_minutes' => 50,
            'late_reason' => 'Public Transport Delay',
            'late_reason_notes' => 'Train delay',
        ]);

        // Edit the reason
        $response = $this->actingAs($employeeUser)->post("/employee/attendance/{$attendance->id}/late-reason", [
            'late_reason' => 'Weather Conditions',
            'late_reason_notes' => 'Heavy torrential rain and street flooding',
        ]);

        $response->assertSessionHas('success');

        $fresh = $attendance->fresh();
        $this->assertEquals('Weather Conditions', $fresh->late_reason);
        $this->assertEquals('Heavy torrential rain and street flooding', $fresh->late_reason_notes);

        // Ensure only 1 attendance record exists (no duplicate created)
        $this->assertEquals(1, Attendance::where('employee_id', $employee->id)->where('attendance_date', '2026-10-15')->count());

        // Audit log captures the edit action
        $this->assertDatabaseHas('late_arrival_histories', [
            'attendance_id' => $attendance->id,
            'action' => 'employee_updated_reason',
            'changed_by' => $employeeUser->id,
        ]);
    }

    /**
     * Test 5: Employees cannot submit or edit late reasons for another employee (403 Forbidden).
     */
    public function test_employee_cannot_submit_or_edit_reason_for_another_employee(): void
    {
        $users = User::where('role', 'employee')->whereHas('employee')->take(2)->get();
        $this->assertCount(2, $users);
        $user1 = $users[0];
        $user2 = $users[1];
        $dayShift = Shift::where('type', 'day')->first();

        $attendance = Attendance::create([
            'employee_id' => $user1->employee->id,
            'shift_id' => $dayShift->id,
            'attendance_date' => '2026-10-15',
            'check_in' => '2026-10-15 09:30:00',
            'check_out' => '2026-10-15 17:00:00',
            'status' => 'late',
            'late_minutes' => 30,
        ]);

        // User 2 tries to submit for User 1's record -> 403 Forbidden
        $response = $this->actingAs($user2)->post("/employee/attendance/{$attendance->id}/late-reason", [
            'late_reason' => 'Traffic Congestion',
        ]);

        $response->assertStatus(403);
    }

    /**
     * Test 6: On-time arrivals do not accept late reasons.
     */
    public function test_ontime_attendance_rejects_late_reason(): void
    {
        $employeeUser = User::where('role', 'employee')->whereHas('employee')->firstOrFail();
        $employee = $employeeUser->employee;
        $dayShift = Shift::where('type', 'day')->first();

        $attendance = Attendance::create([
            'employee_id' => $employee->id,
            'shift_id' => $dayShift->id,
            'attendance_date' => '2026-10-16',
            'check_in' => '2026-10-16 08:45:00',
            'check_out' => '2026-10-16 17:00:00',
            'status' => 'present',
            'late_minutes' => 0,
        ]);

        $response = $this->actingAs($employeeUser)->post("/employee/attendance/{$attendance->id}/late-reason", [
            'late_reason' => 'Traffic Congestion',
        ]);

        $response->assertSessionHas('error');
        $this->assertNull($attendance->fresh()->late_reason);
    }

    /**
     * Test 7: No approval or review workflow exists (review route is completely removed).
     */
    public function test_no_admin_staff_review_route_exists(): void
    {
        $admin = User::where('role', 'admin')->first();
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
            'late_reason' => 'Personal Emergency',
        ]);

        // Attempting to hit the removed review route returns 404
        $response = $this->actingAs($admin)->post("/attendance/{$attendance->id}/review-late-reason", [
            'late_review_status' => 'reviewed',
        ]);

        $response->assertStatus(404);
    }

    /**
     * Test 8: Submitting and editing reasons leaves Late Days and hours calculations unchanged.
     */
    public function test_late_days_and_work_hours_calculations_remain_unchanged(): void
    {
        $employeeUser = User::where('role', 'employee')->whereHas('employee')->firstOrFail();
        $employee = $employeeUser->employee;
        $dayShift = Shift::where('type', 'day')->first();

        $attendance = Attendance::create([
            'employee_id' => $employee->id,
            'shift_id' => $dayShift->id,
            'attendance_date' => '2026-10-15',
            'check_in' => '2026-10-15 09:45:00',
            'check_out' => '2026-10-15 17:00:00',
            'working_hours' => 7.25,
            'regular_hours' => 7.25,
            'status' => 'late',
            'late_minutes' => 45,
        ]);

        $service = app(WorkTimeClassificationService::class);
        $beforeSummary = $service->getMonthlySummaryForEmployee($employee, '2026-10');

        // Submit reason
        $this->actingAs($employeeUser)->post("/employee/attendance/{$attendance->id}/late-reason", [
            'late_reason' => 'Family Emergency',
            'late_reason_notes' => 'Urgent family assistance required',
        ]);

        $afterSummary = $service->getMonthlySummaryForEmployee($employee, '2026-10');

        $this->assertEquals($beforeSummary['days_late'], $afterSummary['days_late']);
        $this->assertEquals($beforeSummary['total_hours'], $afterSummary['total_hours']);
        $this->assertEquals($beforeSummary['regular_office_hours'], $afterSummary['regular_office_hours']);
        $this->assertEquals($beforeSummary['attendance_percentage'], $afterSummary['attendance_percentage']);
    }

    /**
     * Test 9: Monthly summary report integrates late reasons and allows viewing reasons without review actions.
     */
    public function test_monthly_work_summary_integration_view_reasons_without_review_action(): void
    {
        $admin = User::where('role', 'admin')->first();
        $employeeUser = User::where('role', 'employee')->whereHas('employee')->firstOrFail();
        $employee = $employeeUser->employee;
        $dayShift = Shift::where('type', 'day')->first();

        Attendance::create([
            'employee_id' => $employee->id,
            'shift_id' => $dayShift->id,
            'attendance_date' => '2026-10-15',
            'check_in' => '2026-10-15 09:45:00',
            'check_out' => '2026-10-15 17:00:00',
            'status' => 'late',
            'late_minutes' => 45,
            'late_reason' => 'Work-Related Assignment',
            'late_reason_notes' => 'Early client site inspection in town',
        ]);

        // 1. Employee Monthly Work Summary shows View Reason action
        $empResponse = $this->actingAs($employeeUser)->get(route('employee.attendance.monthlySummary', ['month' => '2026-10']));
        $empResponse->assertStatus(200);
        $empResponse->assertSee('Work-Related Assignment');
        $empResponse->assertSee('View Reason');
        $empResponse->assertDontSee('Review Determination');

        // 2. Admin Monthly Work Summary shows View Reasons
        $adminResponse = $this->actingAs($admin)->get(route('admin.reports.monthly', ['month' => '2026-10']));
        $adminResponse->assertStatus(200);
        $adminResponse->assertSee('View Reasons');
        $adminResponse->assertSee('Late Arrival Reasons Ledger');
        $adminResponse->assertSee('Work-Related Assignment');
        // No review action button in the modal
        $adminResponse->assertDontSee('Save Determination');
    }

    /**
     * Test 10: Admin cannot enter reasons on behalf of employees (403 Forbidden).
     */
    public function test_admin_cannot_submit_late_reason_on_behalf_of_employee(): void
    {
        $admin = User::where('role', 'admin')->first();
        $employee = Employee::first();
        $dayShift = Shift::where('type', 'day')->first();

        $attendance = Attendance::create([
            'employee_id' => $employee->id,
            'shift_id' => $dayShift->id,
            'attendance_date' => '2026-10-17',
            'check_in' => '2026-10-17 09:30:00',
            'check_out' => '2026-10-17 17:00:00',
            'status' => 'late',
            'late_minutes' => 30,
        ]);

        $response = $this->actingAs($admin)->post("/employee/attendance/{$attendance->id}/late-reason", [
            'late_reason' => 'Traffic Congestion',
        ]);

        $response->assertStatus(403);
        $this->assertNull($attendance->fresh()->late_reason);
    }

    /**
     * Test 11: Admin attendance edit page renders cleanly without 500 Array to string conversion.
     */
    public function test_admin_attendance_edit_page_renders_cleanly(): void
    {
        $admin = User::where('role', 'admin')->first();
        $employee = Employee::first();
        $dayShift = Shift::where('type', 'day')->first();

        $attendance = Attendance::create([
            'employee_id' => $employee->id,
            'shift_id' => $dayShift->id,
            'attendance_date' => '2026-10-17',
            'check_in' => '2026-10-17 09:47:00',
            'check_out' => '2026-10-17 17:00:00',
            'status' => 'late',
            'late_minutes' => 47,
            'late_reason' => 'Personal Emergency',
            'late_review_status' => 'pending_review',
        ]);

        $response = $this->actingAs($admin)->get("/admin/attendance/{$attendance->id}/edit");
        $response->assertStatus(200);
        $response->assertSee('Personal Emergency');
        $response->assertSee('Late Arrival Reason');
        $response->assertDontSee('Array to string conversion');
    }

    /**
     * Test 12: Employee attendance history index page renders cleanly and supports filtering.
     */
    public function test_employee_can_access_attendance_history_index_page_and_apply_filters(): void
    {
        $employeeUser = User::where('role', 'employee')->whereHas('employee')->firstOrFail();

        $response = $this->actingAs($employeeUser)->get(route('employee.attendance.index'));
        $response->assertStatus(200);
        $response->assertSee('Personal Attendance Log');
        $response->assertSee('Attendance Shift Ledger');
        $response->assertSee('Days Present');
        $response->assertSee('Days Late');

        // Test with status filter
        $filterResponse = $this->actingAs($employeeUser)->get(route('employee.attendance.index', [
            'status' => 'present',
        ]));
        $filterResponse->assertStatus(200);
    }
}
