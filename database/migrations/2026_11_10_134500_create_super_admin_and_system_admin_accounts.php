<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Ensure System Admin account is role 'admin'
        DB::table('users')
            ->where('email', 'admin@attendance.com')
            ->orWhere('id', 23)
            ->update([
                'name' => 'System Admin',
                'role' => 'admin',
                'password' => Hash::make('password'),
                'status' => 'active',
            ]);

        // 2. Ensure distinct Super Admin account exists with role 'super_admin'
        $superAdmin = DB::table('users')->where('email', 'superadmin@attendance.com')->first();

        if ($superAdmin) {
            DB::table('users')
                ->where('id', $superAdmin->id)
                ->update([
                    'name' => 'Super Admin',
                    'role' => 'super_admin',
                    'password' => Hash::make('password'),
                    'status' => 'active',
                    'phone' => '+94 77 100 0000',
                    'updated_at' => now(),
                ]);
        } else {
            DB::table('users')->insert([
                'name' => 'Super Admin',
                'email' => 'superadmin@attendance.com',
                'password' => Hash::make('password'),
                'role' => 'super_admin',
                'phone' => '+94 77 100 0000',
                'status' => 'active',
                'email_verified_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('users')->where('email', 'superadmin@attendance.com')->delete();
    }
};
