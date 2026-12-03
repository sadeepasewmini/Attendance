<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->enum('type', ['income', 'expense'])->index();
            $table->string('code', 50)->nullable()->unique();
            $table->boolean('is_system')->default(false);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('finance_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('finance_categories')->cascadeOnDelete();
            $table->enum('type', ['income', 'expense'])->index();
            $table->date('transaction_date')->index();
            $table->decimal('amount', 14, 2);
            $table->string('description', 255);
            $table->string('reference_number', 100)->nullable()->index();
            $table->date('accounting_month')->index();
            $table->string('source', 50)->default('manual');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_transactions');
        Schema::dropIfExists('finance_categories');
    }
};
