<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Tests\TestCase;

class AdminEmailRecipientsAccessTest extends TestCase
{
    protected User $superAdmin;

    protected User $adminUser;

    protected User $employeeUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::firstOrCreate(
            ['email' => 'superadmin.recipient.test@inscript.lk'],
            [
                'name' => 'Super Admin Recipient Tester',
                'password' => bcrypt('password'),
                'role' => 'super_admin',
                'status' => 'active',
            ]
        );

        $this->adminUser = User::firstOrCreate(
            ['email' => 'admin.recipient.test@inscript.lk'],
            [
                'name' => 'System Admin Recipient Tester',
                'password' => bcrypt('password'),
                'role' => 'admin',
                'status' => 'active',
            ]
        );

        $this->employeeUser = User::firstOrCreate(
            ['email' => 'employee.recipient.test@inscript.lk'],
            [
                'name' => 'Employee Recipient Tester',
                'password' => bcrypt('password'),
                'role' => 'employee',
                'status' => 'active',
            ]
        );
    }

    public function test_super_admin_dashboard_does_not_contain_email_recipients_option(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('super_admin.dashboard'));

        $response->assertStatus(200);
        $response->assertDontSee('Email Recipients');
    }

    public function test_system_admin_dashboard_contains_email_recipients_option(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Email Recipients');
        $response->assertSee(route('admin.settings.email-recipients'));
    }

    public function test_system_admin_can_access_email_recipients_settings_page(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('admin.settings.email-recipients'));

        $response->assertStatus(200);
        $response->assertSee('Email Recipients Settings');
        $response->assertSee('leave_notification_to_email');
        $response->assertSee('leave_notification_cc_email');
    }

    public function test_system_admin_can_update_email_recipients(): void
    {
        $payload = [
            'leave_notification_to_email' => 'notifications@inscript.lk',
            'leave_notification_cc_email' => 'hr@inscript.lk',
        ];

        $response = $this->actingAs($this->adminUser)
            ->post(route('admin.settings.email-recipients.update'), $payload);

        $response->assertRedirect(route('admin.settings.email-recipients'));
        $response->assertSessionHas('success');

        $this->assertEquals('notifications@inscript.lk', Setting::get('leave_notification_to_email'));
        $this->assertEquals('hr@inscript.lk', Setting::get('leave_notification_cc_email'));
    }

    public function test_non_admin_users_cannot_access_email_recipients(): void
    {
        $response = $this->actingAs($this->employeeUser)->get(route('admin.settings.email-recipients'));
        $response->assertStatus(403);
    }
}
