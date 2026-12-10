<?php

namespace App\Services\Distribusi;

use App\Enums\TipeBast;
use App\Models\Bast;
use App\Models\KodeFormat;
use App\Models\PerangkatDaerah;
use Illuminate\Support\Carbon;

/**
 * Nomor surat kehilangan. Nomor asli diketik orang apa adanya (Perangkat Daerah dapat mengubah
 * formatnya di surat yang sebenarnya), jadi aplikasi tidak menyusun atau memeriksa bentuknya;
 * hanya panjang dan keunikannya.
 *
 * Selama nomor asli belum diketik, basts.nomor_bast berisi nomor sementara berformat asli dengan
 * urutan "S-00001" (nomor_sementara = true), mis. 000.1.7.3/KH/S-00001/405.10/2026. Urutan S
 * bertambah satu untuk setiap surat belum bernomor; tahunnya mengikuti tanggal surat.
 * Nomor sementara tidak pernah ditampilkan ("Belum bernomor").
 */
class NomorSuratKehilangan
{
    /** Penanda urutan pada nomor sementara. */
    public const AWALAN_SEMENTARA = 'S-';

    /** Jumlah digit urutan sementara (S-00001). */
    public const PANJANG_URUT_SEMENTARA = 5;

    /** Sama dengan panjang kolom basts.nomor_bast. */
    public const MAKS_PANJANG = 100;

    /**
     * Nomor yang diketik: dirapikan (trim). Kosong = null (belum bernomor).
     *
     * @throws DistribusiException
     */
    public function bersihkan(mixed $nilai): ?string
    {
        $teks = trim((string) $nilai);

        if ($teks === '') {
            return null;
        }

        if (mb_strlen($teks) > self::MAKS_PANJANG) {
            throw new DistribusiException('Nomor surat maksimal '.self::MAKS_PANJANG.' karakter.');
        }

        return $teks;
    }

    /**
     * Nomor sementara dalam format asli, mis. 000.1.7.3/KH/S-00001/405.10/2026. Tanpa $urut, urutan
     * berikutnya dipakai (panggil di dalam transaksi). Dengan $urut, urutan itu dipertahankan
     * (dipakai saat hanya tahunnya yang berganti).
     *
     * @throws DistribusiException
     */
    public function sementara(PerangkatDaerah $pd, Carbon|string $tanggal, ?int $urut = null): string
    {
        if (blank($pd->kode_surat)) {
            throw new DistribusiException("Kode surat {$pd->nama} belum diisi. Isi dulu di Data Perangkat Daerah.");
        }

        $bagian = $this->bagian($pd->kode_surat);

        if ($bagian === null) {
            throw new DistribusiException('Format nomor surat kehilangan belum tersedia (jalankan KodeFormatKehilanganSeeder).');
        }

        $urut ??= $this->urutSementaraBerikutnya();
        $tahun = Carbon::parse($tanggal)->format('Y');

        return $bagian['awalan']
            .self::AWALAN_SEMENTARA
            .str_pad((string) $urut, self::PANJANG_URUT_SEMENTARA, '0', STR_PAD_LEFT)
            .str_replace('{tahun}', $tahun, $bagian['akhiran']);
    }

    /**
     * Urutan S dari sebuah nomor sementara; null bila bukan nomor sementara berformat ini (mis.
     * nomor sementara lama "KH-SEMENTARA-...").
     */
    public function urutSementara(?string $nomor): ?int
    {
        if ($nomor !== null && preg_match('/(?<![A-Za-z0-9])S-(\d+)/', $nomor, $cocok) === 1) {
            return (int) $cocok[1];
        }

        return null;
    }

    /**
     * Urutan S tertinggi yang sedang dipakai surat belum bernomor, ditambah satu. Baris format
     * dikunci supaya dua surat yang dibuat bersamaan tidak mendapat urutan yang sama. Harus
     * dipanggil di dalam transaksi.
     */
    private function urutSementaraBerikutnya(): int
    {
        KodeFormat::query()->where('nama', KodeFormat::NAMA_KEHILANGAN)->lockForUpdate()->first();

        $tertinggi = Bast::query()
            ->where('tipe', TipeBast::Kehilangan->value)
            ->where('nomor_sementara', true)
            ->pluck('nomor_bast')
            ->map(fn (string $nomor): int => $this->urutSementara($nomor) ?? 0)
            ->max();

        return ((int) $tertinggi) + 1;
    }

    /**
     * Bagian nomor di kiri dan kanan urutan, untuk petunjuk di kolom isian. Tahun surat diganti
     * penanda "{tahun}". Null bila formatnya belum ada.
     *
     * @return array{awalan: string, akhiran: string}|null
     */
    public function bagian(?string $kodeSurat): ?array
    {
        $format = KodeFormat::query()->where('nama', KodeFormat::NAMA_KEHILANGAN)->first();

        if (! $format) {
            return null;
        }

        $urut = 987654321;
        $nomor = $format->render($urut, Carbon::create(9999, 1, 1), (string) $kodeSurat);
        $posisi = strpos($nomor, (string) $urut);

        if ($posisi === false) {
            return null;
        }

        return [
            'awalan' => substr($nomor, 0, $posisi),
            'akhiran' => str_replace('9999', '{tahun}', substr($nomor, $posisi + strlen((string) $urut))),
        ];
    }

    /**
     * Nomor tidak boleh sama dengan nomor BAST/surat lain (kolom nomor_bast unik).
     *
     * @throws DistribusiException
     */
    public function pastikanBelumDipakai(string $nomor, ?int $kecualiBastId = null): void
    {
        $dipakai = Bast::query()
            ->where('nomor_bast', $nomor)
            ->when($kecualiBastId !== null, fn ($query) => $query->whereKeyNot($kecualiBastId))
            ->exists();

        if ($dipakai) {
            throw new DistribusiException("Nomor surat {$nomor} sudah dipakai.");
        }
    }
}
