<?php

namespace Tests\Feature;

use App\Enums\FeeCategoryKey;
use App\Models\FamilyGroup;
use App\Models\FeeYear;
use App\Models\Member;
use App\Services\FeeCalculator;
use App\Services\FeeResult;
use App\Services\FeeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** REQ-009 and REQ-020: the fee rules of the club. */
class FeeCalculatorTest extends TestCase
{
    use RefreshDatabase;

    private FeeYear $year;

    protected function setUp(): void
    {
        parent::setUp();
        $this->year = FeeYear::createWithDefaults(2027);
    }

    private function fee(array $attributes, int $familySize = 1): ?FeeResult
    {
        $member = Member::factory()->make($attributes + ['entry_date' => '2020-01-01', 'leave_date' => null]);

        return (new FeeCalculator)->calculate($member, $this->year, $familySize);
    }

    public static function categories(): array
    {
        return [
            'child aged 12 on 1 January' => [['birth_date' => '2014-01-02'], FeeCategoryKey::Child, 3360],
            'youth aged 13' => [['birth_date' => '2013-06-30'], FeeCategoryKey::Youth, 4200],
            'youth aged 17' => [['birth_date' => '2009-01-02'], FeeCategoryKey::Youth, 4200],
            'pupil 18 on 1 January pays reduced' => [['birth_date' => '2009-01-01', 'reduced_reason' => 'pupil'], FeeCategoryKey::Reduced, 5000],
            'adult without reason' => [['birth_date' => '1980-05-05'], FeeCategoryKey::Adult, 7200],
            'passive whatever the age' => [['birth_date' => '2015-05-05', 'membership_type' => 'passive'], FeeCategoryKey::Passive, 4800],
            'supporting' => [['birth_date' => '1960-05-05', 'membership_type' => 'supporting'], FeeCategoryKey::Supporting, 3700],
        ];
    }

    #[DataProvider('categories')]
    public function test_category_and_yearly_fee(array $attributes, FeeCategoryKey $category, int $cents): void
    {
        $result = $this->fee($attributes);
        $this->assertSame($category, $result->category);
        $this->assertSame($cents, $result->amountCents);
    }

    public function test_bonn_pass_takes_off_three_monthly_fees(): void
    {
        $this->assertSame(5400, $this->fee(['birth_date' => '1980-01-01', 'bonn_pass' => true])->amountCents);
    }

    public function test_family_discounts(): void
    {
        $this->assertSame(6600, $this->fee(['birth_date' => '1980-01-01'], 2)->amountCents);
        $this->assertSame(6000, $this->fee(['birth_date' => '1980-01-01'], 3)->amountCents);
        $this->assertSame(7200, $this->fee(['birth_date' => '1980-01-01'], 1)->amountCents);
    }

    public function test_bonn_pass_and_family_combine(): void
    {
        $result = $this->fee(['birth_date' => '1980-01-01', 'bonn_pass' => true], 2);
        $this->assertSame(4800, $result->amountCents);
        $this->assertStringContainsString('Familie', implode(' ', array_column($result->lines, 'text')));
    }

    public function test_expired_proof_is_not_applied_and_gives_a_hint(): void
    {
        $result = $this->fee(['birth_date' => '1990-01-01', 'reduced_reason' => 'student', 'reduced_valid_until' => '2026-12-31',
            'bonn_pass' => true, 'bonn_pass_valid_until' => '2026-06-30']);
        $this->assertSame(FeeCategoryKey::Adult, $result->category);
        $this->assertSame(7200, $result->amountCents);
        $this->assertCount(2, $result->hints);
    }

    public function test_joining_mid_year_starts_next_month(): void
    {
        $member = Member::factory()->make(['birth_date' => '1980-01-01', 'entry_date' => '2027-03-15', 'leave_date' => null]);
        $result = (new FeeCalculator)->calculate($member, $this->year);
        $this->assertSame(9, $result->months);
        $this->assertSame(5400, $result->amountCents);
    }

    public function test_leaving_at_a_month_end_charges_up_to_that_month(): void
    {
        $member = Member::factory()->make(['birth_date' => '1980-01-01', 'entry_date' => '2020-01-01', 'leave_date' => '2027-06-30']);
        $result = (new FeeCalculator)->calculate($member, $this->year);
        $this->assertSame(6, $result->months);
        $this->assertSame(3600, $result->amountCents);
    }

    public function test_reduced_fee_is_met_exactly_over_twelve_months(): void
    {
        $this->assertSame(5000, $this->fee(['birth_date' => '2000-01-01', 'reduced_reason' => 'student'])->amountCents);
    }

    public function test_no_fee_for_members_outside_the_year(): void
    {
        $member = Member::factory()->make(['entry_date' => '2020-01-01', 'leave_date' => '2026-12-31']);
        $this->assertNull((new FeeCalculator)->calculate($member, $this->year));
    }

    public function test_breakdown_shows_every_step(): void
    {
        $lines = array_column($this->fee(['birth_date' => '1980-01-01', 'bonn_pass' => true])->lines, 'text');
        $this->assertCount(4, $lines);
        $this->assertStringContainsString('Erwachsene', $lines[0]);
        $this->assertStringContainsString('Bonn-Ausweis', $lines[2]);
        $this->assertStringContainsString('54,00 €', $lines[3]);
    }

    public function test_family_size_counts_members_of_the_year_and_drops_next_year(): void
    {
        $group = FamilyGroup::create(['name' => 'Familie Test']);
        Member::factory()->create(['family_group_id' => $group->id, 'entry_date' => '2020-01-01', 'leave_date' => null]);
        Member::factory()->create(['family_group_id' => $group->id, 'entry_date' => '2020-01-01', 'leave_date' => '2027-12-31']);
        $service = app(FeeService::class);
        $this->assertSame(2, $service->familySizes(2027)[$group->id]);
        $this->assertSame(1, $service->familySizes(2028)[$group->id]);
    }
}
