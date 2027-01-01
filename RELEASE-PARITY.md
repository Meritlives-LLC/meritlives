# MERITLIVES release parity and acceptance checklist

31 December 2026 | Application baseline 5bb8e3f | PR #7 into #6

## Local reconciliation

- [x] Refreshed origin. All six local branch tips are reachable from the candidate. Main 6e504ff, feature/featured-stories-hero 9106281, feature/watch-production-integration 864d90c, release/meritlives-2026-10-31 fe4ec1c, integration/parity-phase-2 08b30b2 and development/mediatech-cms-seo 5bb8e3f.
- [x] Inspected tracked and untracked changes in all three worktrees. Integration was clean. The development tree contained diagnostic logs and a local password helper. Keep both out of Git. No staged changes awaited inclusion.
- [x] Compared the release worktree OAuth controller, routes, environment names and service configuration. The candidate provides authenticated administrator access, redirect, callback, status, disconnect, encrypted persistence, refresh and optional YouTube scope. Retain API-key priority. The older session-based implementation would duplicate routes and override the newer flow.
- [x] Both education components have no normalized Git diff. Next type files reference local test builds. Leave those changes in their original worktree. Carry forward the backup ignore rule. Exclude browser evidence, SQL, credentials, archives, local setup utilities and historical readiness notes.
- [x] No stash entries or unreachable commits were found. Already pruned history cannot be inspected. All 58 preserved Phase 8C overlay paths exist. 42 match byte-for-byte. The 16 updated paths retain the named functions and top-level JSON keys checked. This is a structural comparison.
- [x] No unresolved conflict markers in application source. No product-specific changes to Nexus or SkillHub or changes to brand colours in this reconciliation.
- [ ] Five remote-only histories are outside local branch ancestry. They include alternate editorial AI, hero, image fallback and Watch implementations. They are not local pending changes. Do not cherry-pick alternate schemas or frontend replacements without confirming their intended scope. In particular the remote editorial creator column depends on a creator relationship absent from this candidate. Do not equate author byline with internal creator identity.

## Candidate evidence and live checks

[Baseline CI](https://github.com/Meritlives-LLC/meritlives/actions/runs/52944106062) passed 170 backend tests, the separate MariaDB upgrade, an independent disposable restore, 83 frontend tests and the production build. Require fresh CI for every new head. The checks below distinguish source coverage from production acceptance.

| Area | Candidate evidence | Production acceptance pending |
| --- | --- | --- |
| Corporate and About | CorporateSeoTest, AboutPageTest, about-data | Compare published settings, logos, images, revisions, preview and draft isolation |
| Services, products, legal and navigation | services-catalogue, web-development-route, security-service, legal-pages, navigation | Compare menus, routes, footer and content at 375, 768 and 1440 px |
| Home, news, blog and search | FeaturedStoriesHero, news-categories, news-canonical, editorial-search tests, LegacyBlogUpgradeTest | Compare featured order, images, filters, author, article slugs, historic approvals and search keyboard controls |
| Watch and imports | Watch API, collector, scheduler, moderation and News Discovery tests | Verify existing published inventory and scheduler configuration without launching duplicate imports |
| Admin and editorial | Filament resource authorization, editorial isolation, AI workflow and feature image tests | Compare administrator and restricted editor menus, access, settings and draft behavior with billing disabled |
| Forms and newsletter | forms, newsletter and API protection tests | Verify validation, rate limits and delivery using approved test recipients only |
| Google and SEO | GoogleOAuthTest, CorporateSeoTest, analytics policy and component tests, production-seo.mjs | Check production grant and stream, consent, apex redirects, crawl signals, sitemaps and index inspection |
| Recovery | Disposable migration and matching MariaDB re-dump | Match actual files, uploads, environment, data counts and approval states after independent restoration and migration |

## Release decision

Hold merges and deployment pending the hosting checks in [PHASE-8E.md](PHASE-8E.md). Repository hooks returned no active entries, GitHub reported zero environments, and the candidate workflow has no deployment job. This does not rule out hosting-side polling, Git integrations or external automation. Verify them before merging. Review PR #7 first, then require current CI for the updated #6 and main. Record the deployed SHA, recovery evidence and per-row acceptance results before marking parity complete.
