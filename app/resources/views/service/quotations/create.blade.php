<x-layouts.app title="{{ $jobOrder ? 'Supplementary Quotation for '.$jobOrder->jo_number : 'Create Quotation' }}">
    <div class="mx-auto max-w-4xl rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        <form method="POST" action="{{ route('quotations.store') }}" class="space-y-5">
            @csrf
            @if ($inspection)
                <input type="hidden" name="inspection_id" value="{{ $inspection->id }}">
            @endif
            @if ($jobOrder)
                <input type="hidden" name="job_order_id" value="{{ $jobOrder->id }}">
                <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-xs font-medium text-amber-900">
                    Creating a <strong>Supplementary Quotation</strong> linked to Job Order <strong>{{ $jobOrder->jo_number }}</strong>. Approved items will append to this Job Order.
                </div>
            @endif
            @if ($parent)
                <input type="hidden" name="parent_quotation_id" value="{{ $parent->id }}">
                <div class="rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-3 text-xs font-medium text-indigo-900">
                    Creating revision <strong>v{{ $parent->version + 1 }}</strong> of <strong>{{ $parent->quote_number }}</strong>.
                </div>
            @endif

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Customer *</label>
                    <select name="customer_id" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($customers as $cust)
                            <option value="{{ $cust->id }}" @selected(($jobOrder?->customer_id ?? $inspection?->customer_id ?? $parent?->customer_id) == $cust->id)>
                                {{ $cust->name }} ({{ $cust->phone }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Vehicle *</label>
                    <select name="vehicle_id" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($vehicles as $veh)
                            <option value="{{ $veh->id }}" @selected(($jobOrder?->vehicle_id ?? $inspection?->vehicle_id ?? $parent?->vehicle_id) == $veh->id)>
                                {{ $veh->plate_number }} — {{ $veh->customer->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Valid Until</label>
                    <input name="valid_until" type="date" value="{{ now()->addDays(14)->toDateString() }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Header Discount ({{ $settings->currency_symbol }})</label>
                    <input name="discount_amount" type="number" step="0.01" min="0" value="0" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <!-- Line Items -->
            <div>
                <div class="flex items-center justify-between mb-2">
                    <h2 class="text-sm font-bold text-slate-900">Estimated Labor &amp; Parts</h2>
                    <button type="button" onclick="addQuoteLine()" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-800 hover:bg-slate-50">
                        + Add Line
                    </button>
                </div>
                <div id="quote-lines" class="space-y-3"></div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700">Exclusions / Validity Notes</label>
                <textarea name="exclusions" rows="2" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>

            <div class="flex justify-end gap-2">
                <a href="{{ route('quotations.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
                <button type="submit" class="rounded-lg bg-slate-900 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-800">Save Draft Quotation</button>
            </div>
        </form>
    </div>

    <script>
        const services = @json($services->map(fn($s) => ['id' => $s->id, 'name' => $s->name, 'price' => $s->default_price]));
        const parts = @json($parts->map(fn($p) => ['id' => $p->id, 'name' => "{$p->name} ({$p->sku}) [Avail: {$p->available_qty}]", 'price' => $p->selling_price]));
        let lineIdx = 0;

        function addQuoteLine() {
            const idx = lineIdx++;
            const container = document.getElementById('quote-lines');
            const row = document.createElement('div');
            row.className = 'grid grid-cols-1 gap-2 rounded-lg border border-slate-200 bg-slate-50 p-3 sm:grid-cols-12';
            row.innerHTML = `
                <div class="sm:col-span-2">
                    <select name="items[${idx}][item_type]" onchange="toggleLineCatalog(this, ${idx})" class="block w-full rounded border border-slate-300 bg-white px-2 py-1.5 text-xs">
                        <option value="labor">Labor</option>
                        <option value="part">Part</option>
                    </select>
                </div>
                <div class="sm:col-span-4" id="catalog-select-${idx}">
                    <select name="items[${idx}][service_id]" onchange="fillPrice(this, ${idx}, 'labor')" class="block w-full rounded border border-slate-300 bg-white px-2 py-1.5 text-xs">
                        <option value="">Custom Labor...</option>
                        ${services.map(s => `<option value="${s.id}" data-price="${s.price}">${s.name}</option>`).join('')}
                    </select>
                </div>
                <div class="sm:col-span-3">
                    <input name="items[${idx}][description]" placeholder="Override description (optional)" class="block w-full rounded border border-slate-300 bg-white px-2 py-1.5 text-xs">
                </div>
                <div class="sm:col-span-1">
                    <input name="items[${idx}][quantity]" type="number" min="1" value="1" required class="block w-full rounded border border-slate-300 bg-white px-2 py-1.5 text-xs">
                </div>
                <div class="sm:col-span-2 flex gap-1">
                    <input id="price-${idx}" name="items[${idx}][unit_price]" type="number" step="0.01" min="0" placeholder="Price" class="block w-full rounded border border-slate-300 bg-white px-2 py-1.5 text-xs">
                    <button type="button" onclick="this.closest('div.grid').remove()" class="rounded border border-rose-200 bg-white px-2 text-xs text-rose-600 hover:bg-rose-50" aria-label="Remove line">&times;</button>
                </div>
            `;
            container.appendChild(row);
        }

        function toggleLineCatalog(select, idx) {
            const box = document.getElementById(`catalog-select-${idx}`);
            if (select.value === 'part') {
                box.innerHTML = `<select name="items[${idx}][part_id]" onchange="fillPrice(this, ${idx}, 'part')" class="block w-full rounded border border-slate-300 bg-white px-2 py-1.5 text-xs"><option value="">Select Part...</option>${parts.map(p => `<option value="${p.id}" data-price="${p.price}">${p.name}</option>`).join('')}</select>`;
            } else {
                box.innerHTML = `<select name="items[${idx}][service_id]" onchange="fillPrice(this, ${idx}, 'labor')" class="block w-full rounded border border-slate-300 bg-white px-2 py-1.5 text-xs"><option value="">Custom Labor...</option>${services.map(s => `<option value="${s.id}" data-price="${s.price}">${s.name}</option>`).join('')}</select>`;
            }
        }

        function fillPrice(select, idx) {
            const opt = select.options[select.selectedIndex];
            const price = opt?.getAttribute('data-price');
            if (price !== null) {
                document.getElementById(`price-${idx}`).value = price;
            }
        }

        addQuoteLine();
    </script>
</x-layouts.app>
