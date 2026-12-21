<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @var array<int, string>
     */
    private array $targetTables = [
        'tax_revenue_reviews',
        'tax_indirect_tax_entries',
        'tax_withholding_entries',
        'finance_transactions',
    ];

    public function up(): void
    {
        foreach ($this->targetTables as $tableName) {
            if (! Schema::hasTable($tableName) || Schema::hasColumn($tableName, 'invoice_id')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $table->unsignedBigInteger('invoice_id')->nullable()->after('id');
                $table->index('invoice_id', "{$tableName}_invoice_id_index");
            });
        }
    }

    public function down(): void
    {
        foreach (array_reverse($this->targetTables) as $tableName) {
            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'invoice_id')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                foreach (Schema::getForeignKeys($tableName) as $fk) {
                    if (($fk['name'] ?? null) === "{$tableName}_invoice_id_foreign") {
                        $table->dropForeign("{$tableName}_invoice_id_foreign");
                    }
                }
                foreach (Schema::getIndexes($tableName) as $idx) {
                    if (($idx['name'] ?? null) === "{$tableName}_invoice_id_index") {
                        $table->dropIndex("{$tableName}_invoice_id_index");
                    }
                }
                $table->dropColumn('invoice_id');
            });
        }
    }
};
