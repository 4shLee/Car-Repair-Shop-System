<?php

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('seeded staff roles can access and render their permitted screens without errors', function () {
    $this->seed(DatabaseSeeder::class);

    $admin = User::query()->where('email', 'admin@crsms.local')->firstOrFail();
    $this->actingAs($admin);

    $adminRoutes = [
        route('dashboard'),
        route('customers.index'),
        route('suppliers.index'),
        route('catalog.index'),
        route('employees.index'),
        route('appointments.index'),
        route('quotations.index'),
        route('quotations.create'),
        route('job-orders.index'),
        route('parts.index'),
        route('purchase-orders.index'),
        route('invoices.index'),
        route('expenses.index'),
        route('reports.index'),
        route('audit-logs.index'),
        route('settings.edit'),
    ];

    foreach ($adminRoutes as $url) {
        $this->get($url)->assertOk();
    }

    // Verify Mechanic dashboard and job-orders render cleanly
    $mechanic = User::query()->where('email', 'mechanic@crsms.local')->firstOrFail();
    $this->actingAs($mechanic)->get(route('dashboard'))->assertOk();
    $this->actingAs($mechanic)->get(route('job-orders.index'))->assertOk();

    // Verify Cashier financial views render cleanly
    $cashier = User::query()->where('email', 'cashier@crsms.local')->firstOrFail();
    $this->actingAs($cashier)->get(route('invoices.index'))->assertOk();
    $this->actingAs($cashier)->get(route('expenses.index'))->assertOk();
    $this->actingAs($cashier)->get(route('reports.index'))->assertOk();

    // Verify Inventory Staff views render cleanly
    $inventory = User::query()->where('email', 'inventory@crsms.local')->firstOrFail();
    $this->actingAs($inventory)->get(route('parts.index'))->assertOk();
    $this->actingAs($inventory)->get(route('purchase-orders.index'))->assertOk();
    $this->actingAs($inventory)->get(route('suppliers.index'))->assertOk();
});

test('guest redirects to login and login page renders cleanly', function () {
    $this->get('/')->assertRedirect(route('login'));
    $this->get(route('login'))->assertOk()->assertSee('Staff Sign In');
});
