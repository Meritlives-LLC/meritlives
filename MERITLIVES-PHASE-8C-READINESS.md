# MERITLIVES LLC — Phase 8C Readiness

24 December 2026 | Branch `development/mediatech-cms-seo` | Worktree `.development-47`

## Decision

The development implementation is preserved in a verified, access-restricted archive. The release and production holds remain in place. No release candidate commit, push, merge, deployment, production write, live analytics enablement or paid API call occurred. PR #6 remains open and unmerged.

The worktree remains at `08b30b2b34e98fcbb95d714a43913c8a2968f360`; no regression suites were rerun because no released dependency fix is available.

## Development backup

- Archive: `C:\Users\citi\Desktop\meritlives\phase8c-preservation\phase4-8-uncommitted-2026-12-24.zip`
- SHA-256: `311066CAE84408A1A5597A0A709221ED7DB91CBE81FF5B35A474A7C11E001529`
- Snapshot: 58 changed source, test and documentation files copied from the current worktree and hash-checked after archive extraction.
- Exclusions: 9 diagnostic logs; dependency/build directories; environment and credential files; database dumps/exports; backup archives and key/certificate files. The archive includes a path-by-path SHA-256 manifest and exclusion list.
- Access: archive directory ACL is limited to the current Codex sandbox identity and Windows SYSTEM. The archive is outside the development worktree. This Phase 8C report was written after the snapshot and is not part of the archive.

The backup preserves current file contents as an overlay relative to the recorded branch and HEAD; it is not a Git commit or a database backup.

## Upstream OpenSpout fix status

As checked on 24 December 2026, both requested changes are **open pull requests**, not official released dependency fixes:

- [Filament PR #21525](https://github.com/filamentphp/filament/pull/21525) proposes for Filament 3.x to accept OpenSpout `^4.23|^5.16` and adjust XLSX row styling for OpenSpout 5. It is not merged or released.
- [OpenSpout PR #485](https://github.com/openspout/openspout/pull/485) proposes a 4.x reader hardening backport. It is not merged or released, and the advisory has not been changed to recognize a patched 4.x release.
- [GHSA-84qc-g7hh-cwgg](https://github.com/openspout/openspout/security/advisories/GHSA-84qc-g7hh-cwgg) still lists 3.4.0–5.16.0 as affected, 5.16.1 as patched, and says 3.x/4.x will not receive a fix.

Local locked OpenSpout remains 4.32.0 through Filament Actions 3.3.62. No dependency change is justified while the compatibility PR is unmerged and the published advisory continues to flag 4.x. Preserve the application reader guard and spreadsheet-import hold. Recheck upstream status before the next dependency work; do not rerun unchanged regression suites while the release remains blocked.

## Production checks and limits

No authenticated production shell, hosting control panel, cloud account, or database connection was available in the session. The local environment has no AWS CLI or configured SSH host entry; the local GitHub CLI is not authenticated. The connected GitHub repository metadata and PR reads work, but the available connector has no webhook-settings read operation. Accordingly, host-only facts below are explicitly unverified.

| Requested check | Result |
| --- | --- |
| Current production release identity | **Unverified.** A public read-only HEAD request to `https://www.meritlives.com/` returned HTTP 200 with LiteSpeed and Next.js headers. It exposes no source SHA or backend release identity. |
| Production PHP, Laravel, Filament and OpenSpout versions/advisory exposure | **Unverified.** The development lock contains PHP 8.4-compatible Laravel 13.48.0, Filament 3.3.62 and OpenSpout 4.32.0, but these values do not establish the production install. Treat production exposure as unknown until its lock/vendor versions are checked read-only. |
| Laravel/API health | **Not verified.** A HEAD request to `https://api.meritlives.com/up` timed out. The `/api/v1/health` request failed Windows certificate revocation checking with `CRYPT_E_REVOCATION_OFFLINE`. TLS verification was not bypassed. |
| Database schema and migration status | **Unverified.** No production DB connection or read-only SQL identity was available. Phase 8A’s synthetic local MariaDB rehearsal is not production evidence. |
| Existing backups and restoration readiness | **Unverified.** No backup catalogue, immutable storage inventory, restore log or host-side verification was available. The development archive above is not a production backup. |
| AI Studio availability and permissions | **Unverified.** No production login or role assignment was inspected. No AI provider was called. |
| Server resources, storage and PHP extensions | **Unverified.** Production RAM, disk, media paths and loaded extensions require a host-side read-only inventory. |
| GitHub webhooks and automatic deployment triggers | The local workflow file defines CI on pull requests and pushes to `main`; no deployment job was found there. Remote webhook/settings inspection was unavailable. The actual automatic deployment path is therefore **unverified**. |
| Production content preservation | No production content or database was read or changed. The public site returned HTTP 200, but its content was not compared with a pre-deployment inventory. Content integrity is **unverified**, and no overwrite occurred. |
| PR #6 | GitHub reports PR #6 is open and unmerged. No PR mutation was made. |

The production gate requires an owner-provided read-only cPanel/SSH or hosting-console path and least-privilege database read credentials, plus read access to backup inventory and GitHub webhook/deployment settings. Run only identity, version, status and inventory reads; do not run migrations, seeds, writes, restoration, deploy or restart commands.

## Google integration preparation

Keep live measurement disabled until the site owner approves consent, scopes, property access and quota/cost ownership.

- [ ] In an owner-approved Google Cloud project, configure the OAuth consent screen, approved redirect URI and server-side OAuth client. Enable Search Console API, Google Analytics Data API, PageSpeed Insights API and Chrome UX Report API.
- [ ] Configure `SEO_ORIGIN`, `NEXT_PUBLIC_SITE_URL` and `NEXT_PUBLIC_API_URL` with the approved HTTPS site/API origins. Set `SEARCH_CONSOLE_PROPERTY` to the exact verified Search Console URL-prefix property (including its trailing slash) or `sc-domain:` property. Grant the reporting identity access to that property.
- [ ] Set `GA4_PROPERTY` to the numeric GA4 property ID and grant the reporting identity Viewer access (or equivalent). Keep `GOOGLE_REPORT_TOKEN` server-only with `https://www.googleapis.com/auth/webmasters.readonly` and `https://www.googleapis.com/auth/analytics.readonly` scopes.
- [ ] Keep `GSC_SUBMIT_TOKEN` unset until sitemap-write access is separately approved. The submission token needs the broader `https://www.googleapis.com/auth/webmasters` scope and adequate property permission. Submit only the generated `sitemap.xml` and `news-sitemap.xml` after explicit owner confirmation.
- [ ] Restrict `GOOGLE_PERFORMANCE_KEY` to PageSpeed Insights and CrUX APIs, and to approved server egress. Report Lighthouse lab results separately from CrUX field LCP p75. A URL can have no field data.
- [ ] Store OAuth secrets and API keys in a server secret manager. No secrets in Git, browser variables, reports or screenshots. The application uses access tokens and does not implement OAuth refresh; arrange protected external renewal/reload and revocation procedures.
- [ ] Keep `SEO_LIVE=false` while using simulated reports. Do not configure browser tracking yet. Once consent and tracking are approved, choose `NEXT_PUBLIC_GTM_ID` or `NEXT_PUBLIC_GA4_ID`; GTM takes precedence. Review the container and load measurement only after user opt-in. Rebuild without the public IDs to disable browser measurement.
- [ ] Use shared persistent cache for limiters. Current server controls allow two collections per minute and one sitemap submission per file per hour. There is no provider-response cache or automatic retry. Review quotas, request budgets, 429 cooldowns, 401/403 behavior, and sequential timeouts before turning on live reports.

No owner credentials were read, no live tracking was enabled, no sitemap was submitted and no Google API request was made.

## Frontend brand-preservation audit

Compared all modified tracked frontend files with the original baseline at HEAD and scanned the added Phase 4–8 frontend files for new theme tokens. The baseline uses MERITLIVES red (`#d71920`) as its accent, near-black hero surfaces, white/neutral content surfaces, and the existing Inter/Space Grotesk font pair. The changed frontend diff does not replace the palette, add a new gradient system, change the light/dark theme, or replace the font identity.

The only changed color declarations found were a more legible gray for About-page photo captions and a CSS rule that keeps white text on the existing red product action. Both preserve the existing red/neutral identity and improve text contrast. The changed page copy and metadata reposition the message toward MediaTech, publishing, education and automation while preserving existing layout and functional work. No visual identity reversion was warranted, so no frontend styling was reverted.

## Remaining blockers

1. Wait for an official, supported Filament/OpenSpout release path that Composer’s current advisory data accepts. Re-evaluate the smallest dependency update after release; then run the mandatory release gates once.
2. Obtain read-only production access and verify deployed versions, advisory status, migration ledger, backups/restore evidence, roles/AI Studio, resources/extensions and content inventory.
3. Inspect GitHub webhook and hosting auto-deploy settings with an authorized read-only account. Confirm PR #6 remains untouched and verify deployment triggers before any future push.
4. Complete owner configuration and approval for Google properties, scopes, credential renewal and consent-based tracking.
5. Recheck deployment readiness, exact production content preservation and migration/restore rehearsal before any production authorization.

No Phase 4–8 release commit was created. The security hold remains active; production readiness is not established.
