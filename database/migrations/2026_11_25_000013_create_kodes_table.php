<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Buku besar kode yang sudah diterbitkan/dicetak. Hanya ditambah, tidak pernah diubah
     * atau dihapus: nomor yang sudah keluar tidak akan pernah dipakai lagi.
     */
    public function up(): void
    {
        Schema::create('kodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kode_format_id')->constrained('kode_formats')->restrictOnDelete();
            $table->unsignedInteger('nomor'); // nomor urut dalam format ini
            $table->string('kode', 50)->unique(); // hasil akhir; panjang sama dengan barangs.kode
            $table->foreignId('user_id')->constrained()->restrictOnDelete(); // yang mencetak
            $table->timestamp('created_at')->useCurrent(); // waktu cetak

            $table->unique(['kode_format_id', 'nomor']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kodes');
    }
};
