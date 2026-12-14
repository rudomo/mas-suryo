<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Tempat kejadian tidak lagi diketik. Kolom ini sekarang berisi SALINAN lokasi perangkat saat
     * kehilangan dicatat (PD: Lokasi Instalasi stay; gudang: lokasi perangkat), jadi tetap benar
     * walau lokasi perangkat diubah setelah ditemukan.
     */
    public function up(): void
    {
        Schema::table('barang_hilangs', function (Blueprint $table) {
            $table->renameColumn('tempat_kejadian', 'lokasi');
        });

        Schema::table('barang_hilangs', function (Blueprint $table) {
            $table->string('lokasi', 200)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('barang_hilangs', function (Blueprint $table) {
            $table->renameColumn('lokasi', 'tempat_kejadian');
        });
    }
};
