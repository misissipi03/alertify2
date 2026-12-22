<?php

namespace App\Console\Commands;

use App\Models\Account;
use Illuminate\Console\Command;

class PromoteAccount extends Command
{
    protected $signature = 'account:promote {email : Email of an existing account}';

    protected $description = 'Make an existing account an administrator';

    public function handle(): int
    {
        $account = Account::firstWhere('email', $this->argument('email'));

        if (! $account) {
            $this->error('No account has that email. Sign up first, then run this again.');

            return self::FAILURE;
        }

        $account->forceFill(['role' => 'admin'])->save();
        $this->info("{$account->email} is now an administrator.");

        return self::SUCCESS;
    }
}
