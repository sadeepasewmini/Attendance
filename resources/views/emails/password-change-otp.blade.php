<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Password Change Verification Code</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            background-color: #F8FAFC;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            color: #1E293B;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }
        table {
            border-collapse: collapse;
        }
        .container {
            max-width: 580px;
            margin: 30px auto;
            background: #FFFFFF;
            border-radius: 20px;
            overflow: hidden;
            border: 1px solid #E2E8F0;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        }
        .header {
            background: linear-gradient(135deg, #E4262A 0%, #C91F23 50%, #9F1619 100%);
            padding: 32px 36px;
            text-align: center;
            color: #FFFFFF;
        }
        .header-title {
            margin: 0;
            font-size: 20px;
            font-weight: 800;
            letter-spacing: -0.02em;
            text-transform: uppercase;
        }
        .header-sub {
            margin: 6px 0 0;
            font-size: 12px;
            font-weight: 500;
            color: rgba(255, 255, 255, 0.9);
            letter-spacing: 0.05em;
        }
        .content {
            padding: 36px 36px 28px;
        }
        .greeting {
            font-size: 16px;
            font-weight: 700;
            color: #0F172A;
            margin-bottom: 14px;
        }
        .intro {
            font-size: 14px;
            color: #475569;
            margin-bottom: 24px;
            line-height: 1.6;
        }
        .otp-box {
            background: #FFF1F2;
            border: 2px dashed #FECDD3;
            border-radius: 16px;
            padding: 24px 20px;
            text-align: center;
            margin: 28px 0;
        }
        .otp-label {
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: #E4262A;
            margin-bottom: 8px;
        }
        .otp-code {
            font-family: 'SF Mono', Consolas, Monaco, 'Courier New', monospace;
            font-size: 38px;
            font-weight: 900;
            letter-spacing: 10px;
            color: #0F172A;
            margin: 6px 0;
            display: inline-block;
        }
        .otp-expiry {
            font-size: 12px;
            font-weight: 600;
            color: #9F1619;
            margin-top: 8px;
        }
        .warning-box {
            background: #FFFBEB;
            border-left: 4px solid #F59E0B;
            border-radius: 8px;
            padding: 14px 18px;
            margin: 24px 0;
            font-size: 12px;
            color: #92400E;
            line-height: 1.5;
        }
        .warning-box strong {
            display: block;
            margin-bottom: 4px;
            font-weight: 700;
        }
        .footer {
            background: #F1F5F9;
            padding: 24px 36px;
            text-align: center;
            font-size: 11px;
            color: #64748B;
            border-top: 1px solid #E2E8F0;
        }
        .footer-company {
            font-weight: 700;
            color: #334155;
            margin-bottom: 4px;
        }
        @media only screen and (max-width: 600px) {
            .container {
                margin: 0 !important;
                border-radius: 0 !important;
                border: none !important;
            }
            .header {
                padding: 24px 20px !important;
            }
            .content {
                padding: 24px 20px !important;
            }
            .otp-code {
                font-size: 32px !important;
                letter-spacing: 6px !important;
            }
            .footer {
                padding: 20px !important;
            }
        }
    </style>
</head>
<body>
    <table width="100%" cellpadding="0" cellspacing="0" role="presentation">
        <tr>
            <td align="center" style="padding: 20px 10px;">
                <div class="container">
                    <!-- Brand Header -->
                    <div class="header">
                        <h1 class="header-title">{{ config('app.name', 'INSCRIPT ATTENDANCE') }}</h1>
                        <p class="header-sub">ACCOUNT SECURITY &bull; VERIFICATION CENTER</p>
                    </div>

                    <!-- Email Body -->
                    <div class="content">
                        <div class="greeting">Hello {{ $userName }},</div>
                        <p class="intro">
                            We received a request to update the password for your account. To complete this change securely, please enter the One-Time Password (OTP) verification code displayed below:
                        </p>

                        <!-- OTP Box -->
                        <div class="otp-box">
                            <div class="otp-label">One-Time Verification Code</div>
                            <div class="otp-code">{{ $otp }}</div>
                            <div class="otp-expiry">⏳ Expires in 5 minutes (valid until {{ $expiresAt }})</div>
                        </div>

                        <!-- Security Warning -->
                        <div class="warning-box">
                            <strong>Security Notice:</strong>
                            If you did not request this password change, you can safely ignore this email. Your current password remains unchanged. For extra security, please notify your administrator or sign out of other active sessions.
                        </div>

                        <p style="font-size: 12px; color: #64748B; margin-top: 20px;">
                            Please do not share this code with anyone. INSCRIPT staff will never ask for your verification code.
                        </p>
                    </div>

                    <!-- Footer -->
                    <div class="footer">
                        <div class="footer-company">INSCRIPT (PRIVATE) LIMITED</div>
                        <div>Employee Attendance &amp; Workforce Management Platform</div>
                        <div style="margin-top: 8px; font-size: 10px; color: #94A3B8;">
                            This is an automated security transmission sent to {{ $userEmail }} on {{ now()->format('M d, Y h:i A') }} (Asia/Colombo).
                        </div>
                    </div>
                </div>
            </td>
        </tr>
    </table>
</body>
</html>
