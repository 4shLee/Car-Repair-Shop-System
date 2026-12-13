<x-layouts.app title="Vehicle: {{ $vehicle->plate_number }}">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs text-slate-500">Owner: <a href="{{ route('customers.show', $vehicle->customer) }}" class="font-semibold text-indigo-600 hover:underline">{{ $vehicle->customer->name }}</a></p>
                <h2 class="text-xl font-bold text-slate-900">{{ $vehicle->displayLabel() }}</h2>
                <p class="text-xs text-slate-600">Odometer: {{ number_format($vehicle->current_odometer) }} km @if($vehicle->vin) • VIN: {{ $vehicle->vin }} @endif</p>
            </div>
            <a href="{{ route('customers.show', $vehicle->customer) }}" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Back to Customer</a>
        </div>

        <section class="rounded-xl border border-slate-200 bg-white shadow-xs">
            <div class="border-b border-slate-200 px-5 py-4">
                <h3 class="text-sm font-bold text-slate-900">Service &amp; Repair History</h3>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($vehicle->jobOrders as $jo)
                    <div class="p-5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <a href="{{ route('job-orders.show', $jo) }}" class="text-sm font-bold text-indigo-700 hover:underline">{{ $jo->jo_number }}</a>
                            <span class="rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $jo->status->badgeClasses() }}">{{ $jo->status->label() }}</span>
                        </div>
                        <ul class="mt-2 list-disc pl-5 text-xs text-slate-700">
                            @foreach ($jo->items as $item)
                                <li>{{ $item->authorized_qty }}x {{ $item->description }}</li>
                            @endforeach
                        </ul>
                        @if ($jo->release)
                            <p class="mt-2 text-xs text-emerald-700">Released {{ $jo->release->released_at->format('M d, Y H:i') }} to {{ $jo->release->received_by_name }}</p>
                        @endif
                    </div>
                @empty
                    <p class="p-6 text-sm text-slate-500">No service history recorded yet.</p>
                @endforelse
            </div>
        </section>
    </div>
</x-layouts.app>
