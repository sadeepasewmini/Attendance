<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\LateArrivalRequest;
use App\Models\Shift;
use App\Models\SystemNotification;
use App\Models\User;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdvanceLateArrivalRequestTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_advance_late_arrival_workflow_and_attendance_preservation(): void
    {
        Storage::fake('local');

        $employeeUser = User::where('role', 'employee')->whereHas('employee')->firstOrFail();
        $employee = $employeeUser->employee;
        $admin = User::where('role', 'admin')->where('is_super_admin', false)->firstOrFail();
        $shift = Shift::where('type', 'day')->first() ?? Shift::firstOrFail();

        // 1. Freeze time before 09:00 AM on a Monday (2027-08-02)
        Carbon::setTestNow(Carbon::parse('2027-08-02 08:15:00'));
        $targetDate = '2027-08-02';

        Attendance::where('employee_id', $employee->id)->whereDate('attendance_date', $targetDate)->delete();
        LateArrivalRequest::where('employee_id', $employee->id)->whereDate('attendance_date', $targetDate)->delete();

        // 2 & 3. Employee submits advance late arrival request for 09:30 AM with reason
        $this->actingAs($employeeUser)->post(route('employee.late-arrival-requests.store'), [
            'attendance_date' => $targetDate,
            'expected_arrival_time' => '09:30',
            'reason_category' => 'Traffic Congestion',
            'reason_explanation' => 'Highway accident near Peliyagoda',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $lar = LateArrivalRequest::where('employee_id', $employee->id)
            ->whereDate('attendance_date', $targetDate)
            ->firstOrFail();

        $this->assertEquals('pending', $lar->status);
        $this->assertEquals('09:30:00', substr((string) $lar->expected_arrival_time, 0, 8));

        // 4. Admin receives pending notification
        $this->assertTrue(
            SystemNotification::where('user_id', $admin->id)
                ->where('type', 'late_arrival_submitted')
                ->where('data->request_type', 'late_arrival')
                ->where('data->request_id', $lar->id)
                ->exists()
        );

        // 12a. Duplicate active request for the same date is prevented
        $this->actingAs($employeeUser)->post(route('employee.late-arrival-requests.store'), [
            'attendance_date' => $targetDate,
            'expected_arrival_time' => '09:45',
            'reason_category' => 'Public Transport Delay',
        ])->assertSessionHasErrors('attendance_date');

        // 5. Admin approves the request
        $this->actingAs($admin)->patch(route('admin.late-arrival-requests.updateStatus', $lar), [
            'status' => 'approved',
            'admin_notes' => 'Noted, arrive safely.',
        ])->assertRedirect();

        $this->assertEquals('approved', $lar->fresh()->status);

        // 6. Admin's actionable pending notification is auto-removed; employee receives decision notification
        $this->assertFalse(
            SystemNotification::where('type', 'late_arrival_submitted')
                ->where('data->request_id', $lar->id)
                ->exists()
        );
        $this->assertTrue(
            SystemNotification::where('user_id', $employeeUser->id)
                ->where('type', 'late_arrival_approved')
                ->where('data->request_id', $lar->id)
                ->exists()
        );

        // 7, 8, 9, 10. Employee actually checks in at 09:35 AM -> real check-in & 35m late preserved!
        Carbon::setTestNow(Carbon::parse('2027-08-02 09:35:00'));
        $attService = app(AttendanceService::class);
        $metrics = $attService->calculateMetrics(
            $shift,
            Carbon::parse($targetDate),
            Carbon::parse('2027-08-02 09:35:00'),
            null,
            0
        );

        $att = Attendance::create([
            'employee_id' => $employee->id,
            'shift_id' => $shift->id,
            'attendance_date' => $targetDate,
            'work_location' => 'office',
            'check_in' => '2027-08-02 09:35:00',
            'status' => $metrics['status'],
            'late_minutes' => $metrics['late_minutes'],
        ]);

        $this->assertEquals('late', $att->status);
        $this->assertEquals(35, (int) $att->late_minutes);

        // Attendance Ledger shows Late Request – Approved alongside real check-in & late minutes
        $this->actingAs($admin)->get(route('admin.attendance.index', ['date' => $targetDate, 'employee_id' => $employee->id]))
            ->assertOk()
            ->assertSee('Late Request')
            ->assertSee('Approved')
            ->assertSee('+35m late');

        // 13. Request history remains available on Employee Late Arrival Requests page
        $this->actingAs($employeeUser)->get(route('employee.late-arrival-requests.index'))
            ->assertOk()
            ->assertSee('My Late Arrival Requests')
            ->assertSee('Traffic Congestion');

        $this->actingAs($admin)->get(route('admin.late-arrival-requests.index'))
            ->assertOk()
            ->assertSee('Traffic Congestion');
    }

    public function test_validation_rejection_ownership_and_post_0900_restrictions(): void
    {
        $employeeUser = User::where('role', 'employee')->whereHas('employee')->firstOrFail();
        $otherEmployee = Employee::where('id', '!=', $employeeUser->employee->id)->firstOrFail();
        $admin = User::where('role', 'admin')->where('is_super_admin', false)->firstOrFail();

        // After 09:00 AM on target day -> advance request rejected
        Carbon::setTestNow(Carbon::parse('2027-08-03 09:15:00'));
        $this->actingAs($employeeUser)->post(route('employee.late-arrival-requests.store'), [
            'attendance_date' => '2027-08-03',
            'expected_arrival_time' => '09:45',
            'reason_category' => 'Traffic Congestion',
        ])->assertSessionHasErrors('attendance_date');

        // Weekend date rejected
        $this->actingAs($employeeUser)->post(route('employee.late-arrival-requests.store'), [
            'attendance_date' => '2027-08-07', // Saturday
            'expected_arrival_time' => '09:30',
            'reason_category' => 'Traffic Congestion',
        ])->assertSessionHasErrors('attendance_date');

        // Expected arrival <= 09:00 rejected
        $this->actingAs($employeeUser)->post(route('employee.late-arrival-requests.store'), [
            'attendance_date' => '2027-08-04',
            'expected_arrival_time' => '08:55',
            'reason_category' => 'Traffic Congestion',
        ])->assertSessionHasErrors('expected_arrival_time');

        // Admin rejects a request with reason; another employee cannot cancel it (403)
        $otherLar = LateArrivalRequest::create([
            'employee_id' => $otherEmployee->id,
            'attendance_date' => '2027-08-05',
            'expected_arrival_time' => '09:30:00',
            'reason_category' => 'Other',
            'reason_explanation' => 'Medical appointment',
            'status' => 'pending',
        ]);

        $this->actingAs($employeeUser)->patch(route('employee.late-arrival-requests.cancel', $otherLar))->assertStatus(403);

        $this->actingAs($admin)->patch(route('admin.late-arrival-requests.updateStatus', $otherLar), [
            'status' => 'rejected',
            'admin_notes' => 'Client demo at 09:00 AM',
        ])->assertRedirect();

        $this->assertEquals('rejected', $otherLar->fresh()->status);
        $this->assertEquals('Client demo at 09:00 AM', $otherLar->fresh()->admin_notes);
    }
}
