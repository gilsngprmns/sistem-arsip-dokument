# Technology Stack Inventory

Evidence reviewed: `composer.json`, `composer.lock`, `package.json`, `package-lock.json`, `vite.config.js`, `phpunit.xml`, `.env.example`, `config/database.php`, `config/filesystems.php`, `README.md`, and deployment docs. Runtime commands identify the local inspection environment, not the production host.

| Area | Verified stack | Evidence / limits |
|---|---|---|
| PHP | Required `^8.2`; inspection CLI PHP 8.3.33 | `composer.json`; CLI version is local only. Extensions available locally include PDO MySQL/SQLite, fileinfo, GD, intl, mbstring, OpenSSL, sodium, zip, XML. Production extensions unknown. |
| Backend | Laravel `^12.0` (lockfile resolves exact package version); Inertia Laravel `^2.0`; Sanctum `^4.0` | `composer.json`, `composer.lock`. Session based web auth is the observed application path; no API route file. |
| Frontend | Vue `^3.4.0`; `@inertiajs/vue3 ^2.0.0`; Ziggy `^2.0` | `package.json`, `composer.json`. |
| Build | Vite `^7.0.7`, Laravel Vite plugin `^2.0.0`, Vue plugin `^6.0.0` | `vite.config.js`, `package.json`. Tailwind 3 dependency and Tailwind Vite plugin 4 dependency coexist; verify actual CSS pipeline before changing. |
| Node / package manager | `package.json` declares no engine; local Node v24.19.0 and npm 11.17.0 | `package.json`, local CLI. `package-lock.json` present (npm lock format). Production Node requirement unknown. |
| Database | `.env.example` defaults to SQLite; Laravel supports configured connections | `config/database.php`, `.env.example`, PHPUnit config. Production engine/version unknown; do not infer from examples or private `.env`. |
| Auth | Laravel session auth via Breeze-derived controllers, email verification, password confirmation, custom OTP reset, active/admin middleware | `routes/auth.php`, `routes/web.php`, `app/Http/Controllers/Auth`, `app/Http/Middleware`. Sanctum dependency exists but observed use is unknown/not found in web routes. |
| UI | Inertia server-driven page props + Vue SFCs; Tailwind CSS; Lucide Vue; `html5-qrcode` | `resources/js/app.js`, `resources/js/Pages`, `package.json`. No Vue component framework or Vue I18n dependency observed. |
| Tests | PHPUnit 11 (`^11.5.50`), Laravel test runner; Unit and Feature folders | `composer.json`, `phpunit.xml`, `tests`. Test suite was not executed in this audit. Frontend test framework not declared. |
| PDF / QR / export | SimpleSoftwareIO QR Code `^4.2`, maatwebsite/excel `^3.1`; custom Laravel encryption service | `composer.json`, `app/Services`, `app/Exports`. No PDF renderer/OCR dependency observed. |
| Deployment | Hosting guides mention Vercel and an EthioDeploy QR/storage guide; no Dockerfile, CI workflow or platform manifest found in root discovery | `docs/PANDUAN-HOSTING-VERCEL.md`, `docs/ETHIODEPLOY-QR-STORAGE.md`; actual current deployment target/configuration unknown. |

Exact resolved framework/library versions should be quoted from the lockfiles during implementation planning; declared constraints above are not exact runtime versions. `composer.lock` and `package-lock.json` are committed, but no target production runtime was available to inspect.
