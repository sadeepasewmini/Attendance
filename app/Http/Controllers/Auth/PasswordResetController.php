<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SystemNotification;
use App\Models\User;
use App\Notifications\PasswordChangedNotification;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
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
     * Send password reset link to user's registered email address.
     */
    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        try {
            // Broker handles token generation and notification dispatch
            Password::sendResetLink($request->only('email'));
        } catch (\Throwable $e) {
            Log::error('Password reset email delivery failed: '.$e->getMessage(), [
                'email' => $request->email,
            ]);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Unable to send password reset email at this moment. Please check server email delivery settings or try again later.']);
        }

        // Always display a generic confirmation response to prevent email enumeration
        return back()->with('status', 'If an account exists for this email address, a password reset link has been dispatched to your inbox.');
    }

    /**
     * Display the reset password form with the token.
     */
    public function showResetPassword(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    /**
     * Reset the user's password using the provided token.
     */
    public function resetPassword(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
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

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) use ($request) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));

                // Invalidate other active sessions in database
                if ($request->hasSession()) {
                    $currentSessionId = $request->session()->getId();
                    try {
                        DB::table('sessions')
                            ->where('user_id', $user->id)
                            ->where('id', '!=', $currentSessionId)
                            ->delete();
                    } catch (\Throwable $e) {
                        Log::warning('Session invalidation during password reset failed: '.$e->getMessage());
                    }
                }

                // In-App Notification
                SystemNotification::create([
                    'user_id' => $user->id,
                    'type' => 'security_password_changed',
                    'title' => 'Password Reset Completed',
                    'message' => 'Your password was successfully reset on '.now()->format('M d, Y \a\t h:i A').'.',
                    'icon' => 'key',
                    'is_read' => false,
                ]);

                // Security Email
                try {
                    $user->notify(new PasswordChangedNotification);
                } catch (\Throwable $e) {
                    Log::warning('Password changed notification failed: '.$e->getMessage());
                }

                // Log user in
                Auth::login($user);
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            $user = Auth::user();

            return match ($user?->role) {
                'admin' => redirect()->route('admin.dashboard')->with('success', 'Your password has been reset successfully. Welcome back!'),
                'staff' => redirect()->route('staff.dashboard')->with('success', 'Your password has been reset successfully. Welcome back!'),
                'employee' => redirect()->route('employee.dashboard')->with('success', 'Your password has been reset successfully. Welcome back!'),
                default => redirect()->route('login')->with('success', 'Your password has been reset successfully. Please sign in.'),
            };
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => __($status)]);
    }
}
