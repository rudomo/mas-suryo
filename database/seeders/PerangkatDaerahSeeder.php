<?php

namespace Database\Seeders;

use App\Models\PerangkatDaerah;
use Illuminate\Database\Seeder;

class PerangkatDaerahSeeder extends Seeder
{
    /** Same rule as PerangkatDaerahRequest: digit groups separated by single dots, max 30. */
    private const POLA_KODE_SURAT = '/^\d+(\.\d+)*$/';

    /**
     * Source: database/seeders/data/perangkat_daerah.csv
     * (header: nama,alamat and, optional, kode_perangkat_daerah,kode_surat).
     *
     * Safe to run again: names are matched case-insensitively, deleted rows stay deleted and
     * existing values are never overwritten. A row that already exists is only COMPLETED: an empty
     * alamat, kode_perangkat_daerah or kode_surat is filled in from the file. A kode_perangkat_daerah
     * that another PD already uses (the column is unique) and a kode_surat that is not made of
     * numbers and dots are skipped and counted at the end.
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

        $created = $filled = $skipped = $kodeBentrok = $suratTidakValid = 0;

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            if (count($row) !== count($header)) {
                continue;
            }

            $data = array_combine($header, $row);
            $nama = trim(preg_replace('/\s+/', ' ', (string) ($data['nama'] ?? '')));
            $alamat = trim((string) ($data['alamat'] ?? ''));
            $kode = trim((string) ($data['kode_perangkat_daerah'] ?? ''));
            $kodeSurat = trim((string) ($data['kode_surat'] ?? ''));

            if ($nama === '') {
                continue;
            }

            if ($kodeSurat !== '' && (strlen($kodeSurat) > 30 || ! preg_match(self::POLA_KODE_SURAT, $kodeSurat))) {
                $suratTidakValid++;
                $kodeSurat = '';
            }

            $existing = PerangkatDaerah::withTrashed()
                ->whereRaw('UPPER(nama) = ?', [mb_strtoupper($nama)])
                ->first();

            // The code is only usable when it fits and no other PD (deleted ones included) has it.
            if ($kode !== '' && (strlen($kode) > 30 || $this->kodeDipakai($kode, $existing?->id))) {
                $kodeBentrok++;
                $kode = '';
            }

            if (! $existing) {
                PerangkatDaerah::create([
                    'nama' => $nama,
                    'alamat' => $alamat ?: null,
                    'kode_perangkat_daerah' => $kode ?: null,
                    'kode_surat' => $kodeSurat ?: null,
                ]);
                $created++;

                continue;
            }

            if ($existing->trashed()) {
                $skipped++;

                continue;
            }

            $fill = [];

            if ($existing->alamat === null && $alamat !== '') {
                $fill['alamat'] = $alamat;
            }

            if (($existing->kode_perangkat_daerah ?? '') === '' && $kode !== '') {
                $fill['kode_perangkat_daerah'] = $kode;
            }

            if (($existing->kode_surat ?? '') === '' && $kodeSurat !== '') {
                $fill['kode_surat'] = $kodeSurat;
            }

            if ($fill !== []) {
                $existing->update($fill);
                $filled++;
            } else {
                $skipped++;
            }
        }

        fclose($handle);

        $this->command?->info(
            "Perangkat daerah: {$created} baru, {$filled} dilengkapi, {$skipped} dilewati, "
            ."{$kodeBentrok} kode perangkat daerah bentrok/terlalu panjang, {$suratTidakValid} kode surat tidak valid.",
        );
    }

    private function kodeDipakai(string $kode, ?int $kecualiId): bool
    {
        return PerangkatDaerah::withTrashed()
            ->where('kode_perangkat_daerah', $kode)
            ->when($kecualiId !== null, fn ($q) => $q->where('id', '!=', $kecualiId))
            ->exists();
    }
}
