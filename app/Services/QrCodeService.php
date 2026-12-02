<?php

namespace App\Services;

use App\Models\DokumenArsip;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class QrCodeService
{
    public function ensureFor(DokumenArsip $arsip, bool $refresh = false): string
    {
        $path = $arsip->qr_code_path
            ?: $this->existingLegacyPath($arsip->kode_arsip)
            ?: $this->pathForCode($arsip->kode_arsip);

        $this->ensureAsset($path, $arsip->kode_arsip, $refresh);

        if ($arsip->qr_code_path !== $path) {
            $arsip->updateQuietly(['qr_code_path' => $path]);
        }

        return $path;
    }

    public function generateForCode(string $kodeArsip): string
    {
        $path = $this->pathForCode($kodeArsip);
        $this->ensureAsset($path, $kodeArsip);

        return $path;
    }

    public function svgForCode(string $kodeArsip): string
    {
        return (string) QrCode::format('svg')
            ->size(300)
            ->generate($this->payloadForCode($kodeArsip));
    }

    public function payloadForCode(string $kodeArsip): string
    {
        $applicationUrl = rtrim((string) config('app.url'), '/');
        if ($applicationUrl === '') {
            throw new RuntimeException('APP_URL must be configured to generate archive QR payloads.');
        }

        $destinationPath = route('arsip.show', ['arsip' => $kodeArsip], false);

        return $applicationUrl.'/'.ltrim($destinationPath, '/');
    }

    public function isStored(DokumenArsip $arsip): bool
    {
        if (! $arsip->qr_code_path) {
            return false;
        }

        $this->assertManagedPath($arsip->qr_code_path);

        return $this->hasValidAsset($arsip->qr_code_path);
    }

    private function pathForCode(string $kodeArsip): string
    {
        $safeName = preg_replace('/[^A-Za-z0-9_-]/', '_', $kodeArsip) ?: 'arsip';
        $safeName = substr($safeName, 0, 100);
        $hash = substr(hash('sha256', $kodeArsip), 0, 16);

        return "qrcodes/{$safeName}-{$hash}.svg";
    }

    private function existingLegacyPath(string $kodeArsip): ?string
    {
        $safeName = preg_replace('/[^A-Za-z0-9_-]/', '_', $kodeArsip) ?: 'arsip';
        $hash = substr(md5($kodeArsip), 0, 6);
        $filename = $safeName === 'arsip' ? "arsip-{$hash}" : "{$safeName}-{$hash}";

        foreach (['svg', 'png'] as $format) {
            $path = "qrcodes/{$filename}.{$format}";
            if ($this->hasValidAsset($path)) {
                return $path;
            }
        }

        return null;
    }

    private function ensureAsset(string $path, string $kodeArsip, bool $refresh = false): void
    {
        $this->assertManagedPath($path);

        if (! $refresh && $this->hasValidAsset($path)) {
            return;
        }

        $format = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if ($format === 'png' && ! extension_loaded('imagick')) {
            throw new RuntimeException("Imagick is required to regenerate the existing PNG QR file: {$path}");
        }

        $disk = Storage::disk('public');
        $disk->makeDirectory('qrcodes');

        $contents = QrCode::format($format)->size(300)->generate($this->payloadForCode($kodeArsip));
        if (! $disk->put($path, $contents, ['visibility' => 'public'])) {
            throw new RuntimeException("Unable to write QR code file: {$path}");
        }

        if (! $this->hasValidAsset($path)) {
            throw new RuntimeException("QR code file failed validation after writing: {$path}");
        }
    }

    private function hasValidAsset(string $path): bool
    {
        $disk = Storage::disk('public');
        if (! $disk->exists($path)) {
            return false;
        }

        $contents = (string) $disk->get($path);

        return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'svg' => preg_match('/<svg\b/i', $contents) === 1
                && preg_match('/<\/svg\s*>/i', $contents) === 1,
            'png' => str_starts_with($contents, "\x89PNG\r\n\x1a\n"),
            default => false,
        };
    }

    private function assertManagedPath(string $path): void
    {
        if (! preg_match('#\A(?:qrcodes|qr)/[A-Za-z0-9_-]+\.(svg|png)\z#i', $path)) {
            throw new InvalidArgumentException("Invalid QR code storage path: {$path}");
        }
    }
}
