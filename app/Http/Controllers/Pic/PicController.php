<?php

namespace App\Http\Controllers\Pic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pic\PicRequest;
use App\Models\PerangkatDaerah;
use App\Models\Pic;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PicController extends Controller
{
    private const PER_PAGE_OPTIONS = [5, 10, 25];

    /** Sort key => column. */
    private const SORTS = [
        'nama' => 'pics.nama',
        'telp' => 'pics.telp',
        'jabatan' => 'pics.jabatan',
        'perangkat_daerah' => 'perangkat_daerahs.nama',
    ];

    public function index(Request $request): Response
    {
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = 10;
        }

        $sortInput = (string) $request->input('sort', 'nama');
        $sort = array_key_exists($sortInput, self::SORTS) ? $sortInput : 'nama';
        $dir = $request->input('dir') === 'desc' ? 'desc' : 'asc';
        $q = trim((string) $request->input('q', ''));

        $perangkatDaerahs = PerangkatDaerah::query()
            ->orderBy('nama')
            ->get(['id', 'nama', 'kode_perangkat_daerah']);

        $pdId = (int) $request->input('perangkat_daerah', 0);
        if (! $perangkatDaerahs->contains('id', $pdId)) {
            $pdId = 0;
        }

        $paginator = Pic::query()
            ->select(
                'pics.*',
                'perangkat_daerahs.nama as perangkat_daerah_nama',
                'perangkat_daerahs.kode_perangkat_daerah as perangkat_daerah_kode',
            )
            ->leftJoin('perangkat_daerahs', 'perangkat_daerahs.id', '=', 'pics.perangkat_daerah_id')
            ->withExists('basts as punya_bast')
            ->when($pdId > 0, fn ($qb) => $qb->where('pics.perangkat_daerah_id', $pdId))
            ->when($q !== '', function ($qb) use ($q) {
                $like = '%'.addcslashes($q, '%_\\').'%';

                $qb->where(function ($w) use ($like) {
                    $w->where('pics.nama', 'like', $like)
                        ->orWhere('pics.nip', 'like', $like)
                        ->orWhere('pics.telp', 'like', $like)
                        ->orWhere('pics.jabatan', 'like', $like)
                        ->orWhere('perangkat_daerahs.nama', 'like', $like)
                        ->orWhere('perangkat_daerahs.kode_perangkat_daerah', 'like', $like);
                });
            })
            ->orderBy(self::SORTS[$sort], $dir)
            ->orderBy('pics.id')
            ->paginate($perPage);

        return Inertia::render('perangkat_daerah/Pic', [
            'pics' => [
                'data' => $paginator->getCollection()->map(fn (Pic $pic) => [
                    'id' => $pic->id,
                    'nama' => $pic->nama,
                    'nip' => $pic->nip,
                    'telp' => $pic->telp,
                    'jabatan' => $pic->jabatan,
                    'perangkat_daerah_id' => $pic->perangkat_daerah_id,
                    'perangkat_daerah_nama' => $pic->perangkat_daerah_nama,
                    'perangkat_daerah_kode' => $pic->perangkat_daerah_kode,
                    'can_delete' => ! $pic->punya_bast,
                ])->values(),
                'total' => $paginator->total(),
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
            ],
            'filters' => [
                'q' => $q,
                'sort' => $sort,
                'dir' => $dir,
                'perangkat_daerah' => $pdId > 0 ? (string) $pdId : '',
            ],
            'perangkatDaerahs' => $perangkatDaerahs->map(fn (PerangkatDaerah $pd) => [
                'id' => $pd->id,
                'nama' => $pd->nama,
                'kode' => $pd->kode_perangkat_daerah,
            ])->values(),
            // From the Perangkat Daerah page ("Tambah PIC"): open the create dialog on load.
            'tambah' => $request->boolean('tambah'),
        ]);
    }

    public function store(PicRequest $request): RedirectResponse
    {
        Pic::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'PIC ditambahkan.']);

        return back();
    }

    public function update(PicRequest $request, Pic $pic): RedirectResponse
    {
        $pic->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'PIC diperbarui.']);

        return back();
    }

    public function destroy(Pic $pic): RedirectResponse
    {
        // BAST history is never deleted, so a PIC named on any BAST stays.
        if ($pic->basts()->exists()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'PIC ini tercantum pada BAST dan tidak dapat dihapus.',
            ]);

            return back();
        }

        $pic->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'PIC dihapus.']);

        return back();
    }
}
