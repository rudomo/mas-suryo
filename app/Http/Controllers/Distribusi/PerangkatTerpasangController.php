<?php

namespace App\Http\Controllers\Distribusi;

// use App\Enums\StatusBast;
use App\Enums\TipeBast;
use App\Http\Controllers\Controller;
use App\Http\Requests\Distribusi\PasangRequest;
use App\Http\Requests\Distribusi\TerpasangHapusRequest;
use App\Http\Requests\Distribusi\TerpasangKondisiRequest;
use App\Http\Requests\Distribusi\TerpasangUpdateRequest;
use App\Models\Barang;
use App\Models\BarangHilang;
use App\Models\Bast;
use App\Models\DistribusiBarang;
use App\Models\KategoriBarang;
use App\Models\Kondisi;
use App\Models\PerangkatDaerah;
use App\Models\Pic;
use App\Services\Distribusi\BastDraftService;
use App\Services\Distribusi\DistribusiBarangService;
use App\Services\Distribusi\DistribusiException;
use App\Services\Distribusi\PenyerahanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\JsonResponse;

class PerangkatTerpasangController extends Controller
{
    private const PER_PAGE_OPTIONS = [5, 10, 25];

    private const SORTS = ['nama', 'pd', 'pic', 'kondisi', 'tanggal'];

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
        $kondisi = $request->integer('kondisi') ?: null;
        $pd = $request->integer('pd') ?: null;
        $bastId = $request->integer('bast') ?: null;
        $suratId = $request->integer('surat') ?: null;
        // Narrows the list to the devices of one kehilangan letter ("Lihat Barang" in the BAST list).
        $surat = $suratId
            ? Bast::query()->where('tipe', \App\Enums\TipeBast::Kehilangan->value)->find($suratId)
            : null;

        $query = DistribusiBarang::query()
            ->aktif()
            ->with([
                'barang.kategoriBarang:id,nama,icon',
                'barang.kondisi:id,kondisi',
                'perangkatDaerah:id,nama,kode_perangkat_daerah',
                // 'bastSerah:id,nomor_bast,pic_id,pihak_dua_nama',
                'bastSerah:id,nomor_bast,pic_id,pihak_dua_nama,file_path,closed_at',
                // The PIC may have been moved away (soft-deleted); the phone is still shown.
                'bastSerah.pic' => fn ($q) => $q->withTrashed()->select('id', 'telp'),
                // The penarikan BAST (draft/terunggah) that holds this device, if any.
                'bastTarik:id,nomor_bast,file_path',
            ])
            ->when($pd, fn ($qb) => $qb->where('distribusi_barangs.perangkat_daerah_id', $pd))
            // One BAST: its penyerahan devices, or the devices on that (unfinished) penarikan BAST.
            ->when($bastId, fn ($qb) => $qb->where(fn ($w) => $w
                ->where('distribusi_barangs.bast_serah_id', $bastId)
                ->orWhere('distribusi_barangs.bast_tarik_id', $bastId)))
            ->when($surat, fn ($qb) => $qb->whereIn(
                'distribusi_barangs.id',
                BarangHilang::query()->where('bast_id', $surat->id)->where('aktif', 1)->select('distribusi_barang_id'),
            ))
            ->when($kategori, fn ($qb) => $qb->whereHas(
                'barang',
                fn ($b) => $b->where('kategori_barang_id', $kategori),
            ))
            ->when($kondisi, fn ($qb) => $qb->whereHas(
                'barang',
                fn ($b) => $b->where('kondisi_id', $kondisi),
            ))
            ->when($q !== '', function ($qb) use ($q) {
                $like = '%'.addcslashes($q, '%_\\').'%';

                $qb->where(function ($w) use ($like) {
                    $w->where('distribusi_barangs.lokasi_penempatan', 'like', $like)
                        ->orWhereHas('barang', function ($b) use ($like) {
                            $b->where(function ($x) use ($like) {
                                $x->where('nama', 'like', $like)
                                    ->orWhere('serial', 'like', $like)
                                    ->orWhere('kode', 'like', $like)
                                    ->orWhereHas('kategoriBarang', fn ($k) => $k->where('nama', 'like', $like));
                            });
                        })
                        ->orWhereHas('perangkatDaerah', function ($p) use ($like) {
                            $p->where('nama', 'like', $like)
                                ->orWhere('kode_perangkat_daerah', 'like', $like);
                        })
                        ->orWhereHas('bastSerah', fn ($b) => $b->where('pihak_dua_nama', 'like', $like));
                });
            });

        match ($sort) {
            'nama' => $query->orderBy(
                Barang::query()->select('nama')->whereColumn('barangs.id', 'distribusi_barangs.barang_id'),
                $dir,
            ),
            'pd' => $query->orderBy(
                PerangkatDaerah::query()->select('nama')->whereColumn('perangkat_daerahs.id', 'distribusi_barangs.perangkat_daerah_id'),
                $dir,
            ),
            'pic' => $query->orderBy(
                Bast::query()->select('pihak_dua_nama')->whereColumn('basts.id', 'distribusi_barangs.bast_serah_id'),
                $dir,
            ),
            'kondisi' => $query->orderBy(
                Kondisi::query()->select('kondisi')->whereIn(
                    'kondisis.id',
                    Barang::query()->select('kondisi_id')->whereColumn('barangs.id', 'distribusi_barangs.barang_id'),
                ),
                $dir,
            ),
            'tanggal' => $query->orderBy('distribusi_barangs.tanggal_serah', $dir),
        };

        $paginator = $query->orderBy('distribusi_barangs.id')->paginate($perPage);
        // How many devices each listed BAST has; deleting the last one deletes the BAST too.
        $jumlahItem = DistribusiBarang::query()
            ->whereIn('bast_serah_id', $paginator->getCollection()->pluck('bast_serah_id')->unique())
            ->selectRaw('bast_serah_id, count(*) as jumlah')
            ->groupBy('bast_serah_id')
            ->pluck('jumlah', 'bast_serah_id');

        // How many devices each listed penarikan BAST has.
        $jumlahTarik = DistribusiBarang::query()
            ->whereIn('bast_tarik_id', $paginator->getCollection()->pluck('bast_tarik_id')->filter()->unique())
            ->selectRaw('bast_tarik_id, count(*) as jumlah')
            ->groupBy('bast_tarik_id')
            ->pluck('jumlah', 'bast_tarik_id');

        // Lost devices still on a draft/terunggah kehilangan letter (they stay in this list until the
        // letter is Selesai): load the open loss row with its letter, and how many devices each letter has.
        $paginator->getCollection()->load('barang.hilangAktif.bast:id,nomor_bast,nomor_sementara,file_path');
        $jumlahHilang = BarangHilang::query()
            ->whereIn('bast_id', $paginator->getCollection()->map(fn (DistribusiBarang $s) => $s->barang->hilangAktif?->bast_id)->filter()->unique())
            ->selectRaw('bast_id, count(*) as jumlah')
            ->groupBy('bast_id')
            ->pluck('jumlah', 'bast_id');

        return Inertia::render('distribusi/PerangkatTerpasang', [
            'stays' => [
                'data' => $paginator->getCollection()->map(fn (DistribusiBarang $s) => [
                    'id' => $s->id,
                    'barang_id' => $s->barang_id,
                    'nama' => $s->barang->nama,
                    'serial' => $s->barang->serial,
                    'kode' => $s->barang->kode,
                    'kategori_nama' => $s->barang->kategoriBarang->nama,
                    'kategori_icon' => $s->barang->kategoriBarang->icon,
                    'kondisi_id' => $s->barang->kondisi_id,
                    'kondisi_nama' => $s->barang->kondisi->kondisi,
                    'perangkat_daerah_id' => $s->perangkat_daerah_id,
                    'perangkat_daerah_nama' => $s->perangkatDaerah->nama,
                    'perangkat_daerah_kode' => $s->perangkatDaerah->kode_perangkat_daerah,
                    'lokasi_penempatan' => $s->lokasi_penempatan,
                    'koordinat' => $this->koordinatTeks($s->long_lat),
                    'catatan' => $s->catatan,
                    'pic_nama' => $s->bastSerah->pihak_dua_nama,
                    'pic_telp' => $s->bastSerah->pic?->telp,
                    'tanggal_serah' => $s->tanggal_serah?->toDateString(),
                    'bast_id' => $s->bast_serah_id,
                    'nomor_bast' => $s->bastSerah->nomor_bast,
                    'status' => $s->bastSerah->statusDasar()->value,
                    // Delete only while the BAST is a draft or terunggah. Kondisi can change in any status.
                    'bisa_dihapus' => $s->bastSerah->bisaDihapus(),
                    // Pulling back or reporting a loss needs a finished penyerahan BAST, a device that is not
                    // lost and one that is not already on a penarikan BAST that is not finished.
                    'bisa_ditarik' => $s->bastSerah->sudahSelesai()
                        && $s->barang->hilangAktif === null
                        && $s->bast_tarik_id === null,
                    'bisa_dilaporkan_hilang' => $s->bastSerah->sudahSelesai()
                        && $s->barang->hilangAktif === null
                        && $s->bast_tarik_id === null
                        && $s->barang->kondisi->kondisi !== Kondisi::HILANG,
                    // Ubah Kondisi is locked while the device is lost or on an unfinished penarikan BAST.
                    'bisa_ubah_kondisi' => $s->barang->hilangAktif === null && $s->bast_tarik_id === null,
                    // True while any BAST of this device is not Selesai: its penyerahan, a penarikan or a kehilangan letter.
                    'bast_belum_selesai' => ! $s->bastSerah->sudahSelesai()
                        || $s->bast_tarik_id !== null
                        || $s->barang->hilangAktif !== null,
                    // Set while the device is on a penarikan BAST that is not Selesai yet.
                    'penarikan' => $s->bastTarik ? [
                        'bast_id' => $s->bastTarik->id,
                        'nomor_bast' => $s->bastTarik->nomor_bast,
                        'ada_berkas' => $s->bastTarik->file_path !== null,
                        'jumlah_item' => (int) ($jumlahTarik[$s->bast_tarik_id] ?? 1),
                    ] : null,
                    // Set while the device is lost on a kehilangan letter that is not Selesai yet: its data is
                    // locked and only "Ditemukan" applies. nomor_surat is null while the number is not filled in.
                    'hilang' => $s->barang->hilangAktif ? [
                        'id' => $s->barang->hilangAktif->id,
                        'kondisi_sebelum_id' => $s->barang->hilangAktif->kondisi_sebelum_id,
                        'nomor_surat' => $s->barang->hilangAktif->bast?->nomor_sementara ? null : $s->barang->hilangAktif->bast?->nomor_bast,
                        'surat_ada_berkas' => $s->barang->hilangAktif->bast?->file_path !== null,
                        'jumlah_item_surat' => (int) ($jumlahHilang[$s->barang->hilangAktif->bast_id] ?? 1),
                    ] : null,
                    'bast_ada_berkas' => $s->bastSerah->file_path !== null,
                    'jumlah_item_bast' => (int) ($jumlahItem[$s->bast_serah_id] ?? 1),
                ])->values(),
                'total' => $paginator->total(),
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
            ],
            'filters' => [
                'q' => $q,
                'kategori' => $kategori ? (string) $kategori : '',
                'kondisi' => $kondisi ? (string) $kondisi : '',
                'pd' => $pd ? (string) $pd : '',
                'bast' => $bastId ? (string) $bastId : '',
                'surat' => $surat ? (string) $surat->id : '',
                'sort' => $sort,
                'dir' => $dir,
            ],
            // Set when the list is narrowed to the devices of one BAST ("Lihat Barang" in the BAST list).
            'bastInfo' => $bastId
                ? Bast::query()->select('id', 'nomor_bast')->find($bastId)?->only(['id', 'nomor_bast'])
                : null,
            // Same for a kehilangan letter; nomor_bast is null while the letter has no number yet.
            'suratInfo' => $surat ? ['id' => $surat->id, 'nomor_bast' => $surat->nomorTampil()] : null,
            'kategoriOptions' => KategoriBarang::query()
                ->nonConsumable()
                ->orderBy('nama')
                ->get(['id', 'nama', 'icon']),
            'kondisiOptions' => Kondisi::query()->orderBy('id')->get(['id', 'kondisi']),
            // Only perangkat daerah that currently hold a device.
            'pdOptions' => PerangkatDaerah::query()
                ->whereIn('id', DistribusiBarang::query()->aktif()->select('perangkat_daerah_id'))
                ->orderBy('nama')
                ->get(['id', 'nama']),
            // Only for people who may create a penyerahan.
            'pasangOptions' => $request->user()?->can('distribusi.create') ? $this->pasangOptions() : null,
        ]);
    }

    public function update(TerpasangUpdateRequest $request, DistribusiBarang $stay, DistribusiBarangService $service): RedirectResponse
    {
        try {
            $service->ubah($stay, $request->user(), $request->dataForService());
        } catch (DistribusiException $e) {
            throw ValidationException::withMessages(['terpasang' => $e->getMessage()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Perangkat diperbarui.']);

        return back();
    }

    public function kondisi(TerpasangKondisiRequest $request, DistribusiBarang $stay, DistribusiBarangService $service): RedirectResponse
    {
        $bast = $stay->bastSerah;
        // On a draft or terunggah BAST the service removes the uploaded file.
        // $berkasDihapus = $bast->file_path !== null && $bast->status() !== StatusBast::Selesai;
        $berkasDihapus = $bast->file_path !== null && ! $bast->sudahSelesai();

        try {
            $service->ubahKondisi(
                $stay,
                $request->user(),
                (int) $request->input('kondisi_id'),
                (string) $request->input('catatan'),
            );
        } catch (DistribusiException $e) {
            throw ValidationException::withMessages(['terpasang' => $e->getMessage()]);
        }

        Inertia::flash('toast', [
            'type' => $berkasDihapus ? 'info' : 'success',
            'message' => 'Kondisi perangkat diubah.'
                .($berkasDihapus ? ' Berkas BAST yang sudah diunggah dihapus; unggah ulang setelah kondisinya sesuai.' : ''),
        ]);

        return back();
    }

    /**
     * Data for the Tarik dialog (JSON): the device, its perangkat daerah, whether that perangkat
     * daerah has an active PIC, and the Draft penarikan BASTs of that perangkat daerah the device
     * can be added to. Loaded by the dialog itself, like the BAST edit dialog.
     */
    public function tarikData(DistribusiBarang $stay): JsonResponse
    {
        $stay->loadMissing(['bastSerah', 'barang' => fn ($q) => $q->withTrashed()->with('kategoriBarang:id,nama')]);

        if (! $stay->isAktif()) {
            return response()->json(['message' => 'Perangkat ini tidak lagi terpasang.'], 422);
        }

        if (! $stay->bastSerah->sudahSelesai()) {
            return response()->json([
                'message' => 'Perangkat ini belum dapat ditarik karena BAST penyerahannya belum selesai.',
            ], 422);
        }

        if ($stay->bast_tarik_id !== null) {
            return response()->json(['message' => 'Perangkat ini sudah masuk BAST penarikan yang belum selesai.'], 422);
        }

        if (BarangHilang::query()->where('barang_id', $stay->barang_id)->where('aktif', 1)->exists()) {
            return response()->json(['message' => 'Perangkat ini dilaporkan hilang dan tidak dapat ditarik.'], 422);
        }

        $pd = PerangkatDaerah::query()->withTrashed()->find($stay->perangkat_daerah_id);

        // Draft = no file yet; a terunggah BAST is never offered. The date must not be before tanggal serah.
        $drafts = Bast::query()
            ->where('tipe', TipeBast::Penarikan->value)
            ->where('perangkat_daerah_id', $stay->perangkat_daerah_id)
            ->whereNull('closed_at')
            ->whereNull('file_path')
            ->whereDate('tanggal', '>=', $stay->tanggal_serah->toDateString())
            ->withCount('distribusiTarik')
            ->orderByDesc('id')
            ->get(['id', 'nomor_bast', 'tanggal']);

        return response()->json([
            'stay_id' => $stay->id,
            'perangkat' => [
                'nama' => $stay->barang->nama,
                'kode' => $stay->barang->kode,
                'serial' => $stay->barang->serial,
                'kategori_nama' => $stay->barang->kategoriBarang?->nama,
            ],
            'perangkat_daerah_id' => $stay->perangkat_daerah_id,
            'perangkat_daerah_nama' => $pd?->nama ?? '-',
            'punya_pic' => Pic::query()->where('perangkat_daerah_id', $stay->perangkat_daerah_id)->exists(),
            'drafts' => $drafts->map(fn (Bast $b) => [
                'id' => $b->id,
                'nomor_bast' => $b->nomor_bast,
                'tanggal' => $b->tanggal?->toDateString(),
                'jumlah' => (int) $b->distribusi_tarik_count,
            ])->values(),
        ]);
    }

    public function destroy(TerpasangHapusRequest $request, DistribusiBarang $stay, BastDraftService $draft): RedirectResponse
    {
        $bastId = $stay->bast_serah_id;

        try {
            $draft->hapusItem($stay, $request->user(), (string) $request->input('catatan'));
        } catch (DistribusiException $e) {
            throw ValidationException::withMessages(['terpasang' => $e->getMessage()]);
        }

        $bastAda = Bast::query()->whereKey($bastId)->exists();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $bastAda
                ? 'Perangkat dihapus dari BAST dan dikembalikan ke gudang.'
                : 'Perangkat dihapus. Itu perangkat terakhir, jadi draft BAST-nya ikut dihapus.',
        ]);

        // With its last device gone the BAST no longer exists, so a list filtered on it is empty.
        return $bastAda ? back() : to_route('distribusi.terpasang.index');
    }

    /** "longitude,latitude" as stored, shown as "latitude, longitude". */
    private function koordinatTeks(?string $longLat): ?string
    {
        if ($longLat === null) {
            return null;
        }

        $parts = array_map('trim', explode(',', $longLat));

        return count($parts) === 2 && is_numeric($parts[0]) && is_numeric($parts[1])
            ? $parts[1].', '.$parts[0]
            : null;
    }

    public function store(PasangRequest $request, PenyerahanService $penyerahan): RedirectResponse
    {
        try {
            $bast = $penyerahan->pasang($request->user(), $request->dataForService());
        } catch (DistribusiException $e) {
            // Inertia shares only the first message per key, so several problems stay in one
            // string joined with "\n"; the dialog shows it with whitespace-pre-line.
            throw ValidationException::withMessages([
                'pasang' => $e->getMessage(),
            ]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $bast->wasRecentlyCreated
                ? 'Pemasangan disimpan sebagai draft BAST '.$bast->nomor_bast.'.'
                : 'Perangkat ditambahkan ke draft BAST '.$bast->nomor_bast.'.',
        ]);

        return back();
    }

    /**
     * Lists for the Pasang dialog: devices that may be installed (gudang, kondisi Baik), and all
     * perangkat daerah with whether they have an active PIC and their Draft penyerahan BASTs
     * (the device can be added to one of those instead of a new BAST).
     *
     * @return array{barangs: mixed, perangkatDaerahs: mixed}
     */
    private function pasangOptions(): array
    {
        // Soft-deleted PICs (placement ended) are excluded by the model's scope.
        $pdDenganPic = Pic::query()->pluck('perangkat_daerah_id')->unique()->flip();

        $drafts = Bast::query()
            ->where('tipe', TipeBast::Penyerahan->value)
            ->whereNull('closed_at')
            ->whereNull('file_path')
            ->withCount('distribusiSerah')
            ->orderByDesc('id')
            ->get(['id', 'nomor_bast', 'tanggal', 'perangkat_daerah_id'])
            ->groupBy('perangkat_daerah_id');

        return [
            'barangs' => Barang::query()
                ->diGudang()
                ->whereHas('kondisi', fn ($k) => $k->where('kondisi', Kondisi::BAIK))
                ->whereDoesntHave('distribusiAktif')
                ->with('kategoriBarang:id,nama')
                ->orderBy('nama')
                ->orderBy('id')
                ->get(['id', 'kategori_barang_id', 'nama', 'serial', 'kode'])
                ->map(fn (Barang $b) => [
                    'id' => $b->id,
                    'nama' => $b->nama,
                    'serial' => $b->serial,
                    'kode' => $b->kode,
                    'kategori_nama' => $b->kategoriBarang->nama,
                ])
                ->values(),
            'perangkatDaerahs' => PerangkatDaerah::query()
                ->orderBy('nama')
                ->get(['id', 'nama', 'kode_perangkat_daerah'])
                ->map(fn (PerangkatDaerah $p) => [
                    'id' => $p->id,
                    'nama' => $p->nama,
                    'kode' => $p->kode_perangkat_daerah,
                    'punya_pic' => $pdDenganPic->has($p->id),
                    'drafts' => ($drafts[$p->id] ?? collect())->map(fn (Bast $b) => [
                        'id' => $b->id,
                        'nomor_bast' => $b->nomor_bast,
                        'tanggal' => $b->tanggal?->toDateString(),
                        'jumlah' => (int) $b->distribusi_serah_count,
                    ])->values(),
                ])
                ->values(),
        ];
    }
}
