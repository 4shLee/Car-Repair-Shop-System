<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QualityInspection extends Model
{
    protected $fillable = [
        'job_order_id',
        'inspector_id',
        'result',
        'checklist_json',
        'notes',
        'override_by_manager_id',
        'inspected_at',
    ];

    protected function casts(): array
    {
        return [
            'checklist_json' => 'array',
            'inspected_at' => 'datetime',
        ];
    }

    public function jobOrder(): BelongsTo
    {
        return $this->belongsTo(JobOrder::class);
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspector_id');
    }

    public function managerOverride(): BelongsTo
    {
        return $this->belongsTo(User::class, 'override_by_manager_id');
    }
}
