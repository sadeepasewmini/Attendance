<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Monthly Work Summary — {{ $monthLabel }}</title>
</head>
<body style="margin:0; padding:0; background-color:#F4F6F8; font-family:Arial, Helvetica, sans-serif; color:#1F2430;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#F4F6F8; padding:24px 12px;">
    <tr>
      <td align="center">
        <table role="presentation" width="620" cellspacing="0" cellpadding="0" style="max-width:620px; width:100%; background-color:#FFFFFF; border-radius:12px; overflow:hidden; border:1px solid #DDE4E9;">
          <tr>
            <td style="background-color:#1F2430; padding:22px 24px; border-bottom:4px solid #E5262B;">
              <div style="font-size:11px; font-weight:bold; letter-spacing:1px; text-transform:uppercase; color:#FCA5A5; margin-bottom:4px;">
                INSCRIPT (PRIVATE) LIMITED{!! $isTestSend ? ' &bull; TEST SEND' : '' !!}
              </div>
              <h1 style="margin:0; font-size:20px; color:#FFFFFF; font-weight:bold;">
                Monthly Work Summary &mdash; {{ $monthLabel }}
              </h1>
              <p style="margin:6px 0 0 0; font-size:12px; color:#CBD5E1;">
                Automated workforce attendance, regular hours, overtime, remote work &amp; off-day summary.
              </p>
            </td>
          </tr>

          <tr>
            <td style="padding:22px 24px;">
              <p style="margin:0 0 16px 0; font-size:13px; line-height:1.5; color:#334155;">
                Please find attached the Monthly Work Summary report for <strong>{{ $monthLabel }}</strong>.
                Below are the key organization totals for this period:
              </p>

              <table role="presentation" width="100%" cellspacing="8" cellpadding="0" style="margin:0 -8px 18px -8px;">
                <tr>
                  <td width="50%" style="background-color:#F8FAFC; border:1px solid #E2E8F0; border-radius:8px; padding:12px;">
                    <div style="font-size:10px; font-weight:bold; text-transform:uppercase; color:#64748B;">Active Employees</div>
                    <div style="font-size:20px; font-weight:bold; color:#1F2430; margin-top:2px;">{{ $summaryData['total_workforce'] ?? 0 }}</div>
                  </td>
                  <td width="50%" style="background-color:#F8FAFC; border:1px solid #E2E8F0; border-radius:8px; padding:12px;">
                    <div style="font-size:10px; font-weight:bold; text-transform:uppercase; color:#64748B;">Calendar Breakdown</div>
                    <div style="font-size:14px; font-weight:bold; color:#1F2430; margin-top:4px;">
                      {{ $summaryData['working_days'] ?? 0 }} Working &bull; {{ $summaryData['non_holiday_weekends'] ?? ($summaryData['weekend_days'] ?? 0) }} Wknd &bull; {{ $summaryData['total_holidays'] ?? 0 }} Hol.
                    </div>
                  </td>
                </tr>
                <tr>
                  <td width="50%" style="background-color:#F8FAFC; border:1px solid #E2E8F0; border-radius:8px; padding:12px;">
                    <div style="font-size:10px; font-weight:bold; text-transform:uppercase; color:#64748B;">Regular Office Hours</div>
                    <div style="font-size:20px; font-weight:bold; color:#1F2430; margin-top:2px;">{{ format_hours_hm($summaryData['total_regular_office_hours_all'] ?? 0) }}</div>
                  </td>
                  <td width="50%" style="background-color:#F8FAFC; border:1px solid #E2E8F0; border-radius:8px; padding:12px;">
                    <div style="font-size:10px; font-weight:bold; text-transform:uppercase; color:#64748B;">Combined Productive Hours</div>
                    <div style="font-size:20px; font-weight:bold; color:#E5262B; margin-top:2px;">{{ format_hours_hm($summaryData['grand_total_hours_all'] ?? 0) }}</div>
                  </td>
                </tr>
                <tr>
                  <td width="50%" style="background-color:#F8FAFC; border:1px solid #E2E8F0; border-radius:8px; padding:12px;">
                    <div style="font-size:10px; font-weight:bold; text-transform:uppercase; color:#64748B;">Overtime / Remote</div>
                    <div style="font-size:14px; font-weight:bold; color:#1F2430; margin-top:4px;">
                      {{ format_hours_hm($summaryData['total_overtime_all'] ?? 0) }} OT &bull; {{ format_hours_hm($summaryData['total_approved_remote_hours_all'] ?? 0) }} WFH
                    </div>
                  </td>
                  <td width="50%" style="background-color:#F8FAFC; border:1px solid #E2E8F0; border-radius:8px; padding:12px;">
                    <div style="font-size:10px; font-weight:bold; text-transform:uppercase; color:#64748B;">Night &amp; Off-Day Work (Team Total)</div>
                    <div style="font-size:14px; font-weight:bold; color:#1F2430; margin-top:4px;">
                      {{ $summaryData['total_night_days_all'] ?? 0 }} Night Shifts &bull; {{ format_hours_hm($summaryData['total_off_day_hours_all'] ?? 0) }} Off-Day Hrs
                    </div>
                    <div style="font-size:10px; color:#64748B; margin-top:3px;">
                      Sum across all {{ $summaryData['total_workforce'] ?? 0 }} employees (per-staff breakdown in attached report)
                    </div>
                  </td>
                </tr>
              </table>

              <div style="text-align:center; margin:20px 0 8px 0;">
                <a href="{{ $reportUrl }}" style="display:inline-block; background-color:#E5262B; color:#FFFFFF; text-decoration:none; font-size:13px; font-weight:bold; padding:11px 22px; border-radius:8px;">
                  View Full Monthly Work Summary
                </a>
              </div>
            </td>
          </tr>

          <tr>
            <td style="background-color:#F8FAFC; padding:14px 24px; border-top:1px solid #E2E8F0; font-size:11px; color:#64748B;">
              INSCRIPT (PRIVATE) LIMITED &bull; Automated Workforce Management Report
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
