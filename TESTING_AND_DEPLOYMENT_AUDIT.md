# Testing and Deployment Audit

## Tests

PHPUnit 11 is configured with Unit and Feature suites. Feature tests cover authentication, user/admin modules, archive positions/export/number generation, backup, dashboard, QR workflow, PDF encryption/security, retention, access scope, search/reports and public pages. One example unit and feature test remain. No Vue unit, browser/E2E, accessibility automation, cross-browser, database-engine matrix or OCR tests are declared. `phpunit.xml` uses in-memory SQLite, array cache/session, sync queue and array mail, which is a safe isolated configuration in intent. Tests were not executed.

## Build and CI

Scripts: Composer `setup` includes install, key generation, migrations and npm build; `dev` runs server/queue/logs/Vite concurrently; `test` clears config and runs Artisan tests. Do not use `setup` for read-only audit. `npm run build` is the frontend production build. No CI workflow, Dockerfile, deployment manifest, Procfile or platform config was found in repository discovery. Local `npm.cmd` is available; no build was run.

## Deployment requirements and unknowns

- PHP `^8.2`; production PHP version/extensions, web server, TLS, cron/queue worker configuration and resource limits unknown.
- `.env.example` defaults to SQLite, database sessions/cache/queue, local file storage, SMTP Gmail placeholders and localhost URL. It is an example only; do not treat these as production settings.
- Queue and scheduler operational configuration is not evidenced by a platform file. `CadangkanArsip` and backup paths require writable/persistent storage.
- Production DB engine/version and migration history unknown. Additive schema changes need an engine-aware rollout and backup/rollback plan.
- Vercel and EthioDeploy guidance exists in docs but does not establish current production deployment or successful behavior.

## Readiness gaps

Before release of new cross-cutting features: establish production topology/runtime and durable private storage, create a nonproduction DB snapshot/staging environment, add E2E/accessibility coverage, define key and OCR privacy operations, and validate build/deploy steps against the actual host. Existing feature tests are evidence of intended behavior, not production readiness proof.
