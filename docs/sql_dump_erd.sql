-- ============================================================================
-- SQL DUMP — ERD Sistem Arsip Kecamatan Grogol Selatan
-- Dibuat: 2026-11-25
-- Database: arsip_grogol
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+07:00";

-- ============================================================================
-- 1. SEKTION (Tabel Root — Unit Kerja)
-- ============================================================================
CREATE TABLE `seksi` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_seksi` VARCHAR(10)     NOT NULL DEFAULT '',
  `nama_seksi` VARCHAR(100)    NOT NULL,
  `keterangan` TEXT                                    NULL,
  `created_at` TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `seksi_kode_seksi_unique` (`kode_seksi`),
  UNIQUE KEY `seksi_nama_seksi_unique` (`nama_seksi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed data awal
INSERT INTO `seksi` (`kode_seksi`, `nama_seksi`) VALUES
  ('PEM', 'Pemerintahan'),
  ('EKB', 'Ekonomi Pembangunan'),
  ('KSR', 'Kesejahteraan Rakyat');

-- ============================================================================
-- 2. USERS (Tabel Root — Petugas)
-- ============================================================================
CREATE TABLE `users` (
  `id`              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`            VARCHAR(255)    NOT NULL,
  `email`           VARCHAR(255)    NOT NULL,
  `email_verified_at` TIMESTAMP                 NULL,
  `password`        VARCHAR(255)    NOT NULL,
  `seksi_id`        BIGINT UNSIGNED              NULL,
  `role`            ENUM('admin','staf') NOT NULL DEFAULT 'staf',
  `is_active`       TINYINT(1)      NOT NULL DEFAULT 1,
  `avatar_path`     VARCHAR(255)                NULL,
  `login_attempts`  INT             NOT NULL DEFAULT 0,
  `remember_token`  VARCHAR(100)                NULL,
  `created_at`      TIMESTAMP                    NULL,
  `updated_at`      TIMESTAMP                    NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_seksi_id_index` (`seksi_id`),
  CONSTRAINT `users_seksi_id_foreign`
    FOREIGN KEY (`seksi_id`) REFERENCES `seksi` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 3. DOKUMEN ARSIP (Tabel Inti — Leaf)
-- ============================================================================
CREATE TABLE `dokumen_arsip` (
  `id`                          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_arsip`                  VARCHAR(50)     NOT NULL,
  `nomor_surat`                 VARCHAR(150)    NOT NULL,
  `perihal`                     VARCHAR(255)    NOT NULL,
  `jenis_surat`                 ENUM('masuk','keluar') NOT NULL,
  `sifat_surat`                 ENUM('biasa','penting','segera','rahasia') NOT NULL DEFAULT 'biasa',
  `tanggal_surat`               DATE            NOT NULL,
  `tanggal_diterima`            DATE                       NULL,
  `asal_instansi`               VARCHAR(150)                NULL,
  `tujuan_instansi`             VARCHAR(150)                NULL,
  `seksi_id`                    BIGINT UNSIGNED NOT NULL,
  `rak_id`                      BIGINT UNSIGNED              NULL,
  `boks_id`                     BIGINT UNSIGNED              NULL,
  `keterangan_posisi`           TEXT                       NULL,
  `file_path`                   VARCHAR(255)                NULL,
  `qr_code_path`                VARCHAR(255)                NULL,
  `status_arsip`                ENUM('tersedia','dipinjam','hilang') NOT NULL DEFAULT 'tersedia',
  `batas_pengembalian`          DATETIME                 NULL,
  `dicatat_oleh`                BIGINT UNSIGNED              NULL,
  `catatan`                     TEXT                       NULL,
  -- Dokumen Khusus (Tahap 4)
  `jenis_dokumen`               VARCHAR(50)     NOT NULL DEFAULT 'umum',
  `nama_pemilik`                VARCHAR(150)                NULL,
  `nik_pemilik`                 VARCHAR(20)                 NULL,
  `alamat_objek`                TEXT                       NULL,
  `nomor_alas_hak`              VARCHAR(150)                NULL,
  `keterangan_profiling`        TEXT                       NULL,
  `status_pengecekan`           VARCHAR(50)     NOT NULL DEFAULT 'belum_dicek',
  -- Enkripsi File (Tahap 5)
  `is_encrypted`                TINYINT(1)      NOT NULL DEFAULT 0,
  `file_hash`                   VARCHAR(64)                 NULL,
  `encrypted_at`                DATETIME                 NULL,
  -- Retensi Arsip (Tahap 6)
  `retensi_kategori`            VARCHAR(30)     NOT NULL DEFAULT 'ringan_5_tahun',
  `retensi_tahun`               INT                       NULL,
  `tanggal_kedaluwarsa`         DATE                       NULL,
  `retensi_dipertahankan`       TINYINT(1)      NOT NULL DEFAULT 0,
  `retensi_ditindak_waktu`      DATETIME                 NULL,
  `retensi_ditindak_oleh`       BIGINT UNSIGNED              NULL,
  `catatan_retensi`             TEXT                       NULL,
  `created_at`                  TIMESTAMP                    NULL,
  `updated_at`                  TIMESTAMP                    NULL,
  `deleted_at`                  TIMESTAMP                 NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `dokumen_arsip_kode_arsip_unique` (`kode_arsip`),
  KEY `dokumen_arsip_seksi_id_index` (`seksi_id`),
  KEY `dokumen_arsip_rak_id_index` (`rak_id`),
  KEY `dokumen_arsip_boks_id_index` (`boks_id`),
  KEY `dokumen_arsip_dicatat_oleh_index` (`dicatat_oleh`),
  KEY `dokumen_arsip_status_arsip_index` (`status_arsip`),
  KEY `dokumen_arsip_retensi_kategori_index` (`retensi_kategori`),
  KEY `dokumen_arsip_tanggal_kedaluwarsa_index` (`tanggal_kedaluwarsa`),
  CONSTRAINT `dokumen_arsip_seksi_id_foreign`
    FOREIGN KEY (`seksi_id`) REFERENCES `seksi` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `dokumen_arsip_rak_id_foreign`
    FOREIGN KEY (`rak_id`) REFERENCES `rak_arsip` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `dokumen_arsip_boks_id_foreign`
    FOREIGN KEY (`boks_id`) REFERENCES `boks_arsip` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `dokumen_arsip_dicatat_oleh_foreign`
    FOREIGN KEY (`dicatat_oleh`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `dokumen_arsip_retensi_ditindak_oleh_foreign`
    FOREIGN KEY (`retensi_ditindak_oleh`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 4. RAK ARSIP
-- ============================================================================
CREATE TABLE `rak_arsip` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `seksi_id`    BIGINT UNSIGNED              NULL,
  `kode_rak`    VARCHAR(50)     NOT NULL,
  `nama_rak`    VARCHAR(150)    NOT NULL,
  `nomor_rak`   VARCHAR(50)                 NULL,
  `kapasitas`   INT                       NULL,
  `deskripsi`   TEXT                        NULL,
  `is_active`   TINYINT(1)      NOT NULL DEFAULT 1,
  `created_at`  TIMESTAMP                    NULL,
  `updated_at`  TIMESTAMP                    NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `rak_arsip_kode_rak_unique` (`kode_rak`),
  KEY `rak_arsip_seksi_id_index` (`seksi_id`),
  CONSTRAINT `rak_arsip_seksi_id_foreign`
    FOREIGN KEY (`seksi_id`) REFERENCES `seksi` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 5. BOKS ARSIP
-- ============================================================================
CREATE TABLE `boks_arsip` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `rak_id`      BIGINT UNSIGNED NOT NULL,
  `kode_boks`   VARCHAR(50)     NOT NULL,
  `nomor_boks`  VARCHAR(50)                 NULL,
  `nomor_baris` VARCHAR(20)                 NULL,
  `keterangan`  TEXT                        NULL,
  `is_active`   TINYINT(1)      NOT NULL DEFAULT 1,
  `qr_path`     VARCHAR(255)                NULL,
  `created_at`  TIMESTAMP                    NULL,
  `updated_at`  TIMESTAMP                    NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `boks_arsip_kode_boks_unique` (`kode_boks`),
  KEY `boks_arsip_rak_id_index` (`rak_id`),
  CONSTRAINT `boks_arsip_rak_id_foreign`
    FOREIGN KEY (`rak_id`) REFERENCES `rak_arsip` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 6. RIWAYAT SIRKULASI
-- ============================================================================
CREATE TABLE `riwayat_sirkulasi` (
  `id`               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `dokumen_arsip_id` BIGINT UNSIGNED NOT NULL,
  `user_id`          BIGINT UNSIGNED NOT NULL,
  `jenis_aksi`       VARCHAR(50)     NOT NULL DEFAULT 'dibuat',
  `pihak_terkait`    VARCHAR(150)               NULL,
  `keterangan`       TEXT                        NULL,
  `waktu_aksi`       TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at`       TIMESTAMP                    NULL,
  `updated_at`       TIMESTAMP                    NULL,
  PRIMARY KEY (`id`),
  KEY `riwayat_sirkulasi_dokumen_arsip_id_index` (`dokumen_arsip_id`),
  KEY `riwayat_sirkulasi_user_id_index` (`user_id`),
  KEY `riwayat_sirkulasi_waktu_aksi_index` (`waktu_aksi`),
  CONSTRAINT `riwayat_sirkulasi_dokumen_arsip_id_foreign`
    FOREIGN KEY (`dokumen_arsip_id`) REFERENCES `dokumen_arsip` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `riwayat_sirkulasi_user_id_foreign`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 7. RIWAYAT PENGECEKAN ARSIP
-- ============================================================================
CREATE TABLE `riwayat_pengecekan_arsip` (
  `id`                   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `dokumen_arsip_id`     BIGINT UNSIGNED NOT NULL,
  `user_id`              BIGINT UNSIGNED NOT NULL,
  `status_sebelum`       VARCHAR(50)                NULL,
  `status_sesudah`       VARCHAR(50)     NOT NULL,
  `catatan`              TEXT                       NULL,
  `created_at`           TIMESTAMP                    NULL,
  `updated_at`           TIMESTAMP                    NULL,
  PRIMARY KEY (`id`),
  KEY `riwayat_pengecekan_dokumen_arsip_id_index` (`dokumen_arsip_id`),
  KEY `riwayat_pengecekan_user_id_index` (`user_id`),
  CONSTRAINT `riwayat_pengecekan_dokumen_arsip_id_foreign`
    FOREIGN KEY (`dokumen_arsip_id`) REFERENCES `dokumen_arsip` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `riwayat_pengecekan_user_id_foreign`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 8. ACTIVITY LOGS
-- ============================================================================
CREATE TABLE `activity_logs` (
  `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`       BIGINT UNSIGNED              NULL,
  `action`        VARCHAR(100)    NOT NULL,
  `route_name`    VARCHAR(100)                NULL,
  `method`        VARCHAR(10)     NOT NULL,
  `description`   TEXT                        NULL,
  `ip_address`    VARCHAR(45)                 NULL,
  `user_agent`    VARCHAR(255)                NULL,
  `metadata`      JSON                          NULL,
  `old_values`    JSON                          NULL,
  `new_values`    JSON                          NULL,
  `target_type`   VARCHAR(50)                 NULL,
  `target_id`     BIGINT UNSIGNED                 NULL,
  `target_label`  VARCHAR(255)                NULL,
  `created_at`    TIMESTAMP                    NULL,
  `updated_at`    TIMESTAMP                    NULL,
  PRIMARY KEY (`id`),
  KEY `activity_logs_user_id_index` (`user_id`),
  KEY `activity_logs_action_created_at_index` (`action`, `created_at`),
  KEY `activity_logs_target_index` (`target_type`, `target_id`),
  CONSTRAINT `activity_logs_user_id_foreign`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 9. BERANDA SLIDES (Standalone — Halaman Publik)
-- ============================================================================
CREATE TABLE `beranda_slides` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `path`       VARCHAR(255)    NOT NULL,
  `sort`       INT             NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP                NULL,
  `updated_at` TIMESTAMP                NULL,
  PRIMARY KEY (`id`),
  KEY `beranda_slides_sort_index` (`sort`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 10. MANFAAT (Standalone — Halaman Publik)
-- ============================================================================
CREATE TABLE `manfaat` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `judul`       VARCHAR(150)    NOT NULL,
  `deskripsi`   TEXT            NOT NULL,
  `ikon`        VARCHAR(40)     NOT NULL DEFAULT 'folder',
  `sort`        INT             NOT NULL DEFAULT 0,
  `created_at`  TIMESTAMP               NULL,
  `updated_at`  TIMESTAMP               NULL,
  PRIMARY KEY (`id`),
  KEY `manfaat_sort_index` (`sort`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 11. ALUR KERJA (Standalone — Halaman Publik)
-- ============================================================================
CREATE TABLE `alur_kerja` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nomor`       VARCHAR(20)     NOT NULL,
  `judul`       VARCHAR(150)    NOT NULL,
  `deskripsi`   TEXT            NOT NULL,
  `hasil`       VARCHAR(200)             NULL,
  `sort`        INT             NOT NULL DEFAULT 0,
  `created_at`  TIMESTAMP               NULL,
  `updated_at`  TIMESTAMP               NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `alur_kerja_nomor_unique` (`nomor`),
  KEY `alur_kerja_sort_index` (`sort`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 12. FAQ (Standalone — Halaman Publik)
-- ============================================================================
CREATE TABLE `faq` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pertanyaan`  VARCHAR(255)    NOT NULL,
  `jawaban`     TEXT            NOT NULL,
  `sort`        INT             NOT NULL DEFAULT 0,
  `created_at`  TIMESTAMP               NULL,
  `updated_at`  TIMESTAMP               NULL,
  PRIMARY KEY (`id`),
  KEY `faq_sort_index` (`sort`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- FOREIGN KEY CHECKS DIAKTIFKAN KEMBALI
-- ============================================================================
SET FOREIGN_KEY_CHECKS = 1;
COMMIT;
