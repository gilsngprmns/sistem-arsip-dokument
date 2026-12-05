# Header publik: perilaku scroll & panel menu
Status: BERJALAN (putaran 3, menunggu verifikasi user) · Service: frontend-publik/PublicLayout.vue · Diperbarui: 2026-12-05

## Sedang dikerjakan
Permintaan user (3 putaran, perilaku berubah total antar putaran):
- Putaran 1: header STICKY, panel menu alur natural di dalam sticky.
- Putaran 2: header solid putih + scroll-mt di anchor bagian.
- **Putaran 3 (SAAT INI): header BUKAN STICKY (ikut tergulir keluar layar), panel menu overlay (absolute) di atas carousel tanpa mendorong konten, scroll-mt dihapus.**

## Status terakhir
- **SELESAI DI KODE** (working tree, belum commit):
  - `PublicLayout.vue`: header `sticky top-0` -> `relative z-50 bg-white border-b border-slate-200 shadow-sm`; panel `absolute left-0 right-0 top-full` (overlay); skeleton header ikut `relative z-50`.
  - `Welcome.vue`: `scroll-mt-24` di `#keamanan` & `#hukum` dihapus (tidak relevan lagi); tinggi hero tetap `calc(100dvh-84px/72px)` (Fix #150).
- `vite build` 39.14s exit 0; grep chunk: `sticky`=0, `relative`=1, `absolute`=1, `top-full`=1, `scroll-mt`=0.
- `php artisan test`: 215 passed (1023 asersi) exit 0.

## Keputusan penting
- Header non-sticky + panel overlay = konsekuensi logis: scroll-mt tak perlu, hero tetap 100dvh-offset (Fix #150) karena header masih ada di flow di awal halaman.
- Panel `absolute` di dalam `<header relative>`: mengambang di atas carousel tanpa mendorong konten turun; ikut tergulir keluar layar bersama header (tidak tertinggal).
- Batas bawah header tetap jelas (`border-b border-slate-200 shadow-sm`) walau bukan sticky.

## Langkah berikutnya
1. User: refresh 127.0.0.1:8000, scroll ke bawah - header harus ikut keluar layar; buka menu hamburger di mobile - panel overlay di atas carousel, konten tidak tergeser.
2. Setelah konfirmasi: ubah Fix #159 di CHANGELOG_FIXES.md -> `✅ LIVE 2026-12-05`, HAPUS file handoff ini.

## Jangan lakukan
- Jangan kembalikan header ke sticky (keputusan putaran 3 user).
- Jangan kembalikan panel ke alur natural (keputusan overlay putaran 3).
- Jangan tambah scroll-mt di anchor (header non-sticky, tidak relevan).
