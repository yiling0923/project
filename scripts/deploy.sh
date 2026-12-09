#!/usr/bin/env bash
#
# PMS-live auto-deploy (staging, 2026-12-01). Run by cron every 15 minutes:
#
#   */15 * * * * /bin/bash /home/cpadmin99/public_html/pms.smartsitecp.com/scripts/deploy.sh >/dev/null 2>&1
#
# What it does:
#   1. git fetch the branch. Same commit as now → only "last check" is written, nothing else happens.
#   2. New commit → maintenance mode, update the code, then ONLY what is needed:
#        composer install    when composer.json / composer.lock changed (or vendor/ is missing)
#        npm ci + build      when resources/, package*.json, vite.config.js or composer.lock changed (or no public/build)
#        migrate --force     always (does nothing when there is nothing new)
#        optimize            always
#   3. A step fails → the code goes back to the previous commit (migrations that already ran are NOT undone) and the
#      site comes back up. Every run is written to storage/logs/deploy/ and shown in Global Settings › Deployment.
#
# Manual use (cPanel Terminal):
#   bash scripts/deploy.sh            deploy if there is something new
#   bash scripts/deploy.sh --force    run every step again for the current commit (e.g. after changing .env)
#
# Settings (optional) in scripts/deploy.env (not in git), e.g.:
#   BRANCH=dev-staging
#   PHP_BIN=/opt/cpanel/ea-php83/root/usr/bin/php
#   COMPOSER_BIN=/opt/cpanel/composer/bin/composer
#   NODE_DIR=/opt/alt/alt-nodejs24/root/usr/bin
#   KEEP_LOGS=60

set -u
set -o pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$APP_DIR" || exit 1
[ -f scripts/deploy.env ] && . scripts/deploy.env

BRANCH="${BRANCH:-dev-staging}"
KEEP_LOGS="${KEEP_LOGS:-60}"
LOG_DIR="${DEPLOY_LOG_DIR:-$APP_DIR/storage/logs/deploy}"
FORCE=0
[ "${1:-}" = "--force" ] && FORCE=1

mkdir -p "$LOG_DIR"

# ---------- tools ----------
find_php() {
    local c
    for c in "${PHP_BIN:-}" /opt/cpanel/ea-php84/root/usr/bin/php /opt/cpanel/ea-php83/root/usr/bin/php \
             /opt/alt/php84/usr/bin/php /opt/alt/php83/usr/bin/php "$(command -v php 2>/dev/null)"; do
        [ -n "$c" ] && [ -x "$c" ] || continue
        "$c" -r 'exit(PHP_VERSION_ID >= 80300 ? 0 : 1);' 2>/dev/null && { echo "$c"; return 0; }
    done
    return 1
}
find_composer() {
    local c
    for c in "${COMPOSER_BIN:-}" /opt/cpanel/composer/bin/composer /usr/local/bin/composer "$(command -v composer 2>/dev/null)"; do
        [ -n "$c" ] && [ -f "$c" ] && { echo "$c"; return 0; }
    done
    return 1
}
# Node 20.19+ or 22.12+ (Vite 8 / laravel-vite-plugin 3). Prints the folder that holds node + npm.
find_node_dir() {
    local d
    for d in "${NODE_DIR:-}" "$(dirname "$(command -v node 2>/dev/null)" 2>/dev/null)" \
             /opt/alt/alt-nodejs24/root/usr/bin /opt/alt/alt-nodejs22/root/usr/bin /opt/alt/alt-nodejs20/root/usr/bin \
             /opt/cpanel/ea-nodejs24/bin /opt/cpanel/ea-nodejs22/bin /opt/cpanel/ea-nodejs20/bin; do
        [ -n "$d" ] && [ -x "$d/node" ] || continue
        "$d/node" -e 'const [a,b]=process.versions.node.split(".").map(Number);process.exit((a===20&&b>=19)||(a===22&&b>=12)||a>=23?0:1)' 2>/dev/null \
            && { echo "$d"; return 0; }
    done
    return 1
}

PHP="$(find_php)" || { echo "$(date '+%F %T') deploy: no PHP 8.3+ found (set PHP_BIN in scripts/deploy.env)" >> "$LOG_DIR/cron-errors.log"; exit 1; }
RECORD="$PHP $APP_DIR/scripts/deploy-record.php $LOG_DIR"

# ---------- one run at a time ----------
LOCK="$APP_DIR/storage/framework/deploy.lock"
if command -v flock >/dev/null 2>&1; then
    exec 9>"$LOCK"
    flock -n 9 || exit 0
else
    mkdir "$LOCK.d" 2>/dev/null || exit 0
    trap 'rmdir "$LOCK.d" 2>/dev/null' EXIT
fi

# ---------- check for a new version ----------
NOW="$(date -u +%Y-%m-%dT%H:%M:%SZ)"
FETCH_OUT="$(git fetch --quiet origin "$BRANCH" 2>&1)"
if [ $? -ne 0 ]; then
    $RECORD check "checked_at=$NOW" "branch=$BRANCH" "status=fetch_failed" "message=$FETCH_OUT"
    exit 1
fi
LOCAL="$(git rev-parse HEAD)"
REMOTE="$(git rev-parse "origin/$BRANCH")"

if [ "$LOCAL" = "$REMOTE" ] && [ $FORCE -eq 0 ]; then
    $RECORD check "checked_at=$NOW" "branch=$BRANCH" "status=up_to_date" "local=$LOCAL" "remote=$REMOTE"
    exit 0
fi
# The same commit failed before: do not try it every 15 minutes. Waits for a new commit (or --force).
FAILED_FILE="$LOG_DIR/failed-commit"
if [ $FORCE -eq 0 ] && [ -f "$FAILED_FILE" ] && [ "$(cat "$FAILED_FILE")" = "$REMOTE" ]; then
    $RECORD check "checked_at=$NOW" "branch=$BRANCH" "status=waiting_fix" "local=$LOCAL" "remote=$REMOTE"
    exit 0
fi

# ---------- deploy ----------
STAMP="$(date -u +%Y%m%d-%H%M%S)"
LOG="$LOG_DIR/$STAMP.log"
COMMITS="$LOG_DIR/$STAMP.commits"
START_TS="$(date +%s)"
STEPS=""
FAILED_STEP=""
ROLLED_BACK=0
WARN=""

exec 3>&1
exec >>"$LOG" 2>&1

say()  { echo "[$(date '+%F %T')] $*"; }
step() { STEPS="$STEPS$1:$2,"; }

$RECORD check "checked_at=$NOW" "branch=$BRANCH" "status=deploying" "local=$LOCAL" "remote=$REMOTE"

say "Deploy $BRANCH ${LOCAL:0:7} → ${REMOTE:0:7}  (force=$FORCE)"
say "PHP: $PHP ($("$PHP" -r 'echo PHP_VERSION;'))"
git log --format='%H%x1f%h%x1f%s%x1f%an%x1f%cI' "$LOCAL..$REMOTE" > "$COMMITS" 2>/dev/null
if [ "$LOCAL" != "$REMOTE" ] && ! git merge-base --is-ancestor "$LOCAL" "$REMOTE"; then
    WARN="The branch was rewritten (force-push): ${LOCAL:0:7} is not part of the new history."
    say "WARNING: $WARN"
fi
CHANGED="$(git diff --name-only "$LOCAL" "$REMOTE")"
say "Files changed: $(printf '%s' "$CHANGED" | grep -c . || true)"

changed() { printf '%s\n' "$CHANGED" | grep -Eq "$1"; }

# cPanel writes its PHP-version block into .htaccess files that are in git. Keep it across the update.
CPANEL_RE='^# php -- BEGIN cPanel-generated handler'
save_cpanel_blocks() {
    local f
    for f in .htaccess public/.htaccess; do
        rm -f "$LOG_DIR/.cpanel-${f//\//_}"
        [ -f "$f" ] && grep -q "$CPANEL_RE" "$f" && \
            sed -n '/^# php -- BEGIN cPanel-generated handler/,/^# php -- END cPanel-generated handler/p' "$f" > "$LOG_DIR/.cpanel-${f//\//_}"
    done
}
restore_cpanel_blocks() {
    local f b
    for f in .htaccess public/.htaccess; do
        b="$LOG_DIR/.cpanel-${f//\//_}"
        [ -s "$b" ] && [ -f "$f" ] && ! grep -q "$CPANEL_RE" "$f" && { cat "$b"; echo; cat "$f"; } > "$f.tmp" && mv "$f.tmp" "$f"
        rm -f "$b"
    done
}

artisan() { "$PHP" artisan "$@" --no-interaction; }

run_composer() {
    local c
    c="$(find_composer)" || { say "composer not found (set COMPOSER_BIN)"; return 1; }
    say "composer install"
    "$PHP" "$c" install --no-dev --optimize-autoloader --no-interaction --no-progress 2>&1
}

run_build() {
    local d
    d="$(find_node_dir)" || return 2
    say "npm ci + build with Node $("$d/node" -v)"
    ( export PATH="$d:$PATH"; npm ci --no-audit --no-fund && npm run build ) 2>&1 || return 1
    rm -rf node_modules
}

finish() {   # $1 = success | failed | warning
    local status="$1" end dur
    artisan up >/dev/null 2>&1
    end="$(date +%s)"; dur=$((end - START_TS))
    say "Result: $status in ${dur}s"
    if [ "$status" = failed ]; then echo "$REMOTE" > "$FAILED_FILE"; else rm -f "$FAILED_FILE"; fi
    exec 1>&3 2>&3
    $RECORD run "id=$STAMP" "started_at=$NOW" "finished_at=$(date -u +%Y-%m-%dT%H:%M:%SZ)" "duration=$dur" \
        "branch=$BRANCH" "from=$LOCAL" "to=$REMOTE" "live=$(git rev-parse HEAD)" "status=$status" \
        "failed_step=$FAILED_STEP" "rolled_back=$ROLLED_BACK" "steps=$STEPS" "warning=$WARN" "forced=$FORCE" \
        "files_changed=$(printf '%s' "$CHANGED" | grep -c . || true)" "log=$STAMP.log" "commits_file=$COMMITS"
    $RECORD check "checked_at=$(date -u +%Y-%m-%dT%H:%M:%SZ)" "branch=$BRANCH" "status=$status" "local=$(git rev-parse HEAD)" "remote=$REMOTE"
    rm -f "$COMMITS"
    # keep the newest $KEEP_LOGS run logs
    ls -1t "$LOG_DIR"/*.log 2>/dev/null | grep -v cron-errors | tail -n +$((KEEP_LOGS + 1)) | xargs -r rm -f
}

rollback() {   # back to the commit that was live before this run
    say "ROLLBACK to ${LOCAL:0:7}"
    save_cpanel_blocks
    git reset --hard "$LOCAL" && restore_cpanel_blocks
    if [ "$NEED_COMPOSER" = 1 ]; then run_composer || say "composer install after rollback failed"; fi
    artisan optimize:clear; artisan optimize
    ROLLED_BACK=1
}

NEED_COMPOSER=0
[ $FORCE -eq 1 ] || changed '^composer\.(json|lock)$' || [ ! -f vendor/autoload.php ] && NEED_COMPOSER=1
NEED_BUILD=0
[ $FORCE -eq 1 ] || changed '^(resources/|package(-lock)?\.json$|vite\.config\.js$|composer\.lock$)' || [ ! -f public/build/manifest.json ] && NEED_BUILD=1

[ -f vendor/autoload.php ] && artisan down --retry=30 && say "maintenance mode on"

say "git: update to ${REMOTE:0:7}"
save_cpanel_blocks
if git reset --hard "$REMOTE"; then
    restore_cpanel_blocks; step git ok
else
    restore_cpanel_blocks; step git failed; FAILED_STEP=git; finish failed; exit 1
fi

if [ $NEED_COMPOSER = 1 ]; then
    if run_composer; then step composer ok; else step composer failed; FAILED_STEP=composer; rollback; finish failed; exit 1; fi
else
    step composer skipped
fi

if [ $NEED_BUILD = 1 ]; then
    run_build; rc=$?
    if [ $rc -eq 0 ]; then step build ok
    elif [ $rc -eq 2 ]; then step build no_node; WARN="${WARN:+$WARN }Front-end files changed but no Node 22.18+/24.11+ was found: upload public/build by hand (or set NODE_DIR)."; say "WARNING: no suitable Node, build skipped"
    else step build failed; FAILED_STEP=build; rollback; finish failed; exit 1
    fi
else
    step build skipped
fi

say "migrate"
if artisan migrate --force; then step migrate ok; else step migrate failed; FAILED_STEP=migrate; rollback; finish failed; exit 1; fi

say "optimize"
artisan optimize:clear
if artisan optimize; then step optimize ok; else step optimize failed; FAILED_STEP=optimize; rollback; finish failed; exit 1; fi

if [ -n "$WARN" ]; then finish warning; else finish success; fi
exit 0
