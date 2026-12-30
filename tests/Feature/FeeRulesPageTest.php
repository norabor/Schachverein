<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\FeeYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** REQ-008: the fee rules of each year are kept on a page of their own. */
class FeeRulesPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_rules_page_needs_sign_in(): void
    {
        $this->get('/fee-rules')->assertRedirect('/login');
        $this->get('/fee-rules/2027')->assertRedirect('/login');
    }

    public function test_rules_page_is_shown_per_year(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->role(Role::Treasurer)->create());

        $this->get('/fee-rules')->assertOk()->assertSee('x-data="feeRules(null)"', false);
        $this->get('/fee-rules/2027')->assertOk()->assertSee('Beitragsregeln 2027')
            ->assertSee('x-data="feeRules(2027)"', false)->assertSee('href="/fees/2027"', false);
        $this->get('/fees/2027')->assertOk()->assertSee('href="/fee-rules/2027"', false);
    }

    public function test_new_year_copies_the_rules_of_the_chosen_year(): void
    {
        $this->actingAsRole(Role::Treasurer);
        $this->postJson('/api/v1/fee-years', ['year' => 2027])->assertCreated();
        $this->patchJson('/api/v1/fee-years/2027', ['categories' => [['key' => 'adult', 'yearly_cents' => 8400]]])->assertOk();
        $this->postJson('/api/v1/fee-years', ['year' => 2028])->assertCreated();
        $this->patchJson('/api/v1/fee-years/2028', ['categories' => [['key' => 'adult', 'yearly_cents' => 9000]]])->assertOk();

        $this->postJson('/api/v1/fee-years', ['year' => 2029, 'copy_from' => 2027])->assertCreated()
            ->assertJsonPath('data.categories.0.yearly_cents', 8400);
        $this->assertSame(9000, FeeYear::where('year', 2028)->first()->categories()->where('key', 'adult')->value('yearly_cents'));
    }
}
