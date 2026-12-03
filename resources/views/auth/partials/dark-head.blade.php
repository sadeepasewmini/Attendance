    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="INSCRIPT (Private) Limited Attendance & Shift Management System.">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/inscript-favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/inscript-favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link id="auth-gfont-pjs" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" media="print">
    <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            var l = document.getElementById('auth-gfont-pjs');
            if (!l) return;
            if (l.sheet) { l.media = 'all'; return; }
            l.addEventListener('load', function () { l.media = 'all'; });
        })();
    </script>
    <noscript><link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet"></noscript>
    <style nonce="{{ $cspNonce ?? '' }}">
        :root {
            --bg-top: #241519;
            --bg-bottom: #1A0F12;
            --brand-red: #E4262A;
            --brand-red-hover: #C41D21;
            --glass-bg: rgba(255, 255, 255, 0.04);
            --glass-border: rgba(255, 255, 255, 0.10);
            --input-bg: rgba(255, 255, 255, 0.05);
            --input-border: rgba(255, 255, 255, 0.13);
            --text-primary: #FFFFFF;
            --text-body: rgba(255, 255, 255, 0.62);
            --text-muted: rgba(255, 255, 255, 0.48);
            --error-bg: rgba(228, 38, 42, 0.14);
            --error-border: rgba(228, 38, 42, 0.36);
            --error-text: #FFB4B6;
            --success-bg: rgba(34, 197, 94, 0.14);
            --success-border: rgba(134, 239, 172, 0.32);
            --success-text: #86EFAC;
        }

        *, *::before, *::after {
            box-sizing: border-box;
        }

        html, body {
            margin: 0;
            padding: 0;
            min-height: 100%;
            background: linear-gradient(160deg, var(--bg-top), var(--bg-bottom));
            color: var(--text-primary);
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            font-size: 15px;
            line-height: 1.55;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        .auth-shell {
            position: relative;
            min-height: 100vh;
            width: 100%;
            display: flex;
            overflow: hidden;
            background: linear-gradient(160deg, var(--bg-top), var(--bg-bottom));
        }

        .auth-glow {
            position: fixed;
            left: -140px;
            bottom: -160px;
            width: 560px;
            height: 560px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(228, 38, 42, 0.30) 0%, rgba(228, 38, 42, 0.08) 45%, transparent 72%);
            pointer-events: none;
            z-index: 0;
        }

        /* Left Brand / Hero Side */
        .auth-hero {
            position: relative;
            z-index: 1;
            flex: 1 1 52%;
            min-width: 0;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 40px 48px;
            overflow: hidden;
        }

        .hero-rings {
            position: absolute;
            top: 50%;
            left: 50%;
            width: min(560px, 78vw);
            height: min(560px, 78vw);
            transform: translate(-50%, -50%);
            pointer-events: none;
            opacity: 0.55;
        }

        .hero-ring-outer {
            transform-origin: 280px 280px;
            animation: slowRotate 80s linear infinite;
        }

        .hero-ring-inner {
            transform-origin: 280px 280px;
            animation: slowRotateReverse 55s linear infinite;
        }

        .hero-header {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .hero-logo {
            height: 30px;
            width: auto;
            display: block;
        }

        .hero-system {
            font-size: 13.5px;
            font-weight: 500;
            color: var(--text-body);
        }

        .hero-body {
            position: relative;
            z-index: 2;
            max-width: 440px;
            margin: auto 0;
            padding: 28px 0;
        }

        .hero-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 13px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.12);
            color: rgba(255, 255, 255, 0.88);
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 18px;
        }

        .pulse-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--brand-red);
            box-shadow: 0 0 0 0 rgba(228, 38, 42, 0.55);
            animation: markerPulse 2.4s ease-out infinite;
            flex-shrink: 0;
        }

        .hero-title {
            margin: 0;
            font-size: clamp(28px, 3vw, 36px);
            font-weight: 700;
            line-height: 1.2;
            letter-spacing: -0.025em;
            color: var(--text-primary);
        }

        .hero-desc {
            margin: 14px 0 0;
            font-size: 15px;
            color: var(--text-body);
            line-height: 1.6;
        }

        .hero-footer {
            position: relative;
            z-index: 2;
            font-size: 13px;
            color: var(--text-muted);
        }

        .hero-footer a {
            color: rgba(255, 255, 255, 0.78);
            text-decoration: none;
        }

        .hero-footer a:hover {
            color: #FFFFFF;
            text-decoration: underline;
            text-underline-offset: 3px;
        }

        /* Right Glass Form Side */
        .auth-main {
            position: relative;
            z-index: 1;
            flex: 0 0 48%;
            min-width: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 36px 32px;
        }

        .glass-card {
            width: 100%;
            max-width: 440px;
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 40px;
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.38);
        }

        .stagger {
            animation: fadeSlideUp 520ms cubic-bezier(0.22, 1, 0.36, 1) backwards;
            animation-delay: calc(var(--step, 0) * 65ms);
        }

        .step-0 { --step: 0; }
        .step-1 { --step: 1; }
        .step-2 { --step: 2; }
        .step-3 { --step: 3; }
        .step-4 { --step: 4; }
        .step-5 { --step: 5; }
        .step-6 { --step: 6; }

        .card-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: rgba(228, 38, 42, 0.14);
            border: 1px solid rgba(228, 38, 42, 0.30);
            color: var(--brand-red);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 16px;
        }

        .card-icon.is-success {
            background: var(--success-bg);
            border-color: var(--success-border);
            color: var(--success-text);
        }

        .card-icon svg {
            width: 22px;
            height: 22px;
        }

        h1, .card-title {
            margin: 0;
            font-size: 28px;
            font-weight: 700;
            line-height: 1.2;
            letter-spacing: -0.02em;
            color: var(--text-primary);
        }

        .card-subtitle {
            margin: 10px 0 0;
            font-size: 14.5px;
            color: var(--text-body);
            line-height: 1.55;
        }

        .inline-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 6px;
            background: rgba(255, 255, 255, 0.08);
            color: #FFFFFF;
            font-weight: 600;
            font-size: 13.5px;
        }

        /* Alerts */
        .alert {
            margin-top: 18px;
            padding: 12px 14px;
            border-radius: 10px;
            border: 1px solid transparent;
            display: flex;
            align-items: flex-start;
            gap: 10px;
            font-size: 13.5px;
            font-weight: 500;
            line-height: 1.45;
        }

        .alert svg {
            width: 18px;
            height: 18px;
            flex-shrink: 0;
            margin-top: 1px;
        }

        .alert-error {
            background: var(--error-bg);
            border-color: var(--error-border);
            color: var(--error-text);
            animation: errorShake 500ms cubic-bezier(0.36, 0.07, 0.19, 0.97) backwards;
        }

        .alert-success {
            background: var(--success-bg);
            border-color: var(--success-border);
            color: var(--success-text);
            animation: fadeSlideUp 380ms ease backwards;
        }

        /* Form Fields */
        .auth-form {
            margin-top: 24px;
        }

        .field {
            margin-bottom: 18px;
        }

        .field-label {
            display: block;
            margin-bottom: 7px;
            font-size: 13.5px;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.88);
        }

        .input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }

        .text-input {
            width: 100%;
            height: 48px;
            padding: 0 14px;
            border: 1px solid var(--input-border);
            border-radius: 10px;
            background: var(--input-bg);
            color: #FFFFFF;
            font-family: inherit;
            font-size: 15px;
            transition: border-color 150ms ease, box-shadow 150ms ease, background-color 150ms ease;
        }

        .text-input.has-toggle {
            padding-right: 68px;
        }

        .text-input::placeholder {
            color: rgba(255, 255, 255, 0.38);
        }

        .text-input:focus {
            outline: none;
            border-color: var(--brand-red);
            box-shadow: 0 0 0 4px rgba(228, 38, 42, 0.28);
            background: rgba(255, 255, 255, 0.07);
        }

        .text-input:disabled {
            opacity: 0.65;
            cursor: not-allowed;
        }

        /* Dark autofill override */
        .text-input:-webkit-autofill,
        .text-input:-webkit-autofill:hover,
        .text-input:-webkit-autofill:focus {
            -webkit-text-fill-color: #FFFFFF;
            -webkit-box-shadow: 0 0 0 1000px #251519 inset;
            transition: background-color 5000s ease-in-out 0s;
            caret-color: #FFFFFF;
        }

        .toggle-pass-btn {
            position: absolute;
            right: 8px;
            height: 32px;
            padding: 0 10px;
            border: 0;
            border-radius: 7px;
            background: transparent;
            color: var(--text-body);
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: color 150ms ease, background-color 150ms ease;
        }

        .toggle-pass-btn:hover {
            color: #FFFFFF;
            background: rgba(255, 255, 255, 0.08);
        }

        .field-hint {
            margin: 7px 0 0;
            font-size: 12.5px;
            color: var(--text-muted);
        }

        /* Primary Button */
        .submit-btn {
            position: relative;
            width: 100%;
            height: 50px;
            border: 0;
            border-radius: 10px;
            background: var(--brand-red);
            color: #FFFFFF;
            font-family: inherit;
            font-size: 15.5px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            overflow: hidden;
            box-shadow: 0 10px 24px -8px rgba(228, 38, 42, 0.45);
            transition: background-color 150ms ease, box-shadow 150ms ease, transform 120ms ease, opacity 150ms ease;
        }

        .submit-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -120%;
            width: 60%;
            height: 100%;
            background: linear-gradient(105deg, transparent 0%, rgba(255, 255, 255, 0.22) 50%, transparent 100%);
            transform: skewX(-18deg);
            pointer-events: none;
        }

        .submit-btn:hover:not(:disabled) {
            background: var(--brand-red-hover);
            box-shadow: 0 12px 28px -8px rgba(196, 29, 33, 0.55);
        }

        .submit-btn:hover:not(:disabled)::before {
            animation: shineSweep 680ms ease;
        }

        .submit-btn:active:not(:disabled) {
            transform: translateY(1px);
        }

        .submit-btn:disabled {
            opacity: 0.48;
            cursor: not-allowed;
        }

        .submit-btn.is-loading {
            opacity: 0.85;
            cursor: wait;
        }

        .btn-spinner {
            display: none;
            width: 18px;
            height: 18px;
            border: 2px solid rgba(255, 255, 255, 0.35);
            border-top-color: #FFFFFF;
            border-radius: 50%;
            animation: spin 700ms linear infinite;
        }

        .submit-btn.is-loading .btn-spinner {
            display: inline-block;
        }

        .card-footer-links {
            margin-top: 22px;
            padding-top: 18px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 13.5px;
        }

        .muted-link {
            color: var(--text-body);
            text-decoration: none;
            font-weight: 500;
            transition: color 150ms ease;
        }

        .muted-link:hover {
            color: #FFFFFF;
        }

        .info-box {
            margin-top: 18px;
            padding: 14px 16px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.09);
            font-size: 13px;
            color: var(--text-body);
        }

        .info-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 5px 0;
        }

        .info-row strong {
            color: #FFFFFF;
            font-weight: 600;
        }

        .role-pill {
            display: inline-flex;
            align-items: center;
            padding: 3px 9px;
            border-radius: 999px;
            background: rgba(228, 38, 42, 0.16);
            border: 1px solid rgba(228, 38, 42, 0.34);
            color: #FFB4B6;
            font-size: 12px;
            font-weight: 600;
        }

        .checklist-box {
            margin: 0 0 18px;
            padding: 14px 16px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.09);
            font-size: 13px;
            color: var(--text-muted);
            display: flex;
            flex-direction: column;
            gap: 7px;
        }

        .check-item {
            display: flex;
            align-items: center;
            gap: 8px;
            transition: color 150ms ease;
        }

        .check-item.is-met {
            color: var(--success-text);
            font-weight: 600;
        }

        :focus-visible {
            outline: 2px solid var(--brand-red);
            outline-offset: 2px;
        }

        .text-input:focus-visible {
            outline: none;
        }

        @media (max-width: 959.98px) {
            .auth-shell {
                flex-direction: column;
            }

            .auth-hero {
                flex: none;
                padding: 16px 20px;
                border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            }

            .hero-rings,
            .hero-body,
            .hero-footer {
                display: none;
            }

            .hero-logo {
                height: 24px;
            }

            .auth-main {
                flex: 1;
                padding: 24px 16px 32px;
                align-items: flex-start;
            }

            .glass-card {
                max-width: 100%;
                padding: 22px;
            }
        }

        @keyframes slowRotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        @keyframes slowRotateReverse {
            from { transform: rotate(360deg); }
            to { transform: rotate(0deg); }
        }

        @keyframes markerPulse {
            0% { box-shadow: 0 0 0 0 rgba(228, 38, 42, 0.6); }
            70% { box-shadow: 0 0 0 8px rgba(228, 38, 42, 0); }
            100% { box-shadow: 0 0 0 0 rgba(228, 38, 42, 0); }
        }

        @keyframes fadeSlideUp {
            from { opacity: 0; transform: translateY(12px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes errorShake {
            0% { opacity: 0; transform: translateY(-6px); }
            30% { opacity: 1; transform: translateX(-5px); }
            50% { transform: translateX(4px); }
            70% { transform: translateX(-3px); }
            85% { transform: translateX(2px); }
            100% { opacity: 1; transform: translateX(0); }
        }

        @keyframes shineSweep {
            from { left: -120%; }
            to { left: 160%; }
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }

            .hero-ring-outer,
            .hero-ring-inner,
            .pulse-dot {
                animation: none !important;
            }
        }
    </style>
