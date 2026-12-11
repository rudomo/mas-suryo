<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('perangkat_daerahs', function (Blueprint $table) {
            // Dipakai hanya untuk dicetak di surat (mis. kop surat kehilangan), bukan untuk ditampilkan
            // sebagai tautan. Disimpan apa adanya seperti yang diketik, tanpa "https://".
            $table->string('website', 255)->nullable()->after('kode_surat');
            $table->string('email', 255)->nullable()->after('website');
            $table->string('telepon', 30)->nullable()->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('perangkat_daerahs', function (Blueprint $table) {
            $table->dropColumn(['website', 'email', 'telepon']);
        });
    }
};
