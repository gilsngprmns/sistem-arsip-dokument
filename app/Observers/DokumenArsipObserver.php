<?php

namespace App\Observers;

use App\Models\DokumenArsip;
use Illuminate\Support\Facades\Storage;

class DokumenArsipObserver
{
    /** Remove the archived document file after a permanent record deletion. */
    public function forceDeleted(DokumenArsip $arsip): void
    {
        if (! $arsip->file_path) {
            return;
        }

        foreach (['local', 'public'] as $disk) {
            Storage::disk($disk)->delete($arsip->file_path);
        }
    }
}
