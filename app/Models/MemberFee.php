<?php

namespace App\Models;

use App\Enums\FeeStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MemberFee extends Model
{
    protected $fillable = [
        'member_id', 'fee_year_id', 'category_key', 'calculated_cents', 'amount_cents', 'breakdown',
        'hints', 'is_manual', 'manual_reason', 'created_by',
    ];

    protected $attributes = [
        'paid_cents' => 0,
        'status' => 'open',
        'is_manual' => false,
    ];

    protected function casts(): array
    {
        return [
            'calculated_cents' => 'integer',
            'amount_cents' => 'integer',
            'paid_cents' => 'integer',
            'status' => FeeStatus::class,
            'breakdown' => 'array',
            'hints' => 'array',
            'is_manual' => 'boolean',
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

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('paid_on');
    }

    public function openCents(): int
    {
        return $this->amount_cents - $this->paid_cents;
    }

    /** Recomputes the paid amount and status from the stored payments (REQ-021). */
    public function refreshPaymentStatus(): void
    {
        $this->paid_cents = (int) $this->payments()->sum('amount_cents');
        $this->status = match (true) {
            $this->paid_cents >= $this->amount_cents => FeeStatus::Paid,
            $this->paid_cents > 0 => FeeStatus::Partial,
            default => FeeStatus::Open,
        };
        $this->save();
    }
}
