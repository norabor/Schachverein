<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Treasurer = 'treasurer';
    case Board = 'board';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Treasurer => 'Kassenwart',
            self::Board => 'Vorstand',
        };
    }
}
