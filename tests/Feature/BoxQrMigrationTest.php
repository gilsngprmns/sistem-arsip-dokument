<?php

namespace Tests\Feature;

use App\Models\BoksArsip;
use App\Models\DokumenArsip;
use App\Models\RakArsip;
use App\Models\Seksi;
use App\Models\User;
use App\Services\BoxQrCodeService;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class BoxQrMigrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'https://arsip.example.test']);
        config(['filesystems.box_qr_disk' => 'public']);
        config(['filesystems.box_qr_backup_disk' => 'local']);
        config(['filesystems.box_qr_legacy_disks' => ['public']]);
    }

    public function test_new_box_gets_a_verified_persisted_svg_with_box_scan_payload(): void
    {
        [$seksi, $rak] = $this->makeLocation();

        $boks = BoksArsip::create([
            'rak_id' => $rak->id,
            'kode_boks' => 'BOK-RAK-EKB-02',
            'kapasitas' => 50,
            'is_active' => true,
        ]);

        $this->assertSame($rak->id, $boks->fresh()->rak_id);
        $this->assertSame('BOK-RAK-EKB-02', $boks->kode_boks);
        $this->assertStringEndsWith('.svg', $boks->qr_path);
        Storage::disk('public')->assertExists($boks->qr_path);

        $qrCodes = app(BoxQrCodeService::class);
        $this->assertSame(
            'https://arsip.example.test'.route('scan.boks', ['kode_boks' => $boks->kode_boks], false),
            $qrCodes->payloadForCode($boks->kode_boks),
        );
        $this->assertSame($qrCodes->render($boks->kode_boks), Storage::disk('public')->get($boks->qr_path));
        $this->assertSame($seksi->id, $rak->seksi_id);
    }

    public function test_dry_run_reports_missing_file_without_changing_database_or_storage(): void
    {
        $boks = $this->makeBox('BOK-DRY-RUN');
        $oldPath = $boks->qr_path;
        Storage::disk('public')->delete($oldPath);

        $this->artisan('qr:migrate-boxes', ['--dry-run' => true])
            ->expectsOutputToContain('AKAN_DIPERBAIKI')
            ->assertExitCode(0);

        $this->assertSame($oldPath, $boks->fresh()->qr_path);
        $this->assertSame([], Storage::disk('public')->allFiles('qrcodes-boks'));
        $this->assertSame([], Storage::disk('local')->allFiles('qrcodes-boks-migration-backups'));
    }

    public function test_migration_repairs_missing_file_and_preserves_box_document_relationships(): void
    {
        [$seksi, $rak] = $this->makeLocation();
        $boks = $this->makeBox('BOK-RESTORE', $rak);
        $user = User::factory()->create(['role' => 'admin']);
        $document = DokumenArsip::factory()->create([
            'seksi_id' => $seksi->id,
            'dicatat_oleh' => $user->id,
            'rak_id' => $rak->id,
            'boks_id' => $boks->id,
        ]);
        $identityBefore = [$boks->id, $boks->kode_boks, $boks->rak_id, $document->boks_id];
        Storage::disk('public')->delete($boks->qr_path);

        $this->artisan('qr:migrate-boxes')->assertExitCode(0);

        $restored = $boks->fresh();
        Storage::disk('public')->assertExists($restored->qr_path);
        $this->assertSame($identityBefore, [
            $restored->id,
            $restored->kode_boks,
            $restored->rak_id,
            $document->fresh()->boks_id,
        ]);
        $this->assertSame('verified_match', app(BoxQrCodeService::class)->inspect($restored)['payload']);
        $this->assertCount(1, Storage::disk('local')->allFiles('qrcodes-boks-migration-backups'));
        $this->assertCount(1, Storage::disk('local')->allFiles('qrcodes-boks-migration-reports'));
    }

    public function test_migration_is_idempotent_and_preserves_a_valid_qr_file(): void
    {
        $boks = $this->makeBox('BOK-IDEMPOTENT');
        $path = $boks->qr_path;
        $contents = Storage::disk('public')->get($path);

        $this->artisan('qr:migrate-boxes')->assertExitCode(0);
        $this->artisan('qr:migrate-boxes')->assertExitCode(0);

        $this->assertSame($path, $boks->fresh()->qr_path);
        $this->assertSame($contents, Storage::disk('public')->get($path));
        $this->assertCount(1, Storage::disk('public')->allFiles('qrcodes-boks'));
    }

    public function test_force_moves_a_valid_legacy_file_without_overwriting_or_deleting_it(): void
    {
        $boks = $this->makeBox('BOK-LEGACY');
        $legacyPath = 'qrcodes-boks/boks-BOK-LEGACY.svg';
        $legacyContents = app(BoxQrCodeService::class)->render($boks->kode_boks);
        Storage::disk('public')->put($legacyPath, $legacyContents);
        $boks->updateQuietly(['qr_path' => $legacyPath]);

        $this->artisan('qr:migrate-boxes', ['--force' => true])->assertExitCode(0);

        $this->assertNotSame($legacyPath, $boks->fresh()->qr_path);
        $this->assertSame($legacyContents, Storage::disk('public')->get($legacyPath));
        Storage::disk('public')->assertExists($boks->fresh()->qr_path);
        $this->assertCount(2, Storage::disk('public')->allFiles('qrcodes-boks'));
    }

    public function test_invalid_reference_is_repaired_but_legacy_file_is_not_deleted(): void
    {
        $boks = $this->makeBox('BOK-INVALID');
        $invalidPath = 'qrcodes-boks/boks-BOK-INVALID.svg';
        Storage::disk('public')->put($invalidPath, '<not-an-svg>');
        $boks->updateQuietly(['qr_path' => $invalidPath]);

        $this->artisan('qr:migrate-boxes')->assertExitCode(0);

        $newPath = $boks->fresh()->qr_path;
        $this->assertNotSame($invalidPath, $newPath);
        $this->assertSame('<not-an-svg>', Storage::disk('public')->get($invalidPath));
        $this->assertSame('verified_match', app(BoxQrCodeService::class)->inspect($boks->fresh())['payload']);
    }

    public function test_valid_legacy_png_is_recognized_and_preserved_without_force(): void
    {
        $boks = $this->makeBox('BOK-PNG');
        $legacyPath = 'qrcodes-boks/boks-BOK-PNG.png';
        $png = $this->validOnePixelPng();
        Storage::disk('public')->put($legacyPath, $png);
        $boks->updateQuietly(['qr_path' => $legacyPath]);

        $inspection = app(BoxQrCodeService::class)->inspect($boks->fresh());
        $this->assertSame('valid', $inspection['status']);
        $this->assertSame('png', $inspection['format']);
        $this->assertSame('unverified', $inspection['payload']);
        $this->assertSame($legacyPath, app(BoxQrCodeService::class)->ensureFor($boks->fresh()));
        $this->assertSame($png, Storage::disk('public')->get($legacyPath));
    }

    public function test_only_missing_skips_invalid_files(): void
    {
        $boks = $this->makeBox('BOK-ONLY-MISSING');
        $invalidPath = 'qrcodes-boks/boks-BOK-ONLY-MISSING.svg';
        Storage::disk('public')->put($invalidPath, '<not-an-svg>');
        $boks->updateQuietly(['qr_path' => $invalidPath]);

        $this->artisan('qr:migrate-boxes', ['--only-missing' => true])->assertExitCode(0);

        $this->assertSame($invalidPath, $boks->fresh()->qr_path);
        $this->assertSame('<not-an-svg>', Storage::disk('public')->get($invalidPath));
    }

    public function test_failed_storage_write_does_not_change_existing_database_reference(): void
    {
        $boks = $this->makeBox('BOK-WRITE-FAIL');
        $oldPath = $boks->qr_path;
        Storage::disk('public')->delete($oldPath);
        $boks->updateQuietly(['qr_path' => null]);

        $publicDisk = Storage::disk('public');
        $failedDisk = Mockery::mock(Filesystem::class);
        $failedDisk->shouldReceive('exists')->andReturn(false);
        $failedDisk->shouldReceive('put')->once()->andReturn(false);

        Storage::shouldReceive('disk')->with('write-fail')->andReturn($failedDisk);
        Storage::shouldReceive('disk')->with('public')->andReturn($publicDisk);
        config(['filesystems.box_qr_disk' => 'write-fail']);

        try {
            app(BoxQrCodeService::class)->ensureFor($boks->fresh());
            $this->fail('Expected the failed storage write to throw.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Gagal menyimpan QR boks', $exception->getMessage());
        }

        $this->assertNull($boks->fresh()->qr_path);
    }

    public function test_preview_download_and_scanner_use_the_box_qr_workflow(): void
    {
        $boks = $this->makeBox('BOK-HTTP');
        $admin = User::factory()->create(['role' => 'admin']);

        $preview = $this->actingAs($admin)->get(route('boks.qr.image', $boks));
        $preview->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
        $this->assertStringContainsString('<svg', $preview->getContent());

        $this->get(route('boks.qr.image', ['boks' => $boks, 'download' => 1]))
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="qr-boks-BOK-HTTP.svg"');

        $this->post(route('boks.scan', $boks->kode_boks))
            ->assertOk()
            ->assertJsonPath('kode_boks', $boks->kode_boks);
    }

    private function makeLocation(): array
    {
        $seksi = Seksi::create(['nama_seksi' => 'Seksi QR '.uniqid()]);
        $rak = RakArsip::create([
            'seksi_id' => $seksi->id,
            'kode_rak' => 'RAK-'.strtoupper(substr(uniqid(), -8)),
            'nama_rak' => 'Rak QR',
            'is_active' => true,
        ]);

        return [$seksi, $rak];
    }

    private function makeBox(string $kodeBoks, ?RakArsip $rak = null): BoksArsip
    {
        $rak ??= $this->makeLocation()[1];

        return BoksArsip::create([
            'rak_id' => $rak->id,
            'kode_boks' => $kodeBoks,
            'kapasitas' => 50,
            'is_active' => true,
        ]);
    }

    private function validOnePixelPng(): string
    {
        $signature = "\x89PNG\r\n\x1a\n";
        $ihdrData = pack('N2', 1, 1)."\x08\x06\x00\x00\x00";
        $ihdr = pack('N', 13).'IHDR'.$ihdrData.pack('N', crc32('IHDR'.$ihdrData));
        $imageData = gzcompress("\x00\xff\x00\x00\xff");
        $idat = pack('N', strlen($imageData)).'IDAT'.$imageData.pack('N', crc32('IDAT'.$imageData));
        $iend = pack('N', 0).'IEND'.pack('N', crc32('IEND'));

        return $signature.$ihdr.$idat.$iend;
    }
}
