<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\FeeYear;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** REQ-015 and REQ-018: JSON export and import of all tables, member CSV import. */
class ExchangeTest extends TestCase
{
    use RefreshDatabase;

    public function test_export_all_tables_without_secrets(): void
    {
        $this->actingAsRole(Role::Board);
        Member::factory()->create(['iban' => 'DE89370400440532013000']);
        FeeYear::createWithDefaults(2027);
        $data = json_decode($this->get('/api/v1/exports/all')->assertOk()->streamedContent(), true);
        $this->assertSame(1, $data['format_version']);
        $this->assertSame('all', $data['table']);
        $this->assertArrayHasKey('exported_at', $data);
        $tables = collect($data['tables'])->keyBy('table');
        $this->assertSame('DE89370400440532013000', $tables['members']['rows'][0]['iban']);
        $this->assertCount(6, $tables['fee_categories']['rows']);
        $user = $tables['users']['rows'][0];
        $this->assertArrayNotHasKey('password', $user);
        $this->assertArrayNotHasKey('two_factor_secret', $user);
        $this->assertFalse(AuditLog::where('action', 'like', 'export.%')->exists());
    }

    public function test_import_preview_saves_nothing_then_confirm_imports_valid_rows(): void
    {
        $this->actingAsRole(Role::Admin);
        Member::factory()->create(['member_number' => '1', 'first_name' => 'Alt']);
        $file = UploadedFile::fake()->createWithContent('members.json', json_encode([
            'format_version' => 1, 'table' => 'members', 'exported_at' => now()->toIso8601String(),
            'rows' => [
                ['member_number' => '1', 'first_name' => 'Neu'],
                ['member_number' => '2', 'first_name' => 'Zwei', 'nationalities' => ['DE']],
                ['member_number' => '3', 'iban' => 'DE00123'],
            ],
        ]));
        $preview = $this->post('/api/v1/imports/json', ['file' => $file, 'table' => 'members'], ['Accept' => 'application/json'])->assertOk()->json('data');
        $this->assertSame([1, 1, 1], [$preview['tables'][0]['added'], $preview['tables'][0]['changed'], $preview['tables'][0]['rejected']]);
        $this->assertSame(1, Member::count());

        $this->postJson("/api/v1/imports/{$preview['import_id']}/confirm", ['on_conflict' => 'update'])->assertOk();
        $this->assertSame(2, Member::count());
        $this->assertSame('Neu', Member::where('member_number', '1')->value('first_name'));
        $this->assertTrue(AuditLog::where('action', 'import.completed')->exists());
    }

    public function test_full_round_trip_into_empty_database(): void
    {
        $this->actingAsRole(Role::Admin);
        $member = Member::factory()->create(['member_number' => '9']);
        $year = FeeYear::createWithDefaults(2027);
        $fee = $year->fees()->create(['member_id' => $member->id, 'amount_cents' => 7200, 'category_key' => 'adult']);
        $fee->payments()->create(['paid_on' => '2027-01-15', 'amount_cents' => 7200, 'method' => 'sepa']);
        $fee->refreshPaymentStatus();
        $year->update(['status' => 'billed']);
        $export = $this->get('/api/v1/exports/all')->streamedContent();

        $fee->payments()->delete();
        $fee->delete();
        $year->categories()->delete();
        $year->delete();
        $member->delete();

        $file = UploadedFile::fake()->createWithContent('all.json', $export);
        $preview = $this->post('/api/v1/imports/json', ['file' => $file], ['Accept' => 'application/json'])->assertOk()->json('data');
        $this->postJson("/api/v1/imports/{$preview['import_id']}/confirm", ['on_conflict' => 'skip'])->assertOk();
        $restored = Member::where('member_number', '9')->first();
        $this->assertSame('paid', $restored->fees()->first()->status->value);
        $this->assertSame('billed', FeeYear::where('year', 2027)->first()->status->value);
    }

    public function test_wrong_format_or_table_is_refused(): void
    {
        $this->actingAsRole(Role::Admin);
        $bad = UploadedFile::fake()->createWithContent('x.json', json_encode(['format_version' => 99, 'table' => 'members', 'rows' => []]));
        $this->post('/api/v1/imports/json', ['file' => $bad], ['Accept' => 'application/json'])->assertJsonValidationErrors('file');
        $other = UploadedFile::fake()->createWithContent('x.json', json_encode(['format_version' => 1, 'table' => 'payments', 'rows' => []]));
        $this->post('/api/v1/imports/json', ['file' => $other, 'table' => 'members'], ['Accept' => 'application/json'])->assertJsonValidationErrors('file');
    }

    public function test_member_csv_import_skips_invalid_rows(): void
    {
        $this->actingAsRole(Role::Admin);
        $csv = "Mitgliedsnummer;Vorname;Nachname;Geburtsdatum;E-Mail\n"
            ."100;Erika;Mustermann;17.05.1980;erika@example.org\n"
            ."101;Max;Fehler;01.01.2999;max@example.org\n"
            .";Ohne;Nummer;;\n";
        $file = UploadedFile::fake()->createWithContent('mitglieder.csv', $csv);
        $preview = $this->post('/api/v1/imports/members-csv', ['file' => $file], ['Accept' => 'application/json'])->assertOk()->json('data');
        $this->assertSame(1, $preview['tables'][0]['added']);
        $this->assertSame(2, $preview['tables'][0]['rejected']);
        $this->postJson("/api/v1/imports/{$preview['import_id']}/confirm", ['on_conflict' => 'skip'])->assertOk();
        $this->assertSame('1980-05-17', Member::where('member_number', '100')->first()->birth_date->toDateString());
        $this->assertSame(1, Member::count());
    }

    public function test_imported_accounts_never_get_access_without_a_password(): void
    {
        $this->actingAsRole(Role::Admin);
        $file = UploadedFile::fake()->createWithContent('users.json', json_encode(['format_version' => 1, 'table' => 'users',
            'rows' => [['email' => 'neu@example.org', 'name' => 'Neu', 'role' => 'board', 'active' => true]]]));
        $id = $this->post('/api/v1/imports/json', ['file' => $file], ['Accept' => 'application/json'])->json('data.import_id');
        $this->postJson("/api/v1/imports/$id/confirm", ['on_conflict' => 'skip'])->assertOk();
        $this->assertFalse(User::where('email', 'neu@example.org')->first()->active);
    }
}
