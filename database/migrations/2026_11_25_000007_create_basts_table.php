<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('basts', function (Blueprint $table) {
            $table->id();
            $table->string('tipe', 20); // penyerahan | penarikan (App\Enums\TipeBast)
            $table->string('nomor_bast', 100)->unique();
            $table->foreignId('perangkat_daerah_id')->constrained()->restrictOnDelete();
            $table->foreignId('pic_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->date('tanggal');
            $table->string('tempat', 200)->nullable();
            $table->string('file_path', 255)->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['perangkat_daerah_id', 'tanggal']);
            $table->index('tipe');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('basts');
    }
};
