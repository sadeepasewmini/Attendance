<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class MakeSuperAdminCommand extends Command
{
    protected $signature = 'user:make-super-admin {email : The email address of the user to promote}';

    protected $description = 'Promote a user to Super Admin with exclusive access to the Finance Portal';

    public function handle(): int
    {
        $email = $this->argument('email');
        $user = User::where('email', $email)->first();

        if (! $user) {
            $this->error("User with email [{$email}] not found.");

            return self::FAILURE;
        }

        $user->role = 'super_admin';
        $user->is_super_admin = true;
        $user->save();

        $this->info("User [{$user->name} <{$user->email}>] is now a Super Admin.");

        return self::SUCCESS;
    }
}
