<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\FamilyGroup;
use App\Models\Member;
use App\Models\User;
use App\Services\MemberService;
use Illuminate\Database\Seeder;

/** Demo data for local development only. Never run this on the live server. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DatabaseSeeder::class);

        foreach ([['admin', Role::Admin, 'Ada Admin'], ['treasurer', Role::Treasurer, 'Kai Kasse'], ['board', Role::Board, 'Viktor Vorstand']] as [$name, $role, $full]) {
            User::firstOrCreate(['email' => "$name@example.com"], ['name' => $full, 'password' => 'Demo-Passwort-2027!', 'role' => $role, 'active' => true]);
        }
        if (Member::exists()) {
            return;
        }

        $service = app(MemberService::class);
        $family = FamilyGroup::create(['name' => 'Familie Schneider']);
        $year = (int) date('Y');
        $demo = [
            ['member_number' => '1001', 'first_name' => 'Anna', 'last_name' => 'Schneider', 'birth_date' => '1982-04-12', 'email' => 'anna.schneider@example.org',
                'iban' => 'DE89370400440532013000', 'bic' => 'COBADEFFXXX', 'bank_name' => 'Commerzbank', 'family_group_id' => $family->id, 'nationalities' => ['DE']],
            ['member_number' => '1002', 'first_name' => 'Jonas', 'last_name' => 'Schneider', 'birth_date' => ($year - 15).'-09-01', 'family_group_id' => $family->id,
                'mother_name' => 'Anna Schneider', 'email_mother' => 'anna.schneider@example.org', 'nationalities' => ['DE']],
            ['member_number' => '1003', 'first_name' => 'Lea', 'last_name' => 'Schneider', 'birth_date' => ($year - 9).'-02-20', 'family_group_id' => $family->id, 'nationalities' => ['DE', 'FR']],
            ['member_number' => '1004', 'first_name' => 'Mehmet', 'last_name' => 'Yılmaz', 'birth_date' => '1975-11-30', 'bonn_pass' => true, 'nationalities' => ['DE', 'TR'],
                'fide_id' => '24612345', 'fide_nation' => 'GER', 'phone' => '+49 228 123456'],
            ['member_number' => '1005', 'first_name' => 'Sophie', 'last_name' => 'Müller', 'birth_date' => '2003-07-07', 'reduced_reason' => 'student',
                'reduced_valid_until' => ($year).'-09-30', 'entry_date' => $year.'-03-15'],
            ['member_number' => '1006', 'first_name' => 'Günter', 'last_name' => 'Weiß', 'birth_date' => '1950-01-05', 'membership_type' => 'passive',
                'comments' => "Gründungsmitglied.\nMöchte Post nur per Brief."],
            ['member_number' => '1007', 'first_name' => 'Petra', 'last_name' => 'Klein', 'birth_date' => '1968-03-03', 'leave_date' => ($year - 1).'-12-31', 'entry_date' => '2010-01-01'],
        ];
        foreach ($demo as $row) {
            $service->create($row + ['street' => 'Musterstraße 1', 'zip' => '53111', 'city' => 'Bonn', 'entry_date' => '2018-01-01']);
        }
        Member::factory()->count(25)->create();
    }
}
