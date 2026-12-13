# Changelog — CRSMS

All notable engineering, environment, application, and documentation changes for the Car Repair Shop Management System (CRSMS) are recorded here.

---

## [0.2.3] - 2026-12-13 — Functions & Components Documentation

### Added
- Added [FUNCTIONS_AND_COMPONENTS.md](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/docs/FUNCTIONS_AND_COMPONENTS.md) documenting every backend service method, RBAC policy/gate, domain enum, model helper, Livewire/Blade component, and HTTP controller with usage examples.

## [0.2.2] - 2026-12-13 — Black, White & Yellow UI Theme & Split-Card Login Redesign

### Changed & Verified
- Redesigned [guest.blade.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/resources/views/components/layouts/guest.blade.php) and [login.blade.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/resources/views/auth/login.blade.php) into a responsive two-column rounded card with password show/hide toggle, interactive highlight controls, and Black/White/Yellow horizon artwork.
- Updated [app.blade.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/resources/views/components/layouts/app.blade.php) workshop shell to Black (`neutral-950`), White, and Yellow (`yellow-400`) highlights, and updated [FRONTEND_GUIDE.md](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/docs/FRONTEND_GUIDE.md).
- Rebuilt Vite assets (`npm.cmd --prefix app run build`), verified `pint --test` (`passed`), `pest` (**12 passed, 123 assertions**), and live `/login` rendering (`http://127.0.0.1:8000`).

## [0.2.1] - 2026-12-13 — Hardening Checks, Code Formatting & Docs Sync

### Changed & Verified
- Applied **Laravel Pint (`v1.32.3`)** formatting across 8 PHP files (`ShopSetting`, `User`, `InventoryService`, `bootstrap/providers.php`, `config/auth.php`, `UserFactory`, `CrsmsRoutesAndViewsSmokeTest`, `tests/Pest.php`); `php vendor/bin/pint --test` now passes cleanly.
- Verified `composer audit` (`No security vulnerability advisories found`) and `npm.cmd audit` (`found 0 vulnerabilities`).
- Re-ran full Pest suite after formatting: **12 passed (123 assertions)** in `1.32s`.
- Added [NEXT_STEPS.md](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/docs/NEXT_STEPS.md) handoff roadmap.

## [0.2.0] - 2026-12-13 — XAMPP PHP 8.3.37, Laravel 13 Upgrade & GitHub Publication

### Host & Toolchain Changes
- Backed up original XAMPP PHP `8.2.12` folder to `C:\xampp\php_8.2.12_bak`.
- Installed and SHA-256 verified **PHP 8.3.37 (Thread Safe VS16 x64)** at `C:\xampp\php` with `php.ini` configured (`bcmath`, `curl`, `exif`, `fileinfo`, `gd`, `mbstring`, `mysqli`, `openssl`, `pdo_mysql`, `pdo_sqlite`, `zip`, and CA bundle paths), and restarted XAMPP Apache.

### Framework & Dependency Upgrades (`app/composer.json`)
- Upgraded `laravel/framework` from `v12.77.0` to **`v13.46.0`**.
- Upgraded `pestphp/pest` (`v3.8.7` → **`v4.7.8`**), `pestphp/pest-plugin-laravel` (`v3.2.0` → **`v4.1.0`**), and `phpunit/phpunit` (`v11.5.56` → **`v12.5.33`**).
- Upgraded `laravel/tinker` (`v2.11.1` → **`v3.2.0`**) and added `laravel/pint` (**`v1.32.3`**).
- Composer security advisory check reported zero advisories.

### Repository & Version Control
- Initialized Git repository at project root with `.gitignore` excluding `app/.env`, `app/database/database.sqlite`, `app/vendor/`, `app/node_modules/`, `app/public/build/`, and runtime storage/logs.
- Configured local repo author (`4shLee <4shLee@users.noreply.github.com>`) and pushed initial commit `2c0827c` (`190 files`) to **`https://github.com/4shLee/Car-Repair-Shop-System`** (`main` branch).

### Verification
- `php artisan --version`: `Laravel Framework 13.46.0`
- `php artisan migrate:fresh --seed --force` (SQLite local preview): passed.
- `php vendor/bin/pest` (SQLite `:memory:`): **12 passed (123 assertions)** in `2.98s`.

---

## [0.1.0] - 2026-12-13 — Specifications, Laravel Scaffold & v1 Modular Monolith

### Documentation & Architecture Specifications (`docs/`)
- Authored full v1 specifications aligned via `/grill-me`:
  - `docs/REQUIREMENTS.md` (5 modules, 6-role RBAC matrix, `FR-*`, `NFR-*`, `AC-01`–`AC-06`)
  - `docs/BUSINESS_WORKFLOWS.md` (16-step repair lifecycle, controlled state machines, edge cases)
  - `docs/SYSTEM_ARCHITECTURE.md` and ADRs `docs/decisions/0001`–`0003`
  - `docs/DATABASE_DESIGN.md` (ERD, table dictionary, `DECIMAL(12,2)` precision, transaction/lock boundaries)
  - `docs/SECURITY_PLAN.md`, `docs/TEST_PLAN.md`, `docs/DEPLOYMENT_GUIDE.md`, `docs/FRONTEND_GUIDE.md`

### Application Implementation (`app/`)
- **Database Schema & Models:** 5 migration files creating 34 tables, 9 PHP Enums (`UserRole`, `AppointmentStatus`, `QuotationStatus`, `JobOrderStatus`, `StockMovementType`, `InvoiceStatus`, `PaymentMethod`, `PaymentAdjustmentType`, `TaxMode`), and Eloquent models with `RESTRICT` foreign keys and append-only ledger/audit models.
- **Auth, RBAC & System:** Rate-limited staff login/logout (`AuthController`), `EnsureActiveStaff` middleware, `JobOrderPolicy`, `InvoicePolicy`, 16 Gates in `AppServiceProvider`, immutable `AuditLogger`, `SequenceGenerator`, `InAppNotifier`, and Livewire `NotificationBell`.
- **Business Services:** `AppointmentService` (bay overlap guard), `QuotationService` (versioned & supplementary quotes, line-level customer approval), `JobOrderService` (state machine, mechanic workload assignment, QA separation of duties, vehicle release + Manager credit override), `InventoryService` (`lockForUpdate()` reservations, atomic part issues, unused/defective returns, PO goods receipts, Manager-approved adjustments), and `BillingService` + `TaxCalculator` (`inclusive`/`exclusive`/`none` tax, idempotent payments, immutable void/refund adjustments).
- **UI/UX & Frontend:** Responsive Tailwind CSS v4 + Blade + Livewire staff workspace across `dashboard`, `management/*`, `service/*`, `inventory/*`, `financial/*`, and `system/*`, compiled via Vite `v6.4.6`.
- **Database Seeder & Local Preview:** Created `DatabaseSeeder` (6 demo staff accounts, 3 bays, sample services, parts, supplier, customer, and vehicle) and configured SQLite local preview (`app/database/database.sqlite`).
- **Automated Tests:** Added `SchemaTest`, `CrsmsSecurityAndRbacTest`, `CrsmsWorkflowAndInvariantsTest`, and `CrsmsRoutesAndViewsSmokeTest`.
