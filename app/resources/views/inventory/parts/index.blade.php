<x-layouts.app title="Parts Catalog & Stock Ledger">
    <div class="space-y-6">
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
            <!-- Parts Table -->
            <section class="xl:col-span-2 rounded-xl border border-slate-200 bg-white shadow-xs">
                <div class="flex flex-col gap-3 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <h2 class="text-sm font-bold text-slate-900">Parts Inventory</h2>
                    <form method="GET" action="{{ route('parts.index') }}" class="flex gap-2">
                        <input type="search" name="q" value="{{ $search }}" placeholder="SKU or part name..." class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                        <button type="submit" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white">Filter</button>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                            <tr>
                                <th class="px-4 py-3">SKU / Name</th>
                                <th class="px-4 py-3 text-right">On-Hand</th>
                                <th class="px-4 py-3 text-right">Reserved</th>
                                <th class="px-4 py-3 text-right">Available</th>
                                <th class="px-4 py-3 text-right">Price</th>
                                @can('approve-stock-adjustments')
                                    <th class="px-4 py-3">Adjustment</th>
                                @endcan
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($parts as $part)
                                <tr>
                                    <td class="px-4 py-3">
                                        <p class="font-mono text-xs font-bold text-slate-700">{{ $part->sku }}</p>
                                        <p class="font-semibold text-slate-900">{{ $part->name }}</p>
                                        @if ($part->isLowStock())
                                            <span class="mt-0.5 inline-block rounded bg-rose-50 px-1.5 py-0.5 text-[10px] font-bold text-rose-700">LOW STOCK (Min {{ $part->reorder_level }})</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right font-semibold">{{ $part->on_hand_qty }}</td>
                                    <td class="px-4 py-3 text-right text-amber-700">{{ $part->reserved_qty }}</td>
                                    <td class="px-4 py-3 text-right font-bold {{ $part->isLowStock() ? 'text-rose-600' : 'text-emerald-700' }}">{{ $part->available_qty }}</td>
                                    <td class="px-4 py-3 text-right text-xs">{{ $settings->formatMoney($part->selling_price) }}</td>
                                    @can('approve-stock-adjustments')
                                        <td class="px-4 py-3">
                                            <form method="POST" action="{{ route('parts.adjust', $part) }}" class="flex items-center gap-1">
                                                @csrf
                                                <input name="qty_delta" type="number" placeholder="+/-" required class="w-16 rounded border border-slate-300 px-1.5 py-1 text-xs">
                                                <input name="reason" type="text" placeholder="Reason" required class="w-24 rounded border border-slate-300 px-1.5 py-1 text-xs">
                                                <button type="submit" class="rounded bg-slate-800 px-2 py-1 text-xs font-semibold text-white">Adj</button>
                                            </form>
                                        </td>
                                    @endcan
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No parts found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-slate-100 px-5 py-3">{{ $parts->links() }}</div>
            </section>

            <!-- Add Part -->
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <h2 class="text-sm font-bold text-slate-900">Add Part to Catalog</h2>
                <form method="POST" action="{{ route('parts.store') }}" class="mt-4 space-y-3">
                    @csrf
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">SKU *</label>
                            <input name="sku" type="text" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm uppercase">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Unit *</label>
                            <input name="unit_of_measure" type="text" value="pcs" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Part Name *</label>
                        <input name="name" type="text" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Cost Price *</label>
                            <input name="cost_price" type="number" step="0.01" min="0" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Selling Price *</label>
                            <input name="selling_price" type="number" step="0.01" min="0" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Initial Qty</label>
                            <input name="initial_qty" type="number" min="0" value="0" class="mt-1 block w-full rounded-lg border border-slate-300 px-2 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Reorder Lvl *</label>
                            <input name="reorder_level" type="number" min="0" value="5" required class="mt-1 block w-full rounded-lg border border-slate-300 px-2 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Bin</label>
                            <input name="bin_location" type="text" placeholder="A-1" class="mt-1 block w-full rounded-lg border border-slate-300 px-2 py-2 text-sm">
                        </div>
                    </div>
                    <button type="submit" class="w-full rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Add Part</button>
                </form>
            </section>
        </div>

        <!-- Recent Stock Ledger -->
        <section class="rounded-xl border border-slate-200 bg-white shadow-xs">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-sm font-bold text-slate-900">Append-Only Stock Ledger (Recent 20 Movements)</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 text-left font-semibold uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5">Timestamp</th>
                            <th class="px-4 py-2.5">Part</th>
                            <th class="px-4 py-2.5">Movement</th>
                            <th class="px-4 py-2.5 text-right">Delta</th>
                            <th class="px-4 py-2.5 text-right">Balance After</th>
                            <th class="px-4 py-2.5">Reference / Reason</th>
                            <th class="px-4 py-2.5">Actor</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($transactions as $tx)
                            <tr>
                                <td class="px-4 py-2.5 text-slate-500">{{ $tx->created_at->format('M d, H:i') }}</td>
                                <td class="px-4 py-2.5 font-semibold text-slate-900">{{ $tx->part->sku }} — {{ $tx->part->name }}</td>
                                <td class="px-4 py-2.5 font-medium">{{ $tx->movement_type->label() }}</td>
                                <td class="px-4 py-2.5 text-right font-bold {{ $tx->qty_delta >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                    {{ $tx->qty_delta >= 0 ? '+'.$tx->qty_delta : $tx->qty_delta }}
                                </td>
                                <td class="px-4 py-2.5 text-right font-semibold">{{ $tx->balance_after }}</td>
                                <td class="px-4 py-2.5 text-slate-700">
                                    @if($tx->jobOrder) <span class="font-mono font-bold">{{ $tx->jobOrder->jo_number }}:</span> @endif
                                    {{ $tx->reason }}
                                </td>
                                <td class="px-4 py-2.5 text-slate-600">{{ $tx->performer->name }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">No ledger movements recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-layouts.app>
