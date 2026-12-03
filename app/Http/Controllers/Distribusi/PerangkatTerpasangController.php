<?php

namespace App\Http\Controllers\Distribusi;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\Bast;
use App\Models\DistribusiBarang;
use App\Models\Kondisi;
use App\Models\PerangkatDaerah;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PerangkatTerpasangController extends Controller
{
    private const PER_PAGE_OPTIONS = [5, 10, 25];

    private const SORTS = ['nama', 'pd', 'pic', 'kondisi', 'tanggal'];

    public function index(Request $request): Response
    {
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = 10;
        }

        $sort = in_array($request->input('sort'), self::SORTS, true) ? $request->input('sort') : 'nama';
        $dir = $request->input('dir') === 'desc' ? 'desc' : 'asc';

        $query = DistribusiBarang::query()
            ->aktif()
            ->with([
                'barang.kategoriBarang:id,nama,icon',
                'barang.kondisi:id,kondisi',
                'perangkatDaerah:id,nama,kode_perangkat_daerah',
                'bastSerah:id,nomor_bast,pic_id,pihak_dua_nama',
                // The PIC may have been moved away (soft-deleted); the phone is still shown.
                'bastSerah.pic' => fn ($q) => $q->withTrashed()->select('id', 'telp'),
            ]);

        match ($sort) {
            'nama' => $query->orderBy(
                Barang::query()->select('nama')->whereColumn('barangs.id', 'distribusi_barangs.barang_id'),
                $dir,
            ),
            'pd' => $query->orderBy(
                PerangkatDaerah::query()->select('nama')->whereColumn('perangkat_daerahs.id', 'distribusi_barangs.perangkat_daerah_id'),
                $dir,
            ),
            'pic' => $query->orderBy(
                Bast::query()->select('pihak_dua_nama')->whereColumn('basts.id', 'distribusi_barangs.bast_serah_id'),
                $dir,
            ),
            'kondisi' => $query->orderBy(
                Kondisi::query()->select('kondisi')->whereIn(
                    'kondisis.id',
                    Barang::query()->select('kondisi_id')->whereColumn('barangs.id', 'distribusi_barangs.barang_id'),
                ),
                $dir,
            ),
            'tanggal' => $query->orderBy('distribusi_barangs.tanggal_serah', $dir),
        };

        $paginator = $query->orderBy('distribusi_barangs.id')->paginate($perPage);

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
            'filters' => [
                'sort' => $sort,
                'dir' => $dir,
            ],
        ]);
    }
}
