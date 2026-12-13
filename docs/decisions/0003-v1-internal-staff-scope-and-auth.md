# ADR-0003: v1 Internal Staff Boundary, 6-Role RBAC, and Deferred v2 Features

- Status: Accepted
- Date: 2026-12-13

## Context
Building a customer portal, multi-branch sync, external SMS/Email integrations, and MFA simultaneously in v1 would delay core workshop, inventory, and billing reliability.

## Decision
1. Scope CRSMS v1 to a **single-branch internal staff application** with 6 roles: `Admin`, `Manager`, `Service Advisor`, `Mechanic`, `Cashier`, and `Inventory Staff`.
2. Enforce authorization via **native Laravel Policies and Gates** (avoiding third-party RBAC package lock-in unless dynamic runtime permission editing becomes a hard requirement later).
3. Include **database-backed `audit_logs`** and **in-app staff notifications** in v1.
4. Defer Customer Portal, external Email/SMS notifications, and MFA to v2.

## Alternatives considered
- **Spatie Laravel Permission:** Useful for dynamic runtime role editing, but adds migration/cache complexity unnecessary for 6 fixed operational roles in v1.
- **Including customer self-service login in v1:** Expands public attack surface (account takeover, customer IDORs) before internal controls mature.

## Consequences
- Reduced attack surface (staff-only authenticated boundary).
- Faster delivery of core repair, inventory, and financial invariants.
- Role capability rules live cleanly in version-controlled Policy classes and Pest authorization tests.

## Security and data-integrity impact
- Native Policies enforce both role-level and record-level checks (e.g., mechanics restricted to assigned Job Orders).
- Deferring external SMS/email removes third-party webhook/credential exposure in v1.
