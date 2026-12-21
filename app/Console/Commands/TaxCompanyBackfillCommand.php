<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TaxCompanyBackfillCommand extends Command
{
    protected $signature = 'tax:company-backfill
                            {--dry-run : Report row counts before and projected after without modifying data}';

    protected $description = 'Report and optionally backfill company_id across all tax tables for INSCRIPT (PVT) LTD.';

    /**
     * @var array<int, string>
     */
    private array $taxTables = [
        'tax_configurations',
        'tax_assessments',
        'tax_adjustments',
        'tax_payments',
        'tax_instalments',
        'tax_rate_rules',
        'tax_reserve_entries',
        'tax_financial_years',
        'tax_revenue_reviews',
        'tax_fixed_assets',
        'tax_loss_carryforwards',
        'tax_service_export_contracts',
        'tax_review_checklists',
        'tax_expense_reviews',
        'tax_statutory_parameters',
        'tax_withholding_entries',
        'tax_apit_records',
        'tax_indirect_tax_entries',
        'tax_indirect_tax_returns',
        'tax_evidence_documents',
        'tax_income_classifications',
        'tax_rnd_marketing_reviews',
        'finance_audit_logs',
    ];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        if (! Schema::hasTable('companies')) {
            $this->error('Table `companies` does not exist yet. Run the Phase 1 foundation migration first.');

            return self::FAILURE;
        }

        $inscriptId = DB::table('companies')
            ->where('is_default', true)
            ->orWhere('legal_name', 'INSCRIPT (PVT) LTD')
            ->value('id');

        if (! $inscriptId) {
            $this->error('Default INSCRIPT (PVT) LTD company record not found.');

            return self::FAILURE;
        }

        $this->info(($dryRun ? '[DRY RUN] ' : '')."Target default company: INSCRIPT (PVT) LTD (ID: {$inscriptId})");

        $beforeRows = $this->collectStats((int) $inscriptId);
        $this->renderStatsTable('BEFORE', $beforeRows);

        if ($dryRun) {
            $projected = array_map(function (array $row): array {
                if (! $row['has_table']) {
                    return $row;
                }
                $projectedInscript = $row['inscript_rows'] + $row['null_rows'];

                return [
                    ...$row,
                    'null_rows' => 0,
                    'inscript_rows' => $projectedInscript,
                ];
            }, $beforeRows);

            $this->renderStatsTable('PROJECTED AFTER (DRY RUN - NO CHANGES WRITTEN)', $projected);

            return self::SUCCESS;
        }

        DB::transaction(function () use ($inscriptId): void {
            foreach ($this->taxTables as $table) {
                if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'company_id')) {
                    continue;
                }

                $query = DB::table($table)->whereNull('company_id');
                if ($table === 'finance_audit_logs') {
                    $query->where('module', 'tax');
                }
                $query->update(['company_id' => $inscriptId]);
            }
        });

        $afterRows = $this->collectStats((int) $inscriptId);
        $this->renderStatsTable('AFTER', $afterRows);

        return self::SUCCESS;
    }

    /**
     * @return array<int, array{table: string, has_table: bool, has_company_id: bool, total: int, null_rows: int, inscript_rows: int, other_rows: int}>
     */
    private function collectStats(int $inscriptId): array
    {
        $stats = [];
        foreach ($this->taxTables as $table) {
            if (! Schema::hasTable($table)) {
                $stats[] = [
                    'table' => $table,
                    'has_table' => false,
                    'has_company_id' => false,
                    'total' => 0,
                    'null_rows' => 0,
                    'inscript_rows' => 0,
                    'other_rows' => 0,
                ];

                continue;
            }

            $baseQuery = DB::table($table);
            if ($table === 'finance_audit_logs') {
                $baseQuery->where('module', 'tax');
            }

            $total = (clone $baseQuery)->count();
            $hasCol = Schema::hasColumn($table, 'company_id');

            $nullRows = $hasCol ? (clone $baseQuery)->whereNull('company_id')->count() : $total;
            $inscriptRows = $hasCol ? (clone $baseQuery)->where('company_id', $inscriptId)->count() : 0;
            $otherRows = $hasCol ? (clone $baseQuery)->whereNotNull('company_id')->where('company_id', '!=', $inscriptId)->count() : 0;

            $stats[] = [
                'table' => $table,
                'has_table' => true,
                'has_company_id' => $hasCol,
                'total' => $total,
                'null_rows' => $nullRows,
                'inscript_rows' => $inscriptRows,
                'other_rows' => $otherRows,
            ];
        }

        return $stats;
    }

    /**
     * @param  array<int, array{table: string, has_table: bool, has_company_id: bool, total: int, null_rows: int, inscript_rows: int, other_rows: int}>  $rows
     */
    private function renderStatsTable(string $title, array $rows): void
    {
        $this->newLine();
        $this->line("=== {$title} ===");
        $this->table(
            ['Table', 'Exists', 'Has company_id', 'Total Rows', 'Null company_id', 'INSCRIPT Rows', 'Other Company Rows'],
            array_map(fn (array $r): array => [
                $r['table'],
                $r['has_table'] ? 'yes' : 'no',
                $r['has_company_id'] ? 'yes' : 'no',
                $r['total'],
                $r['null_rows'],
                $r['inscript_rows'],
                $r['other_rows'],
            ], $rows)
        );
    }
}
