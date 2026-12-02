<?php

namespace App\Http\Controllers\Pic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pic\PicInviteRequest;
use App\Models\PerangkatDaerah;
use App\Models\PicInvite;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PicInviteController extends Controller
{
    private const PER_PAGE_OPTIONS = [5, 10, 25];

    private const STATUSES = ['aktif', 'kedaluwarsa', 'disetujui', 'ditolak', 'dicabut'];

    /** Sort key => column. */
    private const SORTS = [
        'perangkat_daerah' => 'perangkat_daerahs.nama',
        'created_at' => 'pic_invites.created_at',
        'valid_until' => 'pic_invites.valid_until',
        'creator' => 'creators.name',
    ];

    public function index(Request $request): Response
    {
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = 10;
        }

        $sortInput = (string) $request->input('sort', 'created_at');
        $sort = array_key_exists($sortInput, self::SORTS) ? $sortInput : 'created_at';
        $dir = $request->input('dir') === 'asc' ? 'asc' : 'desc';
        $q = trim((string) $request->input('q', ''));

        $status = (string) $request->input('status', '');
        if (! in_array($status, self::STATUSES, true)) {
            $status = '';
        }

        $perangkatDaerahs = PerangkatDaerah::query()
            ->orderBy('nama')
            ->get(['id', 'nama', 'kode_perangkat_daerah']);

        $pdId = (int) $request->input('perangkat_daerah', 0);
        if (! $perangkatDaerahs->contains('id', $pdId)) {
            $pdId = 0;
        }

        $paginator = PicInvite::query()
            ->select(
                'pic_invites.*',
                'perangkat_daerahs.nama as perangkat_daerah_nama',
                'perangkat_daerahs.kode_perangkat_daerah as perangkat_daerah_kode',
                'creators.name as creator_name',
            )
            ->leftJoin('perangkat_daerahs', 'perangkat_daerahs.id', '=', 'pic_invites.perangkat_daerah_id')
            ->leftJoin('users as creators', 'creators.id', '=', 'pic_invites.created_by')
            ->with('pic.user:id,name')
            ->when($pdId > 0, fn ($qb) => $qb->where('pic_invites.perangkat_daerah_id', $pdId))
            ->when($status !== '', fn ($qb) => $this->applyStatus($qb, $status))
            ->when($q !== '', function ($qb) use ($q) {
                $like = '%'.addcslashes($q, '%_\\').'%';

                $qb->where(function ($w) use ($like) {
                    $w->where('perangkat_daerahs.nama', 'like', $like)
                        ->orWhere('perangkat_daerahs.kode_perangkat_daerah', 'like', $like)
                        ->orWhere('creators.name', 'like', $like);
                });
            })
            ->orderBy(self::SORTS[$sort], $dir)
            ->orderBy('pic_invites.id', 'desc')
            ->paginate($perPage);

        return Inertia::render('perangkat_daerah/PicInvite', [
            'invites' => [
                'data' => $paginator->getCollection()->map(function (PicInvite $invite) {
                    $state = $invite->status();

                    return [
                        'id' => $invite->id,
                        'perangkat_daerah_id' => $invite->perangkat_daerah_id,
                        'perangkat_daerah_nama' => $invite->perangkat_daerah_nama,
                        'perangkat_daerah_kode' => $invite->perangkat_daerah_kode,
                        'status' => $state,
                        'valid_until' => $invite->valid_until->toIso8601String(),
                        'used_at' => $invite->used_at?->toIso8601String(),
                        'created_at' => $invite->created_at?->toIso8601String(),
                        'creator_name' => $invite->creator_name,
                        'pic_nama' => $invite->pic?->user?->name,
                        'can_edit' => $state === 'aktif',
                        'can_extend' => $state === 'aktif',
                        'can_reissue' => in_array($state, ['aktif', 'kedaluwarsa'], true),
                        'can_revoke' => $state === 'aktif',
                    ];
                })->values(),
                'total' => $paginator->total(),
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
            ],
            'filters' => [
                'q' => $q,
                'sort' => $sort,
                'dir' => $dir,
                'status' => $status,
                'perangkat_daerah' => $pdId > 0 ? (string) $pdId : '',
            ],
            'perangkatDaerahs' => $perangkatDaerahs->map(fn (PerangkatDaerah $pd) => [
                'id' => $pd->id,
                'nama' => $pd->nama,
                'kode' => $pd->kode_perangkat_daerah,
            ])->values(),
        ]);
    }

    public function store(PicInviteRequest $request): RedirectResponse
    {
        $key = PicInvite::makeKey();

        $invite = PicInvite::create([
            'key_hash' => PicInvite::hashKey($key),
            'perangkat_daerah_id' => $request->validated('perangkat_daerah_id'),
            'valid_until' => now()->addDays($request->days()),
            'created_by' => $request->user()->id,
        ]);

        return $this->flashLink($invite, $key, 'Undangan PIC dibuat.');
    }

    /** Change the perangkat daerah of an active invite. */
    public function update(PicInviteRequest $request, PicInvite $invite): RedirectResponse
    {
        if (! $invite->isUsable()) {
            return $this->refuse('Undangan ini sudah tidak aktif.');
        }

        $invite->update(['perangkat_daerah_id' => $request->validated('perangkat_daerah_id')]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Perangkat daerah undangan diperbarui.']);

        return back();
    }

    /** Keep the same link, push the expiry to now + days. Active invites only. */
    public function extend(PicInviteRequest $request, PicInvite $invite): RedirectResponse
    {
        if (! $invite->isUsable()) {
            return $this->refuse('Hanya undangan aktif yang dapat diperpanjang. Gunakan Terbitkan ulang.');
        }

        $invite->update(['valid_until' => now()->addDays($request->days())]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Masa berlaku undangan diperpanjang.']);

        return back();
    }

    /** New hash (the old link stops working) and a fresh expiry. Active or expired invites. */
    public function reissue(PicInviteRequest $request, PicInvite $invite): RedirectResponse
    {
        if (! in_array($invite->status(), ['aktif', 'kedaluwarsa'], true)) {
            return $this->refuse('Undangan yang sudah dipakai atau dicabut tidak dapat diterbitkan ulang. Buat undangan baru.');
        }

        $key = PicInvite::makeKey();

        $invite->update([
            'key_hash' => PicInvite::hashKey($key),
            'valid_until' => now()->addDays($request->days()),
        ]);

        return $this->flashLink($invite, $key, 'Link undangan diterbitkan ulang. Link lama tidak berlaku lagi.');
    }

    public function revoke(PicInvite $invite): RedirectResponse
    {
        if (! $invite->isUsable()) {
            return $this->refuse('Hanya undangan aktif yang dapat dicabut.');
        }

        $invite->update(['revoked_at' => now()]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Undangan dicabut.']);

        return back();
    }

    /** The plain link exists only in this one response; only its hash is stored. */
    private function flashLink(PicInvite $invite, string $key, string $message): RedirectResponse
    {
        $invite->loadMissing('perangkatDaerah');

        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);
        Inertia::flash('invite', [
            'url' => url('undangan-pic/'.$key),
            'perangkat_daerah_nama' => $invite->perangkatDaerah?->nama,
            'valid_until' => $invite->valid_until->toIso8601String(),
        ]);

        return back();
    }

    private function refuse(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'error', 'message' => $message]);

        return back();
    }

    private function applyStatus($query, string $status): void
    {
        match ($status) {
            'aktif' => $query->whereNull('pic_invites.revoked_at')
                ->whereNull('pic_invites.used_at')
                ->where('pic_invites.valid_until', '>', now()),
            'kedaluwarsa' => $query->whereNull('pic_invites.revoked_at')
                ->whereNull('pic_invites.used_at')
                ->where('pic_invites.valid_until', '<=', now()),
            'disetujui' => $query->whereNull('pic_invites.revoked_at')
                ->where('pic_invites.result', 'accepted'),
            'ditolak' => $query->whereNull('pic_invites.revoked_at')
                ->where('pic_invites.result', 'declined'),
            'dicabut' => $query->whereNotNull('pic_invites.revoked_at'),
        };
    }
}
