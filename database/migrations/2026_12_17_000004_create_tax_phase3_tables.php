<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tax_indirect_tax_entries')) {
            Schema::create('tax_indirect_tax_entries', function (Blueprint $table) {
                $table->id();
                $table->string('tax_year', 20)->index();
                $table->string('tax_type', 20)->index(); // vat | sscl
                $table->string('entry_direction', 30)->default('output_sale'); // output_sale | input_purchase
                $table->string('supply_classification', 40)->default('standard_18');
                $table->date('period_month')->index();
                $table->date('invoice_date');
                $table->string('invoice_number', 100);
                $table->string('counterparty_name', 150);
                $table->string('counterparty_vat_tin', 60)->nullable();
                $table->decimal('net_amount', 14, 2)->default(0.00);
                $table->decimal('tax_rate', 5, 2)->default(18.00);
                $table->decimal('tax_amount', 14, 2)->default(0.00);
                $table->decimal('gross_amount', 14, 2)->default(0.00);
                $table->boolean('export_evidence_verified')->default(false);
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tax_indirect_tax_returns')) {
            Schema::create('tax_indirect_tax_returns', function (Blueprint $table) {
                $table->id();
                $table->string('tax_year', 20)->index();
                $table->string('tax_type', 20)->index(); // vat | sscl
                $table->string('period_label', 40);
                $table->date('period_start');
                $table->date('period_end');
                $table->date('due_date');
                $table->decimal('output_tax', 14, 2)->default(0.00);
                $table->decimal('input_tax', 14, 2)->default(0.00);
                $table->decimal('net_tax_payable', 14, 2)->default(0.00);
                $table->decimal('amount_paid', 14, 2)->default(0.00);
                $table->date('payment_date')->nullable();
                $table->string('ird_payment_reference', 100)->nullable();
                $table->string('status', 30)->default('draft');
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['tax_year', 'tax_type', 'period_label']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_indirect_tax_returns');
        Schema::dropIfExists('tax_indirect_tax_entries');
    }
};
