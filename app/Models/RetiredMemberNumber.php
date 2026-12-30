<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A member number that is no longer in use but may never be given out again. */
class RetiredMemberNumber extends Model
{
    protected $fillable = ['member_number', 'member_id'];

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }
}
