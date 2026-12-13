# Changelog — CRSMS

## [0.2.0] - 2026-12-13
### Changed
- Backed up `C:\xampp\php` (`8.2.12`) to `C:\xampp\php_8.2.12_bak` and upgraded XAMPP PHP to **8.3.37 (TS VS16 x64)** with `gd`, `pdo_mysql`, `pdo_sqlite`, `curl`, `mbstring`, `openssl`, and `zip` enabled.
- Upgraded `app/` framework and tooling to **Laravel `v13.46.0`**, **Pest `v4.7.8`**, **Laravel Pint `v1.32.3`**, and **Laravel Tinker `v3.2.0`**, verified with `12 passed (123 assertions)`.

## [0.1.0] - 2026-12-13
### Added
- Full v1 engineering specifications across `docs/` (`REQUIREMENTS.md`, `BUSINESS_WORKFLOWS.md`, `SYSTEM_ARCHITECTURE.md`, `DATABASE_DESIGN.md`, `SECURITY_PLAN.md`, `TEST_PLAN.md`, `DEPLOYMENT_GUIDE.md`, `FRONTEND_GUIDE.md`, and `docs/decisions/0001`–`0003`).
- Laravel 12 (`v12.77.0`) modular monolith scaffolded in `app/` on XAMPP PHP `8.2.12`, with Livewire `^4.4`, Tailwind CSS v4 + Vite `v6.4.6`, and Pest `^3.8`.
- Database schema across 34 tables covering Management, Service & Repair, Inventory & Purchasing, Financials, and System Management.
- 6-role RBAC (`Admin`, `Manager`, `Service Advisor`, `Mechanic`, `Cashier`, `Inventory Staff`) with native Laravel Policies/Gates, record-level mechanic isolation, rate-limited staff authentication, and immutable `audit_logs` + in-app `NotificationBell`.
- Core domain services: `AppointmentService` (bay conflict checks), `QuotationService` (versioned + supplementary quotes, partial approvals), `JobOrderService` (controlled state machine, QA separation of duties, release gate with Manager credit override), `InventoryService` (row-locked stock reservations, atomic issues, append-only stock ledger, returns), and `BillingService` + `TaxCalculator` (inclusive/exclusive/none tax, idempotent payments, immutable void/refund adjustments).
- Automated Pest verification suite (`SchemaTest`, `CrsmsSecurityAndRbacTest`, `CrsmsWorkflowAndInvariantsTest`, `CrsmsRoutesAndViewsSmokeTest`) and demo `DatabaseSeeder`.
