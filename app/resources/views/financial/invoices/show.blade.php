<x-layouts.app title="Invoice: {{ $invoice->invoice_number }}">
    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <div>
                <div class="flex items-center gap-2.5">
                    <h2 class="text-xl font-bold text-slate-900">{{ $invoice->invoice_number }}</h2>
                    <span class="rounded-full bg-slate-100 px-3 py-0.5 text-xs font-semibold text-slate-800">{{ $invoice->status->label() }}</span>
                </div>
                <p class="mt-1 text-sm text-slate-600">
                    Customer: <strong>{{ $invoice->customer->name }}</strong> •
                    Job Order: <a href="{{ route('job-orders.show', $invoice->jobOrder) }}" class="font-semibold text-indigo-600 hover:underline">{{ $invoice->jobOrder->jo_number }}</a>
                </p>
            </div>
            <div class="text-right">
                <p class="text-xs text-slate-500">Outstanding Balance</p>
                <p class="text-2xl font-extrabold {{ $invoice->balanceDue() > 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                    {{ $settings->formatMoney($invoice->balanceDue()) }}
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
            <!-- Line Items & Payment Ledger -->
            <div class="xl:col-span-2 space-y-6">
                <section class="rounded-xl border border-slate-200 bg-white shadow-xs">
                    <div class="border-b border-slate-200 px-5 py-4 flex justify-between">
                        <h3 class="text-sm font-bold text-slate-900">Posted Charges</h3>
                        <span class="text-xs text-slate-500">{{ $invoice->tax_mode->label() }} ({{ (float) $invoice->tax_rate * 100 }}%)</span>
                    </div>
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                            <tr>
                                <th class="px-4 py-2.5">Description</th>
                                <th class="px-4 py-2.5 text-right">Qty</th>
                                <th class="px-4 py-2.5 text-right">Unit Price</th>
                                <th class="px-4 py-2.5 text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($invoice->items as $item)
                                <tr>
                                    <td class="px-4 py-2.5 font-medium">{{ $item->description }}</td>
                                    <td class="px-4 py-2.5 text-right">{{ $item->quantity }}</td>
                                    <td class="px-4 py-2.5 text-right">{{ $settings->formatMoney($item->unit_price) }}</td>
                                    <td class="px-4 py-2.5 text-right font-semibold">{{ $settings->formatMoney($item->line_total) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div class="border-t border-slate-200 bg-slate-50 px-5 py-3 text-right text-sm space-y-0.5">
                        <p>Subtotal: <strong>{{ $settings->formatMoney($invoice->subtotal) }}</strong></p>
                        <p>Discount: <strong>{{ $settings->formatMoney($invoice->discount_amount) }}</strong></p>
                        <p>Tax: <strong>{{ $settings->formatMoney($invoice->tax_amount) }}</strong></p>
                        <p class="text-base">Grand Total: <strong>{{ $settings->formatMoney($invoice->grand_total) }}</strong></p>
                    </div>
                </section>

                <!-- Immutable Payments -->
                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs space-y-4">
                    <h3 class="text-sm font-bold text-slate-900">Immutable Payment Events &amp; Adjustments</h3>
                    @forelse ($invoice->payments as $payment)
                        <div class="rounded-lg border border-slate-200 p-4 space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <span class="font-mono text-xs font-bold text-slate-900">{{ $payment->payment_number }}</span>
                                    <span class="ml-2 rounded bg-emerald-50 px-2 py-0.5 text-xs font-semibold uppercase text-emerald-700">{{ $payment->payment_type }} • {{ $payment->method->label() }}</span>
                                </div>
                                <span class="text-sm font-bold text-slate-900">{{ $settings->formatMoney($payment->amount) }}</span>
                            </div>
                            <p class="text-xs text-slate-500">
                                Received {{ $payment->paid_at->format('M d, Y H:i') }} by {{ $payment->receiver->name }}
                                @if ($payment->reference_number) • Ref: {{ $payment->reference_number }} @endif
                            </p>

                            @foreach ($payment->adjustments as $adj)
                                <div class="rounded bg-rose-50 px-3 py-2 text-xs text-rose-900">
                                    <strong>{{ $adj->adjustment_number }} ({{ strtoupper($adj->adjustment_type->value) }}):</strong>
                                    -{{ $settings->formatMoney($adj->amount) }} — {{ $adj->reason }} (Approved by {{ $adj->approver->name }})
                                </div>
                            @endforeach

                            @can('adjustPayment', $invoice)
                                @if ($payment->refundableRemaining() > 0)
                                    <form method="POST" action="{{ route('invoices.payments.adjust', [$invoice, $payment]) }}" class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-100">
                                        @csrf
                                        <select name="adjustment_type" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                            @foreach ($adjustmentTypes as $type)
                                                <option value="{{ $type->value }}">{{ $type->label() }}</option>
                                            @endforeach
                                        </select>
                                        <input name="amount" type="number" step="0.01" min="0.01" max="{{ $payment->refundableRemaining() }}" value="{{ $payment->refundableRemaining() }}" required class="w-24 rounded border border-slate-300 px-2 py-1 text-xs">
                                        <input name="reason" type="text" placeholder="Void/refund reason *" required class="flex-1 rounded border border-slate-300 px-2 py-1 text-xs">
                                        <button type="submit" class="rounded bg-rose-700 px-3 py-1 text-xs font-semibold text-white hover:bg-rose-600">Post Adjustment</button>
                                    </form>
                                @endif
                            @endcan
                        </div>
                    @empty
                        <p class="text-xs text-slate-500">No payments recorded yet.</p>
                    @endforelse
                </section>
            </div>

            <!-- Record Payment & Void Invoice -->
            <div class="space-y-6">
                @can('recordPayment', $invoice)
                    @if ($invoice->balanceDue() > 0)
                        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                            <h3 class="text-sm font-bold text-slate-900">Record Payment / Deposit</h3>
                            <form method="POST" action="{{ route('invoices.payments.store', $invoice) }}" class="mt-4 space-y-3" onsubmit="this.querySelector('button[type=submit]').disabled = true;">
                                @csrf
                                <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700">Payment Type *</label>
                                    <select name="payment_type" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                        <option value="payment">Payment</option>
                                        <option value="deposit">Deposit</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700">Method *</label>
                                    <select name="method" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                        @foreach ($paymentMethods as $method)
                                            <option value="{{ $method->value }}">{{ $method->label() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700">Amount ({{ $settings->currency_symbol }}) *</label>
                                    <input name="amount" type="number" step="0.01" min="0.01" max="{{ $invoice->balanceDue() }}" value="{{ $invoice->balanceDue() }}" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700">Reference #</label>
                                    <input name="reference_number" type="text" placeholder="Receipt / Transfer Ref" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700">Notes</label>
                                    <input name="notes" type="text" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                </div>
                                <button type="submit" class="w-full rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-600 disabled:opacity-50">
                                    Post Payment
                                </button>
                            </form>
                        </section>
                    @endif
                @endcan

                @can('voidInvoice', $invoice)
                    @if ($invoice->status !== \App\Enums\InvoiceStatus::Voided && $invoice->netPaid() <= 0)
                        <section class="rounded-xl border border-rose-200 bg-white p-5 shadow-xs">
                            <h3 class="text-sm font-bold text-rose-800">Void Unpaid Invoice</h3>
                            <form method="POST" action="{{ route('invoices.void', $invoice) }}" class="mt-3 space-y-2">
                                @csrf
                                <input name="reason" type="text" required placeholder="Void reason *" class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <button type="submit" class="w-full rounded-lg bg-rose-700 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-600">Void Invoice</button>
                            </form>
                        </section>
                    @endif
                @endcan
            </div>
        </div>
    </div>
</x-layouts.app>
