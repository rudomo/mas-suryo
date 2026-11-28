<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kondisis', function (Blueprint $table) {
            $table->id();
            $table->string('kondisi', 50)->unique(); // Baik, Rusak, Rusak Total (seed it)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kondisis');
    }
};
