<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Pelacak nomor urut cetak label: satu baris per proses cetak, berisi kode TERAKHIR yang
     * dicetak (bukan setiap label). Nomor berikutnya = nomor terbesar + 1. Hanya ditambah,
     * tidak pernah diubah atau dihapus.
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
