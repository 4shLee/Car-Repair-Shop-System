# Security Plan — CRSMS

## 1. Security Baseline & Disclaimer
- **Target Verification Baseline:** **OWASP ASVS Level 2** (tailored to a single-branch internal staff Laravel application).
- **Important:** Alignment with ASVS Level 2 guides engineering controls and verification; it does not constitute formal certification or guarantee zero vulnerabilities.

---

## 2. Threat Model

### 2.1 Key Assets
1. Customer & vehicle records (names, phones, addresses, plate/VIN, intake photos).
2. Staff accounts, credentials, session tokens, and role assignments.
3. Quotations, approval evidence, Job Orders, and QA inspection records.
4. Inventory counts, supplier costs, and stock movement ledgers.
5. Invoices, payment records, void/refund adjustments, credit release overrides, and expense logs.
6. Database backups and application environment secrets (`APP_KEY`, DB credentials).

### 2.2 Trust Boundaries & Threats
- **Browser ↔ Laravel Server:** Session hijacking, CSRF, XSS, clickjacking, brute-force login, duplicate financial submissions.
- **Role / Record Authorization (Staff ↔ Business Objects):** Vertical privilege escalation (Mechanic voiding a payment), horizontal IDOR (Mechanic updating an unassigned Job Order), bypassing release/QA gates via crafted HTTP requests.
- **Application ↔ File Storage:** Malicious file upload disguised as vehicle intake photo, direct unauthenticated URL access to private intake photos.
- **Application ↔ MySQL:** SQL injection, race conditions causing negative inventory or duplicate payment posting.
- **Operations & Logs:** Accidental logging of passwords/PII, `APP_DEBUG=true` leaking stack traces in production, exposed `.env` or unencrypted backups.

---

## 3. Security Controls

| Domain | Required Control |
| :--- | :--- |
| **Authentication** | Bcrypt/Argon2id hashing (`Hash::make`), login rate limiting (`5` attempts/minute per account+IP), `session()->regenerate()` on login, full session invalidation on logout, `HttpOnly` + `Secure` + `SameSite=Lax` cookies. Inactive user accounts (`is_active=false`) immediately blocked. (MFA deferred to v2 per ADR-0003.) |
| **Authorization (RBAC + IDOR)** | Enforce 6-role RBAC server-side via Laravel Policies/Gates on every controller/Livewire action. Enforce record-level checks (e.g., Mechanics access/update only Job Orders where they have an active `mechanic_assignments` row). Separation of duties on QA inspection and payment voids/refunds. |
| **Input & Upload Security** | Laravel Form Requests for all inputs; strict allowlist validation (`mimes:jpg,jpeg,png,webp`, max 5 MB) for intake photos; store uploads on a **private disk** (`storage/app/private`) served only through an authorized controller route. |
| **Output & CSRF** | Blade `{{ }}` auto-escaping everywhere; prohibit raw `{!! !!}` for user-entered strings; Laravel `VerifyCsrfToken` enabled on all web/Livewire routes. |
| **Financial & Concurrency Integrity** | DB transactions + `lockForUpdate()` on stock and invoice rows; unique `idempotency_key` on payments; immutable `payments` & `inventory_transactions` tables. |
| **Audit Logging & Monitoring** | Immutable `audit_logs` capturing failed authorization attempts (where sensitive), login events, quotation approvals, JO transitions, stock adjustments, payments, voids/refunds, credit overrides, and role changes. Never log passwords, session IDs, or raw payment card data. |
| **Headers & Production Hardening** | Enforce HTTPS/HSTS, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, and `APP_DEBUG=false` in staging/production. |

---

## 4. Initial Risk Register

| ID | Risk | Severity | Mitigation | Residual Risk / Follow-up |
| :--- | :--- | :---: | :--- | :--- |
| **SEC-R1** | Staff shares credentials on workshop terminal | High | Individual accounts per employee, short idle session timeout, audit logging of all actions | Operational training + consider MFA/PIN quick-switch in v2 |
| **SEC-R2** | Mechanic/Advisor attempts to self-approve QA or override unpaid release | High | Server-side Policy blocks self-QA and enforces Paid or Manager Credit Override | Emergency Manager QA override explicitly logged in `audit_logs` |
| **SEC-R3** | Concurrent stock issue causes negative inventory | High | `DB::transaction()` + sorted `lockForUpdate()` + DB `CHECK(on_hand_qty >= 0)` | Automated Pest concurrency/race test required before release |
| **SEC-R4** | Insecure Direct Object Reference (IDOR) on JO, Invoice, or Intake Photo | High | Policies verify role + assignment/ownership; photos served via authenticated controller | Feature tests asserting HTTP `403` across all 6 roles |
| **SEC-R5** | Unencrypted or world-readable database backups expose customer PII | Medium | Store off-server backups encrypted with restricted access; exclude prod dumps from dev machines | Verify restore & permissions in staging drill |

---

## 5. Verification Scope
Before release, verify via:
1. Pest authorization matrix tests (allowed + denied paths for all 6 roles).
2. Input validation, file upload rejection, and private-disk authorization tests.
3. Dependency vulnerability audit (`composer audit`, `npm.cmd audit`) and static analysis (e.g., Larastan/PHPStan if configured).
4. Manual review of HTTP security headers and `.env` production settings.
