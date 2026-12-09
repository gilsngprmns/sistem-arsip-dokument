# Database Architecture

## Schema overview

Migrations define Laravel support tables (`users`, `password_reset_tokens`, `sessions`, cache, jobs), archive domain tables (`seksi`, `dokumen_arsip`, `riwayat_sirkulasi`, `lokasi_arsip`, `rak_arsip`, `boks_arsip`, `riwayat_pengecekan_arsip`), `activity_logs`, and public content tables (`beranda_slides`, `manfaat`, `alur_kerja`, `faq`). See `database/migrations/*` and `docs/ERD.md`.

```mermaid
erDiagram
  SEKSI ||--o{ USERS : assigns
  SEKSI ||--o{ DOKUMEN_ARSIP : owns
  SEKSI ||--o{ RAK_ARSIP : scopes
  LOKASI_ARSIP ||--o{ RAK_ARSIP : contains
  RAK_ARSIP ||--o{ BOKS_ARSIP : contains
  RAK_ARSIP ||--o{ DOKUMEN_ARSIP : locates
  BOKS_ARSIP ||--o{ DOKUMEN_ARSIP : stores
  USERS ||--o{ DOKUMEN_ARSIP : records
  USERS ||--o{ RIWAYAT_SIRKULASI : performs
  DOKUMEN_ARSIP ||--o{ RIWAYAT_SIRKULASI : tracks
  USERS ||--o{ RIWAYAT_PENGECEKAN_ARSIP : inspects
  DOKUMEN_ARSIP ||--o{ RIWAYAT_PENGECEKAN_ARSIP : inspected
  USERS ||--o{ ACTIVITY_LOGS : creates
```

Foreign keys are explicit for primary ownership/location/history relationships. Several are nullable with `nullOnDelete`; archive ownership/section and circulation history use cascade behavior. Unique keys include email, archive/box/rack/location identifiers and section names/code. Activity logs include JSON metadata/value snapshots and action/time and target indexes. No user preferences JSON column or existing locale/accessibility preference field was found. JSON use is confined to activity snapshots in inspected migrations.

## Preferences recommendation

Safest initial option: persist only a validated locale (`id`/`en`) and small accessibility preferences in either a dedicated JSON preferences field or explicit nullable columns on `users`, after reviewing DB engine constraints and policy. Do not place preferences in archive metadata or activity logs. Additive nullable migration with defaults applied at read time preserves existing rows; decide preference schema only after confirming target DB and supported preference schema. Keep browser-local preference as a transitional fallback if cross-device persistence is not required. No migration was run or created.

## Integrity cautions

The location hierarchy was restructured in November 2026 and QR backfill/conversion migrations followed. Treat those existing migrations/data transformations as high-sensitivity. DB engine/version, deployed migration state, row counts and production constraints are unknown because this audit did not connect to a database.
