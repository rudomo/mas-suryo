<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('pics', function (Blueprint $table) {
            $table->string('nama', 150)->nullable()->change();
        });
    }

    public function down(): void
    {
        // Fails if any PIC still has no nama.
        Schema::table('pics', function (Blueprint $table) {
            $table->string('nama', 150)->nullable(false)->change();
        });
    }
};
