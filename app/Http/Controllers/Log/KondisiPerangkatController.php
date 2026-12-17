<?php

namespace App\Http\Controllers\Log;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\Kondisi;
use App\Services\Log\KondisiPerangkatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Log > Kondisi Perangkat: satu baris per perangkat dengan kondisi terkininya (termasuk Rusak Total,
 * Hilang, dan yang sudah dihapus), plus riwayat kondisi lengkap per perangkat. Hanya baca.
 */
class KondisiPerangkatController extends Controller
{
    private const PER_PAGE_OPTIONS = [5, 10, 25];

    private const SORTS = ['nama', 'kondisi', 'terakhir'];

    public function index(Request $request, KondisiPerangkatService $service): Response
    {
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = 10;
        }

        $sort = in_array($request->input('sort'), self::SORTS, true) ? $request->input('sort') : 'terakhir';
        $dir = $request->input('dir') === 'asc' ? 'asc' : 'desc';

        $dari = $this->dateOrNull($request->input('dari'));
        $sampai = $this->dateOrNull($request->input('sampai'));
        if ($dari !== null && $sampai !== null && $dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        $filters = [
            'q' => trim((string) $request->input('q', '')),
            'kondisi' => $request->integer('kondisi') ?: null,
            'pernah' => $request->integer('pernah') ?: null,
            'lokasi' => $this->lokasiOrNull($request->input('lokasi')),
            'dari' => $dari,
            'sampai' => $sampai,
        ];

        $bisaUbahKondisi = (bool) $request->user()?->can('barang.update');

        $paginator = $service->query($filters, $sort, $dir)->paginate($perPage);

        return Inertia::render('log/KondisiPerangkat', [
            'perangkats' => [
                'data' => $service->baris($paginator->getCollection(), $bisaUbahKondisi),
                'total' => $paginator->total(),
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
            ],
            'totalAll' => $service->totalAll(),
            'filters' => [
                'q' => $filters['q'],
                'kondisi' => $filters['kondisi'] ? (string) $filters['kondisi'] : '',
                'pernah' => $filters['pernah'] ? (string) $filters['pernah'] : '',
                'lokasi' => $filters['lokasi'] === null ? '' : (string) $filters['lokasi'],
                'dari' => $dari ?? '',
                'sampai' => $sampai ?? '',
                'sort' => $sort,
                'dir' => $dir,
            ],
            // Semua kondisi, untuk filter "Kondisi terkini" dan "Pernah menjadi".
            'kondisiOptions' => Kondisi::query()->orderBy('id')->get(['id', 'kondisi']),
            // Untuk dialog Ubah Kondisi (Hilang hanya lewat menu Hilang).
            'ubahKondisiOptions' => $bisaUbahKondisi
                ? Kondisi::query()->where('kondisi', '!=', Kondisi::HILANG)->orderBy('id')->get(['id', 'kondisi'])
                : [],
            'lokasiOptions' => $service->lokasiOptions(),
        ]);
    }

    /** Riwayat kondisi lengkap satu perangkat (JSON, untuk dialog Riwayat). Perangkat yang dihapus tetap bisa dilihat. */
    public function riwayat(Barang $barang, KondisiPerangkatService $service): JsonResponse
    {
        return response()->json($service->timeline($barang));
    }

    /** 'gudang', an id, or null. */
    private function lokasiOrNull(mixed $value): string|int|null
    {
        if ($value === 'gudang') {
            return 'gudang';
        }

        if (is_string($value) && ctype_digit($value) && (int) $value > 0) {
            return (int) $value;
        }

        return null;
    }

    private function dateOrNull(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m)) {
            return null;
        }

        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $value : null;
    }
}
