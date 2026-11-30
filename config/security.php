<?php

return [
    /*
    |--------------------------------------------------------------------------
    | HTTP Security Headers & Content Security Policy
    |--------------------------------------------------------------------------
    */
    'hsts_enabled' => env('SECURITY_HSTS_ENABLED', true),
    'hsts_max_age' => (int) env('SECURITY_HSTS_MAX_AGE', 31536000),
    'hsts_include_subdomains' => env('SECURITY_HSTS_INCLUDE_SUBDOMAINS', false),

    'x_frame_options' => env('SECURITY_X_FRAME_OPTIONS', 'SAMEORIGIN'),
    'referrer_policy' => env('SECURITY_REFERRER_POLICY', 'strict-origin-when-cross-origin'),
    'cross_origin_resource_policy' => env('SECURITY_CORP', 'same-origin'),
    'permissions_policy' => env(
        'SECURITY_PERMISSIONS_POLICY',
        'camera=(), microphone=(), geolocation=(), payment=(), usb=(), magnetometer=(), gyroscope=(), accelerometer=()'
    ),

    /*
    |--------------------------------------------------------------------------
    | Content-Security-Policy
    |--------------------------------------------------------------------------
    | Enforced CSP across all routes, plus strict nonce-based CSP on
    | self-contained routes (e.g. login) that do not use inline attributes.
    | Report-Only surfaces remaining inline/eval usage prior to full nonce migration.
    */
    'csp_enforced' => env(
        'SECURITY_CSP_ENFORCED',
        "default-src 'self'; "
        ."script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.tailwindcss.com https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; "
        ."style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
        ."font-src 'self' https://fonts.gstatic.com data:; "
        ."img-src 'self' data: blob:; "
        ."connect-src 'self' https://cdn.jsdelivr.net; "
        ."frame-ancestors 'self'; object-src 'none'; base-uri 'self'; form-action 'self';"
    ),

    'csp_report_only' => env(
        'SECURITY_CSP_REPORT_ONLY',
        "default-src 'self'; "
        ."script-src 'self' https://cdn.tailwindcss.com https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; "
        ."style-src 'self' https://fonts.googleapis.com 'unsafe-inline'; "
        ."font-src 'self' https://fonts.gstatic.com data:; "
        ."img-src 'self' data: blob:; "
        ."connect-src 'self' https://cdn.jsdelivr.net; "
        ."frame-ancestors 'self'; object-src 'none'; base-uri 'self'; form-action 'self';"
    ),
];
