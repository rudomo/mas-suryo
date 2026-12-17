<?php

namespace App\Http\Controllers\Log;

use App\Http\Controllers\Controller;
use App\Models\PerubahanPerangkat;
use App\Services\Log\PerubahanPerangkatService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Log > Perubahan Perangkat: ubah data perangkat terpasang dan penghapusan draft. Hanya baca. */
class PerubahanPerangkatController extends Controller
{
    private const PER_PAGE_OPTIONS = [5, 10, 25];

    public function index(Request $request, PerubahanPerangkatService $service): Response
    {
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = 10;
        }

        $dir = $request->input('dir') === 'asc' ? 'asc' : 'desc';
        $jenis = $request->input('jenis');
        $dari = $this->dateOrNull($request->input('dari'));
        $sampai = $this->dateOrNull($request->input('sampai'));
        if ($dari !== null && $sampai !== null && $dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        $filters = [
            'q' => trim((string) $request->input('q', '')),
            'jenis' => is_string($jenis) && isset(PerubahanPerangkatService::JENIS[$jenis]) ? $jenis : null,
            'lokasi' => $request->integer('lokasi') ?: null,
            'dari' => $dari,
            'sampai' => $sampai,
        ];

        $paginator = $service->query($filters, $dir)->paginate($perPage);

        return Inertia::render('log/PerubahanPerangkat', [
            'logs' => [
                'data' => $service->baris($paginator->getCollection(), (bool) $request->user()?->can('bast.view')),
                'total' => $paginator->total(),
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
            ],
            'totalAll' => PerubahanPerangkat::query()->count(),
            'filters' => [
                'q' => $filters['q'],
                'jenis' => $filters['jenis'] ?? '',
                'lokasi' => $filters['lokasi'] ? (string) $filters['lokasi'] : '',
                'dari' => $dari ?? '',
                'sampai' => $sampai ?? '',
                'dir' => $dir,
            ],
            'jenisOptions' => collect(PerubahanPerangkatService::JENIS)
                ->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])
                ->values(),
            'lokasiOptions' => $service->lokasiOptions(),
        ]);
    }

    private function dateOrNull(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m)) {
            return null;
        }

        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $value : null;
    }
}
