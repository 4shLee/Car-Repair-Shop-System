<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Service extends Model
{
    protected $fillable = [
        'service_category_id',
        'code',
        'name',
        'default_labor_hours',
        'default_price',
        'is_taxable',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'default_labor_hours' => 'decimal:2',
            'default_price' => 'decimal:2',
            'is_taxable' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }
}
