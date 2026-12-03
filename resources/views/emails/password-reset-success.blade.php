<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Password Has Been Changed Successfully</title>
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
            background: linear-gradient(90deg, #10B981 0%, #111827 50%, #10B981 100%);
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
            color: #10B981;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            margin-top: 4px;
        }
        .success-badge {
            display: inline-block;
            background: #ECFDF5;
            border: 1px solid #A7F3D0;
            color: #047857;
            padding: 8px 16px;
            border-radius: 9999px;
            font-size: 12px;
            font-weight: 800;
            margin-top: 20px;
            text-align: center;
        }
        .greeting {
            font-size: 15px;
            font-weight: 700;
            color: #0F172A;
            margin-top: 20px;
            margin-bottom: 8px;
        }
        .paragraph {
            font-size: 13px;
            line-height: 1.6;
            color: #475569;
            margin: 0 0 16px 0;
        }
        .details-box {
            background-color: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 14px;
            padding: 16px 20px;
            margin: 20px 0;
        }
        .details-row {
            display: flex;
            justify-content: space-between;
            font-size: 12px;
            padding: 6px 0;
            border-bottom: 1px dashed #E2E8F0;
        }
        .details-row:last-child {
            border-bottom: none;
        }
        .details-label {
            color: #64748B;
            font-weight: 600;
        }
        .details-val {
            color: #0F172A;
            font-weight: 700;
            font-family: Consolas, monospace;
        }
        .warning-card {
            background-color: #FFF1F2;
            border-left: 4px solid #E4262A;
            padding: 14px 16px;
            border-radius: 8px;
            margin-top: 24px;
        }
        .warning-card p {
            margin: 0;
            font-size: 12px;
            line-height: 1.5;
            color: #9F1619;
        }
        .warning-card strong {
            color: #881337;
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
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="main-card">
            <div class="accent-bar"></div>

            <div class="content">
                <div class="brand-header">
                    <h1 class="brand-title">INSCRIPT (PVT) LTD</h1>
                    <div class="brand-subtitle">Security Notification</div>
                </div>

                <div style="text-align: center;">
                    <div class="success-badge">
                        &#10003; Password Successfully Changed
                    </div>
                </div>

                <div class="greeting">Hello {{ $user->name }},</div>

                <p class="paragraph">
                    This is an automated confirmation that your account password for the <strong>INSCRIPT Attendance &amp; Project Command System</strong> was successfully updated.
                </p>

                <div class="details-box">
                    <div class="details-row">
                        <span class="details-label">Account Email:</span>
                        <span class="details-val">{{ $user->email }}</span>
                    </div>
                    <div class="details-row">
                        <span class="details-label">Date &amp; Time:</span>
                        <span class="details-val">{{ $changedAt->format('M d, Y - h:i A') }} (SLST)</span>
                    </div>
                    <div class="details-row">
                        <span class="details-label">Status:</span>
                        <span class="details-val" style="color: #059669;">Active &amp; Secured</span>
                    </div>
                </div>

                <p class="paragraph">
                    All other existing active login sessions have been invalidated across other devices for your security. Please use your new password next time you sign in.
                </p>

                <div class="warning-card">
                    <p>
                        <strong>Did NOT make this change?</strong> If you did not initiate this password change, someone may have compromised your email or account. Please contact your system administrator immediately to freeze your account.
                    </p>
                </div>
            </div>

            <div class="footer">
                <p class="footer-text">
                    &copy; {{ date('Y') }} <strong>INSCRIPT (PRIVATE) LIMITED</strong> &bull; All rights reserved.<br>
                    Halloluwa, Kandy, Sri Lanka &bull; <a href="https://inscript.lk" target="_blank" style="color: #E4262A; text-decoration: none;">inscript.lk</a>
                </p>
            </div>
        </div>
    </div>
</body>
</html>

