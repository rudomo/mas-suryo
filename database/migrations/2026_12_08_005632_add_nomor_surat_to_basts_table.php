<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('basts', function (Blueprint $table) {
            // Surat kehilangan: nomor urut diketik orang (nomor_bast disusun dari nomor ini).
            // nomor_sementara = true selama nomor itu belum diisi (nomor_bast berisi penanda sementara).
            $table->unsignedInteger('nomor_urut')->nullable()->after('nomor_bast');
            $table->boolean('nomor_sementara')->default(false)->after('nomor_urut');
        });
    }

    public function down(): void
    {
        Schema::table('basts', function (Blueprint $table) {
            $table->dropColumn(['nomor_urut', 'nomor_sementara']);
        });
    }
};
