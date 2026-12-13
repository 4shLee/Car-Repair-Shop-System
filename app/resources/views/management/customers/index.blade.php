<x-layouts.app title="Customers & Vehicles">
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Customer Directory -->
        <section class="lg:col-span-2 rounded-xl border border-slate-200 bg-white shadow-xs">
            <div class="flex flex-col gap-3 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <h2 class="text-sm font-bold text-slate-900">Customer Directory</h2>
                <form method="GET" action="{{ route('customers.index') }}" class="flex gap-2">
                    <input type="search" name="q" value="{{ $search }}" placeholder="Search name, phone, code..."
                        class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm focus:border-slate-900 focus:outline-none">
                    <button type="submit" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800">Search</button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Code</th>
                            <th class="px-4 py-3">Customer</th>
                            <th class="px-4 py-3">Phone</th>
                            <th class="px-4 py-3">Vehicles</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($customers as $customer)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ $customer->customer_code }}</td>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-slate-900">{{ $customer->name }}</p>
                                    @if ($customer->email)
                                        <p class="text-xs text-slate-500">{{ $customer->email }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-700">{{ $customer->phone }}</td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">{{ $customer->vehicles_count }}</span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('customers.show', $customer) }}" class="text-xs font-semibold text-indigo-600 hover:underline">Open</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-sm text-slate-500">No customers found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-100 px-5 py-3">
                {{ $customers->links() }}
            </div>
        </section>

        <!-- Register Customer -->
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="text-sm font-bold text-slate-900">Register Customer</h2>
            <form method="POST" action="{{ route('customers.store') }}" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label for="cust-name" class="block text-xs font-semibold text-slate-700">Full Name *</label>
                    <input id="cust-name" name="name" type="text" required value="{{ old('name') }}"
                        class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="cust-phone" class="block text-xs font-semibold text-slate-700">Phone *</label>
                    <input id="cust-phone" name="phone" type="text" required value="{{ old('phone') }}"
                        class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="cust-email" class="block text-xs font-semibold text-slate-700">Email</label>
                    <input id="cust-email" name="email" type="email" value="{{ old('email') }}"
                        class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="cust-address" class="block text-xs font-semibold text-slate-700">Address</label>
                    <textarea id="cust-address" name="address" rows="2" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('address') }}</textarea>
                </div>
                <div>
                    <label for="cust-notes" class="block text-xs font-semibold text-slate-700">Notes</label>
                    <textarea id="cust-notes" name="notes" rows="2" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('notes') }}</textarea>
                </div>
                <button type="submit" class="w-full rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                    Register Customer
                </button>
            </form>
        </section>
    </div>
</x-layouts.app>
