<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('perangkat_daerahs', function (Blueprint $table) {
            $table->string('kode_perangkat_daerah', 30)->nullable()->unique()->after('id');
        });
    }

    public function down(): void
    {
        Schema::table('perangkat_daerahs', function (Blueprint $table) {
            $table->dropUnique(['kode_perangkat_daerah']);
            $table->dropColumn('kode_perangkat_daerah');
        });
    }
};
