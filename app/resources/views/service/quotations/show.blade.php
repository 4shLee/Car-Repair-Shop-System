<x-layouts.app title="{{ $quotation->quote_number }} v{{ $quotation->version }}">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-xl font-bold text-slate-900">{{ $quotation->quote_number }} (v{{ $quotation->version }})</h2>
                    <span class="rounded-full bg-slate-100 px-3 py-0.5 text-xs font-semibold text-slate-800">{{ $quotation->status->label() }}</span>
                </div>
                <p class="text-sm text-slate-600">{{ $quotation->customer->name }} • {{ $quotation->vehicle->displayLabel() }}</p>
            </div>
            <div class="flex gap-2">
                @if ($quotation->status === \App\Enums\QuotationStatus::Draft)
                    <form method="POST" action="{{ route('quotations.present', $quotation) }}">
                        @csrf
                        <button type="submit" class="rounded-lg bg-indigo-700 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-600">Finalize &amp; Present</button>
                    </form>
                @endif
                @if (in_array($quotation->status, [\App\Enums\QuotationStatus::Draft, \App\Enums\QuotationStatus::Presented], true))
                    <a href="{{ route('quotations.create', ['parent_quotation_id' => $quotation->id]) }}"
                        class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        Create Revision (v{{ $quotation->version + 1 }})
                    </a>
                @endif
                @if ($jo = ($quotation->jobOrder ?? $quotation->linkedJobOrder))
                    <a href="{{ route('job-orders.show', $jo) }}" class="rounded-lg bg-emerald-700 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-600">
                        Open {{ $jo->jo_number }}
                    </a>
                @endif
            </div>
        </div>

        <!-- Approval Form or Locked Summary -->
        <section class="rounded-xl border border-slate-200 bg-white shadow-xs">
            <div class="border-b border-slate-200 px-5 py-4 flex justify-between items-center">
                <h3 class="text-sm font-bold text-slate-900">Quotation Line Items</h3>
                <span class="text-xs text-slate-500">Tax Mode: {{ $settings->tax_mode->label() }} ({{ (float) $settings->tax_rate * 100 }}%)</span>
            </div>

            @php $canApprove = in_array($quotation->status, [\App\Enums\QuotationStatus::Draft, \App\Enums\QuotationStatus::Presented], true); @endphp

            <form method="POST" action="{{ route('quotations.approve', $quotation) }}">
                @csrf
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                            <tr>
                                @if ($canApprove)
                                    <th class="px-4 py-3">Approve</th>
                                @else
                                    <th class="px-4 py-3">Decision</th>
                                @endif
                                <th class="px-4 py-3">Type</th>
                                <th class="px-4 py-3">Description</th>
                                <th class="px-4 py-3 text-right">Qty</th>
                                <th class="px-4 py-3 text-right">Unit Price</th>
                                <th class="px-4 py-3 text-right">Line Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($quotation->items as $item)
                                <tr>
                                    <td class="px-4 py-3">
                                        @if ($canApprove)
                                            <input type="checkbox" name="approved_item_ids[]" value="{{ $item->id }}" checked class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                                        @else
                                            <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $item->approval_status === 'approved' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                                {{ ucfirst($item->approval_status) }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 uppercase text-xs font-semibold text-slate-600">{{ $item->item_type }}</td>
                                    <td class="px-4 py-3 font-medium text-slate-900">{{ $item->description }}</td>
                                    <td class="px-4 py-3 text-right">{{ $item->quantity }}</td>
                                    <td class="px-4 py-3 text-right">{{ $settings->formatMoney($item->unit_price) }}</td>
                                    <td class="px-4 py-3 text-right font-semibold">{{ $settings->formatMoney($item->line_total) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-slate-200 bg-slate-50 px-5 py-4 flex flex-col items-end gap-1 text-sm">
                    <p>Subtotal: <strong>{{ $settings->formatMoney($quotation->subtotal) }}</strong></p>
                    <p>Discount: <strong>{{ $settings->formatMoney($quotation->discount_amount) }}</strong></p>
                    <p>Tax: <strong>{{ $settings->formatMoney($quotation->tax_amount) }}</strong></p>
                    <p class="text-base">Estimated Total: <strong>{{ $settings->formatMoney($quotation->grand_total) }}</strong></p>
                </div>

                @if ($canApprove)
                    <div class="border-t border-slate-200 p-5 space-y-4">
                        <h4 class="text-sm font-bold text-slate-900">Record Customer Approval Decision (Unchecked items will be marked Declined)</h4>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700">Approval Method *</label>
                                <select name="approval_method" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                    <option value="In-Person">In-Person</option>
                                    <option value="Phone">Phone</option>
                                    <option value="Messaging/Email">Messaging/Email</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700">Approving Contact Name *</label>
                                <input name="approved_by_contact" type="text" required value="{{ $quotation->customer->name }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700">Approval Notes</label>
                                <input name="approval_notes" type="text" placeholder="Optional reference / call note" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </div>
                        </div>
                        <button type="submit" class="rounded-lg bg-emerald-700 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-600">
                            Record Approval &amp; Authorize Job Order
                        </button>
                    </div>
                @elseif ($quotation->approved_at)
                    <div class="border-t border-slate-200 bg-emerald-50/40 px-5 py-3 text-xs text-slate-700">
                        Approval recorded on <strong>{{ $quotation->approved_at->format('M d, Y H:i') }}</strong> via <strong>{{ $quotation->approval_method }}</strong>
                        (Contact: <strong>{{ $quotation->approved_by_contact }}</strong>, Recorded by: {{ $quotation->approvalRecorder?->name }}).
                        @if($quotation->approval_notes) Note: {{ $quotation->approval_notes }} @endif
                    </div>
                @endif
            </form>
        </section>
    </div>
</x-layouts.app>
