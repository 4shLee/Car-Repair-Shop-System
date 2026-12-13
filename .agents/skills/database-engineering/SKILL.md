---
name: database-engineering
description: Design and maintain relational schemas, migrations, constraints, transaction boundaries, and query performance.
---

# Database Engineering

## Purpose
Protect data integrity and create a clear, maintainable MySQL data model.

## Baseline
Use the repository's actual MySQL version and Laravel migration conventions. Use appropriate types, foreign keys, unique constraints, indexes, and timestamps. Use `DECIMAL` for money, never floating-point types for currency.

## Core entities to assess
Users, roles, permissions, employees, customers, vehicles, appointments, services, service categories, inspections, diagnoses, quotations, quotation items, job orders, job-order services, mechanic assignments, repair updates, quality inspections, suppliers, parts, inventory transactions, purchase orders, purchase-order items, goods receipts, parts issues/returns, invoices, invoice items, payments, refunds/voids, expenses, notifications, audit logs.

Do not create every suggested table blindly. Confirm requirements and normalize the design.

## Design rules
- Give each entity a stable primary key.
- Use foreign keys with deliberate delete/update behavior.
- Use unique constraints for identifiers such as job order number and plate number where business rules require it.
- Index foreign keys and common search/filter columns.
- Use soft deletes only where appropriate; do not use them as a substitute for financial history.
- Snapshot important descriptions, quantities, and unit prices on transaction lines so historical records do not change when catalog data changes.
- Store money with defined currency and decimal precision.
- Define timezone handling consistently.
- Avoid storing derived balances redundantly unless a reconciliation strategy exists.

## Transaction and concurrency rules
Use database transactions for multi-step operations such as issuing parts, receiving stock, posting invoices, and recording payments. Lock relevant stock rows or use safe atomic updates to prevent concurrent overselling. Re-check availability inside the transaction. Make operations idempotent where retries or duplicate submissions are possible.

## Inventory ledger
Every movement must record part, movement type, quantity, source/reference, actor, timestamp, and reason. Define whether quantity is positive with direction stored separately or signed; use one convention consistently. Reconcile on-hand quantity against ledger movements. Record returns and adjustments as new movements, never erase history.

## Financial records
Treat posted payments as immutable. Use void/reversal/refund entries with references to the original transaction. Define invoice status and balance calculation rules. Prevent duplicate payment posting using unique idempotency/reference keys where appropriate.

## Migrations
- Review generated SQL and migration order.
- Avoid destructive changes without explicit approval and a backup/rollback plan.
- Make migrations safe for existing data.
- Provide backfill steps for new required columns.
- Test both fresh install and upgrade paths where possible.
- Do not run production migrations without authorization.

## Required outputs
Maintain `docs/DATABASE_DESIGN.md` with ERD, table dictionary, relationships, indexes, constraints, transaction boundaries, retention decisions, and migration notes.

## Guardrails
Never use production data in fixtures. Never silently delete or rewrite historical financial or inventory data. Never use float/double for monetary values.
