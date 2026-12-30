<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = ['member_fee_id', 'paid_on', 'amount_cents', 'method', 'note', 'created_by'];

    protected function casts(): array
    {
        return [
            'paid_on' => 'date:Y-m-d',
            'amount_cents' => 'integer',
            'method' => PaymentMethod::class,
        ];
    }

    public function fee(): BelongsTo
    {
        return $this->belongsTo(MemberFee::class, 'member_fee_id');
    }
}
