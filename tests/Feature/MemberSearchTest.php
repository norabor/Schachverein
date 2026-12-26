<?php

namespace Tests\Feature;

use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** REQ-003: search, sort and filter the member list. */
class MemberSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_part_of_a_first_or_last_name_finds_members(): void
    {
        $this->signIn();
        Member::factory()->create(['first_name' => 'Anna', 'last_name' => 'Schmidt']);
        Member::factory()->create(['first_name' => 'Bernd', 'last_name' => 'Schmitz']);
        Member::factory()->create(['first_name' => 'Carla', 'last_name' => 'Weber']);

        $this->get('/members?q=schmi')->assertSee('Schmidt')->assertSee('Schmitz')->assertDontSee('Weber');
        $this->get('/members?q=ann')->assertSee('Schmidt')->assertDontSee('Schmitz');
        $this->get('/members?q=anna+schm')->assertSee('Schmidt')->assertDontSee('Schmitz');
    }

    public function test_the_list_can_be_sorted(): void
    {
        $this->signIn();
        Member::factory()->create(['last_name' => 'Zander', 'birth_date' => '1990-01-01', 'entry_date' => '2001-01-01']);
        Member::factory()->create(['last_name' => 'Adler', 'birth_date' => '2000-01-01', 'entry_date' => '2020-01-01']);
        Member::factory()->create(['last_name' => 'Meier', 'birth_date' => '1950-01-01', 'entry_date' => '2010-01-01']);

        $this->get('/members')->assertSeeInOrder(['Adler', 'Meier', 'Zander']);
        $this->get('/members?sort=last_name&direction=desc')->assertSeeInOrder(['Zander', 'Meier', 'Adler']);
        $this->get('/members?sort=birth_date')->assertSeeInOrder(['Meier', 'Zander', 'Adler']);
        $this->get('/members?sort=entry_date')->assertSeeInOrder(['Zander', 'Meier', 'Adler']);
    }

    public function test_the_list_filters_by_status(): void
    {
        $this->signIn();
        Member::factory()->create(['last_name' => 'Aktiv']);
        Member::factory()->archived()->create(['last_name' => 'Ausgetreten']);

        $this->get('/members')->assertSee('Aktiv')->assertDontSee('Ausgetreten');
        $this->get('/members?status=archived')->assertSee('Ausgetreten')->assertDontSee('>Aktiv<', false);
        $this->get('/members?status=all')->assertSee('Aktiv')->assertSee('Ausgetreten');
    }
}
