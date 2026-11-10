<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class FinanceAccessMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, ?string $requiredCapability = null): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        // The Finance Portal is strictly restricted to Super Admin only
        if (! $user->isSuperAdmin()) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Access Denied: The Finance & Accounting Portal is restricted exclusively to the Super Admin.'], 403);
            }

            $targetRoute = match ($user->role) {
                'admin' => 'admin.dashboard',
                'staff' => 'staff.dashboard',
                default => 'employee.dashboard',
            };

            return redirect()->route($targetRoute)
                ->with('error', 'Access Denied: The Finance & Accounting Portal is restricted exclusively to the Super Admin.');
        }

        return $next($request);
    }
}
