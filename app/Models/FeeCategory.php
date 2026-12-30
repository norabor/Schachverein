<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeeCategory extends Model
{
    protected $fillable = ['fee_year_id', 'key', 'name', 'yearly_cents'];

    protected function casts(): array
    {
        return ['yearly_cents' => 'integer'];
    }

    public function feeYear(): BelongsTo
    {
        return $this->belongsTo(FeeYear::class);
    }
}
