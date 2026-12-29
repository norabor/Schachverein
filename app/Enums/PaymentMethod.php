<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Sepa = 'sepa';
    case Transfer = 'transfer';
    case Cash = 'cash';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Sepa => 'SEPA-Lastschrift',
            self::Transfer => 'Überweisung',
            self::Cash => 'Bar',
            self::Other => 'Sonstiges',
        };
    }
}
