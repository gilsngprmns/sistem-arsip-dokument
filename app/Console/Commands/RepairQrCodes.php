<?php

namespace App\Console\Commands;

use App\Models\DokumenArsip;
use App\Services\QrCodeService;
use Illuminate\Console\Command;

class RepairQrCodes extends Command
{
    protected $signature = 'qr-codes:repair {--dry-run : Report missing or invalid QR files without changing anything} {--refresh : Rewrite valid QR files using the current application URL}';

    protected $description = 'Repair document QR files, preserving their existing paths';

    public function handle(QrCodeService $qrCodes): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $refresh = (bool) $this->option('refresh');
        $count = 0;

        DokumenArsip::withTrashed()
            ->orderBy('id')
            ->chunkById(100, function ($arsipList) use ($qrCodes, $dryRun, $refresh, &$count): void {
                foreach ($arsipList as $arsip) {
                    if (! $refresh && $qrCodes->isStored($arsip)) {
                        continue;
                    }

                    $count++;
                    if ($dryRun) {
                        $this->line("QR repair required for document ID {$arsip->id}.");

                        continue;
                    }

                    $path = $qrCodes->ensureFor($arsip, $refresh);
                    $action = $refresh ? 'Refreshed' : 'Repaired';
                    $this->info("{$action} QR for document ID {$arsip->id}: {$path}");
                }
            });

        $action = $dryRun
            ? ($refresh ? 'would be refreshed' : 'require repair')
            : ($refresh ? 'refreshed' : 'repaired');
        $this->info("{$count} document QR code(s) {$action}.");

        return self::SUCCESS;
    }
}
