# Translation Inventory

## Existing localization

Laravel has `lang/id` and `lang/en` auth, password, pagination and validation files. `.env.example` sets `APP_LOCALE=id`, fallback `en`, Faker `id_ID`; `resources/views/app.blade.php` emits the configured locale in `<html lang>`. No locale switch/persistence route or Vue I18n package was found. `HandleInertiaRequests.php` should be the central place to share locale metadata, but currently no user locale preference was found.

## Inventory by area

| Area | Current state | Main affected files |
|---|---|---|
| Authentication/validation | Some Laravel framework strings translated in both languages. Custom OTP/controller messages remain Indonesian. | `lang/{id,en}/*`, `app/Http/Controllers/Auth/*`, `app/Http/Requests/*` |
| Navigation/layout | Indonesian labels embedded directly in Vue; mixed English technical/status text | `resources/js/Layouts/*`, `Components/Sidebar.vue`, `SidebarNavItem.vue` |
| Archive, circulation, retention | Extensive Indonesian literals and status labels | `Pages/Arsip/*`, `Components/Arsip*.vue`, `ArsipController.php`, `DokumenArsip.php` |
| Boxes/racks/scanning | Indonesian labels and notifications; QR scanner library UI may be library-defined | `Pages/Boks/*`, `Pages/Rak/*`, `Pages/Scan/*`, `Components/QrScanner.vue`, controllers |
| Dashboard/activity/users/backup | Indonesian copy and mixed labels | `Pages/Dashboard.vue`, `Activity/Index.vue`, `Users/Index.vue`, `Backup/Index.vue` |
| Public content / database content | Admin-entered single-language text delivered unchanged | `HalamanPublikController`, `beranda_slides`/content models, public pages |
| Print/exports | Print headings and Excel column headings are literal strings; content records themselves are user data | `Pages/Arsip/Print.vue`, `app/Exports/*`, `ReportController.php` |
| Dates/numbers | Mix of Carbon translated formats and JavaScript/manual date formatters; locale not passed consistently | inline dashboard route, `Pages/*` date helpers |
| Exceptions / notifications | Indonesian strings in controllers/services/middleware passed to users; some low-level runtime details may surface | `app/Http/Controllers/*`, `app/Services/*`, middleware |

Implementation should distinguish interface copy from archive record content (which must not be translated or mutated). Recommended sources: Laravel translation keys for server validation/notifications, Vue I18n or a single shared catalog for Vue, shared locale negotiation/persistence, and `Intl.DateTimeFormat`/number formatting bound to that locale. Translate dynamic admin-authored public content by storing per-locale variants only if explicitly required; this is distinct from switching UI language.
