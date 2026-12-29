<?php

namespace App\Services\Exchange\Tables;

use App\Models\AuditLog;
use App\Services\Exchange\ExchangeTable;
use App\Services\Exchange\ImportContext;

/** The audit log can be exported, but never imported, so nobody can rewrite it. */
class AuditLogsTable extends ExchangeTable
{
    public function name(): string
    {
        return 'audit_logs';
    }

    public function label(): string
    {
        return 'Protokoll';
    }

    public function importable(): bool
    {
        return false;
    }

    public function key(array $row): ?string
    {
        return isset($row['id']) ? (string) $row['id'] : null;
    }

    public function exists(array $row): bool
    {
        return false;
    }

    public function rows(): iterable
    {
        foreach (AuditLog::with('user')->orderBy('id')->cursor() as $log) {
            yield [
                'id' => $log->id, 'created_at' => $log->created_at->toIso8601String(), 'user' => $log->user?->email,
                'action' => $log->action, 'subject_type' => $log->subject_type, 'subject_id' => $log->subject_id,
                'details' => $log->details, 'ip_address' => $log->ip_address,
            ];
        }
    }

    public function validate(array $row, ImportContext $context): array
    {
        $this->fail('table', 'Das Protokoll kann nicht importiert werden.');
    }

    public function save(array $clean, bool $exists): void {}
}
