<?php

namespace App\Services;

use App\Enums\FeeYearStatus;
use App\Enums\PaymentMethod;
use App\Models\FeeYear;
use App\Models\Member;
use App\Models\MemberFee;
use App\Models\Payment;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class FeeService
{
    public function __construct(private FeeCalculator $calculator) {}

    /** Number of members of each family group who belong to the club in the year (REQ-020). */
    public function familySizes(int $year): array
    {
        return Member::memberInYear($year)->whereNotNull('family_group_id')
            ->selectRaw('family_group_id, COUNT(*) as size')->groupBy('family_group_id')
            ->pluck('size', 'family_group_id')->map(fn ($n) => (int) $n)->all();
    }

    public function preview(Member $member, FeeYear $year): ?FeeResult
    {
        $size = $member->family_group_id ? ($this->familySizes($year->year)[$member->family_group_id] ?? 1) : 1;

        return $this->calculator->calculate($member, $year, $size);
    }

    /**
     * (Re)calculates every member's fee for a draft year. Overridden and
     * hand-made fees are kept as they are (REQ-010).
     *
     * @return array{created: int, updated: int, removed: int, unchanged_manual: int}
     */
    public function calculateYear(FeeYear $year): array
    {
        $this->assertDraft($year, 'Die Beiträge eines abgerechneten Jahres können nicht neu berechnet werden.');
        $year->load('categories');
        $sizes = $this->familySizes($year->year);
        $stats = ['created' => 0, 'updated' => 0, 'removed' => 0, 'unchanged_manual' => 0];

        DB::transaction(function () use ($year, $sizes, &$stats) {
            $existing = $year->fees()->get()->keyBy('member_id');
            $seen = [];
            foreach (Member::memberInYear($year->year)->whereNull('anonymised_at')->cursor() as $member) {
                $result = $this->calculator->calculate($member, $year, $member->family_group_id ? ($sizes[$member->family_group_id] ?? 1) : 1);
                if (! $result || ! $result->isChargeable()) {
                    continue;
                }
                $seen[$member->id] = true;
                $fee = $existing->get($member->id);
                if ($fee && $fee->is_manual) {
                    $fee->update(['calculated_cents' => $result->amountCents, 'breakdown' => $result->lines, 'hints' => $result->hints, 'category_key' => $result->category->value]);
                    $stats['unchanged_manual']++;

                    continue;
                }
                $values = [
                    'category_key' => $result->category->value,
                    'calculated_cents' => $result->amountCents,
                    'amount_cents' => $result->amountCents,
                    'breakdown' => $result->lines,
                    'hints' => $result->hints,
                ];
                if ($fee) {
                    $fee->fill($values);
                    if ($fee->isDirty()) {
                        $fee->save();
                        $fee->refreshPaymentStatus();
                        $stats['updated']++;
                    }
                } else {
                    $fee = $year->fees()->create($values + ['member_id' => $member->id]);
                    $stats['created']++;
                }
            }
            foreach ($existing as $memberId => $fee) {
                if (! isset($seen[$memberId]) && ! $fee->is_manual && $fee->paid_cents === 0) {
                    $fee->delete();
                    $stats['removed']++;
                }
            }
            $year->update(['calculated_at' => now()]);
        });
        Audit::log('fees.calculated', $year, ['year' => $year->year] + $stats);

        return $stats;
    }

    /** Overrides a calculated fee; a reason is required (REQ-010). */
    public function override(MemberFee $fee, array $input): MemberFee
    {
        $this->assertDraft($fee->feeYear, 'Die Beiträge eines abgerechneten Jahres können nicht mehr geändert werden.');
        $data = validator($input, [
            'amount_cents' => ['required', 'integer', 'min:0'],
            'reason' => ['required', 'string', 'min:3'],
        ], [
            'reason.required' => 'Bitte eine schriftliche Begründung angeben.',
        ], ['amount_cents' => 'Betrag', 'reason' => 'Begründung'])->validate();

        $before = $fee->amount_cents;
        $fee->update(['amount_cents' => $data['amount_cents'], 'is_manual' => true, 'manual_reason' => $data['reason']]);
        $fee->refreshPaymentStatus();
        Audit::log('fee.overridden', $fee, ['member_id' => $fee->member_id, 'year' => $fee->feeYear->year,
            'from_cents' => $before, 'to_cents' => $fee->amount_cents, 'reason' => $data['reason']]);

        return $fee;
    }

    /** Removes an override, so the next calculation sets the fee again. */
    public function resetOverride(MemberFee $fee): MemberFee
    {
        $this->assertDraft($fee->feeYear, 'Die Beiträge eines abgerechneten Jahres können nicht mehr geändert werden.');
        if ($fee->calculated_cents === null) {
            throw ValidationException::withMessages(['fee' => 'Ein von Hand angelegter Beitrag hat keinen berechneten Wert; bitte stattdessen löschen.']);
        }
        $fee->update(['amount_cents' => $fee->calculated_cents, 'is_manual' => false, 'manual_reason' => null]);
        $fee->refreshPaymentStatus();
        Audit::log('fee.override_removed', $fee, ['member_id' => $fee->member_id, 'year' => $fee->feeYear->year]);

        return $fee;
    }

    /** Creates an open fee by hand, also for a billed year, for example for arrears (REQ-021). */
    public function createManual(Member $member, array $input): MemberFee
    {
        $data = validator($input, [
            'year' => ['required', 'integer', Rule::exists('fee_years', 'year')],
            'amount_cents' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'min:3'],
        ], [
            'year.exists' => 'Für dieses Jahr gibt es noch keine Beitragsregeln. Bitte das Beitragsjahr zuerst anlegen.',
            'reason.required' => 'Bitte eine schriftliche Begründung angeben.',
            'amount_cents.required' => 'Bitte einen Betrag angeben.',
        ], ['year' => 'Jahr', 'amount_cents' => 'Betrag', 'reason' => 'Begründung'])->validate();

        $year = FeeYear::where('year', $data['year'])->firstOrFail();
        if ($member->fees()->where('fee_year_id', $year->id)->exists()) {
            throw ValidationException::withMessages(['year' => 'Für dieses Mitglied gibt es schon einen Beitrag in diesem Jahr.']);
        }
        $fee = $member->fees()->create([
            'fee_year_id' => $year->id,
            'amount_cents' => $data['amount_cents'],
            'is_manual' => true,
            'manual_reason' => $data['reason'],
            'created_by' => request()->user()?->id,
            'breakdown' => [['text' => 'Von Hand angelegt: '.$data['reason'], 'amount_cents' => $data['amount_cents']]],
        ]);
        Audit::log('fee.created_manually', $fee, ['member_id' => $member->id, 'year' => $year->year,
            'amount_cents' => $fee->amount_cents, 'reason' => $data['reason']]);

        return $fee->fresh();
    }

    public function deleteFee(MemberFee $fee): void
    {
        if ($fee->feeYear->status->isFrozen() && ! ($fee->is_manual && $fee->calculated_cents === null)) {
            throw ValidationException::withMessages(['fee' => 'Die Beiträge eines abgerechneten Jahres können nicht gelöscht werden.']);
        }
        if ($fee->payments()->exists()) {
            throw ValidationException::withMessages(['fee' => 'Ein Beitrag mit Zahlungen kann nicht gelöscht werden.']);
        }
        Audit::log('fee.deleted', $fee, ['member_id' => $fee->member_id, 'year' => $fee->feeYear->year, 'amount_cents' => $fee->amount_cents]);
        $fee->delete();
    }

    public function addPayment(MemberFee $fee, array $input): Payment
    {
        $data = validator($input, [
            'paid_on' => ['required', 'date_format:Y-m-d'],
            'amount_cents' => ['required', 'integer', 'not_in:0'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'note' => ['nullable', 'string', 'max:1000'],
        ], [], ['paid_on' => 'Zahlungsdatum', 'amount_cents' => 'Betrag', 'method' => 'Zahlungsart', 'note' => 'Notiz'])->validate();

        $payment = $fee->payments()->create($data + ['created_by' => request()->user()?->id]);
        $fee->refreshPaymentStatus();
        Audit::log('payment.recorded', $payment, ['fee_id' => $fee->id, 'amount_cents' => $payment->amount_cents]);

        return $payment;
    }

    public function deletePayment(Payment $payment): void
    {
        $fee = $payment->fee;
        Audit::log('payment.deleted', $payment, ['fee_id' => $fee->id, 'amount_cents' => $payment->amount_cents]);
        $payment->delete();
        $fee->refreshPaymentStatus();
    }

    public function bill(FeeYear $year): FeeYear
    {
        $this->assertDraft($year, 'Dieses Jahr ist schon abgerechnet.');
        $year->update(['status' => FeeYearStatus::Billed, 'billed_at' => now()]);
        Audit::log('fee_year.billed', $year, ['year' => $year->year, 'fees' => $year->fees()->count(), 'total_cents' => (int) $year->fees()->sum('amount_cents')]);

        return $year;
    }

    public function close(FeeYear $year): FeeYear
    {
        if ($year->status !== FeeYearStatus::Billed) {
            throw ValidationException::withMessages(['status' => 'Nur ein abgerechnetes Jahr kann abgeschlossen werden.']);
        }
        $year->update(['status' => FeeYearStatus::Closed, 'closed_at' => now()]);
        Audit::log('fee_year.closed', $year, ['year' => $year->year]);

        return $year;
    }

    /** Changes the rules of a draft year; billed years stay as they were (REQ-008, REQ-011). */
    public function updateRules(FeeYear $year, array $input): FeeYear
    {
        $this->assertDraft($year, 'Die Regeln eines abgerechneten Jahres können nicht mehr geändert werden.');
        $data = validator($input, [
            'child_max_age' => ['sometimes', 'integer', 'min:0', 'max:30'],
            'youth_max_age' => ['sometimes', 'integer', 'min:0', 'max:30', 'gte:'.($input['child_max_age'] ?? $year->child_max_age)],
            'bonn_pass_months' => ['sometimes', 'integer', 'min:0', 'max:12'],
            'family_two_months' => ['sometimes', 'integer', 'min:0', 'max:12'],
            'family_three_months' => ['sometimes', 'integer', 'min:0', 'max:12'],
            'categories' => ['sometimes', 'array'],
            'categories.*.key' => ['required', Rule::in($year->categories()->pluck('key'))],
            'categories.*.name' => ['sometimes', 'string', 'max:100'],
            'categories.*.yearly_cents' => ['sometimes', 'integer', 'min:0', 'max:1000000'],
        ], [], [
            'child_max_age' => 'Höchstalter Kinder', 'youth_max_age' => 'Höchstalter Jugendliche',
            'bonn_pass_months' => 'Monate Bonn-Ausweis', 'family_two_months' => 'Monate Familie (2)',
            'family_three_months' => 'Monate Familie (3+)', 'categories.*.yearly_cents' => 'Jahresbeitrag',
        ])->validate();

        DB::transaction(function () use ($year, $data) {
            $year->update(collect($data)->except('categories')->all());
            foreach ($data['categories'] ?? [] as $cat) {
                $year->categories()->where('key', $cat['key'])->update(collect($cat)->only(['name', 'yearly_cents'])->all());
            }
        });
        Audit::log('fee_rules.updated', $year, ['year' => $year->year]);

        return $year->fresh('categories');
    }

    private function assertDraft(FeeYear $year, string $message): void
    {
        if ($year->status->isFrozen()) {
            throw ValidationException::withMessages(['status' => $message]);
        }
    }
}
