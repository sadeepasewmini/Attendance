<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     * @param  string  ...$roles
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        $hasRole = in_array($user->role, $roles, true)
            || ($user->isSuperAdmin() && in_array('admin', $roles, true));

        if (! $hasRole) {
            abort(403, 'Unauthorized. Your role ['.$user->role.'] does not have access to this resource.');
        }

        if ($user->status !== 'active') {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'Your account is '.$user->status.'. Please contact the administrator.']);
        }

        return $next($request);
    }
}
