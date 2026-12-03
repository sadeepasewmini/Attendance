<tr>
    <td style="background-color: #f8fafc; border-top: 1px solid #e4e8ec; padding: 22px 32px; text-align: center;">
        <p style="margin: 0 0 6px 0; font-size: 12px; color: #6b7a88; line-height: 1.5;">
            {{ $notice ?? 'This is an automated message from the INSCRIPT Attendance & Workforce Management System. Replies to this email are not monitored.' }}
        </p>
        <p style="margin: 0; font-size: 12px; color: #6b7a88; line-height: 1.5;">
            &copy; {{ date('Y') }} INSCRIPT (Private) Limited. All rights reserved.
            @if($showAddress ?? false)
                <br>Halloluwa, Kandy, Sri Lanka &bull; <a href="https://inscript.lk" target="_blank" style="color: #e0283a; text-decoration: none; font-weight: 600;">inscript.lk</a>
            @endif
        </p>
    </td>
</tr>
