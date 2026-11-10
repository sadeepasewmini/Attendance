<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>P&L Statement - {{ $statement->reporting_month }} | Inscript (Pvt) Ltd</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Inter', -apple-system, sans-serif;
            color: #0f172a;
            background: #ffffff;
            margin: 0;
            padding: 30px;
            font-size: 11px;
            line-height: 1.4;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
        }
        .header {
            border-bottom: 2px solid #E4262A;
            padding-bottom: 15px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }
        .company-name {
            font-size: 18px;
            font-weight: 900;
            color: #0f172a;
            letter-spacing: -0.02em;
        }
        .doc-title {
            font-size: 13px;
            font-weight: 700;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-top: 4px;
        }
        .doc-meta {
            font-size: 10px;
            color: #64748b;
            text-align: right;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th {
            text-align: left;
            padding: 6px 8px;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            border-bottom: 1.5px solid #0f172a;
            color: #475569;
        }
        td {
            padding: 5px 8px;
            border-bottom: 1px solid #f1f5f9;
        }
        .text-right { text-align: right; }
        .font-mono { font-family: monospace; font-variant-numeric: tabular-nums; }
        .section-header td {
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            background: #f8fafc;
            padding: 7px 8px;
            border-top: 1px solid #e2e8f0;
            border-bottom: 1px solid #e2e8f0;
            color: #1e293b;
        }
        .subtotal td {
            font-weight: 700;
            border-top: 1px solid #cbd5e1;
            border-bottom: 1px solid #cbd5e1;
        }
        .highlight-row td {
            font-weight: 800;
            background: #f8fafc;
            border-top: 2px solid #0f172a;
            border-bottom: 2px solid #0f172a;
        }
        .net-profit td {
            font-size: 13px;
            font-weight: 900;
            background: #0f172a;
            color: #ffffff;
            border-top: 3px solid #E4262A;
            border-bottom: 3px solid #E4262A;
            padding: 8px;
        }
        .signatures {
            margin-top: 40px;
            display: flex;
            justify-content: space-between;
            page-break-inside: avoid;
        }
        .sig-box {
            width: 40%;
            border-top: 1px solid #0f172a;
            padding-top: 6px;
            font-size: 10px;
        }
        @media print {
            body { padding: 0; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>

<div class="container">

    <!-- NO-PRINT PRINT BUTTON -->
    <div class="no-print" style="margin-bottom: 15px; text-align: right;">
        <button onclick="window.print()" style="background: #E4262A; color: white; border: none; padding: 8px 16px; border-radius: 6px; font-weight: bold; cursor: pointer;">
            Print / Save as PDF
        </button>
    </div>

    <!-- HEADER -->
    <div class="header">
        <div>
            <div class="company-name">{{ $statement->company_name }}</div>
            <div class="doc-title">Statement of Profit or Loss</div>
            <div style="font-size: 10px; color: #475569; margin-top: 2px;">
                For the period {{ \Carbon\Carbon::parse($statement->period_start)->format('d M Y') }} to {{ \Carbon\Carbon::parse($statement->period_end)->format('d M Y') }}
            </div>
        </div>
        <div class="doc-meta">
            <div>Financial Year: <strong>{{ $statement->financial_year }}</strong></div>
            <div>Month: <strong>{{ \Carbon\Carbon::createFromFormat('Y-m', $statement->reporting_month)->format('F Y') }}</strong></div>
            <div>Currency: <strong>LKR</strong></div>
            <div>Status: <strong>{{ strtoupper($statement->status) }}</strong></div>
        </div>
    </div>

    <!-- TABLE -->
    <table>
        <thead>
            <tr>
                <th style="width: 60%;">Classification / Line Items</th>
                <th style="width: 20%;" class="text-right">Details (LKR)</th>
                <th style="width: 20%;" class="text-right">Total (LKR)</th>
            </tr>
        </thead>
        <tbody>
            <!-- REVENUE -->
            <tr class="section-header">
                <td colspan="3">1. Revenue</td>
            </tr>
            @foreach($revenueItems as $item)
                <tr>
                    <td style="padding-left: 16px;">{{ $item->category }}: {{ $item->description }}</td>
                    <td class="text-right font-mono">{{ number_format($item->amount, 2) }}</td>
                    <td class="text-right font-mono">-</td>
                </tr>
            @endforeach
            <tr class="subtotal">
                <td>Total Revenue</td>
                <td class="text-right font-mono">-</td>
                <td class="text-right font-mono" style="font-weight: 800;">{{ number_format($statement->total_revenue, 2) }}</td>
            </tr>

            <!-- COST OF SALES -->
            <tr class="section-header">
                <td colspan="3">2. Cost of Sales</td>
            </tr>
            @foreach($costOfSalesItems as $item)
                <tr>
                    <td style="padding-left: 16px;">{{ $item->category }}: {{ $item->description }}</td>
                    <td class="text-right font-mono">({{ number_format($item->amount, 2) }})</td>
                    <td class="text-right font-mono">-</td>
                </tr>
            @endforeach
            <tr class="subtotal">
                <td>Total Cost of Sales</td>
                <td class="text-right font-mono">-</td>
                <td class="text-right font-mono">({{ number_format($statement->total_cost_of_sales, 2) }})</td>
            </tr>

            <!-- GROSS PROFIT -->
            <tr class="highlight-row">
                <td>Gross Profit</td>
                <td class="text-right font-mono">-</td>
                <td class="text-right font-mono" style="font-weight: 900;">{{ number_format($statement->gross_profit, 2) }}</td>
            </tr>

            <!-- OPEX -->
            <tr class="section-header">
                <td colspan="3">3. Operating Expenses</td>
            </tr>
            @foreach($opExpenseItems as $item)
                <tr>
                    <td style="padding-left: 16px;">{{ $item->category }}: {{ $item->description }}</td>
                    <td class="text-right font-mono">({{ number_format($item->amount, 2) }})</td>
                    <td class="text-right font-mono">-</td>
                </tr>
            @endforeach
            <tr class="subtotal">
                <td>Total Operating Expenses</td>
                <td class="text-right font-mono">-</td>
                <td class="text-right font-mono">({{ number_format($statement->total_operating_expenses, 2) }})</td>
            </tr>

            <!-- OPERATING PROFIT -->
            <tr class="highlight-row">
                <td>Operating Profit (EBIT)</td>
                <td class="text-right font-mono">-</td>
                <td class="text-right font-mono" style="font-weight: 900;">{{ number_format($statement->operating_profit, 2) }}</td>
            </tr>

            <!-- FINANCE EXPENSE -->
            <tr class="section-header">
                <td colspan="3">4. Finance Expenses</td>
            </tr>
            @foreach($financeExpenseItems as $item)
                <tr>
                    <td style="padding-left: 16px;">{{ $item->category }}: {{ $item->description }}</td>
                    <td class="text-right font-mono">({{ number_format($item->amount, 2) }})</td>
                    <td class="text-right font-mono">-</td>
                </tr>
            @endforeach
            <tr class="subtotal">
                <td>Total Finance Expenses</td>
                <td class="text-right font-mono">-</td>
                <td class="text-right font-mono">({{ number_format($statement->total_finance_costs, 2) }})</td>
            </tr>

            <!-- PBT -->
            <tr class="highlight-row">
                <td>Profit Before Tax (PBT)</td>
                <td class="text-right font-mono">-</td>
                <td class="text-right font-mono" style="font-weight: 900;">{{ number_format($statement->profit_before_tax, 2) }}</td>
            </tr>

            <!-- TAX -->
            <tr>
                <td>Income Tax Provision (30%)</td>
                <td class="text-right font-mono">({{ number_format($statement->income_tax_expense, 2) }})</td>
                <td class="text-right font-mono">({{ number_format($statement->income_tax_expense, 2) }})</td>
            </tr>

            <!-- NET PROFIT -->
            <tr class="net-profit">
                <td>Net Profit After Tax (NPAT)</td>
                <td class="text-right font-mono">-</td>
                <td class="text-right font-mono">{{ number_format($statement->net_profit_after_tax, 2) }}</td>
            </tr>
        </tbody>
    </table>

    @if($statement->notes)
        <div style="margin-top: 15px; font-size: 10px; color: #475569; border-top: 1px solid #e2e8f0; padding-top: 10px;">
            <strong>Commentary & Notes:</strong>
            <p style="margin: 4px 0 0 0;">{{ $statement->notes }}</p>
        </div>
    @endif

    <!-- SIGNATURES -->
    <div class="signatures">
        <div class="sig-box">
            <strong>Prepared By:</strong> {{ $statement->preparer?->name ?? 'Accountant' }}<br>
            <span style="color: #64748b;">Date: {{ $statement->statement_date ? \Carbon\Carbon::parse($statement->statement_date)->format('d/m/Y') : '-' }}</span>
        </div>
        <div class="sig-box" style="text-align: right;">
            <strong>Certified & Approved By:</strong> {{ $statement->approver?->name ?? 'Finance Manager / Director' }}<br>
            <span style="color: #64748b;">Date: {{ $statement->approved_at ? \Carbon\Carbon::parse($statement->approved_at)->format('d/m/Y') : 'Pending' }}</span>
        </div>
    </div>

</div>

</body>
</html>

