# QR delivery and archive storage

Archive-document QR SVGs are generated on demand at `/arsip/{kode_arsip}/qr.svg`. The endpoint uses the existing QR library and returns the SVG directly. It does not read or write a QR image file and does not require `public/storage`.

The QR endpoint is protected by the same authentication and section authorization checks as the archive detail page. The QR payload points to that protected detail route, using `APP_URL` as its origin. Set `APP_URL` to the stable, externally reachable application origin before generating labels. Do not use a temporary tunnel hostname for labels intended to remain in service. For local phone scanning, configure a local-network hostname or address that the phone can reach.

Existing `qr_code_path` values and physical QR files are retained for compatibility. The normal document create and update flows no longer create or repair those files. The explicit `qr-codes:repair` command remains available only for legacy file recovery and is not required for QR rendering.

## Deployment

No QR storage volume, storage symlink, QR repair command, or Start Command change is required for archive QR delivery.

Continue preserving `storage/app/private` and `storage/app/public` according to the existing archive-upload, avatar, site-image, backup, and box-QR requirements. Do not change attachment storage or create a broad `public/storage` symlink as part of this QR change.

When `APP_URL` changes, update the deployment environment and rebuild cached configuration as required by the platform. New on-demand QR images encode the configured origin. Existing printed labels cannot have their embedded host rewritten; if an older printed QR contains a retired temporary-tunnel URL, use the application's QR scanner, which extracts the archive code and submits it to the currently open application. A phone's native camera cannot follow a retired host.

## Verification

1. Authenticate as an administrator or staff member authorized for the document's section.
2. Open `/arsip/<kode_arsip>/qr.svg`. Expect HTTP 200, `Content-Type: image/svg+xml`, and SVG markup.
3. Confirm an unauthenticated request redirects to login and a staff member from another section receives HTTP 403.
4. Open the label preview, download the PNG, print or save as PDF, and scan the output. Confirm the destination opens the archive detail route and still enforces authentication.
5. Repeat after a fresh deployment. QR rendering should work even when no QR file or `public/storage` symlink exists.

Local tests do not verify EthioDeploy authentication, configured `APP_URL`, deployment routing, or the persistence of other archive files.
