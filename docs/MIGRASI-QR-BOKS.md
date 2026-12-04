# QR Code terpusat dan kompatibilitas legacy

## Render dinamis

`UnifiedQrCodeService` membuat SVG langsung pada request. Payload disusun terpisah:

- Boks: URL absolut ke `/scan/boks/{kode_boks}`.
- Dokumen: URL absolut ke `/arsip/{kode_arsip}`.

Service membaca identitas dari model record dan tidak menggunakan `qr_path`,
`qr_code_path`, disk Laravel, object storage, atau symbolic link. Tetapkan
`APP_URL` ke domain HTTPS production; nilai ini menjadi host yang ditanam ke QR.
Gambar dilayani melalui endpoint aplikasi dengan `Content-Type: image/svg+xml`.

## Endpoint

- `GET /boks/{boks}/qr-image`: SVG boks; `?download=1` mengunduhnya.
- `GET /arsip/{arsip}/qr.svg`: SVG dokumen; `?download=1` mengunduhnya.

Endpoint boks memerlukan login dan akun aktif sebagaimana halaman manajemen
boks. Endpoint dokumen tetap berada di middleware login/aktif dan menjalankan
pemeriksaan akses seksi yang sama dengan detail dokumen. URL QR tujuan tetap
mengikuti aturan akses scanner/detail yang sudah ada.

## Data legacy dan file lama

Kolom `boks_arsip.qr_path` serta `dokumen_arsip.qr_code_path` dibiarkan apa
adanya dan tidak lagi menjadi syarat untuk melihat QR. Path terisi, kosong, atau
merujuk file yang hilang semuanya menghasilkan QR berdasarkan identitas record
saat ini. Kode boks, kode arsip, ID, foreign key, dan relasi tidak dimutasi.

File QR lama tidak dihapus. Renderer baru tidak membaca atau menulis file QR.
Route aset legacy `/storage/{path}` dipertahankan bagi pemakaian lama; frontend
QR aktif menggunakan endpoint di atas.

## Deployment EthioDeploy Free

Tidak perlu object-storage addon, kredensial S3, persistent volume, atau
`storage:link` untuk menampilkan QR. Set `APP_URL` ke URL HTTPS aplikasi,
build/deploy versi kode ini, lalu verifikasi kedua endpoint dari sesi
terautentikasi yang berhak. Tidak ada migrasi database atau command perbaikan
QR yang perlu dijalankan.

Data gambar lama yang berada di filesystem ephemeral mungkin sudah tidak ada;
hal ini tidak menghalangi render QR baru karena endpoint menggunakan kode yang
tersimpan di database. File yang masih ada tetap dibiarkan.
