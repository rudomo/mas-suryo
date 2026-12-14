<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Satu baris = satu perangkat dalam satu kejadian kehilangan.
     * Hilang di PD    : bast_id (surat kehilangan), distribusi_barang_id (stay yang ditutup) dan perangkat_daerah_id terisi.
     * Hilang di gudang: ketiganya NULL (tanpa dokumen).
     * Baris tetap ada setelah perangkat ditemukan (riwayat).
     */
    public function up(): void
    {
        Schema::create('barang_hilangs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_id')->constrained()->restrictOnDelete();
            $table->foreignId('bast_id')->nullable()->constrained('basts')->restrictOnDelete();
            $table->foreignId('distribusi_barang_id')->nullable()->constrained('distribusi_barangs')->restrictOnDelete();
            $table->foreignId('perangkat_daerah_id')->nullable()->constrained()->restrictOnDelete(); // NULL = gudang
            $table->foreignId('kondisi_sebelum_id')->constrained('kondisis')->restrictOnDelete();

            $table->date('tanggal_hilang');
            $table->string('tempat_kejadian', 200);
            $table->text('kronologi')->nullable();
            $table->foreignId('dicatat_by')->constrained('users')->restrictOnDelete();

            $table->date('ditemukan_at')->nullable();
            $table->foreignId('ditemukan_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('kondisi_ditemukan_id')->nullable()->constrained('kondisis')->restrictOnDelete();
            $table->text('catatan_ditemukan')->nullable();

            // 1 selama perangkat masih hilang, NULL setelah ditemukan.
            // UNIQUE (barang_id, aktif): paling banyak satu kehilangan terbuka per perangkat,
            // riwayat kehilangan yang sudah ditemukan boleh banyak.
            $table->unsignedTinyInteger('aktif')->nullable();
            $table->timestamps();

            $table->unique(['barang_id', 'aktif']);
        });

        // Safety net. Skipped on SQLite (default test setup), which cannot ADD CONSTRAINT.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb', 'pgsql'], true)) {
            DB::statement('ALTER TABLE barang_hilangs ADD CONSTRAINT barang_hilangs_lokasi_check CHECK ('
                .'(bast_id IS NULL AND distribusi_barang_id IS NULL AND perangkat_daerah_id IS NULL) '
                .'OR (bast_id IS NOT NULL AND distribusi_barang_id IS NOT NULL AND perangkat_daerah_id IS NOT NULL))');

            DB::statement('ALTER TABLE barang_hilangs ADD CONSTRAINT barang_hilangs_status_check CHECK ('
                .'(aktif = 1 AND ditemukan_at IS NULL AND ditemukan_by IS NULL AND kondisi_ditemukan_id IS NULL) '
                .'OR (aktif IS NULL AND ditemukan_at IS NOT NULL AND ditemukan_by IS NOT NULL AND kondisi_ditemukan_id IS NOT NULL))');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('barang_hilangs');
    }
};
