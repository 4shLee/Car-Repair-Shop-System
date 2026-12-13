<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Vehicle;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VehicleController extends Controller
{
    public function store(Request $request, Customer $customer, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('manage-customers');

        $data = $request->validate([
            'plate_number' => ['required', 'string', 'max:32', 'unique:vehicles,plate_number'],
            'vin' => ['nullable', 'string', 'max:32', 'unique:vehicles,vin'],
            'make' => ['required', 'string', 'max:64'],
            'model' => ['required', 'string', 'max:64'],
            'year' => ['required', 'integer', 'min:1950', 'max:2100'],
            'color' => ['nullable', 'string', 'max:40'],
            'fuel_type' => ['nullable', 'string', 'max:32'],
            'current_odometer' => ['required', 'integer', 'min:0'],
        ]);

        $data['plate_number'] = strtoupper(trim($data['plate_number']));
        $vehicle = $customer->vehicles()->create($data);

        $audit->log('vehicle.created', $vehicle, null, ['plate_number' => $vehicle->plate_number, 'customer_id' => $customer->id]);

        return redirect()->route('customers.show', $customer)->with('status', "Vehicle {$vehicle->plate_number} added.");
    }

    public function show(Vehicle $vehicle): View
    {
        Gate::authorize('manage-customers');

        $vehicle->load([
            'customer',
            'jobOrders' => fn ($q) => $q->with(['items', 'qualityInspections', 'release'])->latest(),
            'appointments' => fn ($q) => $q->with('bay')->latest()->limit(10),
        ]);

        return view('management.vehicles.show', compact('vehicle'));
    }

    public function update(Request $request, Vehicle $vehicle, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('manage-customers');

        $data = $request->validate([
            'plate_number' => ['required', 'string', 'max:32', Rule::unique('vehicles', 'plate_number')->ignore($vehicle->id)],
            'vin' => ['nullable', 'string', 'max:32', Rule::unique('vehicles', 'vin')->ignore($vehicle->id)],
            'make' => ['required', 'string', 'max:64'],
            'model' => ['required', 'string', 'max:64'],
            'year' => ['required', 'integer', 'min:1950', 'max:2100'],
            'color' => ['nullable', 'string', 'max:40'],
            'fuel_type' => ['nullable', 'string', 'max:32'],
            'current_odometer' => ['required', 'integer', 'min:0'],
        ]);

        $data['plate_number'] = strtoupper(trim($data['plate_number']));
        $vehicle->update($data);
        $audit->log('vehicle.updated', $vehicle, null, ['plate_number' => $vehicle->plate_number]);

        return redirect()->route('vehicles.show', $vehicle)->with('status', 'Vehicle record updated.');
    }
}
