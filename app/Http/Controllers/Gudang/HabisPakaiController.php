<?php

namespace App\Http\Controllers\Gudang;

use App\Enums\TipeStok;
use App\Http\Controllers\Controller;
use App\Http\Requests\Gudang\HabisPakaiRequest;
use App\Http\Requests\Gudang\StokMutasiRequest;
use App\Models\BarangHabisPakai;
use App\Models\KategoriBarang;
use App\Models\StokMutasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class HabisPakaiController extends Controller
{
    private const PER_PAGE_OPTIONS = [5, 10, 25];

    private const SORTS = ['nama', 'jumlah', 'minimal', 'lokasi', 'status'];

    private const STATUSES = ['aman', 'menipis', 'habis'];

    private const DEFAULT_SATUAN = ['Pcs', 'Box', 'Roll', 'Meter', 'Pack', 'Unit', 'Set'];

    /** Same rule as BarangHabisPakai::status: Habis (0), Menipis (1), Aman (2). */
    private const STATUS_ORDER_SQL = 'CASE WHEN barang_habis_pakais.jumlah <= 0 THEN 0 WHEN barang_habis_pakais.jumlah <= barang_habis_pakais.minimal THEN 1 ELSE 2 END';

    public function index(Request $request): Response
    {
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = 10;
        }

        $sort = in_array($request->input('sort'), self::SORTS, true) ? $request->input('sort') : 'nama';
        $dir = $request->input('dir') === 'desc' ? 'desc' : 'asc';
        $q = trim((string) $request->input('q', ''));
        $kategori = $request->integer('kategori') ?: null;
        $lokasi = trim((string) $request->input('lokasi', '')) ?: null;
        $status = in_array($request->input('status'), self::STATUSES, true) ? $request->input('status') : null;

        $query = BarangHabisPakai::query()
            ->with('kategoriBarang:id,nama,icon')
            // "Used" = has a keluar or koreksi mutasi. Initial and added stock (masuk) do not count.
            ->withExists(['stokMutasis as dipakai' => fn ($qb) => $qb->whereIn('tipe', [
                TipeStok::Keluar->value,
                TipeStok::Koreksi->value,
            ])])
            ->when($kategori, fn ($qb) => $qb->where('kategori_barang_id', $kategori))
            ->when($lokasi, fn ($qb) => $qb->where('lokasi_simpan', $lokasi))
            ->when($status === 'habis', fn ($qb) => $qb->where('jumlah', '<=', 0))
            ->when($status === 'menipis', fn ($qb) => $qb->where('jumlah', '>', 0)->whereColumn('jumlah', '<=', 'minimal'))
            ->when($status === 'aman', fn ($qb) => $qb->where('jumlah', '>', 0)->whereColumn('jumlah', '>', 'minimal'))
            ->when($q !== '', function ($qb) use ($q) {
                $like = '%'.addcslashes($q, '%_\\').'%';

                $qb->where(function ($w) use ($like) {
                    $w->where('nama', 'like', $like)
                        ->orWhere('kode', 'like', $like)
                        ->orWhere('satuan', 'like', $like)
                        ->orWhere('lokasi_simpan', 'like', $like)
                        ->orWhereHas('kategoriBarang', fn ($k) => $k->where('nama', 'like', $like));
                });
            });

        if ($sort === 'status') {
            $query->orderByRaw(self::STATUS_ORDER_SQL.' '.$dir);
        } else {
            $column = $sort === 'lokasi' ? 'lokasi_simpan' : $sort;
            $query->orderBy($column, $dir);
        }

        $paginator = $query->orderBy('barang_habis_pakais.id')->paginate($perPage);

        return Inertia::render('gudang/HabisPakai', [
            'barangs' => [
                'data' => $paginator->getCollection()->map(fn (BarangHabisPakai $barang) => [
                    'id' => $barang->id,
                    'kode' => $barang->kode,
                    'nama' => $barang->nama,
                    'satuan' => $barang->satuan,
                    'jumlah' => (float) $barang->jumlah,
                    'minimal' => (float) $barang->minimal,
                    'lokasi_simpan' => $barang->lokasi_simpan,
                    'kategori_barang_id' => $barang->kategori_barang_id,
                    'kategori_nama' => $barang->kategoriBarang->nama,
                    'kategori_icon' => $barang->kategoriBarang->icon,
                    'status' => $barang->status,
                    // Only a barang that was never used (keluar / koreksi) may be deleted.
                    'can_delete' => ! $barang->getAttribute('dipakai'),
                ])->values(),
                'total' => $paginator->total(),
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
            ],
            'filters' => [
                'q' => $q,
                'kategori' => $kategori ? (string) $kategori : '',
                'status' => $status ?? '',
                'lokasi' => $lokasi ?? '',
                'sort' => $sort,
                'dir' => $dir,
            ],
            'kategoriOptions' => KategoriBarang::query()
                ->consumable()
                ->orderBy('nama')
                ->get(['id', 'nama', 'icon']),
            'lokasiOptions' => BarangHabisPakai::query()
                ->whereNotNull('lokasi_simpan')
                ->where('lokasi_simpan', '!=', '')
                ->distinct()
                ->orderBy('lokasi_simpan')
                ->pluck('lokasi_simpan'),
            'satuanOptions' => collect(self::DEFAULT_SATUAN)
                ->merge(BarangHabisPakai::query()->distinct()->pluck('satuan'))
                ->unique(fn (string $satuan) => mb_strtolower($satuan))
                ->sort(SORT_NATURAL | SORT_FLAG_CASE)
                ->values(),
        ]);
    }

    public function store(HabisPakaiRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $data = $request->validated();
            $barang = BarangHabisPakai::create($data);

            // The initial stock is the first masuk mutasi, so jumlah always matches the log.
            if ((float) $data['jumlah'] > 0) {
                StokMutasi::create([
                    'barang_habis_pakai_id' => $barang->id,
                    'tipe' => TipeStok::Masuk,
                    'jumlah' => $data['jumlah'],
                    'tanggal' => now()->toDateString(),
                    'user_id' => $request->user()->id,
                    'catatan' => 'Stok awal',
                ]);
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Barang habis pakai ditambahkan.']);

        return back();
    }

    public function update(HabisPakaiRequest $request, BarangHabisPakai $barangHabisPakai): RedirectResponse
    {
        // jumlah is not validated on update, so the stock cannot change here.
        $barangHabisPakai->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Barang habis pakai diperbarui.']);

        return back();
    }

    public function destroy(BarangHabisPakai $barangHabisPakai): RedirectResponse
    {
        $dipakai = $barangHabisPakai->stokMutasis()
            ->whereIn('tipe', [TipeStok::Keluar->value, TipeStok::Koreksi->value])
            ->exists();

        if ($dipakai) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Barang sudah pernah dipakai atau dikoreksi dan tidak dapat dihapus.',
            ]);

            return back();
        }

        $barangHabisPakai->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Barang habis pakai dihapus.']);

        return back();
    }

    /** Tambah (masuk), pakai (keluar) or koreksi (+/-): one mutasi row and the new jumlah, atomically. */
    public function mutasi(StokMutasiRequest $request, BarangHabisPakai $barangHabisPakai): RedirectResponse
    {
        $data = $request->validated();
        $tipe = TipeStok::from($data['tipe']);
        $jumlah = (float) $data['jumlah'];
        $delta = $tipe === TipeStok::Keluar ? -$jumlah : $jumlah;

        DB::transaction(function () use ($request, $barangHabisPakai, $data, $tipe, $jumlah, $delta) {
            $barang = BarangHabisPakai::query()->lockForUpdate()->findOrFail($barangHabisPakai->id);
            $stokBaru = round((float) $barang->jumlah + $delta, 2);

            if ($stokBaru < 0) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Stok tidak mencukupi. Stok saat ini: '.$this->formatJumlah((float) $barang->jumlah).' '.$barang->satuan.'.',
                ]);
            }

            StokMutasi::create([
                'barang_habis_pakai_id' => $barang->id,
                'tipe' => $tipe,
                'jumlah' => $jumlah,
                'tanggal' => now()->toDateString(),
                'user_id' => $request->user()->id,
                'catatan' => $data['catatan'] ?? null,
            ]);

            $barang->update(['jumlah' => $stokBaru]);
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => match ($tipe) {
                TipeStok::Masuk => 'Stok ditambah.',
                TipeStok::Keluar => 'Stok dikurangi.',
                TipeStok::Koreksi => 'Koreksi stok dicatat.',
            },
        ]);

        return back();
    }

    private function formatJumlah(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',');
    }
}
