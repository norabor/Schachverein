<?php

namespace App\Services\Exchange\Tables;

use App\Enums\FeeCategoryKey;
use App\Models\FeeYear;
use App\Models\Member;
use App\Models\MemberFee;
use App\Services\Exchange\ExchangeTable;
use App\Services\Exchange\ImportContext;
use Illuminate\Validation\Rule;

class MemberFeesTable extends ExchangeTable
{
    public function name(): string
    {
        return 'member_fees';
    }

    public function label(): string
    {
        return 'Beiträge';
    }

    public function key(array $row): ?string
    {
        return isset($row['member_number'], $row['year']) ? $row['member_number'].'/'.$row['year'] : null;
    }

    public function exists(array $row): bool
    {
        return $this->find($row) !== null;
    }

    private function find(array $row): ?MemberFee
    {
        return MemberFee::whereHas('member', fn ($q) => $q->where('member_number', $row['member_number'] ?? null))
            ->whereHas('feeYear', fn ($q) => $q->where('year', $row['year'] ?? null))->first();
    }

    public function rows(): iterable
    {
        foreach (MemberFee::with(['member', 'feeYear'])->orderBy('id')->cursor() as $f) {
            yield [
                'member_number' => $f->member->member_number,
                'year' => $f->feeYear->year,
                'category' => $f->category_key,
                'calculated_cents' => $f->calculated_cents,
                'amount_cents' => $f->amount_cents,
                'paid_cents' => $f->paid_cents,
                'status' => $f->status->value,
                'is_manual' => $f->is_manual,
                'manual_reason' => $f->manual_reason,
                'breakdown' => $f->breakdown,
                'hints' => $f->hints,
            ];
        }
    }

    public function validate(array $row, ImportContext $context): array
    {
        $clean = validator($row, [
            'member_number' => ['required', 'string'],
            'year' => ['required', 'integer'],
            'category' => ['nullable', Rule::enum(FeeCategoryKey::class)],
            'calculated_cents' => ['nullable', 'integer'],
            'amount_cents' => ['required', 'integer'],
            'is_manual' => ['sometimes', 'boolean'],
            'manual_reason' => ['nullable', 'string', 'required_if_accepted:is_manual'],
            'breakdown' => ['nullable', 'array'],
            'hints' => ['nullable', 'array'],
        ], ['manual_reason.required_if_accepted' => 'Ein manueller Beitrag braucht eine Begründung.'])->validate();
        if (! Member::where('member_number', $clean['member_number'])->exists() && ! $context->has('members', $clean['member_number'])) {
            $this->fail('member_number', 'Es gibt kein Mitglied mit dieser Mitgliedsnummer.');
        }
        $year = FeeYear::where('year', $clean['year'])->first();
        if (! $year && ! $context->has('fee_years', (string) $clean['year'])) {
            $this->fail('year', 'Dieses Beitragsjahr gibt es nicht.');
        }
        if ($year?->status->isFrozen() && $this->find($clean)) {
            $this->fail('year', 'Dieses Beitragsjahr ist abgerechnet; seine Beiträge können nicht mehr geändert werden.');
        }

        return $clean;
    }

    public function save(array $clean, bool $exists): void
    {
        $member = Member::where('member_number', $clean['member_number'])->firstOrFail();
        $year = FeeYear::where('year', $clean['year'])->firstOrFail();
        $fee = MemberFee::updateOrCreate(['member_id' => $member->id, 'fee_year_id' => $year->id], [
            'category_key' => $clean['category'] ?? null,
            'calculated_cents' => $clean['calculated_cents'] ?? null,
            'amount_cents' => $clean['amount_cents'],
            'is_manual' => (bool) ($clean['is_manual'] ?? false),
            'manual_reason' => $clean['manual_reason'] ?? null,
            'breakdown' => $clean['breakdown'] ?? null,
            'hints' => $clean['hints'] ?? null,
        ]);
        $fee->refreshPaymentStatus();
    }
}
