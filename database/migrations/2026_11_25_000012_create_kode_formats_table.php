<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('kode_formats', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('pola', 100);
            $table->unsignedInteger('nomor_awal')->default(1);
            $table->unsignedTinyInteger('aktif')->nullable()->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kode_formats');
    }
};
