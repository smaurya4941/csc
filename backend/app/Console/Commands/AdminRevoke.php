<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class AdminRevoke extends Command
{
    protected $signature = 'admin:revoke {email : Admin email}';

    protected $description = 'Remove admin access from an account (the user row is kept for note authorship history)';

    public function handle(): int
    {
        $user = User::query()->where('email', strtolower(trim((string) $this->argument('email'))))->where('is_admin', true)->first();

        if (! $user) {
            $this->error('No admin account with that email.');

            return self::FAILURE;
        }

        $user->forceFill(['is_admin' => false])->save();
        $this->info('Admin access revoked. Existing sessions lose access immediately.');

        return self::SUCCESS;
    }
}
