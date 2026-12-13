<?php

namespace App\Enums;

enum PaymentAdjustmentType: string
{
    case Void = 'void';
    case Reversal = 'reversal';
    case Refund = 'refund';

    public function label(): string
    {
        return match ($this) {
            self::Void => 'Void',
            self::Reversal => 'Reversal',
            self::Refund => 'Refund',
        };
    }
}
