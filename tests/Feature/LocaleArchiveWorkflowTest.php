<?php

namespace Tests\Feature;

use App\Models\BoksArsip;
use App\Models\RakArsip;
use App\Models\Seksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleArchiveWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_archive_creation_flash_message_uses_the_selected_locale(): void
    {
        $section = Seksi::create(['kode_seksi' => 'PLY', 'nama_seksi' => 'Pelayanan']);
        $rack = RakArsip::create([
            'seksi_id' => $section->id,
            'kode_rak' => 'RACK-LOCALE',
            'nama_rak' => 'Test rack',
            'nomor_rak' => '1',
            'is_active' => true,
        ]);
        $box = BoksArsip::create([
            'rak_id' => $rack->id,
            'kode_boks' => 'BOX-LOCALE',
            'kapasitas' => 10,
            'is_active' => true,
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $base = [
            'nomor_surat' => '001/LOCALE/2026',
            'perihal' => 'Localization workflow record',
            'jenis_surat' => 'masuk',
            'tanggal_surat' => '2026-12-01',
            'seksi_id' => $section->id,
            'rak_id' => $rack->id,
            'boks_id' => $box->id,
        ];

        $this->withSession(['locale' => 'en'])
            ->actingAs($admin)
            ->post(route('arsip.store'), $base)
            ->assertSessionHas('success', 'The archive document was added successfully.');

        $this->withSession(['locale' => 'id'])
            ->actingAs($admin)
            ->post(route('arsip.store'), [...$base, 'nomor_surat' => '002/LOCALE/2026'])
            ->assertSessionHas('success', 'Dokumen arsip berhasil ditambahkan.');
    }
}
