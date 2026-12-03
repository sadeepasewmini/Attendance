<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Sign in to the INSCRIPT (Private) Limited Attendance & Shift Management System.">
    <title>Sign in | INSCRIPT (PRIVATE) LIMITED</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/inscript-favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/inscript-favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link id="auth-gfont-pjs" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet" media="print">
    <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            var l = document.getElementById('auth-gfont-pjs');
            if (!l) return;
            if (l.sheet) { l.media = 'all'; return; }
            l.addEventListener('load', function () { l.media = 'all'; });
        })();
    </script>
    <noscript><link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet"></noscript>

    <style nonce="{{ $cspNonce ?? '' }}">
        @property --angle {
            syntax: '<angle>';
            initial-value: 0deg;
            inherits: false;
        }

        :root {
            --ink-deep: #1A0F12;
            --ink-warm: #241519;
            --brand-red: #E4262A;
            --brand-red-hover: #C41D21;
            --brand-red-dark: #9F1619;
            --link-red: #FF7A7D;
            --text-white: #FFFFFF;
            --text-muted: rgba(255, 255, 255, 0.62);
            --text-soft: rgba(255, 255, 255, 0.44);
            --glass-bg: rgba(255, 255, 255, 0.04);
            --glass-border: rgba(255, 255, 255, 0.10);
            --input-bg: rgba(255, 255, 255, 0.05);
            --input-border: rgba(255, 255, 255, 0.13);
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
            background: linear-gradient(155deg, var(--ink-warm) 0%, var(--ink-deep) 100%);
            color: var(--text-white);
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            font-size: 15px;
            line-height: 1.55;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        .login-shell {
            position: relative;
            min-height: 100vh;
            width: 100%;
            display: flex;
            overflow: hidden;
            background: linear-gradient(155deg, var(--ink-warm) 0%, var(--ink-deep) 100%);
        }

        /* Whole-page Particle Canvas & Pointer Spotlight */
        .particle-canvas {
            position: fixed;
            inset: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 0;
        }

        .cursor-spotlight {
            position: fixed;
            inset: 0;
            pointer-events: none;
            z-index: 0;
            opacity: 0;
            transition: opacity 280ms ease;
            background: radial-gradient(380px circle at var(--mx, 50%) var(--my, 50%), rgba(228, 38, 42, 0.15), transparent 65%);
        }

        .cursor-spotlight.is-active {
            opacity: 1;
        }

        /* Corner Radial Glows */
        .glow-bl {
            position: fixed;
            left: -160px;
            bottom: -180px;
            width: 580px;
            height: 580px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(228, 38, 42, 0.30) 0%, rgba(159, 22, 25, 0.10) 45%, transparent 72%);
            pointer-events: none;
            z-index: 0;
            animation: glowDrift 14s ease-in-out infinite alternate;
        }

        .glow-tr {
            position: fixed;
            top: -180px;
            right: -140px;
            width: 520px;
            height: 520px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(196, 29, 33, 0.22) 0%, rgba(159, 22, 25, 0.06) 46%, transparent 72%);
            pointer-events: none;
            z-index: 0;
        }

        /* Concentric Rings SVG (Desktop left-center, Mobile top-right behind card) */
        .rings-bg {
            position: fixed;
            top: 50%;
            left: 27%;
            width: min(640px, 52vw);
            height: min(640px, 52vw);
            transform: translate(-50%, -50%);
            pointer-events: none;
            z-index: 0;
        }

        .rings-rotator {
            transform-origin: 320px 320px;
            animation: ringsSpin 90s linear infinite;
        }

        .orbit-white {
            transform-origin: 320px 320px;
            animation: orbitCW 16s linear infinite;
        }

        .orbit-red {
            transform-origin: 320px 320px;
            animation: orbitCCW 26s linear infinite;
        }

        .radar-ripple {
            transform-origin: 320px 320px;
            animation: radarExpand 5.4s cubic-bezier(0.16, 1, 0.3, 1) infinite;
        }

        .radar-ripple-2 {
            animation-delay: 1.8s;
        }

        .radar-ripple-3 {
            animation-delay: 3.6s;
        }

        /* =========================================================
           LEFT BRAND & LIVE CLOCK SIDE
           ========================================================= */
        .brand-side {
            position: relative;
            z-index: 1;
            flex: 1 1 54%;
            min-width: 0;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 40px 52px;
        }

        .brand-top {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .logo-glow-wrap {
            position: relative;
            display: inline-flex;
            align-items: center;
        }

        .logo-glow {
            position: absolute;
            left: -18px;
            top: -14px;
            width: 140px;
            height: 60px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(228, 38, 42, 0.28) 0%, transparent 72%);
            pointer-events: none;
            animation: logoGlowDrift 8s ease-in-out infinite alternate;
        }

        .brand-logo {
            position: relative;
            height: 30px;
            width: auto;
            display: block;
        }

        .mobile-clock {
            display: none;
            align-items: baseline;
            gap: 4px;
            font-variant-numeric: tabular-nums;
            line-height: 1;
        }

        .mobile-clock-hm {
            display: inline-flex;
            align-items: baseline;
            font-size: 16px;
            font-weight: 500;
            color: var(--text-white);
            letter-spacing: -0.02em;
        }

        .mobile-clock-sec {
            display: inline-block;
            font-size: 12px;
            font-weight: 600;
            color: var(--brand-red);
        }

        .brand-center {
            position: relative;
            z-index: 2;
            max-width: 470px;
            margin: auto 0;
            padding: 28px 0;
        }

        .clock-stage {
            will-change: transform;
        }

        .greeting {
            margin: 0 0 12px;
            font-size: 15px;
            font-weight: 500;
            color: var(--text-muted);
        }

        .clock-display {
            display: inline-flex;
            align-items: baseline;
            gap: 8px;
            font-variant-numeric: tabular-nums;
            line-height: 0.96;
        }

        .clock-hm {
            display: inline-flex;
            align-items: baseline;
            font-size: clamp(58px, 6.5vw, 84px);
            font-weight: 300;
            letter-spacing: -0.04em;
            color: var(--text-white);
        }

        .digit-slot {
            display: inline-block;
            min-width: 0.58em;
            text-align: center;
        }

        .digit-slot.is-rolling {
            animation: digitRoll 340ms cubic-bezier(0.22, 1, 0.36, 1);
        }

        .clock-colon {
            display: inline-block;
            margin: 0 2px;
            animation: colonBlink 1s steps(2, start) infinite;
        }

        .clock-sec {
            display: inline-block;
            font-size: clamp(24px, 2.5vw, 32px);
            font-weight: 600;
            color: var(--brand-red);
        }

        .clock-sec.is-flashing,
        .mobile-clock-sec.is-flashing {
            animation: secPopFlash 420ms cubic-bezier(0.22, 1, 0.36, 1);
        }

        .clock-date {
            margin: 14px 0 0;
            font-size: 15.5px;
            font-weight: 500;
            color: var(--text-muted);
        }

        /* 24-hour Day Progress Bar */
        .day-progress-wrap {
            margin-top: 30px;
            max-width: 410px;
        }

        .day-bar-labels {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12px;
            font-weight: 500;
            font-variant-numeric: tabular-nums;
            color: var(--text-soft);
            margin-bottom: 8px;
        }

        .day-bar-track {
            position: relative;
            width: 100%;
            height: 6px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.10);
        }

        .day-bar-fill {
            position: relative;
            height: 100%;
            width: 0%;
            border-radius: 999px;
            overflow: hidden;
            background: linear-gradient(90deg, var(--brand-red-dark) 0%, var(--brand-red) 100%);
            transition: width 950ms cubic-bezier(0.22, 1, 0.36, 1);
        }

        .day-bar-fill::after {
            content: '';
            position: absolute;
            top: 0;
            left: -45%;
            width: 45%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.65), transparent);
            animation: barStreak 3.2s ease-in-out infinite;
        }

        .day-now-marker {
            position: absolute;
            top: 50%;
            left: 0%;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #FFFFFF;
            transform: translate(-50%, -50%);
            box-shadow: 0 0 0 0 rgba(255, 255, 255, 0.6);
            transition: left 950ms cubic-bezier(0.22, 1, 0.36, 1);
            animation: nowPulse 2.4s ease-out infinite;
        }

        .day-bar-caption {
            margin: 10px 0 0;
            font-size: 13px;
            font-weight: 500;
            font-variant-numeric: tabular-nums;
            color: var(--text-muted);
        }

        .brand-footer {
            position: relative;
            z-index: 2;
            font-size: 13px;
            color: var(--text-soft);
        }

        /* =========================================================
           RIGHT GLASS FORM SIDE
           ========================================================= */
        .form-side {
            position: relative;
            z-index: 1;
            flex: 0 0 46%;
            min-width: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 36px;
        }

        .glass-card {
            position: relative;
            width: 100%;
            max-width: 440px;
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 40px;
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            box-shadow: 0 28px 70px rgba(0, 0, 0, 0.42);
        }

        .glass-card::before {
            content: '';
            position: absolute;
            inset: -1px;
            border-radius: 20px;
            padding: 1px;
            background: conic-gradient(from var(--angle), transparent 0deg, transparent 275deg, rgba(228, 38, 42, 0.85) 325deg, rgba(255, 180, 182, 0.9) 342deg, transparent 360deg);
            -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            -webkit-mask-composite: xor;
            mask-composite: exclude;
            pointer-events: none;
            animation: borderSpin 6s linear infinite;
        }

        .stagger {
            animation: fadeSlideUp 560ms cubic-bezier(0.22, 1, 0.36, 1) backwards;
            animation-delay: calc(var(--step, 0) * 70ms);
        }

        .step-0 { --step: 0; }
        .step-1 { --step: 1; }
        .step-2 { --step: 2; }
        .step-3 { --step: 3; }
        .step-4 { --step: 4; }
        .step-5 { --step: 5; }
        .step-6 { --step: 6; }
        .step-7 { --step: 7; }
        .step-8 { --step: 8; }

        .welcome-heading {
            margin: 0;
            font-size: 30px;
            font-weight: 700;
            line-height: 1.18;
            letter-spacing: -0.025em;
            color: var(--text-white);
            background: linear-gradient(110deg, #FFFFFF 0%, #FFFFFF 42%, #FFD6D7 50%, #FFFFFF 58%, #FFFFFF 100%);
            background-size: 240% 100%;
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            animation: fadeSlideUp 560ms cubic-bezier(0.22, 1, 0.36, 1) backwards, titleShimmer 5.5s ease-in-out 1s infinite;
            animation-delay: calc(var(--step, 0) * 70ms), 1s;
        }

        .subtitle {
            margin: 8px 0 0;
            font-size: 14.5px;
            color: var(--text-muted);
        }

        .alert {
            margin-top: 20px;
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

        .alert-success {
            background: var(--success-bg);
            border-color: var(--success-border);
            color: var(--success-text);
            animation: fadeSlideUp 400ms ease backwards;
        }

        .alert-error {
            background: var(--error-bg);
            border-color: var(--error-border);
            color: var(--error-text);
            animation: errorShake 500ms cubic-bezier(0.36, 0.07, 0.19, 0.97) backwards;
        }

        .auth-form {
            margin-top: 26px;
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
            transition: color 180ms ease, transform 180ms ease;
        }

        .field:focus-within .field-label {
            color: var(--link-red);
            transform: translateX(4px);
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
            color: var(--text-white);
            font-family: inherit;
            font-size: 16px;
            transition: border-color 150ms ease, box-shadow 150ms ease, background-color 150ms ease;
        }

        .text-input.has-toggle {
            padding-right: 48px;
        }

        .text-input::placeholder {
            color: rgba(255, 255, 255, 0.36);
        }

        .text-input:focus {
            outline: none;
            border-color: var(--brand-red);
            box-shadow: 0 0 0 4px rgba(228, 38, 42, 0.28);
            background: rgba(255, 255, 255, 0.07);
        }

        .text-input:-webkit-autofill,
        .text-input:-webkit-autofill:hover,
        .text-input:-webkit-autofill:focus {
            -webkit-text-fill-color: #FFFFFF;
            -webkit-box-shadow: 0 0 0 1000px #251519 inset;
            transition: background-color 5000s ease-in-out 0s;
            caret-color: #FFFFFF;
        }

        .eye-btn {
            position: absolute;
            right: 8px;
            width: 34px;
            height: 34px;
            border: 0;
            border-radius: 8px;
            background: transparent;
            color: var(--text-muted);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: color 150ms ease, background-color 150ms ease;
        }

        .eye-btn:hover {
            color: var(--text-white);
            background: rgba(255, 255, 255, 0.08);
        }

        .eye-btn svg {
            width: 18px;
            height: 18px;
        }

        .eye-btn .icon-hidden {
            display: none;
        }

        .form-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin: 4px 0 22px;
        }

        .checkbox-label {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            font-size: 13.5px;
            color: var(--text-muted);
            cursor: pointer;
            user-select: none;
        }

        .checkbox-input {
            appearance: none;
            -webkit-appearance: none;
            width: 18px;
            height: 18px;
            margin: 0;
            border: 1px solid var(--input-border);
            border-radius: 5px;
            background: var(--input-bg);
            display: grid;
            place-items: center;
            cursor: pointer;
            transition: background-color 150ms ease, border-color 150ms ease;
            flex-shrink: 0;
        }

        .checkbox-input::after {
            content: '';
            width: 9px;
            height: 5px;
            border-left: 2px solid #FFFFFF;
            border-bottom: 2px solid #FFFFFF;
            transform: rotate(-45deg) scale(0);
            margin-top: -2px;
            transition: transform 140ms cubic-bezier(0.22, 1, 0.36, 1);
        }

        .checkbox-input:checked {
            background: var(--brand-red);
            border-color: var(--brand-red);
        }

        .checkbox-input:checked::after {
            transform: rotate(-45deg) scale(1);
        }

        .forgot-link {
            font-size: 13.5px;
            font-weight: 600;
            color: var(--link-red);
            text-decoration: none;
            transition: color 150ms ease;
        }

        .forgot-link:hover {
            color: #FFFFFF;
            text-decoration: underline;
            text-underline-offset: 3px;
        }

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
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            overflow: hidden;
            animation: fadeSlideUp 560ms cubic-bezier(0.22, 1, 0.36, 1) backwards, btnBreathe 3.6s ease-in-out 1s infinite;
            animation-delay: calc(var(--step, 0) * 70ms), 1s;
            transition: background-color 150ms ease, transform 120ms ease;
        }

        .submit-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -120%;
            width: 60%;
            height: 100%;
            background: linear-gradient(105deg, transparent 0%, rgba(255, 255, 255, 0.28) 50%, transparent 100%);
            transform: skewX(-18deg);
            pointer-events: none;
        }

        .submit-btn:hover:not(:disabled) {
            background: var(--brand-red-hover);
        }

        .submit-btn:hover:not(:disabled)::before {
            animation: shineSweep 680ms ease;
        }

        .submit-btn:active:not(:disabled) {
            transform: translateY(1px);
        }

        .submit-btn:disabled {
            opacity: 0.84;
            cursor: wait;
        }

        .btn-ripple {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.35);
            transform: translate(-50%, -50%) scale(0);
            animation: rippleOut 550ms ease-out forwards;
            pointer-events: none;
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

        .card-copyright {
            margin: 24px 0 0;
            padding-top: 18px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            font-size: 12.5px;
            color: var(--text-soft);
            text-align: center;
        }

        :focus-visible {
            outline: 2px solid var(--brand-red);
            outline-offset: 2px;
        }

        .text-input:focus-visible {
            outline: none;
        }

        /* =========================================================
           MOBILE LAYOUT (< 960px)
           ========================================================= */
        @media (max-width: 959.98px) {
            .login-shell {
                flex-direction: column;
            }

            /* Rings behind top-right corner of the card */
            .rings-bg {
                width: 760px;
                height: 760px;
                top: -190px;
                right: -280px;
                left: auto;
                transform: none;
                opacity: 0.72;
            }

            .brand-side {
                flex: none;
                padding: 15px 16px 18px;
                border-bottom: 1px solid rgba(255, 255, 255, 0.08);
                background: rgba(26, 15, 18, 0.45);
                backdrop-filter: blur(12px);
                -webkit-backdrop-filter: blur(12px);
            }

            .brand-logo {
                height: 24px;
            }

            .mobile-clock {
                display: inline-flex;
            }

            .clock-stage,
            .day-bar-labels,
            .day-bar-caption,
            .brand-footer {
                display: none;
            }

            .brand-center {
                position: static;
                max-width: none;
                margin: 0;
                padding: 0;
            }

            .day-progress-wrap {
                position: absolute;
                left: 0;
                right: 0;
                bottom: 0;
                margin: 0;
                max-width: none;
            }

            .day-bar-track {
                height: 3px;
                border-radius: 0;
            }

            .day-bar-fill {
                border-radius: 0;
            }

            .day-now-marker {
                width: 10px;
                height: 10px;
            }

            .form-side {
                flex: 1;
                padding: 24px 16px 32px;
                align-items: flex-start;
            }

            .glass-card {
                max-width: 100%;
                padding: 22px;
            }
        }

        /* =========================================================
           KEYFRAMES & REDUCED MOTION
           ========================================================= */
        @keyframes glowDrift {
            0% { transform: translate(0, 0) scale(1); }
            100% { transform: translate(38px, -28px) scale(1.1); }
        }

        @keyframes logoGlowDrift {
            0% { transform: translate(0, 0) scale(1); opacity: 0.75; }
            100% { transform: translate(18px, 4px) scale(1.12); opacity: 1; }
        }

        @keyframes ringsSpin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        @keyframes orbitCW {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        @keyframes orbitCCW {
            from { transform: rotate(360deg); }
            to { transform: rotate(0deg); }
        }

        @keyframes radarExpand {
            0% { transform: scale(0.28); opacity: 0.45; }
            100% { transform: scale(1.15); opacity: 0; }
        }

        @keyframes digitRoll {
            0% { opacity: 0; transform: translateY(10px); filter: blur(4px); }
            100% { opacity: 1; transform: translateY(0); filter: blur(0); }
        }

        @keyframes colonBlink {
            0%, 49% { opacity: 1; }
            50%, 100% { opacity: 0.25; }
        }

        @keyframes secPopFlash {
            0% { transform: scale(1.18); text-shadow: 0 0 18px rgba(228, 38, 42, 0.9); }
            100% { transform: scale(1); text-shadow: 0 0 0 rgba(228, 38, 42, 0); }
        }

        @keyframes barStreak {
            0% { left: -45%; }
            55%, 100% { left: 115%; }
        }

        @keyframes nowPulse {
            0% { box-shadow: 0 0 0 0 rgba(255, 255, 255, 0.6); }
            70% { box-shadow: 0 0 0 8px rgba(255, 255, 255, 0); }
            100% { box-shadow: 0 0 0 0 rgba(255, 255, 255, 0); }
        }

        @keyframes borderSpin {
            from { --angle: 0deg; }
            to { --angle: 360deg; }
        }

        @keyframes titleShimmer {
            0%, 60% { background-position: 100% 0; }
            100% { background-position: -100% 0; }
        }

        @keyframes btnBreathe {
            0%, 100% { box-shadow: 0 10px 26px -8px rgba(228, 38, 42, 0.46); }
            50% { box-shadow: 0 12px 34px -4px rgba(228, 38, 42, 0.72); }
        }

        @keyframes rippleOut {
            to { transform: translate(-50%, -50%) scale(2.8); opacity: 0; }
        }

        @keyframes fadeSlideUp {
            from { opacity: 0; transform: translateY(14px); }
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
                animation: none !important;
                transition-duration: 0.01ms !important;
            }

            .particle-canvas,
            .cursor-spotlight,
            .glass-card::before {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <main class="login-shell">
        <canvas id="particleCanvas" class="particle-canvas" aria-hidden="true"></canvas>
        <div id="cursorSpotlight" class="cursor-spotlight" aria-hidden="true"></div>
        <div class="glow-bl" aria-hidden="true"></div>
        <div class="glow-tr" aria-hidden="true"></div>

        <svg class="rings-bg" viewBox="0 0 640 640" aria-hidden="true">
            <circle class="radar-ripple" cx="320" cy="320" r="240" fill="none" stroke="rgba(228,38,42,0.28)" stroke-width="1.2" />
            <circle class="radar-ripple radar-ripple-2" cx="320" cy="320" r="240" fill="none" stroke="rgba(228,38,42,0.24)" stroke-width="1.2" />
            <circle class="radar-ripple radar-ripple-3" cx="320" cy="320" r="240" fill="none" stroke="rgba(228,38,42,0.20)" stroke-width="1.2" />

            <g class="rings-rotator">
                <circle cx="320" cy="320" r="290" fill="none" stroke="rgba(255,255,255,0.06)" stroke-width="1" />
                <circle cx="320" cy="320" r="236" fill="none" stroke="rgba(255,255,255,0.07)" stroke-width="1" stroke-dasharray="3 10" />
                <circle cx="320" cy="320" r="180" fill="none" stroke="rgba(255,255,255,0.05)" stroke-width="1" />
                <path d="M 320 30 A 290 290 0 0 1 571 175" fill="none" stroke="rgba(228,38,42,0.5)" stroke-width="2" stroke-linecap="round" />
                <circle cx="571" cy="175" r="4" fill="#E4262A" />
            </g>

            <g class="orbit-white">
                <circle cx="320" cy="140" r="3.5" fill="rgba(255,255,255,0.85)" />
            </g>
            <g class="orbit-red">
                <circle cx="320" cy="84" r="4.5" fill="#E4262A" />
            </g>
        </svg>

        <!-- Left Brand & Live Clock Side (Top bar on mobile) -->
        <section class="brand-side" aria-label="INSCRIPT Attendance and Shift System">
            <div class="brand-top stagger step-0">
                <div class="logo-glow-wrap">
                    <span class="logo-glow" aria-hidden="true"></span>
                    <img src="{{ asset('images/inscript-logo-white.svg') }}" alt="INSCRIPT" class="brand-logo" width="180" height="37" fetchpriority="high" decoding="async">
                </div>

                <div class="mobile-clock" aria-live="off">
                    <span class="mobile-clock-hm">
                        <span class="digit-slot" id="mH1">-</span>
                        <span class="digit-slot" id="mH2">-</span>
                        <span class="clock-colon">:</span>
                        <span class="digit-slot" id="mM1">-</span>
                        <span class="digit-slot" id="mM2">-</span>
                    </span>
                    <span id="mobileClockSec" class="mobile-clock-sec">--</span>
                </div>
            </div>

            <div class="brand-center">
                <div class="clock-stage" id="clockStage">
                    <p id="greetingText" class="greeting stagger step-1">Welcome</p>

                    <div class="clock-display stagger step-2" aria-live="off">
                        <span class="clock-hm" id="clockHm">
                            <span class="digit-slot" id="dH1">-</span>
                            <span class="digit-slot" id="dH2">-</span>
                            <span class="clock-colon">:</span>
                            <span class="digit-slot" id="dM1">-</span>
                            <span class="digit-slot" id="dM2">-</span>
                        </span>
                        <span id="clockSec" class="clock-sec">--</span>
                    </div>

                    <p id="clockDate" class="clock-date stagger step-3">&nbsp;</p>
                </div>

                <div class="day-progress-wrap stagger step-4">
                    <div class="day-bar-labels">
                        <span>00:00</span>
                        <span>24:00</span>
                    </div>
                    <div class="day-bar-track" aria-hidden="true">
                        <div id="dayBarFill" class="day-bar-fill"></div>
                        <div id="dayNowMarker" class="day-now-marker"></div>
                    </div>
                    <p id="dayLeftCaption" class="day-bar-caption">&nbsp;</p>
                </div>
            </div>

            <div class="brand-footer stagger step-5">
                Attendance &amp; Shift System, Halloluwa, Kandy
            </div>
        </section>

        <!-- Right Glass Login Card -->
        <section class="form-side" aria-label="Sign in form">
            <div class="glass-card stagger step-1">
                <h1 class="welcome-heading step-2">Welcome back</h1>
                <p class="subtitle stagger step-3">Sign in with your INSCRIPT work email and password.</p>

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
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <form action="{{ route('login') }}" method="POST" class="auth-form" id="loginForm">
                    @csrf

                    <div class="field stagger step-4">
                        <label for="email" class="field-label">Email address</label>
                        <div class="input-wrap">
                            <input
                                type="email"
                                id="email"
                                name="email"
                                value="{{ old('email') }}"
                                required
                                autocomplete="email"
                                placeholder="you@inscript.lk"
                                aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                                class="text-input"
                            >
                        </div>
                    </div>

                    <div class="field stagger step-5">
                        <label for="password" class="field-label">Password</label>
                        <div class="input-wrap">
                            <input
                                type="password"
                                id="password"
                                name="password"
                                required
                                autocomplete="current-password"
                                placeholder="Enter your password"
                                aria-invalid="{{ $errors->has('password') || $errors->has('email') ? 'true' : 'false' }}"
                                class="text-input has-toggle"
                            >
                            <button
                                type="button"
                                id="togglePasswordBtn"
                                class="eye-btn"
                                aria-label="Show password"
                                aria-pressed="false"
                            >
                                <svg id="eyeOpenIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                                <svg id="eyeClosedIcon" class="icon-hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24" />
                                    <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c6.4 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68" />
                                    <path d="M6.61 6.61A13.53 13.53 0 0 0 2 12s3.6 7 10 7a9.74 9.74 0 0 0 5.39-1.61" />
                                    <line x1="2" y1="2" x2="22" y2="22" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="form-meta stagger step-6">
                        <label for="remember" class="checkbox-label">
                            <input
                                type="checkbox"
                                id="remember"
                                name="remember"
                                {{ old('remember') ? 'checked' : '' }}
                                class="checkbox-input"
                            >
                            <span>Remember me</span>
                        </label>
                        <a href="{{ route('password.request') }}" class="forgot-link">Forgot password?</a>
                    </div>

                    <button type="submit" id="submitBtn" class="submit-btn step-7">
                        <span class="btn-spinner" aria-hidden="true"></span>
                        <span id="submitBtnLabel">Sign in</span>
                    </button>
                </form>

                <p class="card-copyright stagger step-8">
                    &copy; {{ date('Y') }} INSCRIPT (PRIVATE) LIMITED
                </p>
            </div>
        </section>
    </main>

    <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const finePointer = window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;

            const greetingEl = document.getElementById('greetingText');
            const desktopSlots = [
                document.getElementById('dH1'),
                document.getElementById('dH2'),
                document.getElementById('dM1'),
                document.getElementById('dM2')
            ];
            const mobileSlots = [
                document.getElementById('mH1'),
                document.getElementById('mH2'),
                document.getElementById('mM1'),
                document.getElementById('mM2')
            ];
            const secEl = document.getElementById('clockSec');
            const mobileSecEl = document.getElementById('mobileClockSec');
            const dateEl = document.getElementById('clockDate');
            const dayBarFill = document.getElementById('dayBarFill');
            const dayNowMarker = document.getElementById('dayNowMarker');
            const dayLeftCaption = document.getElementById('dayLeftCaption');

            const dateFormatter = new Intl.DateTimeFormat('en-US', {
                weekday: 'long',
                month: 'long',
                day: 'numeric',
                year: 'numeric'
            });

            let lastSec = '';
            let barSwept = false;

            function setDigit(el, nextChar) {
                if (!el || el.textContent === nextChar) return;
                el.textContent = nextChar;
                if (!reducedMotion) {
                    el.classList.remove('is-rolling');
                    void el.offsetWidth;
                    el.classList.add('is-rolling');
                }
            }

            function flashSec(el, ss) {
                if (!el) return;
                el.textContent = ss;
                if (!reducedMotion) {
                    el.classList.remove('is-flashing');
                    void el.offsetWidth;
                    el.classList.add('is-flashing');
                }
            }

            function updateClock() {
                const now = new Date();
                const hours = now.getHours();
                const mins = now.getMinutes();
                const secs = now.getSeconds();

                const hm = String(hours).padStart(2, '0') + String(mins).padStart(2, '0');
                const ss = String(secs).padStart(2, '0');

                if (greetingEl) {
                    greetingEl.textContent = hours < 12 ? 'Good morning' : (hours < 17 ? 'Good afternoon' : 'Good evening');
                }

                for (let i = 0; i < 4; i++) {
                    setDigit(desktopSlots[i], hm[i]);
                    setDigit(mobileSlots[i], hm[i]);
                }

                if (dateEl) dateEl.textContent = dateFormatter.format(now);

                if (ss !== lastSec) {
                    lastSec = ss;
                    flashSec(secEl, ss);
                    flashSec(mobileSecEl, ss);
                }

                const totalSecs = hours * 3600 + mins * 60 + secs;
                const pct = Math.min(100, Math.max(0, (totalSecs / 86400) * 100));

                if (barSwept) {
                    if (dayBarFill) dayBarFill.style.width = pct.toFixed(2) + '%';
                    if (dayNowMarker) dayNowMarker.style.left = pct.toFixed(2) + '%';
                }

                if (dayLeftCaption) {
                    const remainingMins = Math.max(0, 1440 - (hours * 60 + mins));
                    dayLeftCaption.textContent = Math.floor(remainingMins / 60) + 'h ' + (remainingMins % 60) + 'm left today';
                }
            }

            updateClock();
            setTimeout(function () {
                barSwept = true;
                updateClock();
            }, reducedMotion ? 0 : 450);
            setInterval(updateClock, 1000);

            // Password visibility toggle
            const passwordInput = document.getElementById('password');
            const toggleBtn = document.getElementById('togglePasswordBtn');
            const eyeOpen = document.getElementById('eyeOpenIcon');
            const eyeClosed = document.getElementById('eyeClosedIcon');

            if (passwordInput && toggleBtn && eyeOpen && eyeClosed) {
                toggleBtn.addEventListener('click', function () {
                    const show = passwordInput.type === 'password';
                    passwordInput.type = show ? 'text' : 'password';
                    eyeOpen.classList.toggle('icon-hidden', show);
                    eyeClosed.classList.toggle('icon-hidden', !show);
                    toggleBtn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
                    toggleBtn.setAttribute('aria-pressed', show ? 'true' : 'false');
                });
            }

            // Submit loading state + pointer click ripple + bfcache restore
            const loginForm = document.getElementById('loginForm');
            const submitBtn = document.getElementById('submitBtn');
            const submitBtnLabel = document.getElementById('submitBtnLabel');

            if (submitBtn && !reducedMotion) {
                submitBtn.addEventListener('pointerdown', function (e) {
                    if (submitBtn.disabled) return;
                    const rect = submitBtn.getBoundingClientRect();
                    const ripple = document.createElement('span');
                    const size = Math.max(rect.width, rect.height) * 0.6;
                    ripple.className = 'btn-ripple';
                    ripple.style.width = size + 'px';
                    ripple.style.height = size + 'px';
                    ripple.style.left = (e.clientX - rect.left) + 'px';
                    ripple.style.top = (e.clientY - rect.top) + 'px';
                    submitBtn.appendChild(ripple);
                    setTimeout(function () { ripple.remove(); }, 600);
                });
            }

            function resetSubmitState() {
                if (!submitBtn || !submitBtnLabel) return;
                submitBtn.disabled = false;
                submitBtn.classList.remove('is-loading');
                submitBtnLabel.textContent = 'Sign in';
            }

            if (loginForm && submitBtn && submitBtnLabel) {
                loginForm.addEventListener('submit', function () {
                    submitBtn.disabled = true;
                    submitBtn.classList.add('is-loading');
                    submitBtnLabel.textContent = 'Signing in…';
                });
            }

            window.addEventListener('pageshow', function (event) {
                if (event.persisted) resetSubmitState();
            });

            // Particle canvas + pointer spotlight (desktop & mobile) + desktop clock parallax
            if (!reducedMotion) {
                const spotlight = document.getElementById('cursorSpotlight');
                const clockStage = document.getElementById('clockStage');
                const canvas = document.getElementById('particleCanvas');
                const ctx = canvas ? canvas.getContext('2d') : null;

                let pointerX = -9999;
                let pointerY = -9999;
                let touchClearTimer = null;
                let targetPx = 0;
                let targetPy = 0;
                let curPx = 0;
                let curPy = 0;
                let lastScrollY = window.scrollY || 0;

                function setPointer(clientX, clientY, isTouch) {
                    pointerX = clientX;
                    pointerY = clientY;
                    if (spotlight) {
                        spotlight.classList.add('is-active');
                        spotlight.style.setProperty('--mx', clientX + 'px');
                        spotlight.style.setProperty('--my', clientY + 'px');
                    }
                    if (!isTouch && finePointer && window.innerWidth >= 960) {
                        targetPx = ((clientX / window.innerWidth) - 0.5) * 14;
                        targetPy = ((clientY / window.innerHeight) - 0.5) * 10;
                    }
                }

                function clearPointer() {
                    pointerX = -9999;
                    pointerY = -9999;
                    if (spotlight) spotlight.classList.remove('is-active');
                    targetPx = 0;
                    targetPy = 0;
                }

                window.addEventListener('pointerdown', function (e) {
                    clearTimeout(touchClearTimer);
                    setPointer(e.clientX, e.clientY, e.pointerType === 'touch');
                }, { passive: true });

                window.addEventListener('pointermove', function (e) {
                    clearTimeout(touchClearTimer);
                    setPointer(e.clientX, e.clientY, e.pointerType === 'touch');
                }, { passive: true });

                function scheduleTouchClear(e) {
                    if (e.pointerType === 'touch') {
                        clearTimeout(touchClearTimer);
                        touchClearTimer = setTimeout(clearPointer, 450);
                    }
                }

                window.addEventListener('pointerup', scheduleTouchClear, { passive: true });
                window.addEventListener('pointercancel', scheduleTouchClear, { passive: true });
                window.addEventListener('pointerleave', clearPointer);

                window.addEventListener('scroll', function () {
                    const currentScrollY = window.scrollY || 0;
                    const deltaY = currentScrollY - lastScrollY;
                    lastScrollY = currentScrollY;
                    if (pointerY > -9000) {
                        pointerY -= deltaY;
                        if (spotlight) spotlight.style.setProperty('--my', pointerY + 'px');
                    }
                }, { passive: true });

                if (canvas && ctx) {
                    const particles = [];
                    let w = 0;
                    let h = 0;
                    let rafId = null;

                    function targetCount() {
                        return window.innerWidth < 960 ? 40 : 90;
                    }

                    function resize() {
                        const dpr = Math.min(window.devicePixelRatio || 1, 1.5);
                        w = window.innerWidth;
                        h = window.innerHeight;
                        canvas.width = Math.floor(w * dpr);
                        canvas.height = Math.floor(h * dpr);
                        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
                    }

                    function initParticles() {
                        const count = targetCount();
                        particles.length = 0;
                        for (let i = 0; i < count; i++) {
                            const isRed = i % 3 === 0;
                            const alpha = isRed ? 0.35 + Math.random() * 0.35 : 0.16 + Math.random() * 0.24;
                            particles.push({
                                x: Math.random() * w,
                                y: Math.random() * h,
                                vx: (Math.random() - 0.5) * 0.25,
                                vy: -(0.18 + Math.random() * 0.35),
                                r: isRed ? 1.8 + Math.random() * 1.4 : 1.1 + Math.random() * 1.2,
                                isRed: isRed,
                                fill: isRed ? `rgba(228, 38, 42, ${alpha})` : `rgba(255, 255, 255, ${alpha})`
                            });
                        }
                    }

                    let lastFrameTime = 0;
                    function tick(now) {
                        if (document.hidden) return;
                        const isMobile = w < 960;
                        if (isMobile && now && (now - lastFrameTime) < 32) {
                            rafId = requestAnimationFrame(tick);
                            return;
                        }
                        lastFrameTime = now || 0;
                        ctx.clearRect(0, 0, w, h);

                        if (clockStage && finePointer && window.innerWidth >= 960) {
                            curPx += (targetPx - curPx) * 0.08;
                            curPy += (targetPy - curPy) * 0.08;
                            clockStage.style.transform = `translate3d(${curPx.toFixed(2)}px, ${curPy.toFixed(2)}px, 0)`;
                        } else if (clockStage) {
                            clockStage.style.transform = '';
                        }

                        const linkDistSq = isMobile ? 7200 : 9000;
                        const repelDistSq = isMobile ? 12100 : 14400;
                        const repelRadius = isMobile ? 110 : 120;

                        for (let i = 0; i < particles.length; i++) {
                            const p = particles[i];
                            const dx = p.x - pointerX;
                            const dy = p.y - pointerY;
                            const distSq = dx * dx + dy * dy;

                            if (distSq < repelDistSq && distSq > 1) {
                                const dist = Math.sqrt(distSq);
                                const force = (repelRadius - dist) / repelRadius;
                                p.x += (dx / dist) * force * (isMobile ? 2.2 : 1.6);
                                p.y += (dy / dist) * force * (isMobile ? 2.2 : 1.6);
                            }

                            p.x += p.vx;
                            p.y += p.vy;

                            if (p.y < -10) { p.y = h + 10; p.x = Math.random() * w; }
                            if (p.x < -10) p.x = w + 10;
                            if (p.x > w + 10) p.x = -10;

                            ctx.beginPath();
                            ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
                            ctx.fillStyle = p.fill;
                            ctx.fill();

                            if (!isMobile) {
                                for (let j = i + 1; j < particles.length; j++) {
                                    const q = particles[j];
                                    const lx = p.x - q.x;
                                    const ly = p.y - q.y;
                                    const ld = lx * lx + ly * ly;
                                    if (ld < linkDistSq) {
                                        ctx.beginPath();
                                        ctx.moveTo(p.x, p.y);
                                        ctx.lineTo(q.x, q.y);
                                        ctx.strokeStyle = `rgba(255, 255, 255, ${(1 - ld / linkDistSq) * 0.07})`;
                                        ctx.lineWidth = 0.8;
                                        ctx.stroke();
                                    }
                                }
                            }

                            if (!isMobile && distSq < 22500) {
                                ctx.beginPath();
                                ctx.moveTo(p.x, p.y);
                                ctx.lineTo(pointerX, pointerY);
                                ctx.strokeStyle = `rgba(228, 38, 42, ${(1 - distSq / 22500) * 0.28})`;
                                ctx.lineWidth = 0.9;
                                ctx.stroke();
                            }
                        }

                        rafId = requestAnimationFrame(tick);
                    }

                    let particlesStarted = false;
                    function startParticles() {
                        if (particlesStarted) return;
                        particlesStarted = true;
                        resize();
                        initParticles();
                        if (!rafId) rafId = requestAnimationFrame(tick);
                    }

                    window.addEventListener('pointerdown', startParticles, { once: true, passive: true });
                    window.addEventListener('load', function () {
                        setTimeout(startParticles, 1200);
                    }, { once: true });

                    let lastIsMobile = window.innerWidth < 960;
                    window.addEventListener('resize', function () {
                        const nowMobile = window.innerWidth < 960;
                        resize();
                        if (nowMobile !== lastIsMobile) {
                            lastIsMobile = nowMobile;
                            initParticles();
                        }
                    });

                    document.addEventListener('visibilitychange', function () {
                        if (document.hidden) {
                            if (rafId) cancelAnimationFrame(rafId);
                            rafId = null;
                        } else if (!rafId) {
                            rafId = requestAnimationFrame(tick);
                        }
                    });
                }
            }
        })();
    </script>
</body>
</html>
