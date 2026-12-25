<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class ResetAdminPassword extends Command
{
    protected $signature = 'shelfvault:reset-password';

    protected $description = 'Set a new password for the ShelfVault admin account';

    public function handle(): int
    {
        $user = User::query()->oldest('id')->first();

        if (! $user) {
            $this->error('No admin account exists yet. Finish the installation first.');

            return self::FAILURE;
        }

        $this->info('Admin login: '.$user->login);

        // Asked interactively only: an argument would stay in the shell history.
        $password = (string) $this->secret('New password (12 characters or more)');

        if (mb_strlen($password) < 12 || strlen($password) > 128) {
            $this->error('The password must be between 12 and 128 characters.');

            return self::FAILURE;
        }

        if ($password !== (string) $this->secret('Repeat the new password')) {
            $this->error('The two passwords do not match.');

            return self::FAILURE;
        }

        $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
        $this->info('Password changed.');

        return self::SUCCESS;
    }
}
