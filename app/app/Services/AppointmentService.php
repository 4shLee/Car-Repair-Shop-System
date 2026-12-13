<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Bay;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AppointmentService
{
    public function __construct(
        private readonly SequenceGenerator $sequences,
        private readonly AuditLogger $audit,
    ) {}

    public function book(array $data, User $actor): Appointment
    {
        return DB::transaction(function () use ($data, $actor): Appointment {
            $vehicle = Vehicle::query()->findOrFail($data['vehicle_id']);
            if ((int) $vehicle->customer_id !== (int) $data['customer_id']) {
                throw ValidationException::withMessages([
                    'vehicle_id' => 'Selected vehicle does not belong to the selected customer.',
                ]);
            }

            $bay = Bay::query()->lockForUpdate()->findOrFail($data['bay_id']);
            if (! $bay->is_active) {
                throw ValidationException::withMessages([
                    'bay_id' => 'Selected workshop bay is inactive.',
                ]);
            }

            $start = $data['scheduled_start'] instanceof CarbonInterface
                ? $data['scheduled_start']
                : now()->parse($data['scheduled_start']);
            $end = $data['scheduled_end'] instanceof CarbonInterface
                ? $data['scheduled_end']
                : now()->parse($data['scheduled_end']);

            if ($end->lte($start)) {
                throw ValidationException::withMessages([
                    'scheduled_end' => 'End time must be after start time.',
                ]);
            }

            $conflict = Appointment::query()
                ->where('bay_id', $bay->id)
                ->whereIn('status', [AppointmentStatus::Scheduled->value, AppointmentStatus::Confirmed->value])
                ->where('scheduled_start', '<', $end)
                ->where('scheduled_end', '>', $start)
                ->exists();

            if ($conflict) {
                throw ValidationException::withMessages([
                    'bay_id' => 'This workshop bay already has an overlapping appointment in the selected time slot.',
                ]);
            }

            $appointment = Appointment::query()->create([
                'appointment_number' => $this->sequences->next('appointments', 'appointment_number', 'APT'),
                'customer_id' => $data['customer_id'],
                'vehicle_id' => $vehicle->id,
                'bay_id' => $bay->id,
                'scheduled_start' => $start,
                'scheduled_end' => $end,
                'status' => AppointmentStatus::Scheduled,
                'concern' => $data['concern'],
                'created_by' => $actor->id,
            ]);

            $this->audit->log('appointment.booked', $appointment, null, [
                'bay_id' => $bay->id,
                'scheduled_start' => $start->toIso8601String(),
                'scheduled_end' => $end->toIso8601String(),
            ], $actor);

            return $appointment;
        });
    }

    public function updateStatus(Appointment $appointment, AppointmentStatus $newStatus, User $actor): Appointment
    {
        return DB::transaction(function () use ($appointment, $newStatus, $actor): Appointment {
            $old = $appointment->status->value;
            $appointment->update(['status' => $newStatus]);

            $this->audit->log('appointment.status_changed', $appointment, ['status' => $old], ['status' => $newStatus->value], $actor);

            return $appointment->fresh();
        });
    }
}
