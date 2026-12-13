---
name: devops-deployment
description: Prepare secure environments, CI/CD, release procedures, deployment, monitoring, backup, and recovery.
---

# DevOps and Deployment

## Purpose
Make releases repeatable, observable, secure, and recoverable.

## Environment separation
Maintain separate local/development, staging, and production environments. Use distinct credentials, databases, storage, and secrets. Never use production customer data in development without explicit lawful authorization and safeguards.

## Local development
The user may use Windows with Laravel Herd. Inspect the machine and project first. Document PHP, Composer, Node/NPM, MySQL, and required extensions. Do not assume XAMPP or Herd is installed.

## CI pipeline
Use GitHub Actions or existing CI tooling to:
- Install dependencies reproducibly.
- Run formatting/lint/static analysis where configured.
- Run automated tests.
- Build frontend assets.
- Audit dependencies where practical.
- Prevent deployment when required checks fail.

Pin or constrain dependencies responsibly and review lockfile changes.

## Production baseline
A typical deployment may use Linux, Nginx, PHP-FPM, MySQL, HTTPS, secure environment variables, and managed object storage/backups. Confirm hosting capabilities before choosing details.

Production controls:
- `APP_DEBUG=false`.
- Correct `APP_ENV=production`.
- Secure secrets and file permissions.
- HTTPS and secure cookies.
- Least-privilege database account.
- Correct writable directories only.
- Queue workers and scheduler configured if used.
- Logs and health checks available.
- Database and file backups automated and off-server.
- Monitoring and alert routing configured.

## Release procedure
1. Confirm approved release scope.
2. Confirm CI checks pass.
3. Review migrations and destructive impact.
4. Verify a current backup and recovery procedure.
5. Deploy to staging and smoke test.
6. Obtain explicit production approval.
7. Deploy using documented steps.
8. Run migrations only after approval.
9. Restart/reload workers as required.
10. Run production smoke checks without exposing sensitive data.
11. Monitor errors and performance.
12. Document release and rollback.

## Rollback and recovery
Document application rollback, database migration recovery, backup restore, file recovery, credential rotation, and incident escalation. A database rollback is not always safe after new writes; define forward-fix or restore strategy per migration.

## Monitoring
Track uptime, application errors, queue failures, disk capacity, database health, backup success, and suspicious authentication events. Avoid sensitive data in logs.

## Required outputs
Maintain `docs/DEPLOYMENT_GUIDE.md`, release checklist, environment variable template without real secrets, and recovery runbook.

## Guardrails
Never deploy, migrate, restore, delete, or alter production resources without explicit user approval. Never put secrets in the repository or output.
