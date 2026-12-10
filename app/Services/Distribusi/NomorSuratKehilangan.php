<?php

namespace App\Services\Distribusi;

use App\Models\Bast;
use App\Models\KodeFormat;
use App\Models\PerangkatDaerah;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Nomor surat kehilangan. Aplikasi tidak menghitung nomor urutnya: orang mengetiknya sesuai
 * surat yang dibuat Perangkat Daerah. Aplikasi hanya menyusun nomor lengkap dari format
 * (kode_formats "Kode Format Kehilangan"), nomor urut yang diketik, kode_surat PD dan tahun surat.
 * Selama nomor urut belum diisi, basts.nomor_bast berisi penanda sementara (nomor_sementara = true).
 */
class NomorSuratKehilangan
{
    public const AWALAN_SEMENTARA = 'KH-SEMENTARA-';

    public const MAKS_URUT = 99999;

    /** Penanda unik pengisi basts.nomor_bast selama nomor sebenarnya belum diketik. */
    public function sementara(): string
    {
        return self::AWALAN_SEMENTARA.Str::upper(Str::random(12));
    }

    /**
     * Nomor urut yang diketik: kosong = null (belum bernomor), selain itu harus angka.
     * Batas 1..MAKS_URUT diperiksa di susun().
     *
     * @throws DistribusiException
     */
    public function urut(mixed $nilai): ?int
    {
        $teks = trim((string) $nilai);

        if ($teks === '') {
            return null;
        }

        if (! ctype_digit($teks)) {
            throw new DistribusiException('Nomor urut surat harus berupa angka.');
        }

        return (int) $teks;
    }

    /**
     * Nomor lengkap, mis. 000.1.7.3/KH/12/408.52/2026.
     *
     * @throws DistribusiException
     */
    public function susun(PerangkatDaerah $pd, int $urut, Carbon|string $tanggal): string
    {
        if ($urut < 1 || $urut > self::MAKS_URUT) {
            throw new DistribusiException('Nomor urut surat harus antara 1 dan '.self::MAKS_URUT.'.');
        }

        if (blank($pd->kode_surat)) {
            throw new DistribusiException("Kode surat {$pd->nama} belum diisi. Isi dulu di Data Perangkat Daerah.");
        }

        $format = KodeFormat::query()->where('nama', KodeFormat::NAMA_KEHILANGAN)->first();

        if (! $format) {
            throw new DistribusiException('Format nomor surat kehilangan belum tersedia (jalankan KodeFormatKehilanganSeeder).');
        }

        return $format->render($urut, Carbon::parse($tanggal), $pd->kode_surat);
    }
    /**
     * Bagian nomor di kiri dan kanan nomor urut, untuk petunjuk di kolom isian. Tahun surat diganti
     * penanda "{tahun}" (tahun mengikuti tanggal surat yang bisa diubah di dialog). Null bila
     * formatnya belum ada.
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
