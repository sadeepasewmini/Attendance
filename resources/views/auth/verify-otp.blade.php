<!DOCTYPE html>
<html lang="en">
<head>
    <title>Verify code | INSCRIPT (PRIVATE) LIMITED</title>
    @include('auth.partials.dark-head')
    <style nonce="{{ $cspNonce ?? '' }}">
        .expiry-bar {
            margin-top: 18px;
            padding: 12px 14px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.09);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            font-size: 13px;
            color: var(--text-body);
        }

        .expiry-value {
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            padding: 3px 9px;
            border-radius: 7px;
            background: rgba(255, 255, 255, 0.08);
            color: #FFFFFF;
        }

        .expiry-value.is-low {
            background: var(--error-bg);
            color: var(--error-text);
        }

        .otp-grid {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 8px;
            margin: 10px 0 8px;
        }

        .otp-box {
            width: 100%;
            height: 52px;
            text-align: center;
            font-family: inherit;
            font-size: 20px;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            color: #FFFFFF;
            background: var(--input-bg);
            border: 1px solid var(--input-border);
            border-radius: 10px;
            transition: border-color 150ms ease, box-shadow 150ms ease, background-color 150ms ease;
        }

        .otp-box:focus {
            outline: none;
            border-color: var(--brand-red);
            box-shadow: 0 0 0 4px rgba(228, 38, 42, 0.28);
            background: rgba(255, 255, 255, 0.08);
        }

        .otp-box:disabled {
            opacity: 0.45;
            cursor: not-allowed;
        }

        .resend-row {
            margin-top: 20px;
            padding-top: 16px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            font-size: 13px;
            color: var(--text-body);
        }

        .resend-btn {
            border: 0;
            background: transparent;
            padding: 0;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            color: #FFB4B6;
            cursor: pointer;
            transition: color 150ms ease;
        }

        .resend-btn:hover:not(:disabled) {
            color: #FFFFFF;
            text-decoration: underline;
            text-underline-offset: 3px;
        }

        .resend-btn:disabled {
            color: var(--text-muted);
            cursor: not-allowed;
        }

        .back-row {
            margin-top: 14px;
            text-align: center;
            font-size: 13px;
        }
    </style>
</head>
<body>
    <main class="auth-shell">
        @include('auth.partials.dark-hero', [
            'badge' => 'Identity verification',
            'heroTitle' => 'Verify your 6-digit security code',
            'heroDesc' => 'One-time codes expire automatically to keep your INSCRIPT workforce account protected.'
        ])

        <section class="auth-main" aria-label="Verification code form">
            <div class="glass-card">
                <h1 class="card-title stagger step-0">Verify your code</h1>
                <p class="card-subtitle stagger step-1">
                    We sent a 6-digit verification code to <span class="inline-badge">{{ $maskedEmail ?? $email }}</span>.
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

                <div class="expiry-bar stagger step-2">
                    <span>Code expires in</span>
                    <span id="expiryTimer" class="expiry-value">--:--</span>
                </div>

                <form id="otp-verify-form" action="{{ route('password.otp.verify') }}" method="POST" class="auth-form">
                    @csrf
                    <input type="hidden" name="email" value="{{ $email }}">
                    <input type="hidden" id="otp-hidden-input" name="otp" value="">

                    <div class="field stagger step-3">
                        <label for="otp-box-0" class="field-label">Enter 6-digit code</label>
                        <div class="otp-grid" id="otpGrid">
                            @for($i = 0; $i < 6; $i++)
                                <input
                                    type="text"
                                    inputmode="numeric"
                                    pattern="[0-9]*"
                                    maxlength="1"
                                    autocomplete="{{ $i === 0 ? 'one-time-code' : 'off' }}"
                                    id="otp-box-{{ $i }}"
                                    aria-label="Digit {{ $i + 1 }}"
                                    class="otp-box"
                                >
                            @endfor
                        </div>
                        <p class="field-hint">Tip: You can paste the complete 6-digit code directly into the boxes.</p>
                    </div>

                    <button type="submit" id="otpSubmitBtn" class="submit-btn stagger step-4" disabled>
                        <span class="btn-spinner" aria-hidden="true"></span>
                        <span id="otpSubmitLabel">Verify code &amp; proceed</span>
                    </button>
                </form>

                <div class="resend-row stagger step-5">
                    <span>Didn't receive the email?</span>
                    <form action="{{ route('password.otp.resend') }}" method="POST">
                        @csrf
                        <input type="hidden" name="email" value="{{ $email }}">
                        <button type="submit" id="resendBtn" class="resend-btn">Resend code</button>
                    </form>
                </div>

                <div class="back-row stagger step-6">
                    <a href="{{ route('password.request') }}" class="muted-link">&larr; Use a different email address</a>
                </div>
            </div>
        </section>
    </main>

    <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            let expiresIn = {{ (int) ($expiresIn ?? 300) }};
            let cooldown = {{ (int) ($cooldown ?? 0) }};
            let isVerifying = false;

            const boxes = Array.from(document.querySelectorAll('.otp-box'));
            const hiddenInput = document.getElementById('otp-hidden-input');
            const form = document.getElementById('otp-verify-form');
            const submitBtn = document.getElementById('otpSubmitBtn');
            const submitLabel = document.getElementById('otpSubmitLabel');
            const expiryEl = document.getElementById('expiryTimer');
            const resendBtn = document.getElementById('resendBtn');

            function getOtp() {
                return boxes.map(b => b.value).join('');
            }

            function syncState() {
                const code = getOtp();
                if (hiddenInput) hiddenInput.value = code;
                if (submitBtn) {
                    submitBtn.disabled = code.length !== 6 || expiresIn <= 0 || isVerifying;
                }
            }

            function submitOtp() {
                if (getOtp().length !== 6 || expiresIn <= 0 || isVerifying) return;
                isVerifying = true;
                syncState();
                if (submitBtn && submitLabel) {
                    submitBtn.classList.add('is-loading');
                    submitLabel.textContent = 'Verifying code…';
                }
                if (form) form.submit();
            }

            function formatTime(sec) {
                if (sec <= 0) return '0:00 (Expired)';
                const m = Math.floor(sec / 60);
                const s = sec % 60;
                return m + ':' + (s < 10 ? '0' : '') + s;
            }

            function renderTimers() {
                if (expiryEl) {
                    expiryEl.textContent = formatTime(expiresIn);
                    expiryEl.classList.toggle('is-low', expiresIn <= 60);
                }
                if (expiresIn <= 0) {
                    boxes.forEach(b => b.disabled = true);
                }
                if (resendBtn) {
                    if (cooldown > 0) {
                        resendBtn.disabled = true;
                        resendBtn.textContent = 'Resend code in ' + cooldown + 's';
                    } else {
                        resendBtn.disabled = false;
                        resendBtn.textContent = 'Resend code now';
                    }
                }
                syncState();
            }

            renderTimers();

            setInterval(function () {
                if (expiresIn > 0) expiresIn--;
                if (cooldown > 0) cooldown--;
                renderTimers();
            }, 1000);

            boxes.forEach(function (box, idx) {
                box.addEventListener('input', function (e) {
                    const clean = (e.target.value || '').replace(/[^0-9]/g, '');
                    box.value = clean ? clean.slice(-1) : '';
                    syncState();
                    if (box.value && idx < boxes.length - 1) {
                        boxes[idx + 1].focus();
                    }
                    if (getOtp().length === 6) {
                        submitOtp();
                    }
                });

                box.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        submitOtp();
                        return;
                    }
                    if (e.key === 'Backspace') {
                        if (!box.value && idx > 0) {
                            boxes[idx - 1].value = '';
                            boxes[idx - 1].focus();
                        } else {
                            box.value = '';
                        }
                        syncState();
                    } else if (e.key === 'ArrowLeft' && idx > 0) {
                        boxes[idx - 1].focus();
                    } else if (e.key === 'ArrowRight' && idx < boxes.length - 1) {
                        boxes[idx + 1].focus();
                    }
                });

                box.addEventListener('focus', function () {
                    box.select();
                });

                box.addEventListener('paste', function (e) {
                    e.preventDefault();
                    const pasteData = (e.clipboardData || window.clipboardData).getData('text') || '';
                    const nums = pasteData.replace(/[^0-9]/g, '').slice(0, 6).split('');
                    nums.forEach(function (ch, i) {
                        if (boxes[i]) boxes[i].value = ch;
                    });
                    syncState();
                    const target = boxes[Math.min(nums.length, 5)];
                    if (target) target.focus();
                    if (getOtp().length === 6) {
                        submitOtp();
                    }
                });
            });

            if (form) {
                form.addEventListener('submit', function (e) {
                    e.preventDefault();
                    submitOtp();
                });
            }

            if (boxes[0] && expiresIn > 0) {
                boxes[0].focus();
            }
        })();
    </script>
</body>
</html>
