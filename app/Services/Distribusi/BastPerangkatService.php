<?php

namespace App\Services\Distribusi;

use App\Enums\TipeBast;
use App\Models\Barang;
use App\Models\Bast;
use App\Models\DistribusiBarang;
use App\Models\Kondisi;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Perangkat pada satu BAST yang sudah ada, dari halaman detail BAST: menambah satu perangkat
 * (BAST draft atau terunggah) dan mengeluarkannya lagi. Aturan keadaan data dipakai ulang dari
 * PenyerahanService::pasang() dan PenarikanService::tarik(); berkas yang sudah diunggah dihapus
 * karena daftar perangkatnya berubah. Surat kehilangan (satu surat = satu perangkat) ditolak.
 */
class BastPerangkatService
{
    public function __construct(
        private readonly PenyerahanService $penyerahan,
        private readonly PenarikanService $penarikan,
        private readonly BastDraftService $draft,
        private readonly BastFileService $berkas,
    ) {
    }

    /**
     * Menambahkan satu perangkat ke BAST ini. Satu transaksi.
     *
     * Penyerahan: $data = barang_id, lokasi_penempatan, long_lat (perangkat daerah, tanggal, PIC dan
     * Pihak Kesatu ikut BAST-nya). Penarikan: $data = stay_id.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws DistribusiException
     */
    public function tambah(User $petugas, Bast $bast, array $data): Bast
    {
        return DB::transaction(function () use ($petugas, $bast, $data): Bast {
            $segar = $this->periksaBisaDiubah($bast);

            $hasil = match ($segar->tipe) {
                TipeBast::Penyerahan => $this->penyerahan->pasang($petugas, [
                    'barang_id' => $data['barang_id'] ?? null,
                    'perangkat_daerah_id' => $segar->perangkat_daerah_id,
                    'bast_id' => $segar->id,
                    'lokasi_penempatan' => $data['lokasi_penempatan'] ?? null,
                    'long_lat' => $data['long_lat'] ?? null,
                ], true),
                TipeBast::Penarikan => $this->penarikan->tarik($petugas, [
                    'stay_id' => $data['stay_id'] ?? null,
                    'bast_id' => $segar->id,
                ], true),
            };

            // Daftar perangkat berubah, jadi berkas yang sudah diunggah tidak lagi cocok.
            $this->berkas->hapusBerkasDraft($hasil);

            return $hasil;
        });
    }

    /**
     * Mengeluarkan satu perangkat dari BAST ini (alasan wajib). Penyerahan: perangkatnya kembali ke
     * gudang. Penarikan: tetap terpasang. Berkas yang sudah diunggah dihapus; perangkat terakhir
     * ikut menghapus BASTnya (lihat BastDraftService).
     *
     * @throws DistribusiException
     */
    public function hapus(User $oleh, Bast $bast, DistribusiBarang $stay, string $alasan): void
    {
        $this->periksaBisaDiubah($bast);

        // Read the stay again: the one passed in may be older than what is in the database.
        $stay = DistribusiBarang::query()->find($stay->id);

        if (! $stay) {
            throw new DistribusiException('Perangkat tidak ditemukan.');
        }

        if ($bast->tipe === TipeBast::Penyerahan) {
            if ((int) $stay->bast_serah_id !== (int) $bast->id) {
                throw new DistribusiException('Perangkat ini bukan bagian dari BAST ini.');
            }

            $this->draft->hapusItem($stay, $oleh, $alasan);

            return;
        }

        if ((int) $stay->bast_tarik_id !== (int) $bast->id) {
            throw new DistribusiException('Perangkat ini bukan bagian dari BAST ini.');
        }

        $this->draft->hapusItemKembali($stay, $oleh, $alasan);
    }

    /**
     * Pilihan perangkat untuk dialog "Tambah Perangkat" (JSON).
     *
     * Penyerahan: perangkat di gudang berkondisi Baik. Penarikan: perangkat yang sedang terpasang di
     * perangkat daerah BAST ini dengan BAST penyerahan selesai, tidak hilang, belum masuk BAST
     * penarikan, kondisi bukan Hilang, dan tanggal serahnya tidak setelah tanggal BAST ini.
     *
     * @return array<string, mixed>
     *
     * @throws DistribusiException
     */
    public function pilihan(Bast $bast): array
    {
        $this->periksaBisaDiubah($bast);

        $info = [
            'bast_id' => $bast->id,
            'tipe' => $bast->tipe->value,
            'nomor_bast' => $bast->nomor_bast,
            'perangkat_daerah_nama' => $bast->perangkat_daerah_nama,
            'ada_berkas' => $bast->file_path !== null,
        ];

        if ($bast->tipe === TipeBast::Penyerahan) {
            return $info + [
                'barangs' => Barang::query()
                    ->diGudang()
                    ->whereHas('kondisi', fn ($k) => $k->where('kondisi', Kondisi::BAIK))
                    ->whereDoesntHave('distribusiAktif')
                    ->with('kategoriBarang:id,nama')
                    ->orderBy('nama')
                    ->orderBy('id')
                    ->get(['id', 'kategori_barang_id', 'nama', 'serial', 'kode'])
                    ->map(fn (Barang $b) => [
                        'id' => $b->id,
                        'nama' => $b->nama,
                        'serial' => $b->serial,
                        'kode' => $b->kode,
                        'kategori_nama' => $b->kategoriBarang->nama,
                    ])
                    ->values(),
            ];
        }

        return $info + [
            'stays' => DistribusiBarang::query()
                ->aktif()
                ->where('perangkat_daerah_id', $bast->perangkat_daerah_id)
                ->whereNull('bast_tarik_id')
                ->whereDate('tanggal_serah', '<=', $bast->tanggal->toDateString())
                ->whereHas('bastSerah', fn ($b) => $b->whereNotNull('closed_at'))
                ->whereHas('barang', fn ($b) => $b
                    ->whereDoesntHave('hilangAktif')
                    ->whereHas('kondisi', fn ($k) => $k->where('kondisi', '!=', Kondisi::HILANG)))
                ->with(['barang.kategoriBarang:id,nama'])
                ->orderBy('id')
                ->get()
                ->map(fn (DistribusiBarang $s) => [
                    'stay_id' => $s->id,
                    'nama' => $s->barang->nama,
                    'serial' => $s->barang->serial,
                    'kode' => $s->barang->kode,
                    'kategori_nama' => $s->barang->kategoriBarang->nama,
                    'lokasi_penempatan' => $s->lokasi_penempatan,
                ])
                ->values(),
        ];
    }

    /**
     * Penyerahan dan penarikan yang belum selesai boleh diubah daftar perangkatnya; surat kehilangan
     * tidak. Membaca ulang BAST-nya supaya statusnya yang terbaru.
     *
     * @throws DistribusiException
     */
    private function periksaBisaDiubah(Bast $bast): Bast
    {
        $segar = Bast::query()->find($bast->id);

        if (! $segar) {
            throw new DistribusiException('BAST tidak ditemukan.');
        }

        if ($segar->tipe === TipeBast::Kehilangan) {
            throw new DistribusiException('Satu surat kehilangan hanya untuk satu perangkat. Hapus suratnya bila perangkatnya salah.');
        }

        if ($segar->sudahSelesai()) {
            throw new DistribusiException('BAST yang sudah selesai tidak dapat diubah.');
        }

        return $segar;
    }
}
