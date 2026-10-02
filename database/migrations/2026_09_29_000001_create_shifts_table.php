<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->enum('type', ['day', 'night', 'custom'])->default('day');
            $table->time('start_time'); // e.g. 08:00:00 or 20:00:00
            $table->time('end_time');   // e.g. 17:00:00 or 05:00:00
            $table->unsignedInteger('grace_period')->default(15); // minutes
            $table->unsignedInteger('break_duration')->default(60); // minutes
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shifts');
    }
};
