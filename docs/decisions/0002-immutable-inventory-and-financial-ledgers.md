# ADR-0002: Immutable Inventory Ledger & Financial Event Architecture

- Status: Accepted
- Date: 2026-12-13

## Context
Automotive shops face high risk of stock discrepancies (concurrent part issues, cancelled jobs after issue) and financial tampering/errors (edited payments, duplicate submissions, floating-point rounding drift).

## Decision
1. Track `on_hand_qty` and `reserved_qty` on `parts` (with `available_qty = on_hand_qty - reserved_qty`), mutated exclusively via transactional services using `SELECT ... FOR UPDATE` row locks.
2. Record every stock change (`PURCHASE_RECEIPT`, `ISSUE_TO_JO`, `RETURN_UNUSED`, `RETURN_DEFECTIVE`, `ADJUSTMENT`) in an append-only `inventory_transactions` ledger.
3. Store all monetary columns as `DECIMAL(12,2)` (and `DECIMAL(14,2)` where cumulative totals warrant) and keep `payments` strictly immutable.
4. Model payment corrections solely through `payment_adjustments` (`VOID`, `REVERSAL`, `REFUND`) requiring Manager/Admin approval, and require unique `idempotency_key` values on payment submissions.

## Alternatives considered
- **Simple mutable `stock_qty` column without reservations or ledger:** Cannot detect over-allocation across approved job orders or explain historical stock variances.
- **Mutable payment records with soft-delete:** Violates financial auditability and masks cash drawer discrepancies.

## Consequences
- Complete audit trail for every part unit and peso/dollar collected.
- Slightly higher implementation rigor around job cancellation (must return unused issued parts first) and payment adjustments.

## Security and data-integrity impact
- Eliminates race conditions that cause negative inventory.
- Prevents silent financial manipulation and double-charging from accidental form resubmissions.
