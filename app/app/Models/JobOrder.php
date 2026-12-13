<?php

namespace App\Models;

use App\Enums\JobOrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class JobOrder extends Model
{
    protected $fillable = [
        'jo_number',
        'customer_id',
        'vehicle_id',
        'quotation_id',
        'inspection_id',
        'status',
        'priority',
        'started_at',
        'completed_at',
        'released_at',
        'cancelled_at',
        'cancellation_reason',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => JobOrderStatus::class,
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'released_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class, 'quotation_id');
    }

    public function supplementaryQuotations(): HasMany
    {
        return $this->hasMany(Quotation::class, 'job_order_id');
    }

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(Inspection::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(JobOrderItem::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(MechanicAssignment::class);
    }

    public function activeAssignments(): HasMany
    {
        return $this->hasMany(MechanicAssignment::class)->whereNull('unassigned_at');
    }

    public function repairUpdates(): HasMany
    {
        return $this->hasMany(RepairUpdate::class)->latest('created_at');
    }

    public function qualityInspections(): HasMany
    {
        return $this->hasMany(QualityInspection::class)->latest('inspected_at');
    }

    public function release(): HasOne
    {
        return $this->hasOne(VehicleRelease::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(InventoryReservation::class);
    }

    public function inventoryTransactions(): HasMany
    {
        return $this->hasMany(InventoryTransaction::class)->latest('created_at');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isAssignedToUser(User $user): bool
    {
        if (! $user->employee) {
            return false;
        }

        return $this->activeAssignments()->where('employee_id', $user->employee->id)->exists();
    }

    public function hasActivePerformingUser(User $user): bool
    {
        if (! $user->employee) {
            return false;
        }

        return $this->assignments()->where('employee_id', $user->employee->id)->exists();
    }

    public function hasPassedQa(): bool
    {
        $latest = $this->qualityInspections()->first();

        return $latest !== null && $latest->result === 'passed';
    }
}
