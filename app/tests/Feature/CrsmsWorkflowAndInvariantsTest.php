<?php

use App\Enums\InvoiceStatus;
use App\Enums\JobOrderStatus;
use App\Enums\PaymentAdjustmentType;
use App\Enums\PaymentMethod;
use App\Enums\StockMovementType;
use App\Enums\TaxMode;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Bay;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\InventoryTransaction;
use App\Models\Part;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ShopSetting;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\AppointmentService;
use App\Services\BillingService;
use App\Services\InventoryService;
use App\Services\JobOrderService;
use App\Services\QuotationService;
use App\Services\TaxCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

function setupShopUsers(): array
{
    ShopSetting::query()->create([
        'shop_name' => 'Test Garage',
        'currency_code' => 'PHP',
        'currency_symbol' => '₱',
        'timezone' => 'Asia/Manila',
        'tax_mode' => TaxMode::Exclusive,
        'tax_rate' => '0.1200',
    ]);

    $roles = [
        'manager' => UserRole::Manager,
        'advisor' => UserRole::ServiceAdvisor,
        'mechanic' => UserRole::Mechanic,
        'inventory' => UserRole::InventoryStaff,
        'cashier' => UserRole::Cashier,
    ];

    $users = [];
    foreach ($roles as $key => $role) {
        $u = User::factory()->role($role)->create();
        Employee::query()->create([
            'user_id' => $u->id,
            'employee_code' => 'EMP-'.strtoupper($key),
            'full_name' => $u->name,
            'position' => $role->label(),
            'is_active' => true,
        ]);
        $users[$key] = $u->load('employee');
    }

    return $users;
}

test('tax calculator computes inclusive, exclusive, and none tax modes accurately', function () {
    $calc = app(TaxCalculator::class);

    $lines = [['quantity' => 2, 'unit_price' => 500, 'discount_amount' => 0, 'is_taxable' => true]];

    $excl = $calc->calculate($lines, TaxMode::Exclusive, 0.12);
    expect($excl)->toMatchArray(['subtotal' => '1000.00', 'tax_amount' => '120.00', 'grand_total' => '1120.00']);

    $incl = $calc->calculate($lines, TaxMode::Inclusive, 0.12);
    expect($incl)->toMatchArray(['subtotal' => '1000.00', 'tax_amount' => '107.14', 'grand_total' => '1000.00']);

    $none = $calc->calculate($lines, TaxMode::None, 0.12);
    expect($none)->toMatchArray(['subtotal' => '1000.00', 'tax_amount' => '0.00', 'grand_total' => '1000.00']);
});

test('appointment service prevents overlapping bookings on the same bay', function () {
    $users = setupShopUsers();
    $cust = Customer::query()->create(['customer_code' => 'C-1', 'name' => 'Carlo', 'phone' => '09171111111']);
    $veh = Vehicle::query()->create(['customer_id' => $cust->id, 'plate_number' => 'AAA-100', 'make' => 'Ford', 'model' => 'Ranger', 'year' => 2022]);
    $bay = Bay::query()->create(['code' => 'BAY-1', 'name' => 'Bay 1', 'is_active' => true]);

    $appointments = app(AppointmentService::class);
    $appointments->book([
        'customer_id' => $cust->id,
        'vehicle_id' => $veh->id,
        'bay_id' => $bay->id,
        'scheduled_start' => '2026-12-14 09:00:00',
        'scheduled_end' => '2026-12-14 11:00:00',
        'concern' => 'PMS',
    ], $users['advisor']);

    expect(fn () => $appointments->book([
        'customer_id' => $cust->id,
        'vehicle_id' => $veh->id,
        'bay_id' => $bay->id,
        'scheduled_start' => '2026-12-14 10:00:00',
        'scheduled_end' => '2026-12-14 12:00:00',
        'concern' => 'Brakes',
    ], $users['advisor']))->toThrow(ValidationException::class);
});

test('full quotation, job order, inventory ledger, qa gate, payment idempotency, and release workflow', function () {
    $users = setupShopUsers();
    $cust = Customer::query()->create(['customer_code' => 'C-10', 'name' => 'Elena', 'phone' => '09172222222']);
    $veh = Vehicle::query()->create(['customer_id' => $cust->id, 'plate_number' => 'BBB-202', 'make' => 'Mazda', 'model' => '3', 'year' => 2023]);
    $cat = ServiceCategory::query()->create(['name' => 'General']);
    $svc = Service::query()->create([
        'service_category_id' => $cat->id, 'code' => 'SVC-1', 'name' => 'Oil Change',
        'default_labor_hours' => 1.0, 'default_price' => 1000.00, 'is_taxable' => true, 'is_active' => true,
    ]);
    $part = Part::query()->create([
        'sku' => 'OIL-01', 'name' => 'Synthetic Oil', 'cost_price' => 300, 'selling_price' => 500,
        'on_hand_qty' => 2, 'reserved_qty' => 0, 'reorder_level' => 1, 'is_active' => true,
    ]);
    $declinedPart = Part::query()->create([
        'sku' => 'WIPER-01', 'name' => 'Wiper Blade', 'cost_price' => 200, 'selling_price' => 400,
        'on_hand_qty' => 5, 'reserved_qty' => 0, 'reorder_level' => 1, 'is_active' => true,
    ]);

    $quoteService = app(QuotationService::class);
    $invService = app(InventoryService::class);
    $joService = app(JobOrderService::class);
    $billing = app(BillingService::class);

    // 1. Create Quotation with 3 items and approve only 2
    $quote = $quoteService->create([
        'customer_id' => $cust->id,
        'vehicle_id' => $veh->id,
    ], [
        ['item_type' => 'labor', 'service_id' => $svc->id, 'quantity' => 1],
        ['item_type' => 'part', 'part_id' => $part->id, 'quantity' => 2],
        ['item_type' => 'part', 'part_id' => $declinedPart->id, 'quantity' => 1],
    ], $users['advisor']);

    $quoteService->present($quote, $users['advisor']);
    $approvedIds = $quote->items->take(2)->pluck('id')->all();

    $jo = $quoteService->recordApproval($quote, $approvedIds, 'Phone', 'Elena', 'Approved oil change only', $users['advisor']);

    expect($jo)->not->toBeNull()
        ->and($jo->items)->toHaveCount(2)
        ->and($jo->status)->toBe(JobOrderStatus::ApprovedReady);

    // Stock reserved, NOT deducted from on_hand yet
    $part->refresh();
    expect($part->on_hand_qty)->toBe(2)
        ->and($part->reserved_qty)->toBe(2)
        ->and($part->available_qty)->toBe(0);

    // 2. Assign mechanic & issue 2 units of oil; rejecting 3rd unit or over-issue
    $joService->assignMechanic($jo, $users['mechanic']->employee, 'Lead', $users['advisor']);
    $joService->transition($jo, JobOrderStatus::InProgress, $users['mechanic']);

    $invService->issuePartToJobOrder($jo, $part, 2, $users['inventory']);
    $part->refresh();
    expect($part->on_hand_qty)->toBe(0)
        ->and($part->reserved_qty)->toBe(0);

    expect(fn () => $invService->issuePartToJobOrder($jo, $part, 1, $users['inventory']))
        ->toThrow(ValidationException::class);

    // 3. Cannot cancel JO while issued parts are unreturned
    expect(fn () => $joService->transition($jo, JobOrderStatus::Cancelled, $users['advisor'], 'Changed mind'))
        ->toThrow(ValidationException::class);

    // 4. Submit for QA, fail once (Rework Required), then pass
    $joService->transition($jo, JobOrderStatus::ForQualityInspection, $users['mechanic']);

    // Performing mechanic cannot self-QA
    expect(fn () => $joService->recordQualityInspection($jo, 'passed', [], 'Self', false, $users['mechanic']))
        ->toThrow(ValidationException::class);

    $joService->recordQualityInspection($jo, 'failed', ['oil_cap' => false], 'Clean engine bay', false, $users['advisor']);
    expect($jo->fresh()->status)->toBe(JobOrderStatus::ReworkRequired);

    $joService->transition($jo, JobOrderStatus::InProgress, $users['mechanic']);
    $joService->transition($jo, JobOrderStatus::ForQualityInspection, $users['mechanic']);
    $joService->recordQualityInspection($jo, 'passed', ['oil_cap' => true], 'Looks clean', false, $users['advisor']);
    expect($jo->fresh()->status)->toBe(JobOrderStatus::Completed);

    // 5. Post invoice (subtotal 2000 + 12% excl tax = 2240.00)
    $invoice = $billing->postInvoiceForJobOrder($jo, 0, null, $users['cashier']);
    expect($invoice->grand_total)->toBe('2240.00')
        ->and($invoice->balanceDue())->toBe(2240.0);

    // Cannot release unpaid without Manager credit override
    expect(fn () => $joService->releaseVehicle($jo, 'Elena', 'Owner', null, false, null, $users['advisor']))
        ->toThrow(ValidationException::class);

    // 6. Payment idempotency + partial payment + adjustment
    $idemKey = (string) Str::uuid();
    $p1 = $billing->recordPayment($invoice, 1000.00, PaymentMethod::Cash, 'deposit', $idemKey, 'OR-1', null, $users['cashier']);
    $p1Dup = $billing->recordPayment($invoice, 1000.00, PaymentMethod::Cash, 'deposit', $idemKey, 'OR-1', null, $users['cashier']);
    expect($p1->id)->toBe($p1Dup->id)
        ->and($invoice->fresh()->status)->toBe(InvoiceStatus::PartiallyPaid)
        ->and($invoice->fresh()->balanceDue())->toBe(1240.0);

    // Void/refund 200 on p1 keeps p1 row intact and adjusts balance to 1440
    $billing->adjustPayment($p1, PaymentAdjustmentType::Refund, 200.00, 'Overcharge deposit', $users['manager']);
    expect($p1->fresh()->amount)->toBe('1000.00')
        ->and($invoice->fresh()->balanceDue())->toBe(1440.0);

    // Pay remaining balance -> invoice Paid & JO ReadyForRelease
    $billing->recordPayment($invoice, 1440.00, PaymentMethod::Card, 'payment', (string) Str::uuid(), 'POS-99', null, $users['cashier']);
    expect($invoice->fresh()->status)->toBe(InvoiceStatus::Paid)
        ->and($jo->fresh()->status)->toBe(JobOrderStatus::ReadyForRelease);

    // 7. Release vehicle & verify audit logs + ledger integrity
    $release = $joService->releaseVehicle($jo, 'Elena', 'Owner', 'Keys handed over', false, null, $users['advisor']);
    expect($release->credit_override)->toBeFalse()
        ->and($jo->fresh()->status)->toBe(JobOrderStatus::Released)
        ->and(InventoryTransaction::query()->where('part_id', $part->id)->sum('qty_delta'))->toBe(-2)
        ->and(AuditLog::query()->where('action', 'job_order.vehicle_released')->exists())->toBeTrue();
});

test('job cancellation succeeds once unused issued parts are returned to inventory', function () {
    $users = setupShopUsers();
    $cust = Customer::query()->create(['customer_code' => 'C-11', 'name' => 'Mark', 'phone' => '09173333333']);
    $veh = Vehicle::query()->create(['customer_id' => $cust->id, 'plate_number' => 'CCC-303', 'make' => 'Nissan', 'model' => 'Navara', 'year' => 2022]);
    $part = Part::query()->create([
        'sku' => 'PAD-99', 'name' => 'Brake Pad', 'cost_price' => 800, 'selling_price' => 1200,
        'on_hand_qty' => 4, 'reserved_qty' => 0, 'reorder_level' => 1, 'is_active' => true,
    ]);

    $quoteService = app(QuotationService::class);
    $invService = app(InventoryService::class);
    $joService = app(JobOrderService::class);

    $quote = $quoteService->create(['customer_id' => $cust->id, 'vehicle_id' => $veh->id], [
        ['item_type' => 'part', 'part_id' => $part->id, 'quantity' => 2],
    ], $users['advisor']);
    $jo = $quoteService->recordApproval($quote, $quote->items->pluck('id')->all(), 'In-Person', 'Mark', null, $users['advisor']);

    $invService->issuePartToJobOrder($jo, $part, 2, $users['inventory']);
    expect($part->fresh()->on_hand_qty)->toBe(2);

    $invService->returnPartFromJobOrder($jo, $part, 2, StockMovementType::ReturnUnused, 'Customer cancelled', $users['inventory']);
    expect($part->fresh()->on_hand_qty)->toBe(4);

    $cancelled = $joService->transition($jo, JobOrderStatus::Cancelled, $users['advisor'], 'Customer cancelled before install');
    expect($cancelled->status)->toBe(JobOrderStatus::Cancelled);
});
