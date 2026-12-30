<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** REQ-001, REQ-002, REQ-004, REQ-016: adding, editing and archiving members. */
class MemberManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_member_is_saved_with_only_a_member_number(): void
    {
        $this->signIn();

        $response = $this->post('/members', ['member_number' => 'A-17']);

        $member = Member::firstWhere('member_number', 'A-17');
        $response->assertRedirect("/members/{$member->id}");
        $this->assertSame('DE', $member->country);
        $this->assertDatabaseHas('audit_logs', ['action' => 'member.created', 'auditable_id' => $member->id]);
    }

    public function test_a_member_is_saved_with_all_attributes(): void
    {
        $this->signIn();

        $this->post('/members', [
            'member_number' => '1001', 'first_name' => 'Erika', 'last_name' => 'Mustermann', 'birth_name' => 'Gabler',
            'street' => 'Hauptstraße 1', 'zip_code' => '10115', 'city' => 'Berlin', 'country' => 'DE',
            'birth_date' => '1980-12-31', 'place_of_birth' => 'Köln', 'gender' => 'female',
            'phone' => '+49 30 123456', 'mobile_phone' => '0151 1234567', 'email' => 'erika@example.com',
            'fide_id' => '24600008', 'fide_nation' => 'GER', 'entry_date' => '2010-01-01',
            'nationalities' => ['DE', 'UA', ''],
        ])->assertSessionHasNoErrors();

        $member = Member::firstWhere('member_number', '1001');
        $this->assertSame('Mustermann', $member->last_name);
        $this->assertSame(24600008, $member->fide_id);
        $this->assertEqualsCanonicalizing(['DE', 'UA'], $member->nationalityCodes());

        $this->get("/members/{$member->id}")->assertOk()->assertSee('Germany, Ukraine')->assertSee('31.12.1980');
    }

    public function test_the_add_form_suggests_the_next_free_member_number(): void
    {
        $this->signIn();
        Member::factory()->create(['member_number' => '0041']);
        Member::factory()->archived()->create(['member_number' => '0042']);
        Member::factory()->create(['member_number' => 'J-7']);

        $this->get('/members/create')->assertOk()->assertSee('value="0043"', false);
    }

    public function test_an_empty_member_number_is_rejected(): void
    {
        $this->signIn();

        $this->post('/members', ['member_number' => '', 'first_name' => 'Max'])
            ->assertSessionHasErrors(['member_number' => 'Please enter a member number.']);
        $this->assertSame(0, Member::count());
    }

    public function test_a_member_number_of_a_former_member_cannot_be_reused(): void
    {
        $this->signIn();
        Member::factory()->archived()->create(['member_number' => '42']);

        $this->post('/members', ['member_number' => '42'])->assertSessionHasErrors('member_number');
    }

    public function test_a_changed_member_number_is_never_given_out_again(): void
    {
        $this->signIn();
        $member = Member::factory()->create(['member_number' => '100']);

        $this->put("/members/{$member->id}", ['member_number' => '200'])->assertSessionHasNoErrors();

        $this->get('/members/create')->assertSee('value="201"', false);
        $this->post('/members', ['member_number' => '100'])->assertSessionHasErrors('member_number');

        // The member may take their own old number back.
        $this->put("/members/{$member->id}", ['member_number' => '100'])->assertSessionHasNoErrors();
    }

    public function test_invalid_values_are_rejected_with_a_message(): void
    {
        $this->signIn();

        $this->post('/members', [
            'member_number' => '7',
            'birth_date' => now()->addDay()->toDateString(),
            'zip_code' => '1234',
            'country' => 'DE',
            'email' => 'not-an-email',
            'mother_email' => 'mama@',
            'phone' => 'call me',
            'gender' => 'other',
            'fide_id' => '12345678901',
            'fide_nation' => 'XYZ',
            'nationalities' => ['ZZ'],
            'first_name' => str_repeat('a', 101),
        ])->assertSessionHasErrors([
            'birth_date' => 'The birth date cannot be in the future.',
            'zip_code', 'email', 'mother_email', 'phone', 'gender', 'fide_id', 'fide_nation', 'nationalities.0', 'first_name',
        ]);

        $this->assertSame(0, Member::count());
    }

    public function test_the_form_highlights_invalid_fields(): void
    {
        $this->signIn();

        $this->from('/members/create')->followingRedirects()
            ->post('/members', ['member_number' => '', 'email' => 'nope'])
            ->assertSee('The member was not saved')
            ->assertSee('field invalid', false)
            ->assertSee('Please enter a member number.');
    }

    public function test_zip_codes_of_other_countries_use_their_format(): void
    {
        $this->signIn();

        $this->post('/members', ['member_number' => '1', 'country' => 'AT', 'zip_code' => '1010'])->assertSessionHasNoErrors();
        $this->post('/members', ['member_number' => '2', 'country' => 'BR', 'zip_code' => '01310-200'])->assertSessionHasNoErrors();
    }

    public function test_a_fide_id_used_by_another_member_is_rejected(): void
    {
        $this->signIn();
        Member::factory()->create(['fide_id' => 4100018]);

        $this->post('/members', ['member_number' => '9', 'fide_id' => '4100018'])
            ->assertSessionHasErrors(['fide_id' => 'This FIDE ID already belongs to another member.']);
    }

    public function test_date_of_leave_cannot_be_before_date_of_entry(): void
    {
        $this->signIn();

        $this->post('/members', ['member_number' => '9', 'entry_date' => '2020-05-01', 'leave_date' => '2020-04-30'])
            ->assertSessionHasErrors(['leave_date' => 'The date of leave cannot be before the date of entry.']);
    }

    public function test_an_edited_value_is_shown_and_logged(): void
    {
        $this->signIn();
        $member = Member::factory()->create(['city' => 'Berlin']);
        $member->nationalities()->create(['country_code' => 'DE']);

        $this->get("/members/{$member->id}/edit")->assertOk()->assertSee('value="Berlin"', false);

        $this->put("/members/{$member->id}", [
            'member_number' => $member->member_number,
            'first_name' => $member->first_name,
            'last_name' => $member->last_name,
            'city' => 'Potsdam',
            'nationalities' => ['DE', 'PL'],
        ])->assertRedirect("/members/{$member->id}");

        $this->get("/members/{$member->id}")->assertSee('Potsdam')->assertSee('Germany, Poland');
        $this->assertDatabaseHas('audit_logs', ['action' => 'member.updated', 'auditable_id' => $member->id]);
        $this->assertContains('city', AuditLog::where('action', 'member.updated')->first()->changed_fields);
    }

    public function test_archiving_hides_a_member_from_the_active_list(): void
    {
        $this->signIn();
        $member = Member::factory()->create(['last_name' => 'Weggezogen', 'entry_date' => '2015-01-01']);

        $this->post("/members/{$member->id}/archive", ['leave_date' => '2014-12-31'])->assertSessionHasErrors('leave_date');

        $this->post("/members/{$member->id}/archive", ['leave_date' => '2026-12-31'])->assertRedirect();
        $this->assertTrue($member->fresh()->isArchived());

        $this->get('/members')->assertDontSee('Weggezogen');
        $this->get('/members?status=archived')->assertSee('Weggezogen');
        $this->get('/members?status=all')->assertSee('Weggezogen');

        $this->delete("/members/{$member->id}/archive")->assertRedirect();
        $this->assertFalse($member->fresh()->isArchived());
    }

    public function test_minors_without_parent_details_get_a_hint_but_are_saved(): void
    {
        $this->signIn();

        $this->post('/members', ['member_number' => '5', 'birth_date' => now()->subYears(10)->toDateString()])
            ->assertSessionHas('warning', 'This member is under 18 and no parent name or email is recorded.');
        $this->assertDatabaseHas('members', ['member_number' => '5']);

        $this->post('/members', ['member_number' => '6', 'birth_date' => now()->subYears(10)->toDateString(), 'mother_name' => 'Maria'])
            ->assertSessionMissing('warning');
    }
}
