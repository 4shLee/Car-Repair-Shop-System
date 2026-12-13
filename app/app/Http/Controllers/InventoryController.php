<?php

namespace App\Http\Controllers;

use App\Enums\StockMovementType;
use App\Models\InventoryTransaction;
use App\Models\JobOrder;
use App\Models\Part;
use App\Models\PurchaseOrder;
use App\Models\ShopSetting;
use App\Models\Supplier;
use App\Services\AuditLogger;
use App\Services\InventoryService;
use App\Services\SequenceGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function partsIndex(Request $request): View
    {
        Gate::authorize('manage-inventory');

        $search = trim((string) $request->query('q', ''));
        $parts = Part::query()
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $transactions = InventoryTransaction::query()
            ->with(['part', 'jobOrder', 'performer'])
            ->latest('created_at')
            ->limit(20)
            ->get();

        return view('inventory.parts.index', [
            'parts' => $parts,
            'transactions' => $transactions,
            'search' => $search,
            'settings' => ShopSetting::current(),
        ]);
    }

    public function storePart(Request $request, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('manage-inventory');

        $data = $request->validate([
            'sku' => ['required', 'string', 'max:48', 'unique:parts,sku'],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:80'],
            'unit_of_measure' => ['required', 'string', 'max:24'],
            'cost_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'reorder_level' => ['required', 'integer', 'min:0'],
            'bin_location' => ['nullable', 'string', 'max:48'],
            'initial_qty' => ['nullable', 'integer', 'min:0'],
        ]);

        $part = DB::transaction(function () use ($data, $request, $audit): Part {
            $initialQty = (int) ($data['initial_qty'] ?? 0);

            $part = Part::query()->create([
                'sku' => strtoupper(trim($data['sku'])),
                'name' => $data['name'],
                'category' => $data['category'] ?? null,
                'unit_of_measure' => $data['unit_of_measure'],
                'cost_price' => $data['cost_price'],
                'selling_price' => $data['selling_price'],
                'on_hand_qty' => $initialQty,
                'reserved_qty' => 0,
                'reorder_level' => $data['reorder_level'],
                'bin_location' => $data['bin_location'] ?? null,
                'is_active' => true,
            ]);

            if ($initialQty > 0) {
                InventoryTransaction::query()->create([
                    'part_id' => $part->id,
                    'movement_type' => StockMovementType::Adjustment,
                    'qty_delta' => $initialQty,
                    'balance_after' => $initialQty,
                    'unit_cost' => $part->cost_price,
                    'reason' => 'Initial opening balance',
                    'performed_by' => $request->user()->id,
                    'approved_by' => $request->user()->id,
                    'created_at' => now(),
                ]);
            }

            $audit->log('part.created', $part, null, ['sku' => $part->sku, 'initial_qty' => $initialQty], $request->user());

            return $part;
        });

        return redirect()->route('parts.index')->with('status', "Part {$part->sku} created.");
    }

    public function adjustStock(Request $request, Part $part, InventoryService $service): RedirectResponse
    {
        Gate::authorize('approve-stock-adjustments');

        $data = $request->validate([
            'qty_delta' => ['required', 'integer', 'not_in:0'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $service->adjustStock($part, (int) $data['qty_delta'], $data['reason'], $request->user());

        return redirect()->route('parts.index')->with('status', "Stock adjusted for {$part->sku}.");
    }

    public function issuePart(Request $request, JobOrder $jobOrder, InventoryService $service): RedirectResponse
    {
        Gate::authorize('manage-inventory');

        $data = $request->validate([
            'part_id' => ['required', 'exists:parts,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $part = Part::query()->findOrFail($data['part_id']);
        $service->issuePartToJobOrder($jobOrder, $part, (int) $data['quantity'], $request->user(), $data['reason'] ?: 'Issued for job order work');

        return redirect()->route('job-orders.show', $jobOrder)->with('status', "Issued {$data['quantity']} x {$part->sku} to {$jobOrder->jo_number}.");
    }

    public function returnPart(Request $request, JobOrder $jobOrder, InventoryService $service): RedirectResponse
    {
        Gate::authorize('manage-inventory');

        $data = $request->validate([
            'part_id' => ['required', 'exists:parts,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'movement_type' => ['required', Rule::in([StockMovementType::ReturnUnused->value, StockMovementType::ReturnDefective->value])],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $part = Part::query()->findOrFail($data['part_id']);
        $service->returnPartFromJobOrder($jobOrder, $part, (int) $data['quantity'], StockMovementType::from($data['movement_type']), $data['reason'], $request->user());

        return redirect()->route('job-orders.show', $jobOrder)->with('status', "Part return recorded for {$part->sku}.");
    }

    public function purchaseOrdersIndex(): View
    {
        Gate::authorize('manage-inventory');

        return view('inventory.purchase-orders.index', [
            'purchaseOrders' => PurchaseOrder::query()->with(['supplier', 'items.part'])->latest()->paginate(15),
            'suppliers' => Supplier::query()->where('is_active', true)->orderBy('company_name')->get(),
            'parts' => Part::query()->where('is_active', true)->orderBy('name')->get(),
            'settings' => ShopSetting::current(),
        ]);
    }

    public function storePurchaseOrder(Request $request, SequenceGenerator $sequences, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('manage-inventory');

        $data = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'expected_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.part_id' => ['required', 'exists:parts,id'],
            'items.*.ordered_qty' => ['required', 'integer', 'min:1'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],
        ]);

        $po = DB::transaction(function () use ($data, $sequences, $audit, $request): PurchaseOrder {
            $settings = ShopSetting::current();
            $po = PurchaseOrder::query()->create([
                'po_number' => $sequences->next('purchase_orders', 'po_number', $settings->po_prefix),
                'supplier_id' => $data['supplier_id'],
                'status' => 'sent',
                'ordered_at' => now(),
                'expected_at' => $data['expected_at'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            foreach ($data['items'] as $item) {
                $po->items()->create([
                    'part_id' => $item['part_id'],
                    'ordered_qty' => $item['ordered_qty'],
                    'received_qty' => 0,
                    'unit_cost' => $item['unit_cost'],
                ]);
            }

            $audit->log('purchase_order.created', $po, null, ['po_number' => $po->po_number], $request->user());

            return $po;
        });

        return redirect()->route('purchase-orders.show', $po)->with('status', "Purchase Order {$po->po_number} created.");
    }

    public function showPurchaseOrder(PurchaseOrder $purchaseOrder): View
    {
        Gate::authorize('manage-inventory');
        $purchaseOrder->load(['supplier', 'items.part', 'goodsReceipts.items.part', 'goodsReceipts.receiver']);

        return view('inventory.purchase-orders.show', [
            'purchaseOrder' => $purchaseOrder,
            'settings' => ShopSetting::current(),
        ]);
    }

    public function receivePurchaseOrder(Request $request, PurchaseOrder $purchaseOrder, InventoryService $service): RedirectResponse
    {
        Gate::authorize('manage-inventory');

        $data = $request->validate([
            'received' => ['required', 'array'],
            'received.*' => ['nullable', 'integer', 'min:0'],
            'supplier_invoice_ref' => ['nullable', 'string', 'max:64'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $receipt = $service->receivePurchaseOrder(
            $purchaseOrder,
            $data['received'],
            $data['supplier_invoice_ref'] ?? null,
            $data['notes'] ?? null,
            $request->user()
        );

        return redirect()->route('purchase-orders.show', $purchaseOrder)
            ->with('status', "Goods Receipt {$receipt->receipt_number} posted.");
    }
}
