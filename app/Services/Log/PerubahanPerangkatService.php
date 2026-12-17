<?php

namespace App\Services\Log;

use App\Models\Bast;
use App\Models\PerangkatDaerah;
use App\Models\PerubahanPerangkat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Log > Perubahan Perangkat: satu baris per catatan di perubahan_perangkats. Hanya baca. */
class PerubahanPerangkatService
{
    public const JENIS = [
        PerubahanPerangkat::UBAH => 'Ubah Data',
        PerubahanPerangkat::HAPUS_ITEM => 'Dikeluarkan dari BAST',
        PerubahanPerangkat::HAPUS_BAST => 'BAST Draft Dihapus',
        PerubahanPerangkat::TEMUKAN_DRAFT => 'Ditemukan (Draft)',
    ];

    private const LABEL = [
        'lokasi_penempatan' => 'Lokasi Instalasi',
        'long_lat' => 'Koordinat',
        'catatan' => 'Catatan Perangkat',
        'tanggal_serah' => 'Tanggal Serah',
        'tanggal_kembali' => 'Tanggal Kembali',
        'kondisi_kembali' => 'Kondisi Kembali',
        'tanggal_hilang' => 'Tanggal Hilang',
        'lokasi' => 'Lokasi Kehilangan',
        'kronologi' => 'Kronologi',
        'kondisi_sebelum_hilang' => 'Kondisi Sebelum Hilang',
    ];

    /**
     * @param  array{q: string, jenis: ?string, lokasi: ?int, dari: ?string, sampai: ?string}  $filters
     */
    public function query(array $filters, string $dir): Builder
    {
        $query = PerubahanPerangkat::query()
            ->with([
                'barang' => fn ($q) => $q->withTrashed()->with('kategoriBarang:id,nama,icon'),
                'perangkatDaerah' => fn ($q) => $q->withTrashed()->select('id', 'nama', 'kode_perangkat_daerah'),
                'user:id,name',
            ])
            ->when($filters['jenis'], fn (Builder $q) => $q->where('jenis', $filters['jenis']))
            ->when($filters['lokasi'], fn (Builder $q) => $q->where('perangkat_daerah_id', $filters['lokasi']))
            ->when($filters['dari'], fn (Builder $q) => $q->whereDate('created_at', '>=', $filters['dari']))
            ->when($filters['sampai'], fn (Builder $q) => $q->whereDate('created_at', '<=', $filters['sampai']));

        if ($filters['q'] !== '') {
            $like = '%'.addcslashes($filters['q'], '%_\\').'%';

            $query->where(function (Builder $w) use ($like) {
                $w->where('nomor_bast', 'like', $like)
                    ->orWhereHas('barang', function (Builder $b) use ($like) {
                        $b->withTrashed()->where(function (Builder $x) use ($like) {
                            $x->where('nama', 'like', $like)
                                ->orWhere('serial', 'like', $like)
                                ->orWhere('kode', 'like', $like);
                        });
                    });
            });
        }

        return $query->orderBy('id', $dir);
    }

    /** @return list<array{value: string, label: string}> */
    public function lokasiOptions(): array
    {
        return PerangkatDaerah::withTrashed()
            ->whereIn('id', PerubahanPerangkat::query()->whereNotNull('perangkat_daerah_id')->select('perangkat_daerah_id'))
            ->orderBy('nama')
            ->get(['id', 'nama', 'kode_perangkat_daerah'])
            ->map(fn (PerangkatDaerah $pd) => [
                'value' => (string) $pd->id,
                'label' => ($pd->kode_perangkat_daerah ? $pd->kode_perangkat_daerah.' - ' : '').$pd->nama,
            ])
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, PerubahanPerangkat>  $logs  Hasil query() untuk satu halaman.
     * @return list<array<string, mixed>>
     */
    public function baris(Collection $logs, bool $bisaLihatBast): array
    {
        // Hanya BAST yang masih ada yang diberi tautan.
        $adaBast = $bisaLihatBast
            ? Bast::query()->whereKey($logs->pluck('bast_id')->filter()->unique()->values()->all())->pluck('id')->flip()
            : collect();

        return $logs->map(function (PerubahanPerangkat $log) use ($adaBast) {
            $barang = $log->barang;
            $pd = $log->perangkatDaerah;

            return [
                'id' => $log->id,
                'waktu' => $log->created_at->toDateTimeString(),
                'jenis' => $log->jenis,
                'jenis_label' => self::JENIS[$log->jenis] ?? $log->jenis,
                'barang_nama' => $barang->nama,
                'kode' => $barang->kode,
                'serial' => $barang->serial,
                'kategori_nama' => $barang->kategoriBarang?->nama,
                'kategori_icon' => $barang->kategoriBarang?->icon,
                'dihapus' => $barang->trashed(),
                'lokasi' => $pd === null ? 'Gudang' : ($pd->kode_perangkat_daerah ?: $pd->nama),
                'lokasi_nama' => $pd?->nama,
                'bast_id' => $adaBast->has($log->bast_id) ? $log->bast_id : null,
                // Nomor sementara surat kehilangan (S-xxxxx) tidak ditampilkan.
                'nomor_bast' => preg_match('/(?<![A-Za-z])S-\d{5,}/', (string) $log->nomor_bast)
                    ? 'Belum bernomor'
                    : $log->nomor_bast,
                'oleh' => $log->user?->name,
                'catatan' => $log->catatan,
                'rincian' => $this->rincian($log),
            ];
        })->values()->all();
    }

    /**
     * Untuk "ubah" hanya nilai yang berubah; selain itu salinan data sebelum dihapus.
     *
     * @return list<array{label: string, sebelum: ?string, sesudah: ?string}>
     */
    private function rincian(PerubahanPerangkat $log): array
    {
        $sebelum = $log->sebelum ?? [];
        $sesudah = $log->sesudah ?? [];
        $rincian = [];

        if ($log->jenis === PerubahanPerangkat::TEMUKAN_DRAFT) {
            $rincian[] = ['label' => 'Kondisi', 'sebelum' => 'Hilang', 'sesudah' => $sesudah['kondisi'] ?? null];

            if ($sesudah['surat_dihapus'] ?? false) {
                $rincian[] = ['label' => 'Surat Kehilangan', 'sebelum' => 'Draft', 'sesudah' => 'Dihapus'];
            }
        }

        foreach (self::LABEL as $key => $label) {
            $lama = $this->nilai($key, $sebelum[$key] ?? null);
            $baru = $this->nilai($key, $sesudah[$key] ?? null);

            if ($log->jenis === PerubahanPerangkat::UBAH) {
                // Catatan pada "ubah" adalah alasan perubahan, sudah tampil sendiri.
                if ($key === 'catatan' || $lama === $baru) {
                    continue;
                }
            } elseif ($lama === null) {
                continue;
            }

            $rincian[] = ['label' => $label, 'sebelum' => $lama, 'sesudah' => $baru];
        }

        return $rincian;
    }

    private function nilai(string $key, mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (str_starts_with($key, 'tanggal_')) {
            return Carbon::parse($value)->locale('id')->translatedFormat('j M Y');
        }

        // DB menyimpan "longitude,latitude"; tampilan memakai "latitude, longitude".
        if ($key === 'long_lat') {
            return implode(', ', array_reverse(array_map('trim', explode(',', (string) $value))));
        }

        return (string) $value;
    }
}
