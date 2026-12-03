<!DOCTYPE html>
<html lang="en">
<head>
    <title>Invalid invitation | INSCRIPT (PRIVATE) LIMITED</title>
    @include('auth.partials.dark-head')
</head>
<body>
    <main class="auth-shell">
        @include('auth.partials.dark-hero', [
            'badge' => 'Invitation notice',
            'heroTitle' => 'This invitation link is no longer active',
            'heroDesc' => 'Invitation links expire after a limited time or once an account has already been activated.'
        ])

        <section class="auth-main" aria-label="Invitation status">
            <div class="glass-card">
                <div class="card-icon stagger step-0" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 9v4" />
                        <path d="M12 17h.01" />
                        <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" />
                    </svg>
                </div>

                <h1 class="card-title stagger step-1">Invitation unavailable</h1>
                <p class="card-subtitle stagger step-2">
                    {{ $message ?? 'This invitation link is invalid, has expired, or has already been accepted.' }}
                </p>

                <div style="margin-top: 24px;" class="stagger step-3">
                    <a href="{{ route('login') }}" class="submit-btn">
                        <span>Back to sign in</span>
                    </a>
                </div>

                <p class="field-hint stagger step-4" style="margin-top: 18px;">
                    If you believe this is an error, please contact your company system administrator to issue a fresh invitation.
                </p>
            </div>
        </section>
    </main>
</body>
</html>
