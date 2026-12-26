<?php

namespace App\Models;

use App\Support\Iban;
use Illuminate\Database\Eloquent\Model;

/**
 * An entry of the public bank directory (see `php artisan banks:import`).
 */
class Bank extends Model
{
    protected $fillable = ['country', 'bank_code', 'bic', 'name'];

    /** The bank an IBAN belongs to, if the directory knows it. */
    public static function forIban(?string $iban): ?self
    {
        if (! Iban::isValid($iban)) {
            return null;
        }

        $code = Iban::bankCode($iban);

        return $code === null ? null : self::where('country', substr(Iban::normalize($iban), 0, 2))
            ->where('bank_code', $code)
            ->first();
    }
}
