<?php

namespace App\Services\Finance;

class TaxExcelExportService
{
    /**
     * Build a multi-sheet Excel SpreadsheetML (.xls) XML workbook for the Y/A Tax Review.
     */
    public function buildWorkbookXml(
        array $workspace,
        array $phase2Summary,
        array $phase3Summary,
        array $phase4Calendar
    ): string {
        $rec = $workspace['reconciliation'];

        $sheets = [];

        // Sheet 1: Section 7 Reconciliation
        $sheets['Section 7 Reconciliation'] = [
            ['Tax Computation Line', 'Legal Basis / Schedule', 'Amount (LKR)'],
            ['1. Accounting profit before tax', '12-month P&L (Apr-Mar)', $rec['accounting_profit_before_tax']],
            ['2. Add: non-deductible expenses', 'IRA Sec. 10, 11, 16', $rec['non_deductible_expenses']],
            ['3. Less: allowable deductions & exempt income', 'IRA Sec. 11, 12, 15, 15A', -$rec['allowable_deductions']],
            ['4. Less: capital allowances', 'IRA Sec. 16 & Fourth Schedule', -$rec['capital_allowances']],
            ['5. Revenue timing adjustments', 'IRA Sec. 21 & 23; SLFRS 15', $rec['revenue_timing_adjustment']],
            ['6. Adjusted profit before loss relief', 'Subtotal', $rec['profit_before_losses']],
            ['7. Less: eligible carried-forward losses', 'IRA Sec. 19(1) & 19(3)', -$rec['eligible_losses_applied']],
            ['8a. Taxable income - 15% Service Exports', 'IRD Tax Chart (max 15%)', $rec['export_15_taxable_income']],
            ['8b. Taxable income - Standard Rate', 'IRD Standard Company Rate', $rec['standard_30_taxable_income']],
            ['9. Gross income tax', 'Also Component A for next Y/A (Act 11)', $rec['gross_income_tax']],
            ['10. Less: verified tax credits & payments', 'Instalments, WHT & AIT', -$rec['tax_credits_and_payments']],
            ['11. Net tax payable / (refundable)', 'Due: '.$rec['final_payment_due_date'], $rec['net_tax_payable_or_refundable']],
        ];

        // Sheet 2: Project Revenue Review
        $revRows = [['Customer', 'Project', 'Category', 'Invoiced', 'Outstanding', 'Accounting Rev (SLFRS 15)', 'Taxable Income (Sec 21/23)', 'Timing Diff']];
        foreach ($workspace['revenue_reviews'] as $r) {
            $revRows[] = [$r->customer_name, $r->project_name, $r->category, (float) $r->amount_invoiced, (float) $r->amount_outstanding, (float) $r->accounting_revenue_recognised, (float) $r->taxable_income_recognised, (float) $r->timing_difference];
        }
        $sheets['Project Revenue Review'] = $revRows;

        // Sheet 3: Fixed Assets
        $assetRows = [['Asset', 'Category', 'Purchase Date', 'Cost', 'Bus. %', 'Book Depr. (Add Back)', 'Prior Allow.', 'Sec. 16 Claimed', 'Disposal Proceeds']];
        foreach ($workspace['fixed_assets'] as $a) {
            $assetRows[] = [$a->asset_name, $a->asset_category, $a->purchase_date?->format('Y-m-d') ?? '', (float) $a->cost, (float) $a->business_use_percent, (float) $a->accounting_depreciation, (float) $a->prior_tax_allowances, (float) $a->current_year_allowance, (float) $a->disposal_proceeds];
        }
        $sheets['Fixed Assets'] = $assetRows;

        // Sheet 4: Losses & 15% Exports
        $expRows = [['Customer', 'Country', 'Utilisation', 'Currency', 'FX Amount', 'LKR Gross', 'Alloc. Exp', 'Net Profit', '15% Qualified']];
        foreach ($workspace['export_contracts'] as $c) {
            $expRows[] = [$c->customer_name, $c->customer_country, $c->utilisation_location, $c->currency_code, (float) $c->foreign_currency_amount, (float) $c->lkr_gross_income, (float) $c->allocated_expenses, (float) $c->net_export_profit, $c->is_eligible_15_percent ? 'YES' : 'NO'];
        }
        $sheets['15% Service Exports'] = $expRows;

        // Sheet 5: WHT & APIT
        $whtRows = [['Counterparty', 'Direction', 'Category', 'Due Date', 'Gross', 'Rate %', 'Tax Amount', 'Certificate', 'Matched CIT']];
        foreach ($phase2Summary['wht_entries'] ?? [] as $w) {
            $whtRows[] = [$w->counterparty_name, $w->direction, $w->wht_category, $w->due_date?->format('Y-m-d') ?? '', (float) $w->gross_amount, (float) $w->rate_percent, (float) $w->tax_amount, $w->certificate_number ?? '', $w->matched_to_cit ? 'YES' : 'NO'];
        }
        $sheets['WHT & AIT'] = $whtRows;

        // Sheet 6: Calendar & Penalties
        $calRows = [['Tax', 'Obligation', 'Due Date', 'Outstanding', 'Est. Interest (Sec 159)', 'Est. Penalty (Sec 179)', 'Status']];
        foreach ($phase4Calendar['items'] ?? [] as $item) {
            $calRows[] = [$item['tax_type'], $item['title'], $item['due_date'], (float) $item['outstanding'], (float) $item['estimated_interest'], (float) $item['estimated_penalty'], strtoupper($item['status'])];
        }
        $sheets['Calendar & Penalties'] = $calRows;

        return $this->renderSpreadsheetMl($sheets);
    }

    /**
     * @param  array<string, array<int, array<int, mixed>>>  $sheets
     */
    protected function renderSpreadsheetMl(array $sheets): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<?mso-application progid="Excel.Sheet"?>'."\n";
        $xml .= '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">'."\n";
        $xml .= '<Styles><Style ss:ID="hdr"><Font ss:Bold="1"/></Style></Styles>'."\n";

        foreach ($sheets as $sheetName => $rows) {
            $safeName = htmlspecialchars(substr($sheetName, 0, 31), ENT_XML1);
            $xml .= "<Worksheet ss:Name=\"{$safeName}\"><Table>\n";
            foreach ($rows as $rowIdx => $row) {
                $styleAttr = $rowIdx === 0 ? ' ss:StyleID="hdr"' : '';
                $xml .= '<Row>';
                foreach ($row as $cell) {
                    if (is_int($cell) || is_float($cell)) {
                        $xml .= "<Cell{$styleAttr}><Data ss:Type=\"Number\">{$cell}</Data></Cell>";
                    } else {
                        $escaped = htmlspecialchars((string) $cell, ENT_XML1);
                        $xml .= "<Cell{$styleAttr}><Data ss:Type=\"String\">{$escaped}</Data></Cell>";
                    }
                }
                $xml .= "</Row>\n";
            }
            $xml .= "</Table></Worksheet>\n";
        }

        $xml .= '</Workbook>';

        return $xml;
    }
}
