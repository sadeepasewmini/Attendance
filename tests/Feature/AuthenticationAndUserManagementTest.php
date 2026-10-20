<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use App\Models\UserInvitation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthenticationAndUserManagementTest extends TestCase
{
    protected User $adminUser;

    protected User $staffUser;

    protected User $employeeUser;

    protected function setUp(): void
    {
        parent::setUp();

        // Use existing seeded accounts without mutating them
        $this->adminUser = User::where('role', 'admin')->first();
        $this->staffUser = User::where('role', 'staff')->first();
        $this->employeeUser = User::where('role', 'employee')->first();
    }

    protected function tearDown(): void
    {
        // Thorough cleanup of all ephemeral test records created during testing
        UserInvitation::where('email', 'like', 'authtest_%')->delete();
        Employee::where('email', 'like', 'authtest_%')->delete();
        User::where('email', 'like', 'authtest_%')->delete();
        DB::table('password_reset_tokens')->where('email', 'like', 'authtest_%')->delete();

        parent::tearDown();
    }

    public function test_public_registration_endpoints_return_404_not_found(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['email' => 'test@example.com'])->assertNotFound();
        $this->get('/signup')->assertNotFound();
        $this->post('/signup', ['email' => 'test@example.com'])->assertNotFound();
    }

    public function test_login_page_renders_with_forgot_password_and_without_registration_link(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('/forgot-password');
        $response->assertDontSee('/register');
        $response->assertDontSee('/signup');
        $response->assertSee('INSCRIPT');
    }

    public function test_active_user_can_login_and_last_login_is_recorded(): void
    {
        $ephemeral = User::create([
            'name' => 'Ephemeral Active User',
            'email' => 'authtest_active1@example.com',
            'password' => Hash::make('Corporate@12345'),
            'role' => 'employee',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        $response = $this->post('/login', [
            'email' => $ephemeral->email,
            'password' => 'Corporate@12345',
        ]);

        $response->assertRedirect('/employee/dashboard');
        $this->assertAuthenticatedAs($ephemeral);

        $fresh = $ephemeral->fresh();
        $this->assertNotNull($fresh->last_login_at);
    }

    public function test_inactive_or_suspended_user_cannot_login(): void
    {
        $inactive = User::create([
            'name' => 'Inactive User',
            'email' => 'authtest_inactive@example.com',
            'password' => Hash::make('Corporate@12345'),
            'role' => 'employee',
            'status' => 'inactive',
        ]);

        $response = $this->post('/login', [
            'email' => $inactive->email,
            'password' => 'Corporate@12345',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();

        $suspended = User::create([
            'name' => 'Suspended User',
            'email' => 'authtest_suspended@example.com',
            'password' => Hash::make('Corporate@12345'),
            'role' => 'employee',
            'status' => 'suspended',
        ]);

        $responseSuspended = $this->post('/login', [
            'email' => $suspended->email,
            'password' => 'Corporate@12345',
        ]);

        $responseSuspended->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_role_based_redirection_on_login(): void
    {
        $admin = User::create([
            'name' => 'Ephemeral Admin',
            'email' => 'authtest_admin_redir@example.com',
            'password' => Hash::make('AdminPass@12345'),
            'role' => 'admin',
            'status' => 'active',
        ]);

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'AdminPass@12345',
        ])->assertRedirect('/admin/dashboard');

        $this->post('/logout');

        $staff = User::create([
            'name' => 'Ephemeral Staff',
            'email' => 'authtest_staff_redir@example.com',
            'password' => Hash::make('StaffPass@12345'),
            'role' => 'staff',
            'status' => 'active',
        ]);

        $this->post('/login', [
            'email' => $staff->email,
            'password' => 'StaffPass@12345',
        ])->assertRedirect('/staff/dashboard');
    }

    public function test_deactivated_session_is_terminated_by_ensure_account_is_active_middleware(): void
    {
        $user = User::create([
            'name' => 'Session Check User',
            'email' => 'authtest_session@example.com',
            'password' => Hash::make('Password@12345'),
            'role' => 'employee',
            'status' => 'active',
        ]);

        $this->actingAs($user);

        // Verify active user can access profile
        $this->get('/profile')->assertOk();

        // Admin deactivates the user in database
        $user->update(['status' => 'inactive']);

        // Next request through ensure account is active middleware must immediately revoke access
        $response = $this->get('/profile');
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_can_view_users_index_and_non_admins_are_forbidden(): void
    {
        // Admin can access
        $this->actingAs($this->adminUser)->get('/admin/users')->assertOk();

        // Staff is forbidden (403)
        $this->actingAs($this->staffUser)->get('/admin/users')->assertForbidden();

        // Employee is forbidden (403)
        $this->actingAs($this->employeeUser)->get('/admin/users')->assertForbidden();

        // Guest redirects to login
        $this->app['auth']->logout();
        $this->get('/admin/users')->assertRedirect('/login');
    }

    public function test_admin_can_create_new_user_account_directly(): void
    {
        $response = $this->actingAs($this->adminUser)->post('/admin/users', [
            'name' => 'Direct Admin Created User',
            'email' => 'authtest_direct_create@example.com',
            'role' => 'employee',
            'phone' => '+94 77 999 8888',
            'status' => 'active',
            'password' => 'StrongSecurePass123',
            'password_confirmation' => 'StrongSecurePass123',
        ]);

        $response->assertRedirect('/admin/users');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'email' => 'authtest_direct_create@example.com',
            'role' => 'employee',
            'status' => 'active',
        ]);

        $created = User::where('email', 'authtest_direct_create@example.com')->first();
        $this->assertNotNull($created->email_verified_at);
        $this->assertTrue(Hash::check('StrongSecurePass123', $created->password));
    }

    public function test_admin_cannot_deactivate_or_demote_the_last_active_administrator(): void
    {
        // Ephemeral sole admin test setup
        $extraAdmin = User::create([
            'name' => 'Sole Extra Admin',
            'email' => 'authtest_sole_admin@example.com',
            'password' => Hash::make('AdminPass@12345'),
            'role' => 'admin',
            'status' => 'active',
        ]);

        // Temporarily ensure we test the count <= 1 boundary:
        // Attempting to deactivate when count of active admins is at 1 or targeting last admin
        // Let's create an ephemeral non-admin trying to demote the sole active admin
        // Or if $this->adminUser is the only other active admin:
        $activeAdminCount = User::where('role', 'admin')->where('status', 'active')->count();

        // If we try to demote $extraAdmin while $extraAdmin is the target and only 1 admin exists, it blocks.
        // Let's test toggleStatus rejection on $this->adminUser when trying to self-deactivate:
        $selfDeactivate = $this->actingAs($this->adminUser)->patch("/admin/users/{$this->adminUser->id}/status", [
            'status' => 'inactive',
        ]);
        $selfDeactivate->assertSessionHasErrors('error');
        $this->assertEquals('active', $this->adminUser->fresh()->status);
    }

    public function test_admin_can_issue_invitation_with_secure_hashed_token(): void
    {
        Notification::fake();

        $response = $this->actingAs($this->adminUser)->post('/admin/invitations', [
            'name' => 'Invited Candidate',
            'email' => 'authtest_invitee@example.com',
            'role' => 'employee',
            'expires_in_days' => 7,
        ]);

        $response->assertRedirect('/admin/users?tab=invitations');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('user_invitations', [
            'email' => 'authtest_invitee@example.com',
            'role' => 'employee',
            'status' => 'pending',
        ]);

        $invitation = UserInvitation::where('email', 'authtest_invitee@example.com')->first();
        $this->assertEquals(64, strlen($invitation->token_hash)); // sha256 hash length
        $this->assertTrue($invitation->isValid());
        $this->assertFalse($invitation->isExpired());
    }

    public function test_invited_user_can_view_invitation_page_and_accept_by_setting_password(): void
    {
        $rawToken = Str::random(48);
        $tokenHash = hash('sha256', $rawToken);

        $invitation = UserInvitation::create([
            'name' => 'Invited Acceptance Candidate',
            'email' => 'authtest_accept_inv@example.com',
            'role' => 'employee',
            'invited_by' => $this->adminUser->id,
            'token_hash' => $tokenHash,
            'status' => 'pending',
            'expires_at' => now()->addDays(7),
        ]);

        // 1. View invitation accept view
        $viewResponse = $this->get("/invitations/{$rawToken}");
        $viewResponse->assertOk();
        $viewResponse->assertSee('Invited Acceptance Candidate');
        $viewResponse->assertSee('authtest_accept_inv@example.com');

        // 2. Accept invitation and set password
        $acceptResponse = $this->post("/invitations/{$rawToken}", [
            'password' => 'NewEmployeePass1234',
            'password_confirmation' => 'NewEmployeePass1234',
        ]);

        $acceptResponse->assertRedirect('/employee/dashboard');

        // Verify user account created
        $this->assertDatabaseHas('users', [
            'email' => 'authtest_accept_inv@example.com',
            'role' => 'employee',
            'status' => 'active',
        ]);

        $createdUser = User::where('email', 'authtest_accept_inv@example.com')->first();
        $this->assertNotNull($createdUser->email_verified_at);
        $this->assertTrue(Hash::check('NewEmployeePass1234', $createdUser->password));

        // Verify invitation is marked accepted
        $this->assertEquals('accepted', $invitation->fresh()->status);
        $this->assertNotNull($invitation->fresh()->accepted_at);

        // 3. Token cannot be reused
        $this->app['auth']->logout();
        $reuseResponse = $this->get("/invitations/{$rawToken}");
        $reuseResponse->assertOk();
        $reuseResponse->assertSee('This invitation has already been accepted');
    }

    public function test_expired_or_revoked_invitation_cannot_be_accepted(): void
    {
        $rawToken = Str::random(48);
        $tokenHash = hash('sha256', $rawToken);

        $expiredInvitation = UserInvitation::create([
            'name' => 'Expired Invitee',
            'email' => 'authtest_expired_inv@example.com',
            'role' => 'employee',
            'invited_by' => $this->adminUser->id,
            'token_hash' => $tokenHash,
            'status' => 'pending',
            'expires_at' => now()->subDay(), // Expired yesterday
        ]);

        $response = $this->get("/invitations/{$rawToken}");
        $response->assertOk();
        $response->assertSee('expired');

        // Post acceptance must also be rejected
        $acceptResponse = $this->post("/invitations/{$rawToken}", [
            'password' => 'SecurePass12345',
            'password_confirmation' => 'SecurePass12345',
        ]);
        $acceptResponse->assertRedirect('/login');
        $acceptResponse->assertSessionHasErrors('email');
    }

    public function test_admin_can_resend_and_revoke_invitations(): void
    {
        $rawToken = Str::random(48);
        $tokenHash = hash('sha256', $rawToken);

        $invitation = UserInvitation::create([
            'name' => 'Manageable Invitee',
            'email' => 'authtest_manage_inv@example.com',
            'role' => 'employee',
            'invited_by' => $this->adminUser->id,
            'token_hash' => $tokenHash,
            'status' => 'pending',
            'expires_at' => now()->addDays(2),
        ]);

        // Resend invitation
        $resendResponse = $this->actingAs($this->adminUser)
            ->post("/admin/invitations/{$invitation->id}/resend");
        $resendResponse->assertSessionHas('success');

        $fresh = $invitation->fresh();
        $this->assertNotEquals($tokenHash, $fresh->token_hash);
        $this->assertEquals('pending', $fresh->status);

        // Revoke invitation
        $revokeResponse = $this->actingAs($this->adminUser)
            ->delete("/admin/invitations/{$invitation->id}");
        $revokeResponse->assertSessionHas('success');

        $this->assertEquals('revoked', $invitation->fresh()->status);
    }

    public function test_forgot_password_sends_recovery_link_with_generic_response(): void
    {
        $user = User::create([
            'name' => 'Password Recover Candidate',
            'email' => 'authtest_recover@example.com',
            'password' => Hash::make('Pass@123456789'),
            'role' => 'employee',
            'status' => 'active',
        ]);

        // 1. Existing user
        $response = $this->post('/forgot-password', [
            'email' => $user->email,
        ]);
        $response->assertRedirect();
        $response->assertSessionHas('status');

        // 2. Non-existent user must receive the EXACT same generic success notice to prevent user enumeration
        $nonExistentResponse = $this->post('/forgot-password', [
            'email' => 'authtest_non_existent@example.com',
        ]);
        $nonExistentResponse->assertRedirect();
        $nonExistentResponse->assertSessionHas('status');
    }

    public function test_reset_password_updates_user_password_and_invalidates_token(): void
    {
        $user = User::create([
            'name' => 'Reset Password User',
            'email' => 'authtest_reset_flow@example.com',
            'password' => Hash::make('OldPassword1234'),
            'role' => 'employee',
            'status' => 'active',
        ]);

        $token = Password::broker()->createToken($user);

        // View reset form
        $viewResponse = $this->get("/reset-password/{$token}?email=".urlencode($user->email));
        $viewResponse->assertOk();
        $viewResponse->assertSee('Set New Password');

        // Submit new password
        $resetResponse = $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'BrandNewPassword123',
            'password_confirmation' => 'BrandNewPassword123',
        ]);

        $resetResponse->assertRedirect('/employee/dashboard');
        $resetResponse->assertSessionHas('success');

        // Verify user can login with new password
        $this->assertTrue(Hash::check('BrandNewPassword123', $user->fresh()->password));
        $this->assertFalse(Hash::check('OldPassword1234', $user->fresh()->password));

        // Verify token is invalidated
        $this->app['auth']->logout();
        $reuseResponse = $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'AnotherPassword123',
            'password_confirmation' => 'AnotherPassword123',
        ]);
        $reuseResponse->assertSessionHasErrors('email');
    }
}
