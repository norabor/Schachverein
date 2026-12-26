<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Append-only log of views and changes (REQ-006).
 */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'action', 'changed_fields', 'ip_address'];

    protected function casts(): array
    {
        return [
            'changed_fields' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Record an action by the signed-in user. Pass field names only, never values.
     *
     * @param  list<string>|null  $changedFields
     */
    public static function record(string $action, ?Model $subject = null, ?array $changedFields = null): self
    {
        $log = new self([
            'user_id' => auth()->id(),
            'action' => $action,
            'changed_fields' => $changedFields,
            'ip_address' => request()?->ip(),
        ]);

        if ($subject !== null) {
            $log->auditable()->associate($subject);
        }

        $log->save();

        return $log;
    }
}
