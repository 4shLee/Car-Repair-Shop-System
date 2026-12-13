<x-layouts.app title="Purchase Orders">
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <section class="xl:col-span-2 rounded-xl border border-slate-200 bg-white shadow-xs">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-sm font-bold text-slate-900">Purchase Orders</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-3">PO #</th>
                            <th class="px-4 py-3">Supplier</th>
                            <th class="px-4 py-3">Items</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($purchaseOrders as $po)
                            <tr>
                                <td class="px-4 py-3 font-mono text-xs font-bold">
                                    <a href="{{ route('purchase-orders.show', $po) }}" class="text-indigo-700 hover:underline">{{ $po->po_number }}</a>
                                </td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $po->supplier->company_name }}</td>
                                <td class="px-4 py-3 text-xs text-slate-600">{{ $po->items->count() }} line(s)</td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold uppercase text-slate-700">{{ str_replace('_', ' ', $po->status) }}</span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('purchase-orders.show', $po) }}" class="text-xs font-semibold text-indigo-600 hover:underline">Receive / View</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">No purchase orders created.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-3">{{ $purchaseOrders->links() }}</div>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="text-sm font-bold text-slate-900">Create Purchase Order</h2>
            <form method="POST" action="{{ route('purchase-orders.store') }}" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Supplier *</label>
                    <select name="supplier_id" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($suppliers as $sup)
                            <option value="{{ $sup->id }}">{{ $sup->company_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Expected Delivery</label>
                    <input name="expected_at" type="date" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-semibold text-slate-700">Order Lines *</label>
                        <button type="button" onclick="addPoLine()" class="text-xs font-semibold text-indigo-600 hover:underline">+ Add Line</button>
                    </div>
                    <div id="po-lines" class="space-y-2"></div>
                </div>
                <button type="submit" class="w-full rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Issue Purchase Order</button>
            </form>
        </section>
    </div>

    <script>
        const poParts = @json($parts->map(fn($p) => ['id' => $p->id, 'label' => "{$p->sku} — {$p->name}", 'cost' => $p->cost_price]));
        let poIdx = 0;
        function addPoLine() {
            const idx = poIdx++;
            const row = document.createElement('div');
            row.className = 'grid grid-cols-12 gap-1.5 rounded border border-slate-200 bg-slate-50 p-2';
            row.innerHTML = `
                <select name="items[${idx}][part_id]" required class="col-span-6 rounded border border-slate-300 bg-white px-2 py-1 text-xs">
                    ${poParts.map(p => `<option value="${p.id}">${p.label}</option>`).join('')}
                </select>
                <input name="items[${idx}][ordered_qty]" type="number" min="1" value="5" required class="col-span-3 rounded border border-slate-300 bg-white px-2 py-1 text-xs" placeholder="Qty">
                <input name="items[${idx}][unit_cost]" type="number" step="0.01" min="0" value="${poParts[0]?.cost ?? 0}" required class="col-span-3 rounded border border-slate-300 bg-white px-2 py-1 text-xs" placeholder="Cost">
            `;
            document.getElementById('po-lines').appendChild(row);
        }
        if (poParts.length > 0) addPoLine();
    </script>
</x-layouts.app>
