<?php

namespace App\Observers;

use App\Models\BoksArsip;
use App\Services\BoxQrCodeService;
use Illuminate\Support\Facades\Log;

class BoksArsipObserver
{
    /**
     * Pastikan QR boks tersedia setiap kali arsip masuk/keluar dari boks.
     */
    public function created(BoksArsip $boks): void
    {
        $this->ensureQr($boks);
    }

    public function updated(BoksArsip $boks): void
    {
        $this->ensureQr($boks);
    }

    public function deleted(BoksArsip $boks): void
    {
        $this->deleteQrFiles($boks);
    }

    public function restored(BoksArsip $boks): void
    {
        $this->ensureQr($boks);
    }

    /**
     * Generate QR PNG (fallback SVG) untuk boks jika belum ada.
     * Simpan qr_path ke database agar modal dapat menampilkan gambar.
     */
    public function ensureQr(BoksArsip $boks): void
    {
        try {
            app(BoxQrCodeService::class)->ensureFor($boks);
        } catch (\Throwable $exception) {
            Log::error('QR boks gagal dipastikan.', [
                'boks_id' => $boks->id,
                'kode_boks' => $boks->kode_boks,
                'qr_path' => $boks->qr_path,
                'exception' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }

    protected function deleteQrFiles(BoksArsip $boks): void
    {
        app(BoxQrCodeService::class)->deleteFor($boks);
    }
}
