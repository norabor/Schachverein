<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** REQ-001 to REQ-006, REQ-016, REQ-017: members through the API. */
class MemberApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_get_no_data(): void
    {
        Member::factory()->create(['iban' => 'DE89370400440532013000']);
        $this->getJson('/api/v1/members')->assertUnauthorized();
        $this->getJson('/api/v1/members/1')->assertUnauthorized();
    }

    public function test_only_the_member_number_is_required(): void
    {
        $this->actingAsRole(Role::Board);
        $this->postJson('/api/v1/members', ['member_number' => '42'])->assertCreated()->assertJsonPath('data.member_number', '42');
        $this->postJson('/api/v1/members', ['first_name' => 'Ohne'])->assertUnprocessable()->assertJsonValidationErrors('member_number');
    }

    public function test_member_numbers_are_unique_and_never_reused(): void
    {
        $this->actingAsRole(Role::Admin);
        $id = $this->postJson('/api/v1/members', ['member_number' => '7'])->json('data.id');
        $this->postJson('/api/v1/members', ['member_number' => '7'])->assertJsonValidationErrors('member_number');
        $this->deleteJson("/api/v1/members/$id")->assertNoContent();
        $this->postJson('/api/v1/members', ['member_number' => '7'])->assertJsonValidationErrors('member_number');
        $this->getJson('/api/v1/members/next-number')->assertJsonPath('data.member_number', '8');
    }

    public function test_values_are_checked(): void
    {
        $this->actingAsRole(Role::Board);
        $response = $this->postJson('/api/v1/members', [
            'member_number' => '1', 'birth_date' => now()->addDay()->toDateString(), 'iban' => 'DE89370400440532013001',
            'bic' => 'ABC', 'email' => 'kein-mail', 'zip' => '1234', 'country' => 'DE', 'phone' => 'abc',
            'entry_date' => '2020-05-01', 'leave_date' => '2020-04-30', 'fide_id' => '12345678901', 'gender' => 'x',
            'nationalities' => ['XX'],
        ]);
        $response->assertUnprocessable()->assertJsonValidationErrors([
            'birth_date', 'iban', 'bic', 'email', 'zip', 'phone', 'leave_date', 'fide_id', 'gender', 'nationalities.0',
        ]);
        $this->assertStringContainsString('Prüfziffer', $response->json('errors.iban.0'));
        $this->assertSame(0, Member::count());
    }

    public function test_leave_date_must_be_a_month_end(): void
    {
        $this->actingAsRole(Role::Board);
        $this->postJson('/api/v1/members', ['member_number' => '1', 'leave_date' => '2027-06-15'])->assertJsonValidationErrors('leave_date');
        $this->postJson('/api/v1/members', ['member_number' => '1', 'leave_date' => '2027-06-30'])->assertCreated();
    }

    public function test_fide_id_is_unique(): void
    {
        $this->actingAsRole(Role::Board);
        $this->postJson('/api/v1/members', ['member_number' => '1', 'fide_id' => '24600000'])->assertCreated();
        $this->postJson('/api/v1/members', ['member_number' => '2', 'fide_id' => '24600000'])->assertJsonValidationErrors('fide_id');
    }

    public function test_two_nationalities_and_comments_with_line_breaks(): void
    {
        $this->actingAsRole(Role::Board);
        $comment = str_repeat("Eine lange Zeile.\n", 500);
        $id = $this->postJson('/api/v1/members', ['member_number' => '1', 'nationalities' => ['DE', 'TR'], 'comments' => $comment])->json('data.id');
        $this->getJson("/api/v1/members/$id")->assertJsonPath('data.nationalities', ['DE', 'TR'])
            ->assertJsonPath('data.comments', rtrim($comment));
    }

    public function test_bank_details_are_encrypted_visible_to_every_role_and_logged(): void
    {
        $this->actingAsRole(Role::Board);
        $id = $this->postJson('/api/v1/members', ['member_number' => '1', 'first_name' => 'Erika', 'last_name' => 'Muster',
            'iban' => 'de89 3704 0044 0532 0130 00'])->assertCreated()->json('data.id');

        $raw = DB::table('members')->where('id', $id)->value('iban');
        $this->assertStringNotContainsString('DE89', $raw);
        $this->getJson("/api/v1/members/$id")->assertJsonPath('data.iban', 'DE89370400440532013000')
            ->assertJsonPath('data.account_holder', 'Erika Muster');
        $this->assertTrue(AuditLog::where('action', 'bank.viewed')->where('subject_id', $id)->exists());
        $this->assertTrue(AuditLog::where('action', 'bank.changed')->where('subject_id', $id)->exists());
    }

    public function test_bank_lookup_suggests_bic(): void
    {
        $this->artisan('banks:import')->assertSuccessful();
        $this->actingAsRole(Role::Treasurer);
        $this->getJson('/api/v1/banks/lookup?iban=DE89370400440532013000')->assertOk()
            ->assertJsonPath('data.bic', 'COBADEFFXXX')->assertJsonPath('data.found', true);
        $this->getJson('/api/v1/banks/lookup?iban=DE00370400440532013000')->assertJsonValidationErrors('iban');
    }

    public function test_archive_hides_member_from_active_list(): void
    {
        $this->actingAsRole(Role::Board);
        $member = Member::factory()->create(['last_name' => 'Weg']);
        $this->postJson("/api/v1/members/{$member->id}/archive", ['leave_date' => now()->subYear()->endOfYear()->toDateString()])->assertOk();
        $this->getJson('/api/v1/members?q=weg')->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/members?q=weg&status=archived')->assertJsonCount(1, 'data');
    }

    public function test_search_filters_and_sorting(): void
    {
        $this->actingAsRole(Role::Board);
        Member::factory()->create(['last_name' => 'Alpha', 'city' => 'Bonn', 'comments' => 'spielt Blitz', 'birth_date' => '1990-01-01', 'email' => null]);
        Member::factory()->create(['last_name' => 'Beta', 'city' => 'Köln', 'birth_date' => now()->subYears(10)->toDateString()]);

        $this->getJson('/api/v1/members?q=BLITZ')->assertJsonCount(1, 'data')->assertJsonPath('data.0.last_name', 'Alpha');
        $this->getJson('/api/v1/members?under18=1')->assertJsonCount(1, 'data')->assertJsonPath('data.0.last_name', 'Beta');
        $this->getJson('/api/v1/members?without_email=1')->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/members?f[city][contains]=kö')->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/members?f[birth_date][to]=2000-01-01')->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/members?sort=-last_name')->assertJsonPath('data.0.last_name', 'Beta');
        $this->getJson('/api/v1/members?without_mandate=1')->assertJsonPath('meta.total', 2);
    }

    public function test_downloads_hold_the_filtered_list_with_visible_columns(): void
    {
        $this->actingAsRole(Role::Board);
        Member::factory()->create(['last_name' => 'Müller', 'city' => 'Bonn']);
        Member::factory()->create(['last_name' => 'Schmidt', 'city' => 'Köln']);

        $csv = $this->get('/api/v1/members/export?format=csv&f[city][contains]=bonn&columns=last_name,city')->assertOk()->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('Müller;Bonn', $csv);
        $this->assertStringNotContainsString('Schmidt', $csv);

        $json = json_decode($this->get('/api/v1/members/export?format=json&columns=last_name')->streamedContent(), true);
        $this->assertSame(['last_name' => 'Müller'], $json['rows'][0]);

        $this->get('/api/v1/members/export?format=xlsx')->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertSame(3, AuditLog::where('action', 'export.members')->count());
    }

    public function test_anonymise_keeps_accounting_data(): void
    {
        $this->actingAsRole(Role::Admin);
        $member = Member::factory()->create(['iban' => 'DE89370400440532013000', 'leave_date' => '2010-12-31']);
        $this->getJson('/api/v1/retention/due')->assertJsonCount(1, 'data');
        $this->postJson("/api/v1/members/{$member->id}/anonymise")->assertOk()
            ->assertJsonPath('data.member_number', $member->member_number)->assertJsonPath('data.iban', null)
            ->assertJsonPath('data.last_name', null)->assertJsonPath('data.leave_date', '2010-12-31');
        $this->getJson('/api/v1/retention/due')->assertJsonCount(0, 'data');
    }

    public function test_only_admin_deletes_and_exports_member_data(): void
    {
        $member = Member::factory()->create();
        $this->actingAsRole(Role::Treasurer);
        $this->deleteJson("/api/v1/members/{$member->id}")->assertForbidden();
        $this->getJson("/api/v1/members/{$member->id}/data-export")->assertForbidden();
        $this->actingAsRole(Role::Admin);
        $data = json_decode($this->get("/api/v1/members/{$member->id}/data-export")->assertOk()->streamedContent(), true);
        $this->assertSame($member->member_number, $data['member']['member_number']);
    }
}
