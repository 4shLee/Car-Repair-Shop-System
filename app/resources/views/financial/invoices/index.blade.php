<x-layouts.app title="Invoices & Payments">
    <div class="rounded-xl border border-slate-200 bg-white shadow-xs overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">Invoice #</th>
                    <th class="px-4 py-3">Customer / Job Order</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Total</th>
                    <th class="px-4 py-3 text-right">Net Paid</th>
                    <th class="px-4 py-3 text-right">Balance Due</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($invoices as $inv)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-mono text-xs font-bold">
                            <a href="{{ route('invoices.show', $inv) }}" class="text-indigo-700 hover:underline">{{ $inv->invoice_number }}</a>
                        </td>
                        <td class="px-4 py-3">
                            <p class="font-semibold text-slate-900">{{ $inv->customer->name }}</p>
                            <p class="text-xs text-slate-500">{{ $inv->jobOrder->jo_number }} ({{ $inv->jobOrder->vehicle->plate_number }})</p>
                        </td>
                        <td class="px-4 py-3">
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">{{ $inv->status->label() }}</span>
                        </td>
                        <td class="px-4 py-3 text-right">{{ $settings->formatMoney($inv->grand_total) }}</td>
                        <td class="px-4 py-3 text-right text-emerald-700">{{ $settings->formatMoney($inv->netPaid()) }}</td>
                        <td class="px-4 py-3 text-right font-bold {{ $inv->balanceDue() > 0 ? 'text-rose-700' : 'text-slate-700' }}">
                            {{ $settings->formatMoney($inv->balanceDue()) }}
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('invoices.show', $inv) }}" class="text-xs font-semibold text-indigo-600 hover:underline">Open</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">No invoices posted yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="border-t border-slate-100 px-5 py-3">{{ $invoices->links() }}</div>
    </div>
</x-layouts.app>
