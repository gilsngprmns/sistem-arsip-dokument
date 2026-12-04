<?php

namespace App\Services;

use App\Models\BoksArsip;
use App\Models\DokumenArsip;
use InvalidArgumentException;
use RuntimeException;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

/**
 * Renders archive QR codes on demand. Box and document payloads are built in
 * separate methods so one record type can never silently use the other route.
 */
class UnifiedQrCodeService
{
    public const BOX = 'box';

    public const DOCUMENT = 'document';

    public function generate(string $type, BoksArsip|DokumenArsip $record): string
    {
        return match ($type) {
            self::BOX => $record instanceof BoksArsip
                ? $this->generateBox($record)
                : throw new InvalidArgumentException('Tipe QR box harus menggunakan model BoksArsip.'),
            self::DOCUMENT => $record instanceof DokumenArsip
                ? $this->generateDocument($record)
                : throw new InvalidArgumentException('Tipe QR document harus menggunakan model DokumenArsip.'),
            default => throw new InvalidArgumentException("Tipe QR tidak dikenal: {$type}."),
        };
    }

    public function generateBox(BoksArsip $boks): string
    {
        $kodeBoks = trim((string) $boks->kode_boks);
        if ($kodeBoks === '') {
            throw new InvalidArgumentException('Kode boks wajib tersedia untuk membuat QR.');
        }

        return $this->render($this->absoluteUrl(route('scan.boks', ['kode_boks' => $kodeBoks], false)));
    }

    public function generateDocument(DokumenArsip $arsip): string
    {
        $kodeArsip = trim((string) $arsip->kode_arsip);
        if ($kodeArsip === '') {
            throw new InvalidArgumentException('Kode arsip wajib tersedia untuk membuat QR.');
        }

        return $this->render($this->absoluteUrl(route('arsip.show', ['arsip' => $kodeArsip], false)));
    }

    public function payloadForBox(string $kodeBoks): string
    {
        $this->assertIdentity($kodeBoks, 'Kode boks');

        return $this->absoluteUrl(route('scan.boks', ['kode_boks' => $kodeBoks], false));
    }

    public function payloadForDocument(string $kodeArsip): string
    {
        $this->assertIdentity($kodeArsip, 'Kode arsip');

        return $this->absoluteUrl(route('arsip.show', ['arsip' => $kodeArsip], false));
    }

    private function render(string $payload): string
    {
        $svg = (string) QrCode::format('svg')->size(300)->generate($payload);
        if (preg_match('/<svg\b/i', $svg) !== 1 || preg_match('/<\/svg\s*>/i', $svg) !== 1) {
            throw new RuntimeException('Generator QR tidak menghasilkan SVG yang valid.');
        }

        return $svg;
    }

    private function absoluteUrl(string $path): string
    {
        $appUrl = rtrim((string) config('app.url'), '/');
        if ($appUrl === '') {
            throw new RuntimeException('APP_URL harus ditetapkan untuk membuat QR.');
        }

        return $appUrl.'/'.ltrim($path, '/');
    }

    private function assertIdentity(string $identity, string $label): void
    {
        if (trim($identity) === '') {
            throw new InvalidArgumentException("{$label} wajib tersedia untuk membuat QR.");
        }
    }
}
