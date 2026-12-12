<?php

namespace App\Http\Controllers\Distribusi;

use App\Enums\TipeBast;
use App\Http\Controllers\Controller;
use App\Models\Bast;
use App\Services\Distribusi\BastPdfService;
use App\Services\Distribusi\DistribusiException;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class BastPdfController extends Controller
{
    /** Membuka PDF BAST penyerahan/penarikan di browser (inline). Dibuat saat diminta, tidak disimpan. */
    public function show(Bast $bast, BastPdfService $service): Response
    {
        abort_if($bast->tipe === TipeBast::Kehilangan, 404);

        try {
            $data = $service->data($bast);
        } catch (DistribusiException $e) {
            abort(422, $e->getMessage());
        }

        // Pratinjau HTML untuk mengedit tampilan; hanya di lingkungan local.
        if (app()->environment('local') && request()->boolean('html')) {
            return response(view('pdf.bast', $data)->render());
        }

        return Pdf::loadView('pdf.bast', $data)
            ->setPaper('a4')
            ->stream($service->namaBerkas($bast));
    }
}
