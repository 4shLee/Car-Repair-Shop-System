# ADR-0001: Laravel 13 Modular Monolith on XAMPP PHP 8.3+ Baseline

- Status: Accepted (Upgraded 2026-12-13)
- Date: 2026-12-13

## Context
CRSMS requires strict ACID consistency across quotations, job orders, inventory reservations/issues, and financial postings for a single-branch repair shop. After backing up XAMPP's original PHP `8.2.12` (`C:\xampp\php_8.2.12_bak`) and upgrading `C:\xampp\php` to **PHP 8.3.37 (TS VS16 x64)**, the project satisfies **Laravel 13 (`^13.0`, `v13.46.0`)** natively.

## Decision
1. Standardize on a **Laravel 13 modular monolith** (`laravel/framework:^13.0`, `v13.46.0`) running on **PHP 8.3.37+** (XAMPP), **MySQL 8 / MariaDB** (with SQLite local preview option), **Blade + Livewire 4 (`^4.4`) + Tailwind CSS 4 (Vite)**, **Laravel Pint (`^1.27`)**, and **Pest 4 (`^4.4`)** for testing, scaffolded in `app/`.
2. Keep `C:\xampp\php_8.2.12_bak` preserved for quick host rollback if needed.
3. Organize business logic in explicit Action/Service classes rather than fat controllers or Livewire view code.

## Alternatives considered
- **Remain on Laravel 12 on PHP 8.2.12:** Avoided upgrading XAMPP PHP, but diverged from the `AGENTS.md` Laravel 13 + PHP 8.3+ baseline.
- **Microservices / Separate SPA + REST API:** Adds network boundaries, distributed transaction complexity, and deployment overhead with zero single-shop benefit.

## Consequences
- Immediate scaffolding and test execution on the workstation's existing XAMPP PHP 8.2.12 runtime.
- Single deployable codebase with fast server-rendered Livewire reactivity and native DB transactions.

## Security and data-integrity impact
- Native Laravel CSRF, session auth, and Form Requests apply uniformly across all UI flows.
- Single relational database enables deterministic `FOR UPDATE` locking across modules.
