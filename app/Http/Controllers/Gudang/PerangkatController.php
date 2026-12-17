<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Controller;
use App\Http\Requests\Distribusi\HilangGudangRequest;
use App\Http\Requests\Gudang\PerangkatKondisiRequest;
use App\Http\Requests\Gudang\PerangkatRequest;
use App\Models\Barang;
use App\Models\KategoriBarang;
use App\Models\Kondisi;
use App\Models\RiwayatKondisi;
use App\Services\Distribusi\DistribusiException;
use App\Services\Distribusi\HilangService;
use App\Services\Distribusi\PasangOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PerangkatController extends Controller
{
    private const PER_PAGE_OPTIONS = [5, 10, 25];

    private const SORTS = ['nama', 'serial', 'lokasi', 'kondisi', 'tahun'];

    public function index(Request $request, PasangOptions $pasangOptions): Response
    {
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = 10;
        }

        $sort = in_array($request->input('sort'), self::SORTS, true) ? $request->input('sort') : 'nama';
        $dir = $request->input('dir') === 'desc' ? 'desc' : 'asc';
        $q = trim((string) $request->input('q', ''));
        $kategori = $request->integer('kategori') ?: null;
        $kondisi = $request->integer('kondisi') ?: null;
        $lokasi = trim((string) $request->input('lokasi', '')) ?: null;

        // A lost device lives only in Log > Barang Hilang until it is found again.
        // A lost device lives only in Log > Barang Hilang until it is found again; a Rusak Total device
        // lives only in Log > Kondisi Perangkat (it can still be restored from there).
        $tersembunyiIds = Kondisi::query()
            ->whereIn('kondisi', [Kondisi::HILANG, Kondisi::RUSAK_TOTAL])
            ->pluck('id')
            ->all();

        $query = Barang::query()
            ->diGudang()
            ->whereNotIn('kondisi_id', $tersembunyiIds)
            ->with(['kategoriBarang:id,nama,icon', 'kondisi:id,kondisi'])
            ->withExists(['distribusiBarangs', 'hilangs'])
            ->when($kategori, fn ($qb) => $qb->where('kategori_barang_id', $kategori))
            ->when($kondisi, fn ($qb) => $qb->where('kondisi_id', $kondisi))
            ->when($lokasi, fn ($qb) => $qb->where('lokasi', $lokasi))
            ->when($q !== '', function ($qb) use ($q) {
                $like = '%'.addcslashes($q, '%_\\').'%';

                $qb->where(function ($w) use ($like) {
                    $w->where('nama', 'like', $like)
                        ->orWhere('serial', 'like', $like)
                        ->orWhere('kode', 'like', $like)
                        ->orWhere('lokasi', 'like', $like)
                        ->orWhere('tahun', 'like', $like)
                        ->orWhereHas('kategoriBarang', fn ($k) => $k->where('nama', 'like', $like))
                        ->orWhereHas('kondisi', fn ($k) => $k->where('kondisi', 'like', $like));
                });
            });

        if ($sort === 'kondisi') {
            $query->orderBy(
                Kondisi::query()->select('kondisi')->whereColumn('kondisis.id', 'barangs.kondisi_id'),
                $dir,
            );
        } else {
            $query->orderBy($sort, $dir);
        }

        $paginator = $query->orderBy('barangs.id')->paginate($perPage);

        return Inertia::render('gudang/Perangkat', [
            'barangs' => [
                'data' => $paginator->getCollection()->map(fn (Barang $barang) => [
                    'id' => $barang->id,
                    'nama' => $barang->nama,
                    'serial' => $barang->serial,
                    'kode' => $barang->kode,
                    'tahun' => $barang->tahun,
                    'lokasi' => $barang->lokasi,
                    'catatan' => $barang->catatan,
                    'kategori_barang_id' => $barang->kategori_barang_id,
                    'kategori_nama' => $barang->kategoriBarang->nama,
                    'kategori_icon' => $barang->kategoriBarang->icon,
                    'kondisi_id' => $barang->kondisi_id,
                    'kondisi_nama' => $barang->kondisi->kondisi,
                    // Only a barang that was never distributed and never lost may be deleted.
                    'can_delete' => ! $barang->distribusi_barangs_exists && ! $barang->hilangs_exists,
                    // Only a device in kondisi Baik may be installed (a gudang device never has an open stay).
                    'can_pasang' => $barang->kondisi->kondisi === Kondisi::BAIK,
                ])->values(),
                'total' => $paginator->total(),
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
            ],
            'filters' => [
                'q' => $q,
                'kategori' => $kategori ? (string) $kategori : '',
                'kondisi' => $kondisi ? (string) $kondisi : '',
                'lokasi' => $lokasi ?? '',
                'sort' => $sort,
                'dir' => $dir,
            ],
            'kategoriOptions' => KategoriBarang::query()
                ->nonConsumable()
                ->orderBy('nama')
                ->get(['id', 'nama', 'icon']),
            // For the add and Ubah Kondisi dialogs (the add form must not offer Rusak Total).
            'kondisiOptions' => Kondisi::query()
                ->where('kondisi', '!=', Kondisi::HILANG)
                ->orderBy('id')
                ->get(['id', 'kondisi']),
            // For the Kondisi filter: only kondisi that can still appear in this list.
            'kondisiFilterOptions' => Kondisi::query()
                ->whereNotIn('id', $tersembunyiIds)
                ->orderBy('id')
                ->get(['id', 'kondisi']),
            'lokasiOptions' => Barang::query()
                ->diGudang()
                ->whereNotIn('kondisi_id', $tersembunyiIds)
                ->whereNotNull('lokasi')
                ->where('lokasi', '!=', '')
                ->distinct()
                ->orderBy('lokasi')
                ->pluck('lokasi'),
            // For the "Pasang" row action: only the devices on this page, only for people who may create a penyerahan.
            'pasangOptions' => $request->user()?->can('distribusi.create')
                ? $pasangOptions->build(
                    $paginator->getCollection()
                        ->filter(fn (Barang $barang) => $barang->kondisi->kondisi === Kondisi::BAIK)
                        ->pluck('id')
                        ->all(),
                )
                : null,
        ]);
    }

    public function store(PerangkatRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $barang = Barang::create($request->validated());

            RiwayatKondisi::create([
                'barang_id' => $barang->id,
                'perangkat_daerah_id' => null,
                'user_id' => $request->user()->id,
                'kondisi_sebelum_id' => null,
                'kondisi_sesudah_id' => $barang->kondisi_id,
                'tanggal_perubahan' => now(),
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Perangkat ditambahkan.']);

        return back();
    }

    public function update(PerangkatRequest $request, Barang $barang): RedirectResponse
    {
        if (! $barang->isDiGudang()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Perangkat sedang terpasang dan tidak dapat diubah dari halaman gudang.',
            ]);

            return back();
        }

        if ($barang->hilangAktif()->exists()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Perangkat dilaporkan hilang dan terkunci. Hanya admin yang dapat menandainya ditemukan dari Log Barang Hilang.',
            ]);

            return back();
        }

        $barang->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Perangkat diperbarui.']);

        return back();
    }

    /** Mengubah kondisi perangkat di gudang; dicatat di riwayat kondisi bersama catatannya. */
    public function kondisi(PerangkatKondisiRequest $request, Barang $barang): RedirectResponse
    {
        $kondisiBaru = $request->integer('kondisi_id');

        DB::transaction(function () use ($request, $barang, $kondisiBaru) {
            $barang = Barang::query()->lockForUpdate()->findOrFail($barang->id);

            if (! $barang->isDiGudang()) {
                throw ValidationException::withMessages([
                    'kondisi' => 'Perangkat sedang terpasang. Ubah kondisinya dari halaman Perangkat Terpasang.',
                ]);
            }

            if ($barang->hilangAktif()->exists()) {
                throw ValidationException::withMessages([
                    'kondisi' => 'Perangkat dilaporkan hilang dan terkunci.',
                ]);
            }

            if ((int) $barang->kondisi_id === $kondisiBaru) {
                throw ValidationException::withMessages([
                    'kondisi' => 'Kondisi baru sama dengan kondisi saat ini.',
                ]);
            }

            $kondisiSebelum = $barang->kondisi_id;

            $barang->update(['kondisi_id' => $kondisiBaru]);

            RiwayatKondisi::create([
                'barang_id' => $barang->id,
                'perangkat_daerah_id' => null,
                'user_id' => $request->user()->id,
                'kondisi_sebelum_id' => $kondisiSebelum,
                'kondisi_sesudah_id' => $kondisiBaru,
                'tanggal_perubahan' => now(),
                'catatan' => $request->validated('catatan'),
            ]);
        });

        $ke = Kondisi::query()->whereKey($kondisiBaru)->value('kondisi');

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $ke === Kondisi::RUSAK_TOTAL
                ? 'Kondisi perangkat diubah. Perangkat Rusak Total hanya tampil di Log Kondisi Perangkat.'
                : 'Kondisi perangkat diubah.',
        ]);

        return back();
    }

    public function destroy(Barang $barang): RedirectResponse
    {
        if ($barang->hilangs()->exists()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Perangkat pernah dilaporkan hilang dan tidak dapat dihapus.',
            ]);

            return back();
        }

        if (! $barang->isDiGudang() || $barang->distribusiBarangs()->exists()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Perangkat pernah didistribusikan dan tidak dapat dihapus.',
            ]);

            return back();
        }

        $barang->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Perangkat dihapus.']);

        return back();
    }

    /** Perangkat hilang di gudang: tanpa surat, langsung masuk Log > Barang Hilang. */
    public function hilang(HilangGudangRequest $request, Barang $barang, HilangService $hilang): RedirectResponse
    {
        try {
            $hilang->laporGudang($request->user(), [
                'barang_id' => $barang->id,
                'tanggal_hilang' => $request->validated('tanggal_hilang'),
                'kronologi' => $request->validated('kronologi'),
            ]);
        } catch (DistribusiException $e) {
            throw ValidationException::withMessages(['hilang' => $e->getMessage()]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Perangkat dilaporkan hilang dan dipindahkan ke Log Barang Hilang.',
        ]);

        return back();
    }
}
