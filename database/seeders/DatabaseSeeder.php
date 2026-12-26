<?php

namespace Database\Seeders;

use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo data for local development only. Never run on the live server.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->administrator()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
        ]);
        User::factory()->treasurer()->create([
            'name' => 'Treasurer',
            'email' => 'treasurer@example.com',
        ]);
        User::factory()->create([
            'name' => 'Board Member',
            'email' => 'board@example.com',
        ]);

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
