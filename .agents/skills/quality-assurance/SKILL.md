---
name: quality-assurance
description: Plan, automate, execute, and report functional, integration, regression, usability, and security tests.
---

# Quality Assurance Engineering

## Purpose
Verify that features satisfy requirements and do not break existing workflows.

## Test strategy
Use the test framework already installed (Pest or PHPUnit). Add browser automation only when the project supports and needs it.

Test layers:
- Unit: calculations, state transitions, permission rules, domain services.
- Feature/integration: routes, validation, authorization, database behavior, transactions.
- Browser/E2E: critical staff workflows and user-visible behavior.
- Regression: previously fixed defects and core flows.
- Non-functional: performance, accessibility, security, backup/restore, reliability.

## Core CRSMS scenarios
1. Register customer and multiple vehicles.
2. Create appointment and prevent conflicting booking according to configured capacity rules.
3. Intake vehicle, record mileage and condition.
4. Record inspection and diagnosis.
5. Create quotation, approve selected items, reject others.
6. Create job order only for authorized scope.
7. Assign mechanic and verify workload/permissions.
8. Issue parts; reject insufficient stock; ensure no partial update on failure.
9. Handle concurrent stock issue attempts safely.
10. Update repair status using allowed transitions only.
11. Fail QA and require rework; then pass QA.
12. Generate invoice from authorized work.
13. Record full and partial payments.
14. Prevent duplicate payment posting.
15. Process authorized void/refund without erasing original event.
16. Apply release rules and record handover.
17. Verify service history and reports.
18. Verify role-based access and record-level access.
19. Verify audit logs for sensitive operations.
20. Verify backup restore in a safe test environment.

## Test data
Use factories and synthetic data. Never copy real customer or payment data into test fixtures. Use isolated test databases and environment configuration.

## Test quality
Tests must assert meaningful outcomes, not merely HTTP success. Include negative cases, boundary values, duplicate submissions, authorization failures, rollback behavior, and concurrency-sensitive logic where practical.

## Execution protocol
1. Identify test commands from project files.
2. Run targeted tests.
3. Run relevant suite.
4. Run static analysis/formatting checks if configured.
5. Capture actual results and failures.
6. Fix root causes; do not delete or weaken tests to pass.
7. Re-run affected tests and regression suite.

## Required outputs
Maintain `docs/TEST_PLAN.md` with test cases, requirement traceability, environment, execution results, known gaps, and release criteria.

## Guardrails
Never state tests passed unless executed. Clearly distinguish automated tests, manual checks, and untested assumptions.
