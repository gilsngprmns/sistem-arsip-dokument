# ERD Mermaid - Sistem Arsip Kecamatan Grogol Selatan

> **Sinkron dengan database aktual** (diverifikasi `SHOW CREATE TABLE`, 2026-12-09).
> PK BIGINT di seluruh tabel - bukan UUID. Nama entitas sama dengan nama tabel nyata.
> `dokumen_arsip.status_arsip` = ENUM('tersedia','hilang') DEFAULT 'tersedia'.

**Cara menyalin (penting):**

Buka [mermaid.live](https://mermaid.live), lalu salin **hanya isi blok kode** di
bawah - mulai dari baris `erDiagram` sampai tanda kurung `}` terakhir -
**tanpa** pagar pembuka ` ```mermaid ` dan pagar penutup ` ``` `.
Mermaid.live menerima badan diagram polos. Menyertakan pagar kode akan
menghasilkan error:

```
Parse error in diagram … No diagram type detected
```

---

```mermaid
erDiagram
    seksi ||--o{ users : "seksi_id"
    seksi ||--o{ rak_arsip : "seksi_id"
    seksi ||--o{ dokumen_arsip : "seksi_id"
    rak_arsip ||--o{ boks_arsip : "rak_id"
    rak_arsip ||--o{ dokumen_arsip : "rak_id"
    boks_arsip ||--o{ dokumen_arsip : "boks_id"
    users ||--o{ dokumen_arsip : "dicatat_oleh"
    users ||--o{ dokumen_arsip : "retensi_ditindak_oleh"
    dokumen_arsip ||--o{ riwayat_sirkulasi : "dokumen_arsip_id"
    dokumen_arsip ||--o{ riwayat_pengecekan_arsip : "dokumen_arsip_id"
    users ||--o{ riwayat_sirkulasi : "user_id"
    users ||--o{ riwayat_pengecekan_arsip : "user_id"
    users ||--o{ activity_logs : "user_id"

    seksi {
        bigint id PK
        varchar kode_seksi UK
        varchar nama_seksi UK
        text keterangan
        timestamp created_at
        timestamp updated_at
    }

    users {
        bigint id PK
        varchar name
        varchar email UK
        varchar avatar_path
        timestamp email_verified_at
        varchar password
        varchar remember_token
        bigint seksi_id FK
        enum role
        boolean is_active
        int login_attempts
        timestamp created_at
        timestamp updated_at
    }

    rak_arsip {
        bigint id PK
        bigint seksi_id FK
        varchar kode_rak UK
        varchar nama_rak
        varchar nomor_rak
        text deskripsi
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    boks_arsip {
        bigint id PK
        bigint rak_id FK
        varchar kode_boks UK
        int kapasitas
        varchar nomor_baris
        varchar nomor_boks
        text keterangan
        boolean is_active
        varchar qr_path
        timestamp created_at
        timestamp updated_at
    }

    dokumen_arsip {
        bigint id PK
        varchar kode_arsip UK
        varchar nomor_surat
        varchar perihal
        enum jenis_surat
        enum sifat_surat
        date tanggal_surat
        date tanggal_diterima
        varchar asal_instansi
        varchar tujuan_instansi
        bigint seksi_id FK
        bigint rak_id FK
        bigint boks_id FK
        text keterangan_posisi
        varchar file_path
        boolean is_encrypted
        varchar file_hash
        varchar retensi_kategori
        int retensi_tahun
        date tanggal_kedaluwarsa
        boolean retensi_dipertahankan
        timestamp retensi_ditindak_waktu
        bigint retensi_ditindak_oleh FK
        text catatan_retensi
        timestamp encrypted_at
        varchar qr_code_path
        enum status_arsip
        varchar jenis_dokumen
        varchar nama_pemilik
        varchar nik_pemilik
        text alamat_objek
        varchar nomor_alas_hak
        text keterangan_profiling
        varchar status_pengecekan
        timestamp batas_pengembalian
        bigint dicatat_oleh FK
        text catatan
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }

    riwayat_sirkulasi {
        bigint id PK
        bigint dokumen_arsip_id FK
        bigint user_id FK
        enum jenis_aksi
        varchar pihak_terkait
        text keterangan
        timestamp waktu_aksi
        timestamp created_at
        timestamp updated_at
    }

    riwayat_pengecekan_arsip {
        bigint id PK
        bigint dokumen_arsip_id FK
        bigint user_id FK
        varchar status_sebelum
        varchar status_sesudah
        text catatan
        timestamp created_at
        timestamp updated_at
    }

    activity_logs {
        bigint id PK
        bigint user_id FK
        varchar action
        varchar route_name
        varchar method
        text description
        varchar ip_address
        text user_agent
        json metadata
        json old_values
        json new_values
        varchar target_type
        bigint target_id
        varchar target_label
        timestamp created_at
        timestamp updated_at
    }

    beranda_slides {
        bigint id PK
        varchar path
        int sort
        timestamp created_at
        timestamp updated_at
    }

    manfaat {
        bigint id PK
        varchar judul
        text deskripsi
        varchar ikon
        int sort
        timestamp created_at
        timestamp updated_at
    }

    alur_kerja {
        bigint id PK
        varchar nomor
        varchar judul
        text deskripsi
        varchar hasil
        int sort
        timestamp created_at
        timestamp updated_at
    }

    faq {
        bigint id PK
        varchar pertanyaan
        text jawaban
        int sort
        timestamp created_at
        timestamp updated_at
    }
```

---

## Kardinalitas

| Induk | Anak | Kolom FK | ON DELETE |
|-------|------|----------|-----------|
| `seksi` | `users` | `seksi_id` | SET NULL |
| `seksi` | `rak_arsip` | `seksi_id` | SET NULL |
| `seksi` | `dokumen_arsip` | `seksi_id` | CASCADE |
| `rak_arsip` | `boks_arsip` | `rak_id` | CASCADE |
| `rak_arsip` | `dokumen_arsip` | `rak_id` | SET NULL |
| `boks_arsip` | `dokumen_arsip` | `boks_id` | SET NULL |
| `users` | `dokumen_arsip` | `dicatat_oleh` | SET NULL |
| `users` | `dokumen_arsip` | `retensi_ditindak_oleh` | SET NULL |
| `dokumen_arsip` | `riwayat_sirkulasi` | `dokumen_arsip_id` | CASCADE |
| `dokumen_arsip` | `riwayat_pengecekan_arsip` | `dokumen_arsip_id` | CASCADE |
| `users` | `riwayat_sirkulasi` | `user_id` | CASCADE |
| `users` | `riwayat_pengecekan_arsip` | `user_id` | CASCADE |
| `users` | `activity_logs` | `user_id` | SET NULL |

`beranda_slides`, `manfaat`, `alur_kerja`, dan `faq` tidak memiliki FK.

---

## Catatan skema

| Pernyataan | Kebenaran |
|-----------|----------|
| `rak_arsip.kapasitas` | **Tidak ada** - `kapasitas` ada di `boks_arsip` |
| `alur_kerja.nomor` UNIQUE | **Tidak unik** - urutan pakai `sort` |
| `sifat_surat` NOT NULL | **NULLABLE** (default `'biasa'`) |
| FK `ON UPDATE CASCADE` | **Tidak ada** - `UPDATE_RULE` = `NO ACTION` (setara `RESTRICT` di InnoDB) |
| Tabel pengecekan | `riwayat_pengecekan_arsip` (bukan `RIWAYAT_PENGECEKAN`) |
| `activity_logs.target_id` | Polymorphic - sengaja tanpa FK fisik |
| `dokumen_arsip.status_arsip` | ENUM('tersedia','hilang') DEFAULT 'tersedia' |
