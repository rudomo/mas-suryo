<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('perangkat_daerahs', function (Blueprint $table) {
            // Kode PD yang dipakai pada nomor surat (mis. 408.52). Berbeda dengan
            // kode_perangkat_daerah (singkatan). Tidak unik agar impor data tidak terhambat.
            $table->string('kode_surat', 30)->nullable()->after('kode_perangkat_daerah');
        });
    }

    public function down(): void
    {
        Schema::table('perangkat_daerahs', function (Blueprint $table) {
            $table->dropColumn('kode_surat');
        });
    }
};
