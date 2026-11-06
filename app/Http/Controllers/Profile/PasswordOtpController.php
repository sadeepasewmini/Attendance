<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Models\PasswordChangeOtp;
use App\Models\SystemNotification;
use App\Notifications\PasswordChangedNotification;
use App\Notifications\PasswordChangeOtpNotification;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class PasswordOtpController extends Controller
{
    /**
     * Generate and dispatch a secure 6-digit OTP for password change.
     */
    public function sendOtp(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        // Support both field naming conventions: 'new_password' and 'password'
        $newPassword = $request->input('new_password') ?? $request->input('password');
        $confirmation = $request->input('new_password_confirmation') ?? $request->input('password_confirmation');

        $request->merge([
            'password' => $newPassword,
            'password_confirmation' => $confirmation,
        ]);

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => [
                'required',
                'string',
                Password::min(12)->letters()->numbers(),
                'confirmed',
            ],
        ], [
            'current_password.required' => 'Your current password is required.',
            'password.required' => 'The new password field is required.',
            'password.min' => 'The new password must be at least 12 characters.',
            'password.letters' => 'The new password must contain at least one letter.',
            'password.numbers' => 'The new password must contain at least one number.',
            'password.confirmed' => 'The new password confirmation does not match.',
        ]);

        // Validate that current password matches existing user password
        if (! Hash::check($validated['current_password'], $user->password)) {
            $errorMessage = 'The current password provided is incorrect.';
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'errors' => ['current_password' => [$errorMessage]],
                    'message' => $errorMessage,
                ], 422);
            }

            return back()->withErrors(['current_password' => $errorMessage])->withInput($request->except(['current_password', 'password', 'password_confirmation', 'new_password', 'new_password_confirmation']));
        }

        // Validate that new password differs from current password
        if (Hash::check($validated['password'], $user->password)) {
            $errorMessage = 'The new password must be different from your current password.';
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'errors' => ['password' => [$errorMessage]],
                    'message' => $errorMessage,
                ], 422);
            }

            return back()->withErrors(['password' => $errorMessage])->withInput($request->except(['current_password', 'password', 'password_confirmation', 'new_password', 'new_password_confirmation']));
        }

        // Check 60-second resend rate limit on existing active OTP
        $activeOtp = PasswordChangeOtp::where('user_id', $user->id)
            ->whereNull('verified_at')
            ->latest()
            ->first();

        if ($activeOtp && ! $activeOtp->canResend()) {
            $cooldown = $activeOtp->secondsUntilResend();
            $msg = "Please wait {$cooldown} second(s) before requesting a new verification code.";

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $msg,
                    'resend_in' => $cooldown,
                ], 429);
            }

            return back()->with('error', $msg)->with('otp_pending', true);
        }

        // Invalidate any previous unverified OTP records for this user
        PasswordChangeOtp::where('user_id', $user->id)
            ->whereNull('verified_at')
            ->delete();

        // Generate cryptographically secure 6-digit OTP
        $plainOtp = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);

        // Store hash of OTP and pending password (never store plaintext)
        $otpRecord = PasswordChangeOtp::create([
            'user_id' => $user->id,
            'otp_hash' => Hash::make($plainOtp),
            'pending_password_hash' => Hash::make($validated['password']),
            'expires_at' => Carbon::now()->addMinutes(5),
            'attempts' => 0,
            'max_attempts' => 5,
            'last_sent_at' => Carbon::now(),
            'ip_address' => $request->ip(),
            'user_agent' => (string) $request->userAgent(),
        ]);

        // Send OTP to the user's verified registered email address
        try {
            $user->notify(new PasswordChangeOtpNotification($plainOtp, $otpRecord->expires_at));
        } catch (\Throwable $e) {
            if (app()->isLocal()) {
                Log::warning('SMTP delivery failed in local environment; falling back to log channel: '.$e->getMessage());
                try {
                    config(['mail.default' => 'log']);
                    $user->notify(new PasswordChangeOtpNotification($plainOtp, $otpRecord->expires_at));
                } catch (\Throwable $fallbackEx) {
                    Log::error('Local fallback mailer error: '.$fallbackEx->getMessage());
                }
            } else {
                $otpRecord->delete();
                Log::error('Password change OTP email dispatch failure: '.$e->getMessage());

                $errMsg = 'Failed to send the verification code. Please check your email configuration or contact your administrator.';

                if ($request->wantsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => $errMsg,
                    ], 500);
                }

                return back()->with('error', $errMsg);
            }
        }

        // Mask email for user-facing display
        $maskedEmail = $this->maskEmail($user->email);

        $successMsg = "A 6-digit verification code has been sent to your registered email address ({$maskedEmail}). It expires in 5 minutes.";

        session()->put('password_otp_pending', true);
        session()->put('password_otp_expires_at', $otpRecord->expires_at->timestamp);
        session()->put('password_otp_masked_email', $maskedEmail);

        if (app()->isLocal()) {
            session()->flash('dev_otp_code', $plainOtp);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $successMsg,
                'masked_email' => $maskedEmail,
                'expires_in' => 300,
                'resend_in' => 60,
                'dev_otp' => app()->isLocal() ? $plainOtp : null,
            ]);
        }

        $redirectUrl = url()->previous();
        if (! Str::contains($redirectUrl, '#')) {
            $redirectUrl .= '#change-password';
        }

        return redirect()->to($redirectUrl)
            ->with('success', $successMsg)
            ->with('otp_step', true)
            ->with('masked_email', $maskedEmail);
    }

    /**
     * Verify the supplied OTP and finalize password change.
     */
    public function verifyOtp(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        $request->validate([
            'otp' => ['required', 'string'],
        ], [
            'otp.required' => 'The 6-digit verification code is required.',
        ]);

        // Clean OTP input (digits only)
        $inputOtp = preg_replace('/\D/', '', (string) $request->input('otp'));

        if (strlen($inputOtp) !== 6) {
            $msg = 'The verification code must be exactly 6 digits.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return back()->withErrors(['otp' => $msg])->with('otp_step', true);
        }

        // Retrieve latest unverified OTP record
        $otpRecord = PasswordChangeOtp::where('user_id', $user->id)
            ->whereNull('verified_at')
            ->latest()
            ->first();

        if (! $otpRecord) {
            $msg = 'No active verification code request was found. Please request a new code.';
            session()->forget(['password_otp_pending', 'password_otp_expires_at', 'password_otp_masked_email']);

            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 404);
            }

            return back()->with('error', $msg);
        }

        // Check expiration (5 minutes)
        if ($otpRecord->isExpired()) {
            $otpRecord->delete();
            session()->forget(['password_otp_pending', 'password_otp_expires_at', 'password_otp_masked_email']);

            $msg = 'The verification code has expired (valid for 5 minutes). Please request a new code.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg, 'expired' => true], 410);
            }

            return back()->with('error', $msg);
        }

        // Check maximum attempt count (5 attempts)
        if ($otpRecord->hasExceededAttempts()) {
            $otpRecord->delete();
            session()->forget(['password_otp_pending', 'password_otp_expires_at', 'password_otp_masked_email']);

            $msg = 'Maximum verification attempts (5) reached. This code has been invalidated for security. Please request a new code.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg, 'max_attempts' => true], 429);
            }

            return back()->with('error', $msg);
        }

        // Check OTP hash match
        if (! $otpRecord->verify($inputOtp)) {
            $otpRecord->increment('attempts');
            $remaining = $otpRecord->remainingAttempts();

            if ($remaining <= 0) {
                $otpRecord->delete();
                session()->forget(['password_otp_pending', 'password_otp_expires_at', 'password_otp_masked_email']);

                $msg = 'Maximum verification attempts exceeded. This verification code has been invalidated. Please request a new code.';
                if ($request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => $msg, 'max_attempts' => true], 429);
                }

                return back()->with('error', $msg);
            }

            $msg = "Invalid verification code. You have {$remaining} attempt(s) remaining.";
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $msg,
                    'remaining_attempts' => $remaining,
                ], 422);
            }

            return back()->withErrors(['otp' => $msg])->with('otp_step', true);
        }

        // Successful verification -> Update password in a database transaction
        DB::transaction(function () use ($user, $otpRecord, $request) {
            $user->forceFill([
                'password' => $otpRecord->pending_password_hash,
                'remember_token' => Str::random(60),
            ])->save();

            // Mark verified and remove OTP record
            $otpRecord->update(['verified_at' => Carbon::now()]);
            $otpRecord->delete();

            // Invalidate other active sessions for this user in the database
            if ($request->hasSession()) {
                $currentSessionId = $request->session()->getId();
                try {
                    DB::table('sessions')
                        ->where('user_id', $user->id)
                        ->where('id', '!=', $currentSessionId)
                        ->delete();
                } catch (\Throwable $e) {
                    Log::warning('Session invalidation warning: '.$e->getMessage());
                }
            }

            // Re-authenticate user in current session
            Auth::login($user);

            // In-App Security Notification
            SystemNotification::create([
                'user_id' => $user->id,
                'type' => 'security_password_changed',
                'title' => 'Password Changed Successfully',
                'message' => 'Your account password was updated via verified Email OTP on '.Carbon::now()->format('M d, Y \a\t h:i A').'. All other active sessions have been signed out for security.',
                'icon' => 'key',
                'is_read' => false,
            ]);
        });

        // Email Security Notification
        try {
            $user->notify(new PasswordChangedNotification);
        } catch (\Throwable $e) {
            Log::warning('Password change confirmation email warning: '.$e->getMessage());
        }

        // Clean session
        session()->forget(['password_otp_pending', 'password_otp_expires_at', 'password_otp_masked_email']);

        $successMsg = 'Your password has been changed successfully. All other active sessions have been signed out for security.';

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $successMsg,
                'redirect' => route('profile.edit'),
            ]);
        }

        return redirect()->back()
            ->with('status', 'password-updated')
            ->with('success', $successMsg);
    }

    /**
     * Resend a fresh OTP to the registered email address.
     */
    public function resendOtp(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        $activeOtp = PasswordChangeOtp::where('user_id', $user->id)
            ->whereNull('verified_at')
            ->latest()
            ->first();

        if (! $activeOtp) {
            $msg = 'No active password change request found. Please request a new code.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 404);
            }

            return back()->with('error', $msg);
        }

        if (! $activeOtp->canResend()) {
            $cooldown = $activeOtp->secondsUntilResend();
            $msg = "Please wait {$cooldown} second(s) before requesting another code.";

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $msg,
                    'resend_in' => $cooldown,
                ], 429);
            }

            return back()->with('error', $msg)->with('otp_step', true);
        }

        // Generate new OTP
        $plainOtp = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);

        $activeOtp->update([
            'otp_hash' => Hash::make($plainOtp),
            'expires_at' => Carbon::now()->addMinutes(5),
            'attempts' => 0,
            'last_sent_at' => Carbon::now(),
        ]);

        try {
            $user->notify(new PasswordChangeOtpNotification($plainOtp, $activeOtp->expires_at));
        } catch (\Throwable $e) {
            if (app()->isLocal()) {
                Log::warning('SMTP delivery failed during resend in local environment; falling back to log channel: '.$e->getMessage());
                try {
                    config(['mail.default' => 'log']);
                    $user->notify(new PasswordChangeOtpNotification($plainOtp, $activeOtp->expires_at));
                } catch (\Throwable $fallbackEx) {
                    Log::error('Local fallback mailer error during resend: '.$fallbackEx->getMessage());
                }
            } else {
                Log::error('Resend OTP email failure: '.$e->getMessage());

                $errMsg = 'Failed to deliver the verification code. Please check your email configuration.';

                if ($request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => $errMsg], 500);
                }

                return back()->with('error', $errMsg)->with('otp_step', true);
            }
        }

        $maskedEmail = $this->maskEmail($user->email);
        $successMsg = "A fresh 6-digit verification code has been dispatched to your email address ({$maskedEmail}).";

        session()->put('password_otp_pending', true);
        session()->put('password_otp_expires_at', $activeOtp->expires_at->timestamp);
        session()->put('password_otp_masked_email', $maskedEmail);

        if (app()->isLocal()) {
            session()->flash('dev_otp_code', $plainOtp);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $successMsg,
                'expires_in' => 300,
                'resend_in' => 60,
                'dev_otp' => app()->isLocal() ? $plainOtp : null,
            ]);
        }

        $redirectUrl = url()->previous();
        if (! Str::contains($redirectUrl, '#')) {
            $redirectUrl .= '#change-password';
        }

        return redirect()->to($redirectUrl)
            ->with('success', $successMsg)
            ->with('otp_step', true)
            ->with('masked_email', $maskedEmail);
    }

    /**
     * Cancel an active OTP verification process and revert back to password input.
     */
    public function cancelOtp(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        PasswordChangeOtp::where('user_id', $user->id)
            ->whereNull('verified_at')
            ->delete();

        session()->forget(['password_otp_pending', 'password_otp_expires_at', 'password_otp_masked_email']);

        $msg = 'Password change request cancelled.';

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => $msg]);
        }

        return back()->with('info', $msg);
    }

    /**
     * Mask an email address for privacy in customer-facing notifications.
     */
    private function maskEmail(string $email): string
    {
        $parts = explode('@', $email);
        if (count($parts) !== 2) {
            return $email;
        }

        $name = $parts[0];
        $domain = $parts[1];

        if (strlen($name) <= 2) {
            $maskedName = substr($name, 0, 1).'*';
        } else {
            $maskedName = substr($name, 0, 2).str_repeat('*', max(1, strlen($name) - 3)).substr($name, -1);
        }

        return $maskedName.'@'.$domain;
    }
}
