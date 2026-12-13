<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    protected $fillable = [
        'user_id',
        'employee_code',
        'full_name',
        'phone',
        'position',
        'specialization',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function mechanicAssignments(): HasMany
    {
        return $this->hasMany(MechanicAssignment::class);
    }

    public function activeAssignments(): HasMany
    {
        return $this->hasMany(MechanicAssignment::class)->whereNull('unassigned_at');
    }
}
