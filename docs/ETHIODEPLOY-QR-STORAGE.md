# EthioDeploy QR and archive-file storage

Document QR files and approved public images use Laravel's `public` disk, rooted at `storage/app/public`. New archive attachments use Laravel's private `local` disk, rooted at `storage/app/private`. Both locations must persist across releases and be shared by every PHP instance.

The PHP runtime user must be able to read and write both locations. Set ownership and permissions through the platform's volume settings; do not make either directory world-writable.

Before attaching a new or empty volume, back up the database, `storage/app/public`, and `storage/app/private`. Existing non-encrypted archive attachments may still be in `storage/app/public/lampiran-arsip`; preserve them for authenticated access and backups.

## Release steps

The application serves only allowlisted public media through a Laravel route. Do not create a broad `public/storage` symlink: archive attachments must not be web-accessible by path.

If `public/storage` already exists, inspect it first. If it is a symlink to the public disk, back up and verify the target, then remove only that configured symlink:

```sh
php artisan storage:unlink
```

Check for QR files that need recovery:

```sh
php artisan qr-codes:repair --dry-run
```

After reviewing the dry-run count, repair missing or invalid files in place:

```sh
php artisan qr-codes:repair
```

No Start Command change or storage symlink is required.

QR image requests use the current application origin. The QR payload itself is an absolute archive-detail URL: when generated during a web request it uses that request's host; repair commands use `APP_URL`. Set `APP_URL` to the current public base URL before CLI repairs. If a temporary tunnel URL changes, update `APP_URL`, clear/rebuild cached configuration as applicable, and refresh the existing QR images in place:

```sh
php artisan qr-codes:repair --dry-run --refresh
php artisan qr-codes:repair --refresh
```

## Verification

For a repaired SVG path, request `/storage/qrcodes/<filename>.svg` on the current host and confirm HTTP 200 with `Content-Type: image/svg+xml`. Confirm that direct requests to `/storage/lampiran-arsip/...` return 404 and that authorized requests to `/arsip/<kode>/file` still work. Verify both persistent storage locations and permissions after redeploy. A successful local test does not verify EthioDeploy persistence.
