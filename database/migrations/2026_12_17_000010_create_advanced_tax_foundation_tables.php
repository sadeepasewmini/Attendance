<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tax_financial_years')) {
            Schema::create('tax_financial_years', function (Blueprint $table) {
                $table->id();
                $table->string('year_label', 20)->unique();
                $table->date('start_date');
                $table->date('end_date');
                $table->string('status', 30)->default('open')->index();
                $table->decimal('opening_loss_balance', 14, 2)->default(0.00);
                $table->decimal('opening_credit_balance', 14, 2)->default(0.00);
                $table->string('rule_version', 40)->default('v2025.1');
                $table->boolean('legislation_verified')->default(false);
                $table->text('notes')->nullable();
                $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('finalized_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tax_income_classifications')) {
            Schema::create('tax_income_classifications', function (Blueprint $table) {
                $table->id();
                $table->string('tax_year', 20)->index();
                $table->foreignId('finance_transaction_id')->nullable()->constrained('finance_transactions')->nullOnDelete();
                $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
                $table->string('income_reference', 100)->nullable();
                $table->string('customer_name', 150);
                $table->string('customer_country', 100)->default('Sri Lanka');
                $table->string('service_description', 255);
                $table->string('income_category', 60)->default('local_service');
                $table->string('currency_code', 10)->default('LKR');
                $table->decimal('foreign_amount', 14, 2)->default(0.00);
                $table->decimal('exchange_rate', 12, 6)->default(1.000000);
                $table->decimal('lkr_amount', 14, 2)->default(0.00);
                $table->date('payment_date')->nullable();
                $table->string('bank_reference', 120)->nullable();
                $table->date('recognition_date')->nullable();
                $table->decimal('recognised_amount', 14, 2)->default(0.00);
                $table->boolean('utilised_outside_sl')->default(false);
                $table->string('utilisation_location', 150)->nullable();
                $table->boolean('remitted_through_sl_bank')->default(false);
                $table->decimal('qualifying_amount', 14, 2)->default(0.00);
                $table->string('eligibility_status', 40)->default('not_reviewed');
                $table->string('tax_review_status', 40)->default('pending');
                $table->text('notes')->nullable();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tax_rnd_marketing_reviews')) {
            Schema::create('tax_rnd_marketing_reviews', function (Blueprint $table) {
                $table->id();
                $table->string('tax_year', 20)->index();
                $table->string('review_type', 20)->default('rnd'); // rnd | marketing
                $table->string('project_or_campaign_name', 200);
                $table->text('description')->nullable();
                $table->string('technical_objective_or_purpose', 255)->nullable();
                $table->string('supplier', 150)->nullable();
                $table->date('period_start')->nullable();
                $table->date('period_end')->nullable();
                $table->decimal('actual_expenditure', 14, 2)->default(0.00);
                $table->decimal('recommended_deduction', 14, 2)->default(0.00);
                $table->decimal('approved_deduction', 14, 2)->default(0.00);
                $table->string('eligibility_status', 40)->default('pending_review');
                $table->string('legal_reference', 120)->nullable();
                $table->string('evidence_reference', 255)->nullable();
                $table->text('reviewer_notes')->nullable();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('tax_adjustments')) {
            Schema::table('tax_adjustments', function (Blueprint $table) {
                if (! Schema::hasColumn('tax_adjustments', 'adjustment_reference')) {
                    $table->string('adjustment_reference', 60)->nullable()->after('assessment_id');
                }
                if (! Schema::hasColumn('tax_adjustments', 'adjustment_category')) {
                    $table->string('adjustment_category', 60)->nullable()->after('type');
                }
                if (! Schema::hasColumn('tax_adjustments', 'legal_reference')) {
                    $table->string('legal_reference', 150)->nullable()->after('amount');
                }
                if (! Schema::hasColumn('tax_adjustments', 'supporting_evidence')) {
                    $table->string('supporting_evidence', 255)->nullable()->after('legal_reference');
                }
                if (! Schema::hasColumn('tax_adjustments', 'status')) {
                    $table->string('status', 30)->default('draft')->after('notes');
                }
                if (! Schema::hasColumn('tax_adjustments', 'prepared_by')) {
                    $table->foreignId('prepared_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('tax_adjustments', 'reviewed_by')) {
                    $table->foreignId('reviewed_by')->nullable()->after('prepared_by')->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('tax_adjustments', 'approved_by')) {
                    $table->foreignId('approved_by')->nullable()->after('reviewed_by')->constrained('users')->nullOnDelete();
                }
            });
        }

        if (Schema::hasTable('tax_revenue_reviews')) {
            Schema::table('tax_revenue_reviews', function (Blueprint $table) {
                if (! Schema::hasColumn('tax_revenue_reviews', 'project_id')) {
                    $table->foreignId('project_id')->nullable()->after('assessment_id')->constrained('projects')->nullOnDelete();
                }
                if (! Schema::hasColumn('tax_revenue_reviews', 'contract_asset')) {
                    $table->decimal('contract_asset', 14, 2)->default(0.00)->after('taxable_income_recognised');
                }
                if (! Schema::hasColumn('tax_revenue_reviews', 'contract_liability')) {
                    $table->decimal('contract_liability', 14, 2)->default(0.00)->after('contract_asset');
                }
            });
        }

        if (Schema::hasTable('tax_evidence_documents')) {
            Schema::table('tax_evidence_documents', function (Blueprint $table) {
                if (! Schema::hasColumn('tax_evidence_documents', 'tax_year')) {
                    $table->string('tax_year', 20)->nullable()->index()->after('id');
                }
                if (! Schema::hasColumn('tax_evidence_documents', 'document_version')) {
                    $table->unsignedInteger('document_version')->default(1)->after('file_size');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_rnd_marketing_reviews');
        Schema::dropIfExists('tax_income_classifications');
        Schema::dropIfExists('tax_financial_years');
    }
};
