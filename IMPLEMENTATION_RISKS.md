# Inclusive Multilingual Archive System — Risks and Prerequisites

**Phase 0 status:** repository inspection only. No production host or database was accessed. Unknown items below must remain unknown until confirmed by the system owner/operator.

## Production prerequisites not verified

| Prerequisite | Repository evidence | State / required confirmation |
|---|---|---|
| Production PHP version and extensions | Composer requires PHP `^8.2`; local inspection CLI was PHP 8.3.33. | **UNKNOWN.** Confirm production PHP and required extensions before package selection or deployment. |
| Production SQL engine/version | `.env.example` defaults to SQLite; PHPUnit uses in-memory SQLite. | **UNKNOWN.** Confirm actual engine/version and JSON/index/migration capabilities before any schema proposal. |
| Persistent private storage | Application stores archive files on Laravel local disk; deployment guides mention Vercel/EthioDeploy but do not prove current topology or persistence. | **UNKNOWN.** Confirm current host, writable/persistent mount, backup/restore behavior and access controls. Do not implement OCR jobs relying on ephemeral local storage. |
| Upload size and infrastructure limits | `StoreArsipRequest` and `UpdateArsipRequest` enforce application-level limits (currently 5,120 KB) and MIME/extension rules. | **Application limit verified; host/proxy/PHP limits UNKNOWN.** Confirm `upload_max_filesize`, `post_max_size`, reverse-proxy limits, OCR resource/time limits and allowed formats. |
| Document privacy / external processing | Existing documents can contain sensitive personal/legal information; files are private and some PDFs are encrypted. | **External service approval not provided.** OCR/STT/TTS must not transmit confidential content to a service. Prefer local processing; obtain explicit approval and privacy assessment before any external transfer. Browser speech APIs may use remote processing depending on implementation/browser. |
| Accessibility/user requirements | Some semantic structure, ARIA statuses, visible focus utilities, native dialog and reduced-motion support exist. No AT/browser test results were supplied. | **UNKNOWN.** Confirm supported browser/AT matrix and user workflow priorities; conduct NVDA and Windows Narrator testing. |
| Locale preference scope | Laravel config defaults to `id` with `en` fallback; no persisted user locale exists. | Product decision needed: session-only vs cross-device per-account preference. Session-first avoids schema change. |

## Technical and security risks

| Risk | Evidence / impact | Mitigation before or during implementation |
|---|---|---|
| Locale state split | Laravel locale is configured globally and Inertia shares auth/flash/data, while Vue has no localization package/catalog. Changing only `<html lang>` would leave server validation/date/messages in the other language. | Use one validated server-selected locale, share it via Inertia, apply it to Laravel before validation/response rendering, and feed the same value to Vue. Test redirects and validation errors. |
| User serialization exposure | `HandleInertiaRequests` shares the authenticated `User` model. Adding a preferences field could accidentally expose internal preference data or expand serialized props. | Share only the safe locale/accessibility preferences intentionally; do not serialize arbitrary preference JSON to every page. |
| Accessibility regression across shared UI | Shared `Modal.vue`, `Dropdown.vue`, pagination, table and layouts affect broad workflows. Existing modal uses native `<dialog>` and Escape but has custom timing/body-scroll logic; dropdown uses a generic wrapper around its trigger and custom menu. | Audit and test shared primitives first; preserve behavior with keyboard regression tests and manual focus-return/AT checks. Avoid blanket ARIA roles that conflict with native semantics. |
| Content translation vs original records | Archive codes, names, legal text, metadata, PDFs and imported records are source data. | Translate interface labels only. Keep original document bytes and metadata unchanged; any translated metadata must live separately with explicit provenance. |
| Speech privacy and surprise | Speaking full document details without action could expose sensitive records to nearby listeners. Browser speech support and voice availability vary. | User-initiated, scoped selection only; no autoplay; stop control and graceful unsupported state; ensure TTS is described as an aid, not screen-reader replacement. |
| STT privacy/recognition | Browser recognition may depend on external services, can misrecognize identifiers/names and may fail permission checks. | Check capability/language, disclose microphone use, show editable draft, require explicit submit, retain normal keyboard entry, and do not submit audio/transcript automatically. Do not promise BISINDO translation. |
| OCR authorization and data lifecycle | Extracted text can be as sensitive as the source document and searchable text can widen exposure. | Store separately, inherit existing document authorization, scope search queries, track processing status/failure/provenance, preserve originals and define retention/deletion. Local processing preferred. |
| OCR resource exhaustion | Large or malformed uploads can consume CPU, memory and disk. | Confirm limits and host capacity; process asynchronously with bounded resources, validated formats, timeouts, retries and operational monitoring. |
| Accessible PDF assumptions | Existing print page is HTML; no tagged PDF/OCR generator is installed. OCR alone does not produce tags/reading order. | Select a library only after a proof of concept; validate actual output with PDF accessibility tooling and AT. Document infeasibility instead of claiming access. |
| Schema change portability | No preference JSON column exists; production DB is unknown. | Avoid migration for initial session locale. If persistent user settings are required, use a reviewed additive nullable migration compatible with the confirmed engine and test it on staging. |
| Existing functionality regression | QR generation, backups, encrypted file downloads, retention, role scoping and private storage are sensitive workflows. | Keep them out of initial scope; add regression tests around any cross-cutting route/middleware/serialization changes. Do not alter QR/storage architecture absent a separately justified defect. |

## Current worktree note

The inspected branch is `main`. At Phase 0 start, the working tree contained ten untracked repository-audit documents from the preceding task. They are not part of this plan and have been left untouched. Review them deliberately before staging or committing.

## Gate

Proceed only after the production runtime, database, durable storage and privacy constraints are confirmed, and after the user reviews this plan and risk register. This task turn ends at Phase 0; no later phase is authorized by the pasted execution strategy until those findings have been presented and reviewed.
