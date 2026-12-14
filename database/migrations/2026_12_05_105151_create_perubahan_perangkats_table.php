<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('perubahan_perangkats', function (Blueprint $table) {
            $table->id();
            // ubah | hapus_item | hapus_bast
            $table->string('jenis', 20);
            $table->foreignId('barang_id')->constrained()->restrictOnDelete();
            // Lokasi saat perubahan; NULL = di gudang.
            $table->foreignId('perangkat_daerah_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            // BAST draft dan baris distribusinya bisa dihapus, jadi hanya angka dan salinan
            // nomor, bukan foreign key; log tetap ada setelah keduanya hilang.
            $table->unsignedBigInteger('bast_id')->nullable();
            $table->string('nomor_bast', 100)->nullable();
            $table->unsignedBigInteger('distribusi_barang_id')->nullable();
            // lokasi_penempatan, long_lat, catatan (dan tanggal_serah pada penghapusan).
            $table->json('sebelum')->nullable();
            $table->json('sesudah')->nullable();
            // Catatan perubahan, atau alasan penghapusan.
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['barang_id', 'created_at']);
            $table->index('bast_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('perubahan_perangkats');
    }
};
