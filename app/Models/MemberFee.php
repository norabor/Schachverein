<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemberFee extends Model
{
    protected $fillable = [
        'fee_year_id',
        'fee_category_id',
        'calculated_cents',
        'breakdown',
        'override_cents',
        'override_reason',
    ];

    protected function casts(): array
    {
        return [
            'breakdown' => 'array',
            'overridden_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function feeYear(): BelongsTo
    {
        return $this->belongsTo(FeeYear::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FeeCategory::class, 'fee_category_id');
    }

    /** Overridden fees are marked as manual in lists and exports (REQ-010). */
    public function isManual(): bool
    {
        return $this->override_cents !== null;
    }

    public function amountCents(): int
    {
        return $this->override_cents ?? $this->calculated_cents;
    }
}
