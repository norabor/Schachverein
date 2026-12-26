<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** REQ-015: import the existing member list from a CSV file. */
class MemberImportTest extends TestCase
{
    use RefreshDatabase;

    private function upload(string $csv): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('members.csv', $csv);
    }

    public function test_members_are_created_and_invalid_rows_are_reported_and_skipped(): void
    {
        $this->signIn(Role::Administrator);
        Member::factory()->create(['member_number' => '3']);

        $csv = "member_number,first_name,last_name,birth_date,email,nationality,iban\n"
            ."1,Anna,Schmidt,2001-04-05,anna@example.com,DE/UA,DE89370400440532013000\n"
            ."2,Bernd,Fehler,2099-01-01,bernd@example.com,,\n"
            ."3,Carla,Doppelt,,,,\n"
            .",Dora,Ohnenummer,,,,\n"
            ."\n"
            ."5,Emil,Gut,,,,\n";

        $this->post('/import', ['file' => $this->upload($csv)])->assertRedirect('/import');

        $result = session('import_result');
        $this->assertSame(2, $result['imported']);
        $this->assertSame([3, 4, 5], array_column($result['skipped'], 'line'));
        $this->assertSame(['The birth date cannot be in the future.'], $result['skipped'][0]['errors']);

        $anna = Member::firstWhere('member_number', '1');
        $this->assertSame('Schmidt', $anna->last_name);
        $this->assertEqualsCanonicalizing(['DE', 'UA'], $anna->nationalityCodes());
        $this->assertSame('DE89370400440532013000', $anna->bankAccount->iban);
        $this->assertSame('Anna Schmidt', $anna->bankAccount->account_holder);
        $this->assertDatabaseMissing('members', ['last_name' => 'Fehler']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'member.imported', 'auditable_id' => $anna->id]);

        $this->get('/import')->assertSee('2 imported')->assertSee('3 skipped');
    }

    public function test_excel_files_with_german_headings_are_understood(): void
    {
        $this->signIn(Role::Administrator);

        $csv = "Mitgliedsnummer;Vorname;Nachname;Straße;PLZ;Ort;Land;Geburtsdatum;Geschlecht;Eintritt;Austritt;Staatsangehörigkeit;Bemerkung\r\n"
            ."0815;Jürgen;Müller;Hauptstraße 5;10115;Berlin;Deutschland;31.12.1980;m;01.01.2000;;Deutschland;netter Kerl\r\n"
            ."0816;Özlem;Kaya;;1010;Wien;Österreich;05.06.1990;w;01.01.2005;31.12.2020;AT/TR;\r\n";

        $this->post('/import', ['file' => $this->upload(mb_convert_encoding($csv, 'Windows-1252', 'UTF-8'))])->assertRedirect();

        $result = session('import_result');
        $this->assertSame(2, $result['imported'], json_encode($result));
        $this->assertSame(['Bemerkung'], $result['ignored_columns']);

        $juergen = Member::firstWhere('member_number', '0815');
        $this->assertSame('Müller', $juergen->last_name);
        $this->assertSame('1980-12-31', $juergen->birth_date->toDateString());
        $this->assertSame('male', $juergen->gender->value);

        $oezlem = Member::firstWhere('member_number', '0816');
        $this->assertSame('AT', $oezlem->country);
        $this->assertTrue($oezlem->isArchived());
        $this->assertEqualsCanonicalizing(['AT', 'TR'], $oezlem->nationalityCodes());
    }

    public function test_a_file_without_member_number_column_is_refused(): void
    {
        $this->signIn(Role::Administrator);

        $this->post('/import', ['file' => $this->upload("first_name,last_name\nAnna,Schmidt\n")])
            ->assertSessionHasErrors('file');
        $this->assertSame(0, Member::count());
    }

    public function test_the_template_can_be_downloaded(): void
    {
        $this->signIn(Role::Administrator);

        $response = $this->get('/import/template')->assertOk();
        $this->assertStringContainsString('member_number;first_name;last_name', $response->streamedContent());
    }

    public function test_only_the_administrator_can_import(): void
    {
        $this->signIn(Role::Treasurer);

        $this->post('/import', ['file' => $this->upload("member_number\n1\n")])->assertForbidden();
        $this->assertSame(0, Member::count());
    }
}
