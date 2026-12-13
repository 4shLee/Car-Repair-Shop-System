# Next Steps & Project Handoff Roadmap — CRSMS

## 1. Current Verified State (As of 2026-12-13)
- **Runtime:** XAMPP PHP `8.3.37` (TS VS16 x64), Laravel `v13.46.0`, Livewire `^4.4`, Tailwind CSS v4 + Vite `v6.4.6`, Pest `v4.7.8`.
- **Database Mode (Current Local Preview):** SQLite (`app/database/database.sqlite`) migrated and seeded with demo records; `app/.env.example` holds the MySQL template.
- **Automated Tests:** **12 passed (123 assertions)** via `php vendor/bin/pest` (in-memory SQLite).
- **GitHub Repository:** Initial commit `2c0827c` pushed to `https://github.com/4shLee/Car-Repair-Shop-System` (`main`).

---

## 2. Recommended Next Steps (In Order)

### Step 1: Connect & Verify XAMPP MySQL (`crsms` & `crsms_test`)
Because the lab workstation's MySQL port `3306` rejected empty/initial `root` credentials during setup, MySQL execution is the top pending verification item:
1. Open `http://localhost/phpmyadmin` in your browser and confirm your MySQL username/password (or create a dedicated `crsms_app` user).
2. Create two empty databases: `crsms` and `crsms_test`.
3. Update `app/.env` to use MySQL:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=crsms
   DB_USERNAME=your_mysql_user
   DB_PASSWORD=your_mysql_password
   ```
4. Run migrations and seeders against MySQL:
   ```powershell
   cd app
   php artisan config:clear
   php artisan migrate --seed
   ```
5. Optionally point `app/.env.testing` to `crsms_test` and re-run `php vendor/bin/pest` to verify `SELECT ... FOR UPDATE` row locking and foreign keys directly on MySQL/MariaDB.

### Step 2: Manual End-to-End Browser & Tablet Walkthrough
Sign in at `http://127.0.0.1:8000` and test the full shop workflow at both desktop (`1280px+`) and tablet (`768px`) widths:
1. **Admin (`admin@crsms.local` / `password`):** Review [Shop Settings](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/resources/views/system/settings.blade.php) and confirm shop name, currency (`PHP`/`₱`), tax mode (`inclusive`/`exclusive`/`none`), tax rate, warranty wording, and photo retention years.
2. **Service Advisor (`advisor@crsms.local`):** Register a customer + vehicle → book bay appointment (test overlapping slot rejection) → record intake & upload photo → create quotation → record partial approval → confirm Job Order is created with approved items only.
3. **Mechanic (`mechanic@crsms.local`):** Confirm only assigned Job Orders appear → transition to `In Progress` → post repair update + supplementary quote request → submit `For Quality Inspection`.
4. **Inventory Staff (`inventory@crsms.local`):** Issue reserved parts to the Job Order → verify `inventory_transactions` ledger → create and receive a Purchase Order.
5. **Advisor / Manager QA & Cashier (`cashier@crsms.local`):** Fail QA once (`Rework Required`) → pass QA (`Completed`) → post Invoice → record partial/deposit payment → pay balance → complete Vehicle Release.
6. **Manager (`manager@crsms.local`):** Test payment refund/void adjustment, stock adjustment, credit-override release, and inspect [Audit Logs](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/resources/views/system/audit-logs.blade.php) & [Reports](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/resources/views/financial/reports.blade.php).

### Step 3: Security & Pre-Deployment Hardening (Before Shared / Staging Use)
1. **Change all demo passwords** seeded by `DatabaseSeeder` before exposing the app on a local network or staging server.
2. **Done (2026-12-13):** Dependency vulnerability & formatting checks verified inside `app/` (`composer audit`: 0 advisories, `npm.cmd audit`: 0 vulnerabilities, `php vendor/bin/pint --test`: passed).
3. Configure production environment variables per [DEPLOYMENT_GUIDE.md](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/docs/DEPLOYMENT_GUIDE.md) (`APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, HTTPS).
4. Execute a non-production database + `storage/app/private` backup and restore drill before go-live.

### Step 4: Future v2 Enhancements (Deferred per ADR-0003)
- Customer self-service portal (online appointment requests, digital quote approval links, service history lookup).
- External Email / SMS notifications for appointment reminders and vehicle-ready alerts.
- Two-factor authentication (MFA) for Administrator, Manager, and Cashier roles.
- Multi-branch workshop & inventory transfer support.

---

## 3. Git Workflow for Ongoing Changes
Whenever you edit code or docs locally and want to push updates to GitHub (`4shLee/Car-Repair-Shop-System`):
```powershell
cd C:\Users\Student\Desktop\car-repair-shop-engineering-skills
git status
git add -A
git commit -m "describe your change"
git push
```
*(Optional: set your real GitHub email locally via `git config --local user.email "your-email@example.com"` so future commits link directly to your `4shLee` GitHub profile.)*
