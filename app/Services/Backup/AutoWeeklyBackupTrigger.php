<?php

namespace App\Services\Backup;

use Illuminate\Support\Facades\Artisan;
use Throwable;

/**
 * Pemicu otomatis saat admin mengakses aplikasi:
 * bila cadangan terakhir >= 7 hari atau belum ada sama sekali,
 * jalankan backup:auto-weekly (dengan atomic lock).
 */
class AutoWeeklyBackupTrigger
{
    public static function runForAdmin(): void
    {
        try {
            $bundles = app(BundleBackupService::class);
            $daftar = $bundles->listBundles(100);

            $perlunyaDibuat = $daftar === [] || self::umurTerlama($daftar) >= 168;

            if (! $perlunyaDibuat) {
                return;
            }

            Artisan::call('backup:auto-weekly');
        } catch (Throwable) {
            // Kegagalan auto-backup tidak boleh mengganggu alur admin
        }
    }

    /**
     * Hitung total jam umur cadangan terbaru.
     *
     * @param  list<array{diambil_pada: ?string}>  $daftar
     */
    private static function umurTerlama(array $daftar): float
    {
        $terbaru = $daftar[0]['diambil_pada'] ?? null;

        return $terbaru !== null
            ? \Carbon\Carbon::parse($terbaru)->diff(now())->totalHours
            : 999999.0;
    }
}
