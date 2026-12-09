# PMS-live — handover for review (updated 2026-12-01)

Laravel 13 · Livewire 4 · PHP 8.3+ · MariaDB · Node 20.19+ / 22.12+ (build only). Branches: `pms-L` (main), `dev-staging` (staging: https://pms.smartsitecp.com, see `docs/DEPLOY-STAGING.md`). What changed, as a table: `docs/reports/PMS-changes-review-2026-11-25.pdf`.

## 1. Run it on XAMPP

1. Start **Apache** and **MySQL (MariaDB)** in the XAMPP control panel. Use **PHP 8.3 or newer** (`php -v`) and **Node 20.19+ or 22.12+** (`node -v`; 24 is best). Node is only used by `npm run build`, never to serve the site.
2. Get the code: `git clone https://github.com/lowcw/PMS-live.git` then `git checkout pms-L`.
3. In the project folder:
   ```
   composer install
   copy .env.example .env
   php artisan key:generate
   npm install
   npm run build
   ```
   `.env.example` already has the XAMPP defaults: MariaDB, `127.0.0.1`, port **3306**, user `root`, **no password**, database `pms`. Mail is `log` (nothing is sent; see `storage/logs`).
4. Create the database and load the data (pick ONE way):
   - **A. Import the dump (same data as the author's machine).** phpMyAdmin → Import → choose a file from `database/dumps/`, or in a terminal:
     ```
     mysql -u root < database/dumps/pms-xampp-mariadb-10.4-compatible.sql
     ```
     The file creates the database `pms` by itself.
   - **B. Build it from the code, then import your own data (2026-12-01: no built-in demo data any more).**
     ```
     mysql -u root -e "CREATE DATABASE IF NOT EXISTS pms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
     php artisan migrate --force
     php artisan db:seed --force                       # only the first System Admin "admin"; its temporary password is printed once
     php artisan pms:import pms-export-….json --check  # an export from Global Settings › Data (ask the owner for the file)
     php artisan pms:import pms-export-….json          # departments, roles, employees, clients, teams, brands, templates
     php artisan pms:sample                            # optional: the Christmas 2026 sample project + campaign
     ```
     Or sign in as `admin` and do the import in **Global Settings › Data**. An export file has password hashes: never commit it.
5. `php artisan serve` → open http://127.0.0.1:8000 (or point an Apache virtual host at `public/`).

## 2. Which database file?

| File | Use it when |
|---|---|
| `database/dumps/pms-mariadb-10.11.sql` | **Main file**: MariaDB 10.11 (the author's own). |
| `database/dumps/pms-xampp-mariadb-10.4-compatible.sql` | **For the reviewer on XAMPP** (older MariaDB, e.g. 10.4). Same data. |

Both dumps contain the schema, all demo data, and the Showcase projects / campaigns. They do **not** contain login sessions or cache. Passwords inside are bcrypt hashes, not readable text.
Note: `composer.json` pins the platform to PHP 8.3 (`config.platform.php`), so `composer install` picks Symfony 7.4 LTS and runs on PHP 8.3 and 8.4 alike. In the XAMPP dump the `uuid` columns are `char(36)` (MariaDB's own `uuid` type only exists from 10.7), which is the same column Laravel creates when it migrates on MariaDB below 10.7.

## 3. Sign-in (demo data)

- **Staff**: http://127.0.0.1:8000/login — username + password. **Password for 59 demo accounts: `demo1234`**.
  - System Admin `tang` · CEO `ahfa` · GM `leon.ong` · Product Team `joe.ho`, `ee.xin` · Team lead `gan.siong.yi` · Staff `gary`, `ivan`, `chris` · Partner `designer.a`, `aaron.tan`.
  - Two accounts have a password the author set: `low.low` (staff) and `orchid.minhanh` (client) → use **Reset password** (Employees / Clients, as `tang`).
- **Clients**: http://127.0.0.1:8000/client/login — username + **6-digit PIN** (valid 7 days), then they choose their own password. Demo clients: `merlion.jasmine`, `merlion.darren` (password `demo1234`); `orchid.quocbao`, `sje.linh`, `straits.hafiz` (first sign-in; if the PIN has expired, use **Reset password** on the Clients page to get a new 6-digit PIN).
- The real `.env` (APP_KEY, any mail password) is **not** in git. Make your own with `php artisan key:generate`.

## 4. Tests

```
php artisan test
```
(uses SQLite in memory, no MariaDB needed): **295 tests, all pass** (2026-12-01). The old `ClientWorkTest::test_tabs_follow_meridian` failure was the UTC timezone; it passes since the switch to Singapore time.

## 5. Since 2026-11-25

- **Timezone: Singapore** (`Asia/Singapore`). The first `php artisan migrate` after 2026-12-01 moves the times the system saved in UTC once to Singapore time (migration `2026_12_01_000003`); times people typed in (go-live, deadlines) stay as typed. Change it later in **Global Settings › General**.
- **Global Settings** has 4 tabs: General (company, help contact, timezone, employee numbers), Security (2FA, session timeout, shortest password, wrong passwords allowed), System (server info + health checks), Deployment (auto-deploy history).
- **Audit log** and **deployments** explain each entry in everyday words (`App\Support\AuditStory`, `Deployments::story`).
- **Build**: plain Vite 8 (`vite-plus` removed), so `npm run build` works on Node 20.19+.
- **Staging / live**: every route is forced to https when `APP_URL` starts with `https://`; behind Cloudflare set `TRUSTED_PROXIES=cloudflare`. Auto-deploy: `scripts/deploy.sh` (cron, step 11 of `docs/DEPLOY-STAGING.md`).
- Day-by-day notes (Chinese): `docs/STATUS.md`.
