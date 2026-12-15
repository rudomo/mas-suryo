<?php

namespace App\Services\Distribusi;

use App\Enums\TipeBast;
use App\Models\Barang;
use App\Models\Bast;
use App\Models\Kondisi;
use App\Models\PerangkatDaerah;
use App\Models\Pic;

/**
 * Lists for the Pasang dialog: devices that may be installed (gudang, kondisi Baik), and all
 * perangkat daerah with whether they have an active PIC and their Draft penyerahan BASTs
 * (the device can be added to one of those instead of a new BAST).
 */
class PasangOptions
{
    /**
     * @param  array<int, int>|null  $barangIds  Limit the devices to these ids (null = every installable device).
     * @return array{barangs: mixed, perangkatDaerahs: mixed}
     */
    public function build(?array $barangIds = null): array
    {
        // Soft-deleted PICs (placement ended) are excluded by the model's scope.
        $pdDenganPic = Pic::query()->pluck('perangkat_daerah_id')->unique()->flip();

        $drafts = Bast::query()
            ->where('tipe', TipeBast::Penyerahan->value)
            ->whereNull('closed_at')
            ->whereNull('file_path')
            ->withCount('distribusiSerah')
            ->orderByDesc('id')
            ->get(['id', 'nomor_bast', 'tanggal', 'perangkat_daerah_id'])
            ->groupBy('perangkat_daerah_id');

        return [
            'barangs' => Barang::query()
                ->diGudang()
                ->whereHas('kondisi', fn ($k) => $k->where('kondisi', Kondisi::BAIK))
                ->whereDoesntHave('distribusiAktif')
                ->when($barangIds !== null, fn ($q) => $q->whereKey($barangIds))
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
            'perangkatDaerahs' => PerangkatDaerah::query()
                ->orderBy('nama')
                ->get(['id', 'nama', 'kode_perangkat_daerah'])
                ->map(fn (PerangkatDaerah $p) => [
                    'id' => $p->id,
                    'nama' => $p->nama,
                    'kode' => $p->kode_perangkat_daerah,
                    'punya_pic' => $pdDenganPic->has($p->id),
                    'drafts' => ($drafts[$p->id] ?? collect())->map(fn (Bast $b) => [
                        'id' => $b->id,
                        'nomor_bast' => $b->nomor_bast,
                        'tanggal' => $b->tanggal?->toDateString(),
                        'jumlah' => (int) $b->distribusi_serah_count,
                    ])->values(),
                ])
                ->values(),
        ];
    }
}
