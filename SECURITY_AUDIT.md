# Security Audit

Source-based risk register only; no penetration test, production configuration review or live endpoint probing was performed.

| Risk | Evidence | Severity / action |
|---|---|---|
| Public box QR reveals data | `routes/web.php` public `scan.boks`; controller and comment intentionally allow camera access without auth | High privacy/design decision: minimize fields, consider unguessable/revocable token or authenticated view. Verify exposure approved. |
| Storage endpoint exposes allowlisted public assets | `PublicStorageAssetController` allowlist, path validation, MIME image-only, avatar auth | Medium: review public QR/content asset sensitivity, cache policy and all call sites. Guardrails exist. |
| Document authorization consistency | `auth,active` group; `admin` routes; `assertDocumentAccess` on detail/file/QR | High if any action/query misses section scoping; audit each mutation/export/download and tests. |
| Upload abuse/content validation | `StoreArsipRequest`/`UpdateArsipRequest` validation exists; local private storage | Medium: verify MIME/size/content inspection and encrypted path cleanup on failed DB transactions. No malware scanner observed. |
| PDF cryptographic lifecycle | Laravel `Crypt` and key-derived encryption, private disk; security tests | High operational dependency on APP_KEY backup/rotation and authenticated decryption. Confirm encryption mode/integrity and key recovery procedures. |
| CSRF/session | Laravel web stack and session auth; `.env.example` has `SESSION_ENCRYPT=false`, 120-minute lifetime | Production values unknown; confirm HTTPS, secure/httpOnly/sameSite cookie and proxy settings. CSRF route middleware presumed framework default, not independently runtime-verified. |
| XSS | Vue escapes interpolation by default; public content rendered via Vue | Medium: search `v-html` and unsafe HTML pathways before translating/admin content changes; sanitize any rich text. |
| Auth hardening | login attempts columns, custom OTP reset, active account checks, verified dashboard | Medium: rate limits, OTP expiry/replay/delivery secrecy and production mail configuration should be verified; custom reset tests exist. |
| Backups / restore | Admin-only backup routes; import restores DB and files | High impact: strict archive validation, authorization, integrity, size limits, safe extraction and audit review; test only in isolated environment. |
| TTS/STT/OCR privacy | No integrations currently found | High future design requirement: browser speech APIs may transmit audio to vendor services; OCR vendors receive sensitive documents. Prefer local/on-prem processing or explicit consent, minimization, retention and DPIA/security review. |

Positive controls observed: admin middleware, active user middleware, section-scoped document query/access helper, throttles on admin polling, private local document storage, encryption metadata/hash, activity logging, and storage path/MIME restrictions. Production configuration and actual role policies remain unknown.
