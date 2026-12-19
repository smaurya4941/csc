<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\AdminPassword;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class AdminResetPassword extends Command
{
    protected $signature = 'admin:reset-password {email : Admin email}';

    protected $description = 'Set a new password for an admin (recovery path: password-reset email is disabled)';

    public function handle(): int
    {
        $user = User::query()->where('email', strtolower(trim((string) $this->argument('email'))))->where('is_admin', true)->first();

        if (! $user) {
            $this->error('No admin account with that email.');

            return self::FAILURE;
        }

        $password = (string) $this->secret('New password');
        $validator = Validator::make(['password' => $password], ['password' => ['required', AdminPassword::rule()]]);

        if ($validator->fails()) {
            $this->error($validator->errors()->first('password'));

            return self::FAILURE;
        }

        if ($password !== (string) $this->secret('Confirm new password')) {
            $this->error('The passwords do not match.');

            return self::FAILURE;
        }

        // A new password hash also invalidates the user's existing sessions.
        $user->forceFill(['password' => $password])->save();
        $this->info('Password updated.');

        return self::SUCCESS;
    }
}
