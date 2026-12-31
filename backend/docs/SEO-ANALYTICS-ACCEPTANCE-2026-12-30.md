# MERITLIVES SEO & Analytics Acceptance Report

**Date:** 2026-12-30
**Environment:** Local `.development-47` checkout
**Production deployment:** Not performed

## Superseding verification update — 31 December 2026

This update supersedes the stale GA4 and browser-host statements in the original 30 December report. The original report below remains a historical record of that run.

- The existing GA4 Measurement ID matches `G-M2NR7803XF`; the existing numeric GA4 property ID matches `571539337`. Consent and mutual-exclusion tests pass. No GTM container is configured. Development-host tracking remains disabled.
- OAuth client settings were left as configured. The Google OAuth refresh path passed its mocked-token regression suite; no live refresh was possible in this environment.
- The public production host and Google API hosts were not reachable from this local session. No current PageSpeed score, CrUX result, GA4 active-user value, URL inspection result, or sitemap inventory is asserted. The previous 30 December live observations below remain the last dated live report.
- The locally built SEO dashboard passed viewport checks at 375, 768, and 1440 px with no horizontal overflow or axe WCAG A/AA findings. Date filters, channel states, trend data, stored history, and older-report selection passed backend tests.
- API-storage editorial images now use the configured image optimizer with responsive sizes when the origin/path is allowlisted. Reaching PageSpeed 90+ remains unverified until PSI is reachable.
- The separate consolidated readiness report contains current backend/frontend suite results, Composer/npm audit status, cross-domain canonical limits, migration/backup limits, and the remaining release blockers.

## Decision

**Not ready for production deployment.** The backend regression suite, frontend tests, local production build, and live Search Console request paths passed. Two acceptance items remain open: there is no public GA4 Measurement ID or GTM container configured in the frontend build environment, and the browser host was unavailable for a screenshot based visual review of the admin dashboard and the deployed canonical tags.

## Acceptance results

| Area | Result | Evidence |
| --- | --- | --- |
| PHP execution | Operational for this run | PHP 8.4.25 was launched by explicit executable path. Its ACL already granted the current user full access; no ACL or security policy was changed. The normal managed tool context denied direct execution outside its permitted process context. PHP 8.4.1+ is required by the checked out Composer dependencies. |
| Backend regression | Pass | 169 tests, 1,283 assertions, using `EDITORIAL_MEMORY_ONLY=1` and a 512 MB limit for the test process. The guard restricted tests to in-memory SQLite. |
| Frontend regression | Pass | 77 tests passed. |
| Frontend production build | Pass | `npm.cmd run build` compiled, type checked, generated all 18 static pages, and completed route optimization. No deployment occurred. |
| Google Search Console | Live | Existing OAuth integration returned totals, article rows, and 28 daily trend rows for the last 30-day query window. Observed totals were 0 clicks and 30 impressions. |
| Google Discover | Live, partial data | Totals and daily trend queries succeeded with 28 trend rows. The page query returned no article rows for the selected range. This is displayed as partial/no article data rather than an API failure. |
| Google News | Live, partial data | Totals and daily trend queries succeeded with 28 trend rows. The page query returned no article rows for the selected range. |
| GA4 reporting API | No field data | The dashboard request returned no `activeUsers` value for this date range. The request did not report an HTTP/API error. |
| GA4 browser tracking | Blocked | `NEXT_PUBLIC_GA4_ID` and `NEXT_PUBLIC_GTM_ID` are absent from the frontend production environment. The single `Measurement` component in the root layout therefore emits no GA or GTM script. Its GTM and direct GA branches are mutually exclusive, so the current implementation does not emit duplicate tags. A GA4 Data API property ID does not supply the browser Measurement ID. |
| Canonical URL | Local pass; deployed page not confirmed | The frontend production origin is `https://meritlives.com`; the News route constructs `https://meritlives.com/news/{slug}` and the `www` host is configured to redirect to the bare host. Added a regression test for the generated News canonical and matching Open Graph URL. The public deployed page could not be inspected in this session. |
| Admin branding | Pass | Laravel's missing `APP_NAME` fallback now resolves to `MERITLIVES LLC`. Existing brand colors and styles were not changed. |
| Dashboard visual review | Markup pass; screenshot review blocked | Added and passed a Livewire acceptance test for date inputs, Search/Discover/News panels, responsive grid classes, trend section, and stored report history. Computer-use browser inventory failed because the browser access host was unavailable, so no desktop/mobile screenshots were captured. |
| Credentials and security | Preserved | No credential values were read to output, edited, or added to the report. OAuth scopes, authentication, and access controls were left intact. |

## Live Search Console observations

The live report used the existing read-only Search Console OAuth connection and the `web`, `discover`, and `googleNews` Search Analytics types.

- Google Search: totals, article rows, and daily trends were all available.
- Google Discover: totals and trends were available; no article page rows were returned.
- Google News: totals and trends were available; no article page rows were returned.

The report status differentiates `Live` and `Live (partial)` and keeps missing article rows visible as unavailable data. No report credentials or article titles are included here.

## Remaining production blockers

1. Configure the public GA4 Measurement ID (`G-...`) or GTM container ID in the frontend production build environment, then verify one GA4 collection path after consent and confirm no second tag in the container/runtime.
2. Run a browser based visual review of the local SEO dashboard at desktop and mobile widths, including report history and charts. The current session could not access the computer-use browser host.
3. Inspect the deployed canonical tag on a representative live News URL after the above environment is available. The local build and metadata regression test produce the expected bare-domain canonical, but a live page fetch was unavailable during this run.

No production deployment should proceed until these items are closed.
