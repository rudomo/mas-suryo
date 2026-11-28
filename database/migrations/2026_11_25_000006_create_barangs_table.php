<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barangs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kategori_barang_id')->constrained()->restrictOnDelete();
            $table->string('nama', 200);
            $table->string('serial', 100)->nullable()->unique();
            $table->string('kode', 50)->unique(); // kode BMD
            $table->unsignedSmallInteger('tahun')->nullable();
            $table->text('catatan')->nullable();
            $table->string('lokasi', 150)->nullable(); // lokasi simpan selama di gudang
            $table->foreignId('kondisi_id')->constrained('kondisis')->restrictOnDelete();
            // NULL = masih di gudang utama
            $table->foreignId('perangkat_daerah_id')->nullable()->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('tahun');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barangs');
    }
};
