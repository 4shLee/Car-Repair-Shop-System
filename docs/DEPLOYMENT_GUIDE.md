# Deployment & Operations Guide — CRSMS

## 1. Environment Separation
Maintain three strictly isolated environments with separate credentials, databases, storage disks, and `APP_KEY`s:
1. **Local Development** (developer workstation)
2. **Staging** (pre-production verification & backup restore testing)
3. **Production** (live shop system; never touch without explicit approval)

---

## 2. Local Development Prerequisites

### Current Workstation Audit (Observed 2026-12-13)
- **PHP:** `8.3.37` (`C:\xampp\php\php.exe`, TS VS16 x64; prior `8.2.12` backed up at `C:\xampp\php_8.2.12_bak`) — compatible with **Laravel 13** (`^13.0`, `v13.46.0`) in `app/`.
- **Local Stack:** XAMPP on Windows (Apache + PHP 8.3.37 or `php artisan serve`, plus XAMPP MySQL/MariaDB).
- **Composer:** Present at `C:\Users\Student\composer\composer.bat`.
- **Node.js / npm:** `Node v24.15.0`, `npm.cmd 11.12.1` (use `npm.cmd` on Windows PowerShell where `npm.ps1` execution policy is restricted).
- **MySQL / Local Preview:** `app/.env` defaults to SQLite (`database/database.sqlite`) for immediate zero-password local preview; switch `DB_CONNECTION=mysql` and verify your XAMPP MySQL port (`3306` or `3307`) and credentials when testing against XAMPP MySQL/MariaDB.
- **Git:** `2.55.0.windows.5` (initialize repository when scaffolding `app/`).

### Required PHP Extensions (Laravel 13 + MySQL)
`bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `gd`, `hash`, `mbstring`, `openssl`, `pcre`, `pdo`, `pdo_mysql`, `pdo_sqlite`, `session`, `tokenizer`, `xml`, `zip`.

---

## 3. Production Baseline Architecture
- **OS / Web / App:** Linux (Ubuntu LTS), Nginx with TLS/HTTPS, PHP-FPM 8.2/8.3+
- **Database:** MySQL 8.0+ with least-privilege DB user (no `SUPER` or remote root access)
- **Storage:** Private local/object storage for intake photos (`storage/app/private`, never publicly symlinked)
- **Backups:** Automated daily `mysqldump --single-transaction` + encrypted archive of uploaded intake photos replicated off-server

### Mandatory Production Settings
- `APP_ENV=production`
- `APP_DEBUG=false`
- `SESSION_SECURE_COOKIE=true`
- `SESSION_HTTP_ONLY=true`
- `SESSION_SAME_SITE=lax`
- `LOG_CHANNEL=daily` (no credentials, tokens, or raw PII logged)

### Environment Variable Template (`.env.example` — No Secrets)
```dotenv
APP_NAME="Car Repair Shop Management System"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost

LOG_CHANNEL=daily
LOG_LEVEL=info

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=crsms
DB_USERNAME=crsms_app
DB_PASSWORD=

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=false
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

FILESYSTEM_DISK=local
```

---

## 4. CI Pipeline Gates (GitHub Actions / Automated)
Before any merge to main or release artifact build:
1. `composer install --no-interaction --prefer-dist --optimize-autoloader`
2. Code formatting & static analysis (e.g., `./vendor/bin/pint --test`, PHPStan/Larastan if configured)
3. Automated Pest suite (`php artisan test`) against MySQL 8 service container
4. Frontend production build (`npm ci && npm run build`)
5. Security audit (`composer audit`, `npm audit --audit-level=high`)

---

## 5. Release Checklist
1. [ ] Approved release scope and version tag confirmed.
2. [ ] All CI pipeline gates pass.
3. [ ] Pending database migrations reviewed for locking/destructive impact and forward-fix plan documented.
4. [ ] Fresh backup verified immediately prior to deployment.
5. [ ] Deployed to **Staging** and smoke-tested (login, intake, quotation approval, stock issue, payment, release).
6. [ ] Explicit owner/user approval obtained for Production deployment.
7. [ ] Maintenance mode enabled (`php artisan down`), code deployed, `composer install --no-dev --optimize-autoloader`, `npm run build`.
8. [ ] Migrations executed (`php artisan migrate --force`), caches refreshed (`config:cache`, `route:cache`, `view:cache`), PHP-FPM reloaded.
9. [ ] Maintenance mode disabled (`php artisan up`) and non-destructive smoke check verified.

---

## 6. Rollback & Recovery Runbook
- **Application Rollback:** Switch symlink/release directory back to previous verified release artifact, reload PHP-FPM, clear/rebuild caches.
- **Database Migration Recovery:** Do **not** blindly run `migrate:rollback` if live transactions have been written since deploy. Restore pre-deploy MySQL backup or apply an approved forward-fix migration.
- **Backup Restore Drill:** Periodically restore latest production dump + private storage archive to an isolated staging environment and execute core Pest/smoke verification.
- **Credential Rotation:** Rotate `APP_KEY` (with session re-auth impact), DB password, and server SSH keys immediately upon any suspected compromise.
