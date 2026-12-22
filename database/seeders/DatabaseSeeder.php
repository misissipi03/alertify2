<?php

namespace Database\Seeders;

use App\Models\Account;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed demo accounts and reports. Local development only: the demo
     * password is public.
     */
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            $this->command?->error('Demo data is only for local development. Nothing was seeded.');

            return;
        }

        foreach (['admin' => 'admin', 'user' => 'user'] as $name => $role) {
            Account::firstOrCreate(
                ['email' => "{$name}@alertify.test"],
                ['name' => ucfirst($name), 'password' => Hash::make('password'), 'role' => $role],
            );
        }

        $this->call(ReportSeeder::class);
    }
}
