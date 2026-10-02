<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ReadOnlyStaffMiddleware
{
    /**
     * Handle an incoming request.
     * If current user is staff or employee, reject any mutating HTTP method (POST, PUT, PATCH, DELETE).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && in_array($user->role, ['staff', 'employee'])) {
            if (in_array(strtoupper($request->method()), ['POST', 'PUT', 'PATCH', 'DELETE'])) {
                abort(403, 'Forbidden: '.ucfirst($user->role).' accounts have display-only access and cannot modify system records.');
            }
        }

        return $next($request);
    }
}
