<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Bay;
use App\Models\Customer;
use App\Models\ShopSetting;
use App\Models\Vehicle;
use App\Services\AppointmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function index(): View
    {
        Gate::authorize('manage-appointments');

        return view('service.appointments.index', [
            'appointments' => Appointment::query()->with(['customer', 'vehicle', 'bay', 'inspection'])->latest('scheduled_start')->paginate(15),
            'customers' => Customer::query()->orderBy('name')->get(),
            'vehicles' => Vehicle::query()->with('customer')->where('is_active', true)->orderBy('plate_number')->get(),
            'bays' => Bay::query()->where('is_active', true)->orderBy('code')->get(),
            'statuses' => AppointmentStatus::cases(),
            'settings' => ShopSetting::current(),
        ]);
    }

    public function store(Request $request, AppointmentService $service): RedirectResponse
    {
        Gate::authorize('manage-appointments');

        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'bay_id' => ['required', 'exists:bays,id'],
            'scheduled_start' => ['required', 'date'],
            'scheduled_end' => ['required', 'date', 'after:scheduled_start'],
            'concern' => ['required', 'string', 'max:2000'],
        ]);

        $appointment = $service->book($data, $request->user());

        return redirect()->route('appointments.index')->with('status', "Appointment {$appointment->appointment_number} booked.");
    }

    public function updateStatus(Request $request, Appointment $appointment, AppointmentService $service): RedirectResponse
    {
        Gate::authorize('manage-appointments');

        $data = $request->validate([
            'status' => ['required', Rule::enum(AppointmentStatus::class)],
        ]);

        $service->updateStatus($appointment, AppointmentStatus::from($data['status']), $request->user());

        return redirect()->route('appointments.index')->with('status', "Appointment {$appointment->appointment_number} updated.");
    }
}
