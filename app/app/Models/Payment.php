<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'payment_number',
        'invoice_id',
        'idempotency_key',
        'payment_type',
        'method',
        'amount',
        'reference_number',
        'received_by',
        'paid_at',
        'notes',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'method' => PaymentMethod::class,
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(PaymentAdjustment::class);
    }

    public function adjustedAmount(): float
    {
        return round((float) $this->adjustments()->sum('amount'), 2);
    }

    public function refundableRemaining(): float
    {
        return round(max(0, (float) $this->amount - $this->adjustedAmount()), 2);
    }
}
