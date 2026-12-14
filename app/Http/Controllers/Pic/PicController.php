<?php

namespace App\Http\Controllers\Pic;

use App\Http\Controllers\Controller;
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
        'nama' => 'users.name',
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

        $status = in_array($request->input('status'), ['aktif', 'nonaktif'], true)
            ? (string) $request->input('status')
            : '';

        $perangkatDaerahs = PerangkatDaerah::query()
            ->orderBy('nama')
            ->get(['id', 'nama', 'kode_perangkat_daerah']);

        $pdId = (int) $request->input('perangkat_daerah', 0);
        if (! $perangkatDaerahs->contains('id', $pdId)) {
            $pdId = 0;
        }

        // Soft-deleted PICs (no longer in the PD) are included as "nonaktif": the audit history.
        $paginator = Pic::withTrashed()
            ->select(
                'pics.*',
                'users.name as nama',
                'perangkat_daerahs.nama as perangkat_daerah_nama',
                'perangkat_daerahs.kode_perangkat_daerah as perangkat_daerah_kode',
            )
            ->leftJoin('users', 'users.id', '=', 'pics.user_id')
            ->leftJoin('perangkat_daerahs', 'perangkat_daerahs.id', '=', 'pics.perangkat_daerah_id')
            ->withExists('basts as punya_bast')
            ->when($pdId > 0, fn ($qb) => $qb->where('pics.perangkat_daerah_id', $pdId))
            ->when($status === 'aktif', fn ($qb) => $qb->whereNull('pics.deleted_at'))
            ->when($status === 'nonaktif', fn ($qb) => $qb->whereNotNull('pics.deleted_at'))
            ->when($q !== '', function ($qb) use ($q) {
                $like = '%'.addcslashes($q, '%_\\').'%';

                $qb->where(function ($w) use ($like) {
                    $w->where('users.name', 'like', $like)
                        ->orWhere('pics.nip', 'like', $like)
                        ->orWhere('pics.telp', 'like', $like)
                        ->orWhere('pics.jabatan', 'like', $like)
                        ->orWhere('pics.unit', 'like', $like)
                        ->orWhere('perangkat_daerahs.nama', 'like', $like)
                        ->orWhere('perangkat_daerahs.kode_perangkat_daerah', 'like', $like);
                });
            })
            ->orderByRaw('pics.deleted_at is not null') // aktif first, always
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
                    'unit' => $pic->unit,
                    'perangkat_daerah_id' => $pic->perangkat_daerah_id,
                    'perangkat_daerah_nama' => $pic->perangkat_daerah_nama,
                    'perangkat_daerah_kode' => $pic->perangkat_daerah_kode,
                    'status' => $pic->trashed() ? 'nonaktif' : 'aktif',
                    'nonaktif_sejak' => $pic->deleted_at?->toIso8601String(),
                    'can_delete' => ! $pic->trashed() && ! $pic->punya_bast,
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
                'status' => $status,
            ],
            'perangkatDaerahs' => $perangkatDaerahs->map(fn (PerangkatDaerah $pd) => [
                'id' => $pd->id,
                'nama' => $pd->nama,
                'kode' => $pd->kode_perangkat_daerah,
            ])->values(),
            // From the Perangkat Daerah page ("Undang PIC"): open the invite dialog on load.
            'undang' => $request->boolean('undang'),
        ]);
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
