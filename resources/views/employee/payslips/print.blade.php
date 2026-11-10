<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payslip - {{ $payslip->payslip_number }} - {{ $employee->full_name }} | Inscript</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Inter', -apple-system, sans-serif;
            color: #0f172a;
            background: #ffffff;
            margin: 0;
            padding: 24px;
            font-size: 11px;
            line-height: 1.4;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            border: 1px solid #e2e8f0;
            padding: 28px;
            border-radius: 8px;
        }
        .header {
            border-bottom: 2px solid #E4262A;
            padding-bottom: 16px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }
        .company-name {
            font-size: 16px;
            font-weight: 900;
            color: #0f172a;
            letter-spacing: -0.02em;
        }
        .company-sub {
            font-size: 9.5px;
            color: #64748b;
            margin-top: 2px;
        }
        .payslip-badge {
            text-align: right;
        }
        .badge-title {
            font-size: 13px;
            font-weight: 800;
            color: #E4262A;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .badge-num {
            font-family: monospace;
            font-weight: 700;
            font-size: 11px;
            color: #0f172a;
            margin-top: 2px;
        }
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 12px 16px;
            margin-bottom: 20px;
            font-size: 10.5px;
        }
        .info-col div {
            margin-bottom: 4px;
            display: flex;
            justify-content: space-between;
        }
        .info-col div span:first-child {
            color: #64748b;
        }
        .info-col div span:last-child {
            font-weight: 700;
            color: #0f172a;
        }
        .table-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th {
            text-align: left;
            padding: 6px 8px;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            border-bottom: 2px solid #0f172a;
            color: #0f172a;
        }
        td {
            padding: 5px 8px;
            border-bottom: 1px solid #f1f5f9;
        }
        .text-right { text-align: right; }
        .font-mono { font-family: monospace; font-variant-numeric: tabular-nums; }
        .total-row td {
            font-weight: 800;
            border-top: 2px solid #0f172a;
            border-bottom: 2px solid #0f172a;
            padding: 7px 8px;
        }
        .net-pay-banner {
            background: #0f172a;
            color: #ffffff;
            border-left: 4px solid #E4262A;
            padding: 12px 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        .net-pay-label {
            font-size: 10px;
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 0.05em;
            color: #94a3b8;
        }
        .net-pay-amount {
            font-size: 18px;
            font-weight: 900;
            font-family: monospace;
            color: #34d399;
        }
        .memo-box {
            font-size: 9.5px;
            color: #64748b;
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            padding: 8px 12px;
            border-radius: 4px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
        }
        .signatures {
            display: flex;
            justify-content: space-between;
            margin-top: 35px;
            page-break-inside: avoid;
        }
        .sig-col {
            width: 30%;
            border-top: 1px solid #0f172a;
            padding-top: 6px;
            text-align: center;
            font-size: 9.5px;
            color: #475569;
        }
        @media print {
            body { padding: 0; }
            .container { border: none; padding: 0; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>

<div class="container">

    <!-- NO-PRINT ACTIONS -->
    <div class="no-print" style="margin-bottom: 16px; text-align: right;">
        <button onclick="window.print()" style="background: #E4262A; color: white; border: none; padding: 8px 16px; border-radius: 6px; font-weight: bold; cursor: pointer;">
            Print / Save as PDF
        </button>
    </div>

    <!-- HEADER -->
    <div class="header">
        <div>
            <div class="company-name">INSCRIPT (PRIVATE) LIMITED</div>
            <div class="company-sub">
                No. 123, Galle Road, Colombo 03, Sri Lanka &bull; Tel: +94 11 234 5678<br>
                Company Registration: PV-98765 &bull; IRD Tax Reg: 123456789-7000
            </div>
        </div>
        <div class="payslip-badge">
            <div class="badge-title">Salary Payslip</div>
            <div class="badge-num">{{ $payslip->payslip_number }}</div>
            <div style="font-size: 9.5px; color: #64748b; margin-top: 2px;">
                Period: <strong>{{ $period ? \Carbon\Carbon::createFromFormat('Y-m', $period->year_month)->format('F Y') : 'Monthly' }}</strong>
            </div>
        </div>
    </div>

    <!-- EMPLOYEE & ATTENDANCE INFORMATION -->
    <div class="info-grid">
        <div class="info-col">
            <div><span>Employee Name:</span> <span>{{ $employee->full_name }}</span></div>
            <div><span>Employee ID:</span> <span class="font-mono">{{ $employee->employee_id }}</span></div>
            <div><span>Designation:</span> <span>{{ $employee->job_position }}</span></div>
            <div><span>Employment Status:</span> <span>{{ ucfirst($employee->status) }}</span></div>
            <div><span>Payment Mode:</span> <span>Bank Transfer (SLIPS/CEFT)</span></div>
        </div>
        <div class="info-col">
            <div><span>Scheduled Days:</span> <span class="font-mono">{{ $record->scheduled_working_days }} days</span></div>
            <div><span>Days Present:</span> <span class="font-mono">{{ $record->present_days }} days</span></div>
            <div><span>Required Office Hours (9am-5pm):</span> <span class="font-mono">{{ number_format($record->required_office_hours, 1) }} hrs</span></div>
            <div><span>Actual Office Hours Worked:</span> <span class="font-mono">{{ number_format($record->actual_office_hours, 1) }} hrs</span></div>
            <div><span>OT Hours / Overnight Days:</span> <span class="font-mono">{{ number_format($record->ot_hours, 1) }}h / {{ $record->night_work_days }} days</span></div>
            <div><span>Work-from-Home Hours:</span> <span class="font-mono">{{ number_format($record->remote_hours, 1) }} hrs</span></div>
        </div>
    </div>

    <!-- EARNINGS & DEDUCTIONS GRIDS -->
    <div class="table-grid">
        <!-- EARNINGS TABLE -->
        <div>
            <table>
                <thead>
                    <tr>
                        <th>Earnings Component</th>
                        <th class="text-right">Amount (LKR)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <strong>Basic Salary</strong><br>
                            <span style="font-size: 8.5px; color: #16a34a;">Protected Contractual Base</span>
                        </td>
                        <td class="text-right font-mono">{{ number_format($record->basic_salary, 2) }}</td>
                    </tr>
                    <tr>
                        <td>Fixed & Variable Allowances</td>
                        <td class="text-right font-mono">{{ number_format($record->allowances_total, 2) }}</td>
                    </tr>
                    <tr>
                        <td>
                            Overtime Payment
                            @if($record->ot_night_reduction_applied)
                                <br><span style="font-size: 8.5px; color: #d97706;">(50% Shortage Adj. Applied)</span>
                            @endif
                        </td>
                        <td class="text-right font-mono">{{ number_format($record->ot_payment_final, 2) }}</td>
                    </tr>
                    <tr>
                        <td>
                            Night Work / Overnight Pay
                            @if($record->ot_night_reduction_applied)
                                <br><span style="font-size: 8.5px; color: #d97706;">(50% Shortage Adj. Applied)</span>
                            @endif
                        </td>
                        <td class="text-right font-mono">{{ number_format($record->night_payment_final, 2) }}</td>
                    </tr>
                    <tr>
                        <td>
                            Work-from-Home (WFH) Payment
                            @if($record->ot_night_reduction_applied)
                                <br><span style="font-size: 8.5px; color: #d97706;">(50% Shortage Adj. Applied)</span>
                            @endif
                        </td>
                        <td class="text-right font-mono">{{ number_format($record->remote_payment_final, 2) }}</td>
                    </tr>
                    <tr class="total-row">
                        <td>TOTAL GROSS EARNINGS</td>
                        <td class="text-right font-mono">{{ number_format($record->gross_salary, 2) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- DEDUCTIONS TABLE -->
        <div>
            <table>
                <thead>
                    <tr>
                        <th>Deductions Component</th>
                        <th class="text-right">Amount (LKR)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Employee APIT (Income Tax)</td>
                        <td class="text-right font-mono">{{ number_format($record->employee_tax, 2) }}</td>
                    </tr>
                    <tr>
                        <td>EPF Employee Contribution (8%)</td>
                        <td class="text-right font-mono">{{ number_format($record->basic_salary * 0.08, 2) }}</td>
                    </tr>
                    <tr>
                        <td>Loan & Salary Advance Recoveries</td>
                        <td class="text-right font-mono">{{ number_format($record->loan_deductions, 2) }}</td>
                    </tr>
                    <tr>
                        <td>Other Authorized Deductions</td>
                        <td class="text-right font-mono">{{ number_format($record->other_deductions, 2) }}</td>
                    </tr>
                    <tr class="total-row">
                        <td>TOTAL DEDUCTIONS</td>
                        <td class="text-right font-mono" style="color: #e11d48;">{{ number_format($record->total_deductions, 2) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- NET PAY BANNER -->
    <div class="net-pay-banner">
        <div>
            <div class="net-pay-label">Net Take-Home Salary (Disbursed)</div>
            <div style="font-size: 9.5px; color: #cbd5e1; margin-top: 2px;">
                Direct Bank Transfer &bull; Payment Status: <strong>{{ strtoupper($record->payment_status) }}</strong>
            </div>
        </div>
        <div class="net-pay-amount">
            LKR {{ number_format($record->net_salary, 2) }}
        </div>
    </div>

    <!-- STATUTORY EMPLOYER CONTRIBUTIONS MEMO -->
    <div class="memo-box">
        <div>
            <strong>Employer Statutory Contributions (Not deducted from salary):</strong>
        </div>
        <div>
            EPF Employer (12%): <strong class="font-mono">LKR {{ number_format($record->basic_salary * 0.12, 2) }}</strong> &bull;
            ETF Employer (3%): <strong class="font-mono">LKR {{ number_format($record->basic_salary * 0.03, 2) }}</strong>
        </div>
    </div>

    <!-- SIGNATURES -->
    <div class="signatures">
        <div class="sig-col">
            <strong>Prepared By:</strong><br>
            Accountant / Finance Officer
        </div>
        <div class="sig-col">
            <strong>Certified & Approved By:</strong><br>
            Finance Manager / Director
        </div>
        <div class="sig-col">
            <strong>Employee Acknowledgement:</strong><br>
            {{ $employee->full_name }}
        </div>
    </div>

</div>

</body>
</html>

