<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('kode_formats', function (Blueprint $table) {
            $table->string('pemisah', 1)->default('.')->after('pola');
            $table->unsignedSmallInteger('tahun')->nullable()->after('nomor_awal');
        });
    }

    public function down(): void
    {
        Schema::table('kode_formats', function (Blueprint $table) {
            $table->dropColumn(['pemisah', 'tahun']);
        });
    }
};
