# Translation Coverage Matrix — Phase 2B Baseline

**Status: Incomplete.** This matrix is an audit baseline, not an acceptance statement. Both locale choices exist, but interface copy is translated only where a screen explicitly calls the Vue catalog or Laravel catalog.

## Static Vue inventory

A Vue SFC AST scan covered **70 `.vue` files** and found **992 static text and selected label/ARIA/title/placeholder attribute occurrences**. It does not count strings assembled in script logic, server responses, library UI, database content, report/export code, or Blade. Static text still needs contextual classification because some values may be technical identifiers or source-data wording that must remain unchanged.

| Module | Screens/components inspected | Static occurrences | Indonesian UI | English UI | Backend | Print/report | Remaining work |
|---|---|---:|---|---|---|---|---|
| Shared layout and generic controls | Layouts, sidebar, generic back/confirmation controls | 43 | Partial | Partial | N/A | N/A | Translate remaining common controls, status/announcement labels, and modal copy. Module-specific controls are counted with their owning module below. |
| Public website | `Welcome.vue`, `Pages/Public/*`, public layout | 113 | Partial | Partial | Route responses mostly locale-neutral | N/A | Static marketing/help copy remains; database-authored FAQ/benefit/procedure records are intentionally preserved as source content. |
| Authentication | `Pages/Auth/*`, guest layout | 37 | Partial | Partial | Framework auth/validation catalogs exist; OTP/custom messages remain mixed | N/A | Forgot Password/OTP flow, remaining instructions, statuses, validation and auth exception messages. |
| Dashboard | `Dashboard.vue` | 56 | Indonesian-oriented | Incomplete | Dashboard data labels/statuses mixed | N/A | Cards, chart labels, statuses, alerts, summaries, and relative dates. |
| Document management | `Arsip/Index`, `Create`, `Edit`, `Show`, `Print`; archive form/detail/table/action/circulation/print-label components | 361 | Indonesian-oriented | Incomplete | Selected CRUD/circulation/retention flash messages translated; other controller/request errors remain | HTML print page is Indonesian-oriented | Filters, form fields/help/errors, detail/history, retention/inspection labels, QR actions, print headings/statuses, date display. |
| Archive boxes | `Boks/Index`, `Boks/QrCode`, box edit and print-label components | 99 | Indonesian-oriented | Incomplete | Some CRUD flash messages translated; QR and validation messages remain | Box QR labels remain mixed | Table/forms, QR page instructions, accessibility names, print labels, quantities and dates. |
| Racks and locations | `Rak/Index`, rack edit component | 56 | Indonesian-oriented | Incomplete | Some rack flash messages translated; validation and other errors remain | N/A | Forms, table, labels, constraints, confirmation and all location terminology. |
| QR scanning | `Scan/Index`, `Scan/BoksResult`, `QrScanner.vue` | 31 | Indonesian-oriented | Incomplete | Scan/API errors remain mixed | N/A | Camera/file instructions, permission/device errors, scan results and manual-entry alternatives. |
| User management | `Users/Index`, user action component | 78 | Indonesian-oriented | Incomplete | Some user success/error messages translated; custom validation and authorization messages remain | User export headings remain unreviewed | Forms, roles/states, dialogs, action menu, bulk operation feedback, export headings. |
| Profile and settings | `Profile/*` | 30 | Indonesian-oriented | Incomplete | Profile validation/flash messages remain mixed | N/A | Profile details, avatar, password and account deletion flows. |
| Backup and restore | `Backup/Index` | 59 | Indonesian-oriented | Incomplete | Backup creation success translated; restore/delete/error messages remain mixed | Backup export content needs review | Full workflow copy, validation, progress, restore summaries, safe user-facing errors, quantities and dates. |
| Activity log | `Activity/Index` | 29 | Indonesian-oriented | Incomplete | Persisted activity descriptions are source records; presentation labels are mixed | Activity export headings remain unreviewed | Filters, action labels, status/value labels, polling text and report headings. |

Occurrence totals sum to 992; module-specific shared components are assigned to their owning module to avoid double-counting. Status describes the current source review, not a machine-certified count of translatable strings.

## Backend and localization support

| Area | Indonesian | English | Remaining work |
|---|---|---|---|
| Locale/session selection | Implemented | Implemented | Automated coverage exists for default, selection, invalid session fallback, Inertia props and logout persistence. Browser switcher behavior still needs manual review. |
| Framework auth/password/validation/pagination | Existing catalogs | Existing catalogs | Review every framework/custom message, attribute name, OTP/password reset response and authentication exception. |
| Domain flash messages | Existing Indonesian wording plus selected keys | Selected messages translated | `messages.php` only covers selected archive, rack, box, user and backup creation flows. Inspect all controllers, requests, services, middleware and notifications. |
| Authorization / errors | Mixed or framework default | Mixed or framework default | Translate user-facing 403/404/419/500 and validation responses without exposing internal exception details. |
| Upload/download/file handling | Mixed | Incomplete | Review Form Requests, file services, controllers, QR responses, encryption/download failures and user-visible errors. |
| Reports and exports | Mostly Indonesian | Incomplete | Localize Excel headings, report descriptions and formatted dates/numbers. Preserve archive codes and record data. |
| Print templates | Mostly Indonesian | Incomplete | Add/propagate intended locale for document and box print/label views while preserving official wording and source metadata. |
| Database-authored public content | Original stored text | Original stored text | Deliberately not translated; no per-locale content model exists and no schema change is authorized. Confirm product accepts this exception. |

## Catalog reference check

`npm.cmd run check:locales` checks Indonesian/English catalog key parity and literal catalog references used in Vue. It passed for the current **104 paired Vue keys**. This check detects missing keys in migrated components only; it does not detect hardcoded UI text and does not establish coverage.

## Acceptance decision

Phase 2B is **not complete**. The outstanding work in this matrix is required before acceptance. Do not begin Phase 3 based on the current catalog check or passing regression suite alone.
