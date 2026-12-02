# ERD Akademik — Mermaid.js Format
## Sistem Arsip Kecamatan Grogol Selatan

> Gunakan di [mermaid.live](https://mermaid.live) atau embed di GitHub/Notion

```mermaid
erDiagram
    SEKTION ||--o{ USERS : "memiliki"
    SEKTION ||--o{ RAK_ARSIP : "miliki"
    SEKTION ||--o{ DOKUMEN_ARSIP : "miliki"
    USERS ||--o{ DOKUMEN_ARSIP : "mencatat"
    USERS ||--o{ RIWAYAT_SIRKULASI : "lakukan"
    USERS ||--o{ RIWAYAT_PENGECEKAN : "lakukan"
    USERS ||--o{ ACTIVITY_LOGS : "ciptakan"
    RAK_ARSIP ||--o{ BOKS_ARSIP : "memiliki"
    RAK_ARSIP ||--o{ DOKUMEN_ARSIP : "tempat simpan"
    BOKS_ARSIP ||--o{ DOKUMEN_ARSIP : "isi"
    DOKUMEN_ARSIP ||--o{ RIWAYAT_SIRKULASI : "riwayat"
    DOKUMEN_ARSIP ||--o{ RIWAYAT_PENGECEKAN : "riwayat"

    SEKTION {
        uuid id_seksi PK "550e8400-...-0002"
        varchar kode_seksi UK
        varchar nama_seksi
        text keterangan
    }

    USERS {
        uuid id_user PK "550e8400-...-0001"
        varchar name
        varchar email UK
        varchar password
        enum role
        boolean is_active
        uuid seksi_id FK
    }

    DOKUMEN_ARSIP {
        uuid id_arsip PK "550e8400-...-0003"
        varchar kode_arsip UK
        varchar nomor_surat
        varchar perihal
        enum jenis_surat
        enum sifat_surat
        date tanggal_surat
        date tanggal_diterima
        varchar asal_instansi
        varchar tujuan_instansi
        uuid seksi_id FK
        uuid rak_id FK
        uuid boks_id FK
        varchar file_path
        varchar qr_code_path
        enum status_arsip
        datetime batas_pengembalian
        uuid dicatat_oleh FK
        text catatan
        varchar jenis_dokumen
        varchar nama_pemilik
        varchar nik_pemilik
        text alamat_objek
        varchar nomor_alas_hak
        varchar status_pengecekan
        boolean is_encrypted
        varchar file_hash
        varchar retensi_kategori
        int retensi_tahun
        date tanggal_kedaluwarsa
        boolean retensi_dipertahankan
        uuid retensi_ditindak_oleh FK
        text catatan_retensi
    }

    RAK_ARSIP {
        uuid id_rak PK "550e8400-...-0004"
        varchar kode_rak UK
        varchar nama_rak
        varchar nomor_rak
        int kapasitas
        text deskripsi
        boolean is_active
        uuid seksi_id FK
    }

    BOKS_ARSIP {
        uuid id_boks PK "550e8400-...-0005"
        varchar kode_boks UK
        varchar nomor_boks
        varchar nomor_baris
        text keterangan
        boolean is_active
        varchar qr_path
        uuid rak_id FK
    }

    RIWAYAT_SIRKULASI {
        uuid id_sirkulasi PK "550e8400-...-0006"
        uuid dokumen_arsip_id FK
        uuid user_id FK
        varchar jenis_aksi
        varchar pihak_terkait
        text keterangan
        timestamp waktu_aksi
    }

    RIWAYAT_PENGECEKAN {
        uuid id_pengecekan PK "550e8400-...-0007"
        uuid dokumen_arsip_id FK
        uuid user_id FK
        varchar status_sebelum
        varchar status_sesudah
        text catatan
        timestamp created_at
    }

    ACTIVITY_LOGS {
        uuid id_log PK "550e8400-...-0008"
        uuid user_id FK
        varchar action
        varchar route_name
        varchar method
        text description
        varchar ip_address
        varchar user_agent
        json metadata
        json old_values
        json new_values
        varchar target_type
        uuid target_id
        varchar target_label
        timestamp created_at
    }

    BERANDA_SLIDES {
        uuid id_slide PK "550e8400-...-0009"
        varchar path
        int sort
    }

    MANFAAT {
        uuid id_manfaat PK "550e8400-...-0010"
        varchar judul
        text deskripsi
        varchar ikon
        int sort
    }

    ALUR_KERJA {
        uuid id_alur PK "550e8400-...-0011"
        varchar nomor UK
        varchar judul
        text deskripsi
        varchar hasil
        int sort
    }

    FAQ {
        uuid id_faq PK "550e8400-...-0012"
        varchar pertanyaan
        text jawaban
        int sort
    }
```

---

## Cara Menggunakan

1. Buka [mermaid.live](https://mermaid.live)
2. Paste kode di atas ke panel kiri
3. Diagram akan otomatis muncul di panel kanan
4. Export sebagai PNG/SVG untuk dokumen skripsi

---

## Catatan untuk Skripsi

- **PK UUID** digunakan untuk kebutuhan akademik dan skalabilitas multi-server
- **Implementasi nyata** menggunakan BIGINT AUTO_INCREMENT untuk performa optimal
- **Trade-off** dijelaskan di bab metodologi atau pembahasan
