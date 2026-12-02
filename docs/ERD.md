# Entity-Relationship Diagram (ERD)
## Sistem Arsip Kecamatan Grogol Selatan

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
| `email_verified_at` | TIMESTAMP | NULLABLE | Waktu verifikasi email |
| `password` | VARCHAR(255) | NOT NULL | Hash password |
| `seksi_id` | BIGINT UNSIGNED | FK → `seksi.id`, NULLABLE | Unit kerja |
| `role` | ENUM('admin','staf') | DEFAULT 'staf' | Level akses |
| `is_active` | BOOLEAN | DEFAULT true | Status akun |
| `avatar_path` | VARCHAR(255) | NULLABLE | Foto profil |
| `login_attempts` | INTEGER | DEFAULT 0 | Counter login gagal |
| `remember_token` | VARCHAR(100) | NULLABLE | Token remember me |
| `created_at` | TIMESTAMP | — | — |
| `updated_at` | TIMESTAMP | — | — |

**Relasi:**
- `seksi_id` → `seksi.id` (BelongsTo)
- `users.id` ← `dokumen_arsip.dicatat_oleh` (HasMany DokumenArsip)
- `users.id` ← `riwayat_sirkulasi.user_id` (HasMany Sirkulasi)
- `users.id` ← `riwayat_pengecekan_arsip.user_id` (HasMany Pengecekan)
- `users.id` ← `activity_logs.user_id` (HasMany Activity)
- `users.id` ← `rak_arsip.seksi_id` (via Seksi HasMany Users)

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
| `created_at` | TIMESTAMP | — | — |
| `updated_at` | TIMESTAMP | — | — |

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

## 3. DOKUMEN Arsip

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
| `sifat_surat` | ENUM('biasa','penting','segera','rahasia') | DEFAULT 'biasa' | Tingkat kepentingan |
| `tanggal_surat` | DATE | NOT NULL | Tanggal surat |
| `tanggal_diterima` | DATE | NULLABLE | Tanggal diterima |
| `asal_instansi` | VARCHAR(150) | NULLABLE | Instansi pengirim |
| `tujuan_instansi` | VARCHAR(150) | NULLABLE | Instansi tujuan |
| `seksi_id` | BIGINT UNSIGNED | FK → `seksi.id`, CASCADE DELETE | Unit kerja |
| `rak_id` | BIGINT UNSIGNED | FK → `rak_arsip.id`, NULLABLE, NULL ON DELETE | Lokasi rak fisik |
| `boks_id` | BIGINT UNSIGNED | FK → `boks_arsip.id`, NULLABLE, NULL ON DELETE | Lokasi boks fisik |
| `keterangan_posisi` | TEXT | NULLABLE | Keterangan posisi detail |
| `file_path` | VARCHAR(255) | NULLABLE | Path berkas digital |
| `qr_code_path` | VARCHAR(255) | NULLABLE | Path QR code image |
| `status_arsip` | ENUM('tersedia','dipinjam','hilang') | DEFAULT 'tersedia' | Status sirkulasi |
| `batas_pengembalian` | DATETIME | NULLABLE | Deadline pengembalian |
| `dicatat_oleh` | BIGINT UNSIGNED | FK → `users.id`, NULLABLE, NULL ON DELETE | Petugas pencatat |
| `catatan` | TEXT | NULLABLE | Catatan tambahan |
| `jenis_dokumen` | VARCHAR(50) | DEFAULT 'umum' | Klasifikasi (umum/khusus) |
| `nama_pemilik` | VARCHAR(150) | NULLABLE | Nama pemilik (dokumen khusus) |
| `nik_pemilik` | VARCHAR(20) | NULLABLE | NIK pemilik |
| `alamat_objek` | TEXT | NULLABLE | Alamat objek |
| `nomor_alas_hak` | VARCHAR(150) | NULLABLE | Nomor sertifikat/hak |
| `keterangan_profiling` | TEXT | NULLABLE | Catatan profiling |
| `status_pengecekan` | VARCHAR(50) | DEFAULT 'belum_dicek' | Status pengecekan |
| `is_encrypted` | BOOLEAN | DEFAULT false | Enkripsi file |
| `file_hash` | VARCHAR(64) | NULLABLE | Hash SHA-256 file |
| `encrypted_at` | TIMESTAMP | NULLABLE | Waktu enkripsi |
| `retensi_kategori` | VARCHAR(30) | DEFAULT 'ringan_5_tahun' | Kategori retensi |
| `retensi_tahun` | INTEGER | NULLABLE | Durasi retensi kustom |
| `tanggal_kedaluwarsa` | DATE | NULLABLE | Tanggal kedaluwarsa |
| `retensi_dipertahankan` | BOOLEAN | DEFAULT false | Tanda pertahanan |
| `retensi_ditindak_waktu` | TIMESTAMP | NULLABLE | Waktu tindakan retensi |
| `retensi_ditindak_oleh` | BIGINT UNSIGNED | FK → `users.id`, NULLABLE, NULL ON DELETE | Petugas penindak |
| `catatan_retensi` | TEXT | NULLABLE | Catatan tindakan retensi |
| `created_at` | TIMESTAMP | — | — |
| `updated_at` | TIMESTAMP | — | — |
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

| Kolom | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| `id` | BIGINT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | PK teknis |
| `seksi_id` | BIGINT UNSIGNED | FK → `seksi.id`, NULLABLE, NULL ON DELETE | Unit kerja rak |
| `kode_rak` | VARCHAR(50) | UNIQUE, NOT NULL | Kode unik rak |
| `nama_rak` | VARCHAR(150) | NOT NULL | Nama rak |
| `nomor_rak` | VARCHAR(50) | NULLABLE | Nomor identifikasi rak |
| `kapasitas` | INTEGER | NULLABLE | Jumlah slot boks |
| `deskripsi` | TEXT | NULLABLE | Keterangan rak |
| `is_active` | BOOLEAN | DEFAULT true | Status aktif |
| `created_at` | TIMESTAMP | — | — |
| `updated_at` | TIMESTAMP | — | — |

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
| `rak_id` | BIGINT UNSIGNED | FK → `rak_arsip.id`, CASCADE DELETE | Posisi rak |
| `kode_boks` | VARCHAR(50) | UNIQUE, NOT NULL | Kode unik boks |
| `nomor_boks` | VARCHAR(50) | NULLABLE | Nomor fisik boks |
| `nomor_baris` | VARCHAR(20) | NULLABLE | Posisi baris/rak |
| `keterangan` | TEXT | NULLABLE | Keterangan boks |
| `is_active` | BOOLEAN | DEFAULT true | Status aktif |
| `qr_path` | VARCHAR(255) | NULLABLE | Path QR code boks |
| `created_at` | TIMESTAMP | — | — |
| `updated_at` | TIMESTAMP | — | — |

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
| `dokumen_arsip_id` | BIGINT UNSIGNED | FK → `dokumen_arsip.id`, CASCADE DELETE | Referensi arsip |
| `user_id` | BIGINT UNSIGNED | FK → `users.id`, CASCADE DELETE | Petugas terkait |
| `jenis_aksi` | VARCHAR(50) | ENUM + NULLABLE | Jenis aksi |
| `pihak_terkait` | VARCHAR(150) | NULLABLE | Pihak/pihak terkait |
| `keterangan` | TEXT | NULLABLE | Catatan aksi |
| `waktu_aksi` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Waktu aksi |
| `created_at` | TIMESTAMP | — | — |
| `updated_at` | TIMESTAMP | — | — |

**Nilai `jenis_aksi`:** `'dibuat'`, `'dipindai'`, `'dipinjam'`, `'dikembalikan'`, `'diarsipkan'`, `'ditemukan'`, `'dihilangkan'`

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
| `dokumen_arsip_id` | BIGINT UNSIGNED | FK → `dokumen_arsip.id`, CASCADE DELETE | Referensi arsip |
| `user_id` | BIGINT UNSIGNED | FK → `users.id`, CASCADE DELETE | Petugas pemeriksa |
| `status_sebelum` | VARCHAR(50) | NULLABLE | Status sebelum pengecekan |
| `status_sesudah` | VARCHAR(50) | NOT NULL | Status sesudah pengecekan |
| `catatan` | TEXT | NULLABLE | Catatan pemeriksa |
| `created_at` | TIMESTAMP | — | — |
| `updated_at` | TIMESTAMP | — | — |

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
| `route_name` | VARCHAR(100) | NULLABLE | Route name Laravel |
| `method` | VARCHAR(10) | NOT NULL | HTTP method |
| `description` | TEXT | NULLABLE | Deskripsi aksi |
| `ip_address` | VARCHAR(45) | NULLABLE | IP address |
| `user_agent` | VARCHAR(255) | NULLABLE | User agent |
| `metadata` | JSON | NULLABLE | Metadata tambahan |
| `old_values` | JSON | NULLABLE | Nilai sebelum perubahan |
| `new_values` | JSON | NULLABLE | Nilai sesudah perubahan |
| `target_type` | VARCHAR(50) | NULLABLE | Tipe target (polymorphic) |
| `target_id` | BIGINT UNSIGNED | NULLABLE | ID target (polymorphic) |
| `target_label` | VARCHAR(255) | NULLABLE | Label target untuk display |
| `created_at` | TIMESTAMP | — | — |
| `updated_at` | TIMESTAMP | — | — |

**Index:** `['action', 'created_at']`, `['target_type', 'target_id']`

**Relasi:**
- `user_id` → `users.id` (BelongsTo)

> **Catatan:** `target_type` & `target_id` bersifat polymorphic — menyimpan referensi ke entitas yang dilindungi aktivitas (contoh: `target_type='dokumen'`, `target_id=5`).

---

## 9. BERANDA SLIDES

**Tabel:** `beranda_slides`  
**Primary Key:** `id` (BIGINT, auto-increment)

| Kolom | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| `id` | BIGINT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | PK teknis |
| `path` | VARCHAR(255) | NOT NULL | Path gambar slide |
| `sort` | INTEGER | DEFAULT 0 | Urutan tampilkan |
| `created_at` | TIMESTAMP | — | — |
| `updated_at` | TIMESTAMP | — | — |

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
| `ikon` | VARCHAR(40) | DEFAULT 'folder' | Icon name |
| `sort` | INTEGER | DEFAULT 0 | Urutan tampilkan |
| `created_at` | TIMESTAMP | — | — |
| `updated_at` | TIMESTAMP | — | — |

**Relasi:** Tidak ada foreign key (standalone)

---

## 11. ALUR KERJA

**Tabel:** `alur_kerja`  
**Primary Key:** `id` (BIGINT, auto-increment)  
**Business Key:** `nomor` (unique dalam konteks)

| Kolom | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| `id` | BIGINT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | PK teknis |
| `nomor` | VARCHAR(20) | NOT NULL | Nomor langkah |
| `judul` | VARCHAR(150) | NOT NULL | Judul tahap |
| `deskripsi` | TEXT | NOT NULL | Penjelasan tahap |
| `hasil` | VARCHAR(200) | NULLABLE | Output tahap |
| `sort` | INTEGER | DEFAULT 0 | Urutan tampilkan |
| `created_at` | TIMESTAMP | — | — |
| `updated_at` | TIMESTAMP | — | — |

**Relasi:** Tidak ada foreign key (standalone)

---

## 12. FAQ

**Tabel:** `faq`  
**Primary Key:** `id` (BIGINT, auto-increment)

| Kolom | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| `id` | BIGINT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | PK teknis |
| `pertanyaan` | VARCHAR(255) | NOT NULL | Pertanyaan |
| `jawaban` | TEXT | NOT NULL | Jawaban |
| `sort` | INTEGER | DEFAULT 0 | Urutan tampilkan |
| `created_at` | TIMESTAMP | — | — |
| `updated_at` | TIMESTAMP | — | — |

**Relasi:** Tidak ada foreign key (standalone)

---

## DIAGRAM RELASI (ASCII)

```
┌──────────────┐       ┌──────────────┐       ┌──────────────────┐
│    SEKSI     │──1:N──│   USERS      │       │  DOKUMEN Arsip   │
│  (PK: id)    │       │  (PK: id)    │       │   (PK: id)       │
│  kode_seksi  │       │  seksi_id *→  │       │  kode_arsip     │
│  nama_seksi  │       │  role         │       │  nomor_surat    │
│  keterangan  │       │  email        │       │  jenis_surat    │
└──────┬───────┘       │  is_active    │       │  sifat_surat    │
       │              └──────┬───────┘       │  tanggal_surat  │
       │1:N                 │1:N             └──────┬───────────┘
       ▼                    ▼                      │
┌──────────────┐       ┌──────────────────┐        │
│  RAK Arsip   │       │  RIWAYAT Sirkulasi│        │
│ (PK: id)     │──1:N──│  (PK: id)        │        │
│ kode_rak     │       │  dokumen_arsip_id│────────┘
│ nama_rak     │       │  user_id *→      │
│ rak_id (FK)  │       │  jenis_aksi      │
│ секси_id *→  │       │  waktu_aksi      │
└──────┬───────┘       └──────────────────┘
       │1:N
       ▼
┌──────────────┐       ┌──────────────────────┐
│  BOKS Arsip  │──1:N──│ RIWAYAT Pengecekan   │
│ (PK: id)     │       │  (PK: id)            │
│ kode_boks    │       │  dokumen_arsip_id *→ │
│ rak_id *→    │       │  user_id *→          │
│ boks_id (FK) │       │  status_sesudah      │
└──────┬───────┘       │  catatan             │
       │1:N            └──────────────────────┘
       ▼
┌──────────────────┐       ┌──────────────────┐
│  DOKUMEN Arsip   │◄────────│  ACTIVITY LOGS  │
│  (PK: id)        │ 1:N     │  (PK: id)        │
│  rak_id *→       │       │  user_id *→      │
│  boks_id *→      │       │  action          │
│  seksi_id *→     │       │  target_type     │
│  dicatat_oleh *→ │       │  target_id       │
│  status_arsip    │       │  old_values      │
│  file_path       │       │  new_values      │
│  is_encrypted    │       │  target_label    │
│  retensi_*       │       └──────────────────┘
└──────────────────┘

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
| `riwayat_sirkulasi` | `id` | — (hanya jejak) |
| `riwayat_pengecekan_arsip` | `id` | — (hanya jejak) |
| `activity_logs` | `id` | — (hanya jejak) |
| `beranda_slides` | `id` | — |
| `manfaat` | `id` | — |
| `alur_kerja` | `id` | `nomor` |
| `faq` | `id` | — |

> **Technical PK** (`id`) dipakai untuk relasi internal database dan routing aplikasi.  
> **Business Key** (`kode_arsip`, `kode_rak`, dll) dipakai untuk identifikasi publik, label, QR code, dan cetak dokumen.
