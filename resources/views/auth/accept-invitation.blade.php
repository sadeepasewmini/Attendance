<!DOCTYPE html>
<html lang="en">
<head>
    <title>Accept invitation | INSCRIPT (PRIVATE) LIMITED</title>
    @include('auth.partials.dark-head')
</head>
<body>
    <main class="auth-shell">
        @include('auth.partials.dark-hero', [
            'badge' => 'Account invitation',
            'heroTitle' => 'Activate your INSCRIPT account',
            'heroDesc' => 'Set a secure password to complete your onboarding and access the Attendance & Shift System.'
        ])

        <section class="auth-main" aria-label="Accept invitation form">
            <div class="glass-card">
                <h1 class="card-title stagger step-0">Accept your invitation</h1>
                <p class="card-subtitle stagger step-1">
                    Set a secure password to activate your provisioned account and access the dashboard.
                </p>

                <div class="info-box stagger step-2">
                    <div class="info-row">
                        <span>Invited user</span>
                        <strong>{{ $invitation->name }}</strong>
                    </div>
                    <div class="info-row">
                        <span>Login email</span>
                        <strong>{{ $invitation->email }}</strong>
                    </div>
                    <div class="info-row">
                        <span>Provisioned role</span>
                        <span class="role-pill">{{ ucfirst(str_replace('_', ' ', $invitation->role)) }}</span>
                    </div>
                </div>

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

                <form action="{{ route('invitations.accept', ['token' => $token]) }}" method="POST" class="auth-form" id="acceptInviteForm">
                    @csrf

                    <div class="field stagger step-3">
                        <label for="password" class="field-label">Choose password</label>
                        <div class="input-wrap">
                            <input
                                type="password"
                                id="password"
                                name="password"
                                required
                                autocomplete="new-password"
                                placeholder="Minimum 12 characters"
                                aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                                class="text-input has-toggle"
                            >
                            <button type="button" class="toggle-pass-btn" data-toggle-for="password" aria-label="Show password" aria-pressed="false">Show</button>
                        </div>
                    </div>

                    <div class="field stagger step-4">
                        <label for="password_confirmation" class="field-label">Confirm password</label>
                        <div class="input-wrap">
                            <input
                                type="password"
                                id="password_confirmation"
                                name="password_confirmation"
                                required
                                autocomplete="new-password"
                                placeholder="Re-enter your chosen password"
                                class="text-input has-toggle"
                            >
                            <button type="button" class="toggle-pass-btn" data-toggle-for="password_confirmation" aria-label="Show password" aria-pressed="false">Show</button>
                        </div>
                    </div>

                    <div class="checklist-box stagger step-5" aria-live="polite">
                        <div class="check-item" id="ruleLength"><span>&bull;</span><span>At least 12 characters</span></div>
                        <div class="check-item" id="ruleAlphaNum"><span>&bull;</span><span>Contains letters and numbers</span></div>
                        <div class="check-item" id="ruleMatch"><span>&bull;</span><span>Passwords match</span></div>
                    </div>

                    <button type="submit" id="submitBtn" class="submit-btn stagger step-6">
                        <span class="btn-spinner" aria-hidden="true"></span>
                        <span id="submitBtnLabel">Activate account &amp; sign in</span>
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
            const form = document.getElementById('acceptInviteForm');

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
                setRule(ruleLength, p.length >= 12);
                setRule(ruleAlphaNum, /[a-zA-Z]/.test(p) && /[0-9]/.test(p));
                setRule(ruleMatch, p.length > 0 && p === c);
            }

            if (passInput) passInput.addEventListener('input', validate);
            if (confirmInput) confirmInput.addEventListener('input', validate);
            validate();

            if (form && submitBtn && submitLabel) {
                form.addEventListener('submit', function () {
                    submitBtn.disabled = true;
                    submitBtn.classList.add('is-loading');
                    submitLabel.textContent = 'Activating account…';
                });
            }
        })();
    </script>
</body>
</html>
