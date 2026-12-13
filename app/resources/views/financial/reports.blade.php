<x-layouts.app title="Financial & Inventory Reports">
    <div class="space-y-6">
        <form method="GET" action="{{ route('reports.index') }}" class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <div>
                <label class="block text-xs font-semibold text-slate-700">From</label>
                <input name="from" type="date" value="{{ $from }}" class="mt-1 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700">To</label>
                <input name="to" type="date" value="{{ $to }}" class="mt-1 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
            </div>
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800">Run Report</button>
        </form>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                <p class="text-xs font-semibold uppercase text-slate-500">Invoiced Sales</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ $settings->formatMoney($invoicedTotal) }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                <p class="text-xs font-semibold uppercase text-slate-500">Net Collections</p>
                <p class="mt-2 text-2xl font-bold text-emerald-700">{{ $settings->formatMoney($netCollections) }}</p>
                <p class="mt-0.5 text-xs text-slate-500">Adjustments: {{ $settings->formatMoney($adjustments) }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                <p class="text-xs font-semibold uppercase text-slate-500">Operating Expenses</p>
                <p class="mt-2 text-2xl font-bold text-rose-700">{{ $settings->formatMoney($expensesTotal) }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                <p class="text-xs font-semibold uppercase text-slate-500">Inventory On-Hand Cost</p>
                <p class="mt-2 text-2xl font-bold text-indigo-700">{{ $settings->formatMoney($inventoryValuation) }}</p>
            </div>
        </div>

        <section class="rounded-xl border border-slate-200 bg-white shadow-xs">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-sm font-bold text-slate-900">Open Receivables (Including Credit Override Releases)</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Invoice</th>
                            <th class="px-4 py-3">Customer</th>
                            <th class="px-4 py-3">Release Status</th>
                            <th class="px-4 py-3 text-right">Balance Due</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($openReceivables as $inv)
                            <tr>
                                <td class="px-4 py-3 font-mono text-xs font-bold">
                                    <a href="{{ route('invoices.show', $inv) }}" class="text-indigo-700 hover:underline">{{ $inv->invoice_number }}</a>
                                </td>
                                <td class="px-4 py-3">{{ $inv->customer->name }}</td>
                                <td class="px-4 py-3 text-xs">
                                    @if ($inv->jobOrder->release?->credit_override)
                                        <span class="rounded bg-amber-50 px-2 py-0.5 font-semibold text-amber-800">Released on Credit Override</span>
                                    @else
                                        <span class="text-slate-500">{{ $inv->jobOrder->status->label() }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right font-bold text-rose-700">{{ $settings->formatMoney($inv->balanceDue()) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">No open receivables.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-layouts.app>
