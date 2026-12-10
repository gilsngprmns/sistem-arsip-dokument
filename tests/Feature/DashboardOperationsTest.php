<?php

namespace Tests\Feature;

use App\Models\BoksArsip;
use App\Models\DokumenArsip;
use App\Models\RakArsip;
use App\Models\RiwayatSirkulasi;
use App\Models\Seksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardOperationsTest extends TestCase
{
    use RefreshDatabase;

    private function tandaiDicatatPada(DokumenArsip $dokumen, $waktu): DokumenArsip
    {
        DokumenArsip::whereKey($dokumen->id)->update([
            'created_at' => $waktu,
            'updated_at' => $waktu,
        ]);

        return $dokumen->refresh();
    }

    public function test_dashboard_exposes_stats_notifications_and_recent_documents(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $seksi = Seksi::create(['kode_seksi' => 'PLY', 'nama_seksi' => 'Pelayanan']);
        $rak = RakArsip::create([
            'seksi_id' => $seksi->id,
            'kode_rak' => 'RAK-001',
            'nama_rak' => 'Rak Utama',
            'nomor_rak' => '1',
            'is_active' => true,
        ]);

        $tersedia = DokumenArsip::create([
            'kode_arsip' => 'ARSIP-TERSEDIA-ADM',
            'nomor_surat' => '001/TEST/2026',
            'perihal' => 'Dokumen tersedia admin',
            'jenis_surat' => 'masuk',
            'sifat_surat' => 'biasa',
            'tanggal_surat' => now()->toDateString(),
            'seksi_id' => $seksi->id,
            'rak_id' => $rak->id,
            'status_arsip' => 'tersedia',
            'dicatat_oleh' => $admin->id,
        ]);

        RiwayatSirkulasi::create([
            'dokumen_arsip_id' => $tersedia->id,
            'user_id' => $admin->id,
            'jenis_aksi' => 'dibuat',
            'waktu_aksi' => now(),
        ]);

        $tanpaRak = DokumenArsip::create([
            'kode_arsip' => 'ARSIP-NO-RAK',
            'nomor_surat' => '002/TEST/2026',
            'perihal' => 'Dokumen tanpa rak',
            'jenis_surat' => 'masuk',
            'sifat_surat' => 'biasa',
            'tanggal_surat' => now()->toDateString(),
            'seksi_id' => $seksi->id,
            'status_arsip' => 'tersedia',
            'rak_id' => null,
            'dicatat_oleh' => $admin->id,
        ]);

        RiwayatSirkulasi::create([
            'dokumen_arsip_id' => $tanpaRak->id,
            'user_id' => $admin->id,
            'jenis_aksi' => 'dibuat',
            'waktu_aksi' => now(),
        ]);

        $hilang = DokumenArsip::create([
            'kode_arsip' => 'ARSIP-HILANG-ADM',
            'nomor_surat' => '003/TEST/2026',
            'perihal' => 'Dokumen hilang admin',
            'jenis_surat' => 'masuk',
            'sifat_surat' => 'biasa',
            'tanggal_surat' => now()->toDateString(),
            'seksi_id' => $seksi->id,
            'rak_id' => $rak->id,
            'status_arsip' => 'hilang',
            'dicatat_oleh' => $admin->id,
        ]);

        RiwayatSirkulasi::create([
            'dokumen_arsip_id' => $hilang->id,
            'user_id' => $admin->id,
            'jenis_aksi' => 'dihilangkan',
            'waktu_aksi' => now(),
        ]);

        $response = $this->actingAs($admin)->get('/dashboard');

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Dashboard')
                ->where('stats.total_dokumen', 3)
                ->where('stats.dokumen_tersedia', 2)
                ->where('stats.dokumen_hilang', 1)
                ->missing('stats.dokumen_dipinjam')
                ->where('notifications.tanpa_lokasi', 1)
                ->missing('notifications.terlambat')
                ->missing('activeLoans')
                ->has('recentDocuments', 3)
                ->has('trends', 6)
                ->where('trends.5.tersedia', 2)
                ->where('trends.5.hilang', 1)
                ->missing('trends.5.pinjam')
                ->missing('trends.5.kembali')
                ->where('dataHealth.tanpa_lokasi', 1)
                ->where('dataHealth.tanpa_file', 3)
                ->where('dataHealth.metadata_kosong', 0)
            );
    }

    public function test_staff_dashboard_is_scoped_with_operational_widgets(): void
    {
        $seksiA = Seksi::create(['kode_seksi' => 'PLY', 'nama_seksi' => 'Pelayanan']);
        $seksiB = Seksi::create(['kode_seksi' => 'KEU', 'nama_seksi' => 'Keuangan']);
        $staff = User::factory()->create([
            'role' => 'staf',
            'seksi_id' => $seksiA->id,
        ]);
        $rak = RakArsip::create([
            'seksi_id' => $seksiA->id,
            'kode_rak' => 'RAK-001',
            'nama_rak' => 'Rak Utama',
            'nomor_rak' => '1',
            'is_active' => true,
        ]);

        $ownDoc = DokumenArsip::create([
            'kode_arsip' => 'ARSIP-OWN',
            'nomor_surat' => '010/TEST/2026',
            'perihal' => 'Dokumen seksi sendiri',
            'jenis_surat' => 'masuk',
            'sifat_surat' => 'biasa',
            'tanggal_surat' => now()->toDateString(),
            'seksi_id' => $seksiA->id,
            'rak_id' => $rak->id,
            'status_arsip' => 'tersedia',
            'dicatat_oleh' => $staff->id,
        ]);

        RiwayatSirkulasi::create([
            'dokumen_arsip_id' => $ownDoc->id,
            'user_id' => $staff->id,
            'jenis_aksi' => 'dibuat',
            'waktu_aksi' => now(),
        ]);

        $hilang = DokumenArsip::create([
            'kode_arsip' => 'ARSIP-HILANG',
            'nomor_surat' => '011/TEST/2026',
            'perihal' => 'Dokumen hilang',
            'jenis_surat' => 'masuk',
            'sifat_surat' => 'biasa',
            'tanggal_surat' => now()->toDateString(),
            'seksi_id' => $seksiA->id,
            'rak_id' => $rak->id,
            'status_arsip' => 'hilang',
            'dicatat_oleh' => $staff->id,
        ]);

        RiwayatSirkulasi::create([
            'dokumen_arsip_id' => $hilang->id,
            'user_id' => $staff->id,
            'jenis_aksi' => 'dihilangkan',
            'waktu_aksi' => now(),
        ]);

        $tersedia = DokumenArsip::create([
            'kode_arsip' => 'ARSIP-TERSEDIA',
            'nomor_surat' => '013/TEST/2026',
            'perihal' => 'Dokumen tersedia seksi sendiri',
            'jenis_surat' => 'masuk',
            'sifat_surat' => 'biasa',
            'tanggal_surat' => now()->toDateString(),
            'seksi_id' => $seksiA->id,
            'rak_id' => $rak->id,
            'status_arsip' => 'tersedia',
            'dicatat_oleh' => $staff->id,
        ]);

        RiwayatSirkulasi::create([
            'dokumen_arsip_id' => $tersedia->id,
            'user_id' => $staff->id,
            'jenis_aksi' => 'dibuat',
            'waktu_aksi' => now(),
        ]);

        DokumenArsip::create([
            'kode_arsip' => 'ARSIP-OTHER',
            'nomor_surat' => '012/TEST/2026',
            'perihal' => 'Milik seksi lain',
            'jenis_surat' => 'masuk',
            'sifat_surat' => 'biasa',
            'tanggal_surat' => now()->toDateString(),
            'seksi_id' => $seksiB->id,
            'status_arsip' => 'tersedia',
            'rak_id' => null,
            'dicatat_oleh' => $staff->id,
        ]);

        $this->actingAs($staff)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Dashboard')
                ->where('stats.total_dokumen', 3)
                ->where('stats.dokumen_tersedia', 2)
                ->where('stats.dokumen_hilang', 1)
                ->missing('stats.dokumen_dipinjam')
                ->where('notifications.tanpa_lokasi', 0)
                ->missing('notifications.rak_hampir_penuh')
                ->missing('notifications.terlambat')
                ->missing('activeLoans')
                ->has('recentDocuments', 3)
                ->has('trends', 6)
                ->where('trends.5.tersedia', 2)
                ->where('trends.5.hilang', 1)
                ->missing('trends.5.pinjam')
                ->missing('trends.5.kembali')
            );
    }

    public function test_dashboard_trend_series_exposes_tersedia_and_hilang_for_selected_period(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $seksi = Seksi::create(['kode_seksi' => 'PLY', 'nama_seksi' => 'Pelayanan']);

        $bulanLalu = DokumenArsip::create([
            'kode_arsip' => 'ARSIP-TREND-LALU',
            'nomor_surat' => '020/TEST/2026',
            'perihal' => 'Dokumen tren bulan lalu',
            'jenis_surat' => 'masuk',
            'sifat_surat' => 'biasa',
            'tanggal_surat' => now()->subMonth()->toDateString(),
            'seksi_id' => $seksi->id,
            'status_arsip' => 'tersedia',
            'dicatat_oleh' => $admin->id,
        ]);
        $this->tandaiDicatatPada($bulanLalu, now()->subMonth()->setTime(10, 0));

        $bulanIniHilang = DokumenArsip::create([
            'kode_arsip' => 'ARSIP-TREND-HILANG',
            'nomor_surat' => '021/TEST/2026',
            'perihal' => 'Dokumen tren hilang bulan ini',
            'jenis_surat' => 'masuk',
            'sifat_surat' => 'biasa',
            'tanggal_surat' => now()->toDateString(),
            'seksi_id' => $seksi->id,
            'status_arsip' => 'hilang',
            'dicatat_oleh' => $admin->id,
        ]);
        $this->tandaiDicatatPada($bulanIniHilang, now()->setTime(10, 0));

        // Log sirkulasi lama tidak boleh mempengaruhi grafik tren.
        RiwayatSirkulasi::create([
            'dokumen_arsip_id' => $bulanLalu->id,
            'user_id' => $admin->id,
            'jenis_aksi' => 'dihilangkan',
            'waktu_aksi' => now(),
        ]);
        RiwayatSirkulasi::create([
            'dokumen_arsip_id' => $bulanIniHilang->id,
            'user_id' => $admin->id,
            'jenis_aksi' => 'dibuat',
            'waktu_aksi' => now()->subMonths(1),
        ]);

        $this->actingAs($admin)
            ->get('/dashboard?trend_granularity=month&trend_period=3')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Dashboard')
                ->where('trendGranularity', 'month')
                ->where('trendPeriod', 3)
                ->has('trends', 3)
                ->where('trends.1.tersedia', 1)
                ->where('trends.1.hilang', 0)
                ->where('trends.2.tersedia', 0)
                ->where('trends.2.hilang', 1)
            );
    }

    public function test_dashboard_trend_hilang_is_zero_across_buckets_when_no_hilang_documents(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $seksi = Seksi::create(['kode_seksi' => 'PLY', 'nama_seksi' => 'Pelayanan']);

        foreach ([6, 3, 1, 0] as $daysAgo) {
            $dokumen = DokumenArsip::create([
                'kode_arsip' => 'ARSIP-DAY-'.$daysAgo,
                'nomor_surat' => sprintf('%03d/TEST/2026', $daysAgo + 1),
                'perihal' => 'Dokumen tersedia hari-'.$daysAgo,
                'jenis_surat' => 'masuk',
                'sifat_surat' => 'biasa',
                'tanggal_surat' => now()->subDays($daysAgo)->toDateString(),
                'seksi_id' => $seksi->id,
                'status_arsip' => 'tersedia',
                'dicatat_oleh' => $admin->id,
            ]);
            $this->tandaiDicatatPada($dokumen, now()->subDays($daysAgo)->setTime(10, 0));
        }

        // Event dihilangkan historis tanpa dokumen berstatus hilang harus diabaikan.
        RiwayatSirkulasi::create([
            'dokumen_arsip_id' => DokumenArsip::first()->id,
            'user_id' => $admin->id,
            'jenis_aksi' => 'dihilangkan',
            'waktu_aksi' => now()->subDay(),
        ]);

        $this->actingAs($admin)
            ->get('/dashboard?trend_granularity=day&trend_period=7')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Dashboard')
                ->where('stats.dokumen_hilang', 0)
                ->where('stats.dokumen_tersedia', 4)
                ->where('stats.total_dokumen', 4)
                ->has('trends', 7)
                ->where('trends', function ($trends) {
                    $collection = collect($trends);

                    return $collection->every(fn ($point) => (int) ($point['hilang'] ?? -1) === 0)
                        && $collection->sum('tersedia') === 4
                        && $collection->sum('hilang') === 0;
                })
            );
    }

    public function test_dashboard_trend_buckets_match_document_status_for_day_month_and_year(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $seksi = Seksi::create(['kode_seksi' => 'PLY', 'nama_seksi' => 'Pelayanan']);

        $this->tandaiDicatatPada(DokumenArsip::create([
            'kode_arsip' => 'ARSIP-HARI-INI-T',
            'nomor_surat' => '101/TEST/2026',
            'perihal' => 'Tersedia hari ini',
            'jenis_surat' => 'masuk',
            'sifat_surat' => 'biasa',
            'tanggal_surat' => now()->toDateString(),
            'seksi_id' => $seksi->id,
            'status_arsip' => 'tersedia',
            'dicatat_oleh' => $admin->id,
        ]), now()->setTime(9, 0));
        $this->tandaiDicatatPada(DokumenArsip::create([
            'kode_arsip' => 'ARSIP-HARI-INI-H',
            'nomor_surat' => '102/TEST/2026',
            'perihal' => 'Hilang hari ini',
            'jenis_surat' => 'masuk',
            'sifat_surat' => 'biasa',
            'tanggal_surat' => now()->toDateString(),
            'seksi_id' => $seksi->id,
            'status_arsip' => 'hilang',
            'dicatat_oleh' => $admin->id,
        ]), now()->setTime(10, 0));
        $this->tandaiDicatatPada(DokumenArsip::create([
            'kode_arsip' => 'ARSIP-KEMARIN-T',
            'nomor_surat' => '103/TEST/2026',
            'perihal' => 'Tersedia kemarin',
            'jenis_surat' => 'masuk',
            'sifat_surat' => 'biasa',
            'tanggal_surat' => now()->subDay()->toDateString(),
            'seksi_id' => $seksi->id,
            'status_arsip' => 'tersedia',
            'dicatat_oleh' => $admin->id,
        ]), now()->subDay()->setTime(11, 0));
        $this->tandaiDicatatPada(DokumenArsip::create([
            'kode_arsip' => 'ARSIP-TAHUN-LALU-H',
            'nomor_surat' => '104/TEST/2026',
            'perihal' => 'Hilang tahun lalu',
            'jenis_surat' => 'masuk',
            'sifat_surat' => 'biasa',
            'tanggal_surat' => now()->subYear()->toDateString(),
            'seksi_id' => $seksi->id,
            'status_arsip' => 'hilang',
            'dicatat_oleh' => $admin->id,
        ]), now()->subYear()->setTime(12, 0));

        $this->actingAs($admin)
            ->get('/dashboard?trend_granularity=day&trend_period=7')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Dashboard')
                ->has('trends', 7)
                ->where('trends.5.tersedia', 1)
                ->where('trends.5.hilang', 0)
                ->where('trends.6.tersedia', 1)
                ->where('trends.6.hilang', 1)
                ->where('trends', fn ($trends) => collect($trends)->sum('hilang') === 1)
            );

        $this->actingAs($admin)
            ->get('/dashboard?trend_granularity=month&trend_period=6')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Dashboard')
                ->has('trends', 6)
                ->where('trends.5.tersedia', 2)
                ->where('trends.5.hilang', 1)
            );

        $this->actingAs($admin)
            ->get('/dashboard?trend_granularity=year&trend_period=3')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Dashboard')
                ->has('trends', 3)
                ->where('trends.1.tersedia', 0)
                ->where('trends.1.hilang', 1)
                ->where('trends.2.tersedia', 2)
                ->where('trends.2.hilang', 1)
            );
    }

    public function test_arsip_index_supports_tanpa_lokasi_and_status_filters(): void
    {
        $seksi = Seksi::create(['kode_seksi' => 'PLY', 'nama_seksi' => 'Pelayanan']);
        $user = User::factory()->create(['role' => 'staf', 'seksi_id' => $seksi->id]);
        $rak = RakArsip::create([
            'seksi_id' => $seksi->id,
            'kode_rak' => 'RAK-001',
            'nama_rak' => 'Rak Utama',
            'nomor_rak' => '1',
            'is_active' => true,
        ]);

        DokumenArsip::create([
            'kode_arsip' => 'ARSIP-NO-RAK',
            'nomor_surat' => '001/TEST/2026',
            'perihal' => 'Tanpa lokasi',
            'jenis_surat' => 'masuk',
            'sifat_surat' => 'biasa',
            'tanggal_surat' => now()->toDateString(),
            'seksi_id' => $seksi->id,
            'status_arsip' => 'tersedia',
            'rak_id' => null,
            'dicatat_oleh' => $user->id,
        ]);

        DokumenArsip::create([
            'kode_arsip' => 'ARSIP-HILANG',
            'nomor_surat' => '002/TEST/2026',
            'perihal' => 'Dokumen hilang',
            'jenis_surat' => 'keluar',
            'sifat_surat' => 'biasa',
            'tanggal_surat' => now()->toDateString(),
            'seksi_id' => $seksi->id,
            'rak_id' => $rak->id,
            'status_arsip' => 'hilang',
            'dicatat_oleh' => $user->id,
        ]);

        DokumenArsip::create([
            'kode_arsip' => 'ARSIP-OK',
            'nomor_surat' => '003/TEST/2026',
            'perihal' => 'Dokumen tersedia',
            'jenis_surat' => 'masuk',
            'sifat_surat' => 'biasa',
            'tanggal_surat' => now()->toDateString(),
            'seksi_id' => $seksi->id,
            'rak_id' => $rak->id,
            'status_arsip' => 'tersedia',
            'dicatat_oleh' => $user->id,
        ]);

        $this->actingAs($user)
            ->get('/arsip?tanpa_lokasi=1')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Arsip/Index')
                ->has('arsip.data', 1)
                ->where('arsip.data.0.kode_arsip', 'ARSIP-NO-RAK')
                ->where('filters.tanpa_lokasi', true)
                ->missing('filters.terlambat')
            );

        $this->actingAs($user)
            ->get('/arsip?status=hilang')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Arsip/Index')
                ->has('arsip.data', 1)
                ->where('arsip.data.0.kode_arsip', 'ARSIP-HILANG')
                ->where('filters.status', 'hilang')
            );
    }

    public function test_admin_boks_attention_shows_only_boks_above_80_percent(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $seksi = Seksi::create(['kode_seksi' => 'PLY', 'nama_seksi' => 'Pelayanan']);

        // 85% of capacity = 17 / 20 → should appear in boks_perhatian
        $rackHigh = RakArsip::create([
            'seksi_id' => $seksi->id,
            'kode_rak' => 'RAK-HIGH',
            'nama_rak' => 'Rak 85%',
            'nomor_rak' => 'H1',
            'is_active' => true,
        ]);
        $boksHigh = BoksArsip::create([
            'rak_id' => $rackHigh->id,
            'kode_boks' => 'BOK-HIGH',
            'kapasitas' => 20,
            'is_active' => true,
        ]);
        for ($i = 0; $i < 17; $i++) {
            DokumenArsip::create([
                'kode_arsip' => "ARSIP-HIGH-{$i}",
                'nomor_surat' => "H0{$i}/TEST/2026",
                'perihal' => "Dokumen boks 85% #{$i}",
                'jenis_surat' => 'masuk',
                'sifat_surat' => 'biasa',
                'tanggal_surat' => now()->toDateString(),
                'seksi_id' => $seksi->id,
                'rak_id' => $rackHigh->id,
                'boks_id' => $boksHigh->id,
                'status_arsip' => 'tersedia',
                'dicatat_oleh' => $admin->id,
            ]);
        }

        // 50% of capacity = 10 / 20 → should NOT appear
        $rackLow = RakArsip::create([
            'seksi_id' => $seksi->id,
            'kode_rak' => 'RAK-LOW',
            'nama_rak' => 'Rak 50%',
            'nomor_rak' => 'L1',
            'is_active' => true,
        ]);
        $boksLow = BoksArsip::create([
            'rak_id' => $rackLow->id,
            'kode_boks' => 'BOK-LOW',
            'kapasitas' => 20,
            'is_active' => true,
        ]);
        for ($i = 0; $i < 10; $i++) {
            DokumenArsip::create([
                'kode_arsip' => "ARSIP-LOW-{$i}",
                'nomor_surat' => "L0{$i}/TEST/2026",
                'perihal' => "Dokumen boks 50% #{$i}",
                'jenis_surat' => 'masuk',
                'sifat_surat' => 'biasa',
                'tanggal_surat' => now()->toDateString(),
                'seksi_id' => $seksi->id,
                'rak_id' => $rackLow->id,
                'boks_id' => $boksLow->id,
                'status_arsip' => 'tersedia',
                'dicatat_oleh' => $admin->id,
            ]);
        }

        $this->actingAs($admin)->get('/dashboard')->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Dashboard')
                ->where('notifications.boks_hampir_penuh', 1)
                ->has('adminOverview.boks_perhatian', 1)
                ->where('adminOverview.boks_perhatian.0.kode_boks', 'BOK-HIGH')
                ->where('adminOverview.boks_perhatian.0.pct', 85)
            );
    }

    public function test_arsip_index_supports_data_health_filters(): void
    {
        $seksi = Seksi::create(['kode_seksi' => 'PLY', 'nama_seksi' => 'Pelayanan']);
        $user = User::factory()->create(['role' => 'staf', 'seksi_id' => $seksi->id]);

        DokumenArsip::withoutEvents(fn () => DokumenArsip::create([
            'kode_arsip' => 'ARSIP-NO-FILE',
            'nomor_surat' => '100/TEST/2026',
            'perihal' => 'Tanpa file',
            'jenis_surat' => 'masuk',
            'sifat_surat' => 'biasa',
            'tanggal_surat' => now()->toDateString(),
            'seksi_id' => $seksi->id,
            'status_arsip' => 'tersedia',
            'file_path' => null,
            'qr_code_path' => 'qr/ARSIP-NO-FILE.png',
            'dicatat_oleh' => $user->id,
        ]));

        DokumenArsip::withoutEvents(fn () => DokumenArsip::create([
            'kode_arsip' => 'ARSIP-COMPLETE',
            'nomor_surat' => '101/TEST/2026',
            'perihal' => 'Lengkap',
            'jenis_surat' => 'masuk',
            'sifat_surat' => 'biasa',
            'tanggal_surat' => now()->toDateString(),
            'seksi_id' => $seksi->id,
            'status_arsip' => 'tersedia',
            'file_path' => 'lampiran-arsip/complete.pdf',
            'qr_code_path' => 'qr/ARSIP-COMPLETE.png',
            'dicatat_oleh' => $user->id,
        ]));

        $this->actingAs($user)
            ->get('/arsip?tanpa_file=1')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Arsip/Index')
                ->has('arsip.data', 1)
                ->where('arsip.data.0.kode_arsip', 'ARSIP-NO-FILE')
                ->where('filters.tanpa_file', true)
            );
    }
}
