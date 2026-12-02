<?php

namespace Database\Seeders;

use App\Models\PerangkatDaerah;
use Illuminate\Database\Seeder;

class PerangkatDaerahSeeder extends Seeder
{
    /**
     * Source: database/seeders/data/perangkat_daerah.csv (header: nama,alamat).
     * Safe to run again: names are matched case-insensitively, existing rows are never
     * overwritten (an empty alamat is only filled in), and deleted rows stay deleted.
     */
    public function run(): void
    {
        $path = database_path('seeders/data/perangkat_daerah.csv');

        if (! is_file($path)) {
            $this->command?->error("File tidak ditemukan: {$path}");

            return;
        }

        $handle = fopen($path, 'r');
        $first = (string) fgets($handle);
        $delimiter = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        rewind($handle);

        $header = array_map(
            fn ($h) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $h))),
            (array) fgetcsv($handle, 0, $delimiter),
        );

        $created = $filled = $skipped = 0;

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            if (count($row) !== count($header)) {
                continue;
            }

            $data = array_combine($header, $row);
            $nama = trim(preg_replace('/\s+/', ' ', (string) ($data['nama'] ?? '')));
            $alamat = trim((string) ($data['alamat'] ?? ''));

            if ($nama === '') {
                continue;
            }

            $existing = PerangkatDaerah::withTrashed()
                ->whereRaw('UPPER(nama) = ?', [mb_strtoupper($nama)])
                ->first();

            if (! $existing) {
                PerangkatDaerah::create(['nama' => $nama, 'alamat' => $alamat ?: null]);
                $created++;
            } elseif (! $existing->trashed() && $existing->alamat === null && $alamat !== '') {
                $existing->update(['alamat' => $alamat]);
                $filled++;
            } else {
                $skipped++;
            }
        }

        fclose($handle);

        $this->command?->info("Perangkat daerah: {$created} baru, {$filled} alamat dilengkapi, {$skipped} dilewati.");
    }
}
