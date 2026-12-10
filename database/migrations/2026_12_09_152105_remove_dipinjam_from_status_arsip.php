<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hapus status 'dipinjam' dari dokumen_arsip.status_arsip.
     * Data lama dinormalisasi ke 'tersedia' sebelum DDL agar aman di MySQL & SQLite.
     */
    public function up(): void
    {
        DB::table('dokumen_arsip')
            ->where('status_arsip', 'dipinjam')
            ->update([
                'status_arsip' => 'tersedia',
                'batas_pengembalian' => null,
            ]);

        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE dokumen_arsip MODIFY status_arsip ENUM('tersedia', 'hilang') NOT NULL DEFAULT 'tersedia'");

            return;
        }

        // SQLite: ENUM disimpan sebagai VARCHAR; perketat lewat change() (rebuild tabel).
        Schema::table('dokumen_arsip', function (Blueprint $table) {
            $table->string('status_arsip', 20)->default('tersedia')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE dokumen_arsip MODIFY status_arsip ENUM('tersedia', 'dipinjam', 'hilang') NOT NULL DEFAULT 'tersedia'");

            return;
        }

        Schema::table('dokumen_arsip', function (Blueprint $table) {
            $table->string('status_arsip', 20)->default('tersedia')->nullable(false)->change();
        });
    }
};
