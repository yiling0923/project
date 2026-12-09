# Deploy PMS-live to staging (cPanel)

Branch: `dev-staging` · Domain: `pms.smartsitecp.com`.

PMS-live is **one Laravel app**: staff pages, client portal (`/client/login`, `/portal`) and the JSON API (`/api/...`, `/sync`) all run on the same domain and share one sign-in session. **You need one sub-domain.** No separate frontend / admin / backend domains.

| What | Path |
|---|---|
| Project folder (git pulls here) | `/home/cpadmin99/public_html/pms.smartsitecp.com` |
| **Document root of the sub-domain** | `/home/cpadmin99/public_html/pms.smartsitecp.com/public` |

> The document root **must** be the `public` folder. The project root has an `.htaccess` that denies all web access (it protects `.env`, `.git`, `database/dumps` because the folder sits inside `public_html`, which the main domain `smartsitecp.com` serves). If the sub-domain points at the project root you will get **403 Forbidden**.

---

## 1. Server requirements (cPanel)

| Item | Where in cPanel | Value |
|---|---|---|
| PHP version | **MultiPHP Manager** → tick `pms.smartsitecp.com` → PHP 8.3 (8.4 also fine) | `ea-php83` |
| PHP extensions | **Select PHP Version → Extensions** (CloudLinux) or **EasyApache 4** (WHM) | pdo_mysql, mbstring, openssl, tokenizer, ctype, fileinfo, iconv, intl, dom, xml, curl, bcmath (json, filter, session, hash are built in) |
| PHP settings | **MultiPHP INI Editor** → the sub-domain | `upload_max_filesize = 16M`, `post_max_size = 20M`, `memory_limit = 256M`, `max_execution_time = 60` |
| Database | **MySQL® Databases** | MariaDB 10.4+ (10.7+ ideal) or MySQL 8.0+ |
| Terminal | **Terminal** (or SSH) | needed for git, composer, artisan |
| Composer | usually pre-installed on cPanel | `composer -V` |
| Node.js | **optional**: only for building CSS / JS on the server (auto-deploy). **20.19+ or 22.12+** (24 best), see step 6b. Without it, build on your PC (step 6). | `node -v` |
| Cron job | **Cron Jobs**: one job for the auto-deploy (step 11). The app itself has no scheduled tasks. | `*/15 * * * *` |
| Queue worker | **not needed** (nothing is queued) | |
| SSL | **SSL/TLS Status** → Run AutoSSL | |

---

## 2. DNS

- DNS hosted on this cPanel: creating the domain (step 3) adds the record by itself.
- DNS hosted elsewhere (Cloudflare, registrar...): add **A record** `pms` → the cPanel server's IP (cPanel home page, right column "Shared IP Address"). If Cloudflare: set it to *DNS only* (grey cloud) until AutoSSL has issued the certificate.

## 3. Create the sub-domain

cPanel → **Domains** → **Create A New Domain**
1. Domain: `pms.smartsitecp.com`
2. **Untick** "Share document root (/home/cpadmin99/public_html) with smartsitecp.com"
3. Document Root: `public_html/pms.smartsitecp.com/public`
4. Submit. cPanel creates the (empty) folder `.../pms.smartsitecp.com/public`.

Then **Domains** → toggle **Force HTTPS Redirect** on for the sub-domain (after SSL is issued).

## 4. Get the code (Terminal)

Check which PHP the terminal uses (it can differ from the website's PHP):
```bash
php -v
ls /opt/cpanel/ | grep ea-php        # available EasyApache PHP versions
```
If `php -v` is not 8.3+, use the full path in every command below, e.g. `/opt/cpanel/ea-php83/root/usr/bin/php` (CloudLinux: `/opt/alt/php83/usr/bin/php`). Tip:
```bash
alias php=/opt/cpanel/ea-php83/root/usr/bin/php
```

The repository is private, so the server needs read access. Recommended: a **deploy key**:
```bash
ssh-keygen -t ed25519 -f ~/.ssh/pms_deploy -N "" -C "pms-staging"
cat ~/.ssh/pms_deploy.pub        # GitHub → repo → Settings → Deploy keys → Add (read-only)
cat >> ~/.ssh/config <<'EOF'
Host github-pms
  HostName github.com
  User git
  IdentityFile ~/.ssh/pms_deploy
  IdentitiesOnly yes
EOF
chmod 600 ~/.ssh/config
ssh -T github-pms                # "successfully authenticated" = OK
```

The folder already exists (cPanel made `public/`), so `git clone` into it fails. Use init + fetch instead:
```bash
cd /home/cpadmin99/public_html/pms.smartsitecp.com
git init
git remote add origin git@github-pms:lowcw/PMS-live.git
git fetch origin dev-staging
git checkout -t origin/dev-staging
```

## 5. PHP packages

```bash
cd /home/cpadmin99/public_html/pms.smartsitecp.com
composer install --no-dev --optimize-autoloader --no-interaction
# if composer runs on the wrong PHP:
# /opt/cpanel/ea-php83/root/usr/bin/php /opt/cpanel/composer/bin/composer install --no-dev --optimize-autoloader --no-interaction
```

## 6. Front-end files (`public/build`)

`public/build` is not in git. Build on your PC and upload it:
```powershell
cd C:\xampp\htdocs\PMS-live
npm install
npm run build
Compress-Archive -Path public\build -DestinationPath $env:USERPROFILE\Desktop\pms-build.zip -Force
```
cPanel **File Manager** → `public_html/pms.smartsitecp.com/public` → Upload `pms-build.zip` → right-click → **Extract** → you must end up with `public/build/manifest.json`. Delete the zip.
Repeat this whenever `resources/css` or `resources/js` change, **or** set up Node on the server (6b) and let the server build it.

## 6b. Node on the server (optional)

Node is only used for `npm ci && npm run build`; the site never runs on Node. Needed version: **20.19+ or 22.12+** (Vite 8; 24 is best).
Node is not chosen per folder in cPanel: the auto-deploy uses `NODE_DIR` from `scripts/deploy.env`, and your Terminal uses whatever is first on `PATH`.
Do **not** use cPanel's *Setup Node.js App* page: that is for sites that run on Node.

1. Look for a Node the host already installed:
   ```bash
   for n in /opt/alt/alt-nodejs*/root/usr/bin/node /opt/cpanel/ea-nodejs*/bin/node ~/.nvm/versions/node/*/bin/node; do [ -x "$n" ] && echo "$n  $($n -v)"; done
   ```
   Any line with **v20.19+ / v22.12+ / v24** is fine: its folder (without `/node`) is your `NODE_DIR`. `deploy.sh` already checks the `/opt/alt` and `/opt/cpanel` folders by itself.
2. None, or too old? With WHM (root): `dnf install -y ea-nodejs22` (or WHM → EasyApache 4 → Customize → Additional Packages). Without root, install it for your account only:
   ```bash
   ldd --version | head -1      # needs glibc 2.28+ (AlmaLinux / Rocky 8+). 2.17 = CentOS 7: Node 20+ will not run, build on your PC.
   curl -o- https://raw.githubusercontent.com/nvm-sh/nvm/v0.40.3/install.sh | bash
   source ~/.bashrc
   nvm install 22               # or: nvm install 20 (gives the newest 20.x)
   nvm alias default 22
   ```
3. Tell the auto-deploy which Node to use (cron does not load nvm):
   ```bash
   cd /home/cpadmin99/public_html/pms.smartsitecp.com
   echo "NODE_DIR=$(dirname "$(nvm which 22)")" >> scripts/deploy.env     # or the /opt/... folder from 1.
   cat scripts/deploy.env
   ```
   After a newer `nvm install`, update that path.
4. Optional: use the same Node in the Terminal whenever you are in the project folder (add once to `~/.bashrc`):
   ```bash
   cat >> ~/.bashrc <<'EOF'
   # PMS: use NODE_DIR from scripts/deploy.env inside pms.smartsitecp.com
   pms_node() {
     case "$PWD" in /home/cpadmin99/public_html/pms.smartsitecp.com*)
       d=$(grep -s '^NODE_DIR=' /home/cpadmin99/public_html/pms.smartsitecp.com/scripts/deploy.env | tail -1 | cut -d= -f2)
       [ -n "$d" ] && case ":$PATH:" in *":$d:"*) ;; *) export PATH="$d:$PATH";; esac ;;
     esac
   }
   cd() { builtin cd "$@" && pms_node; }
   pms_node
   EOF
   source ~/.bashrc
   ```
5. Check: `node -v`, then `npm ci && npm run build` → `public/build/manifest.json` exists. In **Global Settings › Deployment** the step *Front-end build* then shows **Done** instead of *No Node.js*.

## 7. Database

cPanel → **MySQL® Databases**
1. Create database: e.g. `cpadmin99_pmsstg`
2. Create user: e.g. `cpadmin99_pmsstg` with a strong password
3. **Add User To Database** → **ALL PRIVILEGES**

Import the demo data. Use the **XAMPP-compatible dump** (works on every MariaDB 10.4+). The dump creates a database called `pms`, which a cPanel user may not do, so strip those two lines while importing:
```bash
cd /home/cpadmin99/public_html/pms.smartsitecp.com
mysql --version
sed -e '/^CREATE DATABASE/d' -e '/^USE `pms`;/d' database/dumps/pms-xampp-mariadb-10.4-compatible.sql \
  | mysql -u cpadmin99_pmsstg -p cpadmin99_pmsstg
```
(phpMyAdmin instead: delete the `CREATE DATABASE ...` and ``USE `pms`;`` lines from the file first, then select the database → Import.)

Your own data instead of the demo data: skip the import, then after step 8 run `php artisan migrate --force` and import an export
(see **Reset staging with your own data** below).

## 8. `.env`

```bash
cd /home/cpadmin99/public_html/pms.smartsitecp.com
cp .env.example .env
nano .env
```
Change these lines:
```dotenv
APP_NAME="PMS-live"
APP_ENV=staging
APP_DEBUG=false
APP_URL=https://pms.smartsitecp.com

LOG_LEVEL=warning

DB_CONNECTION=mariadb          # mysql if the server runs MySQL 8
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=cpadmin99_pmsstg
DB_USERNAME=cpadmin99_pmsstg
DB_PASSWORD="the-db-password"

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=sync
CACHE_STORE=database

# "Forgot password" sends email. cPanel → Email Accounts → create no-reply@smartsitecp.com
MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=mail.smartsitecp.com
MAIL_PORT=465
MAIL_USERNAME=no-reply@smartsitecp.com
MAIL_PASSWORD="the-mailbox-password"
MAIL_FROM_ADDRESS="no-reply@smartsitecp.com"
MAIL_FROM_NAME="PMS-live"

# The site is behind Cloudflare: trust its forwarded headers (real visitor IP + https)
TRUSTED_PROXIES=cloudflare

# Auto-deploy (step 11)
DEPLOY_BRANCH=dev-staging
DEPLOY_EVERY_MINUTES=15
```
(Port 587 instead: `MAIL_SCHEME=smtp`, `MAIL_PORT=587`.)

> **Timezone:** the system runs on **Singapore time** (Asia/Singapore). Change it later in **Global Settings › General › Timezone**, not in `.env`. On the first `php artisan migrate` after this update, the times the system saved earlier in UTC are moved once to Singapore time, so they still show the right moment.

> **HTTPS everywhere:** with `APP_URL=https://...` every link the app builds is `https://` (otherwise the browser blocks `/sync` and Livewire buttons as "Mixed Content"), and **every `http://` request is redirected to `https://`** (301; 308 for forms) with an HSTS header. Locally (`APP_URL=http://...`) nothing changes. In Cloudflare → SSL/TLS use **Full (strict)**, not *Flexible* (AutoSSL already gives the server a valid certificate), and turn on **Edge Certificates → Always Use HTTPS**.

## 9. Finish with artisan

```bash
cd /home/cpadmin99/public_html/pms.smartsitecp.com
chmod 600 .env
chmod -R 775 storage bootstrap/cache
php artisan key:generate --force
php artisan migrate --force          # with the dump imported: "Nothing to migrate"
php artisan optimize                 # caches config, routes, views, events
```

## 10. Check

| Open | Expect |
|---|---|
| `https://pms.smartsitecp.com/up` | green "Application up" |
| `https://pms.smartsitecp.com/login` | staff sign-in page with styles |
| `https://pms.smartsitecp.com/client/login` | client sign-in page |
| `https://smartsitecp.com/pms.smartsitecp.com/.env` | **403 Forbidden** (must NOT download) |

Sign in as `tang` / `demo1234` (System Admin). Other demo accounts: `docs/HANDOVER.md` §3.
Errors: `storage/logs/laravel.log`.

> **Staging is on the public internet and every demo account uses `demo1234`.** After testing, change at least `tang`'s password (My profile), or protect the site: cPanel → **Directory Privacy** → `public_html/pms.smartsitecp.com/public` → password-protect.

## 11. Auto-deploy (cron every 15 minutes)

`scripts/deploy.sh` checks GitHub for a new commit on `dev-staging`. Nothing new → it only notes the check. New commit →
maintenance mode, update the code, then only what is needed (`composer install` when `composer.lock` changed; `npm ci` + build when
`resources/` or the npm files changed), `migrate --force`, `optimize`, site back up. **A failing step puts the previous version back**
(migrations that already ran are not undone) and that commit is not tried again until a new commit arrives.
Every run is shown in **Global Settings › Deployment** (`/global-settings/deployments`, System Admin) with its commits, steps and full output.

1. Optional settings, only if the script cannot find the tools by itself:
   ```bash
   cd /home/cpadmin99/public_html/pms.smartsitecp.com
   cat > scripts/deploy.env <<'EOF'
   BRANCH=dev-staging
   PHP_BIN=/opt/cpanel/ea-php83/root/usr/bin/php
   # COMPOSER_BIN=/opt/cpanel/composer/bin/composer
   # NODE_DIR=/opt/alt/alt-nodejs24/root/usr/bin
   EOF
   ```
   (`scripts/deploy.env` is not in git.) Without Node 20.19+ / 22.12+ (24 recommended) on the server, code still deploys but a front-end change is
   marked **"Deployed with a warning"**: set up Node (step 6b) or upload `public/build` by hand (step 6).
2. Run it once by hand and check Global Settings › Deployment:
   ```bash
   bash scripts/deploy.sh --force
   cat storage/logs/deploy/last-check.json
   ```
3. cPanel → **Cron Jobs** → Add New Cron Job:
   - Common Settings: **Once Per Fifteen Minutes** (`*/15 * * * *`)
   - Command:
     ```
     /bin/bash /home/cpadmin99/public_html/pms.smartsitecp.com/scripts/deploy.sh >/dev/null 2>&1
     ```
   cron uses the same `~/.ssh` deploy key as the Terminal, so `git fetch` works without a password.

Run every step again for the current commit (e.g. after changing `.env`, or to retry a failed commit): `bash scripts/deploy.sh --force`.

---

## Updating staging by hand (without cron)

```bash
cd /home/cpadmin99/public_html/pms.smartsitecp.com
bash scripts/deploy.sh
```
Or step by step:
```bash
php artisan down
git pull origin dev-staging
composer install --no-dev --optimize-autoloader --no-interaction
php artisan migrate --force
php artisan optimize:clear && php artisan optimize
php artisan up
```
If CSS / JS changed: redo step 6.

## Reset staging with your own data

**Global Settings › Data** (System Admin) exports Departments, Designations, Access Roles, Employees (with Reports to, so the
Organization Chart comes back), Clients and their people, Teams, Brands and Templates to one `.json` file, and imports it back
(Check first, then Import). The same from the Terminal:
```bash
cd /home/cpadmin99/public_html/pms.smartsitecp.com
mysqldump -u cpadmin99_pmsstg -p cpadmin99_pmsstg > ~/pms-staging-backup-$(date +%F).sql   # 1. full backup
php artisan pms:export ~/pms-export-$(date +%F).json                                     # 2. export (outside public_html!)
php artisan down
php artisan migrate:fresh --force                                                        # 3. EMPTY the database (projects, campaigns, history too)
php artisan pms:import ~/pms-export-YYYY-MM-DD.json --check                              # 4. check, then
php artisan pms:import ~/pms-export-YYYY-MM-DD.json                                      #    import
php artisan pms:sample                                                                   # 5. optional: Christmas 2026 sample
php artisan optimize:clear && php artisan optimize && php artisan up
```
`migrate:fresh` is refused when `APP_ENV=production`. The export has password hashes: keep it in your home folder (never under
`public_html`) and delete it when done. Everyone keeps their password; two-factor setups and Remember me devices start over.

## Troubleshooting

| Symptom | Cause / fix |
|---|---|
| 403 on the whole sub-domain | Document root is the project root, not `.../public` (Domains → Manage → change document root). |
| 500 error, blank page | `storage/logs/laravel.log`; usually `.env` DB details, missing `APP_KEY`, or `storage` not writable. |
| "Vite manifest not found" | `public/build/manifest.json` missing → step 6. |
| composer: "requires php >=8.4" | You are on an old commit; `dev-staging` pins PHP 8.3. `git pull` again. |
| composer: wrong PHP version | Run composer with the full PHP path (step 5). |
| Page has no styles | `APP_URL` must be `https://pms.smartsitecp.com`, then `php artisan optimize`. |
| Changed `.env` but no effect | `php artisan optimize:clear && php artisan optimize`. |
| Sign-in loops back to the login page | `SESSION_SECURE_COOKIE=true` needs HTTPS: finish SSL first. |
| Account switched off after too many wrong passwords (3 by default, **Global Settings › Security**) | `php artisan pms:account-on <username>` |
| Console: "Mixed Content … requested an insecure resource http://…/sync", buttons do nothing | `APP_URL` must start with `https://` and `TRUSTED_PROXIES=cloudflare`, then `php artisan optimize:clear && php artisan optimize`. |
| Global Settings › Deployment: "No check for more than 30 minutes" | Cron job missing or failing: cPanel → Cron Jobs; `storage/logs/deploy/cron-errors.log`; run `bash scripts/deploy.sh` by hand to see the error. |
| Global Settings › Deployment: "Could not reach GitHub" | Deploy key / `~/.ssh/config` (`ssh -T github-pms`). |
| Global Settings › Deployment: "Waiting for a fix" | The newest commit failed (see its output). Push a fix, or `bash scripts/deploy.sh --force` to retry. |
| Deployment step *Front-end build*: **No Node.js** | No Node 20.19+ / 22.12+ found: step 6b, or upload `public/build` by hand (step 6). |
| `npm ci` / build: "Unsupported engine" or `SyntaxError` | Node is older than 20.19: `node -v`, then step 6b. |
