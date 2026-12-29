<?php

namespace App\Enums;

enum FeeYearStatus: string
{
    case Draft = 'draft';
    case Billed = 'billed';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'in Vorbereitung',
            self::Billed => 'abgerechnet',
            self::Closed => 'abgeschlossen',
        };
    }

    /** Fees of a billed or closed year are frozen (REQ-011). */
    public function isFrozen(): bool
    {
        return $this !== self::Draft;
    }
}
