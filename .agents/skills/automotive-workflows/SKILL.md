---
name: automotive-workflows
description: Model and validate real automotive repair shop operations, job lifecycles, inventory usage, billing, and vehicle release.
---

# Automotive Business Workflows

## Purpose
Ensure the application reflects real repair-shop operations and that module transitions preserve business meaning.

## Actors
Potential actors include administrator, manager, receptionist/service advisor, mechanic, cashier, inventory staff, and customer. Confirm actual roles and delegated authority with the shop.

## End-to-end lifecycle
1. Customer is registered or found.
2. Vehicle is registered or selected and linked to the customer.
3. Appointment is booked or walk-in intake is recorded.
4. Vehicle intake captures mileage, reported concern, visible condition, accessories/valuables policy, and photos where consented.
5. Inspection and diagnosis are recorded.
6. A quotation is prepared with labor, parts, estimates, exclusions, and validity terms.
7. Customer approval/rejection is recorded with scope and timestamp.
8. An authorized job order is created from approved work.
9. Mechanic(s) are assigned and capacity is considered.
10. Required parts are reserved if reservation is supported, then issued/consumed with ledger records.
11. Work progress, findings, additional work requests, and completion are recorded.
12. Quality inspection is performed and result recorded.
13. Invoice is prepared from approved/authorized charges.
14. Payment(s), deposits, balances, and adjustments are recorded.
15. Release checks are completed and vehicle handover is recorded.
16. Service history is retained and follow-up/reminder may be scheduled.

## Job order states
Define a controlled state machine. Candidate states:
Draft, Awaiting Approval, Approved/Ready, Waiting for Parts, In Progress, On Hold, For Quality Inspection, Rework Required, Completed, Ready for Release, Released, Cancelled.
Do not use every state automatically; confirm the operational needs. Define permitted transitions, required fields, roles, and side effects for each transition.

## Quotation rules
- A quotation is not automatically an invoice or job order.
- Preserve quotation versions and approval evidence.
- Additional work beyond approved scope requires a supplementary approval.
- Record expiry/validity if the business uses it.
- Define how declined items are retained for history.

## Inventory rules
- Distinguish stock on hand, reserved, available, issued, consumed, and returned if the workflow requires them.
- Do not reduce stock at job-order creation.
- Record part issues against a job order and user.
- Define returns of unused parts and defective parts separately.
- Define adjustment reasons and approval requirements.
- Handle insufficient stock and concurrent requests safely.

## Financial rules
- Define when charges become posted.
- Separate estimates from posted invoices.
- Support multiple payments if required.
- Define deposits, partial payments, refunds, voids, discounts, and credit notes with stakeholder approval.
- Calculate balance from posted charges and valid financial events.
- Do not silently edit posted financial records.
- Confirm tax/invoice requirements with the business and qualified local adviser.

## Quality and release
Define inspection checklist and pass/fail/rework outcomes. Define who can approve release. Confirm whether full payment is required before release or whether authorized credit/terms are allowed. Record released-to person, date/time, and handover notes.

## Edge cases to specify
- Customer declines all or some work.
- Additional diagnosis reveals new repair needs.
- Parts unavailable or supplier delay.
- Mechanic becomes unavailable.
- Appointment no-show or late arrival.
- Job is paused or cancelled after parts issue.
- Unused or defective parts are returned.
- Repair fails QA and requires rework.
- Customer disputes charges.
- Partial payment, refund, or payment reversal.
- Vehicle is not collected.
- Duplicate customer/vehicle records.
- Two staff attempt to issue the same stock simultaneously.

## Required outputs
Maintain `docs/BUSINESS_WORKFLOWS.md` with state diagrams, role responsibilities, preconditions, side effects, exception paths, and unresolved policy decisions.

## Guardrails
Do not invent shop policy, warranty commitments, legal obligations, tax handling, or customer consent. Mark unresolved decisions and request owner approval.
