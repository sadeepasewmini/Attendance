<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Monthly Work Summary &mdash; {{ $monthLabel }}</title>
<style>
  @page {
    size: A4 landscape;
    margin: 9mm 10mm 13mm 10mm;
  }
  * {
    box-sizing: border-box;
  }
  body {
    margin: 0;
    padding: 0;
    font-family: "DejaVu Sans", Helvetica, Arial, sans-serif;
    font-size: 8px;
    color: #1F2430;
    background: #FFFFFF;
    line-height: 1.3;
  }

  /* Running footer on every page using CSS counter */
  .page-footer {
    position: fixed;
    left: 0;
    right: 0;
    bottom: -8mm;
    height: 6mm;
    border-top: 1px solid #E2E8F0;
    padding-top: 2px;
    font-size: 7px;
    color: #64748B;
  }
  .page-footer-table {
    width: 100%;
    border-collapse: collapse;
  }
  .page-number:after {
    content: "Page " counter(page);
  }

  /* 1. Header Banner */
  .banner {
    background-color: #1F2430;
    color: #FFFFFF;
    border-radius: 7px;
    padding: 10px 14px;
    border-bottom: 3px solid #E5262B;
    margin-bottom: 8px;
  }
  .banner-table {
    width: 100%;
    border-collapse: collapse;
  }
  .logo-box {
    display: inline-block;
    background-color: #FFFFFF;
    border-radius: 5px;
    padding: 4px 8px;
    margin-right: 10px;
  }
  .eyebrow {
    font-size: 7px;
    font-weight: bold;
    letter-spacing: 0.8px;
    text-transform: uppercase;
    color: #FCA5A5;
    margin-bottom: 2px;
  }
  .banner-title {
    font-size: 15px;
    font-weight: bold;
    color: #FFFFFF;
    margin: 0;
  }
  .banner-sub {
    font-size: 8px;
    color: #CBD5E1;
    margin-top: 2px;
  }
  .pill-automated {
    display: inline-block;
    background-color: #E5262B;
    color: #FFFFFF;
    font-size: 7px;
    font-weight: bold;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    padding: 3px 9px;
    border-radius: 99px;
  }
  .generated-at {
    font-size: 7px;
    color: #94A3B8;
    margin-top: 4px;
  }

  /* 2. Six Headline KPI Cards */
  .kpi-row {
    width: 100%;
    border-collapse: separate;
    border-spacing: 5px 0;
    margin: 0 -5px 7px -5px;
  }
  .kpi-cell {
    width: 16.666%;
    vertical-align: top;
    padding: 0;
  }
  .kpi-card {
    background-color: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-top: 3px solid #1F2430;
    border-radius: 6px;
    padding: 6px 8px;
  }
  .kpi-emerald { border-top-color: #16A34A; }
  .kpi-red { border-top-color: #E5262B; }
  .kpi-slate { border-top-color: #1F2430; }
  .kpi-purple { border-top-color: #7C3AED; }
  .kpi-cyan { border-top-color: #0891B2; }
  .kpi-amber { border-top-color: #D97706; }

  .kpi-label {
    font-size: 6.5px;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    color: #64748B;
    font-weight: bold;
    margin-bottom: 2px;
  }
  .kpi-value {
    font-size: 12.5px;
    font-weight: bold;
    color: #1F2430;
  }
  .kpi-sub {
    font-size: 6.8px;
    color: #64748B;
    margin-top: 1px;
  }

  /* 3. Period Facts Strip */
  .facts-strip {
    background-color: #F1F5F9;
    border: 1px solid #E2E8F0;
    border-radius: 5px;
    padding: 5px 10px;
    margin-bottom: 8px;
  }
  .facts-table {
    width: 100%;
    border-collapse: collapse;
  }
  .facts-item {
    font-size: 7.5px;
    color: #475569;
    text-align: center;
    border-right: 1px solid #CBD5E1;
    padding: 0 6px;
  }
  .facts-item.last {
    border-right: none;
  }
  .facts-item strong {
    color: #1F2430;
  }

  /* 4. Employee Table */
  .panel {
    border: 1px solid #E2E8F0;
    border-radius: 6px;
    background-color: #FFFFFF;
    margin-bottom: 8px;
  }
  .data-table {
    width: 100%;
    border-collapse: collapse;
  }
  .data-table thead {
    display: table-header-group;
  }
  .data-table tr {
    page-break-inside: avoid;
  }
  .data-table th.group-head {
    background-color: #E2E8F0;
    color: #1F2430;
    font-size: 6.8px;
    font-weight: bold;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    text-align: center;
    padding: 4px 5px;
    border-bottom: 1px solid #CBD5E1;
    border-right: 1px solid #CBD5E1;
  }
  .data-table th.group-head.last {
    border-right: none;
  }
  .data-table th.col-head {
    background-color: #F8FAFC;
    color: #475569;
    font-size: 6.5px;
    text-transform: uppercase;
    font-weight: bold;
    padding: 4px 5px;
    border-bottom: 1px solid #CBD5E1;
    text-align: right;
  }
  .data-table th.left,
  .data-table td.left {
    text-align: left;
  }
  .data-table th.center,
  .data-table td.center {
    text-align: center;
  }
  .data-table td {
    padding: 4.5px 5px;
    border-bottom: 1px solid #F1F5F9;
    text-align: right;
    font-size: 7.5px;
    color: #1F2430;
    vertical-align: middle;
  }
  .data-table tbody tr.alt {
    background-color: #FAFAFC;
  }
  .col-combined {
    background-color: #FEF2F2;
    font-weight: bold;
    color: #991B1B;
  }
  .data-table tr.total-row td {
    background-color: #1F2430;
    color: #FFFFFF;
    font-weight: bold;
    border-bottom: none;
    padding: 5.5px 5px;
  }
  .data-table tr.total-row td.col-combined {
    background-color: #E5262B;
    color: #FFFFFF;
  }
  .emp-name {
    font-weight: bold;
    color: #1F2430;
  }
  .emp-meta {
    font-size: 6.5px;
    color: #64748B;
    display: block;
  }
  .dash {
    color: #CBD5E1;
  }
  .badge {
    display: inline-block;
    padding: 1px 5px;
    border-radius: 99px;
    font-size: 6.8px;
    font-weight: bold;
  }
  .badge-leave {
    background-color: #CFFAFE;
    color: #0E7490;
    border: 1px solid #A5F3FC;
  }
  .badge-late {
    background-color: #FEF3C7;
    color: #92400E;
    border: 1px solid #FDE68A;
  }
  .badge-empty {
    background-color: #F1F5F9;
    color: #64748B;
    border: 1px solid #CBD5E1;
    padding: 2px 8px;
  }
  .prog-track {
    width: 34px;
    height: 4px;
    background-color: #E2E8F0;
    border-radius: 2px;
    margin-left: auto;
    margin-top: 2px;
  }
  .prog-fill {
    height: 4px;
    border-radius: 2px;
  }

  /* 5. Four Highlight Cards */
  .hl-row {
    width: 100%;
    border-collapse: separate;
    border-spacing: 5px 0;
    margin: 0 -5px 6px -5px;
    page-break-inside: avoid;
  }
  .hl-cell {
    width: 25%;
    vertical-align: top;
    padding: 0;
  }
  .hl-card {
    background-color: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-left: 3px solid #1F2430;
    border-radius: 5px;
    padding: 6px 8px;
  }
  .hl-green { border-left-color: #16A34A; }
  .hl-purple { border-left-color: #7C3AED; }
  .hl-amber { border-left-color: #D97706; }
  .hl-cyan { border-left-color: #0891B2; }
  .hl-title {
    font-size: 6.8px;
    font-weight: bold;
    text-transform: uppercase;
    color: #475569;
    margin-bottom: 2px;
  }
  .hl-body {
    font-size: 7.5px;
    font-weight: bold;
    color: #1F2430;
  }

  /* 6. Short Notes Line */
  .notes-line {
    font-size: 6.8px;
    color: #64748B;
    background-color: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 4px;
    padding: 4px 8px;
  }
</style>
</head>
<body>
@php
    $summaryCollection = collect($summary ?? []);
    $empCount = (int) ($total_workforce ?? $summaryCollection->count());
    $expectedAll = (float) ($total_workforce_expected_hours ?? 0);
    $regularAll = (float) ($total_regular_office_hours_all ?? 0);
    $otAll = (float) ($total_overtime_all ?? 0);
    $remoteAll = (float) ($total_approved_remote_hours_all ?? 0);
    $offDayHoursAll = (float) ($total_off_day_hours_all ?? 0);
    $combinedAll = (float) ($grand_total_hours_all ?? 0);
    $leaveAll = (int) ($total_leave_days_all ?? 0);
    $lateAll = (int) ($total_late_days_all ?? 0);
    $nightDaysAll = (int) ($total_night_days_all ?? 0);
    $daysWorkedAll = (int) ($total_days_worked_all ?? 0);
    $offDaysWorkedAll = (int) ($total_off_days_worked_all ?? 0);

    $teamAttPct = $expectedAll > 0
        ? min(100.0, round(($regularAll / $expectedAll) * 100, 1))
        : 0.0;

    $perEmpExpected = $empCount > 0
        ? ($expectedAll / $empCount)
        : (($working_days ?? 0) * 8);

    $nonHolWknd = $non_holiday_weekends ?? max(0, ($weekend_days ?? 0) - ($weekend_holidays ?? 0));
    $calDays = $total_calendar_days ?? (($working_days ?? 0) + ($weekend_days ?? 0) + ($holiday_weekdays ?? 0));

    // Compute 4 Highlight Cards cleanly
    $withAtt = $summaryCollection->filter(fn ($r) => (float) ($r['attendance_percentage'] ?? 0) > 0);
    $topAttVal = $withAtt->max(fn ($r) => min(100.0, (float) ($r['attendance_percentage'] ?? 0)));
    $topAttRow = $withAtt->sortByDesc(fn ($r) => (float) ($r['attendance_percentage'] ?? 0))->first();
    $hlHighestAtt = $topAttRow
        ? $topAttRow['employee']->full_name.' ('.number_format(min(100.0, (float) $topAttVal), 1).'%)'
        : 'None';

    $topOtRow = $summaryCollection->filter(fn ($r) => (float) ($r['total_overtime'] ?? 0) > 0)
        ->sortByDesc(fn ($r) => (float) ($r['total_overtime'] ?? 0))
        ->first();
    $hlMostOt = $topOtRow
        ? $topOtRow['employee']->full_name.' ('.format_hours_hm($topOtRow['total_overtime']).')'
        : 'None';

    $topLateRow = $summaryCollection->filter(fn ($r) => (int) ($r['days_late'] ?? 0) > 0)
        ->sortByDesc(fn ($r) => (int) ($r['days_late'] ?? 0))
        ->first();
    $hlMostLate = $topLateRow
        ? $topLateRow['employee']->full_name.' ('.(int) $topLateRow['days_late'].'d)'
        : 'None';

    $topLeaveRow = $summaryCollection->filter(fn ($r) => (int) ($r['days_leave'] ?? 0) > 0)
        ->sortByDesc(fn ($r) => (int) ($r['days_leave'] ?? 0))
        ->first();
    $hlMostLeave = $topLeaveRow
        ? $topLeaveRow['employee']->full_name.' ('.(int) $topLeaveRow['days_leave'].'d)'
        : 'None';
@endphp

<!-- 7. Running Footer on Every Page -->
<div class="page-footer">
  <table class="page-footer-table">
    <tr>
      <td>INSCRIPT (PRIVATE) LIMITED &bull; Monthly Work Summary ({{ $monthLabel }})</td>
      <td style="text-align: right;"><span class="page-number"></span></td>
    </tr>
  </table>
</div>

<!-- 1. Header Banner -->
<div class="banner">
  <table class="banner-table">
    <tr>
      <td style="width: 1%; vertical-align: middle;">
        @if(! empty($logoBase64))
          <div class="logo-box">
            <img src="{{ $logoBase64 }}" alt="INSCRIPT" style="height: 20px; width: auto; vertical-align: middle;">
          </div>
        @endif
      </td>
      <td style="vertical-align: middle;">
        <div class="eyebrow">INSCRIPT (PRIVATE) LIMITED &bull; Workforce Operations</div>
        <div class="banner-title">Monthly Work Summary</div>
        @php
          $showBothPeriod = ! empty($periodFormatted)
              && ! str_contains((string) $monthLabel, '-')
              && ! str_contains((string) $monthLabel, '–')
              && ! str_contains((string) $monthLabel, '—');
        @endphp
        <div class="banner-sub">{{ $showBothPeriod ? "{$monthLabel} • {$periodFormatted}" : ($periodFormatted ?: $monthLabel) }}</div>
      </td>
      <td style="text-align: right; vertical-align: middle;">
        <span class="pill-automated">Automated Report</span>
        <div class="generated-at">Generated: {{ $generatedAt }}</div>
      </td>
    </tr>
  </table>
</div>

<!-- 2. Six Headline KPI Cards -->
<table class="kpi-row">
  <tr>
    <td class="kpi-cell">
      <div class="kpi-card kpi-emerald">
        <div class="kpi-label">Team Attendance</div>
        <div class="kpi-value">{{ number_format($teamAttPct, 1) }}%</div>
        <div class="kpi-sub">Regular vs expected hrs</div>
      </div>
    </td>
    <td class="kpi-cell">
      <div class="kpi-card kpi-red">
        <div class="kpi-label">Total Hours</div>
        <div class="kpi-value">{{ format_hours_hm($combinedAll) }}</div>
        <div class="kpi-sub">Combined productive</div>
      </div>
    </td>
    <td class="kpi-cell">
      <div class="kpi-card kpi-slate">
        <div class="kpi-label">Regular Hours</div>
        <div class="kpi-value">{{ format_hours_hm($regularAll) }}</div>
        <div class="kpi-sub">Scheduled office time</div>
      </div>
    </td>
    <td class="kpi-cell">
      <div class="kpi-card kpi-purple">
        <div class="kpi-label">Overtime</div>
        <div class="kpi-value">{{ format_hours_hm($otAll) }}</div>
        <div class="kpi-sub">Approved OT logged</div>
      </div>
    </td>
    <td class="kpi-cell">
      <div class="kpi-card kpi-cyan">
        <div class="kpi-label">Leave Days</div>
        <div class="kpi-value">{{ $leaveAll }}</div>
        <div class="kpi-sub">Approved leave days</div>
      </div>
    </td>
    <td class="kpi-cell">
      <div class="kpi-card kpi-amber">
        <div class="kpi-label">Late Arrivals</div>
        <div class="kpi-value">{{ $lateAll }}</div>
        <div class="kpi-sub">Total late check-ins</div>
      </div>
    </td>
  </tr>
</table>

<!-- 3. Slim Period Facts Strip -->
<div class="facts-strip">
  <table class="facts-table">
    <tr>
      <td class="facts-item">Employees: <strong>{{ $empCount }}</strong></td>
      <td class="facts-item">Working / Calendar: <strong>{{ $working_days ?? 0 }} / {{ $calDays }} days</strong></td>
      <td class="facts-item">Expected / Emp: <strong>{{ format_hours_hm($perEmpExpected) }}</strong></td>
      <td class="facts-item">Off-Days: <strong>{{ $nonHolWknd }}</strong> (non-holiday wknd)</td>
      <td class="facts-item last">Holidays: <strong>{{ $total_holidays ?? 0 }}</strong> ({{ $holiday_weekdays ?? 0 }} wkday / {{ $weekend_holidays ?? 0 }} wknd)</td>
    </tr>
  </table>
</div>

<!-- 4. Employee Table with Grouped Column Headers -->
<div class="panel">
  <table class="data-table">
    <thead>
      <tr>
        <th class="group-head left" rowspan="2" style="width: 18%;">Employee</th>
        <th class="group-head" colspan="3">Work Time</th>
        <th class="group-head" colspan="4">Special Work</th>
        <th class="group-head" colspan="1">Total</th>
        <th class="group-head last" colspan="3">Attendance</th>
      </tr>
      <tr>
        <th class="col-head">Days</th>
        <th class="col-head">Regular Hrs</th>
        <th class="col-head">OT Hrs</th>
        <th class="col-head">Night Days</th>
        <th class="col-head">Remote Hrs</th>
        <th class="col-head">Off-Day Work</th>
        <th class="col-head">Off-Day Hrs</th>
        <th class="col-head col-combined">Combined Hrs</th>
        <th class="col-head center">Leave</th>
        <th class="col-head center">Late</th>
        <th class="col-head">Att. %</th>
      </tr>
    </thead>
    <tbody>
      @forelse($summaryCollection as $idx => $row)
        @php
          $daysWorked = (int) ($row['days_worked'] ?? 0);
          $regHrs = (float) ($row['regular_office_hours'] ?? 0);
          $otHrs = (float) ($row['total_overtime'] ?? 0);
          $nightDays = (int) ($row['night_days'] ?? 0);
          $remoteHrs = (float) ($row['remote_work_hours'] ?? 0);
          $ahrHrs = (float) ($row['ahr_hours'] ?? 0);
          $offDaysWorked = (int) ($row['off_days_worked'] ?? 0);
          $offDayHrs = (float) ($row['off_day_hours'] ?? 0);
          $combinedHrs = (float) ($row['combined_total_hours'] ?? 0);
          $leaveDays = (int) ($row['days_leave'] ?? 0);
          $lateDays = (int) ($row['days_late'] ?? 0);
          $attPct = min(100.0, (float) ($row['attendance_percentage'] ?? 0));

          $hasActivity = $daysWorked > 0
              || $regHrs > 0
              || $otHrs > 0
              || $nightDays > 0
              || $remoteHrs > 0
              || $ahrHrs > 0
              || $offDaysWorked > 0
              || $offDayHrs > 0
              || $combinedHrs > 0
              || $leaveDays > 0
              || $lateDays > 0;

          $progColor = $attPct >= 90 ? '#16A34A' : ($attPct >= 75 ? '#D97706' : '#E5262B');
        @endphp
        <tr class="{{ $idx % 2 === 1 ? 'alt' : '' }}">
          <td class="left">
            <span class="emp-name">{{ $row['employee']->full_name }}</span>
            <span class="emp-meta">{{ $row['employee']->employee_id }} &bull; {{ $row['shift_name'] }}</span>
          </td>
          @if(! $hasActivity)
            <td colspan="11" class="center">
              <span class="badge badge-empty">No attendance recorded</span>
            </td>
          @else
            <td>{!! $daysWorked > 0 ? $daysWorked : '<span class="dash">&mdash;</span>' !!}</td>
            <td>{!! $regHrs > 0 ? format_hours_hm($regHrs) : '<span class="dash">&mdash;</span>' !!}</td>
            <td>{!! $otHrs > 0 ? format_hours_hm($otHrs) : '<span class="dash">&mdash;</span>' !!}</td>
            <td>{!! $nightDays > 0 ? $nightDays : '<span class="dash">&mdash;</span>' !!}</td>
            <td>{!! $remoteHrs > 0 ? format_hours_hm($remoteHrs) : '<span class="dash">&mdash;</span>' !!}@if($ahrHrs > 0)<br><span style="font-size: 8px; color: #0F766E;">AHR: +{{ format_hours_hm($ahrHrs) }}</span>@endif</td>
            <td>{!! $offDaysWorked > 0 ? $offDaysWorked.'d' : '<span class="dash">&mdash;</span>' !!}</td>
            <td>{!! $offDayHrs > 0 ? format_hours_hm($offDayHrs) : '<span class="dash">&mdash;</span>' !!}</td>
            <td class="col-combined">{!! $combinedHrs > 0 ? format_hours_hm($combinedHrs) : '<span class="dash">&mdash;</span>' !!}</td>
            <td class="center">
              @if($leaveDays > 0)
                <span class="badge badge-leave">{{ $leaveDays }}</span>
              @else
                <span class="dash">&mdash;</span>
              @endif
            </td>
            <td class="center">
              @if($lateDays > 0)
                <span class="badge badge-late">{{ $lateDays }}</span>
              @else
                <span class="dash">&mdash;</span>
              @endif
            </td>
            <td>
              <strong>{{ number_format($attPct, 1) }}%</strong>
              <div class="prog-track">
                <div class="prog-fill" style="width: {{ $attPct }}%; background-color: {{ $progColor }};"></div>
              </div>
            </td>
          @endif
        </tr>
      @empty
        <tr>
          <td colspan="12" class="center" style="padding: 14px; color: #64748B;">
            No active employees found for this reporting period.
          </td>
        </tr>
      @endforelse

      @if($summaryCollection->isNotEmpty())
        <tr class="total-row">
          <td class="left">TEAM TOTAL ({{ $empCount }} Employees)</td>
          <td>{{ $daysWorkedAll }}</td>
          <td>{{ format_hours_hm($regularAll) }}</td>
          <td>{{ format_hours_hm($otAll) }}</td>
          <td>{{ $nightDaysAll }}</td>
          <td>{{ format_hours_hm($remoteAll) }}</td>
          <td>{{ $offDaysWorkedAll }}d</td>
          <td>{{ format_hours_hm($offDayHoursAll) }}</td>
          <td class="col-combined">{{ format_hours_hm($combinedAll) }}</td>
          <td class="center">{{ $leaveAll }}</td>
          <td class="center">{{ $lateAll }}</td>
          <td>{{ number_format($teamAttPct, 1) }}%</td>
        </tr>
      @endif
    </tbody>
  </table>
</div>

<!-- 5. Four Highlight Cards -->
<table class="hl-row">
  <tr>
    <td class="hl-cell">
      <div class="hl-card hl-green">
        <div class="hl-title">Highest Attendance</div>
        <div class="hl-body">{{ $hlHighestAtt }}</div>
      </div>
    </td>
    <td class="hl-cell">
      <div class="hl-card hl-purple">
        <div class="hl-title">Most Overtime</div>
        <div class="hl-body">{{ $hlMostOt }}</div>
      </div>
    </td>
    <td class="hl-cell">
      <div class="hl-card hl-amber">
        <div class="hl-title">Most Late Arrivals</div>
        <div class="hl-body">{{ $hlMostLate }}</div>
      </div>
    </td>
    <td class="hl-cell">
      <div class="hl-card hl-cyan">
        <div class="hl-title">Most Leave</div>
        <div class="hl-body">{{ $hlMostLeave }}</div>
      </div>
    </td>
  </tr>
</table>

<!-- 6. Short Notes Line -->
<div class="notes-line">
  <strong>Notes:</strong> &mdash; indicates zero / none recorded.
  <strong>Off-Days</strong> counts non-holiday weekend dates; holidays are listed separately.
  <strong>Combined Hrs</strong> = Regular + OT + Remote + Off-Day Hrs (Night shifts are tracked in days).
  <strong>Att. %</strong> = Regular Hrs &divide; Expected Hrs (capped at 100%).
</div>

</body>
</html>
