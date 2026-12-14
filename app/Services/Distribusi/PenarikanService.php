<?php

namespace App\Services\Distribusi;

use App\Enums\TipeBast;
use App\Models\Barang;
use App\Models\BarangHilang;
use App\Models\Bast;
use App\Models\DistribusiBarang;
use App\Models\Kondisi;
use App\Models\PerangkatDaerah;
use App\Models\Pic;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Penarikan berjalan seperti kehilangan: selama BAST penarikan draft/terunggah, stay perangkat tetap
 * terbuka (aktif = 1) dan hanya ditautkan lewat bast_tarik_id. Perangkat baru kembali ke gudang
 * saat BAST penarikan selesai (tutup()), dengan kondisi yang dimilikinya saat itu.
 */
class PenarikanService
{
    public function __construct(
        private readonly NomorBastGenerator $nomorBast,
        private readonly PenyerahanService $penyerahan,
    ) {
    }

    /**
     * Memasukkan satu perangkat terpasang ke BAST penarikan: BAST draft yang dipilih
     * ($data['bast_id']) atau BAST draft baru untuk perangkat daerah perangkat itu.
     * Stay-nya tetap terbuka; belum ada yang berubah pada perangkatnya. Satu transaksi.
     *
     * BAST baru: PIC = PIC pada BAST penyerahan perangkat itu bila masih aktif di perangkat daerah yang
     * sama, jika tidak PIC aktif tertua perangkat daerah itu; tanggal = hari ini, tempat = nama PD.
     * BAST yang sudah ada: hanya yang berstatus Draft, milik perangkat daerah yang sama, dan
     * tanggalnya tidak boleh sebelum tanggal serah perangkat.
     *
     * Kunci $data: stay_id, bast_id (opsional).
         * Hasil: BAST-nya (wasRecentlyCreated = true bila baru dibuat).
     *
     * $bolehTerunggah = true (dipakai BastPerangkatService dari halaman detail BAST) mengizinkan BAST
     * yang sudah ada berstatus Terunggah juga; berkasnya dihapus oleh pemanggil, bukan di sini.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws DistribusiException
     */
    public function tarik(User $petugas, array $data, bool $bolehTerunggah = false): Bast
    {
        return DB::transaction(function () use ($petugas, $data, $bolehTerunggah): Bast {
            $stayId = (int) ($data['stay_id'] ?? 0);
            $bastId = ! empty($data['bast_id']) ? (int) $data['bast_id'] : null;

            $awal = DistribusiBarang::query()->find($stayId);

            if (! $awal) {
                throw new DistribusiException('Perangkat tidak ditemukan.');
            }

            // Urutan kunci: BAST (urut id, BAST penarikan dan BAST penyerahan sekaligus), lalu stay, lalu barang.
            $bastIds = collect([$bastId, $awal->bast_serah_id])->filter()->unique()->sort()->values();
            $basts = Bast::query()->whereIn('id', $bastIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $stay = DistribusiBarang::query()->lockForUpdate()->find($stayId);
            $barang = Barang::withTrashed()->lockForUpdate()->find($stay?->barang_id);

            if (! $stay || ! $barang) {
                throw new DistribusiException('Perangkat tidak ditemukan.');
            }

            $bastSerah = $basts[$stay->bast_serah_id];
            $nama = $barang->nama.' ('.($barang->kode ?: 'ID '.$barang->id).')';
            $kondisi = Kondisi::query()->find($barang->kondisi_id);

            if (! $stay->isAktif()) {
                throw new DistribusiException("{$nama} tidak lagi terpasang.");
            }

            if ($stay->bast_tarik_id !== null) {
                throw new DistribusiException("{$nama} sudah masuk BAST penarikan yang belum selesai.");
            }

            if (! $bastSerah->sudahSelesai()) {
                throw new DistribusiException("{$nama}: BAST penyerahan {$bastSerah->nomor_bast} belum selesai.");
            }

            if ($barang->trashed()
                || $kondisi?->kondisi === Kondisi::HILANG
                || BarangHilang::query()->where('barang_id', $barang->id)->where('aktif', 1)->exists()) {
                throw new DistribusiException("{$nama} dilaporkan hilang dan tidak dapat ditarik.");
            }

            $pd = PerangkatDaerah::withTrashed()->findOrFail($stay->perangkat_daerah_id);

            $bast = $bastId !== null ? $this->periksaDraft($basts[$bastId] ?? null, $stay, $pd, $nama, $bolehTerunggah) : null;

            if ($bast === null) {
                $pic = $this->picPenarikan($bastSerah, $pd);

                if (Carbon::today()->toDateString() < $stay->tanggal_serah->toDateString()) {
                    throw new DistribusiException("{$nama}: tanggal penarikan tidak boleh sebelum tanggal serah ({$stay->tanggal_serah->format('d-m-Y')}).");
                }

                // Nomor diterbitkan sesudah semua pemeriksaan agar kunci penghitungnya tertahan sesingkat mungkin.
                $bast = Bast::query()->create([
                    'tipe' => TipeBast::Penarikan,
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
            }

            $stay->update(['bast_tarik_id' => $bast->id]);

            return $bast;
        });
    }

    /**
     * Menyelesaikan penarikan (dipanggil saat BAST penarikan ditutup, BAST-nya sudah terkunci):
     * tiap stay ditutup dan perangkatnya kembali ke gudang dengan kondisinya saat ini.
     * Semua diperiksa ulang karena data bisa berubah sejak perangkat dimasukkan.
     *
     * @throws DistribusiException
     */
    public function tutup(Bast $bast): void
    {
        if ($bast->tipe !== TipeBast::Penarikan) {
            return;
        }

        $stays = $bast->distribusiTarik()->orderBy('id')->lockForUpdate()->get();

        if ($stays->isEmpty()) {
            throw new DistribusiException('BAST penarikan ini tidak memiliki perangkat.');
        }

        $barangs = Barang::withTrashed()
            ->whereIn('id', $stays->pluck('barang_id'))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
        $kondisiHilang = Kondisi::query()->where('kondisi', Kondisi::HILANG)->value('id');
        $sudahHilang = BarangHilang::query()
            ->whereIn('barang_id', $barangs->keys())
            ->where('aktif', 1)
            ->pluck('barang_id')
            ->all();
        $tanggal = $bast->tanggal->toDateString();

        $masalah = [];

        foreach ($stays as $stay) {
            $barang = $barangs[$stay->barang_id] ?? null;
            $nama = $barang
                ? $barang->nama.' ('.($barang->kode ?: 'ID '.$barang->id).')'
                : 'Perangkat ID '.$stay->barang_id;

            if (! $barang || $barang->trashed()) {
                $masalah[] = "{$nama} tidak ditemukan.";
            } elseif (! $stay->isAktif()) {
                $masalah[] = "{$nama} tidak lagi terpasang.";
            } elseif ((int) $barang->kondisi_id === (int) $kondisiHilang || in_array($barang->id, $sudahHilang, true)) {
                $masalah[] = "{$nama} dilaporkan hilang dan tidak dapat ditarik.";
            } elseif ($tanggal < $stay->tanggal_serah->toDateString()) {
                $masalah[] = "{$nama}: tanggal penarikan tidak boleh sebelum tanggal serah ({$stay->tanggal_serah->format('d-m-Y')}).";
            }
        }

        if ($masalah !== []) {
            throw new DistribusiException(implode("\n", $masalah));
        }

        foreach ($stays as $stay) {
            $barang = $barangs[$stay->barang_id];

            $stay->update([
                'bast_kembali_id' => $bast->id,
                'bast_tarik_id' => null,
                'tanggal_kembali' => $tanggal,
                'kondisi_kembali_id' => $barang->kondisi_id,
                'aktif' => null,
            ]);

            $barang->update(['perangkat_daerah_id' => null]);
        }
    }

    /**
     * PIC untuk BAST penarikan baru: PIC yang sama dengan BAST penyerahan perangkat, selama masih aktif
     * (belum di-soft delete) dan masih milik perangkat daerah ini. Kalau tidak, PIC aktif tertua.
     *
     * @throws DistribusiException
     */
    private function picPenarikan(Bast $bastSerah, PerangkatDaerah $pd): Pic
    {
        $pic = $bastSerah->pic_id !== null
            ? Pic::query()
                ->with('user')
                ->where('perangkat_daerah_id', $pd->id)
                ->find($bastSerah->pic_id)
            : null;

        return $pic ?? $this->penyerahan->picTertua($pd);
    }

    /**
     * BAST penarikan yang dipilih harus: ada, penarikan, milik perangkat daerah perangkat ini,
     * berstatus Draft, dan tanggalnya tidak sebelum tanggal serah perangkat.
     *
     * @throws DistribusiException
     */
    private function periksaDraft(?Bast $bast, DistribusiBarang $stay, PerangkatDaerah $pd, string $nama, bool $bolehTerunggah = false): Bast
    {
        if (! $bast || $bast->tipe !== TipeBast::Penarikan || (int) $bast->perangkat_daerah_id !== (int) $pd->id) {
            throw new DistribusiException('BAST yang dipilih bukan BAST penarikan milik '.$pd->nama.'.');
        }

        if ($bast->sudahSelesai() || ($bast->file_path !== null && ! $bolehTerunggah)) {
            throw new DistribusiException('BAST '.$bast->nomor_bast.' bukan lagi draft, jadi perangkat tidak dapat ditambahkan. Pilih BAST lain atau buat BAST baru.');
        }

        if ($bast->tanggal->toDateString() < $stay->tanggal_serah->toDateString()) {
            throw new DistribusiException("{$nama}: tanggal BAST {$bast->nomor_bast} ({$bast->tanggal->format('d-m-Y')}) sebelum tanggal serah perangkat ({$stay->tanggal_serah->format('d-m-Y')}). Pilih BAST lain atau buat BAST baru.");
        }

        return $bast;
    }
}
