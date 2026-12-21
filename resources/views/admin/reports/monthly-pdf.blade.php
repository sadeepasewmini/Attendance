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
    font-family: Poppins, Inter, DejaVu Sans, Helvetica, Arial, sans-serif;
    font-size: 9px;
    color: #16181D;
    background: #FFFFFF;
    line-height: 1.35;
  }
  .page-break {
    page-break-after: always;
  }
  .top-red-bar {
    height: 4px;
    background-color: #E3262B;
    border-radius: 2px;
    margin-bottom: 10px;
  }
  .header-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 10px;
  }
  .logo-tile {
    display: inline-block;
    background-color: #E3262B;
    color: #16181D;
    font-weight: bold;
    font-size: 12px;
    letter-spacing: 1.2px;
    padding: 5px 11px;
    border-radius: 5px;
    vertical-align: middle;
  }
  .pill-dark {
    display: inline-block;
    background-color: #16181D;
    color: #FFFFFF;
    font-size: 7.5px;
    font-weight: bold;
    padding: 3px 9px;
    border-radius: 99px;
    letter-spacing: 0.5px;
  }
  .gen-ts {
    font-size: 7.5px;
    color: #64748B;
    margin-top: 4px;
  }
  .page-title {
    font-size: 20px;
    font-weight: bold;
    color: #16181D;
    margin: 0 0 2px 0;
    letter-spacing: -0.3px;
  }
  .page-sub {
    font-size: 9px;
    color: #64748B;
    margin: 0 0 10px 0;
  }
  .info-strip {
    width: 100%;
    background-color: #16181D;
    color: #FFFFFF;
    border-radius: 8px;
    padding: 8px 14px;
    margin-bottom: 10px;
    border-collapse: collapse;
  }
  .info-strip td {
    padding: 6px 10px;
    vertical-align: top;
  }
  .meta-label {
    font-size: 6.8px;
    text-transform: uppercase;
    color: #94A3B8;
    font-weight: bold;
    letter-spacing: 0.4px;
    margin-bottom: 2px;
  }
  .meta-val {
    font-size: 8.5px;
    font-weight: bold;
    color: #FFFFFF;
  }
  .section-head {
    width: 100%;
    border-collapse: collapse;
    margin: 8px 0 5px 0;
  }
  .section-title {
    font-size: 9.5px;
    font-weight: bold;
    color: #16181D;
    text-transform: uppercase;
    letter-spacing: 0.5px;
  }
  .section-sub {
    font-size: 8px;
    color: #64748B;
    text-align: right;
  }
  .kpi-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 6px;
    margin: -6px 0 4px 0;
  }
  .kpi-card {
    width: 20%;
    background-color: #F6F7F9;
    border: 1px solid #E2E8F0;
    border-top: 3px solid #16181D;
    border-radius: 7px;
    padding: 7px 9px;
    vertical-align: top;
  }
  .kpi-red { border-top-color: #E3262B; }
  .kpi-dark { border-top-color: #16181D; }
  .kpi-blue { border-top-color: #2563EB; }
  .kpi-slate { border-top-color: #64748B; }
  .kpi-purple { border-top-color: #7C3AED; }
  .kpi-label {
    font-size: 6.8px;
    text-transform: uppercase;
    color: #64748B;
    font-weight: bold;
    margin-bottom: 3px;
    letter-spacing: 0.3px;
  }
  .kpi-value {
    font-size: 14px;
    font-weight: bold;
    color: #16181D;
    margin-bottom: 2px;
  }
  .kpi-note {
    font-size: 7.2px;
    color: #64748B;
  }
  .panel {
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    background-color: #FFFFFF;
    margin-bottom: 8px;
    overflow: hidden;
  }
  .data-table {
    width: 100%;
    border-collapse: collapse;
  }
  .data-table th {
    background-color: #F6F7F9;
    color: #475569;
    font-size: 7px;
    text-transform: uppercase;
    font-weight: bold;
    padding: 6px 6px;
    border-bottom: 1px solid #E2E8F0;
    text-align: right;
    letter-spacing: 0.3px;
  }
  .data-table th.left,
  .data-table td.left {
    text-align: left;
  }
  .data-table td {
    padding: 5.5px 6px;
    border-bottom: 1px solid #F1F5F9;
    text-align: right;
    font-size: 8.5px;
    color: #16181D;
    vertical-align: middle;
  }
  .data-table tr.total-row td {
    background-color: #16181D;
    color: #FFFFFF;
    font-weight: bold;
    border-bottom: none;
    padding: 6.5px 6px;
  }
  .emp-code {
    font-size: 7px;
    color: #64748B;
    display: block;
    margin-top: 1px;
  }
  .att-bar-track {
    width: 34px;
    height: 3.5px;
    background-color: #E2E8F0;
    border-radius: 2px;
    margin-left: auto;
    margin-top: 2px;
    overflow: hidden;
  }
  .att-bar-fill {
    height: 3.5px;
    border-radius: 2px;
  }
  .hl-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 6px;
    margin: -6px 0 0 0;
  }
  .hl-card {
    width: 50%;
    border: 1px solid #E2E8F0;
    border-left: 3.5px solid #16181D;
    border-radius: 7px;
    background-color: #F6F7F9;
    padding: 7px 10px;
    vertical-align: top;
  }
  .hl-card.hl-green { border-left-color: #16A34A; }
  .hl-card.hl-amber { border-left-color: #D97706; }
  .hl-card.hl-red { border-left-color: #E3262B; }
  .hl-card.hl-purple { border-left-color: #7C3AED; }
  .hl-title {
    font-size: 8px;
    font-weight: bold;
    color: #16181D;
    margin-bottom: 2px;
  }
  .hl-body {
    font-size: 7.8px;
    color: #475569;
  }
  /* Page 2 Calendar */
  .cal-table {
    width: 100%;
    border-collapse: collapse;
  }
  .cal-table th {
    font-size: 6.3px;
    color: #475569;
    background-color: #F6F7F9;
    border: 1px solid #E2E8F0;
    padding: 2.5px 1px;
    text-align: center;
    line-height: 1.25;
  }
  .cal-table td {
    border: 1px solid #E2E8F0;
    text-align: center;
    font-size: 6.8px;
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
  .c-late { background-color: #FEF3C7; color: #92400E; }
  .c-night { background-color: #EDE9FE; color: #5B21B6; }
  .c-leave { background-color: #CCFBF1; color: #0F766E; }
  .c-absent { background-color: #FEE2E2; color: #991B1B; }
  .c-off { background-color: #F1F5F9; color: #64748B; }
  .c-holiday { background-color: #E2E8F0; color: #334155; }
  .c-holiday-work { background-color: #FFEDD5; color: #C2410C; border-color: #FB923C !important; }
  .c-empty { background-color: #FFFFFF; color: #94A3B8; }
  .legend-row {
    font-size: 7.2px;
    color: #475569;
    padding: 5px 8px;
    background-color: #F6F7F9;
    border-top: 1px solid #E2E8F0;
  }
  .leg-pill {
    display: inline-block;
    padding: 1px 4.5px;
    border-radius: 3px;
    font-weight: bold;
    font-size: 6.8px;
    margin-right: 4px;
  }
  .chart-card {
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    padding: 9px 11px;
    background-color: #FFFFFF;
    margin-bottom: 8px;
  }
  .chart-title {
    font-size: 9px;
    font-weight: bold;
    color: #16181D;
    margin-bottom: 7px;
  }
  .bar-row {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 4.5px;
  }
  .bar-label {
    width: 68px;
    font-size: 7.8px;
    font-weight: bold;
    color: #16181D;
  }
  .bar-track {
    background-color: #F6F7F9;
    height: 10px;
    border-radius: 3px;
    overflow: hidden;
  }
  .bar-val {
    width: 52px;
    text-align: right;
    font-size: 7.8px;
    font-weight: bold;
    color: #16181D;
  }
  .wk-grid {
    width: 100%;
    border-collapse: separate;
    border-spacing: 6px;
    margin: -6px 0 2px 0;
  }
  .wk-card {
    width: 20%;
    background-color: #F6F7F9;
    border: 1px solid #E2E8F0;
    border-radius: 7px;
    padding: 7px 6px;
    text-align: center;
    vertical-align: bottom;
  }
  .wk-vbar-wrap {
    height: 44px;
    width: 18px;
    background-color: #E2E8F0;
    border-radius: 3px;
    margin: 4px auto;
    position: relative;
  }
  .wk-vbar-fill {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    background-color: #E3262B;
    border-radius: 3px;
  }
  .wk-hrs {
    font-size: 9.5px;
    font-weight: bold;
    color: #16181D;
  }
  .wk-lbl {
    font-size: 7px;
    color: #64748B;
    font-weight: bold;
    margin-top: 1px;
  }
  .footer {
    margin-top: 8px;
    font-size: 7px;
    color: #64748B;
    border-top: 1px solid #E2E8F0;
    padding-top: 5px;
    width: 100%;
    border-collapse: collapse;
  }
</style>
</head>
<body>
@php
    $cur = $current;
    $maxEmpHours = max(1.0, (float) collect($cur['emp_stats'])->max('working_hours'));
    $maxWkHours = max(1.0, (float) collect($cur['weekly'])->max('total'));
    $mainHeading = $isFullMonth ? 'Monthly Work Summary' : 'Work Summary';
    $logoSvgPath = public_path('images/inscript-logo.svg');
    $logoDataUri = is_file($logoSvgPath) ? 'data:image/svg+xml;base64,' . base64_encode(file_get_contents($logoSvgPath)) : null;
@endphp

<!-- ==================== PAGE 1: OVERVIEW ==================== -->
<div class="top-red-bar"></div>

<table class="header-table">
  <tr>
    <td style="vertical-align: middle;">
      @if($logoDataUri)
        <img src="{{ $logoDataUri }}" alt="INSCRIPT" style="height: 26px; width: auto; display: block;" />
      @else
        <span class="logo-tile">INSCRIPT</span>
      @endif
    </td>
    <td style="text-align: right; vertical-align: middle;">
      <span class="pill-dark">OVERVIEW &middot; PAGE 1 OF 2</span>
      <div class="gen-ts">Generated: {{ $generatedAt }}</div>
    </td>
  </tr>
</table>

<div class="page-title">{{ $mainHeading }}</div>
<div class="page-sub">{{ $monthLabel }} &middot; Workforce Attendance, Hours &amp; Shift Performance</div>

<table class="info-strip">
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

<table class="section-head">
  <tr>
    <td class="section-title">Key Performance Indicators</td>
    <td class="section-sub">{{ $periodFormatted }}</td>
  </tr>
</table>

<table class="kpi-table">
  <tr>
    <td class="kpi-card kpi-red">
      <div class="kpi-label">Total Employees</div>
      <div class="kpi-value">{{ $teamSize }}</div>
      <div class="kpi-note">Active workforce</div>
    </td>
    <td class="kpi-card kpi-dark">
      <div class="kpi-label">Working Days</div>
      <div class="kpi-value">{{ $cur['working_days'] }}</div>
      <div class="kpi-note">Mon–Fri scheduled</div>
    </td>
    <td class="kpi-card kpi-blue">
      <div class="kpi-label">Expected Hours</div>
      <div class="kpi-value">{{ format_hours_hm($cur['expected_hours']) }}</div>
      <div class="kpi-note">Per employee target</div>
    </td>
    <td class="kpi-card kpi-slate">
      <div class="kpi-label">Off-Days</div>
      <div class="kpi-value">{{ $cur['non_holiday_weekends'] }}</div>
      <div class="kpi-note">Non-holiday weekends</div>
    </td>
    <td class="kpi-card kpi-purple">
      <div class="kpi-label">Holidays</div>
      <div class="kpi-value">{{ $cur['total_holidays'] }}</div>
      <div class="kpi-note">{{ $cur['holiday_weekdays'] }} wkday &bull; {{ $cur['weekend_holidays'] ?? ($cur['total_holidays'] - $cur['holiday_weekdays']) }} wknd</div>
    </td>
  </tr>
</table>

<table class="section-head">
  <tr>
    <td class="section-title">Team Performance</td>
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
      @php
        $attColor = $e['attendance_pct'] >= 90 ? '#16A34A' : ($e['attendance_pct'] >= 70 ? '#D97706' : '#E3262B');
      @endphp
      <tr>
        <td class="left">
          <strong>{{ $e['name'] }}</strong>
          <span class="emp-code">{{ $e['code'] }} &bull; {{ $e['shift'] }}</span>
        </td>
        <td>{{ $e['days_worked'] }}</td>
        <td>
          <strong>{{ number_format($e['attendance_pct'], 1) }}%</strong>
          <div class="att-bar-track">
            <div class="att-bar-fill" style="width: {{ min(100, max(0, $e['attendance_pct'])) }}%; background-color: {{ $attColor }};"></div>
          </div>
        </td>
        <td>{{ format_hours_hm($e['regular_hours']) }}</td>
        <td style="{{ $e['overtime_hours'] > 0 ? 'color: #E3262B; font-weight: bold;' : '' }}">{{ format_hours_hm($e['overtime_hours']) }}</td>
        <td>{{ $e['night_days'] }}</td>
        <td>
          <strong>{{ format_hours_hm($e['working_hours']) }}</strong>
          @if(!empty($e['total_mismatch']))<span style="color: #E3262B; font-weight: bold;" title="Hours discrepancy flagged"> &#9888;</span>@endif
        </td>
        <td style="color: #D97706; font-weight: bold;">{{ $e['late_arrivals'] }}</td>
        <td style="color: #2563EB; font-weight: bold;">{{ $e['wfh_days'] }}</td>
        <td style="color: #0D9488; font-weight: bold;">{{ $e['leave_days'] }}</td>
      </tr>
      @empty
      <tr>
        <td colspan="10" style="text-align: center; color: #64748B; padding: 12px;">No active employees found for this filter.</td>
      </tr>
      @endforelse
      <tr class="total-row">
        <td class="left">Team Total ({{ $teamSize }} Employees)</td>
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
    <td class="hl-card hl-purple">
      <div class="hl-title">{{ $highlights['night']['title'] }}</div>
      <div class="hl-body">{{ $highlights['night']['body'] }}</div>
    </td>
  </tr>
</table>

<table class="footer">
  <tr>
    <td>INSCRIPT (PRIVATE) LIMITED &bull; Halloluwa, Kandy</td>
    <td style="text-align: right;">{{ $reportTitle }} &bull; Page 1 of 2</td>
  </tr>
</table>

<div class="page-break"></div>

<!-- ==================== PAGE 2: DETAILS ==================== -->
<div class="top-red-bar"></div>

<table class="header-table">
  <tr>
    <td style="vertical-align: middle;">
      @if($logoDataUri)
        <img src="{{ $logoDataUri }}" alt="INSCRIPT" style="height: 26px; width: auto; display: block;" />
      @else
        <span class="logo-tile">INSCRIPT</span>
      @endif
    </td>
    <td style="text-align: right; vertical-align: middle;">
      <span class="pill-dark">DETAILS &middot; PAGE 2 OF 2</span>
      <div class="gen-ts">Generated: {{ $generatedAt }}</div>
    </td>
  </tr>
</table>

<div class="page-title">Daily Log &amp; Hours</div>
<div class="page-sub">{{ $monthLabel }} &middot; Daily Attendance Heatmap, Employee Hours &amp; Attendance Mix</div>

<table class="section-head">
  <tr>
    <td class="section-title">Attendance Calendar ({{ $periodFormatted }})</td>
    <td class="section-sub">Future dates shown as &ldquo;-&rdquo;</td>
  </tr>
</table>

<div class="panel">
  <table class="cal-table">
    <thead>
      <tr>
        <th class="cal-name">Employee</th>
        @foreach($calendar['days'] as $d)
          <th style="{{ $d['is_weekend'] ? 'color: #E3262B;' : '' }}">
            <span style="display: block; font-weight: bold;">{{ $d['dow'] }}</span>
            <span style="display: block; font-weight: normal;">{{ $d['day'] }}</span>
          </th>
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
            {{ $cell['code'] }}@if(!empty($cell['is_late']))<span style="color: #E3262B;">*</span>@endif @if($cell['is_ot'])<span style="color: #E3262B;">&bull;</span>@endif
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
          <span class="leg-pill c-present">P Present</span>
          <span class="leg-pill c-wfh">W WFH</span>
          <span class="leg-pill c-late">L Late</span>
          <span class="leg-pill c-night">N Night</span>
          <span class="leg-pill c-leave">LV Leave</span>
          <span class="leg-pill c-absent">A Absent</span>
          <span class="leg-pill c-off">O Off</span>
          <span class="leg-pill c-holiday">H Holiday</span>
          <span class="leg-pill c-holiday-work">HW Holiday Work</span>
          <span class="leg-pill c-empty">- No Data</span>
        </td>
        <td style="padding: 0; text-align: right; white-space: nowrap; vertical-align: middle;">
          <span style="color: #E3262B; font-weight: bold;">&bull; Overtime</span>
          <span style="color: #E3262B; font-weight: bold; margin-left: 6px;">* Late Arrival</span>
        </td>
      </tr>
    </table>
  </div>
</div>

<div class="chart-card">
  <table style="width: 100%; border-collapse: collapse; margin-bottom: 6px;">
    <tr>
      <td style="font-size: 9.5px; font-weight: bold; color: #16181D;">Hours by Employee</td>
      <td style="text-align: right; font-size: 7.5px; color: #64748B;">
        <span style="display: inline-block; width: 8px; height: 8px; background-color: #16181D; border-radius: 2px; vertical-align: middle; margin-right: 3px;"></span><span style="vertical-align: middle; margin-right: 10px;">Regular</span>
        <span style="display: inline-block; width: 8px; height: 8px; background-color: #E3262B; border-radius: 2px; vertical-align: middle; margin-right: 3px;"></span><span style="vertical-align: middle;">Overtime</span>
      </td>
    </tr>
  </table>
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
            @if($regPct > 0)<span style="display: inline-block; width: {{ $regPct }}%; height: 10px; background-color: #16181D; vertical-align: top;"></span>@endif
            @if($otPct > 0)<span style="display: inline-block; width: {{ $otPct }}%; height: 10px; background-color: #E3262B; vertical-align: top;"></span>@endif
          </div>
        </td>
        <td class="bar-val">{{ format_hours_hm($e['working_hours']) }}</td>
      </tr>
    </table>
  @endforeach
</div>

@php
  $mixTotal = (int) ($attendanceMix['total'] ?? 0);
  $mixItems = $attendanceMix['items'] ?? [];
  $activeMixItems = array_values(array_filter($mixItems, fn ($item) => (int) ($item['count'] ?? 0) > 0));
  $mixChunks = array_chunk($mixItems, (int) max(1, ceil(count($mixItems) / 2)));
  $cx = 55;
  $cy = 55;
  $outerR = 46;
  $innerR = 29;
  $currentDeg = 0.0;
@endphp
<div class="chart-card">
  <table style="width: 100%; border-collapse: collapse; margin-bottom: 6px;">
    <tr>
      <td style="font-size: 9.5px; font-weight: bold; color: #16181D;">Team attendance mix</td>
      <td style="text-align: right; font-size: 7.5px; color: #64748B;">Logged days only (excludes off-days &amp; future dates)</td>
    </tr>
  </table>
  <table style="width: 100%; border-collapse: collapse;">
    <tr>
      <td style="width: 128px; vertical-align: middle; text-align: center; padding-right: 10px;">
        <svg width="110" height="110" viewBox="0 0 110 110" xmlns="http://www.w3.org/2000/svg">
          @if($mixTotal <= 0 || count($activeMixItems) === 0)
            <circle cx="{{ $cx }}" cy="{{ $cy }}" r="37.5" fill="none" stroke="#E2E8F0" stroke-width="17" />
          @elseif(count($activeMixItems) === 1)
            <circle cx="{{ $cx }}" cy="{{ $cy }}" r="37.5" fill="none" stroke="{{ $activeMixItems[0]['color'] }}" stroke-width="17" />
          @else
            @foreach($activeMixItems as $slice)
              @php
                $sliceDeg = ($slice['count'] / $mixTotal) * 360.0;
                $startRad = deg2rad($currentDeg - 90.0);
                $endDeg = $currentDeg + $sliceDeg;
                $endRad = deg2rad($endDeg - 90.0);
                $x1 = round($cx + $outerR * cos($startRad), 2);
                $y1 = round($cy + $outerR * sin($startRad), 2);
                $x2 = round($cx + $outerR * cos($endRad), 2);
                $y2 = round($cy + $outerR * sin($endRad), 2);
                $x3 = round($cx + $innerR * cos($endRad), 2);
                $y3 = round($cy + $innerR * sin($endRad), 2);
                $x4 = round($cx + $innerR * cos($startRad), 2);
                $y4 = round($cy + $innerR * sin($startRad), 2);
                $largeArc = $sliceDeg > 180.0 ? 1 : 0;
                $currentDeg = $endDeg;
              @endphp
              <path d="M {{ $x1 }} {{ $y1 }} A {{ $outerR }} {{ $outerR }} 0 {{ $largeArc }} 1 {{ $x2 }} {{ $y2 }} L {{ $x3 }} {{ $y3 }} A {{ $innerR }} {{ $innerR }} 0 {{ $largeArc }} 0 {{ $x4 }} {{ $y4 }} Z" fill="{{ $slice['color'] }}" stroke="#FFFFFF" stroke-width="1.2" />
            @endforeach
          @endif
          <text x="{{ $cx }}" y="52" text-anchor="middle" font-size="16" font-weight="bold" fill="#16181D">{{ $mixTotal }}</text>
          <text x="{{ $cx }}" y="64" text-anchor="middle" font-size="6.5" font-weight="bold" fill="#64748B">LOGGED DAYS</text>
        </svg>
      </td>
      <td style="vertical-align: middle;">
        <table style="width: 100%; border-collapse: collapse;">
          <tr>
            @foreach($mixChunks as $chunk)
              <td style="width: 50%; vertical-align: top; padding-right: 10px;">
                <table style="width: 100%; border-collapse: collapse;">
                  @foreach($chunk as $item)
                    <tr>
                      <td style="padding: 3.5px 0; border-bottom: 1px solid #F1F5F9; font-size: 8px; color: #334155;">
                        <span style="display: inline-block; width: 8px; height: 8px; background-color: {{ $item['color'] }}; border-radius: 2px; vertical-align: middle; margin-right: 5px;"></span><span style="vertical-align: middle;">{{ $item['label'] }}</span>
                      </td>
                      <td style="padding: 3.5px 0; border-bottom: 1px solid #F1F5F9; font-size: 8px; text-align: right; color: #16181D; font-weight: bold;">
                        {{ $item['count'] }} <span style="font-weight: normal; color: #64748B;">({{ number_format($item['pct'], 1) }}%)</span>
                      </td>
                    </tr>
                  @endforeach
                </table>
              </td>
            @endforeach
          </tr>
        </table>
      </td>
    </tr>
  </table>
</div>

<table class="footer">
  <tr>
    <td>INSCRIPT (PRIVATE) LIMITED &bull; Halloluwa, Kandy</td>
    <td style="text-align: right;">{{ $reportTitle }} &bull; Page 2 of 2</td>
  </tr>
</table>

</body>
</html>
