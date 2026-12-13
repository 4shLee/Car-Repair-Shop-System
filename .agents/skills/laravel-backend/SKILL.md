---
name: laravel-backend
description: Implement robust Laravel backend features, business services, validation, authorization, jobs, notifications, and APIs.
---

# Laravel Backend Engineering

## Purpose
Implement secure, testable Laravel backend behavior using the conventions of the installed Laravel version.

## First steps
Inspect `composer.json`, `composer.lock`, PHP version, routes, providers, models, migrations, tests, and existing patterns. Consult official documentation matching the installed version. Do not assume Laravel 13 is already installed.

## Implementation standards
- Follow Laravel conventions and existing project style.
- Use Form Requests for complex validation.
- Use policies/gates and middleware for authorization.
- Keep controllers focused on HTTP concerns.
- Put multi-step business operations in clear application services/actions.
- Use Eloquent relationships and eager loading appropriately.
- Prevent mass-assignment vulnerabilities.
- Use transactions for financial and inventory operations.
- Use queued jobs for slow/retryable work where justified.
- Use notifications/events for decoupled side effects.
- Return consistent validation and error responses.
- Avoid leaking stack traces or sensitive details to users.

## CRSMS use cases
Implement explicit operations for:
- Customer and vehicle registration/update.
- Appointment booking and conflict checking.
- Inspection and diagnosis recording.
- Quotation creation, revision, approval/rejection.
- Job order creation and permitted state transitions.
- Mechanic assignment and reassignment.
- Parts issue, consumption, return, and adjustment.
- Purchase order and goods receipt.
- Invoice posting and payment recording.
- Payment void/refund with authorization.
- Quality inspection and vehicle release.
- Reports and exports.

## State transitions
Do not allow arbitrary status updates. Define allowed transitions and validate actor permission and preconditions. Record transition history, actor, timestamp, and reason where appropriate.

## Reliability
- Protect against duplicate form submissions.
- Use idempotency keys for externally retried financial operations where appropriate.
- Handle queue retries safely.
- Use explicit timeouts and failure handling for integrations.
- Do not make external network calls inside long-running database transactions.
- Use pagination for lists.
- Avoid N+1 queries.
- Validate uploaded file size, type, and storage visibility.

## Testing
Add unit tests for isolated rules and feature tests for HTTP/use-case flows. Cover success, validation errors, authorization failures, duplicate submissions, concurrency-sensitive behavior, and transaction rollback.

## Required outputs
Document endpoints/use cases where relevant and update `docs/API.md` if an API exists. Keep business behavior documented in `docs/BUSINESS_WORKFLOWS.md`.

## Guardrails
Do not disable middleware, authorization, CSRF, or validation to make a feature work. Do not log credentials, payment details, or unnecessary personal information.
