# Repository Architecture

## Overview

This is a Laravel application using Inertia.js to render Vue 3 single-file components. Laravel routes return Inertia page names and serialized model/query data. Vue pages call named routes through Ziggy and submit through Inertia/Axios. Business behavior primarily lives in controllers, Eloquent models, observers, middleware and a few focused services; no repository layer or general API versioning layer was found.

## Request flow

```mermaid
flowchart TD
  Browser[Browser: Vue 3 / Inertia] -->|HTTP + session / CSRF| Web[Laravel web routes]
  Web --> Middleware[auth, active, verified, admin]
  Middleware --> Controllers[Controllers / Form Requests]
  Controllers --> Models[Eloquent models]
  Controllers --> Services[QR / PDF encryption / backup / numbering]
  Models --> DB[(Configured SQL database)]
  Services --> Disk[(Laravel local/public disks)]
  Controllers -->|Inertia props / redirects / downloads| Browser
  Browser --> Vite[Vite build: Vue + CSS]
```

## Components and coupling

- Shared UI: layouts, `Components/*`, modal/form primitives, navigation, icons, pagination, QR scanner. `AuthenticatedLayout.vue` and `AppLayout.vue` overlap in authenticated shell responsibilities; actual route/page adoption should be mapped before consolidating.
- Backend shared logic: `ArsipController` is a large orchestration point for documents, circulation, retention, uploads, downloads, QR, print and export. Dashboard aggregation is an inline closure in `routes/web.php`. `UnifiedQrCodeService`, `PdfEncryptionService`, backup services and `ArsipNumberGeneratorService` centralize selected concerns.
- Repeated/hardcoded logic: Indonesian user-facing strings are embedded throughout Vue and controller responses; create/edit forms and module-specific modal flows have substantial page-specific markup. Public pages have parallel `Pages/HalamanPublik` and `Pages/Public` folders with uncertain duplication/usage.
- Data-flow boundary: Inertia props carry Eloquent data to Vue; named web routes serve actions and downloads. `routes/web.php` includes both ordinary page routes and `/api/*` endpoints. No `routes/api.php` exists in discovered files.
- Risk/coupling: authorization is partly enforced by route middleware and partly by explicit `assertDocumentAccess`; queries and business rules are mixed into route closures/controllers. New locale/accessibility cross-cutting behavior should be introduced centrally at app bootstrap/Inertia middleware/layout level after compatibility review.

## Backend map

Routes are in `routes/web.php`, `routes/auth.php`, and `routes/console.php`. Controllers are under `app/Http/Controllers`; validation in `app/Http/Requests`; Eloquent entities in `app/Models`; services in `app/Services`; activity observer and middleware under their named directories. Scheduled/console behavior includes `app/Console/Commands/CadangkanArsip.php`.

## Frontend map

`resources/js/app.js` bootstraps Vue, Inertia, Ziggy, reveal directive and AppIcon. Pages are discovered with `import.meta.glob('./Pages/**/*.vue')`. `resources/js/Layouts` contains public, guest and authenticated layouts. Components, composables, directives, config and utilities are under `resources/js`.

## Extension points

Locale propagation belongs in Laravel locale middleware plus `HandleInertiaRequests` and a frontend locale source; user preference storage has no current column. Accessibility foundations can be standardized in shared layouts and primitives before page-specific remediation. OCR/PDF processing should be an isolated private-storage service and asynchronous workflow only after privacy, file retention and operational design. These are recommendations, not implemented behavior.
