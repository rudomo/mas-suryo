<?php

namespace App\Http\Controllers\Log;

use App\Http\Controllers\Controller;
use App\Http\Requests\Distribusi\TemukanSetelahSelesaiRequest;
use App\Models\Barang;
use App\Models\BarangHilang;
use App\Models\Bast;
use App\Models\Kondisi;
use App\Models\PerangkatDaerah;
use App\Services\Distribusi\DistribusiException;
use App\Services\Distribusi\HilangService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Log > Barang Hilang: kehilangan di gudang (tanpa surat) dan kehilangan di perangkat daerah yang
 * suratnya sudah Selesai. Draft/Terunggah tidak pernah tampil di sini.
 */
class PerangkatHilangController extends Controller
{
    private const PER_PAGE_OPTIONS = [5, 10, 25];

    private const SORTS = ['tanggal', 'barang', 'di', 'status'];

    public function index(Request $request): Response
    {
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = 10;
        }

        $sort = in_array($request->input('sort'), self::SORTS, true) ? $request->input('sort') : 'tanggal';
        $dir = $request->input('dir') === 'asc' ? 'asc' : 'desc';
        $q = trim((string) $request->input('q', ''));
        $di = $this->diOrNull($request->input('di'));
        $status = in_array($request->input('status'), ['hilang', 'ditemukan'], true) ? $request->input('status') : null;
        $bisaTandai = (bool) $request->user()?->can('hilang.update');

        $query = $this->terlihat()
            ->with([
                'barang' => fn ($b) => $b->with('kategoriBarang:id,nama'),
                'bast:id,nomor_bast,nomor_sementara',
                'perangkatDaerah:id,nama,kode_perangkat_daerah',
                'kondisiDitemukan:id,kondisi',
                'penemu:id,name',
                'barang' => fn ($b) => $b->with('kategoriBarang:id,nama,icon'),
                'bast:id,nomor_bast,nomor_sementara',
                'perangkatDaerah:id,nama,kode_perangkat_daerah',
                'kondisiDitemukan:id,kondisi',
                'penemu:id,name',
                'pencatat:id,name',
            ])
            ->when($di === 'gudang', fn ($qb) => $qb->whereNull('barang_hilangs.perangkat_daerah_id'))
            ->when(is_int($di), fn ($qb) => $qb->where('barang_hilangs.perangkat_daerah_id', $di))
            ->when($status === 'hilang', fn ($qb) => $qb->where('barang_hilangs.aktif', 1))
            ->when($status === 'ditemukan', fn ($qb) => $qb->whereNull('barang_hilangs.aktif'))
            ->when($q !== '', function ($qb) use ($q) {
                $like = '%'.addcslashes($q, '%_\\').'%';

                $qb->where(function ($w) use ($like) {
                    $w->where('barang_hilangs.lokasi', 'like', $like)
                        ->orWhere('barang_hilangs.kronologi', 'like', $like)
                        ->orWhereHas('barang', fn ($b) => $b->withTrashed()->where(function ($x) use ($like) {
                            $x->where('nama', 'like', $like)
                                ->orWhere('serial', 'like', $like)
                                ->orWhere('kode', 'like', $like)
                                ->orWhereHas('kategoriBarang', fn ($k) => $k->where('nama', 'like', $like));
                        }))
                        ->orWhereHas('perangkatDaerah', fn ($p) => $p->withTrashed()->where(function ($x) use ($like) {
                            $x->where('nama', 'like', $like)->orWhere('kode_perangkat_daerah', 'like', $like);
                        }))
                        ->orWhereHas('bast', fn ($b) => $b->where('nomor_bast', 'like', $like));
                });
            });

        match ($sort) {
            'barang' => $query->orderBy(
                Barang::withTrashed()->select('nama')->whereColumn('barangs.id', 'barang_hilangs.barang_id'),
                $dir,
            ),
            'di' => $query->orderBy(
                PerangkatDaerah::withTrashed()
                    ->selectRaw('COALESCE(kode_perangkat_daerah, nama)')
                    ->whereColumn('perangkat_daerahs.id', 'barang_hilangs.perangkat_daerah_id'),
                $dir,
            ),
            'status' => $query->orderByRaw('COALESCE(barang_hilangs.aktif, 0) '.$dir),
            default => $query->orderBy('barang_hilangs.tanggal_hilang', $dir),
        };

        $paginator = $query->orderBy('barang_hilangs.id', $dir)->paginate($perPage);

        return Inertia::render('log/PerangkatHilang', [
            'hilangs' => [
                'data' => $paginator->getCollection()->map(fn (BarangHilang $h) => $this->baris($h, $bisaTandai))->values(),
                'total' => $paginator->total(),
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
            ],
            'totalAll' => $this->terlihat()->count(),
            'filters' => [
                'q' => $q,
                'di' => $di === null ? '' : (string) $di,
                'status' => $status ?? '',
                'sort' => $sort,
                'dir' => $dir,
            ],
            'diOptions' => $this->diOptions(),
            'kondisiOptions' => Kondisi::query()
                ->where('kondisi', '!=', Kondisi::HILANG)
                ->orderBy('id')
                ->get(['id', 'kondisi']),
        ]);
    }

    /** Ditemukan sesudah surat Selesai, atau untuk kehilangan di gudang. Hanya admin (hilang.update). */
    public function ditemukan(TemukanSetelahSelesaiRequest $request, BarangHilang $hilang, HilangService $service): RedirectResponse
    {
        try {
            $service->temukanSetelahSelesai($hilang, $request->user(), [
                'tanggal' => $request->validated('tanggal'),
                'kondisi_id' => $request->validated('kondisi_id'),
                'catatan' => $request->validated('catatan'),
            ]);
        } catch (DistribusiException $e) {
            throw ValidationException::withMessages(['ditemukan' => $e->getMessage()]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Perangkat ditandai ditemukan dan dikembalikan ke gudang.',
        ]);

        return back();
    }

    /** Baris yang boleh tampil: kehilangan di gudang, atau surat kehilangannya sudah Selesai/Kadaluarsa. */
    private function terlihat(): Builder
    {
        return BarangHilang::query()->where(function (Builder $w) {
            $w->whereNull('barang_hilangs.bast_id')
                ->orWhereIn('barang_hilangs.bast_id', Bast::query()->select('id')->whereNotNull('closed_at'));
        });
    }

    /** @return array<string, mixed> */
    private function baris(BarangHilang $h, bool $bisaTandai): array
    {
        $barang = $h->barang;
        $pd = $h->perangkatDaerah;
        $ditemukan = $h->sudahDitemukan();

        return [
            'id' => $h->id,
            'barang_nama' => $barang->nama,
            'barang_kode' => $barang->kode,
            'barang_serial' => $barang->serial,
            'kategori_nama' => $barang->kategoriBarang?->nama,
            'kategori_icon' => $barang->kategoriBarang?->icon,
            'perangkat_daerah_id' => $h->perangkat_daerah_id,
            'hilang_di' => $pd === null ? 'Gudang' : ($pd->kode_perangkat_daerah ?: $pd->nama),
            'hilang_di_nama' => $pd?->nama,
            'tanggal_hilang' => $h->tanggal_hilang->toDateString(),
            'lokasi' => $h->lokasi,
            'kronologi' => $h->kronologi,
            'bast_id' => $h->bast_id,
            'nomor_surat' => $h->bast && ! $h->bast->nomor_sementara ? $h->bast->nomor_bast : null,
            'ditemukan' => $ditemukan,
            'ditemukan_at' => $h->ditemukan_at?->toDateString(),
            'kondisi_ditemukan' => $h->kondisiDitemukan?->kondisi,
            'catatan_ditemukan' => $h->catatan_ditemukan,
            'ditemukan_oleh' => $h->penemu?->name,
                        'dicatat_oleh' => $h->pencatat?->name,
            'kondisi_sebelum_id' => $h->kondisi_sebelum_id,
            'bisa_ditemukan' => $bisaTandai && ! $ditemukan,
        ];
    }

    /** 'gudang', an id, or null. */
    private function diOrNull(mixed $value): string|int|null
    {
        if ($value === 'gudang') {
            return 'gudang';
        }

        if (is_string($value) && ctype_digit($value) && (int) $value > 0) {
            return (int) $value;
        }

        return null;
    }

    /**
     * "Gudang" plus only the PDs that have rows in the log.
     *
     * @return list<array{value: string, label: string}>
     */
    private function diOptions(): array
    {
        $options = [];

        if ($this->terlihat()->whereNull('barang_hilangs.perangkat_daerah_id')->exists()) {
            $options[] = ['value' => 'gudang', 'label' => 'Gudang'];
        }

        $pds = PerangkatDaerah::withTrashed()
            ->whereIn('id', $this->terlihat()->whereNotNull('barang_hilangs.perangkat_daerah_id')->select('barang_hilangs.perangkat_daerah_id'))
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
}
