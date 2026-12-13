<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleRelease extends Model
{
    protected $fillable = [
        'job_order_id',
        'released_by',
        'received_by_name',
        'received_by_relation',
        'credit_override',
        'credit_override_by',
        'credit_override_reason',
        'handover_notes',
        'released_at',
    ];

    protected function casts(): array
    {
        return [
            'credit_override' => 'boolean',
            'released_at' => 'datetime',
        ];
    }

    public function jobOrder(): BelongsTo
    {
        return $this->belongsTo(JobOrder::class);
    }

    public function releaser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'released_by');
    }

    public function creditOverrideManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'credit_override_by');
    }
}
