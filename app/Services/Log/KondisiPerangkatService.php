<?php

namespace App\Services\Log;

use App\Models\Barang;
use App\Models\Kondisi;
use App\Models\PerangkatDaerah;
use App\Models\RiwayatKondisi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Log > Kondisi Perangkat: satu baris per perangkat yang punya riwayat kondisi (termasuk Rusak Total,
 * Hilang, dan perangkat yang sudah dihapus), plus riwayat lengkap per perangkat.
 */
class KondisiPerangkatService
{
    /**
     * Lokasi perangkat sekarang: PD tempat kehilangan yang masih terbuka, kalau tidak PD tempat perangkat
     * terpasang. NULL berarti di gudang. Paling banyak satu kehilangan terbuka per perangkat, jadi subquery ini aman.
     */
    private const LOKASI_EFEKTIF = '(COALESCE((SELECT h.perangkat_daerah_id FROM barang_hilangs h WHERE h.barang_id = barangs.id AND h.aktif = 1), barangs.perangkat_daerah_id))';

    /**
     * @param  array{q: string, kondisi: ?int, pernah: ?int, lokasi: string|int|null, dari: ?string, sampai: ?string}  $filters
     */
    public function query(array $filters, string $sort, string $dir): Builder
    {
        $query = $this->dasar()
            ->select('barangs.*')
            ->selectRaw(self::LOKASI_EFEKTIF.' as lokasi_pd_id')
            ->addSelect([
                'riwayat_terakhir_id' => RiwayatKondisi::query()
                    ->select('id')
                    ->whereColumn('riwayat_kondisis.barang_id', 'barangs.id')
                    ->orderByDesc('id')
                    ->limit(1),
            ])
            ->withExists('hilangAktif as hilang_aktif')
            ->with(['kategoriBarang:id,nama,icon', 'kondisi:id,kondisi']);

        // Kondisi terkini perangkat.
        if ($filters['kondisi']) {
            $query->where('barangs.kondisi_id', $filters['kondisi']);
        }

        // "Pernah menjadi" dan rentang tanggal dinilai pada baris riwayat yang sama: perangkat yang
        // setidaknya sekali berubah (menjadi kondisi itu) di dalam rentang, apa pun kondisinya sekarang.
        if ($filters['pernah'] || $filters['dari'] || $filters['sampai']) {
            $query->whereHas('riwayatKondisis', function (Builder $r) use ($filters) {
                $r->when($filters['pernah'], fn (Builder $x) => $x->where('kondisi_sesudah_id', $filters['pernah']))
                    ->when($filters['dari'], fn (Builder $x) => $x->whereDate('tanggal_perubahan', '>=', $filters['dari']))
                    ->when($filters['sampai'], fn (Builder $x) => $x->whereDate('tanggal_perubahan', '<=', $filters['sampai']));
            });
        }

        if ($filters['lokasi'] === 'gudang') {
            $query->whereRaw(self::LOKASI_EFEKTIF.' IS NULL');
        } elseif (is_int($filters['lokasi'])) {
            $query->whereRaw(self::LOKASI_EFEKTIF.' = ?', [$filters['lokasi']]);
        }

        if ($filters['q'] !== '') {
            $like = '%'.addcslashes($filters['q'], '%_\\').'%';

            $query->where(function (Builder $w) use ($like) {
                $w->where('barangs.nama', 'like', $like)
                    ->orWhere('barangs.serial', 'like', $like)
                    ->orWhere('barangs.kode', 'like', $like)
                    ->orWhereHas('kategoriBarang', fn (Builder $k) => $k->where('nama', 'like', $like));
            });
        }

        match ($sort) {
            'nama' => $query->orderBy('barangs.nama', $dir),
            'kondisi' => $query->orderBy(
                Kondisi::query()->select('kondisi')->whereColumn('kondisis.id', 'barangs.kondisi_id'),
                $dir,
            ),
            default => $query->orderBy('riwayat_terakhir_id', $dir),
        };

        return $query->orderBy('barangs.id', $dir);
    }

    public function totalAll(): int
    {
        return $this->dasar()->count();
    }

    /**
     * "Gudang" plus hanya PD yang sekarang menjadi lokasi perangkat di log ini.
     *
     * @return list<array{value: string, label: string}>
     */
    public function lokasiOptions(): array
    {
        $ids = $this->dasar()
            ->selectRaw(self::LOKASI_EFEKTIF.' as pd_id')
            ->distinct()
            ->pluck('pd_id');

        $options = [];

        if ($ids->contains(fn ($id) => $id === null)) {
            $options[] = ['value' => 'gudang', 'label' => 'Gudang'];
        }

        $pds = PerangkatDaerah::withTrashed()
            ->whereIn('id', $ids->filter()->values()->all())
            ->orderBy('nama')
            ->get(['id', 'nama', 'kode_perangkat_daerah']);

        foreach ($pds as $pd) {
            $options[] = [
                'value' => (string) $pd->id,
                'label' => ($pd->kode_perangkat_daerah ? $pd->kode_perangkat_daerah.' - ' : '').$pd->nama,
            ];
        }

        return $options;
    }

    /**
     * @param  Collection<int, Barang>  $barangs  Hasil query() untuk satu halaman.
     * @return list<array<string, mixed>>
     */
    public function baris(Collection $barangs, bool $bisaUbahKondisi): array
    {
        $terakhir = RiwayatKondisi::query()
            ->whereIn('id', $barangs->pluck('riwayat_terakhir_id')->filter()->values()->all())
            ->with($this->relasiRiwayat())
            ->get()
            ->keyBy('id');

        $pds = PerangkatDaerah::withTrashed()
            ->whereIn('id', $barangs->pluck('lokasi_pd_id')->filter()->unique()->values()->all())
            ->get(['id', 'nama', 'kode_perangkat_daerah'])
            ->keyBy('id');

        return $barangs->map(function (Barang $barang) use ($terakhir, $pds, $bisaUbahKondisi) {
            $pd = $barang->lokasi_pd_id ? $pds->get($barang->lokasi_pd_id) : null;
            $riwayat = $barang->riwayat_terakhir_id ? $terakhir->get($barang->riwayat_terakhir_id) : null;

            return [
                'id' => $barang->id,
                'nama' => $barang->nama,
                'kode' => $barang->kode,
                'serial' => $barang->serial,
                'kategori_nama' => $barang->kategoriBarang?->nama,
                'kategori_icon' => $barang->kategoriBarang?->icon,
                'dihapus' => $barang->trashed(),
                'kondisi_id' => $barang->kondisi_id,
                'kondisi_nama' => $barang->kondisi->kondisi,
                'lokasi' => $this->labelPd($pd),
                'lokasi_nama' => $pd?->nama,
                'terakhir' => $riwayat ? $this->peristiwa($riwayat) : null,
                // Sama dengan aturan Gudang: hanya perangkat yang sedang di gudang, tidak dihapus, tidak dilaporkan hilang.
                'can_ubah_kondisi' => $bisaUbahKondisi
                    && ! $barang->trashed()
                    && $barang->perangkat_daerah_id === null
                    && ! $barang->hilang_aktif,
            ];
        })->values()->all();
    }

    /**
     * Riwayat kondisi lengkap satu perangkat, terbaru di atas.
     *
     * @return array{barang: array<string, mixed>, riwayat: list<array<string, mixed>>}
     */
    public function timeline(Barang $barang): array
    {
        $barang->loadMissing(['kategoriBarang:id,nama', 'kondisi:id,kondisi']);

        $riwayat = RiwayatKondisi::query()
            ->where('barang_id', $barang->id)
            ->with($this->relasiRiwayat())
            ->orderByDesc('id')
            ->get()
            ->map(fn (RiwayatKondisi $r) => $this->peristiwa($r))
            ->values()
            ->all();

        return [
            'barang' => [
                'id' => $barang->id,
                'nama' => $barang->nama,
                'kode' => $barang->kode,
                'serial' => $barang->serial,
                'kategori_nama' => $barang->kategoriBarang?->nama,
                'kondisi_nama' => $barang->kondisi->kondisi,
                'dihapus' => $barang->trashed(),
            ],
            'riwayat' => $riwayat,
        ];
    }

    /** Semua perangkat yang punya riwayat kondisi, termasuk yang sudah dihapus. */
    private function dasar(): Builder
    {
        return Barang::withTrashed()->has('riwayatKondisis');
    }

    /** @return array<int|string, mixed> */
    private function relasiRiwayat(): array
    {
        return [
            'user:id,name',
            'kondisiSebelum:id,kondisi',
            'kondisiSesudah:id,kondisi',
            'perangkatDaerah' => fn ($q) => $q->withTrashed()->select('id', 'nama', 'kode_perangkat_daerah'),
        ];
    }

    /** @return array<string, mixed> */
    private function peristiwa(RiwayatKondisi $r): array
    {
        return [
            'id' => $r->id,
            'tanggal_perubahan' => $r->tanggal_perubahan->toDateTimeString(),
            // null = perangkat baru ditambahkan (belum punya kondisi sebelumnya).
            'dari' => $r->kondisiSebelum?->kondisi,
            'ke' => $r->kondisiSesudah->kondisi,
            'lokasi' => $this->labelPd($r->perangkatDaerah),
            'lokasi_nama' => $r->perangkatDaerah?->nama,
            'oleh' => $r->user?->name,
            'catatan' => $r->catatan,
        ];
    }

    private function labelPd(?PerangkatDaerah $pd): string
    {
        return $pd === null ? 'Gudang' : ($pd->kode_perangkat_daerah ?: $pd->nama);
    }
}
