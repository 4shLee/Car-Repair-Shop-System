<x-layouts.app title="Workshop Dashboard">
    <div class="space-y-6">
        <!-- KPI Cards -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Active Job Orders</p>
                <p class="mt-2 text-3xl font-bold text-slate-900">{{ $stats['active_jobs'] }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Awaiting QA</p>
                <p class="mt-2 text-3xl font-bold text-purple-700">{{ $stats['awaiting_qa'] }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Waiting for Parts</p>
                <p class="mt-2 text-3xl font-bold text-orange-600">{{ $stats['waiting_parts'] }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Low-Stock Parts</p>
                <p class="mt-2 text-3xl font-bold text-rose-600">{{ $stats['low_stock_parts'] }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Open Invoices</p>
                <p class="mt-2 text-3xl font-bold text-amber-600">{{ $stats['unpaid_invoices'] }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
            <!-- Recent Job Orders -->
            <section class="xl:col-span-2 rounded-xl border border-slate-200 bg-white shadow-xs">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <h2 class="text-sm font-bold text-slate-900">Recent Job Orders</h2>
                    @can('viewAny', \App\Models\JobOrder::class)
                        <a href="{{ route('job-orders.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">View all</a>
                    @endcan
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                            <tr>
                                <th class="px-4 py-3">JO #</th>
                                <th class="px-4 py-3">Customer / Vehicle</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Opened</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($recentJobOrders as $jo)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-4 py-3 font-semibold">
                                        <a href="{{ route('job-orders.show', $jo) }}" class="text-indigo-700 hover:underline">{{ $jo->jo_number }}</a>
                                    </td>
                                    <td class="px-4 py-3">
                                        <p class="font-medium text-slate-900">{{ $jo->customer->name }}</p>
                                        <p class="text-xs text-slate-500">{{ $jo->vehicle->displayLabel() }}</p>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $jo->status->badgeClasses() }}">
                                            {{ $jo->status->label() }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-slate-500">{{ $jo->created_at->timezone($settings->timezone)->format('M d, Y H:i') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-8 text-center text-sm text-slate-500">No job orders recorded yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Today's Appointments & Low Stock -->
            <div class="space-y-6">
                <section class="rounded-xl border border-slate-200 bg-white shadow-xs">
                    <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                        <h2 class="text-sm font-bold text-slate-900">Today's Appointments</h2>
                        @can('manage-appointments')
                            <a href="{{ route('appointments.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">Schedule</a>
                        @endcan
                    </div>
                    <div class="divide-y divide-slate-100">
                        @forelse ($todayAppointments as $apt)
                            <div class="px-5 py-3">
                                <div class="flex items-center justify-between">
                                    <p class="text-xs font-semibold text-slate-900">{{ $apt->customer->name }}</p>
                                    <span class="rounded bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-700">{{ $apt->bay->name }}</span>
                                </div>
                                <p class="mt-0.5 text-xs text-slate-600">{{ $apt->vehicle->plate_number }} — {{ $apt->scheduled_start->format('H:i') }}</p>
                            </div>
                        @empty
                            <p class="px-5 py-6 text-center text-xs text-slate-500">No active appointments today.</p>
                        @endforelse
                    </div>
                </section>

                <section class="rounded-xl border border-slate-200 bg-white shadow-xs">
                    <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                        <h2 class="text-sm font-bold text-slate-900">Low-Stock Alerts</h2>
                        @can('manage-inventory')
                            <a href="{{ route('parts.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">Inventory</a>
                        @endcan
                    </div>
                    <div class="divide-y divide-slate-100">
                        @forelse ($lowStockParts as $part)
                            <div class="flex items-center justify-between px-5 py-3">
                                <div>
                                    <p class="text-xs font-semibold text-slate-900">{{ $part->name }}</p>
                                    <p class="text-[11px] text-slate-500">SKU: {{ $part->sku }} (Min: {{ $part->reorder_level }})</p>
                                </div>
                                <span class="rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-bold text-rose-700">
                                    {{ $part->available_qty }} avail
                                </span>
                            </div>
                        @empty
                            <p class="px-5 py-6 text-center text-xs text-slate-500">All active parts are above reorder level.</p>
                        @endforelse
                    </div>
                </section>
            </div>
        </div>
    </div>
</x-layouts.app>
