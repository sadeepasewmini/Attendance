<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Show the login form.
     */
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectBasedOnRole(Auth::user());
        }

        return view('auth.login');
    }

    /**
     * Handle incoming authentication attempt with rate limiting and status checks.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = 'login:'.Str::transliterate(Str::lower($request->input('email')).'|'.$request->ip());
        $ipThrottleKey = 'login-ip:'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5) || RateLimiter::tooManyAttempts($ipThrottleKey, 15)) {
            $seconds = max(RateLimiter::availableIn($throttleKey), RateLimiter::availableIn($ipThrottleKey));

            return back()->withErrors([
                'email' => 'Too many login attempts. Please try again in '.$seconds.' seconds.',
            ])->onlyInput('email');
        }

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            RateLimiter::clear($throttleKey);
            RateLimiter::clear($ipThrottleKey);
            $request->session()->regenerate();
            $user = Auth::user();

            if ($user->status !== 'active') {
                Log::warning('Login blocked for non-active account', ['user_id' => $user->id, 'ip' => $request->ip()]);
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'email' => 'Invalid email or password provided.',
                ])->onlyInput('email');
            }

            // Track last login time & audit login success
            $user->forceFill(['last_login_at' => now()])->save();
            Log::info('User logged in', ['user_id' => $user->id, 'role' => $user->role, 'ip' => $request->ip()]);

            return $this->redirectBasedOnRole($user);
        }

        RateLimiter::hit($throttleKey, 60);
        RateLimiter::hit($ipThrottleKey, 60);
        Log::warning('Failed login attempt', ['ip' => $request->ip()]);

        return back()->withErrors([
            'email' => 'Invalid email or password provided.',
        ])->onlyInput('email');
    }

    /**
     * Log out the authenticated user and invalidate session.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'You have been successfully logged out.');
    }

    /**
     * Redirect authenticated user based on server-side role.
     */
    public function redirectBasedOnRole($user): RedirectResponse
    {
        if ($user->isSuperAdmin()) {
            return redirect()->intended(route('super_admin.dashboard'));
        }

        if ($user->isAdmin()) {
            return redirect()->intended(route('admin.dashboard'));
        }

        if ($user->isStaff()) {
            return redirect()->intended(route('staff.dashboard'));
        }

        if ($user->isProjectLeader()) {
            return redirect()->intended(route('tasktracker.dashboard'));
        }

        if ($user->isEmployee()) {
            return redirect()->intended(route('employee.dashboard'));
        }

        return redirect()->route('login');
    }
}
