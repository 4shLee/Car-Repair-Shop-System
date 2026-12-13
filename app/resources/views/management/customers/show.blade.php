<x-layouts.app title="Customer: {{ $customer->name }}">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-mono text-slate-500">{{ $customer->customer_code }}</p>
                <h2 class="text-xl font-bold text-slate-900">{{ $customer->name }}</h2>
                <p class="text-sm text-slate-600">{{ $customer->phone }} @if($customer->email) • {{ $customer->email }} @endif</p>
            </div>
            <a href="{{ route('customers.index') }}" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Back to Customers</a>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Vehicles -->
            <section class="lg:col-span-2 rounded-xl border border-slate-200 bg-white shadow-xs">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h3 class="text-sm font-bold text-slate-900">Registered Vehicles</h3>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse ($customer->vehicles as $vehicle)
                        <div class="flex items-center justify-between px-5 py-3.5">
                            <div>
                                <a href="{{ route('vehicles.show', $vehicle) }}" class="text-sm font-bold text-indigo-700 hover:underline">
                                    {{ $vehicle->plate_number }}
                                </a>
                                <p class="text-xs text-slate-600">{{ $vehicle->year }} {{ $vehicle->make }} {{ $vehicle->model }} • {{ number_format($vehicle->current_odometer) }} km</p>
                            </div>
                            <a href="{{ route('vehicles.show', $vehicle) }}" class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50">History</a>
                        </div>
                    @empty
                        <p class="px-5 py-6 text-sm text-slate-500">No vehicles registered for this customer yet.</p>
                    @endforelse
                </div>
            </section>

            <!-- Add Vehicle -->
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <h3 class="text-sm font-bold text-slate-900">Add Vehicle</h3>
                <form method="POST" action="{{ route('vehicles.store', $customer) }}" class="mt-4 space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Plate Number *</label>
                        <input name="plate_number" type="text" required placeholder="ABC-1234" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm uppercase">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Make *</label>
                            <input name="make" type="text" required placeholder="Toyota" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Model *</label>
                            <input name="model" type="text" required placeholder="Vios" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Year *</label>
                            <input name="year" type="number" required value="{{ date('Y') }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Odometer (km) *</label>
                            <input name="current_odometer" type="number" required value="0" min="0" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Color</label>
                            <input name="color" type="text" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Fuel Type</label>
                            <input name="fuel_type" type="text" placeholder="Gasoline" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">VIN / Chassis (optional)</label>
                        <input name="vin" type="text" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <button type="submit" class="w-full rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                        Add Vehicle
                    </button>
                </form>
            </section>
        </div>

        <!-- Edit Customer + Recent JOs -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <h3 class="text-sm font-bold text-slate-900">Update Customer Details</h3>
                <form method="POST" action="{{ route('customers.update', $customer) }}" class="mt-4 space-y-3">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Name *</label>
                        <input name="name" type="text" required value="{{ $customer->name }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Phone *</label>
                            <input name="phone" type="text" required value="{{ $customer->phone }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Email</label>
                            <input name="email" type="email" value="{{ $customer->email }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Address</label>
                        <textarea name="address" rows="2" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ $customer->address }}</textarea>
                    </div>
                    <button type="submit" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50">Save Changes</button>
                </form>
            </section>

            <section class="rounded-xl border border-slate-200 bg-white shadow-xs">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h3 class="text-sm font-bold text-slate-900">Recent Job Orders</h3>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse ($customer->jobOrders as $jo)
                        <div class="flex items-center justify-between px-5 py-3">
                            <div>
                                <a href="{{ route('job-orders.show', $jo) }}" class="text-sm font-semibold text-indigo-700 hover:underline">{{ $jo->jo_number }}</a>
                                <p class="text-xs text-slate-500">{{ $jo->vehicle->plate_number }}</p>
                            </div>
                            <span class="rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $jo->status->badgeClasses() }}">{{ $jo->status->label() }}</span>
                        </div>
                    @empty
                        <p class="px-5 py-6 text-sm text-slate-500">No job orders yet.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</x-layouts.app>
