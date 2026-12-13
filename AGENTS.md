# Repository-wide Agent Instructions

## Mission
Develop and maintain a secure, reliable Car Repair Shop Management System (CRSMS). Treat this repository as a real business application, not a disposable demo.

## Project context
The system's original modules are:
1. Management: customers, vehicles, employees, suppliers.
2. Service and Repair: services, appointments, inspections, diagnosis, quotations, job orders, mechanic assignment, repair tracking, quality inspection, service history.
3. Inventory: parts, stock movements, purchasing, suppliers, low-stock monitoring.
4. Financial: sales, invoices, payments, partial payments, balances, expenses, financial reports.
5. System Management: authentication, RBAC, reports, audit logs, notifications, backups, settings.

Preserve these module boundaries unless a documented architecture decision changes them.

## Mandatory working method
1. Inspect the repository, existing code, dependency versions, migrations, tests, and Git status before editing.
2. Read the relevant skill(s) in `.agents/skills/` before substantial work.
3. Clarify requirements that materially affect money, inventory, permissions, privacy, or irreversible actions.
4. Write or update acceptance criteria before implementation.
5. Plan the smallest safe change and identify affected files, tables, routes, and tests.
6. Implement using existing conventions. Avoid unnecessary rewrites and dependencies.
7. Run relevant automated tests, static checks, and manual verification where available.
8. Review security, data integrity, accessibility, and error states.
9. Update documentation and report exactly what was and was not verified.

## Default technology direction
Use a maintainable Laravel modular monolith unless repository evidence or an approved requirement justifies another architecture. The intended baseline is Laravel 13 with PHP 8.3+, MySQL 8, Blade, Livewire, Tailwind CSS, and Vite. Verify actual installed versions and official compatibility before changing dependencies. Do not force an upgrade simply to match this target.

Use Laravel's supported authentication approach and policies/gates. Use Spatie Laravel Permission only if its compatibility and project needs are verified. Use Pest or PHPUnit according to the existing project. Add Redis, Docker, queues, or external services only when justified.

## Critical business invariants
- A quotation is an estimate and is not the same record as an authorized job order.
- Record customer approval, including what was approved, by whom/how, and when.
- Do not perform unapproved optional work.
- A job order must be linked to the correct customer and vehicle.
- Parts are deducted only when issued/consumed, not merely when a job order is created.
- Inventory must not become negative. Protect stock changes against concurrent requests.
- Every stock change must have a traceable movement record and reason.
- Payments are immutable financial events. Correct mistakes using void/reversal/refund records, not silent edits or deletion.
- Outstanding balance must be derived from valid charges, discounts, payments, credits, and refunds under documented rules.
- A mechanic marking work complete does not automatically mean the vehicle is releasable; apply quality inspection and release rules.
- Preserve completed repair, payment, and inventory history.
- Enforce authorization on the server, not only by hiding UI controls.
- Use database transactions for multi-record financial, job-order, and inventory operations.

## Safety and approval boundaries
Never expose secrets, credentials, private customer data, or production data in logs, commits, screenshots, or examples. Never run destructive production commands, delete records, reset production databases, restore backups, alter live financial records, or deploy to production without explicit user authorization. Prefer reversible migrations and documented rollback plans.

## Completion definition
A task is complete only when its acceptance criteria are met, relevant tests have actually run, failures and limitations are disclosed, and documentation is updated where appropriate. Never claim a test, security review, backup restore, or deployment succeeded unless it was actually verified.
