<?php

namespace App\Http\Controllers\Log;

use App\Enums\TipeStok;
use App\Http\Controllers\Controller;
use App\Models\BarangHabisPakai;
use App\Models\StokMutasi;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StokMutasiController extends Controller
{
    private const PER_PAGE_OPTIONS = [5, 10, 25];

    private const SORTS = ['tanggal', 'barang', 'tipe', 'jumlah', 'user'];

    /** keluar counts as negative, so sorting by jumlah follows the sign shown on screen. */
    private const SIGNED_JUMLAH_SQL = "CASE WHEN stok_mutasis.tipe = 'keluar' THEN -stok_mutasis.jumlah ELSE stok_mutasis.jumlah END";

    public function index(Request $request): Response
    {
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = 10;
        }

        $sort = in_array($request->input('sort'), self::SORTS, true) ? $request->input('sort') : 'tanggal';
        $dir = $request->input('dir') === 'asc' ? 'asc' : 'desc';
        $q = trim((string) $request->input('q', ''));
        $barang = $request->integer('barang') ?: null;
        $tipe = TipeStok::tryFrom((string) $request->input('tipe'))?->value;
        $dari = $this->dateOrNull($request->input('dari'));
        $sampai = $this->dateOrNull($request->input('sampai'));

        $query = StokMutasi::query()
            ->with([
                'barangHabisPakai' => fn ($b) => $b->withTrashed()->with('kategoriBarang:id,nama'),
                'user:id,name',
            ])
            ->when($barang, fn ($qb) => $qb->where('barang_habis_pakai_id', $barang))
            ->when($tipe, fn ($qb) => $qb->where('tipe', $tipe))
            ->when($dari, fn ($qb) => $qb->whereDate('tanggal', '>=', $dari))
            ->when($sampai, fn ($qb) => $qb->whereDate('tanggal', '<=', $sampai))
            ->when($q !== '', function ($qb) use ($q) {
                $like = '%'.addcslashes($q, '%_\\').'%';

                $qb->where(function ($w) use ($like) {
                    $w->where('catatan', 'like', $like)
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $like))
                        ->orWhereHas('barangHabisPakai', fn ($b) => $b->withTrashed()->where(function ($x) use ($like) {
                            $x->where('nama', 'like', $like)
                                ->orWhere('kode', 'like', $like)
                                ->orWhere('satuan', 'like', $like)
                                ->orWhereHas('kategoriBarang', fn ($k) => $k->where('nama', 'like', $like));
                        }));
                });
            });

        match ($sort) {
            'barang' => $query->orderBy(
                BarangHabisPakai::withTrashed()->select('nama')
                    ->whereColumn('barang_habis_pakais.id', 'stok_mutasis.barang_habis_pakai_id'),
                $dir,
            ),
            'user' => $query->orderBy(
                User::query()->select('name')->whereColumn('users.id', 'stok_mutasis.user_id'),
                $dir,
            ),
            'jumlah' => $query->orderByRaw(self::SIGNED_JUMLAH_SQL.' '.$dir),
            default => $query->orderBy($sort, $dir),
        };

        $paginator = $query->orderBy('stok_mutasis.id', $dir)->paginate($perPage);

        return Inertia::render('log/StokMutasi', [
            'mutasis' => [
                'data' => $paginator->getCollection()->map(function (StokMutasi $mutasi) {
                    $barang = $mutasi->barangHabisPakai;

                    return [
                        'id' => $mutasi->id,
                        'tanggal' => $mutasi->tanggal->toDateString(),
                        'tipe' => $mutasi->tipe->value,
                        'jumlah' => (float) $mutasi->jumlah,
                        'catatan' => $mutasi->catatan,
                        'barang_nama' => $barang->nama,
                        'barang_dihapus' => $barang->trashed(),
                        'kategori_nama' => $barang->kategoriBarang->nama,
                        'satuan' => $barang->satuan,
                        'lokasi_simpan' => $barang->lokasi_simpan,
                        'user_nama' => $mutasi->user->name,
                    ];
                })->values(),
                'total' => $paginator->total(),
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
            ],
            'totalAll' => StokMutasi::query()->count(),
            'filters' => [
                'q' => $q,
                'barang' => $barang ? (string) $barang : '',
                'tipe' => $tipe ?? '',
                'dari' => $dari ?? '',
                'sampai' => $sampai ?? '',
                'sort' => $sort,
                'dir' => $dir,
            ],
            // Includes soft-deleted barang, so their history can still be filtered.
            'barangOptions' => BarangHabisPakai::withTrashed()
                ->orderBy('nama')
                ->get(['id', 'nama', 'satuan', 'deleted_at'])
                ->map(fn (BarangHabisPakai $b) => [
                    'id' => $b->id,
                    'label' => $b->nama.' ('.$b->satuan.')'.($b->trashed() ? ' - dihapus' : ''),
                ])
                ->values(),
        ]);
    }

    /** Accepts only a real calendar date written as YYYY-MM-DD. */
    private function dateOrNull(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m)) {
            return null;
        }

        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $value : null;
    }
}
