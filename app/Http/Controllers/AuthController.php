<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
        $input = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $loginInput = trim($input['email']);
        $throttleKey = 'login:'.Str::transliterate(Str::lower($loginInput).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors([
                'email' => 'Too many login attempts. Please try again in '.$seconds.' seconds.',
            ])->onlyInput('email');
        }

        $remember = $request->boolean('remember');

        // Resolve identifier as direct email or recognized username (e.g., 'superadmin' -> 'superadmin@attendance.com')
        $resolvedEmail = $loginInput;
        if (! filter_var($loginInput, FILTER_VALIDATE_EMAIL)) {
            $matchedUser = User::where('email', $loginInput.'@attendance.com')
                ->orWhere('email', $loginInput)
                ->orWhere('name', $loginInput)
                ->first();

            if ($matchedUser) {
                $resolvedEmail = $matchedUser->email;
            }
        }

        $credentials = [
            'email' => $resolvedEmail,
            'password' => $input['password'],
        ];

        if (Auth::attempt($credentials, $remember)) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();
            $user = Auth::user();

            if ($user->status !== 'active') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'email' => 'Your account is currently '.$user->status.'. Please contact your system administrator.',
                ])->onlyInput('email');
            }

            // Track last login time
            $user->forceFill(['last_login_at' => now()])->save();

            return $this->redirectBasedOnRole($user);
        }

        RateLimiter::hit($throttleKey, 60);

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
