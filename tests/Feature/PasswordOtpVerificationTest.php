<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\PasswordChangeOtp;
use App\Models\User;
use App\Notifications\PasswordChangedNotification;
use App\Notifications\PasswordChangeOtpNotification;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordOtpVerificationTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;

    protected User $staffUser;

    protected User $employeeUser;

    protected User $projectLeaderUser;

    protected Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $uniq = uniqid();

        // 1. Admin
        $this->adminUser = User::create([
            'name' => 'OTP Test Admin',
            'email' => 'otp_admin_'.$uniq.'@test.com',
            'role' => 'admin',
            'status' => 'active',
            'password' => Hash::make('AdminPass123456!'),
        ]);

        // 2. Staff
        $this->staffUser = User::create([
            'name' => 'OTP Test Staff',
            'email' => 'otp_staff_'.$uniq.'@test.com',
            'role' => 'staff',
            'status' => 'active',
            'password' => Hash::make('StaffPass123456!'),
        ]);

        // 3. Employee
        $this->employeeUser = User::create([
            'name' => 'OTP Test Employee',
            'email' => 'otp_emp_'.$uniq.'@test.com',
            'role' => 'employee',
            'status' => 'active',
            'password' => Hash::make('EmployeePass123!'),
        ]);

        $this->employee = Employee::create([
            'user_id' => $this->employeeUser->id,
            'employee_id' => 'OTP-'.rand(1000, 9999),
            'full_name' => 'OTP Test Employee',
            'email' => $this->employeeUser->email,
            'job_position' => 'Developer',
            'joining_date' => now()->toDateString(),
            'status' => 'active',
        ]);

        // 4. Project Leader User (Role: admin has isProjectLeader() == true)
        $this->projectLeaderUser = User::create([
            'name' => 'OTP Test Project Leader',
            'email' => 'otp_leader_'.$uniq.'@test.com',
            'role' => 'admin',
            'status' => 'active',
            'password' => Hash::make('LeaderPass123456!'),
        ]);
    }

    /**
     * Test Step 1 & 2: User can request OTP with correct current password and new valid password.
     */
    public function test_user_can_request_otp_with_valid_current_password_and_new_password(): void
    {
        Notification::fake();

        $user = $this->adminUser;
        $newPassword = 'BrandNewPassword2026!';

        $response = $this->actingAs($user)->post(route('profile.password.sendOtp'), [
            'current_password' => 'AdminPass123456!',
            'new_password' => $newPassword,
            'new_password_confirmation' => $newPassword,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $response->assertSessionHas('otp_step', true);

        // Verify notification sent with 6-digit plain OTP
        $plainOtp = null;
        Notification::assertSentTo($user, PasswordChangeOtpNotification::class, function ($notification) use (&$plainOtp) {
            $plainOtp = $notification->otp;

            return strlen($notification->otp) === 6 && ctype_digit($notification->otp);
        });

        $this->assertNotNull($plainOtp);

        // Verify record in database: OTP must be hashed, NOT plaintext!
        $otpRecord = PasswordChangeOtp::where('user_id', $user->id)->first();
        $this->assertNotNull($otpRecord);
        $this->assertNotEquals($plainOtp, $otpRecord->otp_hash);
        $this->assertTrue(Hash::check($plainOtp, $otpRecord->otp_hash));
        $this->assertTrue(Hash::check($newPassword, $otpRecord->pending_password_hash));

        // Ensure user password has NOT changed yet at this step
        $user->refresh();
        $this->assertTrue(Hash::check('AdminPass123456!', $user->password));
    }

    /**
     * Test OTP request fails if current password is wrong.
     */
    public function test_otp_request_fails_if_current_password_is_incorrect(): void
    {
        Notification::fake();

        $user = $this->staffUser;

        $response = $this->actingAs($user)->post(route('profile.password.sendOtp'), [
            'current_password' => 'WrongCurrentPassword!',
            'new_password' => 'NewValidPass2026!',
            'new_password_confirmation' => 'NewValidPass2026!',
        ]);

        $response->assertSessionHasErrors(['current_password']);
        Notification::assertNothingSent();
        $this->assertDatabaseMissing('password_change_otps', ['user_id' => $user->id]);
    }

    /**
     * Test OTP request fails if new password is same as current password.
     */
    public function test_otp_request_fails_if_new_password_is_same_as_current(): void
    {
        Notification::fake();

        $user = $this->staffUser;

        $response = $this->actingAs($user)->post(route('profile.password.sendOtp'), [
            'current_password' => 'StaffPass123456!',
            'new_password' => 'StaffPass123456!',
            'new_password_confirmation' => 'StaffPass123456!',
        ]);

        $response->assertSessionHasErrors(['password']);
        Notification::assertNothingSent();
    }

    /**
     * Test OTP request fails if password does not meet complexity (min 12 chars, letters, numbers, confirmed).
     */
    public function test_otp_request_fails_if_password_does_not_meet_standards(): void
    {
        $user = $this->adminUser;

        // 1. Too short (<12 chars)
        $respShort = $this->actingAs($user)->post(route('profile.password.sendOtp'), [
            'current_password' => 'AdminPass123456!',
            'new_password' => 'Short1!',
            'new_password_confirmation' => 'Short1!',
        ]);
        $respShort->assertSessionHasErrors(['password']);

        // 2. Letters only (no numbers)
        $respLettersOnly = $this->actingAs($user)->post(route('profile.password.sendOtp'), [
            'current_password' => 'AdminPass123456!',
            'new_password' => 'AllLettersWithoutNumbersHere',
            'new_password_confirmation' => 'AllLettersWithoutNumbersHere',
        ]);
        $respLettersOnly->assertSessionHasErrors(['password']);

        // 3. Confirmation mismatch
        $respMismatch = $this->actingAs($user)->post(route('profile.password.sendOtp'), [
            'current_password' => 'AdminPass123456!',
            'new_password' => 'ValidPassword123!',
            'new_password_confirmation' => 'DifferentPassword123!',
        ]);
        $respMismatch->assertSessionHasErrors(['password']);
    }

    /**
     * Test Step 3 & 4: Successful OTP verification updates password and hashes it with Hash facade.
     */
    public function test_user_can_verify_otp_and_update_password(): void
    {
        Notification::fake();

        $user = $this->employeeUser;
        $plainOtp = '654321';
        $newPassword = 'BrandNewPassword2026!';

        // Pre-create pending OTP
        PasswordChangeOtp::create([
            'user_id' => $user->id,
            'otp_hash' => Hash::make($plainOtp),
            'pending_password_hash' => Hash::make($newPassword),
            'expires_at' => Carbon::now()->addMinutes(5),
            'attempts' => 0,
            'max_attempts' => 5,
            'last_sent_at' => Carbon::now(),
        ]);

        $response = $this->actingAs($user)->post(route('profile.password.verifyOtp'), [
            'otp' => $plainOtp,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Verify password was updated in DB and matches new password
        $user->refresh();
        $this->assertTrue(Hash::check($newPassword, $user->password));

        // Verify OTP was invalidated / removed
        $this->assertDatabaseMissing('password_change_otps', ['user_id' => $user->id]);

        // Verify confirmation notifications
        $this->assertDatabaseHas('system_notifications', [
            'user_id' => $user->id,
            'type' => 'security_password_changed',
        ]);
        Notification::assertSentTo($user, PasswordChangedNotification::class);
    }

    /**
     * Test invalid OTP increments attempt counter and displays remaining attempts.
     */
    public function test_otp_verification_fails_with_invalid_otp_and_increments_attempts(): void
    {
        $user = $this->staffUser;
        $plainOtp = '123456';

        $otpRecord = PasswordChangeOtp::create([
            'user_id' => $user->id,
            'otp_hash' => Hash::make($plainOtp),
            'pending_password_hash' => Hash::make('NewValidPass2026!'),
            'expires_at' => Carbon::now()->addMinutes(5),
            'attempts' => 0,
            'max_attempts' => 5,
            'last_sent_at' => Carbon::now(),
        ]);

        $response = $this->actingAs($user)->post(route('profile.password.verifyOtp'), [
            'otp' => '999999',
        ]);

        $response->assertSessionHasErrors(['otp']);
        $otpRecord->refresh();
        $this->assertEquals(1, $otpRecord->attempts);

        // User password should NOT be modified
        $user->refresh();
        $this->assertTrue(Hash::check('StaffPass123456!', $user->password));
    }

    /**
     * Test 5th failed OTP attempt invalidates the OTP record.
     */
    public function test_otp_record_is_invalidated_after_5_failed_attempts(): void
    {
        $user = $this->staffUser;
        $plainOtp = '123456';

        PasswordChangeOtp::create([
            'user_id' => $user->id,
            'otp_hash' => Hash::make($plainOtp),
            'pending_password_hash' => Hash::make('NewValidPass2026!'),
            'expires_at' => Carbon::now()->addMinutes(5),
            'attempts' => 4, // 4 prior failures
            'max_attempts' => 5,
            'last_sent_at' => Carbon::now(),
        ]);

        $response = $this->actingAs($user)->post(route('profile.password.verifyOtp'), [
            'otp' => '000000', // 5th failure
        ]);

        $response->assertSessionHas('error');
        // Record must be deleted/invalidated
        $this->assertDatabaseMissing('password_change_otps', ['user_id' => $user->id]);
    }

    /**
     * Test expired OTP (>5 minutes) is rejected and invalidated.
     */
    public function test_expired_otp_cannot_be_verified(): void
    {
        $user = $this->adminUser;
        $plainOtp = '123456';

        PasswordChangeOtp::create([
            'user_id' => $user->id,
            'otp_hash' => Hash::make($plainOtp),
            'pending_password_hash' => Hash::make('NewValidPass2026!'),
            'expires_at' => Carbon::now()->subMinute(), // Expired
            'attempts' => 0,
            'max_attempts' => 5,
            'last_sent_at' => Carbon::now()->subMinutes(6),
        ]);

        $response = $this->actingAs($user)->post(route('profile.password.verifyOtp'), [
            'otp' => $plainOtp,
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('password_change_otps', ['user_id' => $user->id]);

        $user->refresh();
        $this->assertTrue(Hash::check('AdminPass123456!', $user->password));
    }

    /**
     * Test resend OTP rate limiting (60-second cooldown).
     */
    public function test_resend_otp_enforces_60_second_cooldown(): void
    {
        Notification::fake();

        $user = $this->adminUser;

        PasswordChangeOtp::create([
            'user_id' => $user->id,
            'otp_hash' => Hash::make('123456'),
            'pending_password_hash' => Hash::make('NewValidPass2026!'),
            'expires_at' => Carbon::now()->addMinutes(5),
            'attempts' => 0,
            'max_attempts' => 5,
            'last_sent_at' => Carbon::now()->subSeconds(20), // 20s ago (< 60s)
        ]);

        $response = $this->actingAs($user)->post(route('profile.password.resendOtp'));

        $response->assertSessionHas('error');
        Notification::assertNothingSent();
    }

    /**
     * Test resend OTP generates a new OTP after 60-second cooldown has passed.
     */
    public function test_resend_otp_generates_new_otp_after_cooldown(): void
    {
        Notification::fake();

        $user = $this->adminUser;

        $originalRecord = PasswordChangeOtp::create([
            'user_id' => $user->id,
            'otp_hash' => Hash::make('111111'),
            'pending_password_hash' => Hash::make('NewValidPass2026!'),
            'expires_at' => Carbon::now()->addMinutes(3),
            'attempts' => 2,
            'max_attempts' => 5,
            'last_sent_at' => Carbon::now()->subSeconds(65), // Cooldown passed
        ]);

        $response = $this->actingAs($user)->post(route('profile.password.resendOtp'));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        Notification::assertSentTo($user, PasswordChangeOtpNotification::class);

        $originalRecord->refresh();
        // Attempts reset to 0 and hash regenerated
        $this->assertEquals(0, $originalRecord->attempts);
        $this->assertFalse(Hash::check('111111', $originalRecord->otp_hash));
    }

    /**
     * Test password change invalidates all other active sessions in the database.
     */
    public function test_password_change_invalidates_all_other_active_sessions(): void
    {
        $user = $this->adminUser;
        $plainOtp = '789123';
        $newPassword = 'BrandNewPassword2026!';

        $otherSessionId = 'device_session_'.uniqid();
        DB::table('sessions')->insert([
            'id' => $otherSessionId,
            'user_id' => $user->id,
            'ip_address' => '10.0.0.1',
            'user_agent' => 'Mobile Safari',
            'payload' => 'payload_data',
            'last_activity' => time(),
        ]);

        $this->assertDatabaseHas('sessions', ['id' => $otherSessionId]);

        PasswordChangeOtp::create([
            'user_id' => $user->id,
            'otp_hash' => Hash::make($plainOtp),
            'pending_password_hash' => Hash::make($newPassword),
            'expires_at' => Carbon::now()->addMinutes(5),
            'attempts' => 0,
            'max_attempts' => 5,
            'last_sent_at' => Carbon::now(),
        ]);

        $response = $this->actingAs($user)->post(route('profile.password.verifyOtp'), [
            'otp' => $plainOtp,
        ]);

        $response->assertRedirect();

        // Other session must be deleted
        $this->assertDatabaseMissing('sessions', ['id' => $otherSessionId]);
    }

    /**
     * Test OTP flow functions seamlessly for all 4 roles: Admin, Staff, Project Leader, Employee.
     */
    public function test_otp_flow_works_for_all_four_roles(): void
    {
        $roles = [
            'Admin' => $this->adminUser,
            'Staff' => $this->staffUser,
            'Employee' => $this->employeeUser,
            'ProjectLeader' => $this->projectLeaderUser,
        ];

        foreach ($roles as $roleName => $user) {
            Notification::fake();
            $newPassword = "UpdatedPass2026!{$roleName}";

            // 1. Send OTP
            $sendResp = $this->actingAs($user)->post(route('profile.password.sendOtp'), [
                'current_password' => $user->is($this->adminUser) ? 'AdminPass123456!' :
                    ($user->is($this->staffUser) ? 'StaffPass123456!' :
                    ($user->is($this->employeeUser) ? 'EmployeePass123!' : 'LeaderPass123456!')),
                'new_password' => $newPassword,
                'new_password_confirmation' => $newPassword,
            ]);
            $sendResp->assertRedirect();
            $sendResp->assertSessionHas('success');

            $plainOtp = null;
            Notification::assertSentTo($user, PasswordChangeOtpNotification::class, function ($n) use (&$plainOtp) {
                $plainOtp = $n->otp;

                return true;
            });
            $this->assertNotNull($plainOtp, "OTP should be generated for {$roleName}");

            // 2. Verify OTP
            $verifyResp = $this->actingAs($user)->post(route('profile.password.verifyOtp'), [
                'otp' => $plainOtp,
            ]);
            $verifyResp->assertRedirect();
            $verifyResp->assertSessionHas('success');

            $user->refresh();
            $this->assertTrue(Hash::check($newPassword, $user->password), "Password should update for {$roleName}");
        }
    }

    /**
     * Test forgot password routes remain functional and completely unaffected.
     */
    public function test_forgot_password_routes_remain_functional(): void
    {
        // 1. Forgot password request page is accessible
        $forgotResp = $this->get(route('password.request'));
        $forgotResp->assertStatus(200);
        $forgotResp->assertSee('Forgot Password');

        // 2. Reset password route is accessible
        $resetResp = $this->get(route('password.reset', ['token' => 'dummy_token']));
        $resetResp->assertStatus(200);
    }

    /**
     * Test employee profile update rejects direct password updates without OTP.
     */
    public function test_employee_profile_rejects_direct_password_updates_without_otp(): void
    {
        $employeeUser = $this->employeeUser;
        $originalHash = $employeeUser->password;

        $response = $this->actingAs($employeeUser)->post(route('employee.profile.update'), [
            'current_password' => 'EmployeePass123!',
            'new_password' => 'AttemptDirectPasswordChange123!',
            'new_password_confirmation' => 'AttemptDirectPasswordChange123!',
            'phone' => '+94 77 999 8888',
        ]);

        // Must redirect to profile.edit with security info notice
        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHas('info');

        // Password must NOT be changed directly
        $employeeUser->refresh();
        $this->assertEquals($originalHash, $employeeUser->password);
        $this->assertEquals('+94 77 999 8888', $employeeUser->phone);
    }
}
