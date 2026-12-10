# ERD - Sistem Arsip Kecamatan Grogol Selatan

> **Dokumen ini identik dengan implementasi nyata.** Primary key seluruh entitas
> adalah `id` BIGINT UNSIGNED AUTO_INCREMENT - bukan UUID. Nama tabel di dokumen
> ini adalah nama tabel sesungguhnya di database, sehingga diagram, dump SQL, dan
> aplikasi saling cocok tanpa penyesuaian.
>
> Verifikasi: `SHOW CREATE TABLE` pada database `arsip_dokumen_grogol_selatan`,
> 2026-12-08. Skema acuan: [`sql_dump_erd.sql`](sql_dump_erd.sql).

**Notasi:** `●` = Primary Key · `×` = Foreign Key · `(UK)` = Unique Key

---

## 1. ENTITAS: `seksi` (Unit Kerja)

| Kolom | Tipe | Constraint |
|-------|------|------------|
| `id` | BIGINT UNSIGNED | ● PK, AUTO_INCREMENT |
| `kode_seksi` | VARCHAR(10) | (UK), NULLABLE |
| `nama_seksi` | VARCHAR(100) | (UK), NOT NULL |
| `keterangan` | TEXT | NULLABLE |
| `created_at` | TIMESTAMP | NULLABLE |
| `updated_at` | TIMESTAMP | NULLABLE |

**Cardinality:**
- `seksi.id` → `users.seksi_id` (1:N, `ON DELETE SET NULL`)
- `seksi.id` → `rak_arsip.seksi_id` (1:N, `ON DELETE SET NULL`)
- `seksi.id` → `dokumen_arsip.seksi_id` (1:N, `ON DELETE CASCADE`)

**Seed:** `PEM`/Pemerintahan · `EKB`/Ekonomi Pembangunan · `KSR`/Kesejahteraan Rakyat

---

## 2. ENTITAS: `users` (Petugas)

| Kolom | Tipe | Constraint |
|-------|------|------------|
| `id` | BIGINT UNSIGNED | ● PK, AUTO_INCREMENT |
| `name` | VARCHAR(255) | NOT NULL |
| `email` | VARCHAR(255) | (UK), NOT NULL |
| `avatar_path` | VARCHAR(255) | NULLABLE |
| `email_verified_at` | TIMESTAMP | NULLABLE |
| `password` | VARCHAR(255) | NOT NULL |
| `remember_token` | VARCHAR(100) | NULLABLE |
| `created_at` | TIMESTAMP | NULLABLE |
| `updated_at` | TIMESTAMP | NULLABLE |
| `seksi_id` | BIGINT UNSIGNED | × FK → `seksi.id`, NULLABLE |
| `role` | ENUM('admin','staf') | NOT NULL, DEFAULT 'staf' |
| `is_active` | TINYINT(1) | NOT NULL, DEFAULT 1 |
| `login_attempts` | INT UNSIGNED | NOT NULL, DEFAULT 0 |

**Cardinality:**
- `users.id` → `dokumen_arsip.dicatat_oleh` (1:N, `ON DELETE SET NULL`)
- `users.id` → `dokumen_arsip.retensi_ditindak_oleh` (1:N, `ON DELETE SET NULL`)
- `users.id` → `riwayat_sirkulasi.user_id` (1:N, `ON DELETE CASCADE`)
- `users.id` → `riwayat_pengecekan_arsip.user_id` (1:N, `ON DELETE CASCADE`)
- `users.id` → `activity_logs.user_id` (1:N, `ON DELETE SET NULL`)

---

## 3. ENTITAS: `rak_arsip`

| Kolom | Tipe | Constraint |
|-------|------|------------|
| `id` | BIGINT UNSIGNED | ● PK, AUTO_INCREMENT |
| `seksi_id` | BIGINT UNSIGNED | × FK → `seksi.id`, NULLABLE |
| `kode_rak` | VARCHAR(50) | (UK), NOT NULL |
| `nama_rak` | VARCHAR(150) | NOT NULL |
| `nomor_rak` | VARCHAR(50) | NULLABLE |
| `deskripsi` | TEXT | NULLABLE |
| `is_active` | TINYINT(1) | NOT NULL, DEFAULT 1 |
| `created_at` | TIMESTAMP | NULLABLE |
| `updated_at` | TIMESTAMP | NULLABLE |

**Cardinality:**
- `rak_arsip.id` → `boks_arsip.rak_id` (1:N, `ON DELETE CASCADE`)
- `rak_arsip.id` → `dokumen_arsip.rak_id` (1:N, `ON DELETE SET NULL`)

> **Tidak ada `kapasitas` di rak.** Kapasitas melekat pada boks, bukan rak.

---

## 4. ENTITAS: `boks_arsip`

| Kolom | Tipe | Constraint |
|-------|------|------------|
| `id` | BIGINT UNSIGNED | ● PK, AUTO_INCREMENT |
| `rak_id` | BIGINT UNSIGNED | × FK → `rak_arsip.id`, NOT NULL |
| `kode_boks` | VARCHAR(50) | (UK), NOT NULL |
| `kapasitas` | INT | NULLABLE |
| `nomor_baris` | VARCHAR(20) | NULLABLE |
| `nomor_boks` | VARCHAR(50) | NULLABLE |
| `keterangan` | TEXT | NULLABLE |
| `is_active` | TINYINT(1) | NOT NULL, DEFAULT 1 |
| `qr_path` | VARCHAR(255) | NULLABLE |
| `created_at` | TIMESTAMP | NULLABLE |
| `updated_at` | TIMESTAMP | NULLABLE |

**Cardinality:**
- `boks_arsip.id` → `dokumen_arsip.boks_id` (1:N, `ON DELETE SET NULL`)

---

## 5. ENTITAS: `dokumen_arsip` (Entitas Inti)

| Kolom | Tipe | Constraint |
|-------|------|------------|
| `id` | BIGINT UNSIGNED | ● PK, AUTO_INCREMENT |
| `kode_arsip` | VARCHAR(50) | (UK), NOT NULL |
| `nomor_surat` | VARCHAR(150) | NOT NULL |
| `perihal` | VARCHAR(255) | NOT NULL |
| `jenis_surat` | ENUM('masuk','keluar') | NOT NULL |
| `sifat_surat` | ENUM('biasa','penting','segera','rahasia') | NULLABLE, DEFAULT 'biasa' |
| `tanggal_surat` | DATE | NOT NULL |
| `tanggal_diterima` | DATE | NULLABLE |
| `asal_instansi` | VARCHAR(150) | NULLABLE |
| `tujuan_instansi` | VARCHAR(150) | NULLABLE |
| `seksi_id` | BIGINT UNSIGNED | × FK → `seksi.id`, NOT NULL |
| `rak_id` | BIGINT UNSIGNED | × FK → `rak_arsip.id`, NULLABLE |
| `boks_id` | BIGINT UNSIGNED | × FK → `boks_arsip.id`, NULLABLE |
| `keterangan_posisi` | TEXT | NULLABLE |
| `file_path` | VARCHAR(255) | NULLABLE |
| `is_encrypted` | TINYINT(1) | NOT NULL, DEFAULT 0 |
| `file_hash` | VARCHAR(64) | NULLABLE |
| `retensi_kategori` | VARCHAR(30) | NOT NULL, DEFAULT 'ringan_5_tahun' |
| `retensi_tahun` | INT UNSIGNED | NULLABLE |
| `tanggal_kedaluwarsa` | DATE | NULLABLE |
| `retensi_dipertahankan` | TINYINT(1) | NOT NULL, DEFAULT 0 |
| `retensi_ditindak_waktu` | TIMESTAMP | NULLABLE |
| `retensi_ditindak_oleh` | BIGINT UNSIGNED | × FK → `users.id`, NULLABLE |
| `catatan_retensi` | TEXT | NULLABLE |
| `encrypted_at` | TIMESTAMP | NULLABLE |
| `qr_code_path` | VARCHAR(255) | NULLABLE |
| `status_arsip` | ENUM('tersedia','hilang') | NOT NULL, DEFAULT 'tersedia' |
| `jenis_dokumen` | VARCHAR(50) | NOT NULL, DEFAULT 'umum' |
| `nama_pemilik` | VARCHAR(150) | NULLABLE |
| `nik_pemilik` | VARCHAR(20) | NULLABLE |
| `alamat_objek` | TEXT | NULLABLE |
| `nomor_alas_hak` | VARCHAR(150) | NULLABLE |
| `keterangan_profiling` | TEXT | NULLABLE |
| `status_pengecekan` | VARCHAR(50) | NOT NULL, DEFAULT 'belum_dicek' |
| `batas_pengembalian` | TIMESTAMP | NULLABLE |
| `dicatat_oleh` | BIGINT UNSIGNED | × FK → `users.id`, NULLABLE |
| `catatan` | TEXT | NULLABLE |
| `created_at` | TIMESTAMP | NULLABLE |
| `updated_at` | TIMESTAMP | NULLABLE |
| `deleted_at` | TIMESTAMP | NULLABLE (soft delete) |

**Cardinality:**
- `dokumen_arsip.id` → `riwayat_sirkulasi.dokumen_arsip_id` (1:N, `ON DELETE CASCADE`)
- `dokumen_arsip.id` → `riwayat_pengecekan_arsip.dokumen_arsip_id` (1:N, `ON DELETE CASCADE`)

> **Pemilik riwayat adalah dokumen, bukan boks.** Rak dan boks hanya menandai
> lokasi fisik; keduanya tidak punya tabel riwayat.

---

## 6. ENTITAS: `riwayat_sirkulasi`

| Kolom | Tipe | Constraint |
|-------|------|------------|
| `id` | BIGINT UNSIGNED | ● PK, AUTO_INCREMENT |
| `dokumen_arsip_id` | BIGINT UNSIGNED | × FK → `dokumen_arsip.id`, NOT NULL |
| `user_id` | BIGINT UNSIGNED | × FK → `users.id`, NOT NULL |
| `jenis_aksi` | ENUM('dibuat','dipindai','dikembalikan','diarsipkan','ditemukan','dihilangkan') | NULLABLE |
| `pihak_terkait` | VARCHAR(150) | NULLABLE |
| `keterangan` | TEXT | NULLABLE |
| `waktu_aksi` | TIMESTAMP | NOT NULL, DEFAULT CURRENT_TIMESTAMP |
| `created_at` | TIMESTAMP | NULLABLE |
| `updated_at` | TIMESTAMP | NULLABLE |

---

## 7. ENTITAS: `riwayat_pengecekan_arsip`

| Kolom | Tipe | Constraint |
|-------|------|------------|
| `id` | BIGINT UNSIGNED | ● PK, AUTO_INCREMENT |
| `dokumen_arsip_id` | BIGINT UNSIGNED | × FK → `dokumen_arsip.id`, NOT NULL |
| `user_id` | BIGINT UNSIGNED | × FK → `users.id`, NOT NULL |
| `status_sebelum` | VARCHAR(50) | NULLABLE |
| `status_sesudah` | VARCHAR(50) | NOT NULL |
| `catatan` | TEXT | NULLABLE |
| `created_at` | TIMESTAMP | NULLABLE |
| `updated_at` | TIMESTAMP | NULLABLE |

---

## 8. ENTITAS: `activity_logs`

| Kolom | Tipe | Constraint |
|-------|------|------------|
| `id` | BIGINT UNSIGNED | ● PK, AUTO_INCREMENT |
| `user_id` | BIGINT UNSIGNED | × FK → `users.id`, NULLABLE |
| `action` | VARCHAR(100) | NOT NULL |
| `route_name` | VARCHAR(255) | NULLABLE |
| `method` | VARCHAR(10) | NOT NULL |
| `description` | TEXT | NULLABLE |
| `ip_address` | VARCHAR(45) | NULLABLE |
| `user_agent` | TEXT | NULLABLE |
| `metadata` | JSON | NULLABLE |
| `old_values` | JSON | NULLABLE |
| `new_values` | JSON | NULLABLE |
| `target_type` | VARCHAR(255) | NULLABLE |
| `target_id` | BIGINT UNSIGNED | NULLABLE |
| `target_label` | VARCHAR(255) | NULLABLE |
| `created_at` | TIMESTAMP | NULLABLE |
| `updated_at` | TIMESTAMP | NULLABLE |

**Index tambahan:** (`action`, `created_at`) · (`target_type`, `target_id`)

> `target_type`/`target_id` bersifat polymorphic - tidak ada FK fisik, karena
> `target_type` menentukan tabel tujuan secara dinamis.

---

## 9. ENTITAS: `beranda_slides`

| Kolom | Tipe | Constraint |
|-------|------|------------|
| `id` | BIGINT UNSIGNED | ● PK, AUTO_INCREMENT |
| `path` | VARCHAR(255) | NOT NULL |
| `sort` | INT | NOT NULL, DEFAULT 0 |
| `created_at` | TIMESTAMP | NULLABLE |
| `updated_at` | TIMESTAMP | NULLABLE |

---

## 10. ENTITAS: `manfaat`

| Kolom | Tipe | Constraint |
|-------|------|------------|
| `id` | BIGINT UNSIGNED | ● PK, AUTO_INCREMENT |
| `judul` | VARCHAR(150) | NOT NULL |
| `deskripsi` | TEXT | NOT NULL |
| `ikon` | VARCHAR(40) | NOT NULL, DEFAULT 'folder' |
| `sort` | INT | NOT NULL, DEFAULT 0 |
| `created_at` | TIMESTAMP | NULLABLE |
| `updated_at` | TIMESTAMP | NULLABLE |

---

## 11. ENTITAS: `alur_kerja`

| Kolom | Tipe | Constraint |
|-------|------|------------|
| `id` | BIGINT UNSIGNED | ● PK, AUTO_INCREMENT |
| `nomor` | VARCHAR(20) | NOT NULL |
| `judul` | VARCHAR(150) | NOT NULL |
| `deskripsi` | TEXT | NOT NULL |
| `hasil` | VARCHAR(200) | NULLABLE |
| `sort` | INT | NOT NULL, DEFAULT 0 |
| `created_at` | TIMESTAMP | NULLABLE |
| `updated_at` | TIMESTAMP | NULLABLE |

> **`nomor` tidak unik.** Tidak ada unique index pada kolom ini. Urutan tampil
> pada halaman publik ditentukan oleh `sort`, bukan `nomor`.

---

## 12. ENTITAS: `faq`

| Kolom | Tipe | Constraint |
|-------|------|------------|
| `id` | BIGINT UNSIGNED | ● PK, AUTO_INCREMENT |
| `pertanyaan` | VARCHAR(255) | NOT NULL |
| `jawaban` | TEXT | NOT NULL |
| `sort` | INT | NOT NULL, DEFAULT 0 |
| `created_at` | TIMESTAMP | NULLABLE |
| `updated_at` | TIMESTAMP | NULLABLE |

---

## DIAGRAM RELASI LENGKAP

```
                         ┌───────────────┐
                         │     seksi     │
                         │  ● id         │
                         └───────┬───────┘
                    ┌────────────┼──────────────┐
                    │ 1:N        │ 1:N          │ 1:N
                    ▼            ▼              ▼
             ┌───────────┐ ┌────────────┐ ┌───────────────┐
             │   users   │ │ rak_arsip  │ │ dokumen_arsip │
             │  ● id     │ │  ● id      │ │  ● id         │
             │  ×seksi_id│ │  ×seksi_id │ │  ×seksi_id    │
             └─────┬─────┘ └──────┬─────┘ │  ×rak_id      │
                   │ 1:N          │ 1:N   │  ×boks_id     │
                   │              ▼       │  ×dicatat_oleh│
                   │       ┌────────────┐ │  ×retensi_... │
                   │       │boks_arsip  │ └───────┬───────┘
                   │       │  ● id      │◄────────┘ 1:N
                   │       │  ×rak_id   │   (boks_id)
                   │       │  kapasitas │
                   │       └────────────┘
                   │
                   │ 1:N
                   ▼
            ┌───────────────┐
            │ activity_logs │
            │  ● id         │
            │  ×user_id     │
            │  target_type  │  ← polymorphic, tanpa FK fisik
            │  target_id    │
            └───────────────┘

   dokumen_arsip ● id
        │ 1:N
        ├──────────────────────────────┐
        ▼                              ▼
 ┌────────────────────┐   ┌────────────────────────────┐
 │ riwayat_sirkulasi  │   │ riwayat_pengecekan_arsip   │
 │  ● id              │   │  ● id                      │
 │  ×dokumen_arsip_id │   │  ×dokumen_arsip_id         │
 │  ×user_id          │   │  ×user_id                  │
 └────────────────────┘   └────────────────────────────┘

   users ● id
        │ 1:N
        ├──► riwayat_sirkulasi.user_id
        ├──► riwayat_pengecekan_arsip.user_id
        ├──► dokumen_arsip.dicatat_oleh
        ├──► dokumen_arsip.retensi_ditindak_oleh
        └──► activity_logs.user_id

── STANDALONE (tanpa FK) ──────────────────────────────────
┌────────────────┐ ┌──────────┐ ┌────────────┐ ┌──────┐
│ beranda_slides │ │ manfaat  │ │ alur_kerja │ │ faq  │
│  ● id          │ │  ● id    │ │  ● id      │ │ ● id │
└────────────────┘ └──────────┘ └────────────┘ └──────┘
```

---

## LEGENDA

| Simbol | Arti |
|--------|------|
| `●` | Primary Key (PK) |
| `×` | Foreign Key (FK) |
| `(UK)` | Unique Key |
| `1:N` | Satu ke Banyak |
| `ON DELETE CASCADE` | Hapus induk → hapus anak |
| `ON DELETE SET NULL` | Hapus induk → kolom anak jadi NULL |

---

## CATATAN PENTING UNTUK SKRIPSI

### PK = BIGINT, bukan UUID

Seluruh 12 tabel memakai `id` BIGINT UNSIGNED AUTO_INCREMENT. Tidak ada UUID di
skema mana pun. Gunakan `id` di diagram, dump SQL, dan aplikasi agar ketiganya
konsisten.

Business key (natural key) tetap dipakai untuk identifikasi publik:

| Tabel | Business Key (UNIQUE) |
|-------|----------------------|
| `users` | `email` |
| `seksi` | `kode_seksi`, `nama_seksi` |
| `dokumen_arsip` | `kode_arsip` |
| `rak_arsip` | `kode_rak` |
| `boks_arsip` | `kode_boks` |

Pembagian peran: `id` untuk relasi & routing internal, business key untuk label
QR code, cetak berkas, dan pencarian oleh petugas.

### Alternatif desain yang dipertimbangkan (opsional untuk bab pembahasan)

UUID dapat dibahas sebagai alternatif teoretis, **bukan** sebagai isi ERD:

| Aspek | BIGINT (dipakai) | UUID (alternatif) |
|-------|------------------|-------------------|
| Ukuran PK | 8 byte | 36 byte |
| Kecepatan join | Tinggi | Lebih rendah (string) |
| Kebutuhan | Single-server | Multi-server, ID tak tertebak |
| Pilihan di sistem ini | ✅ | ❌ |

Alasan penolakan: aplikasi berjalan pada satu server, dan beban utama adalah query
daftar arsip yang bergantung pada kecepatan join. BIGINT memberi itu tanpa biaya.

### Hal yang mudah salah dikutip

| Pernyataan | Kebenaran skema |
|-----------|-----------------|
| `rak_arsip.kapasitas` | **Tidak ada** - kapasitas ada di `boks_arsip` |
| `alur_kerja.nomor` UNIQUE | **Tidak unik** |
| `sifat_surat` NOT NULL | **NULLABLE** (default `'biasa'`) |
| FK punya `ON UPDATE CASCADE` | **Tidak ada** - `UPDATE_RULE` = `NO ACTION` (setara `RESTRICT` di InnoDB) |
| `boks_arsip` punya riwayat | **Tidak** - riwayat milik `dokumen_arsip` |
