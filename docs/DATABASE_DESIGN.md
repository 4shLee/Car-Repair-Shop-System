# Database Design — CRSMS

## 1. Design Principles & Standards
- **Engine:** MySQL 8.0 (`InnoDB`, `utf8mb4_unicode_ci`) for ACID transactions and pessimistic row locking (`SELECT ... FOR UPDATE`).
- **Monetary Precision:** All money fields use `DECIMAL(12,2)` (or `DECIMAL(14,2)` for report aggregates); never `FLOAT` or `DOUBLE`. Unit quantities in inventory use `INT` (or `DECIMAL(10,2)` if fractional fluids/consumables are enabled—default `INT` unless confirmed).
- **Timezones:** Store all timestamps in **UTC** in MySQL (`DATETIME`/`TIMESTAMP`); render in the shop's configured timezone from `shop_settings`.
- **Historical Snapshots:** `quotation_items`, `job_order_items`, and `invoice_items` snapshot `description`, `unit_price`, and `tax_rate` at creation/posting time so catalog edits never alter past quotes, JOs, or invoices.
- **Deletion & Retention:** Use `RESTRICT` foreign keys on transactional references. Never hard-delete or soft-delete posted financial (`invoices`, `payments`, `payment_adjustments`) or inventory (`inventory_transactions`, `goods_receipts`) records.

---

## 2. Entity-Relationship Diagram (Core Domain)

```mermaid
erDiagram
    CUSTOMERS ||--o{ VEHICLES : owns
    CUSTOMERS ||--o{ APPOINTMENTS : books
    CUSTOMERS ||--o{ QUOTATIONS : receives
    CUSTOMERS ||--o{ JOB_ORDERS : authorizes
    CUSTOMERS ||--o{ INVOICES : billed_to

    VEHICLES ||--o{ APPOINTMENTS : scheduled_for
    VEHICLES ||--o{ JOB_ORDERS : serviced_under
    BAYS ||--o{ APPOINTMENTS : hosts

    APPOINTMENTS ||--o| INSPECTIONS : intake_for
    INSPECTIONS ||--o{ DIAGNOSES : yields
    JOB_ORDERS ||--o{ QUOTATIONS : supplementary_for
    QUOTATIONS ||--|{ QUOTATION_ITEMS : contains
    QUOTATIONS ||--o| JOB_ORDERS : converts_to

    JOB_ORDERS ||--|{ JOB_ORDER_ITEMS : authorizes
    JOB_ORDERS ||--o{ MECHANIC_ASSIGNMENTS : assigns
    JOB_ORDERS ||--o{ REPAIR_UPDATES : logs
    JOB_ORDERS ||--o{ QUALITY_INSPECTIONS : verified_by
    JOB_ORDERS ||--o| VEHICLE_RELEASES : closed_by
    JOB_ORDERS ||--o{ INVENTORY_RESERVATIONS : reserves
    JOB_ORDERS ||--o{ INVENTORY_TRANSACTIONS : consumes
    JOB_ORDERS ||--o{ INVOICES : generates

    SUPPLIERS ||--o{ PURCHASE_ORDERS : supplies
    PURCHASE_ORDERS ||--|{ PURCHASE_ORDER_ITEMS : requests
    PURCHASE_ORDERS ||--o{ GOODS_RECEIPTS : fulfilled_by
    PARTS ||--o{ PURCHASE_ORDER_ITEMS : ordered_in
    PARTS ||--o{ INVENTORY_RESERVATIONS : held_for
    PARTS ||--o{ INVENTORY_TRANSACTIONS : ledger_for

    INVOICES ||--|{ INVOICE_ITEMS : details
    INVOICES ||--o{ PAYMENTS : paid_by
    PAYMENTS ||--o{ PAYMENT_ADJUSTMENTS : adjusted_by

    USERS ||--o| EMPLOYEES : profile
    USERS ||--o{ AUDIT_LOGS : performs
```

---

## 3. Table Dictionary

### 3.1 System & Management Tables

| Table | Key Columns & Types | Constraints & Indexes |
| :--- | :--- | :--- |
| `users` | `id`, `name`, `email`, `password`, `role` (enum: 6 roles), `is_active` (bool), `last_login_at`, `timestamps` | `UNIQUE(email)`, `INDEX(role, is_active)` |
| `employees` | `id`, `user_id` (nullable FK), `employee_code`, `full_name`, `phone`, `position`, `specialization`, `is_active`, `timestamps` | `UNIQUE(employee_code)`, `FK(user_id) RESTRICT` |
| `shop_settings` | `id`, `shop_name`, `currency_code`, `timezone`, `tax_mode` (`inclusive`/`exclusive`/`none`), `tax_rate` `DECIMAL(5,4)`, `jo_prefix`, `invoice_prefix`, `quote_prefix`, `timestamps` | Singleton configuration row |
| `customers` | `id`, `customer_code`, `name`, `phone`, `email` (nullable), `address`, `notes`, `timestamps` | `UNIQUE(customer_code)`, `INDEX(phone)`, `INDEX(name)` |
| `vehicles` | `id`, `customer_id`, `plate_number`, `vin` (nullable), `make`, `model`, `year`, `color`, `fuel_type`, `current_odometer`, `is_active`, `timestamps` | `UNIQUE(plate_number)`, `UNIQUE(vin)` (nullable), `FK(customer_id) RESTRICT` |
| `bays` | `id`, `name`, `code`, `is_active`, `notes`, `timestamps` | `UNIQUE(code)` |
| `service_categories` | `id`, `name`, `description`, `timestamps` | `UNIQUE(name)` |
| `services` | `id`, `service_category_id`, `code`, `name`, `default_labor_hours` `DECIMAL(6,2)`, `default_price` `DECIMAL(12,2)`, `is_taxable` (bool), `is_active`, `timestamps` | `UNIQUE(code)`, `FK(service_category_id) RESTRICT` |
| `suppliers` | `id`, `supplier_code`, `company_name`, `contact_name`, `phone`, `email`, `address`, `payment_terms`, `is_active`, `timestamps` | `UNIQUE(supplier_code)`, `INDEX(company_name)` |
| `audit_logs` | `id`, `user_id` (nullable FK), `action`, `auditable_type`, `auditable_id`, `old_values` (JSON), `new_values` (JSON), `ip_address`, `user_agent`, `created_at` | `INDEX(auditable_type, auditable_id)`, `INDEX(user_id, created_at)` (append-only, no `updated_at`) |
| `notifications` | Laravel standard UUID `id`, `type`, `notifiable_type`, `notifiable_id`, `data` (JSON), `read_at`, `timestamps` | Standard Laravel notification index |

### 3.2 Service & Repair Tables

| Table | Key Columns & Types | Constraints & Indexes |
| :--- | :--- | :--- |
| `appointments` | `id`, `appointment_number`, `customer_id`, `vehicle_id`, `bay_id`, `scheduled_start`, `scheduled_end`, `status`, `concern`, `created_by`, `timestamps` | `UNIQUE(appointment_number)`, `INDEX(bay_id, scheduled_start, scheduled_end, status)`, all FKs `RESTRICT` |
| `inspections` | `id`, `appointment_id` (nullable), `customer_id`, `vehicle_id`, `odometer`, `fuel_level`, `customer_concern`, `condition_notes`, `valuables_acknowledged` (bool), `photo_paths` (JSON), `inspected_by`, `inspected_at`, `timestamps` | `FK(vehicle_id) RESTRICT`, `INDEX(vehicle_id, inspected_at)` |
| `diagnoses` | `id`, `inspection_id`, `job_order_id` (nullable), `diagnosed_by`, `findings`, `recommended_actions`, `diagnosed_at`, `timestamps` | `FK(inspection_id) RESTRICT`, `FK(job_order_id) RESTRICT` |
| `quotations` | `id`, `quote_number`, `version` (`INT`), `parent_quotation_id` (nullable FK), `job_order_id` (nullable FK), `customer_id`, `vehicle_id`, `inspection_id` (nullable), `status`, `valid_until`, `subtotal` `DECIMAL(12,2)`, `discount_amount` `DECIMAL(12,2)`, `tax_amount` `DECIMAL(12,2)`, `grand_total` `DECIMAL(12,2)`, `approval_method` (nullable), `approved_by_contact` (nullable), `approval_recorded_by` (nullable FK), `approved_at` (nullable), `approval_notes`, `exclusions`, `created_by`, `timestamps` | `UNIQUE(quote_number, version)`, `INDEX(status, customer_id)` |
| `quotation_items` | `id`, `quotation_id`, `item_type` (`labor`/`part`), `service_id` (nullable), `part_id` (nullable), `description`, `quantity` `INT`, `unit_price` `DECIMAL(12,2)`, `discount_amount` `DECIMAL(12,2)`, `is_taxable` (bool), `line_total` `DECIMAL(12,2)`, `approval_status` (`pending`/`approved`/`declined`), `timestamps` | `FK(quotation_id) CASCADE` (only while `Draft`; locked once presented) |
| `job_orders` | `id`, `jo_number`, `customer_id`, `vehicle_id`, `quotation_id` (initial FK), `inspection_id` (nullable), `status`, `priority`, `started_at`, `completed_at`, `released_at`, `cancelled_at`, `cancellation_reason`, `created_by`, `timestamps` | `UNIQUE(jo_number)`, `INDEX(status, created_at)`, `INDEX(vehicle_id)` |
| `job_order_items` | `id`, `job_order_id`, `quotation_item_id`, `item_type` (`labor`/`part`), `service_id` (nullable), `part_id` (nullable), `description`, `authorized_qty` `INT`, `unit_price` `DECIMAL(12,2)`, `discount_amount` `DECIMAL(12,2)`, `is_taxable` (bool), `line_total` `DECIMAL(12,2)`, `timestamps` | `UNIQUE(quotation_item_id)` (prevents duplicate import), `FK(job_order_id) RESTRICT` |
| `mechanic_assignments` | `id`, `job_order_id`, `employee_id`, `assigned_by`, `assigned_at`, `unassigned_at` (nullable), `notes`, `timestamps` | `INDEX(employee_id, unassigned_at)`, `INDEX(job_order_id)` |
| `repair_updates` | `id`, `job_order_id`, `user_id`, `update_type` (`progress`/`finding`/`hold`), `notes`, `requires_supplementary_quote` (bool), `created_at` | `INDEX(job_order_id, created_at)` |
| `quality_inspections` | `id`, `job_order_id`, `inspector_id`, `result` (`passed`/`failed`), `checklist_json` (JSON), `notes`, `override_by_manager_id` (nullable), `inspected_at`, `timestamps` | `INDEX(job_order_id, inspected_at)` |
| `vehicle_releases` | `id`, `job_order_id`, `released_by`, `received_by_name`, `received_by_relation`, `credit_override` (bool), `credit_override_by` (nullable FK), `credit_override_reason` (nullable), `handover_notes`, `released_at`, `timestamps` | `UNIQUE(job_order_id)`, `FK(job_order_id) RESTRICT` |

### 3.3 Inventory & Purchasing Tables

| Table | Key Columns & Types | Constraints & Indexes |
| :--- | :--- | :--- |
| `parts` | `id`, `sku`, `name`, `category`, `unit_of_measure`, `cost_price` `DECIMAL(12,2)`, `selling_price` `DECIMAL(12,2)`, `on_hand_qty` `INT`, `reserved_qty` `INT`, `reorder_level` `INT`, `bin_location`, `is_active`, `timestamps` | `UNIQUE(sku)`, `CHECK(on_hand_qty >= 0)`, `CHECK(reserved_qty >= 0)` |
| `inventory_reservations` | `id`, `job_order_id`, `job_order_item_id`, `part_id`, `reserved_qty` `INT`, `issued_qty` `INT`, `status` (`active`/`partial`/`fulfilled`/`released`), `timestamps` | `INDEX(part_id, status)`, `INDEX(job_order_id)` |
| `inventory_transactions` | `id`, `part_id`, `job_order_id` (nullable), `goods_receipt_id` (nullable), `movement_type` (`PURCHASE_RECEIPT`/`ISSUE_TO_JO`/`RETURN_UNUSED`/`RETURN_DEFECTIVE`/`ADJUSTMENT`), `quantity` `INT` (signed +/- on `on_hand_qty`, or explicit positive + type mapping—**standardize on signed `qty_delta` + `movement_type` for `on_hand` reconciliation**), `balance_after` `INT`, `unit_cost` `DECIMAL(12,2)`, `reason`, `performed_by`, `approved_by` (nullable), `created_at` | Append-only ledger (`no updated_at`), `INDEX(part_id, created_at)`, `INDEX(job_order_id)` |
| `purchase_orders` | `id`, `po_number`, `supplier_id`, `status` (`draft`/`sent`/`partially_received`/`received`/`cancelled`), `ordered_at`, `expected_at`, `notes`, `created_by`, `timestamps` | `UNIQUE(po_number)`, `FK(supplier_id) RESTRICT` |
| `purchase_order_items` | `id`, `purchase_order_id`, `part_id`, `ordered_qty` `INT`, `received_qty` `INT`, `unit_cost` `DECIMAL(12,2)`, `timestamps` | `FK(purchase_order_id) RESTRICT`, `FK(part_id) RESTRICT` |
| `goods_receipts` | `id`, `receipt_number`, `purchase_order_id`, `received_by`, `received_at`, `supplier_invoice_ref`, `notes`, `timestamps` | `UNIQUE(receipt_number)`, `FK(purchase_order_id) RESTRICT` |
| `goods_receipt_items` | `id`, `goods_receipt_id`, `purchase_order_item_id`, `part_id`, `received_qty` `INT`, `unit_cost` `DECIMAL(12,2)`, `timestamps` | `FK(goods_receipt_id) RESTRICT` |

### 3.4 Financial Tables

| Table | Key Columns & Types | Constraints & Indexes |
| :--- | :--- | :--- |
| `invoices` | `id`, `invoice_number`, `job_order_id`, `customer_id`, `status` (`draft`/`posted_unpaid`/`partially_paid`/`paid`/`voided`), `tax_mode`, `tax_rate` `DECIMAL(5,4)`, `subtotal` `DECIMAL(12,2)`, `discount_amount` `DECIMAL(12,2)`, `tax_amount` `DECIMAL(12,2)`, `grand_total` `DECIMAL(12,2)`, `posted_by` (nullable), `posted_at` (nullable), `due_date` (nullable), `timestamps` | `UNIQUE(invoice_number)`, `INDEX(status, customer_id)`, `FK(job_order_id) RESTRICT` |
| `invoice_items` | `id`, `invoice_id`, `job_order_item_id`, `description`, `quantity` `INT`, `unit_price` `DECIMAL(12,2)`, `discount_amount` `DECIMAL(12,2)`, `is_taxable` (bool), `line_total` `DECIMAL(12,2)`, `timestamps` | `UNIQUE(job_order_item_id)` (prevents double-billing a JO line), `FK(invoice_id) RESTRICT` |
| `payments` | `id`, `payment_number`, `invoice_id`, `idempotency_key`, `payment_type` (`deposit`/`payment`), `method` (`cash`/`card`/`bank_transfer`/`e_wallet`), `amount` `DECIMAL(12,2)`, `reference_number` (nullable), `received_by`, `paid_at`, `notes`, `created_at` | Append-only (`no updated_at`), `UNIQUE(payment_number)`, `UNIQUE(idempotency_key)`, `CHECK(amount > 0)`, `INDEX(invoice_id, paid_at)` |
| `payment_adjustments` | `id`, `adjustment_number`, `payment_id`, `invoice_id`, `adjustment_type` (`void`/`reversal`/`refund`), `amount` `DECIMAL(12,2)`, `reason`, `requested_by`, `approved_by`, `adjusted_at`, `created_at` | Append-only (`no updated_at`), `UNIQUE(adjustment_number)`, `CHECK(amount > 0)`, `FK(payment_id) RESTRICT` |
| `expenses` | `id`, `expense_number`, `category`, `description`, `amount` `DECIMAL(12,2)`, `expense_date`, `vendor_name`, `reference_number`, `recorded_by`, `timestamps` | `UNIQUE(expense_number)`, `INDEX(expense_date, category)` |

---

## 4. Transaction Boundaries & Concurrency Strategy

1. **Inventory Mutations (`Reserve`, `Issue`, `Receive`, `Return`, `Adjust`):**
   - Always execute inside `DB::transaction()`.
   - Sort target `part_id`s in ascending order before calling `->lockForUpdate()` to prevent deadlocks on multi-part JOs.
   - Re-verify `on_hand_qty >= qty` (or `available_qty >= qty`) after acquiring lock.
   - Reconciliation invariant: `SUM(inventory_transactions.qty_delta)` for a part must always equal `parts.on_hand_qty`.
2. **Invoice & Payment Posting:**
   - Execute inside `DB::transaction()`.
   - Lock `invoices` row (`->lockForUpdate()`), enforce `idempotency_key` uniqueness, compute `net_paid = SUM(payments.amount) - SUM(payment_adjustments.amount)`, reject overpayment (`amount > grand_total - net_paid`) unless explicitly handled as customer credit (out of v1 scope—reject overpayment cleanly), and update `invoices.status`.
3. **Appointment Bay Conflict Check:**
   - Inside `DB::transaction()`, lock overlapping rows on `bays` (`->lockForUpdate()`) and check for any `Scheduled`/`Confirmed` appointment where `existing_start < new_end AND existing_end > new_start`.

---

## 5. Migration & Rollback Notes
- All v1 schema migrations will be ordered cleanly (System/Management → Service & Repair → Inventory → Financial) with explicit `down()` methods during pre-release development.
- Once deployed to staging/production, schema changes must use **forward-safe additive migrations** (never dropping columns with live financial/inventory history without an approved backup and data backfill plan).
