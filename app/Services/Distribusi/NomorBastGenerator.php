<?php

namespace App\Services\Distribusi;

use App\Models\Bast;
use App\Models\KodeFormat;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class NomorBastGenerator
{
    /** Batas nomor yang dilewati saat bentrok dengan nomor yang sudah ada di basts. */
    private const MAKS_LONCATAN = 1000;

    /**
     * Menerbitkan nomor BAST berikutnya dan memajukan penghitungnya (nomor_awal).
     *
     * Panggil di dalam transaksi pembuatan BAST: kunci baris format tertahan sampai
     * transaksi terluar selesai, dan jika transaksi itu gagal, penghitung ikut kembali.
     * Nomor dari draft yang kemudian dihapus tidak dipakai lagi.
     *
     * @throws DistribusiException
     */
    public function terbitkan(?CarbonInterface $sekarang = null): string
    {
        $sekarang ??= now();

        return DB::transaction(function () use ($sekarang): string {
            $format = KodeFormat::query()
                ->where('nama', KodeFormat::NAMA_BAST)
                ->lockForUpdate()
                ->first();

            if (! $format) {
                throw new DistribusiException('Format nomor BAST belum tersedia. Jalankan KodeFormatBastSeeder.');
            }

            $tahun = (int) $sekarang->format('Y');

            if ($format->tahun !== null && $tahun < $format->tahun) {
                throw new DistribusiException(
                    "Tahun sekarang ({$tahun}) lebih kecil dari tahun penghitung nomor BAST ({$format->tahun}). Periksa tanggal server."
                );
            }

            // Tahun kosong (pemakaian pertama): pakai nomor_awal apa adanya.
            // Tahun baru: mulai lagi dari 1.
            $nomor = $format->tahun !== null && $tahun > $format->tahun ? 1 : $format->nomor_awal;

            $nomorBast = $format->render($nomor, $sekarang);
            $loncat = 0;

            while (Bast::query()->where('nomor_bast', $nomorBast)->exists()) {
                if (++$loncat > self::MAKS_LONCATAN) {
                    throw new DistribusiException('Tidak menemukan nomor BAST yang kosong. Periksa format nomor BAST.');
                }

                $nomor++;
                $nomorBast = $format->render($nomor, $sekarang);
            }

            $format->update(['tahun' => $tahun, 'nomor_awal' => $nomor + 1]);

            return $nomorBast;
        });
    }
}
