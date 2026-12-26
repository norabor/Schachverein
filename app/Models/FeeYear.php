<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeeYear extends Model
{
    protected $fillable = ['year', 'reference_date', 'settings'];

    protected function casts(): array
    {
        return [
            'reference_date' => 'date',
            'settings' => 'array',
            'billed_at' => 'datetime',
        ];
    }

    public function categories(): HasMany
    {
        return $this->hasMany(FeeCategory::class)->orderBy('sort_order');
    }

    public function memberFees(): HasMany
    {
        return $this->hasMany(MemberFee::class);
    }

    /** A billed year is frozen (REQ-011). */
    public function isBilled(): bool
    {
        return $this->billed_at !== null;
    }
}
