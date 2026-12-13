<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Services\AuditLogger;
use App\Services\SequenceGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(): View
    {
        Gate::authorize('manage-suppliers');
        $suppliers = Supplier::query()->orderBy('company_name')->paginate(15);

        return view('management.suppliers.index', compact('suppliers'));
    }

    public function store(Request $request, SequenceGenerator $sequences, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('manage-suppliers');

        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'payment_terms' => ['nullable', 'string', 'max:80'],
        ]);

        $supplier = Supplier::query()->create([
            ...$data,
            'supplier_code' => $sequences->next('suppliers', 'supplier_code', 'SUP', false),
            'is_active' => true,
        ]);

        $audit->log('supplier.created', $supplier, null, ['company_name' => $supplier->company_name]);

        return redirect()->route('suppliers.index')->with('status', "Supplier {$supplier->supplier_code} created.");
    }

    public function update(Request $request, Supplier $supplier, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('manage-suppliers');

        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:255'],
            'payment_terms' => ['nullable', 'string', 'max:80'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $supplier->update([
            ...$data,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $audit->log('supplier.updated', $supplier, null, ['company_name' => $supplier->company_name]);

        return redirect()->route('suppliers.index')->with('status', 'Supplier updated.');
    }
}
