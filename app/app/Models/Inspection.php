<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inspection extends Model
{
    protected $fillable = [
        'appointment_id',
        'customer_id',
        'vehicle_id',
        'odometer',
        'fuel_level',
        'customer_concern',
        'condition_notes',
        'valuables_acknowledged',
        'photo_paths',
        'inspected_by',
        'inspected_at',
    ];

    protected function casts(): array
    {
        return [
            'odometer' => 'integer',
            'valuables_acknowledged' => 'boolean',
            'photo_paths' => 'array',
            'inspected_at' => 'datetime',
        ];
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspected_by');
    }

    public function diagnoses(): HasMany
    {
        return $this->hasMany(Diagnosis::class);
    }
}
