<!DOCTYPE html>
<html lang="en">
<head>
    <title>Password reset successful | INSCRIPT (PRIVATE) LIMITED</title>
    @include('auth.partials.dark-head')
</head>
<body>
    <main class="auth-shell">
        @include('auth.partials.dark-hero', [
            'badge' => 'Security update complete',
            'heroTitle' => 'Your password has been updated',
            'heroDesc' => 'Your INSCRIPT account credentials are now updated. You can sign in to the portal immediately.'
        ])

        <section class="auth-main" aria-label="Password reset confirmation">
            <div class="glass-card">
                <div class="card-icon is-success stagger step-0" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M5 13l4 4L19 7" />
                    </svg>
                </div>

                <h1 class="card-title stagger step-1">Password reset successfully</h1>
                <p class="card-subtitle stagger step-2">
                    Your password has been reset successfully. Please log in using your new password.
                </p>

                <div class="info-box stagger step-3">
                    <div style="font-weight: 600; color: #FFFFFF; margin-bottom: 4px;">Security confirmation dispatched</div>
                    <div>A confirmation notice has been sent to your registered email address with the timestamp of this change.</div>
                </div>

                <div style="margin-top: 24px;" class="stagger step-4">
                    <a href="{{ route('login') }}" class="submit-btn">
                        <span>Sign in to dashboard</span>
                    </a>
                </div>
            </div>
        </section>
    </main>
</body>
</html>
