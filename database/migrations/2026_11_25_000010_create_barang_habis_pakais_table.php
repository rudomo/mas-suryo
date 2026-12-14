<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barang_habis_pakais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kategori_barang_id')->constrained()->restrictOnDelete();
            $table->string('nama', 200);
            $table->string('satuan', 30); // box, roll, pack, meter, pcs, ...
            $table->decimal('minimal', 12, 2)->default(0); // batas stok menipis
            $table->decimal('jumlah', 12, 2)->default(0);  // stok saat ini (cache dari stok_mutasis)
            $table->string('lokasi_simpan', 150)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barang_habis_pakais');
    }
};
