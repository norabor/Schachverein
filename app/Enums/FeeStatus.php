<?php

namespace App\Enums;

enum FeeStatus: string
{
    case Open = 'open';
    case Partial = 'partial';
    case Paid = 'paid';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'offen',
            self::Partial => 'teilweise bezahlt',
            self::Paid => 'bezahlt',
        };
    }
}
