<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\FeeYear;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_member_needs_only_a_member_number(): void
    {
        $member = Member::create(['member_number' => 'A-001']);

        $this->assertDatabaseHas('members', ['id' => $member->id, 'member_number' => 'A-001', 'country' => 'DE']);
    }

    public function test_member_numbers_are_unique_across_current_and_former_members(): void
    {
        Member::factory()->archived()->create(['member_number' => '42']);

        $this->expectException(QueryException::class);
        Member::factory()->create(['member_number' => '42']);
    }

    public function test_fide_ids_are_unique_but_optional(): void
    {
        Member::factory()->create(['fide_id' => null]);
        Member::factory()->create(['fide_id' => null]);
        Member::factory()->create(['fide_id' => 4100018]);

        $this->expectException(QueryException::class);
        Member::factory()->create(['fide_id' => 4100018]);
    }

    public function test_a_member_can_have_several_nationalities(): void
    {
        $member = Member::factory()->create();
        $member->nationalities()->createMany([['country_code' => 'DE'], ['country_code' => 'UA']]);

        $this->assertEqualsCanonicalizing(['DE', 'UA'], $member->nationalities()->pluck('country_code')->all());
    }

    public function test_active_and_archived_scopes_use_the_date_of_leave(): void
    {
        Member::factory()->count(3)->create();
        Member::factory()->archived()->count(2)->create();

        $this->assertSame(3, Member::active()->count());
        $this->assertSame(2, Member::archived()->count());
    }

    public function test_bank_details_are_encrypted_at_rest_and_masked_for_board_members(): void
    {
        $member = Member::factory()->create();
        $account = $member->bankAccount()->create([
            'iban' => 'DE89370400440532013000',
            'bic' => 'COBADEFFXXX',
            'bank_name' => 'Commerzbank',
            'account_holder' => 'Erika Mustermann',
        ]);

        $raw = DB::table('member_bank_accounts')->where('id', $account->id)->first();
        foreach (['iban', 'bic', 'bank_name', 'account_holder'] as $field) {
            $this->assertNotSame($account->{$field}, $raw->{$field});
            $this->assertStringNotContainsString('0532013000', $raw->{$field});
        }

        $fresh = $account->fresh();
        $this->assertSame('DE89370400440532013000', $fresh->iban);
        $this->assertSame('DE89 **** **** 3000', $fresh->maskedIban());
        $this->assertSame(PaymentMethod::BankTransfer, $fresh->payment_method);
        $this->assertArrayNotHasKey('iban', $fresh->toArray());
    }

    public function test_only_treasurer_and_administrator_see_bank_details(): void
    {
        $this->assertTrue(User::factory()->administrator()->make()->canSeeBankDetails());
        $this->assertTrue(User::factory()->treasurer()->make()->canSeeBankDetails());
        $this->assertFalse(User::factory()->make()->canSeeBankDetails());
    }

    public function test_new_users_default_to_board_member_and_can_be_disabled(): void
    {
        $user = User::factory()->disabled()->create();

        $this->assertSame(Role::BoardMember, $user->fresh()->role);
        $this->assertTrue($user->isDisabled());
    }

    public function test_audit_log_records_user_action_and_fields(): void
    {
        $user = User::factory()->treasurer()->create();
        $member = Member::factory()->create();
        $this->actingAs($user);

        AuditLog::record('bank_details.viewed', $member);
        AuditLog::record('bank_details.updated', $member, ['iban']);

        $this->assertSame(2, AuditLog::where('user_id', $user->id)->whereMorphedTo('auditable', $member)->count());
        $this->assertSame(['iban'], AuditLog::where('action', 'bank_details.updated')->first()->changed_fields);
    }

    public function test_fee_year_with_categories_and_member_fee_override(): void
    {
        $year = FeeYear::create(['year' => 2027, 'reference_date' => '2027-01-01', 'settings' => ['family_discount_percent' => 0]]);
        $adult = $year->categories()->create(['key' => 'adult', 'name' => 'Adult', 'min_age' => 18, 'amount_cents' => 9600]);
        $member = Member::factory()->create();

        $fee = $member->fees()->create([
            'fee_year_id' => $year->id,
            'fee_category_id' => $adult->id,
            'calculated_cents' => 9600,
            'breakdown' => [['label' => 'Adult rate', 'cents' => 9600]],
        ]);
        $this->assertFalse($fee->isManual());

        $fee->update(['override_cents' => 4800, 'override_reason' => 'Board decision']);
        $this->assertTrue($fee->fresh()->isManual());
        $this->assertSame(4800, $fee->fresh()->amountCents());

        $this->expectException(QueryException::class);
        $member->fees()->create(['fee_year_id' => $year->id, 'calculated_cents' => 1, 'breakdown' => []]);
    }

    public function test_demo_seeder_can_run_twice(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(3, User::count());
        $this->assertSame(55, Member::count());
    }
}
