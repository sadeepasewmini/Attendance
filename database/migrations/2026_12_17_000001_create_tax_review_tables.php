<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tax_revenue_reviews')) {
            Schema::create('tax_revenue_reviews', function (Blueprint $table) {
                $table->id();
                $table->string('tax_year', 20)->index();
                $table->foreignId('assessment_id')->nullable()->constrained('tax_assessments')->nullOnDelete();
                $table->string('customer_name', 150);
                $table->string('project_name', 200);
                $table->string('contract_reference', 100)->nullable();
                $table->string('invoice_number', 100)->nullable();
                $table->date('invoice_date')->nullable();
                $table->date('start_date')->nullable();
                $table->date('completion_date')->nullable();
                $table->decimal('contract_value', 14, 2)->default(0.00);
                $table->decimal('amount_invoiced', 14, 2)->default(0.00);
                $table->decimal('amount_received', 14, 2)->default(0.00);
                $table->decimal('amount_outstanding', 14, 2)->default(0.00);
                $table->string('category', 50)->default('completed_unpaid')->index();
                $table->decimal('accounting_revenue_recognised', 14, 2)->default(0.00);
                $table->decimal('taxable_income_recognised', 14, 2)->default(0.00);
                $table->string('slfrs15_basis', 150)->nullable();
                $table->string('tax_basis', 150)->nullable();
                $table->text('completion_evidence')->nullable();
                $table->text('notes')->nullable();
                $table->boolean('is_confirmed')->default(false);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tax_fixed_assets')) {
            Schema::create('tax_fixed_assets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('assessment_id')->nullable()->constrained('tax_assessments')->nullOnDelete();
                $table->string('asset_category', 50)->default('computers_servers');
                $table->string('asset_name', 200);
                $table->date('purchase_date');
                $table->decimal('cost', 14, 2)->default(0.00);
                $table->decimal('business_use_percent', 5, 2)->default(100.00);
                $table->decimal('prior_tax_allowances', 14, 2)->default(0.00);
                $table->decimal('accounting_depreciation', 14, 2)->default(0.00);
                $table->decimal('tax_allowance_rate', 5, 2)->default(20.00);
                $table->decimal('current_year_allowance', 14, 2)->default(0.00);
                $table->date('disposal_date')->nullable();
                $table->decimal('disposal_proceeds', 14, 2)->default(0.00);
                $table->string('supporting_document_path', 255)->nullable();
                $table->string('review_status', 30)->default('pending');
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tax_loss_carryforwards')) {
            Schema::create('tax_loss_carryforwards', function (Blueprint $table) {
                $table->id();
                $table->string('tax_year', 20)->index();
                $table->string('origin_tax_year', 20);
                $table->string('rate_category', 30)->default('standard_30');
                $table->string('origin_source', 150);
                $table->decimal('original_loss_amount', 14, 2)->default(0.00);
                $table->decimal('previously_utilised_amount', 14, 2)->default(0.00);
                $table->decimal('claimed_this_year', 14, 2)->default(0.00);
                $table->string('assessment_reference', 120)->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tax_service_export_contracts')) {
            Schema::create('tax_service_export_contracts', function (Blueprint $table) {
                $table->id();
                $table->string('tax_year', 20)->index();
                $table->foreignId('assessment_id')->nullable()->constrained('tax_assessments')->nullOnDelete();
                $table->string('customer_name', 150);
                $table->string('customer_country', 100);
                $table->string('contract_reference', 100)->nullable();
                $table->string('service_description', 255);
                $table->string('utilisation_location', 150);
                $table->boolean('utilised_outside_sl')->default(false);
                $table->string('currency_code', 10)->default('USD');
                $table->decimal('foreign_currency_amount', 14, 2)->default(0.00);
                $table->decimal('lkr_gross_income', 14, 2)->default(0.00);
                $table->decimal('allocated_expenses', 14, 2)->default(0.00);
                $table->decimal('net_export_profit', 14, 2)->default(0.00);
                $table->boolean('remitted_through_sl_bank')->default(false);
                $table->string('bank_remittance_reference', 120)->nullable();
                $table->date('remittance_date')->nullable();
                $table->boolean('has_signed_contract')->default(false);
                $table->boolean('has_invoice')->default(false);
                $table->boolean('has_bank_advice')->default(false);
                $table->boolean('has_utilisation_proof')->default(false);
                $table->boolean('is_eligible_15_percent')->default(false);
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tax_review_checklists')) {
            Schema::create('tax_review_checklists', function (Blueprint $table) {
                $table->id();
                $table->string('tax_year', 20)->index();
                $table->string('item_key', 80);
                $table->string('title', 255);
                $table->string('section_ref', 50)->default('Section 8');
                $table->string('status', 30)->default('pending');
                $table->string('evidence_reference', 255)->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('verified_at')->nullable();
                $table->timestamps();

                $table->unique(['tax_year', 'item_key']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_review_checklists');
        Schema::dropIfExists('tax_service_export_contracts');
        Schema::dropIfExists('tax_loss_carryforwards');
        Schema::dropIfExists('tax_fixed_assets');
        Schema::dropIfExists('tax_revenue_reviews');
    }
};
