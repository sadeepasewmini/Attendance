<!DOCTYPE html>
<html lang="en">
<head>
    <title>Forgot password | INSCRIPT (PRIVATE) LIMITED</title>
    @include('auth.partials.dark-head')
</head>
<body>
    <main class="auth-shell">
        @include('auth.partials.dark-hero', [
            'badge' => 'Account recovery',
            'heroTitle' => 'Reset your portal password securely',
            'heroDesc' => 'Enter your verified INSCRIPT email address to receive a one-time 6-digit verification code.'
        ])

        <section class="auth-main" aria-label="Password recovery form">
            <div class="glass-card">
                <h1 class="card-title stagger step-0">Forgot Password?</h1>
                <p class="card-subtitle stagger step-1">
                    Enter your registered account email below. We will send a 6-digit verification code to reset your password.
                </p>

                @if(session('status'))
                    <div role="status" class="alert alert-success">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10" />
                            <path d="m9 12 2 2 4-4" />
                        </svg>
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                @if($errors->any())
                    <div role="alert" class="alert alert-error">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10" />
                            <line x1="12" y1="8" x2="12" y2="12" />
                            <line x1="12" y1="16" x2="12.01" y2="16" />
                        </svg>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <form action="{{ route('password.email') }}" method="POST" class="auth-form" id="forgotForm">
                    @csrf

                    <div class="field stagger step-2">
                        <label for="email" class="field-label">Registered Email Address</label>
                        <div class="input-wrap">
                            <input
                                type="email"
                                id="email"
                                name="email"
                                value="{{ old('email', session('password_reset_email')) }}"
                                required
                                autofocus
                                autocomplete="email"
                                placeholder="you@inscript.lk"
                                aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                                class="text-input"
                            >
                        </div>
                        <p class="field-hint">Works for all roles: Admin, Staff, Project Leader, and Employee.</p>
                    </div>

                    <button type="submit" id="submitBtn" class="submit-btn stagger step-3">
                        <span class="btn-spinner" aria-hidden="true"></span>
                        <span id="submitBtnLabel">Send Verification Code (OTP)</span>
                    </button>
                </form>

                <div class="card-footer-links stagger step-4">
                    <a href="{{ route('login') }}" class="muted-link">&larr; Back to sign in</a>
                </div>
            </div>
        </section>
    </main>

    <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            const form = document.getElementById('forgotForm');
            const btn = document.getElementById('submitBtn');
            const label = document.getElementById('submitBtnLabel');
            if (form && btn && label) {
                form.addEventListener('submit', function () {
                    btn.disabled = true;
                    btn.classList.add('is-loading');
                    label.textContent = 'Sending verification code…';
                });
            }
        })();
    </script>
</body>
</html>
