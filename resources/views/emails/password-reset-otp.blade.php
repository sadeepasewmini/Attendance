@php
    $brandNavy = '#0f2a3d';
    $brandRed = '#e0283a';
    $brandGray = '#6b7a88';
    $brandMuted = '#7a8b99';
    $pageBg = '#eef1f4';
    $cardBg = '#ffffff';
    $dividerColor = '#e4e8ec';
    $codeBoxBg = '#f3f6f9';
    $amberBg = '#fdf0c8';
    $amberBorder = '#f1dc9a';
    $amberText = '#8a6410';

    $code = $code ?? $otp ?? '000000';
    $digits = str_split((string) $code);
    $expireMinutes = $expireMinutes ?? 5;

    $tz = config('app.timezone', 'Asia/Colombo');
    $requestedTime = isset($requestedAt) ? \Carbon\Carbon::parse($requestedAt) : now();
    $expiresTime = $requestedTime->copy()->addMinutes($expireMinutes);

    $requestedFormatted = $requestedTime->timezone($tz)->format('M j, Y, g:i A');
    $expiresFormatted = $expiresTime->timezone($tz)->format('M j, Y, g:i A');
@endphp
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="color-scheme" content="light" />
    <meta name="supported-color-schemes" content="light" />
    <title>Reset your password</title>
    <style type="text/css">
        :root {
            color-scheme: light;
            supported-color-schemes: light;
        }
        body, table, td, p, a, li, blockquote {
            -webkit-text-size-adjust: 100%;
            -ms-text-size-adjust: 100%;
        }
        table, td {
            mso-table-lspace: 0pt;
            mso-table-rspace: 0pt;
        }
        @media only screen and (max-width: 480px) {
            .email-wrapper {
                padding: 16px 8px !important;
            }
            .card-body {
                padding: 20px 16px 24px 16px !important;
            }
            .code-box {
                padding: 18px 12px !important;
                border-radius: 12px !important;
            }
            .digit-tile {
                width: 40px !important;
                height: 50px !important;
                font-size: 24px !important;
                line-height: 50px !important;
            }
            .digit-gap {
                width: 5px !important;
            }
            .details-label {
                width: 95px !important;
                font-size: 13px !important;
            }
            .details-value {
                font-size: 13px !important;
            }
        }
    </style>
</head>
<body style="margin: 0; padding: 0; background-color: {{ $pageBg }}; font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, Roboto, Helvetica, Arial, sans-serif; -webkit-font-smoothing: antialiased; color: {{ $brandNavy }};">
    <!-- Hidden preheader for inbox preview -->
    <div style="display: none; max-height: 0px; overflow: hidden; font-size: 1px; line-height: 1px; color: #ffffff; opacity: 0; mso-hide: all;">
        Reset your password: your 6-digit INSCRIPT verification code is {{ $code }}. Valid for {{ $expireMinutes }} minutes.
    </div>

    <!-- Outer Page Wrapper -->
    <table border="0" cellpadding="0" cellspacing="0" width="100%" class="email-wrapper" style="background-color: {{ $pageBg }}; padding: 32px 12px;">
        <tr>
            <td align="center" valign="top">
                <!-- Main Email Card (600px wide, 16px radius, white background) -->
                <table border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 600px; background-color: {{ $cardBg }}; border-radius: 16px; overflow: hidden; border-collapse: separate; box-shadow: 0 4px 14px rgba(15, 42, 61, 0.06);">
                    <!-- 1. Top 5px Solid Red Border (#e0283a) -->
                    <tr>
                        <td height="5" style="background-color: {{ $brandRed }}; font-size: 0px; line-height: 5px; mso-line-height-rule: exactly;">
                            &nbsp;
                        </td>
                    </tr>

                    <!-- 2. Card Content Body -->
                    <tr>
                        <td class="card-body" style="padding: 28px 32px 32px 32px;">
                            <!-- Header Row Partial (INSCRIPT Workforce + Security Code Badge) -->
                            @include('emails.partials.header', [
                                'badgeText' => 'Security code',
                                'badgeBg' => $amberBg,
                                'badgeBorder' => $amberBorder,
                                'badgeColor' => $amberText,
                                'badgeFontSize' => '12px',
                                'badgeFontWeight' => '600',
                            ])

                            <!-- Heading & Subtext -->
                            <h1 style="margin: 0 0 8px 0; font-size: 24px; font-weight: 700; color: {{ $brandNavy }}; line-height: 1.3; letter-spacing: -0.3px;">
                                Reset your password
                            </h1>
                            <p style="margin: 0 0 24px 0; font-size: 15px; color: {{ $brandGray }}; line-height: 1.55;">
                                Hello {{ $user->first_name }}, we received a request to reset the password for your account. Use the verification code below to continue.
                            </p>

                            <!-- Code Box (Centered, background #f3f6f9, 16px radius, 24px padding) -->
                            <table border="0" cellpadding="0" cellspacing="0" width="100%" class="code-box" style="background-color: {{ $codeBoxBg }}; border-radius: 16px; margin: 0 0 24px 0;">
                                <tr>
                                    <td align="center" style="padding: 24px;">
                                        <!-- Small uppercase letter-spaced label (gray, 12px, bold) -->
                                        <div style="font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 1.2px; color: {{ $brandGray }}; margin-bottom: 14px;">
                                            Verification code
                                        </div>

                                        <!-- 6 Digits as Individual Tiles (48x56px, navy #0f2a3d, 8px radius, white bold 28px text, 8px gap) -->
                                        <table border="0" cellpadding="0" cellspacing="0" role="presentation" style="margin: 0 auto 16px auto;">
                                            <tr>
                                                @foreach($digits as $digit)
                                                    <td align="center" valign="middle" class="digit-tile" style="width: 48px; height: 56px; background-color: {{ $brandNavy }}; border-radius: 8px; color: #ffffff; font-family: 'Segoe UI', Consolas, 'Liberation Mono', Menlo, monospace; font-size: 28px; font-weight: 700; text-align: center; line-height: 56px; mso-line-height-rule: exactly;">
                                                        {{ $digit }}
                                                    </td>
                                                    @if(!$loop->last)
                                                        <td width="8" style="width: 8px; font-size: 0px; line-height: 0px;" class="digit-gap">&nbsp;</td>
                                                    @endif
                                                @endforeach
                                            </tr>
                                        </table>

                                        <!-- Expiry Notice -->
                                        <div style="font-size: 13px; color: {{ $brandGray }};">
                                            Valid for <strong style="color: {{ $brandRed }}; font-weight: 700;">{{ $expireMinutes }} minutes</strong>. Single-use only.
                                        </div>
                                    </td>
                                </tr>
                            </table>

                            <!-- Details Table (Muted label column, bold navy value, 1px #e4e8ec dividers, 14px, row padding 14px 0) -->
                            <table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation" style="margin-bottom: 24px; border-collapse: collapse;">
                                <tr>
                                    <td class="details-label" width="130" valign="top" style="padding: 14px 0; font-size: 14px; color: {{ $brandGray }}; border-bottom: 1px solid {{ $dividerColor }};">
                                        Account
                                    </td>
                                    <td class="details-value" valign="top" style="padding: 14px 0; font-size: 14px; font-weight: 700; color: {{ $brandNavy }}; border-bottom: 1px solid {{ $dividerColor }};">
                                        {{ $user->email }}
                                    </td>
                                </tr>
                                <tr>
                                    <td class="details-label" width="130" valign="top" style="padding: 14px 0; font-size: 14px; color: {{ $brandGray }}; border-bottom: 1px solid {{ $dividerColor }};">
                                        Requested
                                    </td>
                                    <td class="details-value" valign="top" style="padding: 14px 0; font-size: 14px; font-weight: 700; color: {{ $brandNavy }}; border-bottom: 1px solid {{ $dividerColor }};">
                                        {{ $requestedFormatted }}
                                    </td>
                                </tr>
                                <tr>
                                    <td class="details-label" width="130" valign="top" style="padding: 14px 0; font-size: 14px; color: {{ $brandGray }}; border-bottom: 1px solid {{ $dividerColor }};">
                                        Expires
                                    </td>
                                    <td class="details-value" valign="top" style="padding: 14px 0; font-size: 14px; font-weight: 700; color: {{ $brandNavy }}; border-bottom: 1px solid {{ $dividerColor }};">
                                        {{ $expiresFormatted }}
                                    </td>
                                </tr>
                            </table>

                            <!-- Security Notice Block (4px red left border, padding-left 16px, background #f9fafb, small text) -->
                            <table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation" style="background-color: #f9fafb; border-left: 4px solid {{ $brandRed }}; border-radius: 4px; margin-bottom: 24px;">
                                <tr>
                                    <td style="padding: 14px 16px;">
                                        <p style="margin: 0; font-size: 13px; line-height: 1.55; color: #4b5c66;">
                                            <strong style="color: {{ $brandNavy }}; font-weight: 700;">Security notice:</strong> Never share this code with anyone. INSCRIPT staff and administrators will never ask you for it. If you didn't request this password reset, you can ignore this email or alert your system administrator immediately.
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- 3. Footer Partial (Divider, automated message, copyright, address, inscript.lk red link) -->
                    @include('emails.partials.footer', [
                        'notice' => 'This is an automated message from the INSCRIPT Attendance & Workforce Management System. Replies to this email are not monitored.',
                        'showAddress' => true,
                    ])
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
