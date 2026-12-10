/**
 * Susun teks posisi fisik arsip dari data terstruktur:
 * Rak (nama/kode) · Boks (kode/nomor_baris/nomor_boks) · keterangan/catatan.
 * Return { rak, boks, tersedia } - rak = baris 1, boks = baris 2 (null bila kosong).
 */
export function posisiLokasi(arsip) {
    const rak = arsip?.rak?.nama_rak || arsip?.rak?.kode_rak || arsip?.keterangan_posisi || arsip?.catatan || '';
    const boks = arsip?.boks ? [arsip.boks.kode_boks, arsip.boks.nomor_baris, arsip.boks.nomor_boks].filter(Boolean).join(' / ') : null;

    return {
        rak: rak || null,
        boks,
        tersedia: Boolean(rak || boks),
    };
}
