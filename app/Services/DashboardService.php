<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\BarangHabisPakai;
use App\Models\BarangHilang;
use App\Models\Bast;
use App\Models\DistribusiBarang;
use App\Models\Kondisi;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Angka untuk halaman Dashboard. Hanya baca. Setiap blok bernilai null bila pengguna tidak boleh
 * membuka halaman tujuannya, dan hitungannya mengikuti daftar pada halaman itu.
 */
class DashboardService
{
    private const BARIS = 5;

    public function ringkasan(User $user): array
    {
        $lihatBarang = $user->can('barang.view');

        return [
            'kartu' => [
                'total' => $lihatBarang ? Barang::query()->count() : null,
                'gudang' => $lihatBarang ? $this->diGudang()->count() : null,
                'terpasang' => $user->can('distribusi.view') ? [
                    'jumlah' => DistribusiBarang::query()->aktif()->count(),
                    'pd' => DistribusiBarang::query()->aktif()->distinct()->count('perangkat_daerah_id'),
                ] : null,
            ],
            'kondisi' => $lihatBarang ? $this->perKondisi() : null,
            'kategori' => $lihatBarang ? $this->perKategori() : null,
            'perhatian' => [
                'bast' => $user->can('bast.view') ? $this->bastBelumSelesai() : null,
                'hilang' => $user->can('hilang.view') ? $this->perangkatHilang($user) : null,
                'stok' => $user->can('habis_pakai.view') ? $this->stokMenipis() : null,
            ],
        ];
    }

    /** Sama dengan daftar Perangkat Terpasang: perangkat dengan stay yang masih terbuka. */
    private function terpasang(): Builder
    {
        return Barang::query()->whereHas('distribusiAktif');
    }

    /** Sama dengan daftar Gudang: Hilang dan Rusak Total tidak ditampilkan di sana. */
    private function diGudang(): Builder
    {
        return Barang::query()->diGudang()->whereDoesntHave(
            'kondisi',
            fn (Builder $q) => $q->whereIn('kondisi', [Kondisi::HILANG, Kondisi::RUSAK_TOTAL]),
        );
    }

    /** @return list<array{nama: string, jumlah: int}> */
    private function perKondisi(): array
    {
        return Kondisi::query()->withCount('barangs')->orderBy('id')->get()
            ->filter(fn (Kondisi $k) => $k->barangs_count > 0)
            ->map(fn (Kondisi $k) => ['nama' => $k->kondisi, 'jumlah' => $k->barangs_count])
            ->values()
            ->all();
    }

    /** @return list<array{nama: string, terpasang: int, gudang: int}> */
    private function perKategori(): array
    {
        $hitung = fn (Builder $query) => $query->selectRaw('kategori_barang_id, count(*) as jumlah')
            ->groupBy('kategori_barang_id')
            ->pluck('jumlah', 'kategori_barang_id');
        $terpasang = $hitung($this->terpasang());
        $gudang = $hitung($this->diGudang());

        return Barang::query()->with('kategoriBarang:id,nama')->select('kategori_barang_id')->distinct()->get()
            ->map(fn (Barang $b) => [
                'nama' => $b->kategoriBarang->nama,
                'terpasang' => (int) ($terpasang[$b->kategori_barang_id] ?? 0),
                'gudang' => (int) ($gudang[$b->kategori_barang_id] ?? 0),
            ])
            ->filter(fn (array $baris) => $baris['terpasang'] + $baris['gudang'] > 0)
            ->sortByDesc(fn (array $baris) => $baris['terpasang'] + $baris['gudang'])
            ->values()
            ->all();
    }

    private function bastBelumSelesai(): array
    {
        $query = Bast::query()->whereNull('closed_at');

        return [
            'total' => $query->count(),
            'items' => $query->orderBy('tanggal')->orderBy('id')->limit(self::BARIS)->get()
                ->map(fn (Bast $bast) => [
                    'judul' => $bast->sebutan(),
                    'keterangan' => $bast->perangkat_daerah_nama.' · '.$bast->statusDasar()->label().' · '.$this->umur($bast->tanggal),
                    'url' => route('distribusi.bast.show', $bast),
                ])
                ->all(),
        ];
    }

    private function perangkatHilang(User $user): array
    {
        $query = BarangHilang::query()->masihHilang();

        return [
            'total' => $query->count(),
            'items' => $query->with(['barang', 'bast', 'perangkatDaerah'])->orderBy('tanggal_hilang')->limit(self::BARIS)->get()
                ->map(fn (BarangHilang $hilang) => [
                    'judul' => $hilang->barang->nama,
                    'keterangan' => ($hilang->perangkatDaerah?->nama ?? 'Gudang').' · '.$this->umur($hilang->tanggal_hilang),
                    // Selama suratnya belum selesai, perangkatnya masih di Perangkat Terpasang.
                    'url' => $hilang->bast && ! $hilang->bast->sudahSelesai() && $user->can('distribusi.view')
                        ? route('distribusi.terpasang.index', ['stay' => $hilang->distribusi_barang_id])
                        : route('log.perangkat_hilang.index', ['q' => $hilang->barang->kode]),
                ])
                ->all(),
        ];
    }

    private function stokMenipis(): array
    {
        $query = BarangHabisPakai::query()->whereColumn('jumlah', '<=', 'minimal');

        return [
            'total' => $query->count(),
            'items' => $query->orderByRaw('jumlah - minimal')->orderBy('nama')->limit(self::BARIS)->get()
                ->map(fn (BarangHabisPakai $barang) => [
                    'judul' => $barang->nama,
                    'keterangan' => (float) $barang->jumlah.' '.$barang->satuan.' · minimal '.(float) $barang->minimal,
                    'url' => route('gudang.habis_pakai.index', ['q' => $barang->nama]),
                ])
                ->all(),
        ];
    }

    private function umur(CarbonInterface $tanggal): string
    {
        $hari = (int) $tanggal->diffInDays(today());

        return $hari <= 0 ? 'hari ini' : "{$hari} hari lalu";
    }
}
