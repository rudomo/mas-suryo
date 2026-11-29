<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('kategori_barangs', function (Blueprint $table) {
            $table->string('icon', 30)->nullable()->after('nama'); // key from resources/js/lib/categoryIcons.ts
        });

        // Keep today's look: map the names the old CategoryIcon matched to icon keys.
        $map = [
            'router' => 'router',
            'switch' => 'switch',
            'access point' => 'access-point',
            'modem / ont' => 'modem',
            'server' => 'server',
            'ups' => 'ups',
            'kabel & fiber' => 'cable',
            'konektor & adapter' => 'connector',
            'aksesoris rack' => 'rack',
            'kelistrikan' => 'electrical',
            'alat kerja & atk' => 'tools',
        ];

        foreach ($map as $nama => $icon) {
            DB::table('kategori_barangs')
                ->whereRaw('LOWER(nama) = ?', [$nama])
                ->update(['icon' => $icon]);
        }
    }

    public function down(): void
    {
        Schema::table('kategori_barangs', function (Blueprint $table) {
            $table->dropColumn('icon');
        });
    }
};
