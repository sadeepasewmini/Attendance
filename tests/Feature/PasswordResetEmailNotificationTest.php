<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class PasswordResetEmailNotificationTest extends TestCase
{
    protected function tearDown(): void
    {
        // Clean up test records
        DB::table('password_reset_tokens')->where('email', 'like', 'smtp_test_%')->delete();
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
        Notification::fake();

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

        $response->assertRedirect(route('password.request'));
        $response->assertSessionHas('status', 'If an account exists for this email address, a password reset link has been dispatched to your inbox.');

        Notification::assertSentTo(
            $user,
            ResetPasswordNotification::class,
            function (ResetPasswordNotification $notification) use ($user) {
                /** @var MailMessage $mail */
                $mail = $notification->toMail($user);

                // Check exact subject
                $this->assertSame('Password Reset Request — Employee Attendance Dashboard', $mail->subject);

                // Check greeting with employee name
                $this->assertSame('Hello Alice Employee,', $mail->greeting);

                // Check prominent action and URL
                $this->assertSame('Reset Password', $mail->actionText);
                $this->assertStringContainsString('reset-password/'.$notification->token, $mail->actionUrl);
                $this->assertStringContainsString(urlencode($user->email), $mail->actionUrl);

                // Check expiry period line
                $expireMinutes = config('auth.passwords.users.expire', 60);
                $lines = implode(' ', $mail->introLines).' '.implode(' ', $mail->outroLines);
                $this->assertStringContainsString("This password reset link will expire in {$expireMinutes} minutes.", $lines);

                // Check ignore notice and security reminder
                $this->assertStringContainsString('If you did not request a password reset, no further action is required and you may safely ignore this email.', $lines);
                $this->assertStringContainsString('Security Reminder: For your security, never share or forward this password reset link to anyone.', $lines);

                return true;
            }
        );
    }

    public function test_unknown_or_invalid_email_receives_identical_neutral_confirmation(): void
    {
        Notification::fake();

        $response = $this->from(route('password.request'))->post(route('password.email'), [
            'email' => 'smtp_test_unknown@example.com',
        ]);

        $response->assertRedirect(route('password.request'));
        $response->assertSessionHas('status', 'If an account exists for this email address, a password reset link has been dispatched to your inbox.');

        // Verify no notification was sent to anyone
        Notification::assertNothingSent();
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

        $token = Password::broker()->createToken($user);

        $response = $this->get(route('password.reset', [
            'token' => $token,
            'email' => $user->email,
        ]));

        $response->assertOk();
        $response->assertSee('Create New Password');
        $response->assertSee($token);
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

        $response = $this->from(route('password.reset', ['token' => 'invalid-token', 'email' => $user->email]))
            ->post(route('password.update'), [
                'token' => 'invalid-token',
                'email' => $user->email,
                'password' => 'BrandNewPassword123',
                'password_confirmation' => 'BrandNewPassword123',
            ]);

        $response->assertRedirect(route('password.reset', ['token' => 'invalid-token', 'email' => $user->email]));
        $response->assertSessionHasErrors('email');

        // Verify password remained unchanged
        $this->assertTrue(Hash::check('CurrentPassword123', $user->fresh()->password));
        $this->assertFalse(Hash::check('BrandNewPassword123', $user->fresh()->password));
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

        $token = Password::broker()->createToken($user);

        $response = $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewSecurePassword456',
            'password_confirmation' => 'NewSecurePassword456',
        ]);

        // Should redirect to dashboard and have success flash message
        $response->assertRedirect('/employee/dashboard');
        $response->assertSessionHas('success');

        // Verify database state: new password works, old password does not
        $freshUser = $user->fresh();
        $this->assertTrue(Hash::check('NewSecurePassword456', $freshUser->password));
        $this->assertFalse(Hash::check('OldPassword1234', $freshUser->password));

        // Invalidate current session and test fresh login
        $this->app['auth']->logout();

        // 1. Old password fails
        $oldLoginResponse = $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'OldPassword1234',
        ]);
        $oldLoginResponse->assertSessionHasErrors();
        $this->assertGuest();

        // 2. New password succeeds
        $newLoginResponse = $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'NewSecurePassword456',
        ]);
        $newLoginResponse->assertRedirect();
        $this->assertAuthenticatedAs($user);

        // 3. Re-using the same token fails because it was invalidated
        $this->app['auth']->logout();
        $reuseResponse = $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'YetAnotherPassword789',
            'password_confirmation' => 'YetAnotherPassword789',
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
        $this->assertStringContainsString('Unable to send password reset email', $errorMessage);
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
