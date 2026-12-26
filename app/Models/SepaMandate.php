<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SepaMandate extends Model
{
    protected $fillable = ['reference', 'signed_on', 'revoked_on'];

    protected function casts(): array
    {
        return [
            'signed_on' => 'date',
            'revoked_on' => 'date',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }
}
