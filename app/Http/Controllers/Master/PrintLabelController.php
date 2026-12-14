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

    private const SORTS = ['printed_at', 'kode', 'user'];

    private const FORMAT_NAMA = 'Format Kode Aset';

    /**
     * The log is the kodes table itself: one row per print job, holding the LAST kode
     * printed in that job.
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
            ->with('user:id,name')
            ->when($q !== '', function ($qb) use ($q) {
                $like = '%'.addcslashes($q, '%_\\').'%';

                $qb->where(function ($w) use ($like) {
                    $w->where('kodes.kode', 'like', $like)
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $like))
                        ->orWhereRaw('CAST(kodes.created_at AS CHAR) like ?', [$like]);
                });
            });

        match ($sort) {
            'printed_at' => $query->orderBy('kodes.created_at', $dir),
            'kode' => $query->orderBy('kodes.nomor', $dir),
            'user' => $query->orderBy(
                User::query()->select('name')->whereColumn('users.id', 'kodes.user_id'),
                $dir,
            ),
        };

        $paginator = $query->orderBy('kodes.id', $dir)->paginate($perPage);

        $format = KodeFormat::yangAktif();

        return Inertia::render('master/PrintLabel', [
            'batches' => [
                'data' => $paginator->getCollection()->map(fn (Kode $k) => [
                    'id' => $k->id,
                    'printed_at' => $k->created_at->format('Y-m-d H:i:s'),
                    'kode' => $k->kode,
                    'user_nama' => $k->user?->name ?? '-',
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

    /**
     * Issues the numbers and records ONLY the last label of the job (so the next job
     * continues from it). The sheet sends the first kode it previewed; if another job moved
     * the sequence in the meantime, nothing is issued and the preview is reloaded. The full
     * list of kodes is kept in the session for the committed sheet.
     */
    public function store(PrintLabelRequest $request): RedirectResponse
    {
        $jumlah = $request->integer('jumlah');
        $kodeAwal = (string) $request->input('kode_awal');
        $userId = $request->user()->id;

        try {
            $hasil = DB::transaction(function () use ($jumlah, $kodeAwal, $userId) {
                $format = KodeFormat::query()->aktif()->lockForUpdate()->first();

                if (! $format) {
                    return ['status' => 'tanpa_format'];
                }

                $awal = $format->nomorBerikutnya();
                $akhir = $awal + $jumlah - 1;
                $sekarang = now();

                $kodes = [];
                for ($nomor = $awal; $nomor <= $akhir; $nomor++) {
                    $kodes[] = $format->render($nomor, $sekarang);
                }

                if ($kodes[0] !== $kodeAwal) {
                    return ['status' => 'berubah'];
                }

                Kode::query()->create([
                    'kode_format_id' => $format->id,
                    'nomor' => $akhir,
                    'kode' => $kodes[array_key_last($kodes)],
                    'user_id' => $userId,
                ]);

                return ['status' => 'ok', 'kodes' => $kodes];
            });
        } catch (UniqueConstraintViolationException) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Kode terakhir ini sudah pernah tercatat. Ubah pola atau nomor urut berikutnya, lalu coba lagi.',
            ]);

            return back();
        }

        if ($hasil['status'] === 'tanpa_format') {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Format kode belum diatur.']);

            return back();
        }

        if ($hasil['status'] === 'berubah') {
            Inertia::flash('toast', [
                'type' => 'warning',
                'message' => 'Nomor berikutnya sudah berubah karena ada pencetakan lain. Lembar dimuat ulang dengan nomor terbaru; periksa lalu cetak lagi.',
            ]);

            return back();
        }

        $request->session()->put('print_label_job', ['kodes' => $hasil['kodes']]);

        return redirect()->route('master.print_label.printed');
    }

    /**
     * Preview of a NEW print job. It never issues numbers: the browser builds the kodes
     * from the next number and the pola, so the quantity can change instantly.
     */
    public function sheet(): Response|RedirectResponse
    {
        $format = KodeFormat::yangAktif();

        if (! $format) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Format kode belum diatur.']);

            return redirect()->route('master.print_label.index');
        }

        return Inertia::render('master/PrintLabelSheet', [
            'mode' => 'pratinjau',
            'kodes' => [],
            'format' => [
                'pola' => $format->pola,
                'nomor_berikutnya' => $format->nomorBerikutnya(),
            ],
        ]);
    }

    /** Shows the kodes of the most recent committed job in this session. It never issues numbers. */
    public function printed(Request $request): Response|RedirectResponse
    {
        $kodes = $request->session()->get('print_label_job.kodes');

        if (! is_array($kodes) || $kodes === []) {
            Inertia::flash('toast', [
                'type' => 'info',
                'message' => 'Lembar label sudah tidak tersedia. Mulai dari tombol Cetak Label.',
            ]);

            return redirect()->route('master.print_label.index');
        }

        return Inertia::render('master/PrintLabelSheet', [
            'mode' => 'tercatat',
            'kodes' => array_values($kodes),
            'format' => null,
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
