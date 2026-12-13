<?php

namespace App\Services;

use App\Enums\JobOrderStatus;
use App\Enums\QuotationStatus;
use App\Enums\UserRole;
use App\Models\JobOrder;
use App\Models\JobOrderItem;
use App\Models\Part;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\Service;
use App\Models\ShopSetting;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuotationService
{
    public function __construct(
        private readonly SequenceGenerator $sequences,
        private readonly TaxCalculator $taxCalculator,
        private readonly InventoryService $inventory,
        private readonly AuditLogger $audit,
        private readonly InAppNotifier $notifier,
    ) {}

    /**
     * @param  list<array{item_type: string, service_id?: int|null, part_id?: int|null, description?: string, quantity: int, unit_price?: float|string|null, discount_amount?: float|string, is_taxable?: bool}>  $items
     */
    public function create(array $data, array $items, User $actor): Quotation
    {
        if (empty($items)) {
            throw ValidationException::withMessages(['items' => 'A quotation must contain at least one line item.']);
        }

        return DB::transaction(function () use ($data, $items, $actor): Quotation {
            $vehicle = Vehicle::query()->findOrFail($data['vehicle_id']);
            if ((int) $vehicle->customer_id !== (int) $data['customer_id']) {
                throw ValidationException::withMessages(['vehicle_id' => 'Vehicle does not belong to the selected customer.']);
            }

            $settings = ShopSetting::current();
            $linkedJobOrder = ! empty($data['job_order_id']) ? JobOrder::query()->findOrFail($data['job_order_id']) : null;

            $quoteNumber = $this->sequences->next('quotations', 'quote_number', $settings->quote_prefix);
            $version = 1;

            if (! empty($data['parent_quotation_id'])) {
                $parent = Quotation::query()->lockForUpdate()->findOrFail($data['parent_quotation_id']);
                $quoteNumber = $parent->quote_number;
                $version = ((int) Quotation::query()->where('quote_number', $quoteNumber)->max('version')) + 1;

                if (in_array($parent->status, [QuotationStatus::Draft, QuotationStatus::Presented], true)) {
                    $parent->update(['status' => QuotationStatus::Superseded]);
                }
            }

            $preparedLines = $this->prepareLines($items);
            $headerDiscount = (float) ($data['discount_amount'] ?? 0);
            $totals = $this->taxCalculator->calculate($preparedLines, $settings->tax_mode, (float) $settings->tax_rate, $headerDiscount);

            $quotation = Quotation::query()->create([
                'quote_number' => $quoteNumber,
                'version' => $version,
                'parent_quotation_id' => $data['parent_quotation_id'] ?? null,
                'job_order_id' => $linkedJobOrder?->id,
                'customer_id' => $data['customer_id'],
                'vehicle_id' => $vehicle->id,
                'inspection_id' => $data['inspection_id'] ?? $linkedJobOrder?->inspection_id,
                'status' => QuotationStatus::Draft,
                'valid_until' => $data['valid_until'] ?? now()->addDays(14)->toDateString(),
                'subtotal' => $totals['subtotal'],
                'discount_amount' => $totals['discount_amount'],
                'tax_amount' => $totals['tax_amount'],
                'grand_total' => $totals['grand_total'],
                'exclusions' => $data['exclusions'] ?? null,
                'created_by' => $actor->id,
            ]);

            foreach ($preparedLines as $line) {
                $quotation->items()->create($line);
            }

            $this->audit->log('quotation.created', $quotation, null, [
                'quote_number' => $quoteNumber,
                'version' => $version,
                'job_order_id' => $linkedJobOrder?->id,
            ], $actor);

            return $quotation->load('items');
        });
    }

    public function present(Quotation $quotation, User $actor): Quotation
    {
        if ($quotation->status !== QuotationStatus::Draft) {
            throw ValidationException::withMessages(['status' => 'Only Draft quotations can be finalized and presented.']);
        }

        $quotation->update(['status' => QuotationStatus::Presented]);
        $this->audit->log('quotation.presented', $quotation, ['status' => QuotationStatus::Draft->value], ['status' => QuotationStatus::Presented->value], $actor);

        return $quotation->fresh('items');
    }

    /**
     * Record customer approval/rejection per item and generate/update Job Order for approved items only.
     *
     * @param  list<int>  $approvedItemIds
     */
    public function recordApproval(
        Quotation $quotation,
        array $approvedItemIds,
        string $approvalMethod,
        string $approvedByContact,
        ?string $approvalNotes,
        User $actor
    ): ?JobOrder {
        return DB::transaction(function () use ($quotation, $approvedItemIds, $approvalMethod, $approvedByContact, $approvalNotes, $actor): ?JobOrder {
            $lockedQuote = Quotation::query()->with('items')->lockForUpdate()->findOrFail($quotation->id);

            if (! in_array($lockedQuote->status, [QuotationStatus::Draft, QuotationStatus::Presented], true)) {
                throw ValidationException::withMessages(['quotation' => 'This quotation has already been resolved or superseded.']);
            }

            $approvedLookup = array_flip(array_map('intval', $approvedItemIds));
            $approvedItems = [];

            foreach ($lockedQuote->items as $item) {
                if (isset($approvedLookup[$item->id])) {
                    $item->update(['approval_status' => 'approved']);
                    $approvedItems[] = $item;
                } else {
                    $item->update(['approval_status' => 'declined']);
                }
            }

            $newStatus = match (count($approvedItems)) {
                0 => QuotationStatus::Rejected,
                $lockedQuote->items->count() => QuotationStatus::Approved,
                default => QuotationStatus::PartiallyApproved,
            };

            $lockedQuote->update([
                'status' => $newStatus,
                'approval_method' => $approvalMethod,
                'approved_by_contact' => $approvedByContact,
                'approval_recorded_by' => $actor->id,
                'approved_at' => now(),
                'approval_notes' => $approvalNotes,
            ]);

            $this->audit->log('quotation.approval_recorded', $lockedQuote, null, [
                'status' => $newStatus->value,
                'approved_item_ids' => array_map(fn (QuotationItem $i) => $i->id, $approvedItems),
                'approval_method' => $approvalMethod,
                'approved_by_contact' => $approvedByContact,
            ], $actor);

            if (empty($approvedItems)) {
                return null;
            }

            $settings = ShopSetting::current();

            // Either attach to existing Job Order (supplementary quote) or create new Job Order
            if ($lockedQuote->job_order_id) {
                $jobOrder = JobOrder::query()->lockForUpdate()->findOrFail($lockedQuote->job_order_id);
                if (in_array($jobOrder->status, [JobOrderStatus::Released, JobOrderStatus::Cancelled], true)) {
                    throw ValidationException::withMessages(['job_order_id' => 'Cannot append items to a released or cancelled Job Order.']);
                }
            } else {
                $jobOrder = JobOrder::query()->create([
                    'jo_number' => $this->sequences->next('job_orders', 'jo_number', $settings->jo_prefix),
                    'customer_id' => $lockedQuote->customer_id,
                    'vehicle_id' => $lockedQuote->vehicle_id,
                    'quotation_id' => $lockedQuote->id,
                    'inspection_id' => $lockedQuote->inspection_id,
                    'status' => JobOrderStatus::ApprovedReady,
                    'priority' => 'normal',
                    'created_by' => $actor->id,
                ]);
            }

            foreach ($approvedItems as $approvedItem) {
                JobOrderItem::query()->create([
                    'job_order_id' => $jobOrder->id,
                    'quotation_item_id' => $approvedItem->id,
                    'item_type' => $approvedItem->item_type,
                    'service_id' => $approvedItem->service_id,
                    'part_id' => $approvedItem->part_id,
                    'description' => $approvedItem->description,
                    'authorized_qty' => $approvedItem->quantity,
                    'unit_price' => $approvedItem->unit_price,
                    'discount_amount' => $approvedItem->discount_amount,
                    'is_taxable' => $approvedItem->is_taxable,
                    'line_total' => $approvedItem->line_total,
                ]);
            }

            $allPartsAvailable = $this->inventory->reserveForJobOrder($jobOrder, $actor);

            if (! $allPartsAvailable && in_array($jobOrder->status, [JobOrderStatus::ApprovedReady, JobOrderStatus::InProgress], true)) {
                $jobOrder->update(['status' => JobOrderStatus::WaitingForParts]);
            }

            $this->notifier->notifyRoles(
                [UserRole::ServiceAdvisor, UserRole::Manager],
                'Job Order Authorized',
                "{$jobOrder->jo_number} authorized from {$lockedQuote->quote_number} v{$lockedQuote->version}.",
                'info',
                route('job-orders.show', $jobOrder)
            );

            return $jobOrder->fresh('items');
        });
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    private function prepareLines(array $items): array
    {
        $prepared = [];

        foreach ($items as $item) {
            $type = $item['item_type'];
            $qty = max(1, (int) $item['quantity']);
            $discount = max(0.0, (float) ($item['discount_amount'] ?? 0));
            $description = (string) ($item['description'] ?? '');
            $unitPrice = (float) ($item['unit_price'] ?? 0);
            $isTaxable = (bool) ($item['is_taxable'] ?? true);

            if ($type === 'labor' && ! empty($item['service_id'])) {
                $service = Service::query()->findOrFail($item['service_id']);
                $description = $description !== '' ? $description : $service->name;
                $unitPrice = isset($item['unit_price']) && $item['unit_price'] !== '' ? (float) $item['unit_price'] : (float) $service->default_price;
                $isTaxable = array_key_exists('is_taxable', $item) ? (bool) $item['is_taxable'] : $service->is_taxable;
            } elseif ($type === 'part' && ! empty($item['part_id'])) {
                $part = Part::query()->findOrFail($item['part_id']);
                $description = $description !== '' ? $description : "{$part->name} ({$part->sku})";
                $unitPrice = isset($item['unit_price']) && $item['unit_price'] !== '' ? (float) $item['unit_price'] : (float) $part->selling_price;
            }

            $lineTotal = max(0.0, round(($qty * $unitPrice) - $discount, 2));

            $prepared[] = [
                'item_type' => $type,
                'service_id' => $type === 'labor' ? ($item['service_id'] ?? null) : null,
                'part_id' => $type === 'part' ? ($item['part_id'] ?? null) : null,
                'description' => $description,
                'quantity' => $qty,
                'unit_price' => number_format($unitPrice, 2, '.', ''),
                'discount_amount' => number_format($discount, 2, '.', ''),
                'is_taxable' => $isTaxable,
                'line_total' => number_format($lineTotal, 2, '.', ''),
                'approval_status' => 'pending',
            ];
        }

        return $prepared;
    }
}
