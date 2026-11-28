<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Append-only log of condition changes. Never update or delete rows. */
    public function up(): void
    {
        Schema::create('riwayat_kondisis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_id')->constrained()->restrictOnDelete();
            // lokasi saat perubahan; NULL = di gudang
            $table->foreignId('perangkat_daerah_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('kondisi_sebelum_id')->nullable()->constrained('kondisis')->restrictOnDelete();
            $table->foreignId('kondisi_sesudah_id')->constrained('kondisis')->restrictOnDelete();
            $table->dateTime('tanggal_perubahan');
            // penyerahan/penarikan yang menyebabkan perubahan (opsional)
            $table->foreignId('distribusi_barang_id')->nullable()->constrained('distribusi_barangs')->restrictOnDelete();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['barang_id', 'tanggal_perubahan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_kondisis');
    }
};
