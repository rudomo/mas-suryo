<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\KodeFormatRequest;
use App\Http\Requests\Master\PrintLabelRequest;
use App\Models\Kode;
use App\Models\KodeFormat;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PrintLabelController extends Controller
{
    private const PER_PAGE_OPTIONS = [5, 10, 25];

    private const SORTS = ['printed_at', 'kode_awal', 'jumlah', 'user'];

    private const MAX_LABEL = 500;

    private const FORMAT_NAMA = 'Format Kode Aset';

    /**
     * The log shows one row per print batch: kodes rows that share format, user
     * and created_at (they are inserted together in one transaction).
     */
    public function index(Request $request): Response
    {
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = 10;
        }

        $sort = in_array($request->input('sort'), self::SORTS, true) ? $request->input('sort') : 'printed_at';
        $dir = $request->input('dir') === 'asc' ? 'asc' : 'desc';
        $q = trim((string) $request->input('q', ''));

        $query = Kode::query()
            ->selectRaw('kode_format_id, user_id, created_at, MIN(nomor) as nomor_awal, MAX(nomor) as nomor_akhir, COUNT(*) as jumlah')
            ->groupBy('kode_format_id', 'user_id', 'created_at')
            ->when($q !== '', function ($qb) use ($q) {
                $like = '%'.addcslashes($q, '%_\\').'%';

                // Matches a whole batch when any of its kodes, its user or its date matches.
                $qb->where(function ($w) use ($like) {
                    $w->whereExists(function ($sub) use ($like) {
                        $sub->selectRaw('1')
                            ->from('kodes as k2')
                            ->whereColumn('k2.kode_format_id', 'kodes.kode_format_id')
                            ->whereColumn('k2.user_id', 'kodes.user_id')
                            ->whereColumn('k2.created_at', 'kodes.created_at')
                            ->where('k2.kode', 'like', $like);
                    })
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $like))
                        ->orWhereRaw('CAST(kodes.created_at AS CHAR) like ?', [$like]);
                });
            });

        match ($sort) {
            'printed_at' => $query->orderBy('created_at', $dir),
            'kode_awal' => $query->orderBy('nomor_awal', $dir),
            'jumlah' => $query->orderBy('jumlah', $dir),
            'user' => $query->orderBy(
                User::query()->select('name')->whereColumn('users.id', 'kodes.user_id'),
                $dir,
            ),
        };

        $paginator = $query->orderBy('nomor_awal', $dir)->paginate($perPage);
        $rows = $paginator->getCollection();

        $users = User::query()
            ->whereIn('id', $rows->pluck('user_id')->unique())
            ->pluck('name', 'id');

        // First and last kode text of every batch on this page, in one query.
        $kodePerNomor = collect();
        if ($rows->isNotEmpty()) {
            $kodePerNomor = Kode::query()
                ->where(function ($w) use ($rows) {
                    foreach ($rows as $b) {
                        $w->orWhere(fn ($x) => $x
                            ->where('kode_format_id', $b->kode_format_id)
                            ->whereIn('nomor', [$b->nomor_awal, $b->nomor_akhir]));
                    }
                })
                ->get(['kode_format_id', 'nomor', 'kode'])
                ->keyBy(fn (Kode $k) => $k->kode_format_id.':'.$k->nomor);
        }

        $format = KodeFormat::yangAktif();

        return Inertia::render('master/PrintLabel', [
            'batches' => [
                'data' => $rows->map(fn (Kode $b) => [
                    'id' => $b->kode_format_id.'-'.$b->nomor_awal,
                    'printed_at' => $b->created_at->format('Y-m-d H:i:s'),
                    'kode_awal' => $kodePerNomor->get($b->kode_format_id.':'.$b->nomor_awal)?->kode ?? '-',
                    'kode_akhir' => $kodePerNomor->get($b->kode_format_id.':'.$b->nomor_akhir)?->kode ?? '-',
                    'jumlah' => (int) $b->jumlah,
                    'user_nama' => $users->get($b->user_id, '-'),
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
            'format' => $format ? [
                'nama' => $format->nama,
                'pola' => $format->pola,
                'nomor_berikutnya' => $format->nomorBerikutnya(),
                'nomor_terakhir' => $format->nomorTerakhir(),
            ] : null,
        ]);
    }

    /** Issues N new kodes in one transaction, then opens the print sheet for that range. */
    public function store(PrintLabelRequest $request): RedirectResponse
    {
        $jumlah = $request->integer('jumlah');
        $userId = $request->user()->id;

        try {
            $hasil = DB::transaction(function () use ($jumlah, $userId) {
                $format = KodeFormat::query()->aktif()->lockForUpdate()->first();

                if (! $format) {
                    return null;
                }

                $awal = $format->nomorBerikutnya();
                $sekarang = now();

                $baris = [];
                for ($i = 0; $i < $jumlah; $i++) {
                    $nomor = $awal + $i;

                    $baris[] = [
                        'kode_format_id' => $format->id,
                        'nomor' => $nomor,
                        'kode' => $format->render($nomor, $sekarang),
                        'user_id' => $userId,
                        'created_at' => $sekarang,
                    ];
                }

                Kode::query()->insert($baris);

                return ['format' => $format->id, 'dari' => $awal, 'sampai' => $awal + $jumlah - 1];
            });
        } catch (UniqueConstraintViolationException) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Sebagian kode sudah pernah terbit. Ubah pola atau nomor urut berikutnya, lalu coba lagi.',
            ]);

            return back();
        }

        if ($hasil === null) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Format kode belum diatur.']);

            return back();
        }

        return redirect()->route('master.print_label.sheet', $hasil);
    }

    /** Read-only: shows kodes that were already issued. It never issues new numbers. */
    public function sheet(Request $request): Response
    {
        $format = $request->integer('format');
        $dari = $request->integer('dari');
        $sampai = $request->integer('sampai');

        abort_if($dari < 1 || $sampai < $dari || $sampai - $dari >= self::MAX_LABEL, 404);

        $kodes = Kode::query()
            ->where('kode_format_id', $format)
            ->whereBetween('nomor', [$dari, $sampai])
            ->orderBy('nomor')
            ->pluck('kode');

        abort_if($kodes->isEmpty(), 404);

        return Inertia::render('master/PrintLabelSheet', [
            'kodes' => $kodes->values(),
        ]);
    }

    /** Edits the active format in place, or creates it when none exists. */
    public function updateFormat(KodeFormatRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $format = KodeFormat::yangAktif();

        if ($format) {
            $format->update($data);
        } else {
            $format = KodeFormat::create($data + ['nama' => self::FORMAT_NAMA]);
            $format->jadikanAktif();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Format kode disimpan.']);

        return back();
    }
}
