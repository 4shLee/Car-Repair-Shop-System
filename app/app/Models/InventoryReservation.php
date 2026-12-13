<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryReservation extends Model
{
    protected $fillable = [
        'job_order_id',
        'job_order_item_id',
        'part_id',
        'reserved_qty',
        'issued_qty',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'reserved_qty' => 'integer',
            'issued_qty' => 'integer',
        ];
    }

    public function jobOrder(): BelongsTo
    {
        return $this->belongsTo(JobOrder::class);
    }

    public function jobOrderItem(): BelongsTo
    {
        return $this->belongsTo(JobOrderItem::class);
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }

    public function remainingToIssue(): int
    {
        return max(0, $this->reserved_qty - $this->issued_qty);
    }
}
