<?php

namespace App\Services\Exchange\Tables;

use App\Enums\FeeYearStatus;
use App\Models\FeeYear;
use App\Services\Exchange\ExchangeTable;
use App\Services\Exchange\ImportContext;
use Illuminate\Validation\Rule;

class FeeYearsTable extends ExchangeTable
{
    private const RULE_FIELDS = ['child_max_age', 'youth_max_age', 'bonn_pass_months', 'family_two_months', 'family_three_months'];

    public function name(): string
    {
        return 'fee_years';
    }

    public function label(): string
    {
        return 'Beitragsjahre und Regeln';
    }

    public function key(array $row): ?string
    {
        return isset($row['year']) ? (string) $row['year'] : null;
    }

    public function exists(array $row): bool
    {
        return isset($row['year']) && FeeYear::where('year', $row['year'])->exists();
    }

    public function rows(): iterable
    {
        foreach (FeeYear::orderBy('year')->get() as $y) {
            yield ['year' => $y->year, 'status' => $y->status->value] + $y->only(self::RULE_FIELDS);
        }
    }

    public function validate(array $row, ImportContext $context): array
    {
        $clean = validator($row, [
            'year' => ['required', 'integer', 'min:1900', 'max:2200'],
            'status' => ['sometimes', Rule::enum(FeeYearStatus::class)],
            ...collect(self::RULE_FIELDS)->mapWithKeys(fn ($f) => [$f => ['sometimes', 'integer', 'min:0', 'max:30']])->all(),
        ])->validate();
        $existing = FeeYear::where('year', $clean['year'])->first();
        if ($existing && $existing->status->isFrozen()) {
            $this->fail('year', 'Dieses Beitragsjahr ist abgerechnet; seine Regeln können nicht mehr geändert werden.');
        }

        return $clean;
    }

    public function save(array $clean, bool $exists): void
    {
        FeeYear::updateOrCreate(['year' => $clean['year']], collect($clean)->except('year')->all());
    }
}
