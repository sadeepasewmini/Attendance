<?php

namespace Tests\Feature;

use App\Models\ExtraWork;
use App\Models\Finance\FinanceAuditLog;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Overtime;
use App\Models\Shift;
use App\Models\SystemNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class GlobalNotificationAutoRemovalTest extends TestCase
{
    use DatabaseTransactions;

    public function test_wfh_approval_auto_removes_only_its_pending_notification_and_preserves_others(): void
    {
        $employeeUser = User::where('role', 'employee')->whereHas('employee')->firstOrFail();
        $employee = $employeeUser->employee;
        $admin = User::where('role', 'admin')->where('is_super_admin', false)->firstOrFail();
        $superAdmin = User::where('role', 'super_admin')->orWhere('is_super_admin', true)->firstOrFail();

        ExtraWork::where('employee_id', $employee->id)->whereIn('work_date', ['2027-06-07', '2027-06-08'])->delete();

        // Submit two pending WFH requests
        $this->actingAs($employeeUser)->post(route('work-from-home.store'), [
            'work_date' => '2027-06-07',
            'wfh_mode' => 'full_day',
            'day_type' => 'full_day',
            'work_location' => 'remote',
            'start_time' => '09:00',
            'end_time' => '17:00',
        ])->assertRedirect();

        $this->actingAs($employeeUser)->post(route('work-from-home.store'), [
            'work_date' => '2027-06-08',
            'wfh_mode' => 'full_day',
            'day_type' => 'full_day',
            'work_location' => 'remote',
            'start_time' => '09:00',
            'end_time' => '17:00',
        ])->assertRedirect();

        $wfh1 = ExtraWork::where('employee_id', $employee->id)->whereDate('work_date', '2027-06-07')->firstOrFail();
        $wfh2 = ExtraWork::where('employee_id', $employee->id)->whereDate('work_date', '2027-06-08')->firstOrFail();

        // Create an unrelated security notification for admin
        $securityNotif = SystemNotification::create([
            'user_id' => $admin->id,
            'type' => 'security_alert',
            'title' => 'Password Changed',
            'message' => 'Your password was updated.',
            'is_read' => false,
        ]);

        // Both approvers received notifications for both WFH requests
        $this->assertTrue(SystemNotification::where('user_id', $admin->id)->where('data->request_type', 'wfh')->where('data->request_id', $wfh1->id)->exists());
        $this->assertTrue(SystemNotification::where('user_id', $superAdmin->id)->where('data->request_type', 'wfh')->where('data->request_id', $wfh1->id)->exists());

        // Admin approves WFH #1
        $this->actingAs($admin)->patch(route('work-from-home.updateStatus', $wfh1), [
            'status' => 'approved',
        ])->assertRedirect();

        // WFH #1 pending notifications are marked resolved/read (removed from pending count) and preserved in history
        $this->assertFalse(SystemNotification::where('data->request_type', 'wfh')->where('data->request_id', $wfh1->id)->where('is_read', false)->exists());
        $this->assertTrue(SystemNotification::where('data->request_type', 'wfh')->where('data->request_id', $wfh1->id)->where('data->resolved', true)->exists());

        // WFH #2 pending notification and unrelated security notification remain intact
        $this->assertTrue(SystemNotification::where('user_id', $admin->id)->where('data->request_type', 'wfh')->where('data->request_id', $wfh2->id)->exists());
        $this->assertTrue(SystemNotification::where('id', $securityNotif->id)->exists());

        // Request record remains intact
        $this->assertEquals('approved', $wfh1->fresh()->status);

        // Notification summary endpoint & dashboards reflect updated state (and do not reappear on refresh)
        $summary = $this->actingAs($admin)->getJson(route('notifications.summary'))->assertOk()->json();
        $titles = collect($summary['notifications'])->pluck('title')->implode(' ');
        $this->assertStringContainsString('Password Changed', $titles);
    }

    public function test_super_admin_rejects_leave_and_auto_removes_notification_while_keeping_audit_log(): void
    {
        $employeeUser = User::where('role', 'employee')->whereHas('employee')->firstOrFail();
        $employee = $employeeUser->employee;
        $superAdmin = User::where('role', 'super_admin')->orWhere('is_super_admin', true)->firstOrFail();
        $leaveType = LeaveType::firstOrFail();

        LeaveRequest::where('employee_id', $employee->id)->where('start_date', '>=', '2027-07-01')->delete();

        $this->actingAs($employeeUser)->post(route('employee.leave.store'), [
            'leave_type_id' => $leaveType->id,
            'start_date' => '2027-07-05',
            'end_date' => '2027-07-05',
            'reason' => 'Personal errand',
        ])->assertRedirect();

        $leave = LeaveRequest::where('employee_id', $employee->id)->whereDate('start_date', '2027-07-05')->firstOrFail();

        $this->assertTrue(SystemNotification::where('user_id', $superAdmin->id)->where('data->request_type', 'leave')->where('data->request_id', $leave->id)->exists());

        $this->actingAs($superAdmin)->patch(route('super_admin.leaves.updateStatus', $leave), [
            'status' => 'rejected',
            'admin_notes' => 'Team coverage needed',
        ])->assertRedirect();

        // Pending notification removed from unread count, preserved in history
        $this->assertFalse(SystemNotification::where('data->request_type', 'leave')->where('data->request_id', $leave->id)->where('is_read', false)->exists());
        $this->assertTrue(SystemNotification::where('data->request_type', 'leave')->where('data->request_id', $leave->id)->where('data->resolved', true)->exists());
        $this->assertEquals('rejected', $leave->fresh()->status);
        $this->assertTrue(FinanceAuditLog::where('record_type', LeaveRequest::class)->where('record_id', $leave->id)->exists());
    }

    public function test_extra_work_and_overtime_completion_auto_removes_notifications_and_enforces_security(): void
    {
        $employeeUser = User::where('role', 'employee')->whereHas('employee')->firstOrFail();
        $employee = $employeeUser->employee;
        $admin = User::where('role', 'admin')->where('is_super_admin', false)->firstOrFail();
        $staff = User::where('role', 'staff')->first() ?? User::factory()->create(['role' => 'staff']);
        $shift = Shift::firstOrFail();

        $candidateDate = now()->subDays(2);
        $testDate = ($candidateDate->isWeekend() ? $candidateDate->previousWeekday() : $candidateDate)->toDateString();
        ExtraWork::where('employee_id', $employee->id)->whereDate('work_date', $testDate)->delete();

        // Employee submits Extra Work (AHR)
        $this->actingAs($employeeUser)->post(route('employee.extra-work.store'), [
            'work_date' => $testDate,
            'work_type' => 'after_hours_remote',
            'start_time' => '19:00',
            'end_time' => '21:00',
            'reason' => 'After hours fix',
        ])->assertRedirect();

        $ew = ExtraWork::where('employee_id', $employee->id)->whereDate('work_date', $testDate)->firstOrFail();
        $notif = SystemNotification::where('user_id', $admin->id)->where('data->request_type', 'extra_work')->where('data->request_id', $ew->id)->firstOrFail();

        // Other user cannot mark admin's notification as read
        $this->actingAs($employeeUser)->post(route('notifications.read', $notif))->assertStatus(403);
        // Staff cannot approve extra work
        $this->actingAs($staff)->patch(route('admin.extra-work.updateStatus', $ew), ['status' => 'approved'])->assertStatus(403);

        // Admin approves Extra Work -> removed from pending/unread count, preserved in history
        $this->actingAs($admin)->patch(route('admin.extra-work.updateStatus', $ew), ['status' => 'approved'])->assertRedirect();
        $this->assertFalse(SystemNotification::where('data->request_type', 'extra_work')->where('data->request_id', $ew->id)->where('is_read', false)->exists());
        $this->assertTrue(SystemNotification::where('data->request_type', 'extra_work')->where('data->request_id', $ew->id)->where('data->resolved', true)->exists());

        // Overtime submission & approval
        $this->actingAs($admin)->post(route('admin.overtime.store'), [
            'employee_id' => $employee->id,
            'shift_id' => $shift->id,
            'date' => $testDate,
            'regular_hours' => 8,
            'overtime_hours' => 2,
            'reason' => 'Release night',
            'status' => 'pending',
        ])->assertRedirect();

        $ot = Overtime::where('employee_id', $employee->id)->whereDate('date', $testDate)->latest('id')->firstOrFail();
        $this->assertTrue(SystemNotification::where('user_id', $admin->id)->where('data->request_type', 'overtime')->where('data->request_id', $ot->id)->exists());

        $this->actingAs($admin)->patch(route('admin.overtime.updateStatus', $ot), ['status' => 'approved'])->assertRedirect();
        $this->assertFalse(SystemNotification::where('data->request_type', 'overtime')->where('data->request_id', $ot->id)->where('is_read', false)->exists());
        $this->assertTrue(SystemNotification::where('data->request_type', 'overtime')->where('data->request_id', $ot->id)->where('data->resolved', true)->exists());

        // All dashboards render consistent notification bell & summary endpoint
        foreach ([$admin, $superAdmin = User::where('role', 'super_admin')->orWhere('is_super_admin', true)->firstOrFail(), $staff, $employeeUser] as $u) {
            $this->actingAs($u)->getJson(route('notifications.summary'))->assertOk()->assertJsonStructure(['count', 'pending_count', 'notifications']);
        }
    }
}
