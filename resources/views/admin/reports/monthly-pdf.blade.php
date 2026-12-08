<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>{{ $reportTitle }}</title>
<style>
  @page {
    size: A4 portrait;
    margin: 9mm 10mm 10mm 10mm;
  }
  * {
    box-sizing: border-box;
  }
  body {
    margin: 0;
    padding: 0;
    font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
    font-size: 9px;
    color: #1F2430;
    background: #FFFFFF;
    line-height: 1.35;
  }
  .page-break {
    page-break-after: always;
  }
  .banner {
    background-color: #1F2430;
    color: #FFFFFF;
    border-radius: 8px;
    padding: 12px 15px;
    border-bottom: 3px solid #E5262B;
    margin-bottom: 9px;
  }
  .banner-table {
    width: 100%;
    border-collapse: collapse;
  }
  .banner-title {
    font-size: 16px;
    font-weight: bold;
    color: #FFFFFF;
    margin: 0 0 2px 0;
  }
  .banner-sub {
    font-size: 8.5px;
    color: #CBD5E1;
    margin: 0;
  }
  .badge-red {
    display: inline-block;
    background-color: #E5262B;
    color: #FFFFFF;
    font-size: 8px;
    font-weight: bold;
    padding: 3px 8px;
    border-radius: 99px;
    letter-spacing: 0.4px;
  }
  .logo-box {
    display: inline-block;
    background-color: #FFFFFF;
    border-radius: 6px;
    padding: 4px 8px;
  }
  .meta-bar {
    width: 100%;
    border-collapse: collapse;
    margin-top: 8px;
    padding-top: 7px;
    border-top: 1px solid #334155;
  }
  .meta-label {
    font-size: 7px;
    text-transform: uppercase;
    color: #94A3B8;
    font-weight: bold;
  }
  .meta-val {
    font-size: 8.5px;
    font-weight: bold;
    color: #FFFFFF;
  }
  .section-head {
    width: 100%;
    border-collapse: collapse;
    margin: 7px 0 5px 0;
  }
  .section-title {
    font-size: 10px;
    font-weight: bold;
    color: #1F2430;
    text-transform: uppercase;
    letter-spacing: 0.4px;
  }
  .section-sub {
    font-size: 8px;
    color: #64748B;
    text-align: right;
  }
  .kpi-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 5px;
    margin: -5px 0 4px 0;
  }
  .kpi-card {
    width: 20%;
    background-color: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 7px;
    padding: 7px 8px;
    vertical-align: top;
  }
  .kpi-label {
    font-size: 7px;
    text-transform: uppercase;
    color: #64748B;
    font-weight: bold;
    margin-bottom: 2px;
  }
  .kpi-value {
    font-size: 14px;
    font-weight: bold;
    color: #1F2430;
    margin-bottom: 2px;
  }
  .delta-good {
    font-size: 7.5px;
    font-weight: bold;
    color: #15803D;
  }
  .delta-bad {
    font-size: 7.5px;
    font-weight: bold;
    color: #B91C1C;
  }
  .delta-neutral {
    font-size: 7.5px;
    font-weight: bold;
    color: #475569;
  }
  .panel {
    border: 1px solid #E2E8F0;
    border-radius: 7px;
    background-color: #FFFFFF;
    margin-bottom: 7px;
  }
  .data-table {
    width: 100%;
    border-collapse: collapse;
  }
  .data-table th {
    background-color: #F1F5F9;
    color: #475569;
    font-size: 7px;
    text-transform: uppercase;
    font-weight: bold;
    padding: 5px 6px;
    border-bottom: 1px solid #E2E8F0;
    text-align: right;
  }
  .data-table th.left,
  .data-table td.left {
    text-align: left;
  }
  .data-table td {
    padding: 5px 6px;
    border-bottom: 1px solid #F1F5F9;
    text-align: right;
    font-size: 8.5px;
    color: #1F2430;
  }
  .data-table tr.total-row td {
    background-color: #1F2430;
    color: #FFFFFF;
    font-weight: bold;
    border-bottom: none;
  }
  .emp-code {
    font-size: 7px;
    color: #64748B;
    display: block;
  }
  .hl-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 5px;
    margin: -5px 0 0 0;
  }
  .hl-card {
    width: 50%;
    border: 1px solid #E2E8F0;
    border-left: 3px solid #1F2430;
    border-radius: 6px;
    background-color: #F8FAFC;
    padding: 6px 9px;
    vertical-align: top;
  }
  .hl-card.hl-green { border-left-color: #16A34A; }
  .hl-card.hl-amber { border-left-color: #D97706; }
  .hl-card.hl-red { border-left-color: #E5262B; }
  .hl-card.hl-indigo { border-left-color: #4F46E5; }
  .hl-title {
    font-size: 8px;
    font-weight: bold;
    color: #1F2430;
    margin-bottom: 2px;
  }
  .hl-body {
    font-size: 8px;
    color: #475569;
  }
  /* Page 2 Calendar */
  .cal-table {
    width: 100%;
    border-collapse: collapse;
  }
  .cal-table th {
    font-size: 6.5px;
    color: #475569;
    background-color: #F8FAFC;
    border: 1px solid #E2E8F0;
    padding: 2px 1px;
    text-align: center;
  }
  .cal-table td {
    border: 1px solid #E2E8F0;
    text-align: center;
    font-size: 7px;
    font-weight: bold;
    padding: 3px 1px;
  }
  .cal-name {
    text-align: left !important;
    padding: 3px 5px !important;
    font-size: 7.5px !important;
    width: 68px;
    background-color: #FFFFFF;
  }
  .c-present { background-color: #DCFCE7; color: #166534; }
  .c-wfh { background-color: #DBEAFE; color: #1E40AF; }
  .c-night { background-color: #EDE9FE; color: #5B21B6; }
  .c-late { background-color: #FEF3C7; color: #92400E; }
  .c-absent { background-color: #FEE2E2; color: #991B1B; }
  .c-off { background-color: #F1F5F9; color: #64748B; }
  .c-holiday { background-color: #FFE4E6; color: #BE123C; }
  .c-holiday-work { background-color: #CCFBF1; color: #0F766E; border-color: #14B8A6 !important; }
  .c-leave { background-color: #CFFAFE; color: #0E7490; }
  .c-empty { background-color: #FFFFFF; color: #CBD5E1; }
  .legend-row {
    font-size: 7.5px;
    color: #475569;
    padding: 5px 8px;
    background-color: #F8FAFC;
    border-top: 1px solid #E2E8F0;
  }
  .leg-pill {
    display: inline-block;
    padding: 1px 5px;
    border-radius: 3px;
    font-weight: bold;
    font-size: 7px;
    margin-right: 6px;
  }
  .charts-wrap {
    width: 100%;
    border-collapse: separate;
    border-spacing: 6px;
    margin: 2px -6px 4px -6px;
  }
  .chart-card {
    width: 50%;
    border: 1px solid #E2E8F0;
    border-radius: 7px;
    padding: 8px 10px;
    background-color: #FFFFFF;
    vertical-align: top;
  }
  .chart-title {
    font-size: 9px;
    font-weight: bold;
    color: #1F2430;
    margin-bottom: 6px;
  }
  .bar-row {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 4px;
  }
  .bar-label {
    width: 56px;
    font-size: 7.5px;
    font-weight: bold;
    color: #334155;
  }
  .bar-track {
    background-color: #F1F5F9;
    height: 9px;
    border-radius: 3px;
    overflow: hidden;
  }
  .bar-val {
    width: 40px;
    text-align: right;
    font-size: 7.5px;
    font-weight: bold;
    color: #1F2430;
  }
  .about-box {
    background-color: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 6px;
    padding: 6px 9px;
    font-size: 7.5px;
    color: #475569;
    margin-top: 6px;
  }
  .footer {
    margin-top: 6px;
    font-size: 7px;
    color: #94A3B8;
    border-top: 1px solid #E2E8F0;
    padding-top: 4px;
  }
</style>
</head>
<body>
@php
    $cur = $current;
    $prev = $previous;

    $fmtDelta = function (float|int $c, float|int $p, string $suffix = '', int $dec = 0) use ($prevMonthLabel): string {
        $d = $c - $p;
        if (abs($d) < 0.05) {
            return ($dec > 0 ? '0.0' : '0').$suffix.' vs '.$prevMonthLabel;
        }
        $sign = $d > 0 ? '+' : '';
        $num = $dec > 0 ? number_format($d, $dec, '.', '') : (string) (int) round($d);

        return $sign.$num.$suffix.' vs prev';
    };

    $attDiff = $cur['team_attendance_pct'] - $prev['team_attendance_pct'];
    $absDiff = $cur['absences'] - $prev['absences'];
    $lateDiff = $cur['late_arrivals'] - $prev['late_arrivals'];

    $maxEmpHours = max(1.0, (float) collect($cur['emp_stats'])->max('working_hours'));
    $maxWkHours = max(1.0, (float) collect($cur['weekly'])->max('total'));
@endphp

<!-- ==================== PAGE 1: OVERVIEW ==================== -->
<div class="banner">
  <table class="banner-table">
    <tr>
      <td style="vertical-align: middle;">
        @if($logoBase64)
          <span class="logo-box" style="margin-bottom: 5px;">
            <img src="{{ $logoBase64 }}" alt="INSCRIPT" style="height: 18px; width: auto; vertical-align: middle;">
          </span>
        @endif
        <div class="banner-title">{{ $reportTitle }}</div>
        <div class="banner-sub">INSCRIPT (PRIVATE) LIMITED &bull; Workforce Attendance, Hours &amp; Shift Performance</div>
      </td>
      <td style="text-align: right; vertical-align: top;">
        <span class="badge-red">OVERVIEW &bull; PAGE 1 OF 2</span>
        <div style="font-size: 7.5px; color: #94A3B8; margin-top: 5px;">Generated: {{ $generatedAt }}</div>
      </td>
    </tr>
  </table>

  <table class="meta-bar">
    <tr>
      <td style="width: 26%;">
        <div class="meta-label">Reporting Period</div>
        <div class="meta-val">{{ $periodFormatted }}</div>
      </td>
      <td style="width: 18%;">
        <div class="meta-label">Team Size</div>
        <div class="meta-val">{{ $teamSize }} Active</div>
      </td>
      <td style="width: 20%;">
        <div class="meta-label">Working Days</div>
        <div class="meta-val">{{ $cur['working_days'] }} Days (Mon–Fri)</div>
      </td>
      <td style="width: 36%;">
        <div class="meta-label">Active Shifts</div>
        <div class="meta-val">{{ count($shifts) > 0 ? implode(', ', $shifts) : 'Standard Shift' }}</div>
      </td>
    </tr>
  </table>
</div>

<table class="section-head">
  <tr>
    <td class="section-title">Key Performance Indicators</td>
    <td class="section-sub">{{ $periodFormatted }}</td>
  </tr>
</table>

<table class="kpi-table">
  <tr>
    <td class="kpi-card">
      <div class="kpi-label">Total Employees</div>
      <div class="kpi-value">{{ $teamSize }}</div>
      <div class="delta-neutral">Active workforce</div>
    </td>
    <td class="kpi-card">
      <div class="kpi-label">Working Days</div>
      <div class="kpi-value">{{ $cur['working_days'] }}</div>
      <div class="delta-neutral">Mon–Fri scheduled</div>
    </td>
    <td class="kpi-card">
      <div class="kpi-label">Expected Hours</div>
      <div class="kpi-value">{{ format_hours_hm($cur['expected_hours']) }}</div>
      <div class="delta-neutral">Per employee target</div>
    </td>
    <td class="kpi-card">
      <div class="kpi-label">Off-Days</div>
      <div class="kpi-value">{{ $cur['non_holiday_weekends'] }}</div>
      <div class="delta-neutral">Non-holiday weekends</div>
    </td>
    <td class="kpi-card">
      <div class="kpi-label">Holidays</div>
      <div class="kpi-value">{{ $cur['total_holidays'] }}</div>
      <div class="delta-neutral">{{ $cur['holiday_weekdays'] }} wkday &bull; {{ $cur['weekend_holidays'] ?? ($cur['total_holidays'] - $cur['holiday_weekdays']) }} wknd</div>
    </td>
  </tr>
</table>

<table class="section-head">
  <tr>
    <td class="section-title">Team Performance Breakdown</td>
    <td class="section-sub">{{ $cur['working_days'] }} scheduled working days</td>
  </tr>
</table>

<div class="panel">
  <table class="data-table">
    <thead>
      <tr>
        <th class="left">Employee</th>
        <th>Days Worked</th>
        <th>Att. %</th>
        <th>Regular Hrs</th>
        <th>OT Hrs</th>
        <th>Night Days</th>
        <th>Total Hrs</th>
        <th>Late</th>
        <th>WFH</th>
        <th>Leave</th>
      </tr>
    </thead>
    <tbody>
      @forelse($cur['emp_stats'] as $e)
      <tr>
        <td class="left">
          <strong>{{ $e['name'] }}</strong>
          <span class="emp-code">{{ $e['code'] }} &bull; {{ $e['shift'] }}</span>
        </td>
        <td>{{ $e['days_worked'] }}</td>
        <td><strong>{{ number_format($e['attendance_pct'], 1) }}%</strong></td>
        <td>{{ format_hours_hm($e['regular_hours']) }}</td>
        <td>{{ format_hours_hm($e['overtime_hours']) }}</td>
        <td>{{ $e['night_days'] }}</td>
        <td><strong>{{ format_hours_hm($e['working_hours']) }}</strong></td>
        <td>{{ $e['late_arrivals'] }}</td>
        <td>{{ $e['wfh_days'] }}</td>
        <td>{{ $e['leave_days'] }}</td>
      </tr>
      @empty
      <tr>
        <td colspan="10" style="text-align: center; color: #64748B; padding: 12px;">No active employees found for this filter.</td>
      </tr>
      @endforelse
      <tr class="total-row">
        <td class="left">TEAM TOTAL ({{ $teamSize }} Employees)</td>
        <td>{{ $cur['days_worked'] }}</td>
        <td>{{ number_format($cur['team_attendance_pct'], 1) }}%</td>
        <td>{{ format_hours_hm($cur['regular_hours']) }}</td>
        <td>{{ format_hours_hm($cur['overtime_hours']) }}</td>
        <td>{{ $cur['night_days'] }}</td>
        <td>{{ format_hours_hm($cur['working_hours']) }}</td>
        <td>{{ $cur['late_arrivals'] }}</td>
        <td>{{ $cur['wfh_days'] }}</td>
        <td>{{ $cur['leave_days'] }}</td>
      </tr>
    </tbody>
  </table>
</div>

<table class="section-head">
  <tr>
    <td class="section-title">Period Highlights</td>
    <td class="section-sub">Key workforce observations</td>
  </tr>
</table>

<table class="hl-table">
  <tr>
    <td class="hl-card hl-green">
      <div class="hl-title">{{ $highlights['perfect']['title'] }}</div>
      <div class="hl-body">{{ $highlights['perfect']['body'] }}</div>
    </td>
    <td class="hl-card hl-amber">
      <div class="hl-title">{{ $highlights['attention']['title'] }}</div>
      <div class="hl-body">{{ $highlights['attention']['body'] }}</div>
    </td>
  </tr>
  <tr>
    <td class="hl-card hl-red">
      <div class="hl-title">{{ $highlights['overtime']['title'] }}</div>
      <div class="hl-body">{{ $highlights['overtime']['body'] }}</div>
    </td>
    <td class="hl-card hl-indigo">
      <div class="hl-title">{{ $highlights['night']['title'] }}</div>
      <div class="hl-body">{{ $highlights['night']['body'] }}</div>
    </td>
  </tr>
</table>

<table class="footer" style="width: 100%; border-collapse: collapse;">
  <tr>
    <td>INSCRIPT (PRIVATE) LIMITED &bull; Halloluwa, Kandy</td>
    <td style="text-align: right;">{{ $reportTitle }} &bull; Page 1 of 2</td>
  </tr>
</table>

<div class="page-break"></div>

<!-- ==================== PAGE 2: DETAILS ==================== -->
<div class="banner">
  <table class="banner-table">
    <tr>
      <td style="vertical-align: middle;">
        <div class="banner-title">Detailed Daily Log &amp; Work Hours Breakdown</div>
        <div class="banner-sub">INSCRIPT (PRIVATE) LIMITED &bull; {{ $monthLabel }} vs {{ $prevMonthLabel }}</div>
      </td>
      <td style="text-align: right; vertical-align: middle;">
        <span class="badge-red">DETAILS &bull; PAGE 2 OF 2</span>
      </td>
    </tr>
  </table>
</div>

<table class="section-head">
  <tr>
    <td class="section-title">Daily Attendance Calendar ({{ $periodFormatted }})</td>
    <td class="section-sub"></td>
  </tr>
</table>

<div class="panel">
  <table class="cal-table">
    <thead>
      <tr>
        <th class="cal-name">Employee</th>
        @foreach($calendar['days'] as $d)
          <th>{{ $d['day'] }}<br><span style="font-weight: normal; color: #94A3B8;">{{ $d['dow'] }}</span></th>
        @endforeach
      </tr>
    </thead>
    <tbody>
      @foreach($calendar['rows'] as $row)
      <tr>
        <td class="cal-name">
          <strong>{{ $row['name'] }}</strong>
          <span class="emp-code">{{ $row['code'] }}</span>
        </td>
        @foreach($row['cells'] as $cell)
          <td class="c-{{ $cell['type'] }}">
            {{ $cell['code'] }}@if($cell['is_ot'])<span style="color: #E5262B;">&bull;</span>@endif
          </td>
        @endforeach
      </tr>
      @endforeach
    </tbody>
  </table>
  <div class="legend-row">
    <table style="width: 100%; border-collapse: collapse;">
      <tr>
        <td style="padding: 0; vertical-align: middle;">
          <span class="leg-pill c-present">P = Present</span>
          <span class="leg-pill c-wfh">W = WFH</span>
          <span class="leg-pill c-night">N = Night</span>
          <span class="leg-pill c-late">L = Late</span>
          <span class="leg-pill c-leave">LV = Leave</span>
          <span class="leg-pill c-off">O = Off Day</span>
          <span class="leg-pill c-holiday">H = Holiday</span>
          <span class="leg-pill c-holiday-work">HW = Holiday Work</span>
        </td>
        <td style="padding: 0; text-align: right; white-space: nowrap; vertical-align: middle;">
          <span style="color: #E5262B; font-weight: bold;">&bull; = Overtime</span>
          <span style="color: #5B21B6; font-weight: bold; margin-left: 6px;">* = Late</span>
        </td>
      </tr>
    </table>
  </div>
</div>

<table class="charts-wrap">
  <tr>
    <td class="chart-card">
      <div class="chart-title">Hours Worked by Employee <span style="font-weight: normal; color: #64748B; font-size: 7.5px;">(Charcoal = Regular, Red = OT)</span></div>
      @foreach($cur['emp_stats'] as $e)
        @php
          $regPct = round(($e['regular_hours'] / $maxEmpHours) * 100, 1);
          $otPct = round(($e['overtime_hours'] / $maxEmpHours) * 100, 1);
        @endphp
        <table class="bar-row">
          <tr>
            <td class="bar-label">{{ $e['short_name'] }}</td>
            <td>
              <div class="bar-track" style="font-size: 0; line-height: 0;">
                @if($regPct > 0)<span style="display: inline-block; width: {{ $regPct }}%; height: 9px; background-color: #1F2430; vertical-align: top;"></span>@endif
                @if($otPct > 0)<span style="display: inline-block; width: {{ $otPct }}%; height: 9px; background-color: #E5262B; vertical-align: top;"></span>@endif
              </div>
            </td>
            <td class="bar-val" style="width: 48px;">{{ format_hours_hm($e['working_hours']) }}</td>
          </tr>
        </table>
      @endforeach
    </td>
    <td class="chart-card">
      <div class="chart-title">{{ $cur['use_daily_buckets'] ? 'Team Hours by Day' : 'Team Hours by Week' }} <span style="font-weight: normal; color: #64748B; font-size: 7.5px;">({{ $monthLabel }})</span></div>
      @foreach($cur['weekly'] as $w)
        @php
          $wPct = round(($w['total'] / $maxWkHours) * 100, 1);
        @endphp
        <table class="bar-row">
          <tr>
            <td class="bar-label" style="width: 70px;">{{ $w['label'] }}</td>
            <td>
              <div class="bar-track">
                <div style="width: {{ $wPct }}%; height: 9px; background-color: #E5262B;"></div>
              </div>
            </td>
            <td class="bar-val" style="width: 48px;">{{ format_hours_hm($w['total']) }}</td>
          </tr>
        </table>
      @endforeach
    </td>
  </tr>
</table>

<table class="footer" style="width: 100%; border-collapse: collapse;">
  <tr>
    <td>INSCRIPT (PRIVATE) LIMITED &bull; Halloluwa, Kandy</td>
    <td style="text-align: right;">{{ $reportTitle }} &bull; Page 2 of 2</td>
  </tr>
</table>

</body>
</html>
