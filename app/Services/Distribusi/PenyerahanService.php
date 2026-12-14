<?php

namespace App\Services\Distribusi;

use App\Enums\TipeBast;
use App\Models\Barang;
use App\Models\Bast;
use App\Models\DistribusiBarang;
use App\Models\Kondisi;
use App\Models\PerangkatDaerah;
use App\Models\Pic;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PenyerahanService
{
    public function __construct(private readonly NomorBastGenerator $nomorBast)
    {
    }

    /**
     * Memasang satu perangkat ke perangkat daerah: masuk ke BAST penyerahan draft yang dipilih
     * ($data['bast_id']) atau membuat BAST draft baru. Satu transaksi: jika ada yang gagal,
     * tidak ada yang tersimpan (termasuk nomor BAST).
     *
     * BAST baru: PIC = PIC aktif tertua perangkat daerah itu, tanggal = hari ini, tempat = nama PD.
     * BAST yang sudah ada: PIC, tanggal, dan Pihak Kesatu-nya tidak berubah; stay baru memakai
     * tanggal BAST itu. Hanya BAST berstatus Draft (belum ada berkas) yang boleh dimasuki.
     *
     * Kunci $data: barang_id, perangkat_daerah_id, bast_id (opsional), lokasi_penempatan, long_lat.
     * Format input divalidasi di Form Request; di sini hanya aturan keadaan data.
          * Hasil: BAST-nya (wasRecentlyCreated = true bila baru dibuat).
     *
     * $bolehTerunggah = true (dipakai BastPerangkatService dari halaman detail BAST) mengizinkan BAST
     * yang sudah ada berstatus Terunggah juga; berkasnya dihapus oleh pemanggil, bukan di sini.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws DistribusiException
     */
    public function pasang(User $petugas, array $data, bool $bolehTerunggah = false): Bast
    {
        return DB::transaction(function () use ($petugas, $data, $bolehTerunggah): Bast {
            $barangId = (int) ($data['barang_id'] ?? 0);

            if ($barangId <= 0) {
                throw new DistribusiException('Pilih perangkat yang akan dipasang.');
            }

            $pd = PerangkatDaerah::query()->find($data['perangkat_daerah_id'] ?? null);

            if (! $pd) {
                throw new DistribusiException('Perangkat daerah tidak ditemukan.');
            }

            // Urutan kunci: BAST, lalu barang.
            $bast = ! empty($data['bast_id']) ? $this->kunciDraft((int) $data['bast_id'], $pd, $bolehTerunggah) : null;

            $pic = null;

            if ($bast === null) {
                $pic = $this->picTertua($pd);
            }

            $barang = $this->kunciDanPeriksaBarang(collect([$barangId]))->first();

            // Nomor diterbitkan paling akhir agar kunci penghitungnya tertahan sesingkat mungkin.
            $bast ??= Bast::query()->create([
                'tipe' => TipeBast::Penyerahan,
                'nomor_bast' => $this->nomorBast->terbitkan(),
                'perangkat_daerah_id' => $pd->id,
                'pic_id' => $pic->id,
                'user_id' => $petugas->id,
                'tanggal' => Carbon::today()->toDateString(),
                'tempat' => Str::limit($pd->nama, 200, ''),
                'pihak_satu_nama' => $petugas->name,
                'pihak_satu_nip' => $petugas->nip,
                'pihak_satu_jabatan' => $petugas->jabatan,
                'pihak_dua_nama' => $pic->user->name,
                'pihak_dua_nip' => $pic->nip ?: $pic->user->nip,
                'pihak_dua_jabatan' => $pic->jabatan ?: $pic->user->jabatan,
                'perangkat_daerah_nama' => $pd->nama,
            ]);

            $bast->distribusiSerah()->create([
                'barang_id' => $barang->id,
                'perangkat_daerah_id' => $pd->id,
                'tanggal_serah' => $bast->tanggal->toDateString(),
                'lokasi_penempatan' => Str::limit(trim((string) ($data['lokasi_penempatan'] ?? '')) ?: '-', 200, ''),
                'long_lat' => $data['long_lat'] ?? null,
                'kondisi_serah_id' => $barang->kondisi_id,
                'aktif' => 1,
            ]);

            $barang->update(['perangkat_daerah_id' => $pd->id]);

            return $bast;
        });
    }

    /**
     * PIC aktif tertua (id terkecil) di perangkat daerah ini. PIC yang sudah non-aktif
     * (soft delete) tidak ditemukan.
     *
     * @throws DistribusiException
     */
    public function picTertua(PerangkatDaerah $pd): Pic
    {
        $pic = Pic::query()
            ->with('user')
            ->where('perangkat_daerah_id', $pd->id)
            ->orderBy('id')
            ->first();

        if (! $pic) {
            throw new DistribusiException('Perangkat Daerah ini belum memiliki PIC. Undang PIC untuk Perangkat Daerah ini atau pilih Perangkat Daerah lainnya.');
        }

        return $pic;
    }

    /**
     * Mengunci BAST yang dipilih dan memastikan boleh dimasuki: penyerahan, milik perangkat daerah
     * yang sama, berstatus Draft (belum selesai dan belum ada berkas).
     *
     * @throws DistribusiException
     */
    private function kunciDraft(int $bastId, PerangkatDaerah $pd, bool $bolehTerunggah = false): Bast
    {
        $bast = Bast::query()->lockForUpdate()->find($bastId);

        if (! $bast || $bast->tipe !== TipeBast::Penyerahan || (int) $bast->perangkat_daerah_id !== (int) $pd->id) {
            throw new DistribusiException('BAST yang dipilih bukan BAST penyerahan milik '.$pd->nama.'.');
        }

        if ($bast->sudahSelesai() || ($bast->file_path !== null && ! $bolehTerunggah)) {
            throw new DistribusiException('BAST '.$bast->nomor_bast.' bukan lagi draft, jadi perangkat tidak dapat ditambahkan. Pilih BAST lain atau buat BAST baru.');
        }

        return $bast;
    }

    /**
     * Mengunci baris barang (urut id, agar dua petugas tidak saling menunggu bergantian)
     * lalu memastikan semuanya boleh dipasang: ada, di gudang, tanpa stay terbuka, kondisi Baik.
     *
     * @param  Collection<int, int>  $barangIds
     * @return Collection<int, Barang>
     *
     * @throws DistribusiException
     */
    private function kunciDanPeriksaBarang(Collection $barangIds): Collection
    {
        $barangs = Barang::query()
            ->with('kondisi')
            ->whereIn('id', $barangIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($barangs->count() !== $barangIds->count()) {
            throw new DistribusiException('Perangkat tidak ditemukan atau sudah dihapus.');
        }

        $punyaStayTerbuka = DistribusiBarang::query()
            ->aktif()
            ->whereIn('barang_id', $barangIds)
            ->pluck('barang_id')
            ->all();

        $masalah = [];

        foreach ($barangs as $barang) {
            $nama = $barang->nama.' ('.($barang->kode ?: 'ID '.$barang->id).')';

            if (! $barang->isDiGudang() || in_array($barang->id, $punyaStayTerbuka, true)) {
                $masalah[] = "{$nama} sedang terpasang di perangkat daerah.";
            } elseif ($barang->kondisi?->kondisi !== Kondisi::BAIK) {
                $masalah[] = "{$nama} tidak berkondisi Baik.";
            }
        }

        if ($masalah !== []) {
            throw new DistribusiException(implode("\n", $masalah));
        }

        return $barangs;
    }
}
