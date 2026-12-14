<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('keycloak_id', 100)->nullable()->unique()->after('email');
            $table->string('password')->nullable()->change();
        });

        Schema::table('pics', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('perangkat_daerah_id')
                ->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pics', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['keycloak_id']);
            $table->dropColumn('keycloak_id');
            // Fails if any user has a null password.
            $table->string('password')->nullable(false)->change();
        });
    }
};
