<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Part extends Model
{
    protected $fillable = [
        'sku',
        'name',
        'category',
        'unit_of_measure',
        'cost_price',
        'selling_price',
        'on_hand_qty',
        'reserved_qty',
        'reorder_level',
        'bin_location',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'cost_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'on_hand_qty' => 'integer',
            'reserved_qty' => 'integer',
            'reorder_level' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function getAvailableQtyAttribute(): int
    {
        return max(0, $this->on_hand_qty - $this->reserved_qty);
    }

    public function isLowStock(): bool
    {
        return $this->available_qty <= $this->reorder_level;
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(InventoryReservation::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(InventoryTransaction::class)->latest('created_at');
    }
}
