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
use App\Http\Requests\Distribusi\BastUpdateRequest;
use App\Models\Pic;
use App\Services\Distribusi\BastDraftService;
use App\Services\Distribusi\DistribusiException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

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
                'distribusiSerah',
                'distribusiKembali',
                'perangkatDaerah' => fn ($q) => $q->withTrashed()->select('id', 'kode_perangkat_daerah'),
                'pic' => fn ($q) => $q->withTrashed()->select('id', 'telp'),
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



                    return [
                        'id' => $b->id,
                        'nomor_bast' => $b->nomor_bast,
                        'tanggal' => $b->tanggal?->toDateString(),
                        'tipe' => $b->tipe->value,
                        'tipe_label' => $b->tipe->label(),
                        'status' => $b->status()->value,
                        'status_label' => $b->status()->label(),
                        'bisa_diubah' => $b->bisaDiubah(),
                        'bisa_dihapus' => $b->bisaDihapus() && $b->tipe === TipeBast::Penyerahan,
                        'perangkat_daerah_nama' => $b->perangkat_daerah_nama,
                        'perangkat_daerah_kode' => $b->perangkatDaerah?->kode_perangkat_daerah,
                        'pic_nama' => $b->pihak_dua_nama,
                        'pic_telp' => $b->pic?->telp,
                        'jumlah_barang' => $stays->count(),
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
    public function show(Bast $bast): Response
    {
        return Inertia::render('distribusi/BastDetail', [
            'bast' => $this->detail($bast),
        ]);
    }

    /**
     * Data for the edit dialog (JSON). The same dialog opens from the list and from the
     * detail page, so it loads this itself instead of the list carrying every field.
     */
    public function editData(Bast $bast): JsonResponse
    {
        if (! $bast->bisaDiubah()) {
            return response()->json(['message' => 'BAST ini tidak dapat diubah lagi.'], 422);
        }

        // All stays of a penyerahan share the same lokasi and coordinates.
        $stay = $bast->tipe === TipeBast::Penyerahan
            ? $bast->distribusiSerah()->orderBy('id')->first()
            : null;

        return response()->json([
            'id' => $bast->id,
            'nomor_bast' => $bast->nomor_bast,
            'tipe' => $bast->tipe->value,
            'tipe_label' => $bast->tipe->label(),
            'perangkat_daerah_nama' => $bast->perangkat_daerah_nama,
            'jumlah_barang' => $bast->lines()->count(),
            'tanggal' => $bast->tanggal?->toDateString(),
            'tempat' => $bast->tempat,
            'catatan' => $bast->catatan,
            'pihak_satu' => [
                'nama' => $bast->pihak_satu_nama,
                'nip' => $bast->pihak_satu_nip,
                'jabatan' => $bast->pihak_satu_jabatan,
            ],
            'pihak_dua' => [
                'nama' => $bast->pihak_dua_nama,
                'nip' => $bast->pihak_dua_nip,
                'jabatan' => $bast->pihak_dua_jabatan,
            ],
            'pic_id' => $bast->pic_id,
            // False when the PIC of this BAST has since been deactivated.
            'pic_aktif' => $bast->pic()->exists(),
            'lokasi_penempatan' => $stay?->lokasi_penempatan,
            'koordinat' => $this->koordinat($stay?->long_lat)['teks'] ?? null,
            // Active PICs of this BAST's perangkat daerah only.
            'pics' => Pic::query()
                ->where('perangkat_daerah_id', $bast->perangkat_daerah_id)
                ->with('user:id,name,jabatan')
                ->get(['id', 'perangkat_daerah_id', 'user_id', 'jabatan'])
                ->sortBy(fn (Pic $p) => $p->user->name)
                ->map(fn (Pic $p) => [
                    'id' => $p->id,
                    'nama' => $p->user->name,
                    'jabatan' => $p->jabatan ?: $p->user->jabatan,
                ])
                ->values(),
        ]);
    }

    public function update(BastUpdateRequest $request, Bast $bast, BastDraftService $draft): RedirectResponse
    {
        try {
            $draft->perbarui($bast, $request->dataForService());
        } catch (DistribusiException $e) {
            // Several problems stay in one string joined with "\n" (whitespace-pre-line).
            throw ValidationException::withMessages(['bast' => $e->getMessage()]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'BAST '.$bast->nomor_bast.' diperbarui.',
        ]);

        return back();
    }

    public function destroy(Request $request, Bast $bast, BastDraftService $draft): RedirectResponse
    {
        try {
            $draft->hapus($bast);
        } catch (DistribusiException $e) {
            throw ValidationException::withMessages(['bast' => $e->getMessage()]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Draft BAST '.$bast->nomor_bast.' dihapus. Perangkatnya kembali ke gudang.',
        ]);

        // From the detail page the BAST no longer exists afterwards, so go to the list;
        // from the list, stay where the person was (filters, page).
        return $request->boolean('dari_detail')
            ? to_route('distribusi.bast.index')
            : back();
    }

    /**
     * Everything the detail page shows. Not routed; public so it can be checked in tinker.
     *
     * @return array<string, mixed>
     */
    public function detail(Bast $bast): array
    {
        $bast->loadMissing('penutup:id,name');

        // The device rows depend on the BAST type (see Bast::lines()).
        $stays = $bast->lines()
            ->with([
                'barang' => fn ($q) => $q->withTrashed()->with('kategoriBarang:id,nama,icon'),
                'kondisiSerah:id,kondisi',
                'kondisiKembali:id,kondisi',
            ])
            ->orderBy('id')
            ->get();

        return [
            'id' => $bast->id,
            'nomor_bast' => $bast->nomor_bast,
            'tanggal' => $bast->tanggal?->toDateString(),
            'tipe' => $bast->tipe->value,
            'tipe_label' => $bast->tipe->label(),
            'status' => $bast->status()->value,
            'status_label' => $bast->status()->label(),
            'bisa_diubah' => $bast->bisaDiubah(),
            'bisa_dihapus' => $bast->bisaDihapus() && $bast->tipe === TipeBast::Penyerahan,
            'tempat' => $bast->tempat,
            'catatan' => $bast->catatan,
            'perangkat_daerah_nama' => $bast->perangkat_daerah_nama,
            'pihak_satu' => [
                'nama' => $bast->pihak_satu_nama,
                'nip' => $bast->pihak_satu_nip,
                'jabatan' => $bast->pihak_satu_jabatan,
            ],
            'pihak_dua' => [
                'nama' => $bast->pihak_dua_nama,
                'nip' => $bast->pihak_dua_nip,
                'jabatan' => $bast->pihak_dua_jabatan,
            ],
            // The storage path stays private; only descriptive fields are sent.
            'file' => $bast->file_path !== null
                ? [
                    'nama' => $bast->file_nama,
                    'mime' => $bast->file_mime,
                    'ukuran' => $bast->file_ukuran,
                ]
                : null,
            'ditutup' => $bast->closed_at !== null
                ? [
                    'pada' => $bast->closed_at->toIso8601String(),
                    'oleh' => $bast->penutup?->name,
                ]
                : null,
            'perangkat' => $stays->map(fn (DistribusiBarang $s) => [
                'id' => $s->id,
                'barang_id' => $s->barang_id,
                'nama' => $s->barang?->nama ?? '-',
                'kategori_nama' => $s->barang?->kategoriBarang?->nama,
                'kategori_icon' => $s->barang?->kategoriBarang?->icon,
                'serial' => $s->barang?->serial,
                'kode' => $s->barang?->kode,
                'kondisi_serah' => $s->kondisiSerah?->kondisi,
                'kondisi_kembali' => $s->kondisiKembali?->kondisi,
                'tanggal_serah' => $s->tanggal_serah?->toDateString(),
                'tanggal_kembali' => $s->tanggal_kembali?->toDateString(),
                'lokasi_penempatan' => $s->lokasi_penempatan,
                'koordinat' => $this->koordinat($s->long_lat),
                'catatan' => $s->catatan,
            ])->values(),
        ];
    }

    /**
     * The database stores "longitude,latitude"; people read "latitude, longitude".
     * Returns the display text and a Google Maps link, or null when there is no valid value.
     *
     * @return array{teks: string, url: string}|null
     */
    private function koordinat(?string $longLat): ?array
    {
        if ($longLat === null) {
            return null;
        }

        $parts = array_map('trim', explode(',', $longLat));

        if (count($parts) !== 2 || ! is_numeric($parts[0]) || ! is_numeric($parts[1])) {
            return null;
        }

        [$lng, $lat] = $parts;

        return [
            'teks' => $lat.', '.$lng,
            'url' => 'https://www.google.com/maps?q='.$lat.','.$lng,
        ];
    }
}
