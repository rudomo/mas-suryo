<?php

namespace Database\Seeders;

use App\Models\KodeFormat;
use Illuminate\Database\Seeder;

class KodeFormatKehilanganSeeder extends Seeder
{
    /**
     * Creates the nomor surat kehilangan format only when it does not exist yet (safe to run again).
     * No counter is used: the number part is typed by hand (part of basts.nomor_bast).
     * aktif stays NULL: the active flag belongs to the label format only.
     */
    public function run(): void
    {
        KodeFormat::query()->firstOrCreate(
            ['nama' => KodeFormat::NAMA_KEHILANGAN],
            [
                'pola' => '{t:000.1.7.3}{t:KH}{n}{s}{Y}',
                'pemisah' => '/',
                'nomor_awal' => 1,
                'tahun' => null,
                'aktif' => null,
            ],
        );
    }
}
