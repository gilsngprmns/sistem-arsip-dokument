# Inclusive Multilingual Archive System — Implementation Plan

**Status:** Phase 0 complete. Phase 1 shared-foundation changes and automated checks are complete; manual keyboard and assistive-technology validation remains, so WCAG 2.2 AA conformance is not claimed. Phase 2 locale/session infrastructure and a subset of translations are implemented, but localization is incomplete and not ready for acceptance. See `TRANSLATION_IMPLEMENTATION_REPORT.md`. Later phases have not started. Production-dependent work remains gated on the unknowns listed in `IMPLEMENTATION_RISKS.md`.

## Phase 0 — Pre-implementation verification

- Rechecked `main` branch and working tree. Ten architecture-audit Markdown files from the previous audit are already untracked; keep them intact and review/include intentionally when preparing a commit.
- Verified Laravel localization baseline, Inertia shared props, web middleware registration, `User` schema/model, reusable Vue layouts/components and test conventions.
- Production PHP, database engine/version, durable storage, upload limits and archive-data privacy approvals cannot be established from this local repository. No production connection/configuration was inspected.
- **Decision:** stop after Phase 0 as requested. Do not proceed to later phases until these findings and risks have been reviewed.

## Phase 1 — Shared accessibility foundation

**Implementation status:** Code changes are in place. Automated tests and the frontend build pass. Keyboard-only, NVDA, Windows Narrator, focus, contrast, zoom/reflow and forced-colors checks still require manual verification, so accessibility acceptance is not fully established.

- Added a global skip link and stable focusable main landmarks across application, public, guest and legacy authenticated layouts.
- Added labeled navigation landmarks, current-page state, mobile menu expanded/control state, focus movement into mobile navigation, Escape close and trigger-focus restoration.
- Improved native dialog accessible naming/description, initial focus, native Escape handling and focus restoration. Improved dropdown menu trigger state, first-item focus, Escape restoration, and arrow/Home/End movement.
- Added polite loading/empty/error announcements, reduced-motion and forced-colors focus treatment, archive table captions/header scopes and names for row-selection/action controls, and field-error association/focus after archive form validation failures.
- Business validation rules, authorization, database, QR and storage implementation were not changed. No dependencies were added.
- Added `tests/Feature/AccessibilityFoundationTest.php` for the rendered global skip link.
- Checks run for Phase 1 stabilization: `php -l` over 139 application/config/database/route/test PHP files — passed; focused QR test repeated five times — passed each run (1 test / 33 assertions); `php artisan test tests/Feature/QrCodeWorkflowTest.php tests/Feature/AccessibilityFoundationTest.php` — passed (11 tests / 100 assertions); full `php artisan test` — passed (211 tests / 1,070 assertions); `npm.cmd run build` — passed; `git diff --check` — passed. The QR regression test now pins dates to preserve its newest-first expectation deterministically; no QR production logic, endpoint, or storage configuration changed.
- Limitations: no frontend component/browser test framework exists in this repository. Automated checks do not prove keyboard, NVDA/Narrator, contrast, focus-return, zoom/reflow or WCAG conformance.

**Next:** complete the manual checks in `PHASE_1_MANUAL_TEST_CHECKLIST.md` and review this Phase 1 diff. Manual checks have not been performed and accessibility acceptance is pending. Phase 2 localization has not been started.

## Proposed implementation order (approval required before starting)

| Order | Scope | Likely affected areas | Database / dependency impact | Acceptance and test evidence |
|---|---|---|---|---|
| 1 | Agree production prerequisites, supported preference behavior, privacy and threat model | deployment runbook, storage config, architecture docs | None | Written confirmation of runtime, DB, persistent private storage, file limits and privacy boundaries. |
| 2 | Shared accessibility foundations | `resources/views/app.blade.php`, `resources/js/Layouts/*`, shared form, modal, dropdown, pagination, table, QR components, `resources/css/app.css` | None expected | Component tests plus keyboard and focus checks; manual NVDA/Narrator review on critical flows. |
| 3 | Locale selection and propagation | `bootstrap/app.php`, locale middleware, `HandleInertiaRequests`, root Blade, `resources/js/app.js`, catalogs and language control | Prefer session/cookie first (no schema); add per-user persistence only if cross-device setting is required and DB compatibility is verified. No localization package selected yet. | Laravel tests for locale/session/fallback/validation and Vue tests for catalogs/switching; verify archive record values untouched. |
| 4 | Progressive UI translation by workflow | navigation, auth, dashboard, archive CRUD/detail, QR, locations, circulation, retention, users, backup, reports and print templates | None | Screen-level language assertions; formatted dates/numbers; missing-key fallback checks. |
| 5 | Optional user-controlled TTS and STT | accessible shared controls and limited input/search surfaces | None | Capability/permission/failure/keyboard fallback tests; confirm STT before submission and TTS never auto-reads sensitive records. |
| 6 | Private OCR and text preview design/implementation | Form Requests, archive file service/controller, isolated job/service, authorized preview/search UI | Likely new extracted-text/status records; only after DB, storage, retention and privacy decisions | Isolated processing tests, authorization tests for every state, original-file hash/preservation checks, failure handling, OCR provenance and retention tests. Evaluate local Tesseract first; do not send files externally without approval. |
| 7 | Accessible PDF output assessment and implementation if feasible | dedicated PDF adapter/service and print view | No schema assumption | Validate generated PDFs for tags, order, language, selectable text, encryption/download access and screen-reader behavior; document limitations if library cannot meet requirements. |
| 8 | Full regression and staging readiness | existing feature tests plus browser/AT test setup and actual deployment pipeline | Staging migration plan only | Re-run existing auth/archive/QR/retention/backup/encryption/report suites on isolated DB; E2E keyboard/AT/reflow/high contrast/reduced-motion and staging storage/backup/rollback checks. |

## Smallest safe initial implementation scope (after prerequisites are approved)

Start with shared layout and shared controls: skip link/main landmark, focus-visible consistency, form error association, notification semantics, and a keyboard/screen-reader audit of existing native `<dialog>` and dropdown behavior. Add regression tests for those shared primitives. In parallel, establish a server-selected locale propagated through Inertia and a small catalog-backed switcher, initially persisting in the session. This avoids a database migration and preserves archive data. Expand translations by user workflow only after the foundation passes review.

Do not bundle OCR, speech processing, schema changes, QR changes, or storage changes into this first scope. OCR and accessible PDF generation need separate designs and acceptance evidence.

## Database and dependency position

- No user locale/preferences field or preferences JSON column was found in inspected migrations/model.
- Initial locale persistence recommendation: Laravel session (and optionally an explicit non-sensitive browser fallback) with a validated allowlist. Consider authenticated per-user persistence only if the product requires cross-device persistence; that would need an additive migration after confirming the production DB engine/version.
- No Vue I18n dependency is present. Before adding one, compare its compatibility with Vue 3.5/Inertia, catalog loading, SSR/build needs and Laravel validation integration. A single Vue catalog layer that accepts Laravel-shared locale is the goal; avoid parallel competing locale sources.
- No OCR/PDF dependency chosen. Assess local Tesseract and tagged-PDF capable libraries against PHP 8.2+, production host availability, file privacy and output validation before installation.

## Test strategy

Follow current PHPUnit feature-test conventions (`RefreshDatabase`, `Tests\\TestCase`, in-memory SQLite) for middleware, routes, session locale, authorization and service behavior. Add frontend tests only after selecting a framework compatible with the existing Vite/Vue setup. Keep tests isolated from production data and external services. Manual testing is required for keyboard flow, NVDA/Windows Narrator, zoom/reflow, contrast, reduced motion, browser speech API capability and generated PDF structure; automated tests alone cannot establish WCAG conformance.

No tests were run in Phase 0. Update this plan after each approved implementation phase with actual files, test commands/results, deviations, and remaining work.
