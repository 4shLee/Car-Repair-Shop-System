<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Enums\TaxMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    protected $fillable = [
        'invoice_number',
        'job_order_id',
        'customer_id',
        'status',
        'tax_mode',
        'tax_rate',
        'subtotal',
        'discount_amount',
        'tax_amount',
        'grand_total',
        'posted_by',
        'posted_at',
        'due_date',
    ];

    protected function casts(): array
    {
        return [
            'status' => InvoiceStatus::class,
            'tax_mode' => TaxMode::class,
            'tax_rate' => 'decimal:4',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'posted_at' => 'datetime',
            'due_date' => 'date',
        ];
    }

    public function jobOrder(): BelongsTo
    {
        return $this->belongsTo(JobOrder::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(PaymentAdjustment::class);
    }

    public function poster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function netPaid(): float
    {
        $paid = (float) $this->payments()->sum('amount');
        $adjusted = (float) $this->adjustments()->sum('amount');

        return round(max(0, $paid - $adjusted), 2);
    }

    public function balanceDue(): float
    {
        if ($this->status === InvoiceStatus::Voided) {
            return 0.0;
        }

        return round(max(0, (float) $this->grand_total - $this->netPaid()), 2);
    }
}
