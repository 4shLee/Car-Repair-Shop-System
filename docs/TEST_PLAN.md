# Test Plan — CRSMS

## 1. Test Strategy & Framework
- **Primary Test Runner:** **Pest** (per [ADR-0001](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/docs/decisions/0001-laravel-13-modular-monolith.md)), running against an isolated test database (MySQL 8 test schema or strictly verified migration parity).
- **Test Data Policy:** Use Laravel Model Factories and synthetic fixtures only. Never import production customer or payment records.
- **Test Layers:**
  1. **Unit Tests:** State-machine transition rules, tax calculations (`inclusive`/`exclusive`), derived invoice balance math, stock availability formulas.
  2. **Feature / Integration Tests:** HTTP/Livewire endpoints, Form Request validation, Policy/Gate authorization (`403` checks), DB transactions & rollbacks, row-locking / idempotency behavior, audit log creation.
  3. **UI / Accessibility & Responsive Checks:** Manual/browser verification across desktop (`1280px+`) and tablet (`768px`) widths for keyboard navigation, focus states, validation feedback, and disabled double-submit buttons.
  4. **Operational / Recovery Tests:** Non-production backup & restore verification before release.

---

## 2. Core CRSMS Test Scenarios & Traceability

| Test ID | Scenario | Requirement Ref | Layer | Expected Outcome |
| :--- | :--- | :--- | :--- | :--- |
| **TC-01** | Register customer and multiple vehicles (including duplicate plate rejection) | `FR-MGT-001/002` | Feature | Valid vehicles saved; duplicate active plate returns validation error |
| **TC-02** | Book appointment and reject overlapping bay time slot | `FR-SVC-001` | Feature | Non-overlapping slot succeeds; overlapping slot on same bay rejected |
| **TC-03** | Record intake (mileage, condition) & reject oversized/invalid photo upload | `FR-SVC-002` | Feature | Valid image stored on private disk; invalid MIME/size rejected |
| **TC-04** | Record inspection and diagnosis on assigned job | `FR-SVC-003` | Feature | Inspection/diagnosis linked to vehicle and intake |
| **TC-05** | Create quotation, record partial item approval & declined items | `FR-SVC-004/005` | Feature | Approval metadata saved; quotation locked; declined items remain excluded |
| **TC-06** | Generate Job Order from approved scope only | `FR-SVC-006` | Feature | JO created with approved lines only; unapproved lines absent |
| **TC-07** | Mid-repair supplementary quotation requires separate approval | `FR-SVC-009` | Feature | Extra work blocked from JO/invoice until supplementary quote approved |
| **TC-08** | Assign/reassign mechanic and verify active workload count | `FR-SVC-007` | Feature | Assignment logged; previous assignment closed with `unassigned_at` |
| **TC-09** | Reserve stock on approval; transition to `Waiting for Parts` on shortage | `FR-INV-002` | Feature | `Reserved` incremented up to `Available`; shortage alerts Inventory Staff |
| **TC-10** | Physical part issue deducts `On-Hand` & `Reserved`, writes ledger | `FR-INV-003` | Feature | Transaction commits ledger row; `on_hand_qty` decremented |
| **TC-11** | Insufficient stock issue rejected with zero partial transaction | `FR-INV-003` | Feature | Validation/domain error thrown; DB rolled back cleanly |
| **TC-12** | Concurrent stock issue attempts serialize safely (`lockForUpdate`) | `NFR-CON-001` | Integration | First succeeds, second fails; `on_hand_qty` never becomes negative |
| **TC-13** | Cancel Job Order after part issue blocked until unused parts returned | `FR-INV-004` | Feature | Cancellation blocked while `net_issued > 0`; allowed after `RETURN_UNUSED` |
| **TC-14** | Controlled JO state transitions reject invalid jumps | `FR-SVC-008` | Unit/Feature | `Draft → Released` or `In Progress → Released` rejected |
| **TC-15** | QA fail triggers `Rework Required`; performing mechanic cannot self-pass QA | `FR-SVC-010` | Feature | Self-QA returns `403`; QA fail routes to `Rework Required`, then pass → `Completed` |
| **TC-16** | Generate invoice from authorized JO lines with inclusive/exclusive tax | `FR-FIN-001` | Unit/Feature | Tax and totals match `DECIMAL(12,2)` rounding rules; double-billing prevented |
| **TC-17** | Record deposits and partial payments; derive balance accurately | `FR-FIN-002/004` | Feature | Balance updates accurately; status moves `PostedUnpaid → PartiallyPaid → Paid` |
| **TC-18** | Duplicate payment submission blocked via `idempotency_key` | `FR-FIN-002` | Feature | Only one payment row persists on retry/double-click |
| **TC-19** | Authorized payment void/refund leaves original payment immutable | `FR-FIN-003` | Feature | Original `payments` row untouched; `payment_adjustments` created; balance recalculated |
| **TC-20** | Vehicle release blocked without QA pass + Paid (or Manager Credit Override) | `FR-SVC-011` | Feature | Unpaid without override rejected; Manager credit override logs audit + releases |
| **TC-21** | 6-role RBAC & record-level IDOR matrix across all modules | `FR-SYS-001` | Feature | Unauthorized roles and unassigned mechanics receive `403 Forbidden` |
| **TC-22** | Audit logs written for approvals, stock adjustments, payments, overrides | `FR-SYS-002` | Feature | `audit_logs` records actor, action, before/after state, timestamp |
| **TC-23** | Non-production backup & restore verification | `NFR-REL-001` | Operational | MySQL dump restores cleanly and app passes smoke tests |

---

## 3. Release Verification Gate
A release candidate is verified only when:
- Full Pest suite passes with **0 failures** and **0 skipped critical assertions**.
- `composer audit` and `npm.cmd audit` show no unmitigated critical/high advisories.
- Actual command outputs, date, environment, and any untested assumptions are logged below.

### Execution Log
- **2026-12-13 (Hardening & Post-Pint Verification on Laravel `v13.46.0` / PHP `8.3.37` — SQLite `:memory:`):**
  - `composer audit`: `No security vulnerability advisories found.`
  - `npm.cmd audit`: `found 0 vulnerabilities`
  - `php vendor/bin/pint --test`: `passed` (0 style issues remaining)
  - `php vendor/bin/pest` (run in `app/`): **12 passed (123 assertions)** in `1.32s`
- **2026-12-13 (Automated Pest 4 Suite on Laravel `v13.46.0` / PHP `8.3.37` — SQLite `:memory:`):**
  - Command: `php vendor/bin/pest` (run in `app/`)
  - Result: **12 passed (123 assertions)** in `2.98s`
  - Coverage verified: schema migrations (34 tables), auth inactive-user block, 6-role RBAC & mechanic record-level IDOR isolation, tax mode calculations (`inclusive`/`exclusive`/`none`), appointment bay conflict guard, partial quotation approval → Job Order scope isolation, inventory reservation & physical issue ledger, insufficient-stock rollback, cancellation blocked until unused issued parts returned, QA rework + self-QA separation of duties, payment idempotency + immutable Manager refund adjustment, and full seeded screen rendering across Admin, Mechanic, Cashier, and Inventory Staff.
  - **Untested in automated run:** Live MySQL 8/MariaDB `SELECT ... FOR UPDATE` multi-process concurrency and browser/mobile viewport visual checks (pending local XAMPP MySQL password setup in `app/.env` and manual browser walkthrough).
