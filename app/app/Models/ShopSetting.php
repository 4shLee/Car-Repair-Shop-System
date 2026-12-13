<?php

namespace App\Models;

use App\Enums\TaxMode;
use Illuminate\Database\Eloquent\Model;

class ShopSetting extends Model
{
    protected $fillable = [
        'shop_name',
        'currency_code',
        'currency_symbol',
        'timezone',
        'tax_mode',
        'tax_rate',
        'quote_prefix',
        'jo_prefix',
        'invoice_prefix',
        'po_prefix',
        'warranty_terms',
        'photo_retention_years',
    ];

    protected function casts(): array
    {
        return [
            'tax_mode' => TaxMode::class,
            'tax_rate' => 'decimal:4',
            'photo_retention_years' => 'integer',
        ];
    }

    public static function current(): self
    {
        return static::query()->first() ?? new self([
            'shop_name' => 'CRSMS Auto Care',
            'currency_code' => 'PHP',
            'currency_symbol' => '₱',
            'timezone' => 'Asia/Manila',
            'tax_mode' => TaxMode::Inclusive,
            'tax_rate' => '0.1200',
            'quote_prefix' => 'QT',
            'jo_prefix' => 'JO',
            'invoice_prefix' => 'INV',
            'po_prefix' => 'PO',
            'photo_retention_years' => 3,
        ]);
    }

    public function formatMoney(string|int|float $amount): string
    {
        return $this->currency_symbol . number_format((float) $amount, 2);
    }
}
