<x-layouts.app title="Shop Expenses">
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <section class="lg:col-span-2 rounded-xl border border-slate-200 bg-white shadow-xs">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-sm font-bold text-slate-900">Recorded Shop Expenses</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Date / #</th>
                            <th class="px-4 py-3">Category / Description</th>
                            <th class="px-4 py-3">Vendor</th>
                            <th class="px-4 py-3 text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($expenses as $exp)
                            <tr>
                                <td class="px-4 py-3 text-xs">
                                    <p class="font-mono font-bold">{{ $exp->expense_number }}</p>
                                    <p class="text-slate-500">{{ $exp->expense_date->format('M d, Y') }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="text-xs font-semibold text-slate-500">{{ $exp->category }}</p>
                                    <p class="font-medium text-slate-900">{{ $exp->description }}</p>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-600">{{ $exp->vendor_name ?? '—' }}</td>
                                <td class="px-4 py-3 text-right font-semibold">{{ $settings->formatMoney($exp->amount) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">No expenses logged yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-3">{{ $expenses->links() }}</div>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="text-sm font-bold text-slate-900">Log Expense</h2>
            <form method="POST" action="{{ route('expenses.store') }}" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Category *</label>
                    <input name="category" type="text" required placeholder="Utilities / Tools / Supplies" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Description *</label>
                    <input name="description" type="text" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Amount *</label>
                        <input name="amount" type="number" step="0.01" min="0.01" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Date *</label>
                        <input name="expense_date" type="date" value="{{ date('Y-m-d') }}" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Vendor</label>
                    <input name="vendor_name" type="text" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <button type="submit" class="w-full rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Record Expense</button>
            </form>
        </section>
    </div>
</x-layouts.app>
