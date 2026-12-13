<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Services\AuditLogger;
use App\Services\SequenceGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('manage-customers');

        $search = trim((string) $request->query('q', ''));
        $customers = Customer::query()
            ->withCount('vehicles')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(fn ($sub) => $sub
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('customer_code', 'like', "%{$search}%"));
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('management.customers.index', compact('customers', 'search'));
    }

    public function store(Request $request, SequenceGenerator $sequences, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('manage-customers');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $duplicatePhone = Customer::query()->where('phone', $data['phone'])->exists();

        $customer = Customer::query()->create([
            ...$data,
            'customer_code' => $sequences->next('customers', 'customer_code', 'CUST', false),
        ]);

        $audit->log('customer.created', $customer, null, ['name' => $customer->name]);

        $message = $duplicatePhone
            ? "Customer {$customer->customer_code} registered. Note: another customer shares phone {$customer->phone}."
            : "Customer {$customer->customer_code} registered.";

        return redirect()->route('customers.show', $customer)->with('status', $message);
    }

    public function show(Customer $customer): View
    {
        Gate::authorize('manage-customers');

        $customer->load([
            'vehicles',
            'jobOrders' => fn ($q) => $q->with('vehicle')->latest()->limit(15),
            'invoices' => fn ($q) => $q->latest()->limit(15),
        ]);

        return view('management.customers.show', compact('customer'));
    }

    public function update(Request $request, Customer $customer, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('manage-customers');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $old = $customer->only(['name', 'phone', 'email']);
        $customer->update($data);
        $audit->log('customer.updated', $customer, $old, $customer->only(['name', 'phone', 'email']));

        return redirect()->route('customers.show', $customer)->with('status', 'Customer profile updated.');
    }
}
