<?php

namespace App\Enums;

enum QuotationStatus: string
{
    case Draft = 'draft';
    case Presented = 'presented';
    case PartiallyApproved = 'partially_approved';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Expired = 'expired';
    case Superseded = 'superseded';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Presented => 'Presented',
            self::PartiallyApproved => 'Partially Approved',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
            self::Expired => 'Expired',
            self::Superseded => 'Superseded',
        };
    }

    public function isEditable(): bool
    {
        return $this === self::Draft;
    }
}
