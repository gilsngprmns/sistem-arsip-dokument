# Storage, QR and PDF Audit

## Storage

`config/filesystems.php` defines local private and public local disks. `.env.example` selects `FILESYSTEM_DISK=local`; public disk root is `storage/app/public`, URL is `APP_URL/storage`, and standard public symlink is expected. Archive uploads are stored on `local` under `lampiran-arsip`; encrypted PDFs use private `arsip-encrypted` storage. Public images/assets use `PublicStorageAssetController`, which allowlists folders, blocks traversal, limits content to images, requires auth for avatars, adds nosniff and SVG sandbox headers.

Persistent local disk behavior on hosting is unknown. The hosting guide documents Vercel, which is generally an ephemeral/serverless context; validate actual platform persistence and writable storage before deployment. No S3 driver dependency/config override was verified beyond Laravel config and AWS example env fields. Public disk URLs and custom `/storage/{path}` route may behave differently behind proxies/CDNs.

## QR lifecycle

`UnifiedQrCodeService` dynamically emits SVG from URLs built with configured `APP_URL`: box QR -> public `/scan/boks/{kode_boks}`; document QR -> `/arsip/{kode_arsip}`. Document QR endpoint is authenticated and access-scoped; box scan result is explicitly public and reveals box location and associated documents. `BoksArsipController` offers QR image/QR routes; legacy model/migration fields include `dokumen_arsip.qr_code_path` and `boks_arsip.qr_path`. November migrations backfilled box paths and converted box QR to PNG; current unified document generation uses SVG. Tests: `QrCodeWorkflowTest` exists.

Production risk: QR payloads depend on correct externally reachable `APP_URL`, scheme, host, and reverse-proxy configuration. Localhost/default APP_URL produces unusable printed QR in production. Box QR's public endpoint is a deliberate information exposure requiring product/security confirmation. Existing stored QR references and path migration must be preserved; this audit made no changes.

## PDF and OCR

`PdfEncryptionService` uses Laravel Crypt and private local files; downloads are routed through document authorization in `ArsipController`. No PDF generator, OCR engine, searchable text extraction, tagged PDF or accessibility metadata library was found. Encryption is not equivalent to PDF password/accessibility support. OCR should be a separately designed job with private storage, access control, retention/deletion, audit trail, malware scanning and explicit decision about any external processor. No confidential archive content should leave the controlled environment without approved privacy design.
