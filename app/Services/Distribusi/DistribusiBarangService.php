<?php

namespace App\Services\Distribusi;

// use App\Enums\StatusBast;
use App\Models\Barang;
use App\Models\BarangHilang;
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
     * Mengubah perangkat terpasang: lokasi instalasi, koordinat, dan catatan. Kondisi tidak
     * diubah di sini; pakai ubahKondisi().
     *
     * Catatan baru wajib setiap kali dan menggantikan yang lama; yang lama tersimpan di log.
     * Boleh di semua status BAST, termasuk selesai (baris BAST tidak disentuh).
     *
     * @param  array<string, mixed>  $data  lokasi_penempatan, long_lat ("lng,lat"), catatan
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

            $barang = Barang::withTrashed()->findOrFail($stay->barang_id);

            if (BarangHilang::query()->where('barang_id', $barang->id)->where('aktif', 1)->exists()) {
                throw new DistribusiException('Perangkat ini dilaporkan hilang, datanya tidak dapat diubah. Gunakan "Ditemukan" bila perangkat sudah ditemukan.');
            }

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
     * Mengubah kondisi perangkat terpasang. Boleh kapan saja selama perangkat masih terpasang,
     * di semua status BAST: perangkat bisa rusak jauh setelah serah terima, dan kondisi saat
     * serah terima tetap tercatat di baris distribusi (kondisi_serah_id), tidak berubah.
     *
     * Setiap perubahan ditulis ke riwayat_kondisis (siapa, kapan, sebelum, sesudah, catatan)
     * tanpa tautan ke baris distribusi, supaya perangkat tetap bisa dihapus dari BAST draft
     * sesudahnya. Log inilah satu-satunya jejak kondisi; tidak diulang di perubahan_perangkats.
     * Hilang tidak bisa dipilih di sini (alur perangkat hilang menyusul).
     *
     * Pada BAST draft atau terunggah, berkas yang sudah diunggah dihapus (kondisi menentukan
     * boleh tidaknya BAST diselesaikan, jadi berkasnya tidak lagi dianggap cocok).
     *
     * @throws DistribusiException
     */
    public function ubahKondisi(DistribusiBarang $stay, User $oleh, int $kondisiId, ?string $catatan): DistribusiBarang
    {
        return DB::transaction(function () use ($stay, $oleh, $kondisiId, $catatan): DistribusiBarang {
            $bast = Bast::query()->lockForUpdate()->findOrFail($stay->bast_serah_id);
            $stay = DistribusiBarang::query()->lockForUpdate()->find($stay->id);

            if ($stay->bast_tarik_id !== null) {
                throw new DistribusiException('Perangkat ini ada di BAST penarikan yang belum selesai, kondisinya tidak dapat diubah. Keluarkan dulu dari BAST penarikan.');
            }

            $barang = Barang::withTrashed()->lockForUpdate()->findOrFail($stay->barang_id);
            if (BarangHilang::query()->where('barang_id', $barang->id)->where('aktif', 1)->exists()) {
                throw new DistribusiException('Perangkat ini dilaporkan hilang. Gunakan "Ditemukan" untuk mengubah statusnya.');
            }
            $catatan = $this->bersihkan($catatan);

            if ($catatan === null) {
                throw new DistribusiException('Catatan perubahan kondisi wajib diisi.');
            }

            $baru = Kondisi::query()->find($kondisiId);

            if (! $baru || $baru->kondisi === Kondisi::HILANG) {
                throw new DistribusiException('Kondisi tidak valid.');
            }

            if ((int) $baru->id === (int) $barang->kondisi_id) {
                throw new DistribusiException('Kondisi perangkat sudah '.$baru->kondisi.'. Pilih kondisi yang berbeda.');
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

            if (! $bast->sudahSelesai()) {
                $this->berkas->hapusBerkasDraft($bast);
            }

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
