<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Services\Backup\BundleBackupService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Auto-backup mingguan: setiap 7 hari sistem membuat bundel ZIP lengkap
 * dengan awalan 'auto-backup-arsip-' dan meneruskan retensi 8 file terbaru.
 *
 * Pemicu:
 *  - Scheduler Laravel (routes/console.php) harian + pengecekan umur.
 *  - Panggilan manual dari middleware saat admin mengakses aplikasi.
 *
 * Atomic lock via Cache::lock('auto_weekly_backup_lock', 60) memastikan
 * hanya satu proses yang membuat cadangan pada satu waktu.
 */
class AutoWeeklyBackup extends Command
{
    protected $signature = 'backup:auto-weekly';

    protected $description = 'Buat auto-backup mingguan (ZIP) bila cadangan terakhir >= 7 hari';

    private const MAX_AGE_HOURS = 168; // 7 hari

    public function handle(BundleBackupService $bundles): int
    {
        $lock = Cache::lock('auto_weekly_backup_lock', 60);

        if (! $lock->get()) {
            $this->info('Auto-backup sedang berjalan di proses lain, dilewati.');

            return self::SUCCESS;
        }

        try {
            $perlunyaDibuat = $this->perluDibuat($bundles);

            if (! $perlunyaDibuat) {
                $this->info('Auto-backup baru (< 7 hari), tidak perlu dibuat.');

                return self::SUCCESS;
            }

            $namaFile = 'auto-backup-arsip-'.now()->format('Ymd-His').'.zip';
            $dir = (string) config('backup.path');

            $this->info('Membuat auto-backup mingguan: '.$namaFile);

            $hasil = $bundles->exportBundle(
                generator: 'auto-weekly',
                dibuatOleh: null,
                includeFiles: true,
                outDir: $dir,
                fileName: $namaFile,
            );

            $retensi = (int) config('backup.retention_count', 8);
            $dihapus = $bundles->applyRetention($retensi);

            $this->info('Selesai: '.$hasil['nama_file']);
            $this->info(sprintf(
                '   Rincian: %d arsip, %d file fisik (%d KB)',
                $hasil['rincian']['dokumen_arsip'],
                $hasil['rincian']['file_fisik'],
                round(($hasil['rincian']['total_size_bytes'] ?? 0) / 1024),
            ));
            if ($dihapus > 0) {
                $this->info("   Retensi {$retensi} file: {$dihapus} cadangan lama dihapus.");
            }

            $this->catatActivityLog($hasil, $retensi, $dihapus);
        } catch (Throwable $e) {
            $this->error('Auto-backup gagal: '.$e->getMessage());

            return self::FAILURE;
        } finally {
            $lock->release();
        }

        return self::SUCCESS;
    }

    /**
     * Cek apakah perlu membuat cadangan baru:
     * - Belum ada file cadangan sama sekali, atau
     * - Cadangan .zip terbaru berumur >= 7 hari (168 jam).
     */
    private function perluDibuat(BundleBackupService $bundles): bool
    {
        $daftar = $bundles->listBundles(100);

        if ($daftar === []) {
            return true;
        }

        $terbaru = $daftar[0];
        $waktu = \Carbon\Carbon::parse($terbaru['diambil_pada']);
        $umur = $waktu->diff(now());

        return $umur->totalHours >= self::MAX_AGE_HOURS;
    }

    private function catatActivityLog(array $hasil, int $retensi, int $dihapus): void
    {
        try {
            ActivityLog::create([
                'user_id' => null,
                'action' => 'backup.auto_weekly',
                'route_name' => 'backup.auto_weekly',
                'method' => 'CLI',
                'description' => 'Auto-backup mingguan dibuat otomatis.',
                'metadata' => [
                    'nama_file' => $hasil['nama_file'],
                    'jenis' => 'auto_backup_mingguan',
                    'status' => 'sukses',
                    'jumlah_data' => $hasil['rincian']['dokumen_arsip'],
                    'file_fisik' => $hasil['rincian']['file_fisik'],
                    'total_size_bytes' => $hasil['rincian']['total_size_bytes'] ?? null,
                    'retensi_applied' => $retensi,
                    'cadangan_dihapus' => $dihapus,
                ],
                'old_values' => null,
                'new_values' => null,
            ]);
        } catch (Throwable) {
            // Kegagalan log tidak boleh membuat cadangan gagal
        }
    }
}
