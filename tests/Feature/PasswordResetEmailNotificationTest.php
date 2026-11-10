<?php

namespace Tests\Feature;

use App\Mail\PasswordResetOtpMail;
use App\Models\PasswordResetOtp;
use App\Models\User;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class PasswordResetEmailNotificationTest extends TestCase
{
    protected function tearDown(): void
    {
        // Clean up test records
        DB::table('password_reset_otps')->where('email', 'like', 'smtp_test_%')->delete();
        User::where('email', 'like', 'smtp_test_%')->delete();

        parent::tearDown();
    }

    public function test_forgot_password_form_is_accessible_and_renders_cleanly(): void
    {
        $response = $this->get(route('password.request'));

        $response->assertOk();
        $response->assertSee('Forgot Password?');
        $response->assertSee('Registered Email Address');
        $response->assertSee(route('password.email'));
    }

    public function test_valid_employee_email_dispatches_password_reset_notification_with_branding(): void
    {
        Mail::fake();

        $user = User::create([
            'name' => 'Alice Employee',
            'email' => 'smtp_test_alice@example.com',
            'password' => Hash::make('CurrentPassword123'),
            'role' => 'employee',
            'status' => 'active',
        ]);

        $response = $this->from(route('password.request'))->post(route('password.email'), [
            'email' => $user->email,
        ]);

        $response->assertRedirect(route('password.otp.show'));
        $response->assertSessionHas('status');

        Mail::assertSent(
            PasswordResetOtpMail::class,
            function (PasswordResetOtpMail $mail) use ($user) {
                // Check exact recipient and subject
                $this->assertSame($user->email, $mail->user->email);
                $this->assertSame('Your Password Reset Verification Code', $mail->envelope()->subject);

                // Check 6-digit OTP code and expiry
                $this->assertSame(6, strlen($mail->otp));
                $this->assertSame(5, $mail->expireMinutes);

                return true;
            }
        );
    }

    public function test_unknown_or_invalid_email_receives_identical_neutral_confirmation(): void
    {
        Mail::fake();

        $response = $this->from(route('password.request'))->post(route('password.email'), [
            'email' => 'smtp_test_unknown@example.com',
        ]);

        $response->assertRedirect(route('password.otp.show'));
        $response->assertSessionHas('status');

        // Verify no notification was sent to anyone
        Mail::assertNothingSent();
    }

    public function test_reset_link_with_token_renders_form_with_prefilled_email(): void
    {
        $user = User::create([
            'name' => 'Bob Staff',
            'email' => 'smtp_test_bob@example.com',
            'password' => Hash::make('CurrentPassword123'),
            'role' => 'staff',
            'status' => 'active',
        ]);

        $rawToken = Str::random(64);

        PasswordResetOtp::create([
            'email' => $user->email,
            'otp_hash' => Hash::make('123456'),
            'reset_token' => hash('sha256', $rawToken),
            'verified_at' => now(),
            'expires_at' => now()->addMinutes(15),
            'last_sent_at' => now(),
        ]);

        $response = $this->get(route('password.reset', [
            'token' => $rawToken,
        ]));

        $response->assertOk();
        $response->assertSee('Create New Password');
        $response->assertSee($rawToken);
        $response->assertSee($user->email);
    }

    public function test_expired_or_invalid_reset_token_is_rejected(): void
    {
        $user = User::create([
            'name' => 'Charlie Leader',
            'email' => 'smtp_test_charlie@example.com',
            'password' => Hash::make('CurrentPassword123'),
            'role' => 'employee',
            'status' => 'active',
        ]);

        $response = $this->post(route('password.update'), [
            'token' => 'invalid-token',
            'password' => 'BrandNewPassword123!',
            'password_confirmation' => 'BrandNewPassword123!',
        ]);

        $response->assertRedirect(route('password.request'));
        $response->assertSessionHasErrors('email');

        // Verify password remained unchanged
        $this->assertTrue(Hash::check('CurrentPassword123', $user->fresh()->password));
        $this->assertFalse(Hash::check('BrandNewPassword123!', $user->fresh()->password));
    }

    public function test_successful_password_reset_updates_hash_invalidates_token_and_allows_login(): void
    {
        $user = User::create([
            'name' => 'Diana Employee',
            'email' => 'smtp_test_diana@example.com',
            'password' => Hash::make('OldPassword1234'),
            'role' => 'employee',
            'status' => 'active',
        ]);

        $rawToken = Str::random(64);

        PasswordResetOtp::create([
            'email' => $user->email,
            'otp_hash' => Hash::make('123456'),
            'reset_token' => hash('sha256', $rawToken),
            'verified_at' => now(),
            'expires_at' => now()->addMinutes(15),
            'last_sent_at' => now(),
        ]);

        $response = $this->post(route('password.update'), [
            'token' => $rawToken,
            'password' => 'NewSecurePassword456!',
            'password_confirmation' => 'NewSecurePassword456!',
        ]);

        // Must redirect to login page with exact success flash message
        $response->assertRedirect(route('login'));
        $response->assertSessionHas('success', 'Your password has been reset successfully. Please log in using your new password.');

        // Verify database state: new password works, old password does not
        $freshUser = $user->fresh();
        $this->assertTrue(Hash::check('NewSecurePassword456!', $freshUser->password));
        $this->assertFalse(Hash::check('OldPassword1234', $freshUser->password));

        // 1. Old password fails login
        $oldLoginResponse = $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'OldPassword1234',
        ]);
        $oldLoginResponse->assertSessionHasErrors();
        $this->assertGuest();

        // 2. New password succeeds login
        $newLoginResponse = $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'NewSecurePassword456!',
        ]);
        $newLoginResponse->assertRedirect();
        $this->assertAuthenticatedAs($user);

        // 3. Re-using the same token fails because it was invalidated
        $this->app['auth']->logout();
        $reuseResponse = $this->post(route('password.update'), [
            'token' => $rawToken,
            'password' => 'YetAnotherPassword789!',
            'password_confirmation' => 'YetAnotherPassword789!',
        ]);
        $reuseResponse->assertSessionHasErrors('email');
    }

    public function test_smtp_delivery_exception_is_handled_gracefully_without_credential_disclosure(): void
    {
        $user = User::create([
            'name' => 'Evan Staff',
            'email' => 'smtp_test_evan@example.com',
            'password' => Hash::make('CurrentPassword123'),
            'role' => 'staff',
            'status' => 'active',
        ]);

        Event::listen(MessageSending::class, function () {
            throw new TransportException('Connection to smtp.gmail.com:587 failed: Connection refused');
        });

        $response = $this->from(route('password.request'))->post(route('password.email'), [
            'email' => $user->email,
        ]);

        $response->assertRedirect(route('password.request'));
        $response->assertSessionHasErrors('email');

        $errorMessage = session('errors')->first('email');
        $this->assertStringContainsString('Unable to dispatch verification code email', $errorMessage);
        // Ensure no internal credentials, ports or host details are leaked to the user
        $this->assertStringNotContainsString('gmail.com', $errorMessage);
        $this->assertStringNotContainsString('587', $errorMessage);
        $this->assertStringNotContainsString('CurrentPassword123', $errorMessage);
    }

    public function test_mail_test_artisan_command_diagnostics_and_execution(): void
    {
        $this->artisan('mail:test', [
            'email' => 'smtp_test_command@example.com',
            '--mailer' => 'log',
        ])
            ->expectsOutputToContain('Laravel Mail / SMTP Connectivity Diagnostics')
            ->expectsOutputToContain('Test email delivered successfully')
            ->assertExitCode(0);
    }
}
