# Implementation Readiness

## A. Current architecture

Laravel 12 serves session-authenticated web routes and Inertia responses. Vue 3 pages/components render the UI; Vite builds assets. Eloquent models and migrations define an archive domain with users/sections, documents, rack/box location, circulation, inspection, retention and activity logs. Controllers orchestrate most workflows; several cross-cutting services centralize QR, PDF encryption, backup and numbering.

## B. Existing technical debt

- Large `ArsipController` and a dashboard closure in `routes/web.php` mix queries, workflow and response assembly.
- Many hardcoded Indonesian strings across client and server; locale files only cover framework/common strings.
- No frontend localization or user preference persistence.
- Accessibility is uneven and has not been tested with keyboard/screen readers; custom modals, QR, polling and tables are likely remediation areas.
- File persistence, production DB/runtime and deployment topology are unverified; local storage assumptions are material.
- Public QR box path exposes location/document data without login by design.
- Duplicate/possibly legacy page/layout and QR path structures need an ownership map before refactor.

## C. Feature compatibility matrix

| Capability | Compatibility | Evidence / condition |
|---|---|---|
| Vue I18n | Good | Vue 3/Inertia architecture; package absent, can be introduced after shared locale bootstrap. |
| Laravel localization | Good, partial baseline exists | `lang/id`, `lang/en`, configured locale and validation translations; persistence/switching absent. |
| NVDA / Narrator | Unknown, likely achievable | Semantic markup and some ARIA/focus exist; no AT testing; remediate and test workflows. |
| Semantic HTML / ARIA | Partial | Native landmarks/labels/statuses exist; inconsistent and unverified; avoid ARIA in place of native controls. |
| Web Speech API | Conditional | No current implementation. Browser support, language quality and remote processing/privacy vary; design opt-in and non-speech fallback. |
| OCR | Conditional | No engine/workflow. Can process private stored files via isolated service/job; choose local/on-prem vs vendor only after privacy review. |
| Accessible PDF | Low / unimplemented | Print view exists, no PDF generation/tagging dependency. Need tagged PDF strategy and validation tooling; OCR alone does not make PDFs accessible. |

## D. Recommended implementation order

1. Confirm production topology, persistence, DB engine, threat model and preference requirements.
2. Additive locale/preference design; server locale middleware and Inertia propagation; Vue message catalogs and server translation coverage.
3. Shared accessibility foundations (language metadata, skip link, focus, form errors, modal/dialog and live-region primitives) and baseline manual/automated tests.
4. Remediate core flows (login, dashboard, archive list/form/detail, scan, backup/report) using keyboard + NVDA/Narrator testing.
5. Add optional TTS/STT with explicit user control and privacy-first processing/fallbacks.
6. OCR/accessibility document workflow after storage/security design; separate OCR text from original record, track provenance/confidence and user review.
7. Accessible PDF generation/tagging and end-to-end document quality checks.

## E. Existing files likely to modify

Locale: `bootstrap/app.php`, `app/Http/Middleware/HandleInertiaRequests.php`, `routes/web.php`, `app/Models/User.php`, `resources/js/app.js`, `resources/views/app.blade.php`, `lang/id/*`, `lang/en/*`, `composer.json`, `package.json`.

Accessibility: `resources/js/Layouts/*`, `resources/js/Components/Modal.vue`, `Dropdown.vue`, `ArsipTable.vue`, `QrScanner.vue`, `InputError.vue`, `InputLabel.vue`, then individual `resources/js/Pages/*`; `resources/css/app.css`.

Document pipeline likely touches `app/Http/Controllers/ArsipController.php`, Form Requests, `app/Services/PdfEncryptionService.php`, `config/filesystems.php`, `routes/web.php`, migrations and archive pages. Exact list depends on approved design; no source was modified.

## F. Proposed new files

- Vue locale catalog/bootstrap module and locale switch component.
- Laravel locale-selection middleware/route or equivalent shared policy.
- Additive user preferences migration/model cast only if cross-device persistence is approved.
- Shared accessible dialog/live-region/skip-link utilities if current primitives fail verification.
- OCR job/service/result model and document review UI only after privacy and storage architecture are chosen.
- Tagged PDF generation adapter and validation/acceptance fixtures after library selection.

## G. Database changes

No existing preference JSON field found. Optional locale/accessibility preferences can use a nullable preferences JSON or explicit columns on users; target DB compatibility is unknown. OCR metadata/provenance likely needs separate records, not archive user-authored metadata columns. All schema work requires a new reviewed additive migration; none created or run.

## H. Regression risks

Locale propagation can change validation, dates, emails and exports. Shared layout changes affect every page/auth state. Modal and form fixes affect archive CRUD, users, backup and public content. Speech controls may conflict with browsers and sensitive screen content. OCR/PDF changes touch upload, encryption, download, backup/restore and retention. QR behavior must remain untouched unless separately reviewed.

## I. Production risks

Production platform and persistent disk are unknown; QR URLs require externally correct `APP_URL`; encrypted PDF recovery depends on APP_KEY; backup/restore and local SQLite/session/cache/queue defaults may not suit multiple instances; actual DB migration state and private file backups are unknown.

## J. Testing strategy

- Locale: feature tests for locale selection/session/user fallback, validation, email and export language; Vue tests for every key catalog and no missing-key fallback; verify stored archive text unchanged.
- Accessibility: automated axe checks plus manual keyboard, 200% zoom/forced colors, NVDA and Narrator flows for login, forms, tables, dialogs, scanning, reports and backup; verify live-region announcements and focus return.
- Speech: browser support matrix, permission denial/offline behavior, opt-in, no unintended audio transmission, language selection, keyboard alternatives.
- OCR: representative sensitive and low-quality scans; accuracy/confidence, correction workflow, original preservation, access control, retention, deletion and no external transfer by default.
- PDF: tagged structure, reading order, text extraction/OCR, keyboard/screen-reader checks, contrast and password/encryption compatibility; verify encrypted and plain files through backup/restore.
- Integration/deploy: staging tests on actual DB/filesystem/runtime with migration dry review, persistent storage, QR public URL and rollback/restore procedures. Do not run destructive tests in production.

## K. Readiness decision

**READY WITH PREREQUISITES.** Core architecture and a substantial archive feature/test suite exist, and Laravel localization has a useful partial baseline. However, frontend localization, preference persistence, OCR/accessibility PDF and speech features are absent; accessibility is not WCAG-verified; production storage, DB and hosting behavior are unknown. First establish deployment/privacy decisions and then implement additive locale and shared accessibility foundations. No implementation has begun pending review/approval of this audit.
