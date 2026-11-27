<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('extra_works', function (Blueprint $table) {
            if (! Schema::hasColumn('extra_works', 'day_type')) {
                $table->string('day_type', 20)->default('full_day')->after('work_location');
            }
            if (! Schema::hasColumn('extra_works', 'attachment_path')) {
                $table->string('attachment_path')->nullable()->after('reason');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('extra_works', function (Blueprint $table) {
            if (Schema::hasColumn('extra_works', 'attachment_path')) {
                $table->dropColumn('attachment_path');
            }
            if (Schema::hasColumn('extra_works', 'day_type')) {
                $table->dropColumn('day_type');
            }
        });
    }
};
