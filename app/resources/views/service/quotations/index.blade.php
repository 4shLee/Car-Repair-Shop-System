<x-layouts.app title="Quotations">
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <p class="text-sm text-slate-600">Estimates require recorded customer approval before generating a Job Order.</p>
            <a href="{{ route('quotations.create') }}" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">New Quotation</a>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white shadow-xs overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Quote #</th>
                        <th class="px-4 py-3">Customer / Vehicle</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Linked JO</th>
                        <th class="px-4 py-3 text-right">Estimate Total</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($quotations as $quote)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono text-xs font-bold">
                                <a href="{{ route('quotations.show', $quote) }}" class="text-indigo-700 hover:underline">
                                    {{ $quote->quote_number }} v{{ $quote->version }}
                                </a>
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-semibold text-slate-900">{{ $quote->customer->name }}</p>
                                <p class="text-xs text-slate-500">{{ $quote->vehicle->displayLabel() }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">{{ $quote->status->label() }}</span>
                            </td>
                            <td class="px-4 py-3 text-xs">
                                @if ($jo = ($quote->jobOrder ?? $quote->linkedJobOrder))
                                    <a href="{{ route('job-orders.show', $jo) }}" class="font-semibold text-indigo-600 hover:underline">{{ $jo->jo_number }}</a>
                                @else
                                    <span class="text-slate-400">Estimate only</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right font-semibold">{{ $settings->formatMoney($quote->grand_total) }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('quotations.show', $quote) }}" class="text-xs font-semibold text-indigo-600 hover:underline">Open</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No quotations created yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="border-t border-slate-100 px-5 py-3">{{ $quotations->links() }}</div>
        </div>
    </div>
</x-layouts.app>
