---
name: requirements-engineering
description: Elicit, analyze, document, and validate functional and non-functional requirements for the car repair shop system.
---

# Requirements Engineering

## Purpose
Turn stakeholder needs into clear, testable requirements and expose gaps before implementation.

## Use when
Starting the project, adding a module, changing business rules, preparing acceptance tests, or resolving conflicting requirements.

## Discovery checklist
Identify:
- Business type and services offered.
- Shop operating hours, locations, bays, and appointment capacity.
- Customer types and customer communication preferences.
- Vehicle data required and privacy/retention needs.
- Employee roles, responsibilities, and approval authority.
- Repair intake, inspection, diagnosis, quotation, approval, work, QA, billing, payment, and release process.
- Parts catalog, suppliers, purchasing, receiving, returns, and stock control.
- Tax/invoice requirements and payment methods applicable to the business.
- Reports, exports, audit needs, backup, and recovery expectations.
- Connectivity constraints, deployment model, expected users, and data volume.

## Requirements method
1. Identify stakeholders and actors.
2. Map current process and pain points.
3. Define scope, exclusions, assumptions, and constraints.
4. Write functional requirements with unique IDs, e.g. FR-JO-001.
5. Write non-functional requirements: security, availability, performance, usability, accessibility, maintainability, recoverability, privacy.
6. Write user stories and acceptance criteria in Given/When/Then form.
7. Identify dependencies and business-rule conflicts.
8. Prioritize using Must/Should/Could/Won't.
9. Maintain traceability from requirement to design, code, and test.
10. Obtain stakeholder confirmation for high-impact decisions.

## CRSMS requirement domains
- Management: customer, vehicle, employee, supplier.
- Service and Repair: service catalog, appointment, inspection, diagnosis, quotation, approval, job order, assignment, status, quality inspection, service history.
- Inventory: parts, stock ledger, purchase order, goods receipt, issue/return, reorder alerts.
- Financial: invoice, invoice items, payment, refund/void, balance, expense, reporting.
- System: authentication, authorization, audit, notification, backup, settings.

## Acceptance criteria quality
Criteria must be observable and testable. Include normal path, validation failures, unauthorized access, duplicate submission, concurrency, cancellation, and recovery scenarios where relevant.

Example:
Given a job order requires 2 units of a part and only 1 is available,
when an inventory user attempts to issue 2,
then the issue is rejected, stock remains 1, and no partial ledger transaction is committed.

## Required outputs
Maintain `docs/REQUIREMENTS.md` with:
- Scope and glossary
- Actors and permissions summary
- Functional requirements
- Non-functional requirements
- Business rules
- User stories and acceptance criteria
- Assumptions and open questions
- Priorities and traceability

## Guardrails
Do not invent tax treatment, warranty terms, cancellation fees, deposits, customer consent rules, or release policies. Flag them for stakeholder confirmation. Do not collect unnecessary personal information.
