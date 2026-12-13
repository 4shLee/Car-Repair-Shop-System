<?php

namespace App\Enums;

enum TaxMode: string
{
    case Inclusive = 'inclusive';
    case Exclusive = 'exclusive';
    case None = 'none';

    public function label(): string
    {
        return match ($this) {
            self::Inclusive => 'Tax Inclusive',
            self::Exclusive => 'Tax Exclusive',
            self::None => 'Non-Tax / None',
        };
    }
}
