<?php

namespace Tests\Feature;

use App\Mail\LeaveRequestStatusUpdatedMail;
use App\Mail\LeaveRequestSubmittedMail;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Shift;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class LeaveStatusNotificationTest extends TestCase
{
    protected User $superAdmin;

    protected User $adminUser;

    protected Employee $employee;

    protected User $employeeUser;

    protected LeaveType $leaveType;

    protected Shift $shift;

    protected function setUp(): void
    {
        parent::setUp();

        $this->shift = Shift::firstOrCreate(
            ['type' => 'day'],
            [
                'name' => 'Day Regular Shift',
                'start_time' => '09:00:00',
                'end_time' => '17:00:00',
                'status' => 'active',
            ]
        );

        $this->leaveType = LeaveType::firstOrCreate(
            ['name' => 'Medical Leave'],
            [
                'days_allowed' => 14,
                'color' => '#3B82F6',
                'status' => 'active',
            ]
        );

        $this->superAdmin = User::firstOrCreate(
            ['email' => 'superadmin.status.test@inscript.lk'],
            [
                'name' => 'Super Admin Director',
                'password' => bcrypt('password'),
                'role' => 'super_admin',
                'status' => 'active',
            ]
        );

        $this->adminUser = User::firstOrCreate(
            ['email' => 'admin.status.test@inscript.lk'],
            [
                'name' => 'Admin Manager',
                'password' => bcrypt('password'),
                'role' => 'admin',
                'status' => 'active',
            ]
        );

        $this->employeeUser = User::firstOrCreate(
            ['email' => 'kamal.test@inscript.lk'],
            [
                'name' => 'Kamal Perera',
                'password' => bcrypt('password'),
                'role' => 'employee',
                'status' => 'active',
            ]
        );

        $this->employee = Employee::firstOrCreate(
            ['user_id' => $this->employeeUser->id],
            [
                'employee_id' => 'EMP-STATUS-01',
                'full_name' => 'Kamal Perera',
                'email' => 'kamal.test@inscript.lk',
                'job_position' => 'Senior Developer',
                'assigned_shift_id' => $this->shift->id,
                'status' => 'active',
                'annual_leave_quota' => 14,
                'sick_leave_quota' => 10,
                'casual_leave_quota' => 7,
                'joining_date' => Carbon::now()->subYear()->toDateString(),
            ]
        );
    }

    public function test_leave_submitted_email_has_dynamic_pending_status_and_links_to_super_admin_summary(): void
    {
        $startDate = Carbon::now()->addDays(5)->toDateString();
        $endDate = Carbon::now()->addDays(6)->toDateString();

        $leave = LeaveRequest::create([
            'employee_id' => $this->employee->id,
            'leave_type_id' => $this->leaveType->id,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'days' => 2,
            'reason' => 'Family occasion',
            'status' => 'pending',
        ]);

        $mailable = new LeaveRequestSubmittedMail($leave, 'Employee');
        $html = $mailable->render();

        $this->assertStringContainsString('PENDING', $html);
        $this->assertStringContainsString('#fdf0c8', $html);
        $this->assertStringContainsString('#8a6410', $html);
        $this->assertStringContainsString(route('super_admin.leaves_extra_work.summary'), $html);
        $this->assertStringContainsString('View Leave Request', $html);
    }

    public function test_super_admin_approval_sends_notification_to_employee_with_approved_details(): void
    {
        Mail::fake();

        $date = Carbon::now()->addDays(12)->toDateString();
        $leave = LeaveRequest::create([
            'employee_id' => $this->employee->id,
            'leave_type_id' => $this->leaveType->id,
            'start_date' => $date,
            'end_date' => $date,
            'days' => 1,
            'reason' => 'Urgent personal matters',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->patch(route('super_admin.leaves.updateStatus', $leave), [
                'status' => 'approved',
                'admin_notes' => 'Approved as requested by Director',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $leave->refresh();
        $this->assertEquals('approved', $leave->status);

        // Verify email was sent to employee
        Mail::assertSent(LeaveRequestStatusUpdatedMail::class, function (LeaveRequestStatusUpdatedMail $mail) {
            $this->assertEquals('approved', $mail->status);
            $this->assertEquals('Super Admin Director', $mail->actionedByName);

            $html = $mail->render();
            $this->assertStringContainsString('Your leave request has been approved.', $html);
            $this->assertStringContainsString('APPROVED', $html);
            $this->assertStringContainsString('#d1fae5', $html);
            $this->assertStringContainsString('#065f46', $html);
            $this->assertStringContainsString('Super Admin Director', $html);
            $this->assertStringContainsString('Kamal Perera', $html);

            return $mail->hasTo('kamal.test@inscript.lk');
        });
    }

    public function test_super_admin_rejection_sends_notification_to_employee_with_rejection_reason(): void
    {
        Mail::fake();

        $date = Carbon::now()->addDays(15)->toDateString();
        $leave = LeaveRequest::create([
            'employee_id' => $this->employee->id,
            'leave_type_id' => $this->leaveType->id,
            'start_date' => $date,
            'end_date' => $date,
            'days' => 1,
            'reason' => 'Personal holiday',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->patch(route('super_admin.leaves.updateStatus', $leave), [
                'status' => 'rejected',
                'admin_notes' => 'Team coverage insufficient on this project sprint.',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $leave->refresh();
        $this->assertEquals('rejected', $leave->status);

        Mail::assertSent(LeaveRequestStatusUpdatedMail::class, function (LeaveRequestStatusUpdatedMail $mail) {
            $this->assertEquals('rejected', $mail->status);
            $this->assertEquals('Super Admin Director', $mail->actionedByName);

            $html = $mail->render();
            $this->assertStringContainsString('Your leave request has been rejected.', $html);
            $this->assertStringContainsString('REJECTED', $html);
            $this->assertStringContainsString('#fee2e2', $html);
            $this->assertStringContainsString('#991b1b', $html);
            $this->assertStringContainsString('Team coverage insufficient on this project sprint.', $html);
            $this->assertStringContainsString('Super Admin Director', $html);

            return $mail->hasTo('kamal.test@inscript.lk');
        });
    }

    public function test_no_duplicate_email_dispatched_when_status_is_already_same(): void
    {
        Mail::fake();

        $date = Carbon::now()->addDays(20)->toDateString();
        $leave = LeaveRequest::create([
            'employee_id' => $this->employee->id,
            'leave_type_id' => $this->leaveType->id,
            'start_date' => $date,
            'end_date' => $date,
            'days' => 1,
            'reason' => 'Already approved leave test',
            'status' => 'approved',
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->patch(route('super_admin.leaves.updateStatus', $leave), [
                'status' => 'approved',
            ]);

        $response->assertSessionHas('info');
        Mail::assertNotSent(LeaveRequestStatusUpdatedMail::class);
    }
}
