# AGENTS.md — PMS-live

Instructions for AI coding tools (Claude Code, Codex, Cursor, Copilot, Junie, …) and for people new to the project.
Read this first, then the docs it points to. **Keep it short: point to the docs, do not copy them.**

## What this is
Project management system for LN Worldwide: projects, campaigns (brand tasks per brand / region), tasks with time tracking,
clients with a client portal, employees / teams / org chart, access roles, audit log.

- Laravel 13 · Livewire 4 · Flux (free) · Fortify (sign-in, 2FA) · PHP **8.3+** · MariaDB 10.4+ / MySQL 8 (tests: SQLite in memory)
- Front end: Blade + the mock's own CSS (`resources/css/pms.css`) + small JS (`resources/js/pms.js`); Vite 8 + Tailwind 4.
  Node **20.19+ or 22.12+** is only needed to build (`npm run build`); the site never runs on Node.

## Where the current state is (read these)
| File | What |
|---|---|
| `docs/STATUS.md` | **Running log of every change and decision, newest at the bottom** (Chinese). Start here to see the latest build. |
| `docs/HANDOVER.md` | Run it on XAMPP, demo accounts, which database dump to use, tests. |
| `docs/DEPLOY-STAGING.md` | cPanel staging: setup, `.env`, HTTPS behind Cloudflare, auto-deploy (cron), Node on the server, troubleshooting. |
| `docs/ui-standards.md` | Every decision where the app differs from the mock (`docs/PM-mock.html` is the design source of truth), numbered #1, #2, … |
| `docs/login-system.md` | Sign-in, 2FA, Remember me, lockout, client PIN sign-in. |
| `docs/db-schema.md` | Tables and columns. |
| `git log` | Commit messages explain what and why. |

## Commands
```bash
composer install
cp .env.example .env && php artisan key:generate     # .env.example = XAMPP MariaDB defaults
npm ci && npm run build
php artisan migrate
php artisan test          # SQLite in memory; all tests must pass (295 on 2026-12-01)
php artisan serve         # local; the author uses port 8001
```

## Branches and deploy
- `pms-L` = main branch. `dev-staging` = staging: **the server pulls it every 15 minutes and deploys it by itself**
  (`scripts/deploy.sh`) to https://pms.smartsitecp.com. Anything pushed to `dev-staging` goes live on staging.
- GitHub Actions (`.github/workflows/tests.yml`) runs the tests on every push to `pms-L`, `dev-staging`, `main`.
- Never commit `.env`, `vendor.zip`, `public/*.zip`, `scripts/deploy.env` (all git-ignored).

## Rules that are not obvious from the code
- **Follow the mock** (`docs/PM-mock.html`, classes in `pms.css`). Any difference goes into `docs/ui-standards.md` with a number.
- **Phones never scroll sideways**: list tables become cards (`mcards` / `mrow` / `td.mc`), see ui-standards #3.
- **Timezone is Singapore** (Global Settings › General, `SystemSetting::timezone()`). Stamped times move when it changes;
  times people type in (`campaign_brands.go_live_at`, `deadline_at`, `campaign_rollouts.publish_at`) never do (`App\Support\TimeShift::KEEP`).
- **Every password field** uses `<x-pw-eye for="id" />` inside `.pw-wrap` (`tests/Feature/PasswordEyeTest.php` checks this).
- **Every admin change is written to the Audit log** (`AuditLog::record(action, item, detail)`, detail as `Field: old → new; …`).
  A new action also needs a plain-language sentence in `App\Support\AuditStory`.
- Settings come from `SystemSetting` (Global Settings), not hard-coded: password length, wrong-password limit, session timeout, company name.
- Livewire: **do not name a component method `all()`** (it overrides Livewire's own and made pages slow; see STATUS.md "速度").
- Buttons show a loading state by themselves (`[data-loading]` CSS); do not add custom spinners.
- Database changes = a new migration (never edit an old one); the staging server runs `migrate --force` on deploy.
- **No built-in demo data**: `db:seed` only creates the first System Admin. Real data comes in through Global Settings › Data /
  `php artisan pms:import` (`App\Support\DataPackage`); the sample project + campaign through `pms:sample` (`database/samples/`).
  A new column on users / employees / departments / teams / clients / brands / templates must also be added to DataPackage's export
  and import, or it is lost on the next reset. `PmsDemoSeeder` is for the automated tests only.
- **Designations are rows in the `designations` table, not code** (`App\Models\Designation`). Never write a level code like
  `'HEAD'` or `'S2'` in a rule: ask the row (`Designation::of($code)?->can_lead`, `Designation::codes('company_wide')`,
  `Designation::order($code)` for sorting). A new rule = a new column + DataPackage (only name, colour and order are edited, on the Career Ladder card of Departments; the rules have no screen).
- Export files contain password hashes: never commit one (`storage/app/private/` is git-ignored).

## Known gaps
- `composer lint:check` (pint) and `composer types:check` (phpstan) do not pass on older files yet, so CI only runs the tests.
  Fix a file's style when you touch it; do not reformat the whole project in one unrelated commit.
- Open questions waiting for the owner are marked ❓ in `docs/STATUS.md` and `docs/ui-standards.md`.

## When you finish a change
1. `php artisan test` passes (add tests for new behaviour).
2. Add a dated entry to `docs/STATUS.md` (what changed, why, any migration, test count); update `docs/HANDOVER.md` if setup changed.
3. **Version**: change `VERSION` (small fix = patch 2.0.1, new feature or visible change = minor 2.1.0, big redesign = major 3.0.0) and add a line to `CHANGELOG.md`. Several small changes in one push can share one bump.
4. Commit with a message that says what and why. Push only when the owner asks.
