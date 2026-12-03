<!DOCTYPE html>
<html lang="en">
<head>
    <title>Set New Password | INSCRIPT (PRIVATE) LIMITED</title>
    @include('auth.partials.dark-head')
</head>
<body>
    <main class="auth-shell">
        @include('auth.partials.dark-hero', [
            'badge' => 'OTP verified',
            'heroTitle' => 'Choose a strong new password',
            'heroDesc' => 'Use at least 12 characters combining letters and numbers to protect your INSCRIPT account.'
        ])

        <section class="auth-main" aria-label="Reset password form">
            <div class="glass-card">
                <h1 class="card-title stagger step-0">Create New Password</h1>
                <p class="card-subtitle stagger step-1">
                    Identity verified for <span class="inline-badge">{{ $email }}</span>. Enter your new password below.
                </p>

                @if(session('success'))
                    <div role="status" class="alert alert-success">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10" />
                            <path d="m9 12 2 2 4-4" />
                        </svg>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if($errors->any())
                    <div role="alert" class="alert alert-error">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10" />
                            <line x1="12" y1="8" x2="12" y2="12" />
                            <line x1="12" y1="16" x2="12.01" y2="16" />
                        </svg>
                        <div>
                            @foreach($errors->all() as $err)
                                <div>{{ $err }}</div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <form action="{{ route('password.update') }}" method="POST" class="auth-form" id="resetForm">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">

                    <div class="field stagger step-2">
                        <label for="account_email" class="field-label">Account email</label>
                        <input type="email" id="account_email" value="{{ $email }}" disabled class="text-input">
                    </div>

                    <div class="field stagger step-3">
                        <label for="password" class="field-label">New password</label>
                        <div class="input-wrap">
                            <input
                                type="password"
                                id="password"
                                name="password"
                                required
                                autofocus
                                autocomplete="new-password"
                                placeholder="Minimum 12 characters"
                                aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                                class="text-input has-toggle"
                            >
                            <button type="button" class="toggle-pass-btn" data-toggle-for="password" aria-label="Show password" aria-pressed="false">Show</button>
                        </div>
                    </div>

                    <div class="field stagger step-4">
                        <label for="password_confirmation" class="field-label">Confirm new password</label>
                        <div class="input-wrap">
                            <input
                                type="password"
                                id="password_confirmation"
                                name="password_confirmation"
                                required
                                autocomplete="new-password"
                                placeholder="Re-enter your new password"
                                class="text-input has-toggle"
                            >
                            <button type="button" class="toggle-pass-btn" data-toggle-for="password_confirmation" aria-label="Show password" aria-pressed="false">Show</button>
                        </div>
                    </div>

                    <div class="checklist-box stagger step-5" aria-live="polite">
                        <div class="check-item" id="ruleLength"><span>&bull;</span><span>At least 12 characters long</span></div>
                        <div class="check-item" id="ruleAlphaNum"><span>&bull;</span><span>Contains both letters and numbers</span></div>
                        <div class="check-item" id="ruleMatch"><span>&bull;</span><span>Password confirmation matches</span></div>
                    </div>

                    <button type="submit" id="submitBtn" class="submit-btn stagger step-6" disabled>
                        <span class="btn-spinner" aria-hidden="true"></span>
                        <span id="submitBtnLabel">Update password &amp; continue</span>
                    </button>
                </form>
            </div>
        </section>
    </main>

    <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            const passInput = document.getElementById('password');
            const confirmInput = document.getElementById('password_confirmation');
            const ruleLength = document.getElementById('ruleLength');
            const ruleAlphaNum = document.getElementById('ruleAlphaNum');
            const ruleMatch = document.getElementById('ruleMatch');
            const submitBtn = document.getElementById('submitBtn');
            const submitLabel = document.getElementById('submitBtnLabel');
            const form = document.getElementById('resetForm');

            document.querySelectorAll('[data-toggle-for]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const target = document.getElementById(btn.getAttribute('data-toggle-for'));
                    if (!target) return;
                    const show = target.type === 'password';
                    target.type = show ? 'text' : 'password';
                    btn.textContent = show ? 'Hide' : 'Show';
                    btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
                    btn.setAttribute('aria-pressed', show ? 'true' : 'false');
                });
            });

            function setRule(el, ok) {
                if (!el) return;
                el.classList.toggle('is-met', ok);
                const icon = el.querySelector('span:first-child');
                if (icon) icon.textContent = ok ? '✓' : '•';
            }

            function validate() {
                const p = passInput ? passInput.value : '';
                const c = confirmInput ? confirmInput.value : '';
                const hasLen = p.length >= 12;
                const hasAlphaNum = /[a-zA-Z]/.test(p) && /[0-9]/.test(p);
                const matches = p.length > 0 && p === c;

                setRule(ruleLength, hasLen);
                setRule(ruleAlphaNum, hasAlphaNum);
                setRule(ruleMatch, matches);

                if (submitBtn) {
                    submitBtn.disabled = !(hasLen && hasAlphaNum && matches);
                }
            }

            if (passInput) passInput.addEventListener('input', validate);
            if (confirmInput) confirmInput.addEventListener('input', validate);
            validate();

            if (form && submitBtn && submitLabel) {
                form.addEventListener('submit', function () {
                    submitBtn.disabled = true;
                    submitBtn.classList.add('is-loading');
                    submitLabel.textContent = 'Updating password…';
                });
            }
        })();
    </script>
</body>
</html>
