# MERITLIVES LLC | Phases 4–7

Local development on `development/mediatech-cms-seo` at base `08b30b2b34e98fcbb95d714a43913c8a2968f360`. The branch and worktree already existed. Work continues the unpublished changes found there. No remote operations, deployment or production migration were performed. External deployment-trigger verification remains outstanding for PR #6.

## Content and publishing

The home page retains editorial placement and adds a MediaTech introduction with linked divisions. Products describes Nexus and SkillHub. No platform code, accounts, domains or integrations for either product were changed. The About fallback changes only when no published override exists. Review any existing custom copy in Filament before launch.

Corporate website controls the introduction, divisions, brand text, tagline, About menu additions, footer additions, social profiles, search exclusion, home metadata and verification values. Core links and brand artwork remain intact. Save a draft, preview the current values and publish. A stale corporate editor must reload. Load a prior revision into the editor to review and republish. About Page retains its own company, mission, vision and media controls. Both editors record the actor, timestamp, event and snapshot for new saves. History shows the latest 30 entries per editor. The audit table is application-managed and has no automatic purge. Protect database backups and set a retention policy for reports including search queries.

Deploy the shared content directory alongside both applications. Review and back up the target database before applying the additive corporate_revisions migration in an approved release. No seed or editorial rewrite is required. Rolling back the migration deletes audit history. Preserve the table when rolling application code back.

## Discovery and measurement

Set NEXT_PUBLIC_SITE_URL to the canonical HTTPS origin and NEXT_PUBLIC_API_URL to the approved public API base ending in /api/v1. Confirm both sitemap routes and robots.txt against published data. The general map combines curated routes with public records and deduplicates URLs. Source limits are 500 pages per collection and 50 records per page. Plan sitemap splitting before exceeding these limits or 50,000 total URLs. Check API throttling on large collections. The [news map](https://developers.google.com/search/docs/crawling-indexing/sitemaps/news-sitemap) covers up to 1,000 items from the previous 48 hours. Search results carry noindex. To allow crawlers to see this directive, leave crawler exclusion off until any previously indexed search results are removed.

Set NEXT_PUBLIC_GTM_ID or NEXT_PUBLIC_GA4_ID before building. With both set, GTM takes precedence. Configure GA4 inside that container and review its tags, consent behavior and privacy disclosures. Analytics is off until the visitor opts in via the footer. Opting out reloads the page. Existing third-party cookies are not deleted.

SEO & Analytics and Corporate website use the same admin and manage_settings checks as About Page. Reports run manually. Demo mode is the default. Live mode never substitutes sample values. The dashboard distinguishes a missing value, an API failure and zero. Search and GA4 totals cover 28 dates ending three days ago. Top queries are a separate limited result from [Search Analytics](https://developers.google.com/webmaster-tools/v1/searchanalytics/query). URL inspection uses [Google's indexed version](https://developers.google.com/webmaster-tools/v1/urlInspection.index/inspect). No Indexing API is used. Mobile Lighthouse scores and CrUX field measurements describe different data sources.

| Backend setting | Release prerequisite |
| --- | --- |
| SEO_ORIGIN | Verified public HTTPS origin |
| SEARCH_CONSOLE_PROPERTY | Exact URL-prefix property including trailing slash or sc-domain property |
| GA4_PROPERTY | Numeric property ID for the [Data API](https://developers.google.com/analytics/devguides/reporting/data/v1/rest/v1beta/properties/runReport) |
| GOOGLE_REPORT_TOKEN | Server-only OAuth access token with webmasters.readonly and analytics.readonly scopes and property access. Arrange external renewal and refresh cached configuration before expiration. |
| GOOGLE_PERFORMANCE_KEY | Restricted server key for PageSpeed Insights and CrUX |
| GSC_SUBMIT_TOKEN | Optional separate webmasters write token for [confirmed sitemap submissions](https://developers.google.com/webmaster-tools/v1/sitemaps/submit) |
| SEO_LIVE | Leave false until credentials, quota, billing permissions and outbound access are approved |

Reports make up to seven sequential requests. Configure sufficient request timeouts and a persistent shared limiter. The collection limit is two per minute. Submission is limited to once per file per hour. Confirm property ownership, live data, quotas and consent in authorized staging. No live Google analytics or submission was attempted.

## Validation


- Next.js 15.5.31 production build passed with the GET-only fixture server. Build output included 18 generated pages and dynamic sitemap and robots routes. Local HTTP checks returned 200 for the home page, robots.txt, sitemap.xml and news-sitemap.xml.
- Node passed 35 tests with no skips using node --test --require ./tests/forms-register.cjs tests/seo.test.cjs tests/forms.test.cjs. The news fixtures include duplicate, malformed, expired and future entries.
- Chrome passed frontend/tests/corporate-browser.cjs on the production build with external requests blocked. Home, About, Services and Products passed at 375, 768 and 1440 pixels. Checked titles, visible level-one headings, alt attribute presence, horizontal overflow, page errors and absence of Google tag scripts. The first crawl caught a missing careers page. Careers enquiries now goes to Contact. All 27 unique internal paths in the final sample returned below 400. HEAD checks do not verify anchors, redirect destinations or external platforms. Accessibility checks were limited to this sample. No screen reader, complete WCAG audit or authenticated Filament browser review was performed.
- npm audit --omit=dev --package-lock-only reported zero vulnerabilities. Composer audit --locked --no-dev reported a high-severity advisory PKSA-fzw3-cjhk-3239 affecting openspout/openspout v4.32.0. Filament requires ^4.23 and the advisory covers the locked major line. Resolve with compatible updates or a reviewed mitigation before release. No dependency constraints were changed. These checks do not constitute a penetration test.
- Development dependencies required repair. npm ci --offline populated frontend dependencies. The PHP vendor tree initially contained missing, zero-filled and mismatched files. Dependencies were refreshed locally from the integration checkout with the matching lockfile. Use a clean Composer install from the reviewed lockfile in release CI.
- The test environment used a temporary application key, SQLite :memory:, EDITORIAL_MEMORY_ONLY=1, no production connection and a 768 MB CLI memory limit. No credentials or paid services were used.
- Final Laravel regression run passed all 155 tests with 1,173 assertions. Google transport tests used HTTP fakes. Live property access, real telemetry and sitemap submission remain unverified. Git diff whitespace checks passed.
