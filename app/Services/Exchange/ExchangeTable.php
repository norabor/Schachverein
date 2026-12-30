<?php

namespace App\Services\Exchange;

use Illuminate\Validation\ValidationException;

/** One table of the JSON export and import (REQ-018). */
abstract class ExchangeTable
{
    abstract public function name(): string;

    abstract public function label(): string;

    /** Natural key of a row, used to find existing rows. */
    abstract public function key(array $row): ?string;

    abstract public function exists(array $row): bool;

    /** @return iterable<array<string, mixed>> */
    abstract public function rows(): iterable;

    /**
     * Checks a row with the same rules as the interface and returns clean values.
     *
     * @throws ValidationException
     */
    abstract public function validate(array $row, ImportContext $context): array;

    abstract public function save(array $clean, bool $exists): void;

    public function importable(): bool
    {
        return true;
    }

    protected function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
