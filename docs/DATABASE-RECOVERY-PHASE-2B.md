# Database migration recovery procedure

News Discovery (`2026_10_18_000003`) and AI Studio (`2026_10_18_000002`) are intentionally forward-only. A rollback can reverse newer migrations before failing, leaving a mixed state. Do not edit historical migrations or assume a database rollback is atomic. MySQL/MariaDB DDL may implicitly commit.

Before an approved deployment, record the actual release, database identity, migration ledger, schema and media storage; quiesce editorial writes, workers and scheduled jobs under an agreed maintenance plan. Create a consistent, encrypted database backup and matching media snapshot, verify checksums and off-host retention, and rehearse a restore to a newly provisioned, isolated database with outbound integrations disabled. Verify records, constraints, media, permissions and application read paths; record owner, timestamp and recovery duration. A backup is not verified until a restore succeeds.

If a migration fails, stop further deployment and writes, preserve logs and migration state, and assess whether a reviewed, tested forward repair is safer than a restore. Do not run `migrate:rollback` across the forward-only migrations. Restoring any production data can discard writes after the backup; quantify that window and obtain explicit authorization. Restore the database and corresponding media together to the explicitly verified target, then validate schema, content and release compatibility before enabling services. Document the recovery decision and communicate status through the established operational process.

The local SQLite rehearsal is not a MariaDB recovery test. Production backup availability, restore history, migration state and operational access are unverified.
