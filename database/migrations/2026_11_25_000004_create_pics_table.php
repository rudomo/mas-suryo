<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('perangkat_daerah_id')->constrained()->restrictOnDelete();
            $table->string('nama', 150);
            $table->string('nip', 30)->nullable();
            $table->string('telp', 20)->nullable();
            $table->string('jabatan', 150)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pics');
    }
};
