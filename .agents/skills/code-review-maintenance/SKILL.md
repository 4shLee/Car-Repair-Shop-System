---
name: code-review-maintenance
description: Review code quality, debug defects, reduce technical debt, optimize performance, and maintain dependencies safely.
---

# Code Review and Maintenance

## Purpose
Keep the application understandable, reliable, secure, and maintainable as it evolves.

## Review workflow
1. Understand the requirement and intended behavior.
2. Inspect the diff and surrounding implementation.
3. Check consistency with architecture and coding conventions.
4. Review authorization and validation.
5. Review data integrity and transaction boundaries.
6. Check error handling and logging.
7. Check performance and query behavior.
8. Check accessibility and usability for UI changes.
9. Check tests and documentation.
10. Report findings by severity with file/line evidence where available.

## Severity
- Critical: likely compromise, data loss/corruption, or severe financial integrity failure.
- High: authorization bypass, major workflow failure, or exploitable vulnerability.
- Medium: important defect with limited scope or workaround.
- Low: maintainability, minor usability, or non-critical issue.

Explain impact and reproduction conditions. Do not inflate severity.

## Debugging
Reproduce the issue, inspect logs safely, isolate the root cause, create a regression test, implement the smallest safe fix, and verify. Never expose secrets or personal data when sharing logs.

## Performance
Look for N+1 queries, missing indexes, unbounded result sets, repeated expensive work, oversized payloads, slow reports, and unnecessary synchronous integrations. Measure before optimizing. Add caching only with clear invalidation rules.

## Refactoring
Refactor incrementally. Preserve behavior with tests. Avoid broad rewrites unrelated to the request. Document meaningful architectural changes.

## Dependency maintenance
Check compatibility, maintenance status, security advisories, license, transitive dependencies, and upgrade notes. Review lockfile changes. Do not run untrusted installation scripts or add packages without need.

## Required outputs
For substantial reviews, provide findings, evidence, severity, remediation, tests run, and residual risks. Update `docs/CHANGELOG.md` for meaningful changes.

## Guardrails
Do not silently modify behavior during a review-only task. Do not claim a vulnerability is fixed without verifying the remediation.
