<x-layouts.app title="PO: {{ $purchaseOrder->po_number }}">
    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl font-bold text-slate-900">{{ $purchaseOrder->po_number }} — {{ $purchaseOrder->supplier->company_name }}</h2>
                <p class="text-sm text-slate-600">Status: <strong>{{ str_replace('_', ' ', strtoupper($purchaseOrder->status)) }}</strong></p>
            </div>
            <a href="{{ route('purchase-orders.index') }}" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Back</a>
        </div>

        @if (! in_array($purchaseOrder->status, ['received', 'cancelled'], true))
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <h3 class="text-sm font-bold text-slate-900 mb-3">Record Goods Receipt</h3>
                <form method="POST" action="{{ route('purchase-orders.receive', $purchaseOrder) }}" class="space-y-4">
                    @csrf
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                                <tr>
                                    <th class="px-4 py-2.5">Part</th>
                                    <th class="px-4 py-2.5 text-right">Ordered</th>
                                    <th class="px-4 py-2.5 text-right">Received</th>
                                    <th class="px-4 py-2.5 text-right">Remaining</th>
                                    <th class="px-4 py-2.5 text-right">Receive Now</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($purchaseOrder->items as $item)
                                    <tr>
                                        <td class="px-4 py-2.5 font-medium">{{ $item->part->sku }} — {{ $item->part->name }}</td>
                                        <td class="px-4 py-2.5 text-right">{{ $item->ordered_qty }}</td>
                                        <td class="px-4 py-2.5 text-right">{{ $item->received_qty }}</td>
                                        <td class="px-4 py-2.5 text-right font-semibold">{{ $item->remainingQty() }}</td>
                                        <td class="px-4 py-2.5 text-right">
                                            <input name="received[{{ $item->id }}]" type="number" min="0" max="{{ $item->remainingQty() }}" value="{{ $item->remainingQty() }}"
                                                class="w-24 rounded border border-slate-300 px-2 py-1 text-right text-sm">
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <input name="supplier_invoice_ref" type="text" placeholder="Supplier Delivery / Invoice Ref #" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <input name="notes" type="text" placeholder="Receipt notes" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <button type="submit" class="rounded-lg bg-emerald-700 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-600">Post Goods Receipt</button>
                </form>
            </section>
        @endif

        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h3 class="text-sm font-bold text-slate-900 mb-3">Goods Receipts History</h3>
            @forelse ($purchaseOrder->goodsReceipts as $gr)
                <div class="border-t border-slate-100 py-3 text-xs">
                    <p class="font-bold text-slate-900">{{ $gr->receipt_number }} — {{ $gr->received_at->format('M d, Y H:i') }} (by {{ $gr->receiver->name }})</p>
                    <p class="text-slate-600">Ref: {{ $gr->supplier_invoice_ref ?? '—' }}</p>
                </div>
            @empty
                <p class="text-xs text-slate-500">No goods receipts posted yet.</p>
            @endforelse
        </section>
    </div>
</x-layouts.app>
