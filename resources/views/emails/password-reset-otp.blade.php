<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Password Reset Verification Code</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            background-color: #090D14;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            color: #334155;
            -webkit-text-size-adjust: 100%;
        }
        table {
            border-spacing: 0;
            mso-table-lspace: 0pt;
            mso-table-rspace: 0pt;
        }
        td {
            padding: 0;
        }
        img {
            border: 0;
        }
        .wrapper {
            width: 100%;
            table-layout: fixed;
            background-color: #090D14;
            padding: 40px 16px;
        }
        .main-card {
            background-color: #ffffff;
            margin: 0 auto;
            width: 100%;
            max-width: 560px;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .accent-bar {
            height: 6px;
            background: linear-gradient(90deg, #E4262A 0%, #111827 50%, #E4262A 100%);
        }
        .content {
            padding: 36px 36px 28px 36px;
        }
        .brand-header {
            text-align: center;
            padding-bottom: 24px;
            border-bottom: 1px solid #F1F5F9;
        }
        .brand-title {
            font-size: 18px;
            font-weight: 900;
            color: #0F172A;
            letter-spacing: -0.02em;
            margin: 0;
        }
        .brand-subtitle {
            font-size: 11px;
            font-weight: 700;
            color: #E4262A;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            margin-top: 4px;
        }
        .greeting {
            font-size: 15px;
            font-weight: 700;
            color: #0F172A;
            margin-top: 24px;
            margin-bottom: 8px;
        }
        .paragraph {
            font-size: 13px;
            line-height: 1.6;
            color: #475569;
            margin: 0 0 20px 0;
        }
        .otp-container {
            background: #FFF5F5;
            border: 2px dashed #FECDD3;
            border-radius: 16px;
            padding: 24px 20px;
            text-align: center;
            margin: 28px 0;
        }
        .otp-label {
            font-size: 11px;
            font-weight: 800;
            color: #9F1619;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            margin-bottom: 8px;
        }
        .otp-code {
            font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, monospace;
            font-size: 38px;
            font-weight: 900;
            color: #E4262A;
            letter-spacing: 10px;
            margin: 6px 0;
            line-height: 1;
        }
        .otp-timer {
            font-size: 12px;
            color: #64748B;
            font-weight: 600;
            margin-top: 10px;
        }
        .warning-card {
            background-color: #F8FAFC;
            border-left: 4px solid #E4262A;
            padding: 14px 16px;
            border-radius: 8px;
            margin-top: 24px;
        }
        .warning-card p {
            margin: 0;
            font-size: 12px;
            line-height: 1.5;
            color: #475569;
        }
        .warning-card strong {
            color: #0F172A;
        }
        .footer {
            text-align: center;
            padding: 24px 36px 32px 36px;
            background-color: #F8FAFC;
            border-top: 1px solid #E2E8F0;
        }
        .footer-text {
            font-size: 11px;
            color: #94A3B8;
            line-height: 1.6;
            margin: 0;
        }
        .footer-text a {
            color: #E4262A;
            text-decoration: none;
            font-weight: 600;
        }
        @media only screen and (max-width: 600px) {
            .content {
                padding: 24px 20px 20px 20px;
            }
            .otp-code {
                font-size: 30px;
                letter-spacing: 6px;
            }
            .footer {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="main-card">
            <div class="accent-bar"></div>

            <div class="content">
                <div class="brand-header">
                    <h1 class="brand-title">INSCRIPT (PVT) LTD</h1>
                    <div class="brand-subtitle">Attendance &amp; Project Command</div>
                </div>

                <div class="greeting">Hello {{ $user->name }},</div>

                <p class="paragraph">
                    A password reset request was initiated for your account. Please use the 6-digit verification code below to authorize your request and create a new password.
                </p>

                <div class="otp-container">
                    <div class="otp-label">Password Reset Verification Code</div>
                    <div class="otp-code">{{ $otp }}</div>
                    <div class="otp-timer">
                        &#9201; Valid for <strong>{{ $expireMinutes }} minutes</strong>. Single-use only.
                    </div>
                </div>

                <div class="warning-card">
                    <p>
                        <strong>Security Notice:</strong> Never share this verification code with anyone. INSCRIPT staff and administrators will never ask you for this code. If you did not request this password reset, please disregard this email or alert your system administrator immediately.
                    </p>
                </div>
            </div>

            <div class="footer">
                <p class="footer-text">
                    &copy; {{ date('Y') }} <strong>INSCRIPT (PRIVATE) LIMITED</strong> &bull; All rights reserved.<br>
                    Halloluwa, Kandy, Sri Lanka &bull; <a href="https://inscript.lk" target="_blank">inscript.lk</a>
                </p>
            </div>
        </div>
    </div>
</body>
</html>

