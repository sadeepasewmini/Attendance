<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('customers')) {
            Schema::create('customers', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->unsignedBigInteger('company_id');
                $table->string('name', 200);
                $table->string('email', 190)->nullable();
                $table->json('cc_emails')->nullable();
                $table->text('address')->nullable();
                $table->string('tax_vat_no', 100)->nullable();
                $table->string('country', 100)->default('Sri Lanka');
                $table->string('default_currency', 3)->default('LKR');
                $table->unsignedSmallInteger('payment_terms_days')->default(14);
                $table->text('notes')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['company_id', 'is_active']);
                $table->index(['company_id', 'name']);
            });
        }

        if (! Schema::hasTable('invoice_series')) {
            Schema::create('invoice_series', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->unsignedBigInteger('company_id');
                $table->string('name', 120);
                $table->string('prefix', 40);
                $table->unsignedBigInteger('next_number')->default(1);
                $table->unsignedTinyInteger('padding')->default(4);
                $table->boolean('reset_annually')->default(false);
                $table->boolean('is_default')->default(false);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['company_id', 'prefix']);
                $table->index(['company_id', 'is_active', 'is_default']);
            });
        }

        if (! Schema::hasTable('invoice_tax_codes')) {
            Schema::create('invoice_tax_codes', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->unsignedBigInteger('company_id');
                $table->string('code', 40);
                $table->string('name', 150);
                $table->string('tax_type', 40)->default('vat'); // vat, sscl, zero_rated, exempt, other
                $table->decimal('rate_percent', 6, 3)->default(0);
                $table->date('effective_from');
                $table->date('effective_to')->nullable();
                $table->string('legal_reference', 255)->nullable();
                $table->string('verification_status', 40)->default('needs_verification'); // verified, needs_verification
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['company_id', 'code', 'effective_from'], 'invoice_tax_codes_company_code_from_unique');
                $table->index(['company_id', 'is_active', 'effective_from']);
            });
        }

        if (! Schema::hasTable('invoice_settings')) {
            Schema::create('invoice_settings', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->unsignedBigInteger('company_id')->unique();
                $table->unsignedSmallInteger('default_payment_terms_days')->default(14);
                $table->text('bank_details')->nullable();
                $table->text('legal_footer_text')->nullable();
                $table->boolean('legal_wording_verified')->default(false);
                $table->string('email_subject_template', 255)->nullable();
                $table->text('email_body_template')->nullable();
                $table->unsignedSmallInteger('reminder_before_days')->default(3);
                $table->unsignedSmallInteger('reminder_overdue_days')->default(7);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('invoices')) {
            Schema::create('invoices', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->unsignedBigInteger('company_id');
                $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
                $table->foreignId('series_id')->constrained('invoice_series')->restrictOnDelete();
                $table->unsignedBigInteger('project_id')->nullable();
                $table->unsignedBigInteger('service_export_contract_id')->nullable();
                $table->string('invoice_number', 60)->nullable();
                $table->string('status', 30)->default('draft');
                $table->date('issue_date')->nullable();
                $table->date('due_date')->nullable();
                $table->string('currency', 3)->default('LKR');
                $table->decimal('exchange_rate', 14, 6)->default(1.000000);
                $table->string('exchange_rate_source', 150)->nullable();
                $table->date('exchange_rate_date')->nullable();
                $table->decimal('subtotal', 16, 2)->default(0);
                $table->decimal('discount_total', 16, 2)->default(0);
                $table->decimal('tax_total', 16, 2)->default(0);
                $table->json('tax_breakdown')->nullable();
                $table->decimal('total', 16, 2)->default(0);
                $table->decimal('lkr_total', 16, 2)->default(0);
                $table->decimal('amount_paid', 16, 2)->default(0);
                $table->decimal('wht_deducted_total', 16, 2)->default(0);
                $table->text('notes')->nullable();
                $table->text('terms')->nullable();
                $table->json('snapshot')->nullable();
                $table->string('pdf_path', 255)->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('issued_by')->nullable();
                $table->timestamp('issued_at')->nullable();
                $table->unsignedBigInteger('cancelled_by')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->text('cancellation_reason')->nullable();
                $table->boolean('is_locked')->default(false);
                $table->timestamps();

                $table->unique(['company_id', 'invoice_number']);
                $table->index(['company_id', 'status', 'due_date']);
                $table->index(['company_id', 'customer_id']);
            });
        }

        if (! Schema::hasTable('invoice_items')) {
            Schema::create('invoice_items', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
                $table->unsignedInteger('sort_order')->default(0);
                $table->string('description', 500);
                $table->decimal('quantity', 12, 3)->default(1);
                $table->decimal('unit_price', 16, 2)->default(0);
                $table->decimal('discount_amount', 16, 2)->default(0);
                $table->foreignId('tax_code_id')->nullable()->constrained('invoice_tax_codes')->nullOnDelete();
                $table->decimal('tax_rate_percent', 6, 3)->default(0);
                $table->decimal('tax_amount', 16, 2)->default(0);
                $table->decimal('line_subtotal', 16, 2)->default(0);
                $table->decimal('line_total', 16, 2)->default(0);
                $table->timestamps();

                $table->index(['invoice_id', 'sort_order']);
            });
        }

        if (! Schema::hasTable('invoice_payments')) {
            Schema::create('invoice_payments', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->unsignedBigInteger('company_id');
                $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
                $table->date('payment_date');
                $table->decimal('amount', 16, 2);
                $table->decimal('lkr_amount', 16, 2);
                $table->string('payment_method', 60)->default('bank_transfer');
                $table->string('reference', 150)->nullable();
                $table->boolean('wht_deducted')->default(false);
                $table->decimal('wht_amount', 16, 2)->default(0);
                $table->string('wht_certificate_no', 120)->nullable();
                $table->unsignedBigInteger('finance_transaction_id')->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('recorded_by')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'invoice_id']);
                $table->index(['company_id', 'payment_date']);
            });
        }

        if (! Schema::hasTable('credit_notes')) {
            Schema::create('credit_notes', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->unsignedBigInteger('company_id');
                $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
                $table->string('credit_note_number', 60);
                $table->date('issue_date');
                $table->text('reason');
                $table->decimal('subtotal', 16, 2)->default(0);
                $table->decimal('tax_total', 16, 2)->default(0);
                $table->decimal('total', 16, 2)->default(0);
                $table->decimal('lkr_total', 16, 2)->default(0);
                $table->string('status', 30)->default('issued');
                $table->json('snapshot')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'credit_note_number']);
                $table->index(['company_id', 'invoice_id']);
            });
        }

        if (! Schema::hasTable('invoice_deliveries')) {
            Schema::create('invoice_deliveries', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->unsignedBigInteger('company_id');
                $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
                $table->string('recipient_to', 190);
                $table->json('recipient_cc')->nullable();
                $table->string('subject', 255);
                $table->text('body')->nullable();
                $table->string('delivery_type', 40)->default('invoice'); // invoice, resend, reminder, test
                $table->string('status', 30)->default('queued'); // queued, sent, failed, bounced
                $table->timestamp('sent_at')->nullable();
                $table->timestamp('opened_at')->nullable();
                $table->text('error_message')->nullable();
                $table->unsignedSmallInteger('attempts')->default(0);
                $table->unsignedBigInteger('sent_by')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'invoice_id']);
                $table->index(['company_id', 'status']);
            });
        }

        if (! Schema::hasTable('invoice_audit_logs')) {
            Schema::create('invoice_audit_logs', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->unsignedBigInteger('company_id');
                $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('action', 60);
                $table->string('from_status', 30)->nullable();
                $table->string('to_status', 30)->nullable();
                $table->text('reason')->nullable();
                $table->json('metadata')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['company_id', 'invoice_id']);
                $table->index(['invoice_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_audit_logs');
        Schema::dropIfExists('invoice_deliveries');
        Schema::dropIfExists('credit_notes');
        Schema::dropIfExists('invoice_payments');
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('invoice_settings');
        Schema::dropIfExists('invoice_tax_codes');
        Schema::dropIfExists('invoice_series');
        Schema::dropIfExists('customers');
    }
};
