<?php

namespace App\Services\Exchange\Tables;

use App\Models\FamilyGroup;
use App\Services\Exchange\ExchangeTable;
use App\Services\Exchange\ImportContext;

class FamilyGroupsTable extends ExchangeTable
{
    public function name(): string
    {
        return 'family_groups';
    }

    public function label(): string
    {
        return 'Familien';
    }

    public function key(array $row): ?string
    {
        return isset($row['id']) ? (string) $row['id'] : null;
    }

    public function exists(array $row): bool
    {
        return isset($row['id']) && FamilyGroup::whereKey($row['id'])->exists();
    }

    public function rows(): iterable
    {
        foreach (FamilyGroup::orderBy('id')->cursor() as $g) {
            yield ['id' => $g->id, 'name' => $g->name];
        }
    }

    public function validate(array $row, ImportContext $context): array
    {
        return validator($row, ['id' => ['required', 'integer', 'min:1'], 'name' => ['required', 'string', 'max:100']])->validate();
    }

    public function save(array $clean, bool $exists): void
    {
        $group = FamilyGroup::findOrNew($clean['id']);
        $group->id = $clean['id'];
        $group->name = $clean['name'];
        $group->save();
    }
}
