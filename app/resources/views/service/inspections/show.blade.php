<x-layouts.app title="Vehicle Intake & Diagnosis">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-bold text-slate-900">{{ $inspection->vehicle->displayLabel() }}</h2>
                <p class="text-sm text-slate-600">Customer: {{ $inspection->customer->name }} • Odometer: {{ number_format($inspection->odometer) }} km • Fuel: {{ $inspection->fuel_level }}</p>
            </div>
            <div class="flex gap-2">
                @can('manage-quotations')
                    <a href="{{ route('quotations.create', ['inspection_id' => $inspection->id]) }}"
                        class="rounded-lg bg-indigo-700 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-600">
                        Prepare Quotation
                    </a>
                @endcan
                <a href="{{ route('appointments.index') }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Back</a>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs space-y-3">
                <h3 class="text-sm font-bold text-slate-900">Intake Checklist</h3>
                <p class="text-xs text-slate-500">Recorded {{ $inspection->inspected_at->format('M d, Y H:i') }} by {{ $inspection->inspector->name }}</p>
                <div>
                    <p class="text-xs font-semibold text-slate-700">Reported Concern</p>
                    <p class="mt-1 text-sm text-slate-900">{{ $inspection->customer_concern }}</p>
                </div>
                @if ($inspection->condition_notes)
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Visible Condition</p>
                        <p class="mt-1 text-sm text-slate-900">{{ $inspection->condition_notes }}</p>
                    </div>
                @endif
                <p class="text-xs font-medium {{ $inspection->valuables_acknowledged ? 'text-emerald-700' : 'text-amber-700' }}">
                    Valuables Policy: {{ $inspection->valuables_acknowledged ? 'Acknowledged' : 'Not marked' }}
                </p>

                @if (! empty($inspection->photo_paths))
                    <div>
                        <p class="text-xs font-semibold text-slate-700 mb-2">Intake Photos (Private Storage)</p>
                        <div class="grid grid-cols-3 gap-2">
                            @foreach ($inspection->photo_paths as $idx => $path)
                                <a href="{{ route('inspections.photo', [$inspection, $idx]) }}" target="_blank" class="block overflow-hidden rounded-lg border border-slate-200">
                                    <img src="{{ route('inspections.photo', [$inspection, $idx]) }}" alt="Intake photo {{ $idx + 1 }}" class="h-24 w-full object-cover">
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <h3 class="text-sm font-bold text-slate-900">Inspection &amp; Diagnosis</h3>
                <form method="POST" action="{{ route('inspections.diagnoses.store', $inspection) }}" class="mt-3 space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Diagnostic Findings *</label>
                        <textarea name="findings" rows="3" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Recommended Actions</label>
                        <textarea name="recommended_actions" rows="2" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                    </div>
                    <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Record Diagnosis</button>
                </form>

                <div class="mt-5 divide-y divide-slate-100 border-t border-slate-100 pt-4">
                    @forelse ($inspection->diagnoses as $diag)
                        <div class="py-3">
                            <p class="text-xs text-slate-500">{{ $diag->diagnosed_at->format('M d, H:i') }} — {{ $diag->diagnoser->name }}</p>
                            <p class="mt-1 text-sm font-medium text-slate-900">{{ $diag->findings }}</p>
                            @if ($diag->recommended_actions)
                                <p class="mt-1 text-xs text-slate-600">Recommended: {{ $diag->recommended_actions }}</p>
                            @endif
                        </div>
                    @empty
                        <p class="text-xs text-slate-500">No diagnosis entries recorded yet.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</x-layouts.app>
