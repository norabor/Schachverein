<?php

namespace App\Enums;

enum ReducedReason: string
{
    case Pupil = 'pupil';
    case Student = 'student';
    case Trainee = 'trainee';
    case Service = 'service';
    case SecondMember = 'second_member';

    public function label(): string
    {
        return match ($this) {
            self::Pupil => 'Schüler/in',
            self::Student => 'Student/in',
            self::Trainee => 'Auszubildende/r',
            self::Service => 'Wehr- oder Freiwilligendienst',
            self::SecondMember => 'Zweitmitglied',
        };
    }
}
