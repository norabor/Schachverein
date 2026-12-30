<?php

namespace App\Services\Exchange\Tables;

use App\Enums\FeeCategoryKey;
use App\Models\FeeCategory;
use App\Models\FeeYear;
use App\Services\Exchange\ExchangeTable;
use App\Services\Exchange\ImportContext;
use Illuminate\Validation\Rule;

class FeeCategoriesTable extends ExchangeTable
{
    public function name(): string
    {
        return 'fee_categories';
    }

    public function label(): string
    {
        return 'Beitragskategorien';
    }

    public function key(array $row): ?string
    {
        return isset($row['year'], $row['key']) ? $row['year'].'/'.$row['key'] : null;
    }

    public function exists(array $row): bool
    {
        return $this->find($row) !== null;
    }

    private function find(array $row): ?FeeCategory
    {
        $year = FeeYear::where('year', $row['year'] ?? null)->first();

        return $year?->categories()->where('key', $row['key'] ?? null)->first();
    }

    public function rows(): iterable
    {
        foreach (FeeCategory::with('feeYear')->get()->sortBy(fn ($c) => [$c->feeYear->year, $c->id]) as $c) {
            yield ['year' => $c->feeYear->year, 'key' => $c->key, 'name' => $c->name, 'yearly_cents' => $c->yearly_cents];
        }
    }

    public function validate(array $row, ImportContext $context): array
    {
        $clean = validator($row, [
            'year' => ['required', 'integer'],
            'key' => ['required', Rule::enum(FeeCategoryKey::class)],
            'name' => ['required', 'string', 'max:100'],
            'yearly_cents' => ['required', 'integer', 'min:0'],
        ])->validate();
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
        $year = FeeYear::where('year', $clean['year'])->firstOrFail();
        $year->categories()->updateOrCreate(['key' => $clean['key']], ['name' => $clean['name'], 'yearly_cents' => $clean['yearly_cents']]);
    }
}
