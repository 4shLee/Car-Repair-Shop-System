<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\JobOrderStatus;
use App\Enums\PaymentAdjustmentType;
use App\Enums\PaymentMethod;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\JobOrder;
use App\Models\JobOrderItem;
use App\Models\Payment;
use App\Models\PaymentAdjustment;
use App\Models\ShopSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BillingService
{
    public function __construct(
        private readonly SequenceGenerator $sequences,
        private readonly TaxCalculator $taxCalculator,
        private readonly AuditLogger $audit,
    ) {}

    public function postInvoiceForJobOrder(JobOrder $jobOrder, float $headerDiscount, ?string $dueDate, User $actor): Invoice
    {
        return DB::transaction(function () use ($jobOrder, $headerDiscount, $dueDate, $actor): Invoice {
            $lockedJo = JobOrder::query()->with('items')->lockForUpdate()->findOrFail($jobOrder->id);

            if ($lockedJo->status === JobOrderStatus::Cancelled) {
                throw ValidationException::withMessages(['job_order_id' => 'Cannot invoice a cancelled Job Order.']);
            }

            $alreadyBilledIds = InvoiceItem::query()
                ->whereIn('job_order_item_id', $lockedJo->items->pluck('id'))
                ->pluck('job_order_item_id')
                ->all();

            $billableItems = $lockedJo->items->reject(
                fn (JobOrderItem $item) => in_array($item->id, $alreadyBilledIds, true)
            );

            if ($billableItems->isEmpty()) {
                throw ValidationException::withMessages([
                    'job_order_id' => 'All authorized items on this Job Order have already been invoiced.',
                ]);
            }

            $settings = ShopSetting::current();
            $lines = $billableItems->map(fn (JobOrderItem $item) => [
                'quantity' => $item->authorized_qty,
                'unit_price' => $item->unit_price,
                'discount_amount' => $item->discount_amount,
                'is_taxable' => $item->is_taxable,
            ]);

            $totals = $this->taxCalculator->calculate($lines, $settings->tax_mode, (float) $settings->tax_rate, $headerDiscount);

            $invoice = Invoice::query()->create([
                'invoice_number' => $this->sequences->next('invoices', 'invoice_number', $settings->invoice_prefix),
                'job_order_id' => $lockedJo->id,
                'customer_id' => $lockedJo->customer_id,
                'status' => ((float) $totals['grand_total']) <= 0 ? InvoiceStatus::Paid : InvoiceStatus::PostedUnpaid,
                'tax_mode' => $settings->tax_mode,
                'tax_rate' => $settings->tax_rate,
                'subtotal' => $totals['subtotal'],
                'discount_amount' => $totals['discount_amount'],
                'tax_amount' => $totals['tax_amount'],
                'grand_total' => $totals['grand_total'],
                'posted_by' => $actor->id,
                'posted_at' => now(),
                'due_date' => $dueDate,
            ]);

            foreach ($billableItems as $item) {
                $invoice->items()->create([
                    'job_order_item_id' => $item->id,
                    'description' => $item->description,
                    'quantity' => $item->authorized_qty,
                    'unit_price' => $item->unit_price,
                    'discount_amount' => $item->discount_amount,
                    'is_taxable' => $item->is_taxable,
                    'line_total' => $item->line_total,
                ]);
            }

            $this->audit->log('invoice.posted', $invoice, null, [
                'job_order_id' => $lockedJo->id,
                'grand_total' => $invoice->grand_total,
            ], $actor);

            return $invoice->fresh('items');
        });
    }

    public function recordPayment(
        Invoice $invoice,
        float $amount,
        PaymentMethod $method,
        string $paymentType,
        string $idempotencyKey,
        ?string $referenceNumber,
        ?string $notes,
        User $actor
    ): Payment {
        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'Payment amount must be greater than zero.']);
        }

        return DB::transaction(function () use ($invoice, $amount, $method, $paymentType, $idempotencyKey, $referenceNumber, $notes, $actor): Payment {
            $existing = Payment::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $existing;
            }

            $lockedInvoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);

            if ($lockedInvoice->status === InvoiceStatus::Voided) {
                throw ValidationException::withMessages(['invoice_id' => 'Cannot record payment on a voided invoice.']);
            }

            $balanceDue = $lockedInvoice->balanceDue();
            if (round($amount, 2) > round($balanceDue, 2)) {
                throw ValidationException::withMessages([
                    'amount' => "Payment ({$amount}) exceeds remaining invoice balance ({$balanceDue}).",
                ]);
            }

            $payment = Payment::query()->create([
                'payment_number' => $this->sequences->next('payments', 'payment_number', 'PAY'),
                'invoice_id' => $lockedInvoice->id,
                'idempotency_key' => $idempotencyKey,
                'payment_type' => $paymentType,
                'method' => $method,
                'amount' => number_format($amount, 2, '.', ''),
                'reference_number' => $referenceNumber,
                'received_by' => $actor->id,
                'paid_at' => now(),
                'notes' => $notes,
                'created_at' => now(),
            ]);

            $this->recalculateInvoiceStatus($lockedInvoice);

            $this->audit->log('payment.recorded', $payment, null, [
                'invoice_id' => $lockedInvoice->id,
                'amount' => $payment->amount,
                'method' => $method->value,
                'type' => $paymentType,
            ], $actor);

            return $payment;
        });
    }

    public function adjustPayment(
        Payment $payment,
        PaymentAdjustmentType $type,
        float $amount,
        string $reason,
        User $approver
    ): PaymentAdjustment {
        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'Adjustment amount must be greater than zero.']);
        }

        return DB::transaction(function () use ($payment, $type, $amount, $reason, $approver): PaymentAdjustment {
            $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $lockedInvoice = Invoice::query()->lockForUpdate()->findOrFail($lockedPayment->invoice_id);

            $remaining = $lockedPayment->refundableRemaining();
            if (round($amount, 2) > round($remaining, 2)) {
                throw ValidationException::withMessages([
                    'amount' => "Adjustment ({$amount}) exceeds remaining adjustable amount ({$remaining}) on {$lockedPayment->payment_number}.",
                ]);
            }

            $adjustment = PaymentAdjustment::query()->create([
                'adjustment_number' => $this->sequences->next('payment_adjustments', 'adjustment_number', 'ADJ'),
                'payment_id' => $lockedPayment->id,
                'invoice_id' => $lockedInvoice->id,
                'adjustment_type' => $type,
                'amount' => number_format($amount, 2, '.', ''),
                'reason' => $reason,
                'requested_by' => $approver->id,
                'approved_by' => $approver->id,
                'adjusted_at' => now(),
                'created_at' => now(),
            ]);

            $this->recalculateInvoiceStatus($lockedInvoice);

            $this->audit->log('payment.adjusted', $adjustment, null, [
                'payment_id' => $lockedPayment->id,
                'type' => $type->value,
                'amount' => $adjustment->amount,
                'reason' => $reason,
            ], $approver);

            return $adjustment;
        });
    }

    public function voidInvoice(Invoice $invoice, string $reason, User $approver): Invoice
    {
        return DB::transaction(function () use ($invoice, $reason, $approver): Invoice {
            $locked = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);

            if ($locked->status === InvoiceStatus::Voided) {
                return $locked;
            }

            if ($locked->netPaid() > 0) {
                throw ValidationException::withMessages([
                    'invoice' => 'Cannot void an invoice with active net payments. Void or refund payments first.',
                ]);
            }

            $old = $locked->status->value;
            $locked->update(['status' => InvoiceStatus::Voided]);

            $this->audit->log('invoice.voided', $locked, ['status' => $old], ['status' => InvoiceStatus::Voided->value, 'reason' => $reason], $approver);

            return $locked->fresh();
        });
    }

    private function recalculateInvoiceStatus(Invoice $invoice): void
    {
        $netPaid = $invoice->netPaid();
        $total = round((float) $invoice->grand_total, 2);

        if ($netPaid >= $total && $total > 0) {
            $newStatus = InvoiceStatus::Paid;
            $jo = $invoice->jobOrder()->lockForUpdate()->first();
            if ($jo && $jo->status === JobOrderStatus::Completed && $jo->hasPassedQa()) {
                $jo->update(['status' => JobOrderStatus::ReadyForRelease]);
            }
        } elseif ($netPaid > 0) {
            $newStatus = InvoiceStatus::PartiallyPaid;
        } else {
            $newStatus = InvoiceStatus::PostedUnpaid;
        }

        $invoice->update(['status' => $newStatus]);
    }
}
