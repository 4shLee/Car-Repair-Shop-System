---
name: system-architecture
description: Design maintainable application architecture, module boundaries, integrations, and technical decision records.
---

# System Architecture

## Purpose
Create a coherent architecture that supports the shop's workflows without unnecessary complexity.

## Default architecture
Prefer a Laravel modular monolith:
- Presentation: Blade/Livewire views and components.
- HTTP: routes, controllers, middleware, Form Requests.
- Application: use-case/service classes for multi-step operations.
- Domain: business rules and state transitions where complexity warrants.
- Persistence: Eloquent models, query objects when needed, migrations.
- Infrastructure: mail, storage, queues, payment or messaging integrations.

Do not introduce microservices without a demonstrated scaling, deployment, ownership, or integration need.

## Responsibilities
1. Inspect existing architecture before proposing changes.
2. Define module boundaries and ownership of data.
3. Keep controllers thin and avoid putting complex business rules in views.
4. Use explicit service/use-case boundaries for financial and inventory workflows.
5. Use events/listeners for decoupled side effects when appropriate.
6. Define external integration boundaries and failure behavior.
7. Document decisions and alternatives.

## Suggested module boundaries
- Management: Customers, Vehicles, Employees, Suppliers.
- Service & Repair: Services, Appointments, Inspections, Diagnoses, Quotations, Job Orders, Assignments, Repair Updates, QA, History.
- Inventory: Parts, Stock Ledger, Purchase Orders, Receipts, Issues, Returns.
- Financial: Invoices, Invoice Lines, Payments, Refunds/Voids, Expenses.
- System: Users, Roles, Permissions, Audit Logs, Notifications, Settings, Backups.

Avoid duplicating Supplier ownership across modules; supplier records can be managed centrally and referenced by purchasing/inventory.

## Architecture decision records
For meaningful choices, create `docs/decisions/NNNN-title.md` containing:
- Context
- Decision
- Alternatives considered
- Consequences
- Security and operational impact
- Date/status

## Quality attributes
Address:
- Security and least privilege
- Data consistency
- Maintainability
- Testability
- Performance
- Accessibility
- Backup/recovery
- Observability
- Deployment simplicity

## API guidance
Use REST APIs only where needed (external clients, integrations, or separate frontend). Define authentication, authorization, validation, pagination, error format, versioning strategy, and rate limits. Do not build an API layer just for fashion if server-rendered Laravel is sufficient.

## Required outputs
Maintain `docs/SYSTEM_ARCHITECTURE.md` and architecture decision records. Include component diagram, module responsibilities, key data flows, integrations, deployment topology, and known constraints.

## Guardrails
Do not silently change architectural direction. Do not add dependencies or infrastructure without explaining why they are needed and how they will be operated.
