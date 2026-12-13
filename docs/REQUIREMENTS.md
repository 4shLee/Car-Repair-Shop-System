# Software Requirements Specification — Car Repair Shop Management System (CRSMS)

## 1. Status and Scope
- **Version:** 1.0 (Baseline Specification)
- **Status:** Implemented for v1 in `app/` on Laravel 13 (`v13.46.0`, PHP `8.3.37`) per [ADR-0001](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/docs/decisions/0001-laravel-13-modular-monolith.md).
- **Target Footprint (v1):** Single-branch automotive repair shop, **internal staff application only** (no self-service customer portal/login in v1).
- **In-Scope Modules:**
  1. **Management:** Customers, vehicles, employees, suppliers, shop bays, service catalog.
  2. **Service and Repair:** Appointments (with bay/time-slot capacity checks), vehicle intake, inspections, diagnoses, quotations (versioned, partial-item approval), job orders (controlled state machine), mechanic assignments, repair progress updates, supplementary quotations, quality inspection (QA), vehicle release, service history.
  3. **Inventory & Purchasing:** Parts catalog, On-Hand / Reserved / Available stock tracking, append-only stock ledger, purchase orders, goods receipts, part reservations, issues, returns, stock adjustments, low-stock alerts.
  4. **Financial:** Invoices, deposits, full/partial payments, configurable tax (inclusive or exclusive), discounts, immutable payment ledger, voids/reversals/refunds, shop expenses, financial reports.
  5. **System Management:** Authentication, 6-role RBAC (native Laravel Policies/Gates), database-backed audit logs, in-app staff alerts, shop settings, backup/recovery support.
- **Out of Scope for v1 (Deferred to v2+):**
  - Customer-facing login portal and online self-booking.
  - External Email/SMS customer notifications (only in-app staff alerts in v1).
  - Multi-factor authentication (MFA).
  - Multi-branch inventory transfers and consolidated multi-branch reporting.
  - External accounting software sync or online payment gateway integration.

---

## 2. Glossary

| Term | Definition |
| :--- | :--- |
| **Quotation** | Versioned cost estimate of labor and parts presented to a customer. Not a binding job order or posted invoice. |
| **Supplementary Quotation** | A new quotation version linked to an active Job Order when mid-repair inspection reveals additional needed work. |
| **Job Order (JO)** | Authorized repair work record created strictly from customer-approved quotation items. |
| **On-Hand Stock** | Physical quantity of a part currently in the shop warehouse. |
| **Reserved Stock** | Quantity allocated to approved Job Orders that has not yet been physically issued. |
| **Available Stock** | `On-Hand - Reserved`. Maximum quantity free to be reserved by new approved Job Orders. |
| **Stock Issue** | Physical release of parts from inventory to an active Job Order; deducts `On-Hand` (and releases corresponding `Reserved` quantity) via an append-only ledger entry. |
| **Posted Payment** | An immutable financial payment record tied to an invoice. Errors are corrected only via authorized void, reversal, or refund entries. |
| **Credit/Terms Override** | Explicit Manager approval allowing vehicle release when an invoice has an unpaid balance. |

---

## 3. Actors and Permissions Summary (RBAC Matrix)

Six distinct staff roles are enforced server-side via Laravel Policies and Gates:

| Capability / Module | Admin | Manager | Service Advisor | Mechanic | Cashier | Inventory Staff |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: |
| Users, Roles, Shop Settings, Backups | Full | View Settings | — | — | — | — |
| Audit Logs & System Alerts | Full | View | Own Alerts | Own Alerts | Own Alerts | Own Alerts |
| Customers & Vehicles | Full | Full | Create / Read / Update | Read (Assigned JOs) | Read (Billing) | — |
| Suppliers | Full | Full | — | — | — | Read / Create / Update |
| Service Catalog & Bays | Full | Full | Read | Read | Read | — |
| Appointments & Intake | Full | Full | Create / Read / Update / Cancel | Read (Assigned) | — | — |
| Inspection & Diagnosis | Full | Full | Read / Record Intake | Create / Update (Assigned) | — | — |
| Quotations & Customer Approval | Full | Full | Create / Revise / Record Approval | Read (Assigned) | Read | — |
| Job Orders (Create & Assign) | Full | Full | Create from Approval / Assign | Read (Assigned) | Read | Read (For Issue) |
| Job Order Work Updates & Complete | Full | Full | Read | Update Assigned / Submit QA | — | — |
| Quality Inspection (Pass / Rework) | Full | Full | Perform QA (if authorized) / Read | — (Cannot self-QA own work) | — | — |
| Parts Catalog, POs, Goods Receipts | Full | Full | Read Stock Availability | Request Parts | — | Full |
| Issue / Return Parts & Stock Adjust | Full | Approve Adjustments | — | Request / Return Unused | — | Issue / Return / Adjust |
| Invoices & Discounts | Full | Full / High Discounts | Draft / View | — | Create / Post / View | — |
| Record Payments | Full | Full | Deposit (if permitted) / View | — | Record Full / Partial | — |
| Void / Reverse / Refund Payment | Full | Approve & Post | — | — | Request / Post (with Manager approval) | — |
| Vehicle Release | Full | Full + Credit Override | Release (when Paid / Override) | — | Confirm Payment Clearance | — |
| Expenses & Financial Reports | Full | Full | — | — | Record Expenses / Daily Summary | Inventory Valuation |

> **Separation of Duties Rule:** A mechanic who performed work on a Job Order must not pass Quality Inspection on that same Job Order unless explicitly overridden by a Manager/Admin in small-shop staffing emergencies (logged in `audit_logs`).

---

## 4. Functional Requirements

### 4.1 Management Module (`FR-MGT`)
- **FR-MGT-001 (Customer Management):** [Must] Staff (Admin, Manager, Service Advisor) can create, search, and update customer profiles (name, phone, email, address, notes) with duplicate phone/email warnings.
- **FR-MGT-002 (Vehicle Management):** [Must] Staff can register multiple vehicles per customer (plate number [unique when active], VIN/chassis, make, model, year, engine/fuel type, color, current odometer) and view full service history.
- **FR-MGT-003 (Employee & Mechanic Profiles):** [Must] Admin/Manager can manage employee records linked to user accounts, including job title, specialization, and active/inactive status.
- **FR-MGT-004 (Supplier Management):** [Must] Admin, Manager, and Inventory Staff can manage supplier records centrally (company name, contact, phone, email, payment terms, active status).
- **FR-MGT-005 (Service Catalog & Bays):** [Must] Admin/Manager can manage standard services (code, name, category, default labor rate/hours, active status) and physical workshop bays used for scheduling capacity.

### 4.2 Service and Repair Module (`FR-SVC`)
- **FR-SVC-001 (Appointment Scheduling & Bay Conflict Check):** [Must] Service Advisor can book appointments linking customer, vehicle, bay, time slot, and concern. The system shall reject overlapping active bookings on the same bay.
- **FR-SVC-002 (Vehicle Intake):** [Must] Service Advisor can record walk-in or appointment intake capturing odometer reading, fuel level, customer concern, visible condition checklist, valuables disclaimer, and intake photos (validated type/size).
- **FR-SVC-003 (Inspection & Diagnosis):** [Must] Assigned Mechanic or Service Advisor can record structured inspection findings, diagnostic notes, and recommended labor/parts items.
- **FR-SVC-004 (Versioned Quotations):** [Must] Service Advisor can create a Quotation (`v1`, `v2`, ...) with snapshot labor/part descriptions, quantities, unit prices, discounts, tax preview, validity date, and exclusions.
- **FR-SVC-005 (Staff-Recorded Customer Approval):** [Must] Service Advisor can record customer approval or decline per quotation line item (partial selection allowed), capturing approval method (`In-Person`, `Phone`, `Messaging/Email`), approving contact name, timestamp, and notes. Approved quotations become immutable snapshots.
- **FR-SVC-006 (Job Order Creation from Approved Scope):** [Must] System generates a Job Order containing **only** approved quotation items, linked to the exact customer and vehicle. Unapproved or declined items must never be copied into active JO work lines.
- **FR-SVC-007 (Mechanic Assignment):** [Must] Service Advisor or Manager can assign/reassign one or more active mechanics to a Job Order and view current active workload per mechanic.
- **FR-SVC-008 (Controlled Job Order State Machine):** [Must] Job Orders transition only through permitted states with role checks, preconditions, and audit timestamps (`Draft`, `Awaiting Approval`, `Approved/Ready`, `Waiting for Parts`, `In Progress`, `On Hold`, `For Quality Inspection`, `Rework Required`, `Completed`, `Ready for Release`, `Released`, `Cancelled`).
- **FR-SVC-009 (Mid-Repair Supplementary Quotation):** [Must] When a mechanic logs additional needed repairs mid-job, the Service Advisor creates a supplementary quotation version linked to the JO. Extra work cannot begin or be invoiced until customer approval is recorded.
- **FR-SVC-010 (Quality Inspection Gate):** [Must] Completed mechanic work moves to `For Quality Inspection`. QA reviewer records checklist pass/fail and notes. Failed QA moves the JO to `Rework Required` and alerts the assigned mechanic.
- **FR-SVC-011 (Vehicle Release Gate):** [Must] A JO can move to `Released` only when QA is passed AND the invoice is fully paid OR has a Manager-approved Credit/Terms Override. Release captures recipient name, ID/relation note, timestamp, and handover notes.

### 4.3 Inventory & Purchasing Module (`FR-INV`)
- **FR-INV-001 (Parts Catalog):** [Must] Inventory Staff/Manager can manage parts (SKU [unique], name, category, unit of measure, cost price, selling price, reorder level, storage bin, compatible notes).
- **FR-INV-002 (On-Hand, Reserved & Available Tracking):** [Must] On JO approval (or part addition from an approved supplementary quote), required quantities are reserved (`Reserved` increases, `Available` decreases) without deducting `On-Hand`. If `Available < required`, JO status reflects `Waiting for Parts` / shortage alert.
- **FR-INV-003 (Atomic Part Issue & Append-Only Ledger):** [Must] Inventory Staff issues parts against a specific Job Order inside a database transaction with row locking (`FOR UPDATE`). Issuing deducts `On-Hand` (and releases matching `Reserved`) and inserts an immutable `inventory_transactions` ledger row (`actor`, `timestamp`, `part_id`, `job_order_id`, `type`, `qty`, `reason`). Stock must never become negative.
- **FR-INV-004 (Unused & Defective Returns):** [Must] Unused or defective parts from a JO are returned via new ledger transactions (`RETURN_UNUSED`, `RETURN_DEFECTIVE`), restoring `On-Hand` only for usable stock. Job cancellation after parts issue requires returning unused issued parts before cancellation completes.
- **FR-INV-005 (Purchase Orders & Goods Receipts):** [Must] Inventory Staff can create POs to Suppliers, receive full or partial deliveries via Goods Receipts (updating `On-Hand` via `PURCHASE_RECEIPT` ledger rows), and flag low-stock parts via in-app alerts.
- **FR-INV-006 (Stock Adjustments):** [Must] Manual stock adjustments require a documented reason and Manager/Admin approval, recorded in the stock ledger and audit log.

### 4.4 Financial Module (`FR-FIN`)
- **FR-FIN-001 (Invoice Generation from Authorized Work):** [Must] Cashier/Manager creates an invoice strictly from authorized JO items (snapshot prices/quantities), applying shop-configured tax mode (inclusive or exclusive) and authorized discounts.
- **FR-FIN-002 (Deposits & Partial Payments):** [Must] Cashier can record customer deposits and multiple partial payments (`Cash`, `Card`, `Bank Transfer`, `E-Wallet`), preventing duplicate submissions via idempotency keys.
- **FR-FIN-003 (Immutable Payment Events & Voids/Refunds):** [Must] Posted payments cannot be edited or deleted. Corrections require an authorized void, reversal, or refund record referencing the original payment, with reason and Manager/Admin approval.
- **FR-FIN-004 (Derived Balance & Status):** [Must] Invoice outstanding balance is derived deterministically from `posted_total - valid_payments + refunds/reversals`. Invoice status (`Draft`, `Posted/Unpaid`, `Partially Paid`, `Paid`, `Voided`) updates inside the payment transaction.
- **FR-FIN-005 (Expenses & Financial Reports):** [Should] Cashier/Manager can log shop expenses and generate date-filtered sales, collections, receivables (credit releases), and expense summaries.

### 4.5 System Management Module (`FR-SYS`)
- **FR-SYS-001 (Authentication & Session Security):** [Must] Staff authenticate with hashed credentials, rate-limited login, session regeneration on login, and server-side RBAC on every route/action.
- **FR-SYS-002 (Database Audit Logging):** [Must] All security-sensitive and business-critical mutations (approvals, state transitions, stock adjustments, invoice posts, payments, voids/refunds, credit overrides, role changes) record immutable `audit_logs` (actor, action, entity, before/after snapshot, IP/timestamp).
- **FR-SYS-003 (In-App Staff Alerts):** [Must] System generates actionable in-app notifications for low stock, parts shortages on approved JOs, supplementary quote requests, JOs awaiting QA, and QA rework required.
- **FR-SYS-004 (Shop Settings & Backup Procedures):** [Must] Admin configures shop currency, timezone, tax rate/mode (inclusive/exclusive), invoice/JO numbering prefixes, and operating hours/bays.

---

## 5. Non-Functional Requirements (`NFR`)

| ID | Category | Measurable Target |
| :--- | :--- | :--- |
| **NFR-SEC-001** | Security | Align controls with **OWASP ASVS Level 2** baseline; 100% of state-changing endpoints protected by CSRF, Form Request validation, and Policy/Gate authorization (including record-level IDOR checks). |
| **NFR-INT-001** | Data Integrity | 100% of inventory issues/receipts/adjustments and invoice/payment postings executed inside ACID database transactions; monetary fields stored exclusively as `DECIMAL(12,2)` (never `FLOAT`/`DOUBLE`). |
| **NFR-CON-001** | Concurrency | Concurrent stock issue requests for the same part serialize cleanly via row locking (`lockForUpdate()`); zero negative stock states under parallel requests. |
| **NFR-PER-001** | Performance | Standard list/detail screens render within `< 500 ms` server response time under typical single-shop dataset (`10,000` JOs, `5,000` parts) with zero N+1 query regressions. |
| **NFR-ACC-001** | Accessibility & UX | WCAG 2.1 AA contrast and keyboard navigation on all core staff screens; responsive layout from desktop (`1280px+`) down to workshop tablet (`768px`). |
| **NFR-REL-001** | Recoverability | Daily automated MySQL + uploaded media backup procedure documented and verified via non-production restore drill before go-live; RPO ≤ 24h, RTO ≤ 4h. |
| **NFR-AUD-001** | Auditability | Financial, inventory, and approval history retained indefinitely (no hard deletes on posted records). |

---

## 6. Key Business Rules Summary

- **BR-01:** A quotation is an estimate only; no inventory is deducted and no invoice is posted until approved and converted to a Job Order.
- **BR-02:** Only approved quotation line items enter a Job Order; mid-repair additions require a supplementary quotation approval.
- **BR-03:** Parts are reserved upon JO approval (`Reserved`), deducted from `On-Hand` only on physical issue (`Issued`), and never allowed to go negative.
- **BR-04:** Posted payments are immutable; corrections occur only via Manager-approved void, reversal, or refund entries.
- **BR-05:** Vehicle release requires both a `Passed` QA record and either `Paid` invoice status or a Manager-logged Credit/Terms Override.
- **BR-06:** Server-side Policies govern every action; UI hiding is strictly cosmetic convenience.

---

## 7. Acceptance Criteria (Given / When / Then Samples)

### AC-01: Partial Quotation Approval & Job Order Scope
- **Given** a quotation `Q-1001` has 3 line items (Brake Pad Replacement, Oil Change, Cabin Filter),
- **When** the Service Advisor records customer phone approval for Brake Pad Replacement and Oil Change while marking Cabin Filter as declined,
- **Then** `Q-1001` is locked with approval metadata (method, contact, actor, timestamp), and the created Job Order contains only Brake Pad Replacement and Oil Change.

### AC-02: Concurrent Stock Issue & Insufficient Stock Rejection
- **Given** part `P-204` has `On-Hand = 1`, `Reserved = 1`, and `Available = 0`, and two staff members simultaneously submit requests to issue `1` unit each for two different Job Orders,
- **When** both requests execute inside database transactions with `lockForUpdate()`,
- **Then** the first transaction succeeds (`On-Hand = 0`, 1 ledger row written), the second transaction is rejected with an insufficient stock validation error, `On-Hand` remains `0`, and no partial ledger row is committed.

### AC-03: Job Order Cancellation After Part Issue
- **Given** Job Order `JO-500` has 2 units of part `P-101` physically issued and not yet returned,
- **When** a Service Advisor attempts to cancel `JO-500`,
- **Then** the system blocks cancellation until Inventory Staff records a `RETURN_UNUSED` (or authorized `RETURN_DEFECTIVE` / write-off) transaction for the issued parts, after which `JO-500` transitions to `Cancelled` with an audit log entry.

### AC-04: Quality Inspection & Release Gate
- **Given** Job Order `JO-501` has mechanic status `Completed`, an unreviewed QA step, and an unpaid invoice of `5,000.00`,
- **When** a Service Advisor attempts to mark `JO-501` as `Released`,
- **Then** the server rejects the request (HTTP 422/403) citing pending QA and unpaid balance. Only after QA records `Passed` AND either Cashier posts `5,000.00` payment or Manager records a Credit/Terms Override can `JO-501` become `Released`.

### AC-05: Duplicate Payment Submission & Immutable Void
- **Given** an unpaid invoice `INV-300` for `2,500.00` and a Cashier submits a `2,500.00` payment twice rapidly with the same idempotency key,
- **When** the backend processes both requests,
- **Then** only one payment record is created, `INV-300` balance becomes `0.00` (`Paid`), and a subsequent correction requires a Manager-approved Void/Refund record rather than editing/deleting the payment.

### AC-06: Record-Level Authorization (Mechanic Isolation)
- **Given** Mechanic A is assigned to `JO-601` and not assigned to `JO-602`,
- **When** Mechanic A sends a direct POST/PATCH request to add a repair update or complete `JO-602`,
- **Then** the server returns `403 Forbidden`, records no update, and logs the unauthorized attempt.

---

## 8. Open Local Statutory / Operational Confirmations (Before Production Go-Live)
While core software rules are locked, the shop owner must confirm these final configurable settings prior to go-live:
1. Local currency code/symbol (e.g., `PHP`, `USD`) and standard tax percentage (configured in `shop_settings`).
2. Standard shop warranty period wording printed on released invoices/job summaries.
3. Exact retention duration (years) for customer intake photos and historical records under local data privacy law.

---

## 9. Requirement Traceability Matrix (Summary)

| Requirement Group | Workflow Doc | Architecture / DB Entities | Verification Focus |
| :--- | :--- | :--- | :--- |
| `FR-MGT-*` | Intake & History | `customers`, `vehicles`, `employees`, `suppliers`, `services`, `bays` | CRUD, uniqueness, RBAC |
| `FR-SVC-*` | Main Repair Lifecycle | `appointments`, `inspections`, `diagnoses`, `quotations`, `job_orders`, `quality_inspections`, `vehicle_releases` | State machine, bay conflicts, QA gate |
| `FR-INV-*` | Inventory & Purchasing | `parts`, `inventory_reservations`, `inventory_transactions`, `purchase_orders`, `goods_receipts` | Row locking, non-negative stock, returns |
| `FR-FIN-*` | Billing & Collections | `invoices`, `invoice_items`, `payments`, `payment_adjustments`, `expenses` | `DECIMAL`, idempotency, void/refunds |
| `FR-SYS-*` | Security & Operations | `users`, `audit_logs`, `notifications`, `shop_settings` | Policies, ASVS L2, audit coverage |
