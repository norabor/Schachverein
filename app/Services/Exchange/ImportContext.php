<?php

namespace App\Services\Exchange;

/** Keys of rows that are part of the same import, so later tables can refer to them. */
final class ImportContext
{
    /** @var array<string, array<string, true>> */
    private array $keys = [];

    public function add(string $table, ?string $key): void
    {
        if ($key !== null) {
            $this->keys[$table][$key] = true;
        }
    }

    public function has(string $table, ?string $key): bool
    {
        return $key !== null && isset($this->keys[$table][$key]);
    }
}
