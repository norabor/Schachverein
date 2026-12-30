<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\FeeYear;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** REQ-008, REQ-010, REQ-011, REQ-012, REQ-021. */
class FeeApiTest extends TestCase
{
    use RefreshDatabase;

    private function memberWithFee(): array
    {
        $member = Member::factory()->create(['birth_date' => '1980-01-01', 'entry_date' => '2020-01-01', 'iban' => 'DE89370400440532013000']);
        $this->postJson('/api/v1/fee-years', ['year' => 2027])->assertCreated();
        $this->postJson('/api/v1/fee-years/2027/calculate')->assertOk()->assertJsonPath('meta.created', 1);
        $fee = $this->getJson('/api/v1/fee-years/2027/fees')->json('data.0');

        return [$member, $fee];
    }

    public function test_new_year_starts_with_club_rules_and_copies_previous_year(): void
    {
        $this->actingAsRole(Role::Treasurer);
        $this->postJson('/api/v1/fee-years', ['year' => 2027])->assertCreated()->assertJsonPath('data.categories.0.yearly_cents', 7200);
        $this->patchJson('/api/v1/fee-years/2027', ['categories' => [['key' => 'adult', 'yearly_cents' => 8400]]])->assertOk();
        $this->postJson('/api/v1/fee-years', ['year' => 2028])->assertCreated()->assertJsonPath('data.categories.0.yearly_cents', 8400);
        $this->patchJson('/api/v1/fee-years/2028', ['categories' => [['key' => 'adult', 'yearly_cents' => 9000]]])->assertOk();
        $this->assertSame(8400, FeeYear::where('year', 2027)->first()->categories()->where('key', 'adult')->value('yearly_cents'));
    }

    public function test_override_needs_a_reason_and_is_marked_manual(): void
    {
        $this->actingAsRole(Role::Treasurer);
        [, $fee] = $this->memberWithFee();
        $this->postJson("/api/v1/fees/{$fee['id']}/override", ['amount_cents' => 1000])->assertJsonValidationErrors('reason');
        $this->postJson("/api/v1/fees/{$fee['id']}/override", ['amount_cents' => 1000, 'reason' => 'Vorstandsbeschluss'])
            ->assertOk()->assertJsonPath('data.is_manual', true)->assertJsonPath('data.amount_cents', 1000);
        $this->postJson('/api/v1/fee-years/2027/calculate')->assertJsonPath('meta.unchanged_manual', 1);
        $this->getJson("/api/v1/fees/{$fee['id']}")->assertJsonPath('data.amount_cents', 1000);
    }

    public function test_billed_year_is_frozen_but_payments_and_manual_fees_work(): void
    {
        $this->actingAsRole(Role::Treasurer);
        [$member, $fee] = $this->memberWithFee();
        $this->postJson('/api/v1/fee-years/2027/bill')->assertOk();
        $this->postJson('/api/v1/fee-years/2027/calculate')->assertUnprocessable();
        $this->postJson("/api/v1/fees/{$fee['id']}/override", ['amount_cents' => 1, 'reason' => 'zu spät'])->assertUnprocessable();
        $this->patchJson('/api/v1/fee-years/2027', ['bonn_pass_months' => 4])->assertUnprocessable();

        $this->postJson("/api/v1/fees/{$fee['id']}/payments", ['paid_on' => '2027-02-01', 'amount_cents' => 2000, 'method' => 'sepa'])
            ->assertCreated()->assertJsonPath('data.status', 'partial')->assertJsonPath('data.open_cents', 5200);
        $this->postJson("/api/v1/fees/{$fee['id']}/payments", ['paid_on' => '2027-03-01', 'amount_cents' => 5200, 'method' => 'cash'])
            ->assertJsonPath('data.status', 'paid');

        // Arrears from before the system, recorded by hand in a billed year.
        $other = Member::factory()->create();
        $this->postJson("/api/v1/members/{$other->id}/fees", ['year' => 2027, 'amount_cents' => 3000])->assertJsonValidationErrors('reason');
        $this->postJson("/api/v1/members/{$other->id}/fees", ['year' => 2027, 'amount_cents' => 3000, 'reason' => 'Rückstand'])
            ->assertCreated()->assertJsonPath('data.is_manual', true)->assertJsonPath('data.status', 'open');
        $this->assertTrue(AuditLog::where('action', 'fee.created_manually')->exists());
        $this->getJson('/api/v1/members?open_fees=2027')->assertJsonPath('meta.total', 1);
        $this->getJson("/api/v1/members/{$other->id}/fees")->assertJsonPath('meta.open_cents', 3000);
    }

    public function test_fee_list_csv_only_for_billed_years_and_logged(): void
    {
        $this->actingAsRole(Role::Treasurer);
        [$member] = $this->memberWithFee();
        $this->postJson("/api/v1/members/{$member->id}/mandates", ['reference' => 'M-1', 'signed_on' => '2020-01-01'])->assertCreated();
        $this->get('/api/v1/fee-years/2027/fee-list.csv', ['Accept' => 'application/json'])->assertUnprocessable();
        $this->postJson('/api/v1/fee-years/2027/bill');
        $this->actingAsRole(Role::Board);
        $csv = $this->get('/api/v1/fee-years/2027/fee-list.csv')->assertOk()->streamedContent();
        $this->assertStringContainsString('DE89370400440532013000', $csv);
        $this->assertStringContainsString('M-1', $csv);
        $this->assertStringContainsString('72.00', $csv);
        $this->assertFalse(AuditLog::where('action', 'like', 'export.%')->exists());
    }

    public function test_direct_debit_needs_reference_and_date(): void
    {
        $this->actingAsRole(Role::Treasurer);
        $member = Member::factory()->create(['iban' => 'DE89370400440532013000']);
        $this->getJson("/api/v1/members/{$member->id}")->assertJsonPath('data.payment_method', 'transfer');
        $this->postJson("/api/v1/members/{$member->id}/mandates", [])->assertJsonValidationErrors(['reference', 'signed_on']);
        $this->postJson("/api/v1/members/{$member->id}/mandates", ['reference' => 'SV-1', 'signed_on' => '2026-01-10'])->assertCreated();
        $this->getJson("/api/v1/members/{$member->id}")->assertJsonPath('data.payment_method', 'sepa')->assertJsonPath('data.mandate_reference', 'SV-1');
    }

    public function test_board_cannot_change_fees(): void
    {
        $this->actingAsRole(Role::Board);
        $this->postJson('/api/v1/fee-years', ['year' => 2027])->assertForbidden();
        $this->getJson('/api/v1/fee-years')->assertOk();
    }
}
