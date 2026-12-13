<?php

namespace App\Enums;

enum InvoiceStatus: string
{
    case Draft = 'draft';
    case PostedUnpaid = 'posted_unpaid';
    case PartiallyPaid = 'partially_paid';
    case Paid = 'paid';
    case Voided = 'voided';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::PostedUnpaid => 'Posted / Unpaid',
            self::PartiallyPaid => 'Partially Paid',
            self::Paid => 'Paid',
            self::Voided => 'Voided',
        };
    }
}
