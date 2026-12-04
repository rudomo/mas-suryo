<?php

namespace App\Http\Controllers\Distribusi;

use App\Enums\StatusBast;
use App\Enums\TipeBast;
use App\Http\Controllers\Controller;
use App\Models\Bast;
use App\Models\DistribusiBarang;
use App\Models\PerangkatDaerah;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BastController extends Controller
{
    private const PER_PAGE_OPTIONS = [5, 10, 25];

    private const SORTS = ['tanggal', 'tipe', 'pd', 'pic', 'status'];

    public function index(Request $request): Response
    {
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = 10;
        }

        $sort = in_array($request->input('sort'), self::SORTS, true) ? $request->input('sort') : 'tanggal';
        $dir = in_array($request->input('dir'), ['asc', 'desc'], true)
            ? $request->input('dir')
            : ($sort === 'tanggal' ? 'desc' : 'asc');

        $q = trim((string) $request->input('q', ''));
        $tipe = TipeBast::tryFrom((string) $request->input('tipe'));
        $status = StatusBast::tryFrom((string) $request->input('status'));
        $pd = $request->integer('pd') ?: null;

        $query = Bast::query()
            ->with([
                'distribusiSerah.barang' => fn ($b) => $b->withTrashed()->select('id', 'nama'),
                'distribusiKembali.barang' => fn ($b) => $b->withTrashed()->select('id', 'nama'),
            ])
            ->when($tipe, fn ($qb) => $qb->where('tipe', $tipe->value))
            ->when($pd, fn ($qb) => $qb->where('perangkat_daerah_id', $pd))
            // Status is derived (see Bast::status()), so it is filtered on its source columns.
            ->when($status, fn ($qb) => match ($status) {
                StatusBast::Draft => $qb->whereNull('file_path')->whereNull('closed_at'),
                StatusBast::Terunggah => $qb->whereNotNull('file_path')->whereNull('closed_at'),
                StatusBast::Ditutup => $qb->whereNotNull('closed_at'),
            })
            ->when($q !== '', function ($qb) use ($q) {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $barangCocok = fn ($b) => $b->where(
                    fn ($x) => $x->where('nama', 'like', $like)
                        ->orWhere('serial', 'like', $like)
                        ->orWhere('kode', 'like', $like),
                );

                $qb->where(function ($w) use ($like, $barangCocok) {
                    $w->where('nomor_bast', 'like', $like)
                        ->orWhere('perangkat_daerah_nama', 'like', $like)
                        ->orWhere('pihak_dua_nama', 'like', $like)
                        ->orWhereHas('distribusiSerah.barang', $barangCocok)
                        ->orWhereHas('distribusiKembali.barang', $barangCocok);
                });
            });

        // Status is derived (see Bast::status()): draft 0, terunggah 1, ditutup 2.
        match ($sort) {
            'tanggal' => $query->orderBy('tanggal', $dir),
            'tipe' => $query->orderBy('tipe', $dir),
            'pd' => $query->orderBy('perangkat_daerah_nama', $dir),
            'pic' => $query->orderBy('pihak_dua_nama', $dir),
            'status' => $query->orderByRaw(
                'CASE WHEN closed_at IS NOT NULL THEN 2 WHEN file_path IS NOT NULL THEN 1 ELSE 0 END '.$dir,
            ),
        };

        if ($sort !== 'tanggal') {
            $query->orderByDesc('tanggal');
        }

        $paginator = $query->orderByDesc('id')->paginate($perPage);

        return Inertia::render('distribusi/Bast', [
            'basts' => [
                'data' => $paginator->getCollection()->map(function (Bast $b) {
                    // The device rows of a BAST depend on its type (see Bast::lines()).
                    $stays = $b->tipe === TipeBast::Penarikan
                        ? $b->distribusiKembali
                        : $b->distribusiSerah;

                    $names = $stays
                        ->map(fn (DistribusiBarang $s) => $s->barang?->nama)
                        ->filter()
                        ->values();

                    return [
                        'id' => $b->id,
                        'nomor_bast' => $b->nomor_bast,
                        'tanggal' => $b->tanggal?->toDateString(),
                        'tipe' => $b->tipe->value,
                        'tipe_label' => $b->tipe->label(),
                        'status' => $b->status()->value,
                        'status_label' => $b->status()->label(),
                        'perangkat_daerah_nama' => $b->perangkat_daerah_nama,
                        'pic_nama' => $b->pihak_dua_nama,
                        'jumlah_barang' => $stays->count(),
                        'barang_nama' => $names->take(2)->all(),
                    ];
                })->values(),
                'total' => $paginator->total(),
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
            ],
            'filters' => [
                'q' => $q,
                'tipe' => $tipe?->value ?? '',
                'pd' => $pd ? (string) $pd : '',
                'status' => $status?->value ?? '',
                'sort' => $sort,
                'dir' => $dir,
            ],
            'tipeOptions' => collect(TipeBast::cases())
                ->map(fn (TipeBast $t) => ['value' => $t->value, 'label' => $t->label()])
                ->values(),
            'statusOptions' => collect(StatusBast::cases())
                ->map(fn (StatusBast $s) => ['value' => $s->value, 'label' => $s->label()])
                ->values(),
            // Only perangkat daerah that have a BAST (soft-deleted ones included).
            'pdOptions' => PerangkatDaerah::query()
                ->withTrashed()
                ->whereIn('id', Bast::query()->select('perangkat_daerah_id'))
                ->orderBy('nama')
                ->get(['id', 'nama']),
        ]);
    }
}
