<?php

namespace App\Console\Commands;

use App\Models\BoksArsip;
use App\Services\BoxQrCodeService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class MigrateBoxQrCodes extends Command
{
    protected $signature = 'qr:migrate-boxes
        {--dry-run : Inventaris dan simulasi tanpa mengubah database atau storage}
        {--force : Migrasikan juga QR valid legacy/non-kanonis; file valid tidak ditimpa}
        {--only-missing : Perbaiki hanya referensi/file yang hilang, bukan file invalid}
        {--backup-disk= : Disk privat/persisten untuk backup mapping dan laporan}';

    protected $description = 'Inventaris dan migrasikan referensi QR code boks ke disk yang dikonfigurasi.';

    public function handle(BoxQrCodeService $qrCodes): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $force = (bool) $this->option('force');
        $onlyMissing = (bool) $this->option('only-missing');

        $targetDisk = $qrCodes->diskName();
        $backupDisk = (string) ($this->option('backup-disk') ?: $qrCodes->backupDiskName());

        try {
            if (! $dryRun) {
                $this->assertProductionDisks($targetDisk, $backupDisk);
            }
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $backupPath = null;
        if (! $dryRun) {
            try {
                $backupPath = $this->writeMappingBackup($backupDisk);
            } catch (Throwable $exception) {
                $this->error('Backup mapping gagal; migrasi dibatalkan sebelum perubahan. '.$exception->getMessage());
                Log::error('Backup mapping QR boks gagal; command dibatalkan.', [
                    'disk' => $backupDisk,
                    'exception' => $exception->getMessage(),
                ]);

                return self::FAILURE;
            }

            $this->info("Backup mapping: {$backupDisk}:{$backupPath}");
        }

        $report = [
            'format' => 'sip-arsip-box-qr-migration-report',
            'version' => 1,
            'dibuat_pada' => now()->toIso8601String(),
            'mode' => $dryRun
                ? ($force ? 'dry-run-force' : ($onlyMissing ? 'dry-run-only-missing' : 'dry-run'))
                : ($force ? 'force' : ($onlyMissing ? 'only-missing' : 'execute')),
            'target_disk' => $targetDisk,
            'backup_disk' => $backupDisk,
            'backup_path' => $backupPath,
            'summary' => ['diperiksa' => 0, 'dipertahankan' => 0, 'akan_diperbaiki' => 0, 'diperbaiki' => 0, 'dilewati' => 0, 'gagal' => 0],
            'items' => [],
        ];

        BoksArsip::query()->orderBy('id')->chunkById(100, function ($boksList) use (
            $qrCodes,
            $dryRun,
            $force,
            $onlyMissing,
            &$report,
        ): void {
            foreach ($boksList as $boks) {
                $report['summary']['diperiksa']++;
                $inspection = null;

                try {
                    $inspection = $qrCodes->inspect($boks);
                    $shouldSkipInvalid = $onlyMissing && $inspection['status'] === 'invalid';
                    $referenceSynced = $boks->qr_path === $inspection['path'];
                    $alreadyCorrect = $inspection['status'] === 'valid'
                        && $inspection['disk'] === $qrCodes->diskName()
                        && $referenceSynced
                        && (! $force || ($inspection['path'] === $qrCodes->canonicalPath($boks->kode_boks)
                            && $inspection['payload'] === 'verified_match'));

                    if ($alreadyCorrect) {
                        $report['summary']['dipertahankan']++;
                        $item = $this->itemReport($boks, $inspection, 'dipertahankan');
                        $this->record($report, $item);

                        continue;
                    }

                    if ($shouldSkipInvalid) {
                        $report['summary']['dilewati']++;
                        $item = $this->itemReport($boks, $inspection, 'dilewati_invalid_only_missing');
                        $this->record($report, $item);

                        continue;
                    }

                    $missingOnTarget = in_array($inspection['status'], ['missing_reference', 'missing_file'], true)
                        || ($inspection['status'] === 'valid'
                            && ($inspection['disk'] !== $qrCodes->diskName() || ! $referenceSynced));
                    if ($onlyMissing && ! $missingOnTarget) {
                        $report['summary']['dilewati']++;
                        $item = $this->itemReport($boks, $inspection, 'dilewati_only_missing');
                        $this->record($report, $item);

                        continue;
                    }

                    $inspectionBefore = $inspection;
                    if (! $dryRun) {
                        DB::transaction(fn () => $qrCodes->ensureFor($boks, $force));
                        $after = $qrCodes->inspect($boks->fresh());
                        if ($after['status'] !== 'valid' || $after['disk'] !== $qrCodes->diskName()
                            || $after['payload'] !== 'verified_match') {
                            throw new RuntimeException('QR hasil migrasi tidak tervalidasi pada disk target.');
                        }
                        $action = 'diperbaiki';
                        $report['summary']['diperbaiki']++;
                    } else {
                        $action = 'akan_diperbaiki';
                        $report['summary']['akan_diperbaiki']++;
                    }

                    $item = $this->itemReport($boks, $inspectionBefore, $action);
                    $this->record($report, $item);
                } catch (Throwable $exception) {
                    $report['summary']['gagal']++;
                    $item = $this->itemReport($boks, $inspection, 'gagal');
                    $item['error'] = $exception->getMessage();
                    $this->record($report, $item);
                    Log::error('Migrasi QR boks gagal.', [
                        'boks_id' => $boks->id,
                        'kode_boks' => $boks->kode_boks,
                        'qr_path' => $boks->qr_path,
                        'exception' => $exception->getMessage(),
                    ]);
                    $this->error("Gagal {$boks->kode_boks}: {$exception->getMessage()}");
                }
            }
        });

        $this->newLine();
        $this->table(
            ['Diperiksa', 'Dipertahankan', 'Akan diperbaiki', 'Diperbaiki', 'Dilewati', 'Gagal'],
            [[
                $report['summary']['diperiksa'],
                $report['summary']['dipertahankan'],
                $report['summary']['akan_diperbaiki'],
                $report['summary']['diperbaiki'],
                $report['summary']['dilewati'],
                $report['summary']['gagal'],
            ]],
        );

        if (! $dryRun) {
            try {
                $reportPath = $this->writeReport($backupDisk, $report);
                $this->info("Laporan migrasi: {$backupDisk}:{$reportPath}");
            } catch (Throwable $exception) {
                $this->error('Perubahan telah diproses, tetapi laporan gagal disimpan: '.$exception->getMessage());
                Log::error('Laporan migrasi QR boks gagal disimpan.', ['exception' => $exception->getMessage()]);

                return self::FAILURE;
            }
        }

        return $report['summary']['gagal'] === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function assertProductionDisks(string $targetDisk, string $backupDisk): void
    {
        $backupVisibility = config("filesystems.disks.{$backupDisk}.visibility");
        if ($backupVisibility === 'public') {
            throw new RuntimeException("Disk backup '{$backupDisk}' dikonfigurasi public. Pilih disk private untuk menyimpan mapping QR.");
        }

        if (! app()->environment('production')) {
            return;
        }

        $targetDriver = config("filesystems.disks.{$targetDisk}.driver");
        if ($targetDriver === 'local') {
            throw new RuntimeException(
                "Disk QR '{$targetDisk}' adalah local pada production. EthioDeploy mendokumentasikan filesystem container sebagai ephemeral; set BOX_QR_DISK ke storage persisten yang tersedia sebelum menjalankan migrasi."
            );
        }

        $backupDriver = config("filesystems.disks.{$backupDisk}.driver");
        if ($backupDriver === 'local') {
            throw new RuntimeException(
                "Disk backup '{$backupDisk}' adalah local pada production. Set BOX_QR_BACKUP_DISK ke lokasi backup persisten/private sebelum menjalankan migrasi."
            );
        }
    }

    private function writeMappingBackup(string $diskName): string
    {
        $mapping = BoksArsip::query()
            ->select(['id', 'kode_boks', 'qr_path'])
            ->orderBy('id')
            ->get()
            ->map(fn (BoksArsip $boks) => [
                'id' => $boks->id,
                'kode_boks' => $boks->kode_boks,
                'qr_path' => $boks->qr_path,
            ])
            ->all();

        $contents = json_encode([
            'format' => 'sip-arsip-box-qr-map-backup',
            'version' => 1,
            'created_at' => now()->toIso8601String(),
            'environment' => app()->environment(),
            'records' => $mapping,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $path = 'qrcodes-boks-migration-backups/map-'.now()->format('Ymd-His').'-'.Str::uuid().'.json';
        $disk = Storage::disk($diskName);
        if ($disk->put($path, $contents) === false || ! $disk->exists($path)
            || ! hash_equals(hash('sha256', $contents), hash('sha256', $disk->get($path)))) {
            throw new RuntimeException("Backup mapping gagal ditulis/diverifikasi pada disk {$diskName}.");
        }

        return $path;
    }

    private function writeReport(string $diskName, array $report): string
    {
        $path = 'qrcodes-boks-migration-reports/report-'.now()->format('Ymd-His').'-'.Str::uuid().'.json';
        $contents = json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $disk = Storage::disk($diskName);

        if ($disk->put($path, $contents) === false || ! $disk->exists($path)
            || ! hash_equals(hash('sha256', $contents), hash('sha256', $disk->get($path)))) {
            throw new RuntimeException("Laporan migrasi gagal ditulis/diverifikasi pada disk {$diskName}.");
        }

        return $path;
    }

    private function itemReport(BoksArsip $boks, ?array $inspection, string $action): array
    {
        return [
            'id' => $boks->id,
            'kode_boks' => $boks->kode_boks,
            'rak_id' => $boks->rak_id,
            'qr_path_before' => $boks->qr_path,
            'status_before' => $inspection['status'] ?? 'not_inspected',
            'source_disk' => $inspection['disk'] ?? null,
            'payload_status' => $inspection['payload'] ?? 'unverified',
            'action' => $action,
            'qr_path_after' => $boks->fresh()->qr_path,
        ];
    }

    private function record(array &$report, array $item): void
    {
        $report['items'][] = $item;
        Log::info('QR boks inventory/migration item.', $item);
        $this->line(sprintf(
            '%s | ID %d | %s | %s | %s',
            strtoupper($item['action']),
            $item['id'],
            $item['kode_boks'],
            $item['status_before'],
            $item['qr_path_before'] ?? '(tanpa qr_path)',
        ));
    }
}
