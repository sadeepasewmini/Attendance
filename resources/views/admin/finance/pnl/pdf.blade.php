<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Profit &amp; Loss Statement — {{ \Carbon\Carbon::createFromDate($statement->year, $statement->month, 1)->format('F Y') }}</title>
<style>
  @page {
    size: A4 portrait;
    margin: 11mm 12mm 13mm 12mm;
  }
  * {
    box-sizing: border-box;
  }
  body {
    margin: 0;
    padding: 0;
    font-family: "DejaVu Sans", sans-serif;
    font-size: 8.5px;
    line-height: 1.35;
    color: #1F2430;
    background-color: #FFFFFF;
  }
  table {
    width: 100%;
    border-collapse: collapse;
  }
  tr {
    page-break-inside: avoid;
  }
  thead {
    display: table-header-group;
  }
  .neg {
    color: #DC2626;
  }
  .num {
    text-align: right;
    white-space: nowrap;
  }

  /* Header Banner */
  .banner {
    background-color: #1F2430;
    border-bottom: 3.5px solid #E5262B;
    border-radius: 5px;
    padding: 10px 14px;
    margin-bottom: 8px;
  }
  .logo-box {
    display: inline-block;
    background-color: #FFFFFF;
    border-radius: 5px;
    padding: 4px 7px;
    margin-right: 10px;
    vertical-align: middle;
  }
  .banner-title {
    font-size: 15px;
    font-weight: bold;
    color: #FFFFFF;
    margin: 0;
    line-height: 1.2;
  }
  .banner-sub {
    font-size: 8.5px;
    color: #CBD5E1;
    margin-top: 2px;
  }

  /* Meta Bar */
  .meta-table {
    margin-bottom: 8px;
    background-color: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 4px;
  }
  .meta-table td {
    padding: 5px 8px;
    font-size: 8px;
    color: #475569;
    vertical-align: middle;
  }
  .badge {
    display: inline-block;
    padding: 2px 7px;
    border-radius: 999px;
    font-size: 7.5px;
    font-weight: bold;
    text-transform: uppercase;
  }
  .badge-finalized {
    background-color: #FEF3C7;
    color: #92400E;
    border: 1px solid #F59E0B;
  }
  .badge-draft {
    background-color: #DCFCE7;
    color: #166534;
    border: 1px solid #86EFAC;
  }

  /* Section Tables */
  .section-box {
    margin-bottom: 7px;
    border: 1px solid #CBD5E1;
    border-radius: 4px;
    overflow: hidden;
  }
  .section-head {
    background-color: #0F172A;
    color: #FFFFFF;
    font-size: 8px;
    font-weight: bold;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    padding: 4.5px 8px;
  }
  .line-table td {
    padding: 3.5px 8px;
    border-bottom: 1px solid #E2E8F0;
    vertical-align: top;
  }
  .line-note {
    display: block;
    font-size: 7px;
    color: #64748B;
    margin-top: 1px;
  }
  .total-row td {
    background-color: #F1F5F9;
    font-weight: bold;
    color: #0F172A;
    padding: 5px 8px;
    border-top: 1.5px solid #94A3B8;
    border-bottom: none;
  }
  .highlight-row td {
    background-color: #EFF6FF;
    font-weight: bold;
    font-size: 9px;
    color: #1E3A8A;
    padding: 6px 8px;
    border-top: 1.5px solid #3B82F6;
    border-bottom: 1.5px solid #3B82F6;
  }

  /* YTD Table */
  .ytd-th {
    background-color: #F1F5F9;
    color: #334155;
    font-size: 7.5px;
    font-weight: bold;
    text-transform: uppercase;
    padding: 4px 8px;
    border-bottom: 1px solid #CBD5E1;
    text-align: left;
  }

  /* Notes & Footer */
  .notes-box {
    background-color: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 4px;
    padding: 5px 8px;
    font-size: 7.8px;
    color: #475569;
    margin-bottom: 6px;
  }
  .footer {
    border-top: 1px solid #CBD5E1;
    padding-top: 4px;
    font-size: 7.2px;
    color: #64748B;
  }
</style>
</head>
<body>
@php
    $periodLabel = \Carbon\Carbon::createFromDate($statement->year, $statement->month, 1)->format('F Y');
    $tz = config('app.timezone', 'Asia/Colombo');
    $isLocked = $statement->isLocked();
    $incomeLines = $statement->lines->where('section', 'income');
    $expenseLines = $statement->lines->where('section', 'expense');
    $fmt = function (float|int|string|null $val) use ($decimals): string {
        $n = (float) ($val ?? 0);
        if ($n < 0) {
            return '('.number_format(abs($n), $decimals).')';
        }
        return number_format($n, $decimals);
    };
    $negClass = fn (float|int|string|null $val): string => ((float) ($val ?? 0)) < 0 ? 'neg' : '';
@endphp

<!-- Header Banner -->
<div class="banner">
  <table>
    <tr>
      @if(! empty($logoBase64))
        <td style="width: 1%; vertical-align: middle;">
          <div class="logo-box">
            <img src="{{ $logoBase64 }}" alt="INSCRIPT" style="height: 18px; width: auto; vertical-align: middle;">
          </div>
        </td>
      @endif
      <td style="vertical-align: middle;">
        <div class="banner-title">Profit &amp; Loss Statement</div>
        <div class="banner-sub">{{ \App\Models\Finance\FinanceSetting::get('tax_company_name', \App\Models\Setting::get('company_name', 'INSCRIPT (PVT) LTD')) }} | {{ $periodLabel }}</div>
      </td>
    </tr>
  </table>
</div>

<!-- Meta Row -->
<table class="meta-table">
  <tr>
    <td><strong>Period:</strong> {{ $periodLabel }}</td>
    <td><strong>Currency:</strong> {{ $currencyCode }}</td>
    <td style="text-align: right;">
      <span class="badge {{ $isLocked ? 'badge-finalized' : 'badge-draft' }}">
        {{ $isLocked ? 'Finalized (Locked)' : 'Draft' }}
      </span>
      @if($isLocked && $statement->finalized_at)
        <span style="margin-left: 6px; font-size: 7.3px; color: #475569;">
          Finalized {{ $statement->finalized_at->copy()->timezone($tz)->format('d M Y, h:i A') }}
          @if($statement->finalizer) by {{ $statement->finalizer->name }} @endif
        </span>
      @endif
    </td>
  </tr>
</table>

<!-- REVENUE / INCOME -->
<div class="section-box">
  <div class="section-head">Revenue / Income</div>
  <table class="line-table">
    <tbody>
      @forelse($incomeLines as $line)
        <tr>
          <td>
            <strong>{{ $line->label }}</strong>
            @if(! empty($line->note))
              <span class="line-note">{{ $line->note }}</span>
            @endif
          </td>
          <td class="num {{ $negClass($line->amount) }}" style="width: 28%;">
            {{ $currencyCode }} {{ $fmt($line->amount) }}
          </td>
        </tr>
      @empty
        <tr>
          <td colspan="2" style="color: #64748B;">No revenue entries recorded.</td>
        </tr>
      @endforelse
      <tr class="total-row">
        <td>TOTAL REVENUE</td>
        <td class="num {{ $negClass($statement->total_income) }}">
          {{ $currencyCode }} {{ $fmt($statement->total_income) }}
        </td>
      </tr>
    </tbody>
  </table>
</div>

<!-- OPERATING EXPENSES -->
<div class="section-box">
  <div class="section-head">Operating Expenses</div>
  <table class="line-table">
    <tbody>
      @forelse($expenseLines as $line)
        <tr>
          <td>
            <strong>{{ $line->label }}</strong>
            @if(! empty($line->note))
              <span class="line-note">{{ $line->note }}</span>
            @endif
          </td>
          <td class="num {{ $negClass($line->amount) }}" style="width: 28%;">
            {{ $currencyCode }} {{ $fmt($line->amount) }}
          </td>
        </tr>
      @empty
        <tr>
          <td colspan="2" style="color: #64748B;">No operating expenses recorded.</td>
        </tr>
      @endforelse
      <tr class="total-row">
        <td>TOTAL EXPENSES</td>
        <td class="num {{ $negClass($statement->total_expenses) }}">
          {{ $currencyCode }} {{ $fmt($statement->total_expenses) }}
        </td>
      </tr>
    </tbody>
  </table>
</div>

<!-- RESULT -->
<div class="section-box">
  <div class="section-head">Result</div>
  <table class="line-table">
    <tbody>
      <tr>
        <td><strong>Operating Profit / (Loss) Before Tax</strong></td>
        <td class="num {{ $negClass($statement->net_profit) }}" style="width: 28%; font-weight: bold;">
          {{ $currencyCode }} {{ $fmt($statement->net_profit) }}
        </td>
      </tr>
      <tr>
        <td>Operating Margin</td>
        <td class="num {{ $negClass($statement->operating_margin) }}">
          {{ $statement->operating_margin < 0 ? '('.number_format(abs((float) $statement->operating_margin), 2).'%)' : number_format((float) $statement->operating_margin, 2).'%' }}
        </td>
      </tr>
      <tr>
        <td>Tax Expense ({{ number_format((float) $statement->tax_rate_percent, 2) }}%)</td>
        <td class="num {{ $negClass($statement->tax_expense) }}">
          {{ $currencyCode }} {{ $fmt($statement->tax_expense) }}
        </td>
      </tr>
      <tr class="highlight-row">
        <td>NET EARNINGS AFTER TAX</td>
        <td class="num {{ $negClass($statement->net_earnings) }}">
          {{ $currencyCode }} {{ $fmt($statement->net_earnings) }}
        </td>
      </tr>
      <tr>
        <td><strong>Net Profit Margin</strong></td>
        <td class="num {{ $negClass($statement->net_profit_margin) }}" style="font-weight: bold;">
          {{ $statement->net_profit_margin < 0 ? '('.number_format(abs((float) $statement->net_profit_margin), 2).'%)' : number_format((float) $statement->net_profit_margin, 2).'%' }}
        </td>
      </tr>
    </tbody>
  </table>
</div>

<!-- YEAR TO DATE -->
<div class="section-box">
  <div class="section-head">Year to Date ({{ $ytd['fy_label'] ?? 'Financial Year' }} &bull; {{ $ytd['period_description'] ?? '' }})</div>
  <table class="line-table">
    <thead>
      <tr>
        <th class="ytd-th">Metric</th>
        <th class="ytd-th num" style="width: 28%;">This Month ({{ $currencyCode }})</th>
        <th class="ytd-th num" style="width: 28%;">YTD ({{ $currencyCode }})</th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td>Total Revenue</td>
        <td class="num {{ $negClass($statement->total_income) }}">{{ $fmt($statement->total_income) }}</td>
        <td class="num {{ $negClass($ytd['ytd_income'] ?? 0) }}">{{ $fmt($ytd['ytd_income'] ?? 0) }}</td>
      </tr>
      <tr>
        <td>Total Operating Expenses</td>
        <td class="num {{ $negClass($statement->total_expenses) }}">{{ $fmt($statement->total_expenses) }}</td>
        <td class="num {{ $negClass($ytd['ytd_expenses'] ?? 0) }}">{{ $fmt($ytd['ytd_expenses'] ?? 0) }}</td>
      </tr>
      <tr>
        <td><strong>Operating Profit / (Loss) Before Tax</strong></td>
        <td class="num {{ $negClass($statement->net_profit) }}" style="font-weight: bold;">{{ $fmt($statement->net_profit) }}</td>
        <td class="num {{ $negClass($ytd['ytd_net_profit'] ?? 0) }}" style="font-weight: bold;">{{ $fmt($ytd['ytd_net_profit'] ?? 0) }}</td>
      </tr>
      <tr>
        <td>Tax Expense</td>
        <td class="num {{ $negClass($statement->tax_expense) }}">{{ $fmt($statement->tax_expense) }}</td>
        <td class="num {{ $negClass($ytd['ytd_tax'] ?? 0) }}">{{ $fmt($ytd['ytd_tax'] ?? 0) }}</td>
      </tr>
      <tr class="total-row">
        <td>Net Earnings After Tax</td>
        <td class="num {{ $negClass($statement->net_earnings) }}">{{ $fmt($statement->net_earnings) }}</td>
        <td class="num {{ $negClass($ytd['ytd_net_earnings'] ?? 0) }}">{{ $fmt($ytd['ytd_net_earnings'] ?? 0) }}</td>
      </tr>
    </tbody>
  </table>
</div>

@if(! empty($statement->notes))
  <div class="notes-box">
    <strong>Statement Notes:</strong> {{ $statement->notes }}
  </div>
@endif

<table class="footer">
  <tr>
    <td>{{ \App\Models\Finance\FinanceSetting::get('tax_company_name', \App\Models\Setting::get('company_name', 'INSCRIPT (PVT) LTD')) }} &bull; Confidential Financial Statement</td>
    <td style="text-align: right;">Generated: {{ $generatedAt }} ({{ $tz }})</td>
  </tr>
</table>
</body>
</html>
