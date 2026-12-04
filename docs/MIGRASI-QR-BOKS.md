# Penyimpanan dan migrasi QR boks

## Arsitektur

QR boks dibuat sebagai SVG berisi URL absolut ke `/scan/boks/{kode_boks}`. Payload boks tetap berbeda dari QR dokumen. `BoxQrCodeService` menulis gambar ke disk Laravel yang ditetapkan oleh `BOX_QR_DISK`; path relatif hasil verifikasi disimpan pada `boks_arsip.qr_path`. Pratinjau dan unduhan melewati endpoint Laravel terautentikasi, sehingga disk object storage boleh tetap private.

Di lokal, nilai default `BOX_QR_DISK=public` menggunakan `storage/app/public`. Ini hanya nilai development. EthioDeploy mendokumentasikan bahwa file di `storage/app` hilang pada deploy selanjutnya. Addon object storage S3-compatible tersedia pada plan tertentu dan bucket-nya private. Periksa plan, addon, kredensial, dan konfigurasi project EthioDeploy sebelum memilih disk produksi. Repository tidak membuktikan addon project ini aktif.

Untuk EthioDeploy setelah addon tersedia, konfigurasi yang direncanakan:

```dotenv
BOX_QR_DISK=s3
BOX_QR_BACKUP_DISK=s3
BOX_QR_LEGACY_DISKS=public
S3_ENDPOINT=...
S3_BUCKET=...
S3_REGION=auto
S3_ACCESS_KEY_ID=...
S3_SECRET_ACCESS_KEY=...
```

Jangan jalankan command migrasi di environment production dengan disk target atau disk backup ber-driver `local`. Command menolak konfigurasi itu untuk mencegah ketergantungan diam-diam pada container ephemeral. Disk custom hanya boleh digunakan setelah persistensinya dikonfirmasi oleh operator hosting.

## Command

Inventaris read-only:

```sh
php artisan qr:migrate-boxes --dry-run
```

Simulasikan kebijakan migrasi paksa tanpa perubahan:

```sh
php artisan qr:migrate-boxes --dry-run --force
```

Eksekusi setelah meninjau inventaris:

```sh
php artisan qr:migrate-boxes
```

Hanya menangani referensi/file yang hilang:

```sh
php artisan qr:migrate-boxes --only-missing
```

`--force` memindahkan QR valid non-kanonis/dengan payload yang tidak dapat diverifikasi ke file SVG kanonis. File lama dipertahankan dan file valid tidak ditimpa. `--only-missing` melewati file invalid dan QR valid yang sudah ada pada disk target.

Eksekusi membuat snapshot mapping `id`, `kode_boks`, `qr_path` **sebelum** update apa pun, lalu menyimpan laporan item per boks. Disk snapshot ditetapkan oleh `BOX_QR_BACKUP_DISK` atau opsi `--backup-disk`. Untuk produksi, gunakan lokasi private/persisten. Dry-run tidak menulis backup, laporan, QR, atau database.

File legacy tidak dihapus. Setiap `qr_path` hanya diubah setelah file target berhasil ditulis, dibaca kembali, dan lolos validasi. Jika penulisan atau validasi gagal, referensi sebelumnya dibiarkan.

## Batas verifikasi payload

Validasi SVG/PNG memeriksa struktur file. SVG yang dibuat service dapat diverifikasi dengan mencocokkan konten terhadap hasil render payload yang diharapkan. Paket PHP dalam repository tidak menyediakan decoder QR untuk memverifikasi payload PNG atau SVG legacy yang berbeda format/render. Kasus itu dilaporkan sebagai payload belum terverifikasi; `--force` membuat file baru dengan payload canonical dan mempertahankan file lama.

## Rollback

Jangan hapus file QR lama selama migrasi. Untuk rollback mapping, gunakan backup JSON sebagai sumber nilai path dan pulihkan hanya `qr_path` setelah meninjau kecocokan `id` dan `kode_boks`. Tidak ada command rollback otomatis pada implementasi ini. Jangan menjalankan rollback migration historis 005 untuk tujuan ini karena migrasi tersebut mengosongkan semua `qr_path` dan tidak mengembalikan SVG yang pernah dihapus.

## Sumber kemampuan hosting

Dokumentasi resmi EthioDeploy menyebut filesystem container Laravel tidak persisten melewati deploy dan mengarahkan file uploads ke disk S3-compatible: <https://ethiodeploy.com/deploy/laravel>. Dokumentasi addon menyebut object storage persisten/private dan ketersediaan plan Pro/Business: <https://ethiodeploy.com/docs/addons>. Status addon project tetap harus dikonfirmasi di dashboard EthioDeploy.
