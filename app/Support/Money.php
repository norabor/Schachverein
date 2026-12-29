<?php

namespace App\Support;

final class Money
{
    public static function format(?int $cents): string
    {
        if ($cents === null) {
            return '';
        }

        return number_format($cents / 100, 2, ',', '.').' €';
    }

    /** Plain decimal for files, for example 72.00. */
    public static function decimal(?int $cents): string
    {
        return $cents === null ? '' : number_format($cents / 100, 2, '.', '');
    }
}
