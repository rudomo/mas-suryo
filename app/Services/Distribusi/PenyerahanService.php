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
     * Membuat BAST penyerahan berstatus draft beserta stay tiap barang.
     * Satu transaksi: jika ada yang gagal, tidak ada yang tersimpan (termasuk nomor BAST).
     *
     * Kunci $data: perangkat_daerah_id, pic_id, barang_ids, tanggal, lokasi_penempatan,
     * long_lat, tempat, catatan. Format input divalidasi di Form Request; di sini hanya
     * aturan keadaan data.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws DistribusiException
     */
    public function buat(User $petugas, array $data): Bast
    {
        return DB::transaction(function () use ($petugas, $data): Bast {
            $barangIds = collect($data['barang_ids'] ?? [])
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->sort()
                ->values();

            if ($barangIds->isEmpty()) {
                throw new DistribusiException('Pilih minimal satu barang.');
            }

            $pd = PerangkatDaerah::query()->find($data['perangkat_daerah_id'] ?? null);

            if (! $pd) {
                throw new DistribusiException('Perangkat daerah tidak ditemukan.');
            }

            // find() melewati PIC yang sudah non-aktif (soft delete).
            $pic = Pic::query()->with('user')->find($data['pic_id'] ?? null);

            if (! $pic || (int) $pic->perangkat_daerah_id !== (int) $pd->id) {
                throw new DistribusiException('PIC tidak aktif atau bukan PIC dari perangkat daerah ini.');
            }

            $barangs = $this->kunciDanPeriksaBarang($barangIds);

            // Catatan pemasangan adalah catatan BAST. Catatan per barang (distribusi_barangs)
            // baru ditambahkan saat perangkat terpasang diperbarui.
            $catatan = trim((string) ($data['catatan'] ?? ''));

            // Nomor diterbitkan paling akhir agar kunci penghitungnya tertahan sesingkat mungkin.
            $bast = Bast::query()->create([
                'tipe' => TipeBast::Penyerahan,
                'nomor_bast' => $this->nomorBast->terbitkan(),
                'perangkat_daerah_id' => $pd->id,
                'pic_id' => $pic->id,
                'user_id' => $petugas->id,
                'tanggal' => Carbon::parse($data['tanggal'])->toDateString(),
                'tempat' => $data['tempat'] ?? null,
                'catatan' => $catatan === '' ? null : $catatan,
                'pihak_satu_nama' => $petugas->name,
                'pihak_satu_nip' => $petugas->nip,
                'pihak_satu_jabatan' => $petugas->jabatan,
                'pihak_dua_nama' => $pic->user->name,
                'pihak_dua_nip' => $pic->nip ?: $pic->user->nip,
                'pihak_dua_jabatan' => $pic->jabatan ?: $pic->user->jabatan,
                'perangkat_daerah_nama' => $pd->nama,
            ]);

            $lokasi = Str::limit(trim((string) ($data['lokasi_penempatan'] ?? '')) ?: '-', 200, '');

            foreach ($barangs as $barang) {
                $bast->distribusiSerah()->create([
                    'barang_id' => $barang->id,
                    'perangkat_daerah_id' => $pd->id,
                    'tanggal_serah' => $bast->tanggal,
                    'lokasi_penempatan' => $lokasi,
                    'long_lat' => $data['long_lat'] ?? null,
                    'kondisi_serah_id' => $barang->kondisi_id,
                    'aktif' => 1,
                ]);

                $barang->update(['perangkat_daerah_id' => $pd->id]);
            }

            return $bast;
        });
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
            throw new DistribusiException('Ada barang yang tidak ditemukan atau sudah dihapus.');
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
