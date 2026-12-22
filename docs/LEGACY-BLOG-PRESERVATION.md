# Preserving legacy Blog publication

This is an operator procedure for a **separately approved** upgrade. No command runs automatically on deployment. Rehearse in isolation first. Do not run it on databases that already have the approval flag. It cannot infer approval from status or a public URL.

## Before the maintenance window

1. Confirm the deployed query, embargo, privacy and approval rules. Compare the migration ledger with the actual schema. If approval already exists, retain its values and investigate discrepancies individually. Stop if there are additional visibility rules that have not been reviewed.
2. Capture the complete paginated public inventory and verify each anonymous detail response, URL, ID, timestamp, SEO fields, media path and category against the read-only source. Compare with the editor's independently approved list. Exclude withdrawn, embargoed, private, draft, pending, future, undated and unapproved items. Resolve every mismatch before cutover. Never use a status-only bulk update.
3. Store the signed-off intersection outside the repository and web root in an access-controlled, change-reviewed JSON file. Record reviewer, timestamp and file digest separately. The booleans are operator attestations, not automatic proof. A synthetic example follows.

~~~json
[{"id":123,"slug":"example-article","previously_public":true,"editor_approved":true}]
~~~

## Controlled cutover

1. Freeze editorial writes, imports, scheduled writers and workers. Recheck the inventory and reviewed file against the frozen data. Verify a restorable, matched database and media snapshot. Run the candidate CLI from an isolated release directory, leaving traffic on the old release or in maintenance. Use the same database connection, encoding and timezone throughout.
2. Run `php artisan blog:preserve-legacy /secure/reviewed.json` to verify without writing. If no legacy articles require approval, omit the command entirely. Before applying the approval migration, repeat with `--stage`. This locks the selected rows and records a fingerprint in the reserved settings key `legacy_blog_transition_v1`. It does not publish anything. Do not proceed if the key is already used for another purpose.
3. Apply only reviewed pending migrations, in order. The category migration retires old labels while preserving IDs. The new approval flag defaults to false. Keep traffic closed until reconciled. Repeat the dry run, then use `--apply` only after explicit authorization. The command requires the pre-upgrade fingerprint, updates only selected approval flags in a transaction and seals the journal. Never delete or reset the journal to reapprove a withdrawn post.
4. Verify the exact public URL set, list and detail API, canonical URLs, timestamps, metadata, media, tags and category IDs. Check draft/private exclusions. Retired categories disappear from navigation and active-only API filters. The frontend ignores unknown category filters. Review bookmarked filter URLs with editorial owners and plan redirects where needed. Do not move posts or reactivate categories automatically.
5. On any mismatch, hold traffic, preserve the journal and reconcile the source. Do not restage changed content or use a blanket rollback. Follow the [database recovery procedure](DATABASE-RECOVERY-PHASE-2B.md) with a verified restore or reviewed forward repair. Resume writes only after approval.

## Regression

The CI MariaDB service is disposable. The upgrade test requires an empty schema named `meritlives_legacy_test` on 127.0.0.1 port 3398 and the schema-limited user `legacy_test`. Supply only a disposable password through DISPOSABLE_MARIA_PASSWORD. Start Laravel in testing mode with SQLite :memory: as the default and run `vendor/bin/phpunit tests/Upgrade/LegacyBlogUpgradeTest.php` separately from the guarded SQLite suite. The test refuses an occupied schema.
