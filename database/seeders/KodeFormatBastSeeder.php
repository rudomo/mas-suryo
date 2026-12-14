<?php

namespace Database\Seeders;

use App\Models\KodeFormat;
use Illuminate\Database\Seeder;

class KodeFormatBastSeeder extends Seeder
{
    /**
     * Creates the BAST number format only when it does not exist yet (safe to run again).
     * aktif stays NULL: the active flag belongs to the label format only.
     */
    public function run(): void
    {
        KodeFormat::query()->firstOrCreate(
            ['nama' => KodeFormat::NAMA_BAST],
            [
                'pola' => '{t:000.4.6.2}{t:KH}{n}{t:aptika}{t:405.18}{Y}',
                'pemisah' => '/',
                'nomor_awal' => 1,
                'tahun' => null,
                'aktif' => null,
            ],
        );
    }
}
