<?php

namespace App\Enums;

enum LearningMode: string
{
    case TatapMuka = 'tatap_muka';
    case Tutorial = 'tutorial';
    case Mandiri = 'mandiri';
    case Umum = 'umum';

    public function label(): string
    {
        return match ($this) {
            self::TatapMuka => 'Tatap Muka',
            self::Tutorial => 'Tutorial',
            self::Mandiri => 'Mandiri / Daring',
            self::Umum => 'Terbuka / Umum',
        };
    }
}
