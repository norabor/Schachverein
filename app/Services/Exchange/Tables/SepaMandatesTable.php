<?php

namespace App\Services\Exchange\Tables;

use App\Models\Member;
use App\Models\SepaMandate;
use App\Services\Exchange\ExchangeTable;
use App\Services\Exchange\ImportContext;
use App\Services\MandateService;

class SepaMandatesTable extends ExchangeTable
{
    public function name(): string
    {
        return 'sepa_mandates';
    }

    public function label(): string
    {
        return 'SEPA-Mandate';
    }

    public function key(array $row): ?string
    {
        return isset($row['reference']) && $row['reference'] !== '' ? (string) $row['reference'] : null;
    }

    public function exists(array $row): bool
    {
        return ($key = $this->key($row)) !== null && SepaMandate::where('reference', $key)->exists();
    }

    public function rows(): iterable
    {
        foreach (SepaMandate::with('member')->orderBy('id')->cursor() as $m) {
            yield [
                'reference' => $m->reference,
                'member_number' => $m->member->member_number,
                'signed_on' => $m->signed_on->toDateString(),
                'revoked_on' => $m->revoked_on?->toDateString(),
            ];
        }
    }

    public function validate(array $row, ImportContext $context): array
    {
        $clean = validator($row, [
            'member_number' => ['required', 'string'],
            ...MandateService::rules(SepaMandate::where('reference', $this->key($row))->first()),
        ])->validate();
        if (! Member::where('member_number', $clean['member_number'])->exists() && ! $context->has('members', $clean['member_number'])) {
            $this->fail('member_number', 'Es gibt kein Mitglied mit dieser Mitgliedsnummer.');
        }

        return $clean;
    }

    public function save(array $clean, bool $exists): void
    {
        $member = Member::where('member_number', $clean['member_number'])->firstOrFail();
        SepaMandate::updateOrCreate(['reference' => $clean['reference']], [
            'member_id' => $member->id,
            'signed_on' => $clean['signed_on'],
            'revoked_on' => $clean['revoked_on'] ?? null,
        ]);
    }
}
