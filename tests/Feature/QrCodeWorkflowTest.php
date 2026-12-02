<?php

namespace Tests\Feature;

use App\Models\DokumenArsip;
use App\Models\Seksi;
use App\Models\User;
use App\Services\QrCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Tests\TestCase;

class QrCodeWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    public function test_new_document_gets_a_persisted_svg_qr_and_public_asset_url(): void
    {
        $document = $this->createDocument('PEM-0010');
        $path = $document->qr_code_path;
        $expectedPath = 'qrcodes/PEM-0010-'.substr(hash('sha256', 'PEM-0010'), 0, 16).'.svg';

        $this->assertSame($expectedPath, $path);
        Storage::disk('public')->assertExists($path);
        $this->assertSame(
            (string) QrCode::format('svg')->size(300)->generate(route('arsip.show', ['arsip' => 'PEM-0010'])),
            Storage::disk('public')->get($path),
        );
        $this->assertSame(
            route('storage.public-asset', ['path' => $path], false),
            $document->qr_code_url,
        );
        $this->assertSame('image/svg+xml', Storage::disk('public')->mimeType($path));
    }

    public function test_svg_is_served_with_the_correct_mime_type_without_a_storage_symlink(): void
    {
        $document = $this->createDocument('PEM-0016');
        $path = $document->qr_code_path;

        $response = $this->get($document->qr_code_url);

        $response->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml');
        $this->assertSame(Storage::disk('public')->get($path), $response->streamedContent());
    }

    public function test_public_storage_route_does_not_expose_archive_attachments(): void
    {
        Storage::disk('public')->put('lampiran-arsip/private.pdf', '%PDF-1.4 confidential');

        $this->get('/storage/lampiran-arsip/private.pdf')->assertNotFound();
    }

    public function test_avatar_asset_is_only_served_to_authenticated_users(): void
    {
        Storage::disk('public')->put('avatars/staff.jpg', "\xFF\xD8\xFF\xD9");

        $this->get('/storage/avatars/staff.jpg')->assertNotFound();

        $this->actingAs(User::factory()->create())
            ->get('/storage/avatars/staff.jpg')
            ->assertOk();
    }

    public function test_guest_cannot_open_an_archive_detail_from_a_qr_destination(): void
    {
        $document = $this->createDocument('PEM-0017');

        $this->get(route('arsip.show', ['arsip' => $document->kode_arsip]))
            ->assertRedirect(route('login'));
    }

    public function test_missing_legacy_svg_is_regenerated_at_its_existing_path(): void
    {
        $path = 'qrcodes/PEM-0010-0e8820.svg';
        $document = $this->createDocument('PEM-0010', $path);
        Storage::disk('public')->delete($path);

        $repairedPath = app(QrCodeService::class)->ensureFor($document->fresh());

        $this->assertSame($path, $repairedPath);
        $this->assertSame($path, $document->fresh()->qr_code_path);
        Storage::disk('public')->assertExists($path);
        $this->assertStringContainsString('<svg', Storage::disk('public')->get($path));
        $this->assertCount(1, Storage::disk('public')->allFiles('qrcodes'));
    }

    public function test_repair_command_dry_run_does_not_write_and_repair_fills_a_null_path(): void
    {
        $document = $this->createDocument('PEM-0011', null, withoutObserver: true);

        $this->artisan('qr-codes:repair', ['--dry-run' => true])
            ->expectsOutputToContain('1 document QR code(s) require repair.')
            ->assertExitCode(0);

        $this->assertNull($document->fresh()->qr_code_path);
        $this->assertSame([], Storage::disk('public')->allFiles('qrcodes'));

        $this->artisan('qr-codes:repair')->assertExitCode(0);

        $document->refresh();
        $this->assertNotNull($document->qr_code_path);
        Storage::disk('public')->assertExists($document->qr_code_path);
    }

    public function test_existing_valid_qr_is_reused_without_creating_a_second_file(): void
    {
        $document = $this->createDocument('PEM-0012');
        $path = $document->qr_code_path;
        $contents = Storage::disk('public')->get($path);

        app(QrCodeService::class)->ensureFor($document->fresh());

        $this->assertSame($contents, Storage::disk('public')->get($path));
        $this->assertCount(1, Storage::disk('public')->allFiles('qrcodes'));
    }

    public function test_legacy_qr_is_reused_when_the_document_path_is_empty(): void
    {
        $kodeArsip = 'PEM-0014';
        $legacyPath = 'qrcodes/'.$kodeArsip.'-'.substr(md5($kodeArsip), 0, 6).'.svg';
        Storage::disk('public')->put(
            $legacyPath,
            QrCode::format('svg')->size(300)->generate($kodeArsip),
        );
        $document = $this->createDocument($kodeArsip, null, withoutObserver: true);

        $path = app(QrCodeService::class)->ensureFor($document);

        $this->assertSame($legacyPath, $path);
        $this->assertSame($legacyPath, $document->fresh()->qr_code_path);
        $this->assertCount(1, Storage::disk('public')->allFiles('qrcodes'));
    }

    public function test_invalid_svg_is_regenerated_without_changing_its_path(): void
    {
        $document = $this->createDocument('PEM-0015');
        $path = $document->qr_code_path;
        Storage::disk('public')->put($path, 'invalid image');

        app(QrCodeService::class)->ensureFor($document->fresh());

        $this->assertSame($path, $document->fresh()->qr_code_path);
        $this->assertStringContainsString('<svg', Storage::disk('public')->get($path));
        $this->assertCount(1, Storage::disk('public')->allFiles('qrcodes'));
    }

    public function test_refresh_rewrites_a_valid_qr_in_place(): void
    {
        $document = $this->createDocument('PEM-0018');
        $path = $document->qr_code_path;
        Storage::disk('public')->put($path, '<svg xmlns="http://www.w3.org/2000/svg"></svg>');

        app(QrCodeService::class)->ensureFor($document->fresh(), refresh: true);

        $this->assertSame($path, $document->fresh()->qr_code_path);
        $this->assertNotSame('<svg xmlns="http://www.w3.org/2000/svg"></svg>', Storage::disk('public')->get($path));
        $this->assertCount(1, Storage::disk('public')->allFiles('qrcodes'));
    }

    public function test_generated_archive_code_resolves_through_the_existing_scan_workflow(): void
    {
        $document = $this->createDocument('PEM-0013');

        $this->actingAs($this->admin)
            ->postJson('/api/arsip/scan', ['kode_arsip' => $document->kode_arsip])
            ->assertOk()
            ->assertJsonPath('id', $document->id);
    }

    private function createDocument(
        string $kodeArsip,
        ?string $qrCodePath = null,
        bool $withoutObserver = false,
    ): DokumenArsip {
        $seksi = Seksi::create([
            'kode_seksi' => 'PEM',
            'nama_seksi' => 'Pemerintahan',
        ]);
        $this->admin = User::factory()->create(['role' => 'admin']);

        $create = fn () => DokumenArsip::factory()->create([
            'kode_arsip' => $kodeArsip,
            'qr_code_path' => $qrCodePath,
            'seksi_id' => $seksi->id,
            'dicatat_oleh' => $this->admin->id,
        ]);

        return $withoutObserver
            ? DokumenArsip::withoutEvents($create)
            : $create();
    }
}
