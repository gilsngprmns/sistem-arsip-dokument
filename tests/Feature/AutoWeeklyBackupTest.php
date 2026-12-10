<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Seksi;
use App\Models\User;
use App\Services\Backup\BundleBackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class AutoWeeklyBackupTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private string $tempDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->tempDir = sys_get_temp_dir().'/auto-weekly-test-'.uniqid('', true);
        mkdir($this->tempDir, 0777, true);
        config(['backup.path' => $this->tempDir, 'backup.retention_count' => 8]);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->tempDir.'/*') ?: []);
        @rmdir($this->tempDir);
        parent::tearDown();
    }

    /**
     * Buat file auto-backup fiktif + sidecar untuk skenario uji.
     */
    private function tulisAutoBackup(string $namaFile, string $diambilPada): void
    {
        $dir = config('backup.path');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        file_put_contents($dir.'/'.$namaFile, 'TEST');
        file_put_contents(
            $dir.'/'.$namaFile.'.manifest.json',
            json_encode([
                'nama_file' => $namaFile,
                'diambil_pada' => $diambilPada,
                'rincian_konten' => ['dokumen_arsip' => 1],
                'total_size_bytes' => 4,
            ]),
        );
    }

    public function test_auto_backup_membuat_file_bila_belum_ada_cadangan(): void
    {
        // Belum ada file apa pun di folder
        $this->assertFalse(file_exists($this->tempDir.'/auto-backup-arsip-test.zip'));

        Artisan::call('backup:auto-weekly');

        $zips = glob($this->tempDir.'/auto-backup-arsip-*.zip') ?: [];
        $this->assertCount(1, $zips, 'Seharusnya ada tepat 1 file auto-backup baru');
    }

    public function test_auto_backup_tidak_membuat_file_ganda_bila_backup_masih_baru(): void
    {
        // Buat file cadangan baru (< 7 hari)
        $namaBaru = 'backup-arsip-'.now()->format('Ymd-His').'.zip';
        $this->tulisAutoBackup($namaBaru, now()->toIso8601String());

        $sebelum = count(glob($this->tempDir.'/auto-backup-arsip-*.zip') ?: []);
        Artisan::call('backup:auto-weekly');
        $sesudah = count(glob($this->tempDir.'/auto-backup-arsip-*.zip') ?: []);

        $this->assertSame($sebelum, $sesudah, 'Tidak boleh ada file auto-backup baru jika cadangan masih < 7 hari');
    }

    public function test_retensi_menahan_8_file_terbaru_dan_menghapus_ke9(): void
    {
        $bundles = app(BundleBackupService::class);

        // Buat 10 file cadangan (dengan nama unik dan mtime berbeda)
        for ($i = 0; $i < 10; $i++) {
            $nama = 'backup-arsip-'.now()->subDays(0)->format('Ymd-His').'-'.$i.'.zip';
            file_put_contents($this->tempDir.'/'.$nama, 'data-'.$i);
            file_put_contents($this->tempDir.'/'.$nama.'.manifest.json', json_encode([
                'nama_file' => $nama,
                'diambil_pada' => now()->subHours($i)->toIso8601String(),
                'rincian_konten' => null,
                'total_size_bytes' => 6,
            ]));
        }

        $dihapus = $bundles->applyRetention(8);

        $sisa = glob($this->tempDir.'/backup-arsip-*.zip') ?: [];
        $this->assertCount(8, $sisa, 'Hanya 8 file yang harus tertahan');
        $this->assertSame(2, $dihapus, '2 file terlama harus dihapus');
    }

    public function test_auto_backup_info_hanya_dikirim_ke_admin(): void
    {
        // Buat file auto-backup baru
        $this->tulisAutoBackup(
            'auto-backup-arsip-'.now()->format('Ymd-His').'.zip',
            now()->toIso8601String()
        );

        // Admin melihat properti
        $this->actingAs($this->admin)
            ->get('/dashboard')
            ->assertInertia(fn ($page) => $page
                ->has('autoBackupInfo')
                ->component('Dashboard'));

        // Staf tidak menerima properti (harus null)
        $staf = User::factory()->create(['role' => 'staf']);
        $this->actingAs($staf)
            ->get('/dashboard')
            ->assertInertia(fn ($page) => $page
                ->where('autoBackupInfo', null)
                ->component('Dashboard'));
    }

    public function test_activity_log_tercatat_setelah_auto_backup(): void
    {
        Artisan::call('backup:auto-weekly');

        $log = ActivityLog::where('action', 'backup.auto_weekly')->first();
        $this->assertNotNull($log, 'Auto-backup harus tercatat di ActivityLog');
        $this->assertSame('sukses', $log->metadata['status'] ?? null);
        $this->assertStringStartsWith('auto-backup-arsip-', $log->metadata['nama_file'] ?? '');
    }
}
