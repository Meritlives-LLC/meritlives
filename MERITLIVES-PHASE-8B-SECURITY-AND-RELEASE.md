# MERITLIVES LLC — Phase 8B Security and Release Decision

24 December 2026 | Worktree: `.development-47` | Branch: `development/mediatech-cms-seo`

## Decisions

| Gate | Decision | Reason |
| --- | --- | --- |
| Local release candidate | **BLOCKED** | OpenSpout 4.32.0 remains affected by high advisory GHSA-84qc-g7hh-cwgg. The supported Filament dependency path still requires OpenSpout 4.x. No release commit or candidate SHA was created. |
| GitHub integration | **BLOCKED** | Local security gate is not clear. PR #6 remains preserved; no push or merge was made. |
| Production deployment | **BLOCKED** | No deployment or production database/content action was taken. |

The checked-out HEAD remains the requested baseline `08b30b2b34e98fcbb95d714a43913c8a2968f360`, and that commit is an ancestor of HEAD. The worktree has existing Phase 4–8 edits and is not clean. The Phase 8A report remains the source for the wider implementation and database rehearsal history. This report does not claim a new full production-like rehearsal.

## OpenSpout advisory and dependency assessment

GitHub rates [GHSA-84qc-g7hh-cwgg](https://github.com/openspout/openspout/security/advisories/GHSA-84qc-g7hh-cwgg) high. Crafted ODS/XLSX files can drive unbounded reader allocations and exhaust PHP memory. GitHub lists `>=3.4.0, <=5.16.0` as affected, `5.16.1` as patched, and says the 3.x and 4.x lines will not receive a fix.

The installed and locked versions are Laravel 13.48.0, Filament 3.3.62, Livewire 3.8.15, Filament Actions 3.3.62, and OpenSpout 4.32.0. Filament Actions 3.3.62 requires `openspout/openspout ^4.23`. The recorded Composer update dry run could not resolve the advisory-blocked 4.x packages. The checked upstream Filament Actions manifests for 3.x, 4.x and 5.x also require `^4.23`; moving to those major lines does not offer an OpenSpout 5 path. A Filament major migration would therefore add compatibility and migration risk without clearing this blocker. No Filament migration was started, no dependency constraints were forced, and no advisory was suppressed.

Composer audit JSON captured before and after the attempted supported update each contains one high advisory record for `openspout/openspout` (`PKSA-fzw3-cjhk-3239`). The attempted post-install online recheck timed out reaching Packagist; it did not establish a clean audit. No Composer lock remediation occurred.

Application code disables autoloading OpenSpout reader classes while leaving the XLSX writer available. Feature coverage verifies the reader guard and report export. This is an application-level exposure reduction only: it is not a dependency fix, does not cover other processes loading vendor directly, and means spreadsheet imports must stay disabled. Upstream says there is no complete workaround. The exact dependency blocker is that supported Filament Actions manifests require OpenSpout `^4.23` while the first patched OpenSpout release is `5.16.1`.

## Validation evidence

| Check | Result |
| --- | --- |
| Locked Composer install with optimized autoload | Passed: lock verified, nothing changed, optimized autoload generated. Scripts were disabled. |
| Composer manifest validation | Passed: `composer.json` valid. |
| Composer platform compatibility | Passed against PHP 8.4.25 and required extensions. |
| Composer dependency consistency | Lock file was accepted by install; no packages changed. Security remains blocked as described above. |
| Composer security audit | **Failed gate**: one high OpenSpout advisory in captured before/after JSON. Latest Packagist recheck timed out. |
| Laravel regression suite | Passed: 159 tests, 1,207 assertions (`suite-check.log`). Includes CMS/SEO access, draft and preview behavior, simulated versus live Google error handling, reader guard, and XLSX export checks. |
| Frontend tests | Passed: 76 tests, 0 failures, 0 skips (`node8b.log`). |
| ESLint and TypeScript | Both passed with exit code 0 (`lint8b.log`, `ts8b.log`). |
| Production build | Passed; static generation completed (`build8b.log`). |
| npm audit | Passed: 470 dependency entries, 0 known vulnerabilities, 0 across all severity levels. |
| MariaDB and recovery | Phase 8A records empty install, pre-approval upgrade rehearsal, additive migration and synthetic dump/restore digest checks. Not repeated after a dependency remediation because no such remediation was possible. |
| Git diff whitespace | `git diff --check` passed; Git printed existing LF-to-CRLF normalization notices for modified frontend files. |
| Release commit and clean tree | Not eligible: advisory unresolved and existing changes remain. No SHA assigned. |

Composer dry-run evidence is in `resolve8b.log`; captured audits are in `before8b.log` and `after8b.log`. These files are working notes and should not be treated as a candidate package.

## Google integration owner checklist

- [ ] Create or select an owner-approved Google Cloud project; configure the OAuth consent screen and exact approved redirect URIs. Enable Search Console API, Analytics Data API, PageSpeed Insights API and CrUX API. GTM web tagging does not require the Tag Manager management API. Do not enable the restricted Indexing API for ordinary content.
- [ ] Set `SEO_ORIGIN` and `NEXT_PUBLIC_SITE_URL` to the approved HTTPS origin and `NEXT_PUBLIC_API_URL` to the approved API base ending in `/api/v1`. Set `SEARCH_CONSOLE_PROPERTY` to the exact verified URL-prefix property (including trailing slash) or `sc-domain:` property. Grant the reporting identity access to that property.
- [ ] Grant the reporting identity GA4 Viewer access (or equivalent) and set `GA4_PROPERTY` to the numeric property ID. Supply the server-only `GOOGLE_REPORT_TOKEN` with `https://www.googleapis.com/auth/webmasters.readonly` and `https://www.googleapis.com/auth/analytics.readonly` scopes.
- [ ] Keep `GSC_SUBMIT_TOKEN` unset unless sitemap write access is separately approved. Submission requires the broader `webmasters` scope and sufficient property rights; submit only the generated feeds after owner confirmation.
- [ ] Restrict `GOOGLE_PERFORMANCE_KEY` to PageSpeed Insights and CrUX APIs and to approved server egress. Interpret Lighthouse lab scores separately from CrUX field LCP p75; field data can be absent for low-traffic URLs.
- [ ] Store credentials in the server secret manager only. The app accepts short-lived access tokens and has no refresh exchange; arrange secure external renewal and configuration reload. Do not place secrets in source, client variables, screenshots or reports.
- [ ] Keep `SEO_LIVE=false` for labelled simulation until owners approve live access. The UI distinguishes simulated, disconnected, live, partial and failed reports; zero, absent values and errors remain separate. Failed provider calls do not substitute simulated values. No credentials were inspected and no Google calls were initiated for this work.
- [ ] Only after consent/tracking approval, configure `NEXT_PUBLIC_GTM_ID` or `NEXT_PUBLIC_GA4_ID`; GTM takes precedence. The measurement loader waits for user opt-in. Rebuild without client IDs to disable browser measurement. Review container tags and existing third-party cookies.
- [ ] Use shared persistent storage for rate limits. The app limits collections to two per minute and sitemap submission to once per file per hour. It has no provider-response cache or automatic retry. Review quota, 429 cooldowns, 401/403 handling, request budgets and sequential timeouts before enabling live calls.

## Remaining owner actions and risks

1. Obtain a supported Filament Actions release or reviewed upstream security backport that accepts patched OpenSpout 5.16.1 or later. Confirm Laravel, Livewire and PHP compatibility before planning any Filament major migration. Keep the release hold until that path exists and passes Composer resolution and audit.
2. After a supported fix, rerun install, optimized autoload, dependency consistency, Composer audit, the full backend/frontend suites, CMS authorization/publication and preview, import/export behavior, AI Studio, Media Library, SEO and Google mock tests, frontend build, npm audit, and MariaDB migration/recovery rehearsal. Remove the reader guard only when safe imports are implemented and covered.
3. Repeat the final secret, backup and database-export scan and review the complete Phases 4–8 diff before considering a candidate. Verify the baseline ancestry and clean candidate worktree at that time.
4. Owners must complete the Google checklist and separately approve live tracking, credential permissions and any API quotas/costs. No live tracking or paid API calls are enabled.
5. Verify external deployment triggers before any GitHub integration. Production still requires a separate reviewed deployment and recovery decision.

Outstanding risks include the unpatched vendor reader, disabled spreadsheet import capability, lack of built-in OAuth refresh and provider-response cache/retry, incomplete manual assistive-technology and concurrency validation noted in Phase 8A, and the fact that production content/database were not accessed or tested.
