# Car Repair Shop Engineering Skill Suite

## What this is
A reusable Codex project skill suite for engineering a Car Repair Shop Management System from discovery through production operations.

## Contents
- `AGENTS.md`: repository-wide rules.
- `.agents/skills/`: orchestrator and 10 specialized engineering skills.
- `docs/`: starter engineering documents.

## Using in Codex
1. Open the repository root in Codex.
2. Ensure project-level skills are available to the coding agent.
3. Ask it to use `$car-system-orchestrator` for end-to-end work.
4. For focused tasks, invoke a specialist, e.g. `$database-engineering`.
5. Ask for discovery and assessment before implementation.
6. Review generated plans and approve high-impact decisions.

## Recommended first task
Use the orchestrator skill. Inspect the repository and produce a current-state assessment, requirements gap analysis, architecture proposal, database/ERD plan, unresolved business decisions, security risks, implementation roadmap, and acceptance criteria. Do not modify application code until the discovery deliverables are reviewed.

## Important
Skills guide agent behavior; they do not guarantee autonomous execution, correctness, security, or production readiness. Review changes, run tests, protect secrets, and approve production-impacting operations.
