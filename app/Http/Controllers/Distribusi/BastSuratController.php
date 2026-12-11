<?php

namespace App\Http\Controllers\Distribusi;

use App\Enums\TipeBast;
use App\Http\Controllers\Controller;
use App\Models\Bast;
use App\Services\Distribusi\DistribusiException;
use App\Services\Distribusi\SuratKehilanganDokumen;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BastSuratController extends Controller
{
    private const MIME_DOCX = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';

    /** Mengunduh surat kehilangan (Word). Dibuat saat diminta, tidak disimpan. */
    public function kehilangan(Bast $bast, SuratKehilanganDokumen $dokumen): BinaryFileResponse
    {
        abort_unless($bast->tipe === TipeBast::Kehilangan, 404);

        try {
            $hasil = $dokumen->buat($bast);
        } catch (DistribusiException $e) {
            abort(422, $e->getMessage());
        }

        return response()
            ->download($hasil['path'], $hasil['nama'], ['Content-Type' => self::MIME_DOCX])
            ->deleteFileAfterSend(true);
    }
}
