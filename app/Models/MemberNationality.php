<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemberNationality extends Model
{
    protected $fillable = ['country_code'];

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }
}
