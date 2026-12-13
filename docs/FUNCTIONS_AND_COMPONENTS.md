# Functions & Components Reference — CRSMS

This guide documents the **backend services, authorization policies, domain enums, model helpers, HTTP controllers, and Blade/Livewire UI components** implemented in `app/`, including what each does and how to use it.

---

## 1. Domain & Application Services (`app/app/Services/`)

All multi-step business logic lives in service classes injected via Laravel's service container (`app(ServiceClass::class)` or controller method dependency injection).

### 1.1 [AppointmentService.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/app/Services/AppointmentService.php)
Handles workshop bay booking with overlap conflict protection.

- **`book(array $data, User $actor): Appointment`**
  - **Use:** Creates a bay appointment inside a DB transaction, verifies vehicle belongs to customer, locks the `Bay` row (`lockForUpdate()`), and rejects overlapping `Scheduled`/`Confirmed` bookings on the same bay.
  - **Required `$data` keys:** `customer_id`, `vehicle_id`, `bay_id`, `scheduled_start`, `scheduled_end`, `concern`.
  - **Example:**
    ```php
    $appointment = app(AppointmentService::class)->book([
        'customer_id' => $customer->id,
        'vehicle_id' => $vehicle->id,
        'bay_id' => $bay->id,
        'scheduled_start' => '2026-12-14 09:00:00',
        'scheduled_end' => '2026-12-14 11:00:00',
        'concern' => '60,000 km PMS and brake check',
    ], $advisor);
    ```
- **`updateStatus(Appointment $appointment, AppointmentStatus $newStatus, User $actor): Appointment`**
  - **Use:** Updates appointment status (`Scheduled`, `Confirmed`, `CheckedIn`, `NoShow`, `Cancelled`) and logs an audit entry. Cancelling or marking `NoShow` frees the bay slot.

---

### 1.2 [QuotationService.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/app/Services/QuotationService.php)
Manages versioned estimates, supplementary mid-repair quotations, and customer approval conversion into Job Orders.

- **`create(array $data, array $items, User $actor): Quotation`**
  - **Use:** Creates a `Draft` quotation (`v1`, or `version + 1` when `parent_quotation_id` is passed—automatically marking prior `Draft`/`Presented` parent `Superseded`). Also supports supplementary quotes linked to an active `job_order_id`. Computes totals via `TaxCalculator`.
  - **Example:**
    ```php
    $quote = app(QuotationService::class)->create(
        ['customer_id' => $customer->id, 'vehicle_id' => $vehicle->id],
        [
            ['item_type' => 'labor', 'service_id' => $service->id, 'quantity' => 1],
            ['item_type' => 'part', 'part_id' => $part->id, 'quantity' => 2],
        ],
        $advisor
    );
    ```
- **`present(Quotation $quotation, User $actor): Quotation`**
  - **Use:** Moves a `Draft` quotation to `Presented`, locking line items against in-place edits.
- **`recordApproval(Quotation $quotation, array $approvedItemIds, string $approvalMethod, string $approvedByContact, ?string $approvalNotes, User $actor): ?JobOrder`**
  - **Use:** Marks selected item IDs `approved` and unselected items `declined`, records approval metadata (`In-Person`, `Phone`, `Messaging/Email`), creates a new `JobOrder` (or appends to `job_order_id` for supplementary quotes) containing **only approved items**, and reserves required parts via `InventoryService::reserveForJobOrder()`. Returns `null` if 0 items were approved (`Rejected`).

---

### 1.3 [JobOrderService.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/app/Services/JobOrderService.php)
Enforces the controlled Job Order lifecycle, mechanic assignments, QA gate, and vehicle release rules.

- **`assignMechanic(JobOrder $jobOrder, Employee $employee, ?string $notes, User $actor): MechanicAssignment`**
  - **Use:** Assigns an active mechanic to the Job Order and sends an in-app notification to the mechanic's user account.
- **`unassignMechanic(MechanicAssignment $assignment, User $actor): void`**
  - **Use:** Closes an active mechanic assignment by setting `unassigned_at` while preserving historical assignment records.
- **`transition(JobOrder $jobOrder, JobOrderStatus $nextStatus, User $actor, ?string $reason = null): JobOrder`**
  - **Use:** Enforces `JobOrderStatus::canTransitionTo()`. Guards:
    - `InProgress` requires at least 1 active mechanic assignment.
    - `OnHold` and `Cancelled` require a non-empty `$reason`.
    - `ReadyForRelease` requires a passing QA record (`hasPassedQa()`).
    - `Cancelled` is **blocked** while `InventoryService::netIssuedForJobOrder() > 0`; once 0, releases remaining unissued stock reservations.
    - `ForQualityInspection` notifies `ServiceAdvisor` and `Manager` roles.
- **`addRepairUpdate(JobOrder $jobOrder, string $updateType, string $notes, bool $requiresSupplementaryQuote, User $actor): RepairUpdate`**
  - **Use:** Logs mechanic/manager `progress`, `finding`, or `hold` updates. If `$requiresSupplementaryQuote` is `true`, sends an alert to Advisors/Managers.
- **`recordQualityInspection(JobOrder $jobOrder, string $result, array $checklist, ?string $notes, bool $managerOverride, User $actor): QualityInspection`**
  - **Use:** Records `passed` or `failed` QA when JO is `ForQualityInspection`. Blocks a performing mechanic from passing their own work unless `$managerOverride === true` by an `Admin`/`Manager`. Routes `passed → Completed` and `failed → ReworkRequired` (alerting assigned mechanics).
- **`releaseVehicle(JobOrder $jobOrder, string $receivedByName, ?string $receivedByRelation, ?string $handoverNotes, bool $creditOverride, ?string $creditOverrideReason, User $actor): VehicleRelease`**
  - **Use:** Enforces **QA Passed + Active Invoice Paid** (or `creditOverride === true` with reason by `Admin`/`Manager`), writes `vehicle_releases`, logs audit trail, and sets JO status to `Released`.

---

### 1.4 [InventoryService.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/app/Services/InventoryService.php)
Manages On-Hand / Reserved / Available quantities with sorted `lockForUpdate()` row locks and an append-only `inventory_transactions` ledger.

- **`reserveForJobOrder(JobOrder $jobOrder, User $actor): bool`**
  - **Use:** Locks parts in ascending `id` order, reserves up to `available_qty`, increments `parts.reserved_qty`, creates/updates `inventory_reservations`, and notifies `InventoryStaff`/`Manager` if any shortage or low stock occurs. Returns `true` if all parts are fully reserved.
- **`issuePartToJobOrder(JobOrder $jobOrder, Part $part, int $quantity, User $actor, string $reason = 'Issued for job order work'): InventoryTransaction`**
  - **Use:** Validates authorized JO limit and `on_hand_qty >= $quantity`, consumes matching JO reservations first (preventing stealing stock reserved for other JOs), decrements `on_hand_qty` and `reserved_qty`, and inserts a negative `ISSUE_TO_JO` ledger row.
- **`returnPartFromJobOrder(JobOrder $jobOrder, Part $part, int $quantity, StockMovementType $returnType, string $reason, User $actor): InventoryTransaction`**
  - **Use:** Records `RETURN_UNUSED` (restores `on_hand_qty`) or `RETURN_DEFECTIVE` (records defective return without re-entering sellable stock), capped at net issued quantity for that JO/part.
- **`releaseReservationsForJobOrder(JobOrder $jobOrder, User $actor): void`**
  - **Use:** Releases unissued reserved quantities back to `available_qty` (called automatically on JO cancellation).
- **`receivePurchaseOrder(PurchaseOrder $po, array $receivedByPoItemId, ?string $supplierInvoiceRef, ?string $notes, User $actor): GoodsReceipt`**
  - **Use:** Receives full or partial PO quantities inside a transaction, increments `parts.on_hand_qty`, updates `cost_price`, logs `PURCHASE_RECEIPT` ledger rows, and updates PO status (`partially_received` / `received`).
- **`adjustStock(Part $part, int $qtyDelta, string $reason, User $approver): InventoryTransaction`**
  - **Use:** Manager/Admin manual adjustment (`+/-`), preventing `on_hand_qty` from falling below `0` or `reserved_qty`.
- **`netIssuedForJobOrder(int $jobOrderId): int` / `netIssuedForJobOrderPart(int $jobOrderId, int $partId): int`**
  - **Use:** Returns net units physically issued minus unused returns.

---

### 1.5 [BillingService.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/app/Services/BillingService.php) & [TaxCalculator.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/app/Services/TaxCalculator.php)
Handles authorized billing, tax calculation, idempotent payments, and immutable adjustments.

- **`TaxCalculator::calculate(iterable $lines, TaxMode $taxMode, float $taxRate, float $headerDiscount = 0.0): array`**
  - **Use:** Computes `subtotal`, `discount_amount`, `tax_amount`, and `grand_total` formatted as `2`-decimal strings across `TaxMode::Inclusive`, `TaxMode::Exclusive`, and `TaxMode::None`.
- **`BillingService::postInvoiceForJobOrder(JobOrder $jobOrder, float $headerDiscount, ?string $dueDate, User $actor): Invoice`**
  - **Use:** Bills only unbilled authorized `JobOrderItem` rows (preventing double-billing via unique `invoice_items.job_order_item_id`), snapshots totals using `ShopSetting`, and creates a posted invoice.
- **`BillingService::recordPayment(Invoice $invoice, float $amount, PaymentMethod $method, string $paymentType, string $idempotencyKey, ?string $referenceNumber, ?string $notes, User $actor): Payment`**
  - **Use:** Locks invoice, returns existing payment if `$idempotencyKey` already exists (preventing double-charge on form retry), rejects overpayments, creates an immutable `Payment` (`deposit` or `payment`), and updates invoice status (`PartiallyPaid` / `Paid`). When `Paid` and JO is `Completed` + QA passed, moves JO to `ReadyForRelease`.
- **`BillingService::adjustPayment(Payment $payment, PaymentAdjustmentType $type, float $amount, string $reason, User $approver): PaymentAdjustment`**
  - **Use:** Creates a `void`, `reversal`, or `refund` record up to `$payment->refundableRemaining()` without mutating the original `payments` row, then recalculates invoice status/balance.
- **`BillingService::voidInvoice(Invoice $invoice, string $reason, User $approver): Invoice`**
  - **Use:** Voids an invoice only if `netPaid() <= 0`.

---

### 1.6 System Helper Services
- **[AuditLogger.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/app/Services/AuditLogger.php)** — `log(string $action, ?Model $auditable = null, ?array $oldValues = null, ?array $newValues = null, ?User $actor = null): AuditLog`
  - **Use:** Appends an immutable record to `audit_logs` with actor, IP, user-agent, and before/after JSON snapshots.
- **[InAppNotifier.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/app/Services/InAppNotifier.php)** — `notifyRoles(array $roles, string $title, string $message, string $category = 'info', ?string $url = null)` / `notifyUser(User $user, ...)`
  - **Use:** Sends database notifications (`StaffAlertNotification`) to active staff users shown in `<livewire:notification-bell />`.
- **[SequenceGenerator.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/app/Services/SequenceGenerator.php)** — `next(string $table, string $column, string $prefix, bool $includeYear = true): string`
  - **Use:** Generates formatted sequential identifiers like `QT-2026-0001`, `JO-2026-0001`, `CUST-0001`.

---

## 2. Authorization: Policies, Gates & Middleware

- **Middleware:** [EnsureActiveStaff.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/app/Http/Middleware/EnsureActiveStaff.php) (`active.staff` alias in `bootstrap/app.php`) — logs out and redirects any authenticated user whose `is_active` flag was disabled.
- **Policies:**
  - [JobOrderPolicy.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/app/Policies/JobOrderPolicy.php): `viewAny`, `view`, `create`, `assignMechanic`, `addRepairUpdate`, `transitionStatus`, `performQa`, `release`, `cancel`. Enforces record-level isolation (`isAssignedToUser`) for Mechanics and blocks self-QA without Manager override.
  - [InvoicePolicy.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/app/Policies/InvoicePolicy.php): `viewAny`, `view`, `create`, `recordPayment`, `adjustPayment` (Admin/Manager only), `voidInvoice` (Admin/Manager only).
- **Gates ([AppServiceProvider.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/app/Providers/AppServiceProvider.php)):**
  - `manage-system`, `view-settings`, `view-audit-logs`, `manage-employees`, `manage-customers`, `manage-suppliers`, `manage-catalog`, `manage-appointments`, `manage-quotations`, `manage-inventory`, `approve-stock-adjustments`, `manage-invoices`, `approve-payment-adjustments`, `credit-override`, `view-financial-reports`, `manage-expenses`.
  - **Usage in Controllers:** `Gate::authorize('manage-inventory');` or `$this->authorize('recordPayment', $invoice);`
  - **Usage in Blade:** `@can('approve-stock-adjustments') ... @endcan` (visual only; always enforced on server).

---

## 3. Enums & Key Model Helpers

| Class | Key Methods / Properties | Purpose |
| :--- | :--- | :--- |
| [UserRole.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/app/Enums/UserRole.php) | `label()` | Human-readable label for the 6 staff roles (`$user->hasRole(UserRole::Admin)`) |
| [JobOrderStatus.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/app/Enums/JobOrderStatus.php) | `label()`, `badgeClasses()`, `allowedTransitions()`, `canTransitionTo()` | Controls valid workflow jumps and Tailwind pill colors |
| [AppointmentStatus.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/app/Enums/AppointmentStatus.php) | `label()`, `blocksBay()` | Determines whether status blocks overlapping bay slots (`Scheduled`, `Confirmed`) |
| [QuotationStatus.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/app/Enums/QuotationStatus.php) | `label()`, `isEditable()` | Returns `true` only for `Draft` |
| [ShopSetting.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/app/Models/ShopSetting.php) | `ShopSetting::current()`, `formatMoney($amount)` | Loads active shop currency/tax/timezone settings and formats currency cleanly |
| [Part.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/app/Models/Part.php) | `$part->available_qty`, `isLowStock()` | Computes `max(0, on_hand_qty - reserved_qty)` and checks `<= reorder_level` |
| [Invoice.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/app/Models/Invoice.php) | `netPaid()`, `balanceDue()` | Computes `payments - adjustments` and remaining balance (`0` if `Voided`) |
| [Payment.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/app/Models/Payment.php) | `adjustedAmount()`, `refundableRemaining()` | Prevents over-refunding/voiding beyond original payment amount |
| [JobOrder.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/app/Models/JobOrder.php) | `isAssignedToUser()`, `hasActivePerformingUser()`, `hasPassedQa()` | Enforces mechanic scope, QA separation of duties, and release eligibility |

---

## 4. UI & Livewire Components

| Component | File | How to Use |
| :--- | :--- | :--- |
| **Authenticated Workshop Shell** | [app.blade.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/resources/views/components/layouts/app.blade.php) | Wrap authenticated Blade views in `<x-layouts.app title="Page Title">...</x-layouts.app>`. Provides responsive Black/White/Yellow sidebar, role-filtered nav, flash messages, validation summary, and topbar. |
| **Guest Auth Shell** | [guest.blade.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/resources/views/components/layouts/guest.blade.php) | Wrap unauthenticated views in `<x-layouts.guest title="Staff Sign In">...</x-layouts.guest>`. |
| **In-App Staff Alerts Bell** | [NotificationBell.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/app/Livewire/NotificationBell.php) & [notification-bell.blade.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/resources/views/livewire/notification-bell.blade.php) | Embedded via `<livewire:notification-bell />` in `app.blade.php`. Actions: `toggle()`, `markAsRead($id)`, `markAllRead()`. |

---

## 5. HTTP Controllers (`app/app/Http/Controllers/`)

All routes are defined in [web.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/routes/web.php):

- [AuthController.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/app/Http/Controllers/AuthController.php): `showLogin()`, `login()` (rate-limited 5/min, active check, session regeneration), `logout()`.
- [DashboardController.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/app/Http/Controllers/DashboardController.php): `__invoke()` — loads role-scoped KPIs, today's appointments, low-stock alerts, and recent Job Orders.
- [CustomerController.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/app/Http/Controllers/CustomerController.php) & [VehicleController.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/app/Http/Controllers/VehicleController.php): Customer search/CRUD, vehicle registration, and vehicle service history.
- [SupplierController.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/app/Http/Controllers/SupplierController.php), [CatalogController.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/app/Http/Controllers/CatalogController.php), [EmployeeController.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/app/Http/Controllers/EmployeeController.php): Manage suppliers, service categories/services/bays, and staff accounts/active toggles.
- [AppointmentController.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/app/Http/Controllers/AppointmentController.php) & [InspectionController.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/app/Http/Controllers/InspectionController.php): Book bay appointments, record intake + private photos (`showPhoto` serves private disk images only to authorized staff), and record diagnoses.
- [QuotationController.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/app/Http/Controllers/QuotationController.php): Create/present quotations and record partial/full customer approval (`recordApproval`).
- [JobOrderController.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/app/Http/Controllers/JobOrderController.php): Filter/view JOs, assign/unassign mechanics, trigger workflow transitions, post repair updates, record QA, and release vehicles.
- [InventoryController.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/app/Http/Controllers/InventoryController.php): Parts catalog & ledger, Manager stock adjustments, issue/return parts on JOs, and Purchase Order creation & Goods Receipts.
- [FinancialController.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/app/Http/Controllers/FinancialController.php): Post invoices from JOs, record idempotent payments, Manager payment adjustments/voids, shop expenses, and date-filtered reports.
- [SystemController.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/app/Http/Controllers/SystemController.php): Filterable `auditLogs` viewer and `editSettings` / `updateSettings` for shop configuration.
