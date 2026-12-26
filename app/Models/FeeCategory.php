<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeeCategory extends Model
{
    protected $fillable = ['key', 'name', 'min_age', 'max_age', 'amount_cents', 'sort_order'];

    public function feeYear(): BelongsTo
    {
        return $this->belongsTo(FeeYear::class);
    }
}
