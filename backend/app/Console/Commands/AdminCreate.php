<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\AdminPassword;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class AdminCreate extends Command
{
    protected $signature = 'admin:create {email : Login email} {--name= : Display name}';

    protected $description = 'Create an admin account (password is entered at a hidden prompt, never as an argument)';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));

        if (Validator::make(['email' => $email], ['email' => ['required', 'email', 'max:254']])->fails()) {
            $this->error('Enter a valid email address.');

            return self::FAILURE;
        }

        if (User::query()->where('email', $email)->exists()) {
            $this->error('A user with this email already exists. Use admin:reset-password to change its password.');

            return self::FAILURE;
        }

        $name = trim((string) ($this->option('name') ?: $this->ask('Display name')));

        if ($name === '' || mb_strlen($name) > 120) {
            $this->error('A display name of 1–120 characters is required.');

            return self::FAILURE;
        }

        $password = $this->promptForPassword();

        if ($password === null) {
            return self::FAILURE;
        }

        $user = new User(['name' => $name, 'email' => $email, 'password' => $password]);
        $user->is_admin = true;
        $user->save();

        $this->info("Admin account created for {$email}.");

        return self::SUCCESS;
    }

    private function promptForPassword(): ?string
    {
        $password = (string) $this->secret('Password (min '.AdminPassword::MIN_LENGTH.' characters, mixed case, with a number)');
        $validator = Validator::make(['password' => $password], ['password' => ['required', AdminPassword::rule()]]);

        if ($validator->fails()) {
            $this->error($validator->errors()->first('password'));

            return null;
        }

        if ($password !== (string) $this->secret('Confirm password')) {
            $this->error('The passwords do not match.');

            return null;
        }

        return $password;
    }
}
