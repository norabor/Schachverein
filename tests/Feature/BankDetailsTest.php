<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Bank;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** REQ-005, REQ-006, REQ-016: storing and protecting bank details. */
class BankDetailsTest extends TestCase
{
    use RefreshDatabase;

    private function memberWithBankDetails(): Member
    {
        $member = Member::factory()->create(['first_name' => 'Erika', 'last_name' => 'Mustermann']);
        $member->bankAccount()->create([
            'iban' => 'DE89370400440532013000',
            'bic' => 'COBADEFFXXX',
            'bank_name' => 'Commerzbank',
            'account_holder' => 'Hans Mustermann',
        ]);

        return $member;
    }

    public function test_board_members_see_only_a_masked_iban(): void
    {
        $this->signIn(Role::BoardMember);
        $member = $this->memberWithBankDetails();

        $this->get("/members/{$member->id}")->assertOk()
            ->assertSee('DE89 **** **** 3000')
            ->assertDontSee('0532')
            ->assertDontSee('COBADEFFXXX')
            ->assertDontSee('Commerzbank')
            ->assertDontSee('Hans Mustermann');

        $this->get("/members/{$member->id}/edit")->assertOk()
            ->assertDontSee('name="iban"', false)
            ->assertDontSee('COBADEFFXXX');

        $this->assertSame(0, AuditLog::where('action', 'bank_details.viewed')->count());
    }

    public function test_board_members_cannot_change_bank_details(): void
    {
        $this->signIn(Role::BoardMember);
        $member = $this->memberWithBankDetails();

        $this->put("/members/{$member->id}", ['member_number' => $member->member_number, 'iban' => 'AT611904300234573201', 'bic' => 'XXXX'])
            ->assertSessionHasNoErrors();

        $this->assertSame('DE89370400440532013000', $member->bankAccount->fresh()->iban);
        $this->post('/bank-lookup', ['iban' => 'DE89370400440532013000'])->assertForbidden();
    }

    #[DataProvider('bankRoles')]
    public function test_treasurer_and_administrator_see_full_details_and_the_view_is_logged(Role $role): void
    {
        $user = $this->signIn($role);
        $member = $this->memberWithBankDetails();

        $this->get("/members/{$member->id}")->assertOk()
            ->assertSee('DE89 3704 0044 0532 0130 00')
            ->assertSee('COBADEFFXXX')
            ->assertSee('Commerzbank')
            ->assertSee('Hans Mustermann');

        $log = AuditLog::where('action', 'bank_details.viewed')->sole();
        $this->assertSame($user->id, $log->user_id);
        $this->assertTrue($log->auditable->is($member));
        $this->assertNotNull($log->created_at);
    }

    public static function bankRoles(): array
    {
        return [[Role::Treasurer], [Role::Administrator]];
    }

    public function test_bank_changes_are_logged_with_field_names_only(): void
    {
        $this->signIn(Role::Treasurer);
        $member = $this->memberWithBankDetails();

        $this->put("/members/{$member->id}", [
            'member_number' => $member->member_number,
            'iban' => 'de89 3704 0044 0532 0130 00',
            'bic' => 'COBADEFFXXX',
            'bank_name' => 'Commerzbank Berlin',
            'account_holder' => 'Hans Mustermann',
        ])->assertSessionHasNoErrors();

        $log = AuditLog::where('action', 'bank_details.updated')->sole();
        $this->assertSame(['bank_name'], $log->changed_fields);
        $this->assertStringNotContainsString('Commerzbank', json_encode(AuditLog::all()->toArray()));
    }

    public function test_invalid_iban_and_bic_are_rejected(): void
    {
        $this->signIn(Role::Treasurer);

        $this->post('/members', ['member_number' => '1', 'iban' => 'DE89370400440532013001', 'bic' => 'COBADEFF1'])
            ->assertSessionHasErrors([
                'iban' => 'The IBAN check digits do not match. Please check for typing errors.',
                'bic' => 'The BIC must have 8 or 11 characters, for example COBADEFFXXX.',
            ]);
    }

    public function test_ibans_are_stored_encrypted_and_the_holder_defaults_to_the_member(): void
    {
        $this->signIn(Role::Treasurer);

        $this->post('/members', ['member_number' => '1', 'first_name' => 'Lena', 'last_name' => 'Kurz', 'iban' => 'DE89 3704 0044 0532 0130 00'])
            ->assertSessionHasNoErrors();

        $account = Member::firstWhere('member_number', '1')->bankAccount;
        $this->assertSame('DE89370400440532013000', $account->iban);
        $this->assertSame('Lena Kurz', $account->account_holder);
        $this->assertStringNotContainsString('DE89', DB::table('member_bank_accounts')->value('iban'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'bank_details.created']);
    }

    public function test_bic_and_bank_name_are_suggested_from_the_iban(): void
    {
        $this->signIn(Role::Treasurer);
        Bank::create(['country' => 'DE', 'bank_code' => '37040044', 'bic' => 'COBADEFFXXX', 'name' => 'Commerzbank']);

        $this->postJson('/bank-lookup', ['iban' => 'DE89370400440532013000'])
            ->assertOk()->assertJson(['found' => true, 'bic' => 'COBADEFFXXX', 'bank_name' => 'Commerzbank']);
        $this->postJson('/bank-lookup', ['iban' => 'AT611904300234573201'])->assertJson(['found' => false]);

        // Empty fields are filled on save; entered values are kept.
        $this->post('/members', ['member_number' => '1', 'iban' => 'DE89370400440532013000']);
        $this->post('/members', ['member_number' => '2', 'iban' => 'DE89370400440532013000', 'bank_name' => 'Meine Bank']);

        $this->assertSame('COBADEFFXXX', Member::firstWhere('member_number', '1')->bankAccount->bic);
        $this->assertSame('Meine Bank', Member::firstWhere('member_number', '2')->bankAccount->bank_name);
    }
}
