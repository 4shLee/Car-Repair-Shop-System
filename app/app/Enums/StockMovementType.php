<?php

namespace App\Enums;

enum StockMovementType: string
{
    case PurchaseReceipt = 'PURCHASE_RECEIPT';
    case IssueToJobOrder = 'ISSUE_TO_JO';
    case ReturnUnused = 'RETURN_UNUSED';
    case ReturnDefective = 'RETURN_DEFECTIVE';
    case Adjustment = 'ADJUSTMENT';

    public function label(): string
    {
        return match ($this) {
            self::PurchaseReceipt => 'Purchase Receipt',
            self::IssueToJobOrder => 'Issued to Job Order',
            self::ReturnUnused => 'Return (Unused)',
            self::ReturnDefective => 'Return (Defective)',
            self::Adjustment => 'Stock Adjustment',
        };
    }
}
