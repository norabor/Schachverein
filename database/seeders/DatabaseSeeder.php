<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo data for local development only. Never run on the live server.
 *
 * Safe to run more than once: accounts are created only if missing and
 * demo members only while the register is empty. To start over, run
 * `php artisan migrate:fresh --seed`.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['Admin', 'admin@example.com', Role::Administrator],
            ['Treasurer', 'treasurer@example.com', Role::Treasurer],
            ['Board Member', 'board@example.com', Role::BoardMember],
        ];

        foreach ($accounts as [$name, $email, $role]) {
            if (! User::where('email', $email)->exists()) {
                User::factory()->create(['name' => $name, 'email' => $email, 'role' => $role]);
            }
        }

        if (Member::exists()) {
            $this->command?->info('Members already exist, demo members skipped.');

            return;
        }

        Member::factory(40)->create()->each(function (Member $member) {
            $member->nationalities()->create(['country_code' => 'DE']);
            $member->bankAccount()->create([
                'iban' => 'DE89370400440532013000',
                'bic' => 'COBADEFFXXX',
                'bank_name' => 'Commerzbank',
                'account_holder' => $member->fullName(),
            ]);
        });
        Member::factory(10)->minor()->create();
        Member::factory(5)->archived()->create();
    }
}
