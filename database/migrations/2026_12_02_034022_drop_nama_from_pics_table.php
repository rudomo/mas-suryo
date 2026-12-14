<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('pics', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });

        Schema::table('pics', function (Blueprint $table) {
            $table->dropColumn('nama');
            // The name now lives on users, so a user who is a PIC must not be deletable.
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pics', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });

        Schema::table('pics', function (Blueprint $table) {
            $table->string('nama', 150)->nullable()->after('user_id');
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
    }
};
