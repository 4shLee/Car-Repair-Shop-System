<?php

namespace App\Services;

use App\Enums\TaxMode;

class TaxCalculator
{
    /**
     * @param  iterable<array{quantity: int|float, unit_price: int|float|string, discount_amount?: int|float|string, is_taxable?: bool}>  $lines
     * @return array{subtotal: string, discount_amount: string, tax_amount: string, grand_total: string}
     */
    public function calculate(iterable $lines, TaxMode $taxMode, float $taxRate, float $headerDiscount = 0.0): array
    {
        $subtotal = 0.0;
        $lineDiscountSum = 0.0;
        $taxableAfterLineDiscount = 0.0;

        foreach ($lines as $line) {
            $qty = (int) $line['quantity'];
            $price = (float) $line['unit_price'];
            $lineDiscount = (float) ($line['discount_amount'] ?? 0);
            $gross = round($qty * $price, 2);
            $netLine = max(0.0, round($gross - $lineDiscount, 2));

            $subtotal += $gross;
            $lineDiscountSum += $lineDiscount;

            if ($line['is_taxable'] ?? true) {
                $taxableAfterLineDiscount += $netLine;
            }
        }

        $totalDiscount = round($lineDiscountSum + max(0.0, $headerDiscount), 2);
        $netBeforeHeaderTax = max(0.0, round($subtotal - $totalDiscount, 2));
        $taxableNet = max(0.0, round($taxableAfterLineDiscount - max(0.0, $headerDiscount), 2));

        $taxAmount = 0.0;
        $grandTotal = $netBeforeHeaderTax;

        if ($taxMode === TaxMode::Exclusive && $taxRate > 0) {
            $taxAmount = round($taxableNet * $taxRate, 2);
            $grandTotal = round($netBeforeHeaderTax + $taxAmount, 2);
        } elseif ($taxMode === TaxMode::Inclusive && $taxRate > 0) {
            $taxAmount = round($taxableNet - ($taxableNet / (1 + $taxRate)), 2);
            $grandTotal = $netBeforeHeaderTax;
        }

        return [
            'subtotal' => number_format($subtotal, 2, '.', ''),
            'discount_amount' => number_format($totalDiscount, 2, '.', ''),
            'tax_amount' => number_format($taxAmount, 2, '.', ''),
            'grand_total' => number_format($grandTotal, 2, '.', ''),
        ];
    }
}
