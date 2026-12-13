<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RepairUpdate extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'job_order_id',
        'user_id',
        'update_type',
        'notes',
        'requires_supplementary_quote',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'requires_supplementary_quote' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function jobOrder(): BelongsTo
    {
        return $this->belongsTo(JobOrder::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
