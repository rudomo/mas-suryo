<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('bast_file_logs', function (Blueprint $table) {
            $table->id();
            // Hanya BAST yang sudah selesai yang menulis log, dan BAST itu tidak bisa dihapus,
            // jadi foreign key aman.
            $table->foreignId('bast_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->text('alasan');
            // Berkas lama yang diganti; tetap ada di storage privat.
            $table->string('file_path', 500);
            $table->string('file_nama', 255)->nullable();
            $table->string('file_mime', 100)->nullable();
            $table->unsignedInteger('file_ukuran')->nullable(); // byte
            $table->timestamps();

            $table->index('bast_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bast_file_logs');
    }
};
