<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Inspection;
use App\Models\JobOrder;
use App\Models\Part;
use App\Models\Quotation;
use App\Models\Service;
use App\Models\ShopSetting;
use App\Models\Vehicle;
use App\Services\QuotationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class QuotationController extends Controller
{
    public function index(): View
    {
        Gate::authorize('manage-quotations');

        return view('service.quotations.index', [
            'quotations' => Quotation::query()->with(['customer', 'vehicle', 'jobOrder', 'linkedJobOrder'])->latest()->paginate(15),
            'settings' => ShopSetting::current(),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('manage-quotations');

        $inspection = $request->filled('inspection_id') ? Inspection::query()->find($request->integer('inspection_id')) : null;
        $jobOrder = $request->filled('job_order_id') ? JobOrder::query()->find($request->integer('job_order_id')) : null;
        $parent = $request->filled('parent_quotation_id') ? Quotation::query()->with('items')->find($request->integer('parent_quotation_id')) : null;

        return view('service.quotations.create', [
            'customers' => Customer::query()->orderBy('name')->get(),
            'vehicles' => Vehicle::query()->with('customer')->where('is_active', true)->orderBy('plate_number')->get(),
            'services' => Service::query()->where('is_active', true)->orderBy('name')->get(),
            'parts' => Part::query()->where('is_active', true)->orderBy('name')->get(),
            'inspection' => $inspection,
            'jobOrder' => $jobOrder,
            'parent' => $parent,
            'settings' => ShopSetting::current(),
        ]);
    }

    public function store(Request $request, QuotationService $service): RedirectResponse
    {
        Gate::authorize('manage-quotations');

        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'inspection_id' => ['nullable', 'exists:inspections,id'],
            'job_order_id' => ['nullable', 'exists:job_orders,id'],
            'parent_quotation_id' => ['nullable', 'exists:quotations,id'],
            'valid_until' => ['nullable', 'date'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'exclusions' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_type' => ['required', 'in:labor,part'],
            'items.*.service_id' => ['nullable', 'exists:services,id'],
            'items.*.part_id' => ['nullable', 'exists:parts,id'],
            'items.*.description' => ['nullable', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $quotation = $service->create($data, $data['items'], $request->user());

        return redirect()->route('quotations.show', $quotation)
            ->with('status', "Quotation {$quotation->quote_number} v{$quotation->version} created.");
    }

    public function show(Quotation $quotation): View
    {
        Gate::authorize('manage-quotations');

        $quotation->load([
            'customer',
            'vehicle',
            'items.service',
            'items.part',
            'jobOrder',
            'linkedJobOrder',
            'approvalRecorder',
            'creator',
        ]);

        return view('service.quotations.show', [
            'quotation' => $quotation,
            'settings' => ShopSetting::current(),
        ]);
    }

    public function present(Request $request, Quotation $quotation, QuotationService $service): RedirectResponse
    {
        Gate::authorize('manage-quotations');
        $service->present($quotation, $request->user());

        return redirect()->route('quotations.show', $quotation)->with('status', 'Quotation finalized and presented to customer.');
    }

    public function recordApproval(Request $request, Quotation $quotation, QuotationService $service): RedirectResponse
    {
        Gate::authorize('manage-quotations');

        $data = $request->validate([
            'approved_item_ids' => ['nullable', 'array'],
            'approved_item_ids.*' => ['integer'],
            'approval_method' => ['required', 'in:In-Person,Phone,Messaging/Email'],
            'approved_by_contact' => ['required', 'string', 'max:255'],
            'approval_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $jobOrder = $service->recordApproval(
            $quotation,
            $data['approved_item_ids'] ?? [],
            $data['approval_method'],
            $data['approved_by_contact'],
            $data['approval_notes'] ?? null,
            $request->user()
        );

        if ($jobOrder) {
            return redirect()->route('job-orders.show', $jobOrder)
                ->with('status', "Customer approval recorded and authorized under {$jobOrder->jo_number}.");
        }

        return redirect()->route('quotations.show', $quotation)
            ->with('status', 'All quotation items marked declined; no Job Order created.');
    }
}
