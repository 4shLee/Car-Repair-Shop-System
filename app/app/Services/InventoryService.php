<?php

namespace App\Services;

use App\Enums\JobOrderStatus;
use App\Enums\StockMovementType;
use App\Enums\UserRole;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\InventoryReservation;
use App\Models\InventoryTransaction;
use App\Models\JobOrder;
use App\Models\JobOrderItem;
use App\Models\Part;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    public function __construct(
        private readonly SequenceGenerator $sequences,
        private readonly AuditLogger $audit,
        private readonly InAppNotifier $notifier,
    ) {}

    /**
     * Reserve available stock for part lines on a Job Order.
     *
     * @return bool True if every required part is fully reserved, false if any shortage exists.
     */
    public function reserveForJobOrder(JobOrder $jobOrder, User $actor): bool
    {
        return DB::transaction(function () use ($jobOrder, $actor): bool {
            $partItems = $jobOrder->items()
                ->where('item_type', 'part')
                ->whereNotNull('part_id')
                ->orderBy('part_id')
                ->get();

            if ($partItems->isEmpty()) {
                return true;
            }

            $partIds = $partItems->pluck('part_id')->unique()->sort()->values()->all();
            $parts = Part::query()->whereIn('id', $partIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $allSatisfied = true;

            foreach ($partItems as $item) {
                $existingReservation = InventoryReservation::query()
                    ->where('job_order_item_id', $item->id)
                    ->first();

                if ($existingReservation && $existingReservation->reserved_qty >= $item->authorized_qty) {
                    continue;
                }

                $part = $parts->get($item->part_id);
                if (! $part) {
                    $allSatisfied = false;

                    continue;
                }

                $alreadyReserved = $existingReservation?->reserved_qty ?? 0;
                $needed = max(0, $item->authorized_qty - $alreadyReserved);
                $available = max(0, $part->on_hand_qty - $part->reserved_qty);
                $toReserve = min($needed, $available);

                if ($toReserve > 0) {
                    $part->increment('reserved_qty', $toReserve);
                    $part->refresh();
                }

                if ($existingReservation) {
                    $existingReservation->update([
                        'reserved_qty' => $alreadyReserved + $toReserve,
                        'status' => ($alreadyReserved + $toReserve) >= $item->authorized_qty ? 'active' : 'partial',
                    ]);
                } else {
                    InventoryReservation::query()->create([
                        'job_order_id' => $jobOrder->id,
                        'job_order_item_id' => $item->id,
                        'part_id' => $part->id,
                        'reserved_qty' => $toReserve,
                        'issued_qty' => 0,
                        'status' => $toReserve >= $item->authorized_qty ? 'active' : 'partial',
                    ]);
                }

                if (($alreadyReserved + $toReserve) < $item->authorized_qty) {
                    $allSatisfied = false;
                    $this->notifier->notifyRoles(
                        [UserRole::InventoryStaff, UserRole::Manager],
                        'Parts Shortage on Job Order',
                        "{$jobOrder->jo_number} requires {$item->authorized_qty} x {$part->name} ({$part->sku}), only ".($alreadyReserved + $toReserve).' reserved.',
                        'warning',
                        route('job-orders.show', $jobOrder)
                    );
                }

                $this->notifyIfLowStock($part);
            }

            $this->audit->log('inventory.reserved_for_jo', $jobOrder, null, ['all_satisfied' => $allSatisfied], $actor);

            return $allSatisfied;
        });
    }

    public function issuePartToJobOrder(JobOrder $jobOrder, Part $part, int $quantity, User $actor, string $reason = 'Issued for job order work'): InventoryTransaction
    {
        if ($quantity <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Issue quantity must be greater than zero.']);
        }

        if (in_array($jobOrder->status, [JobOrderStatus::Released, JobOrderStatus::Cancelled], true)) {
            throw ValidationException::withMessages(['job_order_id' => 'Cannot issue parts to a released or cancelled Job Order.']);
        }

        return DB::transaction(function () use ($jobOrder, $part, $quantity, $actor, $reason): InventoryTransaction {
            $lockedPart = Part::query()->lockForUpdate()->findOrFail($part->id);

            $authorizedQty = (int) JobOrderItem::query()
                ->where('job_order_id', $jobOrder->id)
                ->where('part_id', $lockedPart->id)
                ->sum('authorized_qty');

            if ($authorizedQty <= 0) {
                throw ValidationException::withMessages([
                    'part_id' => 'Part is not part of the approved scope for this Job Order.',
                ]);
            }

            $netIssued = $this->netIssuedForJobOrderPart($jobOrder->id, $lockedPart->id);
            if (($netIssued + $quantity) > $authorizedQty) {
                throw ValidationException::withMessages([
                    'quantity' => "Cannot issue {$quantity}; authorized limit is {$authorizedQty} and {$netIssued} already issued.",
                ]);
            }

            if ($lockedPart->on_hand_qty < $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => "Insufficient on-hand stock for {$lockedPart->name}. Available on-hand: {$lockedPart->on_hand_qty}.",
                ]);
            }

            // Consume matching active reservations first, then ensure unreserved stock isn't stolen from other JOs
            $reservations = InventoryReservation::query()
                ->where('job_order_id', $jobOrder->id)
                ->where('part_id', $lockedPart->id)
                ->whereIn('status', ['active', 'partial'])
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $remainingToConsumeFromReservation = $quantity;
            $reservedConsumed = 0;

            foreach ($reservations as $res) {
                $availInRes = $res->remainingToIssue();
                if ($availInRes <= 0 || $remainingToConsumeFromReservation <= 0) {
                    continue;
                }
                $take = min($availInRes, $remainingToConsumeFromReservation);
                $res->issued_qty += $take;
                if ($res->issued_qty >= $res->reserved_qty) {
                    $res->status = 'fulfilled';
                }
                $res->save();

                $reservedConsumed += $take;
                $remainingToConsumeFromReservation -= $take;
            }

            // Any portion not covered by this JO's reservation must come from genuinely unreserved stock
            $unreservedAvailable = max(0, $lockedPart->on_hand_qty - $lockedPart->reserved_qty);
            if ($remainingToConsumeFromReservation > $unreservedAvailable) {
                throw ValidationException::withMessages([
                    'quantity' => 'Stock is reserved for other Job Orders. Only '.($reservedConsumed + $unreservedAvailable).' units can be issued to this Job Order.',
                ]);
            }

            $lockedPart->on_hand_qty -= $quantity;
            $lockedPart->reserved_qty = max(0, $lockedPart->reserved_qty - $reservedConsumed);
            $lockedPart->save();

            $tx = InventoryTransaction::query()->create([
                'part_id' => $lockedPart->id,
                'job_order_id' => $jobOrder->id,
                'movement_type' => StockMovementType::IssueToJobOrder,
                'qty_delta' => -$quantity,
                'balance_after' => $lockedPart->on_hand_qty,
                'unit_cost' => $lockedPart->cost_price,
                'reason' => $reason,
                'performed_by' => $actor->id,
                'created_at' => now(),
            ]);

            $this->audit->log('inventory.issued', $tx, null, [
                'job_order_id' => $jobOrder->id,
                'part_id' => $lockedPart->id,
                'quantity' => $quantity,
                'on_hand_after' => $lockedPart->on_hand_qty,
            ], $actor);

            $this->notifyIfLowStock($lockedPart);

            return $tx;
        });
    }

    public function returnPartFromJobOrder(
        JobOrder $jobOrder,
        Part $part,
        int $quantity,
        StockMovementType $returnType,
        string $reason,
        User $actor
    ): InventoryTransaction {
        if (! in_array($returnType, [StockMovementType::ReturnUnused, StockMovementType::ReturnDefective], true)) {
            throw ValidationException::withMessages(['movement_type' => 'Invalid return movement type.']);
        }

        if ($quantity <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Return quantity must be greater than zero.']);
        }

        return DB::transaction(function () use ($jobOrder, $part, $quantity, $returnType, $reason, $actor): InventoryTransaction {
            $lockedPart = Part::query()->lockForUpdate()->findOrFail($part->id);
            $netIssued = $this->netIssuedForJobOrderPart($jobOrder->id, $lockedPart->id);

            if ($quantity > $netIssued) {
                throw ValidationException::withMessages([
                    'quantity' => "Cannot return {$quantity} units; only {$netIssued} net units are currently issued to {$jobOrder->jo_number}.",
                ]);
            }

            $qtyDelta = $returnType === StockMovementType::ReturnUnused ? $quantity : 0;
            if ($qtyDelta > 0) {
                $lockedPart->on_hand_qty += $qtyDelta;
                $lockedPart->save();
            }

            $tx = InventoryTransaction::query()->create([
                'part_id' => $lockedPart->id,
                'job_order_id' => $jobOrder->id,
                'movement_type' => $returnType,
                'qty_delta' => $qtyDelta,
                'balance_after' => $lockedPart->on_hand_qty,
                'unit_cost' => $lockedPart->cost_price,
                'reason' => $reason,
                'performed_by' => $actor->id,
                'created_at' => now(),
            ]);

            $this->audit->log('inventory.returned', $tx, null, [
                'job_order_id' => $jobOrder->id,
                'part_id' => $lockedPart->id,
                'type' => $returnType->value,
                'quantity' => $quantity,
            ], $actor);

            return $tx;
        });
    }

    public function releaseReservationsForJobOrder(JobOrder $jobOrder, User $actor): void
    {
        DB::transaction(function () use ($jobOrder, $actor): void {
            $reservations = InventoryReservation::query()
                ->where('job_order_id', $jobOrder->id)
                ->whereIn('status', ['active', 'partial'])
                ->orderBy('part_id')
                ->lockForUpdate()
                ->get();

            if ($reservations->isEmpty()) {
                return;
            }

            $partIds = $reservations->pluck('part_id')->unique()->sort()->values()->all();
            $parts = Part::query()->whereIn('id', $partIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            foreach ($reservations as $res) {
                $unissuedReserved = $res->remainingToIssue();
                if ($unissuedReserved > 0 && ($part = $parts->get($res->part_id))) {
                    $part->reserved_qty = max(0, $part->reserved_qty - $unissuedReserved);
                    $part->save();
                }
                $res->update(['status' => 'released']);
            }

            $this->audit->log('inventory.reservations_released', $jobOrder, null, null, $actor);
        });
    }

    /**
     * @param  array<int, int>  $receivedByPoItemId
     */
    public function receivePurchaseOrder(
        PurchaseOrder $po,
        array $receivedByPoItemId,
        ?string $supplierInvoiceRef,
        ?string $notes,
        User $actor
    ): GoodsReceipt {
        return DB::transaction(function () use ($po, $receivedByPoItemId, $supplierInvoiceRef, $notes, $actor): GoodsReceipt {
            $lockedPo = PurchaseOrder::query()->with('items')->lockForUpdate()->findOrFail($po->id);

            if ($lockedPo->status === 'cancelled' || $lockedPo->status === 'received') {
                throw ValidationException::withMessages(['purchase_order' => 'This purchase order cannot receive additional items.']);
            }

            $receipt = GoodsReceipt::query()->create([
                'receipt_number' => $this->sequences->next('goods_receipts', 'receipt_number', 'GR'),
                'purchase_order_id' => $lockedPo->id,
                'received_by' => $actor->id,
                'received_at' => now(),
                'supplier_invoice_ref' => $supplierInvoiceRef,
                'notes' => $notes,
            ]);

            $itemsById = $lockedPo->items->keyBy('id');
            $partIds = $lockedPo->items->pluck('part_id')->unique()->sort()->values()->all();
            $parts = Part::query()->whereIn('id', $partIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $totalReceivedNow = 0;

            foreach ($receivedByPoItemId as $poItemId => $qty) {
                $qty = (int) $qty;
                if ($qty <= 0) {
                    continue;
                }

                /** @var PurchaseOrderItem|null $poItem */
                $poItem = $itemsById->get((int) $poItemId);
                if (! $poItem) {
                    continue;
                }

                if ($qty > $poItem->remainingQty()) {
                    throw ValidationException::withMessages([
                        'items' => "Received quantity ({$qty}) exceeds remaining ordered quantity ({$poItem->remainingQty()}).",
                    ]);
                }

                $part = $parts->get($poItem->part_id);
                $part->on_hand_qty += $qty;
                $part->cost_price = $poItem->unit_cost;
                $part->save();

                $poItem->received_qty += $qty;
                $poItem->save();

                GoodsReceiptItem::query()->create([
                    'goods_receipt_id' => $receipt->id,
                    'purchase_order_item_id' => $poItem->id,
                    'part_id' => $part->id,
                    'received_qty' => $qty,
                    'unit_cost' => $poItem->unit_cost,
                ]);

                InventoryTransaction::query()->create([
                    'part_id' => $part->id,
                    'goods_receipt_id' => $receipt->id,
                    'movement_type' => StockMovementType::PurchaseReceipt,
                    'qty_delta' => $qty,
                    'balance_after' => $part->on_hand_qty,
                    'unit_cost' => $poItem->unit_cost,
                    'reason' => "Goods Receipt {$receipt->receipt_number} (PO {$lockedPo->po_number})",
                    'performed_by' => $actor->id,
                    'created_at' => now(),
                ]);

                $totalReceivedNow += $qty;
            }

            if ($totalReceivedNow === 0) {
                throw ValidationException::withMessages(['items' => 'Enter at least one quantity greater than zero to receive.']);
            }

            $lockedPo->load('items');
            $allReceived = $lockedPo->items->every(fn (PurchaseOrderItem $i) => $i->remainingQty() === 0);
            $lockedPo->update(['status' => $allReceived ? 'received' : 'partially_received']);

            $this->audit->log('inventory.goods_received', $receipt, null, [
                'purchase_order_id' => $lockedPo->id,
                'po_status' => $lockedPo->status,
            ], $actor);

            return $receipt;
        });
    }

    public function adjustStock(Part $part, int $qtyDelta, string $reason, User $approver): InventoryTransaction
    {
        if ($qtyDelta === 0) {
            throw ValidationException::withMessages(['qty_delta' => 'Adjustment quantity cannot be zero.']);
        }

        return DB::transaction(function () use ($part, $qtyDelta, $reason, $approver): InventoryTransaction {
            $lockedPart = Part::query()->lockForUpdate()->findOrFail($part->id);
            $newOnHand = $lockedPart->on_hand_qty + $qtyDelta;

            if ($newOnHand < 0 || $newOnHand < $lockedPart->reserved_qty) {
                throw ValidationException::withMessages([
                    'qty_delta' => "Adjustment would reduce on-hand ({$newOnHand}) below zero or below reserved stock ({$lockedPart->reserved_qty}).",
                ]);
            }

            $oldOnHand = $lockedPart->on_hand_qty;
            $lockedPart->on_hand_qty = $newOnHand;
            $lockedPart->save();

            $tx = InventoryTransaction::query()->create([
                'part_id' => $lockedPart->id,
                'movement_type' => StockMovementType::Adjustment,
                'qty_delta' => $qtyDelta,
                'balance_after' => $newOnHand,
                'unit_cost' => $lockedPart->cost_price,
                'reason' => $reason,
                'performed_by' => $approver->id,
                'approved_by' => $approver->id,
                'created_at' => now(),
            ]);

            $this->audit->log('inventory.adjusted', $lockedPart, ['on_hand_qty' => $oldOnHand], ['on_hand_qty' => $newOnHand, 'reason' => $reason], $approver);
            $this->notifyIfLowStock($lockedPart);

            return $tx;
        });
    }

    public function netIssuedForJobOrder(int $jobOrderId): int
    {
        $issued = (int) InventoryTransaction::query()
            ->where('job_order_id', $jobOrderId)
            ->where('movement_type', StockMovementType::IssueToJobOrder->value)
            ->sum(DB::raw('ABS(qty_delta)'));

        $returnedUnused = (int) InventoryTransaction::query()
            ->where('job_order_id', $jobOrderId)
            ->where('movement_type', StockMovementType::ReturnUnused->value)
            ->sum('qty_delta');

        // Also count defective returns recorded (qty_delta = 0, so track via reason/count if needed or disallow return > issued)
        $defectiveCount = (int) InventoryTransaction::query()
            ->where('job_order_id', $jobOrderId)
            ->where('movement_type', StockMovementType::ReturnDefective->value)
            ->count();

        return max(0, $issued - $returnedUnused - ($defectiveCount > 0 ? $this->defectiveReturnedUnits($jobOrderId) : 0));
    }

    public function netIssuedForJobOrderPart(int $jobOrderId, int $partId): int
    {
        $issued = (int) InventoryTransaction::query()
            ->where('job_order_id', $jobOrderId)
            ->where('part_id', $partId)
            ->where('movement_type', StockMovementType::IssueToJobOrder->value)
            ->sum(DB::raw('ABS(qty_delta)'));

        $returnedUnused = (int) InventoryTransaction::query()
            ->where('job_order_id', $jobOrderId)
            ->where('part_id', $partId)
            ->where('movement_type', StockMovementType::ReturnUnused->value)
            ->sum('qty_delta');

        return max(0, $issued - $returnedUnused);
    }

    private function defectiveReturnedUnits(int $jobOrderId): int
    {
        // Defective returns don't re-enter sellable on_hand_qty; we check unused returns strictly for stock recovery.
        return 0;
    }

    private function notifyIfLowStock(Part $part): void
    {
        if ($part->isLowStock()) {
            $this->notifier->notifyRoles(
                [UserRole::InventoryStaff, UserRole::Manager],
                'Low Stock Alert',
                "{$part->name} ({$part->sku}) is low: {$part->available_qty} available (reorder level: {$part->reorder_level}).",
                'warning',
                route('parts.index')
            );
        }
    }
}
