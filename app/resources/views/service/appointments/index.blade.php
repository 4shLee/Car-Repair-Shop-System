<x-layouts.app title="Appointments & Vehicle Intake">
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <!-- Appointment Schedule -->
        <section class="xl:col-span-2 rounded-xl border border-slate-200 bg-white shadow-xs">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-sm font-bold text-slate-900">Bay Appointments</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Apt # / Bay</th>
                            <th class="px-4 py-3">Customer / Vehicle</th>
                            <th class="px-4 py-3">Slot</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($appointments as $apt)
                            <tr>
                                <td class="px-4 py-3">
                                    <p class="font-mono text-xs font-bold text-slate-900">{{ $apt->appointment_number }}</p>
                                    <p class="text-xs text-slate-500">{{ $apt->bay->name }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-slate-900">{{ $apt->customer->name }}</p>
                                    <p class="text-xs text-slate-600">{{ $apt->vehicle->displayLabel() }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500 truncate max-w-xs">{{ $apt->concern }}</p>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-700">
                                    {{ $apt->scheduled_start->format('M d, H:i') }} – {{ $apt->scheduled_end->format('H:i') }}
                                </td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">{{ $apt->status->label() }}</span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex flex-col items-end gap-1.5">
                                        @if ($apt->inspection)
                                            <a href="{{ route('inspections.show', $apt->inspection) }}" class="text-xs font-semibold text-indigo-600 hover:underline">View Intake</a>
                                        @endif
                                        <form method="POST" action="{{ route('appointments.status', $apt) }}" class="flex items-center gap-1">
                                            @csrf
                                            @method('PATCH')
                                            <select name="status" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                                @foreach ($statuses as $st)
                                                    <option value="{{ $st->value }}" @selected($apt->status === $st)>{{ $st->label() }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="rounded bg-slate-800 px-2 py-1 text-xs font-semibold text-white hover:bg-slate-700">Set</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">No appointments scheduled.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-3">{{ $appointments->links() }}</div>
        </section>

        <!-- Forms Column -->
        <div class="space-y-6">
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <h3 class="text-sm font-bold text-slate-900">Book Bay Appointment</h3>
                <form method="POST" action="{{ route('appointments.store') }}" class="mt-3 space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Customer *</label>
                        <select name="customer_id" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach ($customers as $cust)
                                <option value="{{ $cust->id }}">{{ $cust->name }} ({{ $cust->phone }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Vehicle *</label>
                        <select name="vehicle_id" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach ($vehicles as $veh)
                                <option value="{{ $veh->id }}">{{ $veh->plate_number }} — {{ $veh->customer->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Workshop Bay *</label>
                        <select name="bay_id" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach ($bays as $bay)
                                <option value="{{ $bay->id }}">{{ $bay->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Start *</label>
                            <input name="scheduled_start" type="datetime-local" required value="{{ now()->addHour()->format('Y-m-d\TH:00') }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-2 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">End *</label>
                            <input name="scheduled_end" type="datetime-local" required value="{{ now()->addHours(2)->format('Y-m-d\TH:00') }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-2 py-2 text-xs">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Reported Concern *</label>
                        <textarea name="concern" rows="2" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                    </div>
                    <button type="submit" class="w-full rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Book Slot</button>
                </form>
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <h3 class="text-sm font-bold text-slate-900">Record Vehicle Intake</h3>
                <form method="POST" action="{{ route('inspections.store') }}" enctype="multipart/form-data" class="mt-3 space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Appointment (optional for walk-in)</label>
                        <select name="appointment_id" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="">Walk-in Intake</option>
                            @foreach ($appointments as $apt)
                                @if (! $apt->inspection)
                                    <option value="{{ $apt->id }}">{{ $apt->appointment_number }} — {{ $apt->vehicle->plate_number }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Customer *</label>
                        <select name="customer_id" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach ($customers as $cust)
                                <option value="{{ $cust->id }}">{{ $cust->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Vehicle *</label>
                        <select name="vehicle_id" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach ($vehicles as $veh)
                                <option value="{{ $veh->id }}">{{ $veh->plate_number }} — {{ $veh->customer->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Odometer (km) *</label>
                            <input name="odometer" type="number" min="0" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Fuel Level *</label>
                            <select name="fuel_level" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="1/4">1/4</option>
                                <option value="1/2" selected>1/2</option>
                                <option value="3/4">3/4</option>
                                <option value="Full">Full</option>
                                <option value="Low">Low</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Customer Concern *</label>
                        <textarea name="customer_concern" rows="2" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Visible Condition / Scratches</label>
                        <textarea name="condition_notes" rows="2" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Intake Photos (JPG/PNG/WebP, max 5MB)</label>
                        <input name="photos[]" type="file" multiple accept="image/jpeg,image/png,image/webp" class="mt-1 block w-full text-xs text-slate-600">
                    </div>
                    <label class="inline-flex items-center gap-2 text-xs text-slate-700">
                        <input type="checkbox" name="valuables_acknowledged" value="1" class="rounded border-slate-300">
                        <span>Customer acknowledged valuables policy</span>
                    </label>
                    <button type="submit" class="w-full rounded-lg bg-indigo-700 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-600">Save Intake &amp; Inspect</button>
                </form>
            </section>
        </div>
    </div>
</x-layouts.app>
