<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stok_mutasis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_habis_pakai_id')->constrained()->restrictOnDelete();
            $table->string('tipe', 10); // masuk | keluar (App\Enums\TipeStok)
            $table->decimal('jumlah', 12, 2); // selalu positif; arah ditentukan oleh tipe
            $table->date('tanggal');
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['barang_habis_pakai_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stok_mutasis');
    }
};
