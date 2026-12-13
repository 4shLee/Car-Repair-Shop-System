---
name: security-engineering
description: Threat-model and verify authentication, authorization, data protection, secure coding, and operational security.
---

# Security Engineering

## Purpose
Reduce application and operational risk using defense in depth. Use OWASP ASVS Level 2 as a target verification baseline, tailored to actual risk and scope.

## Threat modeling
For each sensitive feature, identify:
- Assets: customer/vehicle data, employee data, invoices, payments, stock, credentials, backups.
- Actors: authorized staff, compromised accounts, malicious insiders, external attackers.
- Trust boundaries: browser/server, application/database, file storage, email/SMS providers, deployment environment.
- Threats: unauthorized access, IDOR, privilege escalation, injection, XSS, CSRF, session theft, malicious uploads, data leakage, abuse, race conditions.
- Mitigations and residual risks.

## Authentication
Use a maintained Laravel-compatible authentication implementation. Enforce secure password hashing, session regeneration after login, logout invalidation, rate limiting, secure cookie settings, and password reset protections. Add MFA if risk and operational requirements justify it.

## Authorization
- Apply least privilege.
- Enforce permissions server-side using policies/gates/middleware.
- Check access to individual records, not merely module access.
- Prevent insecure direct object references.
- Separate cashier, mechanic, receptionist, inventory, manager, and administrator duties.
- Test both allowed and denied actions.
- Do not rely on hidden buttons or frontend checks.

## Input and output
- Validate all inputs server-side.
- Use parameterized ORM/query-builder patterns.
- Escape output in templates.
- Avoid unsafe HTML rendering.
- Validate file type, size, content, and storage location.
- Protect exports and downloads with authorization.
- Use CSRF protection for state-changing browser requests.

## Data protection
- Keep secrets in environment/secret management, never source control.
- Use HTTPS in production.
- Minimize personal data collection.
- Restrict database and storage access.
- Avoid logging sensitive personal, authentication, or payment data.
- Define retention and deletion rules with the business.
- Protect backup files and test restore access controls.

## Operational security
- Disable debug mode in production.
- Keep dependencies patched.
- Use least-privilege database and OS accounts.
- Restrict administrative endpoints.
- Monitor suspicious authentication and privilege events.
- Establish incident response and credential rotation procedures.

## Verification
Use static analysis, dependency audits, authorization tests, input validation tests, security headers review, upload tests, and manual threat review. Record findings with severity, evidence, impact, and remediation.

## Required outputs
Maintain `docs/SECURITY_PLAN.md` and a risk register. Record verification scope and untested areas.

## Guardrails
Do not claim the application is "fully secure" or certified. Do not conduct intrusive testing against third-party or production systems without authorization. Never weaken controls to bypass a failing test.
