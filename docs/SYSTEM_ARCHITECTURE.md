# System Architecture — CRSMS

## 1. Architectural Direction
CRSMS is structured as a **Laravel 13 Modular Monolith** (`v13.46.0`) running on **PHP 8.3.37+** (XAMPP) and **MySQL 8 / MariaDB** (plus SQLite local preview), using server-rendered **Blade + Livewire 4 + Tailwind CSS 4 (Vite)** for the internal staff UI and **Pest 4** for automated testing, scaffolded in `app/`.

Microservices and separate REST API layers are explicitly avoided in v1 because CRSMS is a single-branch internal staff application where transactional ACID consistency across Job Orders, Inventory, and Financials is the primary architectural requirement.

---

## 2. Layered Structure & Module Boundaries

### 2.1 Application Layers (Per Module or Shared Namespace)
1. **Presentation Layer:** Blade layouts/partials and Livewire components (form handling, table filtering, modal confirmations, loading/disabled states).
2. **HTTP Layer:** Web routes, middleware (`auth`, role/ability gates), thin Controllers, and Form Request validation classes.
3. **Application / Use-Case Layer:** Explicit Action/Service classes (`ApproveQuotationAction`, `IssuePartToJobOrderAction`, `PostInvoiceAction`, `RecordPaymentAction`, `ReleaseVehicleAction`) owning DB transactions, state-machine guards, and authorization assertions.
4. **Domain Layer:** Enums & state transition maps (`JobOrderStatus`, `QuotationStatus`, `InvoiceStatus`, `StockMovementType`), tax/balance calculators, and domain exceptions.
5. **Persistence & Infrastructure Layer:** Eloquent Models, Query Objects/Scopes, Migrations, Database Audit Logger, and In-App Notification dispatcher.

### 2.2 Component & Module Dependency Diagram

```mermaid
flowchart TD
    UI["Presentation (Blade / Livewire / Tailwind)"] --> HTTP["HTTP Layer (Routes / Controllers / Form Requests / Policies)"]
    HTTP --> APP["Application Services & Actions (Transactional Use Cases)"]

    subgraph MOD["CRSMS Modular Monolith"]
        MGT["Management Module (Customers, Vehicles, Employees, Suppliers, Bays)"]
        SVC["Service & Repair Module (Appointments, Intake, Quotes, Job Orders, QA, Release)"]
        INV["Inventory Module (Parts, Reservations, Stock Ledger, POs, Receipts)"]
        FIN["Financial Module (Invoices, Payments, Voids/Refunds, Expenses)"]
        SYS["System Module (Users, 6-Role RBAC, Audit Logs, In-App Alerts, Settings)"]
    end

    APP --> SVC
    APP --> INV
    APP --> FIN
    SVC -->|"Read Customer/Vehicle/Bay"| MGT
    SVC -->|"Reserve / Check Parts"| INV
    INV -->|"Read Supplier"| MGT
    FIN -->|"Bill Authorized JO Lines"| SVC
    SVC -->|"Audit & Alerts"| SYS
    INV -->|"Audit & Low-Stock Alerts"| SYS
    FIN -->|"Audit & Overrides"| SYS
    MOD --> DB[("MySQL 8 (ACID Transactions & Row Locks)")]
```

### 2.3 Module Data Ownership

| Module | Owned Tables / Entities | Cross-Module Interaction Rules |
| :--- | :--- | :--- |
| **Management** | `customers`, `vehicles`, `employees`, `suppliers`, `service_categories`, `services`, `bays` | Central source of truth. Suppliers live here and are referenced by Inventory/Purchasing without duplication. |
| **Service & Repair** | `appointments`, `inspections`, `diagnoses`, `quotations`, `quotation_items`, `job_orders`, `job_order_items`, `mechanic_assignments`, `repair_updates`, `quality_inspections`, `vehicle_releases` | Calls `Inventory` reservation service on approval; exposes authorized JO lines to `Financial`. |
| **Inventory & Purchasing** | `parts`, `inventory_reservations`, `inventory_transactions`, `purchase_orders`, `purchase_order_items`, `goods_receipts`, `goods_receipt_items` | Owns all stock mutations. Never modified directly by Service or Financial controllers. |
| **Financial** | `invoices`, `invoice_items`, `payments`, `payment_adjustments`, `expenses` | Reads authorized JO scope; owns all billing, balance calculation, and payment/refund events. |
| **System Management** | `users`, `audit_logs`, `notifications`, `shop_settings` | Cross-cutting auth, native Laravel Policies/Gates, audit trail, and in-app notification delivery. |

---

## 3. Key Data Flows

### 3.1 Quotation Approval → Job Order → Part Reservation
1. Service Advisor records line-level approval on `Quotation` (`ApproveQuotationAction`).
2. Inside one DB transaction:
   - Quotation status becomes `Approved` or `PartiallyApproved` with approval metadata; quotation lines are locked.
   - `JobOrder` is created containing only approved items.
   - For each required part, `InventoryReservationService` locks the `parts` row (`FOR UPDATE`), reserves up to `available_qty`, and marks the JO `Approved/Ready` or `Waiting for Parts` if short.
   - `AuditLog` records the approval and JO creation; if short, an in-app alert notifies Inventory Staff.

### 3.2 Physical Part Issue (Concurrency-Safe)
1. Inventory Staff submits `IssuePartToJobOrderAction` for a JO and part quantity.
2. Inside a DB transaction:
   - Lock `parts` row (`SELECT ... FOR UPDATE`).
   - Verify `on_hand_qty >= issue_qty` (and reconcile against active reservation).
   - Decrement `on_hand_qty` (and `reserved_qty` if reserved), insert immutable `inventory_transactions` (`ISSUE_TO_JO`), and write `audit_logs`.
   - If insufficient stock, throw domain exception and roll back cleanly.

### 3.3 QA → Invoice → Payment → Vehicle Release
1. Mechanic submits work `For Quality Inspection` → QA Reviewer records `Passed` → JO moves to `Completed`.
2. Cashier runs `PostInvoiceAction` from authorized JO lines using shop tax mode (`inclusive`/`exclusive`).
3. Cashier runs `RecordPaymentAction` with a client-generated `idempotency_key` inside a DB transaction; derived balance updates invoice status to `Paid` or `PartiallyPaid`.
4. When `Paid` (or Manager records an explicit `CreditOverride`), `ReleaseVehicleAction` captures recipient/handover details and transitions JO to `Released`.

---

## 4. Deployment Topology & Known Constraints
- **Target Production Topology:** Single-region Linux server (Nginx + PHP-FPM 8.2/8.3+ + MySQL 8 + local/off-server encrypted backups + queue/scheduler supervisor if async alerts/cleanup are added).
- **Local Development Environment (Observed 2026-12-13):** Workstation runs `PHP 8.3.37` (XAMPP), `Node v24.15.0`, `npm.cmd 11.12.1`, and `Git 2.55.0`. Per [ADR-0001](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/docs/decisions/0001-laravel-13-modular-monolith.md), v1 runs **Laravel 13 (`v13.46.0`)** on PHP 8.3.37+.
- **v1 Non-External Integration Boundary:** No external payment gateway, SMS/email provider, or REST API clients are integrated in v1; all notifications use Laravel's database notification channel.

---

## 5. Architecture Decision Records (ADRs)
- [ADR-0001: Laravel 13 Modular Monolith on XAMPP PHP 8.3+ Baseline](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/docs/decisions/0001-laravel-13-modular-monolith.md)
- [ADR-0002: Immutable Inventory Ledger & Financial Event Architecture](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/docs/decisions/0002-immutable-inventory-and-financial-ledgers.md)
- [ADR-0003: v1 Internal Staff Boundary, 6-Role RBAC, and Deferred v2 Features](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/docs/decisions/0003-v1-internal-staff-scope-and-auth.md)
