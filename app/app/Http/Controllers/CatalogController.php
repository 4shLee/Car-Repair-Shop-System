<?php

namespace App\Http\Controllers;

use App\Models\Bay;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ShopSetting;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(): View
    {
        Gate::authorize('manage-catalog');

        return view('management.catalog.index', [
            'categories' => ServiceCategory::query()->orderBy('name')->get(),
            'services' => Service::query()->with('category')->orderBy('name')->get(),
            'bays' => Bay::query()->orderBy('code')->get(),
            'settings' => ShopSetting::current(),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        Gate::authorize('manage-catalog');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', 'unique:service_categories,name'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);
        ServiceCategory::query()->create($data);

        return redirect()->route('catalog.index')->with('status', 'Service category created.');
    }

    public function storeService(Request $request, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('manage-catalog');
        $data = $request->validate([
            'service_category_id' => ['required', 'exists:service_categories,id'],
            'code' => ['required', 'string', 'max:32', 'unique:services,code'],
            'name' => ['required', 'string', 'max:255'],
            'default_labor_hours' => ['required', 'numeric', 'min:0.1', 'max:100'],
            'default_price' => ['required', 'numeric', 'min:0'],
            'is_taxable' => ['sometimes', 'boolean'],
        ]);

        $service = Service::query()->create([
            ...$data,
            'code' => strtoupper(trim($data['code'])),
            'is_taxable' => $request->boolean('is_taxable', true),
            'is_active' => true,
        ]);

        $audit->log('service.created', $service, null, ['code' => $service->code]);

        return redirect()->route('catalog.index')->with('status', "Service {$service->code} added.");
    }

    public function storeBay(Request $request, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('manage-catalog');
        $data = $request->validate([
            'code' => ['required', 'string', 'max:24', 'unique:bays,code'],
            'name' => ['required', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $bay = Bay::query()->create([
            ...$data,
            'code' => strtoupper(trim($data['code'])),
            'is_active' => true,
        ]);

        $audit->log('bay.created', $bay, null, ['code' => $bay->code]);

        return redirect()->route('catalog.index')->with('status', "Workshop bay {$bay->name} added.");
    }
}
