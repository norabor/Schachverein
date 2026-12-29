<?php

namespace App\Services\Exchange;

use App\Services\Exchange\Tables\AuditLogsTable;
use App\Services\Exchange\Tables\FamilyGroupsTable;
use App\Services\Exchange\Tables\FeeCategoriesTable;
use App\Services\Exchange\Tables\FeeYearsTable;
use App\Services\Exchange\Tables\MemberFeesTable;
use App\Services\Exchange\Tables\MembersTable;
use App\Services\Exchange\Tables\PaymentsTable;
use App\Services\Exchange\Tables\SepaMandatesTable;
use App\Services\Exchange\Tables\UsersTable;

final class Tables
{
    public const FORMAT_VERSION = 1;

    /** In import order: a table only refers to tables before it. */
    public static function all(): array
    {
        $tables = [
            new FamilyGroupsTable, new MembersTable, new SepaMandatesTable, new FeeYearsTable,
            new FeeCategoriesTable, new MemberFeesTable, new PaymentsTable, new UsersTable, new AuditLogsTable,
        ];

        return collect($tables)->keyBy(fn (ExchangeTable $t) => $t->name())->all();
    }

    public static function get(string $name): ?ExchangeTable
    {
        return self::all()[$name] ?? null;
    }

    public static function export(ExchangeTable $table): array
    {
        $rows = [];
        foreach ($table->rows() as $row) {
            $rows[] = $row;
        }

        return ['table' => $table->name(), 'rows' => $rows];
    }
}
