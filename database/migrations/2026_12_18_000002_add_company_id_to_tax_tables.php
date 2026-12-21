<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * All single-company tax tables that must be scoped by company_id.
     *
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
    ];

    /**
     * Single-column/composite unique indexes that must become company-scoped.
     *
     * @var array<string, array{old_name: string, old_columns: array<int, string>, new_name: string, new_columns: array<int, string>}>
     */
    private array $uniqueIndexUpdates = [
        'tax_configurations' => [
            'old_name' => 'tax_configurations_tax_year_unique',
            'old_columns' => ['tax_year'],
            'new_name' => 'tax_configurations_company_year_unique',
            'new_columns' => ['company_id', 'tax_year'],
        ],
        'tax_review_checklists' => [
            'old_name' => 'tax_review_checklists_tax_year_item_key_unique',
            'old_columns' => ['tax_year', 'item_key'],
            'new_name' => 'tax_review_checklists_company_year_key_unique',
            'new_columns' => ['company_id', 'tax_year', 'item_key'],
        ],
        'tax_statutory_parameters' => [
            'old_name' => 'tax_statutory_parameters_tax_year_param_key_unique',
            'old_columns' => ['tax_year', 'param_key'],
            'new_name' => 'tax_statutory_parameters_company_year_key_unique',
            'new_columns' => ['company_id', 'tax_year', 'param_key'],
        ],
        'tax_indirect_tax_returns' => [
            'old_name' => 'tax_indirect_tax_returns_tax_year_tax_type_period_label_unique',
            'old_columns' => ['tax_year', 'tax_type', 'period_label'],
            'new_name' => 'tax_indirect_returns_company_year_type_period_unique',
            'new_columns' => ['company_id', 'tax_year', 'tax_type', 'period_label'],
        ],
        'tax_financial_years' => [
            'old_name' => 'tax_financial_years_year_label_unique',
            'old_columns' => ['year_label'],
            'new_name' => 'tax_financial_years_company_year_unique',
            'new_columns' => ['company_id', 'year_label'],
        ],
    ];

    public function up(): void
    {
        $inscriptCompanyId = $this->seedInscriptCompanyAndOrgTypes();

        foreach ($this->taxTables as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            if (! Schema::hasColumn($tableName, 'company_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->unsignedBigInteger('company_id')->nullable()->after('id');
                });
            }

            DB::table($tableName)
                ->whereNull('company_id')
                ->update(['company_id' => $inscriptCompanyId]);

            if (isset($this->uniqueIndexUpdates[$tableName])) {
                $idx = $this->uniqueIndexUpdates[$tableName];
                if ($this->hasIndex($tableName, $idx['old_name'])) {
                    Schema::table($tableName, function (Blueprint $table) use ($idx) {
                        $table->dropUnique($idx['old_name']);
                    });
                }
                if (! $this->hasIndex($tableName, $idx['new_name'])) {
                    Schema::table($tableName, function (Blueprint $table) use ($idx) {
                        $table->unique($idx['new_columns'], $idx['new_name']);
                    });
                }
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $table->unsignedBigInteger('company_id')->nullable(false)->change();
                $indexName = "{$tableName}_company_id_index";
                if (! $this->hasIndex($tableName, $indexName)) {
                    $table->index('company_id', $indexName);
                }
                if (! $this->hasForeignKey($tableName, "{$tableName}_company_id_foreign")) {
                    $table->foreign('company_id', "{$tableName}_company_id_foreign")
                        ->references('id')
                        ->on('companies')
                        ->cascadeOnDelete();
                }
            });
        }

        if (Schema::hasTable('finance_audit_logs')) {
            if (! Schema::hasColumn('finance_audit_logs', 'company_id')) {
                Schema::table('finance_audit_logs', function (Blueprint $table) {
                    $table->unsignedBigInteger('company_id')->nullable()->after('user_id');
                });
            }

            DB::table('finance_audit_logs')
                ->whereNull('company_id')
                ->where('module', 'tax')
                ->update(['company_id' => $inscriptCompanyId]);

            Schema::table('finance_audit_logs', function (Blueprint $table) {
                if (! $this->hasIndex('finance_audit_logs', 'finance_audit_logs_company_id_index')) {
                    $table->index('company_id', 'finance_audit_logs_company_id_index');
                }
                if (! $this->hasForeignKey('finance_audit_logs', 'finance_audit_logs_company_id_foreign')) {
                    $table->foreign('company_id', 'finance_audit_logs_company_id_foreign')
                        ->references('id')
                        ->on('companies')
                        ->nullOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('finance_audit_logs') && Schema::hasColumn('finance_audit_logs', 'company_id')) {
            Schema::table('finance_audit_logs', function (Blueprint $table) {
                if ($this->hasForeignKey('finance_audit_logs', 'finance_audit_logs_company_id_foreign')) {
                    $table->dropForeign('finance_audit_logs_company_id_foreign');
                }
                if ($this->hasIndex('finance_audit_logs', 'finance_audit_logs_company_id_index')) {
                    $table->dropIndex('finance_audit_logs_company_id_index');
                }
                $table->dropColumn('company_id');
            });
        }

        foreach (array_reverse($this->taxTables) as $tableName) {
            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'company_id')) {
                continue;
            }

            if (isset($this->uniqueIndexUpdates[$tableName])) {
                $idx = $this->uniqueIndexUpdates[$tableName];
                if ($this->hasIndex($tableName, $idx['new_name'])) {
                    Schema::table($tableName, function (Blueprint $table) use ($idx) {
                        $table->dropUnique($idx['new_name']);
                    });
                }
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if ($this->hasForeignKey($tableName, "{$tableName}_company_id_foreign")) {
                    $table->dropForeign("{$tableName}_company_id_foreign");
                }
                if ($this->hasIndex($tableName, "{$tableName}_company_id_index")) {
                    $table->dropIndex("{$tableName}_company_id_index");
                }
                $table->dropColumn('company_id');
            });

            if (isset($this->uniqueIndexUpdates[$tableName])) {
                $idx = $this->uniqueIndexUpdates[$tableName];
                if (! $this->hasIndex($tableName, $idx['old_name'])) {
                    Schema::table($tableName, function (Blueprint $table) use ($idx) {
                        $table->unique($idx['old_columns'], $idx['old_name']);
                    });
                }
            }
        }
    }

    private function seedInscriptCompanyAndOrgTypes(): int
    {
        $now = now();
        $orgTypes = [
            ['name' => 'Private Limited Company', 'slug' => 'private_limited', 'description' => 'Company incorporated under the Companies Act No. 07 of 2007 as a private limited entity.', 'is_system' => true],
            ['name' => 'Public Limited Company', 'slug' => 'public_limited', 'description' => 'Public limited or listed company incorporated under the Companies Act.', 'is_system' => true],
            ['name' => 'Government-Owned Company', 'slug' => 'government_owned_company', 'description' => 'State-owned enterprise or government-owned company; tax treatment follows approved rules only.', 'is_system' => true],
            ['name' => 'Government Department/Ministry', 'slug' => 'government_department_ministry', 'description' => 'Government department or ministry; exemptions require explicit legal reference.', 'is_system' => true],
            ['name' => 'Statutory Corporation', 'slug' => 'statutory_corporation', 'description' => 'Statutory board or corporation established by an Act of Parliament.', 'is_system' => true],
        ];

        foreach ($orgTypes as $type) {
            $exists = DB::table('organization_types')->where('slug', $type['slug'])->exists();
            if (! $exists) {
                DB::table('organization_types')->insert([
                    ...$type,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $privateLtdId = (int) DB::table('organization_types')
            ->where('slug', 'private_limited')
            ->value('id');

        $existingCompanyId = DB::table('companies')
            ->where('is_default', true)
            ->orWhere('legal_name', 'INSCRIPT (PVT) LTD')
            ->value('id');

        if (! $existingCompanyId) {
            $existingCompanyId = DB::table('companies')->insertGetId([
                'legal_name' => 'INSCRIPT (PVT) LTD',
                'registration_no' => null,
                'organization_type_id' => $privateLtdId,
                'country' => 'Sri Lanka',
                'tax_jurisdiction' => 'Sri Lanka (IRD)',
                'tin' => null,
                'main_business_activity' => 'Web Development, Software Development, Web Applications, Hosting, Subscriptions & Maintenance',
                'financial_year_start_month' => 4,
                'applies_local_income' => true,
                'applies_foreign_income' => true,
                'applies_service_export' => true,
                'registration_status' => 'registered',
                'exemption_status' => 'none',
                'exemption_legal_reference' => null,
                'is_active' => true,
                'is_default' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        if (Schema::hasTable('users') && Schema::hasTable('company_user')) {
            $superAdmins = DB::table('users')
                ->where('role', 'super_admin')
                ->orWhere('is_super_admin', true)
                ->pluck('id');

            foreach ($superAdmins as $userId) {
                $assigned = DB::table('company_user')
                    ->where('user_id', $userId)
                    ->where('company_id', $existingCompanyId)
                    ->exists();
                if (! $assigned) {
                    DB::table('company_user')->insert([
                        'user_id' => $userId,
                        'company_id' => $existingCompanyId,
                        'role' => 'admin',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }

        return (int) $existingCompanyId;
    }

    private function hasIndex(string $tableName, string $indexName): bool
    {
        $indexes = Schema::getIndexes($tableName);
        foreach ($indexes as $index) {
            if (($index['name'] ?? null) === $indexName) {
                return true;
            }
        }

        return false;
    }

    private function hasForeignKey(string $tableName, string $fkName): bool
    {
        $fks = Schema::getForeignKeys($tableName);
        foreach ($fks as $fk) {
            if (($fk['name'] ?? null) === $fkName) {
                return true;
            }
        }

        return false;
    }
};
