<?php

namespace Database\Seeders;

use App\Models\KodeFormat;
use Illuminate\Database\Seeder;

class KodeFormatSeeder extends Seeder
{
    /** Creates the default format only when none exists yet (safe to run again). */
    public function run(): void
    {
        if (KodeFormat::query()->where('nama', '!=', KodeFormat::NAMA_BAST)->exists()) {
            return;
        }

        $format = KodeFormat::create([
            'nama' => 'Format Kode Aset',
            'pola' => '{t:405.18}{n:5}{Y}',
            'nomor_awal' => 1,
        ]);

        $format->jadikanAktif();
    }
}
