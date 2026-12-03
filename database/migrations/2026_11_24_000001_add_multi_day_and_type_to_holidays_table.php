<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('holidays', function (Blueprint $table) {
            $table->dropUnique('holidays_date_unique');
            $table->date('date')->nullable()->change();
            $table->date('start_date')->nullable()->after('name')->index();
            $table->date('end_date')->nullable()->after('start_date')->index();
            $table->string('type', 30)->default('public')->after('end_date')->index();
            $table->string('status', 20)->default('active')->after('type')->index();
            $table->foreignId('created_by')->nullable()->after('description')->constrained('users')->nullOnDelete();
        });

        // Safely backfill existing records
        DB::table('holidays')->whereNull('start_date')->update([
            'start_date' => DB::raw('`date`'),
            'end_date' => DB::raw('`date`'),
            'type' => 'public',
            'status' => 'active',
        ]);
    }

    public function down(): void
    {
        Schema::table('holidays', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
            $table->dropColumn(['created_by', 'status', 'type', 'end_date', 'start_date']);
            $table->unique('date', 'holidays_date_unique');
        });
    }
};
