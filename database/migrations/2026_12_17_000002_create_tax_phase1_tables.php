<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tax_expense_reviews')) {
            Schema::create('tax_expense_reviews', function (Blueprint $table) {
                $table->id();
                $table->string('tax_year', 20)->index();
                $table->foreignId('assessment_id')->nullable()->constrained('tax_assessments')->nullOnDelete();
                $table->string('expense_category', 50)->default('operating');
                $table->string('description', 200);
                $table->string('legal_section', 80)->nullable();
                $table->decimal('accounting_amount', 14, 2)->default(0.00);
                $table->decimal('deductible_amount', 14, 2)->default(0.00);
                $table->decimal('disallowed_amount', 14, 2)->default(0.00);
                $table->boolean('statutory_conditions_met')->default(false);
                $table->string('evidence_reference', 255)->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tax_statutory_parameters')) {
            Schema::create('tax_statutory_parameters', function (Blueprint $table) {
                $table->id();
                $table->string('tax_year', 20)->index();
                $table->string('tax_type', 30)->default('cit');
                $table->string('param_key', 80);
                $table->string('label', 150);
                $table->decimal('value', 14, 4)->default(0.0000);
                $table->string('unit', 20)->default('percent');
                $table->date('effective_from')->nullable();
                $table->string('source_reference', 255);
                $table->text('notes')->nullable();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['tax_year', 'param_key']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_statutory_parameters');
        Schema::dropIfExists('tax_expense_reviews');
    }
};
