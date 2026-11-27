<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\SystemNotification;
use App\Models\User;
use App\Notifications\PasswordChangedNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class UserEmailPasswordManagementTest extends TestCase
{
    protected User $adminUser;

    protected User $superAdminUser;

    protected User $staffUser;

    protected User $employeeUser;

    protected Employee $employeeRecord;

    protected function setUp(): void
    {
        parent::setUp();

        $uniq = uniqid();

        $this->adminUser = User::create([
            'name' => 'System Admin Test',
            'email' => 'sysadmin_'.$uniq.'@inscript.test',
            'role' => 'admin',
            'status' => 'active',
            'password' => Hash::make('AdminPass12345!'),
        ]);

        $this->superAdminUser = User::create([
            'name' => 'Super Admin Test',
            'email' => 'superadmin_'.$uniq.'@inscript.test',
            'role' => 'super_admin',
            'is_super_admin' => true,
            'status' => 'active',
            'password' => Hash::make('SuperAdminPass123!'),
        ]);

        $this->staffUser = User::create([
            'name' => 'Staff User Test',
            'email' => 'staff_'.$uniq.'@inscript.test',
            'role' => 'staff',
            'status' => 'active',
            'password' => Hash::make('StaffPass12345!'),
        ]);

        $this->employeeUser = User::create([
            'name' => 'Employee User Test',
            'email' => 'employee_'.$uniq.'@inscript.test',
            'role' => 'employee',
            'status' => 'active',
            'password' => Hash::make('EmployeePass123!'),
        ]);

        $this->employeeRecord = Employee::create([
            'user_id' => $this->employeeUser->id,
            'employee_id' => 'EMP-TEST-'.rand(1000, 9999),
            'full_name' => $this->employeeUser->name,
            'email' => $this->employeeUser->email,
            'job_position' => 'Software Engineer',
            'joining_date' => now(),
            'status' => 'active',
            'assigned_shift_id' => 1,
        ]);
    }

    protected function tearDown(): void
    {
        SystemNotification::where('user_id', $this->adminUser->id)
            ->orWhere('user_id', $this->superAdminUser->id)
            ->orWhere('user_id', $this->staffUser->id)
            ->orWhere('user_id', $this->employeeUser->id)
            ->delete();

        if (isset($this->employeeRecord)) {
            $this->employeeRecord->delete();
        }

        User::whereIn('id', [
            $this->adminUser->id,
            $this->superAdminUser->id,
            $this->staffUser->id,
            $this->employeeUser->id,
        ])->delete();

        parent::tearDown();
    }

    /**
     * 1. System Admin can change a user's email address (for Super Admin, Staff, Employee).
     */
    public function test_system_admin_can_change_user_email_address(): void
    {
        Notification::fake();

        $newEmployeeEmail = 'new_emp_email_'.uniqid().'@inscript.test';

        $response = $this->actingAs($this->adminUser)->put(route('admin.users.update', $this->employeeUser), [
            'name' => $this->employeeUser->name,
            'email' => $newEmployeeEmail,
            'role' => 'employee',
            'status' => 'active',
        ]);

        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('success');

        $this->employeeUser->refresh();
        $this->assertEquals($newEmployeeEmail, $this->employeeUser->email);

        $this->employeeRecord->refresh();
        $this->assertEquals($newEmployeeEmail, $this->employeeRecord->email);

        // Verify audit log notification
        $this->assertDatabaseHas('system_notifications', [
            'user_id' => $this->employeeUser->id,
            'type' => 'security_email_changed',
        ]);
    }

    /**
     * 1b. System Admin can change Super Admin's email address.
     */
    public function test_system_admin_can_change_super_admin_email_address(): void
    {
        Notification::fake();

        $newSuperAdminEmail = 'new_superadmin_'.uniqid().'@inscript.test';

        $response = $this->actingAs($this->adminUser)->put(route('admin.users.update', $this->superAdminUser), [
            'name' => $this->superAdminUser->name,
            'email' => $newSuperAdminEmail,
            'role' => 'super_admin',
            'status' => 'active',
        ]);

        $response->assertRedirect(route('admin.users.index'));
        $this->superAdminUser->refresh();
        $this->assertEquals($newSuperAdminEmail, $this->superAdminUser->email);
    }

    /**
     * 2. Super Admin cannot change their own email address.
     */
    public function test_super_admin_cannot_change_their_own_email_address(): void
    {
        $originalEmail = $this->superAdminUser->email;

        // View displays informational message and read-only email
        $viewResp = $this->actingAs($this->superAdminUser)->get(route('profile.edit'));
        $viewResp->assertStatus(200);
        $viewResp->assertSee('Section B: Registered Email Address');
        $viewResp->assertSee('Your registered email address can only be changed by the System Admin. Please contact the System Admin if you need to update it.');
        $viewResp->assertDontSee('name="new_email"', false);

        // Direct request is blocked with 403 Forbidden
        $response = $this->actingAs($this->superAdminUser)->put(route('profile.email.update'), [
            'current_password' => 'SuperAdminPass123!',
            'new_email' => 'superadmin_attempt@inscript.test',
            'new_email_confirmation' => 'superadmin_attempt@inscript.test',
        ]);

        $response->assertStatus(403);
        $this->superAdminUser->refresh();
        $this->assertEquals($originalEmail, $this->superAdminUser->email);
    }

    /**
     * 3. Staff cannot change their own email address.
     */
    public function test_staff_cannot_change_their_own_email_address(): void
    {
        $originalEmail = $this->staffUser->email;

        // View displays informational message and read-only email
        $viewResp = $this->actingAs($this->staffUser)->get(route('profile.edit'));
        $viewResp->assertStatus(200);
        $viewResp->assertSee('Section B: Registered Email Address');
        $viewResp->assertSee('Your registered email address can only be changed by the System Admin. Please contact the System Admin if you need to update it.');
        $viewResp->assertDontSee('name="new_email"', false);

        // Direct request is blocked with 403 Forbidden
        $response = $this->actingAs($this->staffUser)->put(route('profile.email.update'), [
            'current_password' => 'StaffPass12345!',
            'new_email' => 'staff_attempt@inscript.test',
            'new_email_confirmation' => 'staff_attempt@inscript.test',
        ]);

        $response->assertStatus(403);
        $this->staffUser->refresh();
        $this->assertEquals($originalEmail, $this->staffUser->email);
    }

    /**
     * 4. Employees cannot change their own email address.
     */
    public function test_employees_cannot_change_their_own_email_address(): void
    {
        $originalEmail = $this->employeeUser->email;

        // Account Settings View (/profile)
        $viewResp = $this->actingAs($this->employeeUser)->get(route('profile.edit'));
        $viewResp->assertStatus(200);
        $viewResp->assertSee('Section B: Registered Email Address');
        $viewResp->assertSee('Your registered email address can only be changed by the System Admin. Please contact the System Admin if you need to update it.');
        $viewResp->assertDontSee('name="new_email"', false);

        // Employee Portal Profile View (/employee/profile)
        $empPortalResp = $this->actingAs($this->employeeUser)->get(route('employee.profile.index'));
        $empPortalResp->assertStatus(200);
        $empPortalResp->assertSee('Your registered email address can only be changed by the System Admin. Please contact the System Admin if you need to update it.');

        // Direct request is blocked with 403 Forbidden
        $response = $this->actingAs($this->employeeUser)->put(route('profile.email.update'), [
            'current_password' => 'EmployeePass123!',
            'new_email' => 'emp_attempt@inscript.test',
            'new_email_confirmation' => 'emp_attempt@inscript.test',
        ]);

        $response->assertStatus(403);
        $this->employeeUser->refresh();
        $this->assertEquals($originalEmail, $this->employeeUser->email);
    }

    /**
     * 5. Direct API requests and parameter tampering cannot bypass email restrictions.
     */
    public function test_direct_api_requests_cannot_bypass_email_restrictions(): void
    {
        $originalAdminEmail = $this->adminUser->email;
        $originalStaffEmail = $this->staffUser->email;

        // 1. Employee trying to change Staff email via profile
        $empResp = $this->actingAs($this->employeeUser)->put(route('profile.email.update'), [
            'user_id' => $this->staffUser->id,
            'current_password' => 'EmployeePass123!',
            'new_email' => 'tampered_staff@inscript.test',
            'new_email_confirmation' => 'tampered_staff@inscript.test',
        ]);
        $empResp->assertStatus(403);

        // 2. Employee trying to hit Admin user update endpoint
        $adminPostResp = $this->actingAs($this->employeeUser)->put(route('admin.users.update', $this->employeeUser), [
            'name' => $this->employeeUser->name,
            'email' => 'hacked@inscript.test',
            'role' => 'employee',
            'status' => 'active',
        ]);
        $adminPostResp->assertStatus(403);

        // 3. Employee trying to send email in employee.profile.update
        $empPortalPostResp = $this->actingAs($this->employeeUser)->post(route('employee.profile.update'), [
            'email' => 'hacked_via_portal@inscript.test',
            'phone' => '+94 77 123 4567',
        ]);
        $empPortalPostResp->assertRedirect();
        $this->employeeUser->refresh();
        $this->assertNotEquals('hacked_via_portal@inscript.test', $this->employeeUser->email);

        $this->staffUser->refresh();
        $this->assertEquals($originalStaffEmail, $this->staffUser->email);
        $this->adminUser->refresh();
        $this->assertEquals($originalAdminEmail, $this->adminUser->email);
    }

    /**
     * 6. All roles can change their own passwords.
     */
    public function test_all_roles_can_change_their_own_passwords(): void
    {
        Notification::fake();

        $rolesAndUsers = [
            'Admin' => [$this->adminUser, 'AdminPass12345!', 'NewAdminSecurePass1!'],
            'Super Admin' => [$this->superAdminUser, 'SuperAdminPass123!', 'NewSuperAdminPass1!'],
            'Staff' => [$this->staffUser, 'StaffPass12345!', 'NewStaffSecurePass1!'],
            'Employee' => [$this->employeeUser, 'EmployeePass123!', 'NewEmployeeSecure1!'],
        ];

        foreach ($rolesAndUsers as $roleLabel => [$user, $currentPass, $newPass]) {
            $response = $this->actingAs($user)->put(route('profile.password.update'), [
                'current_password' => $currentPass,
                'new_password' => $newPass,
                'new_password_confirmation' => $newPass,
            ]);

            $response->assertRedirect();
            $response->assertSessionHas('success');

            $user->refresh();
            $this->assertTrue(Hash::check($newPass, $user->password), "Password for {$roleLabel} should be updated and verified with Hash::check");
        }
    }

    /**
     * 7. Incorrect current passwords are rejected.
     */
    public function test_incorrect_current_passwords_are_rejected(): void
    {
        $originalHash = $this->employeeUser->password;

        $response = $this->actingAs($this->employeeUser)->put(route('profile.password.update'), [
            'current_password' => 'WrongCurrentPassword123!',
            'new_password' => 'BrandNewPassword2026!',
            'new_password_confirmation' => 'BrandNewPassword2026!',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['current_password']);

        $this->employeeUser->refresh();
        $this->assertEquals($originalHash, $this->employeeUser->password);
    }

    /**
     * 8. Password confirmation mismatch is rejected.
     */
    public function test_password_confirmation_mismatch_is_rejected(): void
    {
        $originalHash = $this->staffUser->password;

        $response = $this->actingAs($this->staffUser)->put(route('profile.password.update'), [
            'current_password' => 'StaffPass12345!',
            'new_password' => 'NewPassword12345!',
            'new_password_confirmation' => 'MismatchPassword12345!',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['password']);

        $this->staffUser->refresh();
        $this->assertEquals($originalHash, $this->staffUser->password);
    }

    /**
     * 8b. New password identical to current password is rejected.
     */
    public function test_new_password_identical_to_current_password_is_rejected(): void
    {
        $response = $this->actingAs($this->adminUser)->put(route('profile.password.update'), [
            'current_password' => 'AdminPass12345!',
            'new_password' => 'AdminPass12345!',
            'new_password_confirmation' => 'AdminPass12345!',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['password']);
    }

    /**
     * 9. Passwords are securely hashed.
     */
    public function test_passwords_are_securely_hashed(): void
    {
        $newPass = 'UltraSecurePassword2026!';

        $this->actingAs($this->employeeUser)->put(route('profile.password.update'), [
            'current_password' => 'EmployeePass123!',
            'new_password' => $newPass,
            'new_password_confirmation' => $newPass,
        ]);

        $this->employeeUser->refresh();

        // Plain text must NEVER match the stored password string
        $this->assertNotEquals($newPass, $this->employeeUser->password);
        $this->assertTrue(str_starts_with($this->employeeUser->password, '$2y$'));
        $this->assertTrue(Hash::check($newPass, $this->employeeUser->password));
    }

    /**
     * 10. Forgot Password continues working.
     */
    public function test_forgot_password_continues_working(): void
    {
        $response = $this->get(route('password.request'));
        $response->assertStatus(200);
        $response->assertSee('Forgot Password');
        $response->assertSee('name="email"', false);
    }

    /**
     * 11. Email notifications work through existing email infrastructure.
     */
    public function test_email_notifications_work_through_existing_infrastructure(): void
    {
        Notification::fake();

        $newPass = 'NewPasswordNotice2026!';

        $this->actingAs($this->staffUser)->put(route('profile.password.update'), [
            'current_password' => 'StaffPass12345!',
            'new_password' => $newPass,
            'new_password_confirmation' => $newPass,
        ]);

        Notification::assertSentTo($this->staffUser, PasswordChangedNotification::class);
    }

    /**
     * 12. Existing users can log in using their updated credentials.
     */
    public function test_existing_users_can_log_in_using_updated_credentials(): void
    {
        // 1. Update user password
        $newPass = 'UpdatedLoginPass2026!';

        $this->actingAs($this->employeeUser)->put(route('profile.password.update'), [
            'current_password' => 'EmployeePass123!',
            'new_password' => $newPass,
            'new_password_confirmation' => $newPass,
        ]);

        // 2. Log out
        auth()->logout();
        $this->assertFalse(auth()->check());

        // 3. Attempt login with old password -> fails
        $failResp = $this->post('/login', [
            'email' => $this->employeeUser->email,
            'password' => 'EmployeePass123!',
        ]);
        $failResp->assertSessionHasErrors(['email']);
        $this->assertFalse(auth()->check());

        // 4. Attempt login with new password -> succeeds
        $successResp = $this->post('/login', [
            'email' => $this->employeeUser->email,
            'password' => $newPass,
        ]);
        $successResp->assertRedirect();
        $this->assertTrue(auth()->check());
        $this->assertEquals($this->employeeUser->id, auth()->id());
    }
}
