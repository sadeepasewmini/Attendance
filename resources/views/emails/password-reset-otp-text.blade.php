@php
    $code = $code ?? $otp ?? '000000';
    $expireMinutes = $expireMinutes ?? 5;
    $tz = config('app.timezone', 'Asia/Colombo');
    $requestedTime = isset($requestedAt) ? \Carbon\Carbon::parse($requestedAt) : now();
    $expiresTime = $requestedTime->copy()->addMinutes($expireMinutes);
    $requestedFormatted = $requestedTime->timezone($tz)->format('M j, Y, g:i A');
    $expiresFormatted = $expiresTime->timezone($tz)->format('M j, Y, g:i A');
@endphp
INSCRIPT Workforce
Security code

RESET YOUR PASSWORD

Hello {{ $user->first_name }}, we received a request to reset the password for your account. Use the verification code below to continue.

VERIFICATION CODE:
{{ $code }}

Valid for {{ $expireMinutes }} minutes. Single-use only.

ACCOUNT DETAILS:
- Account: {{ $user->email }}
- Requested: {{ $requestedFormatted }}
- Expires: {{ $expiresFormatted }}

SECURITY NOTICE:
Never share this code with anyone. INSCRIPT staff and administrators will never ask you for it. If you didn't request this password reset, you can ignore this email or alert your system administrator immediately.

--------------------------------------------------
This is an automated message from the INSCRIPT Attendance & Workforce Management System.
Replies to this email are not monitored.
© {{ date('Y') }} INSCRIPT (Private) Limited. All rights reserved.
Halloluwa, Kandy, Sri Lanka • https://inscript.lk
