# Phase 8E release procedure | 31 December 2026

**Hold production.** This procedure supersedes older deployment instructions for existing installations. Never regenerate APP_KEY. Never run migrate:fresh, seed production, or import test data.

## Before merging

1. Check auto-deploy triggers, branch rules, webhooks and hosting Git integrations with the owner. Disable automatic production publication before merging. Confirm both DNS names, TLS, proxy Host forwarding, PHP 8.4 extensions, Node 22.23.1, persistent Next process, MariaDB version, disk, queues and maintenance controls on the actual host. A local build with a read-only fixture cannot verify cPanel or production data.
2. Require both green jobs and review for the exact PR #7 head. The frontend checks use a production build and loopback Host requests. The backend checks audit Composer, upgrade a legacy MariaDB fixture and compare an independent re-dump. They do not certify production recovery.
3. Once reviewed and authorized, mark #7 ready. Merge #7 into integration/parity-phase-2 first. Check that #6 now contains the approved changes, resolve any base drift, rerun both jobs on its new head and verify approvals. Only then merge #6 into main with owner permission. Record the resulting main SHA, verify push CI and build from that exact SHA. Stop for any failed audit or unexpected diff. Never deploy a PR branch.

## Production recovery gate

Use a protected shell outside the web root. Require an encrypted backup volume, off-host copy and separate isolated restore server matching MariaDB. Supply variables from the hosting inventory. Use permission-restricted MariaDB option files. Stop all writers including workers, scheduled jobs and uploads and retain the write freeze through snapshot and cutover. Confirm the database is dedicated to this site. Keep the prior release, private storage, uploads, secured environment, encryption key, supervisor and proxy settings together. Do not send secrets to GitHub.

```bash
set -euo pipefail
umask 077
: "${BACKUP:?}" "${LIVE_CNF:?}" "${DB_NAME:?}" "${CURRENT:?}" "${SHARED:?}" "${OFFSITE:?}"
mkdir "$BACKUP"
cd "$BACKUP"
mariadb-dump --defaults-extra-file="$LIVE_CNF" --single-transaction --quick --hex-blob --order-by-primary --skip-comments --routines --events --triggers "$DB_NAME" > db.sql
tar -czf files.tgz --transform='s,^\.,release,' -C "$(realpath "$CURRENT")" .
tar -czf shared.tgz -C "$(realpath "$SHARED")" .
sha256sum db.sql files.tgz shared.tgz > SHA256SUMS
rsync -a ./ "$OFFSITE/"
```

Verify shared paths and symlinks before capture. Include any external media or configuration separately. From the independent offsite copy on an isolated host with outbound jobs and event scheduler disabled, use a fresh, empty directory and a restore-only account with no production access.

```bash
set -euo pipefail
umask 077
: "${RESTORE_CNF:?}" "${DB_NAME:?}"
sha256sum -c SHA256SUMS
mkdir restored shared
tar -xzf files.tgz -C restored
tar -xzf shared.tgz -C shared
mariadb --defaults-extra-file="$RESTORE_CNF" -e "CREATE DATABASE \`$DB_NAME\`"
mariadb --defaults-extra-file="$RESTORE_CNF" "$DB_NAME" < db.sql
mariadb-check --defaults-extra-file="$RESTORE_CNF" "$DB_NAME"
mariadb-dump --defaults-extra-file="$RESTORE_CNF" --single-transaction --quick --hex-blob --order-by-primary --skip-comments --routines --events --triggers "$DB_NAME" > verify.sql
cmp db.sql verify.sql
```

Compare media hashes, roles, article counts, approval flags, settings, migration ledger and OAuth decryption. Bind the candidate exclusively to the restored DB and isolated storage with mail, publishing jobs, tracking and paid services disabled. Clear copied config caches before boot. Run the migration commands below and repeat inventory and access checks. Record snapshot ID, time, checksums, restore duration and independent sign-off outside Git. Rehearse switching back. Repeat backup for final cutover if writes resumed.

## Google readiness

Use https://meritlives.com for SEO_ORIGIN, FRONTEND_URL and NEXT_PUBLIC_SITE_URL. Set APP_URL to https://api.meritlives.com. Register https://api.meritlives.com/auth/google/callback exactly. Follow backend/docs/GOOGLE-OAUTH.md for client secrets and read-only webmasters and analytics grants. Verify production token refresh, revocation handling, property access and shared limiter cache. Confirm SEARCH_CONSOLE_PROPERTY matches the verified domain or apex URL prefix. GA4_PROPERTY must be the numeric property for the selected web stream. Check consent before enabling a public measurement ID. Override both public IDs with empty values for an unapproved build. Keep SEO_LIVE=false until approved. Verify Search Console, Analytics Data, PageSpeed Insights and Chrome UX Report APIs and quotas. Restrict GOOGLE_PERFORMANCE_KEY server-side. Never request write scopes for these checks.

On 31 December the existing public homepage scored 76 mobile and 72 desktop via PSI. CrUX origin requests returned NOT_FOUND for both device classes. No field data is not a score. Local settings do not prove production grants. Before enabling live reporting require a successful authorized read for GA4, Search Console, URL inspection and sitemap inventory. Record Discover and Google News separately, distinguishing no rows from permission failures.

## Owner-approved deployment only

Run in a fresh checkout with protected environment and persistent storage mounted, dependencies reviewed and the prior release retained. Supply RELEASE, APPROVED_SHA and PORT from the host. Confirm the supervisor and document root switch on staging first. These commands assume a Linux host supporting next start. If cPanel requires Passenger or a different startup contract, stop until that contract has been tested.

```bash
set -euo pipefail
cd "${RELEASE:?}"
test "$(git rev-parse HEAD)" = "${APPROVED_SHA:?}"
cd backend
composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader
composer check-platform-reqs
composer audit --locked
php artisan config:cache
php artisan migrate:status
cd ../frontend
export NEXT_PUBLIC_SITE_URL=https://meritlives.com NEXT_PUBLIC_API_URL=https://api.meritlives.com/api/v1
unset NEXT_DIST_DIR
npm ci
npm audit
npm run build
cd ../backend
php artisan migrate --force
php artisan migrate:status
php artisan storage:link
php artisan route:cache
php artisan view:cache
```

Switch backend document root to RELEASE/backend/public and the Node supervisor working directory to RELEASE/frontend. Use the following startup command under the approved supervisor.

```bash
npm run start -- --hostname 127.0.0.1 --port "${PORT:?}"
```

## Acceptance after cutover

From frontend run `node tests/production-seo.mjs` without --staging. Verify TLS, 301/308 path and query preservation, no redirect loops, apex canonical on articles, both XML feeds, robots, API health, images, admin roles, forms, publishing state and logs. Check analytics network silence before consent, exactly one approved tag after consent and withdrawal. Recheck PageSpeed against 90 and CrUX availability. Monitor Google-selected canonical, crawling, index coverage, Discover and News as reporting catches up. Record any performance exception with the owner. Never treat missing field data as a pass.

On failed integrity, auth, redirect, crawl or availability checks, retain maintenance and stop writers. Switch both services to the recorded previous release and settings. If schema compatibility is unproven, bind the prior release to the independently verified restored database and matched media after reconciling any later writes. Never overwrite the failed database. Recheck counts, access and public endpoints before reopening. Restart workers only after acceptance. Host-specific switching, maintenance and restart commands require verified hosting paths and service names.
