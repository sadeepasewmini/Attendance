<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('employee_id')->unique(); // e.g. EMP-1001
            $table->string('full_name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->string('job_position');
            $table->date('joining_date');
            $table->foreignId('assigned_shift_id')->nullable()->constrained('shifts')->nullOnDelete();
            $table->enum('status', ['active', 'inactive', 'suspended'])->default('active')->index();
            $table->unsignedInteger('annual_leave_quota')->default(15);
            $table->unsignedInteger('sick_leave_quota')->default(10);
            $table->unsignedInteger('casual_leave_quota')->default(10);
            $table->string('profile_photo')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
