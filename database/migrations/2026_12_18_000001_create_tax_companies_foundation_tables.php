<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('organization_types')) {
            Schema::create('organization_types', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120)->unique();
                $table->string('slug', 120)->unique();
                $table->text('description')->nullable();
                $table->boolean('is_system')->default(false);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('companies')) {
            Schema::create('companies', function (Blueprint $table) {
                $table->id();
                $table->string('legal_name', 200);
                $table->string('registration_no', 100)->nullable();
                $table->foreignId('organization_type_id')
                    ->constrained('organization_types')
                    ->restrictOnDelete();
                $table->string('country', 100)->default('Sri Lanka');
                $table->string('tax_jurisdiction', 120)->default('Sri Lanka (IRD)');
                $table->string('tin', 80)->nullable();
                $table->string('main_business_activity', 255)->nullable();
                $table->unsignedTinyInteger('financial_year_start_month')->default(4);
                $table->boolean('applies_local_income')->default(true);
                $table->boolean('applies_foreign_income')->default(false);
                $table->boolean('applies_service_export')->default(false);
                $table->string('registration_status', 60)->default('registered');
                $table->string('exemption_status', 60)->default('none');
                $table->string('exemption_legal_reference', 255)->nullable();
                $table->boolean('is_active')->default(true);
                $table->boolean('is_default')->default(false);
                $table->timestamps();

                $table->index(['is_active', 'is_default']);
            });
        }

        if (! Schema::hasTable('company_user')) {
            Schema::create('company_user', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->string('role', 60)->default('viewer');
                $table->timestamps();

                $table->unique(['user_id', 'company_id']);
                $table->index(['company_id', 'role']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('company_user');
        Schema::dropIfExists('companies');
        Schema::dropIfExists('organization_types');
    }
};
