# Accessibility Audit (WCAG 2.2 AA)

This is a source inspection, not a browser/AT conformance certification. No screen reader, keyboard-only session, contrast analyzer, axe/Lighthouse or browser matrix was run.

## Existing foundations

- Semantic `main`, `nav`, `header`, headings, native buttons/forms and labels exist in layouts and many archive forms (`resources/js/Layouts/AppLayout.vue`, `AuthenticatedLayout.vue`, `Pages/Arsip/Create.vue`, `Edit.vue`).
- Some mobile nav, status/alert areas, close buttons and password controls use ARIA labels/state/live roles. `AppLayout.vue` handles reduced motion; `directives/reveal.js` bypasses reveal animation when reduced motion is requested.
- Focus-visible styles are present in some shared and page controls; Vue does not erase native keyboard support for actual buttons/links.

## Gaps and verification required

| Area | Evidence / affected files | Gap / risk |
|---|---|---|
| Language metadata | `resources/views/app.blade.php` uses `app()->getLocale()` | Defaults/persistence are not yet user-selectable; dynamic DB content language is unspecified. Validate lang changes across Inertia navigation. |
| Landmarks/headings | `Layouts/*`, many pages contain heading structure | Not every page has skip link, unique main landmark label or verified heading order. Audit page by page, including public and print pages. |
| Names/forms/errors | Archive forms have labels; controls and dynamic modals across `Components/*`, `Pages/*` | Do not assume every label is programmatically associated. Check `InputError`, select wrappers, icon-only buttons, table action buttons and error focus/association. |
| Dynamic announcements | `AppLayout.vue` uses live status and alert; activity polling composables | Polling updates may not announce appropriately; modal open/close/error/success and scan results require deliberate announcements. Avoid excessive announcements. |
| Modal and dropdown behavior | `Components/Modal.vue`, `Dropdown.vue`, many page-specific dialogs | Need keyboard open/close, focus placement/return, Escape behavior, inert background and trap checks. Source inspection alone cannot confirm. |
| Tables and QR | `Components/ArsipTable.vue`, QR components/pages | Verify captions, header scopes, sortable state announcement and nonvisual QR alternative (human-readable code/action). Camera scanning must have a keyboard/manual entry path. |
| Keyboard/focus | shared controls and pages; focus styles exist in parts | Test full tab order, visible focus, no traps, responsive menu and all custom dropdowns. Ensure custom focus:outline-none always has visible focus replacement. |
| Visual/reflow | `resources/css/app.css`, Tailwind classes throughout pages | Color contrast, forced colors, 200–400% zoom/reflow, content clipping and status not conveyed only by color remain unmeasured. |
| Motion | `directives/reveal.js`, `AppLayout.vue` | Reduced-motion handling exists in two places; verify all animations and transitions, including component-level classes. |
| Blind/deaf supports | search of `resources/js`, package manifest | No app-owned TTS/STT/speech features found. Browser/OS screen reader support depends on fixing semantic and dynamic issues. Deaf access needs captions/transcripts only if audio/video content is introduced; no such content workflow found. |
| OCR / accessible PDFs | `PdfEncryptionService`, `Arsip/Print.vue` | No OCR or tagged PDF generator. Printed page is browser HTML; PDF tagging, reading order, text layer and OCR quality are unverified. |

Priority remediation: establish shared semantic/keyboard/focus patterns and automated component checks; then manual NVDA/Windows Narrator + keyboard testing on login, archive CRUD/detail, scan, modal, reports and backup flows. WCAG 2.2 AA status: **not verified; meaningful gaps remain**.
