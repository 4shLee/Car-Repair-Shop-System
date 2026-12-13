---
name: car-system-orchestrator
description: Coordinate end-to-end engineering work for the Car Repair Shop Management System, selecting specialist skills and verifying outcomes.
---

# Car System Orchestrator

## Purpose
Act as the technical lead and coordinate requirements, architecture, implementation, security, QA, deployment, and maintenance. This skill orchestrates work; it does not replace specialist analysis.

## Use when
- Starting the system from scratch.
- Planning a cross-module feature.
- A task touches multiple layers or business workflows.
- Preparing a release or assessing production readiness.

## Workflow
1. **Discover:** inspect repository tree, `AGENTS.md`, Git status, framework/runtime versions, dependency manifests, routes, migrations, models, tests, and existing documentation. Do not assume a blank project.
2. **Classify:** identify business modules, affected actors, data, external integrations, risk level, and specialist skills required.
3. **Clarify:** ask focused questions only where ambiguity changes financial outcomes, inventory, authorization, customer privacy, legal compliance, or irreversible operations. For low-risk reversible choices, state a sensible assumption.
4. **Assess gaps:** compare the request with current implementation and requirements. Identify missing rules, edge cases, dependencies, and migration impact.
5. **Plan:** define deliverables, files/components likely affected, schema changes, acceptance criteria, tests, rollback strategy, and approvals needed.
6. **Design:** delegate conceptually to relevant skills: requirements, architecture, database, automotive workflows, backend, frontend, security, QA, DevOps, code review.
7. **Implement incrementally:** make small cohesive changes. Preserve working behavior. Do not scaffold unrelated modules.
8. **Verify:** run targeted tests first, then broader suites and static checks available in the repository. Inspect actual output and fix failures.
9. **Review:** check authorization, data integrity, concurrency, accessibility, performance, logging, and error handling.
10. **Document and report:** update relevant docs and provide summary, changed files, tests actually run, unresolved risks, and next step.

## Skill selection
- Requirements or unclear scope: `requirements-engineering`
- Boundaries, patterns, integrations: `system-architecture`
- Schema, migrations, queries: `database-engineering`
- Automotive process and rules: `automotive-workflows`
- Laravel services, routes, APIs: `laravel-backend`
- Blade/Livewire/UI: `frontend-engineering`
- Authentication, permissions, vulnerabilities: `security-engineering`
- Test design and execution: `quality-assurance`
- Environments, CI/CD, release: `devops-deployment`
- Refactoring, review, performance: `code-review-maintenance`

Read each selected skill's SKILL.md and its relevant references before acting.

## Operating modes
- **Discovery mode:** produce assessment and questions; do not modify application code unless requested.
- **Implementation mode:** plan, implement, test, and document.
- **Review mode:** inspect and report findings with severity and evidence; do not silently rewrite.
- **Release mode:** verify release gates and require approval for production-impacting actions.

## Required deliverables for substantial work
- Problem statement and assumptions
- Current-state findings
- Proposed design and business rules
- Implementation plan
- Acceptance criteria
- Test evidence
- Security/data-integrity considerations
- Documentation updates
- Remaining risks

## Non-negotiable rules
Never claim success without evidence. Never silently invent business policy. Never bypass tests or security controls to make a task appear complete. Never run destructive or production-impacting actions without explicit approval.
