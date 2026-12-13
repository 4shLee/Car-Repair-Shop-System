<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\FinancialController;
use App\Http\Controllers\InspectionController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\JobOrderController;
use App\Http\Controllers\QuotationController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\SystemController;
use App\Http\Controllers\VehicleController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::middleware(['auth', 'active.staff'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Management
    Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
    Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
    Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');

    Route::post('/customers/{customer}/vehicles', [VehicleController::class, 'store'])->name('vehicles.store');
    Route::get('/vehicles/{vehicle}', [VehicleController::class, 'show'])->name('vehicles.show');
    Route::put('/vehicles/{vehicle}', [VehicleController::class, 'update'])->name('vehicles.update');

    Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
    Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
    Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');

    Route::get('/catalog', [CatalogController::class, 'index'])->name('catalog.index');
    Route::post('/catalog/categories', [CatalogController::class, 'storeCategory'])->name('catalog.categories.store');
    Route::post('/catalog/services', [CatalogController::class, 'storeService'])->name('catalog.services.store');
    Route::post('/catalog/bays', [CatalogController::class, 'storeBay'])->name('catalog.bays.store');

    Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
    Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
    Route::post('/employees/{employee}/toggle', [EmployeeController::class, 'toggleActive'])->name('employees.toggle');

    // Service & Repair
    Route::get('/appointments', [AppointmentController::class, 'index'])->name('appointments.index');
    Route::post('/appointments', [AppointmentController::class, 'store'])->name('appointments.store');
    Route::patch('/appointments/{appointment}/status', [AppointmentController::class, 'updateStatus'])->name('appointments.status');

    Route::post('/inspections', [InspectionController::class, 'storeIntake'])->name('inspections.store');
    Route::get('/inspections/{inspection}', [InspectionController::class, 'show'])->name('inspections.show');
    Route::post('/inspections/{inspection}/diagnoses', [InspectionController::class, 'storeDiagnosis'])->name('inspections.diagnoses.store');
    Route::get('/inspections/{inspection}/photos/{index}', [InspectionController::class, 'showPhoto'])->name('inspections.photo');

    Route::get('/quotations', [QuotationController::class, 'index'])->name('quotations.index');
    Route::get('/quotations/create', [QuotationController::class, 'create'])->name('quotations.create');
    Route::post('/quotations', [QuotationController::class, 'store'])->name('quotations.store');
    Route::get('/quotations/{quotation}', [QuotationController::class, 'show'])->name('quotations.show');
    Route::post('/quotations/{quotation}/present', [QuotationController::class, 'present'])->name('quotations.present');
    Route::post('/quotations/{quotation}/approve', [QuotationController::class, 'recordApproval'])->name('quotations.approve');

    Route::get('/job-orders', [JobOrderController::class, 'index'])->name('job-orders.index');
    Route::get('/job-orders/{jobOrder}', [JobOrderController::class, 'show'])->name('job-orders.show');
    Route::post('/job-orders/{jobOrder}/assign', [JobOrderController::class, 'assignMechanic'])->name('job-orders.assign');
    Route::delete('/job-orders/{jobOrder}/assign/{assignment}', [JobOrderController::class, 'unassignMechanic'])->name('job-orders.unassign');
    Route::post('/job-orders/{jobOrder}/transition', [JobOrderController::class, 'transition'])->name('job-orders.transition');
    Route::post('/job-orders/{jobOrder}/updates', [JobOrderController::class, 'addRepairUpdate'])->name('job-orders.updates.store');
    Route::post('/job-orders/{jobOrder}/qa', [JobOrderController::class, 'recordQa'])->name('job-orders.qa.store');
    Route::post('/job-orders/{jobOrder}/release', [JobOrderController::class, 'releaseVehicle'])->name('job-orders.release');

    // Inventory & Purchasing
    Route::get('/parts', [InventoryController::class, 'partsIndex'])->name('parts.index');
    Route::post('/parts', [InventoryController::class, 'storePart'])->name('parts.store');
    Route::post('/parts/{part}/adjust', [InventoryController::class, 'adjustStock'])->name('parts.adjust');
    Route::post('/job-orders/{jobOrder}/parts/issue', [InventoryController::class, 'issuePart'])->name('job-orders.parts.issue');
    Route::post('/job-orders/{jobOrder}/parts/return', [InventoryController::class, 'returnPart'])->name('job-orders.parts.return');

    Route::get('/purchase-orders', [InventoryController::class, 'purchaseOrdersIndex'])->name('purchase-orders.index');
    Route::post('/purchase-orders', [InventoryController::class, 'storePurchaseOrder'])->name('purchase-orders.store');
    Route::get('/purchase-orders/{purchaseOrder}', [InventoryController::class, 'showPurchaseOrder'])->name('purchase-orders.show');
    Route::post('/purchase-orders/{purchaseOrder}/receive', [InventoryController::class, 'receivePurchaseOrder'])->name('purchase-orders.receive');

    // Financials & Reports
    Route::get('/invoices', [FinancialController::class, 'invoicesIndex'])->name('invoices.index');
    Route::post('/job-orders/{jobOrder}/invoices', [FinancialController::class, 'postFromJobOrder'])->name('job-orders.invoices.store');
    Route::get('/invoices/{invoice}', [FinancialController::class, 'showInvoice'])->name('invoices.show');
    Route::post('/invoices/{invoice}/payments', [FinancialController::class, 'recordPayment'])->name('invoices.payments.store');
    Route::post('/invoices/{invoice}/payments/{payment}/adjust', [FinancialController::class, 'adjustPayment'])->name('invoices.payments.adjust');
    Route::post('/invoices/{invoice}/void', [FinancialController::class, 'voidInvoice'])->name('invoices.void');

    Route::get('/expenses', [FinancialController::class, 'expensesIndex'])->name('expenses.index');
    Route::post('/expenses', [FinancialController::class, 'storeExpense'])->name('expenses.store');
    Route::get('/reports', [FinancialController::class, 'reports'])->name('reports.index');

    // System
    Route::get('/audit-logs', [SystemController::class, 'auditLogs'])->name('audit-logs.index');
    Route::get('/settings', [SystemController::class, 'editSettings'])->name('settings.edit');
    Route::put('/settings', [SystemController::class, 'updateSettings'])->name('settings.update');
});
