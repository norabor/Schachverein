<?php

namespace App\Enums;

enum MembershipType: string
{
    case Active = 'active';
    case Passive = 'passive';
    case Supporting = 'supporting';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'aktiv',
            self::Passive => 'passiv',
            self::Supporting => 'fördernd',
        };
    }
}
