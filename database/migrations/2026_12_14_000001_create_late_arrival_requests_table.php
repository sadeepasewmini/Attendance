<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('late_arrival_requests')) {
            Schema::create('late_arrival_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->foreignId('attendance_id')->nullable()->constrained('attendance')->nullOnDelete();
                $table->date('attendance_date');
                $table->time('expected_arrival_time');
                $table->string('reason_category', 100);
                $table->text('reason_explanation')->nullable();
                $table->string('attachment_path')->nullable();
                $table->enum('status', ['pending', 'approved', 'rejected', 'cancelled'])->default('pending');
                $table->text('admin_notes')->nullable();
                $table->foreignId('actioned_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('actioned_at')->nullable();
                $table->timestamps();

                $table->index(['employee_id', 'attendance_date', 'status'], 'lar_emp_date_status_idx');
                $table->index(['attendance_date', 'status'], 'lar_date_status_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('late_arrival_requests');
    }
};
