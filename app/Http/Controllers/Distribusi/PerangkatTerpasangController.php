<?php

namespace App\Http\Controllers\Distribusi;

use App\Http\Controllers\Controller;
use App\Models\DistribusiBarang;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PerangkatTerpasangController extends Controller
{
    private const PER_PAGE_OPTIONS = [5, 10, 25];

    public function index(Request $request): Response
    {
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = 10;
        }

        $paginator = DistribusiBarang::query()
            ->aktif()
            ->with([
                'barang.kategoriBarang:id,nama,icon',
                'barang.kondisi:id,kondisi',
                'perangkatDaerah:id,nama,kode_perangkat_daerah',
                'bastSerah:id,nomor_bast,pic_id,pihak_dua_nama',
                // The PIC may have been moved away (soft-deleted); the phone is still shown.
                'bastSerah.pic' => fn ($q) => $q->withTrashed()->select('id', 'telp'),
            ])
            ->orderBy('id')
            ->paginate($perPage);

        return Inertia::render('distribusi/PerangkatTerpasang', [
            'stays' => [
                'data' => $paginator->getCollection()->map(fn (DistribusiBarang $s) => [
                    'id' => $s->id,
                    'barang_id' => $s->barang_id,
                    'nama' => $s->barang->nama,
                    'serial' => $s->barang->serial,
                    'kode' => $s->barang->kode,
                    'kategori_nama' => $s->barang->kategoriBarang->nama,
                    'kategori_icon' => $s->barang->kategoriBarang->icon,
                    'kondisi_id' => $s->barang->kondisi_id,
                    'kondisi_nama' => $s->barang->kondisi->kondisi,
                    'perangkat_daerah_id' => $s->perangkat_daerah_id,
                    'perangkat_daerah_nama' => $s->perangkatDaerah->nama,
                    'lokasi_penempatan' => $s->lokasi_penempatan,
                    'pic_nama' => $s->bastSerah->pihak_dua_nama,
                    'pic_telp' => $s->bastSerah->pic?->telp,
                    'tanggal_serah' => $s->tanggal_serah?->toDateString(),
                    'bast_id' => $s->bast_serah_id,
                    'nomor_bast' => $s->bastSerah->nomor_bast,
                ])->values(),
                'total' => $paginator->total(),
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
            ],
        ]);
    }
}
