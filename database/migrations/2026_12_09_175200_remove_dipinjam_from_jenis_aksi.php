<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hapus nilai 'dipinjam' dari riwayat_sirkulasi.jenis_aksi.
     * Baris lama dipetakan ke 'dikembalikan' sebelum DDL agar aman di MySQL.
     */
    public function up(): void
    {
        DB::table('riwayat_sirkulasi')
            ->where('jenis_aksi', 'dipinjam')
            ->update(['jenis_aksi' => 'dikembalikan']);

        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE riwayat_sirkulasi MODIFY jenis_aksi ENUM('dibuat', 'dipindai', 'dikembalikan', 'diarsipkan', 'ditemukan', 'dihilangkan') NULL");

            return;
        }

        Schema::table('riwayat_sirkulasi', function (Blueprint $table) {
            $table->string('jenis_aksi', 50)->nullable()->default(null)->change();
        });
    }

    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE riwayat_sirkulasi MODIFY jenis_aksi ENUM('dibuat', 'dipindai', 'dipinjam', 'dikembalikan', 'diarsipkan', 'ditemukan', 'dihilangkan') NULL");

            return;
        }

        Schema::table('riwayat_sirkulasi', function (Blueprint $table) {
            $table->string('jenis_aksi', 50)->nullable()->default(null)->change();
        });
    }
};
