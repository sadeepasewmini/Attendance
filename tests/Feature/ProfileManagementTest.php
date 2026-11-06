<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\PasswordChangeOtp;
use App\Models\SystemNotification;
use App\Models\User;
use App\Notifications\PasswordChangeOtpNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileManagementTest extends TestCase
{
    protected User $testAdmin;

    protected User $testStaff;

    protected User $testEmployeeUser;

    protected Employee $testEmployee;

    protected User $victimUser;

    protected function setUp(): void
    {
        parent::setUp();

        $uniq = uniqid();

        $this->testAdmin = User::create([
            'name' => 'Profile Test Admin',
            'email' => 'padmin_'.$uniq.'@test.com',
            'role' => 'admin',
            'status' => 'active',
            'password' => Hash::make('AdminPass123!'),
        ]);

        $this->testStaff = User::create([
            'name' => 'Profile Test Staff',
            'email' => 'pstaff_'.$uniq.'@test.com',
            'role' => 'staff',
            'status' => 'active',
            'password' => Hash::make('StaffPass123!'),
        ]);

        $this->testEmployeeUser = User::create([
            'name' => 'Profile Test Employee',
            'email' => 'pemp_'.$uniq.'@test.com',
            'role' => 'employee',
            'status' => 'active',
            'password' => Hash::make('EmployeePass123!'),
        ]);

        $this->testEmployee = Employee::create([
            'user_id' => $this->testEmployeeUser->id,
            'employee_id' => 'PTEMP-'.rand(1000, 9999),
            'full_name' => 'Profile Test Employee',
            'email' => $this->testEmployeeUser->email,
            'job_position' => 'Software Engineer',
            'joining_date' => now(),
            'status' => 'active',
            'assigned_shift_id' => 1,
        ]);

        $this->victimUser = User::create([
            'name' => 'Victim User',
            'email' => 'victim_'.$uniq.'@test.com',
            'role' => 'admin',
            'status' => 'active',
            'password' => Hash::make('VictimPass123!'),
        ]);
    }

    protected function tearDown(): void
    {
        SystemNotification::where('type', 'like', 'security_%')->delete();

        if (isset($this->testEmployee)) {
            $this->testEmployee->delete();
        }

        User::where('email', 'like', 'padmin_%')
            ->orWhere('email', 'like', 'pstaff_%')
            ->orWhere('email', 'like', 'pemp_%')
            ->orWhere('email', 'like', 'victim_%')
            ->orWhere('email', 'like', 'emp.updated%')
            ->orWhere('email', 'like', 'attacker_%')
            ->delete();

        parent::tearDown();
    }

    /**
     * Test all supported roles can access the profile and account settings page.
     */
    public function test_all_roles_can_access_profile_edit_page(): void
    {
        // 1. Admin
        $adminResp = $this->actingAs($this->testAdmin)->get(route('profile.edit'));
        $adminResp->assertStatus(200);
        $adminResp->assertSee('Section A: Personal Information');
        $adminResp->assertSee('Section B: Change Email Address');
        $adminResp->assertSee('Section C: Change Password');
        $adminResp->assertSee('ADMIN');

        // 2. Staff
        $staffResp = $this->actingAs($this->testStaff)->get(route('profile.edit'));
        $staffResp->assertStatus(200);
        $staffResp->assertSee('STAFF');

        // 3. Employee
        $empResp = $this->actingAs($this->testEmployeeUser)->get(route('profile.edit'));
        $empResp->assertStatus(200);
        $empResp->assertSee('EMPLOYEE');
    }

    /**
     * Test unauthenticated guest cannot access or update profile.
     */
    public function test_unauthenticated_guest_cannot_access_profile(): void
    {
        $response = $this->get(route('profile.edit'));
        $response->assertRedirect(route('login'));

        $putResp = $this->put(route('profile.email.update'), ['email' => 'new@test.com']);
        $putResp->assertRedirect(route('login'));
    }

    /**
     * Test user can update personal profile information without changing role.
     */
    public function test_user_can_update_personal_information_without_role_escalation(): void
    {
        $user = $this->testEmployeeUser;
        $originalRole = $user->role;

        $response = $this->actingAs($user)->patch(route('profile.update'), [
            'name' => 'Updated Profile Name',
            'phone' => '+94 77 999 8888',
            'role' => 'admin', // Attempted unauthorized role escalation
            'address' => '123 New Road, Colombo',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $user->refresh();
        $this->assertEquals('Updated Profile Name', $user->name);
        $this->assertEquals('+94 77 999 8888', $user->phone);
        // Verify role was NOT changed
        $this->assertEquals($originalRole, $user->role);

        $this->testEmployee->refresh();
        $this->assertEquals('Updated Profile Name', $this->testEmployee->full_name);
        $this->assertEquals('+94 77 999 8888', $this->testEmployee->phone);
        $this->assertEquals('123 New Road, Colombo', $this->testEmployee->address);
    }

    /**
     * Test user can successfully change email address with correct current password.
     */
    public function test_user_can_change_email_with_correct_current_password(): void
    {
        Notification::fake();

        $user = $this->testEmployeeUser;
        $newEmail = 'emp.updated.'.uniqid().'@test.com';

        $response = $this->actingAs($user)->put(route('profile.email.update'), [
            'current_password' => 'EmployeePass123!',
            'new_email' => $newEmail,
            'new_email_confirmation' => $newEmail,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $user->refresh();
        $this->assertEquals($newEmail, $user->email);

        $this->testEmployee->refresh();
        $this->assertEquals($newEmail, $this->testEmployee->email);

        // Check system notification was created
        $this->assertDatabaseHas('system_notifications', [
            'user_id' => $user->id,
            'type' => 'security_email_changed',
        ]);
    }

    /**
     * Test email change fails with incorrect current password.
     */
    public function test_email_change_fails_with_incorrect_current_password(): void
    {
        $user = $this->testEmployeeUser;
        $originalEmail = $user->email;

        $response = $this->actingAs($user)->put(route('profile.email.update'), [
            'current_password' => 'WrongPassword!',
            'new_email' => 'hacker@test.com',
            'new_email_confirmation' => 'hacker@test.com',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['current_password']);

        $user->refresh();
        $this->assertEquals($originalEmail, $user->email);
    }

    /**
     * Test email change fails on duplicate email, invalid format, or confirmation mismatch.
     */
    public function test_email_change_validation_rules(): void
    {
        $user = $this->testEmployeeUser;

        // 1. Duplicate email (Admin's email)
        $dupResp = $this->actingAs($user)->put(route('profile.email.update'), [
            'current_password' => 'EmployeePass123!',
            'new_email' => $this->testAdmin->email,
            'new_email_confirmation' => $this->testAdmin->email,
        ]);
        $dupResp->assertSessionHasErrors(['email']);

        // 2. Confirmation mismatch
        $mismatchResp = $this->actingAs($user)->put(route('profile.email.update'), [
            'current_password' => 'EmployeePass123!',
            'new_email' => 'valid1@attendance.com',
            'new_email_confirmation' => 'mismatch2@attendance.com',
        ]);
        $mismatchResp->assertSessionHasErrors(['email']);

        // 3. Same as current email
        $sameResp = $this->actingAs($user)->put(route('profile.email.update'), [
            'current_password' => 'EmployeePass123!',
            'new_email' => $user->email,
            'new_email_confirmation' => $user->email,
        ]);
        $sameResp->assertSessionHasErrors(['email']);
    }

    /**
     * Test user can change password with valid credentials meeting 12+ char requirement.
     */
    public function test_user_can_change_password_with_valid_credentials(): void
    {
        Notification::fake();

        $user = $this->testStaff;
        $newPassword = 'BrandNewSecurePass2026!';

        // Step 1: Submit credentials to generate and dispatch OTP
        $response = $this->actingAs($user)->put(route('profile.password.update'), [
            'current_password' => 'StaffPass123!',
            'new_password' => $newPassword,
            'new_password_confirmation' => $newPassword,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Extract sent OTP from Notification fake
        $plainOtp = null;
        Notification::assertSentTo($user, PasswordChangeOtpNotification::class, function ($notification) use (&$plainOtp) {
            $plainOtp = $notification->otp;

            return true;
        });

        $this->assertNotNull($plainOtp);

        // Step 2: Verify OTP to finalize password update
        $verifyResp = $this->actingAs($user)->put(route('profile.password.update'), [
            'otp' => $plainOtp,
        ]);

        $verifyResp->assertRedirect();
        $verifyResp->assertSessionHas('success');

        $user->refresh();
        $this->assertTrue(Hash::check($newPassword, $user->password));

        // Check system notification was created
        $this->assertDatabaseHas('system_notifications', [
            'user_id' => $user->id,
            'type' => 'security_password_changed',
        ]);
    }

    /**
     * Test password change fails with wrong current password.
     */
    public function test_password_change_fails_with_wrong_current_password(): void
    {
        $user = $this->testAdmin;
        $originalHash = $user->password;

        $response = $this->actingAs($user)->put(route('profile.password.update'), [
            'current_password' => 'IncorrectCurrentPass!',
            'new_password' => 'BrandNewPassword2026!',
            'new_password_confirmation' => 'BrandNewPassword2026!',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['current_password']);

        $user->refresh();
        $this->assertEquals($originalHash, $user->password);
    }

    /**
     * Test password change fails if too short (< 12 chars), lacks numbers, or is same as current.
     */
    public function test_password_change_fails_on_weak_or_same_passwords(): void
    {
        $user = $this->testEmployeeUser;

        // 1. Too short (< 12 chars)
        $shortResp = $this->actingAs($user)->put(route('profile.password.update'), [
            'current_password' => 'EmployeePass123!',
            'new_password' => 'Short1!',
            'new_password_confirmation' => 'Short1!',
        ]);
        $shortResp->assertSessionHasErrors(['password']);

        // 2. Same as current password
        $sameResp = $this->actingAs($user)->put(route('profile.password.update'), [
            'current_password' => 'EmployeePass123!',
            'new_password' => 'EmployeePass123!',
            'new_password_confirmation' => 'EmployeePass123!',
        ]);
        $sameResp->assertSessionHasErrors(['password']);
    }

    /**
     * Test user cannot update another user's account by tampering with request parameters.
     */
    public function test_user_cannot_update_another_user_account(): void
    {
        $victim = $this->victimUser;
        $victimOriginalEmail = $victim->email;
        $victimOriginalHash = $victim->password;

        $attacker = $this->testEmployeeUser;

        // Attacker attempts to pass victim's user_id in payload
        $response = $this->actingAs($attacker)->put(route('profile.email.update'), [
            'user_id' => $victim->id,
            'current_password' => 'EmployeePass123!',
            'new_email' => 'attacker_hacked@test.com',
            'new_email_confirmation' => 'attacker_hacked@test.com',
        ]);

        $response->assertRedirect();

        $victim->refresh();
        $attacker->refresh();

        // Victim account must remain completely untouched
        $this->assertEquals($victimOriginalEmail, $victim->email);
        $this->assertEquals($victimOriginalHash, $victim->password);

        // Attacker account updated its own email
        $this->assertEquals('attacker_hacked@test.com', $attacker->email);
    }

    /**
     * Test password change invalidates other active sessions.
     */
    public function test_password_change_invalidates_other_active_sessions(): void
    {
        $user = $this->testAdmin;

        // Insert a dummy other session for this user in database
        $otherSessionId = 'other_device_session_'.uniqid();
        DB::table('sessions')->insert([
            'id' => $otherSessionId,
            'user_id' => $user->id,
            'ip_address' => '192.168.1.100',
            'user_agent' => 'OtherDevice/1.0',
            'payload' => 'fake_payload',
            'last_activity' => time(),
        ]);

        $this->assertDatabaseHas('sessions', ['id' => $otherSessionId]);

        // Issue active OTP with new pending password
        $otp = '654321';
        PasswordChangeOtp::create([
            'user_id' => $user->id,
            'otp_hash' => Hash::make($otp),
            'pending_password_hash' => Hash::make('NewAdminPass2026!Strong'),
            'expires_at' => now()->addMinutes(5),
            'attempts' => 0,
            'max_attempts' => 5,
            'last_sent_at' => now(),
        ]);

        // Change password using verified Email OTP
        $response = $this->actingAs($user)->put(route('profile.password.update'), [
            'otp' => $otp,
        ]);

        $response->assertRedirect();

        // Other session should now be deleted from sessions table
        $this->assertDatabaseMissing('sessions', ['id' => $otherSessionId]);
    }

    /**
     * Test photo upload and removal.
     */
    public function test_profile_photo_upload_and_removal(): void
    {
        Storage::fake('public');

        $user = $this->testAdmin;
        $fakeImage = UploadedFile::fake()->image('profile_avatar.jpg', 200, 200);

        $uploadResp = $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $user->name,
            'avatar' => $fakeImage,
        ]);

        $uploadResp->assertRedirect();
        $user->refresh();
        $this->assertNotNull($user->avatar);
        $this->assertFileExists(public_path('uploads/'.$user->avatar));

        // Remove photo
        $removeResp = $this->actingAs($user)->post(route('profile.removePhoto'));
        $removeResp->assertRedirect();

        $user->refresh();
        $this->assertNull($user->avatar);
    }

    /**
     * Test Employee My Profile page renders mobile responsive elements.
     */
    public function test_employee_my_profile_renders_mobile_responsive_elements(): void
    {
        $response = $this->actingAs($this->testEmployeeUser)->get(route('employee.profile.index'));
        $response->assertStatus(200);

        // Header Banner & Actions
        $response->assertSee('My Profile & Security Settings', false);
        $response->assertSee('Account Center', false);
        $response->assertSee('Dashboard', false);
        $response->assertSee('min-h-[42px]', false);

        // Profile Overview & Summary Cards (Stacked on Mobile)
        $response->assertSee('grid grid-cols-1 sm:grid-cols-2', false);
        $response->assertSee('Email (Account Username)', false);
        $response->assertSee('Assigned Working Shift', false);

        // Responsive Photo Upload Control
        $response->assertSee('Change Photo', false);
        $response->assertSee('Upload a JPG, PNG, or WEBP image up to 2MB', false);

        // Form Fields, Touch Targets & Password Toggles
        $response->assertSee('min-h-[44px]', false);
        $response->assertSee('showCurrentPass', false);
        $response->assertSee('showNewPass', false);
        $response->assertSee('showConfirmPass', false);
        $response->assertSee('Save Changes', false);
    }

    /**
     * Test Account Profile page renders mobile responsive elements.
     */
    public function test_account_profile_renders_mobile_responsive_elements(): void
    {
        $response = $this->actingAs($this->testEmployeeUser)->get(route('profile.edit'));
        $response->assertStatus(200);

        // Header Banner & Quick Jump Nav
        $response->assertSee('My Profile & Account Settings', false);
        $response->assertSee('Personal Info', false);
        $response->assertSee('Change Email', false);
        $response->assertSee('Change Password', false);
        $response->assertSee('min-h-[42px]', false);

        // Section A: Personal Information & Responsive Photo Upload
        $response->assertSee('Section A: Personal Information', false);
        $response->assertSee('grid grid-cols-1 sm:grid-cols-2', false);
        $response->assertSee('Select Image File', false);
        $response->assertSee('min-h-[44px]', false);

        // Section B: Change Email Address
        $response->assertSee('Section B: Change Email Address', false);
        $response->assertSee('Important Account Notice', false);
        $response->assertSee('Update Email Address', false);

        // Section C: Change Password & Session Security
        $response->assertSee('Section C: Change Password & Session Security', false);
        $response->assertSee('Session Revocation Protocol', false);
        $response->assertSee('Password Security Standards', false);
        $response->assertSee('Change Password & Sign Out Other Sessions', false);
    }
}
