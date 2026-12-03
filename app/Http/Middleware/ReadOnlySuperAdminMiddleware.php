<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ReadOnlySuperAdminMiddleware
{
    /**
     * Operational route prefixes that Super Admin has read-only summary access to.
     * Note: Finance Portal (admin/finance/*) is STRICTLY EXCLUDED and preserves full access for Super Admin.
     */
    protected array $operationalPrefixes = [
        'admin/employees',
        'admin/staff',
        'admin/shifts',
        'admin/attendance',
        'admin/leave',
        'admin/overtime',
        'admin/extra-work',
        'admin/holidays',
        'admin/users',
        'admin/settings',
        'tasks',
        'projects',
    ];

    /**
     * Forbidden GET paths for Super Admin (creation and edit forms of operational modules).
     */
    protected array $forbiddenGetPatterns = [
        '#^admin/employees/create$#',
        '#^admin/employees/\d+/edit$#',
        '#^admin/staff/create$#',
        '#^admin/staff/\d+/edit$#',
        '#^admin/shifts/create$#',
        '#^admin/shifts/\d+/edit$#',
        '#^admin/attendance/create$#',
        '#^admin/attendance/\d+/edit$#',
        '#^admin/holidays/create$#',
        '#^admin/holidays/\d+/edit$#',
        '#^admin/users/create$#',
        '#^admin/users/\d+/edit$#',
        '#^tasks/projects/create$#',
        '#^tasks/projects/\d+/edit$#',
        '#^tasks/items/create$#',
        '#^tasks/items/\d+/edit$#',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Only applies to Super Admin
        if (! $user || ! $user->isSuperAdmin()) {
            return $next($request);
        }

        $path = trim($request->path(), '/');

        // FINANCE PORTAL IS EXEMPT - DO NOT MODIFY OR RESTRICT FINANCE ACCESS
        if (str_starts_with($path, 'admin/finance') || str_starts_with($path, 'finance')) {
            return $next($request);
        }

        // Email recipients settings are specifically managed and configured by Super Admin
        if (str_starts_with($path, 'admin/settings/email-recipients')) {
            return $next($request);
        }

        // 1. Block mutating operational requests from Super Admin (POST, PUT, PATCH, DELETE)
        if (in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            foreach ($this->operationalPrefixes as $prefix) {
                if (str_starts_with($path, $prefix)) {
                    abort(403, 'Super Admin has read-only summary access to operational modules. Operational modifications must be performed by an Administrator.');
                }
            }
        }

        // 2. Block direct URL GET access to operational create/edit forms
        if ($request->isMethod('GET')) {
            foreach ($this->forbiddenGetPatterns as $pattern) {
                if (preg_match($pattern, $path)) {
                    abort(403, 'Super Admin has read-only summary access to operational modules. Management forms are not accessible.');
                }
            }
        }

        return $next($request);
    }
}
