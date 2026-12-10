# Entity-Relationship Diagram (ERD)
## Sistem Arsip Kecamatan Grogol Selatan

> **Sinkron dengan database aktual** (diverifikasi `SHOW CREATE TABLE`, 2026-12-08).
> Skema acuan: [`sql_dump_erd.sql`](sql_dump_erd.sql). Tidak ada perbedaan kolom,
> relasi, maupun constraint antara dokumen ini dan dump.

---

## 1. USERS

**Tabel:** `users`
**Primary Key:** `id` (BIGINT, auto-increment)
**Business Key:** `email` (unique)

| Kolom | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| `id` | BIGINT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | PK teknis |
| `name` | VARCHAR(255) | NOT NULL | Nama lengkap petugas |
| `email` | VARCHAR(255) | UNIQUE, NOT NULL | Email login |
| `avatar_path` | VARCHAR(255) | NULLABLE | Foto profil |
| `email_verified_at` | TIMESTAMP | NULLABLE | Waktu verifikasi email |
| `password` | VARCHAR(255) | NOT NULL | Hash password |
| `remember_token` | VARCHAR(100) | NULLABLE | Token remember me |
| `created_at` | TIMESTAMP | NULLABLE | - |
| `updated_at` | TIMESTAMP | NULLABLE | - |
| `seksi_id` | BIGINT UNSIGNED | FK → `seksi.id`, NULLABLE, NULL ON DELETE | Unit kerja |
| `role` | ENUM('admin','staf') | NOT NULL, DEFAULT 'staf' | Level akses |
| `is_active` | BOOLEAN | NOT NULL, DEFAULT true | Status akun |
| `login_attempts` | INTEGER UNSIGNED | NOT NULL, DEFAULT 0 | Counter login gagal |

**Relasi:**
- `seksi_id` → `seksi.id` (BelongsTo)
- `users.id` ← `dokumen_arsip.dicatat_oleh` (HasMany DokumenArsip)
- `users.id` ← `dokumen_arsip.retensi_ditindak_oleh` (HasMany DokumenArsip)
- `users.id` ← `riwayat_sirkulasi.user_id` (HasMany Sirkulasi)
- `users.id` ← `riwayat_pengecekan_arsip.user_id` (HasMany Pengecekan)
- `users.id` ← `activity_logs.user_id` (HasMany Activity)

---

## 2. SEKSI

**Tabel:** `seksi`
**Primary Key:** `id` (BIGINT, auto-increment)
**Business Key:** `kode_seksi` (unique), `nama_seksi` (unique)

| Kolom | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| `id` | BIGINT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | PK teknis |
| `kode_seksi` | VARCHAR(10) | UNIQUE, NULLABLE | Kode unik seksi (PEM, EKB, KSR) |
| `nama_seksi` | VARCHAR(100) | UNIQUE, NOT NULL | Nama unit kerja |
| `keterangan` | TEXT | NULLABLE | Deskripsi seksi |
| `created_at` | TIMESTAMP | NULLABLE | - |
| `updated_at` | TIMESTAMP | NULLABLE | - |

**Data Awal:**
| kode_seksi | nama_seksi |
|------------|------------|
| PEM | Pemerintahan |
| EKB | Ekonomi Pembangunan |
| KSR | Kesejahteraan Rakyat |

**Relasi:**
- `seksi.id` → `users.seksi_id` (HasMany Users)
- `seksi.id` → `dokumen_arsip.seksi_id` (HasMany DokumenArsip)
- `seksi.id` → `rak_arsip.seksi_id` (HasMany RakArsip)

---

## 3. DOKUMEN ARSIP

**Tabel:** `dokumen_arsip`
**Primary Key:** `id` (BIGINT, auto-increment)
**Business Key:** `kode_arsip` (unique)

| Kolom | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| `id` | BIGINT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | PK teknis |
| `kode_arsip` | VARCHAR(50) | UNIQUE, NOT NULL | Nomor arsip resmi |
| `nomor_surat` | VARCHAR(150) | NOT NULL | Nomor surat masuk/keluar |
| `perihal` | VARCHAR(255) | NOT NULL | Perihal surat |
| `jenis_surat` | ENUM('masuk','keluar') | NOT NULL | Arah surat |
| `sifat_surat` | ENUM('biasa','penting','segera','rahasia') | NULLABLE, DEFAULT 'biasa' | Tingkat kepentingan |
| `tanggal_surat` | DATE | NOT NULL | Tanggal surat |
| `tanggal_diterima` | DATE | NULLABLE | Tanggal diterima |
| `asal_instansi` | VARCHAR(150) | NULLABLE | Instansi pengirim |
| `tujuan_instansi` | VARCHAR(150) | NULLABLE | Instansi tujuan |
| `seksi_id` | BIGINT UNSIGNED | FK → `seksi.id`, NOT NULL, CASCADE DELETE | Unit kerja |
| `rak_id` | BIGINT UNSIGNED | FK → `rak_arsip.id`, NULLABLE, NULL ON DELETE | Lokasi rak fisik |
| `boks_id` | BIGINT UNSIGNED | FK → `boks_arsip.id`, NULLABLE, NULL ON DELETE | Lokasi boks fisik |
| `keterangan_posisi` | TEXT | NULLABLE | Keterangan posisi detail |
| `file_path` | VARCHAR(255) | NULLABLE | Path berkas digital |
| `is_encrypted` | BOOLEAN | NOT NULL, DEFAULT false | Enkripsi file |
| `file_hash` | VARCHAR(64) | NULLABLE | Hash SHA-256 file |
| `retensi_kategori` | VARCHAR(30) | NOT NULL, DEFAULT 'ringan_5_tahun' | Kategori retensi |
| `retensi_tahun` | INTEGER UNSIGNED | NULLABLE | Durasi retensi kustom |
| `tanggal_kedaluwarsa` | DATE | NULLABLE | Tanggal kedaluwarsa |
| `retensi_dipertahankan` | BOOLEAN | NOT NULL, DEFAULT false | Tanda pertahanan |
| `retensi_ditindak_waktu` | TIMESTAMP | NULLABLE | Waktu tindakan retensi |
| `retensi_ditindak_oleh` | BIGINT UNSIGNED | FK → `users.id`, NULLABLE, NULL ON DELETE | Petugas penindak |
| `catatan_retensi` | TEXT | NULLABLE | Catatan tindakan retensi |
| `encrypted_at` | TIMESTAMP | NULLABLE | Waktu enkripsi |
| `qr_code_path` | VARCHAR(255) | NULLABLE | Path QR code image |
| `status_arsip` | ENUM('tersedia','hilang') | NOT NULL, DEFAULT 'tersedia' | Status ketersediaan dokumen |
| `jenis_dokumen` | VARCHAR(50) | NOT NULL, DEFAULT 'umum' | Klasifikasi (umum/khusus) |
| `nama_pemilik` | VARCHAR(150) | NULLABLE | Nama pemilik (dokumen khusus) |
| `nik_pemilik` | VARCHAR(20) | NULLABLE | NIK pemilik |
| `alamat_objek` | TEXT | NULLABLE | Alamat objek |
| `nomor_alas_hak` | VARCHAR(150) | NULLABLE | Nomor sertifikat/hak |
| `keterangan_profiling` | TEXT | NULLABLE | Catatan profiling |
| `status_pengecekan` | VARCHAR(50) | NOT NULL, DEFAULT 'belum_dicek' | Status pengecekan |
| `batas_pengembalian` | TIMESTAMP | NULLABLE | Kolom legacy (tidak dipakai alur status baru) |
| `dicatat_oleh` | BIGINT UNSIGNED | FK → `users.id`, NULLABLE, NULL ON DELETE | Petugas pencatat |
| `catatan` | TEXT | NULLABLE | Catatan tambahan |
| `created_at` | TIMESTAMP | NULLABLE | - |
| `updated_at` | TIMESTAMP | NULLABLE | - |
| `deleted_at` | TIMESTAMP | NULLABLE | Soft delete |

**Relasi:**
- `seksi_id` → `seksi.id` (BelongsTo)
- `rak_id` → `rak_arsip.id` (BelongsTo)
- `boks_id` → `boks_arsip.id` (BelongsTo)
- `dicatat_oleh` → `users.id` (BelongsTo)
- `retensi_ditindak_oleh` → `users.id` (BelongsTo)
- `dokumen_arsip.id` ← `riwayat_sirkulasi.dokumen_arsip_id` (HasMany)
- `dokumen_arsip.id` ← `riwayat_pengecekan_arsip.dokumen_arsip_id` (HasMany)

---

## 4. RAK ARSIP

**Tabel:** `rak_arsip`
**Primary Key:** `id` (BIGINT, auto-increment)
**Business Key:** `kode_rak` (unique)

> **Catatan:** Kapasitas muatan tidak disimpan di rak. Satuan muatan fisik adalah
> boks (lihat `boks_arsip.kapasitas`). Rak hanya berperan sebagai penanda lokasi
> teks. Gedung dan ruang tidak dikelola lewat tabel - menggunakan konstanta
> `RakArsip::GEDUNG` dan `RakArsip::RUANG`.

| Kolom | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| `id` | BIGINT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | PK teknis |
| `seksi_id` | BIGINT UNSIGNED | FK → `seksi.id`, NULLABLE, NULL ON DELETE | Unit kerja rak |
| `kode_rak` | VARCHAR(50) | UNIQUE, NOT NULL | Kode unik rak |
| `nama_rak` | VARCHAR(150) | NOT NULL | Nama rak |
| `nomor_rak` | VARCHAR(50) | NULLABLE | Nomor identifikasi rak |
| `deskripsi` | TEXT | NULLABLE | Keterangan rak |
| `is_active` | BOOLEAN | NOT NULL, DEFAULT true | Status aktif |
| `created_at` | TIMESTAMP | NULLABLE | - |
| `updated_at` | TIMESTAMP | NULLABLE | - |

**Relasi:**
- `seksi_id` → `seksi.id` (BelongsTo)
- `rak_arsip.id` → `boks_arsip.rak_id` (HasMany Boks)
- `rak_arsip.id` → `dokumen_arsip.rak_id` (HasMany Dokumen)

---

## 5. BOKS ARSIP

**Tabel:** `boks_arsip`
**Primary Key:** `id` (BIGINT, auto-increment)
**Business Key:** `kode_boks` (unique)

| Kolom | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| `id` | BIGINT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | PK teknis |
| `rak_id` | BIGINT UNSIGNED | FK → `rak_arsip.id`, NOT NULL, CASCADE DELETE | Posisi rak |
| `kode_boks` | VARCHAR(50) | UNIQUE, NOT NULL | Kode unik boks |
| `kapasitas` | INTEGER | NULLABLE | Jumlah dokumen maksimum di boks |
| `nomor_baris` | VARCHAR(20) | NULLABLE | Posisi baris/rak |
| `nomor_boks` | VARCHAR(50) | NULLABLE | Nomor fisik boks |
| `keterangan` | TEXT | NULLABLE | Keterangan boks |
| `is_active` | BOOLEAN | NOT NULL, DEFAULT true | Status aktif |
| `qr_path` | VARCHAR(255) | NULLABLE | Path QR code boks |
| `created_at` | TIMESTAMP | NULLABLE | - |
| `updated_at` | TIMESTAMP | NULLABLE | - |

**Relasi:**
- `rak_id` → `rak_arsip.id` (BelongsTo)
- `boks_arsip.id` → `dokumen_arsip.boks_id` (HasMany Dokumen)

---

## 6. RIWAYAT SIRKULASI

**Tabel:** `riwayat_sirkulasi`
**Primary Key:** `id` (BIGINT, auto-increment)

| Kolom | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| `id` | BIGINT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | PK teknis |
| `dokumen_arsip_id` | BIGINT UNSIGNED | FK → `dokumen_arsip.id`, NOT NULL, CASCADE DELETE | Referensi arsip |
| `user_id` | BIGINT UNSIGNED | FK → `users.id`, NOT NULL, CASCADE DELETE | Petugas terkait |
| `jenis_aksi` | ENUM(...) | NULLABLE | Jenis aksi |
| `pihak_terkait` | VARCHAR(150) | NULLABLE | Pihak terkait |
| `keterangan` | TEXT | NULLABLE | Catatan aksi |
| `waktu_aksi` | TIMESTAMP | NOT NULL, DEFAULT CURRENT_TIMESTAMP | Waktu aksi |
| `created_at` | TIMESTAMP | NULLABLE | - |
| `updated_at` | TIMESTAMP | NULLABLE | - |

**Nilai `jenis_aksi`:** `'dibuat'`, `'dipindai'`, `'dikembalikan'`, `'diarsipkan'`, `'ditemukan'`, `'dihilangkan'`

**Relasi:**
- `dokumen_arsip_id` → `dokumen_arsip.id` (BelongsTo)
- `user_id` → `users.id` (BelongsTo)

---

## 7. RIWAYAT PENGECEKAN ARSIP

**Tabel:** `riwayat_pengecekan_arsip`
**Primary Key:** `id` (BIGINT, auto-increment)

| Kolom | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| `id` | BIGINT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | PK teknis |
| `dokumen_arsip_id` | BIGINT UNSIGNED | FK → `dokumen_arsip.id`, NOT NULL, CASCADE DELETE | Referensi arsip |
| `user_id` | BIGINT UNSIGNED | FK → `users.id`, NOT NULL, CASCADE DELETE | Petugas pemeriksa |
| `status_sebelum` | VARCHAR(50) | NULLABLE | Status sebelum pengecekan |
| `status_sesudah` | VARCHAR(50) | NOT NULL | Status sesudah pengecekan |
| `catatan` | TEXT | NULLABLE | Catatan pemeriksa |
| `created_at` | TIMESTAMP | NULLABLE | - |
| `updated_at` | TIMESTAMP | NULLABLE | - |

**Relasi:**
- `dokumen_arsip_id` → `dokumen_arsip.id` (BelongsTo)
- `user_id` → `users.id` (BelongsTo)

---

## 8. ACTIVITY LOGS

**Tabel:** `activity_logs`
**Primary Key:** `id` (BIGINT, auto-increment)

| Kolom | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| `id` | BIGINT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | PK teknis |
| `user_id` | BIGINT UNSIGNED | FK → `users.id`, NULLABLE, NULL ON DELETE | Petugas pelaku |
| `action` | VARCHAR(100) | NOT NULL | Nama aksi/route |
| `route_name` | VARCHAR(255) | NULLABLE | Route name Laravel |
| `method` | VARCHAR(10) | NOT NULL | HTTP method |
| `description` | TEXT | NULLABLE | Deskripsi aksi |
| `ip_address` | VARCHAR(45) | NULLABLE | IP address |
| `user_agent` | TEXT | NULLABLE | User agent |
| `metadata` | JSON | NULLABLE | Metadata tambahan |
| `old_values` | JSON | NULLABLE | Nilai sebelum perubahan |
| `new_values` | JSON | NULLABLE | Nilai sesudah perubahan |
| `target_type` | VARCHAR(255) | NULLABLE | Tipe target (polymorphic) |
| `target_id` | BIGINT UNSIGNED | NULLABLE | ID target (polymorphic) |
| `target_label` | VARCHAR(255) | NULLABLE | Label target untuk display |
| `created_at` | TIMESTAMP | NULLABLE | - |
| `updated_at` | TIMESTAMP | NULLABLE | - |

**Index:** `['action', 'created_at']`, `['target_type', 'target_id']`

**Relasi:**
- `user_id` → `users.id` (BelongsTo)

> **Catatan:** `target_type` & `target_id` bersifat polymorphic - menyimpan referensi ke entitas yang dilindungi aktivitas (contoh: `target_type='dokumen'`, `target_id=5`). Karena polymorphic, kolom ini **tidak** memiliki foreign key fisik.

---

## 9. BERANDA SLIDES

**Tabel:** `beranda_slides`
**Primary Key:** `id` (BIGINT, auto-increment)

| Kolom | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| `id` | BIGINT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | PK teknis |
| `path` | VARCHAR(255) | NOT NULL | Path gambar slide |
| `sort` | INTEGER | NOT NULL, DEFAULT 0 | Urutan tampilkan |
| `created_at` | TIMESTAMP | NULLABLE | - |
| `updated_at` | TIMESTAMP | NULLABLE | - |

**Relasi:** Tidak ada foreign key (standalone)

---

## 10. MANFAAT

**Tabel:** `manfaat`
**Primary Key:** `id` (BIGINT, auto-increment)

| Kolom | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| `id` | BIGINT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | PK teknis |
| `judul` | VARCHAR(150) | NOT NULL | Judul manfaat |
| `deskripsi` | TEXT | NOT NULL | Penjelasan manfaat |
| `ikon` | VARCHAR(40) | NOT NULL, DEFAULT 'folder' | Icon name |
| `sort` | INTEGER | NOT NULL, DEFAULT 0 | Urutan tampilkan |
| `created_at` | TIMESTAMP | NULLABLE | - |
| `updated_at` | TIMESTAMP | NULLABLE | - |

**Relasi:** Tidak ada foreign key (standalone)

---

## 11. ALUR KERJA

**Tabel:** `alur_kerja`
**Primary Key:** `id` (BIGINT, auto-increment)

| Kolom | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| `id` | BIGINT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | PK teknis |
| `nomor` | VARCHAR(20) | NOT NULL | Nomor langkah |
| `judul` | VARCHAR(150) | NOT NULL | Judul tahap |
| `deskripsi` | TEXT | NOT NULL | Penjelasan tahap |
| `hasil` | VARCHAR(200) | NULLABLE | Output tahap |
| `sort` | INTEGER | NOT NULL, DEFAULT 0 | Urutan tampilkan |
| `created_at` | TIMESTAMP | NULLABLE | - |
| `updated_at` | TIMESTAMP | NULLABLE | - |

**Relasi:** Tidak ada foreign key (standalone)

> **Catatan:** `nomor` **tidak** unik di skema aktual - boleh ada dua tahap dengan
> nomor sama (mis. dua langkah "2" pada alur berbeda). Urutan tampil ditentukan
> `sort`, bukan `nomor`.

---

## 12. FAQ

**Tabel:** `faq`
**Primary Key:** `id` (BIGINT, auto-increment)

| Kolom | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| `id` | BIGINT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | PK teknis |
| `pertanyaan` | VARCHAR(255) | NOT NULL | Pertanyaan |
| `jawaban` | TEXT | NOT NULL | Jawaban |
| `sort` | INTEGER | NOT NULL, DEFAULT 0 | Urutan tampilkan |
| `created_at` | TIMESTAMP | NULLABLE | - |
| `updated_at` | TIMESTAMP | NULLABLE | - |

**Relasi:** Tidak ada foreign key (standalone)

---

## DIAGRAM RELASI (ASCII)

```
                        ┌──────────────┐
                        │    SEKSI     │
                        │   (PK: id)   │
                        │ kode_seksi   │
                        │ nama_seksi   │
                        │ keterangan   │
                        └──────┬───────┘
                               │ 1:N
        ┌──────────────────────┼──────────────────────┐
        │                      │                      │
        ▼                      ▼                      ▼
 ┌──────────────┐      ┌──────────────┐       ┌──────────────────┐
 │    USERS     │      │  RAK_ARSIP   │       │  DOKUMEN_ARSIP   │
 │  (PK: id)    │      │  (PK: id)    │       │   (PK: id)       │
 │ seksi_id *→  │      │ seksi_id *→  │       │ seksi_id *→      │
 │ email (UK)   │      │ kode_rak(UK) │       │ rak_id *→        │
 │ role         │      └──────┬───────┘       │ boks_id *→       │
 │ is_active    │             │ 1:N           │ dicatat_oleh *→  │
 └──────┬───────┘             ▼               │ retensi_...  *→  │
        │              ┌──────────────┐       └──────┬───────────┘
        │              │  BOKS_ARSIP  │              │ 1:N
        │              │  (PK: id)    │              │
        │              │ rak_id *→    │              ├──────────────────┐
        │              │ kapasitas    │              ▼                  ▼
        │              └──────────────┘   ┌────────────────────┐ ┌────────────────────────┐
        │                                 │ RIWAYAT_SIRKULASI  │ │ RIWAYAT_PENGECEKAN_ARSIP│
        │                                 │ (PK: id)           │ │ (PK: id)               │
        │                                 │ dokumen_arsip_id *→│ │ dokumen_arsip_id *→    │
        │                                 │ user_id *→         │ │ user_id *→            │
        │                                 └────────────────────┘ └────────────────────────┘
        │
        └──── 1:N ────┬──────────────────┬──────────────────────┐
                      ▼                  ▼                      ▼
             ┌────────────────┐  ┌────────────────────┐  ┌──────────────┐
             │ RIWAYAT_SIRKUL.│  │ RIWAYAT_PENGECEKAN │  │ ACTIVITY_LOGS│
             │  user_id *→    │  │  user_id *→        │  │ (PK: id)     │
             └────────────────┘  └────────────────────┘  │ user_id *→   │
                                                        │ target_type  │
                                                        │ target_id    │
                                                        └──────────────┘

── STANDALONE (tanpa FK) ────────────────────────────────
┌──────────────┐  ┌──────────┐  ┌────────────┐  ┌──────┐
│ BERANDA      │  │  MANFAAT │  │   ALUR     │  │  FAQ │
│ SLIDES       │  │          │  │   KERJA    │  │      │
│ (PK: id)     │  │ (PK: id) │  │ (PK: id)   │  │(PK:id)│
│ path         │  │ judul    │  │ nomor      │  │pertanyaan│
│ sort         │  │ deskripsi│  │ judul      │  │jawaban │
│              │  │ ikon     │  │ deskripsi  │  │ sort  │
└──────────────┘  └──────────┘  └────────────┘  └──────┘
```

**Catatan membaca diagram:**
- `DOKUMEN_ARSIP` adalah **induk pemilik** kedua tabel riwayat - bukan boks/rak.
  Boks dan rak hanya menandai **lokasi fisik** dokumen, tidak memiliki riwayat.
- `ACTIVITY_LOGS` bergantung pada `USERS`, bukan pada boks atau dokumen.

---

## LEGENDA

| Simbol | Arti |
|--------|------|
| `PK:` | Primary Key |
| `*→` | Foreign Key (relasi ke tabel lain) |
| `1:N` | Satu ke Banyak |
| `(FK)` | Kolom Foreign Key |
| `(PK)` | Kolom Primary Key |
| `NULLABLE` | Boleh kosong |
| `CASCADE DELETE` | Hapus data induk → hapus data anak |
| `NULL ON DELETE` | Hapus data induk → kolom jadi NULL |

---

## KETERANGAN BUSINESS KEY vs TECHNICAL PK

| Tabel | Technical PK | Business Key (Unique) |
|-------|-------------|----------------------|
| `users` | `id` | `email` |
| `seksi` | `id` | `kode_seksi`, `nama_seksi` |
| `dokumen_arsip` | `id` | `kode_arsip` |
| `rak_arsip` | `id` | `kode_rak` |
| `boks_arsip` | `id` | `kode_boks` |
| `riwayat_sirkulasi` | `id` | - (hanya jejak) |
| `riwayat_pengecekan_arsip` | `id` | - (hanya jejak) |
| `activity_logs` | `id` | - (hanya jejak) |
| `beranda_slides` | `id` | - |
| `manfaat` | `id` | - |
| `alur_kerja` | `id` | - (urutan via `sort`) |
| `faq` | `id` | - |

> **Technical PK** (`id`) dipakai untuk relasi internal database dan routing aplikasi.
> **Business Key** (`kode_arsip`, `kode_rak`, dll) dipakai untuk identifikasi publik, label, QR code, dan cetak dokumen.

---

## TENTANG UUID

Dokumen ini **hanya** memakai BIGINT `id` - sama persis dengan implementasi nyata.
UUID (mis. `550e8400-e29b-41d4-a716-446655440001`) **tidak** dipakai di skema mana pun.

Bila bab pembahasan perlu membahas UUID, ajukan sebagai *alternatif desain yang
dipertimbangkan lalu ditolak*: UUID memberi keamanan multi-server dan ID yang tak
bisa ditebak, tetapi memakan 36 byte per baris dan memperlambat join. Sistem ini
berjalan pada satu server dengan kebutuhan utama kecepatan query dan routing
integer, sehingga BIGINT `id` + business key (`kode_arsip`) dipilih.
