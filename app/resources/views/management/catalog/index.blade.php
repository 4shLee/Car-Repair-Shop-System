<x-layouts.app title="Services & Workshop Bays">
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Services -->
        <section class="lg:col-span-2 space-y-6">
            <div class="rounded-xl border border-slate-200 bg-white shadow-xs">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-sm font-bold text-slate-900">Service Catalog</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                            <tr>
                                <th class="px-4 py-3">Code</th>
                                <th class="px-4 py-3">Service</th>
                                <th class="px-4 py-3">Category</th>
                                <th class="px-4 py-3">Hours</th>
                                <th class="px-4 py-3 text-right">Default Price</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($services as $svc)
                                <tr>
                                    <td class="px-4 py-3 font-mono text-xs">{{ $svc->code }}</td>
                                    <td class="px-4 py-3 font-semibold text-slate-900">{{ $svc->name }}</td>
                                    <td class="px-4 py-3 text-xs text-slate-600">{{ $svc->category->name }}</td>
                                    <td class="px-4 py-3 text-xs">{{ $svc->default_labor_hours }}h</td>
                                    <td class="px-4 py-3 text-right font-semibold">{{ $settings->formatMoney($svc->default_price) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">No services defined.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white shadow-xs">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-sm font-bold text-slate-900">Workshop Bays</h2>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse ($bays as $bay)
                        <div class="flex items-center justify-between px-5 py-3 text-sm">
                            <div>
                                <span class="font-mono text-xs font-bold text-slate-600">{{ $bay->code }}</span>
                                <span class="ml-2 font-semibold text-slate-900">{{ $bay->name }}</span>
                            </div>
                            <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $bay->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">{{ $bay->is_active ? 'Active' : 'Inactive' }}</span>
                        </div>
                    @empty
                        <p class="px-5 py-6 text-sm text-slate-500">No bays defined.</p>
                    @endforelse
                </div>
            </div>
        </section>

        <!-- Forms -->
        <section class="space-y-6">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <h3 class="text-sm font-bold text-slate-900">Add Service</h3>
                <form method="POST" action="{{ route('catalog.services.store') }}" class="mt-3 space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Category *</label>
                        <select name="service_category_id" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Code *</label>
                            <input name="code" type="text" required placeholder="SVC-01" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm uppercase">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Labor Hours *</label>
                            <input name="default_labor_hours" type="number" step="0.1" value="1.0" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Service Name *</label>
                        <input name="name" type="text" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Default Price *</label>
                        <input name="default_price" type="number" step="0.01" min="0" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <button type="submit" class="w-full rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Add Service</button>
                </form>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <h3 class="text-sm font-bold text-slate-900">Add Category</h3>
                <form method="POST" action="{{ route('catalog.categories.store') }}" class="mt-3 space-y-3">
                    @csrf
                    <input name="name" type="text" required placeholder="Electrical & AC" class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <button type="submit" class="w-full rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50">Create Category</button>
                </form>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <h3 class="text-sm font-bold text-slate-900">Add Workshop Bay</h3>
                <form method="POST" action="{{ route('catalog.bays.store') }}" class="mt-3 space-y-3">
                    @csrf
                    <input name="code" type="text" required placeholder="BAY-4" class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm uppercase">
                    <input name="name" type="text" required placeholder="Bay 4 — Wheel Alignment" class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <button type="submit" class="w-full rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50">Add Bay</button>
                </form>
            </div>
        </section>
    </div>
</x-layouts.app>
