<x-layouts.app title="Job Order: {{ $jobOrder->jo_number }}">
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-wrap items-start justify-between gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <div>
                <div class="flex items-center gap-2.5">
                    <h2 class="text-xl font-bold text-slate-900">{{ $jobOrder->jo_number }}</h2>
                    <span class="inline-flex rounded-full border px-3 py-0.5 text-xs font-semibold {{ $jobOrder->status->badgeClasses() }}">{{ $jobOrder->status->label() }}</span>
                </div>
                <p class="mt-1 text-sm text-slate-700">
                    <a href="{{ route('customers.show', $jobOrder->customer) }}" class="font-semibold text-indigo-600 hover:underline">{{ $jobOrder->customer->name }}</a>
                    • <a href="{{ route('vehicles.show', $jobOrder->vehicle) }}" class="font-semibold text-indigo-600 hover:underline">{{ $jobOrder->vehicle->displayLabel() }}</a>
                </p>
                <p class="mt-0.5 text-xs text-slate-500">Authorized from {{ $jobOrder->quotation->quote_number }} v{{ $jobOrder->quotation->version }}</p>
            </div>

            <div class="flex flex-wrap gap-2">
                @can('manage-quotations')
                    @if (! in_array($jobOrder->status, [\App\Enums\JobOrderStatus::Released, \App\Enums\JobOrderStatus::Cancelled], true))
                        <a href="{{ route('quotations.create', ['job_order_id' => $jobOrder->id]) }}"
                            class="rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-900 hover:bg-amber-100">
                            + Supplementary Quote
                        </a>
                    @endif
                @endcan
                @can('create', \App\Models\Invoice::class)
                    <form method="POST" action="{{ route('job-orders.invoices.store', $jobOrder) }}">
                        @csrf
                        <button type="submit" class="rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-slate-800">
                            Post Invoice (Unbilled Items)
                        </button>
                    </form>
                @endcan
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
            <!-- Left 2 cols: Scope, Mechanics, Parts, Updates -->
            <div class="xl:col-span-2 space-y-6">
                <!-- Authorized Scope -->
                <section class="rounded-xl border border-slate-200 bg-white shadow-xs">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h3 class="text-sm font-bold text-slate-900">Authorized Work &amp; Parts Scope</h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                                <tr>
                                    <th class="px-4 py-2.5">Type</th>
                                    <th class="px-4 py-2.5">Description</th>
                                    <th class="px-4 py-2.5 text-right">Authorized Qty</th>
                                    <th class="px-4 py-2.5 text-right">Line Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($jobOrder->items as $item)
                                    <tr>
                                        <td class="px-4 py-2.5 uppercase text-xs font-semibold text-slate-500">{{ $item->item_type }}</td>
                                        <td class="px-4 py-2.5 font-medium text-slate-900">{{ $item->description }}</td>
                                        <td class="px-4 py-2.5 text-right">{{ $item->authorized_qty }}</td>
                                        <td class="px-4 py-2.5 text-right font-semibold">{{ $settings->formatMoney($item->line_total) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Inventory Reservations & Issue/Return -->
                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs space-y-4">
                    <h3 class="text-sm font-bold text-slate-900">Parts Reservations &amp; Workshop Issue</h3>

                    @if ($jobOrder->reservations->isNotEmpty())
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 text-xs">
                                <thead class="bg-slate-50 text-left font-semibold uppercase text-slate-500">
                                    <tr>
                                        <th class="px-3 py-2">Part</th>
                                        <th class="px-3 py-2 text-right">Reserved</th>
                                        <th class="px-3 py-2 text-right">Issued</th>
                                        <th class="px-3 py-2 text-right">On-Hand</th>
                                        <th class="px-3 py-2">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($jobOrder->reservations as $res)
                                        <tr>
                                            <td class="px-3 py-2 font-medium">{{ $res->part->name }} ({{ $res->part->sku }})</td>
                                            <td class="px-3 py-2 text-right">{{ $res->reserved_qty }}</td>
                                            <td class="px-3 py-2 text-right">{{ $res->issued_qty }}</td>
                                            <td class="px-3 py-2 text-right">{{ $res->part->on_hand_qty }}</td>
                                            <td class="px-3 py-2 uppercase font-semibold">{{ $res->status }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif

                    @can('manage-inventory')
                        @php $partItems = $jobOrder->items->where('item_type', 'part')->whereNotNull('part_id')->unique('part_id'); @endphp
                        @if ($partItems->isNotEmpty())
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 border-t border-slate-100 pt-4">
                                <form method="POST" action="{{ route('job-orders.parts.issue', $jobOrder) }}" class="space-y-2 rounded-lg border border-slate-200 bg-slate-50 p-3">
                                    @csrf
                                    <p class="text-xs font-bold text-slate-800">Issue Part to Job Order</p>
                                    <select name="part_id" required class="block w-full rounded border border-slate-300 bg-white px-2 py-1.5 text-xs">
                                        @foreach ($partItems as $pItem)
                                            <option value="{{ $pItem->part_id }}">{{ $pItem->part->name }} (On-Hand: {{ $pItem->part->on_hand_qty }})</option>
                                        @endforeach
                                    </select>
                                    <div class="flex gap-2">
                                        <input name="quantity" type="number" min="1" value="1" required class="w-24 rounded border border-slate-300 bg-white px-2 py-1.5 text-xs">
                                        <input name="reason" type="text" placeholder="Issue note" class="flex-1 rounded border border-slate-300 bg-white px-2 py-1.5 text-xs">
                                    </div>
                                    <button type="submit" class="w-full rounded bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800">Issue Part</button>
                                </form>

                                <form method="POST" action="{{ route('job-orders.parts.return', $jobOrder) }}" class="space-y-2 rounded-lg border border-slate-200 bg-slate-50 p-3">
                                    @csrf
                                    <p class="text-xs font-bold text-slate-800">Return Part from Job Order</p>
                                    <select name="part_id" required class="block w-full rounded border border-slate-300 bg-white px-2 py-1.5 text-xs">
                                        @foreach ($partItems as $pItem)
                                            <option value="{{ $pItem->part_id }}">{{ $pItem->part->name }}</option>
                                        @endforeach
                                    </select>
                                    <div class="flex gap-2">
                                        <input name="quantity" type="number" min="1" value="1" required class="w-20 rounded border border-slate-300 bg-white px-2 py-1.5 text-xs">
                                        <select name="movement_type" class="flex-1 rounded border border-slate-300 bg-white px-2 py-1.5 text-xs">
                                            <option value="RETURN_UNUSED">Unused (Restock)</option>
                                            <option value="RETURN_DEFECTIVE">Defective</option>
                                        </select>
                                    </div>
                                    <input name="reason" type="text" required placeholder="Return reason *" class="block w-full rounded border border-slate-300 bg-white px-2 py-1.5 text-xs">
                                    <button type="submit" class="w-full rounded border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-800 hover:bg-slate-100">Record Return</button>
                                </form>
                            </div>
                        @endif
                    @endcan
                </section>

                <!-- Repair Progress Updates -->
                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs space-y-4">
                    <h3 class="text-sm font-bold text-slate-900">Repair Progress &amp; Findings</h3>
                    @can('addRepairUpdate', $jobOrder)
                        <form method="POST" action="{{ route('job-orders.updates.store', $jobOrder) }}" class="space-y-3 rounded-lg border border-slate-200 bg-slate-50 p-3">
                            @csrf
                            <div class="flex flex-wrap gap-2 items-center">
                                <select name="update_type" class="rounded border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                    <option value="progress">Progress Update</option>
                                    <option value="finding">Additional Finding</option>
                                    <option value="hold">Hold Note</option>
                                </select>
                                <label class="inline-flex items-center gap-1.5 text-xs text-slate-700">
                                    <input type="checkbox" name="requires_supplementary_quote" value="1" class="rounded border-slate-300">
                                    <span>Alert Advisor for Supplementary Quote</span>
                                </label>
                            </div>
                            <textarea name="notes" rows="2" required placeholder="Log repair progress or diagnostic findings..." class="block w-full rounded border border-slate-300 bg-white px-3 py-2 text-sm"></textarea>
                            <button type="submit" class="rounded bg-slate-900 px-4 py-1.5 text-xs font-semibold text-white hover:bg-slate-800">Post Update</button>
                        </form>
                    @endcan

                    <div class="divide-y divide-slate-100">
                        @forelse ($jobOrder->repairUpdates as $upd)
                            <div class="py-3">
                                <div class="flex items-center justify-between text-xs text-slate-500">
                                    <span><strong>{{ $upd->user->name }}</strong> ({{ strtoupper($upd->update_type) }})</span>
                                    <span>{{ $upd->created_at->format('M d, H:i') }}</span>
                                </div>
                                <p class="mt-1 text-sm text-slate-800">{{ $upd->notes }}</p>
                            </div>
                        @empty
                            <p class="text-xs text-slate-500">No repair updates logged yet.</p>
                        @endforelse
                    </div>
                </section>
            </div>

            <!-- Right col: Transitions, Mechanics, QA, Release, Invoices -->
            <div class="space-y-6">
                <!-- Status Transition -->
                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs space-y-3">
                    <h3 class="text-sm font-bold text-slate-900">Workflow Transition</h3>
                    @php $nextStates = $jobOrder->status->allowedTransitions(); @endphp
                    @if (! empty($nextStates))
                        <form method="POST" action="{{ route('job-orders.transition', $jobOrder) }}" class="space-y-3">
                            @csrf
                            <select name="status" class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                @foreach ($nextStates as $st)
                                    <option value="{{ $st->value }}">{{ $st->label() }}</option>
                                @endforeach
                            </select>
                            <input name="reason" type="text" placeholder="Reason (required for Hold / Cancel)" class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <button type="submit" class="w-full rounded-lg bg-indigo-700 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-600">Apply Transition</button>
                        </form>
                    @else
                        <p class="text-xs text-slate-500">Terminal state ({{ $jobOrder->status->label() }}).</p>
                    @endif
                </section>

                <!-- Mechanic Assignment -->
                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs space-y-3">
                    <h3 class="text-sm font-bold text-slate-900">Assigned Mechanics</h3>
                    <div class="space-y-2">
                        @forelse ($jobOrder->activeAssignments as $assign)
                            <div class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2 text-xs">
                                <span class="font-semibold text-slate-800">{{ $assign->employee->full_name }}</span>
                                @can('assignMechanic', $jobOrder)
                                    <form method="POST" action="{{ route('job-orders.unassign', [$jobOrder, $assign]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-rose-600 hover:underline">Unassign</button>
                                    </form>
                                @endcan
                            </div>
                        @empty
                            <p class="text-xs text-slate-500">No mechanics assigned.</p>
                        @endforelse
                    </div>

                    @can('assignMechanic', $jobOrder)
                        <form method="POST" action="{{ route('job-orders.assign', $jobOrder) }}" class="flex gap-2 pt-2 border-t border-slate-100">
                            @csrf
                            <select name="employee_id" required class="flex-1 rounded-lg border border-slate-300 px-2 py-1.5 text-xs">
                                @foreach ($mechanics as $mech)
                                    <option value="{{ $mech->id }}">{{ $mech->full_name }} ({{ $mech->active_assignments_count }} active)</option>
                                @endforeach
                            </select>
                            <button type="submit" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white">Assign</button>
                        </form>
                    @endcan
                </section>

                <!-- Quality Inspection -->
                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs space-y-3">
                    <h3 class="text-sm font-bold text-slate-900">Quality Inspection (QA Gate)</h3>
                    @if ($jobOrder->status === \App\Enums\JobOrderStatus::ForQualityInspection)
                        <form method="POST" action="{{ route('job-orders.qa.store', $jobOrder) }}" class="space-y-3">
                            @csrf
                            <select name="result" required class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="passed">Pass QA</option>
                                <option value="failed">Fail QA (Send to Rework)</option>
                            </select>
                            <textarea name="notes" rows="2" placeholder="QA checklist findings / rework notes..." class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                            @if (auth()->user()->hasRole(\App\Enums\UserRole::Admin, \App\Enums\UserRole::Manager))
                                <label class="inline-flex items-center gap-2 text-xs text-slate-600">
                                    <input type="checkbox" name="manager_override" value="1" class="rounded border-slate-300">
                                    <span>Manager emergency self-QA override</span>
                                </label>
                            @endif
                            <button type="submit" class="w-full rounded-lg bg-purple-700 px-4 py-2 text-xs font-semibold text-white hover:bg-purple-600">Submit QA Result</button>
                        </form>
                    @endif

                    @forelse ($jobOrder->qualityInspections as $qa)
                        <div class="rounded-lg border border-slate-100 bg-slate-50 p-2.5 text-xs">
                            <p class="font-bold {{ $qa->result === 'passed' ? 'text-emerald-700' : 'text-rose-700' }}">{{ strtoupper($qa->result) }}</p>
                            <p class="text-slate-600">By {{ $qa->inspector->name }} • {{ $qa->inspected_at->format('M d, H:i') }}</p>
                            @if ($qa->notes) <p class="mt-1 text-slate-700">{{ $qa->notes }}</p> @endif
                        </div>
                    @empty
                        <p class="text-xs text-slate-500">No QA inspections recorded yet.</p>
                    @endforelse
                </section>

                <!-- Vehicle Release Gate -->
                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs space-y-3">
                    <h3 class="text-sm font-bold text-slate-900">Vehicle Release</h3>
                    @if ($jobOrder->release)
                        <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-xs text-emerald-900 space-y-1">
                            <p class="font-bold">Released {{ $jobOrder->release->released_at->format('M d, Y H:i') }}</p>
                            <p>Received by: {{ $jobOrder->release->received_by_name }} ({{ $jobOrder->release->received_by_relation ?? 'Owner' }})</p>
                            @if ($jobOrder->release->credit_override)
                                <p class="font-semibold text-amber-800">Credit Override: {{ $jobOrder->release->credit_override_reason }}</p>
                            @endif
                        </div>
                    @elseif (in_array($jobOrder->status, [\App\Enums\JobOrderStatus::Completed, \App\Enums\JobOrderStatus::ReadyForRelease], true))
                        @can('release', $jobOrder)
                            <form method="POST" action="{{ route('job-orders.release', $jobOrder) }}" class="space-y-3">
                                @csrf
                                <input name="received_by_name" type="text" required value="{{ $jobOrder->customer->name }}" placeholder="Recipient full name *" class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <input name="received_by_relation" type="text" placeholder="Owner / Representative" class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <textarea name="handover_notes" rows="2" placeholder="Handover notes..." class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                                @can('credit-override')
                                    <label class="inline-flex items-center gap-2 text-xs text-amber-800 font-semibold">
                                        <input type="checkbox" name="credit_override" value="1" class="rounded border-slate-300">
                                        <span>Manager Credit/Terms Override</span>
                                    </label>
                                    <input name="credit_override_reason" type="text" placeholder="Credit override terms / due date" class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                                @endcan
                                <button type="submit" class="w-full rounded-lg bg-emerald-700 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-600">Complete Vehicle Release</button>
                            </form>
                        @endcan
                    @else
                        <p class="text-xs text-slate-500">Requires QA Passed and Paid Invoice (or Manager Credit Override).</p>
                    @endif
                </section>

                <!-- Linked Invoices -->
                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs space-y-2">
                    <h3 class="text-sm font-bold text-slate-900">Invoices</h3>
                    @forelse ($jobOrder->invoices as $inv)
                        <div class="flex items-center justify-between rounded-lg border border-slate-100 bg-slate-50 px-3 py-2 text-xs">
                            <a href="{{ route('invoices.show', $inv) }}" class="font-bold text-indigo-700 hover:underline">{{ $inv->invoice_number }}</a>
                            <span>Balance: <strong>{{ $settings->formatMoney($inv->balanceDue()) }}</strong></span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500">No invoices posted yet.</p>
                    @endforelse
                </section>
            </div>
        </div>
    </div>
</x-layouts.app>
