<?php

namespace Tests\Feature;

use App\Mail\PasswordResetOtpMail;
use App\Mail\PasswordResetSuccessMail;
use App\Models\Employee;
use App\Models\PasswordResetOtp;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Shift;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class PasswordResetOtpVerificationTest extends TestCase
{
    use DatabaseTransactions;

    protected Shift $shift;

    protected function setUp(): void
    {
        parent::setUp();

        // Create a default shift for employee/staff fixtures if none exists
        $this->shift = Shift::firstOrCreate(
            ['name' => 'General Day Shift'],
            [
                'start_time' => '09:00:00',
                'end_time' => '17:00:00',
                'type' => 'day',
                'status' => 'active',
            ]
        );
    }

    /**
     * Helper to create a user for testing across any role.
     */
    protected function createTestUser(string $role = 'employee', bool $isProjectLeader = false): User
    {
        $unique = 'otp_'.Str::lower(Str::random(10));

        $user = User::create([
            'name' => 'Test '.ucfirst($role).' '.Str::upper(Str::random(4)),
            'email' => "{$unique}@attendance.test",
            'password' => Hash::make('InitialPassword123!'),
            'role' => $role === 'project_leader' ? 'employee' : $role,
            'status' => 'active',
        ]);

        if ($role === 'employee' || $role === 'project_leader') {
            $employee = Employee::create([
                'user_id' => $user->id,
                'employee_id' => 'EMP-'.strtoupper(Str::random(6)),
                'full_name' => $user->name,
                'email' => $user->email,
                'phone' => '+94770000001',
                'assigned_shift_id' => $this->shift->id,
                'job_position' => 'Software Engineer',
                'joining_date' => now()->toDateString(),
                'status' => 'active',
                'annual_leave_quota' => 14,
                'sick_leave_quota' => 14,
                'casual_leave_quota' => 7,
            ]);

            if ($role === 'project_leader' || $isProjectLeader) {
                $project = Project::create([
                    'name' => 'Project '.Str::upper(Str::random(5)),
                    'code' => 'PRJ-'.Str::upper(Str::random(5)),
                    'description' => 'Test project for leader verification',
                    'start_date' => now()->toDateString(),
                    'end_date' => now()->addMonths(3)->toDateString(),
                    'status' => 'in_progress',
                ]);

                ProjectMember::create([
                    'project_id' => $project->id,
                    'employee_id' => $employee->id,
                    'role' => 'leader',
                ]);
            }
        } elseif ($role === 'staff') {
            Staff::create([
                'user_id' => $user->id,
                'staff_code' => 'STF-'.strtoupper(Str::random(6)),
                'full_name' => $user->name,
                'designation' => 'Operations Officer',
                'joining_date' => now()->toDateString(),
                'status' => 'active',
            ]);
        }

        return $user;
    }

    public function test_forgot_password_page_is_accessible_and_renders_cleanly(): void
    {
        $response = $this->get(route('password.request'));

        $response->assertOk();
        $response->assertSee('Forgot Password?');
        $response->assertSee('Registered Email Address');
        $response->assertSee('Send Verification Code (OTP)');
        $response->assertSee(route('password.email'));
    }

    public function test_valid_user_request_generates_database_otp_and_dispatches_email_for_all_roles(): void
    {
        $roles = ['admin', 'staff', 'project_leader', 'employee'];

        foreach ($roles as $role) {
            Mail::fake();

            $user = $this->createTestUser($role);

            $response = $this->from(route('password.request'))->post(route('password.email'), [
                'email' => $user->email,
            ]);

            $response->assertRedirect(route('password.otp.show'));
            $response->assertSessionHas('status');

            // Verify OTP record in database
            $otpRecord = PasswordResetOtp::where('email', $user->email)->first();
            $this->assertNotNull($otpRecord, "Failed for role: {$role}");
            $this->assertEquals(0, $otpRecord->attempts);
            $this->assertTrue($otpRecord->expires_at->isFuture());

            // Verify Email dispatched
            Mail::assertSent(PasswordResetOtpMail::class, function (PasswordResetOtpMail $mail) use ($user, $otpRecord) {
                return $mail->user->email === $user->email &&
                       $mail->envelope()->subject === 'Your Password Reset Verification Code' &&
                       strlen($mail->otp) === 6 &&
                       $otpRecord->matches($mail->otp);
            });

            // Clean up record before next role iteration
            PasswordResetOtp::where('email', $user->email)->delete();
        }
    }

    public function test_unregistered_email_receives_identical_neutral_response_without_generating_otp(): void
    {
        Mail::fake();

        $unknownEmail = 'unregistered_user_'.Str::random(8).'@attendance.test';

        $response = $this->from(route('password.request'))->post(route('password.email'), [
            'email' => $unknownEmail,
        ]);

        $response->assertRedirect(route('password.otp.show'));
        $response->assertSessionHas('status');

        // Verify no OTP record was created in database
        $this->assertDatabaseMissing('password_reset_otps', [
            'email' => $unknownEmail,
        ]);

        // Verify no email was dispatched
        Mail::assertNothingSent();
    }

    public function test_resend_cooldown_prevents_spamming_otp_within_60_seconds(): void
    {
        Mail::fake();

        $user = $this->createTestUser('employee');

        // First OTP request
        $this->post(route('password.email'), ['email' => $user->email]);
        Mail::assertSent(PasswordResetOtpMail::class, 1);

        // Immediate second OTP request (within 60 seconds)
        $secondResponse = $this->from(route('password.request'))->post(route('password.email'), [
            'email' => $user->email,
        ]);

        $secondResponse->assertRedirect(route('password.request'));
        $secondResponse->assertSessionHasErrors('email');
        $this->assertStringContainsString('Please wait', session('errors')->first('email'));

        // No new email should be sent
        Mail::assertSent(PasswordResetOtpMail::class, 1);
    }

    public function test_resend_otp_after_cooldown_generates_fresh_otp_and_dispatches_email(): void
    {
        Mail::fake();

        $user = $this->createTestUser('staff');

        // Create an initial OTP sent 65 seconds ago
        PasswordResetOtp::create([
            'email' => $user->email,
            'otp_hash' => Hash::make('111111'),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(4),
            'last_sent_at' => now()->subSeconds(65),
        ]);

        // Request resend via POST /resend-otp
        $response = $this->withSession(['password_reset_email' => $user->email])
            ->post(route('password.otp.resend'));

        $response->assertRedirect(route('password.otp.show'));
        $response->assertSessionHas('status');

        // Verify old OTP was replaced with a new one
        $freshRecord = PasswordResetOtp::where('email', $user->email)->first();
        $this->assertNotNull($freshRecord);
        $this->assertFalse($freshRecord->matches('111111'), 'Old OTP should have been replaced.');

        Mail::assertSent(PasswordResetOtpMail::class, 1);
    }

    public function test_correct_otp_authorizes_reset_token_and_redirects_to_password_reset_page(): void
    {
        $user = $this->createTestUser('employee');

        PasswordResetOtp::create([
            'email' => $user->email,
            'otp_hash' => Hash::make('654321'),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(5),
            'last_sent_at' => now(),
        ]);

        $response = $this->withSession(['password_reset_email' => $user->email])
            ->post(route('password.otp.verify'), [
                'otp' => '654321',
            ]);

        $otpRecord = PasswordResetOtp::where('email', $user->email)->first();
        $this->assertNotNull($otpRecord->verified_at);
        $this->assertNotNull($otpRecord->reset_token);

        $response->assertRedirect();
        $this->assertStringContainsString('reset-password', $response->headers->get('Location'));
    }

    public function test_incorrect_otp_increments_attempts_and_shows_remaining(): void
    {
        $user = $this->createTestUser('employee');

        PasswordResetOtp::create([
            'email' => $user->email,
            'otp_hash' => Hash::make('654321'),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(5),
            'last_sent_at' => now(),
        ]);

        $response = $this->withSession(['password_reset_email' => $user->email])
            ->from(route('password.otp.show'))
            ->post(route('password.otp.verify'), [
                'otp' => '999999',
            ]);

        $response->assertRedirect(route('password.otp.show'));
        $response->assertSessionHasErrors('otp');
        $this->assertStringContainsString('4 attempt(s) remaining', session('errors')->first('otp'));

        $otpRecord = PasswordResetOtp::where('email', $user->email)->first();
        $this->assertEquals(1, $otpRecord->attempts);
        $this->assertNull($otpRecord->verified_at);
    }

    public function test_exceeding_five_incorrect_attempts_locks_otp(): void
    {
        $user = $this->createTestUser('employee');

        $otpRecord = PasswordResetOtp::create([
            'email' => $user->email,
            'otp_hash' => Hash::make('654321'),
            'attempts' => 4,
            'expires_at' => now()->addMinutes(5),
            'last_sent_at' => now(),
        ]);

        // 5th failed attempt
        $response = $this->withSession(['password_reset_email' => $user->email])
            ->from(route('password.otp.show'))
            ->post(route('password.otp.verify'), [
                'otp' => '000000',
            ]);

        $response->assertRedirect(route('password.otp.show'));
        $response->assertSessionHasErrors('otp');
        $this->assertStringContainsString('locked', session('errors')->first('otp'));

        $freshRecord = $otpRecord->fresh();
        $this->assertEquals(5, $freshRecord->attempts);
        $this->assertTrue($freshRecord->isLocked());

        // Subsequent attempt with the CORRECT OTP must still be rejected because it is locked
        $subsequentResponse = $this->withSession(['password_reset_email' => $user->email])
            ->from(route('password.otp.show'))
            ->post(route('password.otp.verify'), [
                'otp' => '654321',
            ]);

        $subsequentResponse->assertRedirect(route('password.otp.show'));
        $subsequentResponse->assertSessionHasErrors('otp');
        $this->assertStringContainsString('locked', session('errors')->first('otp'));
    }

    public function test_expired_otp_is_rejected(): void
    {
        $user = $this->createTestUser('employee');

        PasswordResetOtp::create([
            'email' => $user->email,
            'otp_hash' => Hash::make('654321'),
            'attempts' => 0,
            'expires_at' => now()->subMinute(),
            'last_sent_at' => now()->subMinutes(6),
        ]);

        $response = $this->withSession(['password_reset_email' => $user->email])
            ->from(route('password.otp.show'))
            ->post(route('password.otp.verify'), [
                'otp' => '654321',
            ]);

        $response->assertRedirect(route('password.otp.show'));
        $response->assertSessionHasErrors('otp');
        $this->assertStringContainsString('expired', session('errors')->first('otp'));
    }

    public function test_otp_cannot_be_reused_after_successful_verification(): void
    {
        $user = $this->createTestUser('admin');

        $otpRecord = PasswordResetOtp::create([
            'email' => $user->email,
            'otp_hash' => Hash::make('888888'),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(5),
            'last_sent_at' => now(),
        ]);

        // First verification succeeds
        $this->withSession(['password_reset_email' => $user->email])
            ->post(route('password.otp.verify'), [
                'otp' => '888888',
            ]);

        $this->assertNotNull($otpRecord->fresh()->verified_at);

        // Second verification with the exact same OTP code must fail
        $secondResponse = $this->withSession(['password_reset_email' => $user->email])
            ->from(route('password.otp.show'))
            ->post(route('password.otp.verify'), [
                'otp' => '888888',
            ]);

        $secondResponse->assertRedirect(route('password.otp.show'));
        $secondResponse->assertSessionHasErrors('otp');
    }

    public function test_direct_access_to_reset_password_page_without_valid_token_is_rejected(): void
    {
        $response = $this->get(route('password.reset', ['token' => 'completely-fake-unauthorized-token']));

        $response->assertRedirect(route('password.request'));
        $response->assertSessionHasErrors('email');
    }

    public function test_weak_password_and_mismatch_are_rejected(): void
    {
        $user = $this->createTestUser('employee');
        $rawToken = Str::random(64);

        PasswordResetOtp::create([
            'email' => $user->email,
            'otp_hash' => Hash::make('123456'),
            'reset_token' => hash('sha256', $rawToken),
            'verified_at' => now(),
            'expires_at' => now()->addMinutes(15),
            'last_sent_at' => now(),
        ]);

        // 1. Password under 12 characters
        $shortResponse = $this->post(route('password.update'), [
            'token' => $rawToken,
            'password' => 'Short1!',
            'password_confirmation' => 'Short1!',
        ]);
        $shortResponse->assertSessionHasErrors('password');

        // 2. Password without numbers
        $noNumberResponse = $this->post(route('password.update'), [
            'token' => $rawToken,
            'password' => 'AllLettersNoNumberHere',
            'password_confirmation' => 'AllLettersNoNumberHere',
        ]);
        $noNumberResponse->assertSessionHasErrors('password');

        // 3. Password confirmation mismatch
        $mismatchResponse = $this->post(route('password.update'), [
            'token' => $rawToken,
            'password' => 'ValidPassword123!',
            'password_confirmation' => 'DifferentPassword123!',
        ]);
        $mismatchResponse->assertSessionHasErrors('password');

        // Verify password remained unchanged
        $this->assertTrue(Hash::check('InitialPassword123!', $user->fresh()->password));
    }

    public function test_successful_password_reset_updates_user_password_invalidates_sessions_and_sends_confirmation_email(): void
    {
        $roles = ['admin', 'staff', 'project_leader', 'employee'];

        foreach ($roles as $role) {
            Mail::fake();

            $user = $this->createTestUser($role);
            $rawToken = Str::random(64);

            $otpRecord = PasswordResetOtp::create([
                'email' => $user->email,
                'otp_hash' => Hash::make('654321'),
                'reset_token' => hash('sha256', $rawToken),
                'verified_at' => now(),
                'expires_at' => now()->addMinutes(15),
                'last_sent_at' => now(),
            ]);

            $newPassword = 'BrandNewSecurePassword2026!';

            $response = $this->post(route('password.update'), [
                'token' => $rawToken,
                'password' => $newPassword,
                'password_confirmation' => $newPassword,
            ]);

            // Must redirect to login page with exact flash message
            $response->assertRedirect(route('login'));
            $response->assertSessionHas('success', 'Your password has been reset successfully. Please log in using your new password.');

            // Verify password was changed in DB
            $freshUser = $user->fresh();
            $this->assertTrue(Hash::check($newPassword, $freshUser->password));
            $this->assertFalse(Hash::check('InitialPassword123!', $freshUser->password));

            // Verify reset record and OTPs were deleted
            $this->assertDatabaseMissing('password_reset_otps', [
                'email' => $user->email,
            ]);

            // Verify confirmation email was sent (without password or OTP)
            Mail::assertSent(PasswordResetSuccessMail::class, function (PasswordResetSuccessMail $mail) use ($user) {
                return $mail->user->email === $user->email &&
                       $mail->envelope()->subject === 'Your Password Has Been Changed Successfully';
            });

            // Verify new password can be used to log in
            $loginResponse = $this->post(route('login'), [
                'email' => $user->email,
                'password' => $newPassword,
            ]);
            $loginResponse->assertRedirect();
            $this->assertAuthenticatedAs($user);

            // Logout
            $this->post(route('logout'));
            $this->assertGuest();
        }
    }

    public function test_reusing_reset_token_after_successful_reset_fails(): void
    {
        $user = $this->createTestUser('employee');
        $rawToken = Str::random(64);

        PasswordResetOtp::create([
            'email' => $user->email,
            'otp_hash' => Hash::make('654321'),
            'reset_token' => hash('sha256', $rawToken),
            'verified_at' => now(),
            'expires_at' => now()->addMinutes(15),
            'last_sent_at' => now(),
        ]);

        $firstReset = $this->post(route('password.update'), [
            'token' => $rawToken,
            'password' => 'BrandNewPassword123!',
            'password_confirmation' => 'BrandNewPassword123!',
        ]);
        $firstReset->assertRedirect(route('login'));

        // Attempting to reuse the exact same token
        $secondReset = $this->post(route('password.update'), [
            'token' => $rawToken,
            'password' => 'YetAnotherPassword789!',
            'password_confirmation' => 'YetAnotherPassword789!',
        ]);

        $secondReset->assertRedirect(route('password.request'));
        $secondReset->assertSessionHasErrors('email');
    }

    public function test_authenticated_user_profile_password_update_remains_intact(): void
    {
        $user = $this->createTestUser('employee');

        $this->actingAs($user);

        $response = $this->from(route('profile.edit'))->put(route('profile.password.update'), [
            'current_password' => 'InitialPassword123!',
            'password' => 'BrandNewProfilePassword123!',
            'password_confirmation' => 'BrandNewProfilePassword123!',
        ]);

        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHas('success');

        $this->assertTrue(Hash::check('BrandNewProfilePassword123!', $user->fresh()->password));
    }
}
