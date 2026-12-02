<?php

namespace App\Observers;

use App\Models\BoksArsip;
use App\Models\DokumenArsip;
use App\Services\QrCodeService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DokumenArsipObserver
{
    public function __construct(private QrCodeService $qrCodes) {}

    /**
     * Handle the DokumenArsip "created" event.
     */
    public function created(DokumenArsip $arsip): void
    {
        $this->qrCodes->ensureFor($arsip);
    }

    /**
     * Handle the DokumenArsip "updated" event.
     */
    public function updated(DokumenArsip $arsip): void
    {
        if ($arsip->wasChanged('kode_arsip')) {
            $oldPath = $arsip->getOriginal('qr_code_path');
            $path = $this->qrCodes->generateForCode($arsip->kode_arsip);
            $arsip->updateQuietly(['qr_code_path' => $path]);

            if ($oldPath !== $path) {
                DB::afterCommit(fn () => $this->deleteQrFile($oldPath));
            }
        }

        // Regenerate boks QR when document is placed in or moved between boks
        $this->regenerateBoksQr($arsip);
    }

    /**
     * Regenerate boks QR jika dokumen pertama masuk ke boks,
     * atau dipindahkan dari satu boks ke boks lain.
     */
    protected function regenerateBoksQr(DokumenArsip $arsip): void
    {
        $newBoksId = $arsip->boks_id;
        $oldBoksId = $arsip->getOriginal('boks_id');

        $boksIds = array_filter([$oldBoksId, $newBoksId], fn ($id) => $id !== null);
        foreach ($boksIds as $boksId) {
            $boks = BoksArsip::find($boksId);
            if ($boks) {
                app(BoksArsipObserver::class)->ensureQr($boks);
            }
        }
    }

    /**
     * Handle the DokumenArsip "force deleted" event.
     */
    public function forceDeleted(DokumenArsip $arsip): void
    {
        $this->deleteQrFile($arsip->qr_code_path);
        if ($arsip->file_path) {
            foreach (['local', 'public'] as $disk) {
                Storage::disk($disk)->delete($arsip->file_path);
            }
        }
        // Regenerate boks QR (still valid - QR is the same regardless of content)
        if ($arsip->boks_id) {
            $boks = BoksArsip::find($arsip->boks_id);
            if ($boks) {
                app(BoksArsipObserver::class)->ensureQr($boks);
            }
        }
    }

    protected function deleteQrFile(?string $path): void
    {
        if (! $path) {
            return;
        }

        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
