<?php

namespace App\Enums;

enum Gender: string
{
    case Female = 'female';
    case Male = 'male';
    case Diverse = 'diverse';

    public function label(): string
    {
        return match ($this) {
            self::Female => 'weiblich',
            self::Male => 'männlich',
            self::Diverse => 'divers',
        };
    }
}
