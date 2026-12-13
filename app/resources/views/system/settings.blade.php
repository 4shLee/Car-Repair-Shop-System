<x-layouts.app title="Shop Settings">
    <div class="mx-auto max-w-2xl rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        <form method="POST" action="{{ route('settings.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-xs font-semibold text-slate-700">Shop Name *</label>
                <input name="shop_name" type="text" required value="{{ $settings->shop_name }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Currency Code *</label>
                    <input name="currency_code" type="text" required value="{{ $settings->currency_code }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Currency Symbol *</label>
                    <input name="currency_symbol" type="text" required value="{{ $settings->currency_symbol }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Timezone *</label>
                    <input name="timezone" type="text" required value="{{ $settings->timezone }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Tax Mode *</label>
                    <select name="tax_mode" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($taxModes as $mode)
                            <option value="{{ $mode->value }}" @selected($settings->tax_mode === $mode)>{{ $mode->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Tax Rate (decimal, e.g. 0.12) *</label>
                    <input name="tax_rate" type="number" step="0.0001" min="0" max="1" required value="{{ $settings->tax_rate }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Photo Retention (Years) *</label>
                    <input name="photo_retention_years" type="number" min="1" max="20" required value="{{ $settings->photo_retention_years }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700">Standard Warranty Terms</label>
                <textarea name="warranty_terms" rows="3" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ $settings->warranty_terms }}</textarea>
            </div>

            @can('manage-system')
                <button type="submit" class="rounded-lg bg-slate-900 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-800">Save Settings</button>
            @else
                <p class="text-xs text-slate-500">Only Administrators may modify shop settings.</p>
            @endcan
        </form>
    </div>
</x-layouts.app>
