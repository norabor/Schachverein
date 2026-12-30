<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SepaMandate extends Model
{
    protected $fillable = ['member_id', 'reference', 'signed_on', 'revoked_on'];

    protected function casts(): array
    {
        return [
            'signed_on' => 'date:Y-m-d',
            'revoked_on' => 'date:Y-m-d',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }
}
