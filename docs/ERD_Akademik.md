# ERD Akademik — Sistem Arsip Kecamatan Grogol Selatan

> **Catatan:** File ini dibuat untuk keperluan akademik (skripsi).  
> Struktur database nyata tetap menggunakan `BIGINT AUTO_INCREMENT` sebagai PK teknis.  
> ERD ini menggunakan UUID sebagai PK untuk kemudahan pemahaman dan standar akademik.

---

## 1. ENTITAS: SEKTION (Unit Kerja)

```
┌─────────────────────┐
│      SEKTION        │
├─────────────────────┤
│ ● id_seksi  (PK)    │  UUID: 550e8400-...-0002
│   nama_seksi        │  VARCHAR(100), NOT NULL
│   kode_seksi        │  VARCHAR(10), UNIQUE
│   keterangan        │  TEXT, NULLABLE
└─────────────────────┘
        │
        │ 1:N
        ▼
```

**Relasi:**
- `SEKTION.id_seksi` → `USERS.seksi_id` (1:N)
- `SEKTION.id_seksi` → `RAK_ARSIP.seksi_id` (1:N)
- `SEKTION.id_seksi` → `DOKUMEN_ARSIP.seksi_id` (1:N)

---

## 2. ENTITAS: USERS (Petugas)

```
┌────────────���────────┐
│       USERS         │
├─────────────────────┤
│ ● id_user   (PK)    │  UUID: 550e8400-...-0001
│   name              │  VARCHAR(255), NOT NULL
│   email             │  VARCHAR(255), UNIQUE
│   password          │  VARCHAR(255), NOT NULL
│   role              │  ENUM('admin','staf')
│   is_active         │  BOOLEAN, DEFAULT true
│   × id_seksi  (FK)  │  UUID → SEKTION.id_seksi
└─────────────────────┘
        │
        │ 1:N
        ▼
```

**Relasi:**
- `USERS.id_user` → `DOKUMEN_ARSIP.dicatat_oleh` (1:N)
- `USERS.id_user` → `RIWAYAT_SIRKULASI.user_id` (1:N)
- `USERS.id_user` → `RIWAYAT_PENGECEKAN.user_id` (1:N)
- `USERS.id_user` → `ACTIVITY_LOGS.user_id` (1:N)

---

## 3. ENTITAS: RAK ARSIP

```
┌─────────────────────┐
│     RAK_ARSIP       │
├─────────────────────┤
│ ● id_rak    (PK)    │  UUID: 550e8400-...-0004
│   kode_rak          │  VARCHAR(50), UNIQUE
│   nama_rak          │  VARCHAR(150), NOT NULL
│   nomor_rak         │  VARCHAR(50), NULLABLE
│   kapasitas         │  INTEGER, NULLABLE
│   deskripsi         │  TEXT, NULLABLE
│   is_active         │  BOOLEAN, DEFAULT true
│   × id_seksi  (FK)  │  UUID → SEKTION.id_seksi
└─────────────────────┘
        │
        │ 1:N
        ▼
```

**Relasi:**
- `RAK_ARSIP.id_rak` → `BOKS_ARSIP.rak_id` (1:N)
- `RAK_ARSIP.id_rak` → `DOKUMEN_ARSIP.rak_id` (1:N)

---

## 4. ENTITAS: BOKS ARSIP

```
┌─────────────────────┐
│     BOKS_ARSIP      │
├─────────────────────┤
│ ● id_boks   (PK)    │  UUID: 550e8400-...-0005
│   kode_boks         │  VARCHAR(50), UNIQUE
│   nomor_boks        │  VARCHAR(50), NULLABLE
│   nomor_baris       │  VARCHAR(20), NULLABLE
│   keterangan        │  TEXT, NULLABLE
│   is_active         │  BOOLEAN, DEFAULT true
│   qr_path           │  VARCHAR(255), NULLABLE
│   × id_rak    (FK)  │  UUID → RAK_ARSIP.id_rak
└─────────────────────┘
        │
        │ 1:N
        ▼
```

**Relasi:**
- `BOKS_ARSIP.id_boks` → `DOKUMEN_ARSIP.boks_id` (1:N)

---

## 5. ENTITAS: DOKUMEN ARSIP (Entitas Inti)

```
┌─────────────────────────────┐
│       DOKUMEN_ARSIP         │
├─────────────────────────────┤
│ ● id_arsip    (PK)          │  UUID: 550e8400-...-0003
│   kode_arsip                │  VARCHAR(50), UNIQUE
│   nomor_surat               │  VARCHAR(150), NOT NULL
│   perihal                   │  VARCHAR(255), NOT NULL
│   jenis_surat               │  ENUM('masuk','keluar')
│   sifat_surat               │  ENUM('biasa','penting','segera','rahasia')
│   tanggal_surat             │  DATE, NOT NULL
│   tanggal_diterima          │  DATE, NULLABLE
│   asal_instansi             │  VARCHAR(150), NULLABLE
│   tujuan_instansi           │  VARCHAR(150), NULLABLE
│   × id_seksi    (FK)        │  UUID → SEKTION.id_seksi
│   × id_rak      (FK)        │  UUID → RAK_ARSIP.id_rak
│   × id_boks     (FK)        │  UUID → BOKS_ARSIP.id_boks
│   file_path                 │  VARCHAR(255), NULLABLE
│   qr_code_path              │  VARCHAR(255), NULLABLE
│   status_arsip              │  ENUM('tersedia','dipinjam','hilang')
│   batas_pengembalian        │  DATETIME, NULLABLE
│   × id_user     (FK)        │  UUID → USERS.id_user (pencatat)
│   catatan                   │  TEXT, NULLABLE
│   jenis_dokumen             │  VARCHAR(50), DEFAULT 'umum'
│   nama_pemilik              │  VARCHAR(150), NULLABLE
│   nik_pemilik               │  VARCHAR(20), NULLABLE
│   alamat_objek              │  TEXT, NULLABLE
│   nomor_alas_hak            │  VARCHAR(150), NULLABLE
│   status_pengecekan         │  VARCHAR(50), DEFAULT 'belum_dicek'
│   is_encrypted              │  BOOLEAN, DEFAULT false
│   file_hash                 │  VARCHAR(64), NULLABLE
│   retensi_kategori          │  VARCHAR(30), DEFAULT 'ringan_5_tahun'
│   retensi_tahun             │  INTEGER, NULLABLE
│   tanggal_kedaluwarsa       │  DATE, NULLABLE
│   retensi_dipertahankan     │  BOOLEAN, DEFAULT false
│   × id_user_retensi (FK)    │  UUID → USERS.id_user (penindak)
│   catatan_retensi           │  TEXT, NULLABLE
└─────────────────────────────┘
        │
        │ 1:N
        ├──────────────────────────────────────────┐
        ▼                                          ▼
┌─────────────────────┐              ┌───────────────���──────────┐
│ RIWAYAT_SIRKULASI   │              │ RIWAYAT_PENGECEKAN_ARSIP │
├─────────────────────┤              ├──────────────────────────┤
│ ● id_sirkulasi(PK)  │              │ ● id_pengecekan (PK)     │
│   × id_arsip  (FK)  │              │   × id_arsip    (FK)    │
│   × id_user   (FK)  │              │   × id_user     (FK)    │
│   jenis_aksi        │              │   status_sebelum        │
│   pihak_terkait     │              │   status_sesudah        │
│   keterangan        │              │   catatan               │
│   waktu_aksi        │              └──────────────────────────┘
└─────────────────────┘
```

---

## 6. ENTITAS: ACTIVITY LOGS

```
┌─────────────────────────────┐
│      ACTIVITY_LOGS          │
├─────────────────────────────┤
│ ● id_log      (PK)          │  UUID: 550e8400-...-0008
│   × id_user     (FK)        │  UUID → USERS.id_user
│   action                  │  VARCHAR(100), NOT NULL
│   route_name              │  VARCHAR(100), NULLABLE
│   method                  │  VARCHAR(10), NOT NULL
│   description             │  TEXT, NULLABLE
│   ip_address              │  VARCHAR(45), NULLABLE
│   user_agent              │  VARCHAR(255), NULLABLE
│   metadata                │  JSON, NULLABLE
│   old_values              │  JSON, NULLABLE
│   new_values              │  JSON, NULLABLE
│   target_type             │  VARCHAR(50), NULLABLE
│   target_id               │  UUID, NULLABLE (polymorphic)
│   target_label            │  VARCHAR(255), NULLABLE
└─────────────────────────────┘
```

---

## 7. ENTITAS: BERANDA SLIDES

```
┌─────────────────────┐
│    BERANDA_SLIDES   │
├─────────────────────┤
│ ● id_slide  (PK)    │  UUID
│   path              │  VARCHAR(255), NOT NULL
│   sort              │  INTEGER, DEFAULT 0
└─────────────────────┘
```

---

## 8. ENTITAS: MANFAAT

```
┌─────────────────────┐
│      MANFAAT        │
├─────────────────────┤
│ ● id_manfaat(PK)    │  UUID
│   judul             │  VARCHAR(150), NOT NULL
│   deskripsi         │  TEXT, NOT NULL
│   ikon              │  VARCHAR(40), DEFAULT 'folder'
│   sort              │  INTEGER, DEFAULT 0
└─────────────────────┘
```

---

## 9. ENTITAS: ALUR KERJA

```
┌─────────────────────┐
│     ALUR_KERJA      │
├─────────────────────┤
│ ● id_alur   (PK)    │  UUID
│   nomor             │  VARCHAR(20), UNIQUE
│   judul             │  VARCHAR(150), NOT NULL
│   deskripsi         │  TEXT, NOT NULL
│   hasil             │  VARCHAR(200), NULLABLE
│   sort              │  INTEGER, DEFAULT 0
└─────────────────────┘
```

---

## 10. ENTITAS: FAQ

```
┌─────────────────────┐
│        FAQ          │
├─────────────────────┤
│ ● id_faq    (PK)    │  UUID
│   pertanyaan        │  VARCHAR(255), NOT NULL
│   jawaban           │  TEXT, NOT NULL
│   sort              │  INTEGER, DEFAULT 0
└─────────────────────┘
```

---

## DIAGRAM RELASI LENGKAP (ASCII)

```
                        ┌──────────────┐
                        │   SEKTION    │
                        │ (id_seksi PK)│
                        └──────┬───────┘
                               │ 1:N
          ┌────────────────────┼────────────────────┐
          │                    │                    │
          ▼                    ▼                    ▼
   ┌──────────────┐    ┌──────────────┐    ┌──────────────┐
   │    USERS     │    │  RAK_ARSIP   │    │DOKUMEN_ARSIP │
   │(id_user PK)  │    │(id_rak  PK)  │    │ (id_arsip PK)│
   └──────┬───────┘    └──────┬───────┘    └──────┬───────┘
          │                   │                   │
          │                   │ 1:N               │ 1:N
          │                   ▼                   ▼
          │            ┌──────────────┐   ┌──────────────┐
          │            │ BOKS_ARSIP   │   │RIWAYAT_SIRKUL│
          │            │(id_boks PK)  │   │(id_sirkulasi)│
          │            └──────┬───────┘   └──────────────┘
          │                   │
          │                   │ 1:N
          │                   ▼
          │            ┌──────────────┐
          │            │ACTIVITY_LOGS │
          │            │  (id_log PK) │
          │            └──────────────┘
          │
          └─────────────────────────────────────────┐
                                                    │
                           ┌────────────────────────┘
                           ▼
                    ┌──────────────┐
                    │RIWAYAT_PENGE│
                    │  CEKAN_ARSIP │
                    │(id_pengecek) │
                    └──────────────┘

── STANDALONE (tanpa FK) ────────────────────────────────────────
┌──────────────┐  ┌────────────┐  ┌────────────┐  ┌──────────┐
│BERANDA_SLIDES│  │  MANFAAT   │  │ ALUR_KERJA │  │   FAQ    │
│ (id_slide PK)│  │(id_manfaat)│  │(id_alur PK) │  │(id_faq PK)│
└──────────────┘  └────────────┘  └────────────┘  └──────────┘
```

---

## LEGENDA

| Simbol | Arti |
|--------|------|
| `●` | Primary Key (PK) |
| `×` | Foreign Key (FK) |
| `1:N` | Satu ke Banyak |
| `(PK)` | Primary Key |
| `(FK)` | Foreign Key |
| UUID | Format: `550e8400-e29b-41d4-a716-446655440001` |

---

## CATATAN PENTING UNTUK SKRIPSI

### Perbedaan ERD Akademik vs Implementasi Nyata

| Aspek | ERD Akademik | Implementasi Nyata |
|-------|-------------|-------------------|
| **PK** | UUID (string unik) | BIGINT AUTO_INCREMENT |
| **FK** | Merujuk ke UUID | Merujuk ke BIGINT |
| **Performa** | Lebih lambat (string comparison) | Cepat (integer comparison) |
| **Storage** | 36 karakter per baris | 8 byte per baris |
| **Scalability** | Multi-server aman | Single-server optimal |

### Rekomendasi untuk Skripsi

1. **Gunakan ERD Akademik** (UUID) untuk diagram dan pembahasan teoretis
2. **Sebutkan bahwa implementasi nyata** menggunakan BIGINT untuk performa
3. **Jelaskan trade-off**: UUID untuk skalabilitas vs INTEGER untuk performa
4. **Tampilkan kedua versi** di appendix jika diperlukan

---

## GENERATE UUID UNTUK SETIAP ENITAS

Untuk menghasilkan UUID yang konsisten di ERD, gunakan format:

```
550e8400-e29b-41d4-a716-4466554400XX
```

di mana `XX` adalah nomor urut entitas:
- 01 = USERS
- 02 = SEKTION
- 03 = DOKUMEN_ARSIP
- 04 = RAK_ARSIP
- 05 = BOKS_ARSIP
- 06 = RIWAYAT_SIRKULASI
- 07 = RIWAYAT_PENGECEKAN
- 08 = ACTIVITY_LOGS
- 09 = BERANDA_SLIDES
- 10 = MANFAAT
- 11 = ALUR_KERJA
- 12 = FAQ
