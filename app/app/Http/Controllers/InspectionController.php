<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Diagnosis;
use App\Models\Inspection;
use App\Models\Vehicle;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InspectionController extends Controller
{
    public function show(Inspection $inspection): View
    {
        Gate::authorize('manage-appointments');
        $inspection->load(['customer', 'vehicle', 'appointment.bay', 'inspector', 'diagnoses.diagnoser']);

        return view('service.inspections.show', compact('inspection'));
    }

    public function storeIntake(Request $request, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('manage-appointments');

        $data = $request->validate([
            'appointment_id' => ['nullable', 'exists:appointments,id'],
            'customer_id' => ['required', 'exists:customers,id'],
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'odometer' => ['required', 'integer', 'min:0'],
            'fuel_level' => ['required', 'string', 'max:24'],
            'customer_concern' => ['required', 'string', 'max:2000'],
            'condition_notes' => ['nullable', 'string', 'max:2000'],
            'valuables_acknowledged' => ['sometimes', 'boolean'],
            'photos.*' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $vehicle = Vehicle::query()->findOrFail($data['vehicle_id']);
        if ((int) $vehicle->customer_id !== (int) $data['customer_id']) {
            return back()->withErrors(['vehicle_id' => 'Selected vehicle does not belong to the selected customer.']);
        }

        $photoPaths = [];
        if ($request->hasFile('photos')) {
            foreach ($request->file('photos') as $file) {
                $photoPaths[] = $file->store('intake-photos', 'local');
            }
        }

        $inspection = DB::transaction(function () use ($data, $vehicle, $photoPaths, $request, $audit): Inspection {
            $inspection = Inspection::query()->create([
                'appointment_id' => $data['appointment_id'] ?? null,
                'customer_id' => $data['customer_id'],
                'vehicle_id' => $vehicle->id,
                'odometer' => $data['odometer'],
                'fuel_level' => $data['fuel_level'],
                'customer_concern' => $data['customer_concern'],
                'condition_notes' => $data['condition_notes'] ?? null,
                'valuables_acknowledged' => $request->boolean('valuables_acknowledged'),
                'photo_paths' => $photoPaths,
                'inspected_by' => $request->user()->id,
                'inspected_at' => now(),
            ]);

            if ($data['odometer'] > $vehicle->current_odometer) {
                $vehicle->update(['current_odometer' => $data['odometer']]);
            }

            if (! empty($data['appointment_id'])) {
                Appointment::query()->where('id', $data['appointment_id'])
                    ->update(['status' => AppointmentStatus::CheckedIn->value]);
            }

            $audit->log('inspection.intake_recorded', $inspection, null, [
                'vehicle_id' => $vehicle->id,
                'odometer' => $data['odometer'],
            ], $request->user());

            return $inspection;
        });

        return redirect()->route('inspections.show', $inspection)->with('status', 'Vehicle intake & inspection recorded.');
    }

    public function storeDiagnosis(Request $request, Inspection $inspection, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('manage-appointments');

        $data = $request->validate([
            'findings' => ['required', 'string', 'max:3000'],
            'recommended_actions' => ['nullable', 'string', 'max:3000'],
            'job_order_id' => ['nullable', 'exists:job_orders,id'],
        ]);

        $diagnosis = Diagnosis::query()->create([
            'inspection_id' => $inspection->id,
            'job_order_id' => $data['job_order_id'] ?? null,
            'diagnosed_by' => $request->user()->id,
            'findings' => $data['findings'],
            'recommended_actions' => $data['recommended_actions'] ?? null,
            'diagnosed_at' => now(),
        ]);

        $audit->log('diagnosis.recorded', $diagnosis, null, ['inspection_id' => $inspection->id], $request->user());

        return redirect()->route('inspections.show', $inspection)->with('status', 'Diagnosis recorded.');
    }

    public function showPhoto(Inspection $inspection, int $index): StreamedResponse
    {
        Gate::authorize('manage-appointments');

        $paths = $inspection->photo_paths ?? [];
        if (! isset($paths[$index]) || ! Storage::disk('local')->exists($paths[$index])) {
            abort(404);
        }

        return Storage::disk('local')->response($paths[$index]);
    }
}
