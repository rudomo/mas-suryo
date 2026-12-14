<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row = one barang's stay at one Perangkat Daerah.
     * Opened by a penyerahan BAST, closed by a penarikan BAST.
     */
    public function up(): void
    {
        Schema::create('distribusi_barangs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_id')->constrained()->restrictOnDelete();
            $table->foreignId('perangkat_daerah_id')->constrained()->restrictOnDelete();
            $table->foreignId('bast_serah_id')->constrained('basts')->restrictOnDelete();
            $table->foreignId('bast_kembali_id')->nullable()->constrained('basts')->restrictOnDelete();
            $table->date('tanggal_serah');
            $table->date('tanggal_kembali')->nullable();
            $table->string('lokasi_penempatan', 200);
            $table->string('long_lat', 50)->nullable(); // "longitude,latitude"
            $table->foreignId('kondisi_serah_id')->constrained('kondisis')->restrictOnDelete();
            $table->foreignId('kondisi_kembali_id')->nullable()->constrained('kondisis')->restrictOnDelete();
            $table->text('catatan')->nullable();
            // 1 while the stay is open, NULL once returned.
            // UNIQUE (barang_id, aktif): a unique index allows many NULLs,
            // so a barang can have at most ONE open stay.
            $table->unsignedTinyInteger('aktif')->nullable();
            $table->timestamps();

            $table->unique(['barang_id', 'aktif']);
            $table->index(['perangkat_daerah_id', 'aktif']);
        });

        // Optional safety net: an open stay has no return data, a closed stay has all of it.
        // Skipped on SQLite (used by the default test setup), which cannot ADD CONSTRAINT.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb', 'pgsql'], true)) {
            DB::statement('ALTER TABLE distribusi_barangs ADD CONSTRAINT distribusi_barangs_open_closed_check CHECK ('
                .'(aktif = 1 AND bast_kembali_id IS NULL AND tanggal_kembali IS NULL AND kondisi_kembali_id IS NULL) '
                .'OR (aktif IS NULL AND bast_kembali_id IS NOT NULL AND tanggal_kembali IS NOT NULL AND kondisi_kembali_id IS NOT NULL))');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('distribusi_barangs');
    }
};
