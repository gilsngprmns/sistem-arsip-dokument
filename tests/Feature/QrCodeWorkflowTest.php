<?php

namespace Tests\Feature;

use App\Models\BoksArsip;
use App\Models\DokumenArsip;
use App\Models\RakArsip;
use App\Models\Seksi;
use App\Models\User;
use App\Services\UnifiedQrCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\TestCase;

class QrCodeWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'http://localhost']);
    }

    public function test_box_and_document_payloads_are_separate_and_use_app_url(): void
    {
        config(['app.url' => 'https://archive.example.test/']);
        $box = $this->createBox('BOX-IDENTITY-1');
        $document = $this->createDocument('DOC-IDENTITY-1');
        $qr = app(UnifiedQrCodeService::class);

        $this->assertSame('https://archive.example.test/scan/boks/BOX-IDENTITY-1', $qr->payloadForBox($box->kode_boks));
        $this->assertSame('https://archive.example.test/arsip/DOC-IDENTITY-1', $qr->payloadForDocument($document->kode_arsip));
        $this->assertMatchesRegularExpression('/<svg\b[\s\S]*<\/svg\s*>/i', $qr->generate(UnifiedQrCodeService::BOX, $box));
        $this->assertMatchesRegularExpression('/<svg\b[\s\S]*<\/svg\s*>/i', $qr->generate(UnifiedQrCodeService::DOCUMENT, $document));
    }

    public function test_qr_generator_validates_type_model_pairing_and_identity(): void
    {
        $box = new BoksArsip(['kode_boks' => 'BOX-VALID']);
        $document = new DokumenArsip(['kode_arsip' => 'DOC-VALID']);
        $qr = app(UnifiedQrCodeService::class);

        $this->expectException(InvalidArgumentException::class);
        $qr->generate(UnifiedQrCodeService::BOX, $document);
    }

    public function test_qr_generator_rejects_unknown_type_and_blank_identity(): void
    {
        $qr = app(UnifiedQrCodeService::class);
        try {
            $qr->generate('unknown', new BoksArsip(['kode_boks' => 'BOX-VALID']));
            $this->fail('Unknown QR types should be rejected.');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }

        $this->expectException(InvalidArgumentException::class);
        $qr->generateBox(new BoksArsip(['kode_boks' => ' ']));
    }

    public function test_new_box_and_legacy_boxes_render_without_storage_or_qr_path_changes(): void
    {
        $legacyPath = 'qrcodes-boks/boks-BOX-LEGACY.svg';
        $legacy = $this->createBox('BOX-LEGACY', $legacyPath);
        $withoutPath = $this->createBox('BOX-NO-PATH');
        $newBox = $this->createBox('BOX-NEW');
        $admin = User::factory()->create(['role' => 'admin']);

        foreach ([$legacy, $withoutPath, $newBox] as $box) {
            $response = $this->actingAs($admin)->get(route('boks.qr.image', $box));
            $response->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
            $this->assertMatchesRegularExpression('/<svg\b[\s\S]*<\/svg\s*>/i', $response->getContent());
        }

        $this->assertSame($legacyPath, $legacy->fresh()->qr_path);
        $this->assertNull($withoutPath->fresh()->qr_path);
        $this->assertNull($newBox->fresh()->qr_path);
        Storage::disk('public')->assertDirectoryEmpty('qrcodes-boks');
    }

    public function test_box_list_and_qr_page_use_the_dynamic_endpoint(): void
    {
        $box = $this->createBox('BOX-FRONTEND');
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('boks.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('boks.0.qr_image_url', route('boks.qr.image', $box, true)));

        $this->get(route('boks.qr', $box))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('qrImageUrl', route('boks.qr.image', $box, true))
                ->where('qrUrl', 'http://localhost/scan/boks/BOX-FRONTEND'));
    }

    public function test_document_qr_endpoint_supports_legacy_and_new_records_without_storage(): void
    {
        // The index is newest-first; pin dates so this assertion does not depend
        // on the factory's randomized tanggal_surat value.
        $legacy = $this->createDocument(
            'DOC-LEGACY',
            'qrcodes/DOC-LEGACY-old.svg',
            attributes: ['tanggal_surat' => '2025-01-02'],
        );
        $withoutPath = $this->createDocument(
            'DOC-NEW',
            attributes: ['tanggal_surat' => '2025-01-01'],
        );
        $admin = $this->admin;

        $this->actingAs($admin)->get(route('arsip.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('arsip.data.0.qr_code_url', $legacy->qr_code_url));
        $this->get(route('arsip.show', $withoutPath))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('arsip.qr_code_url', $withoutPath->qr_code_url));

        foreach ([$legacy, $withoutPath] as $document) {
            $this->actingAs($admin)->get($document->qr_code_url)
                ->assertOk()
                ->assertHeader('Content-Type', 'image/svg+xml');
            $this->assertMatchesRegularExpression(
                '/<svg\b[\s\S]*<\/svg\s*>/i',
                $this->get($document->qr_code_url)->getContent(),
            );
        }

        $this->assertSame('qrcodes/DOC-LEGACY-old.svg', $legacy->fresh()->qr_code_path);
        $this->assertNull($withoutPath->fresh()->qr_code_path);
        Storage::disk('public')->assertDirectoryEmpty('qrcodes');
    }

    public function test_document_qr_download_and_print_use_the_same_dynamic_url(): void
    {
        $document = $this->createDocument('DOC-PRINT', attributes: ['jenis_dokumen' => 'surat_tanah']);
        $admin = User::factory()->create(['role' => 'admin']);
        $url = route('arsip.qr', ['arsip' => $document->kode_arsip], false);

        $this->actingAs($admin)->get($url.'?download=1')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml')
            ->assertHeader('Content-Disposition', 'attachment; filename="qr-arsip-DOC-PRINT.svg"');

        $this->get(route('arsip.print', $document))->assertOk();
        $this->assertSame($url, $document->qr_code_url);
    }

    public function test_document_qr_route_preserves_authentication_and_section_authorization(): void
    {
        $document = $this->createDocument('DOC-AUTH');
        $this->get($document->qr_code_url)->assertRedirect(route('login'));

        $otherSection = Seksi::create(['kode_seksi' => 'EKB', 'nama_seksi' => 'Ekonomi dan Pembangunan']);
        $staff = User::factory()->create(['role' => 'staf', 'seksi_id' => $otherSection->id]);
        $this->actingAs($staff)->get($document->qr_code_url)->assertForbidden();
    }

    public function test_box_and_document_scanners_still_resolve_existing_codes(): void
    {
        $box = $this->createBox('BOX-SCAN');
        $document = $this->createDocument('DOC-SCAN', boksId: $box->id);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->get(route('scan.boks', ['kode_boks' => $box->kode_boks]))->assertOk();
        $this->actingAs($admin)->postJson(route('arsip.scan'), ['kode_arsip' => $document->kode_arsip])
            ->assertOk()->assertJsonPath('id', $document->id);
        $this->actingAs($admin)->postJson(route('boks.scan', ['kode_boks' => $box->kode_boks]))
            ->assertOk()->assertJsonPath('kode_boks', $box->kode_boks);
    }

    public function test_qr_endpoints_return_not_found_for_unknown_records(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/arsip/UNKNOWN-DOC/qr.svg')->assertNotFound();
        $this->get('/scan/boks/UNKNOWN-BOX')->assertNotFound();
    }

    private function createBox(string $kodeBoks, ?string $qrPath = null): BoksArsip
    {
        $section = Seksi::create(['nama_seksi' => 'Seksi QR '.uniqid()]);
        $rack = RakArsip::create([
            'seksi_id' => $section->id,
            'kode_rak' => 'RAK-'.strtoupper(substr(uniqid(), -8)),
            'nama_rak' => 'Rak QR',
            'is_active' => true,
        ]);

        return BoksArsip::create([
            'rak_id' => $rack->id,
            'kode_boks' => $kodeBoks,
            'kapasitas' => 50,
            'is_active' => true,
            'qr_path' => $qrPath,
        ]);
    }

    private function createDocument(
        string $kodeArsip,
        ?string $qrCodePath = null,
        ?int $boksId = null,
        array $attributes = [],
    ): DokumenArsip {
        $section = Seksi::create(['kode_seksi' => 'SEK-'.strtoupper(substr(uniqid(), -5)), 'nama_seksi' => 'Seksi '.$kodeArsip]);
        $user = User::factory()->create(['role' => 'admin']);
        $this->admin = $user;

        return DokumenArsip::factory()->create(array_merge([
            'kode_arsip' => $kodeArsip,
            'qr_code_path' => $qrCodePath,
            'seksi_id' => $section->id,
            'dicatat_oleh' => $user->id,
            'boks_id' => $boksId,
        ], $attributes));
    }
}
