<?php

namespace Tests\Feature;

use App\Mail\LeaveRequestSubmittedMail;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\User;
use App\Services\LeaveNotificationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class LeaveEmailNotificationTest extends TestCase
{
    protected User $superAdminUser;

    protected User $adminUser;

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
            ['name' => 'Annual Vacation'],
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
                'email' => 'superadmin_notif_'.uniqid().'@inscript.lk',
                'password' => bcrypt('password'),
                'role' => 'super_admin',
                'is_super_admin' => true,
                'status' => 'active',
            ]);
        }
        $this->superAdminUser = $superAdmin;

        $admin = User::where('role', 'admin')->where('is_super_admin', false)->first();
        if (! $admin) {
            $admin = User::create([
                'name' => 'General Admin Tester',
                'email' => 'admin_notif_'.uniqid().'@inscript.lk',
                'password' => bcrypt('password'),
                'role' => 'admin',
                'is_super_admin' => false,
                'status' => 'active',
            ]);
        }
        $this->adminUser = $admin;

        $empUser = User::create([
            'name' => 'Jane Notification Tester',
            'email' => 'jane_emp_'.uniqid().'@inscript.lk',
            'password' => bcrypt('password'),
            'role' => 'employee',
            'status' => 'active',
        ]);
        $this->employeeUser = $empUser;

        $this->employee = Employee::create([
            'user_id' => $empUser->id,
            'employee_id' => 'EMP-'.rand(10000, 99999),
            'full_name' => 'Jane Notification Tester',
            'email' => $empUser->email,
            'job_position' => 'UI/UX Designer',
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
        // Clean up created employee & user
        if (isset($this->employee)) {
            LeaveRequest::where('employee_id', $this->employee->id)->delete();
            $this->employee->delete();
        }
        if (isset($this->employeeUser)) {
            $this->employeeUser->delete();
        }

        parent::tearDown();
    }

    /**
     * Helper to get next upcoming Monday & Tuesday (working days in current year)
     */
    protected function getUpcomingWorkdays(int $offsetWeeks = 1): array
    {
        $monday = Carbon::now()->addWeeks($offsetWeeks)->startOfWeek(); // Monday
        if ($monday->year !== Carbon::now()->year) {
            $monday = Carbon::now()->startOfWeek();
        }
        $tuesday = $monday->copy()->addDay(); // Tuesday

        return [$monday->toDateString(), $tuesday->toDateString()];
    }

    public function test_super_admin_can_access_email_recipients_settings_page(): void
    {
        $response = $this->actingAs($this->superAdminUser)->get(route('admin.settings.email-recipients'));

        $response->assertOk();
        $response->assertSee('Email Notification Recipients');
        $response->assertSee('Primary Recipient (TO)');
        $response->assertSee('Copy Recipient (CC)');
        $response->assertSee('Save Email Recipients');
    }

    public function test_non_admin_roles_receive_403_on_email_recipients_settings(): void
    {
        // 1. Regular System Admin has access per system admin dashboard requirement
        $responseAdmin = $this->actingAs($this->adminUser)->get(route('admin.settings.email-recipients'));
        $responseAdmin->assertOk();

        // 2. Employee is forbidden
        $responseEmployee = $this->actingAs($this->employeeUser)->get(route('admin.settings.email-recipients'));
        $responseEmployee->assertForbidden();

        // 3. Employee post is forbidden
        $responseEmployeePost = $this->actingAs($this->employeeUser)->post(route('admin.settings.email-recipients.update'), [
            'leave_notification_to_email' => 'hacked@example.com',
        ]);
        $responseEmployeePost->assertForbidden();
    }

    public function test_super_admin_can_save_email_recipients_settings(): void
    {
        $toEmail = 'notifications_lead@inscript.lk';
        $ccEmail = 'director_ops@inscript.lk';

        $response = $this->actingAs($this->superAdminUser)->post(route('admin.settings.email-recipients.update'), [
            'leave_notification_to_email' => $toEmail,
            'leave_notification_cc_email' => $ccEmail,
        ]);

        $response->assertRedirect(route('admin.settings.email-recipients'));
        $response->assertSessionHas('success');

        $this->assertEquals($toEmail, Setting::get('leave_notification_to_email'));
        $this->assertEquals($ccEmail, Setting::get('leave_notification_cc_email'));
    }

    public function test_settings_validation_rejects_invalid_email_and_requires_to(): void
    {
        $response = $this->actingAs($this->superAdminUser)->post(route('admin.settings.email-recipients.update'), [
            'leave_notification_to_email' => 'invalid-email-string',
            'leave_notification_cc_email' => 'also-not-an-email',
        ]);

        $response->assertSessionHasErrors(['leave_notification_to_email', 'leave_notification_cc_email']);
    }

    public function test_employee_submitting_leave_request_triggers_email_notification_to_configured_to_and_cc(): void
    {
        Mail::fake();

        $toEmail = 'hr_primary_test@inscript.lk';
        $ccEmail = 'hr_secondary_test@inscript.lk';
        Setting::set('leave_notification_to_email', $toEmail, 'notifications');
        Setting::set('leave_notification_cc_email', $ccEmail, 'notifications');

        [$startDate, $endDate] = $this->getUpcomingWorkdays(2);

        $response = $this->actingAs($this->employeeUser)->post(route('employee.leave.store'), [
            'leave_type_id' => $this->leaveType->id,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'reason' => 'Annual family vacation leave request',
        ]);

        $response->assertRedirect(route('employee.leave.index'));
        $response->assertSessionHas('success');

        // Verify Leave Request created
        $leave = LeaveRequest::where('employee_id', $this->employee->id)->latest()->first();
        $this->assertNotNull($leave);
        $this->assertEquals('pending', $leave->status);

        // Verify Mail sent with TO and CC
        Mail::assertSent(LeaveRequestSubmittedMail::class, function (LeaveRequestSubmittedMail $mail) use ($toEmail, $ccEmail, $leave) {
            $hasTo = $mail->hasTo($toEmail);
            $hasCc = $mail->hasCc($ccEmail);
            $subjectMatches = in_array($mail->envelope()->subject, ['Jane has requested leave', 'New Leave Request Submitted | INSCRIPT Attendance System'], true);
            $correctLeave = $mail->leave->id === $leave->id;
            $submittedByMatches = str_contains($mail->submittedBy, 'Jane Notification Tester');

            return $hasTo && $hasCc && $subjectMatches && $correctLeave && $submittedByMatches;
        });
    }

    public function test_admin_creating_leave_request_for_employee_triggers_email_notification(): void
    {
        Mail::fake();

        $toEmail = 'admin_dispatch_target@inscript.lk';
        Setting::set('leave_notification_to_email', $toEmail, 'notifications');
        Setting::set('leave_notification_cc_email', '', 'notifications');

        [$startDate, $endDate] = $this->getUpcomingWorkdays(3);

        $response = $this->actingAs($this->adminUser)->post(route('admin.leave.store'), [
            'employee_id' => $this->employee->id,
            'leave_type_id' => $this->leaveType->id,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'days' => 2,
            'status' => 'pending',
            'reason' => 'Official administrative recording of medical leave',
        ]);

        $response->assertRedirect(route('admin.leave.index'));
        $response->assertSessionHas('success');

        $leave = LeaveRequest::where('employee_id', $this->employee->id)->latest()->first();
        $this->assertNotNull($leave);

        Mail::assertSent(LeaveRequestSubmittedMail::class, function (LeaveRequestSubmittedMail $mail) use ($toEmail, $leave) {
            $hasTo = $mail->hasTo($toEmail);
            $correctLeave = $mail->leave->id === $leave->id;
            $submittedByMatches = str_contains($mail->submittedBy, 'Recorded by:');

            return $hasTo && $correctLeave && $submittedByMatches;
        });
    }

    public function test_empty_cc_sends_email_only_to_to_recipient(): void
    {
        Mail::fake();

        $toEmail = 'solo_recipient@inscript.lk';
        Setting::set('leave_notification_to_email', $toEmail, 'notifications');
        Setting::set('leave_notification_cc_email', '', 'notifications');

        [$startDate, $endDate] = $this->getUpcomingWorkdays(4);

        $this->actingAs($this->employeeUser)->post(route('employee.leave.store'), [
            'leave_type_id' => $this->leaveType->id,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'reason' => 'Solo recipient check',
        ]);

        Mail::assertSent(LeaveRequestSubmittedMail::class, function (LeaveRequestSubmittedMail $mail) use ($toEmail) {
            return $mail->hasTo($toEmail) && count($mail->cc) === 0;
        });
    }

    public function test_missing_or_invalid_to_skips_email_gracefully_without_error(): void
    {
        Mail::fake();

        // Nullify all settings and superadmin email to test fallback safety
        Setting::set('leave_notification_to_email', '', 'notifications');
        Setting::set('company_email', '', 'general');

        $service = app(LeaveNotificationService::class);

        [$startDate, $endDate] = $this->getUpcomingWorkdays(5);
        $leave = LeaveRequest::create([
            'employee_id' => $this->employee->id,
            'leave_type_id' => $this->leaveType->id,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'days' => 2,
            'reason' => 'Testing fallback when TO is invalid',
            'status' => 'pending',
        ]);

        // When TO is invalid string
        Setting::set('leave_notification_to_email', 'not-an-email', 'notifications');
        $dispatched = $service->notifyLeaveSubmitted($leave, 'Jane');

        // Should return false and not throw any exception
        $this->assertFalse($dispatched);
        Mail::assertNotSent(LeaveRequestSubmittedMail::class);
    }

    public function test_email_sending_failure_does_not_rollback_or_break_leave_request_creation(): void
    {
        // Mock Mail to throw an exception to simulate network / SMTP server outage
        Mail::shouldReceive('to->cc->send')
            ->andThrow(new \Exception('SMTP Connection timeout to relay server'));

        Setting::set('leave_notification_to_email', 'valid_to@inscript.lk', 'notifications');
        Setting::set('leave_notification_cc_email', 'valid_cc@inscript.lk', 'notifications');

        [$startDate, $endDate] = $this->getUpcomingWorkdays(6);

        // Submit via employee controller
        $response = $this->actingAs($this->employeeUser)->post(route('employee.leave.store'), [
            'leave_type_id' => $this->leaveType->id,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'reason' => 'Leave should still save despite mail server downtime',
        ]);

        // Controller should successfully finish without throwing 500 error
        $response->assertRedirect(route('employee.leave.index'));
        $response->assertSessionHas('success');

        // Leave request MUST be created safely in database
        $leave = LeaveRequest::where('employee_id', $this->employee->id)
            ->where('reason', 'Leave should still save despite mail server downtime')
            ->first();

        $this->assertNotNull($leave);
        $this->assertEquals('pending', $leave->status);
    }

    public function test_rejected_leave_request_does_not_trigger_notification_email(): void
    {
        Mail::fake();

        Setting::set('leave_notification_to_email', 'admin_target@inscript.lk', 'notifications');

        [$startDate, $endDate] = $this->getUpcomingWorkdays(7);

        // Admin records directly rejected request
        $this->actingAs($this->adminUser)->post(route('admin.leave.store'), [
            'employee_id' => $this->employee->id,
            'leave_type_id' => $this->leaveType->id,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'days' => 2,
            'status' => 'rejected',
            'reason' => 'Rejected request from beginning',
            'admin_notes' => 'Not approved by team lead',
        ]);

        // Email should NOT be sent for rejected request
        Mail::assertNotSent(LeaveRequestSubmittedMail::class);
    }

    public function test_email_template_contains_inscript_branding_details_and_action_link(): void
    {
        [$startDate, $endDate] = $this->getUpcomingWorkdays(8);
        $leave = LeaveRequest::create([
            'employee_id' => $this->employee->id,
            'leave_type_id' => $this->leaveType->id,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'days' => 2,
            'reason' => 'Detailed branding review request',
            'status' => 'pending',
        ]);

        $mailable = new LeaveRequestSubmittedMail($leave, 'Submitted by: Jane Notification Tester (Self)');

        $renderedHtml = $mailable->render();

        // 1. Check Inscript Branding tokens
        $this->assertStringContainsString('#0f2a3d', $renderedHtml); // Navy text / tile
        $this->assertStringContainsString('#e0283a', $renderedHtml); // Red accent
        $this->assertStringContainsString('INSCRIPT', $renderedHtml);
        $this->assertStringContainsString('Workforce', $renderedHtml);

        // 2. Check prominent Awaiting review badge
        $this->assertStringContainsString('Awaiting review', $renderedHtml);

        // 3. Check Employee & Leave Details
        $this->assertStringContainsString($this->employee->full_name, $renderedHtml);
        $this->assertStringContainsString($this->employee->employee_id, $renderedHtml);
        $this->assertStringContainsString($this->employee->job_position, $renderedHtml);
        $this->assertStringContainsString($this->leaveType->name, $renderedHtml);
        $this->assertStringContainsString('2 working days', $renderedHtml);
        $this->assertStringContainsString('Detailed branding review request', $renderedHtml);
        $this->assertStringContainsString('Jane Notification Tester (Self)', $renderedHtml);

        // 4. Check CTA Button & Footer
        $this->assertStringContainsString(route('super_admin.leaves_extra_work.summary'), $renderedHtml);
        $this->assertStringContainsString('Review leave request', $renderedHtml);
        $this->assertStringContainsString('This is an automated message from the INSCRIPT Attendance &amp; Workforce Management System.', $renderedHtml);
    }

    public function test_local_mail_preview_route_renders_successfully(): void
    {
        $response = $this->get(route('mail.preview.leave_requested'));

        $response->assertOk();
        $response->assertSee('has requested leave');
        $response->assertSee('Awaiting review');
        $response->assertSee('Review leave request');
    }
}
