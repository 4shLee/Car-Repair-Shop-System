# Business Workflows & State Machines — CRSMS

## 1. End-to-End 16-Step Repair Lifecycle

| Step | Stage | Primary Actor(s) | Key Inputs / Preconditions | Recorded Output & Side Effects |
| :---: | :--- | :--- | :--- | :--- |
| 1 | **Customer Registration** | Service Advisor | Customer name, phone | `customers` record; duplicate phone/email check |
| 2 | **Vehicle Registration** | Service Advisor | Customer ID, plate number, make/model/year | `vehicles` record linked to customer |
| 3 | **Appointment / Walk-in** | Service Advisor | Customer, vehicle, bay, slot, concern | `appointments` record (`Scheduled`/`Checked In`); rejects overlapping bay slot |
| 4 | **Vehicle Intake** | Service Advisor | Vehicle present | `inspections` intake entry: mileage, fuel, condition, valuables policy, photos |
| 5 | **Inspection & Diagnosis** | Mechanic / Advisor | Intake complete | `diagnoses` findings & recommended labor/parts |
| 6 | **Quotation Preparation** | Service Advisor | Diagnosis or customer request | Versioned `quotations` (`v1`) with snapshot prices, tax preview, validity date |
| 7 | **Customer Approval** | Service Advisor | Quotation in `Sent/Presented` | Line-level `Approved`/`Declined`, method, contact, timestamp; locks version |
| 8 | **Job Order Creation** | Service Advisor | ≥1 approved quotation item | `job_orders` created with approved items only; reserves required parts (`Reserved`) |
| 9 | **Mechanic Assignment** | Service Advisor / Manager | Job Order `Approved/Ready` | `mechanic_assignments` created; checks active workload |
| 10 | **Parts Issue / Consumption** | Inventory Staff | JO active; stock available | Atomic `inventory_transactions` (`ISSUE_TO_JO`), decrements `On-Hand` & `Reserved` |
| 11 | **Repair Progress & Additions** | Mechanic | JO `In Progress` | `repair_updates`; any extra work triggers supplementary quotation (`v2+`) |
| 12 | **Quality Inspection (QA)** | QA Reviewer (Advisor/Manager) | Mechanic marks work complete | `quality_inspections` (`Passed` or `Failed` → `Rework Required`) |
| 13 | **Invoice Preparation** | Cashier / Manager | Authorized JO items + QA/work status | `invoices` posted from authorized snapshot lines; tax & discounts applied |
| 14 | **Payment & Adjustments** | Cashier / Manager | Posted invoice | Immutable `payments` (deposits, partials); voids/refunds require Manager approval |
| 15 | **Release & Handover** | Service Advisor / Manager | QA `Passed` AND (`Paid` OR Manager Credit Override) | `vehicle_releases` record (recipient, timestamp, handover notes) → `Released` |
| 16 | **Service History Retained** | System | JO `Released` | Immutable repair, parts, and billing history on vehicle record |

---

## 2. Controlled State Machines

### 2.1 Job Order State Machine

```mermaid
stateDiagram-v2
    [*] --> Draft
    Draft --> AwaitingApproval: Submit for Approval
    AwaitingApproval --> ApprovedReady: Customer Approves & All Parts Available
    AwaitingApproval --> WaitingForParts: Customer Approves & Part Shortage
    AwaitingApproval --> Cancelled: Customer Declines All

    ApprovedReady --> WaitingForParts: Supplementary Quote Shortage
    ApprovedReady --> InProgress: Mechanic Starts Work
    ApprovedReady --> Cancelled: Cancel Before Work

    WaitingForParts --> ApprovedReady: Goods Received & Reserved
    WaitingForParts --> InProgress: Available Stock Issued
    WaitingForParts --> Cancelled: Cancel (Return Any Issued Parts)

    InProgress --> OnHold: Pause Work (Customer/Parts Hold)
    OnHold --> InProgress: Resume Work
    OnHold --> Cancelled: Cancel (Return Unused Issued Parts)

    InProgress --> ForQualityInspection: Mechanic Submits Completion
    ForQualityInspection --> ReworkRequired: QA Fails
    ReworkRequired --> InProgress: Mechanic Resumes Rework
    ForQualityInspection --> Completed: QA Passes

    Completed --> ReadyForRelease: Invoice Paid or Credit Override
    ReadyForRelease --> Released: Handover Recorded
    Released --> [*]
    Cancelled --> [*]
```

#### Job Order Transition Guard Rules

| Transition | Allowed Roles | Preconditions | Side Effects |
| :--- | :--- | :--- | :--- |
| `Draft → Awaiting Approval` | Service Advisor, Manager, Admin | Linked to customer, vehicle, ≥1 quoted item | Locks draft edit; awaits recorded approval |
| `Awaiting Approval → Approved/Ready` | Service Advisor, Manager, Admin | Customer approval recorded on ≥1 item; all required parts `Available ≥ qty` | Creates `inventory_reservations` |
| `Awaiting Approval → Waiting for Parts` | Service Advisor, Manager, Admin | Customer approval recorded; ≥1 part has `Available < qty` | Reserves available qty; alerts Inventory Staff |
| `Waiting for Parts → Approved/Ready` | Inventory Staff, Manager, Admin | Goods receipt fulfills remaining shortage | Reserves stock; notifies Advisor & Mechanic |
| `Approved/Ready → In Progress` | Mechanic (assigned), Advisor, Manager | ≥1 active mechanic assigned | Records `started_at` |
| `In Progress → On Hold` | Mechanic, Advisor, Manager | Hold reason required | Pauses active work timer; logs reason |
| `In Progress → For Quality Inspection` | Mechanic (assigned), Manager | All authorized JO tasks marked done; no pending unapproved mandatory safety blocker | Notifies QA Reviewer |
| `For Quality Inspection → Rework Required` | Service Advisor (QA), Manager, Admin | QA checklist recorded as `Failed` with defect notes; reviewer ≠ performing mechanic (unless Manager override) | Alerts assigned Mechanic |
| `For Quality Inspection → Completed` | Service Advisor (QA), Manager, Admin | QA checklist `Passed`; reviewer ≠ performing mechanic (unless Manager override) | Enables final invoicing / release check |
| `Completed → Ready for Release` | Cashier, Advisor, Manager, Admin | Invoice `Paid` OR Manager `Credit/Terms Override` logged | Notifies Advisor vehicle is cleared for handover |
| `Ready for Release → Released` | Service Advisor, Manager, Admin | Recipient name & handover notes recorded | Logs `vehicle_releases`, sets `released_at` |
| `* → Cancelled` (before `Released`) | Service Advisor, Manager, Admin | Cancellation reason provided; **zero unreturned issued parts** (`issued - returned == 0`) | Releases remaining `inventory_reservations`; writes `audit_logs` |

---

### 2.2 Appointment State Machine

```mermaid
stateDiagram-v2
    [*] --> Scheduled
    Scheduled --> Confirmed: Staff Confirms
    Scheduled --> CheckedIn: Vehicle Arrives
    Confirmed --> CheckedIn: Vehicle Arrives
    Scheduled --> NoShow: Grace Period Elapsed
    Confirmed --> NoShow: Grace Period Elapsed
    Scheduled --> Cancelled: Cancelled
    Confirmed --> Cancelled: Cancelled
    CheckedIn --> [*]
    NoShow --> [*]
    Cancelled --> [*]
```

- **Conflict Check:** `Scheduled` and `Confirmed` appointments block overlapping `[scheduled_start, scheduled_end]` intervals on the same `bay_id`. `Cancelled` and `NoShow` release the bay slot immediately.

---

### 2.3 Quotation State Machine

```mermaid
stateDiagram-v2
    [*] --> Draft
    Draft --> Presented: Finalize & Present
    Presented --> PartiallyApproved: Some Items Approved
    Presented --> Approved: All Items Approved
    Presented --> Rejected: All Items Declined
    Presented --> Expired: Validity Date Passed
    Draft --> Superseded: Newer Version Created
    Presented --> Superseded: Newer Version Created
```

- **Immutability:** Once a quotation moves out of `Draft`, line items cannot be edited in place; changes create a new `version + 1` and mark the prior unapproved version `Superseded`.
- **Supplementary Quotations:** Linked via `parent_quotation_id` and `job_order_id`. Only newly approved items append to the active Job Order and reserve parts.

---

### 2.4 Inventory & Purchasing Workflow

```mermaid
flowchart LR
    PO["Purchase Order (Draft -> Sent)"] --> GR["Goods Receipt (Partial/Full)"]
    GR -->|"Ledger: PURCHASE_RECEIPT (+OnHand)"| Stock["Part Stock (OnHand / Reserved / Available)"]
    JO["Job Order Approved"] -->|"Reserve (+Reserved, -Available)"| Stock
    Stock -->|"Ledger: ISSUE_TO_JO (-OnHand, -Reserved)"| Issued["Issued to Job Order"]
    Issued -->|"Ledger: RETURN_UNUSED (+OnHand)"| Stock
    Issued -->|"Ledger: RETURN_DEFECTIVE (Quarantine/Supplier)"| Defective["Defective Return Record"]
    Stock -->|"Manager-Approved Ledger: ADJUSTMENT (+/-OnHand)"| Stock
```

- **Stock Formula:** `available_qty = on_hand_qty - reserved_qty` (must satisfy `on_hand_qty >= 0` and `reserved_qty >= 0`).
- **Concurrency Rule:** Reservations and physical issues acquire a pessimistic row lock (`SELECT ... FOR UPDATE`) on the target `parts` row inside a DB transaction.

---

### 2.5 Financial Workflow (Invoices & Payments)

```mermaid
stateDiagram-v2
    [*] --> DraftInvoice
    DraftInvoice --> PostedUnpaid: Post Invoice (Balance > 0)
    DraftInvoice --> Paid: Post Invoice (Deposits >= Total)
    PostedUnpaid --> PartiallyPaid: Partial Payment Recorded
    PartiallyPaid --> PartiallyPaid: Additional Partial Payment
    PartiallyPaid --> Paid: Final Balance Paid
    PostedUnpaid --> Paid: Full Payment Recorded
    PostedUnpaid --> Voided: Manager Voids (Zero Net Payments)
    Paid --> PartiallyPaid: Manager Approves Refund/Reversal
```

- **Balance Rule:** `balance_due = grand_total - sum(posted_payments) + sum(voids_and_refunds)`.
- **Tax Modes (`shop_settings`):**
  - `exclusive`: `tax_amount = taxable_subtotal * tax_rate`; `grand_total = subtotal - discount + tax_amount`.
  - `inclusive`: `grand_total = subtotal - discount`; `tax_amount = grand_total - (grand_total / (1 + tax_rate))`.
- **Immutability:** `payments` rows are append-only. Mistakes are reversed via `payment_adjustments` (`VOID`, `REVERSAL`, `REFUND`) with Manager/Admin authorization and `audit_logs` entry.

---

## 3. Exception Paths & Edge Cases

| Edge Case | Required System Handling |
| :--- | :--- |
| **Customer declines some quotation items** | Approved items generate the JO; declined items remain recorded on the Quotation for history/follow-up without generating work or reservations. |
| **Mid-repair additional diagnosis** | Mechanic logs finding → Advisor creates supplementary quotation version → customer approval recorded → newly approved items attach to JO and trigger reservations/alerting. |
| **Parts unavailable on approval** | Available quantity is reserved; shortage puts JO into `Waiting for Parts` and triggers an in-app alert to Inventory Staff for PO creation. |
| **Concurrent stock issue attempts** | Second request waits on `FOR UPDATE` lock, sees updated `on_hand_qty`, fails validation if insufficient, rolls back cleanly with zero partial writes. |
| **Job cancelled after parts issued** | Transition to `Cancelled` is blocked while `net_issued_qty > 0`. Inventory Staff must log `RETURN_UNUSED` (restoring `On-Hand`) or authorized `RETURN_DEFECTIVE` / write-off first. |
| **QA fails** | JO moves to `Rework Required`, records defect checklist, alerts assigned Mechanic; invoice posting/release stays blocked until QA passes. |
| **Customer disputes charges** | Cashier/Manager reviews immutable JO & quotation approval evidence. Any post-invoice reduction requires a Manager-approved credit adjustment/discount or partial refund record. |
| **Manager releases vehicle with balance due** | Manager creates an explicit `credit_override` on `vehicle_releases` with reason and due-date note; invoice stays `Posted/Unpaid` or `Partially Paid` in receivables reports; logged in `audit_logs`. |
| **Duplicate payment form click** | Client disables submit button + backend enforces unique `idempotency_key` per payment submission, returning the original transaction safely. |
| **Mechanic becomes unavailable** | Advisor/Manager reassigns JO via `mechanic_assignments` (recording previous assignment `unassigned_at`) without losing repair update history. |
| **Vehicle not collected after release-ready** | JO remains in `Ready for Release` (storage/overdue tracking visible on dashboard) until physical handover moves it to `Released`. |
