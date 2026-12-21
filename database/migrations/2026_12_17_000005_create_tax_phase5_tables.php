<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tax_evidence_documents')) {
            Schema::create('tax_evidence_documents', function (Blueprint $table) {
                $table->id();
                $table->string('tax_year', 20)->index();
                $table->foreignId('assessment_id')->nullable()->constrained('tax_assessments')->nullOnDelete();
                $table->string('document_type', 50)->default('other');
                $table->string('title', 200);
                $table->string('file_path', 255);
                $table->string('original_filename', 255);
                $table->string('mime_type', 120)->nullable();
                $table->unsignedBigInteger('file_size')->default(0);
                $table->text('notes')->nullable();
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_evidence_documents');
    }
};
