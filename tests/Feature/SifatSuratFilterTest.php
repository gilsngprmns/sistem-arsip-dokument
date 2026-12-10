<?php

namespace Tests\Feature;

use App\Models\DokumenArsip;
use App\Models\Seksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SifatSuratFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_filters_by_sifat_surat_and_preserves_filter_state(): void
    {
        $seksi = Seksi::create(['kode_seksi' => 'PLY', 'nama_seksi' => 'Pelayanan']);
        $admin = User::factory()->create(['role' => 'admin', 'seksi_id' => $seksi->id]);

        DokumenArsip::create([
            'kode_arsip' => 'ARSIP-BIASA',
            'nomor_surat' => '001/BIASA/2026',
            'perihal' => 'Dokumen sifat biasa',
            'jenis_surat' => 'masuk',
            'sifat_surat' => 'biasa',
            'tanggal_surat' => now()->toDateString(),
            'seksi_id' => $seksi->id,
            'status_arsip' => 'tersedia',
            'dicatat_oleh' => $admin->id,
        ]);

        DokumenArsip::create([
            'kode_arsip' => 'ARSIP-RAHASIA',
            'nomor_surat' => '002/RAHASIA/2026',
            'perihal' => 'Dokumen sifat rahasia',
            'jenis_surat' => 'masuk',
            'sifat_surat' => 'rahasia',
            'tanggal_surat' => now()->toDateString(),
            'seksi_id' => $seksi->id,
            'status_arsip' => 'tersedia',
            'dicatat_oleh' => $admin->id,
        ]);

        DokumenArsip::create([
            'kode_arsip' => 'ARSIP-PENTING',
            'nomor_surat' => '003/PENTING/2026',
            'perihal' => 'Dokumen sifat penting',
            'jenis_surat' => 'keluar',
            'sifat_surat' => 'penting',
            'tanggal_surat' => now()->toDateString(),
            'seksi_id' => $seksi->id,
            'status_arsip' => 'tersedia',
            'dicatat_oleh' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get('/arsip?sifat_surat=rahasia')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Arsip/Index')
                ->has('arsip.data', 1)
                ->where('arsip.data.0.kode_arsip', 'ARSIP-RAHASIA')
                ->where('arsip.data.0.sifat_surat', 'rahasia')
                ->where('filters.sifat_surat', 'rahasia')
            );

        $this->actingAs($admin)
            ->get('/arsip?sifat_surat=Penting')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Arsip/Index')
                ->has('arsip.data', 1)
                ->where('arsip.data.0.kode_arsip', 'ARSIP-PENTING')
                ->where('filters.sifat_surat', 'penting')
            );

        $this->actingAs($admin)
            ->get('/arsip?sifat_surat=semua')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Arsip/Index')
                ->has('arsip.data', 3)
                ->where('filters.sifat_surat', 'semua')
            );
    }

    public function test_index_ignores_invalid_sifat_surat_filter(): void
    {
        $seksi = Seksi::create(['kode_seksi' => 'EKB', 'nama_seksi' => 'Ekonomi']);
        $admin = User::factory()->create(['role' => 'admin', 'seksi_id' => $seksi->id]);

        DokumenArsip::create([
            'kode_arsip' => 'ARSIP-VALID',
            'nomor_surat' => '010/VALID/2026',
            'perihal' => 'Dokumen uji filter invalid',
            'jenis_surat' => 'masuk',
            'sifat_surat' => 'segera',
            'tanggal_surat' => now()->toDateString(),
            'seksi_id' => $seksi->id,
            'status_arsip' => 'tersedia',
            'dicatat_oleh' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get('/arsip?sifat_surat=tidak-ada')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Arsip/Index')
                ->has('arsip.data', 1)
                ->where('filters.sifat_surat', 'semua')
            );
    }
}
