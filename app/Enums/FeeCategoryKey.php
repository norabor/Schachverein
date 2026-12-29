<?php

namespace App\Enums;

/** The six fee categories of REQ-020 with their starting yearly fee in cents. */
enum FeeCategoryKey: string
{
    case Adult = 'adult';
    case Reduced = 'reduced';
    case Youth = 'youth';
    case Child = 'child';
    case Passive = 'passive';
    case Supporting = 'supporting';

    public function label(): string
    {
        return match ($this) {
            self::Adult => 'Erwachsene',
            self::Reduced => 'Ermäßigt',
            self::Youth => 'Jugendliche',
            self::Child => 'Kinder',
            self::Passive => 'Passive Mitglieder',
            self::Supporting => 'Fördermitglieder',
        };
    }

    public function defaultYearlyCents(): int
    {
        return match ($this) {
            self::Adult => 7200,
            self::Reduced => 5000,
            self::Youth => 4200,
            self::Child => 3360,
            self::Passive => 4800,
            self::Supporting => 3700,
        };
    }
}
