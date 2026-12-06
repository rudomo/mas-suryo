<?php

namespace App\Services\Distribusi;

use App\Enums\StatusBast;
use App\Enums\TipeBast;
use App\Models\Barang;
use App\Models\Bast;
use App\Models\DistribusiBarang;
use App\Models\Kondisi;
use App\Models\PerangkatDaerah;
use App\Models\Pic;
use App\Models\RiwayatKondisi;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PenarikanService
{
    /**
     * Awalan catatan baris riwayat_kondisis saat perangkat ditarik. BastDraftService mencari
     * barisnya lagi lewat nomor BAST (dengan akhiran " dihapus" untuk baris penyeimbangnya).
     */
    public const AWALAN_CATATAN = 'Penarikan BAST ';

    public function __construct(private readonly NomorBastGenerator $nomorBast)
    {
    }

    /**
     * Membuat BAST penarikan berstatus draft untuk satu perangkat daerah. Tiap perangkat:
     * stay-nya ditutup (bast_kembali_id, tanggal_kembali, kondisi_kembali_id), barangnya kembali
     * ke gudang dengan kondisi yang dipilih, dan bila kondisinya berubah satu baris
     * riwayat_kondisis ditulis (tertaut ke stay, PD asal, catatan "Penarikan BAST <nomor>").
     * Satu transaksi: jika ada yang gagal, tidak ada yang tersimpan (termasuk nomor BAST).
     *
     * Kunci $data: perangkat_daerah_id, pic_id (Pihak Kedua, yang menyerahkan kembali),
     * items (daftar {stay_id, kondisi_id}), tanggal, tempat, catatan.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws DistribusiException
     */
    public function buat(User $petugas, array $data): Bast
    {
        return DB::transaction(function () use ($petugas, $data): Bast {
            $items = collect($data['items'] ?? [])
                ->map(fn ($item): array => [
                    'stay_id' => (int) ($item['stay_id'] ?? 0),
                    'kondisi_id' => (int) ($item['kondisi_id'] ?? 0),
                ])
                ->filter(fn (array $item): bool => $item['stay_id'] > 0)
                ->unique('stay_id')
                ->sortBy('stay_id')
                ->values();

            if ($items->isEmpty()) {
                throw new DistribusiException('Pilih minimal satu perangkat.');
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

            $tanggal = Carbon::parse($data['tanggal'])->toDateString();
            $stayIds = $items->pluck('stay_id');

            // Urutan kunci: BAST penyerahan, lalu stay, lalu barang (sama dengan service lain).
            $bastIds = DistribusiBarang::query()
                ->whereIn('id', $stayIds)
                ->pluck('bast_serah_id')
                ->unique()
                ->sort()
                ->values();

            $basts = Bast::query()->whereIn('id', $bastIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $stays = DistribusiBarang::query()->whereIn('id', $stayIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            if ($stays->count() !== $stayIds->count()) {
                throw new DistribusiException('Ada perangkat yang tidak ditemukan.');
            }

            $barangs = Barang::withTrashed()
                ->whereIn('id', $stays->pluck('barang_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $kondisis = Kondisi::query()
                ->whereIn('id', $items->pluck('kondisi_id')->filter()->merge($barangs->pluck('kondisi_id'))->unique())
                ->get()
                ->keyBy('id');

            // Without an explicit kondisi_id the device comes back in its current kondisi (read under the lock).
            $kondisiKembali = fn (array $item, ?Barang $barang): ?Kondisi => $kondisis[$item['kondisi_id'] > 0 ? $item['kondisi_id'] : (int) $barang?->kondisi_id] ?? null;

            $masalah = [];

            foreach ($items as $item) {
                /** @var DistribusiBarang $stay */
                $stay = $stays[$item['stay_id']];
                $barang = $barangs[$stay->barang_id] ?? null;
                $nama = $barang
                    ? $barang->nama.' ('.($barang->kode ?: 'ID '.$barang->id).')'
                    : 'Perangkat ID '.$stay->barang_id;
                $kondisi = $kondisiKembali($item, $barang);
                $bastSerah = $basts[$stay->bast_serah_id];

                if (! $barang) {
                    $masalah[] = "{$nama} tidak ditemukan.";
                } elseif (! $stay->isAktif()) {
                    $masalah[] = "{$nama} tidak lagi terpasang.";
                } elseif ((int) $stay->perangkat_daerah_id !== (int) $pd->id) {
                    $masalah[] = "{$nama} tidak terpasang di {$pd->nama}.";
                } elseif ($bastSerah->status() !== StatusBast::Selesai) {
                    $masalah[] = "{$nama}: BAST penyerahan {$bastSerah->nomor_bast} belum selesai.";
                } elseif (! $kondisi || $kondisi->kondisi === Kondisi::HILANG) {
                    $masalah[] = "Kondisi kembali {$nama} tidak valid.";
                } elseif ($tanggal < $stay->tanggal_serah->toDateString()) {
                    $masalah[] = "{$nama}: tanggal penarikan tidak boleh sebelum tanggal serah ({$stay->tanggal_serah->format('d-m-Y')}).";
                }
            }

            if ($masalah !== []) {
                throw new DistribusiException(implode("\n", $masalah));
            }

            $catatan = trim((string) ($data['catatan'] ?? ''));

            // Nomor diterbitkan sesudah semua pemeriksaan agar kunci penghitungnya tertahan sesingkat mungkin.
            $bast = Bast::query()->create([
                'tipe' => TipeBast::Penarikan,
                'nomor_bast' => $this->nomorBast->terbitkan(),
                'perangkat_daerah_id' => $pd->id,
                'pic_id' => $pic->id,
                'user_id' => $petugas->id,
                'tanggal' => $tanggal,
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

            foreach ($items as $item) {
                $stay = $stays[$item['stay_id']];
                $barang = $barangs[$stay->barang_id];
                $kondisi = $kondisiKembali($item, $barang);
                $kondisiLama = $barang->kondisi_id;

                $stay->update([
                    'bast_kembali_id' => $bast->id,
                    'tanggal_kembali' => $tanggal,
                    'kondisi_kembali_id' => $kondisi->id,
                    'aktif' => null,
                ]);

                $barang->update([
                    'perangkat_daerah_id' => null,
                    'kondisi_id' => $kondisi->id,
                ]);

                if ((int) $kondisiLama !== (int) $kondisi->id) {
                    RiwayatKondisi::create([
                        'barang_id' => $barang->id,
                        'perangkat_daerah_id' => $stay->perangkat_daerah_id,
                        'user_id' => $petugas->id,
                        'kondisi_sebelum_id' => $kondisiLama,
                        'kondisi_sesudah_id' => $kondisi->id,
                        'tanggal_perubahan' => now(),
                        'distribusi_barang_id' => $stay->id,
                        'catatan' => self::AWALAN_CATATAN.$bast->nomor_bast,
                    ]);
                }
            }

            return $bast;
        });
    }
}
