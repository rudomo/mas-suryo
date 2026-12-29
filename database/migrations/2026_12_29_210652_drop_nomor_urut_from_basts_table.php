<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('basts', function (Blueprint $table) {
            $table->dropColumn('nomor_urut');
        });
    }

    public function down(): void
    {
        Schema::table('basts', function (Blueprint $table) {
            $table->unsignedInteger('nomor_urut')->nullable()->after('nomor_bast');
        });
    }
};
