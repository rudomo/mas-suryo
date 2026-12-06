<?php

namespace App\Services\Distribusi;

use App\Enums\StatusBast;
use App\Models\Barang;
use App\Models\Bast;
use App\Models\DistribusiBarang;
use App\Models\Kondisi;
use App\Models\PerubahanPerangkat;
use App\Models\RiwayatKondisi;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DistribusiBarangService
{
    public function __construct(private readonly BastFileService $berkas)
    {
    }
    /**
     * Mengubah perangkat terpasang: lokasi instalasi, koordinat, kondisi, dan catatan.
     *
     * Catatan baru wajib setiap kali dan menggantikan yang lama; yang lama tersimpan di log.
     * Kondisi hanya boleh diubah selama BAST belum ditutup. Perubahan kondisi dicatat di
     * riwayat_kondisis tanpa tautan ke baris distribusi, supaya perangkat tetap bisa dihapus
     * dari BAST draft sesudahnya. Hilang tidak bisa dipilih di sini.
     *
     * @param  array<string, mixed>  $data  lokasi_penempatan, long_lat ("lng,lat"), catatan, kondisi_id
     *
     * @throws DistribusiException
     */
    public function ubah(DistribusiBarang $stay, User $oleh, array $data): DistribusiBarang
    {
        return DB::transaction(function () use ($stay, $oleh, $data): DistribusiBarang {
            // Same lock order as BastDraftService: BAST first, then its rows.
            $bast = Bast::query()->lockForUpdate()->findOrFail($stay->bast_serah_id);
            $stay = DistribusiBarang::query()->lockForUpdate()->find($stay->id);

            if (! $stay || ! $stay->isAktif()) {
                throw new DistribusiException('Perangkat ini tidak lagi terpasang.');
            }

            $barang = Barang::withTrashed()->lockForUpdate()->findOrFail($stay->barang_id);

            $catatan = $this->bersihkan($data['catatan'] ?? null);

            if ($catatan === null) {
                throw new DistribusiException('Catatan perubahan wajib diisi.');
            }

            $sebelum = $this->salinan($stay);
            $nilai = ['catatan' => $catatan];

            if (array_key_exists('lokasi_penempatan', $data)) {
                $lokasi = $this->bersihkan($data['lokasi_penempatan']);

                if ($lokasi === null) {
                    throw new DistribusiException('Lokasi instalasi wajib diisi.');
                }

                $nilai['lokasi_penempatan'] = Str::limit($lokasi, 200, '');
            }

            if (array_key_exists('long_lat', $data)) {
                $nilai['long_lat'] = $this->bersihkan($data['long_lat']);
            }

            $stay->update($nilai);

            if (isset($data['kondisi_id']) && (int) $data['kondisi_id'] !== (int) $barang->kondisi_id) {
                if ($bast->status() === StatusBast::Selesai) {
                    throw new DistribusiException('Kondisi tidak dapat diubah karena BAST sudah selesai.');
                }

                $baru = Kondisi::query()->find($data['kondisi_id']);

                if (! $baru || $baru->kondisi === Kondisi::HILANG) {
                    throw new DistribusiException('Kondisi tidak valid.');
                }

                $lama = $barang->kondisi_id;
                $barang->update(['kondisi_id' => $baru->id]);

                RiwayatKondisi::create([
                    'barang_id' => $barang->id,
                    'perangkat_daerah_id' => $stay->perangkat_daerah_id,
                    'user_id' => $oleh->id,
                    'kondisi_sebelum_id' => $lama,
                    'kondisi_sesudah_id' => $baru->id,
                    'tanggal_perubahan' => now(),
                    'distribusi_barang_id' => null,
                    'catatan' => $catatan,
                ]);
                // Kondisi menentukan boleh tidaknya BAST diselesaikan, jadi berkas yang sudah
                // diunggah tidak lagi dianggap cocok dan dihapus.
                $this->berkas->hapusBerkasDraft($bast);
            }

            PerubahanPerangkat::create([
                'jenis' => PerubahanPerangkat::UBAH,
                'barang_id' => $barang->id,
                'perangkat_daerah_id' => $stay->perangkat_daerah_id,
                'user_id' => $oleh->id,
                'bast_id' => $bast->id,
                'nomor_bast' => $bast->nomor_bast,
                'distribusi_barang_id' => $stay->id,
                'sebelum' => $sebelum,
                'sesudah' => $this->salinan($stay),
                'catatan' => $catatan,
            ]);

            return $stay;
        });
    }

    /**
     * @return array{lokasi_penempatan: ?string, long_lat: ?string, catatan: ?string}
     */
    private function salinan(DistribusiBarang $stay): array
    {
        return [
            'lokasi_penempatan' => $stay->lokasi_penempatan,
            'long_lat' => $stay->long_lat,
            'catatan' => $stay->catatan,
        ];
    }

    private function bersihkan(mixed $nilai): ?string
    {
        $teks = trim((string) $nilai);

        return $teks === '' ? null : $teks;
    }
}
