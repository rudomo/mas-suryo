<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kode_formats', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            // Pola kode, mis. "1.3.2.10.02.04.{SEQ:3}". Token: {SEQ}, {SEQ:n}, {YYYY}, {YY}, {MM}
            $table->string('pola', 100);
            // Nomor pertama untuk format ini (mis. lanjutan dari penomoran lama)
            $table->unsignedInteger('nomor_awal')->default(1);
            // 1 = format yang dipakai saat cetak, NULL = tidak aktif.
            // UNIQUE: unique index mengizinkan banyak NULL, jadi hanya satu format yang bisa aktif.
            $table->unsignedTinyInteger('aktif')->nullable()->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kode_formats');
    }
};
