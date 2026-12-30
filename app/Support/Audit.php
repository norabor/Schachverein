<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/** Writes the audit log: who did what, when (REQ-006, REQ-012, REQ-018, REQ-021). */
final class Audit
{
    public static function log(string $action, ?Model $subject = null, array $details = []): AuditLog
    {
        $request = request();

        return AuditLog::create([
            'user_id' => $request?->user()?->id,
            'action' => $action,
            'subject_type' => $subject ? strtolower(class_basename($subject)) : null,
            'subject_id' => $subject?->getKey(),
            'details' => $details ?: null,
            'ip_address' => $request?->ip(),
        ]);
    }
}
