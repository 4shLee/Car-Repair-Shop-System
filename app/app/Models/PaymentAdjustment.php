<?php

namespace App\Models;

use App\Enums\PaymentAdjustmentType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentAdjustment extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'adjustment_number',
        'payment_id',
        'invoice_id',
        'adjustment_type',
        'amount',
        'reason',
        'requested_by',
        'approved_by',
        'adjusted_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'adjustment_type' => PaymentAdjustmentType::class,
            'amount' => 'decimal:2',
            'adjusted_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
