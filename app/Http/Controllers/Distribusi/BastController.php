<?php

namespace App\Http\Controllers\Distribusi;

use App\Enums\StatusBast;
use App\Enums\TipeBast;
use App\Http\Controllers\Controller;
use App\Http\Requests\Distribusi\BastUpdateRequest;
use App\Models\BarangHilang;
use App\Models\Bast;
use App\Models\BastFileLog;
use App\Models\DistribusiBarang;
use App\Models\PerangkatDaerah;
use App\Models\Pic;
use App\Models\User;
use App\Services\Distribusi\BastDraftService;
use App\Services\Distribusi\BastFileService;
use App\Services\Distribusi\DistribusiException;
use App\Services\Distribusi\NomorSuratKehilangan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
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
                'distribusiSerah.bastKembali:id,closed_at',
                'distribusiKembali',
                'distribusiTarik',
                'hilangs:id,bast_id,aktif',
                'perangkatDaerah' => fn ($q) => $q->withTrashed()->select('id', 'kode_perangkat_daerah'),
                'pic' => fn ($q) => $q->withTrashed()->select('id', 'telp'),
            ])
            ->when($tipe, fn ($qb) => $qb->where('tipe', $tipe->value))
            ->when($pd, fn ($qb) => $qb->where('perangkat_daerah_id', $pd))
            // Status is derived (see Bast::status()), so it is filtered on its source columns.
            ->when($status, fn ($qb) => match ($status) {
                StatusBast::Draft => $qb->whereNull('file_path')->whereNull('closed_at'),
                StatusBast::Terunggah => $qb->whereNotNull('file_path')->whereNull('closed_at'),
                StatusBast::Selesai => $qb->selesaiAktif(),
                StatusBast::Kadaluarsa => $qb->kadaluarsa(),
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
                        ->orWhereHas('distribusiKembali.barang', $barangCocok)
                        ->orWhereHas('distribusiTarik.barang', $barangCocok)
                        ->orWhereHas('hilangs.barang', $barangCocok);
                });
            });

        // Status is derived (see Bast::status()): draft 0, terunggah 1, selesai 2, kadaluarsa 3.
        match ($sort) {
            'tanggal' => $query->orderBy('tanggal', $dir),
            'tipe' => $query->orderBy('tipe', $dir),
            'pd' => $query->orderBy('perangkat_daerah_nama', $dir),
            'pic' => $query->orderBy('pihak_dua_nama', $dir),
            'status' => $query->orderByRaw(
                'CASE WHEN basts.closed_at IS NOT NULL THEN (CASE WHEN '.Bast::SQL_KADALUARSA.' THEN 3 ELSE 2 END) '
                .'WHEN basts.file_path IS NOT NULL THEN 1 ELSE 0 END '.$dir,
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
                    $stays = match ($b->tipe) {
                        // Until Selesai the stays of a penarikan are still open (bast_tarik_id).
                        TipeBast::Penarikan => $b->sudahSelesai() ? $b->distribusiKembali : $b->distribusiTarik,
                        TipeBast::Kehilangan => $b->hilangs,
                        default => $b->distribusiSerah,
                    };

                    return [
                        'id' => $b->id,
                        // Null while a kehilangan letter has no number yet (the UI shows "Belum bernomor").
                        'nomor_bast' => $b->nomorTampil(),
                        'tanggal' => $b->tanggal?->toDateString(),
                        'tipe' => $b->tipe->value,
                        'tipe_label' => $b->tipe->label(),
                        'status' => $b->status()->value,
                        'status_label' => $b->status()->label(),
                        'bisa_diubah' => $b->bisaDiubah(),
                        'bisa_dihapus' => $b->bisaDihapus(),
                        'bisa_dihapus' => $b->bisaDihapus(),
                        // List menu: print only on a Draft (later it lives in the detail page's Document card).
                        'bisa_cetak' => $b->status() === StatusBast::Draft,
                        // "Lihat Barang": every type while Draft or Terunggah; after Selesai only a penyerahan
                        // (a finished penarikan or kehilangan has no installed devices left); never Kadaluarsa.
                        'bisa_lihat_barang' => match ($b->status()) {
                            StatusBast::Draft, StatusBast::Terunggah => true,
                            StatusBast::Selesai => $b->tipe === TipeBast::Penyerahan,
                            StatusBast::Kadaluarsa => false,
                        },
                        // Editing or deleting a BAST removes its uploaded file; the dialogs warn.
                        'ada_berkas' => $b->file_path !== null,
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

        $kehilangan = $bast->tipe === TipeBast::Kehilangan;

        // Pihak Kedua: active PICs of this BAST's perangkat daerah.
        $pics = Pic::query()
            ->where('perangkat_daerah_id', $bast->perangkat_daerah_id)
            ->with('user:id,name,nip,jabatan')
            ->get(['id', 'perangkat_daerah_id', 'user_id', 'nip', 'jabatan'])
            ->sortBy(fn (Pic $p) => $p->user->name);

        $umum = [
            'id' => $bast->id,
            'nomor_bast' => $bast->nomorTampil(),
            'tipe' => $bast->tipe->value,
            'tipe_label' => $bast->tipe->label(),
            'perangkat_daerah_nama' => $bast->perangkat_daerah_nama,
            'jumlah_barang' => $bast->lines()->count(),
            'tanggal' => $bast->tanggal?->toDateString(),
            'tempat' => $bast->tempat,
            'catatan' => $bast->catatan,
            // A change to the BAST data removes the uploaded file; the dialog warns about it.
            'ada_berkas' => $bast->file_path !== null,
            'pihak_dua' => [
                'nama' => $bast->pihak_dua_nama,
                'nip' => $bast->pihak_dua_nip,
                'jabatan' => $bast->pihak_dua_jabatan,
            ],
            'pic_id' => $bast->pic_id,
            'pic_aktif' => $pics->contains('id', $bast->pic_id),
            'pics' => $pics->map(fn (Pic $p) => [
                'id' => $p->id,
                'nama' => $p->user->name,
                'nip' => $p->nip ?: $p->user->nip,
                'jabatan' => $p->jabatan ?: $p->user->jabatan,
            ])->values(),
        ];

        if ($kehilangan) {
            // A kehilangan letter has no Pihak Kesatu; it has the loss date and the typed number instead.
            return response()->json([
                ...$umum,
                'pihak_satu' => null,
                'petugas_id' => null,
                'petugas_aktif' => false,
                'petugas' => [],
                ...$this->dataNomorSurat($bast),
            ]);
        }

        // Pihak Kesatu: users with role admin or teknisi.
        $petugas = User::query()
            ->role(['admin', 'teknisi'])
            ->orderBy('name')
            ->get(['id', 'name', 'nip', 'jabatan']);

        return response()->json([
            ...$umum,
            // The copies printed on the BAST now; only used when the chosen person is no longer listed.
            'pihak_satu' => [
                'nama' => $bast->pihak_satu_nama,
                'nip' => $bast->pihak_satu_nip,
                'jabatan' => $bast->pihak_satu_jabatan,
            ],
            'petugas_id' => $bast->user_id,
            'petugas_aktif' => $petugas->contains('id', $bast->user_id),
            'petugas' => $petugas->map(fn (User $u) => [
                'id' => $u->id,
                'nama' => $u->name,
                'nip' => $u->nip,
                'jabatan' => $u->jabatan,
            ])->values(),
        ]);
    }

    public function update(BastUpdateRequest $request, Bast $bast, BastDraftService $draft): RedirectResponse
    {
        $adaBerkas = $bast->file_path !== null;

        try {
            $draft->perbarui($bast, $request->dataForService());
        } catch (DistribusiException $e) {
            // Several problems stay in one string joined with "\n" (whitespace-pre-line).
            throw ValidationException::withMessages(['bast' => $e->getMessage()]);
        }

        // The service works on its own locked copy, so reload to see the saved number and file.
        $bast->refresh();

        // The service removes the uploaded file when the data really changed.
        $berkasDihapus = $adaBerkas && $bast->file_path === null;

        Inertia::flash('toast', [
            'type' => $berkasDihapus ? 'info' : 'success',
            'message' => $bast->sebutan().' diperbarui.'
                .($berkasDihapus ? ' Berkas yang sudah diunggah dihapus karena datanya berubah; unggah ulang berkas yang sesuai.' : ''),
        ]);

        return back();
    }

    public function destroy(Request $request, Bast $bast, BastDraftService $draft): RedirectResponse
    {
        $data = $request->validate([
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $draft->hapus($bast, $request->user(), $data['catatan'] ?? null);
        } catch (DistribusiException $e) {
            throw ValidationException::withMessages(['bast' => $e->getMessage()]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $bast->sebutan().' dihapus. '
                .match ($bast->tipe) {
                    TipeBast::Penarikan => 'Perangkatnya tetap terpasang di perangkat daerah.',
                    TipeBast::Kehilangan => 'Perangkatnya kembali ke kondisi sebelum dilaporkan hilang.',
                    default => 'Perangkatnya kembali ke gudang.',
                },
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
    private function detail(Bast $bast): array
    {
        $bast->loadMissing('penutup:id,name');

        // $user = request()->user();
        $user = Auth::user();

        $kehilangan = $bast->tipe === TipeBast::Kehilangan;
        $nomor = $kehilangan ? $this->dataNomorSurat($bast) : [];

        // The device rows depend on the BAST type (see Bast::lines()). A penyerahan row links to the
        // penarikan BAST that pulled the device back, or to the kehilangan letter that closed it (if any);
        // a penarikan row links back to its penyerahan. A kehilangan letter builds its rows from the
        // loss rows instead (barisKehilangan), because its stays stay open until the letter is Selesai.
        $stays = $kehilangan
            ? collect()
            : $bast->lines()
                ->with([
                    'barang' => fn ($q) => $q->withTrashed()->with('kategoriBarang:id,nama,icon'),
                    'kondisiSerah:id,kondisi',
                    'kondisiKembali:id,kondisi',
                    'bastKembali:id,nomor_bast,nomor_sementara,tipe,file_path,closed_at',
                    'bastTarik:id,nomor_bast,tipe,tanggal,file_path,closed_at',
                    'bastSerah:id,nomor_bast',
                ])
                ->orderBy('id')
                ->get();

        // Penyerahan: the loss rows of the devices that a kehilangan letter closed (found or still missing).
        $hilangPerStay = $bast->tipe === TipeBast::Penyerahan
            ? BarangHilang::query()
                ->whereIn('distribusi_barang_id', $stays->pluck('id'))
                ->whereNotNull('bast_id')
                ->with('kondisiDitemukan:id,kondisi')
                ->get()
                ->keyBy('distribusi_barang_id')
            : collect();

        return [
            'id' => $bast->id,
            // Null while a kehilangan letter has no number yet.
            'nomor_bast' => $bast->nomorTampil(),
            'tanggal' => $bast->tanggal?->toDateString(),
            'tipe' => $bast->tipe->value,
            'tipe_label' => $bast->tipe->label(),
            'status' => $bast->status()->value,
            'status_label' => $bast->status()->label(),
            'bisa_diubah' => $bast->bisaDiubah(),
            'bisa_dihapus' => $bast->bisaDihapus(),
            // A draft or terunggah penyerahan or penarikan: devices can be added and removed (the page checks
            // the permissions). A kehilangan letter is one device: delete the letter instead.
            'bisa_hapus_item' => $bast->tipe !== TipeBast::Kehilangan && $bast->bisaDihapus(),
            'bisa_tambah_perangkat' => $bast->tipe !== TipeBast::Kehilangan && $bast->bisaDiubah(),
            'bisa_unggah_file' => $bast->bisaUnggahFile(),
            'bisa_hapus_file' => $bast->bisaHapusFile(),
            'bisa_ganti_file_selesai' => $bast->bisaGantiFileSelesai(),
            'bisa_diselesaikan' => $bast->bisaDiselesaikan(),
            // Penyerahan devices whose kondisi is not Baik: finishing is blocked while any exist.
            // Empty for penarikan, kehilangan and for a BAST that is already selesai.
            'bukan_baik' => $bast->masihDraft()
                ? app(BastFileService::class)->perangkatBukanBaik($bast)
                : [],
            'tempat' => $bast->tempat,
            'catatan' => $bast->catatan,
            'perangkat_daerah_nama' => $bast->perangkat_daerah_nama,
            // A kehilangan letter has no Pihak Kesatu.
            'pihak_satu' => $kehilangan ? null : [
                'nama' => $bast->pihak_satu_nama,
                'nip' => $bast->pihak_satu_nip,
                'jabatan' => $bast->pihak_satu_jabatan,
            ],
            'pihak_dua' => [
                'nama' => $bast->pihak_dua_nama,
                'nip' => $bast->pihak_dua_nip,
                'jabatan' => $bast->pihak_dua_jabatan,
            ],
            // Kehilangan only (null for the other types): loss date, number state and the number hint
            // parts for the upload dialog.
            'tanggal_hilang' => $nomor['tanggal_hilang'] ?? null,
            'nomor_belum_diisi' => (bool) ($nomor['nomor_sementara'] ?? false),
            'nomor_awalan' => $nomor['nomor_awalan'] ?? null,
            'nomor_akhiran' => $nomor['nomor_akhiran'] ?? null,
            'tahun_surat' => $nomor['tahun_surat'] ?? null,
            // The storage path stays private; only descriptive fields are sent.
            'file' => $bast->file_path !== null
                ? [
                    'nama' => $bast->file_nama,
                    'mime' => $bast->file_mime,
                    'ukuran' => $bast->file_ukuran,
                ]
                : null,
            // Replaced files after the BAST was finished; only for people with bast.file_log (admin).
            'file_logs' => $user?->can('bast.file_log')
                ? $bast->fileLogs()
                    ->with('user:id,name')
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->get()
                    ->map(fn (BastFileLog $l) => [
                        'id' => $l->id,
                        'file_nama' => $l->file_nama,
                        'file_mime' => $l->file_mime,
                        'file_ukuran' => $l->file_ukuran,
                        'alasan' => $l->alasan,
                        'oleh' => $l->user?->name,
                        'pada' => $l->created_at?->toIso8601String(),
                    ])
                    ->values()
                : null,
            'ditutup' => $bast->closed_at !== null
                ? [
                    'pada' => $bast->closed_at->toIso8601String(),
                    'oleh' => $bast->penutup?->name,
                ]
                : null,
            'perangkat' => $kehilangan
                ? $this->barisKehilangan($bast)
                : $stays->map(function (DistribusiBarang $s) use ($bast, $hilangPerStay) {
                    $penutup = $s->bastKembali;
                    $hilang = $hilangPerStay->get($s->id);

                    return [
                        'id' => $s->id,
                        'barang_id' => $s->barang_id,
                        // Still installed: the page links to it in Perangkat Terpasang.
                        'bisa_lihat_terpasang' => $s->isAktif(),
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
                        // On a penyerahan BAST: the penarikan BAST that pulled this device back, with its
                        // status (a draft penarikan can still be deleted, so the page shows it as such).
                        'ditarik' => $bast->tipe === TipeBast::Penyerahan && $s->bastPenarikan() !== null
                            ? [
                                'bast_id' => $s->bastPenarikan()->id,
                                'nomor_bast' => $s->bastPenarikan()->nomor_bast,
                                // Not returned yet while the penarikan BAST is draft/terunggah: use the BAST date.
                                'tanggal' => ($s->tanggal_kembali ?? $s->bastPenarikan()->tanggal)?->toDateString(),
                                'status' => $s->bastPenarikan()->status()->value,
                                'status_label' => $s->bastPenarikan()->status()->label(),
                                'kondisi_kembali' => $s->kondisiKembali?->kondisi,
                            ]
                            : null,
                        // On a penyerahan BAST: the Selesai kehilangan letter that closed this device, with the
                        // loss date and whether the device has been found again since.
                        'hilang' => $bast->tipe === TipeBast::Penyerahan && $penutup?->tipe === TipeBast::Kehilangan
                            ? [
                                'bast_id' => $penutup->id,
                                'nomor_bast' => $penutup->nomorTampil(),
                                'tanggal' => $s->tanggal_kembali?->toDateString(),
                                'status' => $penutup->statusDasar()->value,
                                'status_label' => $penutup->statusDasar()->label(),
                                'ditemukan' => $hilang !== null && $hilang->aktif === null,
                                'ditemukan_at' => $hilang?->ditemukan_at?->toDateString(),
                                'kondisi_ditemukan' => $hilang?->kondisiDitemukan?->kondisi,
                            ]
                            : null,
                        // On a penarikan BAST: the penyerahan BAST this device came from.
                        'bast_serah' => $bast->tipe === TipeBast::Penarikan && $s->bastSerah
                            ? [
                                'bast_id' => $s->bastSerah->id,
                                'nomor_bast' => $s->bastSerah->nomor_bast,
                            ]
                            : null,
                    ];
                })->values(),
        ];
    }

    /**
     * Device rows of a kehilangan letter, built from its loss rows. The row has the same keys as the
     * other types plus lokasi (the copy made when the loss was recorded), kronologi, the loss date and
     * `kejadian` (still missing, or found again with the date and the new kondisi).
     *
     * @return list<array<string, mixed>>
     */
    private function barisKehilangan(Bast $bast): array
    {
        return $bast->hilangs()
            ->with([
                'barang.kategoriBarang:id,nama,icon',
                'kondisiDitemukan:id,kondisi',
                'distribusiBarang.kondisiSerah:id,kondisi',
                'distribusiBarang.bastSerah:id,nomor_bast',
            ])
            ->orderBy('id')
            ->get()
            ->map(function (BarangHilang $h): array {
                $s = $h->distribusiBarang;

                return [
                    'id' => $h->id,
                    'barang_id' => $h->barang_id,
                    'nama' => $h->barang?->nama ?? '-',
                    'kategori_nama' => $h->barang?->kategoriBarang?->nama,
                    'kategori_icon' => $h->barang?->kategoriBarang?->icon,
                    'serial' => $h->barang?->serial,
                    'kode' => $h->barang?->kode,
                    'kondisi_serah' => $s?->kondisiSerah?->kondisi,
                    'kondisi_kembali' => null,
                    'tanggal_serah' => $s?->tanggal_serah?->toDateString(),
                    'tanggal_kembali' => null,
                    'lokasi_penempatan' => $s?->lokasi_penempatan,
                    'koordinat' => $this->koordinat($s?->long_lat),
                    'catatan' => $s?->catatan,
                    'ditarik' => null,
                    'hilang' => null,
                    'bast_serah' => $s?->bastSerah
                        ? ['bast_id' => $s->bastSerah->id, 'nomor_bast' => $s->bastSerah->nomor_bast]
                        : null,
                    'lokasi' => $h->lokasi,
                    'kronologi' => $h->kronologi,
                    'tanggal_hilang' => $h->tanggal_hilang?->toDateString(),
                    'kejadian' => [
                        'ditemukan' => $h->aktif === null,
                        'ditemukan_at' => $h->ditemukan_at?->toDateString(),
                        'kondisi_ditemukan' => $h->kondisiDitemukan?->kondisi,
                    ],
                ];
            })
            ->values()
            ->all();
    }

    /** The loss date of a kehilangan letter: one value for the whole letter (null if it has no devices). */
    private function tanggalHilang(Bast $bast): ?string
    {
        $tanggal = $bast->hilangs()->min('tanggal_hilang');

        return $tanggal !== null ? Carbon::parse($tanggal)->toDateString() : null;
    }

    /**
     * Fields of the kehilangan edit dialog: loss date, the typed counter and the hint parts of the
     * number (before and after the counter; "{tahun}" stands for the year of the signing date).
     *
     * @return array<string, mixed>
     */
    private function dataNomorSurat(Bast $bast): array
    {
        $pd = PerangkatDaerah::query()->withTrashed()->find($bast->perangkat_daerah_id);
        $bagian = app(NomorSuratKehilangan::class)->bagian($pd?->kode_surat);

        return [
            'tanggal_hilang' => $this->tanggalHilang($bast),
            'nomor_sementara' => (bool) $bast->nomor_sementara,
            'kode_surat' => $pd?->kode_surat,
            'tahun_surat' => $bast->tanggal?->year,
            'nomor_awalan' => $bagian['awalan'] ?? null,
            'nomor_akhiran' => $bagian['akhiran'] ?? null,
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
