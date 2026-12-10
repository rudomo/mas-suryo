<?php

namespace App\Http\Controllers\PerangkatDaerah;

use App\Http\Controllers\Controller;
use App\Http\Requests\PerangkatDaerah\PerangkatDaerahRequest;
use App\Models\PerangkatDaerah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PerangkatDaerahController extends Controller
{
    private const PER_PAGE_OPTIONS = [5, 10, 25];

    private const SORTS = ['nama', 'alamat', 'pics_count', 'barangs_count'];

    public function index(Request $request): Response
    {
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = 10;
        }

        $sort = in_array($request->input('sort'), self::SORTS, true) ? $request->input('sort') : 'nama';
        $dir = $request->input('dir') === 'desc' ? 'desc' : 'asc';
        $q = trim((string) $request->input('q', ''));

        $paginator = PerangkatDaerah::query()
            ->withCount(['pics', 'barangs'])
            ->withExists(['basts as punya_bast', 'distribusiBarangs as punya_distribusi'])
            ->when($q !== '', function ($qb) use ($q) {
                $like = '%'.addcslashes($q, '%_\\').'%';

                $qb->where(function ($w) use ($like) {
                    $w->where('kode_perangkat_daerah', 'like', $like)
                        ->orWhere('kode_surat', 'like', $like)
                        ->orWhere('nama', 'like', $like)
                        ->orWhere('alamat', 'like', $like);
                });
            })
            ->orderBy($sort, $dir)
            ->orderBy('perangkat_daerahs.id')
            ->paginate($perPage);

        return Inertia::render('perangkat_daerah/PerangkatDaerah', [
            'perangkatDaerahs' => [
                'data' => $paginator->getCollection()->map(fn (PerangkatDaerah $pd) => [
                    'id' => $pd->id,
                    'kode_perangkat_daerah' => $pd->kode_perangkat_daerah,
                    'kode_surat' => $pd->kode_surat,
                    'nama' => $pd->nama,
                    'alamat' => $pd->alamat,
                    'pics_count' => (int) $pd->pics_count,
                    'barangs_count' => (int) $pd->barangs_count,
                    'can_delete' => $this->canDelete($pd),
                ])->values(),
                'total' => $paginator->total(),
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
            ],
            'filters' => [
                'q' => $q,
                'sort' => $sort,
                'dir' => $dir,
            ],
        ]);
    }

    public function store(PerangkatDaerahRequest $request): RedirectResponse
    {
        PerangkatDaerah::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Perangkat daerah ditambahkan.']);

        return back();
    }

    public function update(PerangkatDaerahRequest $request, PerangkatDaerah $perangkatDaerah): RedirectResponse
    {
        $perangkatDaerah->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Perangkat daerah diperbarui.']);

        return back();
    }

    public function destroy(PerangkatDaerah $perangkatDaerah): RedirectResponse
    {
        if (! $this->canDelete($perangkatDaerah)) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Perangkat daerah masih memiliki PIC, perangkat, BAST, atau riwayat distribusi dan tidak dapat dihapus.',
            ]);

            return back();
        }

        $perangkatDaerah->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Perangkat daerah dihapus.']);

        return back();
    }

    /** No active PIC, no barang located there, and no BAST or distribusi history. */
    private function canDelete(PerangkatDaerah $pd): bool
    {
        return ! $pd->pics()->exists()
            && ! $pd->barangs()->exists()
            && ! $pd->basts()->exists()
            && ! $pd->distribusiBarangs()->exists();
    }
}
