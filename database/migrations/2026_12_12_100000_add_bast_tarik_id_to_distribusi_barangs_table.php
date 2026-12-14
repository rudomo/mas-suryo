<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * bast_tarik_id: stay yang masih terbuka (aktif = 1) dan sudah dimasukkan ke BAST penarikan
     * yang belum selesai (draft/terunggah). Saat BAST penarikan selesai, kolom ini dikosongkan
     * dan stay ditutup (bast_kembali_id, tanggal_kembali, kondisi_kembali_id, aktif = NULL).
     */
    public function up(): void
    {
        // Stay lama yang ditutup oleh BAST penarikan yang belum selesai tidak bisa dikonversi otomatis.
        $sisa = DB::table('distribusi_barangs as d')
            ->join('basts as b', 'b.id', '=', 'd.bast_kembali_id')
            ->where('b.tipe', 'penarikan')
            ->whereNull('b.closed_at')
            ->count();

        if ($sisa > 0) {
            throw new RuntimeException(
                "Masih ada {$sisa} perangkat pada BAST penarikan yang belum selesai (draft/terunggah). "
                .'Hapus BAST penarikan tersebut lebih dulu, lalu jalankan migrasi lagi.',
            );
        }

        Schema::table('distribusi_barangs', function (Blueprint $table) {
            $table->foreignId('bast_tarik_id')
                ->nullable()
                ->after('bast_kembali_id')
                ->constrained('basts')
                ->restrictOnDelete();
        });

        // Skipped on SQLite (default test setup), which cannot ADD CONSTRAINT.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb', 'pgsql'], true)) {
            DB::statement('ALTER TABLE distribusi_barangs ADD CONSTRAINT distribusi_barangs_tarik_check CHECK ('
                .'bast_tarik_id IS NULL OR COALESCE(aktif, 0) = 1)');
        }
    }

    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb', 'pgsql'], true)) {
            DB::statement('ALTER TABLE distribusi_barangs DROP CONSTRAINT distribusi_barangs_tarik_check');
        }

        Schema::table('distribusi_barangs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('bast_tarik_id');
        });
    }
};