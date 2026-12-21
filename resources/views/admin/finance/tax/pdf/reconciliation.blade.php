<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>INSCRIPT Corporate Tax Reconciliation - Y/A {{ $workspace['tax_year'] }}</title>
<style>
  @page { size: A4 portrait; margin: 14mm; }
  body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10px; color: #16181D; margin: 0; padding: {{ $isPdf ? '0' : '24px' }}; background: #FFFFFF; }
  .top-bar { height: 4px; background: #E3262B; margin-bottom: 12px; }
  .hdr { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
  .hdr td { vertical-align: middle; }
  h1 { font-size: 17px; margin: 0 0 3px 0; color: #16181D; }
  .sub { font-size: 10px; color: #475569; margin: 0 0 12px 0; }
  .box { background: #F8FAFC; border: 1px solid #CBD5E1; border-radius: 4px; padding: 10px 12px; margin-bottom: 14px; }
  table.rec { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
  table.rec th { background: #16181D; color: #FFFFFF; text-align: left; padding: 7px 8px; font-size: 9px; text-transform: uppercase; }
  table.rec td { padding: 6px 8px; border-bottom: 1px solid #E2E8F0; vertical-align: top; }
  table.rec tr.sub-row td { background: #F1F5F9; font-weight: bold; }
  table.rec tr.total-row td { background: #16181D; color: #FFFFFF; font-weight: bold; }
  .num { text-align: right; font-family: DejaVu Sans Mono, monospace; white-space: nowrap; }
  .sec-title { font-size: 11px; font-weight: bold; text-transform: uppercase; color: #16181D; margin: 14px 0 6px 0; border-bottom: 1.5px solid #E3262B; padding-bottom: 3px; }
  .print-btn { background: #E3262B; color: #FFFFFF; border: none; padding: 7px 14px; border-radius: 4px; font-weight: bold; cursor: pointer; font-size: 11px; }
  @media print { .no-print { display: none; } body { padding: 0; } }
</style>
</head>
<body>
@php
    $rec = $workspace['reconciliation'];
    $act11 = $workspace['act11_schedule'];
    $logoSvgPath = public_path('images/inscript-logo.svg');
    $logoDataUri = is_file($logoSvgPath) ? 'data:image/svg+xml;base64,' . base64_encode(file_get_contents($logoSvgPath)) : null;
@endphp

@if(! $isPdf)
  <div class="no-print" style="text-align: right; margin-bottom: 12px;">
    <button type="button" class="print-btn" onclick="window.print()">Print Reconciliation</button>
  </div>
@endif

<div class="top-bar"></div>
<table class="hdr">
  <tr>
    <td>
      @if($logoDataUri)
        <img src="{{ $logoDataUri }}" alt="INSCRIPT" style="height: 24px; width: auto;" />
      @else
        <strong>INSCRIPT (PRIVATE) LIMITED</strong>
      @endif
    </td>
    <td style="text-align: right; font-size: 9px; color: #64748B;">
      Y/A {{ $workspace['tax_year'] }} ({{ $workspace['range']['description'] }})<br>
      Generated: {{ $generatedAt }}
    </td>
  </tr>
</table>

<h1>Corporate Income Tax Reconciliation (Section 7 Format)</h1>
<p class="sub">INSCRIPT (PVT) LTD &middot; Inland Revenue Act, No. 24 of 2017 (as amended) &amp; Amendment Act No. 11 of 2026</p>

<table class="rec">
  <thead>
    <tr>
      <th style="width: 44%;">Tax Computation Line</th>
      <th style="width: 34%;">Required Treatment &amp; Legal Basis</th>
      <th style="width: 22%; text-align: right;">Amount (LKR)</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td><strong>Accounting profit before tax</strong></td>
      <td>12-month combined P&amp;L (1 April – 31 March)</td>
      <td class="num"><strong>{{ number_format($rec['accounting_profit_before_tax'], 2) }}</strong></td>
    </tr>
    <tr>
      <td>Add: non-deductible expenses</td>
      <td>Capital/private/disallowed items &amp; book depreciation add-back ({{ number_format($rec['book_depreciation_add_back'], 2) }}) — Sec. 10, 11, 16</td>
      <td class="num">+ {{ number_format($rec['non_deductible_expenses'], 2) }}</td>
    </tr>
    <tr>
      <td>Less: allowable deductions</td>
      <td>Qualifying business expenses &amp; exempt income — Sec. 11, 12, 15, 15A</td>
      <td class="num">- {{ number_format($rec['allowable_deductions'], 2) }}</td>
    </tr>
    <tr>
      <td>Capital allowances</td>
      <td>Tax capital allowances on Fixed Asset Register — Sec. 16 &amp; Fourth Schedule</td>
      <td class="num">- {{ number_format($rec['capital_allowances'], 2) }}</td>
    </tr>
    <tr>
      <td>Revenue timing adjustments</td>
      <td>Taxable income (Sec. 21 &amp; 23) vs Accounting revenue (SLFRS 15)</td>
      <td class="num">{{ $rec['revenue_timing_adjustment'] >= 0 ? '+ ' : '- ' }}{{ number_format(abs($rec['revenue_timing_adjustment']), 2) }}</td>
    </tr>
    <tr class="sub-row">
      <td>Adjusted profit before eligible losses</td>
      <td>Subtotal before Section 19 loss relief</td>
      <td class="num">{{ number_format($rec['profit_before_losses'], 2) }}</td>
    </tr>
    <tr>
      <td>Eligible losses</td>
      <td>Unrelieved losses within 6 years &amp; reduced-rate ring-fencing — Sec. 19(1), 19(3)</td>
      <td class="num">- {{ number_format($rec['eligible_losses_applied'], 2) }}</td>
    </tr>
    <tr class="sub-row">
      <td>Taxable income — 15% Qualifying Service Exports</td>
      <td>IRD Tax Chart {{ $workspace['tax_year'] }} (utilised outside SL, FX remitted via SL bank)</td>
      <td class="num">{{ number_format($rec['export_15_taxable_income'], 2) }}</td>
    </tr>
    <tr class="sub-row">
      <td>Taxable income — Standard Rate ({{ number_format($rec['standard_rate_percent'], 2) }}%)</td>
      <td>Other business &amp; non-qualifying foreign income</td>
      <td class="num">{{ number_format($rec['standard_30_taxable_income'], 2) }}</td>
    </tr>
    <tr>
      <td><strong>Gross income tax</strong></td>
      <td>15% ({{ number_format($rec['tax_at_15'], 2) }}) + {{ number_format($rec['standard_rate_percent'], 0) }}% ({{ number_format($rec['tax_at_30'], 2) }})</td>
      <td class="num"><strong>{{ number_format($rec['gross_income_tax'], 2) }}</strong></td>
    </tr>
    <tr>
      <td>Less: tax credits/payments</td>
      <td>Verified instalments, WHT &amp; AIT certificates</td>
      <td class="num">- {{ number_format($rec['tax_credits_and_payments'], 2) }}</td>
    </tr>
    <tr class="total-row">
      <td>Net tax {{ $rec['is_refundable'] ? 'refundable' : 'payable' }}</td>
      <td>Balance due date: {{ $rec['final_payment_due_date'] }} (check IRD interest/penalty if overdue)</td>
      <td class="num">{{ number_format(abs($rec['net_tax_payable_or_refundable']), 2) }}</td>
    </tr>
  </tbody>
</table>

<div class="box">
  <strong>Amendment Act No. 11 of 2026 (Certified 3 June 2026) — Instalment Note:</strong><br>
  For Y/A 2025/26, the pre-Act 11 instalment/SET rules applied. Effective Y/A 2026/27 onwards, Statement of Estimated Tax (SET) is discontinued and quarterly instalments (15 Aug, 15 Nov, 15 Feb, 15 May) use <code>(A - C) / B</code> under amended Section 90(3), where <strong>A = Gross Income Tax of preceding Y/A ({{ number_format($act11['next_year_component_a'], 2) }} LKR from Y/A {{ $workspace['tax_year'] }})</strong>.
</div>

<div class="sec-title">Section 8 Records Checklist Status</div>
<table class="rec">
  <thead>
    <tr>
      <th style="width: 65%;">Required Document / Schedule</th>
      <th style="width: 15%;">Status</th>
      <th style="width: 20%;">Evidence Ref</th>
    </tr>
  </thead>
  <tbody>
    @foreach($workspace['checklist'] as $item)
      <tr>
        <td>{{ $item->title }}</td>
        <td><strong>{{ strtoupper($item->status) }}</strong></td>
        <td>{{ $item->evidence_reference ?: '—' }}</td>
      </tr>
    @endforeach
  </tbody>
</table>
</body>
</html>
