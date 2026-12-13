<?php

use App\Enums\JobOrderStatus;
use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Invoice;
use App\Models\JobOrder;
use App\Models\MechanicAssignment;
use App\Models\Part;
use App\Models\Payment;
use App\Models\Quotation;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function makeStaff(UserRole $role, string $code = 'EMP-100'): User
{
    $user = User::factory()->role($role)->create();
    Employee::query()->create([
        'user_id' => $user->id,
        'employee_code' => $code,
        'full_name' => $user->name,
        'position' => $role->label(),
        'is_active' => true,
    ]);

    return $user;
}

test('inactive staff user cannot login', function () {
    $user = User::factory()->inactive()->create(['password' => bcrypt('secret123')]);

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'secret123',
    ]);

    $response->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('mechanic can update assigned job order but gets 403 on unassigned job order', function () {
    $advisor = makeStaff(UserRole::ServiceAdvisor, 'EMP-ADV');
    $mechA = makeStaff(UserRole::Mechanic, 'EMP-MA');
    $mechB = makeStaff(UserRole::Mechanic, 'EMP-MB');

    $customer = Customer::query()->create(['customer_code' => 'C-1', 'name' => 'Alex', 'phone' => '09171234567']);
    $vehicle = Vehicle::query()->create(['customer_id' => $customer->id, 'plate_number' => 'XYZ-111', 'make' => 'Honda', 'model' => 'City', 'year' => 2021]);
    $quote = Quotation::query()->create([
        'quote_number' => 'QT-2026-0001', 'version' => 1, 'customer_id' => $customer->id, 'vehicle_id' => $vehicle->id,
        'status' => 'approved', 'created_by' => $advisor->id,
    ]);

    $joAssigned = JobOrder::query()->create([
        'jo_number' => 'JO-2026-0001', 'customer_id' => $customer->id, 'vehicle_id' => $vehicle->id,
        'quotation_id' => $quote->id, 'status' => JobOrderStatus::InProgress, 'created_by' => $advisor->id,
    ]);
    $joUnassigned = JobOrder::query()->create([
        'jo_number' => 'JO-2026-0002', 'customer_id' => $customer->id, 'vehicle_id' => $vehicle->id,
        'quotation_id' => $quote->id, 'status' => JobOrderStatus::InProgress, 'created_by' => $advisor->id,
    ]);

    MechanicAssignment::query()->create([
        'job_order_id' => $joAssigned->id, 'employee_id' => $mechA->employee->id,
        'assigned_by' => $advisor->id, 'assigned_at' => now(),
    ]);
    MechanicAssignment::query()->create([
        'job_order_id' => $joUnassigned->id, 'employee_id' => $mechB->employee->id,
        'assigned_by' => $advisor->id, 'assigned_at' => now(),
    ]);

    $this->actingAs($mechA)
        ->post(route('job-orders.updates.store', $joAssigned), ['update_type' => 'progress', 'notes' => 'Inspected pads'])
        ->assertRedirect();

    $this->actingAs($mechA)
        ->post(route('job-orders.updates.store', $joUnassigned), ['update_type' => 'progress', 'notes' => 'Unauthorized'])
        ->assertForbidden();
});

test('role boundaries block unauthorized modules and cashier cannot void payments', function () {
    $cashier = makeStaff(UserRole::Cashier, 'EMP-CAS');
    $advisor = makeStaff(UserRole::ServiceAdvisor, 'EMP-SA');
    $mechanic = makeStaff(UserRole::Mechanic, 'EMP-MC');

    $customer = Customer::query()->create(['customer_code' => 'C-2', 'name' => 'Bea', 'phone' => '09170000002']);
    $vehicle = Vehicle::query()->create(['customer_id' => $customer->id, 'plate_number' => 'DEF-222', 'make' => 'Toyota', 'model' => 'Wigo', 'year' => 2020]);
    $quote = Quotation::query()->create([
        'quote_number' => 'QT-2026-0002', 'version' => 1, 'customer_id' => $customer->id, 'vehicle_id' => $vehicle->id,
        'status' => 'approved', 'created_by' => $advisor->id,
    ]);
    $jo = JobOrder::query()->create([
        'jo_number' => 'JO-2026-0003', 'customer_id' => $customer->id, 'vehicle_id' => $vehicle->id,
        'quotation_id' => $quote->id, 'status' => JobOrderStatus::Completed, 'created_by' => $advisor->id,
    ]);
    $invoice = Invoice::query()->create([
        'invoice_number' => 'INV-2026-0001', 'job_order_id' => $jo->id, 'customer_id' => $customer->id,
        'status' => 'partially_paid', 'grand_total' => 1000.00, 'posted_by' => $cashier->id, 'posted_at' => now(),
    ]);
    $payment = Payment::query()->create([
        'payment_number' => 'PAY-2026-0001', 'invoice_id' => $invoice->id, 'idempotency_key' => (string) Str::uuid(),
        'payment_type' => 'payment', 'method' => 'cash', 'amount' => 500.00,
        'received_by' => $cashier->id, 'paid_at' => now(), 'created_at' => now(),
    ]);
    $part = Part::query()->create([
        'sku' => 'FLT-01', 'name' => 'Oil Filter', 'on_hand_qty' => 10, 'reserved_qty' => 0, 'reorder_level' => 2,
    ]);

    $this->actingAs($mechanic)->get(route('invoices.index'))->assertForbidden();
    $this->actingAs($mechanic)->get(route('parts.index'))->assertForbidden();
    $this->actingAs($advisor)->post(route('parts.adjust', $part), ['qty_delta' => 5, 'reason' => 'Test'])->assertForbidden();
    $this->actingAs($cashier)->post(route('invoices.payments.adjust', [$invoice, $payment]), [
        'adjustment_type' => 'void', 'amount' => 500, 'reason' => 'Mistake',
    ])->assertForbidden();
});
