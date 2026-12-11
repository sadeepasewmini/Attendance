<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Apply defensive HTTP security headers and strip technology disclosure headers.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (function_exists('header_remove')) {
            @header_remove('X-Powered-By');
        }

        $cspNonce = base64_encode(random_bytes(16));
        $request->attributes->set('csp_nonce', $cspNonce);
        View::share('cspNonce', $cspNonce);

        $response = $next($request);

        $response->headers->remove('X-Powered-By');
        $response->headers->remove('Server');

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', (string) config('security.x_frame_options', 'DENY'));
        $response->headers->set('Referrer-Policy', (string) config('security.referrer_policy', 'strict-origin-when-cross-origin'));
        $response->headers->set('Permissions-Policy', (string) config('security.permissions_policy'));
        $response->headers->set('Cross-Origin-Resource-Policy', (string) config('security.cross_origin_resource_policy', 'same-origin'));
        $response->headers->set('Cross-Origin-Opener-Policy', (string) config('security.cross_origin_opener_policy', 'same-origin'));
        $response->headers->set('X-Permitted-Cross-Domain-Policies', (string) config('security.x_permitted_cross_domain_policies', 'none'));

        $isHttps = $request->isSecure()
            || strtolower((string) $request->headers->get('X-Forwarded-Proto')) === 'https';

        if ($isHttps && config('security.hsts_enabled', true)) {
            $maxAge = (int) config('security.hsts_max_age', 31536000);
            $hsts = "max-age={$maxAge}";
            if (config('security.hsts_include_subdomains', false)) {
                $hsts .= '; includeSubDomains';
            }
            $response->headers->set('Strict-Transport-Security', $hsts);
        }

        if ($request->routeIs('login')) {
            $strictLoginCsp = "default-src 'self'; "
                ."script-src 'self' 'nonce-{$cspNonce}'; "
                ."style-src 'self' 'nonce-{$cspNonce}' https://fonts.googleapis.com; "
                ."font-src 'self' https://fonts.gstatic.com data:; "
                ."img-src 'self' data: blob:; "
                ."connect-src 'self'; "
                ."frame-ancestors 'none'; object-src 'none'; base-uri 'self'; form-action 'self';";
            $response->headers->set('Content-Security-Policy', $strictLoginCsp);
        } else {
            $cspEnforced = trim((string) config('security.csp_enforced', ''));
            if ($cspEnforced !== '') {
                $response->headers->set('Content-Security-Policy', $cspEnforced);
            }

            $cspReportOnly = trim((string) config('security.csp_report_only', ''));
            if ($cspReportOnly !== '') {
                $response->headers->set('Content-Security-Policy-Report-Only', $cspReportOnly);
            }
        }

        // Prevent browser/proxy caching of authenticated HTML pages and sensitive downloads
        $contentType = (string) $response->headers->get('Content-Type', '');
        $contentDisposition = strtolower((string) $response->headers->get('Content-Disposition', ''));
        $isSensitiveDownload = str_contains($contentDisposition, 'attachment')
            || str_contains($contentType, 'application/pdf')
            || str_contains($contentType, 'text/csv');

        if ($isSensitiveDownload || ($request->user() && $response->isSuccessful() && ($contentType === '' || str_contains($contentType, 'text/html')))) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
            $response->headers->set('Pragma', 'no-cache');
        }

        return $response;
    }
}
