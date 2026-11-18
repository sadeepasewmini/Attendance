<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\PasswordResetOtpMail;
use App\Mail\PasswordResetSuccessMail;
use App\Models\PasswordResetOtp;
use App\Models\SystemNotification;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    /**
     * Display the forgot password request view.
     */
    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Generate and dispatch a 6-digit OTP verification code to the registered email.
     */
    public function sendOtp(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = Str::lower(trim($request->input('email')));
        $throttleKey = 'send-otp:'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => "Too many OTP requests. Please wait {$seconds} seconds before trying again."]);
        }

        RateLimiter::hit($throttleKey, 60);

        $user = User::where('email', $email)->first();

        if ($user) {
            // Check for 60-second resend cooldown on existing active OTP
            $recentOtp = PasswordResetOtp::where('email', $user->email)
                ->where('last_sent_at', '>', now()->subSeconds(60))
                ->latest()
                ->first();

            if ($recentOtp) {
                $cooldown = $recentOtp->resendCooldownSeconds();

                return back()
                    ->withInput($request->only('email'))
                    ->withErrors(['email' => "A verification code was recently generated. Please wait {$cooldown} second(s) before requesting a new code."]);
            }

            // Invalidate previous OTPs for this email address
            PasswordResetOtp::where('email', $user->email)->delete();

            // Generate cryptographically secure 6-digit code
            $otp = sprintf('%06d', random_int(100000, 999999));

            // Store hashed OTP
            PasswordResetOtp::create([
                'email' => $user->email,
                'otp_hash' => Hash::make($otp),
                'attempts' => 0,
                'expires_at' => now()->addMinutes(5),
                'last_sent_at' => now(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            // Dispatch branded OTP email via configured SMTP
            try {
                Mail::to($user->email)->send(new PasswordResetOtpMail($user, $otp, 5));
            } catch (\Throwable $e) {
                Log::error('Password reset OTP email delivery failed: '.$e->getMessage(), [
                    'email' => $user->email,
                ]);

                // Remove failed OTP record so user is not penalized with a 60s cooldown for a delivery failure
                PasswordResetOtp::where('email', $user->email)->delete();

                return back()
                    ->withInput($request->only('email'))
                    ->withErrors(['email' => 'Unable to dispatch verification code email at this moment. Please check server email delivery settings or try again later.']);
            }
        }

        // Store email in session to advance to OTP verification step smoothly
        $request->session()->put('password_reset_email', $email);

        // Always show neutral confirmation response to prevent email enumeration
        return redirect()->route('password.otp.show')->with('status', 'If an account is associated with this email address, a 6-digit verification code has been dispatched to your inbox.');
    }

    /**
     * Display the 6-digit OTP verification view.
     */
    public function showVerifyOtp(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get('password_reset_email');

        if (! $email) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'Please enter your registered email address to begin password recovery.']);
        }

        $latestOtp = PasswordResetOtp::where('email', $email)->latest()->first();

        $expiresIn = $latestOtp ? $latestOtp->remainingExpirySeconds() : 300;
        $cooldown = $latestOtp ? $latestOtp->resendCooldownSeconds() : 0;

        return view('auth.verify-otp', [
            'email' => $email,
            'maskedEmail' => $this->maskEmail($email),
            'expiresIn' => $expiresIn,
            'cooldown' => $cooldown,
        ]);
    }

    /**
     * Verify the 6-digit OTP code submitted by the user.
     */
    public function verifyOtp(Request $request): RedirectResponse
    {
        $request->validate([
            'otp' => ['required', 'string', 'size:6', 'regex:/^[0-9]{6}$/'],
        ], [
            'otp.required' => 'Please enter the complete 6-digit verification code.',
            'otp.size' => 'The verification code must be exactly 6 digits.',
            'otp.regex' => 'The verification code must consist of digits only.',
        ]);

        $email = $request->session()->get('password_reset_email', Str::lower(trim((string) $request->input('email'))));

        if (! $email) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'Session expired. Please enter your email address again.']);
        }

        $throttleKey = 'verify-otp:'.$email.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors(['otp' => "Too many verification attempts. Please wait {$seconds} seconds before trying again."]);
        }

        RateLimiter::hit($throttleKey, 60);

        $otpRecord = PasswordResetOtp::where('email', $email)->latest()->first();

        if (! $otpRecord) {
            return back()->withErrors(['otp' => 'No active verification code was found. Please request a new code.']);
        }

        if ($otpRecord->isExpired()) {
            return back()->withErrors(['otp' => 'Your verification code has expired (valid for 5 minutes). Please request a new code.']);
        }

        if ($otpRecord->isLocked()) {
            return back()->withErrors(['otp' => 'Too many incorrect attempts. This verification code has been locked. Please request a new code.']);
        }

        // Verify hash
        if (! $otpRecord->matches($request->input('otp'))) {
            $otpRecord->increment('attempts');
            $remaining = max(0, 5 - $otpRecord->attempts);

            if ($remaining === 0) {
                return back()->withErrors(['otp' => 'Maximum incorrect attempts exceeded. This verification code has been locked for your security. Please request a new code.']);
            }

            return back()->withErrors(['otp' => "Invalid verification code. You have {$remaining} attempt(s) remaining."]);
        }

        // Clear rate limiter upon successful verification
        RateLimiter::clear($throttleKey);

        // Generate cryptographically secure reset authorization token (64 chars)
        $resetToken = Str::random(64);

        $otpRecord->update([
            'verified_at' => now(),
            'reset_token' => hash('sha256', $resetToken),
            'expires_at' => now()->addMinutes(15), // 15 minutes to create new password
            'otp_hash' => Hash::make(Str::random(32)), // Invalidate the OTP hash so it can never be verified again
        ]);

        // Store authorized state in session
        $request->session()->put('password_reset_authorized_token', $resetToken);
        $request->session()->put('password_reset_verified_email', $email);

        return redirect()->route('password.reset', ['token' => $resetToken])
            ->with('success', 'Verification code confirmed. You may now create your new password.');
    }

    /**
     * Resend a fresh 6-digit OTP code to the user's email with 60-second cooldown protection.
     */
    public function resendOtp(Request $request): RedirectResponse
    {
        $email = $request->session()->get('password_reset_email', Str::lower(trim((string) $request->input('email'))));

        if (! $email) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'Session expired. Please enter your email address again.']);
        }

        $throttleKey = 'resend-otp:'.$email.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors(['resend' => "Too many resend requests. Please wait {$seconds} seconds before trying again."]);
        }

        RateLimiter::hit($throttleKey, 60);

        $otpRecord = PasswordResetOtp::where('email', $email)->latest()->first();

        if ($otpRecord && ! $otpRecord->canResend()) {
            $cooldown = $otpRecord->resendCooldownSeconds();

            return back()->withErrors(['resend' => "Please wait {$cooldown} second(s) before requesting a new code."]);
        }

        $user = User::where('email', $email)->first();

        if ($user) {
            // Delete previous OTP records
            PasswordResetOtp::where('email', $user->email)->delete();

            $otp = sprintf('%06d', random_int(100000, 999999));

            PasswordResetOtp::create([
                'email' => $user->email,
                'otp_hash' => Hash::make($otp),
                'attempts' => 0,
                'expires_at' => now()->addMinutes(5),
                'last_sent_at' => now(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            try {
                Mail::to($user->email)->send(new PasswordResetOtpMail($user, $otp, 5));
            } catch (\Throwable $e) {
                Log::error('Resend password reset OTP delivery failed: '.$e->getMessage(), [
                    'email' => $user->email,
                ]);

                // Remove failed OTP record so user is not locked out by cooldown on delivery failure
                PasswordResetOtp::where('email', $user->email)->delete();

                return back()->withErrors(['resend' => 'Unable to resend verification code email at this moment. Please try again shortly.']);
            }
        }

        return redirect()->route('password.otp.show')
            ->with('status', 'A new 6-digit verification code has been dispatched to your email.');
    }

    /**
     * Display the create new password form with authorized token verification.
     */
    public function showResetPassword(Request $request, string $token): View|RedirectResponse
    {
        $tokenHash = hash('sha256', $token);

        $otpRecord = PasswordResetOtp::where('reset_token', $tokenHash)
            ->whereNotNull('verified_at')
            ->where('expires_at', '>', now())
            ->first();

        $email = $otpRecord?->email;

        // Fallback for standard Laravel password broker token if email provided
        if (! $otpRecord) {
            $queryEmail = (string) $request->query('email', $request->input('email'));
            if ($queryEmail) {
                $brokerUser = User::where('email', $queryEmail)->first();
                if ($brokerUser && Password::broker()->tokenExists($brokerUser, $token)) {
                    $email = $brokerUser->email;
                }
            }
        }

        if (! $email) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'Your password reset authorization has expired or is invalid. Please request a new verification code.']);
        }

        return view('auth.reset-password', [
            'token' => $token,
            'email' => $email,
        ]);
    }

    /**
     * Update the user's password using the verified reset token.
     */
    public function resetPassword(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'password' => [
                'required',
                'string',
                PasswordRule::min(12)->letters()->numbers(),
                'confirmed',
            ],
        ], [
            'password.min' => 'The new password must be at least 12 characters.',
            'password.letters' => 'The new password must contain at least one letter.',
            'password.numbers' => 'The new password must contain at least one number.',
            'password.confirmed' => 'The password confirmation does not match.',
        ]);

        $tokenHash = hash('sha256', $request->token);

        $otpRecord = PasswordResetOtp::where('reset_token', $tokenHash)
            ->whereNotNull('verified_at')
            ->where('expires_at', '>', now())
            ->first();

        $isBrokerFlow = false;
        $user = null;

        if ($otpRecord) {
            $user = User::where('email', $otpRecord->email)->first();
        } else {
            // Check fallback for Laravel password broker
            $brokerEmail = (string) $request->input('email');
            if ($brokerEmail) {
                $brokerUser = User::where('email', $brokerEmail)->first();
                if ($brokerUser && Password::broker()->tokenExists($brokerUser, $request->token)) {
                    $user = $brokerUser;
                    $isBrokerFlow = true;
                    Password::broker()->deleteToken($brokerUser);
                }
            }
        }

        if (! $user) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'Your password reset authorization has expired or is invalid. Please request a new verification code.']);
        }

        DB::transaction(function () use ($user, $request, $otpRecord) {
            $user->forceFill([
                'password' => Hash::make($request->password),
                'remember_token' => Str::random(60),
            ])->save();

            if ($otpRecord) {
                $otpRecord->delete();
            }

            // Invalidate all OTPs for this user
            PasswordResetOtp::where('email', $user->email)->delete();

            // Invalidate other active database sessions for this user
            try {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            } catch (\Throwable $e) {
                Log::warning('Session invalidation during password reset failed: '.$e->getMessage());
            }

            // Create In-App Security Notification
            SystemNotification::create([
                'user_id' => $user->id,
                'type' => 'security_password_changed',
                'title' => 'Password Reset Completed',
                'message' => 'Your password was successfully reset on '.now()->format('M d, Y \a\t h:i A').'.',
                'icon' => 'key',
                'is_read' => false,
            ]);
        });

        // Send confirmation email (no passwords or OTPs included)
        try {
            Mail::to($user->email)->send(new PasswordResetSuccessMail($user, now()));
        } catch (\Throwable $e) {
            Log::warning('Password changed confirmation email delivery failed: '.$e->getMessage());
        }

        // Invalidate reset session data
        $request->session()->forget([
            'password_reset_email',
            'password_reset_authorized_token',
            'password_reset_verified_email',
        ]);

        if ($isBrokerFlow) {
            Auth::login($user);

            return match ($user->role) {
                'super_admin', 'admin' => redirect()->route('admin.dashboard')->with('success', 'Your password has been reset successfully. Welcome back!'),
                'staff' => redirect()->route('staff.dashboard')->with('success', 'Your password has been reset successfully. Welcome back!'),
                'employee' => redirect()->route('employee.dashboard')->with('success', 'Your password has been reset successfully. Welcome back!'),
                default => redirect()->route('login')->with('success', 'Your password has been reset successfully. Please log in using your new password.'),
            };
        }

        return redirect()->route('login')
            ->with('success', 'Your password has been reset successfully. Please log in using your new password.');
    }

    /**
     * Display the standalone password reset success screen.
     */
    public function showResetSuccess(): View
    {
        return view('auth.reset-password-success');
    }

    /**
     * Mask an email address for privacy (e.g. al***e@company.com).
     */
    protected function maskEmail(string $email): string
    {
        $parts = explode('@', $email);
        $name = $parts[0];
        $domain = $parts[1] ?? '';

        $len = strlen($name);
        if ($len <= 2) {
            $maskedName = substr($name, 0, 1).'*';
        } else {
            $maskedName = substr($name, 0, 2).str_repeat('*', min(4, $len - 3)).substr($name, -1);
        }

        return $maskedName.'@'.$domain;
    }
}
