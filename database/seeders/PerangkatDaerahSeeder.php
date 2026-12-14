<?php

namespace Database\Seeders;

use App\Models\PerangkatDaerah;
use Illuminate\Database\Seeder;

class PerangkatDaerahSeeder extends Seeder
{
    /** Same rule as PerangkatDaerahRequest: digit groups separated by single dots, max 30. */
    private const POLA_KODE_SURAT = '/^\d+(\.\d+)*$/';

    /** Same rule as PerangkatDaerahRequest: digits, spaces and + - ( ) . only, max 30. */
    private const POLA_TELEPON = '/^[0-9+\-().\s]+$/';

    /**
     * Source: database/seeders/data/perangkat_daerah.csv
     * (header: nama;alamat;kode_perangkat_daerah;kode_surat;website;email;telepon, delimiter ; or ,
     * is detected from the first line; only nama is required, the other columns may be missing).
     *
     * Safe to run again: names are matched case-insensitively and deleted rows stay deleted.
     * - alamat, kode_perangkat_daerah and kode_surat are only COMPLETED: an existing value is never
     *   overwritten, an empty one is filled in from the file.
     * - website, email and telepon are OVERWRITTEN: the file is the source of truth. An empty cell
     *   in the file never blanks a value that is already in the database.
     * A kode_perangkat_daerah that another PD already uses (the column is unique), a kode_surat that
     * is not made of numbers and dots, and an invalid email or telepon are skipped and counted at the end.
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

        $created = $filled = $skipped = $kodeBentrok = $suratTidakValid = $kontakTidakValid = 0;

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            if (count($row) !== count($header)) {
                continue;
            }

            $data = array_combine($header, $row);
            $nama = trim(preg_replace('/\s+/', ' ', (string) ($data['nama'] ?? '')));
            $alamat = trim((string) ($data['alamat'] ?? ''));
            $kode = trim((string) ($data['kode_perangkat_daerah'] ?? ''));
            $kodeSurat = trim((string) ($data['kode_surat'] ?? ''));
            $website = trim((string) ($data['website'] ?? ''));
            $email = trim((string) ($data['email'] ?? ''));
            $telepon = trim((string) ($data['telepon'] ?? ''));

            if ($nama === '') {
                continue;
            }

            if ($kodeSurat !== '' && (strlen($kodeSurat) > 30 || ! preg_match(self::POLA_KODE_SURAT, $kodeSurat))) {
                $suratTidakValid++;
                $kodeSurat = '';
            }

            if ($website !== '' && strlen($website) > 255) {
                $kontakTidakValid++;
                $website = '';
            }

            if ($email !== '' && (strlen($email) > 255 || ! filter_var($email, FILTER_VALIDATE_EMAIL))) {
                $kontakTidakValid++;
                $email = '';
            }

            if ($telepon !== '' && (strlen($telepon) > 30 || ! preg_match(self::POLA_TELEPON, $telepon))) {
                $kontakTidakValid++;
                $telepon = '';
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
                    'website' => $website ?: null,
                    'email' => $email ?: null,
                    'telepon' => $telepon ?: null,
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

            // Contact data is overwritten from the file, but only when the cell has a value.
            foreach (['website' => $website, 'email' => $email, 'telepon' => $telepon] as $field => $value) {
                if ($value !== '' && $existing->{$field} !== $value) {
                    $fill[$field] = $value;
                }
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
            "Perangkat daerah: {$created} baru, {$filled} dilengkapi/diperbarui, {$skipped} dilewati, "
            ."{$kodeBentrok} kode perangkat daerah bentrok/terlalu panjang, {$suratTidakValid} kode surat tidak valid, "
            ."{$kontakTidakValid} website/email/telepon tidak valid.",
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
