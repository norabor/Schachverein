<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bank details of a member (REQ-005, REQ-006). All values are encrypted at
 * rest with the application key; keep APP_KEY safe and backed up, or the
 * data cannot be read again.
 */
class MemberBankAccount extends Model
{
    protected $fillable = [
        'iban',
        'bic',
        'bank_name',
        'account_holder',
        'payment_method',
    ];

    protected $hidden = [
        'iban',
        'bic',
        'bank_name',
        'account_holder',
    ];

    protected $attributes = [
        'payment_method' => 'bank_transfer',
    ];

    protected function casts(): array
    {
        return [
            'iban' => 'encrypted',
            'bic' => 'encrypted',
            'bank_name' => 'encrypted',
            'account_holder' => 'encrypted',
            'payment_method' => PaymentMethod::class,
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * The IBAN as board members see it, for example DE89 **** **** 3000.
     */
    public function maskedIban(): ?string
    {
        $iban = $this->iban === null ? null : strtoupper(preg_replace('/\s+/', '', $this->iban));

        if ($iban === null || strlen($iban) < 8) {
            return null;
        }

        return substr($iban, 0, 4).' **** **** '.substr($iban, -4);
    }
}
